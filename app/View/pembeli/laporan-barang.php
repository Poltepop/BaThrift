<?php
echo '<?xml version="1.0" encoding="UTF-8"?>' . "\n";

$page_title = (string) ($model['title'] ?? 'Laporkan Barang - BaThrift');
$active_nav = 'belanja';
$cart_count = (int) ($model['cart_count'] ?? 0);

$product = $model['product'] ?? [];
$flashSuccess = (string) ($model['flashSuccess'] ?? '');
$flashError = (string) ($model['flashError'] ?? '');
$oldCategory = (string) ($model['oldCategory'] ?? '');
$oldReason = (string) ($model['oldReason'] ?? '');

$categories = [
    ['value' => 'Barang Palsu / KW', 'desc' => 'Produk diduga replika/bootleg tetapi dijual sebagai original.'],
    ['value' => 'Foto & Deskripsi Tidak Sesuai', 'desc' => 'Kondisi, ukuran, atau minus barang disembunyikan/menyesatkan.'],
    ['value' => 'Barang Terlarang / Ilegal', 'desc' => 'Melanggar aturan platform atau hukum yang berlaku.'],
    ['value' => 'Indikasi Penipuan', 'desc' => 'Penjual mengarahkan transaksi di luar sistem Rekber BaThrift.'],
    ['value' => 'Lainnya', 'desc' => 'Pelanggaran lain yang perlu ditinjau oleh tim Admin.'],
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
    <link rel="stylesheet" href="<?= url('/assets/css/laporan-barang.css') ?>" />
</head>

<body>
    <!-- Komponen Header BaThrift -->
    <?php require __DIR__ . '/../components/header.php'; ?>

    <main class="lb-main">
        <div class="lb-wrapper">

            <!-- BREADCRUMB -->
            <nav class="lb-breadcrumb" aria-label="Breadcrumb">
                <a href="<?= url('/') ?>">Beranda</a>
                <span>/</span>
                <a href="<?= url('/detail-barang/' . (int) ($product['id'] ?? 0)) ?>">Detail Barang</a>
                <span>/</span>
                <span class="lb-breadcrumb-current">Laporkan Barang</span>
            </nav>

            <!-- HEADER BANNER -->
            <div class="lb-header-bar">
                <div>
                    <div class="lb-tag-pill">
                        <span class="material-symbols-outlined">flag</span>
                        <span>#REPORT-ITEM &#8226; KEAMANAN KOMUNITAS</span>
                    </div>
                    <h1 class="lb-title">LAPORKAN BARANG BERMASALAH</h1>
                    <p class="lb-subtitle">
                        Bantu jaga kurasi BaThrift tetap aman dan terpercaya. Laporanmu akan ditinjau langsung oleh tim Admin BaThrift.
                    </p>
                </div>
                <a class="lb-btn-back" href="<?= url('/detail-barang/' . (int) ($product['id'] ?? 0)) ?>">
                    <span class="material-symbols-outlined">arrow_back</span>
                    <span>KEMBALI KE BARANG</span>
                </a>
            </div>

            <?php if ($flashSuccess !== ''): ?>
                <div class="lb-alert lb-alert-success" role="status">
                    <span class="material-symbols-outlined">check_circle</span>
                    <div>
                        <strong><?= htmlspecialchars($flashSuccess, ENT_QUOTES | ENT_XML1, 'UTF-8') ?></strong>
                    </div>
                </div>
            <?php endif; ?>

            <?php if ($flashError !== ''): ?>
                <div class="lb-alert lb-alert-error" role="alert">
                    <span class="material-symbols-outlined">error</span>
                    <span><?= htmlspecialchars($flashError, ENT_QUOTES | ENT_XML1, 'UTF-8') ?></span>
                </div>
            <?php endif; ?>

            <!-- TWO COLUMN LAYOUT -->
            <div class="lb-layout">

                <!-- LEFT: ITEM SUMMARY CARD -->
                <aside class="lb-item-card" aria-label="Barang yang Dilaporkan">
                    <div class="lb-item-head">BARANG YANG DILAPORKAN</div>
                    <div class="lb-item-photo">
                        <img src="<?= htmlspecialchars((string) ($product['photo_url'] ?? ''), ENT_QUOTES | ENT_XML1, 'UTF-8') ?>" alt="<?= htmlspecialchars((string) ($product['title'] ?? ''), ENT_QUOTES | ENT_XML1, 'UTF-8') ?>" />
                    </div>
                    <div class="lb-item-body">
                        <div class="lb-item-cat"><?= htmlspecialchars(strtoupper((string) ($product['category_name'] ?? 'LAINNYA')), ENT_QUOTES | ENT_XML1, 'UTF-8') ?></div>
                        <h2 class="lb-item-title"><?= htmlspecialchars((string) ($product['title'] ?? ''), ENT_QUOTES | ENT_XML1, 'UTF-8') ?></h2>
                        <div class="lb-item-meta">
                            <span><?= htmlspecialchars((string) ($product['size'] ?? '-'), ENT_QUOTES | ENT_XML1, 'UTF-8') ?></span>
                            <span>&#8226;</span>
                            <strong><?= htmlspecialchars((string) ($product['price_formatted'] ?? 'Rp 0'), ENT_QUOTES | ENT_XML1, 'UTF-8') ?></strong>
                        </div>
                        <div class="lb-store-pill">
                            <span class="material-symbols-outlined">storefront</span>
                            <span><?= htmlspecialchars((string) ($product['store_name'] ?? 'Toko'), ENT_QUOTES | ENT_XML1, 'UTF-8') ?></span>
                        </div>
                    </div>
                </aside>

                <!-- RIGHT: REPORT FORM -->
                <section class="lb-form-card" aria-label="Formulir Laporan Barang">
                    <?php if (!empty($product['is_owner'])): ?>
                        <div class="lb-owner-notice">
                            <span class="material-symbols-outlined">info</span>
                            <div>
                                <strong>Ini adalah barang dari toko milikmu sendiri.</strong>
                                <p>Kamu dapat mengedit atau menurunkan barang ini langsung melalui menu Barang Saya di Dashboard Toko.</p>
                            </div>
                        </div>
                    <?php else: ?>
                        <form method="post" action="<?= url('/laporan-barang/store') ?>" id="lb-report-form">
                            <input type="hidden" name="item_id" value="<?= htmlspecialchars((string) ($product['id'] ?? 0), ENT_QUOTES | ENT_XML1, 'UTF-8') ?>" />

                            <div class="lb-form-section">
                                <div class="lb-label-title">1. PILIH KATEGORI PELANGGARAN *</div>
                                <div class="lb-radio-grid">
                                    <?php foreach ($categories as $idx => $cat):
                                        $isChecked = ($oldCategory !== '' && $oldCategory === $cat['value']) || ($oldCategory === '' && $idx === 0);
                                        $radioId = 'lb-cat-' . $idx;
                                    ?>
                                        <label class="lb-radio-card" for="<?= $radioId ?>">
                                            <input
                                                id="<?= $radioId ?>"
                                                type="radio"
                                                name="report_category"
                                                value="<?= htmlspecialchars($cat['value'], ENT_QUOTES | ENT_XML1, 'UTF-8') ?>"
                                                <?= $isChecked ? 'checked="checked"' : '' ?>
                                                required="required"
                                            />
                                            <div>
                                                <div class="lb-radio-title"><?= htmlspecialchars($cat['value'], ENT_QUOTES | ENT_XML1, 'UTF-8') ?></div>
                                                <div class="lb-radio-desc"><?= htmlspecialchars($cat['desc'], ENT_QUOTES | ENT_XML1, 'UTF-8') ?></div>
                                            </div>
                                        </label>
                                    <?php endforeach; ?>
                                </div>
                            </div>

                            <div class="lb-form-section">
                                <label class="lb-label-title" for="lb-reason-input">2. JELASKAN DETAIL ALASAN LAPORAN *</label>
                                <textarea
                                    id="lb-reason-input"
                                    name="reason"
                                    rows="5"
                                    required="required"
                                    minlength="10"
                                    maxlength="1400"
                                    placeholder="Tuliskan detail temuan pelanggaran (minimal 10 karakter), misalnya ketidakcocokan tag/foto, indikasi penipuan, dll..."
                                ><?= htmlspecialchars($oldReason, ENT_QUOTES | ENT_XML1, 'UTF-8') ?></textarea>
                                <div class="lb-char-row">
                                    <span>Minimal 10 karakter</span>
                                    <span id="lb-char-count">0 / 1400</span>
                                </div>
                            </div>

                            <div class="lb-form-actions">
                                <a class="lb-btn-cancel" href="<?= url('/detail-barang/' . (int) ($product['id'] ?? 0)) ?>">BATAL</a>
                                <button type="submit" class="lb-btn-submit">
                                    <span class="material-symbols-outlined">flag</span>
                                    <span>KIRIM LAPORAN BARANG</span>
                                </button>
                            </div>
                        </form>
                    <?php endif; ?>
                </section>

            </div>
        </div>
    </main>

    <!-- Komponen Footer BaThrift -->
    <?php require_once __DIR__ . '/../components/footer.php'; ?>

    <script src="<?= url('/assets/js/laporan-barang.js') ?>"></script>
</body>

</html>
