# events — สื่อสารระหว่าง module

## กฎ

### หลักการ
- module หนึ่ง **ห้าม import class ของอีก module** — ใช้ event เป็นช่องทางเดียว
- ใช้ `CodeIgniter\Events\Events` (in-process, synchronous) — ยังไม่ต้องมี queue ในเฟสนี้
- ถ้าผู้ฟังพัง ต้องไม่ทำให้ flow หลักพัง (ห้าม throw ออกจาก listener ที่ทำงานหลัง commit)

### ตั้งชื่อ
รูปแบบ `module.entity.action` โดย action เป็นอดีต/สมบูรณ์ (เหตุการณ์ที่เกิดขึ้นแล้ว)
```
inventory.stock.received
inventory.stock.adjusted
account.invoice.issued
pos.sale.completed
repair.job.completed
booking.reservation.confirmed
```

### payload
- เป็น object อ่านอย่างเดียว (readonly DTO) วางใน `modules/<X>/Events/`
- มีเฉพาะข้อมูลที่ผู้ฟังต้องใช้ + `tenantId` เสมอ (ผู้ฟังต้องกรอง tenant ได้เอง)
- **ห้ามส่ง Model/Entity ที่ยัง mutate ได้** หรือ `$this` ของ service

```php
final readonly class StockReceived
{
    public function __construct(
        public int $tenantId,
        public int $productId,
        public int $qty,
        public string $movementId,
    ) {}
}
```

### ปล่อย event
- ยิงจาก **service** หลัง transaction commit สำเร็จ
- ยิงที่เดียวต่อ 1 เหตุการณ์ (อย่ายิงซ้ำใน controller ด้วย)

```php
// ใน StockService หลัง transComplete()
Events::trigger('inventory.stock.received', new StockReceived($tenantId, $productId, $qty, $id));
```

### ฟัง event
- ลงทะเบียนใน `modules/<X>/Config/Events.php` (auto-discovery ของ CI4 อ่านให้)
  ```php
  Events::on('pos.sale.completed', [SaleCompletedListener::class, 'handle']);
  ```
- listener บาง ทำ一件事 แล้วจบ — ถ้าต้องทำงานหนักให้ log ไว้ก่อน (อนาคตค่อยย้าย queue)
- listener ต้อง idempotent เท่าที่ทำได้: ถ้า event เดิมมาซ้ำ ต้องไม่ทำให้ข้อมูลเพี้ยน
- ห้าม listener แก้ข้อมูลใน module ที่ตัวเองไม่ได้เป็นเจ้าของ — เรียก service ของตัวเองเท่านั้น

## ตัวอย่าง

**✗ coupling ตรง**
```php
use Modules\Account\Services\InvoiceService;   // ในโมดูล Pos
```

**✓ ผ่าน event**
```php
Events::trigger('pos.sale.completed', new SaleCompleted($tenantId, $saleId));
```

**✗ ยิงก่อน commit (ผู้ฟังอ่านข้อมูลที่ยังไม่ถูกบันทึก)**
```php
Events::trigger('inventory.stock.received', ...);   // ยังอยู่ระหว่าง transaction
```

**✓ ยิงหลัง commit**
```php
$db->transComplete();
if ($db->transStatus() === false) { throw new RuntimeException('...'); }
Events::trigger('inventory.stock.received', ...);
```

## เช็คลิสต์ก่อน commit
- [ ] event name ตรงรูปแบบ `module.entity.action`
- [ ] payload เป็น readonly DTO และมี `tenantId`
- [ ] ยิงหลัง commit, ยิงจาก service เท่านั้น
- [ ] listener ลงทะเบียนใน `modules/<X>/Config/Events.php` และไม่ throw ออกมา
- [ ] เขียน event ที่ปล่อย/ฟัง ลง `modules/<X>/README.md`
