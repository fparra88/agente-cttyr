<?php
/**
 * One-off CLI script to seed the first admin account (or reset it if you
 * get locked out). Run once per environment, right after deploy:
 *
 *   php bin/seed_admin.php <username> <password>
 *
 * Safe to run again later to reset credentials - it always overwrites the
 * stored admin_username/admin_password_hash.
 */

if (PHP_SAPI !== 'cli') {
    http_response_code(403);
    die('CLI only.');
}

if ($argc !== 3) {
    fwrite(STDERR, "Usage: php bin/seed_admin.php <username> <password>\n");
    exit(1);
}

chdir(__DIR__ . '/..');
require_once 'src/Database.php';
require_once 'src/Config.php';

$config = require 'config/config.php';
$db = Database::getInstance($config['db_path']);

$username = $argv[1];
$password = $argv[2];

Config::updateCredentials($db, $username, password_hash($password, PASSWORD_DEFAULT));

echo "Admin credentials set for user '$username'.\n";
