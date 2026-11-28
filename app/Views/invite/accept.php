<!doctype html>
<html lang="th">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="robots" content="noindex">
    <title>ยอมรับคำเชิญ | Homunculus</title>

    <link rel="stylesheet" href="<?= vendor('fonts/noto-sans-thai/noto-sans-thai.css') ?>">
    <link rel="stylesheet" href="<?= vendor('bootstrap-icons/bootstrap-icons.min.css') ?>">
    <link rel="stylesheet" href="<?= vendor('adminlte/css/adminlte.min.css') ?>">
</head>
<body class="login-page bg-body-secondary">
<main class="login-box">
    <h1 class="login-logo"><b>Homun</b>culus</h1>

    <div class="card">
        <div class="card-body login-card-body">
            <p class="login-box-msg">
                <?= $isLoggedIn ? 'ยืนยันการเข้าร่วม' : 'ตั้งรหัสผ่านเพื่อเข้าร่วม' ?>
            </p>

            <?php if ($error !== null): ?>
                <div class="alert alert-danger"><?= esc($error) ?></div>
            <?php endif ?>

            <?php if (session('error') !== null): ?>
                <div class="alert alert-danger"><?= esc(session('error')) ?></div>
            <?php endif ?>

            <?php if (session('errors') !== null): ?>
                <div class="alert alert-danger">
                    <?php foreach ((array) session('errors') as $message): ?>
                        <div><?= esc($message) ?></div>
                    <?php endforeach ?>
                </div>
            <?php endif ?>

            <?php if ($invite !== null): ?>
                <p class="text-secondary small">
                    คำเชิญสำหรับ <strong><?= esc($invite['email']) ?></strong>
                    (บทบาท <?= esc($invite['role']) ?>)
                </p>

                <?php if ($isLoggedIn && $currentEmail !== $invite['email']): ?>
                    <div class="alert alert-warning">
                        บัญชีที่เข้าสู่ระบบ (<?= esc((string) $currentEmail) ?>) ไม่ตรงกับอีเมลในคำเชิญ
                        กรุณาออกจากระบบแล้วเข้าสู่ระบบด้วยอีเมลที่ได้รับเชิญ
                    </div>
                    <p class="mb-0">
                        <a href="<?= url_to('logout') ?>">ออกจากระบบ</a>
                    </p>
                <?php elseif (! $isLoggedIn && $hasAccount): ?>
                    <div class="alert alert-info">
                        อีเมลนี้มีบัญชีอยู่แล้ว เข้าสู่ระบบก่อน แล้วกลับมาเปิดลิงก์นี้อีกครั้งเพื่อรับสิทธิ์
                    </div>
                    <div class="d-grid">
                        <a href="<?= url_to('login') ?>" class="btn btn-primary">เข้าสู่ระบบ</a>
                    </div>
                <?php else: ?>
                    <form action="<?= site_url('invite/' . $token) ?>" method="post">
                        <?= csrf_field() ?>

                        <?php if ($invite['role'] === 'staff' && ! $isLoggedIn): ?>
                            <div class="input-group mb-3">
                                <input type="text" name="name" class="form-control" placeholder="ชื่อ-นามสกุล" value="<?= old('name') ?>">
                                <div class="input-group-text"><span class="bi bi-person"></span></div>
                            </div>
                        <?php endif ?>

                        <?php if (! $isLoggedIn): ?>
                            <div class="input-group mb-3">
                                <input type="password" name="password" class="form-control" placeholder="รหัสผ่าน" autocomplete="new-password" required>
                                <div class="input-group-text"><span class="bi bi-lock-fill"></span></div>
                            </div>

                            <div class="input-group mb-3">
                                <input type="password" name="password_confirm" class="form-control" placeholder="ยืนยันรหัสผ่าน" autocomplete="new-password" required>
                                <div class="input-group-text"><span class="bi bi-lock"></span></div>
                            </div>
                        <?php endif ?>

                        <div class="d-grid">
                            <button type="submit" class="btn btn-primary">
                                <?= $isLoggedIn ? 'ยืนยันเข้าร่วม' : 'เข้าร่วม' ?>
                            </button>
                        </div>
                    </form>
                <?php endif ?>
            <?php endif ?>

            <p class="text-center mt-3 mb-0">
                <a href="<?= url_to('login') ?>">กลับไปหน้าเข้าสู่ระบบ</a>
            </p>
        </div>
    </div>
</main>

<script src="<?= vendor('bootstrap/bootstrap.min.js') ?>"></script>
<script src="<?= vendor('adminlte/js/adminlte.min.js') ?>"></script>
</body>
</html>
