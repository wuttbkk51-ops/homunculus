<?php

declare(strict_types=1);

namespace App\Services;

use App\Models\TenantRoleModel;
use App\Models\UserPermissionModel;
use CodeIgniter\Shield\Authorization\PermissionMatcher;
use CodeIgniter\Shield\Entities\User;

// สิทธิ์มาจาก DB: tenant_roles + user_permissions, validate key ตาม AuthGroups catalog
// cache ชุด grant/deny ต่อ user+tenant ใน memory + session เพื่อลด query ซ้ำ
class PermissionService
{
    /** @var array<string, array{grants:array,denied:array}> */
    private array $sets = [];

    public function can(?User $user, string $permission, ?int $tenantId = null): bool
    {
        return $this->hasPermission($user, $permission, $tenantId);
    }

    public function hasPermission(?User $user, string $permission, ?int $tenantId = null): bool
    {
        if ($user === null) {
            return false;
        }

        // 1. validate key ตาม catalog
        $catalog = array_keys(config('AuthGroups')->permissions ?? []);
        if ($catalog !== [] && ! in_array($permission, $catalog, true)) {
            log_message('warning', 'Permission key ไม่อยู่ใน catalog: ' . $permission);

            return false;
        }

        // 2. platform superadmin → true
        if (in_array('superadmin', (array) $user->getGroups(), true)) {
            return true;
        }

        // resolve tenant
        if ($tenantId === null) {
            try {
                $tenantId = service('tenantContext')->tenantId();
            } catch (\Throwable) {
                $tenantId = null;
            }
        }

        $set = $this->loadSet($user, $tenantId);

        // denied override → false
        if ($set['denied'] !== [] && self::matches($permission, $set['denied'])) {
            return false;
        }
        // grant → true
        if ($set['grants'] !== [] && self::matches($permission, $set['grants'])) {
            return true;
        }

        return false;
    }

    // ตั้งสิทธิ์ใหม่ (แทนที่ grant/deny ทั้งชุด) + ล้าง cache
    // $data = ['role' => 'owner', 'grant' => [...], 'deny' => [...]] (หรือ extra_permissions ตรง ๆ)
    // tenant_id auto-inject จาก TenantContext (ป้องกันส่งผิด)
    public function setPermission(int $userId, ?int $branchId = null, array $data = []): void
    {
        $tenantId = null;
        try {
            $tenantId = service('tenantContext')->tenantId();
        } catch (\Throwable) {
            $tenantId = null;
        }

        if ($tenantId === null) {
            throw new \RuntimeException('ต้องอยู่ใน tenant context สำหรับ updatePermission');
        }

        $model = model(UserPermissionModel::class)->withoutTenantScope();
        $existing = $model->where('tenant_id', $tenantId)
            ->where('user_id', $userId)
            ->where('branch_id', $branchId)
            ->first();

        $grants = $data['grant'] ?? ($data['extra_permissions']['grant'] ?? []);
        $denied = $data['deny'] ?? ($data['extra_permissions']['deny'] ?? []);

        $extra = [];
        if ($grants !== []) {
            $extra['grant'] = array_values($grants);
        }
        if ($denied !== []) {
            $extra['deny'] = array_values($denied);
        }

        $row = [
            'tenant_id'         => $tenantId,
            'user_id'           => $userId,
            'branch_id'         => $branchId,
            'role'              => (string) ($data['role'] ?? ($existing['role'] ?? 'staff')),
            'extra_permissions' => $extra === [] ? null : $extra,
        ];

        if (is_array($existing)) {
            $model->update((int) $existing['id'], $row);
        } else {
            $model->insert($row);
        }

        $this->flush($userId, $tenantId);
    }

    // เพิ่ม/แก้ไขสิทธิ์ทีละรายการ (upsert ลงของเก่า โดยไม่ทับ list เดิม)
    // $data = ['role' => 'staff', 'grant' => ['tenant.team.invite'], 'deny' => ['tenant.team.view']]
    public function updatePermission(int $userId, ?int $branchId = null, array $data = []): void
    {
        $tenantId = null;
        try {
            $tenantId = service('tenantContext')->tenantId();
        } catch (\Throwable) {
            $tenantId = null;
        }

        if ($tenantId === null) {
            throw new \RuntimeException('ต้องอยู่ใน tenant context สำหรับ updatePermission');
        }

        $model = model(UserPermissionModel::class)->withoutTenantScope();
        $existing = $model->where('tenant_id', $tenantId)
            ->where('user_id', $userId)
            ->where('branch_id', $branchId)
            ->first();

        $oldExtra = is_array($existing) ? ($existing['extra_permissions'] ?? []) : [];
        $oldGrants = [];
        $oldDenied = [];
        if (is_array($oldExtra)) {
            if (isset($oldExtra['grant']) || isset($oldExtra['deny'])) {
                $oldGrants = array_values((array) ($oldExtra['grant'] ?? []));
                $oldDenied = array_values((array) ($oldExtra['deny'] ?? []));
            } else {
                $oldGrants = array_values($oldExtra);
            }
        }

        $newGrants = $data['grant'] ?? ($data['extra_permissions']['grant'] ?? []);
        $newDenied = $data['deny'] ?? ($data['extra_permissions']['deny'] ?? []);

        $grants = array_values(array_unique(array_merge($oldGrants, (array) $newGrants)));
        $denied = array_values(array_unique(array_merge($oldDenied, (array) $newDenied)));

        $extra = [];
        if ($grants !== []) {
            $extra['grant'] = $grants;
        }
        if ($denied !== []) {
            $extra['deny'] = $denied;
        }

        $row = [
            'tenant_id'         => $tenantId,
            'user_id'           => $userId,
            'branch_id'         => $branchId,
            'role'              => (string) ($data['role'] ?? ($existing['role'] ?? 'staff')),
            'extra_permissions' => $extra === [] ? null : $extra,
        ];

        if (is_array($existing)) {
            $model->update((int) $existing['id'], $row);
        } else {
            $model->insert($row);
        }

        $this->flush($userId, $tenantId);
    }

