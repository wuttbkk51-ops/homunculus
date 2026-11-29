# AGENTS.md — Homunculus

HMVC SaaS framework บน **CodeIgniter 4.7 + Shield 1.4 + AdminLTE 4 / Bootstrap 5 + HTMX / Alpine.js**
เป้าหมาย: เอาไปต่อยอดเป็น software ระดับ **multi-tenant** และงาน SME ได้จริง
โดยเพิ่ม module ใหม่ในอนาคตได้โดยไม่ต้องแก้ core

---

## 1. คำสั่งที่ใช้จริง

```bash
composer install                 # ติดตั้ง + copy AdminLTE assets + ดาวน์โหลด vendor assets
php spark migrate --all          # migrate ทุก namespace (app + modules)
php spark db:seed Roles          # role → permission เริ่มต้น (แก้ต่อได้ใน DB)
php spark db:seed DemoAccounts   # superadmin/owner/staff ตัวอย่าง (@demo.local)
php spark serve                  # http://localhost:8080
composer test                    # PHPUnit (ไม่เก็บ coverage)
composer run-script copy-assets  # copy asset ซ้ำหลังแก้ config
```

Local dev ใช้ **SQLite3** (`writable/database.db`) ผ่าน `.env` — อย่า hardcode DB ในโค้ด

---

## 2. กฎเหล็ก (ห้ามละเมิด)

1. **อ่านง่ายมาก่อน** — กฎสูงสุด
   คน review ต้องไล่โค้ดจากบนลงล่างแล้วรู้เรื่อง: ชื่อสื่อความ, method เรียงตามลำดับที่ถูกเรียกจริง,
   ไม่มี magic number / ตัวย่อลึกลับ / indirection ที่ต้องกระโดดอ่าน 5 ไฟล์จึงเข้าใจ
   ถ้าเขียนสั้นกว่าแล้วยังอ่านรู้เรื่อง ให้เลือกแบบสั้น

2. **แยกหน้าที่ชัด แต่มีเพดาน 3 ชั้น**
   `Controller → Service → Model` เท่านั้น
   - ห้ามเพิ่มชั้น Repository / UseCase / Manager / Factory ถ้าไม่มีเหตุผลจริง
   - ห้ามสร้าง interface ถ้ามี implementation เดียว
   - ห้ามย้าย logic ไปซ่อนใน trait/event ที่อ่านตาม flow ไม่เจอ
   - ถ้าแยกแล้วต้องส่งต่อพารามิเตอร์ 6 ตัวผ่าน 3 ชั้น = แยกเกินไป ให้ยุบกลับ

3. **Unix philosophy** — ไฟล์/คลาส/ฟังก์ชันเล็ก ทำ一件事
   ฟังก์ชัน ≤ ~40 บรรทัด, ไฟล์ ≤ ~300 บรรทัด, หนึ่งคลาสหนึ่งเหตุผลที่จะถูกแก้
   รวมหลายอย่างเป็น aggregate ตาม DDD ได้ **เมื่อสั้นและชัดกว่า** การแยก

4. **ห้ามแก้ `vendor/`** — ครอบด้วย adapter/interfaces บาง ๆ ใน `app/Core/` แทน
   (vendor ถูก ignore และ `composer update` จะทับทุกครั้ง)

5. **comment ภาษาไทย** สั้น กระชับ ใช้ศัพท์เทคนิคภาษาอังกฤษได้
   อธิบาย "ทำไม" ไม่ใช่ "ทำอะไร" — โค้ดที่ดีอ่านเองได้อยู่แล้ว

6. **commit ทุกครั้งที่ทำงานเสร็จเป็นก้อน** เพื่อ rollback ได้ (รายละเอียด `.agents/conventions.md`)

7. **test ก่อนส่งงาน** — `composer test` ต้องผ่านถ้าแตะ logic; ถ้าแตะ schema ต้อง `php spark migrate --all` ผ่าน
   แก้ schema แล้วต้องแก้ Model/Entity ตามใน commit เดียวกัน (`$allowedFields`, `$casts`, validation)

8. **ห้ามเขียน alias** — อย่าสร้างฟังก์ชัน/เมธอด/ตัวแปรซ้ำเพื่อ “ชื่อสั้น/ชื่อรอง”; ให้มีชื่อเดียวที่ชัดเจน
   เขียนโค้ดให้ clean และ refactor ทุกครั้งที่แตะ ไม่ทิ้งของซ้ำหรือทางลัดที่อ่านยาก

---

## 3. ทิศทางการพึ่งพา (สำคัญที่สุดของสถาปัตยกรรม)

```
modules/*  ──►  app/ (core)          ✅ อนุญาต
app/       ──►  modules/*            ❌ ห้าม
modules/A  ──►  modules/B (class)    ❌ ห้าม ใช้ events แทน
modules/A  ◄─►  modules/B (events)   ✅ ช่องทางเดียว
```

- **core = `app/`** : auth, tenant, user, branch, address, permission, event bus, base model
- **module = `modules/<Name>/`** : business ของแต่ละโดเมน (inventory, account, pos, …)
- core ต้องทำงานได้แม้ไม่มี module ไหนติดตั้งเลย

---

## 4. Core ที่มีอยู่แล้ว (อย่าสร้างซ้ำ)

