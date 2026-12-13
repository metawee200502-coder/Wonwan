# รายงานตรวจโค้ด ขั้นที่ 1: สำรวจโครงสร้าง วนวรรณ

> สำรวจจาก branch `chore/hardening-followups` (โค้ดล่าสุดที่รวมทุกการแก้แล้ว) วันที่ 13 ธ.ค. 2026
> ขั้นนี้ **อ่านอย่างเดียว ยังไม่ได้แก้โค้ด** ตัวเลขทั้งหมดนับด้วยสคริปต์ ไม่ได้ประมาณเอง

## สรุปสั้น

| หัวข้อ | สถานะ | ตัวเลข |
|---|---|---|
| ขนาดหน้าเว็บ (pages/ + admin/) | 100 ไฟล์ | 2.3 MB |
| CSS ที่เขียนปนในหน้า (`<style>`) | **มากเกินไป** | 560 KB = 24% ของโค้ดหน้าเว็บ |
| JS ที่เขียนปนในหน้า (`<script>`) | มาก | 388 KB = 17% |
| ไฟล์ CSS กลาง | มีแต่ใช้น้อย | 3 ไฟล์ รวม 21 KB |
| สีที่ใช้ (รหัส hex ต่างกัน) | **กระจัดกระจาย** | 762 สี (มีตัวแปรสีกลางอยู่แล้ว แต่หน้าส่วนใหญ่ไม่ใช้) |
| ขนาดตัวอักษร (px ต่างกัน) | กระจัดกระจาย | 82 ค่า |
| จุดตัดหน้าจอ (breakpoint) | ไม่เป็นมาตรฐาน | 28 ค่า (480–1200px) |
| `!important` | มากผิดปกติ | 1,002 จุด |
| ไฟล์ที่โค้ดถูกบีบเป็นบรรทัดเดียว | **อ่านและแก้ยากมาก** | 32 ไฟล์ (บรรทัดยาวสุด 7,462 ตัวอักษร) |
| รูปที่ไม่มี `alt` | ควรแก้ (การเข้าถึง/SEO) | 114 จาก 156 |
| ความปลอดภัย | ดีแล้ว | แก้ครบใน 5 branch ก่อนหน้า, สคริปต์ทดสอบผ่าน 1,265 ข้อ |

**ข้อสรุป:** โครงสร้างโค้ดไม่ได้แย่จนต้องเขียนใหม่ (แยก config, component หลัก, handler และ API ไว้แล้ว)
ปัญหาหลักคือ **CSS/JS เขียนซ้ำในแต่ละหน้า** และ **ชื่อไฟล์ไม่บอก role** จึงแก้ UX/UI ให้เหมือนกันทั้งเว็บได้ยาก
เพราะต้องแก้ปุ่มเดียวกันใน 20 ไฟล์ ควรแก้ตามลำดับในหัวข้อ "แผนขั้น 2–4" ด้านล่าง

---

## 1. โครงสร้างโฟลเดอร์ปัจจุบัน

| โฟลเดอร์ | หน้าที่ | ไฟล์ | หมายเหตุ |
|---|---|---|---|
| `pages/` | หน้าเว็บทุก role ปนกัน | 87 | ผู้ซื้อ, ร้าน/สำนักพิมพ์, สมัคร/ล็อกอิน อยู่รวมกัน |
| `pages/handlers/` | รับคำขอจากฟอร์ม/fetch | 22 | แยกดีแล้ว |
| `pages/helpers/` | ฟังก์ชันช่วยของหน้าเพิ่มหนังสือ | 2 | |
| `admin/` | หลังบ้านแอดมินกลาง (super_admin) | 13 | แยกดีแล้ว |
| `api/` | endpoint JSON | 15 | |
| `process/` | ล็อกอิน/สมัคร/ออกจากระบบ | 7 | ซ้ำบทบาทกับ `pages/handlers/` |
| `components/` | ชิ้นส่วนหน้าเว็บ | 13 + 11 ย่อย | header, footer, sidebar, การ์ดหนังสือ |
| `config/` | ตั้งค่าและ logic กลาง | 24 | |
| `includes/` | mailer | 1 | ซ้ำบทบาทกับ `config/` |
| `assets/css/` | CSS กลาง | 3 | `styles.css`, `auth-layout.css`, `admin-sidebar.css` |
| `assets/js/` | JS กลาง | 8 | |

