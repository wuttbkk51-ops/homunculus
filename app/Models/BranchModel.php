<?php

declare(strict_types=1);

namespace App\Models;

use CodeIgniter\Model;

// tenant_id ต้องมาจาก service ไม่ใช่ input ผู้ใช้
class BranchModel extends Model
{
    protected $table         = 'branches';
    protected $useTimestamps = true;
    protected $allowedFields = ['tenant_id', 'code', 'name', 'is_hq'];
    protected array $casts  = ['tenant_id' => 'integer', 'is_hq' => 'boolean'];

    protected $validationRules = [
        'tenant_id' => 'required|is_natural_no_zero',
        'code'      => 'required|max_length[50]',
        'name'      => 'required|max_length[150]',
    ];
}
