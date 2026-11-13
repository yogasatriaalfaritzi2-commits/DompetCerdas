<div class="row gy-4">
    <!-- Header Halaman & Tombol Aksi -->
    <div class="col-12">
        <div class="dc-card p-4">
            <div class="d-flex flex-column flex-md-row align-items-md-center justify-content-between gap-3">
                <div>
                    <h4 class="fw-bold mb-1">Riwayat Transaksi Keuangan</h4>
                    <p class="text-muted small mb-0">Kelola dan pantau seluruh pemasukan dan pengeluaran Anda.</p>
                </div>
                <div class="d-flex gap-2">
                    <a href="<?= \App\Config\App::url('transactions/create') ?>" class="btn btn-primary btn-sm px-3 rounded-pill fw-medium">
                        <i class="bi bi-plus-circle me-1"></i> Tambah Transaksi
                    </a>
                </div>
            </div>
        </div>
    </div>

    <!-- Filter & Pencarian Transaksi -->
    <div class="col-12">
        <div class="dc-card p-4">
            <form action="<?= \App\Config\App::url('transactions') ?>" method="GET" class="row g-3 align-items-end">
                <div class="col-md-3">
                    <label class="form-label small fw-semibold">Pencarian Catatan</label>
                    <div class="input-group input-group-sm">
                        <span class="input-group-text bg-light"><i class="bi bi-search"></i></span>
                        <input type="text" name="search" class="form-control" placeholder="Cari deskripsi..." value="<?= \App\Helpers\Format::sanitize($filters['search'] ?? '') ?>">
                    </div>
                </div>

                <div class="col-sm-6 col-md-2">
                    <label class="form-label small fw-semibold">Tipe</label>
                    <select name="type" class="form-select form-select-sm">
                        <option value="">Semua Tipe</option>
                        <option value="income" <?= ($filters['type'] ?? '') === 'income' ? 'selected' : '' ?>>Pemasukan</option>
                        <option value="expense" <?= ($filters['type'] ?? '') === 'expense' ? 'selected' : '' ?>>Pengeluaran</option>
                        <option value="transfer" <?= ($filters['type'] ?? '') === 'transfer' ? 'selected' : '' ?>>Transfer</option>
                    </select>
                </div>

                <div class="col-sm-6 col-md-2">
                    <label class="form-label small fw-semibold">Akun Kas</label>
                    <select name="account_id" class="form-select form-select-sm">
                        <option value="">Semua Akun</option>
                        <?php foreach ($accounts as $acc): ?>
                            <option value="<?= $acc['id'] ?>" <?= ((string)$acc['id'] === ($filters['account_id'] ?? '')) ? 'selected' : '' ?>>
                                <?= \App\Helpers\Format::sanitize($acc['name']) ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>

                <div class="col-sm-6 col-md-2">
                    <label class="form-label small fw-semibold">Kategori</label>
                    <select name="category_id" class="form-select form-select-sm">
                        <option value="">Semua Kategori</option>
                        <?php foreach ($categories as $cat): ?>
                            <option value="<?= $cat['id'] ?>" <?= ((string)$cat['id'] === ($filters['category_id'] ?? '')) ? 'selected' : '' ?>>
                                <?= \App\Helpers\Format::sanitize($cat['name']) ?> (<?= $cat['type'] === 'income' ? 'Masuk' : 'Keluar' ?>)
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>

                <div class="col-sm-6 col-md-3">
                    <div class="d-flex gap-2">
                        <button type="submit" class="btn btn-primary btn-sm rounded-pill w-100">
                            <i class="bi bi-funnel me-1"></i> Terapkan Filter
                        </button>
                        <a href="<?= \App\Config\App::url('transactions') ?>" class="btn btn-outline-secondary btn-sm rounded-pill px-3" title="Reset Filter">
                            <i class="bi bi-arrow-counterclockwise"></i>
                        </a>
                    </div>
                </div>
            </form>
        </div>
    </div>

    <!-- Tabel Data Transaksi -->
    <div class="col-12">
        <div class="dc-card p-4">
            <div class="d-flex align-items-center justify-content-between mb-3">
                <span class="small text-muted">
                    Menampilkan total <strong><?= $total ?></strong> transaksi tercatat
                </span>
            </div>

            <?php if (empty($transactions)): ?>
                <div class="text-center py-5">
                    <div class="mb-3 text-muted">
                        <i class="bi bi-inbox fs-1"></i>
                    </div>
                    <h6 class="fw-semibold">Tidak Ada Transaksi Ditemukan</h6>
                    <p class="text-muted small mb-3">Coba ubah filter pencarian atau buat transaksi baru.</p>
                    <a href="<?= \App\Config\App::url('transactions/create') ?>" class="btn btn-primary btn-sm rounded-pill px-3">
                        <i class="bi bi-plus-lg me-1"></i> Tambah Transaksi
                    </a>
                </div>
            <?php else: ?>
                <div class="table-responsive">
                    <table class="table table-hover align-middle mb-0">
                        <thead class="table-light small text-muted">
                            <tr>
                                <th>Tanggal</th>
                                <th>Kategori &amp; Keterangan</th>
                                <th>Akun Kas</th>
                                <th>Metode</th>
                                <th class="text-end">Nominal</th>
                                <th class="text-center" style="width: 120px;">Aksi</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($transactions as $t): ?>
                                <tr>
                                    <td class="small text-muted" style="white-space: nowrap;">
                                        <?= \App\Helpers\Format::tanggalIndo($t['transaction_date']) ?>
                                    </td>
                                    <td>
                                        <div class="d-flex align-items-center gap-2">
                                            <?php if ($t['type'] === 'transfer'): ?>
                                                <span class="badge bg-secondary-subtle text-secondary rounded-pill">
                                                    <i class="bi bi-arrow-left-right"></i>
                                                </span>
                                                <div>
                                                    <strong class="small d-block text-dark">Transfer Antarakun</strong>
                                                    <span class="small text-muted"><?= \App\Helpers\Format::sanitize($t['description'] ?? '') ?></span>
                                                </div>
                                            <?php else: ?>
                                                <span class="badge" style="background-color: <?= \App\Helpers\Format::sanitize($t['category_color'] ?? '#0d6efd') ?>;">
                                                    <i class="bi <?= \App\Helpers\Format::sanitize($t['category_icon'] ?? 'bi-tag') ?>"></i>
                                                </span>
                                                <div>
                                                    <strong class="small d-block text-dark">
                                                        <?= \App\Helpers\Format::sanitize($t['category_name'] ?? 'Kategori Dihapus') ?>
                                                    </strong>
                                                    <?php if (!empty($t['description'])): ?>
                                                        <span class="small text-muted"><?= \App\Helpers\Format::sanitize($t['description']) ?></span>
                                                    <?php endif; ?>
                                                </div>
                                            <?php endif; ?>
                                        </div>
                                    </td>
                                    <td class="small">
                                        <?php if ($t['type'] === 'transfer'): ?>
                                            <span class="badge bg-light text-dark border">
                                                <?= \App\Helpers\Format::sanitize($t['account_name'] ?? '-') ?> &rarr; <?= \App\Helpers\Format::sanitize($t['to_account_name'] ?? '-') ?>
                                            </span>
                                        <?php else: ?>
                                            <span class="badge bg-light text-dark border">
                                                <?= \App\Helpers\Format::sanitize($t['account_name'] ?? '-') ?>
                                            </span>
                                        <?php endif; ?>
                                    </td>
                                    <td class="small text-muted text-capitalize">
                                        <?= \App\Helpers\Format::sanitize($t['payment_method']) ?>
                                    </td>
                                    <td class="text-end fw-bold">
                                        <?php if ($t['type'] === 'income'): ?>
                                            <span class="text-success">+<?= \App\Helpers\Format::rupiah($t['amount']) ?></span>
                                        <?php elseif ($t['type'] === 'expense'): ?>
                                            <span class="text-danger">-<?= \App\Helpers\Format::rupiah($t['amount']) ?></span>
                                        <?php else: ?>
                                            <span class="text-primary"><?= \App\Helpers\Format::rupiah($t['amount']) ?></span>
                                        <?php endif; ?>
                                    </td>
                                    <td class="text-center">
                                        <div class="d-inline-flex gap-1">
                                            <?php if ($t['type'] !== 'transfer'): ?>
                                                <a href="<?= \App\Config\App::url('transactions/edit/' . $t['id']) ?>" class="btn btn-outline-secondary btn-sm p-1 rounded" title="Edit">
                                                    <i class="bi bi-pencil"></i>
                                                </a>
                                            <?php endif; ?>

                                            <!-- Form Hapus Transaksi dengan Konfirmasi Aman -->
                                            <form action="<?= \App\Config\App::url('transactions/delete/' . $t['id']) ?>" method="POST" onsubmit="return confirm('Apakah Anda yakin ingin menghapus transaksi ini? Saldo akun akan dikembalikan secara otomatis.');">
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

                <!-- Pagination Navigasi -->
                <?php if ($total_pages > 1): ?>
                    <nav class="mt-4 d-flex justify-content-center">
                        <ul class="pagination pagination-sm mb-0">
                            <li class="page-item <?= ($page <= 1) ? 'disabled' : '' ?>">
                                <a class="page-link" href="<?= \App\Config\App::url('transactions?' . http_build_query(array_merge($filters, ['page' => $page - 1]))) ?>">
                                    Sebelumnya
                                </a>
                            </li>
                            <?php for ($i = 1; $i <= $total_pages; $i++): ?>
                                <li class="page-item <?= ($page === $i) ? 'active' : '' ?>">
                                    <a class="page-link" href="<?= \App\Config\App::url('transactions?' . http_build_query(array_merge($filters, ['page' => $i]))) ?>">
                                        <?= $i ?>
                                    </a>
                                </li>
                            <?php endfor; ?>
                            <li class="page-item <?= ($page >= $total_pages) ? 'disabled' : '' ?>">
                                <a class="page-link" href="<?= \App\Config\App::url('transactions?' . http_build_query(array_merge($filters, ['page' => $page + 1]))) ?>">
                                    Selanjutnya
                                </a>
                            </li>
                        </ul>
                    </nav>
                <?php endif; ?>
            <?php endif; ?>
        </div>
    </div>
</div>
