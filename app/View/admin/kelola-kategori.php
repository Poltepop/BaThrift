<?php
echo '<?xml version="1.0" encoding="UTF-8"?>' . "\n";

if (!function_exists('url')) {
    require_once __DIR__ . '/../../Core/Router.php';
}

require_once __DIR__ . '/../components/admin-metric-card.php';

// DATA: Variabel kontrol halaman & navigasi
$page_title = $model['title'] ?? 'Kelola Kategori - Admin BaThrift';
$extra_css = '/assets/css/kelola-kategori.css';
$active_admin_nav = 'kategori';
$topbar_breadcrumb = 'ADMIN CONSOLE > MANAJEMEN MASTER DATA > KATEGORI';
$topbar_title = 'KELOLA KATEGORI';
$topbar_date = $topbar_date ?? strtoupper(date('D, d M Y'));
$pending_report_count = $pending_report_count ?? 14;

$admin_user = $model['admin_user'] ?? [
    'username'   => 'SUPERADMIN',
    'role_label' => 'ADMIN KONTROL',
];

// DATA: categories, stats, feedback
$categories = $model['categories'] ?? [];
$stats = $model['stats'] ?? [
    'total_kategori'        => count($categories),
    'total_barang'          => 0,
    'aktif_count'           => 0,
    'nonaktif_count'        => 0,
    'kosong_nonaktif_count' => 0,
];
$errors = $model['errors'] ?? [];
$old = $model['old'] ?? [];
$success_message = $model['success'] ?? '';
$modal_mode = $model['modal_mode'] ?? '';

$has_form_modal_error = ($modal_mode === 'add' || $modal_mode === 'edit') && !empty($errors);
$has_delete_modal_error = ($modal_mode === 'delete') && !empty($errors);
$general_error = $errors['general'] ?? '';

$store_url = url('/admin/kategori/store');
$update_url = url('/admin/kategori/update');
$toggle_url = url('/admin/kategori/toggle');
$delete_url = url('/admin/kategori/delete');
?>
<!DOCTYPE html>
<html xmlns="http://www.w3.org/1999/xhtml" lang="id" xml:lang="id">

<?php require __DIR__ . '/../partials/admin-head.php'; ?>

