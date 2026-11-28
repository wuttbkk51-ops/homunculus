<?php

declare(strict_types=1);

use CodeIgniter\Test\CIUnitTestCase;
use Config\Database;
use Tests\Support\Models\TenantScopeProbeModel;

/**
 * @internal
 */
final class TenantScopedModelTest extends CIUnitTestCase
{
    private TenantScopeProbeModel $model;

    protected function setUp(): void
    {
        parent::setUp();

        $db = Database::connect('tests');
        $db->query('DROP TABLE IF EXISTS db_tenant_scope_probes');
        $db->query('CREATE TABLE db_tenant_scope_probes (id INTEGER PRIMARY KEY AUTOINCREMENT, tenant_id INTEGER NOT NULL, name TEXT)');

        $this->model = new TenantScopeProbeModel();
    }

    protected function tearDown(): void
    {
        Database::connect('tests')->query('DROP TABLE IF EXISTS db_tenant_scope_probes');
        parent::tearDown();
    }

    public function testFindWithoutTenantThrows(): void
    {
        $this->expectException(LogicException::class);
        $this->model->findAll();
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
        $this->assertSame(1, $this->model->forTenant(7)->countAllResults());
    }

    public function testUpdateAndDeleteCannotReachOtherTenant(): void
    {
        $otherId = $this->model->forTenant(8)->insert(['name' => 'other']);

        $this->model->forTenant(7)->update($otherId, ['name' => 'hacked']);
        $this->model->forTenant(7)->delete($otherId);

        $this->assertSame('other', $this->model->forTenant(8)->find($otherId)['name']);
    }
}
