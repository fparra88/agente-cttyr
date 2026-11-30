<?php
/**
 * PDO/SQLite connection + lazy schema bootstrap, mirroring the
 * "create tables on first use if missing" pattern used throughout the
 * vtiger custom modules (e.g. WhatsAppNotifier_Setup::createTablesIfNeeded()).
 */
class Database {

    private static $instance = null;

    public static function getInstance($dbPath) {
        if (self::$instance === null) {
            $isNew = !file_exists($dbPath);
            $pdo = new PDO('sqlite:' . $dbPath);
            $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
            $pdo->exec('PRAGMA foreign_keys = ON');
            self::bootstrapSchema($pdo);
            self::upgradeSchema($pdo);
            self::$instance = $pdo;
        }
        return self::$instance;
    }

    private static function bootstrapSchema(PDO $pdo) {
        $schemaFile = __DIR__ . '/../schema/schema.sql';
        $sql = file_get_contents($schemaFile);
        if ($sql === false) {
            throw new RuntimeException('Database: could not read schema.sql');
        }
        $pdo->exec($sql);
    }

    /**
     * Idempotent ALTER TABLE ADD COLUMN for installs created before a column
     * existed (schema.sql's CREATE TABLE IF NOT EXISTS only applies to a
     * brand new DB file). Mirrors Vtiger_Utils::AddColumn()'s "add if
     * missing" pattern used throughout the vtiger custom modules.
     */
    private static function upgradeSchema(PDO $pdo) {
        $columns = array();
        foreach ($pdo->query('PRAGMA table_info(config)') as $col) {
            $columns[] = $col['name'];
        }
        if (!in_array('admin_username', $columns)) {
            $pdo->exec("ALTER TABLE config ADD COLUMN admin_username TEXT NOT NULL DEFAULT 'admin'");
        }
        if (!in_array('admin_password_hash', $columns)) {
            $pdo->exec('ALTER TABLE config ADD COLUMN admin_password_hash TEXT');
        }
    }
}
