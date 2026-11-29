# conventions — naming, รูปแบบโค้ด, git

## กฎ

### ตั้งชื่อ
- **ห้ามใช้ชื่อตัวอย่างที่ผู้ใช้พิมพ์มาแบบตรง ๆ** ถ้ามีชื่อที่สื่อกว่า ให้เสนอชื่อใหม่ก่อนเขียน
  เช่น `data`, `tmp`, `flag`, `process()`, `handle()` → เปลี่ยนเป็นชื่อที่บอกว่าทำอะไรกับอะไร
- ตั้งชื่อให้อ่านเป็นประโยคได้: `$invoice->markAsPaid()` ดีกว่า `$invoice->setStatus(2)`
- หลีกเลี่ยงตัวย่อ: `$qty` ได้ (ติดปาก) แต่ `$invDtlRw` ไม่ได้
- boolean ขึ้นต้นด้วย `is/has/can/should`: `$isActive`, `$hasStock`

| ชนิด | รูปแบบ | ตัวอย่าง |
|---|---|---|
| Class / Interface | PascalCase | `ProductService`, `TenantContext` |
| Method / ตัวแปร | camelCase | `receiveStock()`, `$branchId` |
| ค่าคงที่ | UPPER_SNAKE | `MAX_RETRY` |
| ตาราง / คอลัมน์ | snake_case (พหูพจน์สำหรับตาราง) | `tenant_roles`, `created_at` |
| URL route | kebab-case, **ไม่มี `admin`/`guest`**, module นำหน้าเมื่ออยู่ module | `users`, `inventory/products` |
| Permission | `module.action.scope` (module = ชื่อ controller) | `users.create.all`, `users.*` |
| Event | `module.entity.action` (อดีต/สมบูรณ์) | `inventory.stock.received` |
| View | snake_case ตามการกระทำ | `modules/Inventory/Views/products/index.php` |
| ไฟล์ migration | `YYYY-MM-DD-HHMMSS_Create<Table>.php` | `2026-11-24-010001_CreateTenantsAndBranches.php` |

Action ที่ใช้บ่อย: `view`, `create`, `update`, `delete` — เพิ่มเองได้ถ้าจำเป็น (`approve`, `cancel`)

### เรียงโค้ดในไฟล์ (อ่านบนลงล่าง)
1. `declare(strict_types=1);` + `namespace` + `use`
2. ค่าคงที่ / property
3. `__construct`
4. **method สาธารณะ เรียงตามลำดับที่ผู้ใช้เรียกจริง** (index → show → store → update → destroy)
5. method `private` ที่ถูกเรียกจากข้างบน วางไว้ล่างสุดตามลำดับการเรียก
6. ห้ามสลับไปมาแบบ a → b → a

### comment
- ภาษาไทย สั้น 1-2 บรรทัด บอก **ทำไม** หรือข้อควรระวัง
- ใช้ `//` นำหน้า; block comment เฉพาะอธิบายโครงสร้างข้อมูลซับซ้อน (เช่นโครง JSON)
- ห้าม comment ซ้ำชื่อ method (`// รับสินค้า` บน `receiveStock()` = ไม่มีประโยชน์)
- TODO ต้องมีเจ้าของงาน: `// TODO(inventory): รองรับ lot หลายคลัง`

### error handling
- ห้าม `catch` แล้วเงียบ — อย่างน้อย `log_message('error', ...)` หรือ throw ต่อ
- โยน exception ที่สื่อความ (`RuntimeException`, `InvalidArgumentException`) หรือ exception ของโดเมนเอง
- Controller จับ exception แล้วแปลงเป็น flash message + redirect เท่านั้น

### ขนาด
- ฟังก์ชัน ≤ ~40 บรรทัด, ไฟล์ ≤ ~300 บรรทัด, พารามิเตอร์ ≤ 4 ตัว (เกินให้ส่ง DTO)
- ถ้าแยกจนต้องส่งของต่อผ่าน 3 ชั้น = ยุบกลับ (ดูกฎเหล็กข้อ 2 ใน `AGENTS.md`)

### เครื่องมือ
- `vendor/bin/php-cs-fixer fix` ก่อน commit (config: `.php-cs-fixer.dist.php`)

## ตัวอย่าง

**✗ แยกเกินจำเป็น**
```php
$controller->index() → ProductListAction → ProductQuery → ProductRepository → ProductModel
```

**✓ พอแล้ว**
```php
$controller->index() → ProductService::list() → ProductModel
```

**✗ ชื่อไม่บอกอะไร**
```php
public function process(array $data) { ... }
```

**✓ บอกว่าทำอะไร**
```php
public function receiveStock(int $productId, int $qty, TenantContext $ctx): StockMovement
```

## git workflow
- commit **บ่อยและเป็นก้อนเล็ก** — 1 commit = 1 เรื่องที่อธิบายได้ในบรรทัดเดียว
- ก่อนแก้อะไรเสี่ยง (migration, config กลาง) ให้ commit สถานะปัจจุบันก่อน
- รูปแบบข้อความ (conventional commit):
  ```
  feat(inventory): add product list page
  fix(tenancy): scope stock query by tenant
  docs(agents): add database rules
  ```
- branch: `feat/<module>`, `fix/<เรื่อง>` — อย่าทำงานปนกันบน `main`
- ห้าม commit: `vendor/`, `public/assets/vendor/`, `.env`, `writable/*.db`
- rollback: `git revert <sha>` (ปลอดภัย) ; `git reset --hard` เฉพาะ commit ที่ยังไม่ push

## เช็คลิสต์ก่อน commit
- [ ] `php -l` ผ่านทุกไฟล์ที่แก้
- [ ] `composer test` ผ่าน (ถ้าแตะ logic)
- [ ] `git status` ไม่มีไฟล์ที่ไม่ตั้งใจแก้
- [ ] ข้อความ commit บอก "ทำไม" ไม่ใช่แค่ "ทำอะไร"
