<?php
use App\Config\App;
use App\Helpers\Format;
use App\Helpers\Session;
use App\Models\AuditLog;

/** @var array|null $user */
/** @var string|null $previousLogin */
/** @var array $activeDevices */
/** @var int $deviceCount */
/** @var int $activityCount */
/** @var array $recentActivity */
/** @var int $idleTimeout */
$idleMenit = (int)round($idleTimeout / 60);
?>
<div class="row gy-4">
    <div class="col-12">
        <div class="dc-card p-4">
            <div class="d-flex flex-wrap align-items-center justify-content-between gap-2">
                <div>
                    <h4 class="fw-bold mb-1"><i class="bi bi-shield-check text-primary me-2"></i>Pusat Keamanan</h4>
                    <p class="text-muted small mb-0">Pantau login, kelola perangkat aktif, dan tinjau aktivitas akun Anda.</p>
                </div>
                <a href="<?= App::url('security/sessions') ?>" class="btn btn-primary btn-sm rounded-pill px-3">
                    <i class="bi bi-laptop me-1"></i> Kelola Perangkat
                </a>
            </div>
        </div>
    </div>

    <!-- Ringkasan status -->
    <div class="col-md-4">
        <div class="dc-card p-4 h-100">
            <div class="text-muted small fw-semibold text-uppercase mb-2">Login Terakhir</div>
            <div class="fw-bold text-dark">
                <?= !empty($user['last_login_at']) ? Format::tanggalIndo((string)$user['last_login_at'], true) : 'Belum tercatat' ?>
            </div>
            <?php if (!empty($previousLogin)): ?>
                <div class="text-muted small mt-1">Login sebelumnya: <?= Format::tanggalIndo((string)$previousLogin, true) ?></div>
            <?php endif; ?>
        </div>
    </div>
    <div class="col-md-4">
        <div class="dc-card p-4 h-100">
            <div class="text-muted small fw-semibold text-uppercase mb-2">Perangkat Aktif</div>
            <div class="fw-bold text-dark fs-4"><?= (int)$deviceCount ?></div>
            <a href="<?= App::url('security/sessions') ?>" class="small text-decoration-none">Lihat &amp; cabut sesi <i class="bi bi-arrow-right"></i></a>
        </div>
    </div>
    <div class="col-md-4">
        <div class="dc-card p-4 h-100">
            <div class="text-muted small fw-semibold text-uppercase mb-2">Aktivitas Tercatat</div>
            <div class="fw-bold text-dark fs-4"><?= (int)$activityCount ?></div>
            <a href="<?= App::url('security/activity') ?>" class="small text-decoration-none">Buka log aktivitas <i class="bi bi-arrow-right"></i></a>
        </div>
    </div>

    <!-- Proteksi yang aktif -->
    <div class="col-lg-7">
        <div class="dc-card p-4 h-100">
            <h6 class="fw-bold mb-3"><i class="bi bi-lock text-primary me-2"></i>Proteksi yang Aktif</h6>
            <ul class="list-unstyled mb-0 small">
                <li class="d-flex align-items-start gap-2 mb-2">
                    <i class="bi bi-check-circle-fill text-success mt-1"></i>
                    <span>Kata sandi disimpan sebagai hash bcrypt (bukan teks asli) dan diverifikasi di server.</span>
                </li>
                <li class="d-flex align-items-start gap-2 mb-2">
                    <i class="bi bi-check-circle-fill text-success mt-1"></i>
                    <span>Token CSRF melindungi setiap formulir perubahan data.</span>
                </li>
                <li class="d-flex align-items-start gap-2 mb-2">
                    <i class="bi bi-check-circle-fill text-success mt-1"></i>
                    <span>Pembatasan percobaan login: akun dikunci sementara 15 menit setelah 5 kali gagal berturut-turut.</span>
                </li>
                <li class="d-flex align-items-start gap-2 mb-2">
                    <i class="bi bi-check-circle-fill text-success mt-1"></i>
                    <span>Sesi otomatis berakhir setelah <?= $idleMenit ?> menit tidak aktif, atau bila dicabut dari perangkat lain.</span>
                </li>
                <li class="d-flex align-items-start gap-2">
                    <i class="bi bi-check-circle-fill text-success mt-1"></i>
                    <span>Setiap data keuangan hanya dapat diakses oleh akun Anda (ownership ditegakkan di server).</span>
                </li>
            </ul>
        </div>
    </div>

    <!-- Aksi cepat -->
    <div class="col-lg-5">
        <div class="dc-card p-4 h-100">
            <h6 class="fw-bold mb-3"><i class="bi bi-lightning-charge text-primary me-2"></i>Aksi Cepat</h6>
            <div class="d-grid gap-2">
                <a href="<?= App::url('profile') ?>" class="btn btn-outline-secondary btn-sm rounded-pill text-start">
                    <i class="bi bi-key me-2"></i> Ubah kata sandi
                </a>
                <a href="<?= App::url('security/sessions') ?>" class="btn btn-outline-secondary btn-sm rounded-pill text-start">
                    <i class="bi bi-laptop me-2"></i> Perangkat &amp; sesi aktif
                </a>
                <a href="<?= App::url('security/activity') ?>" class="btn btn-outline-secondary btn-sm rounded-pill text-start">
                    <i class="bi bi-clock-history me-2"></i> Log aktivitas akun
                </a>
                <a href="<?= App::url('privacy') ?>" class="btn btn-outline-secondary btn-sm rounded-pill text-start">
                    <i class="bi bi-shield-lock me-2"></i> Pusat privasi &amp; data
                </a>
                <a href="<?= App::url('reports') ?>" class="btn btn-outline-secondary btn-sm rounded-pill text-start">
                    <i class="bi bi-download me-2"></i> Ekspor data (CSV / PDF)
                </a>
            </div>
        </div>
    </div>

    <!-- Aktivitas terbaru -->
    <div class="col-12">
        <div class="dc-card p-4">
            <div class="d-flex align-items-center justify-content-between mb-3">
                <h6 class="fw-bold mb-0"><i class="bi bi-clock-history text-primary me-2"></i>Aktivitas Terbaru</h6>
                <a href="<?= App::url('security/activity') ?>" class="small text-decoration-none">Lihat semua</a>
            </div>
            <?php if (empty($recentActivity)): ?>
                <p class="text-muted small mb-0">Belum ada aktivitas tercatat.</p>
            <?php else: ?>
                <div class="table-responsive">
                    <table class="table table-sm align-middle mb-0">
                        <thead class="table-light">
                            <tr>
                                <th class="small text-muted">Aktivitas</th>
                                <th class="small text-muted">Waktu</th>
                                <th class="small text-muted">IP</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($recentActivity as $log): ?>
                                <tr>
                                    <td class="small fw-semibold"><?= Format::sanitize(AuditLog::actionLabel((string)$log['action'])) ?></td>
                                    <td class="small text-muted"><?= Format::tanggalIndo((string)$log['created_at'], true) ?></td>
                                    <td class="small text-muted"><?= Format::sanitize((string)($log['ip_address'] ?? '-')) ?></td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            <?php endif; ?>
        </div>
    </div>
</div>