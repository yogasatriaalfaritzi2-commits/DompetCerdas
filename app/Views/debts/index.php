<?php
$typeLabels = ['debt' => 'Utang', 'receivable' => 'Piutang'];
$typeClasses = ['debt' => 'danger', 'receivable' => 'success'];
?>
<div class="row gy-4">
    <!-- Header -->
    <div class="col-12">
        <div class="dc-card p-4">
            <div class="d-flex flex-column flex-md-row align-items-md-center justify-content-between gap-3">
                <div>
                    <h4 class="fw-bold mb-1">Utang &amp; Piutang</h4>
                    <p class="text-muted small mb-0">Catat kewajiban dan piutang beserta cicilan serta tanggal jatuh temponya.</p>
                </div>
                <button type="button" class="btn btn-primary btn-sm px-3 rounded-pill fw-medium" data-bs-toggle="modal" data-bs-target="#addDebtModal">
                    <i class="bi bi-plus-circle me-1"></i> Catat Baru
                </button>
            </div>
        </div>
    </div>

    <!-- Ringkasan -->
    <div class="col-12">
        <div class="dc-card p-4">
            <div class="row gy-3">
                <div class="col-md-4">
                    <span class="text-muted small text-uppercase fw-semibold">Total Utang Berjalan</span>
                    <h3 class="fw-bold text-danger mb-0"><?= \App\Helpers\Format::rupiah($summary['debt']) ?></h3>
                </div>
                <div class="col-md-4">
                    <span class="text-muted small text-uppercase fw-semibold">Total Piutang Berjalan</span>
                    <h3 class="fw-bold text-success mb-0"><?= \App\Helpers\Format::rupiah($summary['receivable']) ?></h3>
                </div>
                <div class="col-md-4">
                    <span class="text-muted small text-uppercase fw-semibold">Catatan Jatuh Tempo</span>
                    <h3 class="fw-bold mb-0"><?= $summary['overdue'] ?></h3>
                    <span class="text-muted small">dari <?= $summary['active'] ?> catatan aktif</span>
                </div>
            </div>
        </div>
    </div>

    <!-- Daftar -->
    <div class="col-12">
        <div class="dc-card p-4">
            <div class="d-flex flex-wrap align-items-center justify-content-between gap-2 mb-3">
                <h5 class="fw-bold mb-0">Daftar Catatan</h5>
                <div class="btn-group btn-group-sm" role="group" aria-label="Filter jenis catatan">
                    <?php
                    $filters = ['' => 'Semua', 'debt' => 'Utang', 'receivable' => 'Piutang'];
                    foreach ($filters as $value => $label):
                        $isActive = $filter === $value;
                    ?>
                        <a href="<?= \App\Config\App::url('debts' . ($value !== '' ? '?type=' . $value : '')) ?>"
                           class="btn <?= $isActive ? 'btn-dark' : 'btn-outline-secondary' ?>">
                            <?= $label ?>
                        </a>
                    <?php endforeach; ?>
                </div>
            </div>

            <?php if (empty($debts)): ?>
                <div class="text-center py-5">
                    <?php if (!$has_debts): ?>
                        <div class="text-muted mb-3"><i class="bi bi-arrow-left-right fs-1"></i></div>
                        <h6 class="fw-semibold">Belum Ada Catatan Utang atau Piutang</h6>
                        <p class="text-muted small mb-3">Catat pinjaman yang harus dibayar atau uang yang harus Anda terima agar tidak terlewat.</p>
                        <button type="button" class="btn btn-primary btn-sm px-4 rounded-pill" data-bs-toggle="modal" data-bs-target="#addDebtModal">
                            <i class="bi bi-plus-lg me-1"></i> Catat Utang/Piutang
                        </button>
                    <?php else: ?>
                        <div class="text-muted mb-3"><i class="bi bi-filter fs-1"></i></div>
                        <h6 class="fw-semibold">Tidak Ada Catatan pada Filter Ini</h6>
                        <p class="text-muted small mb-3">Belum ada catatan <?= $filter === 'debt' ? 'utang' : 'piutang' ?> yang tersimpan.</p>
                        <a href="<?= \App\Config\App::url('debts') ?>" class="btn btn-outline-secondary btn-sm px-4 rounded-pill">Lihat Semua Catatan</a>
                    <?php endif; ?>
                </div>
            <?php else: ?>
                <div class="table-responsive">
                    <table class="table table-hover align-middle mb-0">
                        <thead class="table-light small text-muted">
                            <tr>
                                <th>Jenis</th>
                                <th>Pihak</th>
                                <th class="text-end">Total</th>
                                <th class="text-end">Dibayar</th>
                                <th class="text-end">Sisa</th>
                                <th>Jatuh Tempo</th>
                                <th>Status</th>
                                <th class="text-center" style="width: 170px;">Aksi</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($debts as $d): ?>
                                <tr>
                                    <td class="small text-<?= $typeClasses[$d['type']] ?> fw-semibold" style="white-space: nowrap;">
                                        <?= $typeLabels[$d['type']] ?>
                                    </td>
                                    <td>
                                        <strong class="d-block text-dark"><?= \App\Helpers\Format::sanitize($d['counterparty']) ?></strong>
                                        <?php if (!empty($d['description'])): ?>
                                            <span class="small text-muted"><?= \App\Helpers\Format::sanitize($d['description']) ?></span>
                                        <?php endif; ?>
                                    </td>
                                    <td class="text-end fw-semibold text-dark" style="white-space: nowrap;">
                                        <?= \App\Helpers\Format::rupiah($d['amount']) ?>
                                    </td>
                                    <td class="text-end small text-muted" style="white-space: nowrap;">
                                        <?= \App\Helpers\Format::rupiah($d['paid_amount']) ?>
                                    </td>
                                    <td class="text-end fw-bold text-dark" style="white-space: nowrap;">
                                        <?= \App\Helpers\Format::rupiah($d['remaining']) ?>
                                    </td>
                                    <td class="small" style="white-space: nowrap;">
                                        <?= !empty($d['due_date']) ? \App\Helpers\Format::tanggalIndo($d['due_date']) : '<span class="text-muted">&mdash;</span>' ?>
                                    </td>
                                    <td class="small" style="white-space: nowrap;">
                                        <?php if ($d['status'] === 'paid'): ?>
                                            <span class="text-success"><i class="bi bi-check-circle me-1"></i><?= $d['status_label'] ?></span>
                                        <?php elseif ($d['status'] === 'overdue'): ?>
                                            <span class="text-danger"><i class="bi bi-exclamation-circle me-1"></i><?= $d['status_label'] ?></span>
                                        <?php else: ?>
                                            <span class="text-secondary"><?= $d['status_label'] ?></span>
                                        <?php endif; ?>
                                    </td>
                                    <td class="text-center">
                                        <div class="d-inline-flex flex-wrap justify-content-center gap-1">
                                            <?php if ($d['status'] !== 'paid'): ?>
                                                <button type="button" class="btn btn-outline-success btn-sm p-1 px-2 rounded" title="Catat Pembayaran" onclick="openPayModal(<?= (int)$d['id'] ?>)">
                                                    <i class="bi bi-cash-coin"></i>
                                                </button>
                                            <?php endif; ?>
                                            <?php if (!empty($payments_by_debt[$d['id']])): ?>
                                                <button type="button" class="btn btn-outline-secondary btn-sm p-1 px-2 rounded" title="Riwayat Pembayaran" onclick="openHistoryModal(<?= (int)$d['id'] ?>)">
                                                    <i class="bi bi-clock-history"></i>
                                                </button>
                                            <?php endif; ?>
                                            <button type="button" class="btn btn-outline-secondary btn-sm p-1 px-2 rounded" title="Ubah Catatan" onclick="openEditModal(<?= (int)$d['id'] ?>)">
                                                <i class="bi bi-pencil"></i>
                                            </button>
                                            <form action="<?= \App\Config\App::url('debts/delete/' . $d['id']) ?>" method="POST" onsubmit="return confirm('Hapus catatan ini beserta riwayat pembayarannya?');">
                                                <input type="hidden" name="_csrf_token" value="<?= \App\Helpers\Session::csrfToken() ?>">
                                                <button type="submit" class="btn btn-outline-danger btn-sm p-1 px-2 rounded" title="Hapus">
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

