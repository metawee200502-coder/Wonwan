<?php
date_default_timezone_set('Asia/Bangkok');
require_once __DIR__ . '/headers.php';
require_once __DIR__ . '/csrf.php';
require_once __DIR__ . '/external_notifications.php';

// แปลงค่ารูปที่เก็บใน DB เป็น URL ที่เปิดได้ (ทุกหน้าควรใช้ฟังก์ชันนี้แทนการต่อ path เอง)
// รองรับ: URL เต็ม (รูปจาก Google), path แบบขึ้นต้นด้วย / , 'pages/...', 'process/...', 'uploads/...' (เก็บใต้ pages/),
//         '../uploads/...' และชื่อไฟล์เปล่า (เช่นรูปตัวอย่างใน assets/image/books/)
//   $default  : ค่าที่คืนเมื่อไม่มีรูป
//   $assetDir : ถ้าส่งมา ชื่อไฟล์เปล่าที่ไม่มีใน pages/ จะชี้ไปที่ /assets/image/<assetDir>/ (ส่ง '' = /assets/image/)
if (!function_exists('wanawanImageUrl')) {
    function wanawanImageUrl(?string $value, string $default = '', ?string $assetDir = null): string
    {
        $value = trim(str_replace('\\', '/', (string) $value));
        if ($value === '') {
            return $default;
        }
        if (preg_match('#^https?://#i', $value)) {
            return $value;
        }
        if (str_starts_with($value, '/')) {
            // '/uploads/...' ที่ไฟล์จริงอยู่ใต้ pages/
            if (
                str_starts_with($value, '/uploads/') &&
                !is_file(dirname(__DIR__) . $value) &&
                is_file(dirname(__DIR__) . '/pages' . $value)
            ) {
                return '/pages' . $value;
            }
            return $value;
        }
        while (str_starts_with($value, '../') || str_starts_with($value, './')) {
            $value = substr($value, str_starts_with($value, '../') ? 3 : 2);
        }
        if (
            str_starts_with($value, 'pages/') ||
            str_starts_with($value, 'process/') ||
            str_starts_with($value, 'assets/')
        ) {
            return '/' . $value;
        }
        $root = dirname(__DIR__);
        if (str_starts_with($value, 'uploads/')) {
            // ไฟล์เก่าบางส่วนอยู่ที่ /uploads/ ของ root แทน /pages/uploads/
            if (!is_file($root . '/pages/' . $value) && is_file($root . '/' . $value)) {
                return '/' . $value;
            }
            return '/pages/' . $value;
        }
        if ($assetDir !== null && !is_file($root . '/pages/' . $value)) {
            return '/assets/image/' . ($assetDir !== '' ? trim($assetDir, '/') . '/' : '') . $value;
        }
        return '/pages/' . $value;
    }
}
// ผู้ดูแลระบบหลัก (Master Admin): ต้องเป็น super_admin จากตาราง users และใช้อีเมลที่กำหนด
// sub-admin จากตาราง admins (user_id ขึ้นต้นด้วย ADMIN_) จะไม่ผ่านแม้อีเมลตรงกัน
if (!defined('WANAWAN_MASTER_ADMIN_EMAIL')) {
    define('WANAWAN_MASTER_ADMIN_EMAIL', 'admin1@wonwan');
}
if (!function_exists('wanawanIsMasterAdmin')) {
    function wanawanIsMasterAdmin(): bool
    {
        return ($_SESSION['role'] ?? '') === 'super_admin' &&
            is_numeric($_SESSION['user_id'] ?? null) &&
            strcasecmp((string) ($_SESSION['email'] ?? ''), WANAWAN_MASTER_ADMIN_EMAIL) === 0;
    }
}

if (!function_exists('wanawanSellerName')) {
    function wanawanSellerName(?string $name, string $type): string
    {
        $name = trim((string) $name);
        if ($name === '' || $type === 'user') {
            return $name;
        }
        $prefix = $type === 'publisher' ? 'สำนักพิมพ์' : ($type === 'shop' ? 'ร้านหนังสือ' : '');
        if ($prefix === '') {
            return $name;
        }
        if (mb_strpos($name, $prefix) === 0) {
            $name = trim(mb_substr($name, mb_strlen($prefix)));
        }
        return $prefix . ($name !== '' ? ' ' . $name : '');
    }
}
if (!function_exists('wanawanShippingFee')) {
    function wanawanShippingFee(int $quantity): float
    {
        return $quantity > 0 ? 45 : 0;
    }
}

