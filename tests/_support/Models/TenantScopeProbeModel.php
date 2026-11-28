<?php

declare(strict_types=1);

namespace Tests\Support\Models;

use App\Models\TenantScopedModel;

// ตารางปลอมสำหรับเทส tenant scope
class TenantScopeProbeModel extends TenantScopedModel
{
    protected $DBGroup       = 'tests';
    protected $table         = 'tenant_scope_probes';
    protected $allowedFields = ['tenant_id', 'name'];
    protected $useTimestamps = false;
}
