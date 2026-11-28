<?php

declare(strict_types=1);

namespace App\Models;

// สะพานระหว่าง Shield user กับ tenant; 1 user ซ้ำใน tenant เดียวไม่ได้ (unique tenant_id+user_id)
class TenantUserModel extends TenantScopedModel
{
    protected $table         = 'tenant_users';
    protected $useTimestamps = true;
    protected $allowedFields = ['tenant_id', 'user_id', 'person_id', 'active'];
    protected array $casts  = ['tenant_id' => 'integer', 'user_id' => 'integer', 'person_id' => 'integer', 'active' => 'boolean'];

    protected $validationRules = [
        // ไม่ validate tenant_id: TenantScopedModel เติมให้ตอน insert
        'user_id'   => 'required|is_natural_no_zero',
        'person_id' => 'permit_empty|is_natural_no_zero',
    ];
}
