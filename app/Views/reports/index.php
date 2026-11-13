<div class="row gy-4">
    <!-- Header Analitik & Tombol Ekspor -->
    <div class="col-12">
        <div class="dc-card p-4">
            <div class="d-flex flex-column flex-md-row align-items-md-center justify-content-between gap-3">
                <div>
                    <h4 class="fw-bold mb-1">Laporan Keuangan &amp; Analitik Arus Kas</h4>
                    <p class="text-muted small mb-0">Analisis visual mendalam dan kalkulasi performa finansial berdasarkan catatan riil Anda.</p>
                </div>
                <div class="d-flex flex-wrap gap-2">
                    <!-- Tombol Ekspor CSV -->
                    <a href="<?= \App\Config\App::url('reports/export-csv?' . http_build_query($filters)) ?>" class="btn btn-outline-success btn-sm px-3 rounded-pill fw-medium text-nowrap" target="_blank">
                        <i class="bi bi-file-earmark-spreadsheet me-1"></i> Unduh CSV
                    </a>
                    <!-- Tombol Ekspor PDF -->
                    <a href="<?= \App\Config\App::url('reports/export-pdf?' . http_build_query($filters)) ?>" class="btn btn-danger btn-sm px-3 rounded-pill fw-medium shadow-sm text-nowrap" target="_blank">
                        <i class="bi bi-file-earmark-pdf me-1"></i> Unduh PDF Resmi
                    </a>
                </div>
            </div>
        </div>
    </div>

    <!-- Filter Analitik Dinamis -->
    <div class="col-12">
        <div class="dc-card p-4">
            <form action="<?= \App\Config\App::url('reports') ?>" method="GET" class="row g-3 align-items-end">
                <div class="col-sm-6 col-md-3">
                    <label class="form-label small fw-semibold">Mulai Tanggal</label>
                    <input type="date" name="start_date" class="form-control form-control-sm" value="<?= $filters['start_date'] ?>">
                </div>

                <div class="col-sm-6 col-md-3">
                    <label class="form-label small fw-semibold">Sampai Tanggal</label>
                    <input type="date" name="end_date" class="form-control form-control-sm" value="<?= $filters['end_date'] ?>">
                </div>

                <div class="col-sm-6 col-md-2">
                    <label class="form-label small fw-semibold">Tipe</label>
                    <select name="type" class="form-select form-select-sm">
                        <option value="">Semua Tipe</option>
                        <option value="income" <?= ($filters['type'] === 'income') ? 'selected' : '' ?>>Pemasukan</option>
                        <option value="expense" <?= ($filters['type'] === 'expense') ? 'selected' : '' ?>>Pengeluaran</option>
                        <option value="transfer" <?= ($filters['type'] === 'transfer') ? 'selected' : '' ?>>Transfer</option>
                    </select>
                </div>

                <div class="col-sm-6 col-md-2">
                    <label class="form-label small fw-semibold">Akun Kas</label>
                    <select name="account_id" class="form-select form-select-sm">
                        <option value="">Semua Akun</option>
                        <?php foreach ($accounts as $acc): ?>
                            <option value="<?= $acc['id'] ?>" <?= ((string)$acc['id'] === $filters['account_id']) ? 'selected' : '' ?>>
                                <?= \App\Helpers\Format::sanitize($acc['name']) ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>

                <div class="col-sm-6 col-md-2">
                    <div class="d-flex gap-2">
                        <button type="submit" class="btn btn-primary btn-sm rounded-pill w-100">
                            <i class="bi bi-filter me-1"></i> Filter Laporan
                        </button>
                        <a href="<?= \App\Config\App::url('reports') ?>" class="btn btn-outline-secondary btn-sm rounded-pill px-3" title="Reset">
                            <i class="bi bi-arrow-counterclockwise"></i>
                        </a>
                    </div>
                </div>
            </form>
        </div>
    </div>

    <!-- Ringkasan Kartu Finansial Berdasarkan Filter Terpilih -->
    <div class="col-12">
        <div class="row g-3">
            <div class="col-sm-6 col-lg-3">
                <div class="dc-card p-4">
                    <div class="d-flex align-items-center justify-content-between mb-2">
                        <span class="text-muted small fw-semibold text-uppercase">Total Pemasukan</span>
                        <div class="dc-icon-wrapper bg-success bg-opacity-10 text-success">
                            <i class="bi bi-arrow-down-left"></i>
                        </div>
                    </div>
                    <h3 class="fw-bold mb-1 text-success"><?= \App\Helpers\Format::rupiah($report['total_income']) ?></h3>
                    <span class="text-muted small">Periode yang dipilih</span>
                </div>
            </div>

            <div class="col-sm-6 col-lg-3">
                <div class="dc-card p-4">
                    <div class="d-flex align-items-center justify-content-between mb-2">
                        <span class="text-muted small fw-semibold text-uppercase">Total Pengeluaran</span>
                        <div class="dc-icon-wrapper bg-danger bg-opacity-10 text-danger">
                            <i class="bi bi-arrow-up-right"></i>
                        </div>
                    </div>
                    <h3 class="fw-bold mb-1 text-danger"><?= \App\Helpers\Format::rupiah($report['total_expense']) ?></h3>
                    <span class="text-muted small">Periode yang dipilih</span>
                </div>
            </div>

            <div class="col-sm-6 col-lg-3">
                <div class="dc-card p-4">
                    <div class="d-flex align-items-center justify-content-between mb-2">
                        <span class="text-muted small fw-semibold text-uppercase">Surplus Kas Bersih</span>
                        <div class="dc-icon-wrapper bg-primary bg-opacity-10 text-primary">
                            <i class="bi bi-wallet"></i>
                        </div>
                    </div>
                    <h3 class="fw-bold mb-1 <?= $report['net_savings'] >= 0 ? 'text-primary' : 'text-danger' ?>">
                        <?= \App\Helpers\Format::rupiah($report['net_savings']) ?>
                    </h3>
                    <span class="text-muted small">Arus kas bersih</span>
                </div>
            </div>

            <div class="col-sm-6 col-lg-3">
                <div class="dc-card p-4">
                    <div class="d-flex align-items-center justify-content-between mb-2">
                        <span class="text-muted small fw-semibold text-uppercase">Total Mutasi Transaksi</span>
                        <div class="dc-icon-wrapper bg-info bg-opacity-10 text-info">
                            <i class="bi bi-list-check"></i>
                        </div>
                    </div>
                    <h3 class="fw-bold mb-1 text-dark"><?= $report['count'] ?></h3>
                    <span class="text-muted small">Data transaksi valid</span>
                </div>
            </div>
        </div>
    </div>

    <!-- Grafik Analisis 1: Pemasukan vs Pengeluaran 12 Bulan (Chart.js) -->
    <div class="col-lg-8">
        <div class="dc-card p-4 h-100">
            <div class="d-flex align-items-center justify-content-between mb-3">
                <div>
                    <h5 class="fw-bold mb-1">Perbandingan Pemasukan vs Pengeluaran (12 Bulan)</h5>
                    <p class="text-muted small mb-0">Tren dinamika arus kas tahunan dari database aktual.</p>
                </div>
            </div>
            <div style="position: relative; height: 320px; width: 100%;">
                <canvas id="incomeVsExpenseChart"></canvas>
            </div>
        </div>
    </div>

    <!-- Grafik Analisis 2: Pengeluaran Berdasarkan Kategori (Doughnut Chart) -->
    <div class="col-lg-4">
        <div class="dc-card p-4 h-100">
            <h5 class="fw-bold mb-1">Distribusi Pengeluaran</h5>
            <p class="text-muted small mb-3">Proporsi alokasi pengeluaran per kategori.</p>
            
            <?php if (empty($expense_chart['data'])): ?>
                <div class="text-center py-5 text-muted">
                    <i class="bi bi-pie-chart fs-1 d-block mb-2"></i>
                    Belum ada data pengeluaran pada rentang tanggal ini.
                </div>
            <?php else: ?>
                <div style="position: relative; height: 260px; width: 100%;">
                    <canvas id="expenseCategoryChart"></canvas>
                </div>
            <?php endif; ?>
        </div>
    </div>

    <!-- Perbandingan Antarperiode (Bulan Ini vs Bulan Lalu) & Ringkasan Perencanaan -->
    <div class="col-lg-6">
        <div class="dc-card p-4 h-100">
            <h5 class="fw-bold mb-3 d-flex align-items-center gap-2">
                <i class="bi bi-arrow-left-right text-primary"></i> Perbandingan Antarperiode (Bulan Ini vs Bulan Lalu)
            </h5>
            <div class="table-responsive">
                <table class="table table-bordered align-middle mb-0">
                    <thead class="table-light small">
                        <tr>
                            <th>Metrik Finansial</th>
                            <th>Bulan Lalu</th>
                            <th>Bulan Ini</th>
                            <th>Perubahan</th>
                        </tr>
                    </thead>
                    <tbody>
                        <tr>
                            <td class="small fw-semibold">Pemasukan</td>
                            <td class="small"><?= \App\Helpers\Format::rupiah($comparison['previous']['income']) ?></td>
                            <td class="small fw-bold text-success"><?= \App\Helpers\Format::rupiah($comparison['current']['income']) ?></td>
                            <td class="small">
                                <?php if ($comparison['diff']['income'] >= 0): ?>
                                    <span class="text-success"><i class="bi bi-arrow-up"></i> +<?= $comparison['diff']['income_percent'] ?>%</span>
                                <?php else: ?>
                                    <span class="text-danger"><i class="bi bi-arrow-down"></i> <?= $comparison['diff']['income_percent'] ?>%</span>
                                <?php endif; ?>
                            </td>
                        </tr>
                        <tr>
                            <td class="small fw-semibold">Pengeluaran</td>
                            <td class="small"><?= \App\Helpers\Format::rupiah($comparison['previous']['expense']) ?></td>
                            <td class="small fw-bold text-danger"><?= \App\Helpers\Format::rupiah($comparison['current']['expense']) ?></td>
                            <td class="small">
                                <?php if ($comparison['diff']['expense'] >= 0): ?>
                                    <span class="text-danger"><i class="bi bi-arrow-up"></i> +<?= $comparison['diff']['expense_percent'] ?>%</span>
                                <?php else: ?>
                                    <span class="text-success"><i class="bi bi-arrow-down"></i> <?= $comparison['diff']['expense_percent'] ?>%</span>
                                <?php endif; ?>
                            </td>
                        </tr>
                        <tr>
                            <td class="small fw-semibold">Surplus Bersih</td>
                            <td class="small"><?= \App\Helpers\Format::rupiah($comparison['previous']['net_savings']) ?></td>
                            <td class="small fw-bold text-primary"><?= \App\Helpers\Format::rupiah($comparison['current']['net_savings']) ?></td>
                            <td class="small">
                                <strong><?= \App\Helpers\Format::rupiah($comparison['diff']['savings']) ?></strong>
                            </td>
                        </tr>
                    </tbody>
                </table>
            </div>
        </div>
    </div>

    <!-- Ringkasan Utang & Piutang, Tabungan, & Tagihan -->
    <div class="col-lg-6">
        <div class="dc-card p-4 h-100">
            <h5 class="fw-bold mb-3 d-flex align-items-center gap-2">
                <i class="bi bi-clipboard2-check text-success"></i> Ringkasan Status Perencanaan Keuangan
            </h5>
            
            <div class="list-group list-group-flush">
                <div class="list-group-item px-0 py-2 d-flex justify-content-between align-items-center">
                    <div>
                        <strong class="small d-block text-dark">Utang &amp; Piutang Berjalan</strong>
                        <span class="text-muted small">Utang: <?= \App\Helpers\Format::rupiah($total_debt_outstanding) ?> &middot; Piutang: <?= \App\Helpers\Format::rupiah($total_receivable_outstanding) ?></span>
                    </div>
                    <span class="text-muted small">
                        <?= $active_debts_count ?> catatan aktif<?= $overdue_debts_count > 0 ? ', ' . $overdue_debts_count . ' jatuh tempo' : '' ?>
                    </span>
                </div>

                <div class="list-group-item px-0 py-2 d-flex justify-content-between align-items-center">
                    <div>
                        <strong class="small d-block text-dark">Target Tabungan Impian</strong>
                        <span class="text-muted small">Terkumpul: <?= \App\Helpers\Format::rupiah($total_savings_collected) ?> dari target <?= \App\Helpers\Format::rupiah($total_savings_target) ?></span>
                    </div>
                    <span class="badge bg-success-subtle text-success rounded-pill">
                        <?= $total_savings_target > 0 ? round(($total_savings_collected / $total_savings_target) * 100, 1) : 0 ?>% Terkumpul
                    </span>
                </div>

                <div class="list-group-item px-0 py-2 d-flex justify-content-between align-items-center">
                    <div>
                        <strong class="small d-block text-dark">Tagihan Tertunda</strong>
                        <span class="text-muted small"><?= $unpaid_bills_count ?> tagihan belum lunas</span>
                    </div>
                    <span class="badge bg-warning-subtle text-warning rounded-pill">
                        <?= \App\Helpers\Format::rupiah($unpaid_bills_total) ?>
                    </span>
                </div>
            </div>
        </div>
    </div>

    <!-- Tabel Rincian Data Transaksi Laporan -->
    <div class="col-12">
        <div class="dc-card p-4">
            <div class="d-flex align-items-center justify-content-between mb-3">
                <h5 class="fw-bold mb-0">Rincian Data Mutasi Transaksi Terpilih</h5>
                <span class="text-muted small"><?= $report['count'] ?> baris ditemukan</span>
            </div>

            <?php if (empty($report['transactions'])): ?>
                <div class="text-center py-5 text-muted">
                    <i class="bi bi-inbox fs-1 d-block mb-2"></i>
                    Tidak ada transaksi pada parameter filter yang ditentukan.
                </div>
            <?php else: ?>
                <div class="table-responsive">
                    <table class="table table-hover align-middle mb-0">
                        <thead class="table-light small text-muted">
                            <tr>
                                <th>Tanggal</th>
                                <th>Tipe</th>
                                <th>Kategori</th>
                                <th>Akun Kas</th>
                                <th>Keterangan</th>
                                <th class="text-end">Nominal</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($report['transactions'] as $t): ?>
                                <tr>
                                    <td class="small text-muted" style="white-space: nowrap;">
                                        <?= \App\Helpers\Format::tanggalIndo($t['transaction_date']) ?>
                                    </td>
                                    <td>
                                        <span class="badge bg-<?= $t['type'] === 'income' ? 'success' : ($t['type'] === 'expense' ? 'danger' : 'secondary') ?>-subtle text-<?= $t['type'] === 'income' ? 'success' : ($t['type'] === 'expense' ? 'danger' : 'secondary') ?> rounded-pill small">
                                            <?= $t['type'] === 'income' ? 'Pemasukan' : ($t['type'] === 'expense' ? 'Pengeluaran' : 'Transfer') ?>
                                        </span>
                                    </td>
                                    <td class="small fw-semibold text-dark">
                                        <?= \App\Helpers\Format::sanitize($t['category_name'] ?? ($t['type'] === 'transfer' ? 'Transfer Antarakun' : '-')) ?>
                                    </td>
                                    <td class="small">
                                        <?php if ($t['type'] === 'transfer'): ?>
                                            <?= \App\Helpers\Format::sanitize($t['account_name'] ?? '-') ?> &rarr; <?= \App\Helpers\Format::sanitize($t['to_account_name'] ?? '-') ?>
                                        <?php else: ?>
                                            <?= \App\Helpers\Format::sanitize($t['account_name'] ?? '-') ?>
                                        <?php endif; ?>
                                    </td>
                                    <td class="small text-muted">
                                        <?= \App\Helpers\Format::sanitize($t['description'] ?? '-') ?>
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
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            <?php endif; ?>
        </div>
    </div>
