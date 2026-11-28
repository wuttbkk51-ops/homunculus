<?php

declare(strict_types=1);

namespace Config;

use CodeIgniter\Shield\Config\AuthGroups as ShieldAuthGroups;

// group = บทบาท: admin (platform) / owner, staff (tenant)
// การสังกัด tenant อยู่ที่ตาราง tenant_users ไม่ใช่ group
class AuthGroups extends ShieldAuthGroups
{
    public string $defaultGroup = 'owner';

    public array $groups = [
        'admin' => [
            'title'       => 'Platform Admin',
            'description' => 'ผู้ดูแลระบบ: superadmin (คนแรก) และ admin ที่ถูกเชิญ',
        ],
        'owner' => [
            'title'       => 'Owner',
            'description' => 'เจ้าของ tenant สูงสุดในองค์กรของตัวเอง',
        ],
        'staff' => [
            'title'       => 'Staff',
            'description' => 'พนักงานใน tenant ที่ owner เชิญเข้ามา',
        ],
    ];

    public array $permissions = [
        'admin.access'           => 'เข้าหน้าผู้ดูแล platform',
        'users.manage-admins'    => 'เชิญ/จัดการ platform admin (superadmin เท่านั้น)',
        'tenant.team.view'       => 'ดูรายชื่อทีมใน tenant',
        'tenant.team.invite'     => 'เชิญ staff เข้า tenant',
        'tenant.branches.manage' => 'จัดการสาขาใน tenant',
    ];

    // tenant.* ครอบ permission ของ tenant ทั้งหมด
    public array $matrix = [
        'admin' => ['admin.access'],
        'owner' => ['tenant.*'],
        'staff' => ['tenant.team.view'],
    ];
}
