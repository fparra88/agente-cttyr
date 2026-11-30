<?php
/**
 * Single-admin session login. No multi-user model needed for this service.
 */
class Auth {

    public static function start() {
        if (session_status() !== PHP_SESSION_ACTIVE) {
            session_start();
        }
    }

    public static function isLoggedIn() {
        self::start();
        return !empty($_SESSION['admin_authenticated']);
    }

    public static function requireLogin($loginUrl = 'login.php') {
        if (!self::isLoggedIn()) {
            header('Location: ' . $loginUrl);
            exit;
        }
    }

    public static function attemptLogin($username, $password, array $secrets) {
        self::start();
        $validUsername = $secrets['admin_username'];
        $validHash = $secrets['admin_password_hash'];
        if (hash_equals($validUsername, (string) $username) && password_verify((string) $password, $validHash)) {
            session_regenerate_id(true);
            $_SESSION['admin_authenticated'] = true;
            return true;
        }
        return false;
    }

    public static function logout() {
        self::start();
        $_SESSION = array();
        session_destroy();
    }
}