</div>

<script>
document.addEventListener('DOMContentLoaded', function () {
    // 1. Bar Chart: Pemasukan vs Pengeluaran 12 Bulan
    const ctxTrend = document.getElementById('incomeVsExpenseChart');
    if (ctxTrend && typeof Chart !== 'undefined') {
        const trendData = <?= json_encode($trend_chart) ?>;
        const hasTrendValues = trendData.income.concat(trendData.expense).some(function (v) { return Number(v) > 0; });
        new Chart(ctxTrend, {
            type: 'bar',
            data: {
                labels: trendData.labels,
                datasets: [
                    {
                        label: 'Pemasukan (Rp)',
                        data: trendData.income,
                        backgroundColor: 'rgba(25, 135, 84, 0.8)',
                        borderRadius: 4,
                    },
                    {
                        label: 'Pengeluaran (Rp)',
                        data: trendData.expense,
                        backgroundColor: 'rgba(220, 53, 69, 0.8)',
                        borderRadius: 4,
                    }
                ]
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                plugins: {
                    legend: { position: 'top' },
                    tooltip: {
                        callbacks: {
                            label: function(c) {
                                return (c.dataset.label || '') + ': ' + new Intl.NumberFormat('id-ID', { style: 'currency', currency: 'IDR', maximumFractionDigits: 0 }).format(c.parsed.y);
                            }
                        }
                    }
                },
                scales: {
                    y: {
                        beginAtZero: true,
                        ...(hasTrendValues ? {} : { suggestedMax: 100000 }),
                        ticks: {
                            precision: 0,
                            maxTicksLimit: 6,
                            callback: function (v) { return dcFormatRupiahTick(v); }
                        },
                        grid: { color: '#f1f5f9' }
                    },
                    x: { grid: { display: false } }
                }
            }
        });
    }

    // 2. Doughnut Chart: Pengeluaran per Kategori
    const ctxCat = document.getElementById('expenseCategoryChart');
    if (ctxCat && typeof Chart !== 'undefined') {
        const catData = <?= json_encode($expense_chart) ?>;
        new Chart(ctxCat, {
            type: 'doughnut',
            data: {
                labels: catData.labels,
                datasets: [{
                    data: catData.data,
                    backgroundColor: catData.colors,
                    borderWidth: 2,
                    hoverOffset: 4
                }]
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                plugins: {
                    legend: { position: 'bottom', labels: { boxWidth: 12, font: { size: 10 } } },
                    tooltip: {
                        callbacks: {
                            label: function(c) {
                                return c.label + ': ' + new Intl.NumberFormat('id-ID', { style: 'currency', currency: 'IDR', maximumFractionDigits: 0 }).format(c.parsed);
                            }
                        }
                    }
                }
            }
        });
    }
});
</script>
