<?php
echo '<?xml version="1.0" encoding="UTF-8"?>' . "\n";

$user = $model['user'] ?? [];
$store = $model['store'] ?? [];
$orderStats = $model['orderStats'] ?? ['incoming_count' => 0];
$buyerStats = $model['buyerStats'] ?? [
    'total_buyers'  => 0,
    'repeat_buyers' => 0,
    'active_buyers' => 0,
    'total_revenue' => 0,
];
$buyers = $model['buyers'] ?? [];
$search = (string) ($model['search'] ?? '');
$segment = (string) ($model['segment'] ?? 'all');

$storeName = (string) ($store['name'] ?? 'Toko BaThrift');
$storeIdTag = '#STR-' . str_pad((string) ($store['id'] ?? 0), 4, '0', STR_PAD_LEFT);

$formatRp = static function (int $amount): string {
    return 'Rp ' . number_format($amount, 0, ',', '.');
};

$segments = [
    ['key' => 'all', 'label' => 'Semua Pelanggan', 'count' => (int) ($buyerStats['total_buyers'] ?? 0)],
    ['key' => 'repeat', 'label' => 'Repeat Buyer (2+)', 'count' => (int) ($buyerStats['repeat_buyers'] ?? 0)],
    ['key' => 'active', 'label' => 'Pesanan Aktif', 'count' => (int) ($buyerStats['active_buyers'] ?? 0)],
];

$active_seller_menu = 'daftar-pembeli';
?>
<!DOCTYPE html>
<html xmlns="http://www.w3.org/1999/xhtml" lang="id" xml:lang="id">

<head>
    <meta charset="UTF-8" />
    <meta name="viewport" content="width=device-width, initial-scale=1.0" />
    <title><?= htmlspecialchars((string) ($model['title'] ?? 'Daftar Pembeli - BaThrift'), ENT_QUOTES | ENT_XML1, 'UTF-8') ?></title>

    <!-- Google Fonts & Material Symbols -->
    <link rel="preconnect" href="https://fonts.googleapis.com" />
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin="crossorigin" />
    <link href="https://fonts.googleapis.com/css2?family=DM+Sans:ital,wght@0,400;0,500;0,700;1,400&amp;family=Space+Grotesk:wght@500;700;800&amp;display=swap" rel="stylesheet" />
    <link href="https://fonts.googleapis.com/css2?family=Material+Symbols+Outlined:wght,FILL@100..700,0..1&amp;display=swap" rel="stylesheet" />

    <!-- Pure Native Stylesheets (Neo-Brutalisme BaThrift) -->
    <link rel="stylesheet" href="<?= url('/assets/css/dashboard-toko.css') ?>" />
    <link rel="stylesheet" href="<?= url('/assets/css/daftar-pembeli.css') ?>" />
</head>

