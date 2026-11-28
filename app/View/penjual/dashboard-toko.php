<?php
echo '<?xml version="1.0" encoding="UTF-8"?>' . "\n";

$user = $model['user'] ?? [];
$store = $model['store'] ?? [];
$saldo = (float) ($model['saldo'] ?? 0);
$itemStats = $model['itemStats'] ?? [
    'ready_count'    => 0,
    'sold_count'     => 0,
    'total_items'    => 0,
    'category_count' => 0,
];
$orderStats = $model['orderStats'] ?? [
    'incoming_count'   => 0,
    'awaiting_count'   => 0,
    'processing_count' => 0,
    'shipped_count'    => 0,
    'completed_count'  => 0,
    'overdue_count'    => 0,
    'today_count'      => 0,
    'total_orders'     => 0,
    'gross_gmv'        => 0,
];
$recentOrders = $model['recentOrders'] ?? [];

$storeName = (string) ($store['name'] ?? 'Toko BaThrift');
$storeSlug = (string) ($store['slug'] ?? '');
$storeIdTag = '#STR-' . str_pad((string) ($store['id'] ?? 0), 4, '0', STR_PAD_LEFT);

$conversionRate = $itemStats['total_items'] > 0
    ? number_format(($itemStats['sold_count'] / $itemStats['total_items']) * 100, 1)
    : '0.0';

$saldoFormatted = function_exists('formatRupiah') ? formatRupiah($saldo) : 'Rp 0';
$gmvFormatted = function_exists('formatRupiah') ? formatRupiah($orderStats['gross_gmv']) : 'Rp 0';

$countNeedResponse = 0;
$countReadyShip = 0;
$countCompleted = 0;
foreach ($recentOrders as $ord) {
    $fg = $ord['filter_group'] ?? '';
    if ($fg === 'need-response') {
        $countNeedResponse++;
    } elseif ($fg === 'ready-ship') {
        $countReadyShip++;
    } elseif ($fg === 'completed') {
        $countCompleted++;
    }
}

$active_seller_menu = 'dashboard';
?>
<!DOCTYPE html>
<html xmlns="http://www.w3.org/1999/xhtml" lang="id" xml:lang="id">

<head>
    <meta charset="UTF-8" />
    <meta name="viewport" content="width=device-width, initial-scale=1.0" />
    <title><?= htmlspecialchars($model['title'] ?? 'Dashboard Toko - BaThrift', ENT_QUOTES | ENT_XML1, 'UTF-8') ?></title>

    <!-- Google Fonts & Material Symbols -->
    <link rel="preconnect" href="https://fonts.googleapis.com" />
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin="crossorigin" />
    <link href="https://fonts.googleapis.com/css2?family=DM+Sans:ital,wght@0,400;0,500;0,700;1,400&amp;family=Space+Grotesk:wght@500;700;800&amp;display=swap" rel="stylesheet" />
    <link href="https://fonts.googleapis.com/css2?family=Material+Symbols+Outlined:wght,FILL@100..700,0..1&amp;display=swap" rel="stylesheet" />

    <!-- Pure Native Stylesheet (Neo-Brutalisme BaThrift) -->
    <link rel="stylesheet" href="<?= url('/assets/css/dashboard-toko.css') ?>" />
</head>

