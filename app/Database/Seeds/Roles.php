<?php

declare(strict_types=1);

namespace App\Database\Seeds;

use App\Models\RoleModel;
use CodeIgniter\Database\Seeder;

// permission รูปแบบ module.action.scope; '*' เดี่ยว = ทุกสิทธิ์, tenant.* = ทุกอย่างใน module tenant
// สร้างเฉพาะ role ที่ยังไม่มี เพื่อไม่ทับการแก้ไขของผู้ใช้
class Roles extends Seeder
{
    private const DEFAULTS = [
        'superadmin' => ['platform.*', 'tenant.*'],
        'admin'      => ['platform.admins.view'],
        'owner'      => ['tenant.*'],
        'staff'      => ['tenant.team.view'],
    ];

    public function run(): void
    {
        $roles = model(RoleModel::class);

        foreach (self::DEFAULTS as $name => $permissions) {
            if ($roles->where('name', $name)->first() !== null) {
                continue;
            }

            $roles->insert(['name' => $name, 'permissions' => $permissions]);
        }

        echo "Roles: " . implode(', ', array_keys(self::DEFAULTS)) . "\n";
    }
}
