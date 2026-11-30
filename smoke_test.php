<?php
require_once __DIR__ . '/src/bootstrap.php';

$db = $GLOBALS['db'];
$crypto = $GLOBALS['crypto'];

echo "1. Tables bootstrapped OK\n";

// Crypto round-trip
$plain = 'sk-test-12345';
$enc = $crypto->encrypt($plain);
assert($crypto->isEncrypted($enc));
assert($crypto->decrypt($enc) === $plain);
echo "2. Crypto round-trip OK\n";

// Config save/load round-trip, including the "isactive bug" regression check:
// save once, then fetch again as a totally fresh getCurrent() call (simulating
// a page reload) and confirm the row (and its secrets) are still found.
$existing = Config::getCurrent($db);
$_POST_sim = array(
    'agent_name' => 'TestBot',
    'system_prompt' => 'You are a test bot.',
    'openai_api_key' => 'sk-real-key-abc',
    'openai_model' => 'gpt-4o-mini',
    'wa_phone_number_id' => '12345',
    'wa_access_token' => 'EAAtoken123',
    'wa_verify_token' => 'myverifytoken',
    'wa_app_secret' => 'secretvalue',
    'wa_business_account_id' => '999',
);
Config::save($db, $_POST_sim, $existing, $crypto);

$reloaded = Config::getCurrent($db);
assert($reloaded['agent_name'] === 'TestBot');
assert($crypto->isEncrypted($reloaded['openai_api_key']));
assert($crypto->decrypt($reloaded['openai_api_key']) === 'sk-real-key-abc');
echo "3. Config save+reload round-trip OK (no isactive-style data loss)\n";

// Resubmitting the mask placeholder must NOT change the stored (encrypted) secret.
$maskedSubmit = $_POST_sim;
$maskedSubmit['openai_api_key'] = Config::MASK;
$maskedSubmit['agent_name'] = 'TestBot2';
Config::save($db, $maskedSubmit, $reloaded, $crypto);
$reloaded2 = Config::getCurrent($db);
assert($reloaded2['agent_name'] === 'TestBot2');
assert($crypto->decrypt($reloaded2['openai_api_key']) === 'sk-real-key-abc');
echo "4. Masked resubmission preserved the real secret OK\n";

// WhatsApp signature verification
$body = '{"test":"payload"}';
$secret = 'secretvalue';
$sig = 'sha256=' . hash_hmac('sha256', $body, $secret);
assert(WhatsAppClient::verifySignature($body, $sig, $secret) === true);
assert(WhatsAppClient::verifySignature($body, 'sha256=deadbeef', $secret) === false);
assert(WhatsAppClient::verifySignature($body, $sig, '') === false);
echo "5. WhatsApp signature verification OK\n";

// Conversation store
$convId = ConversationStore::getOrCreateConversation($db, '+5215512345678');
$convId2 = ConversationStore::getOrCreateConversation($db, '+5215512345678');
assert($convId === $convId2);
ConversationStore::appendMessage($db, $convId, 'inbound', 'user', 'Hola');
ConversationStore::appendMessage($db, $convId, 'outbound', 'assistant', 'Hola, como te ayudo?');
$history = ConversationStore::getRecentHistory($db, $convId, 20);
assert(count($history) === 2);
assert($history[0]['role'] === 'user');
assert($history[1]['role'] === 'assistant');
echo "6. ConversationStore OK\n";

// Admin credentials: seed, log in, change, log in with the new ones.
Config::updateCredentials($db, 'admin', password_hash('initialpw123', PASSWORD_DEFAULT));
$cfg = Config::getCurrent($db);
assert(Auth::attemptLogin('admin', 'initialpw123', $cfg) === true);
assert(Auth::attemptLogin('admin', 'wrongpassword', $cfg) === false);

Config::updateCredentials($db, 'newadmin', password_hash('newpassword456', PASSWORD_DEFAULT));
$cfg2 = Config::getCurrent($db);
assert(Auth::attemptLogin('admin', 'initialpw123', $cfg2) === false);
assert(Auth::attemptLogin('newadmin', 'newpassword456', $cfg2) === true);
echo "7. Admin credential seed + update OK\n";

echo "ALL SMOKE TESTS PASSED\n";
