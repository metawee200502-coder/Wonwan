<?php
session_start();
require_once __DIR__ . '/../config/config.php';
$type = in_array($_GET['type'] ?? '', ['publisher', 'shop', 'user'], true) ? $_GET['type'] : 'publisher';
$id = filter_input(INPUT_GET, 'id', FILTER_VALIDATE_INT);
if (!$id) {
    http_response_code(404);
    exit('ไม่พบข้อมูลผู้ขาย');
}
$isShop = $type === 'shop';
$isUser = $type === 'user';
if ($isUser) {
    $table = 'users';
    $idCol = 'user_id';
    $nameCol = 'display_name';
} elseif ($isShop) {
    $table = 'shops';
    $idCol = 'shop_id';
    $nameCol = 'shop_name';
} else {
    $table = 'publishers';
    $idCol = 'publisher_id';
    $nameCol = 'company_name';
}
if ($isUser) {
    $stmt = $pdo->prepare("SELECT * FROM $table WHERE $idCol=?");
} else {
    $stmt = $pdo->prepare("SELECT * FROM $table WHERE $idCol=? AND status='approved'");
}
$stmt->execute([$id]);
$profile = $stmt->fetch(PDO::FETCH_ASSOC);
if (!$profile) {
    http_response_code(404);
    exit('ไม่พบข้อมูลผู้ขาย');
}
$name = $isUser ? ($profile[$nameCol] ?: $profile['email']) : wanawanSellerName($profile[$nameCol], $type);
$fallback = $isShop
    ? 'ร้านหนังสือบนวนวรรณ พื้นที่ส่งต่อเรื่องราวและหนังสือดี ๆ ให้แก่นักอ่าน'
    : ($isUser
        ? 'สมาชิกวนวรรณ ผู้ส่งต่อหนังสือและเรื่องราวดี ๆ'
        : 'สำนักพิมพ์พันธมิตรของวนวรรณ คัดสรรผลงานคุณภาพสำหรับนักอ่าน');
$description = ($isUser ? $profile['bio'] ?? '' : $profile['description'] ?? '') ?: $fallback;