### ปัญหาการตั้งชื่อที่ทำให้สับสน
- **`pages/admin_*.php` (6 ไฟล์) เป็นหลังบ้านของร้านค้า/สำนักพิมพ์ ไม่ใช่แอดมินกลาง**
  (`admin_orders`, `admin_chat`, `admin_profile`, `admin_promotions`, `admin_notifications`, `admin_returns`)
  แต่ชื่อเหมือนไฟล์ใน `admin/` คนที่มาแก้ต่อจะเข้าใจผิดได้ง่าย
- **`pages/superadmin_slips.php`** เป็นหน้าของแอดมินกลาง แต่อยู่ใน `pages/` และไม่มีลิงก์ไปหา
- `process/` กับ `pages/handlers/` ทำหน้าที่เดียวกัน (รับ POST) แต่แยกกันสองที่
- `includes/` มีไฟล์เดียว ควรรวมกับ `config/` หรือโฟลเดอร์ helper เดียว

### การแบ่งหน้าตาม role (นับได้)

| กลุ่ม | จำนวน | Layout ที่ใช้ |
|---|---|---|
| ผู้ซื้อ/ผู้ใช้ทั่วไป | 48 (รวมไฟล์ที่ไม่ใช่หน้าเว็บ) | `header` + `footer` (บางหน้ามี `profile_sidebar`) |
| ร้านค้า/สำนักพิมพ์ | 17 | `sidebar` (บางหน้ามี `topbar`) |
| สมัคร/ล็อกอิน/OAuth | 18 | `header` หรือไม่มี layout |
| แอดมินกลาง | 13 + 1 (`superadmin_slips` อยู่ผิดที่) | `admin_sidebar` |
| ใช้ร่วมหลาย role | 3 | `book_detail`, `partner_detail`, `seller_reviews` |

รายชื่อทุกไฟล์อยู่ใน **ภาคผนวก A**

**หน้าที่ไม่ใช้ layout กลางเลย (7 หน้าฝั่งผู้ซื้อ):** แบบฟอร์มแลกเปลี่ยน (`trade_*`, 6 หน้า) และ `return_request`
หน้าเหล่านี้หน้าตาจะไม่เหมือนส่วนอื่นของเว็บ และต้องแก้แยกทุกครั้ง

**ไฟล์ที่ไม่ใช่หน้าเว็บแต่อยู่ใน `pages/` (10 ไฟล์):** `create_exchange`, `create_multi_orders`, `dashboard_export`,
`secure_file`, `google_callback/complete/login`, `line_callback/connect/disconnect` (ฝั่งแอดมินมี `admin/admin_export` อีก 1 ไฟล์)
เป็นตัวรับคำขอหรือส่งไฟล์ ควรย้ายไปอยู่กับ handler

### ไฟล์ที่น่าจะไม่ได้ใช้ (ต้องให้คุณยืนยันก่อนลบ)

| ไฟล์ | หลักฐาน |
|---|---|
| `google_callback.php` (root) | ไฟล์ว่าง 0 byte; ตัวที่ใช้จริงคือ `pages/google_callback.php` |
| `pages/review_product.php` | ไม่มีไฟล์ไหนลิงก์มา |
| `pages/payment_success.php` | ไม่มีไฟล์ไหนลิงก์มา |
| `pages/register_shop_success.php` | ไม่มีไฟล์ไหนลิงก์มา |
| `pages/superadmin_slips.php` | มีแค่เอกสาร `docs_*.html` อ้างถึง |
| `assets/css/color.css` | `trade_qc_report_view.php` ลิงก์ไปหา **แต่ไฟล์ไม่มีอยู่จริง** (404) |

---

## 2. CSS

### สิ่งที่มีดีอยู่แล้ว
`assets/css/styles.css` มี **design token** ครบ: สีหลัก (`--primary-color` ชมพูโรสวูด, `--secondary-color` เขียวน้ำทะเล),
สีพื้นหลังครีม, ขนาดตัวอักษร 5 ระดับ, ความโค้งมุม 3 ระดับ, เงาการ์ด และฟอนต์ Prompt
มี 83 หน้าที่ลิงก์ไฟล์นี้

