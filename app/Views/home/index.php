<div class="row gy-4">
    <!-- Hero / Welcome Banner Finansial Modern -->
    <div class="col-12">
        <div class="hero-gradient p-4 p-md-5 position-relative overflow-hidden rounded-4">
            <div class="row align-items-center">
                <div class="col-lg-8">
                    <span class="badge bg-primary bg-opacity-75 text-white mb-2 px-3 py-2 rounded-pill">
                        <i class="bi bi-shield-check me-1"></i> Sistem Manajemen Finansial Cerdas & Terintegrasi
                    </span>
                    <h1 class="display-6 fw-bold mb-2">Kelola Keuangan Anda Lebih Bijak</h1>
                    <p class="lead mb-4 text-white-50">
                        Pantau arus kas, catat utang dan piutang, target tabungan, dan jadwal tagihan Anda secara akurat dalam satu dasbor terpadu.
                    </p>
                    <div class="d-flex flex-wrap gap-2">
                        <a href="<?= \App\Config\App::url('login') ?>" class="btn btn-light px-4 py-2 rounded-pill fw-semibold shadow-sm">
                            <i class="bi bi-box-arrow-in-right me-1"></i> Masuk ke Akun
                        </a>
                        <a href="<?= \App\Config\App::url('register') ?>" class="btn btn-outline-light px-4 py-2 rounded-pill fw-medium">
                            <i class="bi bi-person-plus me-1"></i> Buat Akun Baru
                        </a>
                    </div>
                </div>
                <div class="col-lg-4 d-none d-lg-block text-end">
                    <i class="bi bi-wallet2 text-white-50" style="font-size: 7.5rem; opacity: 0.18;"></i>
                </div>
            </div>
        </div>
    </div>

    <!-- Panduan penggunaan -->
    <div class="col-12">
        <div class="dc-card p-4 p-md-5">
            <div class="mb-4">
                <h5 class="fw-bold mb-1">Mulai dalam Tiga Langkah</h5>
                <p class="text-muted small mb-0">Cara singkat menggunakan DompetCerdas untuk mencatat keuangan pribadi.</p>
            </div>
            <div class="row g-4">
                <div class="col-md-4">
                    <div class="dc-step">
                        <span class="dc-step-number">1</span>
                        <h6 class="fw-semibold mb-1">Buat akun</h6>
                        <p class="text-muted small mb-0">Daftar dengan email Anda. Setiap akun memiliki data yang terpisah dan aman.</p>
                    </div>
                </div>
                <div class="col-md-4">
                    <div class="dc-step">
                        <span class="dc-step-number">2</span>
                        <h6 class="fw-semibold mb-1">Catat transaksi</h6>
                        <p class="text-muted small mb-0">Masukkan pemasukan dan pengeluaran harian, lalu catat utang/piutang, tabungan, dan tagihan.</p>
                    </div>
                </div>
                <div class="col-md-4">
                    <div class="dc-step">
                        <span class="dc-step-number">3</span>
                        <h6 class="fw-semibold mb-1">Tinjau laporan</h6>
                        <p class="text-muted small mb-0">Lihat rangkuman bulanan dan unduh laporan CSV atau PDF kapan pun dibutuhkan.</p>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Fitur yang tersedia -->
    <div class="col-12">
        <div class="dc-card p-4 p-md-5">
            <div class="mb-4">
                <h5 class="fw-bold mb-1">Fitur DompetCerdas</h5>
                <p class="text-muted small mb-0">Peralatan yang tersedia untuk membantu pengelolaan keuangan Anda.</p>
            </div>
            <div class="row g-4">
                <div class="col-md-6 col-lg-4">
                    <i class="bi bi-wallet2 dc-feature-icon"></i>
                    <h6 class="fw-semibold mb-1">Multi-Akun &amp; Dompet</h6>
                    <p class="text-muted small mb-0">Kelola beberapa rekening dan dompet dalam satu tempat.</p>
                </div>
                <div class="col-md-6 col-lg-4">
                    <i class="bi bi-arrow-left-right dc-feature-icon"></i>
                    <h6 class="fw-semibold mb-1">Utang &amp; Piutang</h6>
                    <p class="text-muted small mb-0">Catat kewajiban dan piutang beserta cicilan serta jatuh temponya.</p>
                </div>
                <div class="col-md-6 col-lg-4">
                    <i class="bi bi-receipt dc-feature-icon"></i>
                    <h6 class="fw-semibold mb-1">Tagihan &amp; Transaksi Rutin</h6>
                    <p class="text-muted small mb-0">Catat jatuh tempo dan transaksi berulang agar tidak terlewat.</p>
                </div>
                <div class="col-md-6 col-lg-4">
                    <i class="bi bi-piggy-bank dc-feature-icon"></i>
                    <h6 class="fw-semibold mb-1">Target Tabungan</h6>
                    <p class="text-muted small mb-0">Tentukan tujuan dan pantau progres tabungan Anda.</p>
                </div>
                <div class="col-md-6 col-lg-4">
                    <i class="bi bi-bar-chart-line dc-feature-icon"></i>
                    <h6 class="fw-semibold mb-1">Laporan &amp; Ekspor</h6>
                    <p class="text-muted small mb-0">Lihat rangkuman keuangan dan unduh laporan dalam format CSV atau PDF.</p>
                </div>
                <div class="col-md-6 col-lg-4">
                    <i class="bi bi-robot dc-feature-icon"></i>
                    <h6 class="fw-semibold mb-1">Asisten AI</h6>
                    <p class="text-muted small mb-0">Tanyakan hal seputar keuangan pribadi Anda melalui asisten AI.</p>
                </div>
            </div>

            <div class="d-flex align-items-start gap-2 border-top mt-4 pt-3">
                <i class="bi bi-shield-lock text-muted"></i>
                <p class="text-muted small mb-0">
                    Kata sandi disimpan dalam bentuk hash, formulir dilindungi CSRF, dan data setiap akun dipisahkan di sisi server.
                </p>
            </div>
        </div>
    </div>
</div>
