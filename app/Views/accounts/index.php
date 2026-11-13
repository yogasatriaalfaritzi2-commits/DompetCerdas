<div class="row gy-4">
    <!-- Header Kelola Akun -->
    <div class="col-12">
        <div class="dc-card p-4">
            <div class="d-flex flex-column flex-md-row align-items-md-center justify-content-between gap-3">
                <div>
                    <h4 class="fw-bold mb-1">Akun Keuangan &amp; Dompet Kas</h4>
                    <p class="text-muted small mb-0">Kelola berbagai rekening bank, dompet fisik tunai, dan e-wallet Anda.</p>
                </div>
                <button type="button" class="btn btn-primary btn-sm px-3 rounded-pill fw-medium" data-bs-toggle="modal" data-bs-target="#addAccountModal">
                    <i class="bi bi-plus-circle me-1"></i> Tambah Akun Baru
                </button>
            </div>
        </div>
    </div>

    <!-- Ringkasan Saldo Akun -->
    <div class="col-12">
        <div class="row g-3">
            <?php foreach ($accounts as $acc): ?>
                <div class="col-sm-6 col-lg-4">
                    <div class="dc-card p-4 position-relative overflow-hidden <?= !$acc['is_active'] ? 'opacity-50' : '' ?>">
                        <div class="d-flex align-items-center justify-content-between mb-3">
                            <div class="d-flex align-items-center gap-2">
                                <span class="badge" style="background-color: <?= \App\Helpers\Format::sanitize($acc['color']) ?>; font-size: 1.1rem;">
                                    <i class="bi <?= \App\Helpers\Format::sanitize($acc['icon']) ?>"></i>
                                </span>
                                <div>
                                    <h6 class="fw-bold mb-0 text-dark"><?= \App\Helpers\Format::sanitize($acc['name']) ?></h6>
                                    <span class="text-muted" style="font-size: 0.75rem;">
                                        <?= \App\Helpers\Format::sanitize(!empty($acc['provider']) ? $acc['provider'] : \App\Models\Account::typeLabel($acc['type'])) ?>
                                        <?= !empty($acc['account_number']) ? ' &bull; ' . \App\Helpers\Format::sanitize($acc['account_number']) : '' ?>
                                    </span>
                                </div>
                            </div>
                            <div class="dropdown">
                                <button class="btn btn-sm btn-light border-0" type="button" data-bs-toggle="dropdown">
                                    <i class="bi bi-three-dots-vertical"></i>
                                </button>
                                <ul class="dropdown-menu dropdown-menu-end shadow-sm">
                                    <li>
                                        <button class="dropdown-item small" onclick="openEditModal(<?= htmlspecialchars(json_encode($acc), ENT_QUOTES, 'UTF-8') ?>)">
                                            <i class="bi bi-pencil me-2"></i> Ubah Akun
                                        </button>
                                    </li>
                                    <li><hr class="dropdown-divider"></li>
                                    <li>
                                        <form action="<?= \App\Config\App::url('accounts/delete/' . $acc['id']) ?>" method="POST" onsubmit="return confirm('Apakah Anda yakin ingin menghapus akun ini?');">
                                            <input type="hidden" name="_csrf_token" value="<?= \App\Helpers\Session::csrfToken() ?>">
                                            <button type="submit" class="dropdown-item small text-danger">
                                                <i class="bi bi-trash me-2"></i> Hapus / Nonaktifkan
                                            </button>
                                        </form>
                                    </li>
                                </ul>
                            </div>
                        </div>

                        <div class="mt-2">
                            <span class="text-muted small">Saldo Tersedia</span>
                            <h4 class="fw-bold text-dark mb-0"><?= \App\Helpers\Format::rupiah($acc['balance']) ?></h4>
                        </div>
                    </div>
                </div>
            <?php endforeach; ?>
        </div>
    </div>
</div>

