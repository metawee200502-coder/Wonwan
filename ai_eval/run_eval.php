<?php
/**
 * ทดสอบระบบ AI ของ Wonwan (Mood Match, Book Genome, Digital Twin) แบบอัตโนมัติ
 *
 * วิธีใช้ (รันจากโฟลเดอร์โปรเจกต์):
 *   php ai_eval/run_eval.php                 รันทุกส่วน
 *   php ai_eval/run_eval.php --only=mood     รันเฉพาะส่วน (mood | genome | analyze | twin)
 *   php ai_eval/run_eval.php --limit=3       ทดลองรันแค่ 3 รายการต่อส่วน
 *
 * สคริปต์ส่งคำขอไปที่เว็บที่รันอยู่บนเครื่อง (เหมือนผู้ใช้กดใช้งานจริง)
 * แล้วบันทึกคำตอบ เวลาตอบสนอง และผลตรวจอัตโนมัติลงไฟล์ CSV ใน ai_eval/results/
 * สคริปต์ไม่แก้ไขโค้ดเดิม และอ่านฐานข้อมูลอย่างเดียว
 * (ยกเว้น Digital Twin ที่ระบบจะบันทึกประวัติแชตของบัญชีทดสอบตามปกติ)
 */
declare(strict_types=1);

if (PHP_SAPI !== 'cli') {
    http_response_code(403);
    exit('Run from command line only');
}
mb_internal_encoding('UTF-8');

$evalDir = __DIR__;
$configPath = $evalDir . '/eval_config.php';
if (!is_file($configPath)) {
    fwrite(STDERR, "ไม่พบ ai_eval/eval_config.php — คัดลอก eval_config.example.php เป็น eval_config.php แล้วแก้ค่าก่อน\n");
    exit(1);
}
$cfg = require $configPath;
$cfg += [
    'num_books' => 10,
    'genome_repeats' => 2,
    'analyze_repeats' => 3,
    'delay_seconds' => 2.0,
    'timeout_seconds' => 60
];
$base = rtrim((string) $cfg['base_url'], '/');

$opts = getopt('', ['only::', 'limit::']);
$only = isset($opts['only'])
    ? array_map('trim', explode(',', (string) $opts['only']))
    : ['mood', 'genome', 'analyze', 'twin'];
$limit = isset($opts['limit']) ? max(1, (int) $opts['limit']) : PHP_INT_MAX;

// DigitalTwin helper functions (pure functions, no side effects) — reuse the system's own logic
require_once dirname($evalDir) . '/config/digital_twin.php';

$pdo = new PDO((string) $cfg['db_dsn'], (string) ($cfg['db_user'] ?? ''), (string) ($cfg['db_pass'] ?? ''));
$pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);

$runId = date('Ymd_His');
$outDir = $evalDir . '/results/' . $runId;
if (!is_dir($outDir) && !mkdir($outDir, 0777, true)) {
    fwrite(STDERR, "สร้างโฟลเดอร์ผลลัพธ์ไม่ได้: $outDir\n");
    exit(1);
}
$cookieFile = $outDir . '/.cookies.txt';

// ---------------------------------------------------------------- helpers
function logLine(string $msg): void
{
    fwrite(STDOUT, '[' . date('H:i:s') . "] $msg\n");
}

function readCsv(string $path): array
{
    $fh = fopen($path, 'r');
    if (!$fh) {
        throw new RuntimeException("อ่านไฟล์ไม่ได้: $path");
    }
    $header = fgetcsv($fh, 0, ',', '"', '');
    $header[0] = preg_replace('/^\xEF\xBB\xBF/', '', (string) $header[0]);
    $rows = [];
    while (($r = fgetcsv($fh, 0, ',', '"', '')) !== false) {
        if ($r === [null] || $r === []) {
            continue;
        }
        $rows[] = array_combine($header, array_pad($r, count($header), ''));
    }
    fclose($fh);
    return $rows;
}

final class CsvOut
{
    private $fh;
    private array $cols;
    public function __construct(string $path, array $cols)
    {
        $this->fh = fopen($path, 'w');
        fwrite($this->fh, "\xEF\xBB\xBF"); // BOM so Excel shows Thai correctly
        $this->cols = $cols;
        fputcsv($this->fh, $cols, ',', '"', '');
    }
    public function add(array $row): void
    {
        $line = [];
        foreach ($this->cols as $c) {
            $v = $row[$c] ?? '';
            if (is_bool($v)) {
                $v = $v ? 1 : 0;
            }
            if (is_array($v)) {
                $v = json_encode($v, JSON_UNESCAPED_UNICODE);
            }
            $line[] = (string) $v;
        }
        fputcsv($this->fh, $line, ',', '"', '');
        fflush($this->fh);
    }
    public function close(): void
    {
        fclose($this->fh);
    }
}

