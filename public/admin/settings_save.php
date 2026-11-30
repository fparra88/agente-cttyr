<?php
require_once __DIR__ . '/../../src/bootstrap.php';
Auth::requireLogin();

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: settings.php');
    exit;
}

$db = $GLOBALS['db'];
$crypto = $GLOBALS['crypto'];

$existing = Config::getCurrent($db);
Config::save($db, $_POST, $existing, $crypto);

header('Location: settings.php?saved=1');
exit;
