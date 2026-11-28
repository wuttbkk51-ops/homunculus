<?php

declare(strict_types=1);

namespace App\Services;

use App\Models\RoleModel;
use CodeIgniter\Shield\Authorization\PermissionMatcher;
use CodeIgniter\Shield\Entities\User;

// สิทธิ์มาจาก DB ทั้งหมด: Shield group = role, ตาราง roles = permission ของ role
class PermissionService
{
    public function can(?User $user, string $permission): bool
    {
        if ($user === null) {
            return false;
        }

        return self::matches($permission, model(RoleModel::class)->permissionsFor($user->getGroups()));
    }

    // '*' เดี่ยว = ทุกสิทธิ์; wildcard ท้ายเช่น tenant.* ครอบ permission ที่อยู่ใต้ prefix
    public static function matches(string $permission, array $grants): bool
    {
        $permission = strtolower($permission);
        $grants     = array_map(static fn ($grant): string => strtolower((string) $grant), $grants);

        return in_array('*', $grants, true) || PermissionMatcher::matches($permission, $grants);
    }
}
