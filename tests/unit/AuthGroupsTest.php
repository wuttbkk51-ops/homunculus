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

    public function testPlatformAndTenantGroups(): void
    {
        $this->assertSame(['admin', 'owner', 'staff'], array_keys($this->config->groups));
        $this->assertSame('owner', $this->config->defaultGroup);
    }

    // matrix ที่อ้าง group ที่ไม่มีอยู่จะพังตอน addGroup
    public function testMatrixOnlyReferencesKnownGroups(): void
    {
        $unknown = array_diff(array_keys($this->config->matrix), array_keys($this->config->groups));

        $this->assertSame([], array_values($unknown));
    }

    // invited admin ต้องไม่ได้รับสิทธิ์เชิญ admin
    public function testOnlySuperadminCanManageAdmins(): void
    {
        $this->assertSame(['admin.access'], $this->config->matrix['admin']);
        $this->assertArrayHasKey('users.manage-admins', $this->config->permissions);
    }

    public function testTenantRolesComeFromOwnerAndStaff(): void
    {
        $this->assertSame(['tenant.*'], $this->config->matrix['owner']);
        $this->assertSame(['tenant.team.view'], $this->config->matrix['staff']);
    }
}
