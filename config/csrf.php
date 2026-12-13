<?php
/**
 * ป้องกัน CSRF (Cross-Site Request Forgery)
 * ─────────────────────────────────────────────────────────────
 * ชั้นที่ 1 (อัตโนมัติ ทุกหน้าที่โหลด config.php):
 *   คำขอที่แก้ไขข้อมูล (POST/PUT/PATCH/DELETE) ต้องมาจากเว็บเราเอง
 *   ตรวจจาก header Origin (หรือ Referer ถ้าไม่มี Origin) ตามแนวทาง OWASP
 *   ทำงานร่วมกับ session cookie แบบ SameSite=Lax ใน config/headers.php
 *
 * ชั้นที่ 2 (เลือกใช้ในจุดสำคัญ):
 *   wanawanCsrfRequireToken() ตรวจ token จากฟอร์ม (csrf_token) หรือ header X-CSRF-Token
 *   ใส่ token ในฟอร์มด้วย wanawanCsrfField() หรือใน JS ด้วย wanawanCsrfToken()
 *
 * ถ้ามี endpoint ที่ต้องรับ POST จากเว็บภายนอกจริงๆ (เช่น webhook ของ payment gateway)
 * ให้ define('WANAWAN_CSRF_SKIP_ORIGIN', true) ก่อน require config.php แล้วตรวจลายเซ็นของ webhook เอง
 */

if (!function_exists('wanawanCsrfToken')) {

    /** token ประจำ session (สร้างครั้งแรกเมื่อเรียกใช้) */
    function wanawanCsrfToken(): string {
        if (session_status() !== PHP_SESSION_ACTIVE) return '';
        if (empty($_SESSION['csrf_token']) || !is_string($_SESSION['csrf_token'])) {
            $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
        }
        return $_SESSION['csrf_token'];
    }

    /** hidden input สำหรับใส่ในฟอร์ม */
    function wanawanCsrfField(): string {
        return '<input type="hidden" name="csrf_token" value="' . htmlspecialchars(wanawanCsrfToken(), ENT_QUOTES, 'UTF-8') . '">';
    }

    /** host[:port] ของ URL แบบตัวพิมพ์เล็ก หรือ '' ถ้าแยกไม่ได้ */
    function wanawanCsrfUrlHost(string $url): string {
        $parts = parse_url($url);
        if (!is_array($parts) || empty($parts['host'])) return '';
        return strtolower($parts['host']) . (isset($parts['port']) ? ':' . $parts['port'] : '');
    }

    /** host ของเว็บเราเอง (รองรับ reverse proxy / ngrok ที่ส่ง X-Forwarded-Host) */
    function wanawanCsrfAllowedHosts(): array {
        $hosts = [];
        foreach ([$_SERVER['HTTP_HOST'] ?? '', explode(',', (string)($_SERVER['HTTP_X_FORWARDED_HOST'] ?? ''))[0]] as $h) {
            $h = strtolower(trim((string)$h));
            if ($h === '') continue;
            $hosts[] = $h;
            // เทียบได้ทั้งแบบมีและไม่มี port มาตรฐาน
            $hosts[] = preg_replace('/:(80|443)$/', '', $h);
        }
        return array_values(array_unique($hosts));
    }

    function wanawanCsrfIsSameSite(string $url): bool {
        $host = wanawanCsrfUrlHost($url);
        if ($host === '') return false;
        $allowed = wanawanCsrfAllowedHosts();
        return in_array($host, $allowed, true)
            || in_array(preg_replace('/:(80|443)$/', '', $host), $allowed, true);
    }

    function wanawanCsrfWantsJson(): bool {
        $uri = (string)($_SERVER['REQUEST_URI'] ?? '');
        return str_contains($uri, '/api/')
            || str_contains($uri, '/handlers/')
            || str_contains(strtolower((string)($_SERVER['HTTP_ACCEPT'] ?? '')), 'application/json')
            || strtolower((string)($_SERVER['HTTP_X_REQUESTED_WITH'] ?? '')) === 'xmlhttprequest';
    }

    function wanawanCsrfReject(string $reason): void {
        error_log('[csrf] blocked ' . ($_SERVER['REQUEST_METHOD'] ?? '') . ' ' . ($_SERVER['REQUEST_URI'] ?? '') . ' — ' . $reason);
        http_response_code(403);
        $message = 'คำขอไม่ถูกต้องหรือหมดอายุ กรุณารีเฟรชหน้าแล้วลองใหม่อีกครั้ง';
        if (wanawanCsrfWantsJson()) {
            if (!headers_sent()) header('Content-Type: application/json; charset=utf-8');
            echo json_encode(['ok' => false, 'success' => false, 'error' => $message, 'message' => $message], JSON_UNESCAPED_UNICODE);
        } else {
            if (!headers_sent()) header('Content-Type: text/html; charset=UTF-8');
            echo '<!DOCTYPE html><meta charset="utf-8"><title>403</title><p style="font-family:sans-serif;text-align:center;margin-top:3rem">'
                . htmlspecialchars($message, ENT_QUOTES, 'UTF-8') . '</p>';
        }
        exit;
    }

    /** ชั้นที่ 1: คำขอที่แก้ไขข้อมูลต้องมาจากเว็บเดียวกัน */
    function wanawanCsrfCheckOrigin(): void {
        if (PHP_SAPI === 'cli') return;
        if (defined('WANAWAN_CSRF_SKIP_ORIGIN') && WANAWAN_CSRF_SKIP_ORIGIN) return;
        $method = strtoupper((string)($_SERVER['REQUEST_METHOD'] ?? 'GET'));
        if (in_array($method, ['GET', 'HEAD', 'OPTIONS'], true)) return;

        $origin = trim((string)($_SERVER['HTTP_ORIGIN'] ?? ''));
        if ($origin !== '') {
            if ($origin === 'null' || !wanawanCsrfIsSameSite($origin)) {
                wanawanCsrfReject('origin=' . $origin);
            }
            return;
        }

        // เบราว์เซอร์เก่าบางตัวไม่ส่ง Origin: ใช้ Referer แทน
        $referer = trim((string)($_SERVER['HTTP_REFERER'] ?? ''));
        if ($referer !== '' && !wanawanCsrfIsSameSite($referer)) {
            wanawanCsrfReject('referer=' . $referer);
        }
        // ไม่มีทั้ง Origin และ Referer: ไม่ใช่คำขอข้ามเว็บจากเบราว์เซอร์ (เช่น curl) จึงปล่อยผ่าน
    }

    /** ชั้นที่ 2: บังคับ token สำหรับ endpoint สำคัญ */
    function wanawanCsrfRequireToken(): void {
        $sent = (string)($_POST['csrf_token'] ?? $_SERVER['HTTP_X_CSRF_TOKEN'] ?? '');
        $expected = (session_status() === PHP_SESSION_ACTIVE) ? (string)($_SESSION['csrf_token'] ?? '') : '';
        if ($expected === '' || $sent === '' || !hash_equals($expected, $sent)) {
            wanawanCsrfReject('invalid token');
        }
    }
}

wanawanCsrfCheckOrigin();
