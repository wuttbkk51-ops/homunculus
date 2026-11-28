<?php

declare(strict_types=1);

namespace App\Models;

use CodeIgniter\Model;

// role ไม่ผูก tenant: ใช้ permission module.action.scope เป็นตัวกำหนดขอบเขตแทน
class RoleModel extends Model
{
    protected $table         = 'roles';
    protected $useTimestamps = true;
    protected $allowedFields = ['name', 'permissions'];
    protected array $casts   = ['permissions' => '?json'];

    protected $validationRules = [
        'name' => 'required|max_length[50]|is_unique[roles.name,id,{id}]',
    ];

    // รวม permission ของทุก role ที่ user ถืออยู่ (ไม่ซ้ำ)
    public function permissionsFor(array $roleNames): array
    {
        if ($roleNames === []) {
            return [];
        }

        $permissions = [];

        foreach ($this->whereIn('name', $roleNames)->findAll() as $role) {
            foreach ((array) ($role['permissions'] ?? []) as $permission) {
                $permissions[] = (string) $permission;
            }
        }

        return array_values(array_unique($permissions));
    }
}
