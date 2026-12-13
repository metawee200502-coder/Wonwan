<?php
/**
 * ทดสอบสิทธิ์และความปลอดภัยแบบเร็วทุก role (รันจาก command line เท่านั้น)
 *
 *   php tests/role_smoke_test.php [base_url]
 *   ตัวอย่าง: php tests/role_smoke_test.php http://wanawan_project.test
 *
 * สิ่งที่ทำ:
 *   1. สร้างบัญชีทดสอบชั่วคราว 4 role (reader, shop_admin, publisher_admin, super_admin)
 *      ผูก shop_admin กับร้าน id ต่ำสุด และ publisher_admin กับสำนักพิมพ์ id ต่ำสุด
 *   2. ล็อกอินทุกบัญชีผ่านหน้าเว็บจริง (รวมถึง CSRF token)
 *   3. เปิดทุกหน้าใน pages/ และ admin/ ด้วยทุก role + ผู้ที่ไม่ได้ล็อกอิน แล้วตรวจว่า
 *      - ไม่มี HTTP 500 หรือข้อความ PHP error
 *      - ทุกฟอร์ม POST มี CSRF token
 *      - หน้าแอดมินเปิดได้เฉพาะ super_admin
 *   4. ตรวจว่าไฟล์ภายใน/ไฟล์ส่วนตัวเปิดตรงไม่ได้ และ POST ที่ไม่มี token ถูกปฏิเสธ
 *   5. ลบบัญชีทดสอบและข้อมูลที่เกี่ยวข้องทั้งหมด (แม้สคริปต์จะหยุดกลางทาง)
 *
 * ใช้กับเครื่องพัฒนาหรือ staging เท่านั้น ห้ามรันกับฐานข้อมูลจริง
 * exit code 0 = ผ่านทั้งหมด, 1 = มีข้อที่ไม่ผ่าน
 */

if (PHP_SAPI !== 'cli') {
    http_response_code(404);
    exit();
}

require_once __DIR__ . '/../config/config.php';

$base = rtrim($argv[1] ?? 'http://wanawan_project.test', '/');
$root = dirname(__DIR__);
$password = 'RoleTest#' . bin2hex(random_bytes(4));
$prefix = 'roletest_' . bin2hex(random_bytes(3)) . '_';
$cookieDir = sys_get_temp_dir() . DIRECTORY_SEPARATOR . $prefix . 'cookies';
@mkdir($cookieDir, 0700, true);

$failures = [];
$checks = 0;

function fail(string $msg): void
{
    global $failures;
    $failures[] = $msg;
}
function check(bool $ok, string $msg): void
{
    global $checks;
    $checks++;
    if (!$ok) {
        fail($msg);
    }
}

/** ส่งคำขอ HTTP คืน [status, body, headers] */
function http(string $method, string $url, ?string $jar = null, array $post = null, array $headers = []): array
{
    $ch = curl_init($url);
    curl_setopt_array($ch, [
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_FOLLOWLOCATION => false,
        CURLOPT_HEADER => true,
        CURLOPT_TIMEOUT => 30,
        CURLOPT_CUSTOMREQUEST => $method,
        CURLOPT_HTTPHEADER => $headers
    ]);
    if ($jar) {
        curl_setopt($ch, CURLOPT_COOKIEJAR, $jar);
        curl_setopt($ch, CURLOPT_COOKIEFILE, $jar);
    }
    if ($post !== null) {
        curl_setopt($ch, CURLOPT_POSTFIELDS, http_build_query($post));
    }
    $raw = curl_exec($ch);
    if ($raw === false) {
        return [0, curl_error($ch), ''];
    }
    $status = (int) curl_getinfo($ch, CURLINFO_RESPONSE_CODE);
    $hsize = (int) curl_getinfo($ch, CURLINFO_HEADER_SIZE);
    curl_close($ch);
    return [$status, substr($raw, $hsize), substr($raw, 0, $hsize)];
}

function csrfFromJar(string $jar): string
{
    foreach (@file($jar) ?: [] as $line) {
        $p = explode("\t", trim($line));
        if (count($p) >= 7 && $p[5] === 'wanawan_csrf') {
            return $p[6];
        }
    }
    return '';
}

