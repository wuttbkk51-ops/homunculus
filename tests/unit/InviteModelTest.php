<?php

declare(strict_types=1);

use App\Models\InviteModel;
use CodeIgniter\Config\Factories;
use CodeIgniter\Test\CIUnitTestCase;
use Config\Database;
use Tests\Support\Models\FakeInviteModel;

/**
 * @internal
 */
final class InviteModelTest extends CIUnitTestCase
{
    private FakeInviteModel $model;

    protected function setUp(): void
    {
        parent::setUp();

        $db = Database::connect('tests');
        $db->query('DROP TABLE IF EXISTS db_invites');
        $db->query('CREATE TABLE db_invites (id INTEGER PRIMARY KEY AUTOINCREMENT, tenant_id INTEGER, email TEXT NOT NULL, role TEXT NOT NULL, token_hash TEXT NOT NULL, invited_by INTEGER NOT NULL, max_uses INTEGER NOT NULL DEFAULT 1, used_count INTEGER NOT NULL DEFAULT 0, expires_at TEXT NOT NULL, accepted_at TEXT, created_at TEXT, updated_at TEXT)');

        Factories::injectMock('models', InviteModel::class, new FakeInviteModel());

        $this->model = new FakeInviteModel();
    }

    protected function tearDown(): void
    {
        Database::connect('tests')->query('DROP TABLE IF EXISTS db_invites');
        Factories::reset('models');

        parent::tearDown();
    }

    public function testFindPendingByTokenUsesHash(): void
    {
        $token = $this->token('plain-token');
        $this->seedInvite($token, '+7 days');

        $invite = $this->model->findPendingByToken($token);

        $this->assertNotNull($invite);
        $this->assertSame(hash('sha256', $token), $invite['token_hash']);
        $this->assertNull($this->model->findPendingByToken($this->token('other-token')));
    }

    public function testMalformedTokenIsRejected(): void
    {
        $this->seedInvite($this->token('plain-token'), '+7 days');

        $this->assertNull($this->model->findPendingByToken('plain-token'));
    }

    public function testExpiredInviteIsNotFound(): void
    {
        $this->seedInvite($this->token('expired'), '-1 day');

        $this->assertNull($this->model->findPendingByToken($this->token('expired')));
    }

    public function testAcceptedInviteIsNotFound(): void
    {
        $token  = $this->token('used');
        $this->seedInvite($token, '+7 days');
        $invite = $this->model->findPendingByToken($token);

        $this->assertTrue($this->model->claim((int) $invite['id']));

        $this->assertNull($this->model->findPendingByToken($token));
        $this->assertSame([], $this->model->pending(3));
    }

    public function testClaimOnlySucceedsOnce(): void
    {
        $token = $this->token('once');
        $this->seedInvite($token, '+7 days');
        $invite = $this->model->findPendingByToken($token);

        $this->assertTrue($this->model->claim((int) $invite['id']));
        $this->assertFalse($this->model->claim((int) $invite['id']));
    }

    public function testMultiUseInviteIsClaimedUntilLimit(): void
    {
        $token = $this->token('multi');
        $this->model->insert($this->row('team@demo.local', 'staff', 3, '+7 days', $token, 2));
        $invite = $this->model->findPendingByToken($token);

        $this->assertTrue($this->model->claim((int) $invite['id']));
        $this->assertNotNull($this->model->findPendingByToken($token));
        $this->assertTrue($this->model->claim((int) $invite['id']));

        // ครบจำนวนแล้ว: ค้นไม่เจอและกดซ้ำไม่ได้
        $this->assertNull($this->model->findPendingByToken($token));
        $this->assertFalse($this->model->claim((int) $invite['id']));
    }

    public function testPendingSplitsPlatformAndTenantInvites(): void
    {
        $this->model->insert($this->row('admin@demo.local', 'admin', null, '+7 days'));
        $this->model->insert($this->row('staff@demo.local', 'staff', 3, '+7 days'));

        $this->assertCount(1, $this->model->pending(null));
        $this->assertCount(1, $this->model->pending(3));
        $this->assertTrue($this->model->hasPendingFor('staff@demo.local', 3));
        $this->assertFalse($this->model->hasPendingFor('staff@demo.local', null));
    }

    // token จริงเป็น hex 64 ตัวจาก random_bytes(32)
    private function token(string $seed): string
    {
        return hash('sha256', $seed);
    }

    private function seedInvite(string $token, string $expires): void
    {
        $this->model->insert($this->row('staff@demo.local', 'staff', 3, $expires, $token));
    }

    private function row(string $email, string $role, ?int $tenantId, string $expires, ?string $token = null, int $maxUses = 1): array
    {
        return [
            'tenant_id'  => $tenantId,
            'email'      => $email,
            'role'       => $role,
            'token_hash' => hash('sha256', $token ?? $email),
            'invited_by' => 1,
            'max_uses'   => $maxUses,
            'expires_at' => date('Y-m-d H:i:s', strtotime($expires)),
        ];
    }
}
