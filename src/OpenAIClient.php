<?php
/**
 * Minimal OpenAI Chat Completions client. Adapted from vtiger's
 * modules/AIAssistant/providers/OpenAIProvider.php, dropped down to a
 * single chat() call with no tool-calling.
 */
class OpenAIClient {

    const API_URL = 'https://api.openai.com/v1/chat/completions';

    private $apiKey;
    private $model;
    private $timeoutSeconds;

    public function __construct($apiKey, $model, $timeoutSeconds = 30) {
        $this->apiKey = $apiKey;
        $this->model = $model;
        $this->timeoutSeconds = $timeoutSeconds;
    }

    /**
     * @param array $messages list of ['role' => 'system'|'user'|'assistant', 'content' => string]
     * @return array{success:bool, content:?string, error:?string}
     */
    public function chat(array $messages) {
        if (empty($this->apiKey)) {
            return array('success' => false, 'content' => null, 'error' => 'No OpenAI API key configured.');
        }

        $payload = array(
            'model' => $this->model,
            'messages' => $messages,
        );

        $ch = curl_init(self::API_URL);
        curl_setopt_array($ch, array(
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_POST => true,
            CURLOPT_POSTFIELDS => json_encode($payload),
            CURLOPT_HTTPHEADER => array(
                'Authorization: Bearer ' . $this->apiKey,
                'Content-Type: application/json',
            ),
            CURLOPT_TIMEOUT => $this->timeoutSeconds,
        ));
        $response = curl_exec($ch);
        $curlError = curl_error($ch);
        $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
        curl_close($ch);

        if ($response === false) {
            return array('success' => false, 'content' => null, 'error' => 'cURL error: ' . $curlError);
        }

        $data = json_decode($response, true);
        if ($data === null) {
            return array('success' => false, 'content' => null, 'error' => 'Malformed JSON response from OpenAI.');
        }

        if ($httpCode < 200 || $httpCode >= 300) {
            $errorMessage = isset($data['error']['message']) ? $data['error']['message'] : ('HTTP ' . $httpCode);
            return array('success' => false, 'content' => null, 'error' => $errorMessage);
        }

        $content = isset($data['choices'][0]['message']['content']) ? $data['choices'][0]['message']['content'] : null;
        if ($content === null || $content === '') {
            return array('success' => false, 'content' => null, 'error' => 'OpenAI response had no message content.');
        }

        return array('success' => true, 'content' => $content, 'error' => null);
    }
}
