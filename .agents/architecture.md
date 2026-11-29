# architecture — HMVC, module, flow

## กฎ

### หลักการ
- **core (`app/`) ต้องไม่รู้จัก module ใด ๆ** — module ถูกเพิ่ม/ถอดได้โดยไม่แตะ core
- module คุยกันผ่าน **events เท่านั้น** (ห้าม `use Modules\Account\Services\...` ในอีก module)
- 1 module = 1 ขอบเขตธุรกิจ รับผิดชอบตารางของตัวเอง (prefix ตามชื่อ module)
- UI = AdminLTE 4 + Bootstrap 5 ใช้ร่วมกันทุก module ผ่าน layout กลาง

### กายวิภาคของ module
```
modules/Inventory/
├── Config/
│   ├── Routes.php        # auto-discovery: route ของ module นี้
│   ├── Events.php        # listener ที่ module นี้ฟัง
│   └── Services.php      # DI (ถ้ามี)
├── Controllers/
│   ├── Admin/            # protected by default (auth + tenant)
│   └── Guest/            # public
├── Models/               # persistence
├── Services/             # business logic + transaction
├── Events/               # payload DTO ที่ module นี้ปล่อย
├── Listeners/            # handler ของ event ที่ฟัง
├── Database/
│   ├── Migrations/
│   └── Seeds/
├── Views/
├── Language/{th,en}/
└── README.md             # module นี้ทำอะไร ปล่อย/ฟัง event อะไร
```

### วิธีเพิ่ม module (2 ขั้น)
1. สร้างโฟลเดอร์ `modules/<Name>/` ตามโครงข้างบน
2. เพิ่ม 1 บรรทัดใน `app/Config/Autoload.php` → `$psr4`
   ```php
   'Modules\\Inventory' => ROOTPATH . 'modules/Inventory',
   ```
   ได้มาฟรี: CI4 auto-discovery เก็บ `Config/{Routes,Events,Services,Filters}.php`
   และ `php spark migrate --all` เก็บ `Database/Migrations` ของ module เอง

> `'Modules' => ROOTPATH . 'modules'` ที่มีอยู่แล้วใช้โหลด class ได้ แต่**ไม่พอ**สำหรับ
> auto-discovery/migration ของแต่ละ module — ต้องลงทะเบียน namespace ราย module

### ผังการเรียก 3 ชั้น
```
Route (modules/X/Config/Routes.php)   → URL ไม่มี "admin" เช่น /inventory/products
   ↓
Controller  — รับ request, validate, เรียก service, ส่ง view/redirect  (Controllers/Admin ถูกกันด้วย filter อัตโนมัติ)
   ↓
Service     — business logic, transaction, ยิง event
   ↓
Model       — query + persist (TenantModel กรอง tenant ให้)
```

### ตัวอย่าง flow: รับสินค้าเข้าคลัง
```
GET  /inventory/products
  → Controllers/Admin/ProductController::index()
  → ProductService::list($ctx, $filter)   // คืน array พร้อม paginate
  → ProductModel::forTenant($ctx)->paginate()

POST /inventory/products/{id}/receive
  → Controllers/Admin/StockController::receive()
  → StockService::receive($productId, $qty, $ctx)   // ★ transaction
        update stock → insert stock_movements
  → Events::trigger('inventory.stock.received', new StockReceived(...))
        ↓
  modules/Account/Listeners/PostStockMovement  // ไม่ import class ของ inventory
```

### core vs module
| อยู่ core (`app/`) | อยู่ module (`modules/*`) |
|---|---|
| tenant, branch, user, people, address | สินค้า, ใบสั่งขาย, ใบเสร็จ, งานซ่อม, คิว |
| auth (Shield), permission resolver | business rule ของโดเมนนั้น |
| base model, tenant context, event bus | ตาราง/route/view ของโดเมน |
| layout + partial กลาง, helper | หน้าจอเฉพาะ module |

### แผน phase 2 (ยังไม่สร้าง — ใช้เป็นแนวทาง)
| module | ความรับผิดชอบ | prefix ตาราง | event ตัวอย่าง |
|---|---|---|---|
| `Inventory` | สินค้า, คลัง, การเคลื่อนไหวสต็อก | `inventory_` | `inventory.stock.received` |
| `Account` | ใบแจ้งหนี้, ใบเสร็จ, ลูกหนี้/เจ้าหนี้ | `account_` | `account.invoice.issued` |
| `Pos` | ขายหน้าร้าน, เปิด/ปิดกะ, ชำระเงิน | `pos_` | `pos.sale.completed` |
| `Repair` | รับงานซ่อม, สถานะงาน, อะไหล่ | `repair_` | `repair.job.completed` |
| `Booking` | คิว, นัดหมาย, ช่วงเวลาให้บริการ | `booking_` | `booking.reservation.confirmed` |

## ตัวอย่าง

**✗ module เรียกกันตรง ๆ**
```php
// modules/Pos/Services/SaleService.php
$invoice = (new \Modules\Account\Services\InvoiceService())->issue($sale);
```

**✓ ปล่อย event แล้วให้ Account ฟังเอง**
```php
Events::trigger('pos.sale.completed', new SaleCompleted($saleId, $tenantId));
```

**✗ วาง business logic ใน controller**
```php
public function store() { $this->db->table('inventory_products')->insert(...); }
```

**✓ controller บาง**
```php
public function store() { $this->productService->create($this->request->getPost(), $ctx); }
```

## เช็คลิสต์ก่อน commit
- [ ] module ใหม่ลงทะเบียนใน `$psr4` แล้ว
- [ ] ไม่มี `use Modules\...` ข้าม module
- [ ] Controller ไม่มี query / transaction
- [ ] controller อยู่ใน `Controllers/Admin/` (หรือ `Guest/` ถ้า public) — `AppFilter` เป็น gate เดียว ไม่มี filter ใน route
- [ ] controller ใหม่มี key ใน `Config\Rbac` และ Language `en`/`th` ไว้รอ
- [ ] URL ไม่มี `admin` และไม่ชนกับ path ของ Guest
