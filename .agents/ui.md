# ui — view, layout, AdminLTE 4

## กฎ

### โครง view
- layout กลาง: `app/Views/layouts/` (`app.php` = หน้า admin, `auth.php` = หน้า login)
- partial กลาง: `app/Views/partials/` (`sidebar.php`, `navbar.php`, `breadcrumb.php`, `flash.php`)
- view ของ module: `modules/<X>/Views/<entity>/<action>.php` เรียกด้วย namespace
  ```php
  return view('Modules\Inventory\Views\products\index', ['products' => $products]);
  ```
- 1 view = 1 หน้า; ส่วนที่ใช้ซ้ำ ≥ 2 ที่ให้แยกเป็น partial
- **ห้าม query DB ใน view** — controller/service เตรียมข้อมูลมาให้ครบ

### AdminLTE 4 + Bootstrap 5 (ใช้ของ native ก่อนเสมอ)
- ใช้คลาสที่ AdminLTE มีให้: `app-wrapper`, `app-header`, `app-sidebar`, `app-main`,
  `layout-fixed`, `sidebar-expand-lg`, `card`, `card-header`, `card-body`, `small-box`,
  `info-box`, `callout`, `breadcrumb`, `btn btn-*`, `badge`, `form-control`, `input-group`
- AdminLTE 4 เปลี่ยนชื่อคลาสจาก v3 (`content-wrapper` → `app-main` ฯลฯ) — **คัดลอกมาร์กอัปจาก
  ตัวอย่าง v4 ใน `vendor/almasaeed2010/adminlte` หรือหน้า `app/Views/auth/login.php` ที่ทำไว้**
- **ห้ามเขียน custom CSS** เพื่อจัดหน้าทั่วไป — ใช้ utility ของ Bootstrap (`d-flex`, `gap-3`, `mb-3`)
- ถ้าจำเป็นจริง ให้เพิ่มใน `public/assets/css/app.css` ไฟล์เดียว (ห้าม inline `<style>`)
- **ห้าม inline `style="..."`** และห้าม `onclick="..."` — ใช้ `data-bs-*` ของ Bootstrap

### asset
- ใช้ helper `vendor('adminlte/css/adminlte.min.css')` → `public/assets/vendor/...`
- ฟอนต์: Noto Sans Thai (โหลดผ่าน `vendor('fonts/noto-sans-thai/noto-sans-thai.css')`)
- **อย่าเพิ่ม CDN ใหม่** — ถ้าต้องเพิ่ม library ให้เพิ่มใน `bin/download-assets.php` แล้ว commit
- asset ของ module เอง: `public/assets/modules/<module>/`

### template ที่ใช้ซ้ำ (partial)
- ส่วนที่ใช้ซ้ำ ≥ 2 หน้า → แยกเป็น partial ใน `app/Views/partials/` (ของ module: `modules/<X>/Views/partials/`)
- เรียกด้วย `<?= $this->include('partials/flash') ?>` หรือ `view()` เมื่อต้องส่งข้อมูลก้อนใหญ่
- partial รับข้อมูลทาง `$data` เท่านั้น — ห้ามอ่าน session / `$_GET` / เรียก service เอง
- ตั้งชื่อตามส่วนของจอ: `partials/table/toolbar.php`, `partials/table/pagination.php` — ไม่ใช่ `partials/tmp.php`
- เริ่ม copy มาร์กอัปจากหน้าไหน = ได้เวลาแยก partial (ห้ามก๊อปวาง)
- 1 partial ยาว ≤ ~60 บรรทัด ถ้าเกินให้แยกย่อย

