<div class="row justify-content-center py-4">
    <div class="col-md-8 col-lg-6">
        <div class="dc-card p-4 p-md-5">
            <div class="d-flex align-items-center justify-content-between mb-4">
                <h4 class="fw-bold mb-0">Catat Transaksi Baru</h4>
                <a href="<?= \App\Config\App::url('transactions') ?>" class="btn btn-outline-secondary btn-sm rounded-pill">
                    <i class="bi bi-arrow-left me-1"></i> Kembali
                </a>
            </div>

            <form action="<?= \App\Config\App::url('transactions/store') ?>" method="POST" id="transactionForm">
                <input type="hidden" name="_csrf_token" value="<?= \App\Helpers\Session::csrfToken() ?>">

                <!-- Pilihan Tipe Transaksi -->
                <div class="mb-3">
                    <label class="form-label small fw-semibold">Tipe Transaksi</label>
                    <div class="btn-group w-100" role="group">
                        <input type="radio" class="btn-check" name="type" id="type_expense" value="expense" checked onchange="filterCategoryByType('expense')">
                        <label class="btn btn-outline-danger py-2 fw-medium" for="type_expense">
                            <i class="bi bi-arrow-up-right me-1"></i> Pengeluaran
                        </label>

                        <input type="radio" class="btn-check" name="type" id="type_income" value="income" onchange="filterCategoryByType('income')">
                        <label class="btn btn-outline-success py-2 fw-medium" for="type_income">
                            <i class="bi bi-arrow-down-left me-1"></i> Pemasukan
                        </label>
                    </div>
                </div>

                <!-- Nominal Transaksi -->
                <div class="mb-3">
                    <label for="amount" class="form-label small fw-semibold">Nominal (Rupiah)</label>
                    <div class="input-group">
                        <span class="input-group-text bg-light fw-bold text-muted">Rp</span>
                        <input type="number" step="1" min="1" class="form-control form-control-lg fw-bold text-dark" id="amount" name="amount" placeholder="0" required autofocus>
                    </div>
                    <div class="form-text small text-muted">Masukkan nominal positif tanpa titik/koma.</div>
                </div>

                <!-- Tanggal Transaksi -->
                <div class="mb-3">
                    <label for="transaction_date" class="form-label small fw-semibold">Tanggal Transaksi</label>
                    <input type="date" class="form-control" id="transaction_date" name="transaction_date" value="<?= date('Y-m-d') ?>" required>
                </div>

                <!-- Pilihan Akun / Rekening -->
                <div class="mb-3">
                    <label for="account_id" class="form-label small fw-semibold">Sumber Akun / Dompet Kas</label>
                    <select class="form-select" id="account_id" name="account_id" required>
                        <option value="">-- Pilih Akun --</option>
                        <?php foreach ($accounts as $acc): ?>
                            <option value="<?= $acc['id'] ?>">
                                <?= \App\Helpers\Format::sanitize($acc['name']) ?> (Saldo: <?= \App\Helpers\Format::rupiah($acc['balance']) ?>)
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>

                <!-- Pilihan Kategori -->
                <div class="mb-3">
                    <label for="category_id" class="form-label small fw-semibold d-flex justify-content-between align-items-center">
                        <span>Kategori</span>
                        <a href="<?= \App\Config\App::url('profile') ?>#kategori" class="text-decoration-none fw-normal">+ Kelola kategori</a>
                    </label>
                    <select class="form-select" id="category_id" name="category_id" required>
                        <option value="">-- Pilih Kategori --</option>
                        <?php foreach ($categories as $cat): ?>
                            <option value="<?= $cat['id'] ?>" data-type="<?= $cat['type'] ?>">
                                <?= \App\Helpers\Format::sanitize($cat['name']) ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>

                <!-- Metode Pembayaran -->
                <div class="mb-3">
                    <label for="payment_method" class="form-label small fw-semibold">Metode Pembayaran</label>
                    <select class="form-select" id="payment_method" name="payment_method">
                        <option value="cash">Tunai (Cash)</option>
                        <option value="transfer">Transfer Bank</option>
                        <option value="qris">QRIS / E-Wallet</option>
                        <option value="card">Kartu Debit / Kredit</option>
                    </select>
                </div>

                <!-- Catatan / Keterangan -->
                <div class="mb-4">
                    <label for="description" class="form-label small fw-semibold">Catatan / Deskripsi (Opsional)</label>
                    <textarea class="form-control" id="description" name="description" rows="2" placeholder="Contoh: Makan siang bersama rekan kantor"></textarea>
                </div>

                <button type="submit" class="btn btn-primary w-100 py-2 rounded-pill fw-medium shadow-sm">
                    <i class="bi bi-check-circle me-1"></i> Simpan Transaksi
                </button>
            </form>
        </div>
    </div>
