<?php

declare(strict_types=1);

namespace App\Models;

use CodeIgniter\Model;

// tenant = รากของข้อมูลทั้งหมด; code/slug ต้องไม่ซ้ำข้าม tenant
class TenantModel extends Model
{
    protected $table         = 'tenants';
    protected $useTimestamps = true;
    protected $allowedFields = ['uuid', 'code', 'slug', 'name', 'tax_id', 'status', 'expire_date'];

    protected $validationRules = [
        'code'        => 'required|max_length[50]',
        'slug'        => 'required|max_length[60]',
        'name'        => 'required|max_length[150]',
        'expire_date' => 'permit_empty|valid_date',
    ];
}