### HTMX + Alpine.js (client-side)
- โหลดผ่าน `bin/download-assets.php` เท่านั้น → `vendor('htmx/htmx.min.js')`, `vendor/alpine/alpine.min.js`
- **HTMX** สำหรับ interaction ที่ต้องถาม server: search, filter, pagination, inline edit, modal ที่โหลดข้อมูล
  - controller ตอบเป็น **partial** เมื่อ `$this->request->is('hx-request')` ไม่ใช่ทั้งหน้า
  - ระบุ `hx-target` / `hx-swap` ทุกครั้ง อย่าใช้ default แล้วเดา
- **Alpine.js** สำหรับ state ที่อยู่บน client ล้วน ๆ: เปิด/ปิด, tab, toggle, คำนวณราคาในฟอร์ม
  - ห้ามยิง `fetch()` เองถ้า HTMX พอ — 1 interaction เลือกเครื่องมือเดียว
  - ตั้งชื่อ state ให้อ่านออก: `x-data="{ isOpen: false }"`
- ข้อมูลตั้งต้นของ Alpine ฝังมาจาก server ด้วย `json_encode()` (ใส่ `JSON_HEX_TAG`) — ห้าม hardcode ในไฟล์ JS

### สัญญาณว่า UI เปลี่ยน (header)
- response ที่เปลี่ยนข้อมูลให้ใส่ header `X-UI-Changed: <resource>` (เช่น `users`, `inventory.products`)
- request ที่มาจาก HTMX ให้ตอบ `HX-Trigger: ui-changed` เพื่อให้ client โหลดส่วนที่ค้างใหม่
- ชื่อ header และค่าคงที่พวกนี้ประกาศที่เดียวใน `app/Common.php` เป็น helper (เช่น `ui_changed_header()`) — ห้ามพิมพ์สตริงซ้ำหลายที่
- อนาคตต่อยอดเป็น `X-UI-Version` / ETag ทำ UI cache ได้โดยไม่ต้องแก้ client

### plugin ฝั่ง client (pure JS เท่านั้น)
- ที่ใช้: **Tom Select** (select ค้นหาได้), **Tabulator** (ตาราง), plugin อื่นที่เป็น pure JS
- **ห้ามเพิ่ม jQuery หรือ plugin ที่บังคับ jQuery** — โปรเจกต์นี้ไม่มี jQuery
- ทุก plugin อยู่ใน `public/assets/vendor/` โหลดด้วย `vendor()` (เพิ่มใน `bin/download-assets.php`) — ห้าม CDN
- init ค่า default ที่เดียวใน `public/assets/js/app.js` (ของ module: `modules/<X>/assets/js/app.js`) ไม่กระจายตามหน้า
- เลือกให้ตรงงาน:
  - Tom Select แทน `<select>` / `<select multiple>` เมื่อตัวเลือกเยอะ (> ~10) หรือต้องค้นหา
  - Tabulator เมื่อเป็นตารางฝั่ง client (sort/filter/paging ในเบราว์เซอร์, ไม่กี่พันแถว)
  - ข้อมูลเยอะหรือ paginate ฝั่ง server → ตาราง HTML ธรรมดา + HTMX + partial (ไม่ต้อง Tabulator)

### แบ่งงานให้ client (ลดภาระ server)
- หลักคิด: **งานที่ไม่เกี่ยวกับความปลอดภัยหรือความถูกต้องของข้อมูล → ให้ client ทำ** server ไม่ต้องเสีย request
- ย้ายไป client ได้: จัดรูปแบบตัวเลข/วันที่/เงิน, sort/filter/search ของตารางขนาดเล็ก (Tabulator), combobox ค้นหา (Tom Select), เปิด/ปิด/tab/collapse, validate รูปแบบเบื้องต้น (`required`, `pattern`, `min`, `maxlength`), พรีวิวยอดรวมในฟอร์ม
- **ห้ามย้ายไป client**: auth/permission, tenant scope, validation สุดท้าย, ราคา/สต็อก/ยอดเงินที่บันทึกลง DB, การเปลี่ยนสถานะที่ต้องมี transaction
- บทบาทของ client คือ **UX ไม่ใช่ด่าน** — ค่าที่ client ส่งมาต้องถูก validate ซ้ำที่ server เสมอ ( Model/Service เดียวกัน ไม่แยก logic สองชุด )
- ตัวเลขที่โชว์เพื่อดูเล่น ๆ client คิดได้ แต่ตอน save ให้ server คิดใหม่ทั้งหมด
- อย่ายิง request ต่อ keystroke — ใช้ debounce (`hx-trigger="input changed delay:300ms"`) หรือ Alpine `x-model.debounce`
- ข้อมูลเกิน ~1000 แถว: กรอง/sort ที่ server (HTMX + partial) ไม่ใช่โหลดมาทั้งหมดให้ client กรอง
- หลีกเลี่ยงงานหนักบน main thread: ไม่มี loop หลักพันใน Alpine reactive, คำนวณหนักให้ server

