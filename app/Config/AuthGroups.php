<?php

declare(strict_types=1);

namespace Config;

use CodeIgniter\Shield\Config\AuthGroups as ShieldAuthGroups;

// group = role (ใช้ assign ให้ user); permission ของแต่ละ role เก็บในตาราง roles
// การสังกัด tenant อยู่ที่ตาราง tenant_users ไม่ใช่ group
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

    // ไกต์ key และ template อยู่ใน Config\Rbac — ที่นี่ทิ้งว่างเพื่อไม่ให้ Shield ไปให้สิทธิ์จาก config
    public array $permissions = [];

    public array $matrix = [];
}
