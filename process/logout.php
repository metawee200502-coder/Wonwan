<?php
// โหลด config เพื่อใช้การตรวจ Origin (CSRF) และค่า session cookie ที่ปลอดภัย
require_once __DIR__ . '/../config/config.php';

// ออกจากระบบได้เฉพาะผ่าน POST (ฟอร์มในเมนู) กันเว็บอื่นแอบฝังลิงก์ให้ผู้ใช้หลุดออกจากระบบ
if (($_SERVER['REQUEST_METHOD'] ?? 'GET') !== 'POST') {
    header('Location: /pages/home.php');
    exit();
}

if (session_status() === PHP_SESSION_NONE) {
    session_start();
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

// Clear live support token so new logins in the same browser start fresh
setcookie('wanawan_support_token', '', time() - 42000, '/');

session_destroy();
header('Location: /pages/login.php');
exit();
