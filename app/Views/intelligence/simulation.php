<div class="row gy-4">
    <!-- Header Hero Simulasi Keuangan -->
    <div class="col-12">
        <div class="card border-0 shadow-sm rounded-4 overflow-hidden" style="background: linear-gradient(135deg, #1e293b 0%, #0f172a 100%);">
            <div class="card-body p-4 p-md-5 text-white">
                <span class="badge bg-primary bg-opacity-75 text-white px-3 py-1 rounded-pill small mb-2">
                    <i class="bi bi-calculator me-1"></i> Interactive Financial Sandbox
                </span>
                <h2 class="display-6 fw-bold mb-2">Simulasi Skenario Keuangan</h2>
                <p class="text-white-50 lead fs-6 mb-0">
                    Coba berbagai skenario "Bagaimana Jika?" secara aman. Simulasi ini berjalan di memori interaktif dan <strong>tidak akan mengubah data transaksi asli</strong> Anda.
                </p>
            </div>
        </div>
    </div>

    <!-- Panel Kontrol Skenario -->
    <div class="col-lg-5">
        <div class="dc-card p-4">
            <h5 class="fw-bold mb-3 text-dark d-flex align-items-center gap-2">
                <i class="bi bi-sliders text-primary"></i> Pilih Skenario Simulasi
            </h5>

            <div class="mb-3">
                <label class="form-label small fw-semibold">Jenis Skenario</label>
                <select id="scenarioSelector" class="form-select">
                    <option value="reduce_category_expense">1. Kurangi Pengeluaran Kategori Tertentu (X%)</option>
                    <option value="monthly_saving_target">2. Menabung Rutin Rp Y / Bulan (Waktu Capai Target)</option>
                    <option value="income_drop">3. Pemasukan Turun X% (Ketahanan Arus Kas)</option>
                    <option value="expense_cut_for_target">4. Pemangkasan Belanja untuk Capai Target dalam Z Bulan</option>
                </select>
            </div>

            <!-- Form Skenario 1: Kurangi Pengeluaran Kategori -->
            <div id="formScenario1" class="scenario-form">
                <div class="mb-3">
                    <label class="form-label small fw-semibold">Pilih Kategori Pengeluaran</label>
                    <select id="s1_category" class="form-select">
                        <?php foreach ($categories as $cat): ?>
                            <option value="<?= $cat['id'] ?>"><?= \App\Helpers\Format::sanitize($cat['name']) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="mb-3">
                    <label class="form-label small fw-semibold">Persentase Penghematan (%)</label>
                    <input type="range" class="form-range" id="s1_percent" min="5" max="80" step="5" value="20" oninput="document.getElementById('s1_val').innerText = this.value + '%'">
                    <div class="small text-muted text-end"><span id="s1_val" class="fw-bold text-primary">20%</span> pengurangan belanja</div>
                </div>
            </div>

            <!-- Form Skenario 2: Menabung Rutin -->
            <div id="formScenario2" class="scenario-form d-none">
                <div class="mb-3">
                    <label class="form-label small fw-semibold">Nominal Target Tabungan (Rp)</label>
                    <input type="number" id="s2_target" class="form-control" value="10000000" step="500000">
                </div>
                <div class="mb-3">
                    <label class="form-label small fw-semibold">Alokasi Setoran per Bulan (Rp)</label>
                    <input type="number" id="s2_monthly" class="form-control" value="500000" step="50000">
                </div>
            </div>

            <!-- Form Skenario 3: Pemasukan Turun -->
            <div id="formScenario3" class="scenario-form d-none">
                <div class="mb-3">
                    <label class="form-label small fw-semibold">Penurunan Pemasukan (%)</label>
                    <input type="range" class="form-range" id="s3_percent" min="5" max="70" step="5" value="15" oninput="document.getElementById('s3_val').innerText = this.value + '%'">
                    <div class="small text-muted text-end"><span id="s3_val" class="fw-bold text-danger">15%</span> penurunan pendapatan</div>
                </div>
            </div>

            <!-- Form Skenario 4: Pemangkasan untuk Target -->
            <div id="formScenario4" class="scenario-form d-none">
                <div class="mb-3">
                    <label class="form-label small fw-semibold">Target Dana Diinginkan (Rp)</label>
                    <input type="number" id="s4_target" class="form-control" value="6000000" step="500000">
                </div>
                <div class="mb-3">
                    <label class="form-label small fw-semibold">Target Waktu Capai (Bulan)</label>
                    <input type="number" id="s4_months" class="form-control" value="6" min="1" max="60">
                </div>
            </div>

            <div class="d-grid mt-4">
                <button id="btnRunSimulation" class="btn btn-primary rounded-pill py-2 fw-medium shadow-sm">
                    <i class="bi bi-play-circle me-1"></i> Jalankan Simulasi
                </button>
            </div>
        </div>
    </div>

    <!-- Panel Hasil Simulasi -->
    <div class="col-lg-7">
        <div class="dc-card p-4 h-100">
            <div class="d-flex align-items-center justify-content-between mb-3">
                <h5 class="fw-bold mb-0 text-dark d-flex align-items-center gap-2">
                    <i class="bi bi-clipboard-data text-success"></i> Hasil &amp; Proyeksi Simulasi
                </h5>
                <button id="btnSaveSimulation" class="btn btn-outline-success btn-sm rounded-pill px-3 d-none">
                    <i class="bi bi-bookmark-plus me-1"></i> Simpan Hasil
                </button>
            </div>

            <!-- Summary Box -->
            <div id="simSummaryBox" class="alert alert-primary border-0 rounded-4 p-3 mb-4">
                <i class="bi bi-info-circle me-1"></i> Pilih parameter skenario di samping kiri dan klik <strong>Jalankan Simulasi</strong> untuk melihat hasil proyeksi.
            </div>

            <!-- Comparison Table -->
            <div class="table-responsive mb-4">
                <table class="table table-hover align-middle mb-0">
                    <thead class="table-light small text-muted">
                        <tr>
                            <th>Parameter Finansial</th>
                            <th class="text-end">Kondisi Aktual</th>
                            <th class="text-end">Hasil Simulasi</th>
                            <th class="text-end">Selisih Dampak</th>
                        </tr>
                    </thead>
                    <tbody id="simComparisonBody">
                        <tr>
                            <td colspan="4" class="text-center text-muted small py-3">Belum ada simulasi dijalankan.</td>
                        </tr>
                    </tbody>
                </table>
            </div>

            <!-- Chart Preview -->
            <div class="mt-3">
                <h6 class="small fw-bold text-muted text-uppercase mb-2">Grafik Proyeksi Skenario</h6>
                <div style="position: relative; height: 220px;">
                    <canvas id="simulationChart"></canvas>
                </div>
            </div>
        </div>
    </div>

    <!-- Riwayat Simulasi Tersimpan -->
    <?php if (!empty($saved_simulations)): ?>
        <div class="col-12">
            <div class="dc-card p-4">
                <h5 class="fw-bold mb-3 text-dark d-flex align-items-center gap-2">
                    <i class="bi bi-clock-history text-secondary"></i> Simulasi yang Pernah Disimpan
                </h5>
                <div class="row g-3">
                    <?php foreach ($saved_simulations as $sim): ?>
                        <div class="col-md-6 col-lg-4">
                            <div class="p-3 bg-light rounded-4 border h-100 position-relative">
                                <form action="<?= \App\Config\App::url('intelligence/simulation/delete/' . $sim['id']) ?>" method="POST" class="position-absolute top-0 end-0 p-2">
                                    <button type="submit" class="btn btn-link text-danger p-0" onclick="return confirm('Hapus simulasi ini?')">
                                        <i class="bi bi-trash"></i>
                                    </button>
                                </form>
                                <h6 class="fw-bold text-dark small mb-1 pe-4"><?= \App\Helpers\Format::sanitize($sim['title']) ?></h6>
                                <span class="badge bg-secondary-subtle text-secondary small mb-2"><?= $sim['scenario_type'] ?></span>
                                <p class="small text-muted mb-0" style="font-size: 0.8rem;"><?= \App\Helpers\Format::sanitize($sim['results']['summary_text'] ?? '-') ?></p>
                            </div>
                        </div>
                    <?php endforeach; ?>
                </div>
            </div>
        </div>
    <?php endif; ?>
