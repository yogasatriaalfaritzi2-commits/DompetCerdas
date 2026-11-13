<div class="row justify-content-center py-5">
    <div class="col-md-8 col-lg-6 text-center">
        <div class="dc-card p-5">
            <div class="display-1 fw-bold text-primary mb-3">404</div>
            <h2 class="fw-bold mb-3">Halaman Tidak Ditemukan</h2>
            <p class="text-muted mb-4">
                Maaf, halaman atau rute yang Anda tuju tidak tersedia atau telah dipindahkan.
            </p>
            <div class="d-flex justify-content-center gap-2">
                <a href="<?= \App\Config\App::url() ?>" class="btn btn-primary px-4 rounded-pill">
                    <i class="bi bi-house-door me-1"></i> Kembali ke Beranda
                </a>
                <a href="javascript:history.back()" class="btn btn-outline-secondary px-4 rounded-pill">
                    <i class="bi bi-arrow-left me-1"></i> Kembali Sebelumnya
                </a>
            </div>
        </div>
    </div>
</div>
