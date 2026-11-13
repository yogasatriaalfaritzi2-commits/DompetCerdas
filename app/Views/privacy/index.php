<div class="row gy-4">
    <!-- Header Hero Privacy Center -->
    <div class="col-12">
        <div class="card border-0 shadow-sm rounded-4 overflow-hidden" style="background: linear-gradient(135deg, #1e293b 0%, #0f172a 100%);">
            <div class="card-body p-4 p-md-5 text-white">
                <span class="badge bg-primary bg-opacity-75 text-white px-3 py-1 rounded-pill small mb-2">
                    <i class="bi bi-shield-lock me-1"></i> Data Privacy &amp; Personalization Control
                </span>
                <h2 class="display-6 fw-bold mb-2">Pusat Privasi &amp; Personalisasi</h2>
                <p class="text-white-50 lead fs-6 mb-0">
                    Kendali penuh atas data Anda, transparansi pemrosesan asisten AI, pengaturan personalisasi antarmuka, serta opsi ekspor dan penghapusan data secara aman.
                </p>
            </div>
        </div>
    </div>

    <!-- Informasi Kebijakan Data & AI -->
    <div class="col-12">
        <div class="dc-card p-4">
            <h5 class="fw-bold mb-3 text-dark d-flex align-items-center gap-2">
                <i class="bi bi-info-circle text-primary"></i> Transparansi Penggunaan Data &amp; AI
            </h5>
            <div class="row g-3">
                <div class="col-md-4">
                    <div class="p-3 bg-light rounded-4 h-100 border">
                        <h6 class="fw-bold text-dark small mb-2"><i class="bi bi-database me-1 text-primary"></i> Data yang Disimpan</h6>
                        <p class="small text-muted mb-0">
                            Kami menyimpan informasi profil dasar (nama, email, hash kata sandi terenkripsi), nama akun/dompet, catatan transaksi, tagihan, dan target tabungan Anda di database lokal yang terlindungi.
                        </p>
                    </div>
                </div>
                <div class="col-md-4">
                    <div class="p-3 bg-light rounded-4 h-100 border">
                        <h6 class="fw-bold text-dark small mb-2"><i class="bi bi-cpu me-1 text-warning"></i> Data yang Dikirim ke AI</h6>
                        <p class="small text-muted mb-0">
                            Jika fitur AI aktif, hanya <strong>data ringkasan agregat</strong> (total pemasukan, total belanja, persentase kategori, status target) yang dikirim. <strong>Nama lengkap, email, nomor rekening, dan catatan pribadi tidak pernah dikirimkan</strong>.
                        </p>
                    </div>
                </div>
                <div class="col-md-4">
                    <div class="p-3 bg-light rounded-4 h-100 border">
                        <h6 class="fw-bold text-dark small mb-2"><i class="bi bi-person-check me-1 text-success"></i> Kendali Penuh Pengguna</h6>
                        <p class="small text-muted mb-0">
                            Anda bebas menonaktifkan asisten AI kapan saja, menyesuaikan widget dashboard, mengekspor seluruh data dalam format JSON standar, atau menghapus akun secara permanen.
                        </p>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Pengaturan Personalisasi & Preferensi Pengguna -->
    <div class="col-lg-8">
        <div class="dc-card p-4 h-100">
            <h5 class="fw-bold mb-3 text-dark d-flex align-items-center gap-2">
                <i class="bi bi-sliders text-primary"></i> Pengaturan Personalisasi &amp; Notifikasi
            </h5>

            <form action="<?= \App\Config\App::url('privacy/update') ?>" method="POST">
                <input type="hidden" name="_csrf_token" value="<?= \App\Helpers\Session::csrfToken() ?>">

                <!-- Saklar AI & Personalisasi -->
                <div class="p-3 bg-primary bg-opacity-10 rounded-4 mb-4 border border-primary border-opacity-25">
                    <h6 class="fw-bold text-primary mb-2">Kontrol Fitur Cerdas</h6>
                    <div class="form-check form-switch mb-2">
                        <input class="form-check-input" type="checkbox" role="switch" id="ai_enabled" name="ai_enabled" value="1" <?= !empty($preferences['ai_enabled']) ? 'checked' : '' ?>>
                        <label class="form-check-label small fw-semibold text-dark" for="ai_enabled">
                            Aktifkan Asisten AI Keuangan
                        </label>
                        <div class="form-text small">Jika dinonaktifkan, asisten AI tidak akan menerima atau memproses data keuangan Anda.</div>
                    </div>
                    <div class="form-check form-switch">
                        <input class="form-check-input" type="checkbox" role="switch" id="personalization_enabled" name="personalization_enabled" value="1" <?= !empty($preferences['personalization_enabled']) ? 'checked' : '' ?>>
                        <label class="form-check-label small fw-semibold text-dark" for="personalization_enabled">
                            Aktifkan Personalisasi Dashboard
                        </label>
                        <div class="form-text small">Menyesuaikan tampilan dan susunan widget sesuai preferensi Anda di bawah ini.</div>
                    </div>
                </div>

                <!-- Pilihan Periode Dashboard -->
                <div class="mb-4">
                    <label class="form-label small fw-semibold">Pilihan Periode Ringkasan Dashboard</label>
                    <select name="dashboard_period" class="form-select">
                        <option value="this_month" <?= ($preferences['dashboard_period'] ?? '') === 'this_month' ? 'selected' : '' ?>>Bulan Berjalan (Default)</option>
                        <option value="last_month" <?= ($preferences['dashboard_period'] ?? '') === 'last_month' ? 'selected' : '' ?>>Bulan Lalu</option>
                    </select>
                </div>

                <!-- Visibilitas Widget Dashboard -->
                <h6 class="fw-bold text-dark small text-uppercase mb-2">Visibilitas Widget di Dashboard</h6>
                <div class="row g-2 mb-4">
                    <div class="col-sm-6">
                        <div class="form-check form-switch">
                            <input class="form-check-input" type="checkbox" role="switch" id="w_health" name="widget_health_score" value="1" <?= !empty($preferences['widget_health_score']) ? 'checked' : '' ?>>
                            <label class="form-check-label small" for="w_health">Financial Health Score</label>
                        </div>
                    </div>
                    <div class="col-sm-6">
                        <div class="form-check form-switch">
                            <input class="form-check-input" type="checkbox" role="switch" id="w_patterns" name="widget_spending_patterns" value="1" <?= !empty($preferences['widget_spending_patterns']) ? 'checked' : '' ?>>
                            <label class="form-check-label small" for="w_patterns">Deteksi Pola Pengeluaran</label>
                        </div>
                    </div>
                    <div class="col-sm-6">
                        <div class="form-check form-switch">
                            <input class="form-check-input" type="checkbox" role="switch" id="w_saving" name="widget_saving_recommendations" value="1" <?= !empty($preferences['widget_saving_recommendations']) ? 'checked' : '' ?>>
                            <label class="form-check-label small" for="w_saving">Rekomendasi Tabungan</label>
                        </div>
                    </div>
                    <div class="col-sm-6">
                        <div class="form-check form-switch">
                            <input class="form-check-input" type="checkbox" role="switch" id="w_trend" name="widget_trend_chart" value="1" <?= !empty($preferences['widget_trend_chart']) ? 'checked' : '' ?>>
                            <label class="form-check-label small" for="w_trend">Grafik Tren 6 Bulan</label>
                        </div>
                    </div>
                    <div class="col-sm-6">
                        <div class="form-check form-switch">
                            <input class="form-check-input" type="checkbox" role="switch" id="w_acc" name="widget_accounts_list" value="1" <?= !empty($preferences['widget_accounts_list']) ? 'checked' : '' ?>>
                            <label class="form-check-label small" for="w_acc">Daftar Akun Kas</label>
                        </div>
                    </div>
                    <div class="col-sm-6">
                        <div class="form-check form-switch">
                            <input class="form-check-input" type="checkbox" role="switch" id="w_recent" name="widget_recent_transactions" value="1" <?= !empty($preferences['widget_recent_transactions']) ? 'checked' : '' ?>>
                            <label class="form-check-label small" for="w_recent">Transaksi Terbaru</label>
                        </div>
                    </div>
                </div>

                <!-- Pengaturan Notifikasi Cerdas -->
                <h6 class="fw-bold text-dark small text-uppercase mb-2">Preferensi Notifikasi Cerdas</h6>
                <div class="row g-2 mb-4">
                    <div class="col-sm-6">
                        <div class="form-check form-switch">
                            <input class="form-check-input" type="checkbox" role="switch" id="n_bill" name="notif_bill_due" value="1" <?= !empty($preferences['notif_bill_due']) ? 'checked' : '' ?>>
                            <label class="form-check-label small" for="n_bill">Tagihan Mendekati Jatuh Tempo</label>
                        </div>
                    </div>
                    <div class="col-sm-6">
                        <div class="form-check form-switch">
                            <input class="form-check-input" type="checkbox" role="switch" id="n_spending" name="notif_spending_increase" value="1" <?= !empty($preferences['notif_spending_increase']) ? 'checked' : '' ?>>
                            <label class="form-check-label small" for="n_spending">Lonjakan Pengeluaran Kategori</label>
                        </div>
                    </div>
                    <div class="col-sm-6">
                        <div class="form-check form-switch">
                            <input class="form-check-input" type="checkbox" role="switch" id="n_savings" name="notif_savings_target" value="1" <?= !empty($preferences['notif_savings_target']) ? 'checked' : '' ?>>
                            <label class="form-check-label small" for="n_savings">Progres Target Tabungan</label>
                        </div>
                    </div>
                    <div class="col-sm-6">
                        <div class="form-check form-switch">
                            <input class="form-check-input" type="checkbox" role="switch" id="n_summary" name="notif_monthly_summary" value="1" <?= !empty($preferences['notif_monthly_summary']) ? 'checked' : '' ?>>
                            <label class="form-check-label small" for="n_summary">Ringkasan Keuangan Bulanan</label>
                        </div>
                    </div>
                </div>

                <button type="submit" class="btn btn-primary rounded-pill px-4 fw-medium shadow-sm">
                    <i class="bi bi-check2-circle me-1"></i> Simpan Perubahan Preferensi
                </button>
            </form>
        </div>
    </div>

    <!-- Panel Ekspor Data & Hapus Akun -->
    <div class="col-lg-4">
        <div class="row g-4">
            <!-- Ekspor Data -->
            <div class="col-12">
                <div class="dc-card p-4">
                    <h6 class="fw-bold mb-2 text-dark"><i class="bi bi-download text-primary me-1"></i> Unduh Salinan Data</h6>
                    <p class="small text-muted mb-3">
                        Dapatkan salinan seluruh riwayat keuangan, akun, dan preferensi Anda dalam format JSON standar.
                    </p>
                    <a href="<?= \App\Config\App::url('privacy/export') ?>" class="btn btn-outline-primary btn-sm rounded-pill px-3">
                        <i class="bi bi-file-earmark-code me-1"></i> Ekspor Data Saya (.json)
                    </a>
                </div>
            </div>

            <!-- Penghapusan Akun Permanen -->
            <div class="col-12">
                <div class="dc-card p-4 border border-danger border-opacity-25 bg-danger bg-opacity-10">
                    <h6 class="fw-bold text-danger mb-2"><i class="bi bi-exclamation-triangle-fill me-1"></i> Hapus Akun Permanen</h6>
                    <p class="small text-muted mb-3">
                        Penghapusan akun bersifat final dan tidak dapat dibatalkan. Seluruh riwayat transaksi, rekening, dan tabungan akan dihapus secara permanen.
                    </p>
                    <button type="button" class="btn btn-danger btn-sm rounded-pill px-3" data-bs-toggle="modal" data-bs-target="#deleteAccountModal">
                        <i class="bi bi-trash me-1"></i> Ajukan Penghapusan Akun
                    </button>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- Modal Konfirmasi Hapus Akun -->