<!-- Modal Tambah Akun -->
<div class="modal fade" id="addAccountModal" tabindex="-1">
    <div class="modal-dialog">
        <div class="modal-content border-0 shadow">
            <form action="<?= \App\Config\App::url('accounts/store') ?>" method="POST">
                <input type="hidden" name="_csrf_token" value="<?= \App\Helpers\Session::csrfToken() ?>">
                <div class="modal-header border-0 pb-0">
                    <h5 class="modal-title fw-bold">Tambah Akun Keuangan Baru</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body">
                    <div class="mb-3">
                        <label class="form-label small fw-semibold" for="add_type">Jenis Akun</label>
                        <select name="type" id="add_type" class="form-select" required>
                            <option value="bank">Rekening Bank</option>
                            <option value="cash">Uang Tunai (Cash)</option>
                            <option value="ewallet">E-Wallet</option>
                            <option value="investment">Investasi / Reksadana</option>
                            <option value="credit">Kartu Kredit / PayLater</option>
                        </select>
                    </div>
                    <div class="mb-3" id="add_provider_wrap">
                        <label class="form-label small fw-semibold" for="add_provider">Bank / Dompet / Penyedia</label>
                        <input type="text" name="provider" id="add_provider" class="form-control" list="add_provider_list" maxlength="50" autocomplete="off" placeholder="Ketik manual, contoh: BCA, DANA, OVO">
                        <datalist id="add_provider_list"></datalist>
                        <div class="form-text">Ketik nama bank / dompet sendiri atau pilih dari saran. Bisa juga DANA, OVO, dan e-wallet lainnya.</div>
                    </div>
                    <div class="mb-3">
                        <label class="form-label small fw-semibold" for="add_name">Nama Akun / Label</label>
                        <input type="text" name="name" id="add_name" class="form-control" placeholder="Otomatis mengikuti pilihan bank / dompet" required>
                    </div>
                    <div class="mb-3">
                        <label class="form-label small fw-semibold">Nomor Rekening / HP (Opsional)</label>
                        <input type="text" name="account_number" class="form-control" placeholder="Contoh: 1234567890">
                    </div>
                    <div class="mb-3">
                        <label class="form-label small fw-semibold">Saldo Awal (Rupiah)</label>
                        <input type="number" name="balance" step="100" class="form-control" value="0" required>
                    </div>
                    <div class="row g-2 mb-3">
                        <div class="col-6">
                            <label class="form-label small fw-semibold">Warna Label</label>
                            <input type="color" name="color" id="add_color" class="form-control form-control-color w-100" value="#0d6efd">
                        </div>
                        <div class="col-6">
                            <label class="form-label small fw-semibold">Ikon (Bootstrap Icon)</label>
                            <select name="icon" id="add_icon" class="form-select">
                                <option value="bi-wallet2">Dompet (bi-wallet2)</option>
                                <option value="bi-bank">Bank (bi-bank)</option>
                                <option value="bi-phone">Ponsel / E-Wallet (bi-phone)</option>
                                <option value="bi-cash">Uang Tunai (bi-cash)</option>
                                <option value="bi-credit-card">Kartu (bi-credit-card)</option>
                                <option value="bi-graph-up-arrow">Investasi (bi-graph-up-arrow)</option>
                            </select>
                        </div>
                    </div>
                </div>
                <div class="modal-footer border-0 pt-0">
                    <button type="button" class="btn btn-light rounded-pill" data-bs-dismiss="modal">Batal</button>
                    <button type="submit" class="btn btn-primary rounded-pill px-4">Simpan Akun</button>
                </div>
            </form>
        </div>
    </div>
</div>

<!-- Modal Edit Akun -->
<div class="modal fade" id="editAccountModal" tabindex="-1">
    <div class="modal-dialog">
        <div class="modal-content border-0 shadow">
            <form id="editAccountForm" method="POST">
                <input type="hidden" name="_csrf_token" value="<?= \App\Helpers\Session::csrfToken() ?>">
                <div class="modal-header border-0 pb-0">
                    <h5 class="modal-title fw-bold">Ubah Informasi Akun</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body">
                    <div class="mb-3">
                        <label class="form-label small fw-semibold" for="edit_type">Jenis Akun</label>
                        <select id="edit_type" name="type" class="form-select" required>
                            <option value="bank">Rekening Bank</option>
                            <option value="cash">Uang Tunai (Cash)</option>
                            <option value="ewallet">E-Wallet</option>
                            <option value="investment">Investasi / Reksadana</option>
                            <option value="credit">Kartu Kredit / PayLater</option>
                        </select>
                    </div>
                    <div class="mb-3" id="edit_provider_wrap">
                        <label class="form-label small fw-semibold" for="edit_provider">Bank / Dompet / Penyedia</label>
                        <input type="text" name="provider" id="edit_provider" class="form-control" list="edit_provider_list" maxlength="50" autocomplete="off" placeholder="Ketik manual, contoh: BCA, DANA, OVO">
                        <datalist id="edit_provider_list"></datalist>
                    </div>
                    <div class="mb-3">
                        <label class="form-label small fw-semibold" for="edit_name">Nama Akun</label>
                        <input type="text" id="edit_name" name="name" class="form-control" required>
                    </div>
                    <div class="mb-3">
                        <label class="form-label small fw-semibold">Nomor Rekening / HP</label>
                        <input type="text" id="edit_account_number" name="account_number" class="form-control">
                    </div>
                    <div class="row g-2 mb-3">
                        <div class="col-6">
                            <label class="form-label small fw-semibold">Warna</label>
                            <input type="color" id="edit_color" name="color" class="form-control form-control-color w-100">
                        </div>
                        <div class="col-6">
                            <label class="form-label small fw-semibold">Ikon</label>
                            <select id="edit_icon" name="icon" class="form-select">
                                <option value="bi-wallet2">Dompet (bi-wallet2)</option>
                                <option value="bi-bank">Bank (bi-bank)</option>
                                <option value="bi-phone">Ponsel / E-Wallet (bi-phone)</option>
                                <option value="bi-cash">Uang Tunai (bi-cash)</option>
                                <option value="bi-credit-card">Kartu (bi-credit-card)</option>
                                <option value="bi-graph-up-arrow">Investasi (bi-graph-up-arrow)</option>
                            </select>
                        </div>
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

