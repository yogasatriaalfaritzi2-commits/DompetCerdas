<?php
use App\Config\App;
use App\Helpers\Format;
use App\Models\AuditLog;

/** @var array $logs */
/** @var int $page */
/** @var int $totalPages */
/** @var int $total */
/** @var string $action */
/** @var array $actions */

$baseUrl = App::url('security/activity');
$pageLink = function (int $p) use ($baseUrl, $action): string {
    $q = ['page' => $p];
    if ($action !== '') {
        $q['action'] = $action;
    }
    return $baseUrl . '?' . http_build_query($q);
};
?>
<div class="row gy-4">
    <div class="col-12">
        <div class="dc-card p-4">
            <div class="d-flex flex-wrap align-items-center justify-content-between gap-2">
                <div>
                    <h4 class="fw-bold mb-1"><i class="bi bi-clock-history text-primary me-2"></i>Log Aktivitas Akun</h4>
                    <p class="text-muted small mb-0">Riwayat tindakan pada akun Anda. Kata sandi dan data rahasia tidak pernah dicatat di sini.</p>
                </div>
                <a href="<?= App::url('security') ?>" class="btn btn-outline-secondary btn-sm rounded-pill">
                    <i class="bi bi-arrow-left me-1"></i> Kembali
                </a>
            </div>
        </div>
    </div>

    <div class="col-12">
        <div class="dc-card p-4">
            <form method="GET" action="<?= $baseUrl ?>" class="row g-2 align-items-center mb-3">
                <div class="col-auto">
                    <label for="actionFilter" class="col-form-label small text-muted">Filter aktivitas</label>
                </div>
                <div class="col-auto">
                    <select name="action" id="actionFilter" class="form-select form-select-sm">
                        <option value="">Semua aktivitas</option>
                        <?php foreach ($actions as $a): ?>
                            <option value="<?= Format::sanitize($a) ?>" <?= $action === $a ? 'selected' : '' ?>>
                                <?= Format::sanitize(AuditLog::actionLabel($a)) ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="col-auto">
                    <button type="submit" class="btn btn-primary btn-sm rounded-pill px-3">Terapkan</button>
                </div>
                <div class="col-auto ms-auto">
                    <span class="small text-muted"><?= (int)$total ?> entri</span>
                </div>
            </form>

            <?php if (empty($logs)): ?>
                <div class="text-center py-4">
                    <i class="bi bi-inbox text-muted fs-1"></i>
                    <p class="text-muted small mb-0 mt-2">Belum ada aktivitas untuk filter ini.</p>
                </div>
            <?php else: ?>
                <div class="table-responsive">
                    <table class="table table-sm align-middle mb-0">
                        <thead class="table-light">
                            <tr>
                                <th class="small text-muted">Aktivitas</th>
                                <th class="small text-muted">Objek</th>
                                <th class="small text-muted">Waktu</th>
                                <th class="small text-muted">IP</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($logs as $log): ?>
                                <tr>
                                    <td class="small fw-semibold"><?= Format::sanitize(AuditLog::actionLabel((string)$log['action'])) ?></td>
                                    <td class="small text-muted"><?= Format::sanitize((string)$log['entity']) ?><?= $log['entity_id'] ? ' #' . (int)$log['entity_id'] : '' ?></td>
                                    <td class="small text-muted"><?= Format::tanggalIndo((string)$log['created_at'], true) ?></td>
                                    <td class="small text-muted"><?= Format::sanitize((string)($log['ip_address'] ?? '-')) ?></td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>

                <?php if ($totalPages > 1): ?>
                    <nav class="mt-3" aria-label="Paginasi aktivitas">
                        <ul class="pagination pagination-sm justify-content-center mb-0">
                            <li class="page-item <?= $page <= 1 ? 'disabled' : '' ?>">
                                <a class="page-link" href="<?= $pageLink(max(1, $page - 1)) ?>">Sebelumnya</a>
                            </li>
                            <?php for ($p = 1; $p <= $totalPages; $p++): ?>
                                <li class="page-item <?= $p === $page ? 'active' : '' ?>">
                                    <a class="page-link" href="<?= $pageLink($p) ?>"><?= $p ?></a>
                                </li>
                            <?php endfor; ?>
                            <li class="page-item <?= $page >= $totalPages ? 'disabled' : '' ?>">
                                <a class="page-link" href="<?= $pageLink(min($totalPages, $page + 1)) ?>">Berikutnya</a>
                            </li>
                        </ul>
                    </nav>
                <?php endif; ?>
            <?php endif; ?>
        </div>
    </div>
</div>