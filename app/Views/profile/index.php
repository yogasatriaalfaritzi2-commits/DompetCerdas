<?php
$avatarSrc = \App\Services\AvatarService::src((int)($user['id'] ?? 0));
?>
<div class="row gy-4">
    <!-- Header Informasi Profil Pengguna -->
    <div class="col-12">
        <div class="dc-card p-4">
            <div class="d-flex flex-column flex-md-row align-items-md-center justify-content-between gap-3">
                <div class="d-flex align-items-center gap-3">
                    <?php if ($avatarSrc !== null): ?>
                        <button type="button" class="dc-avatar dc-avatar--clickable border-0 p-0 bg-transparent"
                                data-bs-toggle="modal" data-bs-target="#avatarViewModal"
                                title="Klik untuk melihat foto lebih besar">
                            <img src="<?= $avatarSrc ?>" alt="Foto profil <?= \App\Helpers\Format::sanitize($user['name']) ?>">
                        </button>
                    <?php else: ?>
                        <div class="dc-avatar">
                            <i class="bi bi-person"></i>
                        </div>
                    <?php endif; ?>
                    <div>
                        <h4 class="fw-bold mb-1"><?= \App\Helpers\Format::sanitize($user['name']) ?></h4>
                        <p class="text-muted small mb-0">
                            <i class="bi bi-envelope me-1"></i> <?= \App\Helpers\Format::sanitize($user['email']) ?>
                            &bull; 
                            <i class="bi bi-calendar3 me-1"></i> Terdaftar sejak <?= \App\Helpers\Format::tanggalIndo($user['created_at']) ?>
                        </p>
                    </div>
                </div>
                <div>
                    <a href="<?= \App\Config\App::url('logout') ?>" class="btn btn-outline-danger btn-sm px-3 rounded-pill">
                        <i class="bi bi-box-arrow-right me-1"></i> Keluar (Logout)
                    </a>
                </div>
            </div>

            <form id="avatarForm" action="<?= \App\Config\App::url('profile/avatar') ?>" method="POST" enctype="multipart/form-data"
                  class="mt-3 pt-3 border-top d-flex flex-wrap align-items-end gap-2">
                <input type="hidden" name="_csrf_token" value="<?= \App\Helpers\Session::csrfToken() ?>">
                <div class="flex-grow-1" style="min-width: 240px;">
                    <label class="form-label small fw-semibold mb-1" for="avatar_file">Foto Profil</label>
                    <input type="file" class="form-control form-control-sm" id="avatar_file" name="avatar"
                           accept="image/*" <?= $avatarSrc === null ? 'required' : '' ?>>
                    <div class="form-text small" id="avatar_help">
                        Pilih foto dari galeri, kamera, atau berkas perangkat Anda (JPG atau PNG, ukuran bebas).
                        Minimal 40 x 40 piksel.
                        <?= $avatarSrc === null ? 'Belum ada foto yang dipasang.' : 'Klik foto profil untuk melihat ukuran besar.' ?>
                    </div>
                </div>
                <button type="submit" class="btn btn-primary btn-sm px-3 rounded-pill">
                    <i class="bi bi-upload me-1"></i> Unggah Foto
                </button>
                <?php if ($avatarSrc !== null): ?>
                    <button type="button" class="btn btn-outline-secondary btn-sm px-3 rounded-pill"
                            data-bs-toggle="modal" data-bs-target="#avatarDeleteModal">
                        <i class="bi bi-trash me-1"></i> Hapus Foto
                    </button>
                <?php endif; ?>
            </form>
        </div>
    </div>

    <!-- Form Edit Profil & Form Ganti Kata Sandi -->
    <div class="col-lg-6">
        <div class="dc-card p-4 h-100">
            <h5 class="fw-bold mb-3 d-flex align-items-center gap-2">
                <i class="bi bi-person-gear text-primary"></i> Perbarui Data Profil
            </h5>
            <form action="<?= \App\Config\App::url('profile/update') ?>" method="POST">
                <input type="hidden" name="_csrf_token" value="<?= \App\Helpers\Session::csrfToken() ?>">

                <div class="mb-3">
                    <label class="form-label small fw-semibold">Nama Lengkap</label>
                    <input type="text" name="name" class="form-control" value="<?= \App\Helpers\Format::sanitize($user['name']) ?>" required>
                </div>

                <div class="mb-3">
                    <label class="form-label small fw-semibold">Alamat Email (Akun)</label>
                    <input type="email" class="form-control bg-light" value="<?= \App\Helpers\Format::sanitize($user['email']) ?>" readonly>
                    <div class="form-text small text-muted">Email digunakan sebagai identitas unik login dan tidak dapat diubah sembarangan.</div>
                </div>

                <div class="mb-3">
                    <label class="form-label small fw-semibold">Nomor WhatsApp / HP</label>
                    <input type="tel" name="phone" class="form-control" value="<?= \App\Helpers\Format::sanitize($user['phone'] ?? '') ?>" placeholder="08...">
                </div>

                <button type="submit" class="btn btn-primary btn-sm px-4 rounded-pill">
                    <i class="bi bi-save me-1"></i> Simpan Perubahan
                </button>
            </form>
        </div>
    </div>

    <div class="col-lg-6">
        <div class="dc-card p-4 h-100">
            <h5 class="fw-bold mb-3 d-flex align-items-center gap-2">
                <i class="bi bi-shield-lock text-warning"></i> Ganti Kata Sandi
            </h5>
            <form action="<?= \App\Config\App::url('profile/password') ?>" method="POST">
                <input type="hidden" name="_csrf_token" value="<?= \App\Helpers\Session::csrfToken() ?>">

                <div class="mb-3">
                    <label class="form-label small fw-semibold">Kata Sandi Saat Ini</label>
                    <input type="password" name="current_password" class="form-control" required placeholder="••••••••">
                </div>

                <div class="mb-3">
                    <label class="form-label small fw-semibold">Kata Sandi Baru</label>
                    <input type="password" name="new_password" class="form-control" required minlength="8" placeholder="Min. 8 karakter">
                </div>

                <div class="mb-3">
                    <label class="form-label small fw-semibold">Konfirmasi Sandi Baru</label>
                    <input type="password" name="new_password_confirmation" class="form-control" required minlength="8" placeholder="Ulangi sandi baru">
                </div>

                <button type="submit" class="btn btn-warning btn-sm px-4 rounded-pill text-dark fw-medium">
                    <i class="bi bi-key me-1"></i> Perbarui Kata Sandi
                </button>
            </form>
        </div>
    </div>

    <!-- Pengelolaan Kategori Keuangan Pribadi -->
    <div class="col-12" id="kategori">
        <div class="dc-card p-4">
            <div class="d-flex flex-column flex-md-row align-items-md-start justify-content-between gap-3 mb-2">
                <div>
                    <h5 class="fw-bold mb-1 d-flex align-items-center gap-2">
                        <i class="bi bi-collection text-success"></i> Kategori Keuangan Pribadi Anda
                    </h5>
                    <p class="text-muted small mb-0">Buat, ubah, dan atur sendiri kategori pemasukan maupun pengeluaran yang Anda pakai saat mencatat transaksi.</p>
                </div>
                <div class="d-flex align-items-center gap-2 flex-shrink-0">
                    <span class="badge bg-success-subtle text-success border border-success-subtle rounded-pill px-3 py-1">
                        <?= count($categories) ?> Kategori
                    </span>
                    <button type="button" class="btn btn-primary btn-sm px-3 rounded-pill fw-medium" data-bs-toggle="modal" data-bs-target="#addCategoryModal">
                        <i class="bi bi-plus-circle me-1"></i> Tambah Kategori
                    </button>
                </div>
            </div>
            <p class="text-muted small mb-3">
                Kategori yang sudah dipakai transaksi atau tagihan tidak dapat dihapus, tetapi tetap bisa diganti nama, ikon, dan warnanya.
            </p>

            <div class="row g-2">
                <?php foreach ($categories as $cat): ?>
                    <div class="col-sm-6 col-md-4 col-lg-3">
                        <div class="border rounded-3 p-2 d-flex align-items-center justify-content-between bg-white shadow-sm">
                            <div class="d-flex align-items-center gap-2 overflow-hidden">
                                <span class="badge flex-shrink-0" style="background-color: <?= \App\Helpers\Format::sanitize($cat['color']) ?>;">
                                    <i class="bi <?= \App\Helpers\Format::sanitize($cat['icon']) ?>"></i>
                                </span>
                                <span class="small fw-semibold text-truncate" title="<?= \App\Helpers\Format::sanitize($cat['name']) ?>"><?= \App\Helpers\Format::sanitize($cat['name']) ?></span>
                            </div>
                            <div class="d-flex align-items-center gap-1 flex-shrink-0">
                                <span class="badge bg-<?= $cat['type'] === 'income' ? 'success' : 'danger' ?>-subtle text-<?= $cat['type'] === 'income' ? 'success' : 'danger' ?> small">
                                    <?= $cat['type'] === 'income' ? 'Masuk' : 'Keluar' ?>
                                </span>
                                <?php if ($cat['user_id'] !== null): ?>
                                    <div class="dropdown">
                                        <button class="btn btn-sm btn-light border-0 px-1 py-0" type="button" data-bs-toggle="dropdown" aria-label="Aksi kategori">
                                            <i class="bi bi-three-dots-vertical"></i>
                                        </button>
                                        <ul class="dropdown-menu dropdown-menu-end shadow-sm">
                                            <li>
                                                <button type="button" class="dropdown-item small" onclick="openCategoryEdit(<?= htmlspecialchars(json_encode($cat), ENT_QUOTES, 'UTF-8') ?>)">
                                                    <i class="bi bi-pencil me-2"></i> Ubah Kategori
                                                </button>
                                            </li>
                                            <li><hr class="dropdown-divider"></li>
                                            <li>
                                                <form action="<?= \App\Config\App::url('categories/delete/' . $cat['id']) ?>" method="POST" onsubmit="return confirm('Hapus kategori ini? Kategori yang sudah dipakai transaksi tidak dapat dihapus.');">
                                                    <input type="hidden" name="_csrf_token" value="<?= \App\Helpers\Session::csrfToken() ?>">
                                                    <button type="submit" class="dropdown-item small text-danger">
                                                        <i class="bi bi-trash me-2"></i> Hapus Kategori
                                                    </button>
                                                </form>
                                            </li>
                                        </ul>
                                    </div>
                                <?php endif; ?>
                            </div>
                        </div>
                    </div>
                <?php endforeach; ?>
            </div>
        </div>
    </div>