### ปัญหา
1. **แต่ละหน้าเขียน CSS ของตัวเองซ้ำ** (รวม 560 KB) class เดียวกันถูกนิยามซ้ำในหลายไฟล์ และหน้าตาไม่เหมือนกัน:

   | Selector | นิยามซ้ำใน |
   |---|---|
   | `.btn` | 20 ไฟล์ |
   | `.empty` (สถานะไม่มีข้อมูล) | 20 ไฟล์ |
   | `.field input` / `.field label` | 18 ไฟล์ |
   | `.notice` | 17 ไฟล์ |
   | `.page-title` | 15 ไฟล์ |
   | `.form-group` | 14 ไฟล์ |
   | `.btn-primary` / `.btn-outline` | 13 / 12 ไฟล์ |
   | `.pagination` | 12 ไฟล์ |
   | `.modal` | 11 ไฟล์ |
   | `.card` | 11 ไฟล์ |
   | `.badge` | 10 ไฟล์ |

2. **สีไม่ใช้ token:** มี 762 รหัสสี ที่ใช้บ่อยสุดเป็นสีเทาชุด Tailwind (`#f3f4f6`, `#6b7280`, `#e5e7eb`)
   และเขียวอีกเฉด `#115e59` (60 จุด) ที่ไม่ตรงกับ `--secondary-color: #175564`
   ผลคือฝั่งแอดมิน/ร้านค้ากับฝั่งผู้ซื้อมีโทนสีต่างกัน
3. **Breakpoint 28 ค่า:** เช่น 480, 500, 520, 540, 560, 600, 650, 700, 720, 750, 760, 768, 780, 800 …
   แต่ละหน้าพับเมนูบนมือถือคนละจุด ควรเหลือ 3–4 ค่า (เช่น 480 / 768 / 1024 / 1280)
4. **`!important` 1,002 จุด:** เกิดจากต้องเขียนทับ CSS ของหน้าอื่นหรือ header ทำให้แก้สไตล์ทีหลังยาก
5. **ฟอนต์:** ส่วนใหญ่ใช้ Prompt ผ่านตัวแปรแล้ว แต่ยังมี Kanit (2), Noto Sans Thai (1) และ `var(--font)` ที่ไม่มีอยู่จริง (1)
6. **Component กลางพก CSS มาเอง:** `header.php` 66 KB (1,228 บรรทัด, มี `<style>` 2 ก้อน และ `<script>` 6 ก้อน)
   `live_chat_widget.php` 49 KB และ `book_card.php` 25 KB ทำให้ทุกหน้าส่ง CSS/JS ชุดนี้ซ้ำ แทนที่เบราว์เซอร์จะ cache ไว้ครั้งเดียว

---

## 3. JavaScript

- JS ปนในหน้า 388 KB ไฟล์กลางมีแค่ 8 ไฟล์ (94 KB)
- ฟังก์ชันที่เขียนซ้ำ:

  | ฟังก์ชัน | จำนวนไฟล์ |
  |---|---|
  | escape HTML (`escapeHtml`, `esc`, `h`) | 6 |
  | `showToast` / toast | 5 |
  | `openModal` | 4 |
  | `togglePassword` | 4 |

- ใช้ `alert()` / `confirm()` ของเบราว์เซอร์ 62 จุด ดูไม่เข้ากับดีไซน์ และบนมือถือบางรุ่นถูกบล็อก
- ใช้ `onclick` บน `<div>/<tr>/<span>` 29 จุด และลิงก์ `href="#"` 67 จุด ซึ่งใช้คีย์บอร์ดกดไม่ได้

## 4. PHP

### ดีแล้ว
- ทุกหน้าใช้ `$pdo` กลางจาก `config.php` ไม่มีหน้าไหนเปิด connection เอง
- ไม่เจอ `echo $_GET` แบบไม่ escape
- ไม่เหลือ `var_dump` หรือ TODO
- path รูปรวมเป็น `wanawanImageUrl()` แล้ว (42 ฟังก์ชัน)