<!-- Modal Tambah Catatan -->
<div class="modal fade" id="addDebtModal" tabindex="-1">
    <div class="modal-dialog">
        <div class="modal-content border-0 shadow">
            <form action="<?= \App\Config\App::url('debts/store') ?>" method="POST">
                <input type="hidden" name="_csrf_token" value="<?= \App\Helpers\Session::csrfToken() ?>">
                <div class="modal-header border-0 pb-0">
                    <h5 class="modal-title fw-bold">Catat Utang / Piutang</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body">
                    <div class="mb-3">
                        <label class="form-label small fw-semibold">Jenis Catatan</label>
                        <select name="type" class="form-select" required>
                            <option value="debt">Utang (saya harus membayar)</option>
                            <option value="receivable">Piutang (saya harus menerima)</option>
                        </select>
                    </div>
                    <div class="mb-3">
                        <label class="form-label small fw-semibold">Nama Pihak</label>
                        <input type="text" name="counterparty" class="form-control" maxlength="100" placeholder="Contoh: Koperasi / Budi" required>
                    </div>
                    <div class="mb-3">
                        <label class="form-label small fw-semibold">Nominal (Rupiah)</label>
                        <div class="input-group">
                            <span class="input-group-text bg-light fw-bold text-muted">Rp</span>
                            <input type="number" name="amount" step="any" min="1" class="form-control" placeholder="0" required>
                        </div>
                    </div>
                    <div class="mb-3">
                        <label class="form-label small fw-semibold">Jatuh Tempo <span class="text-muted fw-normal">(opsional)</span></label>
                        <input type="date" name="due_date" class="form-control">
                    </div>
                    <div class="mb-0">
                        <label class="form-label small fw-semibold">Keterangan <span class="text-muted fw-normal">(opsional)</span></label>
                        <input type="text" name="description" class="form-control" maxlength="255" placeholder="Contoh: Pinjaman modal usaha">
                    </div>
                </div>
                <div class="modal-footer border-0 pt-0">
                    <button type="button" class="btn btn-light rounded-pill" data-bs-dismiss="modal">Batal</button>
                    <button type="submit" class="btn btn-primary rounded-pill px-4">Simpan</button>
                </div>
            </form>
        </div>
    </div>
