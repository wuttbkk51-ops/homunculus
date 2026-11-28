<?php

declare(strict_types=1);

use App\Services\PermissionService;
use CodeIgniter\Test\CIUnitTestCase;

/**
 * @internal
 */
final class PermissionServiceTest extends CIUnitTestCase
{
    public function testExactPermission(): void
    {
        $this->assertTrue(PermissionService::matches('tenant.team.view', ['tenant.team.view']));
        $this->assertFalse(PermissionService::matches('tenant.team.invite', ['tenant.team.view']));
    }

    public function testModuleWildcardCoversDeeperPermissions(): void
    {
        $this->assertTrue(PermissionService::matches('tenant.team.invite', ['tenant.*']));
        $this->assertFalse(PermissionService::matches('platform.admins.manage', ['tenant.*']));
    }

    public function testBareWildcardGrantsEverything(): void
    {
        $this->assertTrue(PermissionService::matches('platform.admins.manage', ['*']));
    }

    public function testMatchingIsCaseInsensitive(): void
    {
        $this->assertTrue(PermissionService::matches('Tenant.Team.View', ['tenant.team.view']));
    }
}
