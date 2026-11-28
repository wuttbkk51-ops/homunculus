<?php

declare(strict_types=1);

namespace App\Models;

use CodeIgniter\Model;

// branch_id = null คือสิทธิ์ระดับ tenant; grant/deny ใน extra_permissions ใช้ทับสิทธิ์จาก role
class UserPermissionModel extends Model
{
    protected $table         = 'user_permissions';
    protected $useTimestamps = true;
    protected $allowedFields = ['tenant_id', 'user_id', 'branch_id', 'role', 'extra_permissions'];
    protected array $casts  = ['tenant_id' => 'integer', 'user_id' => 'integer', 'branch_id' => 'integer', 'extra_permissions' => 'json'];

    protected $validationRules = [
        'tenant_id' => 'required|is_natural_no_zero',
        'user_id'   => 'required|is_natural_no_zero',
        'role'      => 'required|max_length[50]',
    ];
}
