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
}
