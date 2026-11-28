# auth — platform auth + role/permission

## กฎ

### สองชั้น
| ชั้น | เก็บที่ | ใช้ทำอะไร |
|---|---|---|
| **ตัวตน/auth** | Shield: `users`, `auth_identities`, `auth_groups_users` | ใครเข้าระบบได้ และถือ role อะไร |
| **role → permission** | ตาราง `roles` (JSON) | role หนึ่งทำอะไรได้ |

- **role คือชุด permission ล้วน ๆ** — ชื่อ role ตรงกับ Shield group (`superadmin`, `admin`, `owner`, `staff`)
- `app/Config/AuthGroups.php` เก็บแค่รายชื่อ role + `defaultGroup`; **ห้ามใส่ `$matrix`/`$permissions` ใน config**
  (แก้ permission ที่ DB หรือ seed ใหม่เท่านั้น — ผู้ใช้แก้เองได้โดยไม่ต้อง deploy)
- ค่าเริ่มต้นของ role มาจาก seeder `Roles`; ถ้า role มีอยู่แล้ว seeder จะไม่ทับ

### รูปแบบ permission
`<module>.<action>.<scope>` เช่น `tenant.team.invite`, `platform.admins.manage`

- wildcard ท้าย: `tenant.*` (ทุกอย่างใน module tenant), `*` เดี่ยว = ทุกสิทธิ์
- ตัวพิมพ์เล็กเสมอ, คั่นด้วยจุด, ไม่มี deny (grant อย่างเดียว) — จะถอนสิทธิ์ให้ลบออกจาก role
- permission ของ module ใหม่ประกาศใน `modules/<X>/README.md` และเพิ่มเข้า role ที่ควรมี

### การตรวจสิทธิ์
- route filter: `can:<permission>` (ไฟล์ `app/Filters/PermissionFilter.php`)
- controller/service: `service('permissions')->can(auth()->user(), '<permission>')`
- view: helper `can('<permission>')` ใช้ซ่อนเมนูเท่านั้น — server ต้องตรวจซ้ำทุกครั้ง

> อย่าใช้ `permission:` ของ Shield: Registrar ของ Shield merge alias ทับของเรา และมันอ่าน config matrix ที่ว่างอยู่

### filter
- auth (global) → `appfilter` ใน `app/Config/Filters.php`
- `tenant` → resolve tenant + ตรวจ membership (404 ถ้าไม่ใช่สมาชิก)
- `can:<permission>` → 403 เมื่อ role ไม่มีสิทธิ์
- ลำดับ: auth → tenant → can

### ตัวอย่าง
```php
// route: resource ระดับ tenant
$routes->post('team/invite', 'Team::store', ['filter' => ['tenant', 'can:tenant.team.invite']]);

// service: เชิญ staff = permission + ต้องเป็นสมาชิก tenant นั้น (ไม่ยึด group owner)
if (! service('permissions')->can($inviter, 'tenant.team.invite')
    || ! model(TenantUserModel::class)->isActiveMember($invitedBy, $tenantId)) {
    throw new RuntimeException('คุณไม่มีสิทธิ์เชิญ staff ใน tenant นี้');
}
```

## เช็คลิสต์ก่อน commit
- [ ] permission key ใหม่ลงใน README ของ module และ role ที่ควรมี (seeder `Roles`)
- [ ] ไม่มี `$matrix`/`$permissions` ใน config
- [ ] route ใช้ `can:<key>` ไม่ใช่ `permission:<key>` หรือ `group:<name>`
- [ ] ตรวจสิทธิ์ที่ server ทุกครั้ง (view แค่ซ่อนปุ่ม)
