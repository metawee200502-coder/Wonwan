<?php
session_start();
require_once __DIR__ . '/../config/config.php';
$type = ($_GET['type'] ?? 'publisher') === 'shop' ? 'shop' : 'publisher';
$isShop = $type === 'shop';
$keyword = trim($_GET['q'] ?? '');
$sort = $_GET['sort'] ?? 'popular';
$page = max(1, (int) ($_GET['page'] ?? 1));
$perPage = 12;
$offset = ($page - 1) * $perPage;
$table = $isShop ? 'shops' : 'publishers';
$idCol = $isShop ? 'shop_id' : 'publisher_id';
$nameCol = $isShop ? 'shop_name' : 'company_name';
$title = $isShop ? 'พาร์ทเนอร์ทั้งหมด' : 'สำนักพิมพ์พันธมิตร';
$where = $keyword !== '' ? "WHERE t.$nameCol LIKE :keyword AND t.status='approved'" : "WHERE t.status='approved'";
$params = $keyword !== '' ? [':keyword' => "%$keyword%"] : [];
$order = match ($sort) {
    'newest' => 't.created_at DESC',
    'books' => 'books_count DESC',
    'name' => "t.$nameCol ASC",
    default => 't.followers_count DESC,books_count DESC'
};
$count = $pdo->prepare("SELECT COUNT(*) FROM $table t $where");
$count->execute($params);
$total = (int) $count->fetchColumn();
$pages = max(1, (int) ceil($total / $perPage));
$stmt = $pdo->prepare(
    "SELECT t.$idCol partner_id,t.$nameCol partner_name,t.profile_image,t.followers_count,COUNT(b.book_id) books_count FROM $table t LEFT JOIN books b ON b.seller_type='$type' AND b.seller_id=t.$idCol AND b.status<>'hidden' $where GROUP BY t.$idCol,t.$nameCol,t.profile_image,t.followers_count,t.created_at ORDER BY $order LIMIT :lim OFFSET :off"
);
foreach ($params as $k => $v) {
    $stmt->bindValue($k, $v);
}
$stmt->bindValue(':lim', $perPage, PDO::PARAM_INT);
$stmt->bindValue(':off', $offset, PDO::PARAM_INT);
$stmt->execute();
$rows = $stmt->fetchAll(PDO::FETCH_ASSOC);
$breadcrumbs = [
    ['label' => 'หน้าหลัก', 'url' => '/pages/home.php'],
    [
        'label' => $isShop ? 'ตามหาเล่มโปรด' : 'เลือกซื้อเล่มใหม่',
        'url' => $isShop ? '/pages/used_books.php' : '/pages/new_books.php'
    ],
    ['label' => $title, 'url' => '']
];
function pImage(?string $v): ?string
{
    $url = wanawanImageUrl($v, '', '');
    return $url === '' ? null : $url;
}
function pQuery(array $c = []): string
{
    $q = array_merge($_GET, $c);
    return '?' . http_build_query(array_filter($q, fn($v) => $v !== '' && $v !== null));
}
?>