<script>
const dcProviders = {
    bank: ['BCA', 'Bank Mandiri', 'BRI', 'BNI', 'BSI', 'BTN', 'CIMB Niaga', 'Permata Bank', 'Danamon', 'Bank Jago', 'SeaBank', 'Blu by BCA Digital'],
    cash: [],
    ewallet: ['GoPay', 'OVO', 'DANA', 'ShopeePay', 'LinkAja', 'AstraPay', 'iSaku'],
    investment: ['Bibit', 'Bareksa', 'Ajaib', 'Pluang', 'Stockbit', 'Nanovest'],
    credit: ['Kredivo', 'Shopee PayLater', 'Atome', 'Home Credit', 'Indodana']
};

const dcTypeMeta = {
    bank: { icon: 'bi-bank', color: '#0d6efd' },
    cash: { icon: 'bi-cash', color: '#198754' },
    ewallet: { icon: 'bi-phone', color: '#6f42c1' },
    investment: { icon: 'bi-graph-up-arrow', color: '#fd7e14' },
    credit: { icon: 'bi-credit-card', color: '#dc3545' }
};

const dcAllProviders = (function () {
    const seen = [];
    Object.keys(dcProviders).forEach(function (type) {
        dcProviders[type].forEach(function (provider) {
            if (seen.indexOf(provider) === -1) {
                seen.push(provider);
            }
        });
    });
    return seen;
})();

function dcSetProvider(prefix, type, selected) {
    const wrap = document.getElementById(prefix + '_provider_wrap');
    const input = document.getElementById(prefix + '_provider');
    const list = document.getElementById(prefix + '_provider_list');
    const primary = dcProviders[type] || [];
    const suggestions = primary.concat(dcAllProviders.filter(function (provider) {
        return primary.indexOf(provider) === -1;
    }));

    list.innerHTML = '';
    suggestions.forEach(function (provider) {
        const option = document.createElement('option');
        option.value = provider;
        list.appendChild(option);
    });

    wrap.classList.toggle('d-none', type === 'cash');
    input.value = type === 'cash' ? '' : (selected || '');
}

function dcProviderValue(prefix) {
    return document.getElementById(prefix + '_provider').value.trim();
}

(function initAddAccountForm() {
    const typeSelect = document.getElementById('add_type');
    const providerInput = document.getElementById('add_provider');
    const nameInput = document.getElementById('add_name');
    const iconSelect = document.getElementById('add_icon');
    const colorInput = document.getElementById('add_color');

    function fillAutoName() {
        if (nameInput.dataset.auto === '0') return;
        nameInput.value = dcProviderValue('add');
        nameInput.dataset.auto = '1';
    }

    dcSetProvider('add', typeSelect.value, '');
    nameInput.dataset.auto = '1';

    typeSelect.addEventListener('change', function () {
        const meta = dcTypeMeta[typeSelect.value];
        if (meta) {
            iconSelect.value = meta.icon;
            colorInput.value = meta.color;
        }
        dcSetProvider('add', typeSelect.value, '');
        if (nameInput.dataset.auto !== '0') {
            nameInput.value = '';
            nameInput.dataset.auto = '1';
        }
    });

    providerInput.addEventListener('input', fillAutoName);

    nameInput.addEventListener('input', function () {
        nameInput.dataset.auto = nameInput.value.trim() === '' ? '1' : '0';
    });
})();

(function initEditAccountForm() {
    const typeSelect = document.getElementById('edit_type');
    const iconSelect = document.getElementById('edit_icon');
    const colorInput = document.getElementById('edit_color');

    typeSelect.addEventListener('change', function () {
        const meta = dcTypeMeta[typeSelect.value];
        if (meta) {
            iconSelect.value = meta.icon;
            colorInput.value = meta.color;
        }
        dcSetProvider('edit', typeSelect.value, '');
    });
})();

function openEditModal(account) {
    document.getElementById('editAccountForm').action = '<?= \App\Config\App::url('accounts/update/') ?>' + account.id;
    const nameInput = document.getElementById('edit_name');
    nameInput.value = account.name;
    nameInput.dataset.auto = '0';
    document.getElementById('edit_type').value = account.type;
    dcSetProvider('edit', account.type, account.provider || '');
    document.getElementById('edit_account_number').value = account.account_number || '';
    document.getElementById('edit_color').value = account.color || '#0d6efd';
    document.getElementById('edit_icon').value = account.icon || 'bi-wallet2';

    bootstrap.Modal.getOrCreateInstance(document.getElementById('editAccountModal')).show();
}
</script>