</div>

<?php
$categoryIcons = [
    'bi-tag'          => 'Label (bi-tag)',
    'bi-tags'         => 'Banyak Label (bi-tags)',
    'bi-cart'         => 'Belanja (bi-cart)',
    'bi-basket'       => 'Belanja Harian (bi-basket)',
    'bi-cup-hot'      => 'Makan & Minum (bi-cup-hot)',
    'bi-cigarette'    => 'Rokok / Sigaret (bi-cigarette)',
    'bi-car-front'    => 'Mobil (bi-car-front)',
    'bi-bus-front'    => 'Transportasi Umum (bi-bus-front)',
    'bi-fuel-pump'    => 'Bensin (bi-fuel-pump)',
    'bi-house'        => 'Rumah (bi-house)',
    'bi-lightning'    => 'Listrik (bi-lightning)',
    'bi-receipt'      => 'Tagihan (bi-receipt)',
    'bi-heart-pulse'  => 'Kesehatan (bi-heart-pulse)',
    'bi-hospital'     => 'Rumah Sakit (bi-hospital)',
    'bi-mortarboard'  => 'Pendidikan (bi-mortarboard)',
    'bi-book'         => 'Buku / Kursus (bi-book)',
    'bi-controller'   => 'Hiburan (bi-controller)',
    'bi-airplane'     => 'Perjalanan (bi-airplane)',
    'bi-gift'         => 'Hadiah (bi-gift)',
    'bi-cash-coin'    => 'Gaji / Upah (bi-cash-coin)',
    'bi-wallet'       => 'Dompet (bi-wallet)',
    'bi-wallet2'      => 'Dompet Kas (bi-wallet2)',
    'bi-shop'         => 'Usaha (bi-shop)',
    'bi-graph-up'     => 'Investasi (bi-graph-up)',
    'bi-piggy-bank'   => 'Tabungan (bi-piggy-bank)',
    'bi-phone'        => 'Pulsa / Internet (bi-phone)',
    'bi-briefcase'    => 'Pekerjaan (bi-briefcase)',
    'bi-tools'        => 'Servis / Perbaikan (bi-tools)',
];
?>

