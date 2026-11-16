<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="description" content="DompetCerdas - Sistem Pengelolaan Keuangan Pribadi Berbasis Web Modern & Cerdas">
    <meta name="theme-color" content="#0d6efd">
    <title><?= \App\Helpers\Format::sanitize($title ?? 'DompetCerdas') ?> - <?= \App\Config\App::name() ?></title>

    <!-- PWA Manifest & Favicon -->
    <link rel="manifest" href="<?= \App\Config\App::url('manifest.json') ?>">
    <link rel="icon" type="image/png" href="<?= \App\Config\App::asset('icons/icon-192x192.png') ?>">
    <link rel="apple-touch-icon" href="<?= \App\Config\App::asset('icons/icon-192x192.png') ?>">
    <meta name="mobile-web-app-capable" content="yes">
    <meta name="apple-mobile-web-app-capable" content="yes">
    <meta name="apple-mobile-web-app-title" content="<?= \App\Config\App::name() ?>">
    <meta name="apple-mobile-web-app-status-bar-style" content="default">

    <!-- Google Fonts Inter -->
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700;800&display=swap" rel="stylesheet">

    <!-- Bootstrap 5.3 CSS -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <!-- Bootstrap Icons -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css" rel="stylesheet">
    <!-- Custom Application CSS -->
    <link href="<?= \App\Config\App::asset('css/app.css') ?>?v=<?= @filemtime(BASE_PATH . '/public/assets/css/app.css') ?: '1' ?>" rel="stylesheet">
