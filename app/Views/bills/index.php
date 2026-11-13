<div class="row gy-4">
    <!-- Header & Tombol Tambah Tagihan -->
    <div class="col-12">
        <div class="dc-card p-4">
            <div class="d-flex flex-column flex-md-row align-items-md-center justify-content-between gap-3">
                <div>
                    <h4 class="fw-bold mb-1">Pengingat Tagihan &amp; Pembayaran</h4>
                    <p class="text-muted small mb-0">Jangan sampai terlewat tanggal jatuh tempo listrik, sewa, internet, dan langganan Anda.</p>
                </div>
                <button type="button" class="btn btn-primary btn-sm px-3 rounded-pill fw-medium" data-bs-toggle="modal" data-bs-target="#addBillModal">
                    <i class="bi bi-plus-circle me-1"></i> Tambah Tagihan Baru
                </button>
            </div>
        </div>
    </div>

    <!-- Ringkasan Tagihan Belum Dibayar -->
    <div class="col-12">
        <div class="dc-card p-4">
            <div class="row align-items-center gy-3">
                <div class="col-md-6">
                    <span class="text-muted small text-uppercase fw-semibold">Total Tagihan Tertunda</span>
                    <h3 class="fw-bold text-danger mb-0"><?= \App\Helpers\Format::rupiah($unpaid_total) ?></h3>
                </div>
                <div class="col-md-6 text-md-end">
                    <span class="badge bg-warning bg-opacity-25 text-dark border border-warning px-3 py-2 rounded-pill fs-6">
                        <i class="bi bi-exclamation-triangle me-1 text-danger"></i> <?= $unpaid_count ?> Tagihan Menunggu Pembayaran
                    </span>
                </div>
            </div>
        </div>
    </div>

    <!-- Tabel Daftar Tagihan -->
    <div class="col-12">
        <div class="dc-card p-4">
            <?php if (empty($bills)): ?>
                <div class="text-center py-5">
                    <div class="text-muted mb-3"><i class="bi bi-receipt-cutoff fs-1"></i></div>
                    <h6 class="fw-semibold">Belum Ada Pengingat Tagihan</h6>
                    <p class="text-muted small mb-3">Catat jadwal tagihan rutin agar pengeluaran Anda selalu terkontrol.</p>
                    <button type="button" class="btn btn-primary btn-sm px-4 rounded-pill" data-bs-toggle="modal" data-bs-target="#addBillModal">
                        <i class="bi bi-plus-lg me-1"></i> Tambah Tagihan
                    </button>
                </div>
            <?php else: ?>
                <div class="table-responsive">
                    <table class="table table-hover align-middle mb-0">
                        <thead class="table-light small text-muted">
                            <tr>
                                <th>Nama Tagihan</th>
                                <th>Kategori</th>
                                <th>Jatuh Tempo</th>
                                <th>Frekuensi</th>
                                <th class="text-end">Nominal</th>
                                <th class="text-center">Status</th>
                                <th class="text-center" style="width: 140px;">Aksi</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($bills as $b): ?>
                                <tr>
                                    <td>
                                        <strong class="d-block text-dark"><?= \App\Helpers\Format::sanitize($b['name']) ?></strong>
                                        <span class="small text-muted">Pengingat: <?= $b['reminder_days'] ?> hari sebelum</span>
                                    </td>
                                    <td class="small">
                                        <span class="badge bg-light text-dark border">
                                            <?= \App\Helpers\Format::sanitize($b['category_name'] ?? 'Umum') ?>
                                        </span>
                                    </td>
                                    <td class="small" style="white-space: nowrap;">
                                        <?= \App\Helpers\Format::tanggalIndo($b['due_date']) ?>
                                    </td>
                                    <td class="small text-capitalize text-muted">
                                        <?= $b['frequency'] ?>
                                    </td>
                                    <td class="text-end fw-bold text-dark">
                                        <?= \App\Helpers\Format::rupiah($b['amount']) ?>
                                    </td>
                                    <td class="text-center">
                                        <?php if ($b['status'] === 'paid'): ?>
                                            <span class="badge bg-success-subtle text-success border border-success-subtle rounded-pill">
                                                <i class="bi bi-check-circle me-1"></i> Lunas
                                            </span>
                                        <?php elseif ($b['status'] === 'overdue'): ?>
                                            <span class="badge bg-danger-subtle text-danger border border-danger-subtle rounded-pill">
                                                <i class="bi bi-exclamation-octagon me-1"></i> Terlewat
                                            </span>
                                        <?php else: ?>
                                            <span class="badge bg-warning-subtle text-warning border border-warning-subtle rounded-pill">
                                                <i class="bi bi-hourglass-split me-1"></i> Belum Lunas
                                            </span>
                                        <?php endif; ?>
                                    </td>
                                    <td class="text-center">
                                        <div class="d-inline-flex gap-1">
                                            <?php if ($b['status'] !== 'paid'): ?>
                                                <button type="button" class="btn btn-outline-success btn-sm p-1 px-2 rounded" title="Bayar Tagihan" onclick="openPayModal(<?= htmlspecialchars(json_encode($b), ENT_QUOTES, 'UTF-8') ?>)">
                                                    <i class="bi bi-cash-stack"></i> Bayar
                                                </button>
                                            <?php endif; ?>
                                            <form action="<?= \App\Config\App::url('bills/delete/' . $b['id']) ?>" method="POST" onsubmit="return confirm('Hapus pengingat tagihan ini?');">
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