### ควรแก้
1. **โค้ดถูกบีบเป็นบรรทัดเดียว 32 ไฟล์:** เช่น `cart.php` 41 บรรทัด แต่บรรทัดหนึ่งยาว 7,462 ตัวอักษร,
   `wishlist.php` 5 บรรทัด, `edit_profile.php` 15 บรรทัด
   เปิดดู diff ใน git หรือแก้จุดเดียวแทบไม่ได้ **ต้องจัดรูปแบบก่อนแก้ UX/UI ของหน้าเหล่านี้**
   (รายชื่อใน **ภาคผนวก B**)
2. **ไฟล์ใหญ่เกินไป:** `admin/qc_exchanges.php` 105 KB, `pages/chat.php` 103 KB (JS 64 KB), `admin/revenue.php` 67 KB
   รวม logic, SQL, HTML, CSS, JS ไว้ในไฟล์เดียว
3. **ตารางแปลสถานะออเดอร์เป็นภาษาไทยซ้ำใน 6 ไฟล์:** ถ้าเพิ่มสถานะใหม่ต้องแก้ 6 ที่ ควรมีที่เดียว
4. **`SELECT *` 71 จุด:** ดึงคอลัมน์เกินจำเป็น ไม่เร่งแก้ แต่ควรแก้เมื่อแตะไฟล์นั้น
5. **ลิงก์เขียนแบบ absolute (`/pages/xxx.php`) 259 จุด และ relative 46 จุด:** ต้องระวังตอนย้ายไฟล์ (ขั้น 4)
6. `session_start()` ถูกเรียกเองใน 96 ไฟล์ ทั้งที่ควรอยู่ใน config ที่เดียว (ทำงานได้ แต่ซ้ำ)

## 5. UX/UI ที่เห็นจากโค้ด (ยังไม่ใช่คอมเม้นต์จากผู้ประเมิน)
- หน้าตาไม่เหมือนกันระหว่าง 3 ฝั่ง (สีเขียวคนละเฉด, ปุ่ม/การ์ด/ฟอร์มคนละแบบ)
- จุดพับ layout บนมือถือไม่เท่ากันในแต่ละหน้า
- สถานะ "ไม่มีข้อมูล", popup, การแบ่งหน้า และป้ายสถานะ มี 11–27 แบบตามหน้า
- รูป 114 จาก 156 ไม่มี `alt` (มากสุดใน `qc_exchanges` 23 และ `trade_condition_form` 17)
- ใช้ `alert()`/`confirm()` แทน popup ของเว็บเอง

---

## 6. โครงสร้างที่เสนอ (เป้าหมายหลังขั้น 4)

```
assets/
  css/
    base/        tokens.css (สี ขนาด ระยะ จาก styles.css), reset.css, typography.css
    components/  button.css, form.css, card.css, modal.css, badge.css, table.css,
                 pagination.css, empty-state.css, toast.css
    layouts/     storefront.css (header/footer ผู้ซื้อ), seller.css (sidebar ร้าน), admin.css
    screens/
      buyer/     cart.css, checkout.css, orders.css, chat.css, exchange.css ...
      seller/    dashboard.css, inventory.css, orders.css ...
      admin/     revenue.css, qc.css, disputes.css ...
      auth/      login.css, register.css
  js/
    core/        toast.js, modal.js, confirm-dialog.js, escape.js, format.js
    screens/     (แยกตาม role เหมือน css)
components/
  layout/        header.php, footer.php, seller_sidebar.php, admin_sidebar.php, profile_sidebar.php
  ui/            book_card.php, partner_card.php, status_badge.php, empty_state.php, pagination.php, modal.php
  forms/         (book_form/, inventory/ เดิม)
includes/        helpers ที่ไม่ใช่ config: format.php (ราคา วันที่ ป้ายสถานะ), image.php
screens/                       ← ขั้น 4 (URL เดิมยังใช้ได้ผ่าน redirect)
  buyer/  seller/  auth/
admin/                         ← คงเดิม
```

**หลักการ:**
- แต่ละหน้าโหลด `base` + `components` + `layout` ของ role นั้น + CSS ของหน้านั้นเอง (ไฟล์เล็ก)
- เปลี่ยนสีหรือปุ่มได้จากที่เดียวทั้งเว็บ
- ไฟล์ CSS/JS แยกออกมาเบราว์เซอร์ cache ได้ หน้าเว็บโหลดเร็วขึ้น