<!DOCTYPE html>
<html lang="th">
    <head>
        <meta charset="UTF-8">
        <meta name="viewport" content="width=device-width,initial-scale=1">
        <title><?=$title?> - วนวรรณ</title>
        <?php require __DIR__ . '/../components/head_styles.php'; ?>
        <style>
            * {
                box-sizing: border-box;
            }
            .wrap {
                max-width: 1120px;
                margin: auto;
                padding: 32px 40px 80px;
            }
            .title {
                display: flex;
                gap: 14px;
                align-items: center;
                color: var(--secondary-color);
                font-size: 36px;
                margin: 0 0 30px;
            }
            .title svg {
                width: 42px;
                height: 42px;
            }
            .search {
                display: grid;
                grid-template-columns: 230px 1fr;
                align-items: center;
                gap: 20px;
                margin-bottom: 28px;
            }
            .search label {
                color: var(--secondary-color);
                font-size: 18px;
                font-weight: 600;
            }
            .search-box {
                display: flex;
                border: 1px solid #d8ddd4;
                border-radius: 9px;
                box-shadow: 0 2px 5px #00000012;
                overflow: hidden;
            }
            .search-box input {
                flex: 1;
                height: 42px;
                border: 0;
                padding: 0 14px;
                font-family: var(--font-family);
                outline: 0;
            }
            .search-box button {
                width: 48px;
                border: 0;
                background: #fff;
                color: #50724f;
            }
            .results {
                display: flex;
                justify-content: space-between;
                align-items: center;
                border: 1px solid #d8ddd4;
                border-radius: 12px;
                padding: 16px 26px;
                margin-bottom: 34px;
                color: var(--secondary-color);
                font-weight: 600;
                box-shadow: 0 2px 6px #00000010;
            }
            .sort {
                display: flex;
                align-items: center;
                gap: 10px;
            }
            .sort select {
                height: 40px;
                border: 1px solid #d8ddd4;
                border-radius: 8px;
                padding: 0 12px;
                font-family: var(--font-family);
            }
            .grid {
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
                font-weight: 600;
            }
            .pagination .active {
                background: var(--secondary-color);
                color: #fff;
            }
            @media (max-width: 900px) {
                .grid {
                    grid-template-columns: repeat(2, 1fr);
                }
            }
            @media (max-width: 600px) {
                .wrap {
                    padding: 24px 18px 60px;
                }
                .grid,
                .search {
                    grid-template-columns: repeat(2, 1fr);
                }
                .results {
                    align-items: flex-start;
                    flex-direction: column;
                    gap: 12px;
                }
                .title {
                    font-size: 29px;
                }
            }
        </style>
    </head>
    <body>
        <?php require __DIR__.'/../components/header.php';?>
        <main class="wrap">
            <h1 class="title"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M12 3 9.2 8.4l-6.3.9 4.6 4.4-1.1 6.3 5.6-3 5.6 3-1.1-6.3 4.6-4.4-6.3-.9L12 3Z"/></svg><?=$title?>
            </h1>
            <form class="search">
                <input type="hidden" name="type" value="<?=$type?>"><label>ค้นหาตามชื่อ<?=$isShop?'ร้านค้า':'สำนักพิมพ์'?></label>
                <div class="search-box"><input name="q" value="<?=htmlspecialchars($keyword)?>" placeholder="พิมพ์ชื่อที่คุณกำลังตามหา..."><button>⌕</button>
                </div>
            </form>
            <div class="results">
                <span>แสดงผลลัพธ์ที่ <?=$total?($offset+1).'–'.min($offset+$perPage,$total):'0'?> จากทั้งหมด <?=number_format($total)?> รายการ</span>
                <form class="sort">
                    <input type="hidden" name="type" value="<?=$type?>"><input type="hidden" name="q" value="<?=htmlspecialchars($keyword)?>"><label>จัดเรียงตาม:</label><select name="sort" onchange="this.form.submit()">
                        <option value="popular" <?=$sort==='popular'?'selected':''?>>ยอดนิยม</option>
                        <option value="books" <?=$sort==='books'?'selected':''?>>จำนวนหนังสือ</option>
                        <option value="newest" <?=$sort==='newest'?'selected':''?>>มาใหม่</option>
                        <option value="name" <?=$sort==='name'?'selected':''?>>ชื่อ</option>
                    </select>
                </form>
            </div>
            <div class="grid">
                <?php if(!$rows):?>
                    <p class="empty">ไม่พบข้อมูลที่ค้นหา</p>
                <?php else:foreach($rows as $r){$partner=['id'=>(int)$r['partner_id'],'type'=>$type,'name'=>wanawanSellerName($r['partner_name'],$type),'image'=>pImage($r['profile_image']),'followers'=>$r['followers_count'],'books_count'=>$r['books_count'],'profile_url'=>'/pages/partner_detail.php?type='.$type.'&id='.(int)$r['partner_id']];require __DIR__.'/../components/partner_card.php';}endif;?>
            </div>
            <?php if($pages>1):?>
                <nav class="pagination">
                    <?php for($p=1;$p<=$pages;$p++):?><a class="<?=$p===$page?'active':''?>" href="<?=htmlspecialchars(pQuery(['page'=>$p]))?>"><?=$p?></a><?php endfor;?>
                </nav>
            <?php endif;?>
        </main>
        <?php require __DIR__.'/../components/footer.php';?>
    </body>
</html>
