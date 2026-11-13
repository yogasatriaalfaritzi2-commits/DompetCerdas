<div class="row gy-4">
    <!-- Header Transaksi Berulang -->
    <div class="col-12">
        <div class="dc-card p-4">
            <div class="d-flex flex-column flex-md-row align-items-md-center justify-content-between gap-3">
                <div>
                    <h4 class="fw-bold mb-1">Transaksi Berulang Otomatis</h4>
                    <p class="text-muted small mb-0">Atur pemasukan rutin seperti gaji atau pengeluaran langganan agar tercatat secara terjadwal tanpa input manual berulang.</p>
                </div>
                <div class="d-flex gap-2">
                    <!-- Tombol Picu Manual Sekarang -->
                    <form action="<?= \App\Config\App::url('recurring/run') ?>" method="POST">
                        <input type="hidden" name="_csrf_token" value="<?= \App\Helpers\Session::csrfToken() ?>">
                        <button type="submit" class="btn btn-outline-primary btn-sm px-3 rounded-pill fw-medium" title="Jalankan otomatisasi yang jatuh tempo hari ini">
                            <i class="bi bi-play-circle me-1"></i> Jalankan Hari Ini
                        </button>
                    </form>
                    <button type="button" class="btn btn-primary btn-sm px-3 rounded-pill fw-medium" data-bs-toggle="modal" data-bs-target="#addRecurringModal">
                        <i class="bi bi-plus-circle me-1"></i> Tambah Jadwal Baru
                    </button>
                </div>
            </div>
        </div>
    </div>

    <!-- Tabel Daftar Transaksi Berulang -->
    <div class="col-12">
        <div class="dc-card p-4">
            <?php if (empty($recurring_list)): ?>
                <div class="text-center py-5">
                    <div class="text-muted mb-3"><i class="bi bi-arrow-repeat fs-1"></i></div>
                    <h6 class="fw-semibold">Belum Ada Transaksi Berulang</h6>
                    <p class="text-muted small mb-3">Buat jadwal rutin untuk pemasukan (gaji bulanan) atau pengeluaran tetap (sewa, wifi).</p>
                    <button type="button" class="btn btn-primary btn-sm px-4 rounded-pill" data-bs-toggle="modal" data-bs-target="#addRecurringModal">
                        <i class="bi bi-plus-lg me-1"></i> Buat Jadwal Berulang
                    </button>
                </div>
            <?php else: ?>
                <div class="table-responsive">
                    <table class="table table-hover align-middle mb-0">
                        <thead class="table-light small text-muted">
                            <tr>
                                <th>Keterangan Jadwal</th>
                                <th>Tipe</th>
                                <th>Frekuensi</th>
                                <th>Akun Kas</th>
                                <th>Tanggal Mulai</th>
                                <th>Terakhir Dijalankan</th>
                                <th class="text-end">Nominal</th>
                                <th class="text-center">Status</th>
                                <th class="text-center" style="width: 120px;">Aksi</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($recurring_list as $r): ?>
                                <tr>
                                    <td>
                                        <strong class="text-dark d-block"><?= \App\Helpers\Format::sanitize($r['description'] ?: 'Transaksi Berulang') ?></strong>
                                        <span class="small text-muted"><?= \App\Helpers\Format::sanitize($r['category_name'] ?? 'Umum') ?></span>
                                    </td>
                                    <td>
                                        <span class="badge bg-<?= $r['type'] === 'income' ? 'success' : 'danger' ?>-subtle text-<?= $r['type'] === 'income' ? 'success' : 'danger' ?> small">
                                            <?= $r['type'] === 'income' ? 'Pemasukan' : 'Pengeluaran' ?>
                                        </span>
                                    </td>
                                    <td class="small text-capitalize text-muted">
                                        <?= $r['frequency'] ?>
                                    </td>
                                    <td class="small">
                                        <span class="badge bg-light text-dark border">
                                            <?= \App\Helpers\Format::sanitize($r['account_name'] ?? '-') ?>
                                        </span>
                                    </td>
                                    <td class="small text-muted">
                                        <?= \App\Helpers\Format::tanggalIndo($r['start_date']) ?>
                                    </td>
                                    <td class="small text-muted">
                                        <?= !empty($r['last_run_date']) ? \App\Helpers\Format::tanggalIndo($r['last_run_date']) : '<span class="text-muted fst-italic">Belum pernah</span>' ?>
                                    </td>
                                    <td class="text-end fw-bold">
                                        <span class="text-<?= $r['type'] === 'income' ? 'success' : 'danger' ?>">
                                            <?= \App\Helpers\Format::rupiah($r['amount']) ?>
                                        </span>
                                    </td>
                                    <td class="text-center">
                                        <span class="badge bg-<?= $r['is_active'] ? 'success' : 'secondary' ?>-subtle text-<?= $r['is_active'] ? 'success' : 'secondary' ?> rounded-pill">
                                            <?= $r['is_active'] ? 'Aktif' : 'Nonaktif' ?>
                                        </span>
                                    </td>
                                    <td class="text-center">
                                        <div class="d-inline-flex gap-1">
                                            <form action="<?= \App\Config\App::url('recurring/toggle/' . $r['id']) ?>" method="POST">
                                                <input type="hidden" name="_csrf_token" value="<?= \App\Helpers\Session::csrfToken() ?>">
                                                <button type="submit" class="btn btn-outline-secondary btn-sm p-1 rounded" title="<?= $r['is_active'] ? 'Nonaktifkan' : 'Aktifkan' ?>">
                                                    <i class="bi bi-power"></i>
                                                </button>
                                            </form>
                                            <form action="<?= \App\Config\App::url('recurring/delete/' . $r['id']) ?>" method="POST" onsubmit="return confirm('Hapus jadwal transaksi berulang ini?');">
                                                <input type="hidden" name="_csrf_token" value="<?= \App\Helpers\Session::csrfToken() ?>">
                                                <button type="submit" class="btn btn-outline-danger btn-sm p-1 rounded" title="Hapus">
                                                    <i class="bi bi-trash"></i>
                                                </button>
                                            </form>
                                        </div>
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