---

## 7. แผนขั้น 2–4

ทุกขั้นแยก branch, รัน `php tests/role_smoke_test.php` และเปิดดูหน้าที่แก้ในเบราว์เซอร์ทั้งจอใหญ่และมือถือก่อน push

### ขั้น 2: แยก CSS และตั้งมาตรฐาน (ความเสี่ยงต่ำ)
1. แตก `styles.css` เป็น `base/tokens.css` + `reset` + `typography` และเพิ่ม token ที่ขาด (ระยะห่าง, สีสถานะ, breakpoint)
2. สร้าง `components/*.css` สำหรับปุ่ม ฟอร์ม การ์ด modal badge ตาราง pagination empty-state
   โดยยึดหน้าตาฝั่งผู้ซื้อเป็นหลัก (ใช้สีแบรนด์)
3. ย้าย `<style>` ของ `header.php`, `footer.php`, `sidebar.php`, `admin_sidebar.php`, `book_card.php`, `live_chat_widget.php`
   ออกเป็นไฟล์ `layouts/` และ `components/`
4. ย้าย `<style>` ของแต่ละหน้าไปเป็น `screens/<role>/<page>.css` **ทีละหน้า** โดยลบส่วนที่ซ้ำกับ component ออก
   ทำพร้อมกับการแก้คอมเม้นต์ UX/UI ของหน้านั้น
5. จัดรูปแบบ 32 ไฟล์ที่บีบเป็นบรรทัดเดียวก่อนแตะ (เปลี่ยนแค่การขึ้นบรรทัด ไม่เปลี่ยนการทำงาน)

### ขั้น 3: รวม component (ความเสี่ยงกลาง)
1. PHP: `status_badge()` + ตารางแปลสถานะที่เดียว, `empty_state`, `pagination`, `modal`
2. JS: `core/toast.js`, `core/modal.js`, `core/confirm-dialog.js` (แทน `alert`/`confirm`), `core/escape.js`, `core/format.js`
3. ทำ layout ให้หน้า `trade_*` และหน้าที่ไม่มี layout กลาง
4. ใส่ `alt` ให้รูป เปลี่ยน `href="#"` และ `div onclick` เป็น `<button>`

### ขั้น 4: แยกหน้าตาม role (ความเสี่ยงสูง ทำเป็นขั้นสุดท้าย)
1. เปลี่ยนชื่อ `pages/admin_*.php` → `seller_*.php`, ย้าย `superadmin_slips.php` → `admin/`
2. ย้ายหน้าเข้า `screens/buyer`, `screens/seller`, `screens/auth`
   - ไฟล์เดิมใน `pages/` เหลือเป็น redirect 301 ลิงก์เก่าและ bookmark ยังใช้ได้
   - แก้ลิงก์ 305 จุด และรายชื่อหน้าใน `config.php` ที่แยก role จากชื่อไฟล์
   - แก้ URL redirect ของ OAuth (Google/LINE) ถ้ามีการย้าย
3. รวม `process/` เข้า `handlers/` และ `includes/` เข้า helper
4. ลบไฟล์ที่ไม่ใช้ (หลังคุณยืนยันตารางในหัวข้อ 1)

### งานด่วนที่ทำได้ทันที (เล็ก เสี่ยงต่ำ)
- แก้ลิงก์ `color.css` ที่หายไปใน `trade_qc_report_view.php`
- ลบ `google_callback.php` ที่ root (ไฟล์ว่าง)
- แทน `var(--font)` ที่ไม่มีอยู่จริงด้วย `var(--font-family)`

---

## ภาคผนวก A: รายการหน้าทั้งหมดตาม role
ขนาดไฟล์ / CSS+JS ที่เขียนปนในหน้า / ความยาวบรรทัดที่ยาวที่สุด (เกิน 2,000 = โค้ดถูกบีบ)


### ผู้ซื้อ/ผู้ใช้ (49)

