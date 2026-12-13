<?php
declare(strict_types=1);

// ต่ออายุ session ระหว่างที่ผู้ใช้กรอกฟอร์มยาว (เช่น ลงขายหนังสือ) เพื่อไม่ให้หลุดออกจากระบบตอนกดบันทึก
// เรียกจาก components/session_keepalive.php ทุก 4 นาที ไม่เปลี่ยนข้อมูลใด ๆ
require_once __DIR__ . '/../../config/config.php';
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
header('Content-Type: application/json; charset=utf-8');
header('Cache-Control: no-store');
echo json_encode(['loggedIn' => !empty($_SESSION['user_id'])]);