</div>

<script>
let simChart = null;
let lastSimulationResult = null;

document.addEventListener('DOMContentLoaded', function () {
    const selector = document.getElementById('scenarioSelector');
    const forms = {
        'reduce_category_expense': document.getElementById('formScenario1'),
        'monthly_saving_target': document.getElementById('formScenario2'),
        'income_drop': document.getElementById('formScenario3'),
        'expense_cut_for_target': document.getElementById('formScenario4'),
    };

    selector.addEventListener('change', function () {
        Object.keys(forms).forEach(key => forms[key].classList.add('d-none'));
        if (forms[this.value]) {
            forms[this.value].classList.remove('d-none');
        }
    });

    document.getElementById('btnRunSimulation').addEventListener('click', runCurrentSimulation);
    document.getElementById('btnSaveSimulation').addEventListener('click', saveCurrentSimulation);
});

async function runCurrentSimulation() {
    const scenarioType = document.getElementById('scenarioSelector').value;
    let params = {};

    if (scenarioType === 'reduce_category_expense') {
        params = {
            category_id: document.getElementById('s1_category').value,
            reduce_percent: document.getElementById('s1_percent').value
        };
    } else if (scenarioType === 'monthly_saving_target') {
        params = {
            target_amount: document.getElementById('s2_target').value,
            monthly_contribution: document.getElementById('s2_monthly').value
        };
    } else if (scenarioType === 'income_drop') {
        params = {
            drop_percent: document.getElementById('s3_percent').value
        };
    } else if (scenarioType === 'expense_cut_for_target') {
        params = {
            target_amount: document.getElementById('s4_target').value,
            target_months: document.getElementById('s4_months').value
        };
    }

    try {
        const res = await fetch('<?= \App\Config\App::url('intelligence/simulation/run') ?>', {
            method: 'POST',
            headers: { 'Content-Type': 'application/json' },
            body: JSON.stringify({ scenario_type: scenarioType, params: params })
        });
        const json = await res.json();

        if (json.success && json.data) {
            renderSimulationResults(json.data);
            lastSimulationResult = json.data;
            document.getElementById('btnSaveSimulation').classList.remove('d-none');
        }
    } catch (e) {
        console.error(e);
        alert('Gagal menjalankan simulasi.');
    }
}

