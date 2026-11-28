<?php

declare(strict_types=1);

use CodeIgniter\Test\CIUnitTestCase;
use Config\Database;
use Tests\Support\Models\FakeTenantUserModel;

/**
 * @internal
 */
final class TenantUserModelTest extends CIUnitTestCase
{
    private FakeTenantUserModel $model;

    protected function setUp(): void
    {
        parent::setUp();

        $db = Database::connect('tests');
        $db->query('DROP TABLE IF EXISTS db_tenant_users');
        $db->query('CREATE TABLE db_tenant_users (id INTEGER PRIMARY KEY AUTOINCREMENT, tenant_id INTEGER NOT NULL, user_id INTEGER NOT NULL, person_id INTEGER, active INTEGER NOT NULL DEFAULT 1)');

        $this->model = new FakeTenantUserModel();
        $this->model->withoutTenantScope()->insertBatch([
            ['tenant_id' => 7, 'user_id' => 1, 'person_id' => 1, 'active' => 1],
            ['tenant_id' => 7, 'user_id' => 2, 'person_id' => 2, 'active' => 0],
            ['tenant_id' => 8, 'user_id' => 1, 'person_id' => 3, 'active' => 1],
        ]);
    }

    protected function tearDown(): void
    {
        Database::connect('tests')->query('DROP TABLE IF EXISTS db_tenant_users');

        parent::tearDown();
    }

    public function testActiveMemberIsTrue(): void
    {
        $this->assertTrue($this->model->isActiveMember(1, 7));
        $this->assertTrue($this->model->isActiveMember(1, 8));
    }

    public function testInactiveMemberIsFalse(): void
    {
        $this->assertFalse($this->model->isActiveMember(2, 7));
    }

    public function testMemberOfOtherTenantIsFalse(): void
    {
        $this->assertFalse($this->model->isActiveMember(2, 8));
    }

    public function testUnknownUserIsFalse(): void
    {
        $this->assertFalse($this->model->isActiveMember(99, 7));
    }
}
