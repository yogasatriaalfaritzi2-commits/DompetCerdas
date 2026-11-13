<div class="row gy-4">
    <div class="col-12">
        <div class="dc-card p-4">
            <div class="d-flex flex-column flex-md-row align-items-md-center justify-content-between gap-3">
                <div class="d-flex align-items-center gap-3">
                    <span class="badge" style="background-color: <?= \App\Helpers\Format::sanitize($goal['color']) ?>; font-size: 1.5rem; padding: 12px;">
                        <i class="bi <?= \App\Helpers\Format::sanitize($goal['icon']) ?>"></i>
                    </span>
                    <div>
                        <h4 class="fw-bold mb-0 text-dark"><?= \App\Helpers\Format::sanitize($goal['name']) ?></h4>
                        <span class="small text-muted">
                            Target: <?= \App\Helpers\Format::rupiah($goal['target_amount']) ?> 
                            <?= !empty($goal['target_date']) ? '&bull; Jatuh Tempo: ' . \App\Helpers\Format::tanggalIndo($goal['target_date']) : '' ?>
                        </span>
                    </div>
                </div>
                <div class="d-flex gap-2">
                    <a href="<?= \App\Config\App::url('savings') ?>" class="btn btn-outline-secondary btn-sm rounded-pill">
                        <i class="bi bi-arrow-left me-1"></i> Kembali ke Target
                    </a>
                    <form action="<?= \App\Config\App::url('savings/delete/' . $goal['id']) ?>" method="POST" onsubmit="return confirm('Apakah Anda yakin ingin menghapus target impian ini?');">
                        <input type="hidden" name="_csrf_token" value="<?= \App\Helpers\Session::csrfToken() ?>">
                        <button type="submit" class="btn btn-outline-danger btn-sm rounded-pill">
                            <i class="bi bi-trash me-1"></i> Hapus Target
                        </button>
                    </form>
                </div>
            </div>

            <!-- Progres Detail Bar -->
            <div class="mt-4 pt-3 border-top">
                <div class="d-flex justify-content-between align-items-baseline mb-2">
                    <div>
                        <span class="text-muted small">Terkumpul Saat Ini</span>
                        <h3 class="fw-bold text-success mb-0"><?= \App\Helpers\Format::rupiah($goal['current_amount']) ?></h3>
                    </div>
                    <div class="text-end">
                        <span class="text-muted small">Kekurangan Dana</span>
                        <h4 class="fw-bold text-dark mb-0"><?= \App\Helpers\Format::rupiah($goal['remaining']) ?></h4>
                    </div>
                </div>
                <div class="progress" style="height: 12px; border-radius: 8px;">
                    <div class="progress-bar <?= $goal['percentage'] >= 100 ? 'bg-success' : 'bg-primary' ?>" 
                         role="progressbar" 
                         style="width: <?= $goal['percentage'] ?>%;"></div>
                </div>
                <div class="d-flex justify-content-between small text-muted mt-1">
                    <span>Persentase: <strong><?= $goal['percentage'] ?>%</strong></span>
                    <span>Status: <strong class="text-capitalize"><?= $goal['status'] ?></strong></span>
                </div>
            </div>
        </div>
    </div>

    <!-- Riwayat Setoran / Kontribusi -->
    <div class="col-12">
        <div class="dc-card p-4">
            <h5 class="fw-bold mb-3">Riwayat Setoran Tabungan</h5>

            <?php if (empty($contributions)): ?>
                <div class="text-center py-4 text-muted">
                    <i class="bi bi-clock-history fs-2 d-block mb-2"></i>
                    Belum ada riwayat setoran untuk target tabungan ini.
                </div>
            <?php else: ?>
                <div class="table-responsive">
                    <table class="table table-hover align-middle mb-0">
                        <thead class="table-light small text-muted">
                            <tr>
                                <th>Tanggal</th>
                                <th>Sumber Akun</th>
                                <th>Catatan</th>
                                <th class="text-end">Nominal Setoran</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($contributions as $c): ?>
                                <tr>
                                    <td class="small text-muted" style="white-space: nowrap;">
                                        <?= \App\Helpers\Format::tanggalIndo($c['contribution_date']) ?>
                                    </td>
                                    <td class="small">
                                        <span class="badge bg-light text-dark border">
                                            <?= \App\Helpers\Format::sanitize($c['account_name'] ?? 'Pencatatan Manual') ?>
                                        </span>
                                    </td>
                                    <td class="small text-muted">
                                        <?= \App\Helpers\Format::sanitize($c['notes'] ?? '-') ?>
                                    </td>
                                    <td class="text-end fw-bold text-success">
                                        +<?= \App\Helpers\Format::rupiah($c['amount']) ?>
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
