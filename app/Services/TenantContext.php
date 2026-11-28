<?php

declare(strict_types=1);

namespace App\Services;

use App\Models\TenantModel;
use LogicException;

// แหล่งเดียวที่รู้ว่าตอนนี้คือ tenant ไหน — อ่านจาก session เท่านั้น
// ค่าที่ client ส่งมา (header/query/body) ปลอมได้ จึงไม่รับเป็นแหล่งตัดสิน tenant
class TenantContext
{
    private const UUID_PATTERN = '/^[0-9a-f]{8}-[0-9a-f]{4}-[0-9a-f]{4}-[0-9a-f]{4}-[0-9a-f]{12}$/';

    private ?int $tenantId = null;

    // ค่าที่คืนใช้ได้เฉพาะใน route ที่ผ่าน filter `tenant` แล้ว (filter ตรวจ membership)
    public function tenantId(): int
    {
        return $this->tenantId ??= $this->resolveTenantId();
    }

    // session ถูกเขียนโดย server ตอนผู้ใช้เลือก tenant ไม่ใช่ค่าจาก request
    private function resolveTenantId(): int
    {
        $tenantUuid = strtolower(trim((string) session('tenant_uuid')));

        // ตรวจรูปแบบก่อนแตะ DB: input เสียไม่ต้อง query และไม่หลุดเข้า log
        if (preg_match(self::UUID_PATTERN, $tenantUuid) !== 1) {
            throw new LogicException('ไม่พบ tenant ใน session: ต้องเลือก tenant ก่อน');
        }

        return model(TenantModel::class)->findIdByUuid($tenantUuid)
            ?? throw new LogicException('session ชี้ tenant ที่ไม่มีอยู่');
    }
}
