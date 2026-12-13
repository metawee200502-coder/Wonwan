<link rel="stylesheet" href="/assets/css/layouts/footer.css?v=<?= filemtime(__DIR__ . '/../assets/css/layouts/footer.css') ?>">
<?php if(!empty($enableReservationCountdown)):?>

    <link rel="stylesheet" href="/assets/css/components/reservation-countdown.css?v=<?= filemtime(__DIR__ . '/../assets/css/components/reservation-countdown.css') ?>">
    <div class="reservation-countdown" id="reservationCountdown">
        <div>
            <strong>กรุณาชำระเงินภายใน 24 ชั่วโมง</strong>
            <div style="font-size:12px;margin-top:3px">ระบบกำลังสำรองสินค้าให้คุณ</div>
        </div>
        <div class="reservation-clock"><span class="reservation-unit"><b id="reserveHours">00</b><small>ชั่วโมง</small></span><span class="reservation-separator">:</span><span class="reservation-unit"><b id="reserveMinutes">00</b><small>นาที</small></span><span class="reservation-separator">:</span><span class="reservation-unit"><b id="reserveSeconds">00</b><small>วินาที</small></span>
        </div>
    </div>
    <script>(()=>{const deadline=<?=(int)($reservationCountdownDeadline??0)?>*1000,box=document.getElementById('reservationCountdown');if(!box)return;let expiring=false;const two=value=>String(value).padStart(2,'0');const expire=async()=>{if(expiring)return;expiring=true;box.innerHTML='<strong>หมดเวลาชำระเงิน กำลังยกเลิกคำสั่งซื้อและคืนสินค้า...</strong>';try{await fetch('/pages/handlers/order_reservation_expire.php',{method:'POST'});}finally{location.href='/pages/orders.php?tab=cancelled&expired=1'}};const tick=()=>{const left=Math.max(0,deadline-Date.now()),seconds=Math.floor(left/1000);document.getElementById('reserveHours').textContent=two(Math.floor(seconds/3600));document.getElementById('reserveMinutes').textContent=two(Math.floor(seconds%3600/60));document.getElementById('reserveSeconds').textContent=two(seconds%60);if(left<=0)expire()};<?php if(!empty($reservationCountdownExpired)):?>expire();<?php else:?>tick();setInterval(tick,1000);<?php endif;?>})();</script>
    <script>
        document.querySelector('.title')?.insertAdjacentElement('afterend', document.getElementById('reservationCountdown'));
    </script>
<?php endif;?>

<footer class="site-footer">
    <div class="footer-inner">
        <div class="footer-brand">
            <a href="/pages/home.php" class="brand-logo">
                <img src="/assets/image/logo.png" alt="วนวรรณ" onerror="this.style.display='none'">
                <div>
                    <span class="name">วนวรรณ</span>
                    <span class="tag">Buy • Sell • Exchange</span>
                </div>
            </a>
            <p>สังคมออนไลน์สำหรับนักรักการอ่าน พื้นที่สำหรับแบ่งปันความรู้ สิ่งดี ๆ เรื่องราว และสร้างสรรค์เรื่องราวให้กับกันและกัน</p>
        </div>
        <div class="footer-col">
            <h4>เกี่ยวกับเรา</h4>
            <ul>
                <li><a href="/pages/policies.php#about">เกี่ยวกับวนวรรณ</a>
                </li>
                <li><a href="/pages/policies.php#help">ศูนย์ช่วยเหลือ / คำถามที่พบบ่อย</a>
                </li>
            </ul>
        </div>
        <div class="footer-col">
            <h4>นโยบาย</h4>
            <ul>
                <li><a href="/pages/policies.php#terms">ข้อกำหนดการใช้งาน</a>
                </li>
                <li><a href="/pages/policies.php#privacy">นโยบายความเป็นส่วนตัว</a>
                </li>
                <li><a href="/pages/policies.php#refund">การคืนสินค้าและคืนเงิน</a>
                </li>
            </ul>
        </div>
        <div class="footer-col">
            <h4>สำหรับผู้ใช้</h4>
            <ul>
                <li><a href="/pages/register_shop.php">เปิดร้านหนังสือ</a>
                </li>
                <li><a href="/pages/policies.php#sellers">คู่มือผู้ขาย</a>
                </li>
            </ul>
        </div>
    </div>
    <div class="footer-bottom">
        <div class="footer-bottom__inner">
            <p>© <?= date('Y') ?> วนวรรณ – Buy Sell Exchange</p>
            <p>Supported by Wannawan Archive</p>
        </div>
    </div>
</footer>
<script src="/assets/js/location_distance.js?v=4" defer></script>
<?php require_once __DIR__ . '/live_chat_widget.php'; ?>
<?php require __DIR__ . '/session_keepalive.php'; ?>
