<?php
/*
 * Card data contract: pages pass one associative array in $book.
 * Keep support for explicitly supplied variables so the component can also
 * be reused by other pages without silently replacing real data with defaults.
 */
if (isset($book) && is_array($book)) {
    $book_id = (int) ($book['id'] ?? ($book['book_id'] ?? ($book_id ?? 0)));
    $title = (string) ($book['title'] ?? ($title ?? ''));
    $author = (string) ($book['author'] ?? ($author ?? ''));
    $price = (float) ($book['price'] ?? ($price ?? 0));
    $badge = (string) ($book['badge'] ?? ($badge ?? ''));
    // Each include is a new card, but PHP keeps variables in the caller scope.
    // Respect an explicitly empty image so a book without a cover cannot reuse
    // the previous card's cover.
    if (array_key_exists('image', $book)) {
        $image = $book['image'];
    } elseif (array_key_exists('image_cover', $book)) {
        $image = $book['image_cover'];
    } else {
        $image = null;
    }
    $wishlisted = !empty($book['wishlisted']);
    // If stock_quantity is provided, use it. Otherwise, assume in stock for backward compatibility
    $stock_quantity = array_key_exists('stock_quantity', $book) ? (int) $book['stock_quantity'] : 1;
}

$detail_source = ($card_type ?? '') === 'exchange' ? 'exchange' : 'book';
$exchange_status = $book['status'] ?? null;
$out_of_stock_text = 'สินค้าหมด';

if ($detail_source === 'exchange' && in_array($exchange_status, ['in_progress', 'completed'])) {
    $is_out_of_stock = true;
    $out_of_stock_text = $exchange_status === 'in_progress' ? 'กำลังเจรจา' : 'แลกเปลี่ยนแล้ว';
} else {
    $is_out_of_stock = ($stock_quantity ?? 1) <= 0;
}

$activePromotion = null;
if ($detail_source === 'book' && !empty($book_id) && isset($pdo)) {
    require_once __DIR__ . '/../config/promotions.php';
    $activePromotion = wanawanActiveBookPromotion($pdo, (int) $book_id);
}
$detail_url = '/pages/book_detail.php?source=' . $detail_source . '&id=' . (int) ($book_id ?? 0);
$source_seller_type = (string) ($book['seller_type'] ?? '');
$source_verified = !empty($book['seller_verified']);
if ($detail_source === 'exchange') {
    $source_seller_type = 'user';
} elseif ($source_seller_type === '' && !empty($book_id) && isset($pdo)) {
    $GLOBALS['_book_seller_type_cache'] = $GLOBALS['_book_seller_type_cache'] ?? [];
    if (!array_key_exists((int) $book_id, $GLOBALS['_book_seller_type_cache'])) {
        $sourceStmt = $pdo->prepare(
            "SELECT b.seller_type,CASE WHEN b.seller_type='publisher' THEN p.status='approved' WHEN b.seller_type='shop' THEN s.status='approved' ELSE 0 END seller_verified FROM books b LEFT JOIN publishers p ON b.seller_type='publisher' AND p.publisher_id=b.seller_id LEFT JOIN shops s ON b.seller_type='shop' AND s.shop_id=b.seller_id WHERE b.book_id=? LIMIT 1"
        );
        $sourceStmt->execute([(int) $book_id]);
        $sourceRow = $sourceStmt->fetch(PDO::FETCH_ASSOC) ?: ['seller_type' => 'user', 'seller_verified' => 0];
        $GLOBALS['_book_seller_type_cache'][(int) $book_id] = $sourceRow;
    }
    $source_seller_type = (string) $GLOBALS['_book_seller_type_cache'][(int) $book_id]['seller_type'];
    $source_verified = !empty($GLOBALS['_book_seller_type_cache'][(int) $book_id]['seller_verified']);
}
$sourceTag = match ($source_seller_type) {
    'publisher' => ['สินค้าจากสำนักพิมพ์', 'publisher'],
    'shop' => ['สินค้าจากร้านหนังสือ', 'shop'],
    'user' => ['ผู้ขายทั่วไป', 'user'],
    default => null
};
?>

<?php if (empty($GLOBALS['wanawan_css_loaded']['book_card'])): $GLOBALS['wanawan_css_loaded']['book_card'] = true; ?>

    <link rel="stylesheet" href="/assets/css/components/book-card.css?v=<?= filemtime(__DIR__ . '/../assets/css/components/book-card.css') ?>">
<?php endif; ?>

<!-- =============================================
     CARD TEMPLATE
     ============================================= -->
