<div class="row gy-4">
    <!-- Header Notifikasi -->
    <div class="col-12">
        <div class="dc-card p-4">
            <div class="d-flex flex-column flex-md-row align-items-md-center justify-content-between gap-3">
                <div class="d-flex align-items-center gap-3">
                    <div class="brand-icon rounded-circle bg-warning bg-opacity-25 text-warning" style="width: 48px; height: 48px; font-size: 1.5rem;">
                        <i class="bi bi-bell-fill"></i>
                    </div>
                    <div>
                        <h4 class="fw-bold mb-0">Pusat Notifikasi &amp; Pengingat</h4>
                        <span class="small text-muted">
                            Anda memiliki <strong><?= $unread_count ?></strong> notifikasi belum dibaca.
                        </span>
                    </div>
                </div>
                <?php if ($unread_count > 0): ?>
                    <form action="<?= \App\Config\App::url('notifications/read-all') ?>" method="POST">
                        <input type="hidden" name="_csrf_token" value="<?= \App\Helpers\Session::csrfToken() ?>">
                        <button type="submit" class="btn btn-outline-primary btn-sm rounded-pill px-3">
                            <i class="bi bi-check2-all me-1"></i> Tandai Semua Dibaca
                        </button>
                    </form>
                <?php endif; ?>
            </div>
        </div>
    </div>

    <!-- Daftar Notifikasi -->
    <div class="col-12">
        <div class="dc-card p-4">
            <?php if (empty($notifications)): ?>
                <div class="text-center py-5">
                    <div class="text-muted mb-3"><i class="bi bi-bell-slash fs-1"></i></div>
                    <h6 class="fw-semibold">Tidak Ada Notifikasi</h6>
                    <p class="text-muted small mb-0">Semua pemberitahuan tagihan dan target tabungan akan muncul di sini.</p>
                </div>
            <?php else: ?>
                <div class="list-group list-group-flush">
                    <?php foreach ($notifications as $n): ?>
                        <div class="list-group-item px-0 py-3 d-flex align-items-start justify-content-between gap-3 <?= !$n['is_read'] ? 'bg-light bg-opacity-50 px-3 rounded-3 mb-2 border' : '' ?>">
                            <div class="d-flex gap-3">
                                <span class="badge bg-<?= $n['type'] ?> bg-opacity-10 text-<?= $n['type'] ?> p-2 rounded-circle" style="width: 38px; height: 38px; display: flex; align-items: center; justify-content: center; font-size: 1.1rem;">
                                    <?php if ($n['type'] === 'danger'): ?>
                                        <i class="bi bi-exclamation-octagon-fill"></i>
                                    <?php elseif ($n['type'] === 'warning'): ?>
                                        <i class="bi bi-exclamation-triangle-fill"></i>
                                    <?php elseif ($n['type'] === 'success'): ?>
                                        <i class="bi bi-check-circle-fill"></i>
                                    <?php else: ?>
                                        <i class="bi bi-info-circle-fill"></i>
                                    <?php endif; ?>
                                </span>
                                <div>
                                    <div class="d-flex align-items-center gap-2 mb-1">
                                        <h6 class="fw-bold mb-0 text-dark"><?= \App\Helpers\Format::sanitize($n['title']) ?></h6>
                                        <?php if (!$n['is_read']): ?>
                                            <span class="badge bg-primary rounded-pill small" style="font-size: 0.65rem;">Baru</span>
                                        <?php endif; ?>
                                    </div>
                                    <p class="small text-muted mb-1"><?= \App\Helpers\Format::sanitize($n['message']) ?></p>
                                    <span class="text-muted" style="font-size: 0.75rem;">
                                        <i class="bi bi-clock me-1"></i> <?= \App\Helpers\Format::tanggalIndo($n['created_at'], true) ?>
                                    </span>
                                </div>
                            </div>
                            <div class="d-flex align-items-center gap-2">
                                <?php if (!empty($n['action_url'])): ?>
                                    <a href="<?= \App\Config\App::url('notifications/view/' . $n['id']) ?>" class="btn btn-outline-primary btn-sm rounded-pill px-3">
                                        Lihat
                                    </a>
                                <?php endif; ?>
                                <?php if (!$n['is_read']): ?>
                                    <a href="<?= \App\Config\App::url('notifications/read/' . $n['id']) ?>" class="btn btn-light btn-sm rounded-circle p-1" title="Tandai telah dibaca">
                                        <i class="bi bi-check-lg"></i>
                                    </a>
                                <?php endif; ?>
                            </div>
                        </div>
                    <?php endforeach; ?>
                </div>
            <?php endif; ?>
        </div>
    </div>
</div>
