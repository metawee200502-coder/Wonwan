<?php
// ต่ออายุ session อัตโนมัติในหน้าที่มีฟอร์ม POST (ลงขาย แก้ไขหนังสือ แลกเปลี่ยน ฯลฯ)
// โฮสต์ทั่วไปลบ session ที่ไม่มีการใช้งานเกิน ~24 นาที ทำให้ผู้ใช้หลุดออกจากระบบตอนกดบันทึก
if (empty($_SESSION['user_id']) || !empty($GLOBALS['wanawanKeepaliveRendered'])) {
    return;
}
$GLOBALS['wanawanKeepaliveRendered'] = true;
?>
<script>
    // sidebar ถูก include ก่อนฟอร์ม จึงรอให้หน้าโหลดครบก่อนตรวจว่ามีฟอร์มหรือไม่
    document.addEventListener('DOMContentLoaded', () => {
        if (!document.querySelector('form[method="post" i]')) return;
        let warned = false;
        const ping = () => {
            if (document.hidden) return;
            fetch('/pages/handlers/session_keepalive.php', { credentials: 'same-origin', cache: 'no-store' })
                .then(r => r.json())
                .then(data => {
                    if (data.loggedIn || warned) return;
                    warned = true;
                    const box = document.createElement('div');
                    box.setAttribute('role', 'alert');
                    box.style.cssText =
                        'position:fixed;left:50%;top:16px;transform:translateX(-50%);z-index:5000;max-width:92vw;padding:12px 18px;border-radius:10px;background:#fff4e5;border:1px solid #f0c27b;color:#7a4b00;font-weight:600;box-shadow:0 6px 20px #0002';
                    box.textContent = 'คุณออกจากระบบแล้ว กรุณาเข้าสู่ระบบในแท็บใหม่ก่อนกดบันทึก ข้อมูลในหน้านี้จะยังอยู่';
                    document.body.appendChild(box);
                })
                .catch(() => {});
        };
        setInterval(ping, 4 * 60 * 1000);
        document.addEventListener('visibilitychange', ping);
    });
</script>