<body class="admin-body">
    <!-- Partial Sidebar Admin -->
    <?php require __DIR__ . '/../partials/admin-sidebar.php'; ?>

    <div class="admin-shell">
        <!-- Partial Topbar Admin -->
        <?php require __DIR__ . '/../partials/admin-topbar.php'; ?>

        <main class="admin-main">
            <div class="admin-container">
                <div class="cat-stack">
                    <!-- BAGIAN 1: BREADCRUMB & HEADER HALAMAN -->
                    <section class="cat-header-section">
                        <div class="cat-breadcrumb-row">
                            <span>ADMIN CONSOLE</span>
                            <span>&gt;</span>
                            <span class="cat-breadcrumb-mid">MANAJEMEN MASTER DATA</span>
                            <span>&gt;</span>
                            <span class="cat-breadcrumb-pill">KATEGORI</span>
                        </div>

                        <div class="cat-title-row">
                            <div class="cat-title-group">
                                <h1 class="cat-page-title">KELOLA KATEGORI</h1>
                                <p class="cat-page-subtitle">
                                    Atur taksonomi dan kurasi klasifikasi pakaian vintage &amp; preloved di BaThrift. Kategori yang sudah memiliki item pakaian terkunci dari penghapusan demi integritas data inventaris.
                                </p>
                            </div>

                            <div class="cat-header-actions">
                                <button type="button" class="btn-brutal btn-brutal-yellow cat-btn-add" id="btn-open-create">
                                    <span class="material-symbols-outlined">add_box</span>
                                    <span>TAMBAH KATEGORI</span>
                                </button>
                            </div>
                        </div>
                    </section>

                    <!-- FLASH FEEDBACK SERVER -->
                    <?php if ($success_message !== ''): ?>
                        <div class="cat-alert cat-alert-success" role="status">
                            <span class="material-symbols-outlined">check_circle</span>
                            <span><?= htmlspecialchars($success_message, ENT_QUOTES | ENT_XML1, 'UTF-8') ?></span>
                        </div>
                    <?php endif; ?>

                    <?php if ($general_error !== ''): ?>
                        <div class="cat-alert cat-alert-error" role="alert">
                            <span class="material-symbols-outlined">error</span>
                            <span><?= htmlspecialchars($general_error, ENT_QUOTES | ENT_XML1, 'UTF-8') ?></span>
                        </div>
                    <?php endif; ?>

                    <!-- BAGIAN 2: METRIC STRIP (3 KARTU RINGKASAN) -->
                    <!-- DATA: stats -->
                    <section class="cat-metric-grid" aria-label="Ringkasan Master Kategori">
                        <?php
                        renderAdminMetricCard([
                            'label'     => 'TOTAL KLASIFIKASI',
                            'value'     => number_format((int) $stats['total_kategori'], 0, ',', '.'),
                            'unit'      => 'KATEGORI',
                            'note'      => 'Semua taksonomi terdaftar',
                            'note_tone' => 'neutral',
                            'icon'      => 'category',
                            'icon_tone' => 'yellow',
                            'icon_tilt' => 'cw',
                        ]);

                        renderAdminMetricCard([
                            'label'     => 'PRODUK TERDISTRIBUSI',
                            'value'     => number_format((int) $stats['total_barang'], 0, ',', '.'),
                            'unit'      => 'BARANG',
                            'note'      => (int) $stats['aktif_count'] . ' Kategori Aktif Berjalan',
                            'note_icon' => 'verified',
                            'note_tone' => 'success',
                            'icon'      => 'checkroom',
                            'icon_tone' => 'pink',
                            'icon_tilt' => 'ccw',
                        ]);

                        renderAdminMetricCard([
                            'label'     => 'ARSIP & NONAKTIF',
                            'value'     => number_format((int) $stats['nonaktif_count'], 0, ',', '.'),
                            'unit'      => 'KATEGORI',
                            'note'      => (int) $stats['kosong_nonaktif_count'] . ' Kategori Kosong Siap Dihapus',
                            'note_icon' => 'do_not_disturb_on',
                            'note_tone' => 'danger',
                            'icon'      => 'inventory_2',
                            'icon_tone' => 'neutral',
                            'icon_tilt' => 'cw',
                        ]);
                        ?>
                    </section>

                    <!-- BAGIAN 3: PANEL PENCARIAN & FILTER STATUS -->
                    <section class="cat-filter-panel" aria-label="Filter dan Pencarian Kategori">
                        <div class="cat-search-box">
                            <span class="cat-search-badge">PENCARIAN</span>
                            <div class="cat-search-input-wrap">
                                <span class="material-symbols-outlined cat-search-icon">search</span>
                                <input type="text"
                                       id="category-search-input"
                                       class="cat-search-input"
                                       placeholder="Cari nama kategori, deskripsi, atau slug URL..."
                                       autocomplete="off" />
                            </div>
                        </div>

                        <div class="cat-filter-pills" role="group" aria-label="Filter Status Kategori">
                            <span class="cat-filter-label">FILTER:</span>
                            <button type="button" class="cat-filter-pill is-active" data-filter="all">
                                SEMUA (<?= (int) $stats['total_kategori'] ?>)
                            </button>
                            <button type="button" class="cat-filter-pill" data-filter="active">
                                AKTIF (<?= (int) $stats['aktif_count'] ?>)
                            </button>
                            <button type="button" class="cat-filter-pill" data-filter="inactive">
                                DINONAKTIFKAN (<?= (int) $stats['nonaktif_count'] ?>)
                            </button>
                        </div>
                    </section>

                    <!-- BAGIAN 4: TABEL MASTER KATEGORI -->
                    <section class="cat-table-card" aria-label="Daftar Master Kategori">
                        <div class="cat-table-topbar">
                            <div class="cat-table-topbar-title">
                                <span class="material-symbols-outlined cat-table-topbar-icon">table_rows</span>
                                <span>DAFTAR TAKSONOMI BATHRIFT (MASTER LIST)</span>
                            </div>
                            <span class="cat-table-rule-badge">
                                ATURAN HAPUS: HANYA KATEGORI 0 BARANG DAPAT DIHAPUS
                            </span>
                        </div>

                        <div class="cat-table-scroll">
                            <table class="cat-table" id="category-table">
                                <thead>
                                    <tr>
                                        <th class="col-no">NO</th>
                                        <th class="col-name">NAMA KATEGORI &amp; SLUG URL</th>
                                        <th class="col-count">JUMLAH BARANG</th>
                                        <th class="col-status">STATUS</th>
                                        <th class="col-actions">AKSI MANAJEMEN</th>
                                    </tr>
                                </thead>
                                <tbody id="category-table-body">
                                    <?php if (empty($categories)): ?>
                                        <tr class="cat-empty-row">
                                            <td colspan="5">
                                                <div class="cat-empty-state">
                                                    <span class="material-symbols-outlined cat-empty-icon">category</span>
                                                    <p class="cat-empty-text">Belum ada kategori terdaftar. Klik tombol TAMBAH KATEGORI untuk membuat klasifikasi pertama.</p>
                                                </div>
                                            </td>
                                        </tr>
                                    <?php else: ?>
                                        <!-- LOOP: categories -->
                                        <?php foreach ($categories as $idx => $cat):
                                            $catId = (int) $cat['id'];
                                            $catName = (string) $cat['name'];
                                            $catSlug = (string) $cat['slug'];
                                            $catDesc = (string) $cat['description'];
                                            $itemCount = (int) $cat['item_count'];
                                            $isActive = !empty($cat['is_active']);
                                            $canDelete = !empty($cat['can_delete']);
                                            $rowNumber = str_pad((string) ($idx + 1), 2, '0', STR_PAD_LEFT);
                                            $iconToneClass = 'icon-tone-' . htmlspecialchars((string) $cat['accent'], ENT_QUOTES | ENT_XML1, 'UTF-8');
                                            if (!$isActive && $canDelete) {
                                                $rowExtraClass = ' is-empty-archived';
                                            } elseif (!$isActive) {
                                                $rowExtraClass = ' is-archived';
                                            } else {
                                                $rowExtraClass = '';
                                            }
                                            $searchHaystack = strtolower($catName . ' ' . $catSlug . ' ' . $catDesc);
                                        ?>
                                            <tr class="cat-row<?= $rowExtraClass ?>"
                                                data-search="<?= htmlspecialchars($searchHaystack, ENT_QUOTES | ENT_XML1, 'UTF-8') ?>"
                                                data-status="<?= htmlspecialchars((string) $cat['status_key'], ENT_QUOTES | ENT_XML1, 'UTF-8') ?>">
                                                <td class="cell-no"><?= htmlspecialchars($rowNumber, ENT_QUOTES | ENT_XML1, 'UTF-8') ?></td>
                                                <td class="cell-name">
                                                    <div class="cat-name-wrap">
                                                        <div class="cat-row-icon-box <?= $isActive ? $iconToneClass : ($canDelete ? 'icon-tone-danger' : 'icon-tone-muted') ?>">
                                                            <span class="material-symbols-outlined"><?= htmlspecialchars((string) $cat['icon'], ENT_QUOTES | ENT_XML1, 'UTF-8') ?></span>
                                                        </div>
                                                        <div class="cat-name-meta">
                                                            <div class="cat-name-line">
                                                                <span class="cat-name-text<?= !$isActive && !$canDelete ? ' is-struck' : '' ?>">
                                                                    <?= htmlspecialchars($catName, ENT_QUOTES | ENT_XML1, 'UTF-8') ?>
                                                                </span>
                                                                <?php if (!$isActive && $canDelete): ?>
                                                                    <span class="cat-mini-tag tag-danger">KOSONG</span>
                                                                <?php elseif (!$isActive): ?>
                                                                    <span class="cat-mini-tag tag-dark">ARSIP</span>
                                                                <?php endif; ?>
                                                            </div>
                                                            <span class="cat-slug-text"><?= htmlspecialchars($catSlug, ENT_QUOTES | ENT_XML1, 'UTF-8') ?></span>
                                                            <?php if ($catDesc !== ''): ?>
                                                                <span class="cat-desc-text"><?= htmlspecialchars($catDesc, ENT_QUOTES | ENT_XML1, 'UTF-8') ?></span>
                                                            <?php endif; ?>
                                                        </div>
                                                    </div>
                                                </td>
                                                <td class="cell-count">
                                                    <span class="cat-count-chip<?= ($itemCount === 0) ? ' is-zero' : '' ?>">
                                                        <span class="material-symbols-outlined cat-count-icon"><?= ($itemCount === 0) ? 'do_not_disturb_on' : 'sell' ?></span>
                                                        <span><?= ($itemCount === 0) ? '0 Barang (KOSONG)' : number_format($itemCount, 0, ',', '.') . ' Barang' ?></span>
                                                    </span>
                                                </td>
                                                <td class="cell-status">
                                                    <?php if ($isActive): ?>
                                                        <span class="cat-status-badge is-active">AKTIF</span>
                                                    <?php else: ?>
                                                        <span class="cat-status-badge is-inactive">DINONAKTIFKAN</span>
                                                    <?php endif; ?>
                                                </td>
                                                <td class="cell-actions">
                                                    <div class="cat-actions-wrap">
                                                        <button type="button"
                                                                class="cat-action-btn btn-edit js-btn-edit"
                                                                data-id="<?= $catId ?>"
                                                                data-name="<?= htmlspecialchars($catName, ENT_QUOTES | ENT_XML1, 'UTF-8') ?>"
                                                                data-desc="<?= htmlspecialchars($catDesc, ENT_QUOTES | ENT_XML1, 'UTF-8') ?>"
                                                                data-status="<?= $isActive ? 'active' : 'inactive' ?>">
                                                            UBAH
                                                        </button>

                                                        <button type="button"
                                                                class="cat-action-btn btn-toggle js-btn-toggle"
                                                                data-id="<?= $catId ?>"
                                                                data-name="<?= htmlspecialchars($catName, ENT_QUOTES | ENT_XML1, 'UTF-8') ?>"
                                                                data-next-label="<?= $isActive ? 'NONAKTIFKAN' : 'AKTIFKAN' ?>">
                                                            <?= $isActive ? 'NONAKTIFKAN' : 'AKTIFKAN' ?>
                                                        </button>

                                                        <?php if ($canDelete): ?>
                                                            <button type="button"
                                                                    class="cat-action-btn btn-delete js-btn-delete"
                                                                    data-id="<?= $catId ?>"
                                                                    data-name="<?= htmlspecialchars($catName, ENT_QUOTES | ENT_XML1, 'UTF-8') ?>">
                                                                <span class="material-symbols-outlined cat-action-icon">delete</span>
                                                                <span>HAPUS</span>
                                                            </button>
                                                        <?php else: ?>
                                                            <div class="cat-locked-wrap">
                                                                <button type="button" class="cat-action-btn btn-locked" disabled="disabled">
                                                                    <span class="material-symbols-outlined cat-action-icon">lock</span>
                                                                    <span>HAPUS</span>
                                                                </button>
                                                                <div class="cat-locked-tooltip">
                                                                    Kategori sudah dipakai <?= number_format($itemCount, 0, ',', '.') ?> barang, hanya bisa dinonaktifkan!
                                                                </div>
                                                            </div>
                                                        <?php endif; ?>
                                                    </div>
                                                </td>
                                            </tr>
                                        <?php endforeach; ?>
                                    <?php endif; ?>
                                </tbody>
                            </table>
                        </div>

                        <!-- Baris Info Hasil Filter Kosong (JS) -->
                        <div class="cat-filter-empty is-hidden" id="cat-filter-empty">
                            <span class="material-symbols-outlined">search_off</span>
                            <span>Tidak ada kategori yang cocok dengan filter atau kata kunci pencarian.</span>
                        </div>

                        <!-- Footer Tabel & Pagination -->
                        <div class="cat-table-footer">
                            <div class="cat-footer-left">
                                <span class="cat-footer-info" id="cat-pagination-info">
                                    MENAMPILKAN <?= count($categories) ?> KATEGORI
                                </span>
                                <div class="cat-per-page-wrap">
                                    <label for="cat-per-page" class="cat-per-page-label">PER HALAMAN:</label>
                                    <select id="cat-per-page" class="cat-per-page-select">
                                        <option value="10" selected="selected">10</option>
                                        <option value="25">25</option>
                                        <option value="50">50</option>
                                    </select>
                                </div>
                            </div>

                            <div class="pagination-group" id="cat-pagination-controls">
                                <button type="button" class="page-btn" id="btn-cat-prev" disabled="disabled">&lt; SEBELUMNYA</button>
                                <span class="page-btn is-current" id="cat-current-page">1</span>
                                <button type="button" class="page-btn" id="btn-cat-next" disabled="disabled">SELANJUTNYA &gt;</button>
                            </div>
                        </div>
                    </section>

                    <!-- BAGIAN 5: OPERATIONAL GUIDELINE BANNER (SOP MASTER DATA) -->
                    <section class="cat-sop-banner" aria-label="Aturan Integritas Database">
                        <div class="cat-sop-tag">ATURAN INTEGRITAS DATABASE (SOP MASTER DATA)</div>
                        <div class="cat-sop-grid">
                            <div class="cat-sop-item">
                                <span class="material-symbols-outlined cat-sop-icon icon-primary">verified_user</span>
                                <div>
                                    <span class="cat-sop-title">PENCEGAHAN BROKEN RELATION</span>
                                    <p class="cat-sop-desc">
                                        Kategori yang menampung minimal 1 pakaian terdaftar <strong>dikunci permanen</strong> tombol hapusnya. Hal ini mencegah error relasi ID katalog di sisi pembeli.
                                    </p>
                                </div>
                            </div>
                            <div class="cat-sop-item">
                                <span class="material-symbols-outlined cat-sop-icon icon-secondary">toggle_on</span>
                                <div>
                                    <span class="cat-sop-title">OPSI NONAKTIFKAN KLASIFIKASI</span>
                                    <p class="cat-sop-desc">
                                        Jika kategori musiman berakhir, klik tombol <strong>NONAKTIFKAN</strong>. Barang lama tetap tersimpan namun kategori tidak muncul di form tambah produk penjual.
                                    </p>
                                </div>
                            </div>
                            <div class="cat-sop-item">
                                <span class="material-symbols-outlined cat-sop-icon icon-danger">warning</span>
                                <div>
                                    <span class="cat-sop-title">PENGHAPUSAN KATEGORI KOSONG</span>
                                    <p class="cat-sop-desc">
                                        Hanya kategori dengan <strong>0 Barang</strong> yang membuka tombol Hapus merah. Penghapusan memerlukan alasan tertulis untuk jejak audit log admin.
                                    </p>
                                </div>
                            </div>
                        </div>
                    </section>
                </div>
            </div>
        </main>
    </div>

    <!-- Form Tersembunyi untuk Toggle Status -->
    <form id="form-toggle-status" action="<?= htmlspecialchars($toggle_url, ENT_QUOTES | ENT_XML1, 'UTF-8') ?>" method="post" class="is-hidden">
        <input type="hidden" name="cat_id" id="toggle-cat-id" value="" />
    </form>

    <!-- MODAL 1: FORM TAMBAH / UBAH KATEGORI -->
    <div class="cat-modal-overlay<?= $has_form_modal_error ? '' : ' is-hidden' ?>"
         id="modal-category"
         role="dialog"
         aria-modal="true"
         aria-labelledby="modal-category-title"
         data-auto-open="<?= $has_form_modal_error ? htmlspecialchars($modal_mode, ENT_QUOTES | ENT_XML1, 'UTF-8') : '' ?>">
        <div class="cat-modal-box">
            <div class="cat-modal-header header-yellow">
                <div class="cat-modal-header-left">
                    <div class="cat-modal-header-icon">
                        <span class="material-symbols-outlined">category</span>
                    </div>
                    <h2 class="cat-modal-title" id="modal-category-title">
                        <?= ($modal_mode === 'edit') ? 'UBAH KATEGORI' : 'TAMBAH KATEGORI BARU' ?>
                    </h2>
                </div>
                <button type="button" class="cat-modal-close js-close-modal" data-modal="modal-category" aria-label="Tutup Modal">
                    <span class="material-symbols-outlined">close</span>
                </button>
            </div>

            <form id="category-form"
                  action="<?= htmlspecialchars(($modal_mode === 'edit') ? $update_url : $store_url, ENT_QUOTES | ENT_XML1, 'UTF-8') ?>"
                  method="post"
                  data-store-url="<?= htmlspecialchars($store_url, ENT_QUOTES | ENT_XML1, 'UTF-8') ?>"
                  data-update-url="<?= htmlspecialchars($update_url, ENT_QUOTES | ENT_XML1, 'UTF-8') ?>"
                  class="cat-modal-body">
                <input type="hidden" name="cat_id" id="edit-cat-id" value="<?= htmlspecialchars((string) ($old['cat_id'] ?? ''), ENT_QUOTES | ENT_XML1, 'UTF-8') ?>" />

                <div class="cat-form-row-2">
                    <div class="cat-form-group">
                        <label class="cat-form-label" for="input-cat-name">
                            <span>NAMA KATEGORI *</span>
                            <span class="cat-label-badge badge-required">WAJIB</span>
                        </label>
                        <input type="text"
                               id="input-cat-name"
                               name="cat_name"
                               class="cat-form-input<?= !empty($errors['cat_name']) ? ' is-invalid' : '' ?>"
                               placeholder="Contoh: 90s Grunge &amp; Flannel"
                               required="required"
                               maxlength="100"
                               value="<?= htmlspecialchars((string) ($old['cat_name'] ?? ''), ENT_QUOTES | ENT_XML1, 'UTF-8') ?>" />
                        <?php if (!empty($errors['cat_name'])): ?>
                            <span class="cat-field-error"><?= htmlspecialchars($errors['cat_name'], ENT_QUOTES | ENT_XML1, 'UTF-8') ?></span>
                        <?php endif; ?>
                    </div>

                    <div class="cat-form-group">
                        <label class="cat-form-label" for="input-cat-slug-preview">
                            <span>PRATINJAU SLUG URL</span>
                            <span class="cat-label-badge badge-auto">AUTO</span>
                        </label>
                        <div class="cat-slug-input-wrap">
                            <span class="cat-slug-prefix">/</span>
                            <input type="text"
                                   id="input-cat-slug-preview"
                                   class="cat-form-input cat-slug-input"
                                   placeholder="grunge-flannel"
                                   readonly="readonly"
                                   value="" />
                        </div>
                    </div>
                </div>

                <div class="cat-form-group">
                    <label class="cat-form-label" for="input-cat-desc">
                        <span>DESKRIPSI KLASIFIKASI &amp; CIRI KHAS</span>
                        <span class="cat-label-badge badge-optional">OPSIONAL (MAX 500 KARAKTER)</span>
                    </label>
                    <textarea id="input-cat-desc"
                              name="cat_desc"
                              rows="3"
                              maxlength="500"
                              class="cat-form-textarea<?= !empty($errors['cat_desc']) ? ' is-invalid' : '' ?>"
                              placeholder="Jelaskan karakteristik pakaian vintage pada kategori ini untuk panduan seller..."><?= htmlspecialchars((string) ($old['cat_desc'] ?? ''), ENT_QUOTES | ENT_XML1, 'UTF-8') ?></textarea>
                    <?php if (!empty($errors['cat_desc'])): ?>
                        <span class="cat-field-error"><?= htmlspecialchars($errors['cat_desc'], ENT_QUOTES | ENT_XML1, 'UTF-8') ?></span>
                    <?php endif; ?>
                </div>

                <div class="cat-form-group">
                    <span class="cat-form-label">
                        <span>STATUS PENAYANGAN</span>
                    </span>
                    <div class="cat-status-radio-group">
                        <?php $oldStatus = (string) ($old['cat_status'] ?? 'active'); ?>
                        <label class="cat-radio-card tone-active">
                            <input type="radio" name="cat_status" value="active" <?= ($oldStatus !== 'inactive') ? 'checked="checked"' : '' ?> />
                            <span>AKTIF</span>
                        </label>
                        <label class="cat-radio-card tone-inactive">
                            <input type="radio" name="cat_status" value="inactive" <?= ($oldStatus === 'inactive') ? 'checked="checked"' : '' ?> />
                            <span>DRAFT / NONAKTIF</span>
                        </label>
                    </div>
                </div>

                <div class="cat-modal-footer">
                    <button type="button" class="btn-brutal btn-brutal-white js-close-modal" data-modal="modal-category">
                        BATAL
                    </button>
                    <button type="submit" class="btn-brutal btn-brutal-yellow">
                        <span class="material-symbols-outlined">save</span>
                        <span id="btn-save-label"><?= ($modal_mode === 'edit') ? 'PERBARUI KATEGORI' : 'SIMPAN KATEGORI' ?></span>
                    </button>
                </div>
            </form>
        </div>
    </div>

    <!-- MODAL 2: KONFIRMASI HAPUS PERMANEN -->
    <div class="cat-modal-overlay<?= $has_delete_modal_error ? '' : ' is-hidden' ?>"
         id="modal-delete"
         role="dialog"
         aria-modal="true"
         aria-labelledby="modal-delete-title">
        <div class="cat-modal-box cat-modal-sm">
            <div class="cat-modal-header header-danger">
                <div class="cat-modal-header-left">
                    <div class="cat-modal-header-icon icon-inverted">
                        <span class="material-symbols-outlined">warning</span>
                    </div>
                    <h2 class="cat-modal-title" id="modal-delete-title">HAPUS KATEGORI PERMANEN?</h2>
                </div>
                <button type="button" class="cat-modal-close close-inverted js-close-modal" data-modal="modal-delete" aria-label="Tutup Modal Hapus">
                    <span class="material-symbols-outlined">close</span>
                </button>
            </div>

            <form action="<?= htmlspecialchars($delete_url, ENT_QUOTES | ENT_XML1, 'UTF-8') ?>" method="post" class="cat-modal-body">
                <input type="hidden" name="cat_id" id="delete-cat-id" value="<?= htmlspecialchars((string) ($old['delete_cat_id'] ?? ''), ENT_QUOTES | ENT_XML1, 'UTF-8') ?>" />

                <div class="cat-delete-callout">
                    <span class="material-symbols-outlined cat-delete-callout-icon">error</span>
                    <div>
                        <span class="cat-delete-callout-title">PERINGATAN KERUSAKAN DATA</span>
                        <p class="cat-delete-callout-desc">
                            Tindakan ini tidak dapat dibatalkan. Kategori
                            <strong id="delete-cat-name-display">"<?= htmlspecialchars((string) ($old['delete_cat_name'] ?? 'Kategori'), ENT_QUOTES | ENT_XML1, 'UTF-8') ?>" (0 barang)</strong>
                            akan dihapus selamanya dari master data.
                        </p>
                    </div>
                </div>

                <div class="cat-form-group">
                    <label class="cat-form-label" for="delete-reason-input">
                        <span>ALASAN PENGHAPUSAN (WAJIB DIISI) *</span>
                        <span class="cat-label-badge badge-required">LOG AUDIT</span>
                    </label>
                    <textarea id="delete-reason-input"
                              name="delete_reason"
                              rows="3"
                              required="required"
                              maxlength="500"
                              class="cat-form-textarea<?= !empty($errors['delete_reason']) ? ' is-invalid' : '' ?>"
                              placeholder="Tuliskan alasan spesifik (contoh: Kategori duplikat atau salah ketik)..."><?= htmlspecialchars((string) ($old['delete_reason'] ?? ''), ENT_QUOTES | ENT_XML1, 'UTF-8') ?></textarea>
                    <?php if (!empty($errors['delete_reason'])): ?>
                        <span class="cat-field-error"><?= htmlspecialchars($errors['delete_reason'], ENT_QUOTES | ENT_XML1, 'UTF-8') ?></span>
                    <?php endif; ?>
                    <span class="cat-field-hint">* Catatan ini disimpan dalam sistem Log Aktivitas Admin.</span>
                </div>

                <div class="cat-modal-footer">
                    <button type="button" class="btn-brutal btn-brutal-white js-close-modal" data-modal="modal-delete">
                        BATAL
                    </button>
                    <button type="submit" class="btn-brutal btn-brutal-danger">
                        <span class="material-symbols-outlined">delete_forever</span>
                        <span>YA, HAPUS SEKARANG</span>
                    </button>
                </div>
            </form>
        </div>
    </div>

    <!-- Toast Feedback (JS DOM) -->
    <div class="admin-toast is-hidden" id="admin-toast" role="status" aria-live="polite">
        <span class="material-symbols-outlined">check_circle</span>
        <div>
            <div class="admin-toast-title" id="admin-toast-title">SUKSES</div>
            <div class="admin-toast-msg" id="admin-toast-msg">Aksi berhasil diproses.</div>
        </div>
    </div>

    <!-- JavaScript Interaktif DOM -->
    <script src="<?= htmlspecialchars(url('/assets/js/admin.js'), ENT_QUOTES | ENT_XML1, 'UTF-8') ?>"></script>
    <script src="<?= htmlspecialchars(url('/assets/js/kelola-kategori.js'), ENT_QUOTES | ENT_XML1, 'UTF-8') ?>"></script>
</body>

</html>
