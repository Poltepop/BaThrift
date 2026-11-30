<?php
echo '<?xml version="1.0" encoding="UTF-8"?>' . "\n";

$user = $model['user'] ?? [];
$store = $model['store'] ?? [];
$orderStats = $model['orderStats'] ?? [
    'incoming_count'   => 0,
    'awaiting_count'   => 0,
    'processing_count' => 0,
    'shipped_count'    => 0,
    'completed_count'  => 0,
    'total_orders'     => 0,
];
$orders = $model['orders'] ?? [];
$statusFilter = (string) ($model['statusFilter'] ?? 'all');
$search = (string) ($model['search'] ?? '');
$flashSuccess = (string) ($model['flashSuccess'] ?? '');
$flashError = (string) ($model['flashError'] ?? '');

$storeName = (string) ($store['name'] ?? 'Toko BaThrift');
$storeIdTag = '#STR-' . str_pad((string) ($store['id'] ?? 0), 4, '0', STR_PAD_LEFT);

$formatRp = static function (int $amount): string {
    return 'Rp ' . number_format($amount, 0, ',', '.');
};

$tabs = [
    ['key' => 'all', 'label' => 'Semua', 'count' => (int) ($orderStats['total_orders'] ?? 0)],
    ['key' => 'processing', 'label' => 'Perlu Packing', 'count' => (int) ($orderStats['processing_count'] ?? 0)],
    ['key' => 'awaiting_payment', 'label' => 'Menunggu Bayar', 'count' => (int) ($orderStats['awaiting_count'] ?? 0)],
    ['key' => 'shipped', 'label' => 'Sedang Dikirim', 'count' => (int) ($orderStats['shipped_count'] ?? 0)],
    ['key' => 'completed', 'label' => 'Selesai', 'count' => (int) ($orderStats['completed_count'] ?? 0)],
    ['key' => 'cancelled', 'label' => 'Dibatalkan', 'count' => null],
];

$active_seller_menu = 'pesanan-masuk';
?>
<!DOCTYPE html>
<html xmlns="http://www.w3.org/1999/xhtml" lang="id" xml:lang="id">

<head>
    <meta charset="UTF-8" />
    <meta name="viewport" content="width=device-width, initial-scale=1.0" />
    <title><?= htmlspecialchars((string) ($model['title'] ?? 'Pesanan Masuk - BaThrift'), ENT_QUOTES | ENT_XML1, 'UTF-8') ?></title>

    <!-- Google Fonts & Material Symbols -->
    <link rel="preconnect" href="https://fonts.googleapis.com" />
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin="crossorigin" />
    <link href="https://fonts.googleapis.com/css2?family=DM+Sans:ital,wght@0,400;0,500;0,700;1,400&amp;family=Space+Grotesk:wght@500;700;800&amp;display=swap" rel="stylesheet" />
    <link href="https://fonts.googleapis.com/css2?family=Material+Symbols+Outlined:wght,FILL@100..700,0..1&amp;display=swap" rel="stylesheet" />

    <!-- Pure Native Stylesheets (Neo-Brutalisme BaThrift) -->
    <link rel="stylesheet" href="<?= url('/assets/css/dashboard-toko.css') ?>" />
    <link rel="stylesheet" href="<?= url('/assets/css/pesanan-masuk.css') ?>" />
</head>

