<?php

declare(strict_types=1);

use App\Models\TenantModel;
use App\Models\TenantUserModel;
use App\Services\TenantSessionService;
use CodeIgniter\Config\Factories;
use CodeIgniter\Test\CIUnitTestCase;
use Config\Database;
use Tests\Support\Models\FakeTenantModel;
use Tests\Support\Models\FakeTenantUserModel;

/**
 * @internal
 */
final class TenantSessionServiceTest extends CIUnitTestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        $db = Database::connect('tests');
        $db->query('DROP TABLE IF EXISTS db_tenants');
        $db->query('DROP TABLE IF EXISTS db_tenant_users');
        $db->query('CREATE TABLE db_tenants (id INTEGER PRIMARY KEY AUTOINCREMENT, uuid TEXT NOT NULL, code TEXT NOT NULL, slug TEXT NOT NULL, name TEXT NOT NULL, status TEXT DEFAULT "active")');
        $db->query('CREATE TABLE db_tenant_users (id INTEGER PRIMARY KEY AUTOINCREMENT, tenant_id INTEGER NOT NULL, user_id INTEGER NOT NULL, person_id INTEGER, active INTEGER DEFAULT 1)');

        $db->table('tenants')->insert(['id' => 4, 'uuid' => 'aaaabbbb-cccc-4ddd-8eee-ffff00001111', 'code' => 'demo', 'slug' => 'demo', 'name' => 'Demo']);
        $db->table('tenant_users')->insert(['tenant_id' => 4, 'user_id' => 5, 'active' => 1]);

        Factories::injectMock('models', TenantModel::class, new FakeTenantModel());
        Factories::injectMock('models', TenantUserModel::class, new FakeTenantUserModel());

        session()->remove('tenant_uuid');
    }

    protected function tearDown(): void
    {
        $db = Database::connect('tests');
        $db->query('DROP TABLE IF EXISTS db_tenant_users');
        $db->query('DROP TABLE IF EXISTS db_tenants');

        Factories::reset('models');
        session()->remove('tenant_uuid');

        parent::tearDown();
    }

    public function testEnterTenantForMember(): void
    {
        (new TenantSessionService())->enterIfMember(5);

        $this->assertSame('aaaabbbb-cccc-4ddd-8eee-ffff00001111', session('tenant_uuid'));
    }

    public function testUserWithoutMembershipStaysWithoutTenant(): void
    {
        (new TenantSessionService())->enterIfMember(99);

        $this->assertNull(session('tenant_uuid'));
    }
}
