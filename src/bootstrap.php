<?php
/**
 * Shared bootstrap for every entry point under public/. Loads config,
 * wires up the DB connection and the Crypto instance. No framework/autoloader
 * needed for a project this small - require the classes explicitly.
 */

error_reporting(E_ALL & ~E_DEPRECATED);
ini_set('display_errors', '0');

require_once __DIR__ . '/Crypto.php';
require_once __DIR__ . '/Database.php';
require_once __DIR__ . '/Config.php';
require_once __DIR__ . '/Auth.php';
require_once __DIR__ . '/WhatsAppClient.php';
require_once __DIR__ . '/OpenAIClient.php';
require_once __DIR__ . '/ConversationStore.php';

$GLOBALS['app_config'] = require __DIR__ . '/../config/config.php';

$secretsFile = __DIR__ . '/../config/config.secret.php';
if (!file_exists($secretsFile)) {
    http_response_code(500);
    die('config/config.secret.php is missing. Copy config.secret.php.example and fill it in.');
}
$GLOBALS['app_secrets'] = require $secretsFile;

$GLOBALS['crypto'] = new Crypto($GLOBALS['app_secrets']['encryption_key_base64']);
$GLOBALS['db'] = Database::getInstance($GLOBALS['app_config']['db_path']);

function app_config($key) {
    return $GLOBALS['app_config'][$key];
}

function app_log($message) {
    $line = '[' . gmdate('Y-m-d H:i:s') . '] ' . $message . PHP_EOL;
    @file_put_contents(__DIR__ . '/../data/agente.log', $line, FILE_APPEND | LOCK_EX);
}