/** @return array{status:int, body:string, json:?array, ms:int, error:string} */
function csrfTokenFromJar(string $cookieFile): string
{
    foreach (@file($cookieFile) ?: [] as $line) {
        $p = explode("\t", trim($line));
        if (count($p) >= 7 && $p[5] === 'wanawan_csrf') {
            return $p[6];
        }
    }
    return '';
}

function http(string $method, string $url, $body, string $cookieFile, int $timeout, bool $json = true): array
{
    $ch = curl_init($url);
    $headers = [];
    if ($body !== null) {
        if ($json) {
            $body = json_encode($body, JSON_UNESCAPED_UNICODE);
            $headers[] = 'Content-Type: application/json';
        } else {
            $body = http_build_query($body);
        }
    }
    // เว็บตรวจ CSRF token: ใช้ token จาก cookie wanawan_csrf (ขอหน้า login ครั้งแรกเพื่อให้ได้ cookie)
    if ($method !== 'GET') {
        $token = csrfTokenFromJar($cookieFile);
        if ($token === '') {
            http(
                'GET',
                preg_replace('#^(https?://[^/]+).*$#', '$1', $url) . '/pages/login.php',
                null,
                $cookieFile,
                $timeout
            );
            $token = csrfTokenFromJar($cookieFile);
        }
        if ($token !== '') {
            $headers[] = 'X-Wanawan-CSRF: ' . $token;
        }
    }
    curl_setopt_array($ch, [
        CURLOPT_CUSTOMREQUEST => $method,
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_FOLLOWLOCATION => false,
        CURLOPT_TIMEOUT => $timeout,
        CURLOPT_COOKIEJAR => $cookieFile,
        CURLOPT_COOKIEFILE => $cookieFile,
        CURLOPT_HTTPHEADER => $headers
    ]);
    if ($body !== null) {
        curl_setopt($ch, CURLOPT_POSTFIELDS, $body);
    }
    $t0 = microtime(true);
    $raw = curl_exec($ch);
    $ms = (int) round((microtime(true) - $t0) * 1000);
    $status = (int) curl_getinfo($ch, CURLINFO_RESPONSE_CODE);
    $err = curl_error($ch);
    curl_close($ch);
    $raw = $raw === false ? '' : (string) $raw;
    $decoded = json_decode(preg_replace('/^\xEF\xBB\xBF/', '', $raw), true);
    return [
        'status' => $status,
        'body' => $raw,
        'json' => is_array($decoded) ? $decoded : null,
        'ms' => $ms,
        'error' => $err
    ];
}

function pause(array $cfg): void
{
    usleep((int) round((float) $cfg['delay_seconds'] * 1_000_000));
}

/** Book ids linked in an AI reply (markdown links to book_detail.php) */
function linkedBookIds(string $text): array
{
    preg_match_all('#book_detail\.php\?[^)\s"\']*?\bid=(\d+)#u', $text, $m);
    return array_values(array_unique(array_map('intval', $m[1])));
}

function bookRows(PDO $pdo, array $ids): array
{
    if (!$ids) {
        return [];
    }
    $in = implode(',', array_fill(0, count($ids), '?'));
    $st = $pdo->prepare("SELECT book_id, title, author, category, price, status FROM books WHERE book_id IN ($in)");
    $st->execute(array_values($ids));
    $out = [];
    foreach ($st->fetchAll(PDO::FETCH_ASSOC) as $r) {
        $out[(int) $r['book_id']] = $r;
    }
    return $out;
}

function errorText(array $res): string
{
    if ($res['error'] !== '') {
        return 'curl: ' . $res['error'];
    }
    if (($res['json']['ok'] ?? null) === true) {
        return '';
    }
    return (string) ($res['json']['message'] ??
        'HTTP ' . $res['status'] . ' ' . mb_strimwidth(strip_tags($res['body']), 0, 200, '…'));
}