| ไฟล์ | ขนาด | CSS+JS ในหน้า | บรรทัดยาวสุด | Layout |
|---|---:|---:|---:|---|
| `pages/chat.php` | 103 KB | 75 KB | 5,000 ⚠️ | header,profile-sidebar,footer |
| `pages/user_wallet.php` | 66 KB | 25 KB | 756 | header,profile-sidebar,footer |
| `pages/exchange_requests.php` | 62 KB | 24 KB | 469 | header,profile-sidebar,footer |
| `pages/seller_market.php` | 54 KB | 24 KB | 1,012 | header,profile-sidebar,footer |
| `pages/orders.php` | 51 KB | 20 KB | 1,807 | header,profile-sidebar,footer |
| `pages/trade_condition_form.php` | 48 KB | 12 KB | 466 | — |
| `pages/home.php` | 46 KB | 24 KB | 411 | header,footer |
| `pages/map_search.php` | 35 KB | 31 KB | 485 | header |
| `pages/book_genome.php` | 34 KB | 23 KB | 362 | header,footer |
| `pages/return_request.php` | 33 KB | 11 KB | 743 | — |
| `pages/mood_match.php` | 30 KB | 22 KB | 408 | header,footer |
| `pages/post_exchange.php` | 27 KB | 11 KB | 2,692 ⚠️ | header,footer |
| `pages/new_books.php` | 27 KB | 11 KB | 1,247 | header,footer |
| `pages/sell_used_book.php` | 24 KB | 12 KB | 2,832 ⚠️ | header,footer |
| `pages/used_books.php` | 23 KB | 11 KB | 5,502 ⚠️ | header,footer |
| `pages/profile.php` | 22 KB | 8 KB | 2,078 ⚠️ | header,profile-sidebar,footer |
| `pages/exchange_request.php` | 22 KB | 8 KB | 1,006 | header,footer |
| `pages/trade_qc_logistics_form.php` | 22 KB | 6 KB | 840 | — |
| `pages/digital_twin.php` | 21 KB | 12 KB | 2,587 ⚠️ | header |
| `pages/trade_upload_slip.php` | 21 KB | 4 KB | 592 | — |
| `pages/exchange_books.php` | 21 KB | 11 KB | 4,649 ⚠️ | header,footer |
| `pages/cart.php` | 19 KB | 12 KB | 7,462 ⚠️ | header,footer |
| `pages/checkout_summary.php` | 18 KB | 8 KB | 5,245 ⚠️ | header,footer |
| `pages/location_settings.php` | 16 KB | 9 KB | 353 | header,profile-sidebar,footer |
| `pages/catalog.php` | 15 KB | 4 KB | 2,431 ⚠️ | header,footer |
| `pages/notifications.php` | 14 KB | 4 KB | 4,912 ⚠️ | header,footer |
| `pages/payment.php` | 12 KB | 2 KB | 1,560 | header,footer |
| `pages/secure_file.php` | 10 KB | 0 KB | 313 | — |
| `pages/payment_batch.php` | 10 KB | 2 KB | 2,804 ⚠️ | header,footer |
| `pages/review_order.php` | 10 KB | 2 KB | 3,692 ⚠️ | header,footer |
| `pages/edit_used_book.php` | 10 KB | 2 KB | 2,568 ⚠️ | header,footer |
| `pages/edit_exchange.php` | 9 KB | 2 KB | 1,739 | header,footer |
| `pages/exchange_profile.php` | 8 KB | 3 KB | 2,853 ⚠️ | header,footer |
| `pages/superadmin_slips.php ⚠️ ของแอดมินกลาง` | 8 KB | 2 KB | 399 | — |
| `pages/order_receipt.php` | 8 KB | 2 KB | 3,621 ⚠️ | header,footer |
| `pages/dispute.php` | 8 KB | 2 KB | 409 | header,footer |
| `pages/exchange_catalog.php` | 8 KB | 2 KB | 3,482 ⚠️ | header,footer |
| `pages/search.php` | 8 KB | 2 KB | 1,476 | header,footer |
| `pages/trade_qc_report_view.php` | 8 KB | 3 KB | 540 | — |
| `pages/trade_p2p_logistics_form.php` | 8 KB | 2 KB | 321 | — |
| `pages/edit_profile.php` | 8 KB | 2 KB | 4,150 ⚠️ | header,profile-sidebar,footer |
| `pages/partners.php` | 6 KB | 2 KB | 1,805 | header,footer |
| `pages/review_product.php` | 6 KB | 2 KB | 1,951 | header,footer |
| `pages/create_multi_orders.php` | 5 KB | 0 KB | 2,087 ⚠️ | — |
| `pages/book_reviews.php` | 5 KB | 1 KB | 2,931 ⚠️ | header,footer |
| `pages/wishlist.php` | 5 KB | 1 KB | 3,083 ⚠️ | header,footer |
| `pages/followers.php` | 4 KB | 1 KB | 858 | header,footer |
| `pages/payment_success.php` | 4 KB | 1 KB | 3,137 ⚠️ | header,footer |
| `pages/create_exchange.php` | 0 KB | 0 KB | 45 | — |

