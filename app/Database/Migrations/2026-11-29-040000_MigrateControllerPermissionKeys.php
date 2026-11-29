<?php

declare(strict_types=1);

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

// permission key ย้ายจากโดเมนเป็นชื่อ controller: module.action.scope
class MigrateControllerPermissionKeys extends Migration
{
    private const FORWARD = [
        'platform.*'             => ['admins.*', 'dashboard.view.all'],
        'tenant.*'               => ['team.*', 'dashboard.view.all'],
        'platform.admins.view'   => ['admins.view.all', 'dashboard.view.all'],
        'platform.admins.manage' => ['admins.manage.all'],
        'tenant.team.view'       => ['team.view.all', 'dashboard.view.all'],
        'tenant.team.invite'     => ['team.invite.all'],
    ];

    private const BACKWARD = [
        'admins.*'           => ['platform.*'],
        'team.*'             => ['tenant.*'],
        'admins.view.all'    => ['platform.admins.view'],
        'admins.manage.all'  => ['platform.admins.manage'],
        'team.view.all'      => ['tenant.team.view'],
        'team.invite.all'    => ['tenant.team.invite'],
    ];

    public function up(): void
    {
        $this->apply(self::FORWARD, [], true);
    }

    public function down(): void
    {
        $this->apply(self::BACKWARD, ['dashboard.view.all'], false);
    }

    private function apply(array $map, array $drop, bool $collapseSuperadmin): void
    {
        foreach ($this->db->table('roles')->get()->getResultArray() as $role) {
            $permissions = json_decode((string) ($role['permissions'] ?? '[]'), true);

            if (! is_array($permissions)) {
                continue;
            }

            // superadmin เดิมถือ platform.* + tenant.* → ใช้ '*' เพื่อครอบ module ใหม่
            if ($collapseSuperadmin
                && in_array('platform.*', $permissions, true)
                && in_array('tenant.*', $permissions, true)) {
                $permissions = ['*'];
            }

            $updated = [];

            foreach ($permissions as $permission) {
                $permission = (string) $permission;

                if (in_array($permission, $drop, true)) {
                    continue;
                }

                foreach ($map[$permission] ?? [$permission] as $new) {
                    if (! in_array($new, $updated, true)) {
                        $updated[] = $new;
                    }
                }
            }

            $this->db->table('roles')->where('id', $role['id'])
                ->update(['permissions' => json_encode($updated)]);
        }
    }
}