<!-- Modal Tambah Tagihan -->
<div class="modal fade" id="addBillModal" tabindex="-1">
    <div class="modal-dialog">
        <div class="modal-content border-0 shadow">
            <form action="<?= \App\Config\App::url('bills/store') ?>" method="POST">
                <input type="hidden" name="_csrf_token" value="<?= \App\Helpers\Session::csrfToken() ?>">
                <div class="modal-header border-0 pb-0">
                    <h5 class="modal-title fw-bold">Tambah Pengingat Tagihan Baru</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body">
                    <div class="mb-3">
                        <label class="form-label small fw-semibold">Nama Tagihan</label>
                        <input type="text" name="name" class="form-control" placeholder="Contoh: Tagihan Listrik PLN / Wifi Indihome" required>
                    </div>

                    <div class="mb-3">
                        <label class="form-label small fw-semibold">Nominal Tagihan (Rupiah)</label>
                        <div class="input-group">
                            <span class="input-group-text bg-light fw-bold text-muted">Rp</span>
                            <input type="number" step="1000" min="1000" name="amount" class="form-control" placeholder="0" required>
                        </div>
                    </div>

                    <div class="mb-3">
                        <label class="form-label small fw-semibold">Kategori Pengeluaran</label>
                        <select name="category_id" class="form-select">
                            <option value="">-- Pilih Kategori --</option>
                            <?php foreach ($categories as $cat): ?>
                                <option value="<?= $cat['id'] ?>"><?= \App\Helpers\Format::sanitize($cat['name']) ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>

                    <div class="row g-2 mb-3">
                        <div class="col-6">
                            <label class="form-label small fw-semibold">Tanggal Jatuh Tempo</label>
                            <input type="date" name="due_date" class="form-control" required>
                        </div>
                        <div class="col-6">
                            <label class="form-label small fw-semibold">Frekuensi</label>
                            <select name="frequency" class="form-select">
                                <option value="monthly">Bulanan</option>
                                <option value="once">Sekali Bayar</option>
                                <option value="yearly">Tahunan</option>
                            </select>
                        </div>
                    </div>

                    <div class="mb-3">
                        <label class="form-label small fw-semibold">Kirim Pengingat Berapa Hari Sebelumnya?</label>
                        <select name="reminder_days" class="form-select">
                            <option value="1">1 Hari sebelumnya</option>
                            <option value="3" selected>3 Hari sebelumnya</option>
                            <option value="5">5 Hari sebelumnya</option>
                            <option value="7">7 Hari sebelumnya</option>
                        </select>
                    </div>
                </div>
                <div class="modal-footer border-0 pt-0">
                    <button type="button" class="btn btn-light rounded-pill" data-bs-dismiss="modal">Batal</button>
                    <button type="submit" class="btn btn-primary rounded-pill px-4">Simpan Tagihan</button>
                </div>
            </form>
        </div>
    </div>
</div>

<!-- Modal Bayar Tagihan -->
<div class="modal fade" id="payBillModal" tabindex="-1">
    <div class="modal-dialog">
        <div class="modal-content border-0 shadow">
            <form id="payBillForm" method="POST">
                <input type="hidden" name="_csrf_token" value="<?= \App\Helpers\Session::csrfToken() ?>">
                <div class="modal-header border-0 pb-0">
                    <h5 class="modal-title fw-bold" id="pay_modal_title">Bayar Tagihan</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body">
                    <p class="text-muted small mb-3">
                        Pilih rekening dompet kas yang digunakan untuk membayar tagihan ini. Saldo rekening akan langsung dipotong dan transaksi pengeluaran otomatis tercatat.
                    </p>
                    <div class="mb-3">
                        <label class="form-label small fw-semibold">Pilih Akun Pembayaran</label>
                        <select name="account_id" class="form-select">
                            <option value="">-- Tandai Lunas Saja (Tanpa Potong Saldo) --</option>
                            <?php foreach ($accounts as $acc): ?>
                                <option value="<?= $acc['id'] ?>">
                                    <?= \App\Helpers\Format::sanitize($acc['name']) ?> (Saldo: <?= \App\Helpers\Format::rupiah($acc['balance']) ?>)
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                </div>
                <div class="modal-footer border-0 pt-0">
                    <button type="button" class="btn btn-light rounded-pill" data-bs-dismiss="modal">Batal</button>
                    <button type="submit" class="btn btn-success rounded-pill px-4">Konfirmasi Pembayaran</button>
                </div>
            </form>
        </div>
    </div>
</div>

<script>
function openPayModal(bill) {
    document.getElementById('payBillForm').action = '<?= \App\Config\App::url('bills/pay/') ?>' + bill.id;
    document.getElementById('pay_modal_title').innerText = 'Bayar Tagihan: ' + bill.name;
    const modal = new bootstrap.Modal(document.getElementById('payBillModal'));
    modal.show();
}
</script>