    // โหลดชุด permission ลง cache ล่วงหน้า (เรียกตอน login)
    public function preloadPermissions(\CodeIgniter\Shield\Entities\User $user, ?int $tenantId = null): void
    {
        if ($tenantId === null) {
            try {
                $tenantId = service('tenantContext')->tenantId();
            } catch (\Throwable) {
                // superadmin ไม่มี tenant — ข้าม preload
                return;
            }
        }

        $this->loadSet($user, $tenantId);
    }

    // ล้าง cache ของ user (internal only)
    private function flush(?int $userId = null, ?int $tenantId = null): void
    {
        if ($userId === null) {
            $this->sets = [];

            return;
        }

        $tid = $tenantId ?? 0;
        unset($this->sets[$userId . ':' . $tid]);

        try {
            session()->remove('perm_set_' . $userId . '_' . $tid);
        } catch (\Throwable) {
            // ไม่มี session (CLI/test) — ข้าม
        }
    }

    /** @return array{grants:array,denied:array} */
    private function loadSet(User $user, ?int $tenantId): array
    {
        $uid = (int) $user->id;
        $tid = $tenantId ?? 0;
        $key = $uid . ':' . $tid;

        if (isset($this->sets[$key])) {
            return $this->sets[$key];
        }

        // ลอง session ก่อน
        $sessionKey = 'perm_set_' . $key;
        try {
            $cached = session($sessionKey);
            if (is_array($cached) && isset($cached['grants'], $cached['denied'])) {
                $this->sets[$key] = $cached;

                return $cached;
            }
        } catch (\Throwable) {
            // ไม่มี session — ข้าม
        }

        $grants = [];
        $denied = [];

        $userPermModel = model(UserPermissionModel::class)->withoutTenantScope();
        $query = $userPermModel->where('user_id', $uid);
        if ($tenantId === null) {
            $query->where('tenant_id', null);
        } else {
            $query->where('tenant_id', $tenantId);
        }
        $rows = $query->findAll();

        foreach ($rows as $row) {
            $extra = $row['extra_permissions'] ?? null;

            if (is_array($extra)) {
                if (isset($extra['grant']) || isset($extra['deny'])) {
                    foreach ((array) ($extra['grant'] ?? []) as $p) {
                        $grants[] = (string) $p;
                    }
                    foreach ((array) ($extra['deny'] ?? []) as $p) {
                        $denied[] = (string) $p;
                    }
                } else {
                    foreach ($extra as $p) {
                        $grants[] = (string) $p;
                    }
                }
            }

            if (isset($row['denied_permissions']) && is_array($row['denied_permissions'])) {
                foreach ($row['denied_permissions'] as $p) {
                    $denied[] = (string) $p;
                }
            }

            $roleName = (string) ($row['role'] ?? '');
            if ($roleName !== '') {
                $roleModel = model(TenantRoleModel::class)->withoutTenantScope();
                $roleQuery = $roleModel->where('name', $roleName);
                if ($tenantId === null) {
                    $roleQuery->where('tenant_id', null);
                } else {
                    $roleQuery->groupStart()
                        ->where('tenant_id', $tenantId)
                        ->orWhere('tenant_id', null)
                        ->groupEnd();
                }
                $role = $roleQuery->first();

                if (is_array($role)) {
                    $rolePerms = $role['permissions'] ?? [];
                    if (is_array($rolePerms)) {
                        if (isset($rolePerms['grant'])) {
                            foreach ((array) $rolePerms['grant'] as $p) {
                                $grants[] = (string) $p;
                            }
                        } else {
                            foreach ($rolePerms as $p) {
                                $grants[] = (string) $p;
                            }
                        }
                    }
                }
            }
        }

        $set = ['grants' => array_values(array_unique($grants)), 'denied' => array_values(array_unique($denied))];
        $this->sets[$key] = $set;

        try {
            session()->set($sessionKey, $set);
        } catch (\Throwable) {
            // ไม่มี session — ข้าม
        }

        return $set;
    }

    // '*' เดี่ยว = ทุกสิทธิ์; wildcard ท้ายเช่น tenant.* ครอบ permission ที่อยู่ใต้ prefix
    public static function matches(string $permission, array $grants): bool
    {
        $permission = strtolower($permission);
        $grants     = array_map(static fn ($grant): string => strtolower((string) $grant), $grants);

        return in_array('*', $grants, true) || PermissionMatcher::matches($permission, $grants);
    }
}