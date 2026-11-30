<?php
echo '<?xml version="1.0" encoding="UTF-8"?>' . "\n";

$page_title = (string) ($model['title'] ?? 'Riwayat Pesanan Saya - BaThrift');
$active_nav = 'pesanan';
$cart_count = (int) ($model['cart_count'] ?? 0);

$orders = $model['orders'] ?? [];
$counts = $model['counts'] ?? [
    'all' => 0, 'awaiting_payment' => 0, 'processing' => 0,
    'shipped' => 0, 'delivered' => 0, 'completed' => 0, 'cancelled' => 0,
];
$statusFilter = (string) ($model['statusFilter'] ?? 'all');
$search = (string) ($model['search'] ?? '');
$adminAccounts = $model['adminAccounts'] ?? [];
$flashSuccess = (string) ($model['flashSuccess'] ?? '');
$flashError = (string) ($model['flashError'] ?? '');

$formatRp = static function (int $amount): string {
    return 'Rp ' . number_format($amount, 0, ',', '.');
};

$tabs = [
    ['key' => 'all', 'label' => 'Semua', 'count' => (int) ($counts['all'] ?? 0)],
    ['key' => 'awaiting_payment', 'label' => 'Menunggu Bayar', 'count' => (int) ($counts['awaiting_payment'] ?? 0)],
    ['key' => 'processing', 'label' => 'Diproses Seller', 'count' => (int) ($counts['processing'] ?? 0)],
    ['key' => 'shipped', 'label' => 'Sedang Dikirim', 'count' => (int) ($counts['shipped'] ?? 0)],
    ['key' => 'delivered', 'label' => 'Diterima', 'count' => (int) ($counts['delivered'] ?? 0)],
    ['key' => 'completed', 'label' => 'Selesai', 'count' => (int) ($counts['completed'] ?? 0)],
    ['key' => 'cancelled', 'label' => 'Dibatalkan', 'count' => (int) ($counts['cancelled'] ?? 0)],
];
?>
<!DOCTYPE html>
<html xmlns="http://www.w3.org/1999/xhtml" lang="id" xml:lang="id">

<head>
    <meta charset="UTF-8" />
    <meta name="viewport" content="width=device-width, initial-scale=1.0" />
    <title><?= htmlspecialchars($page_title, ENT_QUOTES | ENT_XML1, 'UTF-8') ?></title>

    <!-- Google Fonts & Material Symbols -->
    <link rel="preconnect" href="https://fonts.googleapis.com" />
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin="crossorigin" />
    <link href="https://fonts.googleapis.com/css2?family=DM+Sans:ital,wght@0,400;0,500;0,700;1,400&amp;family=Space+Grotesk:wght@500;700;800&amp;display=swap" rel="stylesheet" />
    <link href="https://fonts.googleapis.com/css2?family=Material+Symbols+Outlined:wght,FILL@100..700,0..1&amp;display=swap" rel="stylesheet" />

    <!-- Pure Native Stylesheets (Neo-Brutalisme BaThrift) -->
    <link rel="stylesheet" href="<?= url('/assets/css/katalog.css') ?>" />
    <link rel="stylesheet" href="<?= url('/assets/css/riwayat-pembelian.css') ?>" />
</head>

