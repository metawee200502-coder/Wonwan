<?php
/**
 * HTTP Security & Performance Headers
 * ─────────────────────────────────────────────────────────────
 * เพิ่ม HTTP headers สำหรับความปลอดภัยและประสิทธิภาพ
 * อ้างอิงข้อเสนอแนะจากผลตรวจสอบ Header ประสิทธิภาพ
 */

if (!headers_sent()) {
    // Check if this is an API endpoint
    $isApi =
        (isset($_SERVER['REQUEST_URI']) && strpos($_SERVER['REQUEST_URI'], '/api/') !== false) ||
        (isset($_SERVER['SCRIPT_NAME']) && strpos($_SERVER['SCRIPT_NAME'], '/api/') !== false);

    if ($isApi) {
        header('Cache-Control: no-store, no-cache, must-revalidate, max-age=0, post-check=0, pre-check=0');
        header('Pragma: no-cache');
        header('Expires: Mon, 26 Jul 1997 05:00:00 GMT');
        header('Content-Type: application/json; charset=utf-8');
    } else {
        // HTML สร้างแบบไดนามิกและอาจมีข้อมูลส่วนตัว (ตะกร้า กระเป๋าเงิน หน้าแอดมิน)
        // ห้ามเก็บใน cache ทั้งของเบราว์เซอร์และ proxy/CDN ที่ใช้ร่วมกัน
        header('Cache-Control: private, no-store, no-cache, must-revalidate, max-age=0');
        header('Pragma: no-cache');
        header('Content-Type: text/html; charset=UTF-8');
    }

    // ─── Security Headers ─────────────────────────────────────

    // ป้องกัน MIME type sniffing (ระดับต่ำ – ข้อเสนอแนะ)
    header('X-Content-Type-Options: nosniff');

    // ป้องกัน Clickjacking
    header('X-Frame-Options: SAMEORIGIN');

    // ป้องกัน XSS (สำหรับเบราว์เซอร์เก่า)
    header('X-XSS-Protection: 1; mode=block');
}

// ─── Session Cookie ปลอดภัย ─────────────────────────────────────
// HttpOnly: JavaScript อ่าน cookie ไม่ได้ (ลดผลกระทบจาก XSS)
// SameSite=Lax: ไม่ส่ง cookie ไปกับ POST ข้ามเว็บ (ลดความเสี่ยง CSRF)
// Secure: ส่งเฉพาะผ่าน HTTPS เมื่อเว็บเปิดผ่าน HTTPS
if (!function_exists('wanawanSessionCookieOptions')) {
    function wanawanSessionCookieOptions(): array
    {
        $https =
            (!empty($_SERVER['HTTPS']) && strtolower((string) $_SERVER['HTTPS']) !== 'off') ||
            strtolower((string) ($_SERVER['HTTP_X_FORWARDED_PROTO'] ?? '')) === 'https';
        return ['path' => '/', 'secure' => $https, 'httponly' => true, 'samesite' => 'Lax'];
    }

    // ส่ง session cookie ซ้ำพร้อม flag ที่ปลอดภัย ใช้กับหน้าที่เรียก session_start() ก่อนโหลด config
    // และหลัง session_regenerate_id()
    function wanawanReissueSessionCookie(): void
    {
        if (session_status() === PHP_SESSION_ACTIVE && !headers_sent()) {
            setcookie(session_name(), session_id(), ['expires' => 0] + wanawanSessionCookieOptions());
        }
    }
}

if (session_status() === PHP_SESSION_NONE && !headers_sent()) {
    ini_set('session.use_strict_mode', '1');
    // เก็บ session ที่ไม่ได้ใช้งานไว้ 4 ชั่วโมง (ค่าเริ่มต้นของโฮสต์มักเป็น 24 นาที ทำให้หลุดระหว่างกรอกฟอร์ม)
    ini_set('session.gc_maxlifetime', '14400');
    session_set_cookie_params(['lifetime' => 0] + wanawanSessionCookieOptions());
} else {
    wanawanReissueSessionCookie();
}
