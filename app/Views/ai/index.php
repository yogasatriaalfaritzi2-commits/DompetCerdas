<div class="row gy-4">
    <!-- Header Hero AI -->
    <div class="col-12">
        <div class="card border-0 shadow-sm rounded-4 overflow-hidden" style="background: linear-gradient(135deg, #1e293b 0%, #0f172a 100%);">
            <div class="card-body p-4 p-md-5 text-white">
                <div class="row align-items-center gy-3">
                    <div class="col-lg-8">
                        <div class="d-flex align-items-center gap-2 mb-2">
                            <span class="badge bg-primary bg-opacity-75 text-white px-3 py-1 rounded-pill small">
                                <i class="bi bi-robot me-1"></i> Asisten Cerdas Finansial
                            </span>
                            <span class="badge bg-secondary bg-opacity-50 text-white-50 px-2 py-1 rounded-pill small">
                                Provider: <strong class="text-white text-uppercase"><?= \App\Helpers\Format::sanitize($provider_name) ?></strong>
                            </span>
                        </div>
                        <h2 class="display-6 fw-bold mb-2">Analisis & Saran Penghematan Cerdas</h2>
                        <p class="text-white-50 lead fs-6 mb-4">
                            Dapatkan wawasan keuangan berbasis data nyata pengeluaran, tagihan, dan target tabungan Anda.
                        </p>
                        
                        <div class="d-flex flex-wrap gap-2">
                            <button id="btnRunAiAnalysis" class="btn btn-primary px-4 py-2 rounded-pill fw-medium shadow-sm">
                                <i class="bi bi-magic me-1"></i> Mulai Analisis Keuangan Sekarang
                            </button>
                            <button class="btn btn-outline-light px-3 py-2 rounded-pill small" data-bs-toggle="modal" data-bs-target="#privacyModal">
                                <i class="bi bi-shield-lock me-1"></i> Transparansi Privasi & Data
                            </button>
                        </div>
                    </div>
                    <div class="col-lg-4 text-lg-end">
                        <div class="p-3 bg-white bg-opacity-10 rounded-4 text-start border border-white border-opacity-10 d-inline-block">
                            <div class="small text-white-50 mb-1">Sisa Kuota Permintaan Jam Ini</div>
                            <div class="fs-4 fw-bold text-white"><span id="quotaDisplay"><?= $remaining_quota ?></span> Permintaan</div>
                            <div class="small text-white-50 mt-1">Dibatasi untuk menjaga keandalan sistem</div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Alert / Disclaimer Finansial Wajib -->
    <div class="col-12">
        <div class="alert alert-warning border-0 rounded-4 shadow-sm d-flex align-items-start gap-3 py-3 mb-0">
            <i class="bi bi-exclamation-triangle-fill fs-4 text-warning flex-shrink-0"></i>
            <div>
                <div class="fw-bold text-dark">Pernyataan Penyangkalan (Disclaimer) Keuangan:</div>
                <div class="small text-secondary">
                    Seluruh saran, proyeksi, dan wawasan keuangan yang dihasilkan oleh asisten AI ini bersifat <strong>edukasi dan panduan analitik umum</strong> berdasarkan data historis yang Anda catat. Ini <strong>bukan nasihat keuangan profesional, saran investasi berlisensi, ataupun jaminan hasil</strong>. Keputusan finansial akhir sepenuhnya berada di bawah pertimbangan dan tanggung jawab Anda.
                </div>
            </div>
        </div>
    </div>

    <!-- Loading State Card (Hidden by default) -->
    <div class="col-12 d-none" id="aiLoadingContainer">
        <div class="dc-card p-5 text-center">
            <div class="spinner-border text-primary mb-3" style="width: 3rem; height: 3rem;" role="status">
                <span class="visually-hidden">Memproses...</span>
            </div>
            <h5 class="fw-bold text-dark">Sedang Mengolah Data Finansial Anda...</h5>
            <p class="text-muted small mb-0">
                Menganalisis pergerakan saldo, rasio pengeluaran kategori, serta kewajiban tagihan secara aman.
            </p>
        </div>
    </div>

    <!-- Error State Container (Hidden by default) -->
    <div class="col-12 d-none" id="aiErrorContainer">
        <div class="alert alert-danger border-0 rounded-4 shadow-sm p-4 mb-0">
            <div class="d-flex align-items-center gap-2 mb-2">
                <i class="bi bi-x-circle-fill fs-4"></i>
                <h5 class="fw-bold mb-0">Gagal Mendapatkan Saran AI</h5>
            </div>
            <p id="aiErrorMessage" class="small mb-3 text-danger-emphasis">Terjadi gangguan saat memproses data.</p>
            <button id="btnRetryAi" class="btn btn-outline-danger btn-sm rounded-pill px-3">
                <i class="bi bi-arrow-clockwise me-1"></i> Coba Lagi
            </button>
        </div>
    </div>

    <!-- Live AI Results Container (Hidden until fetched) -->
    <div class="col-12 d-none" id="aiResultsContainer">
        <div class="dc-card p-4">
            <div class="d-flex align-items-center justify-content-between mb-3 pb-2 border-bottom">
                <div>
                    <h5 class="fw-bold mb-1 text-primary">
                        <i class="bi bi-stars me-1"></i> Hasil Analisis AI Terbaru
                    </h5>
                    <p class="text-muted small mb-0" id="aiSummaryText"></p>
                </div>
                <span class="badge bg-success-subtle text-success border border-success-subtle rounded-pill px-3 py-1" id="aiStatusBadge">
                    Aktif
                </span>
            </div>

            <div class="row g-3" id="aiInsightsList">
                <!-- Dynamically injected cards -->
            </div>
        </div>
    </div>

    <!-- Riwayat Wawasan Tersimpan -->
    <div class="col-12">
        <div class="dc-card p-4">
            <div class="d-flex align-items-center justify-content-between mb-3">
                <div>
                    <h5 class="fw-bold mb-1">Riwayat Wawasan & Rekomendasi Tersimpan</h5>
                    <p class="text-muted small mb-0">Catatan saran yang sebelumnya telah dianalisis untuk akun Anda.</p>
                </div>
                <span class="badge bg-light text-secondary border px-3 py-1"><?= count($recent_insights) ?> Catatan</span>
            </div>

            <?php if (empty($recent_insights)): ?>
                <div class="text-center py-5 text-muted" id="emptyHistoryNotice">
                    <i class="bi bi-chat-square-quote fs-1 d-block mb-2 text-secondary"></i>
                    <h6 class="fw-semibold">Belum Ada Rekomendasi Tersimpan</h6>
                    <p class="small text-muted mb-0">Klik tombol <strong>Mulai Analisis Keuangan Sekarang</strong> di atas untuk mendapatkan wawasan pertama Anda.</p>
                </div>
            <?php else: ?>
                <div class="row g-3" id="recentHistoryList">
                    <?php foreach ($recent_insights as $insight): ?>
                        <div class="col-md-6 col-lg-4" id="insight-card-<?= $insight['id'] ?>">
                            <div class="card h-100 border rounded-4 p-3 shadow-sm position-relative">
                                <div class="d-flex align-items-center justify-content-between mb-2">
                                    <?php 
                                        $badgeColor = match($insight['insight_type']) {
                                            'spending_anomaly' => 'bg-danger text-white',
                                            'investment_tip' => 'bg-info text-dark',
                                            default => 'bg-primary text-white',
                                        };
                                        $badgeLabel = match($insight['insight_type']) {
                                            'spending_anomaly' => 'Anomali Biaya',
                                            'investment_tip' => 'Kiat Finansial',
                                            default => 'Rekomendasi Hemat',
                                        };
                                    ?>
                                    <span class="badge <?= $badgeColor ?> rounded-pill small"><?= $badgeLabel ?></span>
                                    <button class="btn btn-sm btn-link text-muted p-0 text-decoration-none" title="Arsipkan wawasan ini" onclick="dismissInsight(<?= $insight['id'] ?>)">
                                        <i class="bi bi-x-lg"></i>
                                    </button>
                                </div>
                                <h6 class="fw-bold mb-2 text-dark"><?= \App\Helpers\Format::sanitize($insight['title']) ?></h6>
                                <p class="small text-secondary mb-3" style="white-space: pre-line;"><?= \App\Helpers\Format::sanitize($insight['content']) ?></p>
                                <div class="mt-auto pt-2 border-top d-flex justify-content-between align-items-center">
                                    <span class="text-muted" style="font-size: 0.75rem;">
                                        <i class="bi bi-clock me-1"></i><?= \App\Helpers\Format::tanggalIndo(date('Y-m-d', strtotime($insight['created_at']))) ?>
                                    </span>
                                </div>
                            </div>
                        </div>
                    <?php endforeach; ?>
                </div>
            <?php endif; ?>
        </div>
    </div>