### ร้าน/สำนักพิมพ์ (17)

| ไฟล์ | ขนาด | CSS+JS ในหน้า | บรรทัดยาวสุด | Layout |
|---|---:|---:|---:|---|
| `pages/seller_wallet.php` | 58 KB | 22 KB | 571 | seller-sidebar |
| `pages/dashboard.php` | 50 KB | 27 KB | 1,482 | seller-sidebar |
| `pages/dashboard_export.php` | 46 KB | 0 KB | 369 | — |
| `pages/admin_returns.php` | 44 KB | 17 KB | 660 | seller-sidebar |
| `pages/add_book.php` | 30 KB | 19 KB | 490 | seller-sidebar,topbar |
| `pages/admin_orders.php` | 25 KB | 14 KB | 3,622 ⚠️ | seller-sidebar |
| `pages/inventory.php` | 24 KB | 16 KB | 336 | seller-sidebar,topbar |
| `pages/edit_book.php` | 24 KB | 8 KB | 337 | seller-sidebar,topbar |
| `pages/admin_profile.php` | 22 KB | 5 KB | 6,471 ⚠️ | seller-sidebar |
| `pages/shop_return_address.php` | 19 KB | 7 KB | 471 | seller-sidebar |
| `pages/manage_seller_admins.php` | 18 KB | 4 KB | 332 | seller-sidebar |
| `pages/admin_chat.php` | 16 KB | 5 KB | 4,202 ⚠️ | seller-sidebar |
| `pages/admin_promotions.php` | 15 KB | 2 KB | 4,988 ⚠️ | seller-sidebar |
| `pages/admin_notifications.php` | 13 KB | 8 KB | 2,536 ⚠️ | seller-sidebar |
| `pages/seller_action_logs.php` | 11 KB | 3 KB | 453 | seller-sidebar |
| `pages/seller_review_management.php` | 7 KB | 1 KB | 4,206 ⚠️ | header,seller-sidebar,footer |
| `pages/support.php` | 3 KB | 1 KB | 397 | seller-sidebar |

### ใช้ร่วม (3)

| ไฟล์ | ขนาด | CSS+JS ในหน้า | บรรทัดยาวสุด | Layout |
|---|---:|---:|---:|---|
| `pages/book_detail.php` | 56 KB | 23 KB | 2,059 ⚠️ | header,footer |
| `pages/partner_detail.php` | 17 KB | 6 KB | 2,980 ⚠️ | header,footer |
| `pages/seller_reviews.php` | 7 KB | 2 KB | 2,086 ⚠️ | header,footer |

### สมัคร/ล็อกอิน (18)

