<?php
echo '<?xml version="1.0" encoding="UTF-8"?>' . "\n";

// Memuat fungsi url() dari Core Router jika belum tersedia
if (!function_exists('url')) {
    require_once __DIR__ . '/../../Core/Router.php';
}

// Memuat Komponen
require_once __DIR__ . '/../components/card.php';

$page_title = (string) ($model['title'] ?? 'Katalog Belanja - BaThrift');
$active_nav = 'belanja';
$cart_count = (int) ($model['cart_count'] ?? 0);
$products = $model['products'] ?? [];
$categories = $model['categories'] ?? [];
$filters = $model['filters'] ?? [];
$pagination = $model['pagination'] ?? ['page' => 1, 'per_page' => 12, 'total' => count($products), 'total_pages' => 1];

$activeKeyword = (string) ($filters['keyword'] ?? '');
$activeCategory = (int) ($filters['category'] ?? 0);
$activeSize = (string) ($filters['size'] ?? '');
$activeCond = (string) ($filters['cond'] ?? '');
$activeSort = (string) ($filters['sort'] ?? 'newest');

$currentPage = (int) ($pagination['page'] ?? 1);
$totalItems = (int) ($pagination['total'] ?? count($products));
$totalPages = max(1, (int) ($pagination['total_pages'] ?? 1));

$buildFilterUrl = static function (array $overrides = []) use ($activeKeyword, $activeCategory, $activeSize, $activeCond, $activeSort): string {
    $params = [
        'keyword'  => $activeKeyword,
        'category' => $activeCategory > 0 ? (string) $activeCategory : '',
        'size'     => $activeSize,
        'cond'     => $activeCond,
        'sort'     => $activeSort !== 'newest' ? $activeSort : '',
    ];
    foreach ($overrides as $k => $v) {
        $params[$k] = $v;
    }
    $clean = [];
    foreach ($params as $k => $v) {
        if ($v !== '' && $v !== null && $v !== 0 && $v !== '0') {
            $clean[$k] = $v;
        }
    }
    $qs = http_build_query($clean);
    return url('/') . ($qs !== '' ? '?' . $qs : '');
};
?>
<!DOCTYPE html>
<html xmlns="http://www.w3.org/1999/xhtml" lang="id" xml:lang="id">
<head>
    <meta charset="UTF-8" />
    <meta name="viewport" content="width=device-width, initial-scale=1.0" />
    <title><?= htmlspecialchars($page_title, ENT_QUOTES | ENT_XML1, 'UTF-8') ?></title>

    <!-- Google Fonts & Icons -->
    <link rel="preconnect" href="https://fonts.googleapis.com" />
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin="crossorigin" />
    <link href="https://fonts.googleapis.com/css2?family=DM+Sans:ital,wght@0,400;0,500;0,700;1,400&amp;family=Space+Grotesk:wght@500;700;800&amp;display=swap" rel="stylesheet" />
    <link href="https://fonts.googleapis.com/css2?family=Material+Symbols+Outlined:wght,FILL@100..700,0..1&amp;display=swap" rel="stylesheet" />

    <!-- Pure Native Stylesheet (Neo-Brutalisme BaThrift) -->
    <link rel="stylesheet" href="<?= url('/assets/css/katalog.css') ?>" />