<body>
    <!-- Seller Sidebar (Reusable Component) -->
    <?php require __DIR__ . '/../components/seller-sidebar.php'; ?>

    <div class="seller-shell-main">
        <!-- Seller Topbar (Reusable Component) -->
        <?php require __DIR__ . '/../components/seller-topbar.php'; ?>

        <div id="pm-copy-toast" class="pm-toast" hidden="hidden">
            <span class="material-symbols-outlined">check_circle</span>
            <span id="pm-toast-text">Nomor pesanan disalin!</span>
        </div>

        <main class="seller-main-content">
            <div class="seller-container">

                <!-- PAGE HEADER -->
                <section class="seller-page-header">
                    <div class="seller-header-left">
                        <div class="seller-header-tags">
                            <span class="seller-tag-primary">#PESANAN-MASUK</span>
                            <span class="seller-tag-dot">&#8226;</span>
                            <span class="seller-tag-store"><?= htmlspecialchars(strtoupper($storeName), ENT_QUOTES | ENT_XML1, 'UTF-8') ?> &#8226; LAPAK ID: <?= htmlspecialchars($storeIdTag, ENT_QUOTES | ENT_XML1, 'UTF-8') ?></span>
                        </div>
                        <h1 class="seller-page-title">PESANAN MASUK</h1>
                        <p class="seller-page-desc">
                            Proses pesanan buyer yang pembayarannya sudah diverifikasi Admin, input nomor resi pengiriman, dan pantau status paket hingga selesai.
                        </p>
                    </div>

                    <div class="seller-header-actions">
                        <a class="btn-seller-secondary" href="<?= url('/dashboard-toko') ?>">
                            <span class="material-symbols-outlined">arrow_back</span>
                            <span>Dashboard Toko</span>
                        </a>
                    </div>
                </section>

                <!-- METRIC SUMMARY CARDS -->
                <section class="pm-stats-grid" aria-label="Ringkasan Pesanan Masuk">
                    <div class="pm-stat-card pm-stat-pink">
                        <div class="pm-stat-label">PERLU PACKING (SIAP KIRIM)</div>
                        <div class="pm-stat-val"><?= htmlspecialchars((string) ($orderStats['processing_count'] ?? 0), ENT_QUOTES | ENT_XML1, 'UTF-8') ?></div>
                    </div>
                    <div class="pm-stat-card pm-stat-yellow">
                        <div class="pm-stat-label">MENUNGGU VERIFIKASI BAYAR</div>
                        <div class="pm-stat-val"><?= htmlspecialchars((string) ($orderStats['awaiting_count'] ?? 0), ENT_QUOTES | ENT_XML1, 'UTF-8') ?></div>
                    </div>
                    <div class="pm-stat-card pm-stat-blue">
                        <div class="pm-stat-label">SEDANG DIKIRIM</div>
                        <div class="pm-stat-val"><?= htmlspecialchars((string) ($orderStats['shipped_count'] ?? 0), ENT_QUOTES | ENT_XML1, 'UTF-8') ?></div>
                    </div>
                    <div class="pm-stat-card pm-stat-mint">
                        <div class="pm-stat-label">PESANAN SELESAI</div>
                        <div class="pm-stat-val"><?= htmlspecialchars((string) ($orderStats['completed_count'] ?? 0), ENT_QUOTES | ENT_XML1, 'UTF-8') ?></div>
                    </div>
                </section>

                <?php if ($flashSuccess !== ''): ?>
                    <div class="pm-alert pm-alert-success" role="status">
                        <span class="material-symbols-outlined">check_circle</span>
                        <span><?= htmlspecialchars($flashSuccess, ENT_QUOTES | ENT_XML1, 'UTF-8') ?></span>
                    </div>
                <?php endif; ?>

                <?php if ($flashError !== ''): ?>
                    <div class="pm-alert pm-alert-error" role="alert">
                        <span class="material-symbols-outlined">error</span>
                        <span><?= htmlspecialchars($flashError, ENT_QUOTES | ENT_XML1, 'UTF-8') ?></span>
                    </div>
                <?php endif; ?>

                <!-- FILTER & SEARCH -->
                <section class="pm-filter-box" aria-label="Filter dan Cari Pesanan Masuk">
                    <form class="pm-search-form" method="get" action="<?= url('/pesanan-masuk') ?>">
                        <input type="hidden" name="status" value="<?= htmlspecialchars($statusFilter, ENT_QUOTES | ENT_XML1, 'UTF-8') ?>" />
                        <div class="pm-search-row">
                            <div class="pm-search-input-wrap">
                                <span class="material-symbols-outlined">search</span>
                                <input
                                    type="text"
                                    name="q"
                                    value="<?= htmlspecialchars($search, ENT_QUOTES | ENT_XML1, 'UTF-8') ?>"
                                    placeholder="Cari No. Order (BT-...), nama pembeli, penerima, atau nama barang..."
                                />
                            </div>
                            <button type="submit" class="pm-btn-primary">CARI</button>
                        </div>
                    </form>

                    <div class="pm-tabs-row">
                        <?php foreach ($tabs as $tab):
                            $isActive = $statusFilter === $tab['key'];
                            $tabUrl = url('/pesanan-masuk') . '?status=' . urlencode($tab['key']) . ($search !== '' ? '&amp;q=' . urlencode($search) : '');
                        ?>
                            <a class="pm-tab-chip <?= $isActive ? 'pm-tab-active' : '' ?>" href="<?= $tabUrl ?>">
                                <span><?= htmlspecialchars($tab['label'], ENT_QUOTES | ENT_XML1, 'UTF-8') ?></span>
                                <?php if ($tab['count'] !== null): ?>
                                    <span class="pm-tab-count"><?= htmlspecialchars((string) $tab['count'], ENT_QUOTES | ENT_XML1, 'UTF-8') ?></span>
                                <?php endif; ?>
                            </a>
                        <?php endforeach; ?>
                    </div>
                </section>

                <!-- ORDERS LIST -->
                <?php if (empty($orders)): ?>
                    <section class="pm-empty-card" aria-label="Belum Ada Pesanan Masuk">
                        <span class="material-symbols-outlined pm-empty-icon">inbox</span>
                        <h2>BELUM ADA PESANAN MASUK</h2>
                        <p>Belum ada pesanan pembeli pada filter status ini.</p>
                    </section>
                <?php else: ?>
                    <div class="pm-orders-list">
                        <?php foreach ($orders as $ord): ?>
                            <article class="pm-order-card">
                                <div class="pm-card-top">
                                    <div class="pm-card-top-left">
                                        <span class="pm-muted">NO. ORDER:</span>
                                        <strong class="pm-order-code"><?= htmlspecialchars((string) $ord['order_code'], ENT_QUOTES | ENT_XML1, 'UTF-8') ?></strong>
                                        <button
                                            type="button"
                                            class="pm-copy-btn js-copy-code"
                                            data-copy="<?= htmlspecialchars((string) $ord['order_code'], ENT_QUOTES | ENT_XML1, 'UTF-8') ?>"
                                            title="Salin Nomor Order"
                                        >
                                            <span class="material-symbols-outlined">content_copy</span>
                                        </button>
                                        <span class="pm-sep">&#8226;</span>
                                        <span class="pm-date"><?= htmlspecialchars((string) $ord['created_at_fmt'], ENT_QUOTES | ENT_XML1, 'UTF-8') ?></span>
                                    </div>
                                    <div class="pm-status-badge pm-tone-<?= htmlspecialchars((string) $ord['status_tone'], ENT_QUOTES | ENT_XML1, 'UTF-8') ?>">
                                        <?= htmlspecialchars((string) $ord['status_label'], ENT_QUOTES | ENT_XML1, 'UTF-8') ?>
                                    </div>
                                </div>

                                <div class="pm-card-mid">
                                    <div class="pm-item-col">
                                        <div class="pm-item-thumb">
                                            <img src="<?= htmlspecialchars((string) $ord['first_item_photo'], ENT_QUOTES | ENT_XML1, 'UTF-8') ?>" alt="<?= htmlspecialchars((string) $ord['first_item_name'], ENT_QUOTES | ENT_XML1, 'UTF-8') ?>" />
                                        </div>
                                        <div>
                                            <h2 class="pm-item-name"><?= htmlspecialchars((string) $ord['first_item_name'], ENT_QUOTES | ENT_XML1, 'UTF-8') ?></h2>
                                            <div class="pm-item-meta">
                                                SIZE: <strong><?= htmlspecialchars((string) $ord['first_item_size'], ENT_QUOTES | ENT_XML1, 'UTF-8') ?></strong>
                                                <?php if ($ord['item_count'] > 1): ?>
                                                    &#8226; +<?= htmlspecialchars((string) ($ord['item_count'] - 1), ENT_QUOTES | ENT_XML1, 'UTF-8') ?> item lainnya
                                                <?php endif; ?>
                                            </div>
                                            <div class="pm-total-price"><?= htmlspecialchars($formatRp((int) $ord['total_price']), ENT_QUOTES | ENT_XML1, 'UTF-8') ?></div>
                                        </div>
                                    </div>

                                    <div class="pm-buyer-col">
                                        <div class="pm-buyer-label">PENERIMA &amp; ALAMAT PENGIRIMAN</div>
                                        <div class="pm-buyer-name">
                                            <strong><?= htmlspecialchars((string) $ord['recipient_name'], ENT_QUOTES | ENT_XML1, 'UTF-8') ?></strong>
                                            (<?= htmlspecialchars((string) $ord['recipient_phone'], ENT_QUOTES | ENT_XML1, 'UTF-8') ?>)
                                        </div>
                                        <p class="pm-buyer-address"><?= htmlspecialchars((string) $ord['shipping_address'], ENT_QUOTES | ENT_XML1, 'UTF-8') ?></p>
                                        <?php if ($ord['notes'] !== ''): ?>
                                            <div class="pm-buyer-note">Catatan: <?= htmlspecialchars((string) $ord['notes'], ENT_QUOTES | ENT_XML1, 'UTF-8') ?></div>
                                        <?php endif; ?>
                                    </div>
                                </div>

                                <div class="pm-card-bottom">
                                    <div class="pm-bottom-info">
                                        <?php if ($ord['status'] === 'awaiting_payment'): ?>
                                            <span class="pm-info-pill pm-pill-warn">Menunggu pembayaran / verifikasi Admin sebelum dikirim</span>
                                        <?php elseif ($ord['status'] === 'processing'): ?>
                                            <span class="pm-info-pill pm-pill-ready">Pembayaran terverifikasi! Segera kemas &amp; input nomor resi.</span>
                                        <?php elseif ($ord['tracking_number'] !== ''): ?>
                                            <span class="pm-info-pill pm-pill-resi">RESI: <strong><?= htmlspecialchars((string) $ord['tracking_number'], ENT_QUOTES | ENT_XML1, 'UTF-8') ?></strong></span>
                                        <?php endif; ?>
                                    </div>

                                    <div class="pm-card-actions">
                                        <?php if ($ord['can_ship'] || $ord['can_edit_resi']): ?>
                                            <button
                                                type="button"
                                                class="pm-btn-primary js-open-ship"
                                                data-order-id="<?= htmlspecialchars((string) $ord['id'], ENT_QUOTES | ENT_XML1, 'UTF-8') ?>"
                                                data-order-code="<?= htmlspecialchars((string) $ord['order_code'], ENT_QUOTES | ENT_XML1, 'UTF-8') ?>"
                                                data-resi="<?= htmlspecialchars((string) $ord['tracking_number'], ENT_QUOTES | ENT_XML1, 'UTF-8') ?>"
                                                data-mode="<?= $ord['can_ship'] ? 'ship' : 'edit' ?>"
                                            >
                                                <span class="material-symbols-outlined">local_shipping</span>
                                                <span><?= $ord['can_ship'] ? 'PROSES &amp; KIRIM' : 'UBAH RESI' ?></span>
                                            </button>
                                        <?php endif; ?>

                                        <?php if ($ord['can_cancel']): ?>
                                            <form method="post" action="<?= url('/pesanan-masuk/batal') ?>" class="pm-inline-form js-confirm-cancel" data-confirm="Batalkan pesanan ini? Barang akan dikembalikan menjadi tersedia di katalog.">
                                                <input type="hidden" name="order_id" value="<?= htmlspecialchars((string) $ord['id'], ENT_QUOTES | ENT_XML1, 'UTF-8') ?>" />
                                                <button type="submit" class="pm-btn-danger">BATALKAN</button>
                                            </form>
                                        <?php endif; ?>
                                    </div>
                                </div>
                            </article>
                        <?php endforeach; ?>
                    </div>
                <?php endif; ?>

            </div>
        </main>
    </div>

    <!-- MODAL INPUT / UPDATE RESI PENGIRIMAN -->
    <div id="pm-ship-modal" class="pm-modal-backdrop" hidden="hidden">
        <div class="pm-modal">
            <div class="pm-modal-head">
                <h2 id="pm-ship-title">PROSES PENGIRIMAN</h2>
                <button type="button" class="pm-modal-close" id="pm-ship-close-btn">X</button>
            </div>
            <form method="post" action="<?= url('/pesanan-masuk/kirim') ?>">
                <div class="pm-modal-body">
                    <input type="hidden" id="pm-ship-order-id" name="order_id" value="" />
                    <div class="pm-modal-order-tag">
                        Nomor Pesanan: <strong id="pm-ship-order-code"></strong>
                    </div>
                    <div class="pm-form-group">
                        <label for="pm-tracking-input">Nomor Resi Ekspedisi *</label>
                        <input
                            id="pm-tracking-input"
                            type="text"
                            name="tracking_number"
                            required="required"
                            maxlength="50"
                            placeholder="Contoh: JNE-882910394812 / SPXID019283"
                        />
                    </div>
                    <p class="pm-modal-hint">
                        Pastikan paket sudah diserahkan ke kurir. Setelah disimpan, status pesanan otomatis berubah menjadi <strong>SEDANG DIKIRIM</strong>.
                    </p>
                </div>
                <div class="pm-modal-foot">
                    <button type="button" class="pm-btn-outline" id="pm-ship-cancel-btn">BATAL</button>
                    <button type="submit" class="pm-btn-primary">SIMPAN &amp; KIRIM</button>
                </div>
            </form>
        </div>
    </div>

    <script src="<?= url('/assets/js/pesanan-masuk.js') ?>"></script>
</body>

</html>