</div>

<!-- Modal Ubah Catatan -->
<div class="modal fade" id="editDebtModal" tabindex="-1">
    <div class="modal-dialog">
        <div class="modal-content border-0 shadow">
            <form id="editDebtForm" method="POST">
                <input type="hidden" name="_csrf_token" value="<?= \App\Helpers\Session::csrfToken() ?>">
                <div class="modal-header border-0 pb-0">
                    <h5 class="modal-title fw-bold">Ubah Catatan</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body">
                    <div class="mb-3">
                        <label class="form-label small fw-semibold">Jenis Catatan</label>
                        <select name="type" id="edit_type" class="form-select" required>
                            <option value="debt">Utang (saya harus membayar)</option>
                            <option value="receivable">Piutang (saya harus menerima)</option>
                        </select>
                    </div>
                    <div class="mb-3">
                        <label class="form-label small fw-semibold">Nama Pihak</label>
                        <input type="text" name="counterparty" id="edit_counterparty" class="form-control" maxlength="100" required>
                    </div>
                    <div class="mb-3">
                        <label class="form-label small fw-semibold">Nominal (Rupiah)</label>
                        <div class="input-group">
                            <span class="input-group-text bg-light fw-bold text-muted">Rp</span>
                            <input type="number" name="amount" id="edit_amount" step="any" min="1" class="form-control" required>
                        </div>
                    </div>
                    <div class="mb-3">
                        <label class="form-label small fw-semibold">Jatuh Tempo <span class="text-muted fw-normal">(opsional)</span></label>
                        <input type="date" name="due_date" id="edit_due_date" class="form-control">
                    </div>
                    <div class="mb-0">
                        <label class="form-label small fw-semibold">Keterangan <span class="text-muted fw-normal">(opsional)</span></label>
                        <input type="text" name="description" id="edit_description" class="form-control" maxlength="255">
                    </div>
                </div>
                <div class="modal-footer border-0 pt-0">
                    <button type="button" class="btn btn-light rounded-pill" data-bs-dismiss="modal">Batal</button>
                    <button type="submit" class="btn btn-primary rounded-pill px-4">Simpan Perubahan</button>
                </div>
            </form>
        </div>
    </div>
</div>

<!-- Modal Pembayaran -->
<div class="modal fade" id="payDebtModal" tabindex="-1">
    <div class="modal-dialog">
        <div class="modal-content border-0 shadow">
            <form id="payDebtForm" method="POST">
                <input type="hidden" name="_csrf_token" value="<?= \App\Helpers\Session::csrfToken() ?>">
                <div class="modal-header border-0 pb-0">
                    <h5 class="modal-title fw-bold" id="pay_modal_title">Catat Pembayaran</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body">
                    <p class="text-muted small mb-3" id="pay_modal_remaining"></p>
                    <div class="mb-3">
                        <label class="form-label small fw-semibold">Nominal Pembayaran (Rupiah)</label>
                        <div class="input-group">
                            <span class="input-group-text bg-light fw-bold text-muted">Rp</span>
                            <input type="number" name="amount" id="pay_amount" step="any" min="1" class="form-control" required>
                        </div>
                    </div>
                    <div class="mb-3">
                        <label class="form-label small fw-semibold">Tanggal Pembayaran</label>
                        <input type="date" name="payment_date" id="pay_date" class="form-control" value="<?= date('Y-m-d') ?>" required>
                    </div>
                    <div class="mb-0">
                        <label class="form-label small fw-semibold">Catatan <span class="text-muted fw-normal">(opsional)</span></label>
                        <input type="text" name="notes" class="form-control" maxlength="255" placeholder="Contoh: Cicilan pertama">
                    </div>
                    <p class="text-muted small mt-3 mb-0">Pembayaran dicatat sebagai riwayat dan tidak mengubah saldo dompet.</p>
                </div>
                <div class="modal-footer border-0 pt-0">
                    <button type="button" class="btn btn-light rounded-pill" data-bs-dismiss="modal">Batal</button>
                    <button type="submit" class="btn btn-success rounded-pill px-4">Simpan Pembayaran</button>
                </div>
            </form>
        </div>
    </div>