</div>

<!-- Modal Transparansi Privasi & Data -->
<div class="modal fade" id="privacyModal" tabindex="-1" aria-labelledby="privacyModalLabel" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered modal-lg">
        <div class="modal-content border-0 rounded-4 shadow">
            <div class="modal-header border-0 pb-0">
                <h5 class="modal-title fw-bold text-dark d-flex align-items-center gap-2" id="privacyModalLabel">
                    <i class="bi bi-shield-check text-success"></i> Perlindungan Privasi & Keamanan Data AI
                </h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <div class="modal-body py-4">
                <div class="alert alert-info border-0 rounded-3 small mb-4">
                    <i class="bi bi-info-circle me-1"></i> <strong>Prinsip Kerahasiaan DompetCerdas:</strong> Kami tidak pernah mengirimkan kredensial, alamat email, password, nomor rekening, atau identitas pribadi pengguna ke penyedia layanan AI pihak ketiga.
                </div>

                <h6 class="fw-bold text-dark mb-2">Data Apa yang Digunakan?</h6>
                <ul class="small text-secondary mb-3">
                    <li>Total akumulasi angka pemasukan dan pengeluaran bulan berjalan.</li>
                    <li>Persentase & nominal pengeluaran berdasarkan nama kategori umum (contoh: "Makanan", "Transportasi").</li>
                    <li>Jumlah kewajiban tagihan dan tanggal jatuh tempo tanpa rincian nomor pelanggan pribadi.</li>
                    <li>Persentase progres pencapaian target tabungan impian Anda.</li>
                </ul>

                <h6 class="fw-bold text-dark mb-2">Pemeriksaan Transparansi Muatan (Payload Inspection)</h6>
                <p class="small text-muted mb-2">Anda dapat memeriksa secara langsung representasi JSON yang disiapkan untuk dikirim ke provider AI:</p>
                <div class="position-relative">
                    <button class="btn btn-sm btn-outline-primary mb-2 rounded-pill" onclick="loadPayloadInspection()">
                        <i class="bi bi-eye me-1"></i> Tampilkan Data Saya yang Akan Dianalisis
                    </button>
                    <pre id="payloadPreviewBox" class="bg-dark text-light p-3 rounded-3 small d-none" style="max-height: 250px; overflow-y: auto;"></pre>
                </div>
            </div>
            <div class="modal-footer border-0 pt-0">
                <button type="button" class="btn btn-secondary rounded-pill px-4" data-bs-dismiss="modal">Tutup</button>
            </div>
        </div>
    </div>
