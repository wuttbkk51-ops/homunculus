<?php

namespace Config;

use App\Services\InviteService;
use App\Services\PermissionService;
use App\Services\RoleService;
use App\Services\TenantContext;
use App\Services\TenantProvisioningService;
use App\Services\TenantSessionService;
use CodeIgniter\Config\BaseService;

/**
 * Services Configuration file.
 *
 * Services are simply other classes/libraries that the system uses
 * to do its job. This is used by CodeIgniter to allow the core of the
 * framework to be swapped out easily without affecting the usage within
 * the rest of your application.
 *
 * This file holds any application-specific services, or service overrides
 * that you might need. An example has been included with the general
 * method format you should use for your service methods. For more examples,
 * see the core Services file at system/Config/Services.php.
 */
class Services extends BaseService
{
    // shared: cache tenant id ที่ resolve แล้วตลอด request
    public static function tenantContext(bool $getShared = true): TenantContext
    {
        return $getShared
            ? static::getSharedInstance('tenantContext')
            : new TenantContext();
    }

    public static function tenantProvisioning(bool $getShared = true): TenantProvisioningService
    {
        return $getShared
            ? static::getSharedInstance('tenantProvisioning')
            : new TenantProvisioningService();
    }

    public static function tenantSession(bool $getShared = true): TenantSessionService
    {
        return $getShared
            ? static::getSharedInstance('tenantSession')
            : new TenantSessionService();
    }

    public static function invites(bool $getShared = true): InviteService
    {
        return $getShared
            ? static::getSharedInstance('invites')
            : new InviteService();
    }

    public static function permissions(bool $getShared = true): PermissionService
    {
        return $getShared
            ? static::getSharedInstance('permissions')
            : new PermissionService();
    }

    public static function roles(bool $getShared = true): RoleService
    {
        return $getShared
            ? static::getSharedInstance('roles')
            : new RoleService();
    }
}
