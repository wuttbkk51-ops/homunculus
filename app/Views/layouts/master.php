<!doctype html>
<html lang="th">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Homunculus</title>

    <link rel="stylesheet" href="<?= vendor('fonts/noto-sans-thai/noto-sans-thai.css') ?>">
    <link rel="stylesheet" href="<?= vendor('bootstrap-icons/bootstrap-icons.min.css') ?>">
    <link rel="stylesheet" href="<?= vendor('adminlte/css/adminlte.min.css') ?>">

    <style>
        body { font-family: 'Noto Sans Thai', system-ui, sans-serif; }
    </style>
</head>
<body class="layout-fixed sidebar-expand-lg bg-body-tertiary">
<div class="app-wrapper">

    <nav class="app-header navbar navbar-expand bg-body">
        <div class="container-fluid">
            <a class="navbar-brand fw-bold" href="<?= site_url('dashboard') ?>">Homunculus</a>

            <ul class="navbar-nav ms-auto">
                <li class="nav-item d-flex align-items-center me-3 text-secondary small">
                    <?= esc(auth()->user()->username ?? auth()->user()->email ?? '') ?>
                </li>
                <li class="nav-item">
                    <a class="nav-link" href="<?= url_to('logout') ?>">
                        <i class="bi bi-box-arrow-right me-1"></i>ออกจากระบบ
                    </a>
                </li>
            </ul>
        </div>
    </nav>

    <aside class="app-sidebar bg-body-secondary shadow" data-bs-theme="dark">
        <div class="sidebar-brand">
            <a href="<?= site_url('dashboard') ?>" class="brand-link">
                <span class="brand-text fw-semibold">เมนู</span>
            </a>
        </div>

        <div class="sidebar-wrapper">
            <nav class="mt-2">
                <ul class="nav sidebar-menu flex-column" role="menu">
                    <li class="nav-item">
                        <a href="<?= site_url('dashboard') ?>" class="nav-link">
                            <i class="nav-icon bi bi-speedometer2"></i>
                            <p>แดชบอร์ด</p>
                        </a>
                    </li>

                    <?php if (auth()->user()->inGroup('owner')): ?>
                        <li class="nav-item">
                            <a href="<?= site_url('team') ?>" class="nav-link">
                                <i class="nav-icon bi bi-people"></i>
                                <p>ทีมงาน</p>
                            </a>
                        </li>
                    <?php endif ?>

                    <?php if (auth()->user()->can('users.manage-admins')): ?>
                        <li class="nav-item">
                            <a href="<?= site_url('platform/admins') ?>" class="nav-link">
                                <i class="nav-icon bi bi-shield-lock"></i>
                                <p>ผู้ดูแลระบบ</p>
                            </a>
                        </li>
                    <?php endif ?>
                </ul>
            </nav>
        </div>
    </aside>

    <main class="app-main">
        <div class="app-content-header">
            <div class="container-fluid">
                <h3 class="mb-0"><?= $this->renderSection('title') ?></h3>
            </div>
        </div>

        <div class="app-content">
            <div class="container-fluid">
                <?php if (session('error') !== null): ?>
                    <div class="alert alert-danger"><?= esc(session('error')) ?></div>
                <?php endif ?>

                <?php if (session('message') !== null): ?>
                    <div class="alert alert-success"><?= esc(session('message')) ?></div>
                <?php endif ?>

                <?= $this->renderSection('content') ?>
            </div>
        </div>
    </main>
</div>

<script src="<?= vendor('bootstrap/bootstrap.min.js') ?>"></script>
<script src="<?= vendor('adminlte/js/adminlte.min.js') ?>"></script>
</body>
</html>
