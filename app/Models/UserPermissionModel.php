<?php

declare(strict_types=1);

namespace App\Models;

// branch_id = null คือสิทธิ์ระดับ tenant; grant/deny ใน extra_permissions ใช้ทับสิทธิ์จาก role
class UserPermissionModel extends TenantScopedModel
{
    protected $table         = 'user_permissions';
    protected $useTimestamps = true;
    protected $allowedFields = ['tenant_id', 'user_id', 'branch_id', 'role', 'extra_permissions'];
    protected array $casts  = ['tenant_id' => 'integer', 'user_id' => 'integer', 'branch_id' => '?integer', 'extra_permissions' => '?json'];

    protected $validationRules = [
        // ไม่ validate tenant_id: TenantScopedModel เติมให้ตอน insert
        'user_id'   => 'required|is_natural_no_zero',
        'role'      => 'required|max_length[50]',
    ];
}
