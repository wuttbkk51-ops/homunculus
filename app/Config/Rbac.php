<?php

declare(strict_types=1);

namespace Config;

use CodeIgniter\Config\BaseConfig;

// สิทธิ์ของแอปแยกจาก Shield AuthGroups — Shield ไม่ได้อ่าน config นี้
// DB (ตาราง roles) เป็นแหล่งความจริง; ที่นี่เป็นแค่ไกต์และค่าแนะนำตอนสร้าง role
class Rbac extends BaseConfig
{
    // ไกต์ key ที่ controller ใช้เท่านั้น — ไม่ใช่แหล่งให้สิทธิ์
    // รูปแบบ module.action.scope โดย module = ชื่อ controller
    public array $permissions = [
        'dashboard.view.all',
        'team.view.all',
        'team.invite.all',
        'admins.view.all',
        'admins.manage.all',
    ];

    // default template: tenant ใหม่ที่ยังไม่มี role จะถูกเขียนจากที่นี่ลงตาราง roles
    // แก้สิทธิ์ที่ตาราง roles ไม่ใช่ที่นี่ (มีผลกับ role ที่สร้างใหม่เท่านั้น)
    public array $matrix = [
        'superadmin' => ['*'],
        'admin'      => ['dashboard.view.all', 'admins.*'],
        'owner'      => ['dashboard.view.all', 'team.*'],
        'staff'      => ['dashboard.view.all', 'team.view.all'],
    ];
}
