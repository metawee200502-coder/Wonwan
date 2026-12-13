<?php
/**
 * CSS กลางของทั้งเว็บ: ใส่ใน <head> แทน <link styles.css> เดิม
 *
 *   <?php require __DIR__ . '/../components/head_styles.php'; ?>
 *
 * ลำดับมีผลกับการแสดงผล (ไฟล์หลังเขียนทับไฟล์ก่อน) ห้ามสลับ
 *   1. base/       ตัวแปรกลางและค่าพื้นฐาน
 *   2. styles.css  สไตล์ร่วมเดิมที่ยังไม่ได้ย้าย
 *   3. components/ ชิ้นส่วน UI กลาง (class ขึ้นต้นด้วย ww- จึงไม่ชนกับ class เดิมของแต่ละหน้า)
 * CSS ของ header/footer/sidebar/การ์ด ถูกโหลดจาก component นั้นๆ เอง (assets/css/layouts, assets/css/components)
 * ทุกไฟล์มี ?v=เวลาแก้ไขล่าสุด เพราะ .htaccess ให้เบราว์เซอร์ cache CSS ได้ 1 ปี
 */
$wanawanCssFiles = [
    'base/tokens.css',
    'base/base.css',
    'styles.css',
    'components/button.css',
    'components/form.css',
    'components/card.css',
    'components/badge.css',
    'components/table.css',
    'components/pagination.css',
    'components/modal.css',
    'components/feedback.css'
];
foreach ($wanawanCssFiles as $wanawanCssFile) {
    $wanawanCssPath = __DIR__ . '/../assets/css/' . $wanawanCssFile;
    echo '<link rel="stylesheet" href="/assets/css/' .
        $wanawanCssFile .
        '?v=' .
        (is_file($wanawanCssPath) ? filemtime($wanawanCssPath) : 0) .
        '">' .
        "\n";
}
unset($wanawanCssFiles, $wanawanCssFile, $wanawanCssPath);
