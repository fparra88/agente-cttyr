<?php
/**
 * Single-admin session login. Credentials live in the config table (one
 * row, like the rest of this service's settings) so they can be changed
 * from the admin panel itself instead of only via a file edited over SSH.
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

    /**
     * @param array $config the current config row (needs admin_username, admin_password_hash)
     */
    public static function attemptLogin($username, $password, array $config) {
        self::start();
        if (empty($config['admin_password_hash'])) {
            return false;
        }
        if (hash_equals($config['admin_username'], (string) $username) && password_verify((string) $password, $config['admin_password_hash'])) {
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
