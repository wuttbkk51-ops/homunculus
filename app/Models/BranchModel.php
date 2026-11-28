<?php

declare(strict_types=1);

namespace App\Models;

// tenant_id ต้องมาจาก service ไม่ใช่ input ผู้ใช้
class BranchModel extends TenantScopedModel
{
    protected $table         = 'branches';
    protected $useTimestamps = true;
    protected $allowedFields = ['tenant_id', 'code', 'name', 'is_hq'];
    protected array $casts  = ['tenant_id' => 'integer', 'is_hq' => 'boolean'];

    protected $validationRules = [
        // ไม่ validate tenant_id: TenantScopedModel เติมให้ตอน insert
        'code'      => 'required|max_length[50]',
        'name'      => 'required|max_length[150]',
    ];

    public function findHeadquarters(int $tenantId): ?array
    {
        return $this->forTenant($tenantId)->where('is_hq', 1)->first();
    }
}