| ไฟล์ | ขนาด | CSS+JS ในหน้า | บรรทัดยาวสุด | Layout |
|---|---:|---:|---:|---|
| `pages/register_shop_step2.php` | 37 KB | 15 KB | 382 | header |
| `pages/register_publisher_step2.php` | 33 KB | 18 KB | 330 | header |
| `pages/login.php` | 18 KB | 11 KB | 285 | header |
| `pages/register_reader.php` | 15 KB | 7 KB | 223 | header |
| `pages/manage_shop.php` | 13 KB | 7 KB | 222 | header |
| `pages/register_publisher.php` | 13 KB | 5 KB | 244 | header |
| `pages/register_shop.php` | 12 KB | 4 KB | 210 | header |
| `pages/register.php` | 10 KB | 4 KB | 205 | header |
| `pages/policies.php` | 7 KB | 2 KB | 238 | header,footer |
| `pages/reset_password.php` | 6 KB | 1 KB | 1,151 | header,footer |
| `pages/forgot_password.php` | 6 KB | 1 KB | 1,326 | header,footer |
| `pages/google_callback.php` | 4 KB | 0 KB | 173 | — |
| `pages/google_login.php` | 3 KB | 0 KB | 153 | — |
| `pages/register_shop_success.php` | 3 KB | 1 KB | 408 | header |
| `pages/line_callback.php` | 2 KB | 0 KB | 215 | — |
| `pages/line_connect.php` | 2 KB | 0 KB | 153 | — |
| `pages/google_complete.php` | 2 KB | 0 KB | 213 | — |
| `pages/line_disconnect.php` | 1 KB | 0 KB | 203 | — |

### แอดมินกลาง (13)

| ไฟล์ | ขนาด | CSS+JS ในหน้า | บรรทัดยาวสุด | Layout |
|---|---:|---:|---:|---|
| `admin/qc_exchanges.php` | 105 KB | 22 KB | 622 | admin-sidebar |
| `admin/revenue.php` | 67 KB | 23 KB | 940 | admin-sidebar |
| `admin/index.php` | 65 KB | 22 KB | 708 | admin-sidebar |
| `admin/disputes.php` | 57 KB | 23 KB | 2,007 ⚠️ | admin-sidebar |
| `admin/live_support.php` | 53 KB | 47 KB | 420 | admin-sidebar |
| `admin/admin_export.php` | 53 KB | 0 KB | 381 | — |
| `admin/escrow.php` | 39 KB | 15 KB | 412 | admin-sidebar |
| `admin/manage_users.php` | 38 KB | 18 KB | 354 | admin-sidebar |
| `admin/returns.php` | 37 KB | 22 KB | 298 | — |
| `admin/approvals.php` | 31 KB | 14 KB | 796 | admin-sidebar,footer |
| `admin/withdraw_approvals.php` | 29 KB | 9 KB | 551 | admin-sidebar |
| `admin/manage_admins.php` | 16 KB | 4 KB | 265 | admin-sidebar |
| `admin/action_logs.php` | 11 KB | 4 KB | 453 | admin-sidebar |

## ภาคผนวก B: ไฟล์ที่โค้ดถูกบีบเป็นบรรทัดเดียว (บรรทัดยาวเกิน 2,000 ตัวอักษร)

`cart.php` (7,462), `admin_profile.php` (6,471), `used_books.php` (5,502), `checkout_summary.php` (5,245), `chat.php` (5,000), `admin_promotions.php` (4,988), `notifications.php` (4,912), `exchange_books.php` (4,649), `seller_review_management.php` (4,206), `admin_chat.php` (4,202), `edit_profile.php` (4,150), `review_order.php` (3,692), `admin_orders.php` (3,622), `order_receipt.php` (3,621), `exchange_catalog.php` (3,482), `payment_success.php` (3,137), `wishlist.php` (3,083), `partner_detail.php` (2,980), `book_reviews.php` (2,931), `exchange_profile.php` (2,853), `sell_used_book.php` (2,832), `payment_batch.php` (2,804), `post_exchange.php` (2,692), `digital_twin.php` (2,587), `edit_used_book.php` (2,568), `admin_notifications.php` (2,536), `catalog.php` (2,431), `create_multi_orders.php` (2,087), `seller_reviews.php` (2,086), `profile.php` (2,078), `book_detail.php` (2,059), `disputes.php` (2,007)

## ภาคผนวก C: วิธีนับ
สคริปต์ PHP อ่านทุกไฟล์ใน `pages/`, `admin/`, `components/`: แยก `<style>`/`<script>` ด้วย regex, นับ selector ที่นิยามซ้ำข้ามไฟล์,
รหัสสี hex, `@media` breakpoint และชื่อฟังก์ชันซ้ำ จัด role จากรายชื่อหน้าหลังบ้านใน `config/config.php` และโฟลเดอร์ `admin/`
ตัวเลขอาจคลาดเล็กน้อยในโค้ดที่สร้างด้วย JS (template string) ซึ่ง regex ไม่เห็น
