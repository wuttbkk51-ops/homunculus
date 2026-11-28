<?= $this->extend('layouts/master') ?>

<?= $this->section('title') ?>ทีมงาน<?= $this->endSection() ?>

<?= $this->section('content') ?>
<div class="card mb-3">
    <div class="card-body">
        <h5 class="mb-3">เชิญ staff</h5>

        <?php if ($inviteUrl !== null): ?>
            <div class="alert alert-success">
                <div class="small mb-2">ส่งลิงก์นี้ให้ผู้รับ (หมดอายุใน 7 วัน)</div>
                <div class="input-group">
                    <input type="text" class="form-control" value="<?= esc($inviteUrl) ?>" readonly id="inviteUrl">
                    <button class="btn btn-outline-secondary" type="button"
                            onclick="navigator.clipboard.writeText(document.getElementById('inviteUrl').value)">
                        คัดลอก
                    </button>
                </div>
            </div>
        <?php endif ?>

        <form action="<?= site_url('team/invite') ?>" method="post" class="row g-2">
            <?= csrf_field() ?>
            <div class="col-md-6">
                <input type="email" name="email" class="form-control" placeholder="อีเมลของ staff" required>
            </div>
            <div class="col-md-3">
                <input type="number" name="max_uses" class="form-control" value="1" min="1" max="100"
                       title="จำนวนครั้งที่ใช้ลิงก์ได้ (1 = ครั้งเดียว)">
            </div>
            <div class="col-md-3">
                <button type="submit" class="btn btn-primary w-100">สร้างคำเชิญ</button>
            </div>
        </form>
    </div>
</div>

<div class="card mb-3">
    <div class="card-body">
        <h5 class="mb-3">คำเชิญที่ยังไม่ถูกใช้</h5>

        <?php if ($invites === []): ?>
            <p class="text-secondary small mb-0">ยังไม่มีคำเชิญ</p>
        <?php else: ?>
            <table class="table table-sm align-middle mb-0">
                <thead>
                    <tr><th>อีเมล</th><th>บทบาท</th><th>ใช้แล้ว</th><th>หมดอายุ</th></tr>
                </thead>
                <tbody>
                <?php foreach ($invites as $invite): ?>
                    <tr>
                        <td><?= esc($invite['email']) ?></td>
                        <td><?= esc($invite['role']) ?></td>
                        <td><?= esc($invite['used_count'] . '/' . $invite['max_uses']) ?></td>
                        <td><?= esc($invite['expires_at']) ?></td>
                    </tr>
                <?php endforeach ?>
                </tbody>
            </table>
        <?php endif ?>
    </div>
</div>

<div class="card">
    <div class="card-body">
        <h5 class="mb-3">สมาชิก</h5>

        <table class="table table-sm align-middle mb-0">
            <thead>
                <tr><th>ชื่อ</th><th>สถานะ</th></tr>
            </thead>
            <tbody>
            <?php foreach ($members as $member): ?>
                <tr>
                    <td><?= esc($member['label']) ?></td>
                    <td>
                        <?php if ($member['active']): ?>
                            <span class="badge text-bg-success">ใช้งาน</span>
                        <?php else: ?>
                            <span class="badge text-bg-secondary">ปิด</span>
                        <?php endif ?>
                    </td>
                </tr>
            <?php endforeach ?>
            </tbody>
        </table>
    </div>
</div>
<?= $this->endSection() ?>
