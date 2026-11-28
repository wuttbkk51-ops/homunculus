<?php

declare(strict_types=1);

namespace Tests\Support\Models;

use App\Models\TenantUserModel;

// ใช้แทน TenantUserModel ตอนเทส เพื่ออ่าน tenant_users จาก DB group tests
class FakeTenantUserModel extends TenantUserModel
{
    protected $DBGroup       = 'tests';
    protected $useTimestamps = false;
}
