<?php

declare(strict_types=1);

use App\Models\TenantModel;
use CodeIgniter\Config\Factories;
use CodeIgniter\HTTP\IncomingRequest;
use CodeIgniter\HTTP\URI;
use CodeIgniter\HTTP\UserAgent;
use CodeIgniter\Test\CIUnitTestCase;
use Config\App;
use Config\Database;
use Config\Services;
use Tests\Support\Models\FakeTenantModel;
use Tests\Support\Models\TenantScopeProbeModel;

/**
 * @internal
 */
final class TenantScopedModelTest extends CIUnitTestCase
{
    private const TENANT_UUID = 'aaaabbbb-cccc-4ddd-8eee-ffff00001111';

    private TenantScopeProbeModel $model;

    protected function setUp(): void
    {
        parent::setUp();

        $db = Database::connect('tests');
        $db->query('DROP TABLE IF EXISTS db_tenant_scope_probes');
        $db->query('CREATE TABLE db_tenant_scope_probes (id INTEGER PRIMARY KEY AUTOINCREMENT, tenant_id INTEGER NOT NULL, name TEXT)');
        $db->query('DROP TABLE IF EXISTS db_tenants');
        $db->query('CREATE TABLE db_tenants (id INTEGER PRIMARY KEY AUTOINCREMENT, uuid TEXT NOT NULL)');
        $db->query("INSERT INTO db_tenants (id, uuid) VALUES (11, '" . self::TENANT_UUID . "')");

        // TenantContext ตัดสินใจ tenant จาก uuid ใน DB group tests
        Factories::injectMock('models', TenantModel::class, new FakeTenantModel());

        Services::resetSingle('tenantContext');

        $this->model = new TenantScopeProbeModel();
    }

    protected function tearDown(): void
    {
        $db = Database::connect('tests');
        $db->query('DROP TABLE IF EXISTS db_tenant_scope_probes');
        $db->query('DROP TABLE IF EXISTS db_tenants');

        Factories::reset('models');
        service('superglobals')->unsetServer('HTTP_X_TENANT_UUID');
        Services::resetSingle('tenantContext');
        Services::resetSingle('request');

        parent::tearDown();
    }

    public function testNoTenantAnywhereThrows(): void
    {
        $this->expectException(LogicException::class);
        $this->model->findAll();
    }

    public function testTenantFromSession(): void
    {
        session()->set('tenant_uuid', self::TENANT_UUID);
        Services::resetSingle('tenantContext');

        $this->model->insert(['name' => 'a']);

        $row = Database::connect('tests')->table('tenant_scope_probes')->get()->getRowArray();
        $this->assertSame(11, (int) $row['tenant_id']);
    }

    public function testTenantFromApiHeader(): void
    {
        service('superglobals')->setServer('HTTP_X_TENANT_UUID', strtoupper(self::TENANT_UUID));

        // header ถูกอ่านตอนสร้าง request จึงต้องสร้างใหม่หลังตั้งค่า superglobals
        Services::injectMock('request', new IncomingRequest(
            config(App::class),
            new URI('http://localhost/'),
            'php://input',
            new UserAgent(),
        ));
        Services::resetSingle('tenantContext');

        $this->assertSame(11, service('tenantContext')->tenantId());
    }

    public function testInsertFillsTenantAndIgnoresCallerValue(): void
    {
        $this->model->forTenant(7)->insert(['tenant_id' => 99, 'name' => 'a']);

        $row = Database::connect('tests')->table('tenant_scope_probes')->get()->getRowArray();
        $this->assertSame(7, (int) $row['tenant_id']);
    }

    public function testInsertBatchFillsTenant(): void
    {
        $this->model->forTenant(7)->insertBatch([['name' => 'a'], ['name' => 'b']]);

        $this->assertSame(2, $this->model->forTenant(7)->countAllResults());
    }

    public function testQueriesSeeOnlyOwnTenant(): void
    {
        $this->model->forTenant(7)->insert(['name' => 'mine']);
        $this->model->forTenant(8)->insert(['name' => 'other']);

        $this->assertSame(1, $this->model->forTenant(7)->countAllResults());
        $this->assertCount(1, $this->model->forTenant(7)->findAll());
        $this->assertSame('mine', $this->model->forTenant(7)->first()['name']);
    }

    public function testUpdateAndDeleteCannotReachOtherTenant(): void
    {
        $otherId = $this->model->forTenant(8)->insert(['name' => 'other']);

        $this->model->forTenant(7)->update($otherId, ['name' => 'hacked']);
        $this->model->forTenant(7)->delete($otherId);

        $this->assertSame('other', $this->model->forTenant(8)->find($otherId)['name']);
    }

    public function testUpdateCannotMoveRowToAnotherTenant(): void
    {
        $id = $this->model->forTenant(7)->insert(['name' => 'mine']);

        $this->model->forTenant(7)->update($id, ['name' => 'renamed', 'tenant_id' => 8]);

        $row = $this->model->withoutTenantScope()->find($id);
        $this->assertSame(7, (int) $row['tenant_id']);
        $this->assertSame('renamed', $row['name']);
    }

    public function testForTenantDoesNotLeaveStateOnSharedInstance(): void
    {
        $this->model->forTenant(7)->insert(['name' => 'mine']);

        // instance เดิมไม่มี tenant ค้าง: ถาม context (tenant 11) และต้องไม่เห็นแถวของ 7
        session()->set('tenant_uuid', self::TENANT_UUID);
        Services::resetSingle('tenantContext');

        $this->assertCount(0, $this->model->findAll());
    }

    public function testWithoutTenantScopeSeesEveryTenant(): void
    {
        $this->model->forTenant(7)->insert(['name' => 'mine']);
        $this->model->forTenant(8)->insert(['name' => 'other']);

        $this->assertCount(2, $this->model->withoutTenantScope()->findAll());
        $this->assertSame(2, $this->model->withoutTenantScope()->countAllResults());

        // instance เดิมยังกรอง tenant ตัวเอง
        $this->assertCount(1, $this->model->forTenant(7)->findAll());
    }

    public function testWithoutTenantScopeInsertNeedsTenantId(): void
    {
        $this->model->withoutTenantScope()->insert(['tenant_id' => 9, 'name' => 'platform']);

        $this->assertSame('platform', $this->model->forTenant(9)->first()['name']);

        $this->expectException(LogicException::class);
        $this->model->withoutTenantScope()->insert(['name' => 'no-owner']);
    }
}
