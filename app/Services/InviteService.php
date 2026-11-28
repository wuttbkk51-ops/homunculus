<?php

declare(strict_types=1);

namespace App\Services;

use App\Models\InviteModel;
use App\Models\TenantModel;
use App\Models\TenantUserModel;
use CodeIgniter\Shield\Entities\User;
use RuntimeException;

// คำเชิญเป็นทางเดียวที่สร้าง admin/staff: ไม่มี self-register สำหรับสองบทบาทนี้
class InviteService
{
    public const LIFETIME_DAYS = 7;

    // superadmin เท่านั้น (permission ตรงตัว ไม่ได้อยู่ใน group admin)
    public function invitePlatformAdmin(string $email, int $invitedBy): array
    {
        $inviter = $this->requireUser($invitedBy);

        if (! $inviter->can('users.manage-admins')) {
            throw new RuntimeException('เฉพาะ superadmin เท่านั้นที่เชิญ admin ได้');
        }

        return $this->create($email, InviteModel::ROLE_ADMIN, null, $invitedBy);
    }

    // owner ของ tenant นั้นเท่านั้น
    public function inviteStaff(string $email, int $tenantId, int $invitedBy): array
    {
        $inviter = $this->requireUser($invitedBy);

        if (! $inviter->inGroup('owner') || ! model(TenantUserModel::class)->isActiveMember($invitedBy, $tenantId)) {
            throw new RuntimeException('เฉพาะ owner ของ tenant เท่านั้นที่เชิญ staff ได้');
        }

        return $this->create($email, InviteModel::ROLE_STAFF, $tenantId, $invitedBy);
    }

    public function preview(string $token): array
    {
        return model(InviteModel::class)->findPendingByToken($token)
            ?? throw new RuntimeException('ลิงก์เชิญไม่ถูกต้องหรือหมดอายุแล้ว');
    }

    // สร้างบัญชีจากคำเชิญ แล้วผูก group/membership ตาม role
    public function accept(string $token, array $data): User
    {
        $invite = $this->preview($token);
        $users  = auth()->getProvider();

        if ($users->findByCredentials(['email' => $invite['email']]) !== null) {
            throw new RuntimeException('อีเมลนี้มีบัญชีอยู่แล้ว กรุณาเข้าสู่ระบบ');
        }

        $user = new User([
            'email'    => $invite['email'],
            'password' => (string) ($data['password'] ?? ''),
        ]);

        $users->save($user);

        $user = $users->findById($users->getInsertID());
        $user->activate();
        $user->addGroup($invite['role'] === InviteModel::ROLE_ADMIN ? 'admin' : 'staff');

        if ($invite['role'] === InviteModel::ROLE_STAFF) {
            $tenantId = (int) $invite['tenant_id'];
            service('tenantProvisioning')->addMember($tenantId, (int) $user->id, (string) ($data['name'] ?? ''));

            $tenant = model(TenantModel::class)->find($tenantId);
            session()->set('tenant_uuid', $tenant['uuid']);
        }

        model(InviteModel::class)->markAccepted((int) $invite['id']);

        return $user;
    }

    // คืน url ให้ UI คัดลอก เพราะยังไม่ได้ต่อ SMTP
    private function create(string $email, string $role, ?int $tenantId, int $invitedBy): array
    {
        $email = strtolower(trim($email));

        if (filter_var($email, FILTER_VALIDATE_EMAIL) === false) {
            throw new RuntimeException('อีเมลไม่ถูกต้อง');
        }

        if (auth()->getProvider()->findByCredentials(['email' => $email]) !== null) {
            throw new RuntimeException('อีเมลนี้มีบัญชีอยู่แล้ว');
        }

        if (model(InviteModel::class)->hasPendingFor($email, $tenantId)) {
            throw new RuntimeException('มีคำเชิญที่ยังไม่ถูกใช้สำหรับอีเมลนี้แล้ว');
        }

        $token     = bin2hex(random_bytes(32));
        $expiresAt = date('Y-m-d H:i:s', strtotime('+' . self::LIFETIME_DAYS . ' days'));

        model(InviteModel::class)->insert([
            'tenant_id'  => $tenantId,
            'email'      => $email,
            'role'       => $role,
            'token_hash' => hash('sha256', $token),
            'invited_by' => $invitedBy,
            'expires_at' => $expiresAt,
        ]);

        return [
            'url'        => site_url('invite/' . $token),
            'expires_at' => $expiresAt,
        ];
    }

    private function requireUser(int $userId): User
    {
        return auth()->getProvider()->findById($userId)
            ?? throw new RuntimeException('ไม่พบผู้ใช้ที่กำลังทำรายการ');
    }
}
