<?php
echo '<?xml version="1.0" encoding="UTF-8"?>' . "\n";

if (!function_exists('url')) {
    require_once __DIR__ . '/../../Core/Router.php';
}

require_once __DIR__ . '/../components/admin-metric-card.php';

$stats = $model['stats'] ?? [
    'total_items'         => 0,
    'available_items'     => 0,
    'reserved_sold_items' => 0,
    'taken_down_items'    => 0,
];
$categories = $model['categories'] ?? [];
$items = $model['items'] ?? [];
$filters = $model['filters'] ?? ['status' => 'all', 'category_id' => 0, 'q' => ''];
$flashSuccess = (string) ($model['flashSuccess'] ?? '');
$flashError = (string) ($model['flashError'] ?? '');

$page_title = (string) ($model['title'] ?? 'Moderasi Barang - Admin BaThrift');
$extra_css = '/assets/css/moderasi-barang.css';
$active_admin_nav = 'barang';
$topbar_breadcrumb = 'ADMIN CONSOLE > MODERASI & KEAMANAN > MODERASI BARANG';
$topbar_title = 'MODERASI BARANG';
$topbar_date = $topbar_date ?? strtoupper(date('D, d M Y'));
$pending_report_count = (int) ($model['pendingReport'] ?? 0);

$admin_user = $model['admin_user'] ?? [
    'username'   => 'SUPERADMIN',
    'role_label' => 'MASTER CONTROL',
];

