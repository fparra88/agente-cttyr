<?php
require_once __DIR__ . '/../../src/bootstrap.php';
Auth::requireLogin();

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: account.php');
    exit;
}

$db = $GLOBALS['db'];
$config = Config::getCurrent($db);

$currentPassword = isset($_POST['current_password']) ? $_POST['current_password'] : '';
if (empty($config['admin_password_hash']) || !password_verify($currentPassword, $config['admin_password_hash'])) {
    header('Location: account.php?error=wrong_password');
    exit;
}

$newUsername = isset($_POST['new_username']) ? trim($_POST['new_username']) : '';
$newPassword = isset($_POST['new_password']) ? $_POST['new_password'] : '';
$newPasswordConfirm = isset($_POST['new_password_confirm']) ? $_POST['new_password_confirm'] : '';

if ($newPassword !== '' || $newPasswordConfirm !== '') {
    if ($newPassword !== $newPasswordConfirm) {
        header('Location: account.php?error=mismatch');
        exit;
    }
    if (strlen($newPassword) < 8) {
        header('Location: account.php?error=too_short');
        exit;
    }
    $newHash = password_hash($newPassword, PASSWORD_DEFAULT);
} else {
    // Keep the existing password if the user only changed the username.
    $newHash = $config['admin_password_hash'];
}

if ($newUsername === '') {
    $newUsername = $config['admin_username'];
}

Config::updateCredentials($db, $newUsername, $newHash);

// Re-authenticate under the (possibly new) username/password so the current
// session doesn't get silently invalidated by its own change.
Auth::logout();
Auth::attemptLogin($newUsername, $newPassword !== '' ? $newPassword : $currentPassword, array(
    'admin_username' => $newUsername,
    'admin_password_hash' => $newHash,
));

header('Location: account.php?saved=1');
exit;
