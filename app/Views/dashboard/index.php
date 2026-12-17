<div class="row gy-4">
    <!-- Header Ringkasan Saldo & Aksi Cepat -->
    <div class="col-12">
        <div class="hero-gradient p-4 p-md-5 rounded-4 shadow-sm">
            <div class="row align-items-center gy-3">
                <div class="col-lg-8">
                    <div class="d-flex flex-wrap align-items-center gap-2 mb-2">
                        <span class="badge bg-primary bg-opacity-75 text-white px-3 py-1 rounded-pill small">
                            <i class="bi bi-calendar3 me-1"></i> Periode: <?= \App\Helpers\Format::sanitize($current_period) ?>
                        </span>
                        <?php if (!empty($preferences['personalization_enabled'])): ?>
                            <a href="<?= \App\Config\App::url('privacy') ?>" class="badge bg-light bg-opacity-25 text-white text-decoration-none px-2 py-1 rounded-pill small">
                                <i class="bi bi-sliders me-1"></i> Personalisasi Aktif
                            </a>
                        <?php endif; ?>
                    </div>
                    <h2 class="text-white-50 fs-5 mb-1">Total Saldo Keuangan Anda</h2>
                    <h1 class="display-5 fw-bold text-white mb-3"><?= $total_balance ?></h1>
                    
                    <div class="d-flex flex-wrap gap-2 mt-2">
                        <a href="<?= \App\Config\App::url('transactions/create') ?>" class="btn btn-primary px-3 py-2 rounded-pill fw-medium shadow-sm">
                            <i class="bi bi-plus-circle me-1"></i> Catat Transaksi
                        </a>
                        <a href="<?= \App\Config\App::url('intelligence') ?>" class="btn btn-light px-3 py-2 rounded-pill fw-semibold text-primary shadow-sm">
                            <i class="bi bi-lightbulb me-1"></i> Analisis Cerdas
                        </a>
                        <a href="<?= \App\Config\App::url('intelligence/simulation') ?>" class="btn btn-outline-light px-3 py-2 rounded-pill fw-medium">
                            <i class="bi bi-calculator me-1"></i> Simulasi Kas
                        </a>
                    </div>
                </div>
                <div class="col-lg-4 d-none d-lg-block text-end">
                    <div class="p-3 bg-white bg-opacity-10 rounded-4 text-start border border-white border-opacity-10">
                        <div class="small text-white-50 mb-1">Aktivitas Periode Ini</div>
                        <div class="fs-4 fw-bold text-white"><?= $monthly_count ?> Transaksi</div>
                        <div class="small text-white-50 mt-1">Sisa Kas: <strong class="text-white"><?= $monthly_savings ?></strong></div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- 4 Kartu Statistik Periode Berjalan -->
    <div class="col-12">
        <div class="row g-3">
            <div class="col-sm-6 col-lg-3">
                <div class="dc-card p-4 h-100">
                    <div class="d-flex align-items-center justify-content-between mb-3">
                        <span class="text-muted small fw-semibold text-uppercase">Pemasukan</span>
                        <div class="dc-icon-wrapper bg-success bg-opacity-10 text-success">
                            <i class="bi bi-arrow-down-left"></i>
                        </div>
                    </div>
                    <h3 class="fw-bold mb-1 text-success"><?= $monthly_income ?></h3>
                    <span class="text-muted small">Total: <?= $total_income ?></span>
                    <div class="mt-3">
                        <a href="<?= \App\Config\App::url('transactions?type=income') ?>" class="btn btn-outline-success btn-sm">
                            <i class="bi bi-pencil me-1" aria-hidden="true"></i> Edit pemasukan
                        </a>
                    </div>
                </div>
            </div>

            <div class="col-sm-6 col-lg-3">
                <div class="dc-card p-4 h-100">
                    <div class="d-flex align-items-center justify-content-between mb-3">
                        <span class="text-muted small fw-semibold text-uppercase">Pengeluaran</span>
                        <div class="dc-icon-wrapper bg-danger bg-opacity-10 text-danger">
                            <i class="bi bi-arrow-up-right"></i>
                        </div>
                    </div>
                    <h3 class="fw-bold mb-1 text-danger"><?= $monthly_expense ?></h3>
                    <span class="text-muted small">Total: <?= $total_expense ?></span>
                    <div class="mt-3">
                        <a href="<?= \App\Config\App::url('transactions?type=expense') ?>" class="btn btn-outline-danger btn-sm">
                            <i class="bi bi-pencil me-1" aria-hidden="true"></i> Edit pengeluaran
                        </a>
                    </div>
                </div>
            </div>

            <div class="col-sm-6 col-lg-3">
                <div class="dc-card p-4 h-100">
                    <div class="d-flex align-items-center justify-content-between mb-3">
                        <span class="text-muted small fw-semibold text-uppercase">Surplus / Defisit</span>
                        <div class="dc-icon-wrapper bg-primary bg-opacity-10 text-primary">
                            <i class="bi bi-piggy-bank"></i>
                        </div>
                    </div>
                    <h3 class="fw-bold mb-1 text-primary"><?= $monthly_savings ?></h3>
                    <span class="text-muted small">Bersih periode ini</span>
                </div>
            </div>

            <div class="col-sm-6 col-lg-3">
                <div class="dc-card p-4 h-100">
                    <div class="d-flex align-items-center justify-content-between mb-3">
                        <span class="text-muted small fw-semibold text-uppercase">Akun Keuangan</span>
                        <div class="dc-icon-wrapper bg-info bg-opacity-10 text-info">
                            <i class="bi bi-credit-card-2-front"></i>
                        </div>
                    </div>
                    <h3 class="fw-bold mb-1 text-info"><?= count($accounts) ?> Akun</h3>
                    <span class="text-muted small">Aktif & terhubung</span>
                </div>
            </div>
        </div>
    </div>

    <!-- WIDGET 1: FINANCIAL HEALTH SCORE (Jika diaktifkan) -->
    <?php if (!empty($preferences['widget_health_score']) && $health_score !== null): ?>
        <div class="col-12">
            <div class="card border-0 shadow-sm rounded-4 overflow-hidden" style="background: linear-gradient(135deg, #0f172a 0%, #1e293b 100%);">
                <div class="card-body p-4 p-md-5 text-white">
                    <div class="row align-items-center gy-3">
                        <div class="col-lg-8">
                            <div class="d-flex align-items-center gap-2 mb-2">
                                <span class="badge bg-primary bg-opacity-75 text-white px-3 py-1 rounded-pill small">
                                    <i class="bi bi-heart-pulse me-1"></i> Skor Kesehatan Keuangan
                                </span>
                                <?php if ($health_score['has_sufficient_data']): ?>
                                    <span class="badge bg-<?= $health_score['category_badge'] ?> text-white px-2 py-1 rounded-pill small">
                                        <?= $health_score['category'] ?>
                                    </span>
                                <?php endif; ?>
                            </div>
                            <?php if ($health_score['has_sufficient_data']): ?>
                                <h3 class="fw-bold text-white mb-2">Skor Anda: <?= $health_score['score'] ?> / 100</h3>
                                <p class="text-white-50 small mb-3"><?= $health_score['summary'] ?></p>
                                <div class="d-flex flex-wrap gap-2">
                                    <a href="<?= \App\Config\App::url('intelligence') ?>" class="btn btn-outline-light btn-sm px-3 rounded-pill">
                                        Lihat Faktor Pendukung &amp; Detail Analisis &rarr;
                                    </a>
                                </div>
                            <?php else: ?>
                                <h4 class="fw-bold text-white mb-2"><?= $health_score['status_message'] ?></h4>
                                <p class="text-white-50 small mb-3"><?= $health_score['summary'] ?></p>
                                <a href="<?= \App\Config\App::url('transactions/create') ?>" class="btn btn-primary btn-sm px-3 rounded-pill">
                                    <i class="bi bi-plus-circle me-1"></i> Tambah Transaksi Sekarang
                                </a>
                            <?php endif; ?>
                        </div>
                        <div class="col-lg-4 text-center">
                            <?php if ($health_score['has_sufficient_data']): ?>
                                <div class="d-inline-flex flex-column align-items-center justify-content-center p-3 rounded-circle border border-3 border-<?= $health_score['category_badge'] ?>" style="width: 120px; height: 120px; background: rgba(255,255,255,0.05);">
                                    <span class="display-6 fw-bold text-white"><?= $health_score['score'] ?></span>
                                    <span class="small text-white-50">/ 100</span>
                                </div>
                            <?php else: ?>
                                <div class="p-3 bg-white bg-opacity-10 rounded-4 text-center border border-white border-opacity-10">
                                    <i class="bi bi-hourglass-split display-6 text-warning mb-2 d-block"></i>
                                    <span class="small text-white-50">Menunggu data transaksi</span>
                                </div>
                            <?php endif; ?>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    <?php endif; ?>

    <!-- WIDGET 2 & 3: POLA PENGELUARAN & REKOMENDASI TABUNGAN -->
    <?php if (!empty($preferences['widget_spending_patterns']) && $spending_patterns !== null && !empty($spending_patterns['patterns'])): ?>
        <div class="col-lg-6">
            <div class="dc-card p-4 h-100">
                <div class="d-flex align-items-center justify-content-between mb-3">
                    <h5 class="fw-bold mb-0 text-dark d-flex align-items-center gap-2">
                        <i class="bi bi-search text-primary"></i> Deteksi Pola Pengeluaran
                    </h5>
                    <a href="<?= \App\Config\App::url('intelligence') ?>" class="small text-decoration-none">Selengkapnya</a>
                </div>
                <div class="list-group list-group-flush">
                    <?php foreach (array_slice($spending_patterns['patterns'], 0, 3) as $pat): ?>
                        <div class="list-group-item px-0 py-2 border-0">
                            <div class="d-flex align-items-start gap-2">
                                <span class="badge bg-<?= $pat['severity'] ?>-subtle text-<?= $pat['severity'] ?> rounded-circle p-2 mt-1">
                                    <i class="bi <?= $pat['severity'] === 'warning' ? 'bi-exclamation-triangle-fill' : 'bi-info-circle-fill' ?>"></i>
                                </span>
                                <div>
                                    <h6 class="fw-semibold mb-1 text-dark small"><?= \App\Helpers\Format::sanitize($pat['title']) ?></h6>
                                    <p class="small text-muted mb-0"><?= \App\Helpers\Format::sanitize($pat['description']) ?></p>
                                </div>
                            </div>
                        </div>
                    <?php endforeach; ?>
                </div>
            </div>
        </div>
    <?php endif; ?>

    <?php if (!empty($preferences['widget_saving_recommendations']) && $saving_recs !== null && !empty($saving_recs['goals_analysis'])): ?>
        <div class="col-lg-6">
            <div class="dc-card p-4 h-100">
                <div class="d-flex align-items-center justify-content-between mb-3">
                    <h5 class="fw-bold mb-0 text-dark d-flex align-items-center gap-2">
                        <i class="bi bi-piggy-bank text-success"></i> Rekomendasi Tabungan Cerdas
                    </h5>
                    <a href="<?= \App\Config\App::url('savings') ?>" class="small text-decoration-none">Kelola Tabungan</a>
                </div>
                <p class="small text-muted mb-3">
                    Rekomendasi setoran bulanan ideal: <strong><?= \App\Helpers\Format::rupiah($saving_recs['recommended_monthly_saving']) ?></strong> (<?= $saving_recs['savings_rate_recommended'] ?>% dari pemasukan).
                </p>
                <div class="list-group list-group-flush">
                    <?php foreach (array_slice($saving_recs['goals_analysis'], 0, 2) as $ga): ?>
                        <div class="list-group-item px-0 py-2 border-0">
                            <div class="d-flex justify-content-between align-items-center mb-1">
                                <span class="fw-semibold small text-dark"><?= \App\Helpers\Format::sanitize($ga['name']) ?></span>
                                <span class="small text-success fw-bold"><?= $ga['percentage'] ?>%</span>
                            </div>
                            <div class="progress mb-1" style="height: 6px;">
                                <div class="progress-bar bg-success" role="progressbar" style="width: <?= min(100, $ga['percentage']) ?>%"></div>
                            </div>
                            <div class="small text-muted">
                                Estimasi capai: <strong><?= $ga['est_months_normal'] ?> bulan</strong> (Hemat <?= $ga['time_saved_months'] ?> bulan dengan skema akselerasi).
                            </div>
                        </div>
                    <?php endforeach; ?>
                </div>
            </div>
        </div>
    <?php endif; ?>

    <!-- WIDGET 4: GRAFIK TREN KEUANGAN -->
    <?php if (!empty($preferences['widget_trend_chart'])): ?>
        <div class="col-lg-8">
            <div class="dc-card p-4 h-100">
                <div class="d-flex align-items-center justify-content-between mb-3">
                    <h5 class="fw-bold mb-0 text-dark">
                        <i class="bi bi-bar-chart-line text-primary me-1"></i> Tren Arus Kas 6 Bulan Terakhir
                    </h5>
                </div>
                <div style="position: relative; height: 260px;">
                    <canvas id="dashboardTrendChart"></canvas>
                </div>
            </div>
        </div>
    <?php endif; ?>

    <!-- WIDGET 5: DAFTAR AKUN DOMPET & SALDO -->
    <?php if (!empty($preferences['widget_accounts_list'])): ?>
        <div class="col-lg-4">
            <div class="dc-card p-4 h-100">
                <div class="d-flex align-items-center justify-content-between mb-3">
                    <h5 class="fw-bold mb-0 text-dark">
                        <i class="bi bi-wallet2 text-primary me-1"></i> Dompet &amp; Akun Kas
                    </h5>
                    <a href="<?= \App\Config\App::url('accounts') ?>" class="small text-decoration-none">Kelola</a>
                </div>
                <?php if (empty($accounts)): ?>
                    <div class="text-center py-4 text-muted small">Belum ada akun terdaftar.</div>
                <?php else: ?>
                    <div class="list-group list-group-flush">
                        <?php foreach (array_slice($accounts, 0, 4) as $acc): ?>
                            <div class="list-group-item px-0 py-2 d-flex align-items-center justify-content-between border-0">
                                <div class="d-flex align-items-center gap-2">
                                    <div class="rounded-circle p-2 text-white" style="background-color: <?= $acc['color'] ?? '#0d6efd' ?>; width: 32px; height: 32px; display: flex; align-items: center; justify-content: center; font-size: 0.9rem;">
                                        <i class="bi <?= $acc['icon'] ?? 'bi-wallet2' ?>"></i>
                                    </div>
                                    <div>
                                        <div class="fw-semibold small text-dark"><?= \App\Helpers\Format::sanitize($acc['name']) ?></div>
                                        <div class="text-muted" style="font-size: 0.75rem;"><?= \App\Models\Account::typeLabel($acc['type']) ?></div>
                                    </div>
                                </div>
                                <span class="fw-bold small text-dark"><?= \App\Helpers\Format::rupiah($acc['balance']) ?></span>
                            </div>
                        <?php endforeach; ?>
                    </div>
                <?php endif; ?>
            </div>
        </div>
    <?php endif; ?>

    <!-- WIDGET 6: TRANSAKSI TERBARU -->
    <?php if (!empty($preferences['widget_recent_transactions'])): ?>
        <div class="col-12">
            <div class="dc-card p-4">
                <div class="d-flex align-items-center justify-content-between mb-3">
                    <h5 class="fw-bold mb-0 text-dark">
                        <i class="bi bi-clock-history text-primary me-1"></i> Transaksi Terbaru
                    </h5>
                    <a href="<?= \App\Config\App::url('transactions') ?>" class="small text-decoration-none">Lihat Semua Transaksi &rarr;</a>
                </div>
                <?php if (empty($recent_transactions)): ?>
                    <div class="text-center py-4 text-muted small">Belum ada transaksi tercatat.</div>
                <?php else: ?>
                    <div class="table-responsive">
                        <table class="table table-hover align-middle mb-0">
                            <thead class="table-light">
                                <tr class="small text-muted">
                                    <th>Tanggal</th>
                                    <th>Kategori &amp; Keterangan</th>
                                    <th>Akun</th>
                                    <th>Metode</th>
                                    <th class="text-end">Nominal</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($recent_transactions as $tx): ?>
                                    <tr>
                                        <td class="small text-muted"><?= \App\Helpers\Format::tanggalIndo($tx['transaction_date']) ?></td>
                                        <td>
                                            <div class="d-flex align-items-center gap-2">
                                                <span class="badge rounded-circle p-2" style="background-color: <?= $tx['category_color'] ?? '#6c757d' ?>; width: 28px; height: 28px; display: flex; align-items: center; justify-content: center; color: white;">
                                                    <i class="bi <?= $tx['category_icon'] ?? 'bi-tag' ?>"></i>
                                                </span>
                                                <div>
                                                    <span class="fw-semibold small text-dark d-block">
                                                        <?= \App\Helpers\Format::sanitize($tx['category_name'] ?? 'Tanpa Kategori') ?>
                                                    </span>
                                                    <?php if (!empty($tx['description'])): ?>
                                                        <span class="small text-muted"><?= \App\Helpers\Format::sanitize($tx['description']) ?></span>
                                                    <?php endif; ?>
                                                </div>
                                            </div>
                                        </td>
                                        <td class="small">
                                            <?= \App\Helpers\Format::sanitize($tx['account_name'] ?? '-') ?>
                                        </td>
                                        <td class="small text-capitalize text-muted"><?= \App\Helpers\Format::sanitize($tx['payment_method']) ?></td>
                                        <td class="text-end fw-bold">
                                            <?php if ($tx['type'] === 'income'): ?>
                                                <span class="text-success">+<?= \App\Helpers\Format::rupiah($tx['amount']) ?></span>
                                            <?php elseif ($tx['type'] === 'expense'): ?>
                                                <span class="text-danger">-<?= \App\Helpers\Format::rupiah($tx['amount']) ?></span>
                                            <?php else: ?>
                                                <span class="text-primary"><?= \App\Helpers\Format::rupiah($tx['amount']) ?></span>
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
    <?php endif; ?>
</div>

<script>
document.addEventListener('DOMContentLoaded', function () {
    const ctx = document.getElementById('dashboardTrendChart');
    if (ctx && typeof Chart !== 'undefined') {
        const trendData = <?= json_encode($trend_data) ?>;
        const hasTrendValues = trendData.income.concat(trendData.expense).some(function (v) { return Number(v) > 0; });
        new Chart(ctx, {
            type: 'bar',
            data: {
                labels: trendData.labels,
                datasets: [
                    {
                        label: 'Pemasukan (Rp)',
                        data: trendData.income,
                        backgroundColor: 'rgba(25, 135, 84, 0.8)',
                        borderRadius: 6,
                    },
                    {
                        label: 'Pengeluaran (Rp)',
                        data: trendData.expense,
                        backgroundColor: 'rgba(220, 53, 69, 0.8)',
                        borderRadius: 6,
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
});
</script>
