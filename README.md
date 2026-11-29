# Homunculus

A Modular (HMVC) SaaS Framework built on CodeIgniter 4 (CI4) — Guided by Unix Philosophy

## Setup

### 1. Install dependencies (auto-copies AdminLTE assets)
```bash
composer install
```

### 2. Environment config
```bash
cp env-example .env
```
เปิดไฟล์ `.env` แล้วตั้งค่า Database เป็น **SQLite3** สำหรับ Local Dev (ไม่ต้องเปิด MySQL):
```env
CI_ENVIRONMENT = development

database.default.DBDriver = SQLite3
database.default.database = database.db
```
*(ระบบจะเก็บไฟล์ฐานข้อมูลไว้ที่ `writable/database.db` โดยอัตโนมัติ)*

### 3. Database migrations
```bash
php spark migrate --all
```

### 4. Seed roles and demo accounts
```bash
php spark db:seed Roles           # role → permission เริ่มต้น (แก้ต่อได้ใน DB)
php spark db:seed DemoAccounts    # เฉพาะ dev: บัญชีตัวอย่างมีรหัสผ่านคงที่
```

### 5. Start dev server
```bash
php spark serve
```
Visit: `http://localhost:8080`

## Useful Commands

```bash
composer test                       # Run tests
composer run-script copy-assets     # Re-copy AdminLTE assets
php spark routes                    # List routes
```

## Permission

key รูปแบบ `module.action.scope` โดย **module = ชื่อ controller**

- ตัวอย่าง: `users.create.all` — module `users`, action `create`, scope `all`
- `AppFilter` เช็คระดับ module ด้วย `users.*` → grant `users.create.all` ผ่าน
- role เก็บในตาราง `roles` (แก้ใน DB ไม่ต้อง deploy); `AppFilter` เป็น gate เดียว ไม่มี filter ใน route
- `app/Config/Rbac.php` เก็บไกต์ key (`$permissions`) และ template role (`$matrix`) — แยกจาก Shield `AuthGroups`
  `RoleService::ensureDefaults()` เขียน template ลง `roles` เฉพาะ role ที่ยังไม่มี; DB เป็นแหล่งความจริง
- controller ใหม่: อัปเดต `Rbac.php` และสร้าง Language `en`/`th` ไว้รอ
