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
        $this->assertTrue(PermissionService::matches('team.invite.all', ['team.invite.all']));
        $this->assertFalse(PermissionService::matches('team.invite.all', ['team.view.all']));
    }

    public function testModuleWildcardCoversActionAndScope(): void
    {
        // AppFilter เช็ค module.* — grant แบบ action.scope ต้องผ่าน
        $this->assertTrue(PermissionService::matches('users.create.all', ['users.*']));
        $this->assertFalse(PermissionService::matches('admins.manage.all', ['users.*']));
    }

    public function testBareWildcardGrantsEverything(): void
    {
        $this->assertTrue(PermissionService::matches('admins.manage.all', ['*']));
    }

    public function testMatchingIsCaseInsensitive(): void
    {
        $this->assertTrue(PermissionService::matches('Team.View.All', ['team.view.all']));
    }
}
