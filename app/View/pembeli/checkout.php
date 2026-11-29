<?php
echo '<?xml version="1.0" encoding="UTF-8"?>' . "\n";

$page_title = (string) ($model['title'] ?? 'Checkout Pesanan - BaThrift');
$active_nav = '';
$cart_count = (int) ($model['cart_count'] ?? 0);
$mode = (string) ($model['mode'] ?? 'form');

$addresses = $model['addresses'] ?? [];
$stores = $model['stores'] ?? [];
$totalItems = (int) ($model['totalItems'] ?? 0);
$grandTotal = (int) ($model['grandTotal'] ?? 0);
$adminAccounts = $model['adminAccounts'] ?? [];
$deadlineHours = (int) ($model['deadlineHours'] ?? 24);
$createdOrders = $model['createdOrders'] ?? [];

$flashSuccess = (string) ($model['flashSuccess'] ?? '');
$flashError = (string) ($model['flashError'] ?? '');

$formatRp = static function (int $amount): string {
    return 'Rp ' . number_format($amount, 0, ',', '.');
};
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
    <link rel="stylesheet" href="<?= url('/assets/css/checkout.css') ?>" />
</head>

<body>
    <!-- Komponen Header BaThrift -->
    <?php require __DIR__ . '/../components/header.php'; ?>

    <main class="co-main">
        <div class="co-wrapper">

            <!-- TOP BAR: BREADCRUMB & ESCROW TAG -->
            <div class="co-topbar">
                <nav class="co-breadcrumb" aria-label="Breadcrumb">
                    <a class="co-breadcrumb-link" href="<?= url('/') ?>">Katalog</a>
                    <span>/</span>
                    <a class="co-breadcrumb-link" href="<?= url('/keranjang') ?>">Keranjang</a>
                    <span>/</span>
                    <span class="co-breadcrumb-current">Checkout</span>
                </nav>
                <div class="co-escrow-pill">
                    <span class="co-escrow-dot"></span>
                    <span>SECURE ESCROW P2P ACTIVE</span>
                </div>
            </div>

            <!-- PAGE TITLE & BANNER -->
            <div class="co-header-row">
                <div>
                    <div class="co-sticker-tag">#ORDER-CONFIRMATION-P2P</div>
                    <h1 class="co-page-title">CHECKOUT PESANAN</h1>
                </div>
                <div class="co-verified-box">
                    <span class="material-symbols-outlined">verified</span>
                    <div class="co-verified-text">
                        <strong>REKBER BATHRIFT</strong>
                        <span>Transfer ke Rekening Admin</span>
                    </div>
                </div>
            </div>

            <?php if ($flashSuccess !== ''): ?>
                <div class="co-alert co-alert-success" role="status">
                    <span class="material-symbols-outlined">check_circle</span>
                    <span><?= htmlspecialchars($flashSuccess, ENT_QUOTES | ENT_XML1, 'UTF-8') ?></span>
                </div>
            <?php endif; ?>

            <?php if ($flashError !== ''): ?>
                <div class="co-alert co-alert-error" role="alert">
                    <span class="material-symbols-outlined">error</span>
                    <span><?= htmlspecialchars($flashError, ENT_QUOTES | ENT_XML1, 'UTF-8') ?></span>
                </div>
            <?php endif; ?>

            <?php if ($mode === 'success'): ?>
                <!-- ORDER CREATED: PAYMENT INSTRUCTION VIEW -->
                <section class="co-success-section" aria-label="Instruksi Pembayaran">
                    <div class="co-card co-card-highlight">
                        <div class="co-card-head">
                            <div class="co-step-title-wrap">
                                <span class="co-step-badge">PESANAN DIBUAT</span>
                                <h2 class="co-card-title">INSTRUKSI TRANSFER KE REKENING ADMIN</h2>
                            </div>
                            <span class="co-status-pill">MENUNGGU PEMBAYARAN</span>
                        </div>

                        <p class="co-success-desc">
                            Barang pesanan Anda telah dikunci (<strong>reserved</strong>) selama <strong><?= htmlspecialchars((string) $deadlineHours, ENT_QUOTES | ENT_XML1, 'UTF-8') ?> jam</strong>. Silakan transfer sesuai nominal per pesanan ke salah satu rekening Admin BaThrift di bawah ini, lalu unggah bukti transfer melalui halaman Pesanan Saya agar Admin dapat memverifikasi pembayaran.
                        </p>

                        <div class="co-orders-created-list">
                            <?php foreach ($createdOrders as $ord): ?>
                                <div class="co-created-order-item">
                                    <div>
                                        <span class="co-order-code"><?= htmlspecialchars((string) $ord['order_code'], ENT_QUOTES | ENT_XML1, 'UTF-8') ?></span>
                                        <div class="co-order-store">Toko: <strong><?= htmlspecialchars((string) $ord['store_name'], ENT_QUOTES | ENT_XML1, 'UTF-8') ?></strong> (<?= htmlspecialchars((string) $ord['item_count'], ENT_QUOTES | ENT_XML1, 'UTF-8') ?> item)</div>
                                        <div class="co-order-deadline">Batas bayar: <?= htmlspecialchars((string) $ord['payment_deadline'], ENT_QUOTES | ENT_XML1, 'UTF-8') ?></div>
                                    </div>
                                    <div class="co-order-amount"><?= htmlspecialchars($formatRp((int) $ord['total_price']), ENT_QUOTES | ENT_XML1, 'UTF-8') ?></div>
                                </div>
                            <?php endforeach; ?>
                        </div>

                        <h3 class="co-sub-heading">REKENING TUJUAN ADMIN (REKBER BATHRIFT)</h3>
                        <div class="co-bank-grid">
                            <?php foreach ($adminAccounts as $acc): ?>
                                <div class="co-bank-card">
                                    <div class="co-bank-name"><?= htmlspecialchars((string) ($acc['bank_name'] ?? ''), ENT_QUOTES | ENT_XML1, 'UTF-8') ?></div>
                                    <div class="co-bank-number"><?= htmlspecialchars((string) ($acc['account_number'] ?? ''), ENT_QUOTES | ENT_XML1, 'UTF-8') ?></div>
                                    <div class="co-bank-holder">a.n. <?= htmlspecialchars((string) ($acc['account_holder'] ?? ''), ENT_QUOTES | ENT_XML1, 'UTF-8') ?></div>
                                    <button type="button" class="co-btn-copy" data-copy="<?= htmlspecialchars((string) ($acc['account_number'] ?? ''), ENT_QUOTES | ENT_XML1, 'UTF-8') ?>">
                                        <span class="material-symbols-outlined">content_copy</span>
                                        <span>SALIN NO. REK</span>
                                    </button>
                                </div>
                            <?php endforeach; ?>
                        </div>

                        <div class="co-success-actions">
                            <a class="co-btn-primary" href="<?= url('/pesanan') ?>">
                                <span>LIHAT PESANAN SAYA</span>
                                <span class="material-symbols-outlined">arrow_forward</span>
                            </a>
                            <a class="co-btn-secondary" href="<?= url('/') ?>">KEMBALI KE KATALOG</a>
                        </div>
                    </div>
                </section>
            <?php else: ?>
                <!-- CHECKOUT FORM -->
                <form id="checkout-form" action="<?= url('/checkout/process') ?>" method="post">
                    <div class="co-grid">

                        <!-- LEFT COLUMN (8 cols) -->
                        <div class="co-left-col">

                            <!-- STEP 1: ALAMAT PENGIRIMAN -->
                            <section class="co-card" aria-label="Pilih Alamat Pengiriman">
                                <div class="co-card-head">
                                    <div class="co-step-title-wrap">
                                        <span class="co-step-badge">#LANGKAH 1</span>
                                        <h2 class="co-card-title">PILIH ALAMAT PENGIRIMAN</h2>
                                    </div>
                                    <a class="co-btn-small" href="<?= url('/daftar-alamat') ?>">
                                        <span class="material-symbols-outlined">add_location_alt</span>
                                        <span>Kelola / Tambah Alamat</span>
                                    </a>
                                </div>

                                <?php if (empty($addresses)): ?>
                                    <div class="co-empty-address">
                                        <p>Anda belum memiliki alamat pengiriman tersimpan. Tambahkan alamat terlebih dahulu sebelum membuat pesanan.</p>
                                        <a class="co-btn-small" href="<?= url('/daftar-alamat') ?>">
                                            <span class="material-symbols-outlined">add</span>
                                            <span>Tambah Alamat Sekarang</span>
                                        </a>
                                    </div>
                                <?php else: ?>
                                    <div class="co-address-list">
                                        <?php foreach ($addresses as $idx => $addr): ?>
                                            <?php
                                                $isSelected = !empty($addr['is_primary']) || $idx === 0;
                                                $addrId = (int) ($addr['id'] ?? 0);
                                            ?>
                                            <label class="co-address-card <?= $isSelected ? 'co-address-selected' : '' ?>">
                                                <div class="co-address-left">
                                                    <input
                                                        type="radio"
                                                        name="address_id"
                                                        value="<?= htmlspecialchars((string) $addrId, ENT_QUOTES | ENT_XML1, 'UTF-8') ?>"
                                                        class="co-address-radio"
                                                        <?= $isSelected ? 'checked="checked"' : '' ?>
                                                        required="required"
                                                    />
                                                    <div>
                                                        <div class="co-address-badges">
                                                            <span class="co-addr-label">
                                                                <?= !empty($addr['is_primary']) ? 'ALAMAT UTAMA / ' : '' ?><?= htmlspecialchars(strtoupper((string) ($addr['label'] ?? 'ALAMAT')), ENT_QUOTES | ENT_XML1, 'UTF-8') ?>
                                                            </span>
                                                            <span class="co-addr-phone"><?= htmlspecialchars((string) ($addr['recipient_phone'] ?? ''), ENT_QUOTES | ENT_XML1, 'UTF-8') ?></span>
                                                        </div>
                                                        <div class="co-addr-name"><?= htmlspecialchars((string) ($addr['recipient_name'] ?? ''), ENT_QUOTES | ENT_XML1, 'UTF-8') ?></div>
                                                        <p class="co-addr-full">
                                                            <?= htmlspecialchars((string) ($addr['full_address'] ?? ''), ENT_QUOTES | ENT_XML1, 'UTF-8') ?>,
                                                            <?= htmlspecialchars((string) ($addr['city'] ?? ''), ENT_QUOTES | ENT_XML1, 'UTF-8') ?>,
                                                            <?= htmlspecialchars((string) ($addr['province'] ?? ''), ENT_QUOTES | ENT_XML1, 'UTF-8') ?>
                                                            <?= htmlspecialchars((string) ($addr['postal_code'] ?? ''), ENT_QUOTES | ENT_XML1, 'UTF-8') ?>
                                                        </p>
                                                    </div>
                                                </div>
                                                <span class="co-addr-check material-symbols-outlined">check</span>
                                            </label>
                                        <?php endforeach; ?>
                                    </div>
                                <?php endif; ?>
                            </section>

                            <!-- STEP 2: RINGKASAN MULTI-SELLER -->
                            <section class="co-card" aria-label="Ringkasan Pesanan Multi-Seller">
                                <div class="co-card-head">
                                    <div class="co-step-title-wrap">
                                        <span class="co-step-badge">#LANGKAH 2</span>
                                        <h2 class="co-card-title">RINGKASAN PESANAN MULTI-SELLER</h2>
                                    </div>
                                    <span class="co-lemari-pill"><?= htmlspecialchars((string) count($stores), ENT_QUOTES | ENT_XML1, 'UTF-8') ?> Toko Terpisah</span>
                                </div>

                                <div class="co-info-strip">
                                    <span class="material-symbols-outlined">inventory_2</span>
                                    <p>
                                        <strong>Info Logistik P2P:</strong> Setiap toko menghasilkan 1 kode pesanan terpisah. Barang dikemas mandiri dan dikirim dari masing-masing toko setelah pembayaran diverifikasi Admin.
                                    </p>
                                </div>

                                <div class="co-stores-stack">
                                    <?php foreach ($stores as $sIdx => $store): ?>
                                        <div class="co-store-box">
                                            <div class="co-store-head">
                                                <div class="co-store-meta">
                                                    <span class="material-symbols-outlined">store</span>
                                                    <div>
                                                        <div class="co-store-name-row">
                                                            <strong class="co-store-name"><?= htmlspecialchars(strtoupper((string) $store['store_name']), ENT_QUOTES | ENT_XML1, 'UTF-8') ?></strong>
                                                            <span class="co-seller-tag">VERIFIED SELLER</span>
                                                        </div>
                                                        <span class="co-store-city">
                                                            <span class="material-symbols-outlined">pin_drop</span>
                                                            <span><?= htmlspecialchars((string) $store['city'], ENT_QUOTES | ENT_XML1, 'UTF-8') ?></span>
                                                        </span>
                                                    </div>
                                                </div>
                                                <span class="co-packet-badge">PAKET #<?= htmlspecialchars((string) ($sIdx + 1), ENT_QUOTES | ENT_XML1, 'UTF-8') ?></span>
                                            </div>

                                            <div class="co-items-list">
                                                <?php foreach ($store['items'] as $item): ?>
                                                    <div class="co-item-row">
                                                        <div class="co-item-left">
                                                            <div class="co-item-thumb">
                                                                <img src="<?= htmlspecialchars((string) $item['photo_url'], ENT_QUOTES | ENT_XML1, 'UTF-8') ?>" alt="<?= htmlspecialchars((string) $item['name'], ENT_QUOTES | ENT_XML1, 'UTF-8') ?>" />
                                                            </div>
                                                            <div>
                                                                <h3 class="co-item-name"><?= htmlspecialchars((string) $item['name'], ENT_QUOTES | ENT_XML1, 'UTF-8') ?></h3>
                                                                <div class="co-item-tags">
                                                                    <span class="co-tag-size">SIZE: <?= htmlspecialchars((string) $item['size'], ENT_QUOTES | ENT_XML1, 'UTF-8') ?></span>
                                                                    <span class="co-tag-cond <?= htmlspecialchars((string) $item['condition_class'], ENT_QUOTES | ENT_XML1, 'UTF-8') ?>"><?= htmlspecialchars((string) $item['condition_label'], ENT_QUOTES | ENT_XML1, 'UTF-8') ?></span>
                                                                    <span class="co-tag-qty">QTY: 1 pcs</span>
                                                                </div>
                                                            </div>
                                                        </div>
                                                        <div class="co-item-price"><?= htmlspecialchars($formatRp((int) $item['price']), ENT_QUOTES | ENT_XML1, 'UTF-8') ?></div>
                                                    </div>
                                                <?php endforeach; ?>
                                            </div>

                                            <div class="co-note-group">
                                                <label class="co-note-label" for="note-store-<?= htmlspecialchars((string) $store['store_id'], ENT_QUOTES | ENT_XML1, 'UTF-8') ?>">
                                                    Catatan untuk Penjual (<?= htmlspecialchars((string) $store['store_name'], ENT_QUOTES | ENT_XML1, 'UTF-8') ?>):
                                                </label>
                                                <input
                                                    id="note-store-<?= htmlspecialchars((string) $store['store_id'], ENT_QUOTES | ENT_XML1, 'UTF-8') ?>"
                                                    class="co-note-input"
                                                    type="text"
                                                    name="notes[<?= htmlspecialchars((string) $store['store_id'], ENT_QUOTES | ENT_XML1, 'UTF-8') ?>]"
                                                    maxlength="500"
                                                    placeholder="Tulis catatan khusus (cth: packing rapi, cantumkan fragile)..."
                                                />
                                            </div>

                                            <div class="co-store-subtotal">
                                                <span>Subtotal Toko (<?= htmlspecialchars((string) count($store['items']), ENT_QUOTES | ENT_XML1, 'UTF-8') ?> Item):</span>
                                                <strong><?= htmlspecialchars($formatRp((int) $store['subtotal']), ENT_QUOTES | ENT_XML1, 'UTF-8') ?></strong>
                                            </div>
                                        </div>
                                    <?php endforeach; ?>
                                </div>
                            </section>

                            <!-- STEP 3: REKENING ADMIN & ATURAN MAIN REKBER P2P -->
                            <section class="co-p2p-rule-box" aria-label="Pembayaran Rekening Bersama Admin">
                                <div class="co-p2p-floating-label">PEMBAYARAN REKBER P2P</div>
                                <div class="co-p2p-rule-inner">
                                    <div class="co-p2p-icon-box">
                                        <span class="material-symbols-outlined">account_balance</span>
                                    </div>
                                    <div class="co-p2p-rule-content">
                                        <h3>TRANSFER MANUAL KE REKENING ADMIN BATHRIFT</h3>
                                        <div class="co-p2p-quote">
                                            "Dana ditransfer ke rekening Admin BaThrift dan ditahan hingga paket diterima dengan aman."
                                        </div>
                                        <p>
                                            Setelah menekan tombol <strong>Buat Pesanan</strong>, stok barang otomatis dikunci (<strong>reserved</strong>) selama <strong><?= htmlspecialchars((string) $deadlineHours, ENT_QUOTES | ENT_XML1, 'UTF-8') ?> jam</strong>. Transfer ke rekening Admin di bawah ini, lalu unggah bukti bayar agar Admin memverifikasi sebelum penjual mengirim paket.
                                        </p>
                                        <div class="co-bank-grid co-bank-grid-compact">
                                            <?php foreach ($adminAccounts as $acc): ?>
                                                <div class="co-bank-card">
                                                    <div class="co-bank-name"><?= htmlspecialchars((string) ($acc['bank_name'] ?? ''), ENT_QUOTES | ENT_XML1, 'UTF-8') ?></div>
                                                    <div class="co-bank-number"><?= htmlspecialchars((string) ($acc['account_number'] ?? ''), ENT_QUOTES | ENT_XML1, 'UTF-8') ?></div>
                                                    <div class="co-bank-holder">a.n. <?= htmlspecialchars((string) ($acc['account_holder'] ?? ''), ENT_QUOTES | ENT_XML1, 'UTF-8') ?></div>
                                                </div>
                                            <?php endforeach; ?>
                                        </div>
                                    </div>
                                </div>
                            </section>

                        </div>

                        <!-- RIGHT COLUMN: STICKY ORDER SUMMARY (4 cols) -->
                        <aside class="co-summary-col" aria-label="Ringkasan Akhir">
                            <div class="co-summary-card">
                                <div class="co-summary-stamp">SIAP BUNGKUS</div>

                                <div class="co-summary-head">
                                    <span class="co-summary-tag">#CHECKOUT-SUMMARY</span>
                                    <h2 class="co-summary-title">RINGKASAN AKHIR</h2>
                                </div>

                                <div class="co-summary-list">
                                    <div class="co-summary-row">
                                        <span>Total Barang</span>
                                        <span class="co-summary-count-pill"><?= htmlspecialchars((string) $totalItems, ENT_QUOTES | ENT_XML1, 'UTF-8') ?> Pakaian (<?= htmlspecialchars((string) count($stores), ENT_QUOTES | ENT_XML1, 'UTF-8') ?> Penjual)</span>
                                    </div>

                                    <?php foreach ($stores as $sIdx => $store): ?>
                                        <div class="co-summary-row co-summary-store-row">
                                            <div>
                                                <span class="co-summary-store-name">Paket <?= htmlspecialchars((string) ($sIdx + 1), ENT_QUOTES | ENT_XML1, 'UTF-8') ?>: <?= htmlspecialchars((string) $store['store_name'], ENT_QUOTES | ENT_XML1, 'UTF-8') ?></span>
                                                <span class="co-summary-store-sub"><?= htmlspecialchars((string) count($store['items']), ENT_QUOTES | ENT_XML1, 'UTF-8') ?> Item</span>
                                            </div>
                                            <strong><?= htmlspecialchars($formatRp((int) $store['subtotal']), ENT_QUOTES | ENT_XML1, 'UTF-8') ?></strong>
                                        </div>
                                    <?php endforeach; ?>

                                    <div class="co-summary-row co-summary-fee-row">
                                        <span>Biaya Layanan Rekber</span>
                                        <span class="co-fee-free">Rp 0 (GRATIS)</span>
                                    </div>
                                </div>

                                <div class="co-total-box">
                                    <span class="co-total-label">TOTAL TAGIHAN PEMBAYARAN:</span>
                                    <div class="co-total-val"><?= htmlspecialchars($formatRp($grandTotal), ENT_QUOTES | ENT_XML1, 'UTF-8') ?></div>
                                    <div class="co-total-note">
                                        <span class="co-total-dot"></span>
                                        <span>TRANSFER KE REKENING ADMIN BATHRIFT</span>
                                    </div>
                                </div>

                                <button
                                    id="btn-submit-checkout"
                                    type="submit"
                                    class="co-btn-submit"
                                    <?= empty($addresses) ? 'disabled="disabled"' : '' ?>
                                >
                                    <span>BUAT PESANAN</span>
                                    <span class="material-symbols-outlined">arrow_forward</span>
                                </button>

                                <div class="co-checklist">
                                    <div class="co-check-item">
                                        <span class="material-symbols-outlined">timer</span>
                                        <span>Batas waktu pembayaran <strong><?= htmlspecialchars((string) $deadlineHours, ENT_QUOTES | ENT_XML1, 'UTF-8') ?> jam</strong> setelah order dibuat.</span>
                                    </div>
                                    <div class="co-check-item">
                                        <span class="material-symbols-outlined">verified_user</span>
                                        <span>Dana aman di rekening Admin sampai paket diterima.</span>
                                    </div>
                                    <div class="co-check-item">
                                        <span class="material-symbols-outlined">receipt_long</span>
                                        <span>100% Bebas biaya admin platform.</span>
                                    </div>
                                </div>
                            </div>
                        </aside>

                    </div>
                </form>
            <?php endif; ?>

            <!-- BOTTOM INFO STRIP -->
            <div class="co-pledges-grid">
                <div class="co-pledge-card">
                    <div class="co-pledge-title">
                        <span class="material-symbols-outlined">verified</span>
                        <span>GARANSI SESUAI FOTO</span>
                    </div>
                    <p>Foto pakaian wajib jujur. Setiap minus kain atau defect telah dicantumkan di deskripsi item.</p>
                </div>
                <div class="co-pledge-card">
                    <div class="co-pledge-title">
                        <span class="material-symbols-outlined">lock</span>
                        <span>REKBER ANTI-PENIPUAN</span>
                    </div>
                    <p>Pembayaran buyer ditahan Admin BaThrift dan baru diteruskan ke rekening toko setelah paket aman.</p>
                </div>
                <div class="co-pledge-card">
                    <div class="co-pledge-title">
                        <span class="material-symbols-outlined">support_agent</span>
                        <span>MEDIASi SENGKETA ADMIN</span>
                    </div>
                    <p>Jika barang bermasalah saat diterima, ajukan komplain agar Admin meninjau dan memproses refund.</p>
                </div>
            </div>

        </div>
    </main>

    <!-- Komponen Footer BaThrift -->
    <?php require_once __DIR__ . '/../components/footer.php'; ?>

    <script src="<?= url('/assets/js/checkout.js') ?>"></script>
</body>

</html>