<body>
    <!-- Komponen Header BaThrift -->
    <?php require __DIR__ . '/../components/header.php'; ?>

    <div id="rp-copy-toast" class="rp-toast" hidden="hidden">
        <span class="material-symbols-outlined">check_circle</span>
        <span>Nomor Pesanan Berhasil Disalin!</span>
    </div>

    <main class="rp-main">
        <div class="rp-wrapper">

            <!-- BREADCRUMB -->
            <nav class="rp-breadcrumb" aria-label="Breadcrumb">
                <a href="<?= url('/') ?>">Beranda</a>
                <span>/</span>
                <a href="<?= url('/profil') ?>">Profil</a>
                <span>/</span>
                <span class="rp-breadcrumb-current">Riwayat Pesanan</span>
            </nav>

            <!-- HEADER BANNER -->
            <div class="rp-header-bar">
                <div class="rp-header-left">
                    <div class="rp-live-tag">
                        <span class="rp-live-dot"></span>
                        <span>#ORDER-HISTORY-P2P &#8226; REKBER TRACKER</span>
                    </div>
                    <h1 class="rp-title">RIWAYAT PESANAN SAYA</h1>
                    <p class="rp-subtitle">
                        Pantau status pesanan, unggah bukti transfer ke rekening Admin BaThrift, lacak resi kurir, dan konfirmasi penerimaan paket.
                    </p>
                </div>
                <div class="rp-total-box">
                    <span>TOTAL PESANAN:</span>
                    <strong><?= htmlspecialchars((string) count($orders), ENT_QUOTES | ENT_XML1, 'UTF-8') ?></strong>
                </div>
            </div>

            <?php if ($flashSuccess !== ''): ?>
                <div class="rp-alert rp-alert-success" role="status">
                    <span class="material-symbols-outlined">check_circle</span>
                    <span><?= htmlspecialchars($flashSuccess, ENT_QUOTES | ENT_XML1, 'UTF-8') ?></span>
                </div>
            <?php endif; ?>

            <?php if ($flashError !== ''): ?>
                <div class="rp-alert rp-alert-error" role="alert">
                    <span class="material-symbols-outlined">error</span>
                    <span><?= htmlspecialchars($flashError, ENT_QUOTES | ENT_XML1, 'UTF-8') ?></span>
                </div>
            <?php endif; ?>

            <!-- SEARCH & FILTER TABS -->
            <section class="rp-filter-section" aria-label="Cari dan Filter Pesanan">
                <form class="rp-search-form" method="get" action="<?= url('/pesanan') ?>">
                    <input type="hidden" name="status" value="<?= htmlspecialchars($statusFilter, ENT_QUOTES | ENT_XML1, 'UTF-8') ?>" />
                    <div class="rp-search-box">
                        <span class="material-symbols-outlined">search</span>
                        <input
                            type="text"
                            name="q"
                            value="<?= htmlspecialchars($search, ENT_QUOTES | ENT_XML1, 'UTF-8') ?>"
                            placeholder="Cari nomor pesanan (BT-...), nama toko, atau nama barang..."
                        />
                        <button type="submit" class="rp-btn-search">CARI</button>
                    </div>
                </form>

                <div class="rp-tabs-row">
                    <?php foreach ($tabs as $tab):
                        $isActive = $statusFilter === $tab['key'];
                        $tabUrl = url('/pesanan') . '?status=' . urlencode($tab['key']) . ($search !== '' ? '&amp;q=' . urlencode($search) : '');
                    ?>
                        <a class="rp-tab-chip <?= $isActive ? 'rp-tab-active' : '' ?>" href="<?= $tabUrl ?>">
                            <span><?= htmlspecialchars($tab['label'], ENT_QUOTES | ENT_XML1, 'UTF-8') ?></span>
                            <span class="rp-tab-count"><?= htmlspecialchars((string) $tab['count'], ENT_QUOTES | ENT_XML1, 'UTF-8') ?></span>
                        </a>
                    <?php endforeach; ?>
                </div>
            </section>

            <!-- ORDERS LIST -->
            <?php if (empty($orders)): ?>
                <section class="rp-empty-card" aria-label="Belum Ada Pesanan">
                    <span class="material-symbols-outlined rp-empty-icon">receipt_long</span>
                    <h2>BELUM ADA PESANAN</h2>
                    <p>Belum ada transaksi pada filter ini. Yuk mulai hunting pakaian thrift pilihanmu!</p>
                    <a class="rp-btn-primary" href="<?= url('/') ?>">
                        <span>JELAJAHI KATALOG</span>
                        <span class="material-symbols-outlined">arrow_forward</span>
                    </a>
                </section>
            <?php else: ?>
                <div class="rp-orders-list">
                    <?php foreach ($orders as $ord): ?>
                        <article class="rp-order-card">
                            <!-- Card Top Bar -->
                            <div class="rp-card-top">
                                <div class="rp-card-top-left">
                                    <span class="rp-label-muted">NO. PESANAN:</span>
                                    <strong class="rp-order-code"><?= htmlspecialchars((string) $ord['order_code'], ENT_QUOTES | ENT_XML1, 'UTF-8') ?></strong>
                                    <button type="button" class="rp-copy-btn" data-copy="<?= htmlspecialchars((string) $ord['order_code'], ENT_QUOTES | ENT_XML1, 'UTF-8') ?>" title="Salin No. Pesanan">
                                        <span class="material-symbols-outlined">content_copy</span>
                                    </button>
                                    <span class="rp-sep">&#8226;</span>
                                    <span class="rp-date-text"><?= htmlspecialchars((string) $ord['created_at_fmt'], ENT_QUOTES | ENT_XML1, 'UTF-8') ?></span>
                                </div>
                                <div class="rp-status-badge <?= htmlspecialchars((string) $ord['status_class'], ENT_QUOTES | ENT_XML1, 'UTF-8') ?>">
                                    <span class="material-symbols-outlined"><?= htmlspecialchars((string) $ord['status_icon'], ENT_QUOTES | ENT_XML1, 'UTF-8') ?></span>
                                    <span><?= htmlspecialchars((string) $ord['status_label'], ENT_QUOTES | ENT_XML1, 'UTF-8') ?></span>
                                </div>
                            </div>

                            <!-- Store & Payment Meta Bar -->
                            <div class="rp-store-bar">
                                <div class="rp-store-left">
                                    <span class="material-symbols-outlined">storefront</span>
                                    <strong><?= htmlspecialchars(strtoupper((string) $ord['store_name']), ENT_QUOTES | ENT_XML1, 'UTF-8') ?></strong>
                                    <span class="rp-pay-pill <?= htmlspecialchars((string) $ord['payment_class'], ENT_QUOTES | ENT_XML1, 'UTF-8') ?>">
                                        <?= htmlspecialchars((string) $ord['payment_label'], ENT_QUOTES | ENT_XML1, 'UTF-8') ?>
                                    </span>
                                </div>
                                <div class="rp-store-right">
                                    <?php if ($ord['status'] === 'awaiting_payment'): ?>
                                        <span class="rp-deadline-pill">BATAS BAYAR: <?= htmlspecialchars((string) $ord['payment_deadline'], ENT_QUOTES | ENT_XML1, 'UTF-8') ?></span>
                                    <?php elseif ($ord['tracking_number'] !== ''): ?>
                                        <span class="rp-resi-pill">RESI: <?= htmlspecialchars((string) $ord['tracking_number'], ENT_QUOTES | ENT_XML1, 'UTF-8') ?></span>
                                    <?php endif; ?>
                                </div>
                            </div>

                            <?php if ($ord['payment_status'] === 'rejected' && $ord['payment_admin_note'] !== ''): ?>
                                <div class="rp-reject-note">
                                    <strong>Catatan Penolakan Admin:</strong> <?= htmlspecialchars((string) $ord['payment_admin_note'], ENT_QUOTES | ENT_XML1, 'UTF-8') ?>
                                </div>
                            <?php endif; ?>

                            <!-- Item Body -->
                            <div class="rp-card-body">
                                <div class="rp-item-preview">
                                    <div class="rp-item-thumb">
                                        <img src="<?= htmlspecialchars((string) $ord['first_item_photo'], ENT_QUOTES | ENT_XML1, 'UTF-8') ?>" alt="<?= htmlspecialchars((string) $ord['first_item_name'], ENT_QUOTES | ENT_XML1, 'UTF-8') ?>" />
                                        <span class="rp-qty-badge">1x</span>
                                    </div>
                                    <div>
                                        <h2 class="rp-item-name"><?= htmlspecialchars((string) $ord['first_item_name'], ENT_QUOTES | ENT_XML1, 'UTF-8') ?></h2>
                                        <div class="rp-item-meta">SIZE: <strong><?= htmlspecialchars((string) $ord['first_item_size'], ENT_QUOTES | ENT_XML1, 'UTF-8') ?></strong></div>
                                        <div class="rp-item-price"><?= htmlspecialchars($formatRp((int) $ord['first_item_price']), ENT_QUOTES | ENT_XML1, 'UTF-8') ?></div>
                                    </div>
                                </div>

                                <?php if ($ord['item_count'] > 1): ?>
                                    <div class="rp-more-items">
                                        +<?= htmlspecialchars((string) ($ord['item_count'] - 1), ENT_QUOTES | ENT_XML1, 'UTF-8') ?> BARANG LAINNYA
                                    </div>
                                <?php endif; ?>
                            </div>

                            <!-- Card Bottom Bar -->
                            <div class="rp-card-bottom">
                                <div>
                                    <span class="rp-label-muted">TOTAL TAGIHAN REKBER (<?= htmlspecialchars((string) $ord['item_count'], ENT_QUOTES | ENT_XML1, 'UTF-8') ?> ITEM):</span>
                                    <div class="rp-total-price"><?= htmlspecialchars($formatRp((int) $ord['total_price']), ENT_QUOTES | ENT_XML1, 'UTF-8') ?></div>
                                </div>

                                <div class="rp-card-actions">
                                    <?php if ($ord['can_upload_proof']): ?>
                                        <button
                                            type="button"
                                            class="rp-btn-primary js-open-upload"
                                            data-order-id="<?= htmlspecialchars((string) $ord['id'], ENT_QUOTES | ENT_XML1, 'UTF-8') ?>"
                                            data-order-code="<?= htmlspecialchars((string) $ord['order_code'], ENT_QUOTES | ENT_XML1, 'UTF-8') ?>"
                                            data-total-raw="<?= htmlspecialchars((string) $ord['total_price'], ENT_QUOTES | ENT_XML1, 'UTF-8') ?>"
                                            data-total-fmt="<?= htmlspecialchars($formatRp((int) $ord['total_price']), ENT_QUOTES | ENT_XML1, 'UTF-8') ?>"
                                        >
                                            <span class="material-symbols-outlined">upload_file</span>
                                            <span>UPLOAD BUKTI BAYAR</span>
                                        </button>
                                    <?php endif; ?>

                                    <?php if ($ord['status'] === 'shipped'): ?>
                                        <form method="post" action="<?= url('/pesanan/terima') ?>" class="rp-inline-form">
                                            <input type="hidden" name="order_id" value="<?= htmlspecialchars((string) $ord['id'], ENT_QUOTES | ENT_XML1, 'UTF-8') ?>" />
                                            <button type="submit" class="rp-btn-primary">
                                                <span class="material-symbols-outlined">verified</span>
                                                <span>TERIMA BARANG</span>
                                            </button>
                                        </form>
                                    <?php endif; ?>

                                    <?php if ($ord['status'] === 'delivered'): ?>
                                        <form method="post" action="<?= url('/pesanan/selesai') ?>" class="rp-inline-form">
                                            <input type="hidden" name="order_id" value="<?= htmlspecialchars((string) $ord['id'], ENT_QUOTES | ENT_XML1, 'UTF-8') ?>" />
                                            <button type="submit" class="rp-btn-primary">
                                                <span class="material-symbols-outlined">check_circle</span>
                                                <span>SELESAIKAN PESANAN</span>
                                            </button>
                                        </form>
                                    <?php endif; ?>

                                    <?php if ($ord['status'] === 'awaiting_payment' && $ord['payment_status'] !== 'verified'): ?>
                                        <form method="post" action="<?= url('/pesanan/batal') ?>" class="rp-inline-form">
                                            <input type="hidden" name="order_id" value="<?= htmlspecialchars((string) $ord['id'], ENT_QUOTES | ENT_XML1, 'UTF-8') ?>" />
                                            <button type="submit" class="rp-btn-danger">BATALKAN</button>
                                        </form>
                                    <?php endif; ?>

                                    <a class="rp-btn-outline" href="<?= url('/pesanan/detail?id=' . (int) $ord['id']) ?>">
                                        LIHAT DETAIL
                                    </a>
                                </div>
                            </div>
                        </article>
                    <?php endforeach; ?>
                </div>
            <?php endif; ?>

        </div>
    </main>

    <!-- MODAL UPLOAD BUKTI PEMBAYARAN -->
    <div id="rp-upload-modal" class="rp-modal-backdrop" hidden="hidden">
        <div class="rp-modal">
            <div class="rp-modal-head">
                <h2>UPLOAD BUKTI TRANSFER <span id="up-order-code"></span></h2>
                <button type="button" class="rp-modal-close" id="up-close-btn">X</button>
            </div>
            <form method="post" action="<?= url('/pesanan/upload-bukti') ?>" enctype="multipart/form-data">
                <div class="rp-modal-body">
                    <input type="hidden" id="up-order-id" name="order_id" value="" />
                    <input type="hidden" name="redirect_to" value="list" />

                    <div class="rp-modal-bank-info">
                        <strong>Rekening Tujuan Admin BaThrift:</strong>
                        <ul>
                            <?php foreach ($adminAccounts as $acc): ?>
                                <li>
                                    <strong><?= htmlspecialchars((string) ($acc['bank_name'] ?? ''), ENT_QUOTES | ENT_XML1, 'UTF-8') ?></strong>:
                                    <?= htmlspecialchars((string) ($acc['account_number'] ?? ''), ENT_QUOTES | ENT_XML1, 'UTF-8') ?>
                                    (a.n. <?= htmlspecialchars((string) ($acc['account_holder'] ?? ''), ENT_QUOTES | ENT_XML1, 'UTF-8') ?>)
                                </li>
                            <?php endforeach; ?>
                        </ul>
                        <div>Total yang harus ditransfer: <strong id="up-total-fmt"></strong></div>
                    </div>

                    <div class="rp-form-group">
                        <label for="up-sender-bank">Bank Pengirim *</label>
                        <input id="up-sender-bank" type="text" name="sender_bank" required="required" placeholder="Contoh: BCA / Mandiri / BRI / DANA" />
                    </div>

                    <div class="rp-form-group">
                        <label for="up-sender-name">Nama Pemilik Rekening Pengirim *</label>
                        <input id="up-sender-name" type="text" name="sender_account_name" required="required" placeholder="Nama sesuai rekening pengirim" />
                    </div>

                    <div class="rp-form-group">
                        <label for="up-amount">Nominal Transfer (Rp) *</label>
                        <input id="up-amount" type="number" name="amount" required="required" min="1" step="1" />
                    </div>

                    <div class="rp-form-group">
                        <label for="up-transferred-at">Waktu Transfer</label>
                        <input id="up-transferred-at" type="datetime-local" name="transferred_at" />
                    </div>

                    <div class="rp-form-group">
                        <label for="up-proof-photo">Foto / Screenshot Bukti Transfer (JPG/PNG/WEBP, Maks 5MB) *</label>
                        <input id="up-proof-photo" type="file" name="proof_photo" accept="image/jpeg,image/png,image/webp" required="required" />
                    </div>
                </div>
                <div class="rp-modal-foot">
                    <button type="button" class="rp-btn-outline" id="up-cancel-btn">BATAL</button>
                    <button type="submit" class="rp-btn-primary">KIRIM BUKTI BAYAR</button>
                </div>
            </form>
        </div>
    </div>

    <!-- Komponen Footer BaThrift -->
    <?php require_once __DIR__ . '/../components/footer.php'; ?>

    <script src="<?= url('/assets/js/riwayat-pembelian.js') ?>"></script>
</body>

</html>
