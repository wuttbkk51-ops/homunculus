<?php

declare(strict_types=1);

namespace App\Services;

use App\Models\BranchModel;
use App\Models\PersonModel;
use App\Models\TenantModel;
use App\Models\TenantRoleModel;
use App\Models\TenantUserModel;
use App\Models\UserPermissionModel;
use RuntimeException;
use Throwable;

// งานตั้ง tenant ใหม่: owner สมัครเอง หรือ seeder สร้างข้อมูลตัวอย่าง
class TenantProvisioningService
{
    // คืน tenant_id เดิมถ้า user คนนี้มี tenant อยู่แล้ว (idempotent สำหรับ seeder)
    public function provisionOwner(int $userId, string $companyName, string $ownerName = ''): int
    {
        $companyName = trim($companyName);

        if ($companyName === '') {
            throw new RuntimeException('ต้องระบุชื่อองค์กร');
        }

        $membership = model(TenantUserModel::class)->findMembershipByUser($userId);

        if ($membership !== null) {
            return (int) $membership['tenant_id'];
        }

        // tenant ใหม่ที่ยังไม่มี role: เขียน template จาก Config\Rbac ลง DB
        service('roles')->ensureDefaults();

        $db = db_connect();
        $db->transBegin();

        try {
            $slug     = $this->uniqueSlug($companyName);
            $tenantId = (int) model(TenantModel::class)->insert([
                'uuid'   => uuid7(),
                'code'   => $slug,
                'slug'   => $slug,
                'name'   => $companyName,
                'status' => 'active',
            ], true);

            model(BranchModel::class)->forTenant($tenantId)->insert([
                'code'  => 'HQ',
                'name'  => 'สำนักงานใหญ่',
                'is_hq' => 1,
            ]);

            $this->addMember($tenantId, $userId, $ownerName);

            // seed role เริ่มต้น + user_permissions ของ owner (ข้ามถ้าตารางยังไม่มี เช่น test)
            if ($db->tableExists('tenant_roles')) {
                model(TenantRoleModel::class)->withoutTenantScope()->seedDefaults($tenantId);
            }

            if ($db->tableExists('user_permissions')) {
                $existingPermission = model(UserPermissionModel::class)->withoutTenantScope()
                    ->where('tenant_id', $tenantId)
                    ->where('user_id', $userId)
                    ->first();

                if ($existingPermission === null) {
                    model(UserPermissionModel::class)->withoutTenantScope()->insert([
                        'tenant_id'         => $tenantId,
                        'user_id'           => $userId,
                        'role'              => 'owner',
                        'extra_permissions' => null,
                    ]);
                }
            }

            $db->transCommit();
        } catch (Throwable $error) {
            $db->transRollback();

            throw $error;
        }

        return $tenantId;
    }

    // เพิ่มสมาชิก tenant (idempotent) พร้อม people ถ้ามีชื่อ
    public function addMember(int $tenantId, int $userId, string $personName = ''): void
    {
        if (model(TenantUserModel::class)->findMembership($tenantId, $userId) !== null) {
            return;
        }

        $personId = $personName === ''
            ? null
            : model(PersonModel::class)->forTenant($tenantId)->insert($this->splitName($personName));

        $row = ['user_id' => $userId, 'active' => 1];

        // person_id cast เป็น integer: ใส่ null ไม่ได้
        if ($personId !== null) {
            $row['person_id'] = $personId;
        }

        model(TenantUserModel::class)->forTenant($tenantId)->insert($row);
    }

    // ชื่อไทย/อังกฤษใช้ช่องว่างแรกแยกชื่อ-นามสกุล
    private function splitName(string $personName): array
    {
        $parts = preg_split('/\s+/', trim($personName), 2) ?: [];

        return [
            'first_name' => $parts[0] ?? $personName,
            'last_name'  => $parts[1] ?? '-',
        ];
    }

    // slug ใช้เป็น code ไปด้วย; เติมเลขถ้าซ้ำ
    private function uniqueSlug(string $companyName): string
    {
        $base = strtolower(trim((string) preg_replace('/[^a-z0-9]+/i', '-', $companyName), '-'));
        $base = substr($base === '' ? 'tenant' : $base, 0, 50);

        $slug = $base;

        for ($i = 2; model(TenantModel::class)->slugExists($slug); $i++) {
            $slug = $base . '-' . $i;
        }

        return $slug;
    }
}
