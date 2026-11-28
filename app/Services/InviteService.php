<?php

declare(strict_types=1);

namespace App\Services;

use App\Models\InviteModel;
use App\Models\TenantUserModel;
use CodeIgniter\Shield\Entities\User;
use RuntimeException;
use Throwable;

// คำเชิญเป็นทางเดียวที่สร้าง admin/staff: ไม่มี self-register สำหรับสองบทบาทนี้
class InviteService
{
    public const LIFETIME_DAYS = 7;
    public const MAX_USES      = 100;

    // superadmin เท่านั้น (permission ตรงตัว ไม่ได้อยู่ใน group admin)
    public function invitePlatformAdmin(string $email, int $invitedBy, int $maxUses = 1): array
    {
        $inviter = $this->requireUser($invitedBy);

        if (! service('permissions')->can($inviter, 'platform.admins.manage')) {
            throw new RuntimeException('คุณไม่มีสิทธิ์เชิญ platform admin');
        }

        return $this->create($email, InviteModel::ROLE_ADMIN, null, $invitedBy, $maxUses);
    }

    // ตัดสินด้วย permission (role ไหนมีสิทธิ์ก็เชิญได้) + ต้องเป็นสมาชิก tenant นั้น
    public function inviteStaff(string $email, int $tenantId, int $invitedBy, int $maxUses = 1): array
    {
        $inviter = $this->requireUser($invitedBy);

        if (! service('permissions')->can($inviter, 'tenant.team.invite')
            || ! model(TenantUserModel::class)->isActiveMember($invitedBy, $tenantId)) {
            throw new RuntimeException('คุณไม่มีสิทธิ์เชิญ staff ใน tenant นี้');
        }

        return $this->create($email, InviteModel::ROLE_STAFF, $tenantId, $invitedBy, $maxUses);
    }

    public function preview(string $token): array
    {
        return model(InviteModel::class)->findPendingByToken($token)
            ?? throw new RuntimeException('ลิงก์เชิญไม่ถูกต้องหรือหมดอายุแล้ว');
    }

    // ผู้ใช้ที่ login อยู่ต้องเป็นอีเมลเดียวกับคำเชิญ, คนใหม่สร้างบัญชีจากฟอร์ม
    public function accept(string $token, array $data): User
    {
        $invite = $this->preview($token);
        $db     = db_connect();
        $db->transBegin();

        try {
            $user = auth()->loggedIn()
                ? $this->userForInvite($invite)
                : $this->createUser($invite, $data);

            $user->addGroup($invite['role'] === InviteModel::ROLE_ADMIN ? 'admin' : 'staff');

            if ($invite['role'] === InviteModel::ROLE_STAFF) {
                $this->joinTenant($user, $invite, (string) ($data['name'] ?? ''));
            }

            if (! model(InviteModel::class)->claim((int) $invite['id'])) {
                throw new RuntimeException('คำเชิญนี้ถูกใช้ไปแล้ว');
            }

            $db->transCommit();
        } catch (Throwable $error) {
            $db->transRollback();

            throw $error;
        }

        return $user;
    }

    private function userForInvite(array $invite): User
    {
        $user = auth()->user();

        if (strtolower((string) $user->email) !== $invite['email']) {
            throw new RuntimeException('บัญชีที่เข้าสู่ระบบไม่ตรงกับอีเมลในคำเชิญ');
        }

        return $user;
    }

    private function createUser(array $invite, array $data): User
    {
        $users = auth()->getProvider();

        if ($users->findByCredentials(['email' => $invite['email']]) !== null) {
            throw new RuntimeException('อีเมลนี้มีบัญชีอยู่แล้ว กรุณาเข้าสู่ระบบก่อนรับคำเชิญ');
        }

        $user = $users->createNewUser([
            'email'    => $invite['email'],
            'password' => (string) ($data['password'] ?? ''),
        ]);

        // users row มีแต่ค่า default (email อยู่ใน auth_identities) จึงต้อง allowEmptyInserts
        $users->allowEmptyInserts()->save($user);

        $user = $users->findById($users->getInsertID());
        $user->activate();

        return $user;
    }

    private function joinTenant(User $user, array $invite, string $personName): void
    {
        service('tenantProvisioning')->addMember((int) $invite['tenant_id'], (int) $user->id, $personName);
        service('tenantSession')->enterIfMember((int) $user->id);
    }

    // คืน url ให้ UI คัดลอก เพราะยังไม่ได้ต่อ SMTP
    private function create(string $email, string $role, ?int $tenantId, int $invitedBy, int $maxUses = 1): array
    {
        $email = strtolower(trim($email));

        if (filter_var($email, FILTER_VALIDATE_EMAIL) === false) {
            throw new RuntimeException('อีเมลไม่ถูกต้อง');
        }

        if ($maxUses < 1 || $maxUses > self::MAX_USES) {
            throw new RuntimeException('จำนวนครั้งที่ใช้ได้ต้องอยู่ระหว่าง 1-' . self::MAX_USES);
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
            'max_uses'   => $maxUses,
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
