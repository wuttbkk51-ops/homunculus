<?php

declare(strict_types=1);

namespace App\Models;

use CodeIgniter\Model;

// คำเชิญมี tenant_id เป็น null ได้ (platform admin) จึงไม่ใช้ TenantScopedModel
class InviteModel extends Model
{
    public const ROLE_ADMIN = 'admin';
    public const ROLE_STAFF = 'staff';

    // token จาก random_bytes(32) เป็น hex 64 ตัว; ตรวจก่อน query
    public const TOKEN_PATTERN = '/^[a-f0-9]{64}$/';

    protected $table         = 'invites';
    protected $useTimestamps = true;
    protected $allowedFields = ['tenant_id', 'email', 'role', 'token_hash', 'invited_by', 'expires_at', 'accepted_at'];
    protected array $casts   = ['tenant_id' => '?integer', 'invited_by' => 'integer'];

    // ค้นด้วย token จริง แล้วเทียบ hash — DB ไม่เก็บ token
    public function findPendingByToken(string $token): ?array
    {
        if (preg_match(self::TOKEN_PATTERN, $token) !== 1) {
            return null;
        }

        return $this->where('token_hash', hash('sha256', $token))
            ->where('accepted_at', null)
            ->where('expires_at >', date('Y-m-d H:i:s'))
            ->first();
    }

    public function hasPendingFor(string $email, ?int $tenantId): bool
    {
        return $this->where('email', $email)
            ->where('tenant_id', $tenantId)
            ->where('accepted_at', null)
            ->where('expires_at >', date('Y-m-d H:i:s'))
            ->first() !== null;
    }

    // tenantId = null คือคำเชิญ platform admin
    public function pending(?int $tenantId): array
    {
        return $this->where('tenant_id', $tenantId)
            ->where('accepted_at', null)
            ->where('expires_at >', date('Y-m-d H:i:s'))
            ->orderBy('id', 'DESC')
            ->findAll();
    }

    // กัน double accept: สำเร็จเฉพาะแถวที่ยังไม่ถูกใช้
    public function claim(int $id): bool
    {
        $updated = $this->where('accepted_at', null)->update($id, ['accepted_at' => date('Y-m-d H:i:s')]);

        return $updated && $this->db->affectedRows() === 1;
    }
}