| ส่วน | ที่อยู่ |
|---|---|
| Auth / login / group | `app/Config/Auth.php`, `app/Config/AuthGroups.php` (Shield) |
| Tenant / Branch / People | `app/Database/Migrations/*_CreateTenantsAndBranches.php`, `*_CreatePeopleAndTenantUsers.php` |
| Address (canonical) | `app/Database/Migrations/*_CreateAddresses.php` |
| Role / Permission (DB) | `app/Database/Migrations/*_CreateRoles.php`, `app/Models/RoleModel.php`, `app/Services/PermissionService.php`, `app/Filters/AppFilter.php` (module gate) |
| UUID v7 helper | `uuid()` ใน `app/Common.php` |
| Asset helper | `vendor('adminlte/css/adminlte.min.css')` ใน `app/Common.php` |
| Login gate | `app/Filters/AppFilter.php` (ผูกที่ `$globals` ใน `app/Config/Filters.php`) |
| Controller zones | `app/Controllers/Admin/*` (protected), `app/Controllers/Guest/*` (public) — URL ไม่มี `admin` |
| UI theme | `app/Views/auth/login.php` (AdminLTE 4 reference) |
| UI toolkit | HTMX + Alpine.js + Tom Select + Tabulator (pure JS, โหลดผ่าน `bin/download-assets.php`) |

### Permission key

รูปแบบ `module.action.scope` โดย **module = ชื่อ controller** (เช่น `users`, `team`, `admins`)

- ตัวอย่าง: `users.create.all` — module `users`, action `create`, scope `all`
- `AppFilter` เช็คระดับ module ด้วย `users.*`: grant `users.create.all` ผ่านเพราะ wildcard ท้ายครอบทุก action/scope
- action/scope เฉพาะเจาะจงเช็คเพิ่มใน service; view ใช้ `can()` ซ่อนปุ่มเท่านั้น (ไม่ใช่ security boundary)
- ไม่เขียน filter ใน route — `AppFilter` เป็น gate เดียวของทุก request (auth → tenant → module permission)
- permission เก็บในตาราง `roles` (แก้ใน DB) — DB เป็นแหล่งความจริง
- `app/Config/Rbac.php` เก็บ `$permissions` (ไกต์ key) และ `$matrix` (template role สำหรับ tenant ใหม่)
  แยกจาก Shield `AuthGroups` เพื่อไม่ให้สับสน; แอปใช้ `service('permissions')` (อ่าน DB) เท่านั้น
- `RoleService::ensureDefaults()` เขียน template ลง `roles` เฉพาะ role ที่ยังไม่มี

### Controller ใหม่

- เพิ่ม key ที่ controller ใช้ลง `app/Config/Rbac.php` → `$permissions` (สารานุกรม key เท่านั้น)
- อัปเดต `$matrix` ในไฟล์เดียวกันด้วย key ใหม่ใน role ที่ควรได้ — ใช้กับ role ที่สร้างหลังจากนี้
- สร้างไฟล์ Language `app/Language/en/<Controller>.php` และ `app/Language/th/<Controller>.php` ไว้รอเสมอ
  แม้ตอนนี้ยังไม่มีข้อความ — กันลืมตอนเพิ่ม i18n ทีหลัง

---

## 5. อ่าน rule ย่อยตามหัวข้อ

| ไฟล์ | ใช้เมื่อ |
|---|---|
| [`.agents/conventions.md`](.agents/conventions.md) | ตั้งชื่อ, เรียงโค้ด, comment, git/commit |
| [`.agents/architecture.md`](.agents/architecture.md) | เพิ่ม module ใหม่, วางไฟล์, ดู sample flow |
| [`.agents/database.md`](.agents/database.md) | migration, index, tenant_id, soft delete |
| [`.agents/controllers.md`](.agents/controllers.md) | เขียน controller, จัดโซน Admin/Guest, ลง route |
| [`.agents/models.md`](.agents/models.md) | เขียน Model / Entity / validation |
| [`.agents/services.md`](.agents/services.md) | เขียน business logic, transaction |
| [`.agents/events.md`](.agents/events.md) | ให้ module คุยกัน |
| [`.agents/tenancy.md`](.agents/tenancy.md) | tenant/branch context, isolation |
| [`.agents/auth.md`](.agents/auth.md) | permission, filter, role |
| [`.agents/ui.md`](.agents/ui.md) | view, layout, AdminLTE |

---

## 6. Definition of Done

- [ ] โค้ดอ่านจากบนลงล่างรู้เรื่อง ไม่ต้องกระโดดอ่านไฟล์อื่นเกินจำเป็น
- [ ] ไม่เกิน 3 ชั้น (`Controller → Service → Model`)
- [ ] ทุกตารางที่มี `tenant_id` ถูกกรอง tenant ในทุก query
- [ ] `AppFilter` เป็น gate เดียว (auth → tenant → `module.*`) ; ไม่เขียน filter ใน route
- [ ] งานที่ไม่เกี่ยวกับความปลอดภัยทำฝั่ง client, ค่าที่รับมาก็ยัง validate ซ้ำที่ server
- [ ] `vendor/` และ `public/assets/vendor/` ไม่ถูกแก้
- [ ] `php spark migrate --all` ผ่าน (ถ้าแตะ schema) และ `composer test` ผ่าน (ถ้าแตะ logic)
- [ ] ถ้าแตะ schema: Model/Entity อัปเดตครบ และ view ที่ใช้ซ้ำเป็น partial
- [ ] commit แล้ว พร้อมข้อความที่บอก "ทำไม"
