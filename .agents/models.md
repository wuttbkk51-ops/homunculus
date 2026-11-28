# models — Model / Entity

## กฎ

### บทบาท
- **Model = persistence เท่านั้น**: query, insert, update, cast, validation เบื้องต้น
- business logic / transaction / การยิง event → อยู่ที่ **Service** (`services.md`)
- 1 ตาราง = 1 Model, ชื่อ `<Singular>Model` (`ProductModel` → `inventory_products`)
- module model อยู่ `modules/<X>/Models/`, core model อยู่ `app/Models/`

### โครงมาตรฐาน
```php
class ProductModel extends TenantModel   // core: กรอง tenant_id อัตโนมัติ
{
    protected $table         = 'inventory_products';
    protected $primaryKey    = 'id';
    protected $returnType    = Product::class;      // Entity
    protected $useTimestamps = true;
    protected $allowedFields = ['uuid', 'tenant_id', 'sku', 'name', 'price', 'status'];
    protected $validationRules = [
        'sku'   => 'required|max_length[50]',
        'name'  => 'required|max_length[150]',
        'price' => 'required|decimal',
    ];
}
```

### กฎที่ต้องจำ
- **`$allowedFields` ต้องระบุครบ** — ห้ามปล่อยว่างแล้วยัด array จาก request ตรง ๆ
- ห้ามใส่ `tenant_id` จาก input ผู้ใช้ — service ใส่จาก `TenantContext` เสมอ
- `$returnType` เป็น Entity class ถ้ามี; ถ้าไม่มีใช้ `'array'` อย่างสม่ำเสมอ (อย่าใช้ปนกันในโมดูลเดียว)
- Entity: property typed, ค่าคงที่สถานะเป็น `const` ใน Entity (`Product::STATUS_ACTIVE`)
- `$useSoftDeletes` เฉพาะตารางที่ต้องกู้คืน; ถ้าเปิด ต้องกรอง `deleted_at` ให้ครบทุก query
- ห้ามเรียก `Events::trigger()` จาก Model
- method ที่ไม่ใช่ CRUD ต้องตั้งชื่อบอกเจตนา: `findActiveBySku()` ไมใช่ `get()`
- **ห้ามเขียน query นอก Model** — service/controller/filter เรียกเมธอดบน Model เท่านั้น (เช่น `TenantModel::findIdByUuid()`) ไม่ใช่ `model(X::class)->select(...)->where(...)` กระจายข้างนอก
- **Model ต้องตาม schema เสมอ**: เพิ่มคอลัมน์ → เพิ่มใน `$allowedFields`/`$casts`/validation, ลบคอลัมน์ → ลบออกจาก model + entity, เปลี่ยนชื่อ → แก้ทั้งคู่ ใน commit เดียวกับ migration
- ถ้าไม่แก้ตาม schema จะกลายเป็นบักเงียบ (ค่าหายตอน insert/update โดยไม่มี error)

### Entity
```php
class Product extends Entity
{
    public const STATUS_ACTIVE   = 'active';
    public const STATUS_INACTIVE = 'inactive';

    protected $casts = ['id' => 'integer', 'price' => 'float'];
}
```
- ห้ามใส่ logic ที่ต้องแตะ DB ใน Entity
- method สั้นที่เกี่ยวกับข้อมูลตัวเองได้: `isActive()`, `displayName()`

## ตัวอย่าง

**✗ model กลายเป็น service**
```php
public function receiveStock(int $id, int $qty) {
    $this->db->transStart();
    /* ... ยิง event ... */
}
```

**✓ model ทำแค่ persist**
```php
public function increaseStock(int $productId, int $qty): void
{
    $this->set('stock', 'stock + ' . $qty, false)->where('id', $productId)->update();
}
```

**✗ query อยู่นอก model**
```php
$tenant = model(TenantModel::class)->select('id')->where('uuid', $uuid)->first();
```

**✓ ย้ายเข้า model แล้วเรียกเมธอด**
```php
$tenantId = model(TenantModel::class)->findIdByUuid($uuid);
```

**✗ ยัด input ดิบ**
```php
$model->insert($this->request->getPost());   // tenant_id / status ถูกแก้ได้จาก client
```

**✓ เลือกฟิลด์ชัดเจน**
```php
$model->insert(['sku' => $data['sku'], 'name' => $data['name'], 'tenant_id' => $ctx->tenantId()]);
```

## เช็คลิสต์ก่อน commit
- [ ] `$allowedFields` ครบ และไม่มี `tenant_id` จาก input
- [ ] Model ไม่มี transaction / event / business rule
- [ ] คอลัมน์ถูกกรอง tenant (ผ่าน `TenantModel` หรือ `where('tenant_id', ...)`)
- [ ] `$allowedFields` / `$casts` / validation ตรงกับ schema ล่าสุด
- [ ] validation อยู่ใน Model หรือ FormRequest ไม่ใช่ใน view
