<?php
/**
 * เปิดไฟล์ส่วนตัว (บัตรประชาชน เอกสารบริษัท สลิปโอนเงิน รูปแชท รูปหลักฐานคืนสินค้า/ข้อพิพาท รูป QC) หลังตรวจสิทธิ์
 * ─────────────────────────────────────────────────────────────
 * โฟลเดอร์ที่เก็บไฟล์เหล่านี้มี .htaccess ส่งทุกคำขอมาที่สคริปต์นี้
 * URL เดิม เช่น /pages/uploads/payment_slips/slip_x.png จึงยังใช้ได้เหมือนเดิม
 *
 * ผู้มีสิทธิ์เปิด:
 *   - Super Admin / Sub-Admin ทุกไฟล์
 *   - เจ้าของข้อมูล: ผู้ซื้อของออเดอร์, ทีมงานร้าน/สำนักพิมพ์ที่ขายสินค้าในออเดอร์,
 *     ทีมงานร้าน/สำนักพิมพ์เจ้าของเอกสาร, คู่แลกเปลี่ยนของคำขอแลกเปลี่ยน
 */
require_once __DIR__ . '/../config/config.php';
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

function secureFileDeny(int $code): void
{
    http_response_code($code);
    header('Content-Type: text/plain; charset=UTF-8');
    header('Cache-Control: private, no-store');
    exit($code === 404 ? 'ไม่พบไฟล์' : 'ไม่มีสิทธิ์เข้าถึงไฟล์นี้');
}

// โฟลเดอร์ที่ป้องกัน (URL prefix => โฟลเดอร์จริง)
$root = dirname(__DIR__);
$protected = [
    'pages/uploads/id_documents/' => $root . '/pages/uploads/id_documents',
    'pages/uploads/payment_slips/' => $root . '/pages/uploads/payment_slips',
    'pages/uploads/payments/' => $root . '/pages/uploads/payments',
    'uploads/id_documents/' => $root . '/uploads/id_documents',
    'uploads/payments/' => $root . '/uploads/payments',
    'uploads/publisher_documents/' => $root . '/uploads/publisher_documents',
    'process/uploads/publisher_documents/' => $root . '/process/uploads/publisher_documents',
    // รูปในแชท รูปหลักฐานคืนสินค้า/ข้อพิพาท และรูปตรวจ QC
    'pages/uploads/chat/' => $root . '/pages/uploads/chat',
    'pages/uploads/returns/' => $root . '/pages/uploads/returns',
    'pages/uploads/qc/' => $root . '/pages/uploads/qc',
    'uploads/returns/' => $root . '/uploads/returns',
    'uploads/qc/' => $root . '/uploads/qc',
    'uploads/disputes/' => $root . '/uploads/disputes'
];

// ต้องล็อกอินก่อน (ตรวจก่อนดูว่ามีไฟล์หรือไม่ เพื่อไม่บอกใบ้ว่าไฟล์มีอยู่จริง)
if (empty($_SESSION['user_id'])) {
    secureFileDeny(403);
}

$requested = ltrim(
    str_replace('\\', '/', rawurldecode((string) parse_url((string) ($_GET['p'] ?? ''), PHP_URL_PATH))),
    '/'
);
$dir = null;
foreach ($protected as $prefix => $path) {
    if (str_starts_with($requested, $prefix)) {
        $dir = $path;
        break;
    }
}
$name = basename($requested);
if ($dir === null || $name === '' || $name[0] === '.' || !preg_match('/^[A-Za-z0-9._-]+$/', $name)) {
    secureFileDeny(404);
}

$realDir = realpath($dir);
$realFile = realpath($dir . '/' . $name);
if ($realDir === false || $realFile === false || !is_file($realFile) || dirname($realFile) !== $realDir) {
    secureFileDeny(404);
}

