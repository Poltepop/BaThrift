<?php
echo '<?xml version="1.0" encoding="UTF-8"?>' . "\n";

$user = $model['user'] ?? [];
$store = $model['store'] ?? [];
$items = $model['items'] ?? [];
$categories = $model['categories'] ?? [];
$orderStats = $model['orderStats'] ?? [];

$totalCount = (int) ($model['totalCount'] ?? count($items));
$availableCount = (int) ($model['availableCount'] ?? 0);
$soldCount = (int) ($model['soldCount'] ?? 0);
$totalInventoryValue = (float) ($model['totalInventoryValue'] ?? 0);

$flashSuccess = (string) ($model['flashSuccess'] ?? '');
$flashError = (string) ($model['flashError'] ?? '');

$formatRp = static function (float $amount): string {
    return 'Rp ' . number_format($amount, 0, ',', '.');
};

$mapConditionLabel = static function (string $condition): array {
    return match ($condition) {
        'like_new'    => ['label' => 'Like New (9.5/10)', 'icon' => 'verified'],
        'good'        => ['label' => 'Good (8.5/10)', 'icon' => 'stars'],
        'has_defects' => ['label' => 'Ada Minus', 'icon' => 'report_problem'],
        default       => ['label' => ucfirst($condition), 'icon' => 'stars'],
    };
};

$mapStatusLabel = static function (string $status): array {
    return match ($status) {
        'available'  => ['label' => 'Tersedia', 'class' => 'inv-status-available'],
        'sold'       => ['label' => 'Terjual', 'class' => 'inv-status-sold'],
        'reserved'   => ['label' => 'Dipesan', 'class' => 'inv-status-reserved'],
        'taken_down' => ['label' => 'Diturunkan', 'class' => 'inv-status-taken_down'],
        default      => ['label' => strtoupper($status), 'class' => 'inv-status-reserved'],
    };
};

$active_seller_menu = 'barang-saya';
?>
<!DOCTYPE html>
<html xmlns="http://www.w3.org/1999/xhtml" lang="id" xml:lang="id">

<head>
    <meta charset="UTF-8" />
    <meta name="viewport" content="width=device-width, initial-scale=1.0" />
    <title><?= htmlspecialchars($model['title'] ?? 'Barang Saya - BaThrift', ENT_QUOTES | ENT_XML1, 'UTF-8') ?></title>

    <!-- Google Fonts & Material Symbols -->
    <link rel="preconnect" href="https://fonts.googleapis.com" />
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin="crossorigin" />
    <link href="https://fonts.googleapis.com/css2?family=DM+Sans:ital,wght@0,400;0,500;0,700;1,400&amp;family=Space+Grotesk:wght@500;700;800&amp;display=swap" rel="stylesheet" />
    <link href="https://fonts.googleapis.com/css2?family=Material+Symbols+Outlined:wght,FILL@100..700,0..1&amp;display=swap" rel="stylesheet" />

    <!-- Pure Native Stylesheets (Neo-Brutalisme BaThrift) -->
    <link rel="stylesheet" href="<?= url('/assets/css/dashboard-toko.css') ?>" />
    <link rel="stylesheet" href="<?= url('/assets/css/barang-saya.css') ?>" />
</head>

