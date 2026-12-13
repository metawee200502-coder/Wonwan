<?php
/**
 * ป้องกัน CSRF (Cross-Site Request Forgery)
 * ─────────────────────────────────────────────────────────────
 * ชั้นที่ 1 (อัตโนมัติ ทุกหน้าที่โหลด config.php):
 *   คำขอที่แก้ไขข้อมูล (POST/PUT/PATCH/DELETE) ต้องมาจากเว็บเราเอง
 *   ตรวจจาก header Origin (หรือ Referer ถ้าไม่มี Origin) ตามแนวทาง OWASP
 *   ทำงานร่วมกับ session cookie แบบ SameSite=Lax ใน config/headers.php
 *
 * ชั้นที่ 2 (อัตโนมัติ ทุกหน้าที่โหลด config.php): CSRF token แบบ double-submit cookie
 *   - cookie wanawan_csrf เก็บ token สุ่ม 64 ตัวอักษร (ถ้าหน้าส่ง output ก่อนโหลด config, script จะตั้ง cookie แทน)
 *   - ทุก <form method="post"> ในหน้า HTML ถูกเติม <input name="_wanawan_csrf"> ให้อัตโนมัติ
 *   - script ที่ฉีดใน <head> เติม header X-Wanawan-CSRF ให้ fetch/XMLHttpRequest ที่ส่งไปเว็บเดียวกัน
 *     และเติม input ให้ฟอร์มที่ JS สร้างขึ้นทีหลัง (ตอน submit)
 *   - คำขอ POST/PUT/PATCH/DELETE ที่ token ไม่ตรงกับ cookie ถูกปฏิเสธ 403
 *   ปรับโหมดได้ด้วย 'csrf_token_mode' => 'log' ใน config/db.local.php (enforce | log | off)
 *   token ของแต่ละหน้าเดิม (csrf_token ใน session) ยังทำงานตามเดิม ไม่ชนกัน
 *
 * ถ้ามี endpoint ที่ต้องรับ POST จากเว็บภายนอกจริงๆ (เช่น webhook ของ payment gateway)
 * ให้ define('WANAWAN_CSRF_SKIP_ORIGIN', true) ก่อน require config.php แล้วตรวจลายเซ็นของ webhook เอง
 */

