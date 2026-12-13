# โครงสร้าง CSS ของวนวรรณ (ขั้นที่ 2)

## โฟลเดอร์

```
assets/css/
  base/
    tokens.css      ตัวแปรกลาง: สี ตัวอักษร ระยะห่าง มุมโค้ง เงา z-index (ไม่มี selector)
    base.css        ค่าพื้นฐานทั้งเว็บ: body, box-sizing, รูป, ฟอร์มบนมือถือ
  styles.css        สไตล์ร่วมเดิมที่ยังไม่ได้ย้าย (จะทยอยย้ายไป screens/ หรือ components/)
  components/       ชิ้นส่วน UI
    button.css form.css card.css badge.css table.css pagination.css modal.css feedback.css   ← ใหม่ (ww-*)
    book-card.css partner-card.css live-chat.css trust-box.css category-tabs.css
    reservation-countdown.css                                                             ← ย้ายมาจาก components/*.php
  layouts/          โครงหน้าของแต่ละ role
    header.css mobile-menu.css footer.css      ผู้ซื้อ (header/footer)
    profile-sidebar.css                         เมนูโปรไฟล์ผู้ซื้อ
    seller-sidebar.css                          ร้านค้า/สำนักพิมพ์
    admin-sidebar.css admin-sidebar-menu.css    แอดมินกลาง
    auth.css                                    หน้าสมัคร/ล็อกอิน
  screens/          CSS เฉพาะหน้า (ทยอยย้ายมาตอนแก้ UX/UI ของหน้านั้น)
    buyer/ seller/ admin/ auth/
```

## ลำดับการโหลด (สำคัญ: ไฟล์หลังเขียนทับไฟล์ก่อน)

1. `components/head_styles.php` ใน `<head>`: `base/tokens` → `base/base` → `styles.css` → `components/*.css` (ww-*)
2. CSS ของ layout/component ถูกโหลดจากไฟล์ PHP ของ component นั้น **ณ ตำแหน่งเดิมที่เคยเป็น `<style>`**
   (เช่น `header.php` โหลด `layouts/header.css`) ลำดับจึงเหมือนเดิมทุกประการ
3. `<style>` ในแต่ละหน้า (ยังไม่ได้ย้าย)

`book_card.php` และ `partner_card.php` เดิมพิมพ์ `<style>` ซ้ำทุกการ์ด (หน้า catalog มี 14 ชุด)
ตอนนี้โหลดครั้งเดียวต่อหน้า

## กติกาเวลาเขียน CSS ใหม่

- **ใช้ตัวแปร ไม่เขียนรหัสสีเอง:** `color: var(--text-muted)` ไม่ใช่ `color: #8a7b74`
- **ใช้ component ww-\* ก่อนเขียน class ใหม่:** ปุ่ม `ww-btn`, ฟอร์ม `ww-field`/`ww-input`, การ์ด `ww-card`,
  ป้าย `ww-badge`, ตาราง `ww-table`, แบ่งหน้า `ww-pagination`, ป๊อปอัป `ww-modal`,
  แจ้งผล `ww-alert`/`ww-empty`/`ww-toast` ดูตัวอย่างทั้งหมดที่ **`/pages/style_guide.php`** (เฉพาะ super_admin)
- **Breakpoint ใช้ 4 ค่าเท่านั้น:** 480 (มือถือ) / 768 (แท็บเล็ตแนวตั้ง) / 1024 (แท็บเล็ตแนวนอน) / 1280 (จอใหญ่)
- **หลีกเลี่ยง `!important`:** ถ้าต้องใช้ แปลว่ามี CSS อื่นแย่งกันอยู่ ให้แก้ที่ต้นเหตุ
- **CSS ของหน้าใหม่:** วางที่ `assets/css/screens/<role>/<ชื่อหน้า>.css` แล้วลิงก์หลัง `head_styles.php`
  พร้อม `?v=<?= filemtime(...) ?>` เพราะเบราว์เซอร์ cache CSS ได้ 1 ปี

## ย้าย CSS ของหน้าเดิม (ทำตอนแก้คอมเม้นต์ UX/UI ของหน้านั้น)

1. ย้าย `<style>` ของหน้าไป `screens/<role>/<page>.css` แล้วลิงก์แทนที่ตำแหน่งเดิม
2. แทน class ที่ซ้ำกับ component (`.btn`, `.card`, `.modal`, `.badge` …) ด้วย `ww-*` แล้วลบ CSS เดิมของ class นั้น
3. แทนรหัสสีด้วยตัวแปร และปรับ breakpoint ให้เหลือ 4 ค่า
4. ตรวจหน้าตาที่ 1280px และ 390px และรัน `php tests/role_smoke_test.php`