<div class="modal fade" id="deleteAccountModal" tabindex="-1">
    <div class="modal-dialog">
        <div class="modal-content border-0 shadow">
            <form action="<?= \App\Config\App::url('privacy/delete-account') ?>" method="POST">
                <input type="hidden" name="_csrf_token" value="<?= \App\Helpers\Session::csrfToken() ?>">
                <div class="modal-header bg-danger text-white border-0">
                    <h5 class="modal-title fw-bold">Konfirmasi Hapus Akun Permanen</h5>
                    <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body p-4">
                    <div class="alert alert-danger small border-0 mb-3">
                        <strong>Peringatan Keamanan:</strong> Tindakan ini akan menghapus seluruh data pengguna secara permanen dari server.
                    </div>
                    <div class="mb-3">
                        <label class="form-label small fw-semibold">Masukkan Kata Sandi Anda Saat Ini</label>
                        <input type="password" name="confirm_password" class="form-control" required placeholder="Kata sandi akun">
                    </div>
                    <div class="mb-3">
                        <label class="form-label small fw-semibold">Ketik kalimat persetujuan: <code>HAPUS AKUN SAYA</code></label>
                        <input type="text" name="confirmation_text" class="form-control" required placeholder="HAPUS AKUN SAYA">
                    </div>
                </div>
                <div class="modal-footer border-0 pt-0">
                    <button type="button" class="btn btn-light rounded-pill" data-bs-dismiss="modal">Batal</button>
                    <button type="submit" class="btn btn-danger rounded-pill px-4">Hapus Permanen Sekarang</button>
                </div>
            </form>
        </div>
    </div>
</div>
