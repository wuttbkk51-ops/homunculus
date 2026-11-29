# auth — platform auth + role/permission

## กฎ

### สองชั้น
| ชั้น | เก็บที่ | ใช้ทำอะไร |
|---|---|---|
| **ตัวตน/auth** | Shield: `users`, `auth_identities`, `auth_groups_users` | ใครเข้าระบบได้ และถือ role อะไร |
| **role → permission** | ตาราง `roles` (JSON) | role หนึ่งทำอะไรได้ |

- **role คือชุด permission ล้วน ๆ** — ชื่อ role ตรงกับ Shield group (`superadmin`, `admin`, `owner`, `staff`)
- `app/Config/Rbac.php` เก็บไกต์ key (`$permissions`) + template role (`$matrix`) ของแอป
  แยกจาก Shield `AuthGroups` (ทิ้งว่างไว้) เพื่อไม่ให้ dev ที่คุ้น Shield สับสน — DB เป็นแหล่งความจริง
- `RoleService::ensureDefaults()` ใช้ `$matrix` เขียน role ที่ยังไม่มี (เรียกจาก seeder `Roles` และตอนสร้าง tenant)
  ไม่ทับ role ที่ผู้ใช้แก้ไว้แล้ว
- สร้าง controller ใหม่ → อัปเดต `$permissions`, `$matrix` ใน `Rbac.php` และ Language `en`/`th` ไว้รอ (ดู `AGENTS.md`)

### รูปแบบ permission
`module.action.scope` โดย **module = ชื่อ controller** เช่น `users.create.all`, `team.invite.all`

- wildcard ท้าย: `team.*` ครอบทุก action/scope ของ controller `Team`; `*` เดี่ยว = ทุกสิทธิ์
- `AppFilter` เช็คระดับ module ด้วย `<module>.*` → grant `users.create.all` ผ่าน `users.*`
- ตัวพิมพ์เล็กเสมอ, คั่นด้วยจุด, ไม่มี deny (grant อย่างเดียว) — จะถอนสิทธิ์ให้ลบออกจาก role
- permission ของ module ใหม่ประกาศใน `modules/<X>/README.md` และเพิ่มเข้า role ที่ควรมี

### gate เดียว: AppFilter
- ผูกที่ `$globals` ใน `app/Config/Filters.php` (ยกเว้น `/`, login, register, auth action)
- ลำดับ: auth → tenant (ข้าม platform ที่มี `admins.*`) → `<module>.*`
- ไม่เขียน filter ใน route — route เป็น routing ล้วน ๆ
- action/scope เฉพาะเจาะจงเช็คเพิ่มใน service; view ใช้ helper `can()` ซ่อนปุ่มเท่านั้น
- tenant ไม่ถูกต้อง/ไม่เป็นสมาชิก → 404; ไม่มี permission → 403

> `AuthGroups.$matrix` ของ Shield ต้องว่าง — ถ้าใส่สิทธิ์ไว้ `User->can()` จะให้สิทธิ์ตาม config
> แม้ DB ถูกแก้แล้ว แอปนี้ใช้ `service('permissions')` เสมอ

### ตัวอย่าง
```php
// service: เชิญ staff = permission เฉพาะ action + ต้องเป็นสมาชิก tenant นั้น
if (! service('permissions')->can($inviter, 'team.invite.all')
    || ! model(TenantUserModel::class)->isActiveMember($invitedBy, $tenantId)) {
    throw new RuntimeException('คุณไม่มีสิทธิ์เชิญ staff ใน tenant นี้');
}
```

## เช็คลิสต์ก่อน commit
- [ ] key ใหม่ลง `Config\Rbac` (`$permissions`, `$matrix`) และ role ที่ควรมี
- [ ] controller ใหม่มี Language `en`/`th` ไว้รอ
- [ ] `AuthGroups.$matrix` ยังว่าง, ไม่มี filter ใน route, ไม่เรียก `User->can()` ของ Shield
- [ ] ตรวจสิทธิ์ที่ server ทุกครั้ง (view แค่ซ่อนปุ่ม)