// ── ลบข้อมูลทดสอบเสมอ ─────────────────────────────────────────────
$createdIds = [];
$cleanup = function () use (&$createdIds, $pdo, $cookieDir) {
    if ($createdIds) {
        $in = implode(',', array_map('intval', $createdIds));
        foreach (
            [
                "DELETE FROM shop_staff WHERE user_id IN ($in)",
                "DELETE FROM publisher_staff WHERE user_id IN ($in)",
                "DELETE FROM live_support_sessions WHERE user_id IN ($in)",
                "DELETE FROM users WHERE user_id IN ($in)"
            ]
            as $sql
        ) {
            try {
                $pdo->exec($sql);
            } catch (Throwable $e) {
                /* ตารางอาจไม่มีในบางเวอร์ชัน */
            }
        }
        $createdIds = [];
    }
    try {
        $pdo->exec('DELETE FROM login_attempts WHERE attempted_at > NOW() - INTERVAL 1 HOUR');
    } catch (Throwable $e) {
    }
    foreach (glob($cookieDir . '/*') ?: [] as $f) {
        @unlink($f);
    }
    @rmdir($cookieDir);
};
register_shutdown_function($cleanup);

// ── 1. สร้างบัญชีทดสอบ ──────────────────────────────────────────────
$shopId = (int) $pdo->query("SELECT MIN(shop_id) FROM shops WHERE status = 'approved'")->fetchColumn();
$pubId = (int) $pdo->query("SELECT MIN(publisher_id) FROM publishers WHERE status = 'approved'")->fetchColumn();
$roles = ['reader' => 'reader', 'shop' => 'shop_admin', 'publisher' => 'publisher_admin', 'admin' => 'super_admin'];
$accounts = [];
$hash = password_hash($password, PASSWORD_DEFAULT);
foreach ($roles as $key => $role) {
    $email = $prefix . $key . '@example.test';
    $pdo->prepare(
        'INSERT INTO users (email, username, password_hash, role, display_name) VALUES (?, ?, ?, ?, ?)'
    )->execute([$email, $prefix . $key, $hash, $role, 'Role Test ' . $key]);
    $id = (int) $pdo->lastInsertId();
    $createdIds[] = $id;
    $accounts[$key] = ['email' => $email, 'id' => $id, 'jar' => $cookieDir . "/$key.txt"];
}
if ($shopId) {
    $pdo->prepare("INSERT INTO shop_staff (user_id, shop_id, staff_role) VALUES (?, ?, 'owner')")->execute([
        $accounts['shop']['id'],
        $shopId
    ]);
}
if ($pubId) {
    $pdo->prepare("INSERT INTO publisher_staff (user_id, publisher_id, staff_role) VALUES (?, ?, 'owner')")->execute([
        $accounts['publisher']['id'],
        $pubId
    ]);
}

// ── 2. ล็อกอิน ──────────────────────────────────────────────────────
$origin = ['Origin: ' . $base];
$jarAnon = $cookieDir . '/anon.txt';
http('GET', "$base/pages/home.php", $jarAnon);
foreach ($accounts as $key => $acc) {
    http('GET', "$base/pages/login.php", $acc['jar']);
    $token = csrfFromJar($acc['jar']);
    check($token !== '', "[$key] หน้า login ไม่ได้ตั้ง cookie wanawan_csrf");
    [$st, , $hdr] = http(
        'POST',
        "$base/process/process_login.php",
        $acc['jar'],
        ['email' => $acc['email'], 'password' => $password, '_wanawan_csrf' => $token],
        $origin
    );
    $loc = preg_match('/^Location:\s*(\S+)/mi', $hdr, $m) ? $m[1] : '';
    check($st === 302 && !str_contains($loc, 'error='), "[$key] ล็อกอินไม่สำเร็จ (HTTP $st → $loc)");
}

// ── 3. เปิดทุกหน้า ──────────────────────────────────────────────────
// ข้ามหน้าที่ทำงานทันทีเมื่อเปิด (ลบ/ออกจากระบบ/ส่งออกไฟล์ ฯลฯ)
$skip =
    '/(delete|remove|logout|export|callback|disconnect|cancel|confirm|approve|reject|toggle|mark_|clear|reset|secure_file|line_|google_|send|process_|upload|download|print|receipt_pdf)/i';
$pages = [];
foreach (['pages', 'admin'] as $dir) {
    foreach (glob("$root/$dir/*.php") as $file) {
        $rel = $dir . '/' . basename($file);
        if (!preg_match($skip, basename($file))) {
            $pages[] = $rel;
        }
    }
}
sort($pages);

