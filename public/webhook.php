<?php
/**
 * Meta WhatsApp Cloud API webhook: GET verification handshake + POST inbound
 * messages. Adapted from vtiger's
 * modules/WhatsAppNotifier/callbacks/MetaWebhook.php, with two deliberate
 * differences:
 *  - the config lookup is never filtered by an "active" flag (that bug made
 *    a saved row invisible on reload in the vtiger version);
 *  - signature verification has no "skip if app_secret missing" escape
 *    hatch - a missing/invalid signature is always rejected.
 */

require_once __DIR__ . '/../src/bootstrap.php';

$db = $GLOBALS['db'];
$crypto = $GLOBALS['crypto'];

$method = $_SERVER['REQUEST_METHOD'];

if ($method === 'GET') {
    $mode = isset($_GET['hub_mode']) ? $_GET['hub_mode'] : null;
    $token = isset($_GET['hub_verify_token']) ? $_GET['hub_verify_token'] : null;
    $challenge = isset($_GET['hub_challenge']) ? $_GET['hub_challenge'] : null;

    $config = Config::withDecryptedSecrets(Config::getCurrent($db), $crypto);

    if ($mode === 'subscribe' && !empty($config['wa_verify_token']) && hash_equals($config['wa_verify_token'], (string) $token)) {
        header('Content-Type: text/plain');
        echo $challenge;
        exit;
    }

    http_response_code(403);
    echo 'Verification failed';
    exit;
}

if ($method !== 'POST') {
    http_response_code(405);
    echo 'Method not allowed';
    exit;
}

$rawBody = file_get_contents('php://input');
$signatureHeader = isset($_SERVER['HTTP_X_HUB_SIGNATURE_256']) ? $_SERVER['HTTP_X_HUB_SIGNATURE_256'] : '';

$config = Config::withDecryptedSecrets(Config::getCurrent($db), $crypto);

if (!WhatsAppClient::verifySignature($rawBody, $signatureHeader, $config['wa_app_secret'])) {
    app_log('webhook: rejected POST with invalid/missing signature');
    http_response_code(403);
    echo 'Invalid signature';
    exit;
}

// Always acknowledge fast once the signature is valid, regardless of how
// processing below turns out, so Meta doesn't retry/disable the subscription.
http_response_code(200);
echo 'OK';

$payload = json_decode($rawBody, true);
if ($payload === null) {
    app_log('webhook: could not parse POST body as JSON');
    exit;
}

$message = null;
$fromNumber = null;
try {
    $entry = $payload['entry'][0];
    $change = $entry['changes'][0];
    $value = $change['value'];
    if (isset($value['messages'][0])) {
        $message = $value['messages'][0];
        $fromNumber = $message['from'];
    }
} catch (Throwable $e) {
    // Not a message event (e.g. a delivery status callback) - nothing to do.
}

if ($message === null || $fromNumber === null) {
    exit;
}

$messageId = isset($message['id']) ? $message['id'] : null;
$body = isset($message['text']['body']) ? $message['text']['body'] : null;

if ($body === null) {
    app_log("webhook: inbound message from $fromNumber had no text body (type: " . (isset($message['type']) ? $message['type'] : 'unknown') . ')');
    exit;
}

$conversationId = ConversationStore::getOrCreateConversation($db, $fromNumber);
ConversationStore::appendMessage($db, $conversationId, 'inbound', 'user', $body, $messageId, 'received');

$history = ConversationStore::getRecentHistory($db, $conversationId, app_config('history_limit'));

$messages = array();
if (!empty($config['system_prompt'])) {
    $messages[] = array('role' => 'system', 'content' => $config['system_prompt']);
}
$messages = array_merge($messages, $history);

$openai = new OpenAIClient($config['openai_api_key'], $config['openai_model'], app_config('openai_timeout_seconds'));
$result = $openai->chat($messages);

$whatsapp = new WhatsAppClient($config['wa_phone_number_id'], $config['wa_access_token'], app_config('whatsapp_graph_api_version'));

if ($result['success']) {
    $replyText = $result['content'];
    $send = $whatsapp->sendText($fromNumber, $replyText);
    if ($send['success']) {
        ConversationStore::appendMessage($db, $conversationId, 'outbound', 'assistant', $replyText, $send['message_id'], 'sent');
    } else {
        app_log("webhook: WhatsApp send failed for $fromNumber: " . $send['error']);
        ConversationStore::appendMessage($db, $conversationId, 'outbound', 'assistant', $replyText, null, 'failed', $send['error']);
    }
} else {
    app_log("webhook: OpenAI call failed for $fromNumber: " . $result['error']);
    $fallback = app_config('fallback_reply');
    $send = $whatsapp->sendText($fromNumber, $fallback);
    $status = $send['success'] ? 'sent' : 'failed';
    ConversationStore::appendMessage($db, $conversationId, 'outbound', 'assistant', $fallback, $send['message_id'], $status, $send['success'] ? $result['error'] : ($result['error'] . ' | send also failed: ' . $send['error']));
}
