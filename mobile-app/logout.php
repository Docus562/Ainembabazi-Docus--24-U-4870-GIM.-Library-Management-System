<?php
require_once 'config/db.php';
session_start();

if (isset($_SESSION['member_id']) || isset($_SESSION['user_id'])) {
    log_activity($pdo, 'Logout', 'User signed out');
}

$_SESSION = [];

if (ini_get('session.use_cookies')) {
    $params = session_get_cookie_params();
    setcookie(
        session_name(),
        '',
        time() - 42000,
        $params['path'],
        $params['domain'],
        $params['secure'],
        $params['httponly']
    );
}

session_destroy();
header('Location: index.php');
exit;
