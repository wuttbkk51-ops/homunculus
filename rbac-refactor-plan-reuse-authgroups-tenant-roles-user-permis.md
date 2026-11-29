# RBAC Refactor — Reuse AuthGroups.php → tenant_roles/user_permissions

> Draft สำหรับนำไปใช้เมื่อคอม reachable. Reuse ของเดิม (AuthGroups catalog + matrix), adapt ไป schema `tenant_roles`/`user_permissions` (branch `core/database`). ห้ามสร้างตารางใหม่.

## 1. หลัก reuse
- Catalog = `AuthGroups::$permissions` (ไม่สร้างใหม่)
- Matrix = `AuthGroups::$matrix` (default template seed เท่านั้น, ไม่อ่าน runtime)
- Schema = `tenant_roles`, `user_permissions` (มีอยู่แล้ว)
- alias filter = `can:` (คงไว้)

## 2. Schema mapping
### tenant_roles
- id, tenant_id (nullable → platform role), name, permissions (JSON array)
### user_permissions
- id, user_id, tenant_id (nullable), role (varchar), extra_permissions (JSON), denied_permissions (JSON)

## 3. Permission Catalog (reuse)
Source = `app/Config/AuthGroups.php` → `$permissions`. DB validate key ตาม catalog; key ไม่อยู่ → reject + log. Wildcard `*` รองรับ (`tenant.*`, `platform.*`).

## 4. Matrix → Default Template Seed
Source = `AuthGroups::$matrix`. Seed ตอนสร้าง tenant ใหม่ (Starter) และ platform (AuthInit). ไม่อ่าน runtime.

Default roles:
| role | tenant_id | permissions |
|---|---|---|
| superadmin | null | ["platform.*","tenant.*"] |
| admin | null | ["platform.admins.view"] |
| owner | <tenant> | ["tenant.*"] |
| staff | <tenant> | ["tenant.team.view"] |

## 5. ไฟล์ที่เปลี่ยน/สร้าง
### สร้าง
- `app/Models/TenantRoleModel.php` (adapt จาก RoleModel, table `tenant_roles`)
### แก้ไข
- `app/Services/PermissionService.php` — resolve จาก tenant_roles/user_permissions, validate catalog
- `app/Filters/PermissionFilter.php` — คง alias `can:`
- `app/Config/AuthGroups.php` — คง `$permissions`+$matrix, เพิ่ม comment
- `app/Database/Seeds/AuthInit.php`, `Starter.php` — seed default roles
- Tests อ้างอิง RoleModel/roles → update
### ลบ
- `app/Database/Migrations/..._CreateRoles.php` (เก่า) — ใช้ schema core/database
- `app/Database/Seeds/Roles.php` (เก่า)
- `app/Models/RoleModel.php` (แทนด้วย TenantRoleModel)

## 6. PermissionService logic
```
hasPermission(User, key, tenantId?):
  1. validate key ตาม catalog (invalid → false + log)
  2. platform: group superadmin → true
  3. user_permissions: denied override → false; extra grant → true
  4. role → tenant_roles (tenant_id match หรือ null): wildcard match
```
Wildcard match: exact, `*`, หรือ `prefix.*` → starts_with prefix.

## 7. TenantRoleModel
```php
class TenantRoleModel extends Model
{
    protected $table = 'tenant_roles';
    protected $allowedFields = ['tenant_id','name','permissions'];
    protected $casts = ['permissions' => 'json-array'];
    // findByName(tenantId, name)
    // seedDefaults(tenantId) — ใช้ matrix template (seed time only)
}
```

## 8. Seeder flow
- AuthInit: seed platform roles (tenant_id null) + superadmin user_permissions
- Starter: seed owner/staff (tenant_id = new) + owner user_permissions
- DemoAccounts: ใช้ Starter flow

## 9. Migration cleanup
ลบ CreateRoles (เก่า); คง CreateTenantsAndBranches, CreateAddresses, CreatePeopleAndTenantUsers, CreateTenantRolesAndUserPermissions. รัน `php spark migrate --all`.

## 10. Tests
- Update PermissionServiceTest, PermissionFilterTest
- เพิ่ม: wildcard, denied override, catalog validation, seed defaults
- `composer test` ต้องผ่าน (baseline 46 tests, 86 assertions)

## 11. Git flow
1. clone → branch core/appFilter หรือ feat/rbac-db-adapt
2. commit 1: refactor(models): RoleModel → TenantRoleModel
3. commit 2: refactor(service): PermissionService resolve + catalog validate
4. commit 3: refactor(filter): keep can: alias
5. commit 4: feat(seed): default tenant roles from matrix
6. commit 5: chore(migration): remove CreateRoles
7. commit 6: test: update tests
8. migrate --all && composer test
9. push

## 12. ยังไม่ทำ
ส่งอีเมลจริง, tenant switcher, UI จัดการ role, per-branch RBAC, คลิกทดสอบทุกหน้า