</head>
<body>
    <!-- Komponen Header BaThrift -->
    <?php require __DIR__ . '/../components/header.php'; ?>

    <!-- Konten Utama Katalog -->
    <main class="katalog-main">
        <!-- Ticker Marquee Strip -->
        <!-- <div class="ticker-marquee">
            <div class="marquee-content">
                <span class="marquee-item">&#128293; DROP CURATED SETIAP HARI</span>
                <span class="marquee-bullet">&#8226;</span>
                <span class="marquee-item">&#128230; REKBER 100% AMAN &#8226; GARANSI ASLI</span>
                <span class="marquee-bullet">&#8226;</span>
                <span class="marquee-item">&#127991;&#65039; NEGO TIPIS LANGSUNG DENGAN SELLER</span>
                <span class="marquee-bullet">&#8226;</span>
                <span class="marquee-item">&#9889; P2P THRIFT STREETWEAR NO. 1 DI INDONESIA</span>
                <span class="marquee-bullet">&#8226;</span>
                <span class="marquee-item">&#128293; DROP CURATED SETIAP HARI</span>
                <span class="marquee-bullet">&#8226;</span>
                <span class="marquee-item">&#128230; REKBER 100% AMAN</span>
                <span class="marquee-bullet">&#8226;</span>
                <span class="marquee-item">&#127991;&#65039; NEGO TIPIS LANGSUNG DENGAN SELLER</span>
            </div>
        </div> -->

        <div class="katalog-wrapper">
            <!-- Hero Banner Container -->
            <section class="hero-banner">
                <!-- Background Grid Dekoratif -->
                <div class="hero-grid-pattern"></div>

                <!-- Tagline Atas -->
                <div class="hero-top-badges">
                    <span class="hero-badge-tag">
                        <span class="material-symbols-outlined icon-fire">local_fire_department</span>
                        <span>PASAR LOAK DIGITAL INDONESIA</span>
                    </span>
                    <span class="hero-badge-rotate">
                        KURASI HARIAN &#8226; 100% ASLI
                    </span>
                </div>

                <div class="hero-content">
                    <h1 class="hero-title">
                        TEMUKAN HARTA KARUN <span class="hero-sticker">PRELOVED</span>
                    </h1>
                    <p class="hero-desc">
                        Arsip streetwear vintage, denim langka, dan rilisan Y2K terbaik langsung dari lemari thrift hunter se-Indonesia. Rekber resmi, bebas was-was.
                    </p>
                </div>

                <!-- Formulir Pencarian Utama -->
                <div class="hero-search-container">
                    <form class="hero-search-form" id="search-form" action="<?= url('/') ?>" method="get">
                        <?php if ($activeCategory > 0): ?>
                            <input type="hidden" name="category" value="<?= htmlspecialchars((string) $activeCategory, ENT_QUOTES | ENT_XML1, 'UTF-8') ?>" />
                        <?php endif; ?>
                        <?php if ($activeSize !== ''): ?>
                            <input type="hidden" name="size" value="<?= htmlspecialchars($activeSize, ENT_QUOTES | ENT_XML1, 'UTF-8') ?>" />
                        <?php endif; ?>
                        <?php if ($activeCond !== ''): ?>
                            <input type="hidden" name="cond" value="<?= htmlspecialchars($activeCond, ENT_QUOTES | ENT_XML1, 'UTF-8') ?>" />
                        <?php endif; ?>
                        <?php if ($activeSort !== 'newest'): ?>
                            <input type="hidden" name="sort" value="<?= htmlspecialchars($activeSort, ENT_QUOTES | ENT_XML1, 'UTF-8') ?>" />
                        <?php endif; ?>
                        <div class="search-input-group">
                            <span class="material-symbols-outlined search-icon">search</span>
                            <input class="search-input" id="main-search-input" name="keyword" type="text" value="<?= htmlspecialchars($activeKeyword, ENT_QUOTES | ENT_XML1, 'UTF-8') ?>" placeholder="Cari nama barang, kategori, atau seller..." />
                        </div>
                        <button class="btn-search-submit" type="submit">
                            <span>Cari Barang</span>
                            <span class="material-symbols-outlined">arrow_forward</span>
                        </button>
                    </form>
                </div>

                <!-- Tag Tren Pencarian -->
                <div class="hero-trending-tags">
                    <span class="trending-label">
                        <span class="material-symbols-outlined">trending_up</span>
                        <span>TREN DICARI:</span>
                    </span>
                    <button type="button" class="tag-pill tag-white" data-tag="#VINTAGETEE">#VINTAGETEE</button>
                    <button type="button" class="tag-pill tag-pink" data-tag="#CARHARTTJACKET">#CARHARTTJACKET</button>
                    <button type="button" class="tag-pill tag-blue" data-tag="#LEVIS501">#LEVIS501</button>
                    <button type="button" class="tag-pill tag-yellow" data-tag="#Y2KHOODIE">#Y2KHOODIE</button>
                    <button type="button" class="tag-pill tag-white" data-tag="#CORPCORE">#CORPCORE</button>
                </div>
            </section>

            <!-- Bagian Kontrol Filter -->
            <section class="filter-section">
                <!-- Baris Atas: Kategori & Tombol Reset -->
                <div class="filter-top-row">
                    <div class="category-group">
                        <div class="filter-label-group">
                            <span class="material-symbols-outlined">tune</span>
                            <span>KATEGORI:</span>
                        </div>
                        <div class="category-chips-list" id="category-chips">
                            <a class="category-chip<?= $activeCategory === 0 ? ' chip-active' : '' ?>" href="<?= htmlspecialchars($buildFilterUrl(['category' => '']), ENT_QUOTES | ENT_XML1, 'UTF-8') ?>">Semua</a>
                            <?php foreach ($categories as $cat): ?>
                                <?php $catId = (int) ($cat['id'] ?? 0); ?>
                                <a class="category-chip<?= $activeCategory === $catId ? ' chip-active' : '' ?>"
                                   href="<?= htmlspecialchars($buildFilterUrl(['category' => $catId]), ENT_QUOTES | ENT_XML1, 'UTF-8') ?>">
                                    <?= htmlspecialchars((string) ($cat['name'] ?? ''), ENT_QUOTES | ENT_XML1, 'UTF-8') ?>
                                </a>
                            <?php endforeach; ?>
                        </div>
                    </div>

                    <a class="btn-reset-filters" id="btn-reset-filters" href="<?= url('/') ?>">
                        <span class="material-symbols-outlined">restart_alt</span>
                        <span>RESET FILTER</span>
                    </a>
                </div>

                <!-- Baris Bawah: Ukuran, Kondisi, Urutan -->
                <div class="filter-bottom-row">
                    <!-- Filter Ukuran -->
                    <div class="subfilter-item">
                        <span class="subfilter-label">UKURAN:</span>
                        <div class="subfilter-chips">
                            <?php
                            $sizeOptions = [
                                'S'        => 'S',
                                'M'        => 'M',
                                'L'        => 'L',
                                'XL'       => 'XL',
                                'all_size' => 'ALL SIZE',
                            ];
                            foreach ($sizeOptions as $szVal => $szLabel):
                                $isSizeActive = $activeSize === $szVal;
                                $szTarget = $isSizeActive ? '' : $szVal;
                            ?>
                                <a class="size-chip<?= $isSizeActive ? ' size-active' : '' ?>"
                                   data-size="<?= htmlspecialchars($szVal, ENT_QUOTES | ENT_XML1, 'UTF-8') ?>"
                                   href="<?= htmlspecialchars($buildFilterUrl(['size' => $szTarget]), ENT_QUOTES | ENT_XML1, 'UTF-8') ?>">
                                    <?= htmlspecialchars($szLabel, ENT_QUOTES | ENT_XML1, 'UTF-8') ?>
                                </a>
                            <?php endforeach; ?>
                        </div>
                    </div>

                    <!-- Filter Kondisi -->
                    <div class="subfilter-item">
                        <span class="subfilter-label">KONDISI:</span>
                        <div class="subfilter-chips">
                            <?php
                            $condOptions = [
                                'mint'  => ['label' => 'Seperti Baru', 'ind' => 'ind-mint'],
                                'good'  => ['label' => 'Baik', 'ind' => 'ind-good'],
                                'minus' => ['label' => 'Ada Minus', 'ind' => 'ind-minus'],
                            ];
                            foreach ($condOptions as $cVal => $cMeta):
                                $isCondActive = $activeCond === $cVal;
                                $cTarget = $isCondActive ? '' : $cVal;
                            ?>
                                <a class="cond-chip<?= $isCondActive ? ' cond-active' : '' ?>"
                                   data-cond="<?= htmlspecialchars($cVal, ENT_QUOTES | ENT_XML1, 'UTF-8') ?>"
                                   href="<?= htmlspecialchars($buildFilterUrl(['cond' => $cTarget]), ENT_QUOTES | ENT_XML1, 'UTF-8') ?>">
                                    <span class="cond-indicator <?= htmlspecialchars($cMeta['ind'], ENT_QUOTES | ENT_XML1, 'UTF-8') ?>"></span>
                                    <span><?= htmlspecialchars($cMeta['label'], ENT_QUOTES | ENT_XML1, 'UTF-8') ?></span>
                                </a>
                            <?php endforeach; ?>
                        </div>
                    </div>

                    <!-- Urutkan Sort Dropdown -->
                    <div class="sort-container">
                        <span class="subfilter-label">URUTKAN:</span>
                        <form class="sort-select-wrapper" action="<?= url('/') ?>" method="get">
                            <?php if ($activeKeyword !== ''): ?>
                                <input type="hidden" name="keyword" value="<?= htmlspecialchars($activeKeyword, ENT_QUOTES | ENT_XML1, 'UTF-8') ?>" />
                            <?php endif; ?>
                            <?php if ($activeCategory > 0): ?>
                                <input type="hidden" name="category" value="<?= htmlspecialchars((string) $activeCategory, ENT_QUOTES | ENT_XML1, 'UTF-8') ?>" />
                            <?php endif; ?>
                            <?php if ($activeSize !== ''): ?>
                                <input type="hidden" name="size" value="<?= htmlspecialchars($activeSize, ENT_QUOTES | ENT_XML1, 'UTF-8') ?>" />
                            <?php endif; ?>
                            <?php if ($activeCond !== ''): ?>
                                <input type="hidden" name="cond" value="<?= htmlspecialchars($activeCond, ENT_QUOTES | ENT_XML1, 'UTF-8') ?>" />
                            <?php endif; ?>
                            <select class="sort-select" id="sort-select" name="sort">
                                <option value="newest"<?= $activeSort === 'newest' ? ' selected="selected"' : '' ?>>Paling Baru Diunggah</option>
                                <option value="price-low"<?= $activeSort === 'price-low' ? ' selected="selected"' : '' ?>>Harga Terendah</option>
                                <option value="price-high"<?= $activeSort === 'price-high' ? ' selected="selected"' : '' ?>>Harga Tertinggi</option>
                            </select>
                            <span class="material-symbols-outlined sort-arrow-icon">expand_more</span>
                        </form>
                    </div>
                </div>
            </section>

            <!-- Sub-bar Status Hasil -->
            <div class="results-subbar">
                <div class="results-count">
                    <span class="count-square"></span>
                    <span id="results-count-text">Menampilkan <?= htmlspecialchars((string) count($products), ENT_QUOTES | ENT_XML1, 'UTF-8') ?> dari <?= htmlspecialchars((string) $totalItems, ENT_QUOTES | ENT_XML1, 'UTF-8') ?> Harta Karun Terkurasi</span>
                </div>
            </div>

            <!-- Product Grid: 4 Kolom Desktop, 2 Kolom Mobile -->
            <div class="product-grid<?= empty($products) ? ' is-hidden' : '' ?>" id="product-grid">
                <?php foreach ($products as $product): ?>
                    <?php renderProductCard($product); ?>
                <?php endforeach; ?>
            </div>

            <!-- Tampilan Kosong (Empty State) -->
            <div class="empty-state-view<?= !empty($products) ? ' is-hidden' : '' ?>" id="empty-state-view">
                <div class="empty-state-content">
                    <div class="empty-state-icon-box">
                        <span class="material-symbols-outlined search-off-icon">search_off</span>
                    </div>
                    <span class="empty-badge-pill">KOSONG BRO &#8226; TIDAK ADA HASIL</span>
                    <h2 class="empty-title">WADUH! BARANG TIDAK DITEMUKAN</h2>
                    <p class="empty-desc">
                        Belum ada barang yang cocok dengan kata kunci atau kombinasi filtermu saat ini. Coba ubah kata kunci pencarian atau reset filter untuk melihat harta karun lainnya.
                    </p>
                    <div class="empty-actions">
                        <a class="btn-empty-reset" id="btn-reset-empty" href="<?= url('/') ?>">
                            RESET SEMUA FILTER
                        </a>
                    </div>
                </div>
            </div>

            <!-- Navigasi Halaman (Pagination) -->
            <nav class="pagination-nav" aria-label="Navigasi Halaman">
                <div class="pagination-info">
                    HALAMAN <?= htmlspecialchars((string) $currentPage, ENT_QUOTES | ENT_XML1, 'UTF-8') ?> DARI <?= htmlspecialchars((string) $totalPages, ENT_QUOTES | ENT_XML1, 'UTF-8') ?> &#8226; <span class="info-dim">TOTAL <?= htmlspecialchars((string) $totalItems, ENT_QUOTES | ENT_XML1, 'UTF-8') ?> HARTA KARUN</span>
                </div>
                <div class="pagination-controls">
                    <?php if ($currentPage > 1): ?>
                        <a class="page-btn-nav" href="<?= htmlspecialchars($buildFilterUrl(['page' => $currentPage - 1]), ENT_QUOTES | ENT_XML1, 'UTF-8') ?>">
                            <span class="material-symbols-outlined">chevron_left</span>
                            <span>SEBELUMNYA</span>
                        </a>
                    <?php else: ?>
                        <button type="button" class="page-btn-nav" disabled="disabled">
                            <span class="material-symbols-outlined">chevron_left</span>
                            <span>SEBELUMNYA</span>
                        </button>
                    <?php endif; ?>

                    <?php for ($p = 1; $p <= $totalPages; $p++): ?>
                        <a class="page-btn<?= $p === $currentPage ? ' page-active' : '' ?>"
                           href="<?= htmlspecialchars($buildFilterUrl(['page' => $p]), ENT_QUOTES | ENT_XML1, 'UTF-8') ?>">
                            <?= htmlspecialchars((string) $p, ENT_QUOTES | ENT_XML1, 'UTF-8') ?>
                        </a>
                    <?php endfor; ?>

                    <?php if ($currentPage < $totalPages): ?>
                        <a class="page-btn-nav page-btn-next" href="<?= htmlspecialchars($buildFilterUrl(['page' => $currentPage + 1]), ENT_QUOTES | ENT_XML1, 'UTF-8') ?>">
                            <span>SELANJUTNYA</span>
                            <span class="material-symbols-outlined">chevron_right</span>
                        </a>
                    <?php else: ?>
                        <button type="button" class="page-btn-nav page-btn-next" disabled="disabled">
                            <span>SELANJUTNYA</span>
                            <span class="material-symbols-outlined">chevron_right</span>
                        </button>
                    <?php endif; ?>
                </div>
            </nav>

            <!-- Strip Jaminan & Keamanan (Guarantee Callout Strip) -->
            <section class="guarantee-strip">
                <div class="guarantee-item">
                    <div class="guarantee-icon-box icon-box-yellow">
                        <span class="material-symbols-outlined">security</span>
                    </div>
                    <div>
                        <h4 class="guarantee-title">100% REKBER BATHRIFT</h4>
                        <p class="guarantee-desc">Uang pembeli hanya cair ke penjual setelah paket mendarat dan diverifikasi pembeli.</p>
                    </div>
                </div>

                <div class="guarantee-item">
                    <div class="guarantee-icon-box icon-box-pink">
                        <span class="material-symbols-outlined">verified_user</span>
                    </div>
                    <div>
                        <h4 class="guarantee-title">JAMINAN KEASLIAN</h4>
                        <p class="guarantee-desc">Foto detail tag, jahitan tunggal (single stitch), dan minus difoto transparan tanpa filter.</p>
                    </div>
                </div>

                <div class="guarantee-item">
                    <div class="guarantee-icon-box icon-box-blue">
                        <span class="material-symbols-outlined">handshake</span>
                    </div>
                    <div>
                        <h4 class="guarantee-title">FITUR NEGO TIPIS</h4>
                        <p class="guarantee-desc">Ajukan tawaran langsung ke seller. Tawar santai, deal tercapai langsung bungkus!</p>
                    </div>
                </div>
            </section>
        </div>

        <!-- Dialog Modal Nego Tipis -->
        <dialog class="nego-dialog" id="nego-modal">
            <div class="nego-modal-card">
                <div class="nego-header">
                    <div class="nego-title">
                        <span>&#127991;&#65039;</span>
                        <span>NEGO TIPIS BARANG</span>
                    </div>
                    <button type="button" class="nego-btn-close" id="btn-nego-close">&#10005;</button>
                </div>

                <div class="nego-product-preview">
                    <div class="nego-label-tag">PRODUK:</div>
                    <div class="nego-product-name" id="nego-product-name">Carhartt Detroit Jacket</div>
                    <div class="nego-original-price">
                        Harga Lapak: <strong id="nego-product-price">Rp 1.450.000</strong>
                    </div>
                </div>

                <div class="nego-input-group">
                    <label class="nego-input-label" for="nego-input-amount">TAWARAN HARGA KAMU (RP):</label>
                    <input class="nego-input-field" id="nego-input-amount" name="nego_amount" type="number" placeholder="cth: 1300000" />
                    <p class="nego-hint">* Tips: Seller rata-rata menerima nego dengan potongan 5% - 15%.</p>
                </div>

                <div class="nego-modal-actions">
                    <button type="button" class="btn-nego-submit" id="btn-nego-submit">
                        KIRIM TAWARAN &#10140;
                    </button>
                    <button type="button" class="btn-nego-cancel" id="btn-nego-cancel">
                        BATAL
                    </button>
                </div>
            </div>
        </dialog>

        <!-- Feedback Toast Banner Floating -->
        <div class="toast-container" id="action-toast">
            <div class="toast-box">
                <span class="material-symbols-outlined toast-icon">check_circle</span>
                <span class="toast-text" id="toast-message">BARANG DITAMBAHKAN!</span>
            </div>
        </div>
    </main>

    <!-- Komponen Footer BaThrift -->
    <?php require_once __DIR__ . '/../components/footer.php'; ?>

    <!-- JavaScript Interaktif DOM -->
    <script src="<?= url('/assets/js/katalog.js') ?>?v=<?= filemtime(__DIR__ . '/../../../assets/js/katalog.js') ?>"></script>
</body>
</html>
