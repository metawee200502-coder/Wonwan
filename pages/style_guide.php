<?php
/**
 * คู่มือหน้าตา (Style guide) ของวนวรรณ: ดูสี ตัวอักษร และ component ww-* ทั้งหมดในหน้าเดียว
 * เปิดได้เฉพาะ super_admin ใช้อ้างอิงตอนแก้ UX/UI และตอนย้าย CSS ของแต่ละหน้า
 */
require_once __DIR__ . '/../config/config.php';
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
if (($_SESSION['role'] ?? '') !== 'super_admin') {
    http_response_code(404);
    exit();
}

$colorGroups = [
    'แบรนด์' => [
        '--primary-color',
        '--primary-hover',
        '--primary-50',
        '--accent-pink-light',
        '--secondary-color',
        '--secondary-hover',
        '--secondary-50'
    ],
    'พื้นหลังและเส้น' => ['--bg-color', '--card-bg', '--card-peach', '--border-color', '--border-strong'],
    'ตัวอักษร' => ['--text-dark', '--text-muted', '--text-teal'],
    'เทา' => [
        '--gray-50',
        '--gray-100',
        '--gray-200',
        '--gray-300',
        '--gray-400',
        '--gray-500',
        '--gray-600',
        '--gray-700',
        '--gray-800',
        '--gray-900'
    ],
    'สถานะ' => [
        '--color-success',
        '--color-success-bg',
        '--color-warning',
        '--color-warning-bg',
        '--color-danger',
        '--color-danger-bg',
        '--color-info',
        '--color-info-bg'
    ]
];
?>

