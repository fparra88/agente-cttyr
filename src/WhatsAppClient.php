<?php
/**
 * Minimal Meta WhatsApp Cloud API client: send a plain text message, and
 * verify the X-Hub-Signature-256 header on inbound webhooks. Adapted from
 * vtiger's modules/WhatsAppNotifier/providers/MetaCloudAPIProvider.php,
 * dropped down to just sendText() (no templates/media - out of scope here).
 */
class WhatsAppClient {

    private $phoneNumberId;
    private $accessToken;
    private $graphApiVersion;

    public function __construct($phoneNumberId, $accessToken, $graphApiVersion = 'v19.0') {
        $this->phoneNumberId = $phoneNumberId;
        $this->accessToken = $accessToken;
        $this->graphApiVersion = $graphApiVersion;
    }

    /**
     * @return array{success:bool, message_id:?string, error:?string}
     */
    public function sendText($toNumber, $body) {
        $url = "https://graph.facebook.com/{$this->graphApiVersion}/{$this->phoneNumberId}/messages";
        $payload = array(
            'messaging_product' => 'whatsapp',
            'to' => $toNumber,
            'type' => 'text',
            'text' => array('body' => $body),
        );

        $ch = curl_init($url);
        curl_setopt_array($ch, array(
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_POST => true,
            CURLOPT_POSTFIELDS => json_encode($payload),
            CURLOPT_HTTPHEADER => array(
                'Authorization: Bearer ' . $this->accessToken,
                'Content-Type: application/json',
            ),
            CURLOPT_TIMEOUT => 15,
        ));
        $response = curl_exec($ch);
        $curlError = curl_error($ch);
        $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
        curl_close($ch);

        if ($response === false) {
            return array('success' => false, 'message_id' => null, 'error' => 'cURL error: ' . $curlError);
        }

        $data = json_decode($response, true);
        if ($httpCode >= 200 && $httpCode < 300 && isset($data['messages'][0]['id'])) {
            return array('success' => true, 'message_id' => $data['messages'][0]['id'], 'error' => null);
        }

        $errorMessage = isset($data['error']['message']) ? $data['error']['message'] : ('HTTP ' . $httpCode . ': ' . $response);
        return array('success' => false, 'message_id' => null, 'error' => $errorMessage);
    }

    /**
     * Verify Meta's X-Hub-Signature-256 header against the raw request body.
     * Always required - no "skip if app_secret missing" escape hatch.
     */
    public static function verifySignature($rawBody, $signatureHeader, $appSecret) {
        if (empty($appSecret) || empty($signatureHeader) || strpos($signatureHeader, 'sha256=') !== 0) {
            return false;
        }
        $expected = hash_hmac('sha256', $rawBody, $appSecret);
        $provided = substr($signatureHeader, strlen('sha256='));
        return hash_equals($expected, $provided);
    }
}