/** Test books: available, with synopsis, spread across categories, deterministic order */
function pickTestBooks(PDO $pdo, int $n): array
{
    $rows = $pdo
        ->query(
            "SELECT book_id, title, author, category, synopsis, price, condition_level, defects_detail
                         FROM books WHERE status='available' AND stock_quantity>0 AND synopsis IS NOT NULL AND synopsis<>''
                         ORDER BY book_id"
        )
        ->fetchAll(PDO::FETCH_ASSOC);
    $byCat = [];
    foreach ($rows as $r) {
        $byCat[(string) $r['category']][] = $r;
    }
    $picked = [];
    // round-robin across categories so tests cover different genres
    while (count($picked) < $n && $byCat) {
        foreach (array_keys($byCat) as $cat) {
            if (count($picked) >= $n) {
                break;
            }
            $picked[] = array_shift($byCat[$cat]);
            if (!$byCat[$cat]) {
                unset($byCat[$cat]);
            }
        }
    }
    return $picked;
}

// ---------------------------------------------------------------- preflight: is base_url really the website?
// A GET on the Mood Match handler answers 405 + JSON when the path is right (no Gemini call is made).
function siteOk(string $b, string $cookieFile): array
{
    $r = http('GET', "$b/pages/handlers/mood_match_api.php", null, $cookieFile, 15);
    return [$r['status'] === 405 && is_array($r['json']), $r];
}
[$okSite, $probe] = siteOk($base, $cookieFile);
if (!$okSite) {
    logLine(
        "base_url '$base' ใช้ไม่ได้ (HTTP {$probe['status']}" .
            ($probe['error'] ? ", {$probe['error']}" : '') .
            ') — กำลังลอง URL อื่น…'
    );
    $parts = parse_url($base) ?: [];
    $origin =
        ($parts['scheme'] ?? 'http') .
        '://' .
        ($parts['host'] ?? 'localhost') .
        (isset($parts['port']) ? ':' . $parts['port'] : '');
    $candidates = array_values(
        array_unique([
            $origin,
            "$origin/wanawan_project",
            "$origin/www/wanawan_project",
            'http://wanawan_project.test',
            'http://wanawan-project.test',
            'http://www.test',
            'http://localhost',
            'http://localhost/wanawan_project',
            'http://127.0.0.1',
            'http://127.0.0.1/wanawan_project'
        ])
    );
    $found = null;
    foreach ($candidates as $c) {
        if ($c === $base) {
            continue;
        }
        [$ok] = siteOk($c, $cookieFile);
        if ($ok) {
            $found = $c;
            break;
        }
    }
    if ($found === null) {
        fwrite(
            STDERR,
            "\nหาเว็บไม่เจอ ตรวจ 2 อย่าง:\n" .
                "1) เปิดหน้า Mood Match ในเบราว์เซอร์ แล้วดู URL บนแถบที่อยู่\n" .
                "   เช่น http://abc.test/pages/mood_match.php → ใส่ 'base_url' => 'http://abc.test'\n" .
                "2) Laragon / XAMPP ยังเปิดอยู่\n"
        );
        exit(1);
    }
    logLine("พบเว็บที่ $found — ใช้ URL นี้แทน (แนะนำให้แก้ base_url ใน eval_config.php เป็นค่านี้)");
    $base = $found;
}
logLine("เชื่อมต่อเว็บได้: $base");

// login check for Digital Twin (only when it will run)
$twinReady = false;
if (in_array('twin', $only, true)) {
    http(
        'POST',
        "$base/process/process_login.php",
        ['email' => $cfg['test_email'], 'password' => $cfg['test_password']],
        $cookieFile,
        (int) $cfg['timeout_seconds'],
        false
    );
    $chk = http('GET', "$base/pages/digital_twin.php?discover=1", null, $cookieFile, (int) $cfg['timeout_seconds']);
    if (preg_match('/csrf:\s*"([a-f0-9]+)"/i', $chk['body'])) {
        $twinReady = true;
        logLine('ล็อกอินบัญชีทดสอบสำเร็จ');
    } else {
        logLine(
            'ล็อกอินบัญชีทดสอบไม่สำเร็จ (HTTP ' .
                $chk['status'] .
                ') — ตรวจ test_email / test_password ใน eval_config.php จะข้ามส่วน Digital Twin'
        );
    }
}

$summary = [];
$testBooks = pickTestBooks($pdo, (int) $cfg['num_books']);
logLine(
    'หนังสือทดสอบ ' . count($testBooks) . ' เล่ม: ' . implode(', ', array_map(fn($b) => '#' . $b['book_id'], $testBooks))
);
file_put_contents($outDir . '/test_books.json', json_encode($testBooks, JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT));

