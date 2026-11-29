# tenancy — tenant & branch context

## กฎ

### TenantContext (service)
- ที่เดียวที่รู้ว่า "ตอนนี้คือ tenant ไหน": `app/Services/TenantContext.php` — ผูกเป็น `service('tenantContext')` ใน `app/Config/Services.php`
- อ่านจาก **session `tenant_uuid` เท่านั้น** (server เขียนค่าตอนผู้ใช้เลือก tenant)
- **ห้ามรับ tenant จาก header/query/body** — client ปลอมได้; API ต้องผูก tenant กับ token/api key ไม่ใช่ header
- ไม่มี/รูปแบบผิด/ไม่มีใน DB → `AppFilter` คืน 404
- แปลง uuid → id ผ่าน `TenantModel::findIdByUuid()` เท่านั้น (ห้ามเขียน query นอก Model)
- **uuid ที่ถูกต้องไม่ได้แปลว่า user เป็นสมาชิก**: `AppFilter` ต้องเรียก `TenantUserModel::isActiveMember()` ทุกครั้ง
- **ห้ามอ่าน `tenant_id` จาก request body/query string** (ผู้ใช้ปลอมได้)
- superadmin ของ platform ทำงานข้าม tenant ได้เฉพาะผ่านหน้าที่ระบุชัดเจน + log ไว้

### ชั้นสิทธิ์ (platform vs tenant)
กลุ่มของ Shield (`AuthGroups`) คือ **บทบาท** ส่วน `tenant_users` คือ **สังกัด tenant**

| ชั้น | group | ใคร | กฎ |
|---|---|---|---|
| Platform | `superadmin` | คนแรกของระบบ | ห้ามมีแถวใน `tenant_users`; เชิญ admin ได้ (`admins.manage.all`) |
| Platform | `admin` | admin ที่ถูกเชิญ | ดูหน้า platform ได้ แต่เชิญ admin ไม่ได้ |
| Tenant | `owner` | เจ้าของ tenant (จาก register) | มี `team.*` จึงเชิญ staff ได้ |
| Tenant | `staff` | พนักงานที่ถูกเชิญ | เข้าได้เฉพาะ tenant ที่มี membership |

- `defaultGroup` = `owner` (สมัครปกติ = สร้าง tenant ใหม่ + สาขา HQ)
- `admin`/`staff` มาจากระบบเชิญเท่านั้น (self-register ไม่ได้)
- Shield group เป็นค่าระดับ user: user หนึ่งถือบทบาทเดียวข้าม tenant; ถ้าต้องมีบทบาทต่างกันต่อ tenant ค่อยใช้ `user_permissions.role`
- ไม่มี tenant-admin

### การใช้งาน
```php
$ctx = service('tenantContext');
$ctx->tenantId();     // int
$ctx->branchId();     // ?int  (null = ทั้ง tenant)
$ctx->userId();       // int
```

- Model ที่สืบ `TenantScopedModel` เติม tenant ให้เองทุก event (find/insert/update/delete/batch) และห้ามย้าย `tenant_id` ของแถว
- `withoutTenantScope()` (คืน clone ไม่กระทบ instance เดิม) ใช้เฉพาะ platform admin / seeder / CLI และต้อง log ทุกครั้ง
- query ที่เขียนเอง (report/join) ต้องมี `where('tenant_id', $ctx->tenantId())` เสมอ
- branch: ข้อมูลที่แยกสาขาใช้ `branch_id`; `null` = ใช้ร่วมทั้ง tenant
- **เข้าถึงข้อมูล tenant อื่น = 404** (ไม่ใช่ 403 — อย่าใบ้ว่าข้อมูลมีอยู่)

### gate (AppFilter)
- `auth` (Shield) → ตรวจ login
- `tenant` → resolve context, ตรวจ membership ด้วย `TenantUserModel::isActiveMember()`, ไม่ผ่านคืน **404** (ไม่ใช่ 403)
  - platform ที่มี `admins.*` ข้ามขั้นนี้ (ไม่มี membership ใน tenant ตามออกแบบ)
- `module.*` → ตรวจสิทธิ์ระดับ controller จาก role ใน DB (ดู `auth.md`)
- การเชิญ staff ตัดสินด้วย `team.invite.all` + membership ไม่ใช่ group `owner`
- ลำดับต้องเป็น `auth` → `tenant` → `module permission`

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

**✓ ผ่าน TenantScopedModel หรือกรองเอง**
```php
$model->forTenant($ctx->tenantId())->where('status', 'active')->findAll();
```

## เช็คลิสต์ก่อน commit
- [ ] ไม่มี `tenant_id` ที่มาจาก input ผู้ใช้
- [ ] ทุก query ของตาราง tenant-scoped ถูกกรอง
- [ ] เข้าถึงข้าม tenant คืน 404
- [ ] cache key / upload path มี `tenant_id`
- [ ] route ที่แตะข้อมูลลูกค้าผ่าน `AppFilter` (auth + tenant + `module.*`) — ไม่เขียน filter ใน route
