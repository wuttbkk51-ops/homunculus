<?php

declare(strict_types=1);

namespace App\Models;

use CodeIgniter\Model;

// base ของตารางที่มี tenant_id: บังคับให้เลือก tenant ก่อน query ทุกครั้ง
abstract class TenantScopedModel extends Model
{
    /**
     * จำกัด query ให้อยู่ใน tenant เดียว
     * tenantId ต้องมาจาก TenantContext เท่านั้น ห้ามมาจาก request
     */
    public function forTenant(int $tenantId): static
    {
        return $this->where('tenant_id', $tenantId);
    }
}