<body>
    <!-- Seller Sidebar (Reusable Component) -->
    <?php require __DIR__ . '/../components/seller-sidebar.php'; ?>

    <div class="seller-shell-main">
        <!-- Seller Topbar (Reusable Component) -->
        <?php require __DIR__ . '/../components/seller-topbar.php'; ?>

        <main class="seller-main-content">
            <div class="seller-container">

                <!-- PAGE HEADER & ACTION BAR -->
                <section class="seller-page-header">
                    <div class="seller-header-left">
                        <div class="seller-header-tags">
                            <span class="seller-tag-primary">#SELLER-PORTAL</span>
                            <span class="seller-tag-dot">&#8226;</span>
                            <span class="seller-tag-store"><?= htmlspecialchars(strtoupper($storeName), ENT_QUOTES | ENT_XML1, 'UTF-8') ?> &#8226; LAPAK ID: <?= htmlspecialchars($storeIdTag, ENT_QUOTES | ENT_XML1, 'UTF-8') ?></span>
                        </div>
                        <h1 class="seller-page-title">DASHBOARD TOKO</h1>
                        <p class="seller-page-desc">
                            Ringkasan performa penjualan lapak, pergerakan pesanan masuk, dan inventaris thrift kurasi milikmu.
                        </p>
                    </div>

                    <div class="seller-header-actions">
                        <a class="btn-seller-secondary" href="<?= url('/toko/' . rawurlencode($storeSlug)) ?>">
                            <span>Lihat Lapak Publik</span>
                            <span class="material-symbols-outlined">open_in_new</span>
                        </a>
                        <a class="btn-seller-primary" href="<?= url('/tambah-produk') ?>">
                            <span class="material-symbols-outlined">add_circle</span>
                            <span>+ Jual Barang Baru</span>
                        </a>
                    </div>
                </section>

                <!-- URGENT NOTIFICATION BANNER (Tampil jika ada pesanan processing > 24 jam) -->
                <?php if ($orderStats['overdue_count'] > 0): ?>
                    <section class="seller-urgent-banner">
                        <div class="seller-urgent-left">
                            <div class="seller-urgent-icon">
                                <span class="material-symbols-outlined">priority_high</span>
                            </div>
                            <div class="seller-urgent-text">
                                <h2 class="seller-urgent-title">
                                    Pengingat Pengiriman: <?= htmlspecialchars((string)$orderStats['overdue_count'], ENT_QUOTES | ENT_XML1, 'UTF-8') ?> Pesanan Melewati Batas 24 Jam!
                                </h2>
                                <p class="seller-urgent-desc">
                                    Segera proses dan input nomor resi pengiriman agar performa lapakmu tetap terjaga.
                                </p>
                            </div>
                        </div>
                        <a class="btn-urgent-action" href="<?= url('/pesanan-masuk') ?>">Proses Sekarang</a>
                    </section>
                <?php endif; ?>

                <!-- 4 STAT CARDS (BENTO NEO-BRUTALIST GRID) -->
                <section class="seller-stats-grid" aria-label="Ringkasan Statistik Toko">
                    <!-- Card 1: Pesanan Masuk -->
                    <article class="stat-card stat-card-yellow">
                        <div class="stat-card-top">
                            <div>
                                <span class="stat-card-kicker">Status Lapak</span>
                                <h2 class="stat-card-heading">Pesanan Masuk</h2>
                            </div>
                            <span class="stat-card-badge">#PERLU-KIRIM</span>
                        </div>
                        <div class="stat-card-body">
                            <div class="stat-card-value">
                                <?= htmlspecialchars((string)$orderStats['incoming_count'], ENT_QUOTES | ENT_XML1, 'UTF-8') ?>
                                <span class="stat-card-unit">Pesanan</span>
                            </div>
                            <div class="stat-card-subbox">
                                <?= htmlspecialchars((string)$orderStats['awaiting_count'], ENT_QUOTES | ENT_XML1, 'UTF-8') ?> Menunggu Bayar &#8226; <?= htmlspecialchars((string)$orderStats['processing_count'], ENT_QUOTES | ENT_XML1, 'UTF-8') ?> Siap Dikirim
                            </div>
                            <div class="stat-card-footer">
                                <span class="stat-footer-bold">
                                    <span class="material-symbols-outlined">trending_up</span>
                                    +<?= htmlspecialchars((string)$orderStats['today_count'], ENT_QUOTES | ENT_XML1, 'UTF-8') ?> Baru Hari Ini
                                </span>
                                <span class="stat-footer-tag">SLA &lt; 24 Jam</span>
                            </div>
                        </div>
                    </article>

                    <!-- Card 2: Barang Tersedia -->
                    <article class="stat-card stat-card-cream">
                        <div class="stat-card-top">
                            <div>
                                <span class="stat-card-kicker">Stok Aktif</span>
                                <h2 class="stat-card-heading">Barang Tersedia</h2>
                            </div>
                            <span class="stat-card-badge stat-badge-mint">READY STOCK</span>
                        </div>
                        <div class="stat-card-body">
                            <div class="stat-card-value">
                                <?= htmlspecialchars((string)$itemStats['ready_count'], ENT_QUOTES | ENT_XML1, 'UTF-8') ?>
                                <span class="stat-card-unit">Item</span>
                            </div>
                            <div class="stat-card-subbox stat-subbox-muted">
                                Dari total <?= htmlspecialchars((string)$itemStats['total_items'], ENT_QUOTES | ENT_XML1, 'UTF-8') ?> item katalog thrift
                            </div>
                            <div class="stat-card-footer">
                                <span class="stat-footer-bold">
                                    <span class="material-symbols-outlined">inventory_2</span>
                                    Etalase Aktif
                                </span>
                                <span class="stat-footer-tag"><?= htmlspecialchars((string)$itemStats['category_count'], ENT_QUOTES | ENT_XML1, 'UTF-8') ?> Kategori</span>
                            </div>
                        </div>
                    </article>

                    <!-- Card 3: Barang Terjual -->
                    <article class="stat-card stat-card-blue">
                        <div class="stat-card-top">
                            <div>
                                <span class="stat-card-kicker">Riwayat Lapak</span>
                                <h2 class="stat-card-heading">Barang Terjual</h2>
                            </div>
                            <span class="stat-card-badge">SOLDOUT ARCHIVE</span>
                        </div>
                        <div class="stat-card-body">
                            <div class="stat-card-value">
                                <?= htmlspecialchars((string)$itemStats['sold_count'], ENT_QUOTES | ENT_XML1, 'UTF-8') ?>
                                <span class="stat-card-unit">Item</span>
                            </div>
                            <div class="stat-card-subbox">
                                Tingkat Konversi Drop: <?= htmlspecialchars($conversionRate, ENT_QUOTES | ENT_XML1, 'UTF-8') ?>%
                            </div>
                            <div class="stat-card-footer">
                                <span class="stat-footer-bold">
                                    <span class="material-symbols-outlined">check_circle</span>
                                    <?= htmlspecialchars((string)$orderStats['completed_count'], ENT_QUOTES | ENT_XML1, 'UTF-8') ?> Order Selesai
                                </span>
                                <span class="stat-footer-tag"><?= htmlspecialchars((string)$orderStats['shipped_count'], ENT_QUOTES | ENT_XML1, 'UTF-8') ?> Dikirim</span>
                            </div>
                        </div>
                    </article>

                    <!-- Card 4: Total Penjualan & Saldo Rekber -->
                    <article class="stat-card stat-card-pink">
                        <div class="stat-card-top">
                            <div>
                                <span class="stat-card-kicker">Gross GMV</span>
                                <h2 class="stat-card-heading">Total Penjualan</h2>
                            </div>
                            <span class="stat-card-badge">ESCROW AMAN</span>
                        </div>
                        <div class="stat-card-body">
                            <div class="stat-card-money"><?= htmlspecialchars($gmvFormatted, ENT_QUOTES | ENT_XML1, 'UTF-8') ?></div>
                            <div class="stat-card-wallet">
                                <span class="stat-wallet-label">Saldo Rekber Siap Tarik:</span>
                                <span class="stat-wallet-amount"><?= htmlspecialchars($saldoFormatted, ENT_QUOTES | ENT_XML1, 'UTF-8') ?></span>
                            </div>
                            <div class="stat-card-footer">
                                <a class="stat-footer-link" href="<?= url('/profil') ?>">
                                    <span>Kelola Saldo</span>
                                    <span class="material-symbols-outlined">arrow_forward</span>
                                </a>
                                <span class="stat-footer-tag">Rekber P2P</span>
                            </div>
                        </div>
                    </article>
                </section>

                <!-- QUICK INSIGHT & METRICS STRIP -->
                <!-- DATA: quickInsights (nego_count, avg_pack_hours, store_views_24h) -->
                <section class="seller-insights-grid" aria-label="Ringkasan Cepat Lapak">
                    <!-- Mini Metric 1: Nego / Pesanan Aktif -->
                    <article class="insight-card">
                        <div class="insight-left">
                            <div class="insight-icon insight-icon-yellow">
                                <span class="material-symbols-outlined">handshake</span>
                            </div>
                            <div>
                                <span class="insight-kicker">Fitur Nego Flea</span>
                                <h2 class="insight-title"><?= htmlspecialchars((string)($model['quickInsights']['nego_count'] ?? 0), ENT_QUOTES | ENT_XML1, 'UTF-8') ?> Tawaran Masuk</h2>
                                <span class="insight-sub"><?= htmlspecialchars((string)($model['quickInsights']['nego_note'] ?? 'Pantau penawaran pembeli di etalase'), ENT_QUOTES | ENT_XML1, 'UTF-8') ?></span>
                            </div>
                        </div>
                        <a class="insight-btn" href="<?= url('/pesanan-masuk') ?>">Tinjau</a>
                    </article>

                    <!-- Mini Metric 2: Kecepatan Pengemasan -->
                    <article class="insight-card">
                        <div class="insight-left">
                            <div class="insight-icon insight-icon-mint">
                                <span class="material-symbols-outlined">timer</span>
                            </div>
                            <div>
                                <span class="insight-kicker">Kecepatan Pengemasan</span>
                                <h2 class="insight-title"><?= htmlspecialchars((string)($model['quickInsights']['avg_pack_hours'] ?? '3.4'), ENT_QUOTES | ENT_XML1, 'UTF-8') ?> Jam Rata-rata</h2>
                                <span class="insight-sub"><?= htmlspecialchars((string)($model['quickInsights']['pack_note'] ?? 'Lebih cepat dari rata-rata seller'), ENT_QUOTES | ENT_XML1, 'UTF-8') ?></span>
                            </div>
                        </div>
                        <span class="insight-badge">SLA &lt; 24J</span>
                    </article>

                    <!-- Mini Metric 3: Pengunjung Lapak -->
                    <article class="insight-card">
                        <div class="insight-left">
                            <div class="insight-icon insight-icon-blue">
                                <span class="material-symbols-outlined">visibility</span>
                            </div>
                            <div>
                                <span class="insight-kicker">Trafik Lapak 24 Jam</span>
                                <h2 class="insight-title"><?= htmlspecialchars((string)($model['quickInsights']['store_views_24h'] ?? $itemStats['ready_count']), ENT_QUOTES | ENT_XML1, 'UTF-8') ?> Etalase Aktif</h2>
                                <span class="insight-sub"><?= htmlspecialchars((string)($model['quickInsights']['traffic_note'] ?? 'Siap dikurasi &amp; dipromosikan'), ENT_QUOTES | ENT_XML1, 'UTF-8') ?></span>
                            </div>
                        </div>
                        <a class="insight-btn" href="<?= url('/barang-saya') ?>">Etalase</a>
                    </article>
                </section>

                <!-- RECENT ORDERS SECTION -->
                <section class="seller-orders-section" aria-label="Pesanan Terbaru">
                    <div class="seller-orders-header">
                        <div class="seller-orders-title-group">
                            <div class="seller-title-bar"></div>
                            <h2 class="seller-section-title">Pesanan Terbaru</h2>
                            <span class="seller-live-badge">LIVE SYNC</span>
                        </div>

                        <div class="seller-filter-pills" id="seller-filter-pills">
                            <button type="button" class="filter-pill filter-pill-active" data-filter="all">Semua (<?= htmlspecialchars((string)count($recentOrders), ENT_QUOTES | ENT_XML1, 'UTF-8') ?>)</button>
                            <button type="button" class="filter-pill" data-filter="need-response">Perlu Respon (<?= htmlspecialchars((string)$countNeedResponse, ENT_QUOTES | ENT_XML1, 'UTF-8') ?>)</button>
                            <button type="button" class="filter-pill" data-filter="ready-ship">Siap Kirim (<?= htmlspecialchars((string)$countReadyShip, ENT_QUOTES | ENT_XML1, 'UTF-8') ?>)</button>
                            <button type="button" class="filter-pill" data-filter="completed">Selesai (<?= htmlspecialchars((string)$countCompleted, ENT_QUOTES | ENT_XML1, 'UTF-8') ?>)</button>
                        </div>
                    </div>

                    <div class="seller-table-card">
                        <table class="seller-orders-table">
                            <thead>
                                <tr>
                                    <th>No. Pesanan &amp; Waktu</th>
                                    <th>Pembeli &amp; Lokasi</th>
                                    <th>Item Thrift Kurasian</th>
                                    <th>Total Pembayaran</th>
                                    <th>Status Order</th>
                                    <th class="col-center">Aksi Cepat</th>
                                </tr>
                            </thead>
                            <tbody id="seller-orders-tbody">
                                <?php if (empty($recentOrders)): ?>
                                    <tr class="seller-empty-row">
                                        <td colspan="6">
                                            <div class="seller-empty-box">
                                                <span class="material-symbols-outlined">inbox</span>
                                                <p>Belum ada pesanan masuk untuk toko Anda.</p>
                                            </div>
                                        </td>
                                    </tr>
                                <?php else: ?>
                                    <?php foreach ($recentOrders as $order): ?>
                                        <tr class="seller-order-row<?= ($order['filter_group'] ?? '') === 'need-response' ? ' seller-row-highlight' : '' ?>"
                                            data-filter-group="<?= htmlspecialchars($order['filter_group'], ENT_QUOTES | ENT_XML1, 'UTF-8') ?>"
                                            data-search="<?= htmlspecialchars(strtolower($order['order_code'] . ' ' . $order['buyer_name'] . ' ' . $order['item_name'] . ' ' . $order['shipping_addr']), ENT_QUOTES | ENT_XML1, 'UTF-8') ?>">
                                            <td>
                                                <div class="order-code-row">
                                                    <span class="order-code-text"><?= htmlspecialchars($order['order_code'], ENT_QUOTES | ENT_XML1, 'UTF-8') ?></span>
                                                    <button type="button" class="btn-copy-order" title="Salin ID" data-copy="<?= htmlspecialchars($order['order_code'], ENT_QUOTES | ENT_XML1, 'UTF-8') ?>">
                                                        <span class="material-symbols-outlined">content_copy</span>
                                                    </button>
                                                </div>
                                                <span class="order-time-text"><?= htmlspecialchars($order['created_at'], ENT_QUOTES | ENT_XML1, 'UTF-8') ?></span>
                                                <span class="order-courier-tag"><?= htmlspecialchars(strtoupper((string)($order['courier'] ?? 'EKSPEDISI')), ENT_QUOTES | ENT_XML1, 'UTF-8') ?></span>
                                            </td>
                                            <td>
                                                <div class="order-buyer-cell">
                                                    <div class="order-buyer-avatar"><?= htmlspecialchars($order['buyer_initials'], ENT_QUOTES | ENT_XML1, 'UTF-8') ?></div>
                                                    <div>
                                                        <span class="order-buyer-name"><?= htmlspecialchars($order['buyer_name'], ENT_QUOTES | ENT_XML1, 'UTF-8') ?></span>
                                                        <span class="order-buyer-addr"><?= htmlspecialchars($order['shipping_addr'], ENT_QUOTES | ENT_XML1, 'UTF-8') ?></span>
                                                        <span class="order-buyer-badge">&#9733; Pembeli Terverifikasi</span>
                                                    </div>
                                                </div>
                                            </td>
                                            <td>
                                                <div class="order-item-cell">
                                                    <div class="order-item-thumb">
                                                        <?php if ($order['item_photo'] !== ''): ?>
                                                            <img src="<?= htmlspecialchars($order['item_photo'], ENT_QUOTES | ENT_XML1, 'UTF-8') ?>" alt="<?= htmlspecialchars($order['item_name'], ENT_QUOTES | ENT_XML1, 'UTF-8') ?>" />
                                                        <?php else: ?>
                                                            <span class="material-symbols-outlined">checkroom</span>
                                                        <?php endif; ?>
                                                    </div>
                                                    <div>
                                                        <span class="order-item-cat"><?= htmlspecialchars($order['category_name'], ENT_QUOTES | ENT_XML1, 'UTF-8') ?></span>
                                                        <span class="order-item-name"><?= htmlspecialchars($order['item_name'], ENT_QUOTES | ENT_XML1, 'UTF-8') ?></span>
                                                        <div class="order-item-meta-row">
                                                            <span class="order-size-badge">SIZE <?= htmlspecialchars($order['item_size'], ENT_QUOTES | ENT_XML1, 'UTF-8') ?></span>
                                                            <span class="order-item-meta">Qty: <?= htmlspecialchars((string)$order['item_count'], ENT_QUOTES | ENT_XML1, 'UTF-8') ?>x</span>
                                                        </div>
                                                    </div>
                                                </div>
                                            </td>
                                            <td>
                                                <span class="order-price-text"><?= htmlspecialchars(formatRupiah($order['total_price']), ENT_QUOTES | ENT_XML1, 'UTF-8') ?></span>
                                                <span class="order-escrow-tag">REKBER BATHRIFT</span>
                                                <span class="order-escrow-note">Dilindungi Escrow</span>
                                            </td>
                                            <td>
                                                <span class="order-status-pill status-tone-<?= htmlspecialchars($order['status_tone'], ENT_QUOTES | ENT_XML1, 'UTF-8') ?>">
                                                    <?= htmlspecialchars($order['status_label'], ENT_QUOTES | ENT_XML1, 'UTF-8') ?>
                                                </span>
                                                <?php if ($order['tracking_no'] !== ''): ?>
                                                    <span class="order-resi-text">Resi: <?= htmlspecialchars($order['tracking_no'], ENT_QUOTES | ENT_XML1, 'UTF-8') ?></span>
                                                <?php endif; ?>
                                            </td>
                                            <td class="col-center">
                                                <a class="btn-order-detail<?= ($order['filter_group'] ?? '') === 'ready-ship' ? ' btn-order-detail-pink' : (($order['filter_group'] ?? '') === 'need-response' ? ' btn-order-detail-yellow' : '') ?>" href="<?= url('/pesanan-masuk/' . (int)$order['id']) ?>">Detail Pesanan</a>
                                            </td>
                                        </tr>
                                    <?php endforeach; ?>
                                <?php endif; ?>
                            </tbody>
                        </table>

                        <div class="seller-table-footer">
                            <div class="seller-table-summary-wrap">
                                <span class="seller-table-summary">
                                    Menampilkan <?= htmlspecialchars((string)count($recentOrders), ENT_QUOTES | ENT_XML1, 'UTF-8') ?> dari total <?= htmlspecialchars((string)$orderStats['total_orders'], ENT_QUOTES | ENT_XML1, 'UTF-8') ?> pesanan toko
                                </span>
                                <span class="seller-table-dot">&#8226;</span>
                                <span class="seller-table-refresh">AUTO-REFRESH SETIAP 60 DETIK</span>
                            </div>
                            <a class="btn-view-all-orders" href="<?= url('/pesanan-masuk') ?>">
                                <span>Lihat Semua Pesanan Masuk</span>
                                <span class="material-symbols-outlined">arrow_forward</span>
                            </a>
                        </div>
                    </div>
                </section>

                <!-- BOTTOM INFO CARDS -->
                <section class="seller-bottom-grid">
                    <div class="seller-info-box seller-info-cream">
                        <div class="seller-info-head">
                            <div>
                                <span class="seller-info-kicker">Identitas Lapak</span>
                                <h3 class="seller-info-title"><?= htmlspecialchars($storeName, ENT_QUOTES | ENT_XML1, 'UTF-8') ?></h3>
                            </div>
                            <span class="seller-info-icon seller-icon-yellow">
                                <span class="material-symbols-outlined">storefront</span>
                            </span>
                        </div>
                        <p class="seller-info-desc">
                            <?= htmlspecialchars((string)($store['description'] ?: 'Kelola etalase produk thrift Anda secara transparan dengan deskripsi kondisi barang yang jujur.'), ENT_QUOTES | ENT_XML1, 'UTF-8') ?>
                        </p>
                        <div class="seller-info-tags">
                            <span class="seller-mini-tag">Status: <?= htmlspecialchars(strtoupper((string)($store['status'] ?? 'active')), ENT_QUOTES | ENT_XML1, 'UTF-8') ?></span>
                            <span class="seller-mini-tag">Slug: /toko/<?= htmlspecialchars($storeSlug, ENT_QUOTES | ENT_XML1, 'UTF-8') ?></span>
                        </div>
                    </div>

                    <div class="seller-info-box seller-info-yellow">
                        <div class="seller-info-head">
                            <div>
                                <span class="seller-info-kicker">Aturan Pasar BaThrift</span>
                                <h3 class="seller-info-title">Sistem Rekber Aman &amp; Transparan</h3>
                            </div>
                            <span class="seller-info-icon seller-icon-dark">
                                <span class="material-symbols-outlined">lock</span>
                            </span>
                        </div>
                        <p class="seller-info-desc">
                            Semua transaksi terlindungi rekening bersama BaThrift. Dana penjualan otomatis masuk ke Saldo Rekber toko setelah pesanan selesai diverifikasi.
                        </p>
                        <div class="seller-info-footer">
                            <span class="seller-mini-bold">KEAMANAN ESCROW AKTIF</span>
                            <a class="seller-info-link" href="<?= url('/barang-saya') ?>">Kelola Barang Saya &#8594;</a>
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
                    <span>Escrow Rekber: Aktif</span>
                </span>
            </div>
        </footer>
    </div>

    <script src="<?= url('/assets/js/dashboard-toko.js') ?>"></script>
</body>

</html>
