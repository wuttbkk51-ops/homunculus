<?php

declare(strict_types=1);

namespace App\Models;

// สะพานระหว่าง Shield user กับ tenant; 1 user ซ้ำใน tenant เดียวไม่ได้ (unique tenant_id+user_id)
class TenantUserModel extends TenantScopedModel
{
    protected $table         = 'tenant_users';
    protected $useTimestamps = true;
    protected $allowedFields = ['tenant_id', 'user_id', 'person_id', 'active'];
    // person_id เป็น nullable ต้องมี ? ไม่งั้น cast null จะ throw
    protected array $casts  = ['tenant_id' => 'integer', 'user_id' => 'integer', 'person_id' => '?integer', 'active' => 'boolean'];

    protected $validationRules = [
        // ไม่ validate tenant_id: TenantScopedModel เติมให้ตอน insert
        'user_id'   => 'required|is_natural_no_zero',
        'person_id' => 'permit_empty|is_natural_no_zero',
    ];

    // TenantFilter ใช้ตรวจว่า user เป็นสมาชิกที่ยัง active ของ tenant นี้
    public function isActiveMember(int $userId, int $tenantId): bool
    {
        $membership = $this->findMembership($tenantId, $userId);

        return $membership !== null && (bool) $membership['active'];
    }

    public function findMembership(int $tenantId, int $userId): ?array
    {
        return $this->withoutTenantScope()
            ->where('tenant_id', $tenantId)
            ->where('user_id', $userId)
            ->first();
    }

    // เจ้าของ tenant ต้องมี membership อยู่แล้วเท่านั้นจึงนับ
    public function findMembershipByUser(int $userId): ?array
    {
        return $this->withoutTenantScope()->where('user_id', $userId)->first();
    }

    public function membersOfTenant(int $tenantId): array
    {
        return $this->withoutTenantScope()
            ->where('tenant_id', $tenantId)
            ->orderBy('id', 'ASC')
            ->findAll();
    }

    public function countActiveMembers(int $tenantId): int
    {
        return $this->withoutTenantScope()
            ->where('tenant_id', $tenantId)
            ->where('active', 1)
            ->countAllResults();
    }
}
