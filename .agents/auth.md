# auth — platform auth + tenant RBAC

## กฎ

### สองระดับ แยกกันชัด
| ระดับ | เก็บที่ | ใช้ทำอะไร |
|---|---|---|
| **Platform** (Shield) | `users`, `auth_groups_users` + `app/Config/AuthGroups.php` | ใครเข้าระบบได้, superadmin ของ platform |
| **Tenant RBAC** | `tenant_roles.permissions`, `user_permissions` | ผู้ใช้คนนี้ทำอะไรได้ใน tenant/สาขานี้ |

- ห้ามขยาย `AuthGroups` ของ Shield เพื่อทำสิทธิ์ระดับ tenant — ใช้ตารางที่มีอยู่แล้ว
- module ใหม่ประกาศ permission key ของตัวเองใน `modules/<X>/README.md` + ในตัวเลือกหน้า role

### โครง permission
- รูปแบบ `domain.entity.action`: `inventory.products.update`, `account.invoices.view`
- wildcard ใช้ได้: `inventory.*` (ทั้ง module), `inventory.products.*` (ทั้ง entity)
- เก็บเป็น JSON grant/deny:
  ```json
  { "grant": ["inventory.products.*", "account.invoices.view"],
    "deny":  ["inventory.products.delete"] }
  ```
- **deny ชนะ grant เสมอ** ; สิทธิ์รวม = role permission ∪ `user_permissions.extra_permissions`
- wildcard ที่เฉพาะเจาะจงกว่าชนะ: `inventory.products.delete` มีน้ำหนักกว่า `inventory.*`

### การตรวจสิทธิ์
- ตรวจที่ **filter** (`permission:<key>`) หรือ `service('permission')->can($key)` ใน controller
- ห้ามตรวจสิทธิ์ใน view เพื่อซ่อนปุ่มแล้วถือว่าปลอดภัย — ต้องตรวจที่ server ทุกครั้ง
- ซ่อนปุ่มใน view ได้ แต่ต้องมี filter/check ใน controller ด้วย
- `tenant_roles` ของ tenant หนึ่งห้ามอ้างถึง tenant อื่น (FK + ตรวจตอนบันทึก)

### filter ที่ต้องมีใน route
- filter ประกาศที่ `group` เท่านั้น — ไม่ต้องเขียน `['filter' => ...]` ซ้ำทุก action (ไฟล์ route จะรก)
```php
// URL ไม่มี "admin" — โซน protected มาจาก namespace Controllers\Admin
$routes->group('inventory', [
    'namespace' => 'Modules\Inventory\Controllers\Admin',
    'filter'    => 'auth,tenant',
], static function ($routes) {
    $routes->group('products', ['filter' => 'permission:inventory.products'], static function ($routes) {
        $routes->get('', 'ProductController::index');
        $routes->post('', 'ProductController::store');
        $routes->delete('(:num)', 'ProductController::destroy');
    });
});
```

### adapter กับ Shield (ห้ามแก้ vendor)
- ใช้ `auth()` helper ตามปกติ; ถ้าต้องการพฤติกรรมพิเศษ ให้ subclass/adapter ใน `app/Core/Auth/`
- Shield config แก้ได้ (`app/Config/Auth.php` — เป็นไฟล์โปรเจกต์ ไม่ใช่ vendor)

## ตัวอย่าง

**✗ ใช้ group ของ Shield เป็นสิทธิ์ tenant**
```php
if (! auth()->user()->inGroup('admin')) { ... }   // ผูกกับ tenant ไม่ได้
```

**✓ ตรวจที่ permission ของ tenant**
```php
if (! service('permission')->can('inventory.products.update')) { ... }
```

**✗ ซ่อนปุ่มอย่างเดียว**
```php
<?php if ($canEdit): ?><button>ลบ</button><?php endif ?>
```

**✓ ซ่อน + กันที่ route/controller**
```php
// กันที่ระดับ resource group ครั้งเดียว
$routes->group('products', ['filter' => 'permission:inventory.products'], static function ($routes) {
    $routes->delete('(:num)', 'ProductController::destroy');
});
```

## เช็คลิสต์ก่อน commit
- [ ] permission key ใหม่ลงใน README ของ module
- [ ] resource group มี filter `permission:...` (ไม่กระจายราย action)
- [ ] ไม่ได้ใช้ Shield group แทน tenant role
- [ ] route group ใช้ `namespace` = `...\Controllers\Admin` และ URL ไม่มี `admin`
- [ ] ตรวจ deny ก่อน grant ใน resolver
