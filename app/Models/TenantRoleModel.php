<?php

declare(strict_types=1);

namespace App\Models;

// tenant_id = null คือ role กลางของ platform (forTenant จะไม่เห็น role กลาง); ชื่อ role ห้ามซ้ำใน tenant เดียวกัน
class TenantRoleModel extends TenantScopedModel
{
    protected $table         = 'tenant_roles';
    protected $useTimestamps = true;
    protected $allowedFields = ['tenant_id', 'name', 'permissions'];
    protected array $casts  = ['tenant_id' => 'integer', 'permissions' => '?json'];

    protected $validationRules = [
        'name' => 'required|max_length[50]',
    ];
}
