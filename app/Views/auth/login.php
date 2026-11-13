<div class="row justify-content-center py-4">
    <div class="col-md-6 col-lg-5">
        <div class="dc-card p-4 p-md-5">
            <div class="text-center mb-4">
                <span class="brand-icon mb-2" style="width: 48px; height: 48px; font-size: 1.5rem;">
                    <i class="bi bi-wallet2"></i>
                </span>
                <h3 class="fw-bold mt-2 mb-1">Masuk ke DompetCerdas</h3>
                <p class="text-muted small">Kelola pemasukan, pengeluaran, dan utang piutang secara cerdas.</p>
            </div>

            <form action="<?= \App\Config\App::url('login') ?>" method="POST">
                <!-- CSRF Protection -->
                <input type="hidden" name="_csrf_token" value="<?= \App\Helpers\Session::csrfToken() ?>">

                <div class="mb-3">
                    <label for="email" class="form-label small fw-semibold">Alamat Email</label>
                    <div class="input-group">
                        <span class="input-group-text bg-light border-end-0 text-muted"><i class="bi bi-envelope"></i></span>
                        <input type="email" class="form-control border-start-0" id="email" name="email" placeholder="nama@email.com" required autofocus>
                    </div>
                </div>

                <div class="mb-4">
                    <div class="d-flex justify-content-between align-items-center">
                        <label for="password" class="form-label small fw-semibold mb-0">Kata Sandi</label>
                    </div>
                    <div class="input-group mt-1">
                        <span class="input-group-text bg-light border-end-0 text-muted"><i class="bi bi-lock"></i></span>
                        <input type="password" class="form-control border-start-0" id="password" name="password" placeholder="••••••••" required>
                    </div>
                    <div class="form-text small text-muted">Proteksi keamanan: Percobaan dibatasi maksimal 5 kali.</div>
                </div>

                <button type="submit" class="btn btn-primary w-100 py-2 rounded-pill fw-medium shadow-sm mb-3">
                    <i class="bi bi-box-arrow-in-right me-1"></i> Masuk Sekarang
                </button>
            </form>

            <div class="text-center mt-3 pt-3 border-top">
                <p class="small text-muted mb-0">
                    Belum punya akun? 
                    <a href="<?= \App\Config\App::url('register') ?>" class="text-primary fw-semibold text-decoration-none">Daftar Akun Baru</a>
                </p>
            </div>
        </div>
    </div>
</div>
