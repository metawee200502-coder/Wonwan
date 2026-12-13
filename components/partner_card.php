<?php
$partner = is_array($partner ?? null) ? $partner : [];
$partnerName = (string) ($partner['name'] ?? 'พาร์ทเนอร์วนวรรณ');
$partnerImage = $partner['image'] ?? null;
?>

<?php if (empty($GLOBALS['wanawan_css_loaded']['partner_card'])): $GLOBALS['wanawan_css_loaded']['partner_card'] = true; ?>

    <link rel="stylesheet" href="/assets/css/components/partner-card.css?v=<?= filemtime(__DIR__ . '/../assets/css/components/partner-card.css') ?>">
<?php endif; ?>

<article class="partner-card">
    <div class="partner-card__image">
        <?php if($partnerImage): ?>
            <img src="<?=htmlspecialchars($partnerImage)?>" loading="lazy" decoding="async" alt="<?=htmlspecialchars($partnerName)?>"><?php else: ?><?=htmlspecialchars(mb_substr($partnerName,0,1))?>
        <?php endif;?>
    </div>
    <h2 class="partner-card__name"><?=htmlspecialchars($partnerName)?></h2>
    <div class="partner-card__stats">
        <div class="partner-card__stat"><strong data-followers-type="<?=htmlspecialchars($partner['type']??'')?>" data-followers-id="<?=(int)($partner['id']??0)?>"><?=number_format((int)($partner['followers']??0))?></strong><span>ผู้ติดตาม</span>
        </div>
        <div class="partner-card__stat"><strong><?=number_format((int)($partner['books_count']??0))?></strong><span>เล่ม</span>
        </div>
    </div>
    <div class="partner-card__actions">
        <a class="partner-card__btn partner-card__profile" href="<?=htmlspecialchars($partner['profile_url']??'#')?>">ดูโปรไฟล์</a><?php
        $follow_type = $partner['type'] ?? '';
        $follow_id = (int) ($partner['id'] ?? 0);
        $follow_class = 'partner-card__btn partner-card__follow';
        require __DIR__ . '/follow_button.php';
        ?>
    </div>
</article>
