<?php
/**
 * AES-256-GCM encryption for secrets at rest (API keys, access tokens).
 * Not a port of vtiger's Vtiger_Functions::toProtectedText() - that one is
 * XOR+base64, not real encryption. This uses openssl with a random IV and
 * auth tag per value, prefixed with a tag so we can tell protected values
 * apart from plaintext (and avoid double-encrypting a resubmitted value).
 */
class Crypto {

    const TAG = '$agente_enc$';
    const CIPHER = 'aes-256-gcm';

    /** @var string raw 32-byte key */
    private $key;

    public function __construct($keyBase64) {
        $this->key = base64_decode($keyBase64);
        if (strlen($this->key) !== 32) {
            throw new RuntimeException('Crypto: encryption key must decode to 32 bytes.');
        }
    }

    public function isEncrypted($text) {
        return is_string($text) && strpos($text, self::TAG) === 0;
    }

    public function encrypt($plaintext) {
        if ($plaintext === null || $plaintext === '') {
            return '';
        }
        $iv = random_bytes(12);
        $tag = '';
        $ciphertext = openssl_encrypt($plaintext, self::CIPHER, $this->key, OPENSSL_RAW_DATA, $iv, $tag);
        if ($ciphertext === false) {
            throw new RuntimeException('Crypto: encryption failed.');
        }
        return self::TAG . base64_encode($iv . $tag . $ciphertext);
    }

    public function decrypt($stored) {
        if (!$this->isEncrypted($stored)) {
            return $stored;
        }
        $raw = base64_decode(substr($stored, strlen(self::TAG)));
        $iv = substr($raw, 0, 12);
        $tag = substr($raw, 12, 16);
        $ciphertext = substr($raw, 28);
        $plaintext = openssl_decrypt($ciphertext, self::CIPHER, $this->key, OPENSSL_RAW_DATA, $iv, $tag);
        if ($plaintext === false) {
            throw new RuntimeException('Crypto: decryption failed (corrupt data or wrong key).');
        }
        return $plaintext;
    }
}
