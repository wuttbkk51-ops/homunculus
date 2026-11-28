<?php

declare(strict_types=1);

namespace App\Core\Tenant;

use App\Models\TenantModel;
use LogicException;

// แหล่งเดียวที่รู้ว่าตอนนี้คือ tenant ไหน: session มาก่อน (เว็บ) แล้วจึง header (API)
class TenantContext
{
    public const TENANT_HEADER = 'X-Tenant-Uuid';

    private ?int $tenantId = null;

    public function tenantId(): int
    {
        return $this->tenantId ??= $this->resolveTenantId();
    }

    // รับ uuid แทน id เพราะ id เป็นเลขรัน เดา tenant อื่นได้ง่าย
    private function resolveTenantId(): int
    {
        $tenantUuid = session('tenant_uuid') ?? service('request')->getHeaderLine(self::TENANT_HEADER);
        $tenantUuid = strtolower(trim((string) $tenantUuid));

        if ($tenantUuid === '') {
            throw new LogicException('ไม่พบ tenant: ต้องมี session tenant_uuid หรือ header ' . self::TENANT_HEADER);
        }

        $tenant = model(TenantModel::class)->select('id')->where('uuid', $tenantUuid)->first();

        return (int) ($tenant['id'] ?? throw new LogicException('ไม่พบ tenant จาก uuid: ' . $tenantUuid));
    }
}
