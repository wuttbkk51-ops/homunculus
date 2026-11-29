<?php

declare(strict_types=1);

use App\Models\BranchModel;
use App\Models\PersonModel;
use App\Models\RoleModel;
use App\Models\TenantModel;
use App\Models\TenantUserModel;
use App\Services\TenantProvisioningService;
use CodeIgniter\Config\Factories;
use CodeIgniter\Test\CIUnitTestCase;
use Config\Database;
use Tests\Support\Models\FakeBranchModel;
use Tests\Support\Models\FakePersonModel;
use Tests\Support\Models\FakeRoleModel;
use Tests\Support\Models\FakeTenantModel;
use Tests\Support\Models\FakeTenantUserModel;

/**
 * @internal
 */
final class TenantProvisioningServiceTest extends CIUnitTestCase
{
    private TenantProvisioningService $service;

    protected function setUp(): void
    {
        parent::setUp();

        $db = Database::connect('tests');
        $db->query('DROP TABLE IF EXISTS db_tenants');
        $db->query('DROP TABLE IF EXISTS db_branches');
        $db->query('DROP TABLE IF EXISTS db_people');
        $db->query('DROP TABLE IF EXISTS db_tenant_users');
        $db->query('DROP TABLE IF EXISTS db_roles');

        $db->query('CREATE TABLE db_tenants (id INTEGER PRIMARY KEY AUTOINCREMENT, uuid TEXT NOT NULL, code TEXT NOT NULL, slug TEXT NOT NULL, name TEXT NOT NULL, status TEXT DEFAULT "active")');
        $db->query('CREATE TABLE db_branches (id INTEGER PRIMARY KEY AUTOINCREMENT, tenant_id INTEGER NOT NULL, code TEXT NOT NULL, name TEXT NOT NULL, is_hq INTEGER DEFAULT 0)');
        $db->query('CREATE TABLE db_people (id INTEGER PRIMARY KEY AUTOINCREMENT, tenant_id INTEGER NOT NULL, first_name TEXT NOT NULL, last_name TEXT NOT NULL, phone TEXT, email TEXT, avatar TEXT, address_id INTEGER)');
        $db->query('CREATE TABLE db_tenant_users (id INTEGER PRIMARY KEY AUTOINCREMENT, tenant_id INTEGER NOT NULL, user_id INTEGER NOT NULL, person_id INTEGER, active INTEGER DEFAULT 1)');
        $db->query('CREATE TABLE db_roles (id INTEGER PRIMARY KEY AUTOINCREMENT, name TEXT NOT NULL UNIQUE, permissions TEXT, created_at TEXT, updated_at TEXT)');

        Factories::injectMock('models', RoleModel::class, new FakeRoleModel());
        Factories::injectMock('models', TenantModel::class, new FakeTenantModel());
        Factories::injectMock('models', BranchModel::class, new FakeBranchModel());
        Factories::injectMock('models', PersonModel::class, new FakePersonModel());
        Factories::injectMock('models', TenantUserModel::class, new FakeTenantUserModel());

        $this->service = new TenantProvisioningService();
    }

    protected function tearDown(): void
    {
        $db = Database::connect('tests');
        $db->query('DROP TABLE IF EXISTS db_tenant_users');
        $db->query('DROP TABLE IF EXISTS db_people');
        $db->query('DROP TABLE IF EXISTS db_branches');
        $db->query('DROP TABLE IF EXISTS db_tenants');
        $db->query('DROP TABLE IF EXISTS db_roles');

        Factories::reset('models');

        parent::tearDown();
    }

    public function testProvisionOwnerCreatesTenantBranchAndMembership(): void
    {
        $tenantId = $this->service->provisionOwner(5, 'บริษัท ตัวอย่าง จำกัด', 'สมชาย ใจดี');

        $tenant = Database::connect('tests')->table('tenants')->where('id', $tenantId)->get()->getRowArray();
        $this->assertSame('บริษัท ตัวอย่าง จำกัด', $tenant['name']);
        $this->assertSame('active', $tenant['status']);
        $this->assertNotSame('', $tenant['uuid']);

        $branch = Database::connect('tests')->table('branches')->where('tenant_id', $tenantId)->get()->getRowArray();
        $this->assertSame(1, (int) $branch['is_hq']);
        $this->assertSame('HQ', $branch['code']);

        $membership = Database::connect('tests')->table('tenant_users')->where('tenant_id', $tenantId)->get()->getRowArray();
        $this->assertSame(5, (int) $membership['user_id']);
        $this->assertNotNull($membership['person_id']);
        $this->assertSame(1, (int) $membership['active']);
    }

    public function testProvisionOwnerIsIdempotentForSameUser(): void
    {
        $first  = $this->service->provisionOwner(5, 'บริษัท ตัวอย่าง จำกัด');
        $second = $this->service->provisionOwner(5, 'บริษัท อื่น จำกัด');

        $this->assertSame($first, $second);
        $this->assertSame(1, Database::connect('tests')->table('tenants')->countAllResults());
    }

    public function testDuplicateSlugGetsSuffix(): void
    {
        $first  = $this->service->provisionOwner(5, 'Demo Co');
        $second = $this->service->provisionOwner(6, 'Demo Co');

        $firstRow  = Database::connect('tests')->table('tenants')->where('id', $first)->get()->getRowArray();
        $secondRow = Database::connect('tests')->table('tenants')->where('id', $second)->get()->getRowArray();

        $this->assertSame('demo-co', $firstRow['slug']);
        $this->assertSame('demo-co-2', $secondRow['slug']);
    }

    public function testAddMemberIsIdempotent(): void
    {
        $tenantId = $this->service->provisionOwner(5, 'Demo Co');

        $this->service->addMember($tenantId, 9, 'สมหญิง ตั้งใจ');
        $this->service->addMember($tenantId, 9, 'สมหญิง ตั้งใจ');

        $this->assertSame(1, Database::connect('tests')->table('tenant_users')->where('user_id', 9)->countAllResults());
        // owner ไม่ได้ส่งชื่อมา จึงมีเฉพาะ people ของ staff
        $this->assertSame(1, (int) Database::connect('tests')->table('people')->countAllResults());
    }
}
