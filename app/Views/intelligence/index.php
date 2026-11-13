<div class="row gy-4">
    <!-- Header Hero Kecerdasan Finansial -->
    <div class="col-12">
        <div class="card border-0 shadow-sm rounded-4 overflow-hidden" style="background: linear-gradient(135deg, #1e293b 0%, #0f172a 100%);">
            <div class="card-body p-4 p-md-5 text-white">
                <div class="row align-items-center gy-3">
                    <div class="col-lg-8">
                        <span class="badge bg-primary bg-opacity-75 text-white px-3 py-1 rounded-pill small mb-2">
                            <i class="bi bi-lightbulb me-1"></i> Advanced Financial Intelligence
                        </span>
                        <h2 class="display-6 fw-bold mb-2">Kecerdasan Finansial Anda</h2>
                        <p class="text-white-50 lead fs-6 mb-4">
                            Analisis menyeluruh terhadap stabilitas keuangan, deteksi pola transaksi historis, dan rekomendasi anggaran berbasis data nyata tanpa asumsi.
                        </p>
                        <div class="d-flex flex-wrap gap-2">
                            <a href="<?= \App\Config\App::url('intelligence/simulation') ?>" class="btn btn-primary px-4 py-2 rounded-pill fw-medium shadow-sm">
                                <i class="bi bi-calculator me-1"></i> Buka Simulasi Keuangan
                            </a>
                            <a href="<?= \App\Config\App::url('ai') ?>" class="btn btn-warning px-3 py-2 rounded-pill fw-semibold text-dark shadow-sm">
                                <i class="bi bi-robot me-1"></i> Konsultasi AI
                            </a>
                        </div>
                    </div>
                    <div class="col-lg-4 text-center">
                        <?php if ($health_score['has_sufficient_data']): ?>
                            <div class="p-4 bg-white bg-opacity-10 rounded-4 border border-white border-opacity-10 d-inline-block text-center">
                                <div class="small text-white-50 mb-1">Financial Health Score</div>
                                <div class="display-4 fw-bold text-white mb-1"><?= $health_score['score'] ?><span class="fs-5 text-white-50">/100</span></div>
                                <span class="badge bg-<?= $health_score['category_badge'] ?> px-3 py-1 rounded-pill">
                                    <?= $health_score['category'] ?>
                                </span>
                            </div>
                        <?php else: ?>
                            <div class="p-4 bg-white bg-opacity-10 rounded-4 border border-white border-opacity-10 d-inline-block">
                                <i class="bi bi-info-circle display-5 text-warning mb-2 d-block"></i>
                                <div class="small text-white-50">Data transaksi belum mencukupi untuk penilaian skor.</div>
                            </div>
                        <?php endif; ?>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- 1. SMART FINANCIAL HEALTH SCORE DETAIL -->
    <div class="col-12">
        <div class="dc-card p-4">
            <h5 class="fw-bold mb-3 text-dark d-flex align-items-center gap-2">
                <i class="bi bi-heart-pulse text-danger"></i> Rincian Financial Health Score
            </h5>

            <?php if (!$health_score['has_sufficient_data']): ?>
                <div class="alert alert-info border-0 rounded-4 p-4 text-center">
                    <i class="bi bi-exclamation-circle fs-3 text-info d-block mb-2"></i>
                    <h6 class="fw-bold text-dark"><?= $health_score['status_message'] ?></h6>
                    <p class="small text-secondary mb-3"><?= $health_score['summary'] ?></p>
                    <a href="<?= \App\Config\App::url('transactions/create') ?>" class="btn btn-primary btn-sm rounded-pill px-4">
                        <i class="bi bi-plus-circle me-1"></i> Catat Transaksi Baru
                    </a>
                </div>
            <?php else: ?>
                <p class="text-secondary small mb-4"><?= $health_score['summary'] ?></p>

                <div class="row g-4 mb-4">
                    <!-- Faktor Positif -->
                    <div class="col-md-6">
                        <div class="p-3 bg-success bg-opacity-10 rounded-4 h-100 border border-success border-opacity-25">
                            <h6 class="fw-bold text-success mb-2 d-flex align-items-center gap-2">
                                <i class="bi bi-check-circle-fill"></i> Faktor yang Meningkatkan Skor:
                            </h6>
                            <?php if (empty($health_score['positive_factors'])): ?>
                                <p class="small text-muted mb-0">Belum ada faktor positif yang dominan.</p>
                            <?php else: ?>
                                <ul class="small text-secondary ps-3 mb-0">
                                    <?php foreach ($health_score['positive_factors'] as $factor): ?>
                                        <li class="mb-1"><?= \App\Helpers\Format::sanitize($factor) ?></li>
                                    <?php endforeach; ?>
                                </ul>
                            <?php endif; ?>
                        </div>
                    </div>

                    <!-- Faktor Penurun Skor -->
                    <div class="col-md-6">
                        <div class="p-3 bg-danger bg-opacity-10 rounded-4 h-100 border border-danger border-opacity-25">
                            <h6 class="fw-bold text-danger mb-2 d-flex align-items-center gap-2">
                                <i class="bi bi-dash-circle-fill"></i> Faktor yang Menurunkan Skor:
                            </h6>
                            <?php if (empty($health_score['negative_factors'])): ?>
                                <p class="small text-success fw-medium mb-0">Luar biasa! Tidak ada faktor penurun skor yang signifikan saat ini.</p>
                            <?php else: ?>
                                <ul class="small text-secondary ps-3 mb-0">
                                    <?php foreach ($health_score['negative_factors'] as $factor): ?>
                                        <li class="mb-1"><?= \App\Helpers\Format::sanitize($factor) ?></li>
                                    <?php endforeach; ?>
                                </ul>
                            <?php endif; ?>
                        </div>
                    </div>
                </div>

                <!-- Rekomendasi Perbaikan Skor -->
                <div class="p-3 bg-light rounded-4 border">
                    <h6 class="fw-bold text-dark mb-2">
                        <i class="bi bi-arrow-up-right-circle text-primary me-1"></i> Rekomendasi Langkah Perbaikan:
                    </h6>
                    <ul class="small text-secondary ps-3 mb-0">
                        <?php foreach ($health_score['recommendations'] as $rec): ?>
                            <li class="mb-1"><?= \App\Helpers\Format::sanitize($rec) ?></li>
                        <?php endforeach; ?>
                    </ul>
                </div>
            <?php endif; ?>
        </div>
    </div>

    <!-- 2. DETEKSI POLA PENGELUARAN -->
    <div class="col-lg-6">
        <div class="dc-card p-4 h-100">
            <h5 class="fw-bold mb-3 text-dark d-flex align-items-center gap-2">
                <i class="bi bi-search text-primary"></i> Deteksi Pola Pengeluaran
            </h5>
            <?php if (empty($spending_patterns['patterns'])): ?>
                <div class="text-center py-4 text-muted small">
                    <i class="bi bi-check2-circle fs-3 d-block text-success mb-2"></i>
                    Belum ditemukan anomali atau pola lonjakan pengeluaran yang tidak wajar.
                </div>
            <?php else: ?>
                <div class="list-group list-group-flush">
                    <?php foreach ($spending_patterns['patterns'] as $pat): ?>
                        <div class="list-group-item px-0 py-3 border-bottom">
                            <div class="d-flex align-items-start gap-3">
                                <span class="badge bg-<?= $pat['severity'] ?>-subtle text-<?= $pat['severity'] ?> rounded-circle p-2 mt-1">
                                    <i class="bi <?= $pat['severity'] === 'warning' ? 'bi-exclamation-triangle-fill' : 'bi-info-circle-fill' ?>"></i>
                                </span>
                                <div>
                                    <div class="d-flex align-items-center gap-2 mb-1">
                                        <h6 class="fw-bold mb-0 text-dark small"><?= \App\Helpers\Format::sanitize($pat['title']) ?></h6>
                                        <span class="badge bg-light text-secondary border small" style="font-size: 0.7rem;"><?= $pat['metric'] ?></span>
                                    </div>
                                    <p class="small text-muted mb-0"><?= \App\Helpers\Format::sanitize($pat['description']) ?></p>
                                </div>
                            </div>
                        </div>
                    <?php endforeach; ?>
                </div>
            <?php endif; ?>
        </div>
    </div>

    <!-- 3. REKOMENDASI TABUNGAN CERDAS -->
    <div class="col-lg-6">
        <div class="dc-card p-4 h-100">
            <h5 class="fw-bold mb-3 text-dark d-flex align-items-center gap-2">
                <i class="bi bi-piggy-bank text-success"></i> Rekomendasi Tabungan Cerdas
            </h5>
            <div class="p-3 bg-success bg-opacity-10 rounded-3 mb-3 border border-success border-opacity-25">
                <div class="small text-muted mb-1">Rekomendasi Setoran Bulanan Ideal:</div>
                <div class="fs-4 fw-bold text-success mb-1"><?= \App\Helpers\Format::rupiah($saving_recs['recommended_monthly_saving']) ?></div>
                <span class="small text-secondary">
                    (Sekitar <?= $saving_recs['savings_rate_recommended'] ?>% dari pemasukan bulanan berdasarkan surplus kas aktual Anda).
                </span>
            </div>

            <?php if (empty($saving_recs['goals_analysis'])): ?>
                <div class="text-center py-3 text-muted small">
                    Belum ada target tabungan aktif. <a href="<?= \App\Config\App::url('savings') ?>">Buat Target Tabungan</a> untuk melihat kalkulasi waktu pencapaian.
                </div>
            <?php else: ?>
                <h6 class="small fw-bold text-muted text-uppercase mb-2">Simulasi Target Tabungan Anda:</h6>
                <div class="list-group list-group-flush">
                    <?php foreach ($saving_recs['goals_analysis'] as $ga): ?>
                        <div class="list-group-item px-0 py-2 border-0">
                            <div class="d-flex justify-content-between align-items-center mb-1">
                                <span class="fw-semibold small text-dark"><?= \App\Helpers\Format::sanitize($ga['name']) ?></span>
                                <span class="small text-success fw-bold"><?= $ga['percentage'] ?>%</span>
                            </div>
                            <div class="progress mb-2" style="height: 6px;">
                                <div class="progress-bar bg-success" role="progressbar" style="width: <?= min(100, $ga['percentage']) ?>%"></div>
                            </div>
                            <div class="small text-muted d-flex justify-content-between">
                                <span>Estimasi Waktu Normal: <strong><?= $ga['est_months_normal'] ?> bulan</strong></span>
                                <?php if ($ga['time_saved_months'] > 0): ?>
                                    <span class="text-success fw-medium">Lebih Cepat <?= $ga['time_saved_months'] ?> bln (Skema +50%)</span>
                                <?php endif; ?>
                            </div>
                        </div>
                    <?php endforeach; ?>
                </div>
            <?php endif; ?>
        </div>
    </div>

    <!-- 4. REKOMENDASI ANGGARAN (BUDGET RECOMMENDATIONS) -->
    <div class="col-12">
        <div class="dc-card p-4">
            <div class="d-flex flex-column flex-md-row align-items-md-center justify-content-between gap-3 mb-3">
                <div>
                    <h5 class="fw-bold mb-1 text-dark d-flex align-items-center gap-2">
                        <i class="bi bi-pie-chart text-primary"></i> Rekomendasi Batas Anggaran Kategori
                    </h5>
                    <span class="badge bg-secondary-subtle text-secondary small">
                        <?= $budget_recs['label_notice'] ?>
                    </span>
                </div>
                <div class="text-md-end">
                    <span class="small text-muted d-block">Pemasukan Rata-rata: <strong><?= \App\Helpers\Format::rupiah($budget_recs['average_monthly_income']) ?></strong></span>
                    <span class="small text-muted d-block">Total Anggaran Disarankan: <strong><?= \App\Helpers\Format::rupiah($budget_recs['total_recommended_budget']) ?></strong> (<?= $budget_recs['budget_income_ratio'] ?>%)</span>
                </div>
            </div>

            <?php if (empty($budget_recs['recommendations'])): ?>
                <div class="text-center py-4 text-muted small">
                    Belum cukup data riwayat transaksi untuk menghitung rata-rata kategori pengeluaran.
                </div>
            <?php else: ?>
                <div class="table-responsive">
                    <table class="table table-hover align-middle mb-0">
                        <thead class="table-light small text-muted">
                            <tr>
                                <th>Kategori</th>
                                <th class="text-end">Rata-rata Historis</th>
                                <th class="text-end">Batas Anggaran Disarankan</th>
                                <th class="text-end">Potensi Hemat</th>
                                <th>Alasan &amp; Rasional</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($budget_recs['recommendations'] as $br): ?>
                                <tr>
                                    <td>
                                        <div class="d-flex align-items-center gap-2">
                                            <span class="badge rounded-circle p-2 text-white" style="background-color: <?= $br['category_color'] ?>;">
                                                <i class="bi <?= $br['category_icon'] ?>"></i>
                                            </span>
                                            <span class="fw-semibold small text-dark"><?= \App\Helpers\Format::sanitize($br['category_name']) ?></span>
                                        </div>
                                    </td>
                                    <td class="text-end small text-muted"><?= \App\Helpers\Format::rupiah($br['historical_average']) ?></td>
                                    <td class="text-end fw-bold text-primary"><?= \App\Helpers\Format::rupiah($br['recommended_amount']) ?></td>
                                    <td class="text-end small text-success fw-medium">
                                        <?= $br['potential_saving'] > 0 ? '+' . \App\Helpers\Format::rupiah($br['potential_saving']) : '-' ?>
                                    </td>
                                    <td class="small text-muted" style="max-width: 320px;"><?= \App\Helpers\Format::sanitize($br['rationale']) ?></td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            <?php endif; ?>
        </div>
    </div>
</div>
