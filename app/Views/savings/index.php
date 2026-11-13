<div class="row gy-4">
    <!-- Header Target Tabungan -->
    <div class="col-12">
        <div class="dc-card p-4">
            <div class="d-flex flex-column flex-md-row align-items-md-center justify-content-between gap-3">
                <div>
                    <h4 class="fw-bold mb-1">Target Tabungan &amp; Impian Finansial</h4>
                    <p class="text-muted small mb-0">Rencanakan target dana liburan, dana darurat, pembelian gadget, atau impian masa depan.</p>
                </div>
                <button type="button" class="btn btn-primary btn-sm px-3 rounded-pill fw-medium" data-bs-toggle="modal" data-bs-target="#addGoalModal">
                    <i class="bi bi-plus-circle me-1"></i> Buat Target Tabungan
                </button>
            </div>
        </div>
    </div>

    <!-- Ringkasan Progres Akumulasi Tabungan -->
    <div class="col-12">
        <div class="dc-card p-4">
            <div class="row align-items-center gy-3">
                <div class="col-md-4">
                    <span class="text-muted small text-uppercase fw-semibold">Total Target Seluruh Impian</span>
                    <h3 class="fw-bold text-dark mb-0"><?= \App\Helpers\Format::rupiah($total_target) ?></h3>
                </div>
                <div class="col-md-4">
                    <span class="text-muted small text-uppercase fw-semibold">Dana Terkumpul</span>
                    <h3 class="fw-bold text-success mb-0"><?= \App\Helpers\Format::rupiah($total_collected) ?></h3>
                </div>
                <div class="col-md-4">
                    <span class="text-muted small text-uppercase fw-semibold">Sisa yang Diperlukan</span>
                    <h3 class="fw-bold text-primary mb-0"><?= \App\Helpers\Format::rupiah($total_remaining) ?></h3>
                </div>
            </div>
        </div>
    </div>

    <!-- Daftar Target Tabungan -->
    <div class="col-12">
        <div class="row g-3">
            <?php if (empty($goals)): ?>
                <div class="col-12">
                    <div class="dc-card p-5 text-center">
                        <div class="text-muted mb-3"><i class="bi bi-piggy-bank fs-1"></i></div>
                        <h6 class="fw-semibold">Belum Ada Target Tabungan</h6>
                        <p class="text-muted small mb-3">Mulai menabung dengan menetapkan target impian pertama Anda.</p>
                        <button type="button" class="btn btn-primary btn-sm px-4 rounded-pill" data-bs-toggle="modal" data-bs-target="#addGoalModal">
                            <i class="bi bi-plus-lg me-1"></i> Buat Target Tabungan
                        </button>
                    </div>
                </div>
            <?php else: ?>
                <?php foreach ($goals as $g): ?>
                    <div class="col-md-6 col-lg-4">
                        <div class="dc-card p-4 h-100 position-relative">
                            <div class="d-flex align-items-center justify-content-between mb-3">
                                <div class="d-flex align-items-center gap-2">
                                    <span class="badge" style="background-color: <?= \App\Helpers\Format::sanitize($g['color']) ?>; font-size: 1.25rem;">
                                        <i class="bi <?= \App\Helpers\Format::sanitize($g['icon']) ?>"></i>
                                    </span>
                                    <div>
                                        <h6 class="fw-bold mb-0 text-dark"><?= \App\Helpers\Format::sanitize($g['name']) ?></h6>
                                        <span class="small text-muted">
                                            <?= !empty($g['target_date']) ? 'Target: ' . \App\Helpers\Format::tanggalIndo($g['target_date']) : 'Tanpa batas waktu' ?>
                                        </span>
                                    </div>
                                </div>
                                <span class="badge bg-<?= $g['status'] === 'achieved' ? 'success' : 'primary' ?>-subtle text-<?= $g['status'] === 'achieved' ? 'success' : 'primary' ?> small">
                                    <?= $g['status'] === 'achieved' ? 'Tercapai 🎉' : 'Aktif' ?>
                                </span>
                            </div>

                            <div class="mb-3">
                                <div class="d-flex justify-content-between align-items-baseline mb-1">
                                    <span class="fs-5 fw-bold text-success"><?= \App\Helpers\Format::rupiah($g['current_amount']) ?></span>
                                    <span class="text-muted small">Target: <?= \App\Helpers\Format::rupiah($g['target_amount']) ?></span>
                                </div>
                                <div class="progress" style="height: 10px; border-radius: 8px;">
                                    <div class="progress-bar <?= $g['percentage'] >= 100 ? 'bg-success' : 'bg-primary' ?>" 
                                         role="progressbar" 
                                         style="width: <?= $g['percentage'] ?>%;"></div>
                                </div>
                            </div>

                            <div class="d-flex justify-content-between small text-muted pt-2 border-top mb-3">
                                <span>Progres: <strong><?= $g['percentage'] ?>%</strong></span>
                                <span>Sisa: <strong><?= \App\Helpers\Format::rupiah($g['remaining']) ?></strong></span>
                            </div>

                            <div class="d-flex gap-2">
                                <button type="button" class="btn btn-outline-success btn-sm w-100 rounded-pill" onclick="openContributeModal(<?= htmlspecialchars(json_encode($g), ENT_QUOTES, 'UTF-8') ?>)">
                                    <i class="bi bi-coin me-1"></i> Setor Tabungan
                                </button>
                                <a href="<?= \App\Config\App::url('savings/detail/' . $g['id']) ?>" class="btn btn-outline-secondary btn-sm rounded-pill px-3" title="Riwayat Setoran">
                                    <i class="bi bi-clock-history"></i>
                                </a>
                            </div>
                        </div>
                    </div>
                <?php endforeach; ?>
            <?php endif; ?>
        </div>
    </div>
