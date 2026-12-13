<?php
// components/header.php
// รับค่า $breadcrumbs จากหน้าที่เรียกใช้
// ตัวอย่าง:
// $breadcrumbs = [
//     ['label' => 'หน้าหลัก',              'url' => '/pages/home.php'],
//     ['label' => 'ลานแลกเปลี่ยนหนังสือ',  'url' => '/pages/exchange.php'],
//     ['label' => 'meowmeow book',          'url' => ''],  // หน้าปัจจุบัน ไม่มี url
// ];
$breadcrumbs = $breadcrumbs ?? [];
require_once __DIR__ . '/breadcrumb_history.php';
$headerUnreadCount = 0;
$headerNotificationsList = [];
if (!empty($_SESSION['user_id'])) {
    try {
        if (!isset($pdo)) {
            require_once __DIR__ . '/../config/config.php';
        }
        $headerNotificationStmt = $pdo->prepare('SELECT COUNT(*) FROM notifications WHERE user_id=? AND is_read=0');
        $headerNotificationStmt->execute([(int) $_SESSION['user_id']]);
        $headerUnreadCount = (int) $headerNotificationStmt->fetchColumn();

        $headerRecentStmt = $pdo->prepare(
            'SELECT * FROM notifications WHERE user_id=? ORDER BY created_at DESC LIMIT 5'
        );
        $headerRecentStmt->execute([(int) $_SESSION['user_id']]);
        $headerNotificationsList = $headerRecentStmt->fetchAll(PDO::FETCH_ASSOC);
    } catch (Throwable $e) {
        $headerUnreadCount = 0;
        $headerNotificationsList = [];
    }
}

$mobileUser = null;
$mobileStats = [
    'followers' => 0,
    'following' => 0,
    'posts' => 0,
    'cart' => 0,
    'exchange_req' => 0,
    'pending_orders' => 0
];

if (!empty($_SESSION['user_id'])) {
    try {
        if (!isset($pdo)) {
            require_once __DIR__ . '/../config/config.php';
        }
        $stmt = $pdo->prepare(
            'SELECT display_name, profile_image, email, followers_count FROM users WHERE user_id=? LIMIT 1'
        );
        $stmt->execute([(int) $_SESSION['user_id']]);
        $mobileUser = $stmt->fetch(PDO::FETCH_ASSOC);

        if ($mobileUser) {
            $mobileStats['followers'] = (int) $mobileUser['followers_count'];
        }

        $stmt = $pdo->prepare('SELECT COUNT(*) FROM profile_follows WHERE follower_user_id=?');
        $stmt->execute([(int) $_SESSION['user_id']]);
        $mobileStats['following'] = (int) $stmt->fetchColumn();

        $sellerType = 'user';
        $sellerId = (int) $_SESSION['user_id'];
        if (($_SESSION['role'] ?? '') === 'publisher_admin') {
            $sellerType = 'publisher';
            $stmt = $pdo->prepare('SELECT publisher_id FROM publisher_staff WHERE user_id=? LIMIT 1');
            $stmt->execute([(int) $_SESSION['user_id']]);
            if ($sid = $stmt->fetchColumn()) {
                $sellerId = (int) $sid;
            }
        } elseif (($_SESSION['role'] ?? '') === 'shop_admin') {
            $sellerType = 'shop';
            $stmt = $pdo->prepare('SELECT shop_id FROM shop_staff WHERE user_id=? LIMIT 1');
            $stmt->execute([(int) $_SESSION['user_id']]);
            if ($sid = $stmt->fetchColumn()) {
                $sellerId = (int) $sid;
            }
        }

        $stmt = $pdo->prepare('SELECT COUNT(*) FROM books WHERE seller_type=? AND seller_id=?');
        $stmt->execute([$sellerType, $sellerId]);
        $mobileStats['posts'] = (int) $stmt->fetchColumn();

        if ($sellerType === 'user') {
            $stmtEx = $pdo->prepare('SELECT COUNT(*) FROM exchanges WHERE owner_id=?');
            $stmtEx->execute([$sellerId]);
            $mobileStats['posts'] += (int) $stmtEx->fetchColumn();
        }

        $stmt = $pdo->prepare('SELECT COUNT(*) FROM cart_items WHERE user_id=?');
        $stmt->execute([(int) $_SESSION['user_id']]);
        $mobileStats['cart'] = (int) $stmt->fetchColumn();

        $stmt = $pdo->prepare(
            "SELECT COUNT(*) FROM exchange_requests er JOIN exchanges e ON e.exchange_id=er.exchange_id WHERE e.owner_id=? AND er.status='pending'"
        );
        $stmt->execute([(int) $_SESSION['user_id']]);
        $mobileStats['exchange_req'] = (int) $stmt->fetchColumn();

        $stmt = $pdo->prepare("SELECT COUNT(*) FROM orders WHERE user_id=? AND payment_status='pending'");
        $stmt->execute([(int) $_SESSION['user_id']]);
        $mobileStats['pending_orders'] = (int) $stmt->fetchColumn();
    } catch (Throwable $e) {
    }
}
?>

