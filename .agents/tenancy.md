# tenancy — tenant & branch context

## กฎ

### TenantContext (core)
- ที่เดียวที่รู้ว่า "ตอนนี้คือ tenant/สาขาไหน": `app/Core/Tenant/TenantContext.php`
- resolve ตามลำดับ (หยุดที่ตัวแรกที่ได้):
  1. session `tenant_id` / `branch_id` (ผู้ใช้เลือกจากหน้า UI)
  2. membership ของ user ที่ login (`tenant_users`) — ถ้ามี tenant เดียว เลือกให้อัตโนมัติ
  3. ไม่มี → redirect ไปหน้าเลือก tenant / 403
- **ห้ามอ่าน `tenant_id` จาก request body/query string** (ผู้ใช้ปลอมได้)
- superadmin ของ platform ทำงานข้าม tenant ได้เฉพาะผ่านหน้าที่ระบุชัดเจน + log ไว้

### การใช้งาน
```php
$ctx = service('tenantContext');
$ctx->tenantId();     // int
$ctx->branchId();     // ?int  (null = ทั้ง tenant)
$ctx->userId();       // int
```

- Model ที่สืบ `TenantModel` จะเติม `where tenant_id = ...` ให้อัตโนมัติ
- query ที่เขียนเอง (report/join) ต้องมี `where('tenant_id', $ctx->tenantId())` เสมอ
- branch: ข้อมูลที่แยกสาขาใช้ `branch_id`; `null` = ใช้ร่วมทั้ง tenant
- **เข้าถึงข้อมูล tenant อื่น = 404** (ไม่ใช่ 403 — อย่าใบ้ว่าข้อมูลมีอยู่)

### filter
- `auth` (Shield) → ตรวจ login
- `tenant` → resolve context, ตรวจ membership, 403 ถ้าไม่ใช่สมาชิก/ถูกปิด (`active = 0`)
- `permission:<key>` → ตรวจสิทธิ์ (ดู `auth.md`)
- ลำดับต้องเป็น `auth` → `tenant` → `permission`

### ทรัพยากรที่ต้องแยก tenant
| ทรัพยากร | กฎ |
|---|---|
| cache | key ขึ้นต้นด้วย `tenant:{id}:` |
| upload | `writable/uploads/{tenant_id}/...` |
| ไฟล์ export / log | เก็บ path ตาม tenant |
| ชื่อไฟล์ที่ผู้ใช้ตั้ง | sanitize + ใส่ uuid นำหน้า |
| rate limit | นับแยกตาม tenant |

## ตัวอย่าง

**✗ รับ tenant จาก client**
```php
$tenantId = $this->request->getPost('tenant_id');
```

**✓ มาจาก context**
```php
$tenantId = service('tenantContext')->tenantId();
```

**✗ query ลืมกรอง tenant**
```php
$model->where('status', 'active')->findAll();
```

**✓ ผ่าน TenantModel หรือกรองเอง**
```php
$model->forTenant($ctx->tenantId())->where('status', 'active')->findAll();
```

## เช็คลิสต์ก่อน commit
- [ ] ไม่มี `tenant_id` ที่มาจาก input ผู้ใช้
- [ ] ทุก query ของตาราง tenant-scoped ถูกกรอง
- [ ] เข้าถึงข้าม tenant คืน 404
- [ ] cache key / upload path มี `tenant_id`
- [ ] route ที่แตะข้อมูลลูกค้าอยู่ใต้ filter `auth` + `tenant`
