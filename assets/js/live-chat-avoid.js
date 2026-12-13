// ยกไอคอนผู้ช่วย (น้องพิงค์) ขึ้นเมื่อมีปุ่มหรือแถบด้านล่างอยู่ใต้ไอคอน
// เช่น ยอดรวม/ปุ่มสั่งซื้อในตะกร้า ปุ่มส่งข้อความในแชท ปุ่มเพิ่มลงตะกร้า (รายการแก้ไข SUS ข้อ 6)
(() => {
    const root = document.getElementById('wanawan-live-chat-root');
    const modal = document.getElementById('wanawan-chat-modal');
    if (!root) return;

    const CLICKABLE = 'a[href],button,input,select,textarea,label,[onclick],[role="button"]';
    const GAP = 12;
    const baseBottom = () => (window.innerWidth <= 480 ? 16 : 24);
    let fixedBars = [];

    // แถบที่ติดขอบล่างจอ (position fixed/sticky) หาใหม่เมื่อโหลดเสร็จหรือเปลี่ยนขนาดจอ
    const findFixedBars = () => {
        fixedBars = [...document.body.querySelectorAll('*')].filter(el => {
            if (root.contains(el)) return false;
            const pos = getComputedStyle(el).position;
            return pos === 'fixed' || pos === 'sticky';
        });
    };

    const overlaps = (rect, box) =>
        rect.width > 0 &&
        rect.height > 0 &&
        rect.left < box.right &&
        rect.right > box.left &&
        rect.top < box.bottom &&
        rect.bottom > box.top;

    const update = () => {
        if (modal && modal.style.display !== 'none') return; // เปิดหน้าต่างแชทอยู่ ไม่ต้องขยับ
        const base = baseBottom();
        const size = root.getBoundingClientRect();
        // ตำแหน่งปกติของไอคอน (คำนวณจากค่าเริ่มต้น ไม่ใช่ตำแหน่งที่ยกไปแล้ว)
        const box = {
            left: window.innerWidth - base - size.width,
            right: window.innerWidth - base,
            top: window.innerHeight - base - size.height,
            bottom: window.innerHeight - base
        };
        // 1) แถบที่ติดขอบล่างจอ (ยอดรวมในตะกร้า ช่องพิมพ์แชท): ยกไอคอนขึ้นไปเหนือแถบ
        let lift = 0;
        for (const bar of fixedBars) {
            const rect = bar.getBoundingClientRect();
            if (rect.height < window.innerHeight * 0.5 && rect.bottom >= window.innerHeight - 2 && overlaps(rect, box)) {
                lift = Math.max(lift, window.innerHeight - rect.top + GAP - base);
            }
        }
        lift = Math.min(lift, window.innerHeight * 0.45);
        const lifted = { ...box, top: box.top - lift, bottom: box.bottom - lift };
        // 2) ปุ่ม/ลิงก์ในเนื้อหาที่เลื่อนมาอยู่ใต้ไอคอน: เก็บไอคอนเข้าขอบขวา เหลือแถบเล็ก ๆ ให้กดเปิดได้
        let covered = false;
        const xs = [lifted.left + 8, (lifted.left + lifted.right) / 2, lifted.right - 8];
        const ys = [lifted.top + 8, (lifted.top + lifted.bottom) / 2, lifted.bottom - 8];
        for (const x of xs) {
            for (const y of ys) {
                for (const el of document.elementsFromPoint(x, y)) {
                    if (root.contains(el)) continue;
                    const target = el.closest(CLICKABLE);
                    if (!target) continue;
                    const rect = target.getBoundingClientRect();
                    // การ์ด/ลิงก์ที่กว้างมาก (เกิน 2 เท่าของไอคอน) ยังกดส่วนอื่นได้ ไม่ต้องหลบ
                    if (rect.width < size.width * 2 && overlaps(rect, lifted)) covered = true;
                }
            }
        }
        root.style.bottom = lift > 0 ? base + lift + 'px' : '';
        root.classList.toggle('wanawan-peek', covered && !root.matches(':hover, :focus-within'));
    };
    let queued = false;
    const schedule = () => {
        if (queued) return;
        queued = true;
        requestAnimationFrame(() => {
            queued = false;
            update();
        });
    };
    const refresh = () => {
        findFixedBars();
        schedule();
    };
    root.style.transition = 'bottom .2s ease, transform .2s ease';
    window.addEventListener('scroll', schedule, { passive: true });
    window.addEventListener('resize', refresh);
    document.addEventListener('scroll', schedule, { passive: true, capture: true });
    if (document.readyState === 'complete') refresh();
    else window.addEventListener('load', refresh);
    setTimeout(refresh, 1500);
})();