<link rel="stylesheet" href="/assets/css/layouts/header.css?v=<?= filemtime(__DIR__ . '/../assets/css/layouts/header.css') ?>">
<!-- ===== TOP BAR ===== -->
<header class="site-header">
    <div class="header-topbar">
        <!-- Mobile Menu Toggle -->
        <button class="mobile-menu-btn" id="openMobileMenuBtn" aria-label="เปิดเมนู">
            <svg width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round">
                <line x1="3" y1="12" x2="21" y2="12"></line>
                <line x1="3" y1="6" x2="21" y2="6"></line>
                <line x1="3" y1="18" x2="21" y2="18"></line>
            </svg>
        </button>
        <!-- Logo -->
        <a href="/pages/home.php" class="header-logo">
            <img
                src="/assets/image/logo.png"
                alt="โลโก้ วนวรรณ"
                onerror="this.style.display='none'"
            >
            <div class="header-logo__text">
                <span class="header-logo__name">วนวรรณ</span>
                <span class="header-logo__tagline">Buy • Sell • Exchange</span>
            </div>
        </a>
        <!-- Search Bar -->
        <div class="header-search">
            <form action="/pages/search.php" method="GET" role="search" onclick="document.getElementById('headerSearchInput').focus()">
                <div class="ac-wrap">
                    <input
                        type="text"
                        name="q"
                        id="headerSearchInput"
                        placeholder="ค้นหาตามชื่อเรื่อง ผู้เขียน หรือ ISBN..."
                        value="<?= htmlspecialchars($_GET['q'] ?? '') ?>"
                        aria-label="ค้นหาหนังสือ"
                        autocomplete="off"
                    >
                    <div class="ac-dropdown" id="acDropdown" role="listbox"></div>
                </div>
                <?php if (basename($_SERVER['SCRIPT_NAME'] ?? '') === 'search.php'): ?>
                    <?php /* อยู่ในหน้าค้นหา: ค้นคำใหม่โดยคงตัวกรองประเภท/หมวดหมู่ที่เลือกไว้ */ ?>
                    <?php foreach (['type', 'category'] as $keepFilter): ?>
                        <?php if (($_GET[$keepFilter] ?? '') !== ''): ?>
                            <input type="hidden" name="<?= $keepFilter ?>" value="<?= htmlspecialchars((string) $_GET[$keepFilter]) ?>">
                        <?php endif; ?>
                    <?php endforeach; ?>
                <?php endif; ?>
                <button type="submit" aria-label="ค้นหา">
                    <svg width="17" height="17" viewBox="0 0 24 24" fill="none"
                         stroke="currentColor" stroke-width="2"
                         stroke-linecap="round" stroke-linejoin="round">
                        <circle cx="11" cy="11" r="8"/>
                        <line x1="21" y1="21" x2="16.65" y2="16.65"/>
                    </svg>
                </button>
            </form>
        </div>
        <!-- Action Icons + Avatar -->
        <div class="header-actions">
            <!-- ปุ่มโพสต์หนังสือแบบลัด -->
            <?php if (!empty($_SESSION['user_id'])): ?>

                <div class="quick-post-wrapper">
                    <button class="quick-post-btn force-mobile-mini" aria-label="เพิ่มโพสต์">
                    <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                        <line x1="12" y1="5" x2="12" y2="19"></line>
                        <line x1="5" y1="12" x2="19" y2="12"></line>
                    </svg>
                    <span class="btn-text">เพิ่มโพสต์</span>
                </button>
                    <div class="quick-post-dropdown">
                    <a href="/pages/sell_used_book.php" class="quick-post-item">
                        <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="quick-post-icon">
                            <path d="M4 19.5v-15A2.5 2.5 0 0 1 6.5 2H20v20H6.5a2.5 2.5 0 0 1 0-5H20"></path>
                        </svg>
                        โพสต์สินค้ามือ 2
                    </a>
                    <a href="/pages/post_exchange.php" class="quick-post-item">
                        <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="quick-post-icon">
                            <path d="M17 2l4 4-4 4"></path>
                            <path d="M3 11v-1a4 4 0 0 1 4-4h14"></path>
                            <path d="M7 22l-4-4 4-4"></path>
                            <path d="M21 13v1a4 4 0 0 1-4 4H3"></path>
                        </svg>
                        โพสต์สำหรับแลกเปลี่ยนสินค้า
                    </a>
                    </div>
                </div>
            <?php else: ?>

                <a href="#" class="quick-post-btn force-mobile-mini" aria-label="เพิ่มโพสต์" onclick="event.preventDefault(); requireLoginPopup('เข้าสู่ระบบเพื่อโพสต์หนังสือ', 'คุณต้องเข้าสู่ระบบก่อนเพื่อเพิ่มโพสต์ใหม่')">
                <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                    <line x1="12" y1="5" x2="12" y2="19"></line>
                    <line x1="5" y1="12" x2="19" y2="12"></line>
                </svg>
                <span class="btn-text">เพิ่มโพสต์</span>
            </a>
            <?php endif; ?>

            <!-- แผนที่ร้านและหนังสือใกล้ฉัน -->
            <a href="/pages/map_search.php" class="icon-btn" aria-label="แผนที่ร้านและหนังสือใกล้ฉัน" title="ค้นหาบนแผนที่">
                <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                    <path d="M21 10c0 7-9 13-9 13s-9-6-9-13a9 9 0 0 1 18 0z"></path>
                    <circle cx="12" cy="10" r="3"></circle>
                </svg>
            </a>
            <!-- ตะกร้าสินค้า -->
            <?php if (!empty($_SESSION['user_id'])): ?>

                <a href="/pages/cart.php" class="icon-btn" aria-label="ตะกร้าสินค้า">
                <svg width="20" height="20" viewBox="0 0 24 24" fill="none"
                     stroke="currentColor" stroke-width="2"
                     stroke-linecap="round" stroke-linejoin="round">
                    <circle cx="9" cy="21" r="1"/>
                    <circle cx="20" cy="21" r="1"/>
                    <path d="M1 1h4l2.68 13.39a2 2 0 0 0 2 1.61h9.72
                             a2 2 0 0 0 2-1.61L23 6H6"/>
                </svg>
            </a>
            <?php else: ?>

                <a href="#" class="icon-btn" aria-label="ตะกร้าสินค้า" onclick="event.preventDefault(); requireLoginPopup('เข้าสู่ระบบเพื่อดูตะกร้า', 'คุณต้องเข้าสู่ระบบก่อนเพื่อดูตะกร้าสินค้า')">
                <svg width="20" height="20" viewBox="0 0 24 24" fill="none"
                     stroke="currentColor" stroke-width="2"
                     stroke-linecap="round" stroke-linejoin="round">
                    <circle cx="9" cy="21" r="1"/>
                    <circle cx="20" cy="21" r="1"/>
                    <path d="M1 1h4l2.68 13.39a2 2 0 0 0 2 1.61h9.72
                             a2 2 0 0 0 2-1.61L23 6H6"/>
                </svg>
            </a>
            <?php endif; ?>

            <!-- รายการโปรด -->
            <?php if (!empty($_SESSION['user_id'])): ?>

                <a href="/pages/wishlist.php" class="icon-btn" aria-label="รายการโปรด">
                <svg width="20" height="20" viewBox="0 0 24 24" fill="none"
                     stroke="currentColor" stroke-width="2"
                     stroke-linecap="round" stroke-linejoin="round">
                    <path d="M20.84 4.61a5.5 5.5 0 0 0-7.78 0L12 5.67
                             l-1.06-1.06a5.5 5.5 0 0 0-7.78 7.78l1.06 1.06
                             L12 21.23l7.78-7.78 1.06-1.06a5.5 5.5 0 0 0 0-7.78z"/>
                </svg>
            </a>
            <?php else: ?>

                <a href="#" class="icon-btn" aria-label="รายการโปรด" onclick="event.preventDefault(); requireLoginPopup('เข้าสู่ระบบเพื่อดูรายการโปรด', 'คุณต้องเข้าสู่ระบบก่อนเพื่อดูรายการโปรด')">
                <svg width="20" height="20" viewBox="0 0 24 24" fill="none"
                     stroke="currentColor" stroke-width="2"
                     stroke-linecap="round" stroke-linejoin="round">
                    <path d="M20.84 4.61a5.5 5.5 0 0 0-7.78 0L12 5.67
                             l-1.06-1.06a5.5 5.5 0 0 0-7.78 7.78l1.06 1.06
                             L12 21.23l7.78-7.78 1.06-1.06a5.5 5.5 0 0 0 0-7.78z"/>
                </svg>
            </a>
            <?php endif; ?>

            <!-- การแจ้งเตือน -->
            <?php if (!empty($_SESSION['user_id'])): ?>

                <div class="notification-wrapper">
                    <a href="/pages/notifications.php" class="icon-btn" aria-label="การแจ้งเตือน">
                    <svg width="20" height="20" viewBox="0 0 24 24" fill="none"
                         stroke="currentColor" stroke-width="2"
                         stroke-linecap="round" stroke-linejoin="round">
                        <path d="M6 8a6 6 0 0 1 12 0c0 7 3 9 3 9H3s3-2 3-9"/>
                        <path d="M10.3 21a1.94 1.94 0 0 0 3.4 0"/>
                    </svg>
                        <!-- แสดง badge จุดแดง ถ้ามีการแจ้งเตือน -->
                        <span class="icon-btn__badge notification-live-badge force-status-dot" title="<?=$headerUnreadCount?> รายการใหม่" <?=$headerUnreadCount > 0 ? '' : 'hidden'?>></span>
                </a>
                    <div class="notification-dropdown">
                        <div class="notification-header">การแจ้งเตือนล่าสุด</div>
                        <div class="notification-list" id="headerNotificationList">
                            <?php if (empty($headerNotificationsList)): ?>

                                <div class="notification-empty" id="headerNotificationEmpty">ยังไม่มีการแจ้งเตือนในขณะนี้</div>
                            <?php else: ?>

                                <?php foreach ($headerNotificationsList as $notice): ?>

                                    <a href="/pages/notifications.php?read=<?=$notice['notification_id']?>" class="notification-item <?= htmlspecialchars($notice['notification_type']) ?> <?=$notice['is_read'] ? '' : 'unread'?>">
                                    <span class="notification-icon">
                                            <?php if ($notice['notification_type'] === 'order'): ?>

                                                <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M6 8h12l1 13H5zM9 9V6a3 3 0 0 1 6 0v3"/></svg>
                                            <?php elseif ($notice['notification_type'] === 'exchange'): ?>

                                                <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M4 7h14M15 4l3 3-3 3M20 17H6M9 14l-3 3 3 3"/></svg>
                                            <?php elseif ($notice['notification_type'] === 'chat'): ?>

                                                <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M21 15a4 4 0 0 1-4 4H8l-5 3V7a4 4 0 0 1 4-4h10a4 4 0 0 1 4 4z"/></svg>
                                            <?php elseif ($notice['notification_type'] === 'follow'): ?>

                                                <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><circle cx="9" cy="8" r="4"/><path d="M2 21a7 7 0 0 1 14 0M19 8v6M16 11h6"/></svg>
                                            <?php else: ?>

                                                <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M18 8a6 6 0 0 0-12 0c0 7-3 7-3 9h18c0-2-3-2-3-9M10 21h4"/></svg>
                                            <?php endif; ?>

                                        </span>
                                    <span class="notification-content">
                                            <h4><?= htmlspecialchars($notice['title']) ?></h4>
                                            <p><?= htmlspecialchars(wanawanNotificationText($pdo, $notice['message'])) ?></p>
                                            <span class="notification-time"><?= date('H:i', strtotime($notice['created_at'])) ?></span>
                                    </span>
                                </a>
                                <?php endforeach; ?>

                            <?php endif; ?>

                        </div>
                        <a href="/pages/notifications.php" class="notification-footer">ดูการแจ้งเตือนทั้งหมด</a>
                    </div>
                </div>
            <?php else: ?>

                <a href="#" class="icon-btn" aria-label="การแจ้งเตือน" onclick="event.preventDefault(); requireLoginPopup('เข้าสู่ระบบเพื่อดูการแจ้งเตือน', 'คุณต้องเข้าสู่ระบบก่อนเพื่อดูการแจ้งเตือน')">
                <svg width="20" height="20" viewBox="0 0 24 24" fill="none"
                     stroke="currentColor" stroke-width="2"
                     stroke-linecap="round" stroke-linejoin="round">
                    <path d="M6 8a6 6 0 0 1 12 0c0 7 3 9 3 9H3s3-2 3-9"/>
                    <path d="M10.3 21a1.94 1.94 0 0 0 3.4 0"/>
                </svg>
            </a>
            <?php endif; ?>

            <!-- ระบบหลังบ้าน (เฉพาะ Admin) -->
            <?php if (!empty($_SESSION['role']) && $_SESSION['role'] === 'super_admin'): ?>

                <a href="/admin/index.php" class="icon-btn" aria-label="ระบบหลังบ้าน (Admin)" title="ระบบหลังบ้าน">
                <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                    <rect x="3" y="3" width="18" height="18" rx="2" ry="2"></rect>
                    <line x1="3" y1="9" x2="21" y2="9"></line>
                    <line x1="9" y1="21" x2="9" y2="9"></line>
                </svg>
            </a>
            <?php endif; ?>

            <!-- Avatar / บัญชีผู้ใช้ -->
            <?php if (!empty($_SESSION['user_id'])): ?>

                <a href="/pages/profile.php" aria-label="โปรไฟล์ของฉัน">
                    <img
                        src="<?= htmlspecialchars($_SESSION['avatar'] ?? '') ?>"
                        alt="<?= htmlspecialchars($_SESSION['email'] ?? 'User') ?>"
                        class="header-avatar"
                        onerror="this.onerror=null;this.src='/assets/image/default_avatar.svg'"
                    >
                </a>
            <?php else: ?>

                <a href="/pages/login.php" class="icon-btn" aria-label="เข้าสู่ระบบ">
                    <svg width="20" height="20" viewBox="0 0 24 24" fill="none"
                         stroke="currentColor" stroke-width="2"
                         stroke-linecap="round" stroke-linejoin="round">
                        <path d="M20 21v-2a4 4 0 0 0-4-4H8a4 4 0 0 0-4 4v2"/>
                        <circle cx="12" cy="7" r="4"/>
                    </svg>
                </a>
            <?php endif; ?>

        </div>
    </div>
    <!-- ===== BREADCRUMB BAR ===== -->
    <?php if (!empty($breadcrumbs)): ?>

        <nav class="header-breadcrumb" aria-label="Breadcrumb">
            <?php foreach ($breadcrumbs as $i => $crumb):
            $isLast = ($i === count($breadcrumbs) - 1);
        ?>

                <?php if ($i > 0): ?>

                    <span class="header-breadcrumb__sep">›</span>
                <?php endif; ?>

                <?php if (!$isLast && !empty($crumb['url'])): ?>

                    <a href="<?= htmlspecialchars($crumb['url']) ?>">
                    <?= htmlspecialchars($crumb['label']) ?>
                </a>
                <?php else: ?>

                    <span class="header-breadcrumb__current">
                    <?= htmlspecialchars($crumb['label']) ?>
                </span>
                <?php endif; ?>

            <?php endforeach; ?>

        </nav>
    <?php endif; ?>

    <!-- ===== CATEGORY TAB BAR ===== -->
    <?php require __DIR__ . '/category_tabs.php'; ?>

    <!-- ===== MOBILE SIDEBAR (HAMBURGER MENU) ===== -->
    <link rel="stylesheet" href="/assets/css/layouts/mobile-menu.css?v=<?= filemtime(__DIR__ . '/../assets/css/layouts/mobile-menu.css') ?>">
    <div class="mobile-sidebar-overlay" id="mobileSidebarOverlay"></div>
    <aside class="mobile-sidebar" id="mobileSidebar">
        <div class="msb-header">
            <a href="/pages/home.php" class="msb-logo">
                <img src="/assets/image/logo.png" alt="โลโก้ วนวรรณ">
                <div class="msb-logo-text">
                    <span class="msb-logo-name">วนวรรณ</span>
                    <span class="msb-logo-tag">เมนูนำทางหลัก</span>
                </div>
            </a>
            <button class="msb-close" id="closeMobileMenuBtn">
                <svg width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round"><line x1="18" y1="6" x2="6" y2="18"></line><line x1="6" y1="6" x2="18" y2="18"></line></svg>
            </button>
        </div>
        <?php if (!empty($mobileUser)): ?>

            <div class="msb-user">
                <a href="/pages/profile.php" class="msb-user-info" style="text-decoration: none; color: inherit;">
                    <?php
                    $mAvatar = !empty($mobileUser['profile_image'])
                        ? (str_starts_with($mobileUser['profile_image'], 'http')
                            ? $mobileUser['profile_image']
                            : (str_starts_with($mobileUser['profile_image'], 'uploads/')
                                ? '/pages/' . $mobileUser['profile_image']
                                : '/assets/image/' . $mobileUser['profile_image']))
                        : '/assets/image/default_avatar.svg';
                    ?>

                    <img src="<?= htmlspecialchars($mAvatar) ?>" class="msb-avatar" alt="">
                    <div class="msb-user-details">
                        <h3 class="msb-user-name">
                        <?= htmlspecialchars($mobileUser['display_name'] ?: 'สมาชิกวนวรรณ') ?>
                        <span class="msb-user-badge">นักอ่าน</span>
                        </h3>
                        <p class="msb-user-handle">@<?= htmlspecialchars(explode('@', $mobileUser['email'])[0]) ?></p>
                        <p class="msb-user-loc">
                        <svg width="12" height="12" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round"><path d="M21 10c0 7-9 13-9 13s-9-6-9-13a9 9 0 0 1 18 0z"></path><circle cx="12" cy="10" r="3"></circle></svg>
                        <?= htmlspecialchars($mobileUser['province'] ?? 'อ.เมืองนครราชสีมา') ?>

                        </p>
                    </div>
                </a>
                <div class="msb-stats">
                    <div class="msb-stat-box">
                        <div class="msb-stat-val"><?= number_format($mobileStats['followers']) ?></div>
                        <div class="msb-stat-lbl">ผู้ติดตาม</div>
                    </div>
                    <div class="msb-stat-box">
                        <div class="msb-stat-val"><?= number_format($mobileStats['following']) ?></div>
                        <div class="msb-stat-lbl">กำลังติดตาม</div>
                    </div>
                    <div class="msb-stat-box">
                        <div class="msb-stat-val"><?= number_format($mobileStats['posts']) ?></div>
                        <div class="msb-stat-lbl">โพสต์ของฉัน</div>
                    </div>
                </div>
            </div>
            <div class="msb-nav">
                <div class="msb-nav-group">บริการหลัก</div>
                <button class="msb-dropdown-btn" onclick="this.classList.toggle('active'); document.getElementById('msbHomeDrop').classList.toggle('active')">
                    <div class="msb-link-icon-wrap"><span class="msb-link-icon"><svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M3 9l9-7 9 7v11a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2z"></path><polyline points="9 22 9 12 15 12 15 22"></polyline></svg></span> หน้าหลัก
                    </div>
                    <svg class="msb-dropdown-icon" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><polyline points="6 9 12 15 18 9"></polyline></svg>
            </button>
                <div class="msb-dropdown-content" id="msbHomeDrop">
                <a href="/pages/new_books.php" class="msb-sublink">หนังสือมือ 1</a>
                <a href="/pages/used_books.php" class="msb-sublink">หนังสือมือ 2</a>
                <a href="/pages/exchange_books.php" class="msb-sublink">ลานแลกเปลี่ยน</a>
                </div>
                <div class="msb-nav-group">เมนูโปรไฟล์</div>
                <a href="/pages/profile.php" class="msb-link">
                <span class="msb-link-icon"><svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M20 21v-2a4 4 0 0 0-4-4H8a4 4 0 0 0-4 4v2"></path><circle cx="12" cy="7" r="4"></circle></svg></span> โปรไฟล์
            </a>
            <a href="/pages/orders.php" class="msb-link">
                <span class="msb-link-icon"><svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z"></path><polyline points="14 2 14 8 20 8"></polyline><line x1="16" y1="13" x2="8" y2="13"></line><line x1="16" y1="17" x2="8" y2="17"></line><polyline points="10 9 9 9 8 9"></polyline></svg></span> รายการสั่งซื้อของฉัน
                    <?php if($mobileStats['pending_orders'] > 0): ?><span class="msb-badge"><?= $mobileStats['pending_orders'] ?></span><?php endif; ?>

                </a>
            <a href="/pages/seller_market.php" class="msb-link">
                <span class="msb-link-icon"><svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M6 2L3 6v14a2 2 0 0 0 2 2h14a2 2 0 0 0 2-2V6l-3-4z"></path><line x1="3" y1="6" x2="21" y2="6"></line><path d="M16 10a4 4 0 0 1-8 0"></path></svg></span> ตลาดซื้อขาย
            </a>
            <a href="/pages/exchange_requests.php" class="msb-link">
                <span class="msb-link-icon"><svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><polyline points="23 4 23 10 17 10"></polyline><polyline points="1 20 1 14 7 14"></polyline><path d="M3.51 9a9 9 0 0 1 14.85-3.36L23 10M1 14l4.64 4.36A9 9 0 0 0 20.49 15"></path></svg></span> ลานแลกเปลี่ยน
                    <?php if($mobileStats['exchange_req'] > 0): ?><span class="msb-badge"><?= $mobileStats['exchange_req'] ?></span><?php endif; ?>

                </a>
            <a href="/pages/chat.php" class="msb-link">
                <span class="msb-link-icon"><svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M21 15a2 2 0 0 1-2 2H7l-4 4V5a2 2 0 0 1 2-2h14a2 2 0 0 1 2 2z"></path></svg></span> กล่องข้อความ
                    <?php if($headerUnreadCount > 0): ?><span class="msb-badge"><?= $headerUnreadCount ?></span><?php endif; ?>

                </a>
                <div class="msb-nav-group">ผู้ช่วย AI ของคุณ</div>
                <a href="/pages/digital_twin.php?discover=1" class="msb-link">
                <span class="msb-link-icon"><svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M21 15a2 2 0 0 1-2 2H7l-4 4V5a2 2 0 0 1 2-2h14a2 2 0 0 1 2 2z"></path></svg></span> Digital Twin
            </a>
            <a href="/pages/mood_match.php" class="msb-link">
                <span class="msb-link-icon"><svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M2 3h6a4 4 0 0 1 4 4v14a3 3 0 0 0-3-3H2z"></path><path d="M22 3h-6a4 4 0 0 0-4 4v14a3 3 0 0 1 3-3h7z"></path></svg></span> Mood Match
            </a>
            <a href="/pages/book_genome.php" class="msb-link">
                <span class="msb-link-icon"><svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><polygon points="13 2 3 14 12 14 11 22 21 10 12 10 13 2"></polygon></svg></span> Book Genome
            </a>
                <div class="msb-nav-group">บัญชีและการตั้งค่า</div>
                <a href="/pages/location_settings.php" class="msb-link">
                <span class="msb-link-icon"><svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M21 10c0 7-9 13-9 13s-9-6-9-13a9 9 0 0 1 18 0z"></path><circle cx="12" cy="10" r="3"></circle></svg></span> ตั้งค่าตำแหน่งที่อยู่
            </a>
            <a href="/pages/profile.php?tab=notify" class="msb-link <?= (isset($_GET['tab']) && $_GET['tab'] === 'notify') ? 'active' : '' ?>">
                <span class="msb-link-icon"><svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M18 8A6 6 0 0 0 6 8c0 7-3 9-3 9h18s-3-2-3-9"></path><path d="M13.73 21a2 2 0 0 1-3.46 0"></path></svg></span> ตั้งค่าการแจ้งเตือน
                    <?php if (isset($_GET['tab']) && $_GET['tab'] === 'notify'): ?>
                        <div class="msb-badge-dot"></div>
                    <?php endif; ?>

                </a>
            <a href="/pages/policies.php#privacy" class="msb-link">
                <span class="msb-link-icon"><svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><rect x="3" y="11" width="18" height="11" rx="2" ry="2"></rect><path d="M7 11V7a5 5 0 0 1 10 0v4"></path></svg></span> ความเป็นส่วนตัวและความปลอดภัย
            </a>
            </div>
            <!-- Logout button was moved to the very bottom -->
        <?php else: ?>

            <div class="msb-user" style="text-align:center; padding: 40px 20px;">
                <img src="/assets/image/logo.png" alt="โลโก้" style="height:60px; margin-bottom:20px; opacity:0.8;">
                <h3 style="color:var(--secondary-color); margin-bottom:8px;">เข้าสู่ระบบเพื่อใช้งานเต็มรูปแบบ</h3>
                <p style="color:var(--text-muted); font-size:13px; margin-bottom:20px;">ซื้อขายและแลกเปลี่ยนหนังสือกับเพื่อนนักอ่าน</p>
                <a href="/pages/login.php" class="msb-login-btn">เข้าสู่ระบบ / สมัครสมาชิก</a>
            </div>
            <div class="msb-nav">
                <div class="msb-nav-group">บริการหลัก</div>
                <button class="msb-dropdown-btn" onclick="this.classList.toggle('active'); document.getElementById('msbHomeDropGuest').classList.toggle('active')">
                    <div class="msb-link-icon-wrap"><span class="msb-link-icon"><svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M3 9l9-7 9 7v11a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2z"></path><polyline points="9 22 9 12 15 12 15 22"></polyline></svg></span> หน้าหลัก
                    </div>
                    <svg class="msb-dropdown-icon" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><polyline points="6 9 12 15 18 9"></polyline></svg>
            </button>
                <div class="msb-dropdown-content" id="msbHomeDropGuest">
                <a href="/pages/new_books.php" class="msb-sublink">หนังสือมือ 1</a>
                <a href="/pages/used_books.php" class="msb-sublink">หนังสือมือ 2</a>
                <a href="/pages/exchange_books.php" class="msb-sublink">ลานแลกเปลี่ยน</a>
                </div>
                <a href="/pages/seller_market.php" class="msb-link"><span class="msb-link-icon"><svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M4 19.5A2.5 2.5 0 0 1 6.5 17H20"></path><path d="M6.5 2H20v20H6.5A2.5 2.5 0 0 1 4 19.5v-15A2.5 2.5 0 0 1 6.5 2z"></path></svg></span> คลังหนังสือมือสอง</a>
            <a href="/pages/map_search.php" class="msb-link"><span class="msb-link-icon"><svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M21 10c0 7-9 13-9 13s-9-6-9-13a9 9 0 0 1 18 0z"></path><circle cx="12" cy="10" r="3"></circle></svg></span> แผนที่ร้านหนังสือ</a>
                <div class="msb-nav-group">ผู้ช่วย AI ของคุณ</div>
                <a href="/pages/digital_twin.php?discover=1" class="msb-link">
                <span class="msb-link-icon"><svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M21 15a2 2 0 0 1-2 2H7l-4 4V5a2 2 0 0 1 2-2h14a2 2 0 0 1 2 2z"></path></svg></span> Digital Twin
            </a>
            <a href="/pages/mood_match.php" class="msb-link">
                <span class="msb-link-icon"><svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M2 3h6a4 4 0 0 1 4 4v14a3 3 0 0 0-3-3H2z"></path><path d="M22 3h-6a4 4 0 0 0-4 4v14a3 3 0 0 1 3-3h7z"></path></svg></span> Mood Match
            </a>
            <a href="/pages/book_genome.php" class="msb-link">
                <span class="msb-link-icon"><svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><polygon points="13 2 3 14 12 14 11 22 21 10 12 10 13 2"></polygon></svg></span> Book Genome
            </a>
            </div>
        <?php endif; ?>

        <div class="msb-nav" style="padding-top: 10px; padding-bottom: 30px; border-top: 1px solid var(--border-color); margin-top: 15px;">
            <div class="msb-nav-group">ช่วยเหลือและข้อมูลระบบ</div>
            <a href="/pages/policies.php#help" class="msb-link">
                <span class="msb-link-icon"><svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><circle cx="12" cy="12" r="10"></circle><path d="M9.09 9a3 3 0 0 1 5.83 1c0 2-3 3-3 3"></path><line x1="12" y1="17" x2="12.01" y2="17"></line></svg></span> ศูนย์ช่วยเหลือและคำถามที่พบบ่อย
            </a>
            <a href="/pages/policies.php" class="msb-link">
                <span class="msb-link-icon"><svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z"></path><polyline points="14 2 14 8 20 8"></polyline><line x1="16" y1="13" x2="8" y2="13"></line><line x1="16" y1="17" x2="8" y2="17"></line><polyline points="10 9 9 9 8 9"></polyline></svg></span> ข้อกำหนดและนโยบายความเป็นส่วนตัว
            </a>
            <div style="margin-top: 25px; padding: 0 20px; text-align: center; font-size: 11px; color: var(--text-muted);">
                <p style="margin: 0 0 4px;">© <?= date('Y') ?> วนวรรณ – Buy Sell Exchange</p>
                <p style="margin: 0;">Supported by Wannawan Archive</p>
            </div>
            <?php if (!empty($_SESSION['user_id'])): ?>

                <div class="msb-footer" style="border-top: none; padding-top: 15px; margin-top: 15px;">
                    <a href="#" class="msb-logout" onclick="event.preventDefault(); document.getElementById('msbLogoutForm').submit();">
                    <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M9 21H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h4"/><polyline points="16 17 21 12 16 7"/><line x1="21" y1="12" x2="9" y2="12"/></svg>
                    ออกจากระบบ
                </a>
                    <form id="msbLogoutForm" action="/process/logout.php" method="POST" style="display:none;"></form>
                </div>
            <?php endif; ?>

        </div>
    </aside>
    <script>
        document.addEventListener('DOMContentLoaded', function () {
            var openBtn = document.getElementById('openMobileMenuBtn');
            var closeBtn = document.getElementById('closeMobileMenuBtn');
            var sidebar = document.getElementById('mobileSidebar');
            var overlay = document.getElementById('mobileSidebarOverlay');
            if (sidebar && overlay) {
                if (openBtn) {
                    openBtn.addEventListener('click', function (e) {
                        e.preventDefault();
                        sidebar.classList.add('active');
                        overlay.classList.add('active');
                        // Lock scroll: ใช้ html แทน body เพื่อหลีกเลี่ยง Safari/iPad touch bug
                        document.documentElement.style.overflow = 'hidden';
                    });
                }
                function closeSidebar() {
                    sidebar.classList.remove('active');
                    overlay.classList.remove('active');
                    document.documentElement.style.overflow = '';
                }
                if (closeBtn) closeBtn.addEventListener('click', closeSidebar);
                overlay.addEventListener('click', closeSidebar);
                overlay.addEventListener('touchend', function (e) {
                    e.preventDefault();
                    closeSidebar();
                });

                // iPad Safari: ป้องกัน touch บน sidebar bubble ขึ้น overlay
                sidebar.addEventListener('click', function (e) {
                    e.stopPropagation();
                });
                sidebar.addEventListener('touchend', function (e) {
                    // อนุญาตให้ links ใน sidebar navigate ได้ตามปกติ
                    // (ไม่ preventDefault เพื่อให้ anchor tag ทำงาน)
                    e.stopPropagation();
                });
            }
        });
    </script>
