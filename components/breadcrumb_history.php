<?php
// components/breadcrumb_history.php
// Breadcrumb แสดง "โครงสร้างเว็บ" (หน้าหลัก › หมวด › หน้าปัจจุบัน) ไม่ใช่ประวัติการเข้าชม (รายการแก้ไข SUS ข้อ 20)
// - หน้าที่ประกาศ $breadcrumbs เองครบตั้งแต่หน้าหลัก ใช้ตามนั้น
// - หน้าอื่น ๆ สร้างจากตาราง $breadcrumbPages ด้านล่าง (ชื่อหน้า, หน้าแม่)

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
unset($_SESSION['breadcrumb_history']); // ล้างข้อมูลประวัติแบบเดิมที่อาจค้างใน session

$breadcrumbHome = ['label' => 'หน้าหลัก', 'url' => '/pages/home.php'];
$breadcrumbPages = [
    '/pages/home.php' => ['หน้าหลัก', null],
    '/pages/login.php' => ['เข้าสู่ระบบ', '/pages/home.php'],
    '/pages/register.php' => ['สมัครสมาชิก', '/pages/home.php'],
    '/pages/search.php' => ['ผลการค้นหา', '/pages/home.php'],
    '/pages/new_books.php' => ['เลือกซื้อเล่มใหม่', '/pages/home.php'],
    '/pages/used_books.php' => ['คลังหนังสือมือสอง', '/pages/home.php'],
    '/pages/exchange_books.php' => ['ลานแลกเปลี่ยนหนังสือ', '/pages/home.php'],
    '/pages/exchange_catalog.php' => ['ผลการกรอง', '/pages/exchange_books.php'],
    '/pages/exchange_request.php' => ['เสนอแลกหนังสือ', '/pages/exchange_books.php'],
    '/pages/exchange_profile.php' => ['โปรไฟล์ผู้ใช้', '/pages/exchange_books.php'],
    '/pages/post_exchange.php' => ['ลงประกาศแลกเปลี่ยน', '/pages/exchange_books.php'],
    '/pages/mood_match.php' => ['Mood Match', '/pages/home.php'],
    '/pages/digital_twin.php' => ['Digital Twin', '/pages/home.php'],
    '/pages/book_genome.php' => ['Book Genome', '/pages/home.php'],
    '/pages/map_search.php' => ['ค้นหาบนแผนที่', '/pages/home.php'],
    '/pages/seller_market.php' => ['ตลาดซื้อขาย', '/pages/profile.php'],
    '/pages/partner_detail.php' => ['ร้านค้า', '/pages/home.php'],
    '/pages/policies.php' => ['ศูนย์ช่วยเหลือและนโยบาย', '/pages/home.php'],
    '/pages/notifications.php' => ['การแจ้งเตือน', '/pages/home.php'],
    '/pages/wishlist.php' => ['รายการโปรด', '/pages/home.php'],
    '/pages/cart.php' => ['ตะกร้าสินค้า', '/pages/home.php'],
    '/pages/checkout_summary.php' => ['ตรวจสอบและสั่งซื้อ', '/pages/cart.php'],
    '/pages/payment.php' => ['ชำระเงิน', '/pages/orders.php'],
    '/pages/payment_batch.php' => ['ชำระเงิน', '/pages/orders.php'],
    '/pages/payment_success.php' => ['ส่งหลักฐานสำเร็จ', '/pages/orders.php'],
    '/pages/profile.php' => ['โปรไฟล์ของฉัน', '/pages/home.php'],
    '/pages/edit_profile.php' => ['แก้ไขโปรไฟล์', '/pages/profile.php'],
    '/pages/location_settings.php' => ['ตั้งค่าตำแหน่ง', '/pages/profile.php'],
    '/pages/followers.php' => ['ผู้ติดตาม', '/pages/profile.php'],
    '/pages/orders.php' => ['รายการสั่งซื้อของฉัน', '/pages/profile.php'],
    '/pages/order_receipt.php' => ['ใบเสร็จ', '/pages/orders.php'],
    '/pages/return_request.php' => ['ขอคืนสินค้า', '/pages/orders.php'],
    '/pages/review_order.php' => ['รีวิวคำสั่งซื้อ', '/pages/orders.php'],
    '/pages/review_product.php' => ['รีวิวสินค้า', '/pages/orders.php'],
    '/pages/dispute.php' => ['เปิดข้อพิพาท', '/pages/orders.php'],
    '/pages/chat.php' => ['กล่องข้อความ', '/pages/profile.php'],
    '/pages/user_wallet.php' => ['Wonwan Wallet', '/pages/profile.php'],
    '/pages/exchange_requests.php' => ['คำขอแลกเปลี่ยน', '/pages/profile.php'],
    '/pages/sell_used_book.php' => ['ลงขายหนังสือ', '/pages/profile.php'],
    '/pages/edit_used_book.php' => ['แก้ไขหนังสือที่ลงขาย', '/pages/profile.php'],
    '/pages/edit_exchange.php' => ['แก้ไขประกาศแลกเปลี่ยน', '/pages/exchange_requests.php'],
];

$currentPath = parse_url($_SERVER['REQUEST_URI'] ?? '', PHP_URL_PATH) ?: '';
$pageCrumbs = isset($breadcrumbs) && is_array($breadcrumbs) ? array_values($breadcrumbs) : [];

if (count($pageCrumbs) >= 2 && ($pageCrumbs[0]['label'] ?? '') === 'หน้าหลัก') {
    // หน้าประกาศโครงสร้างเองครบแล้ว
    $breadcrumbs = $pageCrumbs;
} elseif ($currentPath === '/pages/home.php' || $currentPath === '/' || $currentPath === '/index.php') {
    $breadcrumbs = [$breadcrumbHome];
} else {
    $currentLabel = $pageCrumbs ? (string) (end($pageCrumbs)['label'] ?? '') : '';
    if ($currentLabel === '') {
        $currentLabel = $breadcrumbPages[$currentPath][0] ?? ucfirst(str_replace(['.php', '_'], ['', ' '], basename($currentPath)));
    }
    $trail = [];
    $parent = $breadcrumbPages[$currentPath][1] ?? '/pages/home.php';
    $guard = 0;
    while ($parent !== null && $parent !== '/pages/home.php' && isset($breadcrumbPages[$parent]) && $guard++ < 5) {
        array_unshift($trail, ['label' => $breadcrumbPages[$parent][0], 'url' => $parent]);
        $parent = $breadcrumbPages[$parent][1];
    }
    $breadcrumbs = array_merge([$breadcrumbHome], $trail, [['label' => $currentLabel, 'url' => '']]);
}

// หน้าสุดท้ายคือหน้าปัจจุบัน ไม่ต้องเป็นลิงก์
if (!empty($breadcrumbs)) {
    $breadcrumbs[array_key_last($breadcrumbs)]['url'] = '';
}
