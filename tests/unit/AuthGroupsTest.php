<?php

declare(strict_types=1);

use CodeIgniter\Test\CIUnitTestCase;
use Config\AuthGroups;

/**
 * @internal
 */
final class AuthGroupsTest extends CIUnitTestCase
{
    private AuthGroups $config;

    protected function setUp(): void
    {
        parent::setUp();

        $this->config = config(AuthGroups::class);
    }

    public function testRoleCatalog(): void
    {
        $this->assertSame(['superadmin', 'admin', 'owner', 'staff'], array_keys($this->config->groups));
        $this->assertSame('owner', $this->config->defaultGroup);
    }

    // permission ของ role อยู่ในตาราง roles ไม่ใช่ config
    public function testPermissionMatrixIsEmpty(): void
    {
        $this->assertSame([], $this->config->matrix);
        $this->assertSame([], $this->config->permissions);
    }
}