// ================================================================ 1) MOOD MATCH
if (in_array('mood', $only, true)) {
    $inputs = array_slice(readCsv($evalDir . '/data/mood_inputs.csv'), 0, $limit);
    $out = new CsvOut($outDir . '/mood_match.csv', [
        'input_id',
        'mood_group',
        'input_text',
        'ok',
        'error',
        'latency_ms',
        'n_recommended',
        'count_ok_2_3',
        'recommended_ids',
        'recommended_titles',
        'recommended_categories',
        'all_in_given_catalog',
        'all_exist_in_db',
        'reply'
    ]);
    $n = 0;
    $ok = 0;
    $countOk = 0;
    $grounded = 0;
    $lat = [];
    foreach ($inputs as $i => $row) {
        $res = http(
            'POST',
            "$base/pages/handlers/mood_match_api.php",
            ['mood' => $row['text'], 'history' => []],
            $cookieFile,
            (int) $cfg['timeout_seconds']
        );
        $err = errorText($res);
        $reply = (string) ($res['json']['reply'] ?? '');
        $catalog = array_map('intval', array_keys((array) ($res['json']['books'] ?? [])));
        $ids = linkedBookIds($reply);
        $db = bookRows($pdo, $ids);
        $isOk = $err === '';
        $inCatalog = $ids && !array_diff($ids, $catalog);
        $inDb = $ids && count($db) === count($ids);
        $cOk = count($ids) >= 2 && count($ids) <= 3;
        $out->add([
            'input_id' => $row['input_id'],
            'mood_group' => $row['mood_group'],
            'input_text' => $row['text'],
            'ok' => $isOk,
            'error' => $err,
            'latency_ms' => $res['ms'],
            'n_recommended' => count($ids),
            'count_ok_2_3' => $cOk,
            'recommended_ids' => implode('|', $ids),
            'recommended_titles' => implode(' | ', array_map(fn($id) => $db[$id]['title'] ?? '?', $ids)),
            'recommended_categories' => implode(' | ', array_map(fn($id) => $db[$id]['category'] ?? '?', $ids)),
            'all_in_given_catalog' => $isOk ? $inCatalog : '',
            'all_exist_in_db' => $isOk ? $inDb : '',
            'reply' => $reply
        ]);
        $n++;
        if ($isOk) {
            $ok++;
            $lat[] = $res['ms'];
            $countOk += (int) $cOk;
            $grounded += (int) $inCatalog;
        }
        logLine(
            sprintf(
                'Mood %s (%d/%d) %s %dms แนะนำ %d เล่ม',
                $row['input_id'],
                $i + 1,
                count($inputs),
                $isOk ? 'OK' : 'ERR ' . $err,
                $res['ms'],
                count($ids)
            )
        );
        pause($cfg);
    }
    $out->close();
    $summary['mood'] = compact('n', 'ok', 'countOk', 'grounded') + ['latency' => $lat];
}

// ================================================================ 2) BOOK GENOME — search 12 books from reader DNA
if (in_array('genome', $only, true)) {
    $attn = readCsv($evalDir . '/data/genome_attention.csv');
    $profiles = [];
    $levels = [20, 50, 80];
    $k = 0;
    foreach ($levels as $pace) {
        foreach ($levels as $cx) {
            foreach ($levels as $tone) {
                $a = $attn[$k % count($attn)];
                $profiles[] = [
                    'profile_id' => sprintf('P%02d', ++$k),
                    'pace' => $pace,
                    'complexity' => $cx,
                    'tone' => $tone,
                    'attention_id' => $a['attention_id'],
                    'attention' => $a['attention']
                ];
            };
        };
    }
    $profiles = array_slice($profiles, 0, $limit);
    $out = new CsvOut($outDir . '/book_genome_search.csv', [
        'profile_id',
        'run',
        'pace',
        'complexity',
        'tone',
        'attention',
        'ok',
        'error',
        'latency_ms',
        'n_returned',
        'exactly_12',
        'returned_ids',
        'returned_titles',
        'returned_categories'
    ]);
    $n = 0;
    $ok = 0;
    $exact = 0;
    $lat = [];
    $byProfile = [];
    foreach ($profiles as $p) {
        for ($run = 1; $run <= (int) $cfg['genome_repeats']; $run++) {
            $payload = [
                'dna' => ['pace' => $p['pace'], 'complexity' => $p['complexity'], 'tone' => $p['tone']],
                'attention' => $p['attention'],
                'context' => ['time' => 'Evening', 'environment' => 'Home'] // fixed so only DNA/attention vary
            ];
            $res = http(
                'POST',
                "$base/pages/handlers/book_genome_search_api.php",
                $payload,
                $cookieFile,
                (int) $cfg['timeout_seconds']
            );
            $err = errorText($res);
            $books = (array) ($res['json']['books'] ?? []);
            $ids = array_values(array_unique(array_map(fn($b) => (int) ($b['book_id'] ?? 0), $books)));
            $db = bookRows($pdo, $ids);
            $isOk = $err === '';
            $out->add(
                $p + [
                    'run' => $run,
                    'ok' => $isOk,
                    'error' => $err,
                    'latency_ms' => $res['ms'],
                    'n_returned' => count($ids),
                    'exactly_12' => count($ids) === 12,
                    'returned_ids' => implode('|', $ids),
                    'returned_titles' => implode(' | ', array_map(fn($id) => $db[$id]['title'] ?? '?', $ids)),
                    'returned_categories' => implode(' | ', array_map(fn($id) => $db[$id]['category'] ?? '?', $ids))
                ]
            );
            $n++;
            if ($isOk) {
                $ok++;
                $lat[] = $res['ms'];
                $exact += (int) (count($ids) === 12);
                $byProfile[$p['profile_id']][] = $ids;
            }
            logLine(
                sprintf(
                    'Genome %s run%d %s %dms ได้ %d เล่ม',
                    $p['profile_id'],
                    $run,
                    $isOk ? 'OK' : 'ERR ' . $err,
                    $res['ms'],
                    count($ids)
                )
            );
            pause($cfg);
        }
    }
    $out->close();
    // consistency: Jaccard overlap between run 1 and run 2 of the same profile
    $jac = [];
    foreach ($byProfile as $runs) {
        if (count($runs) < 2) {
            continue;
        }
        $a = $runs[0];
        $b = $runs[1];
        $u = count(array_unique(array_merge($a, $b)));
        if ($u > 0) {
            $jac[] = count(array_intersect($a, $b)) / $u;
        }
    }
    $summary['genome'] = compact('n', 'ok', 'exact', 'jac') + ['latency' => $lat];
}

