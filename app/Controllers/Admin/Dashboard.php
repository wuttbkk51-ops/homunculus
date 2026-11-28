<?php

declare(strict_types=1);

namespace App\Controllers\Admin;

use App\Controllers\BaseController;
use App\Models\BranchModel;
use App\Models\InviteModel;
use App\Models\TenantModel;
use App\Models\TenantUserModel;

class Dashboard extends BaseController
{
    public function index(): string
    {
        if (service('permissions')->can(auth()->user(), 'platform.admins.view')) {
            return view('dashboard/index', [
                'isPlatformAdmin' => true,
                'tenantCount'     => model(TenantModel::class)->countAllResults(),
                'adminInvites'    => model(InviteModel::class)->pending(null),
            ]);
        }

        $tenantId = service('tenantContext')->tenantId();

        return view('dashboard/index', [
            'isPlatformAdmin' => false,
            'tenant'          => model(TenantModel::class)->find($tenantId),
            'headquarters'    => model(BranchModel::class)->findHeadquarters($tenantId),
            'memberCount'     => model(TenantUserModel::class)->countActiveMembers($tenantId),
        ]);
    }
}