</div>

<script>
document.addEventListener('DOMContentLoaded', () => {
    const btnRun = document.getElementById('btnRunAiAnalysis');
    const btnRetry = document.getElementById('btnRetryAi');
    const loadingCard = document.getElementById('aiLoadingContainer');
    const errorCard = document.getElementById('aiErrorContainer');
    const errorMessage = document.getElementById('aiErrorMessage');
    const resultsContainer = document.getElementById('aiResultsContainer');
    const insightsList = document.getElementById('aiInsightsList');
    const summaryText = document.getElementById('aiSummaryText');
    const quotaDisplay = document.getElementById('quotaDisplay');

    async function executeAiAnalysis() {
        btnRun.disabled = true;
        loadingCard.classList.remove('d-none');
        errorCard.classList.add('d-none');
        resultsContainer.classList.add('d-none');
        insightsList.innerHTML = '';

        try {
            const res = await fetch('<?= \App\Config\App::url('ai/generate') ?>', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                    'Accept': 'application/json'
                }
            });

            const json = await res.json();

            if (json.remaining_quota !== undefined) {
                quotaDisplay.textContent = json.remaining_quota;
            }

            if (!res.ok || !json.success) {
                throw new Error(json.error || 'Terjadi kesalahan pada layanan AI.');
            }

            const data = json.data;
            summaryText.textContent = data.summary || 'Analisis selesai.';

            if (data.status === 'insufficient_data') {
                insightsList.innerHTML = `
                    <div class="col-12">
                        <div class="alert alert-info border-0 rounded-4 p-4 text-center">
                            <i class="bi bi-info-circle fs-2 text-info d-block mb-2"></i>
                            <h6 class="fw-bold text-dark">Data Keuangan Belum Cukup</h6>
                            <p class="small text-secondary mb-0">${data.note || 'Silakan lakukan beberapa transaksi terlebih dahulu agar asisten AI memiliki data nyata untuk dianalisis.'}</p>
                        </div>
                    </div>
                `;
            } else if (Array.isArray(data.insights) && data.insights.length > 0) {
                data.insights.forEach(item => {
                    const col = document.createElement('div');
                    col.className = 'col-md-6';
                    
                    let badgeClass = 'bg-primary text-white';
                    let typeLabel = 'Rekomendasi';
                    if (item.type === 'spending_anomaly') {
                        badgeClass = 'bg-danger text-white';
                        typeLabel = 'Anomali';
                    } else if (item.type === 'investment_tip') {
                        badgeClass = 'bg-info text-dark';
                        typeLabel = 'Kiat Tabungan';
                    }

                    col.innerHTML = `
                        <div class="card h-100 border rounded-4 p-3 shadow-sm">
                            <div class="d-flex align-items-center justify-content-between mb-2">
                                <span class="badge ${badgeClass} rounded-pill small">${typeLabel}</span>
                                ${item.potential_savings ? `<span class="badge bg-success-subtle text-success border border-success-subtle rounded-pill small">Hemat s.d Rp ${new Intl.NumberFormat('id-ID').format(item.potential_savings)}</span>` : ''}
                            </div>
                            <h6 class="fw-bold mb-2 text-dark">${item.title}</h6>
                            <p class="small text-secondary mb-3">${item.reason}</p>
                            ${item.supporting_metric ? `
                                <div class="p-2 bg-light rounded-3 small text-muted mt-auto border">
                                    <i class="bi bi-graph-up me-1 text-primary"></i> <strong>Fakta Pendukung:</strong> ${item.supporting_metric}
                                </div>
                            ` : ''}
                        </div>
                    `;
                    insightsList.appendChild(col);
                });
            } else {
                insightsList.innerHTML = `
                    <div class="col-12">
                        <div class="alert alert-light border rounded-3 text-center small text-muted">
                            Tidak ada anomali atau rekomendasi kritis untuk saat ini. Pengeluaran Anda berada dalam batas wajar.
                        </div>
                    </div>
                `;
            }

            resultsContainer.classList.remove('d-none');
        } catch (err) {
            errorMessage.textContent = err.message || 'Gagal terhubung ke asisten AI.';
            errorCard.classList.remove('d-none');
        } finally {
            loadingCard.classList.add('d-none');
            btnRun.disabled = false;
        }
    }

    btnRun.addEventListener('click', executeAiAnalysis);
    btnRetry.addEventListener('click', executeAiAnalysis);
});

async function loadPayloadInspection() {
    const box = document.getElementById('payloadPreviewBox');
    box.classList.remove('d-none');
    box.textContent = 'Memuat ringkasan data finansial...';

    try {
        const res = await fetch('<?= \App\Config\App::url('ai/inspect-payload') ?>');
        const json = await res.json();
        box.textContent = JSON.stringify(json, null, 2);
    } catch (e) {
        box.textContent = 'Gagal memuat transparansi payload.';
    }
}

async function dismissInsight(id) {
    if (!confirm('Arsipkan wawasan ini dari daftar tampilan?')) return;
    try {
        const res = await fetch('<?= \App\Config\App::url('ai/dismiss/') ?>' + id, { method: 'POST' });
        const json = await res.json();
        if (json.success) {
            const card = document.getElementById('insight-card-' + id);
            if (card) card.remove();
        }
    } catch (e) {
        console.error(e);
    }
}
</script>