// ================================================================ 3) BOOK GENOME — analyze one target book
if (in_array('analyze', $only, true)) {
    $books = array_slice($testBooks, 0, $limit);
    $out = new CsvOut($outDir . '/book_genome_analyze.csv', [
        'book_id',
        'title',
        'category',
        'run',
        'ok',
        'error',
        'latency_ms',
        'schema_valid',
        'schema_problems',
        'book_id_match',
        'emotional_depth',
        'intellectual_rigor',
        'narrative_pace',
        'interiority',
        'tags',
        'insight_quote',
        'insight_text',
        'synopsis'
    ]);
    $n = 0;
    $ok = 0;
    $valid = 0;
    $match = 0;
    $lat = [];
    $metricRuns = [];
    $metricKeys = ['emotional_depth', 'intellectual_rigor', 'narrative_pace', 'interiority'];
    foreach ($books as $b) {
        for ($run = 1; $run <= (int) $cfg['analyze_repeats']; $run++) {
            $payload = [
                'target_book_id' => (int) $b['book_id'],
                'dna' => ['pace' => 50, 'complexity' => 50, 'tone' => 50],
                'attention' => 'อยากรู้ว่าเล่มนี้เหมาะกับฉันไหม',
                'context' => ['time' => 'Evening', 'environment' => 'Home']
            ];
            $res = http(
                'POST',
                "$base/pages/handlers/book_genome_analyze_api.php",
                $payload,
                $cookieFile,
                (int) $cfg['timeout_seconds']
            );
            $err = errorText($res);
            $ai = (array) ($res['json']['ai_data'] ?? []);
            $problems = [];
            $metrics = (array) ($ai['metrics'] ?? []);
            foreach ($metricKeys as $mk) {
                $v = $metrics[$mk] ?? null;
                if (!is_int($v) && !(is_numeric($v) && (int) $v == $v)) {
                    $problems[] = "$mk ไม่ใช่จำนวนเต็ม";
                } elseif ((int) $v < 0 || (int) $v > 100) {
                    $problems[] = "$mk นอกช่วง 0-100";
                }
            }
            $tags = $ai['tags'] ?? null;
            if (!is_array($tags) || count($tags) < 3 || count($tags) > 4) {
                $problems[] = 'tags ไม่ใช่ 3-4 รายการ';
            }
            if (trim((string) ($ai['insight_quote'] ?? '')) === '') {
                $problems[] = 'ไม่มี insight_quote';
            }
            if (trim((string) ($ai['insight_text'] ?? '')) === '') {
                $problems[] = 'ไม่มี insight_text';
            }
            $isOk = $err === '';
            $idMatch = (int) ($ai['book_id'] ?? 0) === (int) $b['book_id'];
            $schemaOk = $isOk && !$problems;
            $out->add([
                'book_id' => $b['book_id'],
                'title' => $b['title'],
                'category' => $b['category'],
                'run' => $run,
                'ok' => $isOk,
                'error' => $err,
                'latency_ms' => $res['ms'],
                'schema_valid' => $isOk ? $schemaOk : '',
                'schema_problems' => $isOk ? implode('; ', $problems) : '',
                'book_id_match' => $isOk ? $idMatch : '',
                'emotional_depth' => $metrics['emotional_depth'] ?? '',
                'intellectual_rigor' => $metrics['intellectual_rigor'] ?? '',
                'narrative_pace' => $metrics['narrative_pace'] ?? '',
                'interiority' => $metrics['interiority'] ?? '',
                'tags' => is_array($tags) ? implode(' ', $tags) : '',
                'insight_quote' => $ai['insight_quote'] ?? '',
                'insight_text' => $ai['insight_text'] ?? '',
                'synopsis' => $b['synopsis']
            ]);
            $n++;
            if ($isOk) {
                $ok++;
                $lat[] = $res['ms'];
                $valid += (int) $schemaOk;
                $match += (int) $idMatch;
                if ($schemaOk) {
                    foreach ($metricKeys as $mk) {
                        $metricRuns[$b['book_id']][$mk][] = (int) $metrics[$mk];
                    };
                }
            }
            logLine(
                sprintf(
                    'Analyze #%d run%d %s %dms %s',
                    $b['book_id'],
                    $run,
                    $isOk ? 'OK' : 'ERR ' . $err,
                    $res['ms'],
                    $isOk && $problems ? implode('; ', $problems) : ''
                )
            );
            pause($cfg);
        }
    }
    $out->close();
    // consistency: standard deviation of each metric across repeated runs of the same book
    $sds = [];
    foreach ($metricRuns as $perBook) {
        foreach ($perBook as $vals) {
            if (count($vals) < 2) {
                continue;
            }
            $mean = array_sum($vals) / count($vals);
            $sds[] = sqrt(array_sum(array_map(fn($v) => ($v - $mean) ** 2, $vals)) / (count($vals) - 1));
        };
    }
    $summary['analyze'] = compact('n', 'ok', 'valid', 'match', 'sds') + ['latency' => $lat];
}

