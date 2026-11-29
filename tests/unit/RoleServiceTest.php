<?php

declare(strict_types=1);

use App\Models\RoleModel;
use App\Services\RoleService;
use CodeIgniter\Config\Factories;
use CodeIgniter\Test\CIUnitTestCase;
use Config\Database;
use Config\Rbac;
use Tests\Support\Models\FakeRoleModel;

/**
 * @internal
 */
final class RoleServiceTest extends CIUnitTestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        $db = Database::connect('tests');
        $db->query('DROP TABLE IF EXISTS db_roles');
        $db->query('CREATE TABLE db_roles (id INTEGER PRIMARY KEY AUTOINCREMENT, name TEXT NOT NULL UNIQUE, permissions TEXT, created_at TEXT, updated_at TEXT)');

        Factories::injectMock('models', RoleModel::class, new FakeRoleModel());
    }

    protected function tearDown(): void
    {
        Database::connect('tests')->query('DROP TABLE IF EXISTS db_roles');
        Factories::reset('models');

        parent::tearDown();
    }

    public function testEnsureDefaultsWritesMatrixOnce(): void
    {
        $service = new RoleService();
        $service->ensureDefaults();
        $service->ensureDefaults(); // ไม่ทับของเดิม

        $roles = Database::connect('tests')->table('db_roles')->get()->getResultArray();
        $names = array_map(static fn (array $role): string => $role['name'], $roles);

        $template = config(Rbac::class)->matrix;

        $this->assertSame(array_keys($template), $names);
        $this->assertSame($template['owner'], json_decode($roles[2]['permissions'], true));
    }
}
