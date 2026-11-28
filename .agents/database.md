# database — migration, schema, index

## กฎ

### migration
- อยู่ในเจ้าของตาราง: core → `app/Database/Migrations/`, module → `modules/<X>/Database/Migrations/`
- ชื่อไฟล์ format CI4: `YYYY-MM-DD-HHMMSS_Create<Table>.php` (host รองรับ timestamp ปัจจุบัน)
- **ห้ามแก้ migration ที่ commit/รันไปแล้ว** — สร้างไฟล์ใหม่ `Add<Column>To<Table>` เสมอ
- `down()` ต้องย้อนกลับได้จริง และ drop ตามลำดับ FK (ลูกก่อนพ่อ)
- 1 migration = 1 เรื่อง (สร้างตาราง / เพิ่มคอลัมน์) ไม่ยัดหลายโดเมนรวมกัน
- ใช้ Query Builder ของ CI4 (`$this->forge`) — **ห้าม SQL เฉพาะ DB** (dev=SQLite, prod อาจ MySQL/Postgres)
- **แก้ schema แล้วต้องแก้ Model/Entity ใน commit เดียวกัน** — คอลัมน์ใหม่เข้า `$allowedFields` + `$casts` + validation, คอลัมน์ที่ลบ/เปลี่ยนชื่อต้องออกจาก model ด้วย ไม่งั้นพังเงียบ
- ถ้าเปลี่ยนชื่อ/ลบคอลัมน์ ให้บอกในข้อความ commit ว่ากระทบไฟล์ไหนบ้าง (กันลืม model ที่ไม่ได้แตะในรอบนั้น)

### tenant isolation (บังคับ)
- ตารางที่เป็นข้อมูลของลูกค้า **ต้องมี `tenant_id`** (INT UNSIGNED, FK → `tenants.id`, `CASCADE`)
- index แบบ composite ขึ้นต้นด้วย `tenant_id` เสมอ: `['tenant_id', 'sku']`
- unique key ต้องผูก tenant ด้วย: `addUniqueKey(['tenant_id', 'code'])` ไม่ใช่ `addUniqueKey('code')`
- ถ้าข้อมูลแยกตามสาขา เพิ่ม `branch_id` (nullable = ใช้ร่วมทั้ง tenant)
- ตารางกลางที่ไม่ผูก tenant (เช่น `addresses`) ต้องระบุใน README ว่าทำไม

### คอลัมน์มาตรฐาน
| คอลัมน์ | ชนิด | หมายเหตุ |
|---|---|---|
| `id` | INT UNSIGNED AI | PK ภายใน |
| `uuid` | CHAR(36) | ใช้ externally (กันเดา id), สร้างด้วย `uuid()` (v7) |
| `tenant_id` | INT UNSIGNED | FK, index |
| `status` | VARCHAR(20) | **ห้ามใช้ enum** — ใช้ string + ค่าคงที่ในคลาส |
| `created_at`, `updated_at` | DATETIME NULL | ให้ CI4 จัดการ |
| `deleted_at` | DATETIME NULL | เฉพาะตารางที่ต้องกู้คืน (`$useSoftDeletes`) |

- เงิน: `DECIMAL(15,2)` ห้ามใช้ FLOAT
- JSON (เช่น `permissions`, `extra_permissions`): คอลัมน์ `JSON` + validate โครงใน service
- สถานะเก็บเป็น string อ่านออก (`active`, `paid`, `cancelled`) ไม่ใช่ตัวเลขลึกลับ

### query
- ห้าม `SELECT *` ในโค้ดใหม่ — ระบุคอลัมน์
- ห้าม query ใน controller / view
- รายการที่โตได้ ต้อง `paginate()` ทุกครั้ง (ห้ามดึงทั้งตาราง)
- รายงานหนัก: เขียนเป็น service แยก + จำกัดช่วงวันที่

## ตัวอย่าง

**✗ unique ข้าม tenant**
```php
$this->forge->addUniqueKey('code');   // tenant A กับ B ใช้ code ซ้ำกันไม่ได้
```

**✓ ผูก tenant**
```php
$this->forge->addForeignKey('tenant_id', 'tenants', 'id', 'CASCADE', 'CASCADE');
$this->forge->addUniqueKey(['tenant_id', 'code']);
```

**✗ แก้ migration เก่าเพื่อเพิ่มคอลัมน์**
```php
// แก้ 2026-11-24-010001_CreateTenantsAndBranches.php (เครื่องอื่น migrate ไปแล้ว)
```

**✓ migration ใหม่**
```php
class AddLogoToTenants extends Migration { /* addColumn('tenants', 'logo', ...) */ }
```

## เช็คลิสต์ก่อน commit
- [ ] `php spark migrate --all` ผ่าน และ `php spark migrate:rollback` ผ่าน
- [ ] ทุกตารางข้อมูลลูกค้ามี `tenant_id` + composite index
- [ ] ไม่มี SQL ที่ผูกกับ DB ตัวใดตัวหนึ่ง
- [ ] ไม่ได้แก้ migration เดิม
- [ ] Model/Entity ของตารางที่แก้ อัปเดตตามแล้ว (`$allowedFields`, `$casts`, validation)