function secureFileAllowed(PDO $pdo, string $name): bool
{
    if (($_SESSION['role'] ?? '') === 'super_admin') {
        return true;
    }
    if (!is_numeric($_SESSION['user_id'] ?? null)) {
        return false;
    }
    $uid = (int) $_SESSION['user_id'];
    $like = '%/' . addcslashes($name, '\\%_');

    $checks = [
        // ผู้ซื้อ หรือทีมงานของผู้ขายสินค้าในออเดอร์ (สลิปชำระเงิน)
        "SELECT 1 FROM orders o
          WHERE (o.payment_slip_url LIKE :f OR o.slip_image_url LIKE :f)
            AND (o.user_id = :u OR EXISTS (
                  SELECT 1 FROM order_items oi JOIN books b ON b.book_id = oi.book_id
                   WHERE oi.order_id = o.order_id AND (
                         (b.seller_type = 'user' AND b.seller_id = :u)
                      OR (b.seller_type = 'shop' AND b.seller_id IN (SELECT shop_id FROM shop_staff WHERE user_id = :u))
                      OR (b.seller_type = 'publisher' AND b.seller_id IN (SELECT publisher_id FROM publisher_staff WHERE user_id = :u)))))
          LIMIT 1",
        // ทีมงานร้านเจ้าของเอกสารบัตรประชาชน
        "SELECT 1 FROM shops s JOIN shop_staff ss ON ss.shop_id = s.shop_id
          WHERE s.id_card_document_url LIKE :f AND ss.user_id = :u LIMIT 1",
        // ทีมงานสำนักพิมพ์เจ้าของเอกสารบริษัท
        "SELECT 1 FROM publishers p JOIN publisher_staff ps ON ps.publisher_id = p.publisher_id
          WHERE p.company_document_url LIKE :f AND ps.user_id = :u LIMIT 1",
        // คู่แลกเปลี่ยน: สลิปค่าส่ง/ค่ามัดจำของคำขอแลกเปลี่ยน
        "SELECT 1 FROM exchange_requests er
           JOIN exchanges e ON e.exchange_id = er.exchange_id
           LEFT JOIN exchanges oe ON oe.exchange_id = er.offered_exchange_id
          WHERE (er.requester_slip_url LIKE :f OR er.offer_slip_url LIKE :f)
            AND (er.requester_id = :u OR e.owner_id = :u OR oe.owner_id = :u) LIMIT 1",
        "SELECT 1 FROM trade_condition_forms t
           JOIN exchange_requests er ON er.request_id = t.request_id
           JOIN exchanges e ON e.exchange_id = er.exchange_id
           LEFT JOIN exchanges oe ON oe.exchange_id = er.offered_exchange_id
          WHERE t.deposit_slip_url LIKE :f
            AND (t.owner_id = :u OR er.requester_id = :u OR e.owner_id = :u OR oe.owner_id = :u) LIMIT 1",
        // รูปในแชท: ลูกค้า หรือผู้ขาย/ทีมงานของบทสนทนา
        "SELECT 1 FROM chat_messages m JOIN chat_conversations c ON c.conversation_id = m.conversation_id
          WHERE m.image_path LIKE :f
            AND (c.customer_user_id = :u
              OR (c.seller_type = 'user' AND c.seller_id = :u)
              OR (c.seller_type = 'shop' AND c.seller_id IN (SELECT shop_id FROM shop_staff WHERE user_id = :u))
              OR (c.seller_type = 'publisher' AND c.seller_id IN (SELECT publisher_id FROM publisher_staff WHERE user_id = :u)))
          LIMIT 1",
        // รูปหลักฐานคืนสินค้า: ผู้ขอคืน หรือผู้ขาย/ทีมงาน
        "SELECT 1 FROM return_requests r
          WHERE r.evidence_url LIKE :f
            AND (r.user_id = :u
              OR (r.seller_type = 'user' AND r.seller_id = :u)
              OR (r.seller_type = 'shop' AND r.seller_id IN (SELECT shop_id FROM shop_staff WHERE user_id = :u))
              OR (r.seller_type = 'publisher' AND r.seller_id IN (SELECT publisher_id FROM publisher_staff WHERE user_id = :u)))
          LIMIT 1",
        // รูปหลักฐานข้อพิพาทออเดอร์: ผู้เปิดข้อพิพาท (แอดมินผ่านเงื่อนไขด้านบนแล้ว)
        'SELECT 1 FROM disputes d WHERE d.proof_image LIKE :f AND d.user_id = :u LIMIT 1',
        // รูปตรวจ QC: คู่แลกเปลี่ยนของคำขอนั้น (photo_urls เก็บเป็น JSON array)
        "SELECT 1 FROM admin_qc_reports q
           JOIN exchange_requests er ON er.request_id = q.request_id
           JOIN exchanges e ON e.exchange_id = er.exchange_id
           LEFT JOIN exchanges oe ON oe.exchange_id = er.offered_exchange_id
          WHERE q.photo_urls LIKE :fj
            AND (q.item_owner_id = :u OR er.requester_id = :u OR e.owner_id = :u OR oe.owner_id = :u) LIMIT 1"
    ];
    foreach ($checks as $sql) {
        try {
            $stmt = $pdo->prepare($sql);
            $params = [':u' => $uid];
            if (str_contains($sql, ':fj')) {
                $params[':fj'] = '%/' . addcslashes($name, '\\%_') . '"%';
            }
            if (preg_match('/:f\b/', $sql)) {
                $params[':f'] = $like;
            }
            $stmt->execute($params);
            if ($stmt->fetchColumn()) {
                return true;
            }
        } catch (Throwable $e) {
            error_log('[secure_file] ' . $e->getMessage());
        }
    }
    return false;
}

if (!secureFileAllowed($pdo, $name)) {
    secureFileDeny(403);
}

$mime = 'application/octet-stream';
if (function_exists('finfo_open')) {
    $fi = finfo_open(FILEINFO_MIME_TYPE);
    $mime = finfo_file($fi, $realFile) ?: $mime;
    finfo_close($fi);
}
// แสดงในหน้าเว็บได้เฉพาะรูปและ PDF ไฟล์ชนิดอื่นให้ดาวน์โหลด
$inline = in_array(
    $mime,
    ['image/jpeg', 'image/png', 'image/webp', 'image/gif', 'application/pdf', 'video/mp4', 'video/webm'],
    true
);

header_remove('Pragma');
header('Content-Type: ' . $mime);
header('Content-Length: ' . filesize($realFile));
header('Cache-Control: private, no-store');
header('X-Content-Type-Options: nosniff');
header(
    "Content-Security-Policy: default-src 'none'; img-src 'self'; media-src 'self'; style-src 'unsafe-inline'; sandbox"
);
header('Content-Disposition: ' . ($inline ? 'inline' : 'attachment') . '; filename="' . $name . '"');
while (ob_get_level() > 0) {
    ob_end_clean();
} // ส่งไฟล์ตรง ไม่ผ่าน output buffer
readfile($realFile);
exit();