<!-- Modal Tambah Transaksi Berulang -->
<div class="modal fade" id="addRecurringModal" tabindex="-1">
    <div class="modal-dialog">
        <div class="modal-content border-0 shadow">
            <form action="<?= \App\Config\App::url('recurring/store') ?>" method="POST">
                <input type="hidden" name="_csrf_token" value="<?= \App\Helpers\Session::csrfToken() ?>">
                <div class="modal-header border-0 pb-0">
                    <h5 class="modal-title fw-bold">Buat Jadwal Transaksi Berulang</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body">
                    <div class="mb-3">
                        <label class="form-label small fw-semibold">Tipe Transaksi</label>
                        <select name="type" class="form-select" required>
                            <option value="expense">Pengeluaran Rutin (Langganan/Sewa/Cicilan)</option>
                            <option value="income">Pemasukan Rutin (Gaji/Bagi Hasil)</option>
                        </select>
                    </div>

                    <div class="mb-3">
                        <label class="form-label small fw-semibold">Nominal (Rupiah)</label>
                        <div class="input-group">
                            <span class="input-group-text bg-light fw-bold text-muted">Rp</span>
                            <input type="number" step="1000" min="1000" name="amount" class="form-control" placeholder="0" required>
                        </div>
                    </div>

                    <div class="mb-3">
                        <label class="form-label small fw-semibold">Akun Kas Rekening</label>
                        <select name="account_id" class="form-select">
                            <option value="">-- Pilih Akun Kas --</option>
                            <?php foreach ($accounts as $acc): ?>
                                <option value="<?= $acc['id'] ?>"><?= \App\Helpers\Format::sanitize($acc['name']) ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>

                    <div class="mb-3">
                        <label class="form-label small fw-semibold">Kategori</label>
                        <select name="category_id" class="form-select">
                            <option value="">-- Pilih Kategori --</option>
                            <?php foreach ($categories as $cat): ?>
                                <option value="<?= $cat['id'] ?>"><?= \App\Helpers\Format::sanitize($cat['name']) ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>

                    <div class="row g-2 mb-3">
                        <div class="col-6">
                            <label class="form-label small fw-semibold">Frekuensi Pengulangan</label>
                            <select name="frequency" class="form-select" required>
                                <option value="daily">Harian</option>
                                <option value="weekly">Mingguan</option>
                                <option value="monthly" selected>Bulanan</option>
                                <option value="yearly">Tahunan</option>
                            </select>
                        </div>
                        <div class="col-6">
                            <label class="form-label small fw-semibold">Mulai Tanggal</label>
                            <input type="date" name="start_date" class="form-control" value="<?= date('Y-m-d') ?>" required>
                        </div>
                    </div>

                    <div class="mb-3">
                        <label class="form-label small fw-semibold">Keterangan / Deskripsi</label>
                        <input type="text" name="description" class="form-control" placeholder="Contoh: Langganan Netflix / Gaji Bulanan">
                    </div>
                </div>
                <div class="modal-footer border-0 pt-0">
                    <button type="button" class="btn btn-light rounded-pill" data-bs-dismiss="modal">Batal</button>
                    <button type="submit" class="btn btn-primary rounded-pill px-4">Simpan Jadwal</button>
                </div>
            </form>
        </div>
    </div>
</div>