</header>
<script src="/assets/js/shop-actions.js?v=<?= filemtime(__DIR__ . '/../assets/js/shop-actions.js') ?>" defer></script>
<script src="/assets/js/escape-close.js?v=<?= filemtime(__DIR__ . '/../assets/js/escape-close.js') ?>" defer></script>
<script src="/assets/js/followers-link.js?v=<?= filemtime(__DIR__ . '/../assets/js/followers-link.js') ?>" defer></script>
<script src="/assets/js/announcement-drag.js?v=<?= filemtime(__DIR__ . '/../assets/js/announcement-drag.js') ?>" defer></script>
<?php if(!empty($_SESSION['user_id'])):?>
    <script src="/assets/js/notification-live.js?v=<?=filemtime(__DIR__.'/../assets/js/notification-live.js')?>" defer></script>
<?php endif;?>

<script>
    (function () {
        var inp = document.getElementById('headerSearchInput'),
            drop = document.getElementById('acDropdown');
        if (!inp || !drop) return;
        var timer,
            lastQ = '',
            focusIdx = -1,
            items = [];
        function escRe(s) {
            return s.replace(/[.*+?^${}()|[\]\\]/g, '\\$&');
        }
        function hi(t, q) {
            return q ? t.replace(new RegExp('(' + escRe(q) + ')', 'gi'), '<mark>$1</mark>') : t;
        }
        function bc(c) {
            return c === 'exchange' ? 'ac-badge--exchange' : c === 'used' ? 'ac-badge--used' : 'ac-badge--new';
        }
        function bl(c) {
            return c === 'exchange'
                ? '\u0e41\u0e25\u0e01\u0e40\u0e1b\u0e25\u0e35\u0e48\u0e22\u0e19'
                : c === 'used'
                  ? '\u0e21\u0e37\u0e2d\u0e2a\u0e2d\u0e07'
                  : '\u0e21\u0e37\u0e2d\u0e2b\u0e19\u0e36\u0e48\u0e07';
        }
        function detUrl(it) {
            return '/pages/book_detail.php?source=' + (it.type === 'exchange' ? 'exchange' : 'book') + '&id=' + it.id;
        }
        function close() {
            drop.classList.remove('open');
            focusIdx = -1;
        }
        function render(data, q) {
            items = data;
            focusIdx = -1;
            if (!data.length) {
                close();
                return;
            }
            var html = '';
            data.forEach(function (it, i) {
                html +=
                    '<a class="ac-item" href="' +
                    detUrl(it) +
                    '" data-idx="' +
                    i +
                    '">' +
                    '<img class="ac-img" src="' +
                    it.image +
                    '" alt="" loading="lazy">' +
                    '<div class="ac-texts"><div class="ac-title">' +
                    hi(it.title, q) +
                    '</div>' +
                    (it.author ? '<div class="ac-author">' + hi(it.author, q) + '</div>' : '') +
                    '</div>' +
                    '<span class="ac-badge ' +
                    bc(it.cond) +
                    '">' +
                    bl(it.cond) +
                    '</span></a>';
            });
            html +=
                '<a class="ac-footer" href="/pages/search.php?q=' +
                encodeURIComponent(q) +
                '">\u0e14\u0e39\u0e1c\u0e25\u0e01\u0e32\u0e23\u0e04\u0e49\u0e19\u0e2b\u0e32\u0e17\u0e31\u0e49\u0e07\u0e2b\u0e21\u0e14 \u2192</a>';
            drop.innerHTML = html;
            drop.classList.add('open');
        }
        function doFetch(q) {
            if (q === lastQ) return;
            lastQ = q;
            clearTimeout(timer);
            if (q.length < 1) {
                close();
                return;
            }
            timer = setTimeout(function () {
                fetch('/pages/handlers/search_autocomplete.php?q=' + encodeURIComponent(q))
                    .then(function (r) {
                        return r.json();
                    })
                    .then(function (data) {
                        if (inp.value.trim() === q) render(data, q);
                    })
                    .catch(function () {});
            }, 180);
        }
        inp.addEventListener('input', function () {
            doFetch(inp.value.trim());
        });
        inp.addEventListener('focus', function () {
            if (inp.value.trim()) doFetch(inp.value.trim());
        });
        inp.addEventListener('keydown', function (e) {
            var rows = drop.querySelectorAll('.ac-item');
            if (!drop.classList.contains('open')) return;
            if (e.key === 'ArrowDown') {
                e.preventDefault();
                focusIdx = Math.min(focusIdx + 1, rows.length - 1);
            } else if (e.key === 'ArrowUp') {
                e.preventDefault();
                focusIdx = Math.max(focusIdx - 1, -1);
            } else if (e.key === 'Enter' && focusIdx >= 0) {
                e.preventDefault();
                rows[focusIdx].click();
                return;
            } else if (e.key === 'Escape') {
                close();
                return;
            }
            rows.forEach(function (r, i) {
                r.classList.toggle('focused', i === focusIdx);
            });
            if (focusIdx >= 0 && items[focusIdx]) inp.value = items[focusIdx].title;
        });
        document.addEventListener('click', function (e) {
            if (!inp.closest('form').contains(e.target)) close();
        });
        inp.closest('form').addEventListener('submit', function () {
            close();
        });
    })();
</script>
