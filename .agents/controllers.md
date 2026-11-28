# controllers — รับ request / ส่ง response เท่านั้น

## กฎ

### บทบาท
- Controller ทำ 3 อย่างเท่านั้น: **รับ request → เรียก service → ส่ง response** (view / redirect / JSON)
- ห้ามมี: SQL/Query Builder, transaction, business rule, การยิง event, การคำนวณเงิน/สต็อก
- ถ้า action ยาวเกิน ~15 บรรทัด หรือมี `if` ซ้อน 2 ชั้น = มี logic หลุดมาจาก service ให้ย้ายกลับ
- ต้องไม่รู้ว่า tenant มาจากไหน — ขอจาก `service('tenantContext')` แล้วส่งต่อให้ service
- 1 controller = 1 resource, ชื่อ `<Entity>Controller`, method ตาม REST:
  `index`, `show`, `create`, `store`, `edit`, `update`, `destroy`

### 2 โซน (สำคัญ)
| โฟลเดอร์ | namespace | สิทธิ์เข้าถึง | ใช้เมื่อ |
|---|---|---|---|
| `app/Controllers/Admin/` | `App\Controllers\Admin` | **protected by default** — `auth` + `tenant` (+ `permission:*` ราย action) | หน้าจอหลังบ้านทั้งหมด |
| `app/Controllers/Guest/` | `App\Controllers\Guest` | **public** — ไม่มี filter auth | หน้า public: about, landing, หน้าสาธารณะ |

- module ก็ใช้โครงเดียวกัน: `modules/<X>/Controllers/Admin/` และ `modules/<X>/Controllers/Guest/`
- เดาโซนจาก namespace ไม่ใช่จาก URL — `app/Filters/AppFilter.php` bypass เฉพาะ `App\Controllers\Guest\*`
  (เพิ่ม namespace ของ module ที่เป็น guest ในเงื่อนไขนั้นเมื่อทำ module public)
- controller ใหม่ที่ยังไม่แน่ใจ → ใส่ `Admin/` ไว้ก่อน (ปลอดภัยกว่าโดยปริยาย)

### URL: ห้ามมีคำว่า `admin`
| Controller | URL |
|---|---|
| `Admin\Dashboard::index` | `/dashboard` |
| `Admin\UserController::index` | `/users` |
| `Admin\UserController::show(5)` | `/users/5` |
| `Modules\Inventory\Controllers\Admin\ProductController::index` | `/inventory/products` |
| `Guest\About::index` | `/about` |

- **`/dashboard` คือหน้าหลักหลัง login** — ตั้ง `Auth.redirects.login = 'dashboard'`
- URL ใช้ kebab-case, ไม่มี `admin`/`guest` ใน path, ไม่มีกริยาใน URL (`/users/create` ได้ แต่ `/users/createUser` ไม่ได้)
- controller ของ module ขึ้นต้น path ด้วยชื่อ module เสมอ (`/inventory/...`) เพื่อไม่ชนกันข้าม module
- **ห้ามให้ path ซ้ำกันระหว่าง Admin กับ Guest** — ถ้าชน ให้เปลี่ยนชื่อ resource ฝั่ง Guest (เช่น `/pages/about`)

### ลงทะเบียน route
- route ของ core อยู่ใน `app/Config/Routes.php`, ของ module อยู่ใน `modules/<X>/Config/Routes.php`
- ใช้ `group` + `namespace` + `filter` เสมอ (อย่าเขียน route แบนยาว ๆ แล้วลืม filter)
```php
// core: ทุก route ในกลุ่มนี้ protected อัตโนมัติ
$routes->group('', ['namespace' => 'App\Controllers\Admin', 'filter' => 'auth,tenant'], static function ($routes) {
    $routes->get('dashboard', 'Dashboard::index');
    $routes->get('users', 'UserController::index', ['filter' => 'permission:users.view']);
    $routes->post('users', 'UserController::store', ['filter' => 'permission:users.create']);
});

// module: Admin zone ของ module เอง (URL ไม่มี admin)
$routes->group('inventory', [
    'namespace' => 'Modules\Inventory\Controllers\Admin',
    'filter'    => 'auth,tenant',
], static function ($routes) {
    $routes->get('products', 'ProductController::index', ['filter' => 'permission:inventory.products.view']);
});

// guest: public
$routes->group('', ['namespace' => 'App\Controllers\Guest'], static function ($routes) {
    $routes->get('about', 'About::index');
});
```
- path ที่รับพารามิเตอร์ใช้ `(:num)` / `(:segment)` ไม่ใช่ regex ยาว
- ตั้งชื่อ route (`->as('users.index')`) เมื่อต้องเรียกจาก view/redirect หลายที่

### รูปแบบ action
```php
public function store()
{
    // 1) validate — ไม่ผ่านให้กลับพร้อม error
    if (! $this->validate($this->userService->rules())) {
        return redirect()->back()->withInput()->with('errors', $this->validator->getErrors());
    }

    // 2) เรียก service (โยน exception เมื่อธุรกิจไม่ผ่าน)
    try {
        $this->userService->create($this->request->getPost(), service('tenantContext'));
    } catch (DomainException $e) {
        return redirect()->back()->withInput()->with('error', $e->getMessage());
    }

    // 3) ตอบกลับ
    return redirect()->to('/users')->with('message', 'บันทึกเรียบร้อย');
}
```
- `index`: `return view('...', ['users' => $this->userService->list($ctx)])`
- AJAX: `return $this->response->setJSON([...])` (ห้าม echo/exit)
- ส่งข้อมูลให้ view เป็น array/collection พร้อมใช้ ห้ามให้ view ไปเรียก service เอง

### สิ่งที่ห้ามทำใน controller
- `$this->db->...` / `new XxxModel()` / `->where()` / `->join()`
- `Events::trigger(...)`
- คำนวณยอดเงิน, ตรวจ stock, ตรวจวันหมดอายุ
- `session()->set(...)` นอกจาก flash message
- เขียน `try/catch` ครอบทุกอย่างแล้ว `log_message` ทิ้ง — จับเฉพาะ exception ที่รู้วิธีจัดการ

## ตัวอย่าง

**✗ controller ทำทุกอย่าง**
```php
public function store()
{
    $this->db->transStart();
    $this->db->table('inventory_products')->insert([...]);
    Events::trigger('inventory.stock.received', [...]);
    $this->db->transComplete();
    return redirect()->to('/admin/inventory/products');
}
```

**✓ บางและชัด**
```php
public function store()
{
    $this->productService->create($this->request->getPost(), service('tenantContext'));

    return redirect()->to('/inventory/products')->with('message', 'เพิ่มสินค้าแล้ว');
}
```

**✗ URL มี admin / namespace ไม่ตรงโซน**
```php
$routes->get('admin/users', 'App\Controllers\Admin\UserController::index');
```

**✓ URL สะอาด filter ครบ**
```php
$routes->get('users', 'UserController::index', ['filter' => 'permission:users.view']);
```

## เช็คลิสต์ก่อน commit
- [ ] controller ไม่มี query / transaction / event / business rule
- [ ] ไฟล์อยู่ใน `Controllers/Admin/` หรือ `Controllers/Guest/` ตามโซนที่ถูกต้อง
- [ ] URL ไม่มี `admin`/`guest` และไม่ชนกันระหว่างสองโซน
- [ ] route อยู่ใน group ที่มี `auth,tenant` (Admin) และ action สำคัญมี `permission:*`
- [ ] `/dashboard` ยังเข้าถึงได้และเป็นหน้าแรกหลัง login