<!-- Modal Tambah Kategori -->
<div class="modal fade" id="addCategoryModal" tabindex="-1">
    <div class="modal-dialog">
        <div class="modal-content border-0 shadow">
            <form action="<?= \App\Config\App::url('categories/store') ?>" method="POST">
                <input type="hidden" name="_csrf_token" value="<?= \App\Helpers\Session::csrfToken() ?>">
                <div class="modal-header border-0 pb-0">
                    <h5 class="modal-title fw-bold">Tambah Kategori Baru</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body">
                    <div class="mb-3">
                        <label class="form-label small fw-semibold" for="add_category_name">Nama Kategori</label>
                        <input type="text" id="add_category_name" name="name" class="form-control" maxlength="50" placeholder="Contoh: Servis Motor / Donasi" required>
                    </div>
                    <div class="mb-3">
                        <label class="form-label small fw-semibold" for="add_category_type">Tipe Kategori</label>
                        <select id="add_category_type" name="type" class="form-select">
                            <option value="expense">Pengeluaran</option>
                            <option value="income">Pemasukan</option>
                        </select>
                    </div>
                    <div class="row g-2 mb-2">
                        <div class="col-8">
                            <label class="form-label small fw-semibold" for="add_category_icon">Ikon</label>
                            <select id="add_category_icon" name="icon" class="form-select">
                                <?php foreach ($categoryIcons as $icon => $iconLabel): ?>
                                    <option value="<?= $icon ?>"><?= $iconLabel ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div class="col-4">
                            <label class="form-label small fw-semibold" for="add_category_color">Warna</label>
                            <input type="color" id="add_category_color" name="color" class="form-control form-control-color w-100" value="#0d6efd">
                        </div>
                    </div>
                    <p class="text-muted small mb-0">Kategori baru langsung tersedia di pilihan kategori saat Anda mencatat transaksi.</p>
                </div>
                <div class="modal-footer border-0 pt-0">
                    <button type="button" class="btn btn-light rounded-pill" data-bs-dismiss="modal">Batal</button>
                    <button type="submit" class="btn btn-primary rounded-pill px-4">Simpan Kategori</button>
                </div>
            </form>
        </div>
    </div>
