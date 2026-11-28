<?= $this->extend('layouts/master') ?>

<?= $this->section('title') ?>แดชบอร์ด<?= $this->endSection() ?>

<?= $this->section('content') ?>
<div class="row g-3">
    <?php if ($isPlatformAdmin): ?>
        <div class="col-md-6">
            <div class="card h-100">
                <div class="card-body">
                    <div class="text-secondary small">ผู้ดูแล platform</div>
                    <div class="display-6 fw-semibold"><?= count($adminInvites) ?></div>
                    <div class="text-secondary small">คำเชิญ admin ที่ยังไม่ถูกใช้</div>
                    <a href="<?= site_url('platform/admins') ?>" class="btn btn-sm btn-primary mt-3">เชิญ admin</a>
                </div>
            </div>
        </div>

        <div class="col-md-6">
            <div class="card h-100">
                <div class="card-body">
                    <div class="text-secondary small">tenant ทั้งหมดในระบบ</div>
                    <div class="display-6 fw-semibold"><?= $tenantCount ?></div>
                </div>
            </div>
        </div>
    <?php else: ?>
        <div class="col-md-8">
            <div class="card h-100">
                <div class="card-body">
                    <div class="text-secondary small">องค์กรของคุณ</div>
                    <h4 class="mb-1"><?= esc($tenant['name']) ?></h4>
                    <div class="text-secondary small">
                        สาขาหลัก: <?= esc($headquarters['name'] ?? '-') ?>
                    </div>
                </div>
            </div>
        </div>

        <div class="col-md-4">
            <div class="card h-100">
                <div class="card-body">
                    <div class="text-secondary small">สมาชิกที่ใช้งานอยู่</div>
                    <div class="display-6 fw-semibold"><?= $memberCount ?></div>
                    <a href="<?= site_url('team') ?>" class="btn btn-sm btn-outline-primary mt-3">จัดการทีม</a>
                </div>
            </div>
        </div>
    <?php endif ?>
</div>
<?= $this->endSection() ?>
