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

<<<<<<< HEAD
    // ไกต์/template ของแอปอยู่ใน Config\Rbac — Shield ต้องไม่ได้สิทธิ์จาก AuthGroups
    public function testPermissionConfigIsEmpty(): void
=======
    public function testPermissionCatalogIsNotEmpty(): void
>>>>>>> 9ace1611a2f2dd4c1a217fa00924923e3fb1d479
    {
        $this->assertNotEmpty($this->config->permissions);
        $this->assertNotEmpty($this->config->matrix);
    }
}