<body>
    <!-- Seller Sidebar (Reusable Component) -->
    <?php require __DIR__ . '/../components/seller-sidebar.php'; ?>

    <div class="seller-shell-main">
        <!-- Seller Topbar (Reusable Component) -->
        <?php require __DIR__ . '/../components/seller-topbar.php'; ?>

        <main class="seller-main-content">
            <div class="seller-container">

                <!-- TOP HERO HEADER & INVENTORY HIGHLIGHTS -->
                <section class="inv-hero">
                    <div class="inv-hero-top">
                        <div>
                            <div class="inv-hero-badges">
                                <span class="inv-badge-version">Lapak Gudang</span>
                                <span class="inv-badge-auth">100% Verified Authentic</span>
                            </div>
                            <h1 class="inv-page-title">Barang Saya</h1>
                            <p class="inv-page-desc">
                                Kelola inventaris pakaian preloved, arsip streetwear vintage, status kurasi, dan harga jual lapakmu.
                            </p>
                        </div>

                        <div class="inv-highlights">
                            <div class="inv-pill-card">
                                <span class="material-symbols-outlined inv-pill-icon">inventory_2</span>
                                <div>
                                    <div class="inv-pill-label">Total Nilai Tersedia</div>
                                    <div class="inv-pill-value"><?= htmlspecialchars($formatRp($totalInventoryValue), ENT_QUOTES | ENT_XML1, 'UTF-8') ?></div>
                                </div>
                            </div>
                            <div class="inv-pill-card inv-pill-yellow">
                                <span class="material-symbols-outlined inv-pill-icon">sell</span>
                                <div>
                                    <div class="inv-pill-label">Status Kurasi</div>
                                    <div class="inv-pill-value"><?= htmlspecialchars((string) $totalCount, ENT_QUOTES | ENT_XML1, 'UTF-8') ?> Item / 1-of-1 Piece</div>
                                </div>
                            </div>
                        </div>
                    </div>

                    <?php if ($flashSuccess !== ''): ?>
                        <div class="inv-alert inv-alert-success" role="status">
                            <div class="inv-alert-left">
                                <span class="material-symbols-outlined">check_circle</span>
                                <span><?= htmlspecialchars($flashSuccess, ENT_QUOTES | ENT_XML1, 'UTF-8') ?></span>
                            </div>
                        </div>
                    <?php endif; ?>

                    <?php if ($flashError !== ''): ?>
                        <div class="inv-alert inv-alert-error" role="alert">
                            <div class="inv-alert-left">
                                <span class="material-symbols-outlined">error</span>
                                <span><?= htmlspecialchars($flashError, ENT_QUOTES | ENT_XML1, 'UTF-8') ?></span>
                            </div>
                        </div>
                    <?php endif; ?>

                    <!-- ACTION TOOLBAR -->
                    <div class="inv-toolbar">
                        <div>
                            <a class="inv-btn-add" href="<?= url('/tambah-produk') ?>">
                                <span class="material-symbols-outlined">add_box</span>
                                <span>+ Tambah Barang</span>
                            </a>
                        </div>

                        <div class="inv-search-wrap">
                            <span class="material-symbols-outlined inv-search-icon">search</span>
                            <input id="inventory-search"
                                   class="inv-search-input"
                                   type="text"
                                   placeholder="Cari judul barang, SKU, atau kategori..." />
                        </div>

                        <div class="inv-select-wrap">
                            <select id="category-filter" class="inv-select" aria-label="Filter kategori">
                                <option value="all">Semua Kategori</option>
                                <?php foreach ($categories as $cat): ?>
                                    <option value="<?= htmlspecialchars((string) $cat['id'], ENT_QUOTES | ENT_XML1, 'UTF-8') ?>">
                                        <?= htmlspecialchars((string) $cat['name'], ENT_QUOTES | ENT_XML1, 'UTF-8') ?>
                                    </option>
                                <?php endforeach; ?>
                            </select>
                            <span class="material-symbols-outlined inv-select-arrow">expand_more</span>
                        </div>
                    </div>

                    <!-- FILTER CHIPS ROW -->
                    <div class="inv-filter-row">
                        <div class="inv-chips">
                            <button type="button" class="inv-chip is-active" data-status="all">
                                <span>Semua</span>
                                <span class="inv-chip-count"><?= htmlspecialchars((string) $totalCount, ENT_QUOTES | ENT_XML1, 'UTF-8') ?></span>
                            </button>
                            <button type="button" class="inv-chip inv-chip-available" data-status="available">
                                <span>Tersedia</span>
                                <span class="inv-chip-count"><?= htmlspecialchars((string) $availableCount, ENT_QUOTES | ENT_XML1, 'UTF-8') ?></span>
                            </button>
                            <button type="button" class="inv-chip" data-status="sold">
                                <span>Terjual</span>
                                <span class="inv-chip-count"><?= htmlspecialchars((string) $soldCount, ENT_QUOTES | ENT_XML1, 'UTF-8') ?></span>
                            </button>
                        </div>

                        <div class="inv-escrow-note">
                            <span class="inv-escrow-dot"></span>
                            <span>Rekber BaThrift Escrow Terproteksi</span>
                            <span>&#8226;</span>
                            <span>Komisi Platform 1%</span>
                        </div>
                    </div>
                </section>

                <!-- NEO-BRUTALIST MAIN TABLE -->
                <section class="inv-table-card" aria-label="Daftar Barang Toko">
                    <div class="inv-table-scroll">
                        <table class="inv-table">
                            <thead>
                                <tr>
                                    <th class="inv-th-check">
                                        <input id="select-all-items" class="inv-checkbox" type="checkbox" aria-label="Pilih semua barang" />
                                    </th>
                                    <th>Barang &amp; Identitas SKU</th>
                                    <th>Kategori</th>
                                    <th>Ukuran</th>
                                    <th>Kondisi</th>
                                    <th>Harga Jual</th>
                                    <th>Status</th>
                                    <th>Aksi</th>
                                </tr>
                            </thead>
                            <tbody id="inventory-table-body">
                                <?php if (empty($items)): ?>
                                    <tr class="inv-empty-row">
                                        <td colspan="8">
                                            <div class="inv-empty-box">
                                                <span class="material-symbols-outlined">checkroom</span>
                                                <h2 class="inv-empty-title">Belum Ada Barang di Etalase</h2>
                                                <p class="inv-empty-desc">Mulai posting koleksi thrift atau streetwear pertamamu sekarang.</p>
                                                <a class="inv-btn-add" href="<?= url('/tambah-produk') ?>" style="max-width: 240px;">
                                                    <span class="material-symbols-outlined">add_box</span>
                                                    <span>+ Tambah Barang</span>
                                                </a>
                                            </div>
                                        </td>
                                    </tr>
                                <?php else: ?>
                                    <?php foreach ($items as $item): ?>
                                        <?php
                                        $itemId = (int) $item['id'];
                                        $skuCode = '#BTH-' . str_pad((string) $itemId, 4, '0', STR_PAD_LEFT);
                                        $status = (string) ($item['status'] ?? 'available');
                                        $isLocked = in_array($status, ['sold', 'reserved'], true);
                                        $isSold = $status === 'sold';
                                        $condInfo = $mapConditionLabel((string) ($item['item_condition'] ?? 'good'));
                                        $statusInfo = $mapStatusLabel($status);
                                        $priceVal = (float) ($item['price'] ?? 0);
                                        $netVal = max(0, round($priceVal * 0.99));
                                        $photoFile = (string) ($item['main_photo'] ?? '');
                                        $photoUrl = $photoFile !== '' ? url('/assets/img/items/' . $photoFile) : url('/assets/img/items/default.png');
                                        $sizeLabel = strtoupper((string) ($item['size'] ?? '-'));
                                        $catName = (string) ($item['category_name'] ?? 'Umum');
                                        $createdLabel = !empty($item['created_at']) ? date('d M Y', strtotime((string) $item['created_at'])) : '-';
                                        $searchBlob = strtolower($item['name'] . ' ' . $skuCode . ' ' . $catName . ' ' . $sizeLabel);
                                        ?>
                                        <tr class="inv-item-row<?= $isSold ? ' is-sold-row' : '' ?>"
                                            data-status="<?= htmlspecialchars($status, ENT_QUOTES | ENT_XML1, 'UTF-8') ?>"
                                            data-category-id="<?= htmlspecialchars((string) ($item['category_id'] ?? ''), ENT_QUOTES | ENT_XML1, 'UTF-8') ?>"
                                            data-search="<?= htmlspecialchars($searchBlob, ENT_QUOTES | ENT_XML1, 'UTF-8') ?>">
                                            <td class="inv-td-check">
                                                <input class="inv-checkbox inv-row-check"
                                                       type="checkbox"
                                                       value="<?= htmlspecialchars((string) $itemId, ENT_QUOTES | ENT_XML1, 'UTF-8') ?>"
                                                       <?= $isLocked ? 'disabled="disabled"' : '' ?>
                                                       aria-label="Pilih <?= htmlspecialchars((string) $item['name'], ENT_QUOTES | ENT_XML1, 'UTF-8') ?>" />
                                            </td>
                                            <td>
                                                <div class="inv-item-cell">
                                                    <div class="inv-thumb">
                                                        <img src="<?= htmlspecialchars($photoUrl, ENT_QUOTES | ENT_XML1, 'UTF-8') ?>"
                                                             alt="<?= htmlspecialchars((string) $item['name'], ENT_QUOTES | ENT_XML1, 'UTF-8') ?>" />
                                                        <?php if ($isSold): ?>
                                                            <div class="inv-sold-overlay">SOLD</div>
                                                        <?php else: ?>
                                                            <span class="inv-thumb-tag">1/1</span>
                                                        <?php endif; ?>
                                                    </div>
                                                    <div class="inv-item-info">
                                                        <span class="inv-item-name"><?= htmlspecialchars((string) $item['name'], ENT_QUOTES | ENT_XML1, 'UTF-8') ?></span>
                                                        <div class="inv-item-sub">
                                                            <span class="inv-sku-badge"><?= htmlspecialchars($skuCode, ENT_QUOTES | ENT_XML1, 'UTF-8') ?></span>
                                                            <span class="inv-date-text">&#8226; <?= htmlspecialchars($createdLabel, ENT_QUOTES | ENT_XML1, 'UTF-8') ?></span>
                                                        </div>
                                                    </div>
                                                </div>
                                            </td>
                                            <td>
                                                <span class="inv-cat-badge"><?= htmlspecialchars($catName, ENT_QUOTES | ENT_XML1, 'UTF-8') ?></span>
                                            </td>
                                            <td>
                                                <span class="inv-size-badge"><?= htmlspecialchars($sizeLabel, ENT_QUOTES | ENT_XML1, 'UTF-8') ?></span>
                                            </td>
                                            <td>
                                                <div class="inv-cond-wrap">
                                                    <span class="inv-cond-title">
                                                        <span class="material-symbols-outlined"><?= htmlspecialchars($condInfo['icon'], ENT_QUOTES | ENT_XML1, 'UTF-8') ?></span>
                                                        <span><?= htmlspecialchars($condInfo['label'], ENT_QUOTES | ENT_XML1, 'UTF-8') ?></span>
                                                    </span>
                                                    <?php if (!empty($item['defect_notes'])): ?>
                                                        <span class="inv-cond-note"><?= htmlspecialchars((string) $item['defect_notes'], ENT_QUOTES | ENT_XML1, 'UTF-8') ?></span>
                                                    <?php else: ?>
                                                        <span class="inv-cond-note">Siap pakai, kurasi aman</span>
                                                    <?php endif; ?>
                                                </div>
                                            </td>
                                            <td>
                                                <div class="inv-price-wrap">
                                                    <span class="inv-price-main"><?= htmlspecialchars($formatRp($priceVal), ENT_QUOTES | ENT_XML1, 'UTF-8') ?></span>
                                                    <?php if ($isSold): ?>
                                                        <span class="inv-price-net">Dana Diteruskan ke Saldo</span>
                                                    <?php else: ?>
                                                        <span class="inv-price-net">Terima Bersih: <?= htmlspecialchars($formatRp($netVal), ENT_QUOTES | ENT_XML1, 'UTF-8') ?></span>
                                                    <?php endif; ?>
                                                </div>
                                            </td>
                                            <td>
                                                <span class="inv-status-pill <?= htmlspecialchars($statusInfo['class'], ENT_QUOTES | ENT_XML1, 'UTF-8') ?>">
                                                    <?php if ($status === 'available'): ?>
                                                        <span class="inv-status-dot"></span>
                                                    <?php endif; ?>
                                                    <span><?= htmlspecialchars($statusInfo['label'], ENT_QUOTES | ENT_XML1, 'UTF-8') ?></span>
                                                </span>
                                            </td>
                                            <td>
                                                <div class="inv-actions">
                                                    <?php if ($isLocked): ?>
                                                        <button type="button" class="inv-btn-disabled" disabled="disabled" title="Barang terjual/dipesan tidak dapat diubah">
                                                            Ubah
                                                        </button>
                                                        <button type="button" class="inv-btn-disabled" disabled="disabled" title="Barang terjual/dipesan tidak dapat dihapus">
                                                            Hapus
                                                        </button>
                                                    <?php else: ?>
                                                        <a class="inv-btn-edit"
                                                           href="<?= url('/barang-saya/edit?id=' . $itemId) ?>"
                                                           title="Ubah data barang">
                                                            Ubah
                                                        </a>
                                                        <button type="button"
                                                                class="inv-btn-delete btn-open-delete-modal"
                                                                data-item-id="<?= htmlspecialchars((string) $itemId, ENT_QUOTES | ENT_XML1, 'UTF-8') ?>"
                                                                data-item-name="<?= htmlspecialchars((string) $item['name'], ENT_QUOTES | ENT_XML1, 'UTF-8') ?>"
                                                                data-item-sku="<?= htmlspecialchars($skuCode, ENT_QUOTES | ENT_XML1, 'UTF-8') ?>"
                                                                title="Hapus barang">
                                                            Hapus
                                                        </button>
                                                    <?php endif; ?>
                                                </div>
                                            </td>
                                        </tr>
                                    <?php endforeach; ?>
                                    <tr id="inv-empty-filter-row" class="inv-empty-row is-hidden">
                                        <td colspan="8">
                                            <div class="inv-empty-box">
                                                <span class="material-symbols-outlined">search_off</span>
                                                <h2 class="inv-empty-title">Tidak Ada Barang yang Cocok</h2>
                                                <p class="inv-empty-desc">Coba ubah kata kunci pencarian, kategori, atau filter status.</p>
                                            </div>
                                        </td>
                                    </tr>
                                <?php endif; ?>
                            </tbody>
                        </table>
                    </div>

                    <div class="inv-table-strip">
                        <span>Stok Otomatis 1-of-1 Piece Per Postingan</span>
                        <span>Etalase Toko: <?= htmlspecialchars((string) ($store['name'] ?? 'BaThrift'), ENT_QUOTES | ENT_XML1, 'UTF-8') ?></span>
                    </div>
                </section>

                <!-- PAGINATION BAR -->
                <div class="inv-pagination-bar">
                    <div id="inv-pagination-info" class="inv-pagination-info">
                        Menampilkan <?= htmlspecialchars((string) $totalCount, ENT_QUOTES | ENT_XML1, 'UTF-8') ?> total kurasi pakaian
                    </div>
                    <div id="inv-pagination-btns" class="inv-pagination-btns"></div>
                </div>

                <!-- SELLER QUICK RULES NOTICE -->
                <section class="inv-rules-grid" aria-label="Aturan Penjual">
                    <div class="inv-rule-card">
                        <div class="inv-rule-icon inv-rule-icon-yellow">
                            <span class="material-symbols-outlined">verified_user</span>
                        </div>
                        <div>
                            <h3 class="inv-rule-title">Kurasi Anti-Rep/KW</h3>
                            <p class="inv-rule-desc">Semua postingan barang wajib melampirkan foto detail wash-tag, jahitan, dan tag merek asli.</p>
                        </div>
                    </div>

                    <div class="inv-rule-card">
                        <div class="inv-rule-icon inv-rule-icon-pink">
                            <span class="material-symbols-outlined">local_shipping</span>
                        </div>
                        <div>
                            <h3 class="inv-rule-title">Pick-Up Kilat 24 Jam</h3>
                            <p class="inv-rule-desc">Segera kemas pesanan begitu pembayaran terverifikasi agar saldo rekber cepat cair.</p>
                        </div>
                    </div>

                    <div class="inv-rule-card">
                        <div class="inv-rule-icon inv-rule-icon-blue">
                            <span class="material-symbols-outlined">price_change</span>
                        </div>
                        <div>
                            <h3 class="inv-rule-title">Transparansi Kondisi</h3>
                            <p class="inv-rule-desc">Perbarui foto dan catatan minus secara jujur untuk menghindari komplain pembeli.</p>
                        </div>
                    </div>
                </section>

            </div>
        </main>

        <footer class="seller-footer">
            <div class="seller-footer-left">
                <span class="seller-footer-brand">BaThrift // SELLER HUB</span>
                <span class="seller-footer-copy">&#169; 2026 Pasar Loak Digital Indonesia.</span>
            </div>
            <div class="seller-footer-right">
                <span class="seller-footer-dot-wrap">
                    <span class="seller-dot seller-dot-green"></span>
                    <span>Sistem Operasional: Normal</span>
                </span>
                <span class="seller-footer-dot-wrap">
                    <span class="seller-dot seller-dot-yellow"></span>
                    <span>Gateway Nego: Aktif</span>
                </span>
            </div>
        </footer>
    </div>

    <!-- NEO-BRUTALIST DELETE CONFIRMATION MODAL -->
    <div id="delete-modal" class="inv-modal-backdrop is-hidden" role="dialog" aria-modal="true" aria-labelledby="delete-modal-heading">
        <div class="inv-modal-box">
            <div class="inv-modal-header">
                <div class="inv-modal-title-wrap">
                    <span class="material-symbols-outlined">warning</span>
                    <span id="delete-modal-heading">Konfirmasi Hapus Barang</span>
                </div>
                <button type="button" class="inv-modal-close inv-modal-dismiss" aria-label="Tutup modal">&#10005;</button>
            </div>

            <form action="<?= url('/barang-saya/delete') ?>" method="post">
                <input id="delete-item-id" type="hidden" name="item_id" value="" />
                <div class="inv-modal-body">
                    <p class="inv-modal-text">
                        Apakah Anda yakin ingin menghapus barang <strong id="delete-item-title" class="inv-modal-item-name">""</strong>
                        (<span id="delete-item-sku" class="inv-modal-sku">#BTH-0000</span>) dari etalase toko? Tindakan ini tidak dapat dibatalkan.
                    </p>
                    <div class="inv-modal-warning">
                        <span class="material-symbols-outlined">report</span>
                        <div>
                            <div class="inv-modal-warning-title">Peringatan Etalase:</div>
                            <p class="inv-modal-warning-desc">
                                Foto dan data barang akan dihapus permanen dari etalase toko serta keranjang calon pembeli.
                            </p>
                        </div>
                    </div>
                </div>
                <div class="inv-modal-footer">
                    <button type="button" class="inv-btn-cancel inv-modal-dismiss">Batal</button>
                    <button type="submit" class="inv-btn-confirm-del">
                        <span class="material-symbols-outlined">delete_forever</span>
                        <span>Ya, Hapus Sekarang</span>
                    </button>
                </div>
            </form>
        </div>
    </div>

    <script src="<?= url('/assets/js/barang-saya.js') ?>"></script>
</body>

</html>
