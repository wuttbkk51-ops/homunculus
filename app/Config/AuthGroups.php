<?php

declare(strict_types=1);

namespace Config;

use CodeIgniter\Shield\Config\AuthGroups as ShieldAuthGroups;

// group = role (ใช้ assign ให้ user); permission ของแต่ละ role เก็บในตาราง tenant_roles
// การสังกัด tenant อยู่ที่ตาราง tenant_users ไม่ใช่ group
// $permissions = catalog ของ permission key ที่อนุญาต (validate key ตามนี้)
// $matrix = template เริ่มต้นสำหรับ seed role (อ่านเฉพาะตอน seed ไม่อ่าน runtime)
class AuthGroups extends ShieldAuthGroups
{
    public string $defaultGroup = 'owner';

    public array $groups = [
        'superadmin' => [
            'title'       => 'Platform Superadmin',
            'description' => 'ผู้ดูแล platform สูงสุด: เชิญ admin ได้',
        ],
        'admin' => [
            'title'       => 'Platform Admin',
            'description' => 'ผู้ดูแล platform ที่ถูกเชิญเข้ามา',
        ],
        'owner' => [
            'title'       => 'Owner',
            'description' => 'เจ้าของ tenant สูงสุดในองค์กรของตัวเอง',
        ],
        'staff' => [
            'title'       => 'Staff',
            'description' => 'พนักงานใน tenant ที่ได้รับเชิญ',
        ],
    ];

<<<<<<< HEAD
    // ไกต์ key และ template อยู่ใน Config\Rbac — ที่นี่ทิ้งว่างเพื่อไม่ให้ Shield ไปให้สิทธิ์จาก config
    public array $permissions = [];
=======
    public array $permissions = [
        'platform.admins.view'   => 'ดูรายชื่อ platform admin',
        'platform.admins.manage' => 'เชิญ/จัดการ platform admin',
        'tenant.team.view'       => 'ดูทีม tenant',
        'tenant.team.invite'     => 'เชิญสมาชิกทีม',
    ];
>>>>>>> 9ace1611a2f2dd4c1a217fa00924923e3fb1d479

    public array $matrix = [
        'superadmin' => ['platform.*', 'tenant.*'],
        'admin'      => ['platform.admins.view'],
        'owner'      => ['tenant.*'],
        'staff'      => ['tenant.team.view'],
    ];
}