</div>

<!-- Modal Riwayat Pembayaran -->
<div class="modal fade" id="historyDebtModal" tabindex="-1">
    <div class="modal-dialog modal-dialog-scrollable">
        <div class="modal-content border-0 shadow">
            <div class="modal-header border-0 pb-0">
                <h5 class="modal-title fw-bold" id="history_modal_title">Riwayat Pembayaran</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body">
                <div id="history_list"></div>
            </div>
            <div class="modal-footer border-0 pt-0">
                <button type="button" class="btn btn-light rounded-pill" data-bs-dismiss="modal">Tutup</button>
            </div>
        </div>
    </div>
</div>

<script>
const dcDebts = <?= json_encode(array_column($debts, null, 'id'), JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT) ?>;
const dcDebtPayments = <?= json_encode($payments_by_debt, JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT) ?>;
const dcCurrency = new Intl.NumberFormat('id-ID', { style: 'currency', currency: 'IDR', maximumFractionDigits: 2 });

function formatDate(value) {
    if (!value) return '—';
    const parts = value.split('-');
    return new Date(Number(parts[0]), Number(parts[1]) - 1, Number(parts[2]))
        .toLocaleDateString('id-ID', { day: 'numeric', month: 'long', year: 'numeric' });
}

function openEditModal(id) {
    const debt = dcDebts[id];
    if (!debt) return;

    document.getElementById('editDebtForm').action = '<?= \App\Config\App::url('debts/update/') ?>' + id;
    document.getElementById('edit_type').value = debt.type;
    document.getElementById('edit_counterparty').value = debt.counterparty;
    document.getElementById('edit_amount').value = debt.amount;
    document.getElementById('edit_due_date').value = debt.due_date || '';
    document.getElementById('edit_description').value = debt.description || '';

    new bootstrap.Modal(document.getElementById('editDebtModal')).show();
}

function openPayModal(id) {
    const debt = dcDebts[id];
    if (!debt) return;

    const remaining = Number(debt.remaining);

    document.getElementById('payDebtForm').action = '<?= \App\Config\App::url('debts/pay/') ?>' + id;
    document.getElementById('pay_modal_title').innerText = 'Catat Pembayaran: ' + debt.counterparty;
    document.getElementById('pay_modal_remaining').innerText =
        'Sisa ' + (debt.type === 'debt' ? 'utang' : 'piutang') + ' saat ini ' + dcCurrency.format(remaining) + '.';

    const amountInput = document.getElementById('pay_amount');
    amountInput.max = remaining;
    amountInput.value = remaining;
    document.getElementById('pay_date').value = new Date().toISOString().slice(0, 10);

    new bootstrap.Modal(document.getElementById('payDebtModal')).show();
}

function openHistoryModal(id) {
    const debt = dcDebts[id];
    if (!debt) return;

    document.getElementById('history_modal_title').innerText = 'Riwayat Pembayaran: ' + debt.counterparty;

    const container = document.getElementById('history_list');
    container.replaceChildren();

    const payments = dcDebtPayments[id] || [];
    if (payments.length === 0) {
        const empty = document.createElement('p');
        empty.className = 'text-muted small mb-0';
        empty.textContent = 'Belum ada pembayaran yang dicatat.';
        container.appendChild(empty);
        new bootstrap.Modal(document.getElementById('historyDebtModal')).show();
        return;
    }

    const list = document.createElement('div');
    list.className = 'list-group list-group-flush';

    payments.forEach(function (payment) {
        const item = document.createElement('div');
        item.className = 'list-group-item px-0 py-2 d-flex justify-content-between align-items-start gap-3';

        const info = document.createElement('div');
        const date = document.createElement('strong');
        date.className = 'd-block small text-dark';
        date.textContent = formatDate(payment.payment_date);
        info.appendChild(date);

        if (payment.notes) {
            const notes = document.createElement('span');
            notes.className = 'text-muted small';
            notes.textContent = payment.notes;
            info.appendChild(notes);
        }

        const amount = document.createElement('span');
        amount.className = 'fw-semibold text-dark small text-nowrap';
        amount.textContent = dcCurrency.format(Number(payment.amount));

        item.appendChild(info);
        item.appendChild(amount);
        list.appendChild(item);
    });

    container.appendChild(list);
    new bootstrap.Modal(document.getElementById('historyDebtModal')).show();
}
</script>
