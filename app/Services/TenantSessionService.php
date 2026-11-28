<?php

declare(strict_types=1);

namespace App\Services;

use App\Models\TenantModel;
use App\Models\TenantUserModel;

// เวอร์ชันนี้ 1 user มี tenant เดียว: login แล้วเลือก tenant ให้อัตโนมัติ
class TenantSessionService
{
    public function enterIfMember(int $userId): void
    {
        $membership = model(TenantUserModel::class)->findMembershipByUser($userId);

        if ($membership === null) {
            return;
        }

        $tenant = model(TenantModel::class)->find((int) $membership['tenant_id']);

        if ($tenant !== null) {
            session()->set('tenant_uuid', $tenant['uuid']);
        }
    }
}