<article class="book-card <?= $is_out_of_stock ? 'is-out-of-stock' : '' ?>" onclick="location.href='<?= $detail_url ?>'">
    <!-- Zone ภาพ -->
    <div class="book-card__img-zone" <?= $is_out_of_stock ? 'data-oos-text="'.htmlspecialchars($out_of_stock_text).'"' : '' ?>>
        <?php if($is_out_of_stock): ?>

            <div class="out-of-stock-overlay"><?= htmlspecialchars($out_of_stock_text) ?></div>
        <?php endif; ?>

        <?php if (!empty($badge)): ?>

            <span class="book-card__badge"><?= htmlspecialchars($badge) ?></span>
        <?php endif; ?>

        <button class="book-card__wish <?= !empty($wishlisted)?'active':'' ?>" aria-label="<?= !empty($wishlisted)?'นำออกจากรายการโปรด':'เพิ่มในรายการโปรด' ?>" onclick="event.stopPropagation(); toggleWishlist(<?= (int)$book_id ?>, this, '<?= $detail_source ?>')">
            <svg width="15" height="15" viewBox="0 0 24 24" fill="none"
                 stroke="currentColor" stroke-width="2"
                 stroke-linecap="round" stroke-linejoin="round">
                <path d="M20.84 4.61a5.5 5.5 0 0 0-7.78 0L12 5.67
                         l-1.06-1.06a5.5 5.5 0 0 0-7.78 7.78
                         l1.06 1.06L12 21.23l7.78-7.78
                         1.06-1.06a5.5 5.5 0 0 0 0-7.78z"/>
            </svg>
        </button>
        <?php if (!empty($image)): ?>

            <img src="<?= htmlspecialchars($image) ?>" loading="lazy" decoding="async"
                 alt="<?= htmlspecialchars($title ?? 'ไม่มีชื่อ') ?>"
                 class="book-card__cover">
        <?php else: ?>

            <div class="book-card__placeholder">
                <svg width="40" height="40" viewBox="0 0 24 24" fill="none"
                     stroke="currentColor" stroke-width="1.2">
                    <rect x="3" y="3" width="18" height="18" rx="2"/>
                    <path d="M3 9h18M9 21V9"/>
                </svg>
            </div>
        <?php endif; ?>

    </div>
    <!-- Zone ข้อมูล -->
    <div class="book-card__info">
        <?php if($sourceTag||$activePromotion):?>
            <div class="book-card__tag-row">
                <?php if ($sourceTag): ?>

                    <span class="book-card__source-tag book-card__source-tag--<?= htmlspecialchars($sourceTag[1]) ?>"><?= htmlspecialchars($sourceTag[0]) ?></span>
                <?php endif; ?>

                <?php if($activePromotion):?><span class="book-card__promo" title="<?=htmlspecialchars($activePromotion['promotion_name'].' · '.$activePromotion['display_condition'])?>">โปร <?=htmlspecialchars($activePromotion['display_discount'])?></span>
                <?php endif;?>

            </div>
        <?php endif;?>

        <div class="book-card__title-row">
            <!-- ✅ แก้: เพิ่ม ?? 'ไม่มีชื่อ' ป้องกัน htmlspecialchars(null) -->
            <h3 class="book-card__title">
                <?php /* ลิงก์จริง ให้กด Tab มาที่ชื่อหนังสือแล้ว Enter เปิดรายละเอียดได้ (รายการแก้ไข SUS ข้อ 7) */ ?>
                <a class="book-card__link" href="<?= htmlspecialchars($detail_url) ?>"><?= htmlspecialchars($title ?? 'ไม่มีชื่อ') ?></a>
            </h3>
            <!-- ✅ แก้: เพิ่ม ?? 0 ป้องกัน number_format(null) -->
            <span class="book-card__price">
                <?= ($card_type ?? '') === 'exchange'
                    ? 'แลกเปลี่ยน'
                    : '฿ ' . number_format((float)($price ?? 0)) ?>
            </span>
        </div>
        <!-- ✅ แก้: เพิ่ม ?? '-' ป้องกัน htmlspecialchars(null) -->
        <p class="book-card__author">
            <?= htmlspecialchars($author ?? '-') ?>
        </p>
    </div>
    <!-- Zone ปุ่ม -->
    <div class="book-card__actions">
        <?php if (!empty($owner_controls)): ?>

            <div class="book-card__owner-actions" onclick="event.stopPropagation()">
                <a class="book-card__owner-btn" href="<?= $detail_source==='exchange'?'/pages/edit_exchange.php?id=':'/pages/edit_book.php?id=' ?><?= (int)$book_id ?>">แก้ไขรายละเอียด</a>
                <form method="post" action="/pages/profile.php?tab=<?= $detail_source==='exchange'?'exchange':'selling' ?>" onsubmit="return confirm('ต้องการลบโพสต์หนังสือนี้ใช่หรือไม่?')">
                    <input type="hidden" name="csrf_token" value="<?= htmlspecialchars((string)($owner_csrf_token ?? '')) ?>">
                    <input type="hidden" name="<?= $detail_source==='exchange'?'exchange_id':'book_id' ?>" value="<?= (int)$book_id ?>">
                    <button class="book-card__owner-btn book-card__owner-btn--delete" type="submit" name="<?= $detail_source==='exchange'?'delete_exchange':'delete_book' ?>">ลบโพสต์</button>
                </form>
            </div>
        <?php elseif ($card_type === 'exchange'): ?>

            <!-- ปุ่มแลกเปลี่ยน -->
            <?php if ($is_out_of_stock): ?>

                <button class="btn-exchange" style="background:#e0e0e0;color:#888;border-color:#ccc;cursor:not-allowed;" onclick="event.stopPropagation();">
                    <svg width="15" height="15" viewBox="0 0 24 24" fill="none"
                         stroke="currentColor" stroke-width="2"
                         stroke-linecap="round" stroke-linejoin="round">
                        <path d="M7 16V4m0 0L3 8m4-4l4 4"/>
                        <path d="M17 8v12m0 0l4-4m-4 4l-4-4"/>
                    </svg>
                    <?= htmlspecialchars($out_of_stock_text) ?>
                </button>
            <?php else: ?>

                <button class="btn-exchange"
                        onclick="event.stopPropagation(); location.href='/pages/exchange_request.php?exchange_id=<?= (int)$book_id ?>'">
                    <svg width="15" height="15" viewBox="0 0 24 24" fill="none"
                         stroke="currentColor" stroke-width="2"
                         stroke-linecap="round" stroke-linejoin="round">
                        <path d="M7 16V4m0 0L3 8m4-4l4 4"/>
                        <path d="M17 8v12m0 0l4-4m-4 4l-4-4"/>
                    </svg>
                    แลกเปลี่ยน
                </button>
            <?php endif; ?>

        <?php else: ?>

            <!-- ปุ่ม Add to Cart (มือ 1 / มือ 2) -->
            <?php if ($is_out_of_stock): ?>

                <button class="btn-add-cart" style="background:#e0e0e0;color:#888;cursor:not-allowed;" onclick="event.stopPropagation();">
                    สินค้าหมด
                </button>
            <?php else: ?>

                <button class="btn-add-cart" onclick="event.stopPropagation(); addToCart(<?= (int)$book_id ?>)">
                    <svg width="15" height="15" viewBox="0 0 24 24" fill="none"
                         stroke="currentColor" stroke-width="2.5"
                         stroke-linecap="round" stroke-linejoin="round">
                        <circle cx="9" cy="21" r="1"/>
                        <circle cx="20" cy="21" r="1"/>
                        <path d="M1 1h4l2.68 13.39a2 2 0 0 0 2 1.61h9.72a2 2 0 0 0 2-1.61L23 6H6"/>
                    </svg>
                    เพิ่มลงตะกร้า
                </button>
            <?php endif; ?>

        <?php endif; ?>

        <!-- ปุ่ม Digital Twin (ทุก type) -->
        <button class="btn-digital-twin" onclick="event.stopPropagation(); location.href='/pages/digital_twin.php?source=<?= $detail_source ?>&amp;id=<?= (int)$book_id ?>'">
            ✦ Digital Twin
        </button>
    </div>
    <!-- Footer Label -->
    <div class="book-card__footer">
        <?php
        $locText = '';
        if (!empty($book['distance'])) {
            $locText = htmlspecialchars($book['distance']);
        } elseif (!empty($book['seller_province']) || !empty($book['owner_province'])) {
            $locText = htmlspecialchars((string) ($book['seller_province'] ?? ($book['owner_province'] ?? '')));
        }
        ?>

        <?php if ($locText !== ''): ?>

            <span class="book-card__footer-loc loc-province-badge">
            <svg width="11" height="11" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                <path d="M21 10c0 7-9 13-9 13s-9-6-9-13a9 9 0 0 1 18 0z"/>
                <circle cx="12" cy="10" r="3"/>
            </svg><span class="book-card__footer-loc-text"><?= $locText ?></span></span>
        <?php endif; ?>

        <span class="book-card__label">
            <?php
            echo match($card_type) {
                'new'      => 'มือหนึ่ง',
                'used'     => 'มือสอง',
                'exchange' => 'แลกเปลี่ยน',
                default    => ''
            };
            ?>
        </span>
    </div>
</article>
