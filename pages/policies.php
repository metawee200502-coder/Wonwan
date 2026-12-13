<?php
declare(strict_types=1);
require_once __DIR__ . '/../config/config.php'; // ตั้งค่า session cookie และ CSRF token ก่อนมี output
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
$breadcrumbs = [
    ['label' => 'หน้าหลัก', 'url' => '/pages/home.php'],
    ['label' => 'ศูนย์ช่วยเหลือและนโยบาย', 'url' => '']
];
?>

<!DOCTYPE html>
<html lang="th">
    <head>
        <meta charset="UTF-8">
        <meta name="viewport" content="width=device-width, initial-scale=1.0">
        <title>ศูนย์ช่วยเหลือและนโยบาย - วนวรรณ</title>
        <?php require __DIR__ . '/../components/head_styles.php'; ?>

        <style>
            body {
                background-color: var(--bg-color);
            }
            .policies-container {
                max-width: 800px;
                margin: 40px auto;
                padding: 40px;
                background: #fff;
                border-radius: 16px;
                box-shadow: 0 8px 30px rgba(0, 0, 0, 0.04);
                font-family: var(--font-family);
            }
            .policies-header {
                text-align: center;
                margin-bottom: 40px;
                border-bottom: 1px solid var(--border-color);
                padding-bottom: 30px;
            }
            .policies-header h1 {
                color: var(--secondary-color);
                font-size: 26px;
                margin-bottom: 10px;
            }
            .policies-section {
                margin-bottom: 35px;
                scroll-margin-top: 140px;
            }
            .policies-text p,
            .policies-text li {
                color: var(--text-dark);
                font-size: 15px;
                line-height: 1.75;
            }
            .policies-text ul,
            .policies-text ol {
                padding-left: 22px;
                margin: 0;
            }
            .policies-text a {
                color: var(--secondary-color);
                font-weight: 600;
            }
            .policies-text details {
                border: 1px solid var(--border-color);
                border-radius: 10px;
                padding: 12px 16px;
                margin-bottom: 10px;
            }
            .policies-text summary {
                cursor: pointer;
                font-weight: 600;
                color: var(--secondary-color);
            }
            .policies-text details p {
                margin: 10px 0 0;
            }
            .policies-section:target h3 {
                color: var(--primary-color);
            }
            .policies-section h3 {
                color: var(--secondary-color);
                font-size: 18px;
                margin-bottom: 16px;
                border-left: 4px solid var(--primary-color);
                padding-left: 12px;
            }
            .policies-list {
                list-style: none;
                padding: 0;
                margin: 0;
                display: grid;
                grid-template-columns: repeat(auto-fill, minmax(200px, 1fr));
                gap: 15px;
            }
            .policies-list a {
                color: var(--text-dark);
                text-decoration: none;
                font-size: 15px;
                display: flex;
                align-items: center;
                gap: 10px;
                padding: 10px 15px;
                border: 1px solid var(--border-color);
                border-radius: 10px;
                transition: 0.2s;
                background: #fff;
            }
            .policies-list a:hover {
                color: var(--primary-color);
                border-color: var(--primary-color);
                background: var(--card-peach);
            }
            .policies-list a svg {
                width: 16px;
                height: 16px;
                color: var(--primary-color);
                opacity: 0.7;
            }

            .policies-footer {
                margin-top: 50px;
                padding-top: 25px;
                border-top: 1px solid var(--border-color);
                text-align: center;
                color: var(--text-muted);
                font-size: 13px;
            }

            @media (max-width: 760px) {
                .policies-container {
                    margin: 20px;
                    padding: 25px 20px;
                }
                .policies-list {
                    grid-template-columns: 1fr;
                }
            }
        </style>
    </head>
    <body>
        <?php require __DIR__ . '/../components/header.php'; ?>

        <main class="policies-container">
            <div class="policies-header">
                <img src="/assets/image/logo.png" alt="วนวรรณ" style="height: 55px; margin-bottom: 15px;">
                <h1>ศูนย์ช่วยเหลือ ข้อกำหนด และนโยบาย</h1>
                <p style="color: var(--text-muted); font-size: 14px;">สังคมออนไลน์สำหรับนักรักการอ่าน ซื้อ ขาย และแลกเปลี่ยนหนังสือ</p>
            </div>

            <nav class="policies-section" aria-label="สารบัญ">
                <ul class="policies-list">
                    <li><a href="#about">เกี่ยวกับวนวรรณ</a></li>
                    <li><a href="#help">ศูนย์ช่วยเหลือ / คำถามที่พบบ่อย</a></li>
                    <li><a href="#terms">ข้อกำหนดการใช้งาน</a></li>
                    <li><a href="#privacy">นโยบายความเป็นส่วนตัว</a></li>
                    <li><a href="#refund">การคืนสินค้าและคืนเงิน</a></li>
                    <li><a href="#sellers">สำหรับร้านค้าและผู้ขาย</a></li>
                </ul>
            </nav>

            <section class="policies-section policies-text" id="about">
                <h3>เกี่ยวกับวนวรรณ</h3>
                <p>วนวรรณเป็นเว็บไซต์สำหรับซื้อ ขาย และแลกเปลี่ยนหนังสือ รวมหนังสือมือ 1 จากร้านหนังสือและสำนักพิมพ์ หนังสือมือ 2 จากผู้อ่าน และลานแลกเปลี่ยนหนังสือระหว่างผู้ใช้ไว้ในที่เดียว พร้อมผู้ช่วย AI อย่าง Digital Twin, Mood Match และ Book Genome ที่ช่วยแนะนำหนังสือให้ตรงกับความสนใจ</p>
            </section>

            <section class="policies-section policies-text" id="help">
                <h3>ศูนย์ช่วยเหลือ / คำถามที่พบบ่อย</h3>
                <details>
                    <summary>สั่งซื้อหนังสืออย่างไร</summary>
                    <p>เลือกหนังสือแล้วกด "เพิ่มลงตะกร้า" ไปที่ <a href="/pages/cart.php">ตะกร้าสินค้า</a> เลือกรายการที่ต้องการ แล้วกดสั่งซื้อ ระบบจะสำรองสินค้าไว้ให้ 24 ชั่วโมง กรุณาชำระเงินและแนบสลิปภายในเวลานี้ ไม่เช่นนั้นคำสั่งซื้อจะถูกยกเลิกอัตโนมัติ</p>
                </details>
                <details>
                    <summary>ติดตามคำสั่งซื้อได้ที่ไหน</summary>
                    <p>ดูสถานะทั้งหมดได้ที่ <a href="/pages/orders.php">รายการสั่งซื้อของฉัน</a> และจะได้รับการแจ้งเตือนเมื่อร้านตรวจสลิปหรือจัดส่งแล้ว</p>
                </details>
                <details>
                    <summary>ลงขายหนังสือมือ 2 อย่างไร</summary>
                    <p>กดปุ่ม "+ เพิ่มโพสต์" ที่แถบด้านบน แล้วเลือก "โพสต์สินค้ามือ 2" หรือไปที่ <a href="/pages/sell_used_book.php">ลงขายหนังสือ</a> กรอกข้อมูลและแนบรูปหนังสือให้ครบ</p>
                </details>
                <details>
                    <summary>แลกเปลี่ยนหนังสืออย่างไร</summary>
                    <p>เลือกหนังสือที่ต้องการใน <a href="/pages/exchange_books.php">ลานแลกเปลี่ยน</a> แล้วเสนอหนังสือของคุณเพื่อแลก หรือลงประกาศหนังสือที่อยากแลกที่ <a href="/pages/post_exchange.php">ลงประกาศแลกเปลี่ยน</a> ติดตามคำขอได้ที่ <a href="/pages/exchange_requests.php">คำขอแลกเปลี่ยน</a></p>
                </details>
                <details>
                    <summary>ติดต่อร้านค้าหรือผู้ขาย</summary>
                    <p>กดปุ่มแชทในหน้าหนังสือหรือหน้าร้าน ข้อความทั้งหมดอยู่ใน <a href="/pages/chat.php">กล่องข้อความ</a> หากต้องการความช่วยเหลือจากทีมงาน กดไอคอนผู้ช่วยมุมขวาล่างของหน้าจอ</p>
                </details>
            </section>

            <section class="policies-section policies-text" id="terms">
                <h3>ข้อกำหนดการใช้งาน</h3>
                <ul>
                    <li>ผู้ใช้ต้องให้ข้อมูลที่เป็นจริงเมื่อสมัครสมาชิก ลงขาย และสั่งซื้อ</li>
                    <li>ห้ามลงขายหรือแลกเปลี่ยนหนังสือละเมิดลิขสิทธิ์ หรือสินค้าที่ผิดกฎหมาย</li>
                    <li>ผู้ขายต้องบอกสภาพหนังสือตามจริง และจัดส่งตามที่ตกลงไว้</li>
                    <li>ทีมงานอาจระงับบัญชีหรือโพสต์ที่ฝ่าฝืนข้อกำหนด หรือเข้าข่ายหลอกลวง</li>
                </ul>
            </section>

            <section class="policies-section policies-text" id="privacy">
                <h3>นโยบายความเป็นส่วนตัว</h3>
                <ul>
                    <li>เราเก็บข้อมูลที่จำเป็นต่อการซื้อขาย ได้แก่ ชื่อ อีเมล เบอร์โทร ที่อยู่จัดส่ง และตำแหน่งที่คุณเลือกบันทึก</li>
                    <li>ข้อมูลที่อยู่และเบอร์โทรจะแสดงให้เฉพาะร้านค้าหรือคู่แลกเปลี่ยนที่เกี่ยวข้องกับคำสั่งซื้อนั้น</li>
                    <li>สลิปการชำระเงินและไฟล์ในแชทเปิดดูได้เฉพาะผู้ที่เกี่ยวข้องและผู้ดูแลระบบ</li>
                    <li>เราไม่ขายข้อมูลส่วนตัวให้บุคคลภายนอก แก้ไขข้อมูลของคุณได้ที่ <a href="/pages/profile.php">โปรไฟล์</a></li>
                </ul>
            </section>

            <section class="policies-section policies-text" id="refund">
                <h3>การคืนสินค้าและคืนเงิน</h3>
                <ol>
                    <li>ส่งคำขอคืนสินค้าจากหน้า <a href="/pages/orders.php">รายการสั่งซื้อของฉัน</a> พร้อมแนบรูปหลักฐาน</li>
                    <li>ร้านค้าตรวจสอบคำขอ</li>
                    <li>ส่งสินค้าคืนตามที่อยู่ที่ร้านแจ้ง</li>
                    <li>ได้รับเงินคืนภายใน 3–7 วันทำการหลังร้านได้รับสินค้า</li>
                </ol>
                <p>หากตกลงกับร้านไม่ได้ สามารถยื่นข้อพิพาทให้ทีมงานช่วยตัดสินได้</p>
            </section>

            <section class="policies-section policies-text" id="sellers">
                <h3>สำหรับร้านค้าและผู้ขาย</h3>
                <ul>
                    <li>ร้านหนังสือ: <a href="/pages/register_shop.php">สมัครเปิดร้านหนังสือ</a></li>
                    <li>สำนักพิมพ์: <a href="/pages/register_publisher.php">สมัครเป็นสำนักพิมพ์</a></li>
                    <li>ผู้อ่านทั่วไปลงขายหนังสือมือ 2 ได้ทันทีที่ <a href="/pages/sell_used_book.php">ลงขายหนังสือ</a></li>
                    <li>ร้านค้าที่อนุมัติแล้วจัดการสินค้า คำสั่งซื้อ และถอนเงินได้จาก <a href="/pages/dashboard.php">แผงควบคุมร้านค้า</a></li>
                </ul>
            </section>

            <div class="policies-footer">
                <p style="margin: 0 0 5px;">© <?= date('Y') ?> วนวรรณ – Buy Sell Exchange</p>
                <p style="margin: 0;">Supported by Wannawan Archive</p>
            </div>
        </main>
        <?php require __DIR__ . '/../components/footer.php'; ?>

    </body>
</html>