$who = ['anon' => $jarAnon] + array_map(fn($a) => $a['jar'], $accounts);
$errorPattern = '/(Fatal error|Parse error|Warning<\/b>:|Notice<\/b>:|Deprecated<\/b>:|Uncaught |SQLSTATE\[)/';
foreach ($pages as $page) {
    foreach ($who as $role => $jar) {
        [$st, $body] = http('GET', "$base/$page", $jar);
        check($st !== 500 && $st !== 0, "[$role] $page → HTTP $st");
        if (preg_match($errorPattern, $body, $m, PREG_OFFSET_CAPTURE)) {
            check(false, "[$role] $page มีข้อความ error: " . trim(strip_tags(substr($body, $m[0][1], 220))));
        } else {
            check(true, '');
        }
        if ($st === 200) {
            $forms = preg_match_all('/<form\b[^>]*\bmethod\s*=\s*["\']?post\b[^>]*>/i', $body);
            $tokens = substr_count($body, 'name=_wanawan_csrf') + substr_count($body, 'name="_wanawan_csrf"');
            check($tokens >= $forms, "[$role] $page มีฟอร์ม POST $forms ฟอร์ม แต่มี token $tokens");
            // หน้าที่ส่งข้อมูลกลับ server (ฟอร์ม POST หรือ fetch) ต้องมี script เติม token
            if (
                stripos($body, '<html') !== false &&
                ($forms > 0 || preg_match('/fetch\(|XMLHttpRequest|\.submit\(\)/', $body))
            ) {
                check(str_contains($body, 'X-Wanawan-CSRF'), "[$role] $page ไม่มี script เติม CSRF token");
            }
        }
        if (str_starts_with($page, 'admin/') && $role !== 'admin') {
            check(
                $st !== 200 || !preg_match('/admin[-_]sidebar|sidebar-logout-form/i', $body),
                "[$role] เปิดหน้าแอดมิน $page ได้"
            );
        }
    }
}

// ── 4. ไฟล์ภายใน ไฟล์ส่วนตัว และ CSRF ──────────────────────────────
foreach (
    [
        '.git/config',
        'config/config.php.bak',
        'database/',
        'deploy_package/',
        'composer.json',
        'tests/role_smoke_test.php',
        'README.md'
    ]
    as $path
) {
    [$st] = http('GET', "$base/$path");
    check(in_array($st, [403, 404], true), "เปิด /$path ได้ (HTTP $st)");
}
$privateDirs = [
    'pages/uploads/id_documents',
    'pages/uploads/payment_slips',
    'pages/uploads/payments',
    'pages/uploads/chat',
    'pages/uploads/returns',
    'pages/uploads/qc',
    'uploads/id_documents',
    'uploads/payments',
    'uploads/publisher_documents',
    'uploads/returns',
    'uploads/qc',
    'uploads/disputes',
    'process/uploads/publisher_documents'
];
foreach ($privateDirs as $dir) {
    $file = null;
    foreach (glob("$root/$dir/*") ?: [] as $f) {
        if (is_file($f) && basename($f)[0] !== '.') {
            $file = basename($f);
            break;
        }
    }
    if (!$file) {
        continue;
    }
    [$st] = http('GET', "$base/$dir/" . rawurlencode($file));
    check($st === 403, "ผู้ที่ไม่ได้ล็อกอินเปิดไฟล์ส่วนตัว /$dir/$file ได้ (HTTP $st)");
    [$st] = http('GET', "$base/$dir/" . rawurlencode($file), $accounts['admin']['jar']);
    check($st === 200, "super_admin เปิด /$dir/$file ไม่ได้ (HTTP $st)");
}
$readerJar = $accounts['reader']['jar'];
$readerToken = csrfFromJar($readerJar);
[$st] = http('POST', "$base/pages/handlers/cart_handler.php", $readerJar, ['action' => 'count'], $origin);
check($st === 403, "POST ที่ไม่มี CSRF token ไม่ถูกปฏิเสธ (HTTP $st)");
[$st] = http(
    'POST',
    "$base/pages/handlers/cart_handler.php",
    $readerJar,
    ['action' => 'count'],
    array_merge($origin, ['X-Wanawan-CSRF: ' . $readerToken])
);
check($st !== 403, "POST ที่มี CSRF token ถูกต้องกลับถูกปฏิเสธ (HTTP $st)");
[$st] = http(
    'POST',
    "$base/pages/handlers/cart_handler.php",
    $readerJar,
    ['action' => 'count'],
    ['Origin: https://evil.example', 'X-Wanawan-CSRF: ' . $readerToken]
);
check($st === 403, "POST จากเว็บอื่นไม่ถูกปฏิเสธ (HTTP $st)");
[$st, , $hdr] = http('GET', "$base/process/logout.php", $readerJar);
check(!str_contains($hdr, 'login.php'), 'logout ผ่าน GET ยังทำงาน');

// ── สรุป ────────────────────────────────────────────────────────────
$cleanup();
printf("หน้า: %d × %d role, ตรวจทั้งหมด %d ข้อ\n", count($pages), count($who), $checks);
if ($failures) {
    echo 'ไม่ผ่าน ' . count($failures) . " ข้อ:\n";
    foreach (array_unique($failures) as $f) {
        echo "  - $f\n";
    }
    exit(1);
}
echo "ผ่านทั้งหมด\n";
exit(0);
