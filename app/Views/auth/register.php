<div class="row justify-content-center py-4">
    <div class="col-md-7 col-lg-6">
        <div class="dc-card p-4 p-md-5">
            <div class="text-center mb-4">
                <span class="brand-icon mb-2" style="width: 48px; height: 48px; font-size: 1.5rem;">
                    <i class="bi bi-person-plus"></i>
                </span>
                <h3 class="fw-bold mt-2 mb-1">Daftar Akun Baru</h3>
                <p class="text-muted small">Mulai kelola finansial dengan fitur pintar dan aman.</p>
            </div>

            <form action="<?= \App\Config\App::url('register') ?>" method="POST">
                <!-- CSRF Protection -->
                <input type="hidden" name="_csrf_token" value="<?= \App\Helpers\Session::csrfToken() ?>">

                <div class="mb-3">
                    <label for="name" class="form-label small fw-semibold">Nama Lengkap</label>
                    <div class="input-group">
                        <span class="input-group-text bg-light border-end-0 text-muted"><i class="bi bi-person"></i></span>
                        <input type="text" class="form-control border-start-0" id="name" name="name" placeholder="Misal: Budi Santoso" required autofocus>
                    </div>
                </div>

                <div class="mb-3">
                    <label for="email" class="form-label small fw-semibold">Alamat Email</label>
                    <div class="input-group">
                        <span class="input-group-text bg-light border-end-0 text-muted"><i class="bi bi-envelope"></i></span>
                        <input type="email" class="form-control border-start-0" id="email" name="email" placeholder="nama@email.com" required>
                    </div>
                </div>

                <div class="mb-3">
                    <label for="phone" class="form-label small fw-semibold">Nomor WhatsApp / HP (Opsional)</label>
                    <div class="input-group">
                        <span class="input-group-text bg-light border-end-0 text-muted"><i class="bi bi-telephone"></i></span>
                        <input type="tel" class="form-control border-start-0" id="phone" name="phone" placeholder="081234567890">
                    </div>
                </div>

                <div class="row g-2 mb-4">
                    <div class="col-md-6">
                        <label for="password" class="form-label small fw-semibold">Kata Sandi</label>
                        <div class="input-group">
                            <span class="input-group-text bg-light border-end-0 text-muted"><i class="bi bi-lock"></i></span>
                            <input type="password" class="form-control border-start-0" id="password" name="password" placeholder="Min. 8 karakter" required minlength="8">
                        </div>
                    </div>
                    <div class="col-md-6">
                        <label for="password_confirmation" class="form-label small fw-semibold">Konfirmasi Sandi</label>
                        <div class="input-group">
                            <span class="input-group-text bg-light border-end-0 text-muted"><i class="bi bi-check2-circle"></i></span>
                            <input type="password" class="form-control border-start-0" id="password_confirmation" name="password_confirmation" placeholder="Ulangi sandi" required minlength="8">
                        </div>
                    </div>
                </div>

                <button type="submit" class="btn btn-primary w-100 py-2 rounded-pill fw-medium shadow-sm mb-3">
                    <i class="bi bi-check-lg me-1"></i> Buat Akun DompetCerdas
                </button>
            </form>

            <div class="text-center mt-3 pt-3 border-top">
                <p class="small text-muted mb-0">
                    Sudah memiliki akun? 
                    <a href="<?= \App\Config\App::url('login') ?>" class="text-primary fw-semibold text-decoration-none">Masuk di sini</a>
                </p>
            </div>
        </div>
    </div>
</div>
