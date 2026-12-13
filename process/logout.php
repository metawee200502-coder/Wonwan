<?php
session_start();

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

// Clear live support token so new logins in the same browser start fresh
setcookie('wanawan_support_token', '', time() - 42000, '/');

session_destroy();
header('Location: /pages/login.php');
exit;
