<?php

declare(strict_types=1);

namespace Tests\Support\Models;

use App\Models\TenantModel;

// ใช้แทน TenantModel ตอนเทส เพื่ออ่าน tenants จาก DB group tests
class FakeTenantModel extends TenantModel
{
    protected $DBGroup       = 'tests';
    protected $useTimestamps = false;
}