</div>

<!-- Modal konfirmasi sebelum menyimpan transaksi -->
<div class="modal fade" id="transactionConfirmModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog">
        <div class="modal-content border-0 shadow">
            <div class="modal-header border-0">
                <h5 class="modal-title fw-bold">Konfirmasi Transaksi</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Tutup"></button>
            </div>
            <div class="modal-body p-4">
                <p class="small text-muted mb-3">Periksa kembali detail transaksi sebelum disimpan.</p>
                <table class="table table-sm mb-0">
                    <tbody>
                        <tr><td class="small text-muted">Tipe</td><td class="small fw-semibold" id="cfmType">-</td></tr>
                        <tr><td class="small text-muted">Nominal</td><td class="small fw-bold text-dark" id="cfmAmount">-</td></tr>
                        <tr><td class="small text-muted">Tanggal</td><td class="small" id="cfmDate">-</td></tr>
                        <tr><td class="small text-muted">Akun</td><td class="small" id="cfmAccount">-</td></tr>
                        <tr><td class="small text-muted">Kategori</td><td class="small" id="cfmCategory">-</td></tr>
                        <tr><td class="small text-muted">Metode</td><td class="small" id="cfmMethod">-</td></tr>
                        <tr><td class="small text-muted">Catatan</td><td class="small" id="cfmNote">-</td></tr>
                    </tbody>
                </table>
            </div>
            <div class="modal-footer border-0 pt-0">
                <button type="button" class="btn btn-light rounded-pill" data-bs-dismiss="modal">Batal</button>
                <button type="button" class="btn btn-primary rounded-pill px-4" id="confirmSaveBtn">
                    <i class="bi bi-check-circle me-1"></i> Simpan Transaksi
                </button>
            </div>
        </div>
    </div>
</div>

<script>
function filterCategoryByType(selectedType) {
    const select = document.getElementById('category_id');
    const options = select.querySelectorAll('option');
    options.forEach(opt => {
        if (!opt.value) return;
        const type = opt.getAttribute('data-type');
        if (type === selectedType) {
            opt.style.display = '';
        } else {
            opt.style.display = 'none';
        }
    });
    select.value = '';
}
document.addEventListener('DOMContentLoaded', () => {
    filterCategoryByType('expense');

    const form = document.getElementById('transactionForm');
    const modalEl = document.getElementById('transactionConfirmModal');
    const modal = new bootstrap.Modal(modalEl);
    const rupiah = n => 'Rp ' + Number(n).toLocaleString('id-ID');
    const selectedText = sel => sel.options[sel.selectedIndex] ? sel.options[sel.selectedIndex].text.trim() : '-';

    // Validasi native (required/min/step) berjalan lebih dulu; event submit hanya
    // terpanggil bila form sudah valid. Cegah submit langsung, tampilkan konfirmasi.
    form.addEventListener('submit', e => {
        e.preventDefault();
        const type = form.querySelector('input[name="type"]:checked');
        document.getElementById('cfmType').textContent = type ? (type.value === 'income' ? 'Pemasukan' : 'Pengeluaran') : '-';
        document.getElementById('cfmAmount').textContent = rupiah(form.amount.value || 0);
        document.getElementById('cfmDate').textContent = form.transaction_date.value || '-';
        document.getElementById('cfmAccount').textContent = selectedText(form.account_id);
        document.getElementById('cfmCategory').textContent = selectedText(form.category_id);
        document.getElementById('cfmMethod').textContent = selectedText(form.payment_method);
        document.getElementById('cfmNote').textContent = form.description.value.trim() || '-';
        modal.show();
    });

    document.getElementById('confirmSaveBtn').addEventListener('click', () => {
        modal.hide();
        form.submit();
    });
});
</script>