</head>
<body>
    <!-- Navbar Header -->
    <nav class="navbar navbar-expand-xl navbar-dark bg-dark sticky-top shadow-sm py-3">
        <div class="container">
            <a class="navbar-brand d-flex align-items-center gap-2" href="<?= \App\Config\App::url() ?>">
                <span class="brand-icon"><i class="bi bi-wallet2"></i></span>
                <span>Dompet<span class="text-primary">Cerdas</span></span>
            </a>
            <button class="navbar-toggler border-0" type="button" data-bs-toggle="collapse" data-bs-target="#navbarMain" aria-controls="navbarMain" aria-expanded="false" aria-label="Toggle navigation">
                <span class="navbar-toggler-icon"></span>
            </button>

            <div class="collapse navbar-collapse" id="navbarMain">
                <ul class="navbar-nav me-auto mb-2 mb-lg-0 ms-lg-3">
                    <?php if (\App\Helpers\Session::has('user_id')): ?>
                        <li class="nav-item">
                            <a class="nav-link <?= ($active_nav ?? '') === 'dashboard' ? 'active fw-semibold' : '' ?>" href="<?= \App\Config\App::url('dashboard') ?>">
                                <i class="bi bi-speedometer2 me-1"></i> Dashboard
                            </a>
                        </li>
                        <li class="nav-item">
                            <a class="nav-link <?= ($active_nav ?? '') === 'transactions' ? 'active fw-semibold' : '' ?>" href="<?= \App\Config\App::url('transactions') ?>">
                                <i class="bi bi-arrow-left-right me-1"></i> Transaksi
                            </a>
                        </li>
                        <li class="nav-item">
                            <a class="nav-link <?= ($active_nav ?? '') === 'intelligence' ? 'active fw-semibold' : '' ?>" href="<?= \App\Config\App::url('intelligence') ?>">
                                <i class="bi bi-lightbulb me-1"></i> Kecerdasan
                            </a>
                        </li>
                        <li class="nav-item">
                            <a class="nav-link <?= ($active_nav ?? '') === 'reports' ? 'active fw-semibold' : '' ?>" href="<?= \App\Config\App::url('reports') ?>">
                                <i class="bi bi-bar-chart-line me-1"></i> Laporan
                            </a>
                        </li>
                        <li class="nav-item">
                            <a class="nav-link <?= ($active_nav ?? '') === 'debts' ? 'active fw-semibold' : '' ?>" href="<?= \App\Config\App::url('debts') ?>">
                                <i class="bi bi-arrow-left-right me-1"></i> Utang &amp; Piutang
                            </a>
                        </li>
                        <li class="nav-item">
                            <a class="nav-link <?= ($active_nav ?? '') === 'savings' ? 'active fw-semibold' : '' ?>" href="<?= \App\Config\App::url('savings') ?>">
                                <i class="bi bi-piggy-bank me-1"></i> Tabungan
                            </a>
                        </li>
                        <li class="nav-item">
                            <a class="nav-link <?= ($active_nav ?? '') === 'bills' ? 'active fw-semibold' : '' ?>" href="<?= \App\Config\App::url('bills') ?>">
                                <i class="bi bi-receipt me-1"></i> Tagihan
                            </a>
                        </li>
                        <li class="nav-item">
                            <a class="nav-link <?= ($active_nav ?? '') === 'recurring' ? 'active fw-semibold' : '' ?>" href="<?= \App\Config\App::url('recurring') ?>">
                                <i class="bi bi-arrow-repeat me-1"></i> Rutin
                            </a>
                        </li>
                        <li class="nav-item">
                            <a class="nav-link <?= ($active_nav ?? '') === 'accounts' ? 'active fw-semibold' : '' ?>" href="<?= \App\Config\App::url('accounts') ?>">
                                <i class="bi bi-wallet2 me-1"></i> Akun Kas
                            </a>
                        </li>
                    <?php else: ?>
                        <li class="nav-item">
                            <a class="nav-link <?= ($active_nav ?? '') === 'home' ? 'active fw-semibold' : '' ?>" href="<?= \App\Config\App::url() ?>">
                                <i class="bi bi-house-door me-1"></i> Beranda
                            </a>
                        </li>
                    <?php endif; ?>
                </ul>

                <div class="navbar-actions d-flex align-items-center gap-2">
                    <button type="button" id="dcInstallBtn" class="btn btn-outline-light btn-sm px-3 rounded-pill" hidden title="Pasang DompetCerdas sebagai aplikasi di perangkat ini">
                        <i class="bi bi-download me-1"></i> <span class="dc-install-label">Install aplikasi</span>
                    </button>
                    <span id="dcInstallHint" class="text-light small" hidden>
                        <i class="bi bi-box-arrow-up me-1"></i> Ketuk Bagikan, lalu "Tambahkan ke Layar Utama"
                    </span>
                    <?php if (\App\Helpers\Session::has('user_id')): ?>
                        <a href="<?= \App\Config\App::url('security') ?>" class="btn btn-outline-light btn-sm rounded-circle p-2" title="Pusat Keamanan">
                            <i class="bi bi-shield-check"></i>
                        </a>
                        <a href="<?= \App\Config\App::url('privacy') ?>" class="btn btn-outline-light btn-sm rounded-circle p-2" title="Pusat Privasi & Personalisasi">
                            <i class="bi bi-shield-lock"></i>
                        </a>
                        <?php $navbarAvatar = \App\Services\AvatarService::src((int)\App\Helpers\Session::get('user_id', 0)); ?>
                        <?php $unreadNotifikasi = (new \App\Models\Notification())->getUnreadCount((int)\App\Helpers\Session::get('user_id', 0)); ?>
                        <a href="<?= \App\Config\App::url('notifications') ?>" class="btn btn-outline-light btn-sm rounded-circle position-relative p-2" title="Pusat Notifikasi">
                            <i class="bi bi-bell"></i>
                            <?php if ($unreadNotifikasi > 0): ?>
                                <span class="position-absolute top-0 start-100 translate-middle p-1 bg-danger border border-light rounded-circle">
                                    <span class="visually-hidden"><?= $unreadNotifikasi ?> notifikasi belum dibaca</span>
                                </span>
                            <?php endif; ?>
                        </a>
                        <a href="<?= \App\Config\App::url('profile') ?>" class="btn btn-outline-light btn-sm px-3 rounded-pill border-0">
                            <?php if ($navbarAvatar !== null): ?>
                                <img src="<?= $navbarAvatar ?>" class="navbar-avatar me-1" alt="Foto profil">
                            <?php else: ?>
                                <i class="bi bi-person-circle me-1"></i>
                            <?php endif; ?>
                            <span class="navbar-username"><?= \App\Helpers\Format::sanitize((string)\App\Helpers\Session::get('user_name', 'Profil')) ?></span>
                        </a>
                        <a href="<?= \App\Config\App::url('logout') ?>" class="btn btn-danger btn-sm px-3 rounded-pill fw-medium shadow-sm">
                            <i class="bi bi-box-arrow-right me-1"></i> Keluar
                        </a>
                    <?php else: ?>
                        <a href="<?= \App\Config\App::url('login') ?>" class="btn btn-outline-light btn-sm px-3 rounded-pill">
                            <i class="bi bi-box-arrow-in-right me-1"></i> Masuk
                        </a>
                        <a href="<?= \App\Config\App::url('register') ?>" class="btn btn-primary btn-sm px-3 rounded-pill fw-medium shadow-sm">
                            <i class="bi bi-person-plus me-1"></i> Daftar
                        </a>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </nav>

    <!-- Main Content Container -->
    <main class="py-4">
        <div class="container">
            <!-- Flash Message Alert -->
            <?php foreach (['success', 'danger', 'warning', 'info'] as $alertType): ?>
                <?php if ($msg = \App\Helpers\Session::getFlash($alertType)): ?>
                    <div class="alert alert-<?= $alertType ?> alert-dismissible fade show rounded-3 shadow-sm mb-4" role="alert">
                        <i class="bi bi-info-circle-fill me-2"></i>
                        <?= \App\Helpers\Format::sanitize($msg) ?>
                        <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
                    </div>
                <?php endif; ?>
            <?php endforeach; ?>

            <!-- View Injected Here -->
            <?= $content ?? '' ?>
        </div>
    </main>

    <!-- Footer -->
    <footer class="mt-auto py-4">
        <div class="container text-center">
            <p class="mb-0 text-muted small">
                &copy; <?= date('Y') ?> <strong><?= \App\Config\App::name() ?></strong>. Sistem Pengelolaan Keuangan Pribadi.
            </p>
        </div>
    </footer>

    <!-- Bootstrap 5.3 JS Bundle -->
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
    <!-- Chart.js 4.x for Data Visualization -->
    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
    <!-- Application Scripts -->
    <script src="<?= \App\Config\App::asset('js/app.js') ?>?v=<?= @filemtime(BASE_PATH . '/public/assets/js/app.js') ?: '1' ?>"></script>
    <?php if (isset($extra_js)): ?>
        <?= $extra_js ?>
    <?php endif; ?>
</body>
</html>