<!DOCTYPE html>
<html lang="th">
    <head>
        <meta charset="UTF-8">
        <meta name="viewport" content="width=device-width, initial-scale=1.0">
        <title>คู่มือหน้าตา (Style guide) - วนวรรณ</title>
        <?php require __DIR__ . '/../components/head_styles.php'; ?>

        <style>
            /* จัดวางเฉพาะหน้าคู่มือนี้ */
            .sg {
                max-width: var(--container-max);
                margin: 0 auto;
                padding: var(--space-8) var(--space-5) var(--space-12);
            }
            .sg h1 {
                margin: 0 0 var(--space-1);
                color: var(--secondary-color);
            }
            .sg h2 {
                margin: var(--space-10) 0 var(--space-4);
                padding-bottom: var(--space-2);
                border-bottom: 1px solid var(--border-color);
                color: var(--secondary-color);
                font-size: var(--text-xl);
            }
            .sg h3 {
                margin: var(--space-5) 0 var(--space-2);
                font-size: var(--text-md);
            }
            .sg-row {
                display: flex;
                flex-wrap: wrap;
                align-items: center;
                gap: var(--space-3);
            }
            .sg-swatches {
                display: grid;
                grid-template-columns: repeat(auto-fill, minmax(150px, 1fr));
                gap: var(--space-3);
            }
            .sg-swatch {
                border: 1px solid var(--border-color);
                border-radius: var(--radius-md);
                overflow: hidden;
                background: var(--card-bg);
                font-size: var(--text-xs);
            }
            .sg-swatch span {
                display: block;
                height: 48px;
            }
            .sg-swatch code {
                display: block;
                padding: 6px 8px;
                color: var(--text-muted);
            }
            .sg pre {
                margin: var(--space-2) 0 0;
                padding: var(--space-3);
                border-radius: var(--radius-md);
                background: var(--gray-900);
                color: #f3eeeb;
                font-size: 12px;
                overflow-x: auto;
            }
        </style>
    </head>
    <body>
        <main class="sg">
            <h1>คู่มือหน้าตา วนวรรณ</h1>
            <p class="ww-help">ตัวแปรอยู่ใน <code>assets/css/base/tokens.css</code> และ component อยู่ใน <code>assets/css/components/</code>
        ทุก class ขึ้นต้นด้วย <code>ww-</code> หน้านี้เปิดได้เฉพาะ super_admin
            </p>
            <h2>สี</h2>
            <?php foreach ($colorGroups as $groupName => $vars): ?>

                <h3><?= htmlspecialchars($groupName) ?></h3>
                <div class="sg-swatches">
                    <?php foreach ($vars as $var): ?>

                        <div class="sg-swatch"><span style="background: var(<?= $var ?>)"></span><code><?= $var ?></code>
                        </div>
                    <?php endforeach; ?>

                </div>
            <?php endforeach; ?>

            <h2>ตัวอักษร</h2>
            <p style="font-size: var(--text-xl); margin: 0">--text-xl หัวข้อใหญ่ แนะนำสำหรับคุณ</p>
            <p style="font-size: var(--text-lg); margin: 0">--text-lg หัวข้อรอง ชื่อหนังสือ</p>
            <p style="font-size: var(--text-md); margin: 0">--text-md เนื้อหาทั่วไป</p>
            <p style="font-size: var(--text-sm); margin: 0">--text-sm ราคา ชื่อผู้แต่ง</p>
            <p style="font-size: var(--text-xs); margin: 0">--text-xs ป้ายกำกับ ข้อมูลย่อย</p>
            <h2>ปุ่ม</h2>
            <div class="sg-row">
        <button class="ww-btn ww-btn--primary" type="button">ปุ่มหลัก</button>
        <button class="ww-btn ww-btn--secondary" type="button">ปุ่มรอง</button>
        <button class="ww-btn ww-btn--outline" type="button">ปุ่มเส้นขอบ</button>
        <button class="ww-btn ww-btn--ghost" type="button">ปุ่มโปร่ง</button>
        <button class="ww-btn ww-btn--danger" type="button">ลบ</button>
        <button class="ww-btn ww-btn--primary" type="button" disabled>ปิดใช้งาน</button>
        <button class="ww-btn ww-btn--primary is-loading" type="button">กำลังบันทึก</button>
            </div>
            <div class="sg-row" style="margin-top: var(--space-3)">
        <button class="ww-btn ww-btn--primary ww-btn--sm" type="button">เล็ก</button>
        <button class="ww-btn ww-btn--primary" type="button">ปกติ</button>
        <button class="ww-btn ww-btn--primary ww-btn--lg" type="button">ใหญ่</button>
            </div>
            <pre>&lt;button class="ww-btn ww-btn--primary"&gt;บันทึก&lt;/button&gt;</pre>
            <h2>ฟอร์ม</h2>
            <div class="ww-card">
                <div class="ww-card__body">
                    <div class="ww-form-row">
                        <div class="ww-field">
                            <label class="ww-label" for="sg-name">ชื่อร้าน <span class="ww-required">*</span></label>
                <input class="ww-input" id="sg-name" placeholder="เช่น ร้านหนังสือวนวรรณ">
                            <p class="ww-help">แสดงในหน้าร้านและใบเสร็จ</p>
                        </div>
                        <div class="ww-field is-invalid">
                            <label class="ww-label" for="sg-email">อีเมล</label>
                <input class="ww-input" id="sg-email" value="อีเมลไม่ถูกต้อง">
                            <p class="ww-error">กรุณากรอกอีเมลให้ถูกต้อง</p>
                        </div>
                    </div>
                    <div class="ww-field">
                        <label class="ww-label" for="sg-cat">หมวดหมู่</label>
            <select class="ww-select" id="sg-cat">
                            <option>นิยาย</option>
                            <option>การ์ตูน</option>
                        </select>
                    </div>
                    <div class="ww-field">
            <label class="ww-label" for="sg-note">รายละเอียด</label>
            <textarea class="ww-textarea" id="sg-note" placeholder="สภาพหนังสือ ตำหนิ ฯลฯ"></textarea>
                    </div>
                    <label class="ww-check"><input type="checkbox" checked> รับข่าวสารโปรโมชัน</label>
                    <div class="ww-form-actions">
            <button class="ww-btn ww-btn--outline" type="button">ยกเลิก</button>
            <button class="ww-btn ww-btn--primary" type="button">บันทึก</button>
                    </div>
                </div>
            </div>
            <h2>การ์ด</h2>
            <div class="ww-grid" style="--ww-grid-min: 260px">
                <section class="ww-card">
                    <header class="ww-card__header">
                        <div>
                            <h3 class="ww-card__title">คำสั่งซื้อล่าสุด</h3>
                            <p class="ww-card__subtitle">7 วันที่ผ่านมา</p>
                        </div>
                        <button class="ww-btn ww-btn--outline ww-btn--sm" type="button">ดูทั้งหมด</button>
                    </header>
                    <div class="ww-card__body">เนื้อหาในการ์ด</div>
                    <footer class="ww-card__footer"><button class="ww-btn ww-btn--primary ww-btn--sm" type="button">ดำเนินการ</button>
                    </footer>
                </section>
                <div class="ww-card ww-stat">
                    <p class="ww-stat__label">ยอดขายเดือนนี้</p>
                    <p class="ww-stat__value">฿12,450</p>
                    <span class="ww-stat__trend is-up">▲ 12% จากเดือนก่อน</span>
                </div>
                <div class="ww-card ww-card--muted ww-card--interactive ww-stat">
                    <p class="ww-stat__label">ออเดอร์รอจัดส่ง</p>
                    <p class="ww-stat__value">8</p>
                    <span class="ww-stat__trend is-down">▼ 2 จากเมื่อวาน</span>
                </div>
            </div>
            <h2>ป้ายสถานะ</h2>
            <div class="sg-row">
        <span class="ww-badge">ร่าง</span>
        <span class="ww-badge ww-badge--warning ww-badge--dot">รอชำระเงิน</span>
        <span class="ww-badge ww-badge--info ww-badge--dot">กำลังจัดส่ง</span>
        <span class="ww-badge ww-badge--success ww-badge--dot">สำเร็จ</span>
        <span class="ww-badge ww-badge--danger ww-badge--dot">ยกเลิก</span>
        <span class="ww-badge ww-badge--brand">ใหม่</span>
            </div>
            <h2>ตาราง</h2>
            <p class="ww-help">ย่อหน้าจอให้แคบกว่า 768px เพื่อดูแบบการ์ดบนมือถือ (ww-table--stack)</p>
            <div class="ww-table-wrap">
                <table class="ww-table ww-table--stack">
                    <thead>
                        <tr>
                            <th>เลขที่</th>
                            <th>ลูกค้า</th>
                            <th>สถานะ</th>
                            <th class="is-num">ยอดรวม</th>
                            <th class="is-actions"></th>
                        </tr>
                    </thead>
                    <tbody>
                        <tr>
                            <td data-label="เลขที่">WW-1024</td>
                            <td data-label="ลูกค้า">สมชาย</td>
                            <td data-label="สถานะ"><span class="ww-badge ww-badge--success">สำเร็จ</span>
                            </td>
                            <td data-label="ยอดรวม" class="is-num">฿450</td>
                            <td class="is-actions"><button class="ww-btn ww-btn--ghost ww-btn--sm" type="button">ดู</button>
                            </td>
                        </tr>
                        <tr>
                            <td data-label="เลขที่">WW-1025</td>
                            <td data-label="ลูกค้า">มาลี</td>
                            <td data-label="สถานะ"><span class="ww-badge ww-badge--warning">รอชำระเงิน</span>
                            </td>
                            <td data-label="ยอดรวม" class="is-num">฿1,280</td>
                            <td class="is-actions"><button class="ww-btn ww-btn--ghost ww-btn--sm" type="button">ดู</button>
                            </td>
                        </tr>
                    </tbody>
                </table>
            </div>
            <h2>แบ่งหน้า</h2>
            <nav class="ww-pagination" aria-label="แบ่งหน้า">
        <span class="ww-page is-disabled" aria-label="ก่อนหน้า">‹</span>
        <a class="ww-page is-active" aria-current="page" href="#">1</a><a class="ww-page" href="#">2</a><a class="ww-page" href="#">3</a>
        <span class="ww-page is-gap">…</span><a class="ww-page" href="#">12</a>
        <a class="ww-page" href="#" aria-label="ถัดไป">›</a>
            </nav>
            <h2>การแจ้งผล</h2>
            <div style="display: grid; gap: var(--space-2)">
                <div class="ww-alert" role="status">ระบบจะแจ้งเตือนเมื่อร้านจัดส่งสินค้าแล้ว</div>
                <div class="ww-alert ww-alert--success" role="status">บันทึกข้อมูลเรียบร้อยแล้ว</div>
                <div class="ww-alert ww-alert--warning" role="status">กรุณาชำระเงินภายใน 15 นาที</div>
                <div class="ww-alert ww-alert--danger" role="alert">อัปโหลดไม่สำเร็จ ไฟล์ใหญ่เกิน 5 MB</div>
            </div>
            <div class="ww-card" style="margin-top: var(--space-4)">
                <div class="ww-empty">
                    <div class="ww-empty__icon">📚</div>
                    <p class="ww-empty__title">ยังไม่มีคำสั่งซื้อ</p>
                    <p class="ww-empty__text">เลือกหนังสือที่ชอบ แล้วกลับมาติดตามสถานะได้ที่นี่</p>
                    <a class="ww-btn ww-btn--primary" href="/pages/catalog.php">เลือกซื้อหนังสือ</a>
                </div>
            </div>
            <div class="sg-row" style="margin-top: var(--space-4)">
        <button class="ww-btn ww-btn--outline" type="button" onclick="sgToast()">แสดง toast</button>
        <button class="ww-btn ww-btn--outline" type="button" onclick="document.getElementById('sgModal').hidden = false">เปิดป๊อปอัป</button>
            </div>
            <div class="ww-modal" id="sgModal" hidden role="dialog" aria-modal="true" aria-labelledby="sgModalTitle">
                <div class="ww-modal__box">
                    <header class="ww-modal__header">
                        <h2 class="ww-modal__title" id="sgModalTitle">ยืนยันการยกเลิกคำสั่งซื้อ</h2>
                        <button class="ww-modal__close" type="button" aria-label="ปิด" onclick="this.closest('.ww-modal').hidden = true">×</button>
                    </header>
                    <div class="ww-modal__body">เมื่อยกเลิกแล้ว ระบบจะคืนเงินเข้ากระเป๋าเงินภายใน 1–3 วันทำการ</div>
                    <footer class="ww-modal__footer">
                <button class="ww-btn ww-btn--outline" type="button" onclick="this.closest('.ww-modal').hidden = true">ไม่ยกเลิก</button>
                <button class="ww-btn ww-btn--danger" type="button" onclick="this.closest('.ww-modal').hidden = true">ยกเลิกคำสั่งซื้อ</button>
                    </footer>
                </div>
            </div>
            <div class="ww-toast-stack" id="sgToasts"></div>
        </main>
        <script>
            function sgToast() {
                const t = document.createElement('div');
                t.className = 'ww-toast ww-toast--success';
                t.textContent = 'เพิ่มลงตะกร้าแล้ว';
                document.getElementById('sgToasts').appendChild(t);
                setTimeout(() => t.remove(), 2500);
            }
        </script>
    </body>
</html>