if (!function_exists('wanawanSellerUserIds')) {
    function wanawanSellerUserIds(PDO $pdo, string $type, int $sellerId): array
    {
        if ($type === 'user') {
            return [$sellerId];
        }
        if (!in_array($type, ['publisher', 'shop'], true)) {
            return [];
        }
        $table = $type === 'publisher' ? 'publisher_staff' : 'shop_staff';
        $column = $type === 'publisher' ? 'publisher_id' : 'shop_id';
        $stmt = $pdo->prepare("SELECT user_id FROM $table WHERE $column=?");
        $stmt->execute([$sellerId]);
        return array_values(array_unique(array_map('intval', $stmt->fetchAll(PDO::FETCH_COLUMN))));
    }
}

if (!function_exists('wanawanNotifyNewReview')) {
    function wanawanNotifyNewReview(PDO $pdo, int $reviewId, int $bookId, int $reviewerId): void
    {
        $stmt = $pdo->prepare(
            "SELECT b.title,b.seller_type,b.seller_id,COALESCE(NULLIF(u.display_name,''),u.email,'ลูกค้า') reviewer_name FROM books b JOIN users u ON u.user_id=? WHERE b.book_id=?"
        );
        $stmt->execute([$reviewerId, $bookId]);
        $review = $stmt->fetch(PDO::FETCH_ASSOC);
        if (!$review) {
            return;
        }
        foreach (wanawanSellerUserIds($pdo, $review['seller_type'], (int) $review['seller_id']) as $recipient) {
            if ($recipient !== $reviewerId) {
                wanawanNotifyUser(
                    $pdo,
                    $recipient,
                    'มีรีวิวใหม่จาก ' . $review['reviewer_name'],
                    'ลูกค้ารีวิวสินค้า “' . $review['title'] . '”',
                    'review',
                    ['related_user_id' => $reviewerId, 'related_review_id' => $reviewId]
                );
            }
        }
    }
}
if (!function_exists('wanawanChatNotify')) {
    function wanawanChatNotify(
        PDO $pdo,
        int $recipientId,
        int $conversationId,
        string $senderName,
        string $message
    ): void {
        $active = $pdo->prepare(
            'SELECT 1 FROM chat_presence WHERE user_id=? AND conversation_id=? AND last_seen_at>=DATE_SUB(NOW(),INTERVAL 8 SECOND)'
        );
        $active->execute([$recipientId, $conversationId]);
        if ($active->fetchColumn()) {
            return;
        }
        $title = 'ข้อความใหม่จาก ' . trim($senderName ?: 'คู่สนทนา');
        $existing = $pdo->prepare(
            "SELECT notification_id FROM notifications WHERE user_id=? AND notification_type='chat' AND chat_conversation_id=? AND is_read=0 ORDER BY notification_id DESC LIMIT 1"
        );
        $existing->execute([$recipientId, $conversationId]);
        $notificationId = (int) $existing->fetchColumn();
        if ($notificationId) {
            $pdo->prepare(
                'UPDATE notifications SET title=?,message=?,created_at=NOW() WHERE notification_id=?'
            )->execute([$title, $message, $notificationId]);
            return;
        }
        wanawanNotifyUser($pdo, $recipientId, $title, $message, 'chat', ['chat_conversation_id' => $conversationId]);
    }
}
// ค่าเชื่อมต่อฐานข้อมูล: ถ้ามี config/db.local.php (ตัวอย่าง db.local.php.example) จะใช้ค่าจากไฟล์นั้น
// ถ้าไม่มี จะใช้ค่าเดิมสำหรับเครื่อง Laragon
$host = 'localhost';
$dbname = 'wanawan_db';
$db_user = 'root';
$db_pass = '';
if (is_file(__DIR__ . '/db.local.php')) {
    $__dbCfg = require __DIR__ . '/db.local.php';
    if (is_array($__dbCfg)) {
        $host = $__dbCfg['host'] ?? $host;
        $dbname = $__dbCfg['dbname'] ?? $dbname;
        $db_user = $__dbCfg['user'] ?? $db_user;
        $db_pass = $__dbCfg['pass'] ?? $db_pass;
    }
}

try {
    $pdo = new PDO("mysql:host=$host;dbname=$dbname;charset=utf8mb4", $db_user, $db_pass);
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
} catch (PDOException $e) {
    die('เชื่อมต่อฐานข้อมูลไม่สำเร็จ: ' . $e->getMessage());
}

// ระบบ PromptPay ส่วนกลาง
require_once __DIR__ . '/promptpay.php';
// คุณสามารถระบุเบอร์โทรศัพท์ (10 หลัก) หรือเลขบัตรประชาชน/นิติบุคคล (13 หลัก) ได้ที่นี่
define('WANAWAN_PROMPTPAY_ID', '0980254069'); // <--- เว้นที่ไว้สำหรับใส่เบอร์

// ตรวจคำสั่งซื้อหมดอายุทุกครั้งที่ระบบมีการใช้งาน เพื่อคืนสต็อกแม้ลูกค้าปิดหน้าชำระเงินไปแล้ว
try {
    require_once __DIR__ . '/order_reservations.php';
    wanawanExpirePendingOrders($pdo);
} catch (PDOException $e) {
    if (!in_array($e->getCode(), ['42S02', '42S22'], true)) {
        throw $e;
    }
}

