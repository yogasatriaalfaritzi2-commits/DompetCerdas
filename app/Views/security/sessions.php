<?php
use App\Config\App;
use App\Helpers\Format;
use App\Helpers\Session;

/** @var array $sessions */
/** @var string|null $currentHash */
/** @var int $idleTimeout */
$idleMenit = (int)round($idleTimeout / 60);
?>
<div class="row gy-4">
    <div class="col-12">
        <div class="dc-card p-4">
            <div class="d-flex flex-wrap align-items-center justify-content-between gap-2">
                <div>
                    <h4 class="fw-bold mb-1"><i class="bi bi-laptop text-primary me-2"></i>Perangkat &amp; Sesi Aktif</h4>
                    <p class="text-muted small mb-0">
                        Daftar perangkat yang sedang masuk ke akun Anda. Cabut sesi yang tidak dikenali.
                        Sesi otomatis berakhir setelah <?= $idleMenit ?> menit tidak aktif.
                    </p>
                </div>
                <a href="<?= App::url('security') ?>" class="btn btn-outline-secondary btn-sm rounded-pill">
                    <i class="bi bi-arrow-left me-1"></i> Kembali
                </a>
            </div>
        </div>
    </div>

    <div class="col-12">
        <div class="dc-card p-4">
            <?php if (empty($sessions)): ?>
                <div class="text-center py-4">
                    <i class="bi bi-laptop text-muted fs-1"></i>
                    <p class="text-muted small mb-0 mt-2">Tidak ada sesi aktif tercatat.</p>
                </div>
            <?php else: ?>
                <div class="d-flex align-items-center justify-content-between mb-3">
                    <span class="small text-muted"><?= count($sessions) ?> sesi aktif</span>
                    <?php if (count($sessions) > 1): ?>
                        <button type="button" class="btn btn-outline-danger btn-sm rounded-pill" data-bs-toggle="modal" data-bs-target="#revokeAllModal">
                            <i class="bi bi-box-arrow-right me-1"></i> Cabut semua perangkat lain
                        </button>
                    <?php endif; ?>
                </div>
                <div class="table-responsive">
                    <table class="table align-middle mb-0">
                        <thead class="table-light">
                            <tr>
                                <th class="small text-muted">Perangkat</th>
                                <th class="small text-muted">IP</th>
                                <th class="small text-muted">Mulai login</th>
                                <th class="small text-muted">Aktivitas terakhir</th>
                                <th class="small text-muted text-end">Aksi</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($sessions as $s): ?>
                                <?php $isCurrent = ($currentHash !== null && $s['session_hash'] === $currentHash); ?>
                                <tr>
                                    <td>
                                        <div class="fw-semibold small"><?= Format::sanitize((string)($s['device_label'] ?? 'Perangkat')) ?></div>
                                        <?php if ($isCurrent): ?>
                                            <span class="badge bg-success bg-opacity-75 small">Perangkat ini</span>
                                        <?php endif; ?>
                                    </td>
                                    <td class="small text-muted"><?= Format::sanitize((string)($s['ip_address'] ?? '-')) ?></td>
                                    <td class="small text-muted"><?= Format::tanggalIndo((string)$s['created_at'], true) ?></td>
                                    <td class="small text-muted"><?= Format::tanggalIndo((string)$s['last_activity'], true) ?></td>
                                    <td class="text-end">
                                        <button type="button"
                                                class="btn btn-outline-danger btn-sm rounded-pill js-revoke"
                                                data-url="<?= App::url('security/sessions/revoke/' . (int)$s['id']) ?>"
                                                data-label="<?= Format::sanitize((string)($s['device_label'] ?? 'Perangkat')) ?>"
                                                data-current="<?= $isCurrent ? '1' : '0' ?>">
                                            <i class="bi bi-x-circle me-1"></i> Cabut
                                        </button>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            <?php endif; ?>
        </div>
    </div>
</div>

<!-- Modal cabut satu sesi -->
<div class="modal fade" id="revokeModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog">
        <div class="modal-content border-0 shadow">
            <form id="revokeForm" method="POST" action="">
                <input type="hidden" name="_csrf_token" value="<?= Session::csrfToken() ?>">
                <div class="modal-header border-0">
                    <h5 class="modal-title fw-bold">Cabut sesi perangkat</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Tutup"></button>
                </div>
                <div class="modal-body p-4">
                    <p class="small mb-2">Anda akan mencabut sesi untuk:</p>
                    <p class="fw-semibold" id="revokeDeviceLabel">-</p>
                    <div class="alert alert-warning small border-0 mb-0" id="revokeCurrentNote" hidden>
                        Ini adalah perangkat yang sedang Anda pakai. Setelah dicabut, Anda akan diminta masuk kembali.
                    </div>
                    <p class="small text-muted mb-0 mt-2">Perangkat tersebut harus login ulang untuk mengakses akun.</p>
                </div>
                <div class="modal-footer border-0 pt-0">
                    <button type="button" class="btn btn-light rounded-pill" data-bs-dismiss="modal">Batal</button>
                    <button type="submit" class="btn btn-danger rounded-pill px-4">Cabut sesi</button>
                </div>
            </form>
        </div>
    </div>
</div>

<!-- Modal cabut semua sesi lain -->
<div class="modal fade" id="revokeAllModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog">
        <div class="modal-content border-0 shadow">
            <form method="POST" action="<?= App::url('security/sessions/revoke-all') ?>">
                <input type="hidden" name="_csrf_token" value="<?= Session::csrfToken() ?>">
                <div class="modal-header border-0">
                    <h5 class="modal-title fw-bold">Cabut semua perangkat lain</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Tutup"></button>
                </div>
                <div class="modal-body p-4">
                    <p class="small mb-0">
                        Seluruh sesi perangkat lain akan dicabut dan harus login ulang.
                        Sesi di perangkat ini tetap aktif. Gunakan ini bila Anda mencurigai akses tidak sah.
                    </p>
                </div>
                <div class="modal-footer border-0 pt-0">
                    <button type="button" class="btn btn-light rounded-pill" data-bs-dismiss="modal">Batal</button>
                    <button type="submit" class="btn btn-danger rounded-pill px-4">Cabut semua</button>
                </div>
            </form>
        </div>
    </div>
</div>

<script>
document.addEventListener('DOMContentLoaded', () => {
    const modalEl = document.getElementById('revokeModal');
    const form = document.getElementById('revokeForm');
    const labelEl = document.getElementById('revokeDeviceLabel');
    const noteEl = document.getElementById('revokeCurrentNote');
    const modal = new bootstrap.Modal(modalEl);
    document.querySelectorAll('.js-revoke').forEach(btn => {
        btn.addEventListener('click', () => {
            form.action = btn.getAttribute('data-url');
            labelEl.textContent = btn.getAttribute('data-label');
            noteEl.hidden = btn.getAttribute('data-current') !== '1';
            modal.show();
        });
    });
});
</script>