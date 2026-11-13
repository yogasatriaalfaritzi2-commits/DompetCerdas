<div class="row justify-content-center py-5">
    <div class="col-md-8 col-lg-6 text-center">
        <div class="dc-card p-5 border-danger">
            <div class="display-1 fw-bold text-danger mb-3">500</div>
            <h2 class="fw-bold mb-3">Terjadi Kesalahan Server</h2>
            <p class="text-muted mb-4">
                <?= isset($errorMessage) ? \App\Helpers\Format::sanitize($errorMessage) : 'Maaf, terjadi kendala internal pada server saat memproses permintaan Anda.' ?>
            </p>
            <?php if (!empty($trace) && \App\Config\App::isDebug()): ?>
                <div class="text-start bg-light p-3 rounded mb-4 overflow-auto" style="max-height: 200px;">
                    <pre class="small text-danger mb-0"><code><?= htmlspecialchars($trace) ?></code></pre>
                </div>
            <?php endif; ?>
            <div class="d-flex justify-content-center gap-2">
                <a href="<?= \App\Config\App::url() ?>" class="btn btn-primary px-4 rounded-pill">
                    <i class="bi bi-house-door me-1"></i> Ke Beranda
                </a>
            </div>
        </div>
    </div>
</div>
