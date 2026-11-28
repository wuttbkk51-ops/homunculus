# services — business logic

## กฎ

### บทบาท
- Service = ที่เดียวที่ business rule อยู่: ตรวจเงื่อนไข, คำนวณ, transaction, ยิง event
- ชื่อ `<โดเมน>Service` และ **1 service = 1 ขอบเขตงาน** (`StockService`, `InvoiceService`)
  ไม่ใช่ `CommonService` / `HelperService` / `ManagerService`
- ถ้า service เริ่มมี 2 เหตุผลที่จะถูกแก้ → แยกเป็น 2 service
- method เรียงตามลำดับการใช้งานจริงของผู้เรียก (create → update → cancel)
- ทุก method: พารามิเตอร์ typed, return type ชัด (`void` / Entity / array)

### กฎที่ต้องจำ
- **ห้ามใช้ `session()`, `request()`, `redirect()` ใน service** — รับค่าที่จำเป็นเข้ามาเป็นพารามิเตอร์
  (เช่น `TenantContext`, `userId`) เพื่อให้ test ได้และใช้จาก CLI/queue ได้
- **transaction อยู่ที่ service** ไม่ใช่ controller หรือ model
  ```php
  $db->transStart();
  // ...หลายการเขียน...
  $db->transComplete();
  if ($db->transStatus() === false) { throw new RuntimeException('บันทึกไม่สำเร็จ'); }
  ```
- ยิง event **หลัง** transaction commit สำเร็จเท่านั้น
- โยน exception เมื่อเงื่อนไขทางธุรกิจไม่ผ่าน — ไม่คืน `false` เงียบ ๆ
- Service เรียก Model ได้, เรียก Service ของ module อื่นไม่ได้ (ใช้ event)
- คืนค่าที่พร้อมใช้ต่อ: ถ้าต้องการทั้งรายการและยอดรวม ให้คืน array ที่ตั้งชื่อ key ชัด

### DI
- ลงทะเบียนใน `Config\Services` (core) หรือ `modules/<X>/Config/Services.php`
  ```php
  public static function stock(bool $getShared = true): StockService
  {
      return $getShared
          ? static::getSharedInstance('stock')
          : new StockService(new StockModel(), service('tenantContext'));
  }
  ```
- ห้าม `new XxxService()` กระจายในหลายที่ — เรียกผ่าน `service('stock')`
- ถ้า service ไม่มี state และไม่ได้ inject อะไร พอใช้ `new` ในที่เดียวก็ได้ (อย่าเพิ่มพิธีกรรม)

## ตัวอย่าง

**✗ service แตะ HTTP/session**
```php
public function receive(): void
{
    $qty = session()->get('qty');
    return redirect()->to('/inventory');   // service ไม่ควรรู้จัก HTTP
}
```

**✓ รับ input จากการเรียก**
```php
public function receive(int $productId, int $qty, TenantContext $ctx): StockMovement
```

**✗ เงื่อนไขธุรกิจกระจายใน controller**
```php
if ($product['stock'] < $qty) { return redirect()->back()->with('error', ...); }
```

**✓ รวมที่ service**
```php
if ($product->stock < $qty) {
    throw new DomainException('สต็อกไม่พอ');
}
```

## เช็คลิสต์ก่อน commit
- [ ] service ไม่มี `session()` / `request()` / `redirect()`
- [ ] transaction + event อยู่ใน service และ event ยิงหลัง commit
- [ ] ไม่เรียก service ข้าม module
- [ ] method เรียงตาม flow, ชื่อบอกเจตนา, return type ครบ