// Get the most recent province used by this seller
$sellerProvince = '';
if ($isUser) {
    $provStmt = $pdo->prepare("
        (SELECT seller_province as prov, created_at FROM books WHERE seller_type='user' AND seller_id=? AND seller_province IS NOT NULL AND seller_province != '')
        UNION ALL
        (SELECT owner_province as prov, created_at FROM exchanges WHERE owner_id=? AND owner_province IS NOT NULL AND owner_province != '')
        ORDER BY created_at DESC LIMIT 1
    ");
    $provStmt->execute([$id, $id]);
    $sellerProvince = $provStmt->fetchColumn() ?: '';
} else {
    $provStmt = $pdo->prepare(
        "SELECT seller_province as prov FROM books WHERE seller_type=? AND seller_id=? AND seller_province IS NOT NULL AND seller_province != '' ORDER BY created_at DESC LIMIT 1"
    );
    $provStmt->execute([$type, $id]);
    $sellerProvince = $provStmt->fetchColumn() ?: '';
}

$followers = (int) ($profile['followers_count'] ?? 0);
$tab = ($_GET['tab'] ?? 'latest') === 'all' ? 'all' : 'latest';
$page = max(1, (int) ($_GET['page'] ?? 1));
$perPage = 12;
$offset = ($page - 1) * $perPage;
$count = $pdo->prepare("SELECT COUNT(*) FROM books WHERE seller_type=? AND seller_id=? AND status='available'");
$count->execute([$type, $id]);
$total = (int) $count->fetchColumn();
$pages = max(1, (int) ceil($total / $perPage));
$ratingStmt = $pdo->prepare(
    'SELECT COALESCE(AVG(r.rating),0),COUNT(r.review_id) FROM books b LEFT JOIN book_reviews r ON r.book_id=b.book_id WHERE b.seller_type=? AND b.seller_id=?'
);
$ratingStmt->execute([$type, $id]);
[$sellerRating, $sellerReviewCount] = $ratingStmt->fetch(PDO::FETCH_NUM) ?: [0, 0];
$booksStmt = $pdo->prepare(
    "SELECT * FROM books WHERE seller_type=? AND seller_id=? AND status='available' ORDER BY created_at DESC,book_id DESC LIMIT $perPage OFFSET $offset"
);
$booksStmt->execute([$type, $id]);
$books = $booksStmt->fetchAll(PDO::FETCH_ASSOC);
$publisherPosts = [];
if (in_array($type, ['publisher', 'shop'], true)) {
    try {
        $postTable = $type === 'shop' ? 'shop_posts' : 'publisher_posts';
        $postOwner = $type === 'shop' ? 'shop_id' : 'publisher_id';
        $postStmt = $pdo->prepare(
            "SELECT p.* FROM $postTable p LEFT JOIN seller_promotions sp ON sp.promotion_id=p.promotion_id WHERE p.$postOwner=? AND (p.promotion_id IS NULL OR (sp.is_active=1 AND sp.starts_at<=NOW() AND sp.ends_at>=NOW())) ORDER BY p.created_at DESC,p.post_id DESC LIMIT 10"
        );
        $postStmt->execute([$id]);
        $publisherPosts = $postStmt->fetchAll(PDO::FETCH_ASSOC);
    } catch (Throwable $e) {
    }
}
function pdImage(?string $v): ?string
{
    $url = wanawanImageUrl($v, '', '');
    return $url === '' ? null : $url;
}
function pdBookImage(?string $v): ?string
{
    $url = wanawanImageUrl($v, '', 'books');
    return $url === '' ? null : $url;
}
$profileVerified = in_array($type, ['publisher', 'shop'], true);
$profileSourceLabel = match ($type) {
    'publisher' => 'สำนักพิมพ์',
    'shop' => 'ร้านหนังสือ',
    default => 'ผู้ขายทั่วไป'
};
$profileSourceClass = in_array($type, ['publisher', 'shop', 'user'], true) ? $type : 'user';
// สีพื้นหลัง/ตัวหนา/ตัวเอียงของประกาศแต่ละอัน (ใช้กับการ์ดประกาศด้วย JS)
$postStyles = array_map(
    fn($post) => [
        'background' => $post['background_color'] ?? '#FFFFFF',
        'bold' => !empty($post['is_bold']),
        'italic' => !empty($post['is_italic'])
    ],
    $publisherPosts
);
$announcementTitle = $type === 'shop' ? 'ประกาศจากร้านหนังสือ' : 'ประกาศจากสำนักพิมพ์';
$breadcrumbs = [['label' => $name, 'url' => '']];
?>

<!doctype html>
<html lang="th">
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width,initial-scale=1">
        <title><?=htmlspecialchars($name)?> - วนวรรณ</title>
        <?php require __DIR__ . '/../components/head_styles.php'; ?>
        <style>
            * {
                box-sizing: border-box;
            }
            .profile-wrap {
                max-width: 1160px;
                margin: auto;
                padding: 50px 40px 80px;
            }
            .profile-hero {
                display: grid;
                grid-template-columns: 150px 1fr auto;
                gap: 30px;
                align-items: start;
                margin-bottom: 48px;
            }
            .profile-image {
                width: 140px;
                height: 140px;
                border-radius: 18px;
                background: var(--accent-pink-light);
                display: grid;
                place-items: center;
                color: var(--secondary-color);
                font-size: 44px;
                font-weight: 700;
                overflow: hidden;
            }
            .profile-image img {
                width: 100%;
                height: 100%;
                object-fit: cover;
            }
            .profile-name {
                font-size: 32px;
                color: var(--secondary-color);
                margin: 4px 0 8px;
            }
            .profile-desc {
                color: var(--text-muted);
                line-height: 1.7;
                max-width: 590px;
                margin: 0;
            }
            .profile-stats {
                display: flex;
                gap: 50px;
                margin-top: 26px;
            }
            .profile-stat strong,
            .profile-stat span {
                display: block;
                text-align: center;
            }
            .profile-stat strong {
                color: var(--secondary-color);
                font-size: 27px;
            }
            .profile-stat span {
                color: var(--text-muted);
            }
            .profile-actions {
                display: flex;
                gap: 10px;
            }
            .profile-btn {
                min-width: 145px;
                height: 46px;
                border: 1px solid #d3948b;
                border-radius: 8px;
                font-family: var(--font-family);
                font-size: var(--text-md);
                cursor: pointer;
            }
            .follow {
                background: #d3948b;
                color: #fff;
            }
            .follow.is-following,
            .message {
                background: #fff;
                color: #d3948b;
            }
            .publisher-feed {
                margin-bottom: 42px;
            }
            .section-title {
                color: var(--secondary-color);
                font-size: 23px;
                margin: 0 0 18px;
            }
            .publisher-posts {
                display: grid;
                grid-template-columns: repeat(2, minmax(0, 1fr));
                gap: 16px;
            }
            .publisher-post {
                border: 1px solid #ead9df;
                border-radius: 14px;
                padding: 18px;
                background: #fff;
            }
            .publisher-post time {
                font-size: 12px;
                color: var(--text-muted);
            }
            .publisher-post p {
                white-space: pre-wrap;
                line-height: 1.65;
                margin: 10px 0;
            }
            .publisher-post img {
                width: 100%;
                max-height: 350px;
                object-fit: contain;
                background: #f8f2ef;
                border-radius: 10px;
            }
            .book-tabs {
                display: flex;
                gap: 24px;
                margin-bottom: 34px;
            }
            .book-tabs a {
                min-width: 190px;
                padding: 10px 28px;
                border-radius: 24px;
                background: var(--accent-pink-light);
                color: var(--secondary-color);
                text-decoration: none;
                text-align: center;
                font-weight: 600;
            }
            .book-tabs a.active {
                background: #d3948b;
                color: #fff;
            }
            .profile-grid {
                display: grid;
                grid-template-columns: repeat(4, 1fr);
                gap: 20px;
            }
            .empty {
                grid-column: 1/-1;
                text-align: center;
                padding: 70px;
                color: var(--text-muted);
            }
            .pagination {
                display: flex;
                justify-content: center;
                gap: 10px;
                margin-top: 50px;
            }
            .pagination a {
                width: 44px;
                height: 44px;
                border: 1px solid var(--secondary-color);
                border-radius: 8px;
                display: grid;
                place-items: center;
                text-decoration: none;
                color: var(--secondary-color);
            }
            .pagination .active {
                background: var(--secondary-color);
                color: #fff;
            }
            @media (max-width: 900px) {
                .profile-hero {
                    grid-template-columns: 120px 1fr;
                }
                .profile-image {
                    width: 110px;
                    height: 110px;
                }
                .profile-actions {
                    grid-column: 2;
                }
                .profile-grid {
                    grid-template-columns: repeat(2, 1fr);
                }
            }
            @media (max-width: 600px) {
                .profile-wrap {
                    padding: 30px 18px 60px;
                }
                .profile-hero {
                    grid-template-columns: 1fr;
                    text-align: center;
                }
                .profile-image {
                    margin: auto;
                }
                .profile-actions {
                    grid-column: auto;
                    justify-content: center;
                }
                .profile-stats {
                    justify-content: center;
                }
                .publisher-posts,
                .profile-grid {
                    grid-template-columns: repeat(2, 1fr);
                }
                .book-tabs {
                    justify-content: center;
                }
                .book-tabs a {
                    min-width: 130px;
                }
            }
        </style>
    </head>
    <body>
        <?php require __DIR__.'/../components/header.php';?>
        <main class="profile-wrap">
            <section class="profile-hero">
                <div class="profile-image">
                    <?php if($img=pdImage($profile['profile_image']??null)):?>
                        <img src="<?=htmlspecialchars($img)?>" alt="<?=htmlspecialchars($name)?>"><?php else:?><?=htmlspecialchars(mb_substr($name,0,1))?>
                    <?php endif;?>
                </div>
                <div>
                    <?php /* ไม่เว้นบรรทัดระหว่างชื่อกับป้าย: .profile-name เป็น inline-block ช่องว่างจะดันป้ายออกไป */ ?>
                    <h1 class="profile-name"><?=htmlspecialchars($name)?></h1><span class="profile-source-tag profile-source-tag--<?=htmlspecialchars($profileSourceClass)?><?=$profileVerified?' is-verified':''?>"><?=htmlspecialchars($profileSourceLabel)?></span>
                    <style>
                        .profile-name {
                            display: inline-block;
                            vertical-align: middle;
                        }
                        .profile-source-tag {
                            display: inline-flex;
                            align-items: center;
                            gap: 5px;
                            margin: 7px 0 8px 10px;
                            padding: 5px 10px;
                            border-radius: 6px;
                            font-size: 11px;
                            font-weight: 700;
                            vertical-align: middle;
                            white-space: nowrap;
                        }
                        .profile-source-tag.is-verified::before {
                            content: "✓";
                            width: 14px;
                            height: 14px;
                            border-radius: 50%;
                            display: grid;
                            place-items: center;
                            color: #fff;
                            font-size: 9px;
                        }
                        .profile-source-tag--publisher {
                            background: #f9dce7;
                            border: 1px solid #edbfd0;
                            color: #a14468;
                        }
                        .profile-source-tag--publisher.is-verified::before {
                            background: #c65f86;
                        }
                        .profile-source-tag--shop {
                            background: #dff2f3;
                            border: 1px solid #b9dde0;
                            color: #176272;
                        }
                        .profile-source-tag--shop.is-verified::before {
                            background: #268091;
                        }
                        .profile-source-tag--user {
                            background: #f2eeee;
                            border: 1px solid #e1d9dc;
                            color: #756a6e;
                        }
                        @media (max-width: 600px) {
                            .profile-source-tag {
                                margin-left: 6px;
                            }
                        }
                    </style>
                    <p class="profile-desc"><?=nl2br(htmlspecialchars($description))?></p>
                    <?php if($sellerProvince):?>
                        <p style="color:var(--text-muted);margin:8px 0 0;font-size:14px;display:flex;align-items:center;gap:4px;"><svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="var(--primary-color)" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M21 10c0 7-9 13-9 13s-9-6-9-13a9 9 0 0 1 18 0z"/><circle cx="12" cy="10" r="3"/></svg> <?=htmlspecialchars($sellerProvince)?>
                        </p>
                    <?php endif;?>
                    <div class="profile-stats">
                        <div class="profile-stat"><strong data-followers-type="<?=htmlspecialchars($type)?>" data-followers-id="<?=$id?>"><?=number_format($followers)?></strong><span>ผู้ติดตาม</span>
                        </div>
                        <div class="profile-stat"><strong><?=number_format($total)?></strong><span>หนังสือทั้งหมด</span>
                        </div>
                        <div class="profile-stat"><strong>★ <?=number_format((float)$sellerRating,1)?></strong><span><?=number_format((int)$sellerReviewCount)?> รีวิว</span>
                        </div>
                    </div>
                </div>
                <div class="profile-actions">
                    <a class="profile-btn profile-reviews" style="display:inline-flex;align-items:center;justify-content:center;gap:7px;text-decoration:none;background:#fff9fb;color:#b75e7f;border-color:#edbfd0" href="/pages/seller_reviews.php?type=<?=rawurlencode($type)?>&amp;id=<?=(int)$id?>"><span aria-hidden="true">★</span> ดูรีวิวร้าน</a><?php
                    $follow_type = $type;
                    $follow_id = $id;
                    $follow_class = 'profile-btn follow';
                    require __DIR__ . '/../components/follow_button.php';
                    ?><a class="profile-btn message" style="display:grid;place-items:center;text-decoration:none" href="/pages/chat.php?seller_type=<?=urlencode($type)?>&amp;seller_id=<?=$id?>&amp;t=<?=time()?>">ข้อความ</a>
                </div>
            </section>
            <?php if($publisherPosts):?>
                <style>
                    .announcement-strip {
                        margin: -18px 0 44px;
                        padding: 22px;
                        border: 1px solid #ead6dd;
                        border-radius: 18px;
                        background: linear-gradient(135deg, #fff8fa, #fff);
                    }
                    .announcement-head {
                        display: flex;
                        align-items: center;
                        gap: 9px;
                        margin-bottom: 15px;
                    }
                    .announcement-head h2 {
                        margin: 0;
                        color: var(--secondary-color);
                        font-size: 22px;
                    }
                    .announcement-icon {
                        width: 24px;
                        height: 24px;
                        color: #d37799;
                    }
                    .announcement-list {
                        display: flex;
                        gap: 15px;
                        overflow-x: auto;
                        padding: 2px 2px 10px;
                        scroll-snap-type: x mandatory;
                        scrollbar-color: #db9db4 transparent;
                    }
                    .announcement-card {
                        flex: 0 0 min(520px, 86vw);
                        min-height: 150px;
                        display: grid;
                        grid-template-columns: 190px 1fr;
                        border: 1px solid #ecdde2;
                        border-radius: 14px;
                        overflow: hidden;
                        background: #fff;
                        scroll-snap-align: start;
                        box-shadow: 0 5px 16px #75465812;
                    }
                    .announcement-card.text-only {
                        display: block;
                        padding: 22px;
                        background: linear-gradient(135deg, #f9e4eb, #fff7f9);
                    }
                    .announcement-image {
                        width: 100%;
                        height: 100%;
                        min-height: 170px;
                        object-fit: contain;
                        background: #f8f2ef;
                    }
                    .announcement-body {
                        padding: 19px;
                    }
                    .announcement-label {
                        display: inline-block;
                        padding: 4px 10px;
                        border-radius: 16px;
                        background: #f6dce5;
                        color: #ac5475;
                        font-size: 12px;
                        font-weight: 700;
                        margin-bottom: 8px;
                    }
                    .announcement-body p {
                        white-space: pre-wrap;
                        line-height: 1.65;
                        margin: 4px 0 14px;
                        color: #4e4549;
                    }
                    .announcement-body time {
                        font-size: 12px;
                        color: #93858a;
                    }
                    @media (max-width: 600px) {
                        .announcement-strip {
                            padding: 16px;
                        }
                        .announcement-card {
                            grid-template-columns: 1fr;
                            flex-basis: 88vw;
                        }
                        .announcement-image {
                            height: 190px;
                        }
                        .announcement-body {
                            padding: 16px;
                        }
                    }
                </style>
                <section class="announcement-strip" aria-label="<?=$announcementTitle?>">
                    <div class="announcement-head">
                        <svg class="announcement-icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M11 5 6 9H2v6h4l5 4V5z"/><path d="M19.07 4.93a10 10 0 0 1 0 14.14M15.54 8.46a5 5 0 0 1 0 7.07"/></svg>
                        <h2><?=$announcementTitle?></h2>
                    </div>
                    <div class="announcement-list">
                        <?php foreach($publisherPosts as $post):$postImage=pdImage($post['image_url']??null);?>
                            <article class="announcement-card <?=$postImage?'has-image':'text-only'?>">
                                <?php if($postImage):?>
                                    <img class="announcement-image" src="<?=htmlspecialchars($postImage)?>" alt="รูปประกอบประกาศ">
                                <?php endif;?>
                                <div class="announcement-body">
                                    <span class="announcement-label">ประกาศ</span><?php if($post['content']!==''):?>
                                        <p><?=htmlspecialchars($post['content'])?></p>
                                    <?php endif;?><time><?=date('d/m/Y H:i',strtotime($post['created_at']))?></time>
                                </div>
                            </article>
                        <?php endforeach;?>
                    </div>
                </section>
            <?php endif;?>

            <h2 class="section-title">หนังสือของร้าน</h2>
            <nav class="book-tabs"><a class="<?=$tab==='latest'?'active':''?>" href="?type=<?=$type?>&amp;id=<?=$id?>&amp;tab=latest">ใหม่ล่าสุด</a><a class="<?=$tab==='all'?'active':''?>" href="?type=<?=$type?>&amp;id=<?=$id?>&amp;tab=all">ทั้งหมด</a>
            </nav>
            <div class="profile-grid">
                <?php if(!$books):?>
                    <p class="empty">ยังไม่มีหนังสือที่พร้อมจำหน่าย</p>
                <?php else:foreach($books as $r){$book=['id'=>$r['book_id'],'title'=>$r['title'],'author'=>$r['author']??'','price'=>$r['price'],'badge'=>'มาใหม่','image'=>pdBookImage($r['image_cover']??null),'stock_quantity'=>$r['stock_quantity']??1];$card_type=($r['book_type']??'used')==='new'?'new':'used';require __DIR__.'/../components/book_card.php';}endif;?>
            </div>
            <?php if($pages>1):?>
                <nav class="pagination">
                    <?php for($p=1;$p<=$pages;$p++):?><a class="<?=$p===$page?'active':''?>" href="?type=<?=$type?>&amp;id=<?=$id?>&amp;tab=<?=$tab?>&amp;page=<?=$p?>"><?=$p?></a><?php endfor;?>
                </nav>
            <?php endif;?>
        </main>
        <?php require __DIR__.'/../components/footer.php';?>
        <script>
            function addToCart(id) {
                alert('เพิ่มหนังสือลงรถเข็นแล้ว');
            }
        </script>
        <script>
            document.addEventListener('DOMContentLoaded', () => {
                const styles = <?=json_encode($postStyles,JSON_UNESCAPED_UNICODE|JSON_UNESCAPED_SLASHES)?>;
                document
                    .querySelectorAll('.announcement-list .announcement-card:not(.is-carousel-clone)')
                    .forEach((card, index) => {
                        const s = styles[index] || {};
                        card.style.background = s.background || '#FFFFFF';
                        const body = card.querySelector('.announcement-body p');
                        if (body) {
                            body.style.fontWeight = s.bold ? '700' : '400';
                            body.style.fontStyle = s.italic ? 'italic' : 'normal';
                        }
                    });
            });
        </script>
    </body>
</html>
