<?php

declare(strict_types=1);

namespace App\Database\Seeds;

use CodeIgniter\Database\Seeder;
use Config\Rbac;

// ค่าแนะนำมาจาก Config\Rbac — seeder ไม่ทับ role ที่ผู้ใช้แก้ไว้แล้ว
class Roles extends Seeder
{
    public function run(): void
    {
        service('roles')->ensureDefaults();

        echo 'Roles: ' . implode(', ', array_keys(config(Rbac::class)->matrix)) . "\n";
    }
}
