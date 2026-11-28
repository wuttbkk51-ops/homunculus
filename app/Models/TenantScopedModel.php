<?php

declare(strict_types=1);

namespace App\Models;

use CodeIgniter\Model;
use LogicException;

// ตารางที่มี tenant_id: เติม tenant ตอน insert และกรอง tenant ให้ทุก event
// tenant มาจาก TenantContext (session / header X-Tenant-Uuid) ไม่ใช่จาก input ผู้ใช้
abstract class TenantScopedModel extends Model
{
    // tenant ของ model instance นี้ ไม่ใช่ของทั้ง request
    private ?int $tenantId = null;

    // false = ไม่กรอง tenant ใช้เฉพาะ platform admin / seeder / CLI
    private bool $isTenantScoped = true;

    protected $beforeFind        = ['scopeToTenant'];
    protected $beforeInsert      = ['assignTenantId'];
    protected $beforeInsertBatch = ['assignTenantIdToBatch'];
    protected $beforeUpdate      = ['scopeToTenant'];
    protected $beforeUpdateBatch = ['scopeUpdateBatchToTenant'];
    protected $beforeDelete      = ['scopeToTenant'];

    // คืน clone: model() คืน shared instance ถ้าแก้ instance เดิม tenant จะรั่วทั้ง request
    public function forTenant(int $tenantId): static
    {
        $copy           = $this->fork();
        $copy->tenantId = $tenantId;

        return $copy;
    }

    // ข้ามการกรอง tenant — ต้อง log ทุกครั้งที่ใช้
    public function withoutTenantScope(): static
    {
        $copy                 = $this->fork();
        $copy->isTenantScoped = false;
        $copy->tenantId       = null;

        return $copy;
    }

    // countAllResults ไม่ยิง callback จึงต้องกรองเอง
    public function countAllResults(bool $reset = true, bool $test = false)
    {
        if ($this->isTenantScoped) {
            $this->where('tenant_id', $this->requireTenantId());
        }

        return parent::countAllResults($reset, $test);
    }

    // scoped: เติม tenant จาก context, ไม่ scoped: ต้องส่ง tenant_id มาเอง
    protected function assignTenantId(array $event): array
    {
        $event['data']['tenant_id'] = $this->resolveInsertTenantId($event['data']['tenant_id'] ?? null);

        return $event;
    }

    protected function assignTenantIdToBatch(array $event): array
    {
        foreach ($event['data'] as $index => $row) {
            $event['data'][$index]['tenant_id'] = $this->resolveInsertTenantId($row['tenant_id'] ?? null);
        }

        return $event;
    }

    // where ติดไปกับ builder จึงกัน update/delete ข้าม tenant ด้วย
    protected function scopeToTenant(array $event): array
    {
        if (! $this->isTenantScoped) {
            return $event;
        }

        $tenantId = $this->requireTenantId();
        $this->where('tenant_id', $tenantId);

        // update ห้ามย้ายแถวข้าม tenant แม้ผู้เรียกส่ง tenant_id มา
        if (isset($event['data']['tenant_id'])) {
            $event['data']['tenant_id'] = $tenantId;
        }

        return $event;
    }

    // updateBatch ห้ามมี where ค้างอยู่ จึงตรวจเจ้าของแต่ละ id แทน
    protected function scopeUpdateBatchToTenant(array $event): array
    {
        if (! $this->isTenantScoped) {
            return $event;
        }

        $tenantId = $this->requireTenantId();
        $idColumn = $this->primaryKey;
        $ids      = array_column($event['data'], $idColumn);

        $ownIds = $this->withoutTenantScope()
            ->select($idColumn)
            ->where('tenant_id', $tenantId)
            ->whereIn($idColumn, $ids)
            ->findAll();

        if (count($ownIds) !== count($ids)) {
            throw new LogicException(static::class . ': updateBatch มีแถวของ tenant อื่น');
        }

        foreach (array_keys($event['data']) as $index) {
            $event['data'][$index]['tenant_id'] = $tenantId;
        }

        return $event;
    }

    private function resolveInsertTenantId(mixed $tenantIdFromData): int
    {
        if ($this->isTenantScoped) {
            return $this->requireTenantId();
        }

        if (! is_numeric($tenantIdFromData) || (int) $tenantIdFromData <= 0) {
            throw new LogicException(static::class . ': withoutTenantScope() insert ต้องระบุ tenant_id');
        }

        return (int) $tenantIdFromData;
    }

    // forTenant() มาก่อนเสมอถ้าตั้งไว้ (job/CLI/superadmin ที่ไม่มี session), ไม่งั้นถาม TenantContext
    private function requireTenantId(): int
    {
        return $this->tenantId ??= service('tenantContext')->tenantId();
    }

    // clone พร้อมล้าง builder เพื่อไม่ให้ where/ข้อมูลของ instance เดิมติดมา
    private function fork(): static
    {
        $copy           = clone $this;
        $copy->builder  = null;
        $copy->tempData = [];

        return $copy;
    }
}
