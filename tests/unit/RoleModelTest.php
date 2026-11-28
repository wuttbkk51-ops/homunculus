<?php

declare(strict_types=1);

use App\Models\RoleModel;
use CodeIgniter\Config\Factories;
use CodeIgniter\Test\CIUnitTestCase;
use Config\Database;
use Tests\Support\Models\FakeRoleModel;

/**
 * @internal
 */
final class RoleModelTest extends CIUnitTestCase
{
    private FakeRoleModel $model;

    protected function setUp(): void
    {
        parent::setUp();

        $db = Database::connect('tests');
        $db->query('DROP TABLE IF EXISTS db_roles');
        $db->query('CREATE TABLE db_roles (id INTEGER PRIMARY KEY AUTOINCREMENT, name TEXT NOT NULL UNIQUE, permissions TEXT, created_at TEXT, updated_at TEXT)');

        Factories::injectMock('models', RoleModel::class, new FakeRoleModel());

        $this->model = new FakeRoleModel();
    }

    protected function tearDown(): void
    {
        Database::connect('tests')->query('DROP TABLE IF EXISTS db_roles');
        Factories::reset('models');

        parent::tearDown();
    }

    public function testPermissionsForMergesRoles(): void
    {
        $this->model->insert(['name' => 'owner', 'permissions' => ['tenant.*']]);
        $this->model->insert(['name' => 'admin', 'permissions' => ['platform.admins.view', 'tenant.*']]);

        $permissions = $this->model->permissionsFor(['owner', 'admin']);
        sort($permissions);

        $this->assertSame(['platform.admins.view', 'tenant.*'], $permissions);
    }

    public function testUnknownRoleHasNoPermissions(): void
    {
        $this->assertSame([], $this->model->permissionsFor(['ghost']));
        $this->assertSame([], $this->model->permissionsFor([]));
    }
}