</div>

<!-- Modal Ubah Kategori -->
<div class="modal fade" id="editCategoryModal" tabindex="-1">
    <div class="modal-dialog">
        <div class="modal-content border-0 shadow">
            <form id="editCategoryForm" method="POST">
                <input type="hidden" name="_csrf_token" value="<?= \App\Helpers\Session::csrfToken() ?>">
                <div class="modal-header border-0 pb-0">
                    <h5 class="modal-title fw-bold">Ubah Kategori</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body">
                    <div class="mb-3">
                        <label class="form-label small fw-semibold" for="edit_category_name">Nama Kategori</label>
                        <input type="text" id="edit_category_name" name="name" class="form-control" maxlength="50" required>
                    </div>
                    <div class="mb-3">
                        <label class="form-label small fw-semibold" for="edit_category_type">Tipe Kategori</label>
                        <select id="edit_category_type" name="type" class="form-select">
                            <option value="expense">Pengeluaran</option>
                            <option value="income">Pemasukan</option>
                        </select>
                    </div>
                    <div class="row g-2">
                        <div class="col-8">
                            <label class="form-label small fw-semibold" for="edit_category_icon">Ikon</label>
                            <select id="edit_category_icon" name="icon" class="form-select">
                                <?php foreach ($categoryIcons as $icon => $iconLabel): ?>
                                    <option value="<?= $icon ?>"><?= $iconLabel ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div class="col-4">
                            <label class="form-label small fw-semibold" for="edit_category_color">Warna</label>
                            <input type="color" id="edit_category_color" name="color" class="form-control form-control-color w-100">
                        </div>
                    </div>
                </div>
                <div class="modal-footer border-0 pt-0">
                    <button type="button" class="btn btn-light rounded-pill" data-bs-dismiss="modal">Batal</button>
                    <button type="submit" class="btn btn-primary rounded-pill px-4">Simpan Perubahan</button>
                </div>
            </form>
        </div>
    </div>