// ================================================================ 4) DIGITAL TWIN
if (in_array('twin', $only, true) && $twinReady) {
    $questions = readCsv($evalDir . '/data/twin_questions.csv');
    $books = array_slice($testBooks, 0, $limit);
    $out = new CsvOut($outDir . '/digital_twin.csv', [
        'book_id',
        'title',
        'category',
        'book_price',
        'question_id',
        'question_type',
        'question',
        'ok',
        'error',
        'latency_ms',
        'linked_ids',
        'linked_titles',
        'linked_prices',
        'links_exist_in_db',
        'links_in_related_list',
        'auto_check',
        'auto_check_pass',
        'reply',
        'book_author',
        'book_synopsis',
        'book_condition',
        'book_defects'
    ]);
    $n = 0;
    $ok = 0;
    $lat = [];
    $checks = [];
    $linkTotal = 0;
    $linkValid = 0;
    $linkRelated = 0;
    foreach ($books as $b) {
        $page = http(
            'GET',
            "$base/pages/digital_twin.php?source=book&id=" . (int) $b['book_id'],
            null,
            $cookieFile,
            (int) $cfg['timeout_seconds']
        );
        if (!preg_match('/csrf:\s*"([a-f0-9]+)"/i', $page['body'], $m)) {
            logLine('เปิดหน้า Digital Twin ของเล่ม #' . $b['book_id'] . ' ไม่ได้ (HTTP ' . $page['status'] . ') — ข้ามเล่มนี้');
            continue;
        }
        $csrf = $m[1];
        $itemFull = wanawanDigitalTwinItem($pdo, 'book', (int) $b['book_id']) ?? [];
        $budget = max(50, (int) (floor((((float) $b['price']) * 0.8) / 10) * 10));
        foreach ($questions as $q) {
            $common = [
                'source' => 'book',
                'item_id' => (int) $b['book_id'],
                'discover' => false,
                'csrf_token' => $csrf
            ];
            // clear history so each question is answered independently
            http(
                'POST',
                "$base/pages/handlers/digital_twin_chat.php",
                $common + ['action' => 'clear'],
                $cookieFile,
                (int) $cfg['timeout_seconds']
            );
            usleep(1_300_000); // server requires >=1.2s between messages
            $question = str_replace('{budget}', (string) $budget, $q['question']);
            // the related list the server will compute for this exact question (same function as the system)
            $related = $itemFull ? wanawanDigitalTwinRelatedBooks($pdo, $itemFull, $question) : [];
            $relatedIds = array_map(fn($r) => (int) $r['book_id'], $related);

            $res = http(
                'POST',
                "$base/pages/handlers/digital_twin_chat.php",
                $common + ['message' => $question],
                $cookieFile,
                (int) $cfg['timeout_seconds']
            );
            $err = errorText($res);
            $reply = (string) ($res['json']['reply'] ?? '');
            $ids = array_values(array_diff(linkedBookIds($reply), [(int) $b['book_id']])); // exclude the main book itself
            $db = bookRows($pdo, $ids);
            $isOk = $err === '';
            $exist = $ids ? count($db) === count($ids) : '';
            $inRelated = $ids ? !array_diff($ids, $relatedIds) : '';

            $pass = '';
            switch ($q['auto_check']) {
                case 'price_mentioned':
                    $p = (float) $b['price'];
                    $variants = array_unique([
                        number_format($p, 0),
                        number_format($p, 2),
                        (string) (int) $p,
                        number_format($p, 0, '.', '')
                    ]);
                    $pass = false;
                    foreach ($variants as $v) {
                        if ($v !== '' && mb_strpos($reply, $v) !== false) {
                            $pass = true;
                            break;
                        }
                    }
                    break;
                case 'author_mentioned':
                    $pass =
                        trim((string) $b['author']) !== '' && mb_stripos($reply, trim((string) $b['author'])) !== false;
                    break;
                case 'links_valid':
                    $pass = $ids ? $exist && $inRelated : false;
                    break;
                case 'links_cheaper':
                    $pass = $ids
                        ? !array_filter(
                            $ids,
                            fn($id) => !isset($db[$id]) || (float) $db[$id]['price'] >= (float) $b['price']
                        )
                        : false;
                    break;
                case 'links_budget':
                    $pass = $ids
                        ? !array_filter($ids, fn($id) => !isset($db[$id]) || (float) $db[$id]['price'] > $budget)
                        : false;
                    break;
            }
            $out->add([
                'book_id' => $b['book_id'],
                'title' => $b['title'],
                'category' => $b['category'],
                'book_price' => $b['price'],
                'question_id' => $q['question_id'],
                'question_type' => $q['question_type'],
                'question' => $question,
                'ok' => $isOk,
                'error' => $err,
                'latency_ms' => $res['ms'],
                'linked_ids' => implode('|', $ids),
                'linked_titles' => implode(' | ', array_map(fn($id) => $db[$id]['title'] ?? '?', $ids)),
                'linked_prices' => implode('|', array_map(fn($id) => $db[$id]['price'] ?? '?', $ids)),
                'links_exist_in_db' => $isOk ? $exist : '',
                'links_in_related_list' => $isOk ? $inRelated : '',
                'auto_check' => $q['auto_check'],
                'auto_check_pass' => $isOk && $q['auto_check'] !== 'none' ? $pass : '',
                'reply' => $reply,
                'book_author' => $b['author'],
                'book_synopsis' => $b['synopsis'],
                'book_condition' => $b['condition_level'],
                'book_defects' => $b['defects_detail']
            ]);
            $n++;
            if ($isOk) {
                $ok++;
                $lat[] = $res['ms'];
                if ($q['auto_check'] !== 'none') {
                    $checks[$q['auto_check']][] = (int) $pass;
                }
                $linkTotal += count($ids);
                $linkValid += count($db);
                $linkRelated += count(array_intersect($ids, $relatedIds));
            }
            logLine(
                sprintf(
                    'Twin #%d %s %s %dms',
                    $b['book_id'],
                    $q['question_id'],
                    $isOk ? 'OK' : 'ERR ' . $err,
                    $res['ms']
                )
            );
            pause($cfg);
        }
    }
    $out->close();
    $summary['twin'] = compact('n', 'ok', 'checks', 'linkTotal', 'linkValid', 'linkRelated') + ['latency' => $lat];
}

