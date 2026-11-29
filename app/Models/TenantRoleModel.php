<?php

declare(strict_types=1);

namespace App\Models;

// tenant_id = null คือ role กลางของ platform (forTenant จะไม่เห็น role กลาง); ชื่อ role ห้ามซ้ำใน tenant เดียวกัน
class TenantRoleModel extends TenantScopedModel
{
    protected $table         = 'tenant_roles';
    protected $useTimestamps = true;
    protected $allowedFields = ['tenant_id', 'name', 'permissions'];
    protected array $casts  = ['tenant_id' => '?integer', 'permissions' => '?json'];

    protected $validationRules = [
        'name' => 'required|max_length[50]',
    ];

    // หา role ตามชื่อใน tenant นี้ (หรือ platform ถ้า tenantId = null)
    public function findByName(?int $tenantId, string $name): ?array
    {
        $builder = $this->withoutTenantScope()->where('name', $name);

        if ($tenantId === null) {
            $builder->where('tenant_id', null);
        } else {
            $builder->where('tenant_id', $tenantId);
        }

        return $builder->first();
    }

    // seed role เริ่มต้นจาก AuthGroups::$matrix (ใช้เฉพาะตอน seed)
    public function seedDefaults(?int $tenantId = null): void
    {
        $matrix   = config('AuthGroups')->matrix ?? [];
        $defaults = $tenantId === null
            ? ['superadmin', 'admin']
            : ['owner', 'staff'];

        $builder = $this->db->table($this->table);

        foreach ($defaults as $name) {
            $exists = $builder->where('name', $name)
                ->where('tenant_id', $tenantId)
                ->get()
                ->getRowArray();

            if ($exists !== null) {
                continue;
            }

            $permissions = $matrix[$name] ?? [];

            $builder->insert([
                'tenant_id'   => $tenantId,
                'name'        => $name,
                'permissions' => json_encode(array_values($permissions)),
                'created_at'  => date('Y-m-d H:i:s'),
                'updated_at'  => date('Y-m-d H:i:s'),
            ]);
        }
    }
}