### ฟอร์ม
- ใช้ `csrf_field()` ทุกฟอร์ม (global CSRF เปิดอยู่)
- ใช้ form helper (`form_open`, `form_input`) และแสดง error จาก `session('errors')`
- ปุ่ม submit ต้องมีสถานะ loading/pending ถ้าการบันทึกใช้เวลา
- ข้อความ validation ภาษาไทย อยู่ใน `Language/th/Validation.php`

### ภาษา
- ข้อความบนจอเป็นภาษาไทยผ่าน lang file (`lang('Inventory.productName')`)
- เพิ่ม `th` ใน `supportedLocales` เมื่อเริ่มทำ i18n จริง (ตอนนี้ default `en`)

## ตัวอย่าง

**✗ custom CSS จัดระยะ**
```html
<div style="margin-top:20px;display:flex">…</div>
```

**✓ utility ของ Bootstrap**
```html
<div class="d-flex mt-3 gap-2">…</div>
```

**✗ query ใน view**
```php
<?php foreach ((new ProductModel())->findAll() as $p): ?>
```

**✓ ข้อมูลมาจาก controller**
```php
<?php foreach ($products as $product): ?>
  <tr><td><?= esc($product->name) ?></td></tr>
<?php endforeach ?>
```

**✗ ตารางโหลดทั้งหน้าทุกครั้งที่ค้นหา**
```html
<form method="get"><input name="q"></form>
```

**✓ HTMX + partial + สัญญาณ UI เปลี่ยน**
```html
<input type="search" name="q"
       hx-get="/inventory/products/rows"
       hx-target="#product-rows"
       hx-swap="innerHTML"
       hx-trigger="input changed delay:300ms">
```
```php
// controller: คืนเฉพาะ partial เมื่อมาจาก HTMX
if ($this->request->is('hx-request')) {
    return view('Modules\\Inventory\\Views\\products\\_rows', ['products' => $products]);
}
return view('Modules\\Inventory\\Views\\products\\index', ['products' => $products]);
```

## เช็คลิสต์ก่อน commit
- [ ] ใช้คลาส AdminLTE/BS5 native ไม่มี inline style/script
- [ ] ข้อมูลทุกชิ้น escape ด้วย `esc()` ยกเว้น HTML ที่ตั้งใจ
- [ ] ฟอร์มมี `csrf_field()` และแสดง error
- [ ] ไม่มี query ใน view
- [ ] ส่วนที่ใช้ซ้ำเป็น partial ไม่ได้ก๊อปวาง
- [ ] HTMX ตอบ partial (`hx-request`) และระบุ `hx-target`
- [ ] งานที่ไม่เกี่ยวกับความปลอดภัยทำฝั่ง client ไม่ยิง request เกินจำเป็น (มี debounce)
- [ ] ค่าที่รับจาก client ถูก validate ซ้ำที่ server
- [ ] ไม่มี jQuery / CDN / plugin ที่ไม่ได้อยู่ใน `bin/download-assets.php`
- [ ] ข้อความผู้ใช้อยู่ใน lang file