<body>
    <!-- Seller Sidebar (Reusable Component) -->
    <?php require __DIR__ . '/../components/seller-sidebar.php'; ?>

    <div class="seller-shell-main">
        <!-- Seller Topbar (Reusable Component) -->
        <?php require __DIR__ . '/../components/seller-topbar.php'; ?>

        <div id="dpb-copy-toast" class="dpb-toast" hidden="hidden">
            <span class="material-symbols-outlined">check_circle</span>
            <span id="dpb-toast-text">Kontak disalin!</span>
        </div>

        <main class="seller-main-content">
            <div class="seller-container">

                <!-- PAGE HEADER -->
                <section class="seller-page-header">
                    <div class="seller-header-left">
                        <div class="seller-header-tags">
                            <span class="seller-tag-primary">#DAFTAR-PEMBELI</span>
                            <span class="seller-tag-dot">&#8226;</span>
                            <span class="seller-tag-store"><?= htmlspecialchars(strtoupper($storeName), ENT_QUOTES | ENT_XML1, 'UTF-8') ?> &#8226; LAPAK ID: <?= htmlspecialchars($storeIdTag, ENT_QUOTES | ENT_XML1, 'UTF-8') ?></span>
                        </div>
                        <h1 class="seller-page-title">DAFTAR PEMBELI</h1>
                        <p class="seller-page-desc">
                            Pantau riwayat pelanggan toko, identifikasi pembeli setia (repeat buyer), dan cek total transaksi dari setiap pembeli.
                        </p>
                    </div>

                    <div class="seller-header-actions">
                        <a class="btn-seller-secondary" href="<?= url('/pesanan-masuk') ?>">
                            <span class="material-symbols-outlined">local_shipping</span>
                            <span>Pesanan Masuk</span>
                        </a>
                    </div>
                </section>

                <!-- METRIC SUMMARY CARDS -->
                <section class="dpb-stats-grid" aria-label="Ringkasan Pelanggan Toko">
                    <div class="dpb-stat-card dpb-stat-yellow">
                        <div class="dpb-stat-label">TOTAL PELANGGAN UNIK</div>
                        <div class="dpb-stat-val"><?= htmlspecialchars((string) ($buyerStats['total_buyers'] ?? 0), ENT_QUOTES | ENT_XML1, 'UTF-8') ?></div>
                    </div>
                    <div class="dpb-stat-card dpb-stat-pink">
                        <div class="dpb-stat-label">REPEAT BUYER (2+ ORDER)</div>
                        <div class="dpb-stat-val"><?= htmlspecialchars((string) ($buyerStats['repeat_buyers'] ?? 0), ENT_QUOTES | ENT_XML1, 'UTF-8') ?></div>
                    </div>
                    <div class="dpb-stat-card dpb-stat-blue">
                        <div class="dpb-stat-label">SEDANG ADA ORDER AKTIF</div>
                        <div class="dpb-stat-val"><?= htmlspecialchars((string) ($buyerStats['active_buyers'] ?? 0), ENT_QUOTES | ENT_XML1, 'UTF-8') ?></div>
                    </div>
                    <div class="dpb-stat-card dpb-stat-mint">
                        <div class="dpb-stat-label">TOTAL BELANJA PELANGGAN</div>
                        <div class="dpb-stat-val dpb-stat-money"><?= htmlspecialchars($formatRp((int) ($buyerStats['total_revenue'] ?? 0)), ENT_QUOTES | ENT_XML1, 'UTF-8') ?></div>
                    </div>
                </section>

                <!-- FILTER & SEARCH -->
                <section class="dpb-filter-box" aria-label="Filter dan Cari Pembeli">
                    <form class="dpb-search-form" method="get" action="<?= url('/daftar-pembeli') ?>">
                        <input type="hidden" name="segment" value="<?= htmlspecialchars($segment, ENT_QUOTES | ENT_XML1, 'UTF-8') ?>" />
                        <div class="dpb-search-row">
                            <div class="dpb-search-input-wrap">
                                <span class="material-symbols-outlined">search</span>
                                <input
                                    type="text"
                                    name="q"
                                    value="<?= htmlspecialchars($search, ENT_QUOTES | ENT_XML1, 'UTF-8') ?>"
                                    placeholder="Cari nama pembeli, @username, email, atau nomor HP..."
                                />
                            </div>
                            <button type="submit" class="dpb-btn-primary">CARI</button>
                        </div>
                    </form>

                    <div class="dpb-tabs-row">
                        <?php foreach ($segments as $seg):
                            $isActive = $segment === $seg['key'];
                            $segUrl = url('/daftar-pembeli') . '?segment=' . urlencode($seg['key']) . ($search !== '' ? '&amp;q=' . urlencode($search) : '');
                        ?>
                            <a class="dpb-tab-chip <?= $isActive ? 'dpb-tab-active' : '' ?>" href="<?= $segUrl ?>">
                                <span><?= htmlspecialchars($seg['label'], ENT_QUOTES | ENT_XML1, 'UTF-8') ?></span>
                                <span class="dpb-tab-count"><?= htmlspecialchars((string) $seg['count'], ENT_QUOTES | ENT_XML1, 'UTF-8') ?></span>
                            </a>
                        <?php endforeach; ?>
                    </div>
                </section>

                <!-- BUYERS TABLE -->
                <?php if (empty($buyers)): ?>
                    <section class="dpb-empty-card" aria-label="Belum Ada Pembeli">
                        <span class="material-symbols-outlined dpb-empty-icon">group_off</span>
                        <h2>BELUM ADA DATA PEMBELI</h2>
                        <p>Belum ada pelanggan yang cocok dengan filter atau pencarian saat ini.</p>
                    </section>
                <?php else: ?>
                    <section class="dpb-table-card" aria-label="Tabel Daftar Pembeli">
                        <div class="dpb-table-scroll">
                            <table class="dpb-table">
                                <thead>
                                    <tr>
                                        <th>PELANGGAN</th>
                                        <th>KONTAK &amp; LOKASI</th>
                                        <th>STATISTIK ORDER</th>
                                        <th>PESANAN TERAKHIR</th>
                                        <th>TOTAL BELANJA</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php foreach ($buyers as $b): ?>
                                        <tr>
                                            <td>
                                                <div class="dpb-user-cell">
                                                    <div class="dpb-avatar"><?= htmlspecialchars((string) $b['initials'], ENT_QUOTES | ENT_XML1, 'UTF-8') ?></div>
                                                    <div>
                                                        <div class="dpb-user-name"><?= htmlspecialchars((string) $b['name'], ENT_QUOTES | ENT_XML1, 'UTF-8') ?></div>
                                                        <div class="dpb-user-handle">
                                                            <?= $b['username'] !== '' ? '@' . htmlspecialchars((string) $b['username'], ENT_QUOTES | ENT_XML1, 'UTF-8') : htmlspecialchars((string) $b['email'], ENT_QUOTES | ENT_XML1, 'UTF-8') ?>
                                                        </div>
                                                        <div class="dpb-badges-row">
                                                            <?php if ($b['is_repeat']): ?>
                                                                <span class="dpb-badge dpb-badge-pink">REPEAT BUYER</span>
                                                            <?php endif; ?>
                                                            <?php if ($b['has_active']): ?>
                                                                <span class="dpb-badge dpb-badge-blue"><?= htmlspecialchars((string) $b['active_orders'], ENT_QUOTES | ENT_XML1, 'UTF-8') ?> AKTIF</span>
                                                            <?php endif; ?>
                                                        </div>
                                                    </div>
                                                </div>
                                            </td>
                                            <td>
                                                <div class="dpb-contact-row">
                                                    <span><?= htmlspecialchars((string) $b['phone'], ENT_QUOTES | ENT_XML1, 'UTF-8') ?></span>
                                                    <?php if ($b['phone'] !== '-' && $b['phone'] !== ''): ?>
                                                        <button
                                                            type="button"
                                                            class="dpb-copy-btn js-copy-contact"
                                                            data-copy="<?= htmlspecialchars((string) $b['phone'], ENT_QUOTES | ENT_XML1, 'UTF-8') ?>"
                                                            title="Salin Nomor HP"
                                                        >
                                                            <span class="material-symbols-outlined">content_copy</span>
                                                        </button>
                                                    <?php endif; ?>
                                                </div>
                                                <div class="dpb-sub-text"><?= htmlspecialchars((string) $b['email'], ENT_QUOTES | ENT_XML1, 'UTF-8') ?></div>
                                                <div class="dpb-loc-pill"><?= htmlspecialchars((string) $b['location'], ENT_QUOTES | ENT_XML1, 'UTF-8') ?></div>
                                            </td>
                                            <td>
                                                <div class="dpb-order-stat-main">
                                                    <strong><?= htmlspecialchars((string) $b['total_orders'], ENT_QUOTES | ENT_XML1, 'UTF-8') ?>x</strong> Order
                                                </div>
                                                <div class="dpb-sub-text">
                                                    <?= htmlspecialchars((string) $b['completed_orders'], ENT_QUOTES | ENT_XML1, 'UTF-8') ?> selesai
                                                </div>
                                            </td>
                                            <td>
                                                <a class="dpb-order-link" href="<?= url('/pesanan-masuk?q=' . urlencode((string) $b['last_order_code'])) ?>">
                                                    <?= htmlspecialchars((string) $b['last_order_code'], ENT_QUOTES | ENT_XML1, 'UTF-8') ?>
                                                </a>
                                                <div class="dpb-last-item"><?= htmlspecialchars((string) $b['last_item_name'], ENT_QUOTES | ENT_XML1, 'UTF-8') ?></div>
                                                <div class="dpb-sub-text"><?= htmlspecialchars((string) $b['last_order_fmt'], ENT_QUOTES | ENT_XML1, 'UTF-8') ?></div>
                                            </td>
                                            <td class="dpb-spent-cell">
                                                <?= htmlspecialchars($formatRp((int) $b['total_spent']), ENT_QUOTES | ENT_XML1, 'UTF-8') ?>
                                            </td>
                                        </tr>
                                    <?php endforeach; ?>
                                </tbody>
                            </table>
                        </div>
                    </section>
                <?php endif; ?>

            </div>
        </main>
    </div>

    <script src="<?= url('/assets/js/daftar-pembeli.js') ?>"></script>
</body>

</html>