function renderSimulationResults(data) {
    document.getElementById('simSummaryBox').innerHTML = `<i class="bi bi-lightbulb-fill text-warning me-2"></i> ${data.summary_text}`;

    // Table
    const tbody = document.getElementById('simComparisonBody');
    tbody.innerHTML = '';
    const formatRp = (num) => new Intl.NumberFormat('id-ID', { style: 'currency', currency: 'IDR', maximumFractionDigits: 0 }).format(num);

    (data.comparison_table || []).forEach(row => {
        const tr = document.createElement('tr');
        const diffColor = row.diff > 0 ? 'text-success' : (row.diff < 0 ? 'text-primary' : 'text-muted');
        const diffSign = row.diff > 0 ? '+' : '';
        tr.innerHTML = `
            <td class="small fw-semibold text-dark">${row.parameter}</td>
            <td class="text-end small text-muted">${formatRp(row.baseline)}</td>
            <td class="text-end small fw-bold text-dark">${formatRp(row.simulated)}</td>
            <td class="text-end small fw-bold ${diffColor}">${diffSign}${formatRp(row.diff)}</td>
        `;
        tbody.appendChild(tr);
    });

    // Chart
    renderSimulationChart(data.chart_data);
}

function renderSimulationChart(chartData) {
    const ctx = document.getElementById('simulationChart');
    if (!ctx || !chartData || !chartData.labels) return;

    if (simChart) {
        simChart.destroy();
    }

    const datasets = (chartData.series || []).map((s, idx) => ({
        label: s.name,
        data: s.data,
        borderColor: idx === 0 ? '#6c757d' : '#0d6efd',
        backgroundColor: idx === 0 ? 'rgba(108, 117, 125, 0.1)' : 'rgba(13, 110, 253, 0.1)',
        fill: true,
        tension: 0.3
    }));

    simChart = new Chart(ctx, {
        type: 'line',
        data: {
            labels: chartData.labels,
            datasets: datasets
        },
        options: {
            responsive: true,
            maintainAspectRatio: false,
            plugins: { legend: { position: 'top' } },
            scales: {
                y: {
                    beginAtZero: true,
                    ticks: {
                        callback: function(v) { return 'Rp ' + (v / 1000) + 'k'; }
                    }
                }
            }
        }
    });
}

async function saveCurrentSimulation() {
    if (!lastSimulationResult) return;
    const title = prompt('Beri nama untuk simulasi ini:', 'Simulasi Finansial ' + new Date().toLocaleDateString('id-ID'));
    if (!title) return;

    try {
        const res = await fetch('<?= \App\Config\App::url('intelligence/simulation/save') ?>', {
            method: 'POST',
            headers: { 'Content-Type': 'application/json' },
            body: JSON.stringify({
                title: title,
                scenario_type: lastSimulationResult.scenario_type,
                params: {},
                results: lastSimulationResult
            })
        });
        const json = await res.json();
        if (json.success) {
            alert('Simulasi berhasil disimpan!');
            location.reload();
        } else {
            alert('Gagal menyimpan.');
        }
    } catch (e) {
        alert('Terjadi kesalahan.');
    }
}
</script>