</div>

<!-- Modal Tambah Target Tabungan -->
<div class="modal fade" id="addGoalModal" tabindex="-1">
    <div class="modal-dialog">
        <div class="modal-content border-0 shadow">
            <form action="<?= \App\Config\App::url('savings/store') ?>" method="POST">
                <input type="hidden" name="_csrf_token" value="<?= \App\Helpers\Session::csrfToken() ?>">
                <div class="modal-header border-0 pb-0">
                    <h5 class="modal-title fw-bold">Buat Target Tabungan Baru</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body">
                    <div class="mb-3">
                        <label class="form-label small fw-semibold">Nama Target Impian</label>
                        <input type="text" name="name" class="form-control" placeholder="Misal: Dana Darurat / Beli Laptop Baru" required>
                    </div>

                    <div class="mb-3">
                        <label class="form-label small fw-semibold">Target Nominal (Rupiah)</label>
                        <div class="input-group">
                            <span class="input-group-text bg-light fw-bold text-muted">Rp</span>
                            <input type="number" step="10000" min="10000" name="target_amount" class="form-control" placeholder="0" required>
                        </div>
                    </div>

                    <div class="mb-3">
                        <label class="form-label small fw-semibold">Target Tanggal Tercapai (Opsional)</label>
                        <input type="date" name="target_date" class="form-control">
                    </div>

                    <div class="row g-2 mb-3">
                        <div class="col-6">
                            <label class="form-label small fw-semibold">Warna</label>
                            <input type="color" name="color" class="form-control form-control-color w-100" value="#198754">
                        </div>
                        <div class="col-6">
                            <label class="form-label small fw-semibold">Ikon</label>
                            <select name="icon" class="form-select">
                                <option value="bi-piggy-bank">Celengan (bi-piggy-bank)</option>
                                <option value="bi-airplane">Liburan (bi-airplane)</option>
                                <option value="bi-laptop">Gadget (bi-laptop)</option>
                                <option value="bi-house">Rumah (bi-house)</option>
                                <option value="bi-car-front">Kendaraan (bi-car-front)</option>
                            </select>
                        </div>
                    </div>
                </div>
                <div class="modal-footer border-0 pt-0">
                    <button type="button" class="btn btn-light rounded-pill" data-bs-dismiss="modal">Batal</button>
                    <button type="submit" class="btn btn-primary rounded-pill px-4">Simpan Target</button>
                </div>
            </form>
        </div>
    </div>
</div>

<!-- Modal Setor Tabungan -->
<div class="modal fade" id="contributeModal" tabindex="-1">
    <div class="modal-dialog">
        <div class="modal-content border-0 shadow">
            <form action="<?= \App\Config\App::url('savings/contribute') ?>" method="POST">
                <input type="hidden" name="_csrf_token" value="<?= \App\Helpers\Session::csrfToken() ?>">
                <input type="hidden" id="contrib_goal_id" name="savings_goal_id">

                <div class="modal-header border-0 pb-0">
                    <h5 class="modal-title fw-bold" id="contrib_modal_title">Setor Tabungan</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body">
                    <div class="mb-3">
                        <label class="form-label small fw-semibold">Nominal Setoran (Rupiah)</label>
                        <div class="input-group">
                            <span class="input-group-text bg-light fw-bold text-muted">Rp</span>
                            <input type="number" step="1000" min="1000" name="amount" class="form-control form-control-lg fw-bold" placeholder="0" required autofocus>
                        </div>
                    </div>

                    <div class="mb-3">
                        <label class="form-label small fw-semibold">Sumber Dana Dompet / Rekening</label>
                        <select name="account_id" class="form-select">
                            <option value="">-- Catat Manual Saja (Tanpa Potong Rekening) --</option>
                            <?php foreach ($accounts as $acc): ?>
                                <option value="<?= $acc['id'] ?>">
                                    <?= \App\Helpers\Format::sanitize($acc['name']) ?> (Saldo: <?= \App\Helpers\Format::rupiah($acc['balance']) ?>)
                                </option>
                            <?php endforeach; ?>
                        </select>
                        <div class="form-text small text-muted">Bila akun dipilih, saldo dompet Anda akan otomatis terpotong untuk alokasi tabungan ini.</div>
                    </div>

                    <div class="mb-3">
                        <label class="form-label small fw-semibold">Tanggal Setor</label>
                        <input type="date" name="contribution_date" class="form-control" value="<?= date('Y-m-d') ?>" required>
                    </div>

                    <div class="mb-3">
                        <label class="form-label small fw-semibold">Catatan Setoran (Opsional)</label>
                        <input type="text" name="notes" class="form-control" placeholder="Misal: Sisa uang belanja / Bonus kerja">
                    </div>
                </div>
                <div class="modal-footer border-0 pt-0">
                    <button type="button" class="btn btn-light rounded-pill" data-bs-dismiss="modal">Batal</button>
                    <button type="submit" class="btn btn-success rounded-pill px-4">Setor Sekarang</button>
                </div>
            </form>
        </div>
    </div>
</div>

<script>
function openContributeModal(goal) {
    document.getElementById('contrib_goal_id').value = goal.id;
    document.getElementById('contrib_modal_title').innerText = 'Setor Tabungan: ' + goal.name;
    const modal = new bootstrap.Modal(document.getElementById('contributeModal'));
    modal.show();
}
</script>
