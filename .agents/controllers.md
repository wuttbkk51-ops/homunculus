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
| `app/Controllers/Admin/` | `App\Controllers\Admin` | **protected by default** — global `appfilter` กัน auth ให้แล้ว, เพิ่ม `permission:*` ที่ group เมื่อจำเป็น | หน้าจอหลังบ้านทั้งหมด |
| `app/Controllers/Guest/` | `App\Controllers\Guest` | **public** — ไม่มี filter auth | หน้า public: about, landing, หน้าสาธารณะ |

- module ก็ใช้โครงเดียวกัน: `modules/<X>/Controllers/Admin/` และ `modules/<X>/Controllers/Guest/`
- เดาโซนจาก namespace ไม่ใช่จาก URL — `app/Filters/AppFilter.php` bypass เฉพาะ `App\Controllers\Guest\*`
  (เพิ่ม namespace ของ module ที่เป็น guest ในเงื่อนไขนั้นเมื่อทำ module public)
- controller ใหม่ที่ยังไม่แน่ใจ → ใส่ `Admin/` ไว้ก่อน (ปลอดภัยกว่าโดยปริยาย)

### URL: ห้ามมีคำว่า `admin`
| Controller | URL |
|---|---|
| `Admin\Dashboard::index` | `/dashboard` (canonical) + `/admin` (ทางเข้าโซน) |
| `Admin\UserController::index` | `/users` |
| `Admin\UserController::show(5)` | `/users/5` |
| `Modules\Inventory\Controllers\Admin\ProductController::index` | `/inventory/products` |
| `Guest\About::index` | `/about` |

- **`/dashboard` คือหน้าหลักหลัง login** — ตั้ง `Auth.redirects.login = 'dashboard'`
- **`/admin` เก็บไว้ได้** เป็นทางเข้าหลักของโซน admin เพราะ dashboard คือหน้า default อยู่แล้ว — เป็น URL เดียวที่ยอมให้มีคำว่า `admin`
- URL ใช้ kebab-case, ไม่มี `admin`/`guest` ใน path, ไม่มีกริยาใน URL (`/users/create` ได้ แต่ `/users/createUser` ไม่ได้)
- controller ของ module ขึ้นต้น path ด้วยชื่อ module เสมอ (`/inventory/...`) เพื่อไม่ชนกันข้าม module
- **ห้ามให้ path ซ้ำกันระหว่าง Admin กับ Guest** — ถ้าชน ให้เปลี่ยนชื่อ resource ฝั่ง Guest (เช่น `/pages/about`)

### ลงทะเบียน route (filter อยู่ที่ global เป็นหลัก)
- route ของ core อยู่ใน `app/Config/Routes.php`, ของ module อยู่ใน `modules/<X>/Config/Routes.php`
- **filter ประกาศที่ `app/Config/Filters.php` (`$globals`) เป็นหลัก** — `appfilter` ครอบทุก request อยู่แล้ว จึงไม่ต้องเขียน `auth` ซ้ำใน route
- เขียน `filter` ใน group **เฉพาะเมื่อกลุ่มนั้นต่างจาก global จริง ๆ** เช่น สิทธิ์ระดับ resource (`permission:users`) หรือต้องยกเว้น csrf ของ webhook
- ห้ามเขียน `['filter' => ...]` ราย action — ถ้าสิทธิ์ต่างจริง ให้แยก group ย่อย
- เป้าหมายของไฟล์ route: อ่านแล้วเห็นโครง `โซน → resource → action` ในไม่กี่บรรทัด
```php
// ปกติไม่ต้องมี filter เลย เพราะ global กันไว้แล้ว
$routes->group('', ['namespace' => 'App\Controllers\Admin'], static function ($routes) {
    $routes->get('admin', 'Dashboard::index');      // ทางเข้าโซน admin
    $routes->get('dashboard', 'Dashboard::index');

    $routes->group('users', ['filter' => 'permission:users'], static function ($routes) {
        $routes->get('', 'UserController::index');
        $routes->get('(:num)', 'UserController::show/$1');
        $routes->post('', 'UserController::store');
    });
});

// module: namespace ของ module (URL ไม่มี admin), filter ปล่อยให้ global
$routes->group('inventory', ['namespace' => 'Modules\Inventory\Controllers\Admin'], static function ($routes) {
    $routes->group('products', ['filter' => 'permission:inventory.products'], static function ($routes) {
        $routes->get('', 'ProductController::index');
        $routes->post('', 'ProductController::store');
    });
});

// guest: public (AppFilter ข้าม Controllers\Guest อยู่แล้ว)
$routes->group('', ['namespace' => 'App\Controllers\Guest'], static function ($routes) {
    $routes->get('about', 'About::index');
});
```
- path ที่รับพารามิเตอร์ใช้ `(:num)` / `(:segment)` ไม่ใช่ regex ยาว
- ตั้งชื่อ route (`->as('users.index')`) เฉพาะที่เรียกจาก view/redirect หลายที่ — ไม่ต้องใส่ทุก route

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

**✓ URL สะอาด filter อยู่ที่ global**
```php
$routes->get('users', 'UserController::index');   // appfilter กัน auth ให้แล้ว
```

## เช็คลิสต์ก่อน commit
- [ ] controller ไม่มี query / transaction / event / business rule
- [ ] ไฟล์อยู่ใน `Controllers/Admin/` หรือ `Controllers/Guest/` ตามโซนที่ถูกต้อง
- [ ] URL ไม่มี `admin`/`guest` และไม่ชนกันระหว่างสองโซน
- [ ] filter ที่ใช้ร่วมกันอยู่ใน `$globals` ไม่กระจายใน route
- [ ] `filter` ใน route group มีเฉพาะที่ต่างจาก global จริง ๆ และไม่มี `['filter' => ...]` ราย action
- [ ] `/dashboard` ยังเข้าถึงได้และเป็นหน้าแรกหลัง login
