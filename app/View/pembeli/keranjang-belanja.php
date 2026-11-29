<?php
echo '<?xml version="1.0" encoding="UTF-8"?>' . "\n";

$page_title = (string) ($model['title'] ?? 'Keranjang Belanja - BaThrift');
$active_nav = '';
$cart_count = (int) ($model['cart_count'] ?? 0);

$stores = $model['stores'] ?? [];
$totalItems = (int) ($model['totalItems'] ?? 0);
$totalAvailableCount = (int) ($model['totalAvailableCount'] ?? 0);
$totalAvailablePrice = (int) ($model['totalAvailablePrice'] ?? 0);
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
    <link rel="stylesheet" href="<?= url('/assets/css/keranjang.css') ?>" />
</head>

<body>
    <!-- Komponen Header BaThrift -->
    <?php require __DIR__ . '/../components/header.php'; ?>

    <main class="cart-main">
        <div class="cart-wrapper">

            <!-- TOP BAR: BREADCRUMB & PAGE HEADER -->
            <div class="cart-header-bar">
                <div>
                    <div class="cart-breadcrumb">
                        <a class="cart-breadcrumb-link" href="<?= url('/') ?>">
                            <span class="material-symbols-outlined">arrow_back</span>
                            <span>Katalog</span>
                        </a>
                        <span>/</span>
                        <span class="cart-breadcrumb-current">Keranjang Belanja</span>
                    </div>

                    <div class="cart-title-row">
                        <h1 class="cart-page-title">Keranjang Belanja</h1>
                        <span class="cart-count-sticker"><?= htmlspecialchars((string) $totalItems, ENT_QUOTES | ENT_XML1, 'UTF-8') ?> ITEM DIKUNCI</span>
                        <span class="cart-archive-tag">#CART-ARCHIVE</span>
                    </div>
                </div>
            </div>

            <?php if ($flashSuccess !== ''): ?>
                <div class="cart-alert cart-alert-success" role="status">
                    <span class="material-symbols-outlined">check_circle</span>
                    <span><?= htmlspecialchars($flashSuccess, ENT_QUOTES | ENT_XML1, 'UTF-8') ?></span>
                </div>
            <?php endif; ?>

            <?php if ($flashError !== ''): ?>
                <div class="cart-alert cart-alert-error" role="alert">
                    <span class="material-symbols-outlined">error</span>
                    <span><?= htmlspecialchars($flashError, ENT_QUOTES | ENT_XML1, 'UTF-8') ?></span>
                </div>
            <?php endif; ?>

            <!-- P2P STREETWEAR ALERT BANNER -->
            <section class="cart-p2p-banner" aria-label="Informasi P2P Thrifting">
                <div class="cart-p2p-left">
                    <span class="material-symbols-outlined">warning</span>
                    <div>
                        <div class="cart-p2p-title">
                            <span>PERINGATAN P2P THRIFTING &amp; SISTEM REKBER</span>
                            <span class="cart-p2p-badge">1 ITEM = 1 STOK</span>
                        </div>
                        <p class="cart-p2p-desc">
                            Barang dari seller berbeda diproses dan dikirim terpisah dari masing-masing toko. Setiap pakaian hanya tersedia 1 pcs: jika checkout terlambat, barang bisa lebih dulu dibeli hunter lain.
                        </p>
                    </div>
                </div>
                <div class="cart-p2p-ticket">REKBER PROTECTION</div>
            </section>

            <?php if (empty($stores)): ?>
                <!-- EMPTY CART VIEW -->
                <section class="cart-empty-card" aria-label="Keranjang Kosong">
                    <div class="cart-empty-icon-box">
                        <span class="material-symbols-outlined">shopping_bag</span>
                        <span class="cart-empty-sticker">KOSONG!</span>
                    </div>
                    <h2 class="cart-empty-title">KERANJANG BELANJA MASIH KOSONG!</h2>
                    <p class="cart-empty-desc">
                        Belum ada pakaian preloved, vintage jacket, atau arsip streetwear yang kamu tambahkan. Ingat, stok barang thrift cuma ada 1 pcs per item!
                    </p>
                    <a class="cart-empty-cta" href="<?= url('/') ?>">
                        <span>MULAI HUNTING SEKARANG</span>
                        <span class="material-symbols-outlined">arrow_forward</span>
                    </a>
                </section>
            <?php else: ?>
                <!-- MAIN CART CONTENT WRAPPER -->
                <div class="cart-grid">

                    <!-- LEFT COLUMN: CART ITEMS GROUPED BY SELLER -->
                    <div class="cart-left-col">
                        <!-- Batch Action Bar -->
                        <div class="cart-batch-bar">
                            <label class="cart-select-all-label">
                                <input id="select-all-global"
                                       class="cart-checkbox"
                                       type="checkbox"
                                       checked="checked" />
                                <span>Pilih Semua Barang (<?= htmlspecialchars((string) $totalItems, ENT_QUOTES | ENT_XML1, 'UTF-8') ?> Item)</span>
                            </label>

                            <form id="clear-cart-form" action="<?= url('/keranjang/clear') ?>" method="post">
                                <button type="submit" class="cart-btn-clear">
                                    <span class="material-symbols-outlined">delete_sweep</span>
                                    <span>Kosongkan Keranjang</span>
                                </button>
                            </form>
                        </div>

                        <?php foreach ($stores as $storeIdx => $storeGroup): ?>
                            <?php
                            $storeId = (int) $storeGroup['store_id'];
                            $storeItems = $storeGroup['items'] ?? [];
                            $storeSubtotal = (int) round((float) ($storeGroup['subtotal'] ?? 0));
                            $paketNum = $storeIdx + 1;
                            ?>
                            <section class="cart-seller-card" data-store-id="<?= htmlspecialchars((string) $storeId, ENT_QUOTES | ENT_XML1, 'UTF-8') ?>">
                                <!-- Seller Header -->
                                <div class="cart-seller-head">
                                    <div class="cart-seller-left">
                                        <input class="cart-checkbox cart-store-checkbox"
                                               type="checkbox"
                                               data-store-id="<?= htmlspecialchars((string) $storeId, ENT_QUOTES | ENT_XML1, 'UTF-8') ?>"
                                               checked="checked"
                                               aria-label="Pilih semua barang dari <?= htmlspecialchars((string) $storeGroup['store_name'], ENT_QUOTES | ENT_XML1, 'UTF-8') ?>" />
                                        <div class="cart-seller-avatar">
                                            <?= htmlspecialchars((string) $storeGroup['initials'], ENT_QUOTES | ENT_XML1, 'UTF-8') ?>
                                        </div>
                                        <div>
                                            <div class="cart-seller-name-row">
                                                <a class="cart-seller-name" href="<?= url('/toko/' . urlencode((string) $storeGroup['store_slug'])) ?>">
                                                    <?= htmlspecialchars((string) $storeGroup['store_name'], ENT_QUOTES | ENT_XML1, 'UTF-8') ?>
                                                </a>
                                                <?php if (!empty($storeGroup['verified'])): ?>
                                                    <span class="cart-seller-badge">VERIFIED STORE</span>
                                                <?php endif; ?>
                                            </div>
                                            <div class="cart-seller-loc">
                                                <span class="material-symbols-outlined">pin_drop</span>
                                                <span><?= htmlspecialchars((string) $storeGroup['city'], ENT_QUOTES | ENT_XML1, 'UTF-8') ?></span>
                                            </div>
                                        </div>
                                    </div>
                                    <div class="cart-paket-tag">
                                        PAKET #<?= htmlspecialchars((string) $paketNum, ENT_QUOTES | ENT_XML1, 'UTF-8') ?>
                                    </div>
                                </div>

                                <!-- Items Inside Store -->
                                <div class="cart-items-list">
                                    <?php foreach ($storeItems as $item): ?>
                                        <?php
                                        $cartItemId = (int) $item['cart_item_id'];
                                        $itemId = (int) $item['item_id'];
                                        $isAvailable = !empty($item['is_available']);
                                        $priceVal = (int) $item['price'];
                                        ?>
                                        <div class="cart-item-row<?= !$isAvailable ? ' is-unavailable' : '' ?>"
                                             data-price="<?= htmlspecialchars((string) $priceVal, ENT_QUOTES | ENT_XML1, 'UTF-8') ?>">
                                            <div class="cart-item-check-wrap">
                                                <input class="cart-checkbox cart-item-checkbox"
                                                       type="checkbox"
                                                       data-store-id="<?= htmlspecialchars((string) $storeId, ENT_QUOTES | ENT_XML1, 'UTF-8') ?>"
                                                       value="<?= htmlspecialchars((string) $itemId, ENT_QUOTES | ENT_XML1, 'UTF-8') ?>"
                                                       <?= $isAvailable ? 'checked="checked"' : 'disabled="disabled"' ?>
                                                       aria-label="Pilih <?= htmlspecialchars((string) $item['name'], ENT_QUOTES | ENT_XML1, 'UTF-8') ?>" />
                                            </div>

                                            <div class="cart-item-thumb">
                                                <img src="<?= htmlspecialchars((string) $item['photo_url'], ENT_QUOTES | ENT_XML1, 'UTF-8') ?>"
                                                     alt="<?= htmlspecialchars((string) $item['name'], ENT_QUOTES | ENT_XML1, 'UTF-8') ?>" />
                                                <span class="cart-item-thumb-tag"><?= $isAvailable ? '1/1 PIECE' : 'HABIS' ?></span>
                                            </div>

                                            <div class="cart-item-body">
                                                <div>
                                                    <div class="cart-item-top">
                                                        <span class="cart-item-cat"><?= htmlspecialchars((string) $item['category_name'], ENT_QUOTES | ENT_XML1, 'UTF-8') ?></span>
                                                        <span class="cart-cond-badge <?= htmlspecialchars((string) $item['condition_class'], ENT_QUOTES | ENT_XML1, 'UTF-8') ?>">
                                                            <?= htmlspecialchars((string) $item['condition_label'], ENT_QUOTES | ENT_XML1, 'UTF-8') ?>
                                                        </span>
                                                    </div>

                                                    <h3 class="cart-item-title">
                                                        <a href="<?= url('/detail-barang/' . $itemId) ?>">
                                                            <?= htmlspecialchars((string) $item['name'], ENT_QUOTES | ENT_XML1, 'UTF-8') ?>
                                                        </a>
                                                    </h3>

                                                    <div class="cart-item-specs">
                                                        <span class="cart-spec-chip">SIZE: <?= htmlspecialchars((string) $item['size'], ENT_QUOTES | ENT_XML1, 'UTF-8') ?></span>
                                                        <?php if (!$isAvailable): ?>
                                                            <span class="cart-spec-minus">STOK SUDAH TERJUAL / TIDAK TERSEDIA</span>
                                                        <?php elseif (!empty($item['defect_notes'])): ?>
                                                            <span class="cart-spec-minus">Minus: <?= htmlspecialchars((string) $item['defect_notes'], ENT_QUOTES | ENT_XML1, 'UTF-8') ?></span>
                                                        <?php endif; ?>
                                                    </div>
                                                </div>

                                                <div class="cart-item-bottom">
                                                    <div class="cart-price-group">
                                                        <span class="cart-item-price"><?= htmlspecialchars($formatRp($priceVal), ENT_QUOTES | ENT_XML1, 'UTF-8') ?></span>
                                                        <span class="cart-stock-tag"><?= $isAvailable ? 'STOK: 1 PCS' : 'TIDAK TERSEDIA' ?></span>
                                                    </div>

                                                    <form action="<?= url('/keranjang/remove') ?>" method="post">
                                                        <input type="hidden" name="cart_item_id" value="<?= htmlspecialchars((string) $cartItemId, ENT_QUOTES | ENT_XML1, 'UTF-8') ?>" />
                                                        <button type="submit" class="cart-btn-remove">
                                                            <span class="material-symbols-outlined">delete</span>
                                                            <span>Hapus</span>
                                                        </button>
                                                    </form>
                                                </div>
                                            </div>
                                        </div>
                                    <?php endforeach; ?>
                                </div>

                                <!-- Store Subtotal Footer -->
                                <div class="cart-seller-foot">
                                    <div class="cart-ship-note">
                                        <span class="material-symbols-outlined">local_shipping</span>
                                        <span>Pengiriman dari <?= htmlspecialchars((string) $storeGroup['city'], ENT_QUOTES | ENT_XML1, 'UTF-8') ?></span>
                                    </div>
                                    <div class="cart-store-subtotal">
                                        SUBTOTAL TOKO (<?= htmlspecialchars((string) count($storeItems), ENT_QUOTES | ENT_XML1, 'UTF-8') ?> ITEM):
                                        <span class="cart-store-subtotal-val"><?= htmlspecialchars($formatRp($storeSubtotal), ENT_QUOTES | ENT_XML1, 'UTF-8') ?></span>
                                    </div>
                                </div>
                            </section>
                        <?php endforeach; ?>

                        <!-- Safety Assurance Card -->
                        <div class="cart-escrow-card">
                            <div class="cart-escrow-left">
                                <div class="cart-escrow-icon">
                                    <span class="material-symbols-outlined">lock</span>
                                </div>
                                <div>
                                    <div class="cart-escrow-title">Transaksi Dijamin Rekening Bersama</div>
                                    <p class="cart-escrow-desc">
                                        Uang Anda ditahan di escrow BaThrift sampai barang diterima dan Anda verifikasi kondisinya.
                                    </p>
                                </div>
                            </div>
                        </div>
                    </div>

                    <!-- RIGHT COLUMN: STICKY ORDER SUMMARY -->
                    <aside class="cart-summary-col" aria-label="Ringkasan Belanja">
                        <div class="cart-summary-card">
                            <div class="cart-summary-head">
                                <div class="cart-summary-title-wrap">
                                    <span class="material-symbols-outlined">receipt_long</span>
                                    <h2 class="cart-summary-title">RINGKASAN BELANJA</h2>
                                </div>
                                <span class="cart-faktur-tag">FAKTUR P2P</span>
                            </div>

                            <div class="cart-summary-body">
                                <div class="cart-summary-block">
                                    <div class="cart-summary-row">
                                        <span class="cart-summary-label">Total Harga Barang</span>
                                        <span id="summary-subtotal" class="cart-summary-val"><?= htmlspecialchars($formatRp($totalAvailablePrice), ENT_QUOTES | ENT_XML1, 'UTF-8') ?></span>
                                    </div>
                                    <div class="cart-summary-row cart-summary-sub">
                                        <span>Jumlah Item Terpilih:</span>
                                        <strong id="summary-item-count"><?= htmlspecialchars((string) $totalAvailableCount, ENT_QUOTES | ENT_XML1, 'UTF-8') ?> Barang</strong>
                                    </div>
                                </div>

                                <div class="cart-summary-block">
                                    <div class="cart-summary-row">
                                        <span class="cart-summary-label">Estimasi Ongkir</span>
                                        <span class="cart-archive-tag">DIHITUNG DI CHECKOUT</span>
                                    </div>
                                    <p class="cart-summary-sub">
                                        * Terdapat <?= htmlspecialchars((string) count($stores), ENT_QUOTES | ENT_XML1, 'UTF-8') ?> toko terpisah. Pilihan kurir akan ditentukan saat checkout.
                                    </p>
                                </div>

                                <div class="cart-rekber-strip">
                                    <span>Proteksi Rekber BaThrift</span>
                                    <span class="cart-rekber-free">GRATIS</span>
                                </div>

                                <div class="cart-grand-row">
                                    <span class="cart-grand-label">TOTAL TAGIHAN</span>
                                    <span id="summary-grand-total" class="cart-grand-val"><?= htmlspecialchars($formatRp($totalAvailablePrice), ENT_QUOTES | ENT_XML1, 'UTF-8') ?></span>
                                </div>

                                <a class="cart-btn-checkout" href="<?= url('/checkout') ?>">
                                    <span>LANJUT CHECKOUT</span>
                                    <span class="material-symbols-outlined">arrow_forward</span>
                                </a>

                                <div class="cart-trust-list">
                                    <div class="cart-trust-item">
                                        <span class="material-symbols-outlined">check_circle</span>
                                        <span>Garansi Retur Jika Barang Tidak Sesuai</span>
                                    </div>
                                    <div class="cart-trust-item">
                                        <span class="material-symbols-outlined">check_circle</span>
                                        <span>Dana Cair ke Penjual Setelah Konfirmasi</span>
                                    </div>
                                </div>
                            </div>

                            <div class="cart-summary-barcode">
                                <span>||| | ||||| || |||| ||| |||||</span>
                                <span>BATHRIFT-P2P-ESCROW</span>
                            </div>
                        </div>
                    </aside>
                </div>
            <?php endif; ?>

        </div>
    </main>

    <!-- Komponen Footer BaThrift -->
    <?php require_once __DIR__ . '/../components/footer.php'; ?>

    <script src="<?= url('/assets/js/keranjang.js') ?>"></script>
</body>

</html>