// ตรวจสอบโปรโมชั่นที่หมดอายุ หรือครบโควต้า เพื่อปิดการใช้งานและลบประกาศอัตโนมัติ
try {
    require_once __DIR__ . '/promotions.php';
    wanawanExpirePromotions($pdo);
} catch (PDOException $e) {
    if (!in_array($e->getCode(), ['42S02', '42S22'], true)) {
        throw $e;
    }
}

// บัญชีสำนักพิมพ์และร้านค้าใช้งานเฉพาะระบบหลังบ้าน
if (session_status() === PHP_SESSION_ACTIVE && !empty($_SESSION['user_id'])) {
    if (empty($_SESSION['last_active_update']) || time() - $_SESSION['last_active_update'] > 60) {
        try {
            $stmt = $pdo->prepare('SELECT is_banned, ban_until FROM users WHERE user_id = ? LIMIT 1');
            $stmt->execute([$_SESSION['user_id']]);
            if ($userCheck = $stmt->fetch(PDO::FETCH_ASSOC)) {
                $is_banned = (bool) $userCheck['is_banned'];
                $ban_until = $userCheck['ban_until'] ? strtotime($userCheck['ban_until']) : null;

                if ($is_banned || ($ban_until && $ban_until > time())) {
                    session_destroy();
                    header('Location: /pages/login.php?error=banned');
                    exit();
                } else {
                    $pdo->prepare('UPDATE users SET last_active = NOW() WHERE user_id = ?')->execute([
                        $_SESSION['user_id']
                    ]);
                    $_SESSION['last_active_update'] = time();
                }
            }
        } catch (Exception $e) {
            // Ignore error
        }
    }
}

// บัญชีสำนักพิมพ์และร้านค้าใช้งานเฉพาะระบบหลังบ้าน
if (
    session_status() === PHP_SESSION_ACTIVE &&
    in_array($_SESSION['role'] ?? '', ['publisher_admin', 'shop_admin'], true)
) {
    $scriptPath = str_replace('\\', '/', $_SERVER['SCRIPT_NAME'] ?? '');
    $adminPages = [
        'dashboard.php',
        'inventory.php',
        'support.php',
        'admin_orders.php',
        'admin_notifications.php',
        'admin_chat.php',
        'add_book.php',
        'edit_book.php',
        'publisher_setup.php',
        'shop_setup.php',
        'admin_profile.php',
        'partner_detail.php',
        'book_detail.php',
        'seller_review_management.php',
        'seller_reviews.php',
        'admin_promotions.php',
        'seller_wallet.php',
        'manage_seller_admins.php',
        'seller_action_logs.php',
        'shop_return_address.php',
        'admin_returns.php',
        'dashboard_export.php'
    ];
    $currentPage = basename($scriptPath);
    $isBackendAction =
        str_contains($scriptPath, '/process/') ||
        str_contains($scriptPath, '/pages/handlers/') ||
        str_contains($scriptPath, '/api/');

    if (!$isBackendAction && !in_array($currentPage, $adminPages, true)) {
        header('Location: /pages/dashboard.php');
        exit();
    }
}

// ==========================================
// ADMIN ACTION LOGGING
// ==========================================
if (!function_exists('logAdminAction')) {
    function logAdminAction(
        PDO $pdo,
        string $admin_email,
        string $action_type,
        string $target_id,
        string $details = ''
    ): void {
        try {
            $stmt = $pdo->prepare(
                'INSERT INTO admin_action_logs (admin_email, action_type, target_id, details) VALUES (?, ?, ?, ?)'
            );
            $stmt->execute([$admin_email, $action_type, $target_id, $details]);
        } catch (PDOException $e) {
            error_log('Failed to log admin action: ' . $e->getMessage());
        }
    }
}

if (!function_exists('logSellerAction')) {
    function logSellerAction(
        PDO $pdo,
        string $seller_type,
        int $seller_id,
        int $user_id,
        string $action_type,
        string $target_id,
        string $details = ''
    ): void {
        try {
            $stmt = $pdo->prepare(
                'INSERT INTO seller_action_logs (seller_type, seller_id, user_id, action_type, target_id, details) VALUES (?, ?, ?, ?, ?, ?)'
            );
            $stmt->execute([$seller_type, $seller_id, $user_id, $action_type, $target_id, $details]);
        } catch (PDOException $e) {
            error_log('Failed to log seller action: ' . $e->getMessage());
        }
    }
}

function formatExchangeOrderId($requestId)
{
    if (!$requestId) {
        return '';
    }
    return '#EX-' . str_pad($requestId, 6, '0', STR_PAD_LEFT);
}
