<?php
/**
 * Single-row (id=1) agent configuration. Mirrors the pattern already fixed
 * in vtiger's Settings_AIAssistant_Record_Model / Settings_WhatsAppNotifier
 * this session: fetch the row unconditionally (NEVER filter by an
 * active/enabled flag - that bug made a saved row invisible on reload and
 * caused silent duplicate-row creation), and mask secrets in the UI without
 * double-encrypting an unchanged resubmission.
 */
class Config {

    const MASK = '••••••••';
    /** @var string[] fields that are encrypted at rest and masked in the UI */
    public static $secretFields = array('openai_api_key', 'wa_access_token', 'wa_app_secret');

    /**
     * Curated model list for the settings dropdown, so a typo in free text
     * doesn't quietly break the agent. Mirrors the list already used in
     * vtiger's Settings > AI Assistant (modules/Settings/AIAssistant/views/Edit.php)
     * for consistency. The settings form still allows a custom value for
     * any model not listed here (e.g. a brand new release).
     */
    public static $commonModels = array(
        'gpt-4o-mini' => 'gpt-4o-mini - rápido y económico (recomendado para empezar)',
        'gpt-4.1-mini' => 'gpt-4.1-mini - económico, mejor razonamiento',
        'gpt-4o' => 'gpt-4o - mayor calidad',
        'gpt-4.1' => 'gpt-4.1 - mayor calidad, contexto largo',
        'gpt-5-mini' => 'gpt-5-mini - razonamiento avanzado, costo medio',
        'gpt-5' => 'gpt-5 - máxima calidad, costo más alto',
        'o4-mini' => 'o4-mini - razonamiento, análisis complejos',
    );

    public static function getCurrent(PDO $db) {
        $stmt = $db->query('SELECT * FROM config WHERE id = 1');
        $row = $stmt->fetch(PDO::FETCH_ASSOC);
        if ($row) {
            return $row;
        }
        return self::defaults();
    }

    public static function defaults() {
        return array(
            'id' => 1,
            'agent_name' => 'Agente',
            'system_prompt' => '',
            'openai_api_key' => '',
            'openai_model' => 'gpt-4o-mini',
            'wa_phone_number_id' => '',
            'wa_access_token' => '',
            'wa_verify_token' => '',
            'wa_app_secret' => '',
            'wa_business_account_id' => '',
            'admin_username' => 'admin',
            'admin_password_hash' => null,
            'updated_at' => null,
        );
    }

    /**
     * Update the admin login credentials. Separate from save() since this
     * has its own validation flow (current password required) and is
     * submitted from a different form (account.php, not settings.php).
     */
    public static function updateCredentials(PDO $db, $newUsername, $newPasswordHash) {
        // INSERT ... ON CONFLICT so this also works as the very first write
        // to a brand new DB (e.g. the deploy-time admin seed script), not
        // just as an update to an already-existing row.
        $stmt = $db->prepare(
            'INSERT INTO config (id, admin_username, admin_password_hash) VALUES (1, ?, ?)
             ON CONFLICT(id) DO UPDATE SET admin_username = excluded.admin_username, admin_password_hash = excluded.admin_password_hash'
        );
        $stmt->execute(array(trim((string) $newUsername), $newPasswordHash));
    }

    /**
     * Decrypt the secret fields of a config row for internal use (calling
     * OpenAI/WhatsApp APIs). Never expose the result to the browser.
     */
    public static function withDecryptedSecrets(array $row, Crypto $crypto) {
        foreach (self::$secretFields as $field) {
            if (!empty($row[$field])) {
                $row[$field] = $crypto->decrypt($row[$field]);
            }
        }
        return $row;
    }

    /** @return string MASK if a secret is set, '' otherwise - safe to render in an input value. */
    public static function maskedForDisplay(array $row, $field) {
        return !empty($row[$field]) ? self::MASK : '';
    }

    /**
     * Save submitted form fields. For each secret field: if the submitted
     * value is the mask placeholder or empty, keep the existing stored
     * (already-encrypted) value untouched; if it's already our own
     * encrypted format (round-tripped programmatically), keep as-is; else
     * encrypt it fresh. Non-secret fields are stored as submitted.
     */
    public static function save(PDO $db, array $input, array $existing, Crypto $crypto) {
        $plainFields = array('agent_name', 'system_prompt', 'openai_model', 'wa_phone_number_id', 'wa_verify_token', 'wa_business_account_id');
        $values = array();
        foreach ($plainFields as $field) {
            $values[$field] = isset($input[$field]) ? trim((string) $input[$field]) : (string) $existing[$field];
        }

        foreach (self::$secretFields as $field) {
            $submitted = isset($input[$field]) ? trim((string) $input[$field]) : '';
            if ($submitted === self::MASK || $submitted === '') {
                $values[$field] = $existing[$field];
            } elseif ($crypto->isEncrypted($submitted)) {
                $values[$field] = $submitted;
            } else {
                $values[$field] = $crypto->encrypt($submitted);
            }
        }

        $stmt = $db->prepare(
            'INSERT INTO config (id, agent_name, system_prompt, openai_api_key, openai_model,
                wa_phone_number_id, wa_access_token, wa_verify_token, wa_app_secret, wa_business_account_id, updated_at)
             VALUES (1, :agent_name, :system_prompt, :openai_api_key, :openai_model,
                :wa_phone_number_id, :wa_access_token, :wa_verify_token, :wa_app_secret, :wa_business_account_id, :updated_at)
             ON CONFLICT(id) DO UPDATE SET
                agent_name = :agent_name, system_prompt = :system_prompt, openai_api_key = :openai_api_key,
                openai_model = :openai_model, wa_phone_number_id = :wa_phone_number_id,
                wa_access_token = :wa_access_token, wa_verify_token = :wa_verify_token,
                wa_app_secret = :wa_app_secret, wa_business_account_id = :wa_business_account_id,
                updated_at = :updated_at'
        );
        $values['updated_at'] = gmdate('Y-m-d H:i:s');
        $stmt->execute($values);
    }
}
