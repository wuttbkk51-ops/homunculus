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

## เช็คลิสต์ก่อน commit
- [ ] ใช้คลาส AdminLTE/BS5 native ไม่มี inline style/script
- [ ] ข้อมูลทุกชิ้น escape ด้วย `esc()` ยกเว้น HTML ที่ตั้งใจ
- [ ] ฟอร์มมี `csrf_field()` และแสดง error
- [ ] ไม่มี query ใน view
- [ ] ข้อความผู้ใช้อยู่ใน lang file