</div>

<?php if ($avatarSrc !== null): ?>
<!-- Lihat foto profil ukuran besar -->
<div class="modal fade" id="avatarViewModal" tabindex="-1" aria-labelledby="avatarViewModalLabel" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered modal-lg">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title" id="avatarViewModalLabel">
                    <i class="bi bi-person-bounding-box me-1"></i> Foto Profil
                </h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Tutup"></button>
            </div>
            <div class="modal-body text-center bg-light">
                <img src="<?= $avatarSrc ?>" alt="Foto profil <?= \App\Helpers\Format::sanitize($user['name']) ?> ukuran besar"
                     class="img-fluid rounded shadow-sm" style="max-height: 70vh;">
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-light rounded-pill px-4" data-bs-dismiss="modal">Tutup</button>
                <button type="button" id="avatarChangeBtn" class="btn btn-primary rounded-pill px-4">
                    <i class="bi bi-pencil-square me-1"></i> Ganti Foto
                </button>
            </div>
        </div>
    </div>
</div>

<!-- Konfirmasi hapus foto profil -->
<div class="modal fade" id="avatarDeleteModal" tabindex="-1" aria-labelledby="avatarDeleteModalLabel" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title" id="avatarDeleteModalLabel">Hapus Foto Profil</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Tutup"></button>
            </div>
            <div class="modal-body">
                Foto profil Anda akan dihapus dan diganti ikon default. Tindakan ini tidak menghapus akun.
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-light rounded-pill px-4" data-bs-dismiss="modal">Batal</button>
                <button type="submit" form="avatarForm" name="remove" value="1" formnovalidate
                        class="btn btn-danger rounded-pill px-4">Ya, Hapus Foto</button>
            </div>
        </div>
    </div>
</div>
<?php endif; ?>

<script>
document.getElementById('avatarChangeBtn')?.addEventListener('click', function () {
    bootstrap.Modal.getOrCreateInstance(document.getElementById('avatarViewModal')).hide();
    document.getElementById('avatar_file')?.click();
});

function openCategoryEdit(category) {
    document.getElementById('editCategoryForm').action = '<?= \App\Config\App::url('categories/update/') ?>' + category.id;
    document.getElementById('edit_category_name').value = category.name || '';
    document.getElementById('edit_category_type').value = category.type || 'expense';
    document.getElementById('edit_category_icon').value = category.icon || 'bi-tag';
    document.getElementById('edit_category_color').value = category.color || '#0d6efd';

    const modal = new bootstrap.Modal(document.getElementById('editCategoryModal'));
    modal.show();
}
</script>
