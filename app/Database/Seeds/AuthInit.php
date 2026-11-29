<?php

namespace App\Database\Seeds;

use CodeIgniter\Database\Seeder;
use Config\AuthGroups;

// seed platform roles (tenant_id = null) จาก matrix template — เขียนลง DB ตรง ไม่ผ่าน model
class AuthInit extends Seeder
{
    public function run(): void
    {
        $matrix = config(AuthGroups::class)->matrix ?? [];
        $names  = ['superadmin', 'admin'];
        $builder = $this->db->table('tenant_roles');

        foreach ($names as $name) {
            $exists = $builder->where('name', $name)->where('tenant_id', null)->get()->getRowArray();
            if ($exists !== null) {
                continue;
            }

            $builder->insert([
                'tenant_id'   => null,
                'name'        => $name,
                'permissions' => json_encode(array_values($matrix[$name] ?? [])),
                'created_at'  => date('Y-m-d H:i:s'),
                'updated_at'  => date('Y-m-d H:i:s'),
            ]);
        }

        echo "AuthInit: platform roles seeded\n";
    }
}