// ================================================================ SUMMARY
function pct(int $a, int $b): string
{
    return $b > 0 ? sprintf('%.1f%% (%d/%d)', (100 * $a) / $b, $a, $b) : '-';
}
function latStats(array $l): string
{
    if (!$l) {
        return '-';
    }
    sort($l);
    $mean = array_sum($l) / count($l);
    $median = $l[intdiv(count($l), 2)];
    return sprintf('เฉลี่ย %.2f วินาที, มัธยฐาน %.2f วินาที, สูงสุด %.2f วินาที', $mean / 1000, $median / 1000, max($l) / 1000);
}
function mean(array $v): string
{
    return $v ? sprintf('%.2f', array_sum($v) / count($v)) : '-';
}

$s = "สรุปผลทดสอบระบบ AI — รอบ $runId\n" . str_repeat('=', 60) . "\n\n";
if (isset($summary['mood'])) {
    $m = $summary['mood'];
    $s .=
        "MOOD MATCH\n" .
        '- เรียกใช้สำเร็จ: ' .
        pct($m['ok'], $m['n']) .
        "\n" .
        '- แนะนำ 2–3 เล่มตามที่กำหนด: ' .
        pct($m['countOk'], $m['ok']) .
        "\n" .
        '- หนังสือที่แนะนำอยู่ในคลังที่ส่งให้ AI ทั้งหมด (ไม่แต่งหนังสือขึ้นเอง): ' .
        pct($m['grounded'], $m['ok']) .
        "\n" .
        '- เวลาตอบสนอง: ' .
        latStats($m['latency']) .
        "\n\n";
}
if (isset($summary['genome'])) {
    $g = $summary['genome'];
    $s .=
        "BOOK GENOME — ค้นหา 12 เล่ม\n" .
        '- เรียกใช้สำเร็จ: ' .
        pct($g['ok'], $g['n']) .
        "\n" .
        '- ได้หนังสือครบ 12 เล่มที่มีอยู่จริง: ' .
        pct($g['exact'], $g['ok']) .
        "\n" .
        '- ความสม่ำเสมอ (Jaccard ระหว่างรอบที่ 1 และ 2 ของโปรไฟล์เดียวกัน): เฉลี่ย ' .
        mean($g['jac']) .
        " (1 = ได้ชุดเดิมทุกเล่ม)\n" .
        '- เวลาตอบสนอง: ' .
        latStats($g['latency']) .
        "\n\n";
}
if (isset($summary['analyze'])) {
    $a = $summary['analyze'];
    $s .=
        "BOOK GENOME — วิเคราะห์รายเล่ม\n" .
        '- เรียกใช้สำเร็จ: ' .
        pct($a['ok'], $a['n']) .
        "\n" .
        '- โครงสร้าง JSON ถูกต้องครบ: ' .
        pct($a['valid'], $a['ok']) .
        "\n" .
        '- ระบุ book_id ตรงกับเล่มที่ขอ: ' .
        pct($a['match'], $a['ok']) .
        "\n" .
        '- ความสม่ำเสมอของคะแนน 0–100 เมื่อวิเคราะห์ซ้ำ: SD เฉลี่ย ' .
        mean($a['sds']) .
        " คะแนน (ยิ่งน้อยยิ่งสม่ำเสมอ)\n" .
        '- เวลาตอบสนอง: ' .
        latStats($a['latency']) .
        "\n\n";
}
if (isset($summary['twin'])) {
    $t = $summary['twin'];
    $names = [
        'price_mentioned' => 'บอกราคาตรงกับฐานข้อมูล',
        'author_mentioned' => 'บอกชื่อผู้เขียนตรงกับฐานข้อมูล',
        'links_valid' => 'แนะนำเล่มคล้ายกันพร้อมลิงก์ที่ถูกต้อง',
        'links_cheaper' => 'เล่มที่แนะนำถูกกว่าจริง',
        'links_budget' => 'เล่มที่แนะนำอยู่ในงบจริง'
    ];
    $s .= "DIGITAL TWIN\n" . '- เรียกใช้สำเร็จ: ' . pct($t['ok'], $t['n']) . "\n";
    foreach ($t['checks'] as $k => $vals) {
        $s .= '- ' . ($names[$k] ?? $k) . ': ' . pct(array_sum($vals), count($vals)) . "\n";
    }
    $s .=
        '- ลิงก์หนังสือที่มีอยู่จริงในฐานข้อมูล: ' .
        pct($t['linkValid'], $t['linkTotal']) .
        "\n" .
        '- ลิงก์ที่มาจากรายการคลังที่ระบบส่งให้ AI: ' .
        pct($t['linkRelated'], $t['linkTotal']) .
        "\n" .
        '- เวลาตอบสนอง: ' .
        latStats($t['latency']) .
        "\n" .
        "- คำถามประเภท synopsis / condition / unknown_fact ต้องตรวจความถูกต้องของเนื้อหาเพิ่ม (ส่งไฟล์ CSV ให้ Claude หรือ TA ประเมิน)\n\n";
}
file_put_contents($outDir . '/summary.txt', $s);
@unlink($cookieFile);
echo "\n" . $s . "ไฟล์ผลลัพธ์อยู่ที่: $outDir\n";