if (!function_exists('wanawanCsrfToken')) {
    /** token ของเบราว์เซอร์นี้ (เก็บใน cookie wanawan_csrf สร้างครั้งแรกเมื่อเรียกใช้) */
    function wanawanCsrfToken(?bool &$stored = null): string
    {
        static $token = null,
            $isStored = false;
        if ($token === null) {
            $cookie = (string) ($_COOKIE['wanawan_csrf'] ?? '');
            if (preg_match('/^[a-f0-9]{64}$/', $cookie)) {
                $token = $cookie;
                $isStored = true;
            } else {
                $token = bin2hex(random_bytes(32));
                $isStored = wanawanCsrfStoreCookie($token);
            }
        }
        $stored = $isStored;
        return $token;
    }

    /** ตั้ง cookie (ไม่เป็น HttpOnly เพื่อให้ script ตั้งแทนได้ ถ้าหน้านั้นส่ง output ก่อนโหลด config) */
    function wanawanCsrfStoreCookie(string $token): bool
    {
        if (PHP_SAPI !== 'cli' && !headers_sent()) {
            $https =
                (!empty($_SERVER['HTTPS']) && strtolower((string) $_SERVER['HTTPS']) !== 'off') ||
                strtolower((string) ($_SERVER['HTTP_X_FORWARDED_PROTO'] ?? '')) === 'https';
            setcookie('wanawan_csrf', $token, [
                'expires' => time() + 60 * 60 * 24 * 30,
                'path' => '/',
                'secure' => $https,
                'httponly' => false,
                'samesite' => 'Lax'
            ]);
            $_COOKIE['wanawan_csrf'] = $token;
            return true;
        }
        return false;
    }

    /** hidden input สำหรับใส่ในฟอร์มเอง (ปกติไม่ต้องใช้ เพราะเติมให้อัตโนมัติ) */
    function wanawanCsrfField(): string
    {
        return '<input type="hidden" name="_wanawan_csrf" value="' .
            htmlspecialchars(wanawanCsrfToken(), ENT_QUOTES, 'UTF-8') .
            '">';
    }

    /** โหมด: constant WANAWAN_CSRF_TOKEN_MODE > env > 'csrf_token_mode' ใน config/db.local.php > enforce */
    function wanawanCsrfMode(): string
    {
        static $mode = null;
        if ($mode !== null) {
            return $mode;
        }
        $mode = defined('WANAWAN_CSRF_TOKEN_MODE')
            ? (string) WANAWAN_CSRF_TOKEN_MODE
            : (string) getenv('WANAWAN_CSRF_TOKEN_MODE');
        if ($mode === '' && is_file(__DIR__ . '/db.local.php')) {
            $cfg = require __DIR__ . '/db.local.php';
            if (is_array($cfg)) {
                $mode = (string) ($cfg['csrf_token_mode'] ?? '');
            }
        }
        $mode = strtolower(trim($mode));
        return $mode = in_array($mode, ['enforce', 'log', 'off'], true) ? $mode : 'enforce';
    }

    /** token ที่ส่งมากับคำขอตรงกับ cookie หรือไม่ */
    function wanawanCsrfTokenValid(): bool
    {
        $cookie = (string) ($_COOKIE['wanawan_csrf'] ?? '');
        $sent = (string) ($_SERVER['HTTP_X_WANAWAN_CSRF'] ?? ($_POST['_wanawan_csrf'] ?? ''));
        return preg_match('/^[a-f0-9]{64}$/', $cookie) === 1 && $sent !== '' && hash_equals($cookie, $sent);
    }

    /** body ใหญ่เกิน post_max_size: PHP ทิ้งข้อมูลทั้งหมดแล้ว ให้หน้าเดิมแสดง error ของมันเอง */
    function wanawanCsrfBodyDiscarded(): bool
    {
        $len = (int) ($_SERVER['CONTENT_LENGTH'] ?? 0);
        $max = ini_get('post_max_size');
        if ($len <= 0 || !$max) {
            return false;
        }
        $unit = strtolower(substr($max, -1));
        $bytes = (int) $max * ($unit === 'g' ? 1073741824 : ($unit === 'm' ? 1048576 : ($unit === 'k' ? 1024 : 1)));
        return $bytes > 0 && $len > $bytes && empty($_POST);
    }

    /** script ที่ฉีดใน <head>: เติม token ให้ fetch/XHR/ฟอร์มที่สร้างด้วย JS */
    function wanawanCsrfClientScript(string $token, bool $cookieStored = true): string
    {
        $setCookie = $cookieStored
            ? ''
            : 'if(document.cookie.indexOf("wanawan_csrf=")<0)document.cookie="wanawan_csrf="+t+";path=/;max-age=2592000;samesite=lax"+(location.protocol==="https:"?";secure":"");';
        return '<meta name="wanawan-csrf" content="' .
            $token .
            '">' .
            '<script>(function(){var t="' .
            $token .
            '",n="_wanawan_csrf",h="X-Wanawan-CSRF";' .
            $setCookie .
            'function same(u){try{return new URL(u,location.href).origin===location.origin}catch(e){return false}}' .
            'function unsafe(m){return !/^(GET|HEAD|OPTIONS)$/i.test(m||"GET")}' .
            'var f=window.fetch;if(f){window.fetch=function(i,o){try{var r=(typeof Request!=="undefined"&&i instanceof Request)?i:null,' .
            'u=r?r.url:String(i),m=(o&&o.method)||(r&&r.method)||"GET";if(unsafe(m)&&same(u)){o=Object.assign({},o||{});' .
            'var hd=new Headers(o.headers||(r?r.headers:undefined));hd.set(h,t);o.headers=hd}}catch(e){}return f.call(this,i,o)}}' .
            'if(window.XMLHttpRequest){var X=XMLHttpRequest.prototype,xo=X.open,xs=X.send;' .
            'X.open=function(m,u){this.__wcsrf=[m,u];return xo.apply(this,arguments)};' .
            'X.send=function(){try{var w=this.__wcsrf;if(w&&unsafe(w[0])&&same(w[1]))this.setRequestHeader(h,t)}catch(e){}return xs.apply(this,arguments)}}' .
            'function add(fm){try{if(!fm||String(fm.method).toLowerCase()!=="post"||!same(fm.action||location.href))return;' .
            'var x=fm.querySelector("input[name="+n+"]");if(x){x.value=t;return}var i=document.createElement("input");' .
            'i.type="hidden";i.name=n;i.value=t;fm.appendChild(i)}catch(e){}}' .
            'document.addEventListener("submit",function(e){add(e.target)},true);' .
            'var P=HTMLFormElement.prototype,ps=P.submit;P.submit=function(){add(this);return ps.apply(this,arguments)};' .
            'if(P.requestSubmit){var rs=P.requestSubmit;P.requestSubmit=function(){add(this);return rs.apply(this,arguments)}}' .
            '})();</script>';
    }

    /** output buffer: เติม token ในฟอร์ม POST และ script ใน <head> ของทุกหน้า HTML */
    function wanawanCsrfInjectOutput(string $html, int $phase = 0): string
    {
        static $headDone = false;
        if ($html === '') {
            return $html;
        }
        foreach (headers_list() as $hdr) {
            if (stripos($hdr, 'content-type:') === 0 && stripos($hdr, 'text/html') === false) {
                return $html;
            }
        }
        $trim = ltrim($html);
        if ($trim === '' || $trim[0] === '{' || $trim[0] === '[') {
            return $html;
        }
        if (
            stripos($html, '<form') === false &&
            stripos($html, '<head') === false &&
            stripos($html, '<body') === false
        ) {
            return $html;
        }

        $token = wanawanCsrfToken($stored);
        // ค่า attribute ไม่มีเครื่องหมายคำพูด (token เป็นเลขฐาน 16) จึงปลอดภัยแม้ฟอร์มอยู่ในสตริงของ JS
        $field = '<input type=hidden name=_wanawan_csrf value=' . $token . '>';
        $html = preg_replace('/<form\b[^>]*\bmethod\s*=\s*["\']?post\b[^>]*>/i', '$0' . $field, $html) ?? $html;

        // ใส่ script เฉพาะหน้าที่เปิดในเบราว์เซอร์ (ไม่ใส่ใน HTML ที่ fetch มาแปะ)
        $dest = strtolower((string) ($_SERVER['HTTP_SEC_FETCH_DEST'] ?? ''));
        if (!$headDone && ($dest === '' || $dest === 'document' || $dest === 'iframe')) {
            $script = wanawanCsrfClientScript($token, $stored);
            $out = preg_replace('/<head\b[^>]*>/i', '$0' . $script, $html, 1, $n);
            if (!$n) {
                $out = preg_replace('/<body\b[^>]*>/i', '$0' . $script, $html, 1, $n);
            }
            // หน้าที่พิมพ์ <head> ก่อนโหลด config: วาง script ไว้ต้น output ส่วนที่เหลือ
            if (!$n && headers_sent() && $trim[0] === '<' && stripos($trim, '<?xml') !== 0) {
                $out = $script . $html;
                $n = 1;
            }
            if ($n && $out !== null) {
                $html = $out;
                $headDone = true;
            }
        }
        return $html;
    }
    /** host[:port] ของ URL แบบตัวพิมพ์เล็ก หรือ '' ถ้าแยกไม่ได้ */
    function wanawanCsrfUrlHost(string $url): string
    {
        $parts = parse_url($url);
        if (!is_array($parts) || empty($parts['host'])) {
            return '';
        }
        return strtolower($parts['host']) . (isset($parts['port']) ? ':' . $parts['port'] : '');
    }

    /** host ของเว็บเราเอง (รองรับ reverse proxy / ngrok ที่ส่ง X-Forwarded-Host) */
    function wanawanCsrfAllowedHosts(): array
    {
        $hosts = [];
        foreach (
            [$_SERVER['HTTP_HOST'] ?? '', explode(',', (string) ($_SERVER['HTTP_X_FORWARDED_HOST'] ?? ''))[0]]
            as $h
        ) {
            $h = strtolower(trim((string) $h));
            if ($h === '') {
                continue;
            }
            $hosts[] = $h;
            // เทียบได้ทั้งแบบมีและไม่มี port มาตรฐาน
            $hosts[] = preg_replace('/:(80|443)$/', '', $h);
        }
        return array_values(array_unique($hosts));
    }

    function wanawanCsrfIsSameSite(string $url): bool
    {
        $host = wanawanCsrfUrlHost($url);
        if ($host === '') {
            return false;
        }
        $allowed = wanawanCsrfAllowedHosts();
        return in_array($host, $allowed, true) || in_array(preg_replace('/:(80|443)$/', '', $host), $allowed, true);
    }

    function wanawanCsrfWantsJson(): bool
    {
        $uri = (string) ($_SERVER['REQUEST_URI'] ?? '');
        return str_contains($uri, '/api/') ||
            str_contains($uri, '/handlers/') ||
            str_contains(strtolower((string) ($_SERVER['HTTP_ACCEPT'] ?? '')), 'application/json') ||
            strtolower((string) ($_SERVER['HTTP_X_REQUESTED_WITH'] ?? '')) === 'xmlhttprequest';
    }

    function wanawanCsrfReject(string $reason): void
    {
        error_log(
            '[csrf] blocked ' .
                ($_SERVER['REQUEST_METHOD'] ?? '') .
                ' ' .
                ($_SERVER['REQUEST_URI'] ?? '') .
                ' — ' .
                $reason
        );
        http_response_code(403);
        $message = 'คำขอไม่ถูกต้องหรือหมดอายุ กรุณารีเฟรชหน้าแล้วลองใหม่อีกครั้ง';
        if (wanawanCsrfWantsJson()) {
            if (!headers_sent()) {
                header('Content-Type: application/json; charset=utf-8');
            }
            echo json_encode(
                ['ok' => false, 'success' => false, 'error' => $message, 'message' => $message],
                JSON_UNESCAPED_UNICODE
            );
        } else {
            if (!headers_sent()) {
                header('Content-Type: text/html; charset=UTF-8');
            }
            echo '<!DOCTYPE html><meta charset="utf-8"><title>403</title><p style="font-family:sans-serif;text-align:center;margin-top:3rem">' .
                htmlspecialchars($message, ENT_QUOTES, 'UTF-8') .
                '</p>';
        }
        exit();
    }

    /** ชั้นที่ 1: คำขอที่แก้ไขข้อมูลต้องมาจากเว็บเดียวกัน */
    function wanawanCsrfCheckOrigin(): void
    {
        if (PHP_SAPI === 'cli') {
            return;
        }
        if (defined('WANAWAN_CSRF_SKIP_ORIGIN') && WANAWAN_CSRF_SKIP_ORIGIN) {
            return;
        }
        $method = strtoupper((string) ($_SERVER['REQUEST_METHOD'] ?? 'GET'));
        if (in_array($method, ['GET', 'HEAD', 'OPTIONS'], true)) {
            return;
        }

        $origin = trim((string) ($_SERVER['HTTP_ORIGIN'] ?? ''));
        if ($origin !== '') {
            if ($origin === 'null' || !wanawanCsrfIsSameSite($origin)) {
                wanawanCsrfReject('origin=' . $origin);
            }
        } else {
            // เบราว์เซอร์เก่าบางตัวไม่ส่ง Origin: ใช้ Referer แทน
            $referer = trim((string) ($_SERVER['HTTP_REFERER'] ?? ''));
            if ($referer !== '' && !wanawanCsrfIsSameSite($referer)) {
                wanawanCsrfReject('referer=' . $referer);
            }
        }
        // ไม่มีทั้ง Origin และ Referer: ตรวจด้วย token ด้านล่างแทน

        // ชั้นที่ 2: token ต้องตรงกับ cookie
        $mode = wanawanCsrfMode();
        if ($mode === 'off' || wanawanCsrfBodyDiscarded() || wanawanCsrfTokenValid()) {
            return;
        }
        if ($mode === 'log') {
            error_log('[csrf] missing/invalid token (log mode) ' . $method . ' ' . ($_SERVER['REQUEST_URI'] ?? ''));
            return;
        }
        wanawanCsrfReject('invalid token');
    }

    /** บังคับ token เสมอ (ไม่สนโหมด log/off) สำหรับ endpoint สำคัญ */
    function wanawanCsrfRequireToken(): void
    {
        if (!wanawanCsrfTokenValid()) {
            wanawanCsrfReject('invalid token');
        }
    }
}

wanawanCsrfCheckOrigin();

if (PHP_SAPI !== 'cli' && wanawanCsrfMode() !== 'off' && !defined('WANAWAN_CSRF_NO_INJECT')) {
    wanawanCsrfToken(); // ตั้ง cookie ก่อนมี output
    ob_start('wanawanCsrfInjectOutput');
}
