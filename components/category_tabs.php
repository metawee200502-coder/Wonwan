<?php
$catPage = basename($_SERVER['SCRIPT_NAME'] ?? '');
$catTab  = $_GET['tab'] ?? '';

$allowedPages = ['home.php', 'new_books.php', 'used_books.php', 'exchange_books.php'];
if (!in_array($catPage, $allowedPages)) {
    return;
}

// ตรวจสอบหน้าปัจจุบันเพื่อ highlight แท็บ
$isNew      = ($catPage === 'new_books.php') || (isset($active_zone) && $active_zone === 'new');
$isUsed     = ($catPage === 'used_books.php') || (isset($active_zone) && $active_zone === 'used');
$isExchange = ($catPage === 'exchange_books.php') || (isset($active_zone) && $active_zone === 'exchange');
?>

<link rel="stylesheet" href="/assets/css/components/category-tabs.css?v=<?= filemtime(__DIR__ . '/../assets/css/components/category-tabs.css') ?>">

<nav class="nav-menu-bar" aria-label="เมนูหลักหน้าแรก">
    <div class="nav-menu-bar__inner">
        <a href="/pages/new_books.php" class="<?= $isNew ? 'active' : '' ?>">
            <span class="nav-ico" aria-hidden="true">
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round">
                    <path d="M12 3v18M3 12h18"/>
                    <path d="m6.5 6.5 11 11M17.5 6.5l-11 11" opacity=".45"/>
                </svg>
            </span>
            เลือกอ่านเล่มใหม่
        </a>
        <a href="/pages/used_books.php" class="<?= $isUsed ? 'active' : '' ?>">
            <span class="nav-ico" aria-hidden="true">
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                    <path d="M4 19.5A2.5 2.5 0 0 1 6.5 17H20"/>
                    <path d="M6.5 2H20v20H6.5A2.5 2.5 0 0 1 4 19.5v-15A2.5 2.5 0 0 1 6.5 2Z"/>
                </svg>
            </span>
            ตามหาเล่มโปรด
        </a>
        <a href="/pages/exchange_books.php" class="<?= $isExchange ? 'active' : '' ?>">
            <span class="nav-ico" aria-hidden="true">
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                    <path d="M7 7h11l-3-3M18 7l-3 3"/>
                    <path d="M17 17H6l3 3M6 17l3-3"/>
                </svg>
            </span>
            ลานแลกเปลี่ยนหนังสือ
        </a>
    </div>
</nav>