$formatRp = static function (int $amount): string {
    return 'Rp ' . number_format($amount, 0, ',', '.');
};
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
                <div class="mb-stack">

                    <!-- HEADER HALAMAN -->
                    <section class="mb-header-section">
                        <div class="mb-breadcrumb-row">
                            <span>ADMIN CONSOLE</span>
                            <span>&gt;</span>
                            <span>MODERASI &amp; KEAMANAN</span>
                            <span>&gt;</span>
                            <span class="mb-breadcrumb-pill">MODERASI BARANG</span>
                        </div>
                        <h1 class="mb-page-title">MODERASI BARANG PENJUAL</h1>
                        <p class="mb-page-subtitle">
                            Tinjau seluruh produk thrift yang diunggah penjual. Kamu dapat menurunkan barang yang melanggar ketentuan (takedown) atau memulihkan barang kembali ke katalog.
                        </p>
                    </section>

                    <!-- FLASH ALERTS -->
                    <?php if ($flashSuccess !== ''): ?>
                        <div class="mb-alert mb-alert-success" role="status">
                            <span class="material-symbols-outlined">check_circle</span>
                            <span><?= htmlspecialchars($flashSuccess, ENT_QUOTES | ENT_XML1, 'UTF-8') ?></span>
                        </div>
                    <?php endif; ?>

                    <?php if ($flashError !== ''): ?>
                        <div class="mb-alert mb-alert-error" role="alert">
                            <span class="material-symbols-outlined">error</span>
                            <span><?= htmlspecialchars($flashError, ENT_QUOTES | ENT_XML1, 'UTF-8') ?></span>
                        </div>
                    <?php endif; ?>

                    <!-- METRIC CARDS (Reusable Component) -->
                    <section class="mb-metrics-grid" aria-label="Ringkasan Barang Platform">
                        <?php
                        renderAdminMetricCard([
                            'label'     => 'TOTAL BARANG',
                            'value'     => (int) ($stats['total_items'] ?? 0),
                            'unit'      => 'ITEM',
                            'note'      => 'Seluruh katalog platform',
                            'note_icon' => 'checkroom',
                            'note_tone' => 'neutral',
                            'icon'      => 'inventory_2',
                            'icon_tone' => 'yellow',
                            'icon_tilt' => 'cw',
                        ]);
                        renderAdminMetricCard([
                            'label'     => 'TAYANG (AVAILABLE)',
                            'value'     => (int) ($stats['available_items'] ?? 0),
                            'unit'      => 'ITEM',
                            'note'      => 'Aktif dijual di katalog',
                            'note_icon' => 'storefront',
                            'note_tone' => 'success',
                            'icon'      => 'verified',
                            'icon_tone' => 'blue',
                            'icon_tilt' => 'ccw',
                        ]);
                        renderAdminMetricCard([
                            'label'     => 'DIKUNCI / TERJUAL',
                            'value'     => (int) ($stats['reserved_sold_items'] ?? 0),
                            'unit'      => 'ITEM',
                            'note'      => 'Dalam order atau sold',
                            'note_icon' => 'shopping_bag',
                            'note_tone' => 'neutral',
                            'icon'      => 'sell',
                            'icon_tone' => 'neutral',
                            'icon_tilt' => 'cw',
                        ]);
                        renderAdminMetricCard([
                            'label'     => 'TAKEN DOWN',
                            'value'     => (int) ($stats['taken_down_items'] ?? 0),
                            'unit'      => 'ITEM',
                            'note'      => 'Diturunkan oleh admin',
                            'note_icon' => 'block',
                            'note_tone' => 'danger',
                            'icon'      => 'gavel',
                            'icon_tone' => 'pink',
                            'icon_tilt' => 'ccw',
                        ]);
                        ?>
                    </section>

                    <!-- FILTER & SEARCH -->
                    <section class="mb-filter-card" aria-label="Filter dan Cari Barang">
                        <form method="get" action="<?= url('/admin/barang') ?>">
                            <div class="mb-filter-row">
                                <div class="mb-search-wrap">
                                    <span class="material-symbols-outlined">search</span>
                                    <input
                                        type="text"
                                        name="q"
                                        value="<?= htmlspecialchars((string) ($filters['q'] ?? ''), ENT_QUOTES | ENT_XML1, 'UTF-8') ?>"
                                        placeholder="Cari nama barang, nama toko, atau kategori..."
                                    />
                                </div>

                                <select name="category_id" class="mb-select" aria-label="Filter Kategori">
                                    <option value="0">Semua Kategori</option>
                                    <?php foreach ($categories as $cat): ?>
                                        <option value="<?= (int) $cat['id'] ?>" <?= (int) ($filters['category_id'] ?? 0) === (int) $cat['id'] ? 'selected="selected"' : '' ?>>
                                            <?= htmlspecialchars((string) $cat['name'], ENT_QUOTES | ENT_XML1, 'UTF-8') ?>
                                        </option>
                                    <?php endforeach; ?>
                                </select>

                                <select name="status" class="mb-select" aria-label="Filter Status Barang">
                                    <option value="all" <?= ($filters['status'] ?? 'all') === 'all' ? 'selected="selected"' : '' ?>>Semua Status</option>
                                    <option value="available" <?= ($filters['status'] ?? '') === 'available' ? 'selected="selected"' : '' ?>>Tersedia</option>
                                    <option value="reserved" <?= ($filters['status'] ?? '') === 'reserved' ? 'selected="selected"' : '' ?>>Dikunci Order</option>
                                    <option value="sold" <?= ($filters['status'] ?? '') === 'sold' ? 'selected="selected"' : '' ?>>Terjual</option>
                                    <option value="taken_down" <?= ($filters['status'] ?? '') === 'taken_down' ? 'selected="selected"' : '' ?>>Taken Down</option>
                                </select>

                                <button type="submit" class="btn-brutal btn-brutal-yellow">FILTER</button>
                                <a class="btn-brutal btn-brutal-white" href="<?= url('/admin/barang') ?>">RESET</a>
                            </div>
                        </form>
                    </section>

                    <!-- TABEL BARANG -->
                    <section class="mb-table-card" aria-label="Daftar Barang Moderasi">
                        <div class="mb-table-head-bar">
                            <h2>DAFTAR BARANG PLATFORM (<?= htmlspecialchars((string) count($items), ENT_QUOTES | ENT_XML1, 'UTF-8') ?>)</h2>
                        </div>

                        <?php if (empty($items)): ?>
                            <div class="mb-empty-state">
                                <span class="material-symbols-outlined">inventory_2</span>
                                <p>Tidak ada barang yang cocok dengan filter saat ini.</p>
                            </div>
                        <?php else: ?>
                            <div class="mb-table-scroll">
                                <table class="mb-table">
                                    <thead>
                                        <tr>
                                            <th>BARANG</th>
                                            <th>TOKO &amp; KATEGORI</th>
                                            <th>HARGA &amp; SPEK</th>
                                            <th>STATUS</th>
                                            <th>AKSI</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        <?php foreach ($items as $it): ?>
                                            <tr class="<?= $it['status'] === 'taken_down' ? 'mb-row-takedown' : '' ?>">
                                                <td>
                                                    <div class="mb-item-cell">
                                                        <div class="mb-item-thumb">
                                                            <img src="<?= htmlspecialchars((string) $it['photo_url'], ENT_QUOTES | ENT_XML1, 'UTF-8') ?>" alt="<?= htmlspecialchars((string) $it['name'], ENT_QUOTES | ENT_XML1, 'UTF-8') ?>" />
                                                        </div>
                                                        <div>
                                                            <div class="mb-item-name"><?= htmlspecialchars((string) $it['name'], ENT_QUOTES | ENT_XML1, 'UTF-8') ?></div>
                                                            <div class="mb-sub-text">ID: #ITM-<?= htmlspecialchars((string) $it['id'], ENT_QUOTES | ENT_XML1, 'UTF-8') ?> &#8226; <?= htmlspecialchars((string) $it['created_at_fmt'], ENT_QUOTES | ENT_XML1, 'UTF-8') ?></div>
                                                            <?php if ($it['pending_reports'] > 0): ?>
                                                                <a class="mb-report-badge" href="<?= url('/admin/laporan?status=pending') ?>">
                                                                    <?= htmlspecialchars((string) $it['pending_reports'], ENT_QUOTES | ENT_XML1, 'UTF-8') ?> LAPORAN PENDING
                                                                </a>
                                                            <?php endif; ?>
                                                        </div>
                                                    </div>
                                                </td>
                                                <td>
                                                    <div class="mb-store-name"><?= htmlspecialchars((string) $it['store_name'], ENT_QUOTES | ENT_XML1, 'UTF-8') ?></div>
                                                    <div class="mb-cat-pill"><?= htmlspecialchars((string) $it['category_name'], ENT_QUOTES | ENT_XML1, 'UTF-8') ?></div>
                                                </td>
                                                <td>
                                                    <div class="mb-price"><?= htmlspecialchars($formatRp((int) $it['price']), ENT_QUOTES | ENT_XML1, 'UTF-8') ?></div>
                                                    <div class="mb-sub-text">SIZE: <?= htmlspecialchars((string) $it['size'], ENT_QUOTES | ENT_XML1, 'UTF-8') ?> &#8226; <?= htmlspecialchars((string) $it['condition_label'], ENT_QUOTES | ENT_XML1, 'UTF-8') ?></div>
                                                </td>
                                                <td>
                                                    <span class="mb-status-pill <?= htmlspecialchars((string) $it['status_class'], ENT_QUOTES | ENT_XML1, 'UTF-8') ?>">
                                                        <?= htmlspecialchars((string) $it['status_label'], ENT_QUOTES | ENT_XML1, 'UTF-8') ?>
                                                    </span>
                                                </td>
                                                <td>
                                                    <div class="mb-actions-cell">
                                                        <button
                                                            type="button"
                                                            class="btn-brutal btn-brutal-white js-open-preview"
                                                            data-id="#ITM-<?= htmlspecialchars((string) $it['id'], ENT_QUOTES | ENT_XML1, 'UTF-8') ?>"
                                                            data-name="<?= htmlspecialchars((string) $it['name'], ENT_QUOTES | ENT_XML1, 'UTF-8') ?>"
                                                            data-store="<?= htmlspecialchars((string) $it['store_name'], ENT_QUOTES | ENT_XML1, 'UTF-8') ?>"
                                                            data-store-status="<?= htmlspecialchars(strtoupper((string) $it['store_status']), ENT_QUOTES | ENT_XML1, 'UTF-8') ?>"
                                                            data-category="<?= htmlspecialchars((string) $it['category_name'], ENT_QUOTES | ENT_XML1, 'UTF-8') ?>"
                                                            data-price="<?= htmlspecialchars($formatRp((int) $it['price']), ENT_QUOTES | ENT_XML1, 'UTF-8') ?>"
                                                            data-size="<?= htmlspecialchars((string) $it['size'], ENT_QUOTES | ENT_XML1, 'UTF-8') ?>"
                                                            data-condition="<?= htmlspecialchars((string) $it['condition_label'], ENT_QUOTES | ENT_XML1, 'UTF-8') ?>"
                                                            data-status="<?= htmlspecialchars((string) $it['status_label'], ENT_QUOTES | ENT_XML1, 'UTF-8') ?>"
                                                            data-created="<?= htmlspecialchars((string) $it['created_at_fmt'], ENT_QUOTES | ENT_XML1, 'UTF-8') ?>"
                                                            data-reports="<?= htmlspecialchars((string) $it['pending_reports'], ENT_QUOTES | ENT_XML1, 'UTF-8') ?>"
                                                            data-photo="<?= htmlspecialchars((string) $it['photo_url'], ENT_QUOTES | ENT_XML1, 'UTF-8') ?>"
                                                            data-desc="<?= htmlspecialchars((string) ($it['description'] ?: 'Tidak ada deskripsi.'), ENT_QUOTES | ENT_XML1, 'UTF-8') ?>"
                                                            data-defect="<?= htmlspecialchars((string) $it['defect_notes'], ENT_QUOTES | ENT_XML1, 'UTF-8') ?>"
                                                        >
                                                            <span>TINJAU</span>
                                                        </button>

                                                        <?php if ($it['can_takedown']): ?>
                                                            <button
                                                                type="button"
                                                                class="mb-btn-takedown js-open-takedown"
                                                                data-item-id="<?= htmlspecialchars((string) $it['id'], ENT_QUOTES | ENT_XML1, 'UTF-8') ?>"
                                                                data-item-name="<?= htmlspecialchars((string) $it['name'], ENT_QUOTES | ENT_XML1, 'UTF-8') ?>"
                                                            >
                                                                <span class="material-symbols-outlined">block</span>
                                                                <span>TAKEDOWN</span>
                                                            </button>
                                                        <?php elseif ($it['can_restore']): ?>
                                                            <form method="post" action="<?= url('/admin/barang/restore') ?>" class="mb-inline-form js-confirm-restore" data-confirm="Pulihkan barang <?= htmlspecialchars((string) $it['name'], ENT_QUOTES | ENT_XML1, 'UTF-8') ?> kembali ke katalog?">
                                                                <input type="hidden" name="item_id" value="<?= htmlspecialchars((string) $it['id'], ENT_QUOTES | ENT_XML1, 'UTF-8') ?>" />
                                                                <button type="submit" class="mb-btn-restore">
                                                                    <span class="material-symbols-outlined">restore</span>
                                                                    <span>PULIHKAN</span>
                                                                </button>
                                                            </form>
                                                        <?php endif; ?>
                                                    </div>
                                                </td>
                                            </tr>
                                        <?php endforeach; ?>
                                    </tbody>
                                </table>
                            </div>
                        <?php endif; ?>
                    </section>

                </div>
            </div>
        </main>
    </div>

    <!-- MODAL TINJAU DETAIL BARANG -->
    <div id="mb-preview-modal" class="mb-modal-backdrop" hidden="hidden">
        <div class="mb-modal mb-modal-wide">
            <div class="mb-modal-head">
                <h2>DETAIL TINJAUAN BARANG <span id="mb-prev-id"></span></h2>
                <button type="button" class="mb-modal-close" id="mb-prev-close-btn">X</button>
            </div>
            <div class="mb-modal-body">
                <div class="mb-prev-top">
                    <img id="mb-prev-img" src="" alt="Preview Barang" />
                    <div class="mb-prev-head-info">
                        <h3 id="mb-prev-name"></h3>
                        <div class="mb-sub-text">Toko: <strong id="mb-prev-store"></strong> (<span id="mb-prev-store-status"></span>)</div>
                        <div class="mb-sub-text">Diunggah: <span id="mb-prev-created"></span></div>
                        <div class="mb-prev-badges">
                            <span class="mb-cat-pill" id="mb-prev-status"></span>
                            <span class="mb-report-badge" id="mb-prev-reports" hidden="hidden"></span>
                        </div>
                    </div>
                </div>

                <div class="mb-prev-meta-grid">
                    <div class="mb-prev-meta-item">
                        <span class="mb-prev-label">KATEGORI</span>
                        <strong id="mb-prev-category"></strong>
                    </div>
                    <div class="mb-prev-meta-item">
                        <span class="mb-prev-label">HARGA</span>
                        <strong id="mb-prev-price"></strong>
                    </div>
                    <div class="mb-prev-meta-item">
                        <span class="mb-prev-label">UKURAN</span>
                        <strong id="mb-prev-size"></strong>
                    </div>
                    <div class="mb-prev-meta-item">
                        <span class="mb-prev-label">KONDISI</span>
                        <strong id="mb-prev-condition"></strong>
                    </div>
                </div>

                <div class="mb-prev-box">
                    <div class="mb-prev-label">DESKRIPSI BARANG</div>
                    <p id="mb-prev-desc"></p>
                </div>
                <div class="mb-prev-box" id="mb-prev-defect-wrap" hidden="hidden">
                    <div class="mb-prev-label">CATATAN MINUS</div>
                    <p id="mb-prev-defect"></p>
                </div>
            </div>
            <div class="mb-modal-foot">
                <button type="button" class="btn-brutal btn-brutal-yellow" id="mb-prev-ok-btn">TUTUP</button>
            </div>
        </div>
    </div>

    <!-- MODAL TAKEDOWN BARANG -->
    <div id="mb-takedown-modal" class="mb-modal-backdrop" hidden="hidden">
        <div class="mb-modal">
            <div class="mb-modal-head mb-modal-head-danger">
                <h2>TAKEDOWN BARANG</h2>
                <button type="button" class="mb-modal-close" id="mb-td-close-btn">X</button>
            </div>
            <form method="post" action="<?= url('/admin/barang/takedown') ?>">
                <div class="mb-modal-body">
                    <input type="hidden" id="mb-td-item-id" name="item_id" value="" />
                    <div class="mb-prev-box">
                        Barang: <strong id="mb-td-item-name"></strong>
                    </div>
                    <div class="mb-form-group">
                        <label for="mb-td-reason">Alasan Takedown (Wajib) *</label>
                        <textarea id="mb-td-reason" name="reason" rows="3" required="required" placeholder="Contoh: Barang palsu/KW, foto menyesatkan, atau melanggar aturan platform..."></textarea>
                    </div>
                </div>
                <div class="mb-modal-foot">
                    <button type="button" class="btn-brutal btn-brutal-white" id="mb-td-cancel-btn">BATAL</button>
                    <button type="submit" class="mb-btn-takedown">KONFIRMASI TAKEDOWN</button>
                </div>
            </form>
        </div>
    </div>

    <script src="<?= url('/assets/js/admin.js') ?>"></script>
    <script src="<?= url('/assets/js/moderasi-barang.js') ?>"></script>
</body>

</html>
