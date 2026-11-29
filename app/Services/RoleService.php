<?php

declare(strict_types=1);

namespace App\Services;

use App\Models\RoleModel;
use Config\Rbac;

// template ใน Config\Rbac → roles ใน DB; ไม่ทับ role ที่แก้ไว้แล้ว
class RoleService
{
    public function ensureDefaults(): void
    {
        $roles = model(RoleModel::class);

        foreach (config(Rbac::class)->matrix as $name => $permissions) {
            if ($roles->where('name', $name)->first() !== null) {
                continue;
            }

            $roles->insert(['name' => $name, 'permissions' => $permissions]);
        }
    }
}
