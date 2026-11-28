<?php

declare(strict_types=1);

namespace App\Models;

use CodeIgniter\Model;
use LogicException;

// ตารางที่มี tenant_id: เติม tenant ตอน insert และกรอง tenant ให้ทุก event
// ต้องเรียก forTenant() ก่อนใช้เสมอ (ค่ามาจาก TenantContext เท่านั้น)
abstract class TenantScopedModel extends Model
{
    // tenant ของ model instance นี้ ไม่ใช่ของทั้ง request
    private ?int $tenantId = null;

    protected $beforeFind        = ['scopeToTenant'];
    protected $beforeInsert      = ['assignTenantId'];
    protected $beforeInsertBatch = ['assignTenantIdToBatch'];
    protected $beforeUpdate      = ['scopeToTenant'];
    protected $beforeUpdateBatch = ['scopeToTenant'];
    protected $beforeDelete      = ['scopeToTenant'];

    public function forTenant(int $tenantId): static
    {
        $this->tenantId = $tenantId;

        return $this;
    }

    // countAllResults ไม่ยิง callback จึงต้องกรองเอง
    public function countAllResults(bool $reset = true, bool $test = false)
    {
        $this->where('tenant_id', $this->requireTenantId());

        return parent::countAllResults($reset, $test);
    }

    // เขียนทับ tenant_id ที่ผู้เรียกใส่มาเสมอ กันย้ายข้อมูลข้าม tenant
    protected function assignTenantId(array $event): array
    {
        $event['data']['tenant_id'] = $this->requireTenantId();

        return $event;
    }

    protected function assignTenantIdToBatch(array $event): array
    {
        $tenantId = $this->requireTenantId();

        foreach ($event['data'] as $index => $row) {
            $event['data'][$index]['tenant_id'] = $tenantId;
        }

        return $event;
    }

    // where ติดไปกับ builder จึงกัน update/delete ข้าม tenant ด้วย
    protected function scopeToTenant(array $event): array
    {
        $this->where('tenant_id', $this->requireTenantId());

        return $event;
    }

    private function requireTenantId(): int
    {
        return $this->tenantId
            ?? throw new LogicException(static::class . ': tenant is not set, call forTenant() first.');
    }
}
