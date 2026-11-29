<?php
echo '<?xml version="1.0" encoding="UTF-8"?>' . "\n";

require_once __DIR__ . '/../components/input.php';

$user = $model['user'] ?? [];
$store = $model['store'] ?? [];
$item = $model['item'] ?? [];
$categories = $model['categories'] ?? [];
$errors = $model['errors'] ?? [];

$isEdit = !empty($item['id']);
$pageTitle = $isEdit ? 'Edit Barang Kurasi - BaThrift' : 'Form Kurasi & Posting Barang - BaThrift';
$draftCode = $isEdit
    ? '#BTH-' . str_pad((string) $item['id'], 4, '0', STR_PAD_LEFT)
    : '#BTH-DRAFT';
$itemStatus = strtoupper((string) ($item['status'] ?? 'IN-REVIEW'));

$namaBarang = (string) ($item['name'] ?? '');
$selectedCategory = (string) ($item['category_id'] ?? '');
$selectedSize = (string) ($item['size'] ?? 'L');
$selectedCondition = (string) ($item['item_condition'] ?? ($item['condition'] ?? 'good'));
$catatanMinus = (string) ($item['defect_notes'] ?? '');
$hargaValue = (string) ($item['price'] ?? '0');
$isNego = isset($item['is_nego']) ? (bool) $item['is_nego'] : true;
$deskripsi = (string) ($item['description'] ?? '');

$hargaNumeric = (float) preg_replace('/[^0-9]/', '', $hargaValue);
$feeAmount = (int) round($hargaNumeric * 0.01);
$netAmount = (int) max(0, $hargaNumeric - $feeAmount);
$minNegoAmount = (int) round($hargaNumeric * 0.85);

$formatRp = static function (int $num): string {
    return 'Rp ' . number_format($num, 0, ',', '.');
};

$active_seller_menu = '';
?>
<!DOCTYPE html>
<html xmlns="http://www.w3.org/1999/xhtml" lang="id" xml:lang="id">

<head>
    <meta charset="UTF-8" />
    <meta name="viewport" content="width=device-width, initial-scale=1.0" />
    <title><?= htmlspecialchars($model['title'] ?? $pageTitle, ENT_QUOTES | ENT_XML1, 'UTF-8') ?></title>

    <!-- Google Fonts & Material Symbols -->
    <link rel="preconnect" href="https://fonts.googleapis.com" />
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin="crossorigin" />
    <link href="https://fonts.googleapis.com/css2?family=DM+Sans:ital,wght@0,400;0,500;0,700;1,400&amp;family=Space+Grotesk:wght@500;700;800&amp;display=swap" rel="stylesheet" />
    <link href="https://fonts.googleapis.com/css2?family=Material+Symbols+Outlined:wght,FILL@100..700,0..1&amp;display=swap" rel="stylesheet" />

    <!-- Pure Native Stylesheets (Neo-Brutalisme BaThrift) -->
    <link rel="stylesheet" href="<?= url('/assets/css/dashboard-toko.css') ?>" />
    <link rel="stylesheet" href="<?= url('/assets/css/form-barang.css') ?>" />
</head>

<body>
    <!-- Seller Sidebar (Reusable Component) -->
    <?php require __DIR__ . '/../components/seller-sidebar.php'; ?>

    <div class="seller-shell-main">
        <!-- Seller Topbar (Reusable Component) -->
        <?php require __DIR__ . '/../components/seller-topbar.php'; ?>

        <main class="seller-main-content">
            <div class="seller-container">

                <!-- TOP BREADCRUMB & HEADER STRIP -->
                <section class="form-header-block">
                    <nav class="form-breadcrumb" aria-label="Breadcrumb">
                        <a href="<?= url('/dashboard-toko') ?>">Dashboard Toko</a>
                        <span class="crumb-sep">/</span>
                        <a href="<?= url('/barang-saya') ?>">Barang Saya</a>
                        <span class="crumb-sep">/</span>
                        <span class="crumb-current"><?= $isEdit ? 'Edit Barang' : 'Tambah / Edit Barang' ?></span>
                    </nav>

                    <div class="form-title-row">
                        <div>
                            <h1 class="seller-page-title"><?= $isEdit ? 'EDIT BARANG KURASI' : 'FORM KURASI &amp; POSTING BARANG' ?></h1>
                            <p class="seller-page-desc">
                                Lengkapi data pakaian thrift atau streetwear vintage lapakmu. Detail akurat mempercepat verifikasi kurasi rekber pasar loak digital.
                            </p>
                        </div>

                        <div class="form-status-badges">
                            <span class="badge-draft-id">ID: <?= htmlspecialchars($draftCode, ENT_QUOTES | ENT_XML1, 'UTF-8') ?></span>
                            <span class="badge-draft-status">STATUS: <?= htmlspecialchars($itemStatus, ENT_QUOTES | ENT_XML1, 'UTF-8') ?></span>
                        </div>
                    </div>
                </section>

                <!-- NOTICE BANNER: NEO-BRUTALIST CALLOUT -->
                <section class="form-notice-banner" aria-label="Aturan Listing">
                    <div class="form-notice-left">
                        <div class="form-notice-icon">
                            <span class="material-symbols-outlined">lightbulb</span>
                        </div>
                        <div>
                            <h2 class="form-notice-title">ATURAN LISTING 1-OF-1 PIECE</h2>
                            <p class="form-notice-desc">
                                Stok thrift pakaian kurasi otomatis dikunci <strong>1 pcs</strong>. Foto wajib menampilkan tag kerah, wash-tag, dan detail minus/distressed secara jujur tanpa filter.
                            </p>
                        </div>
                    </div>
                    <span class="form-notice-tag">REKBER PROTECTION ACTIVE</span>
                </section>

                <!-- MAIN EDIT / CREATE FORM CONTAINER -->
                <form id="product-curate-form"
                      class="curate-form-card"
                      action="<?= url($isEdit ? '/barang-saya/update' : '/tambah-produk') ?>"
                      method="post"
                      enctype="multipart/form-data">
                    <?php if ($isEdit): ?>
                        <input type="hidden" name="item_id" value="<?= htmlspecialchars((string) $item['id'], ENT_QUOTES | ENT_XML1, 'UTF-8') ?>" />
                    <?php endif; ?>

                    <?php if (!empty($errors['general'])): ?>
                        <div class="validation-error-banner">
                            <span class="material-symbols-outlined">error</span>
                            <div>
                                <span class="verr-title">GAGAL MENYIMPAN PRODUK</span>
                                <p class="verr-desc"><?= htmlspecialchars((string) $errors['general'], ENT_QUOTES | ENT_XML1, 'UTF-8') ?></p>
                            </div>
                        </div>
                    <?php endif; ?>

                    <!-- ==========================================
                         SECTION 01: UPLOAD FOTO & KURASI VISUAL
                         ========================================== -->
                    <section class="curate-section">
                        <div class="curate-section-head">
                            <div class="curate-section-title-wrap">
                                <span class="curate-step-num">01</span>
                                <h2 class="curate-section-title">Foto Produk &amp; Detail Tag <span class="text-required">*</span></h2>
                            </div>
                            <span class="curate-section-hint">WAJIB MINIMAL 3 FOTO &#8226; MAX 8 FOTO</span>
                        </div>

                        <p class="curate-section-sub">
                            Upload foto beresolusi tajam tanpa filter studio berlebih. Wajib mencakup: <strong>Tampak Depan Penuh</strong>, <strong>Tag Merek / Wash-Tag</strong>, dan <strong>Detail Minus / Defect</strong> (jika ada). Format JPG/PNG, maksimal 5MB per file.
                        </p>

                        <!-- DROPZONE BOX -->
                        <div id="photo-dropzone" class="photo-dropzone" tabindex="0" role="button" aria-label="Pilih atau tarik foto produk">
                            <input id="product-photos-input"
                                   class="is-hidden"
                                   type="file"
                                   name="photos[]"
                                   accept="image/jpeg,image/png,image/webp"
                                   multiple="multiple" />
                            <div class="dropzone-icon-box">
                                <span class="material-symbols-outlined">add_a_photo</span>
                            </div>
                            <span class="dropzone-title">Drag &amp; Drop Foto Baju ke Sini Atau Klik untuk Jelajahi File</span>
                            <div class="dropzone-tags">
                                <span class="dz-tag dz-tag-muted">JPG / PNG / WEBP</span>
                                <span class="dz-tag dz-tag-pink">Maks 5MB / Gambar</span>
                                <span class="dz-tag dz-tag-blue">Ratio 1:1 Rekomendasi</span>
                            </div>
                        </div>

                        <?php if (!empty($errors['photos'])): ?>
                            <div class="input-error-box">
                                <span class="material-symbols-outlined">error</span>
                                <span><?= htmlspecialchars((string) $errors['photos'], ENT_QUOTES | ENT_XML1, 'UTF-8') ?></span>
                            </div>
                        <?php endif; ?>

                        <!-- PHOTO PREVIEW THUMBNAILS GRID -->
                        <!-- DATA: item_photos -->
                        <div id="photo-preview-grid" class="photo-grid">
                            <?php $existingPhotos = $item['photos'] ?? []; ?>
                            <!-- LOOP: item_photos -->
                            <?php foreach ($existingPhotos as $idx => $photo): ?>
                                <?php
                                $tagLabel = $idx === 0 ? 'FOTO UTAMA' : ($idx === 1 ? 'TAG MEREK' : 'DETAIL ITEM');
                                $tagClass = $idx === 0 ? 'photo-tag-yellow' : ($idx === 1 ? 'photo-tag-blue' : 'photo-tag-pink');
                                ?>
                                <div class="photo-slot-card">
                                    <?php if (!empty($photo['id'])): ?>
                                        <input type="hidden" name="kept_photo_ids[]" value="<?= htmlspecialchars((string) $photo['id'], ENT_QUOTES | ENT_XML1, 'UTF-8') ?>" />
                                    <?php endif; ?>
                                    <div class="photo-slot-media">
                                        <img src="<?= htmlspecialchars((string) ($photo['url'] ?? ''), ENT_QUOTES | ENT_XML1, 'UTF-8') ?>"
                                             alt="<?= htmlspecialchars((string) ($photo['name'] ?? 'Foto Produk'), ENT_QUOTES | ENT_XML1, 'UTF-8') ?>" />
                                        <span class="photo-slot-tag <?= $tagClass ?>"><?= $tagLabel ?></span>
                                        <button type="button" class="photo-remove-btn" title="Hapus Foto">
                                            <span class="material-symbols-outlined">close</span>
                                        </button>
                                    </div>
                                    <div class="photo-slot-meta">
                                        <span class="photo-file-name"><?= htmlspecialchars((string) ($photo['name'] ?? 'foto.jpg'), ENT_QUOTES | ENT_XML1, 'UTF-8') ?></span>
                                        <span class="photo-file-size"><?= htmlspecialchars((string) ($photo['size'] ?? '-'), ENT_QUOTES | ENT_XML1, 'UTF-8') ?></span>
                                    </div>
                                </div>
                            <?php endforeach; ?>

                            <!-- Empty Add Slot -->
                            <button type="button" id="btn-add-photo-slot" class="photo-add-slot">
                                <span class="photo-add-icon">
                                    <span class="material-symbols-outlined">add</span>
                                </span>
                                <span class="photo-add-title">+ Tambah Foto Lain</span>
                                <span class="photo-add-sub" id="photo-slot-counter">Slot <?= count($existingPhotos) + 1 ?> dari 8</span>
                            </button>
                        </div>
                    </section>

                    <!-- ==========================================
                         SECTION 02: IDENTITAS & SPESIFIKASI PAKAIAN
                         ========================================== -->
                    <section class="curate-section">
                        <div class="curate-section-head">
                            <div class="curate-section-title-wrap">
                                <span class="curate-step-num">02</span>
                                <h2 class="curate-section-title">Identitas &amp; Spesifikasi Pakaian <span class="text-required">*</span></h2>
                            </div>
                            <span class="curate-section-hint" id="sku-preview">SKU AUTO-GENERATED</span>
                        </div>

                        <?php
                        renderInput([
                            'id'          => 'input-nama-barang',
                            'name'        => 'nama_barang',
                            'label'       => 'NAMA LENGKAP BARANG / PRODUK',
                            'type'        => 'text',
                            'placeholder' => 'Contoh: Carhartt J97 Detroit Jacket Blanket-Lined Brown Desert 1999',
                            'value'       => $namaBarang,
                            'hint'        => strlen($namaBarang) . ' / 100 KARAKTER',
                            'required'    => true,
                            'error'       => $errors['nama_barang'] ?? '',
                        ]);
                        ?>
                        <p class="field-helper-note">
                            Gunakan format: [Brand] [Model/Jenis] [Detail/Warna] [Tahun/Era] (Maksimal 100 karakter).
                        </p>

                        <!-- 2 Columns Grid: Kategori & Ukuran -->
                        <div class="curate-grid-2">
                            <div class="form-group">
                                <div class="form-label-row">
                                    <label class="form-label" for="select-kategori">
                                        <span>KATEGORI PAKAIAN <span class="text-required">*</span></span>
                                    </label>
                                </div>
                                <div class="select-wrapper">
                                    <select id="select-kategori" name="category_id" class="form-select<?= !empty($errors['category_id']) ? ' input-error' : '' ?>" required="required">
                                        <option value="">-- Pilih Kategori Pakaian --</option>
                                        <?php foreach ($categories as $cat): ?>
                                            <option value="<?= htmlspecialchars((string) $cat['id'], ENT_QUOTES | ENT_XML1, 'UTF-8') ?>"
                                                <?= (string) $selectedCategory === (string) $cat['id'] ? 'selected="selected"' : '' ?>>
                                                <?= htmlspecialchars((string) $cat['name'], ENT_QUOTES | ENT_XML1, 'UTF-8') ?>
                                            </option>
                                        <?php endforeach; ?>
                                    </select>
                                    <span class="material-symbols-outlined select-chevron">expand_more</span>
                                </div>
                                <?php if (!empty($errors['category_id'])): ?>
                                    <div class="input-error-box">
                                        <span class="material-symbols-outlined">error</span>
                                        <span><?= htmlspecialchars((string) $errors['category_id'], ENT_QUOTES | ENT_XML1, 'UTF-8') ?></span>
                                    </div>
                                <?php endif; ?>
                                <span class="field-helper-sub">Pilih klasifikasi pasar loak yang relevan.</span>
                            </div>

                            <div class="form-group">
                                <div class="form-label-row">
                                    <label class="form-label" for="select-ukuran">
                                        <span>UKURAN (SIZE TAG &amp; PxL) <span class="text-required">*</span></span>
                                    </label>
                                </div>
                                <div class="select-wrapper">
                                    <select id="select-ukuran" name="size" class="form-select<?= !empty($errors['size']) ? ' input-error' : '' ?>" required="required">
                                        <option value="XS" <?= $selectedSize === 'XS' ? 'selected="selected"' : '' ?>>XS (Extra Small)</option>
                                        <option value="S" <?= $selectedSize === 'S' ? 'selected="selected"' : '' ?>>S (Panjang: 64cm, Lebar: 50cm)</option>
                                        <option value="M" <?= $selectedSize === 'M' ? 'selected="selected"' : '' ?>>M (Panjang: 67cm, Lebar: 54cm)</option>
                                        <option value="L" <?= $selectedSize === 'L' ? 'selected="selected"' : '' ?>>L (Panjang: 70cm, Lebar: 58cm)</option>
                                        <option value="XL" <?= $selectedSize === 'XL' ? 'selected="selected"' : '' ?>>XL (Panjang: 69cm, Lebar: 63cm)</option>
                                        <option value="XXL" <?= $selectedSize === 'XXL' ? 'selected="selected"' : '' ?>>XXL (Panjang: 74cm, Lebar: 68cm)</option>
                                        <option value="all_size" <?= $selectedSize === 'all_size' ? 'selected="selected"' : '' ?>>All Size / Free Size</option>
                                        <option value="other" <?= $selectedSize === 'other' ? 'selected="selected"' : '' ?>>Lainnya (Isi detail di deskripsi)</option>
                                    </select>
                                    <span class="material-symbols-outlined select-chevron">expand_more</span>
                                </div>
                                <?php if (!empty($errors['size'])): ?>
                                    <div class="input-error-box">
                                        <span class="material-symbols-outlined">error</span>
                                        <span><?= htmlspecialchars((string) $errors['size'], ENT_QUOTES | ENT_XML1, 'UTF-8') ?></span>
                                    </div>
                                <?php endif; ?>
                                <span class="field-helper-sub">Ukuran thrift vintage sering menyusut/melar. Wajib ukur manual PxL.</span>
                            </div>
                        </div>
                    </section>

                    <!-- ==========================================
                         SECTION 03: KONDISI & KELENGKAPAN FISIK
                         ========================================== -->
                    <section class="curate-section">
                        <div class="curate-section-head">
                            <div class="curate-section-title-wrap">
                                <span class="curate-step-num">03</span>
                                <h2 class="curate-section-title">Kondisi &amp; Kelengkapan Fisik <span class="text-required">*</span></h2>
                            </div>
                            <span class="curate-section-hint hint-pink">INDIKATOR GRADING PASAR LOAK</span>
                        </div>

                        <span class="form-label">TINGKAT KELAYAKAN PAKAIAN (GRADE KONDISI) <span class="text-required">*</span></span>

                        <div class="condition-grid" id="condition-radio-grid">
                            <!-- Grade A+ -->
                            <label class="condition-card<?= $selectedCondition === 'like_new' ? ' is-selected' : '' ?>">
                                <input class="is-hidden condition-radio"
                                       type="radio"
                                       name="kondisi_barang"
                                       value="like_new"
                                       <?= $selectedCondition === 'like_new' ? 'checked="checked"' : '' ?> />
                                <div class="condition-card-top">
                                    <span class="condition-dot"><span class="condition-dot-inner"></span></span>
                                    <span class="condition-badge badge-grade-a">GRADE A+ (9.5/10)</span>
                                </div>
                                <span class="condition-title">Seperti Baru (Like New)</span>
                                <p class="condition-desc">
                                    Tidak ada noda, tidak ada sobek, tag leher &amp; wash tag utuh, warna pekat seperti barang deadstock tanpa jejak pakai.
                                </p>
                            </label>

                            <!-- Grade B -->
                            <label class="condition-card<?= $selectedCondition === 'good' ? ' is-selected' : '' ?>">
                                <input class="is-hidden condition-radio"
                                       type="radio"
                                       name="kondisi_barang"
                                       value="good"
                                       <?= $selectedCondition === 'good' ? 'checked="checked"' : '' ?> />
                                <div class="condition-card-top">
                                    <span class="condition-dot"><span class="condition-dot-inner"></span></span>
                                    <span class="condition-badge badge-grade-b">GRADE B (8.5/10)</span>
                                </div>
                                <span class="condition-title">Baik (Good Condition)</span>
                                <p class="condition-desc">
                                    Pemakaian normal wajar barang thrift, warna aman, elastisitas rib masih kencang, tidak ada cacat yang merusak estetika.
                                </p>
                            </label>

                            <!-- Ada Minus -->
                            <label class="condition-card condition-card-defect<?= $selectedCondition === 'has_defects' ? ' is-selected' : '' ?>">
                                <input class="is-hidden condition-radio"
                                       type="radio"
                                       name="kondisi_barang"
                                       value="has_defects"
                                       <?= $selectedCondition === 'has_defects' ? 'checked="checked"' : '' ?> />
                                <div class="condition-card-top">
                                    <span class="condition-dot"><span class="condition-dot-inner"></span></span>
                                    <span class="condition-badge badge-grade-c">WAJIB RINCIKAN MINUS</span>
                                </div>
                                <span class="condition-title">Ada Minus (Distressed / Defect)</span>
                                <p class="condition-desc">
                                    Kondisi 7.0 - 8.0/10. Terdapat lubang pinhole, noda samar, pudar alami (faded), atau sobekan khas karakter vintage streetwear.
                                </p>
                                <span class="condition-selected-note">
                                    <span class="material-symbols-outlined">check_circle</span>
                                    <span>Status: Terpilih (Katalog Distressed)</span>
                                </span>
                            </label>
                        </div>

                        <?php if (!empty($errors['kondisi_barang'])): ?>
                            <div class="input-error-box">
                                <span class="material-symbols-outlined">error</span>
                                <span><?= htmlspecialchars((string) $errors['kondisi_barang'], ENT_QUOTES | ENT_XML1, 'UTF-8') ?></span>
                            </div>
                        <?php endif; ?>

                        <!-- DYNAMIC SECTION: CATATAN DETAIL MINUS -->
                        <div id="defect-detail-box" class="defect-callout-box<?= $selectedCondition === 'has_defects' ? '' : ' is-hidden' ?>">
                            <div class="defect-callout-head">
                                <div class="defect-callout-badges">
                                    <span class="defect-req-badge">WAJIB DIISI KARENA MEMILIH &#39;ADA MINUS&#39;</span>
                                    <span class="defect-transp-label">TRANSPARANSI KONDISI</span>
                                </div>
                                <span id="defect-char-counter" class="defect-char-counter"><?= strlen($catatanMinus) ?> / 300 KARAKTER</span>
                            </div>

                            <label class="form-label" for="textarea-catatan-minus">
                                CATATAN DETAIL MINUS / CACAT PAKAIAN <span class="text-required">*</span>
                            </label>
                            <textarea id="textarea-catatan-minus"
                                      name="catatan_minus"
                                      class="form-textarea<?= !empty($errors['catatan_minus']) ? ' input-error' : '' ?>"
                                      rows="3"
                                      maxlength="300"
                                      placeholder="Jelaskan posisi pinhole, noda, atau pudar secara spesifik agar pembeli yakin..."><?= htmlspecialchars($catatanMinus, ENT_QUOTES | ENT_XML1, 'UTF-8') ?></textarea>

                            <?php if (!empty($errors['catatan_minus'])): ?>
                                <div class="input-error-box">
                                    <span class="material-symbols-outlined">error</span>
                                    <span><?= htmlspecialchars((string) $errors['catatan_minus'], ENT_QUOTES | ENT_XML1, 'UTF-8') ?></span>
                                </div>
                            <?php endif; ?>

                            <div class="defect-tips-row">
                                <span class="material-symbols-outlined">verified_user</span>
                                <span>
                                    <strong>Tips Seller BaThrift:</strong> Penjelasan minus yang transparan melindungi dana kamu dari sengketa penahanan rekber saat pembeli menerima barang.
                                </span>
                            </div>
                        </div>
                    </section>

                    <!-- ==========================================
                         SECTION 04: HARGA, NEGO, & DESKRIPSI KURASI
                         ========================================== -->
                    <section class="curate-section">
                        <div class="curate-section-head">
                            <div class="curate-section-title-wrap">
                                <span class="curate-step-num">04</span>
                                <h2 class="curate-section-title">Harga, Nego, &amp; Deskripsi Kurasi <span class="text-required">*</span></h2>
                            </div>
                            <?php if (!empty($errors['deskripsi'])): ?>
                                <span class="curate-section-hint hint-error">MEMBUTUHKAN PERBAIKAN DESKRIPSI</span>
                            <?php endif; ?>
                        </div>

                        <div class="curate-grid-2">
                            <!-- Left: Harga Jual -->
                            <div class="price-column">
                                <?php
                                renderInput([
                                    'id'          => 'input-harga-jual',
                                    'name'        => 'harga',
                                    'label'       => 'HARGA JUAL NETTO (IDR)',
                                    'type'        => 'number',
                                    'prefix'      => 'RP',
                                    'placeholder' => '150000',
                                    'value'       => $hargaNumeric > 0 ? (string) $hargaNumeric : '',
                                    'required'    => true,
                                    'class'       => 'input-price-large',
                                    'error'       => $errors['harga'] ?? '',
                                ]);
                                ?>

                                <div class="escrow-breakdown-box">
                                    <div class="escrow-row">
                                        <span>Potongan Rekber Platform (1%):</span>
                                        <span id="escrow-fee-val" class="escrow-fee">- <?= htmlspecialchars($formatRp($feeAmount), ENT_QUOTES | ENT_XML1, 'UTF-8') ?></span>
                                    </div>
                                    <div class="escrow-row escrow-row-total">
                                        <span>Estimasi Dana Masuk Seller:</span>
                                        <span id="escrow-net-val" class="escrow-net"><?= htmlspecialchars($formatRp($netAmount), ENT_QUOTES | ENT_XML1, 'UTF-8') ?></span>
                                    </div>
                                </div>
                            </div>

                            <!-- Right: Fitur Nego Tipis -->
                            <div class="nego-box">
                                <div>
                                    <div class="nego-head">
                                        <span class="nego-title">FITUR &#34;NEGO TIPIS&#34; PASAR LOAK</span>
                                        <span class="nego-rec-badge">REKOMENDASI</span>
                                    </div>
                                    <p class="nego-desc">
                                        Izinkan calon pembeli mengajukan tawaran harga via live chat rekber. Sistem otomatis membatasi diskon maksimal agar tidak merugikan seller.
                                    </p>
                                </div>

                                <div class="nego-footer">
                                    <label class="nego-check-label" for="nego_toggle">
                                        <input id="nego_toggle"
                                               type="checkbox"
                                               name="is_nego"
                                               value="1"
                                               class="nego-checkbox"
                                               <?= $isNego ? 'checked="checked"' : '' ?> />
                                        <span>Aktifkan Nego (Maks 15%)</span>
                                    </label>
                                    <span id="nego-min-offer" class="nego-min-tag">Min. Tawaran: <?= htmlspecialchars($formatRp($minNegoAmount), ENT_QUOTES | ENT_XML1, 'UTF-8') ?></span>
                                </div>
                            </div>
                        </div>

                        <!-- Deskripsi Barang -->
                        <div class="form-group<?= !empty($errors['deskripsi']) ? ' has-error' : '' ?>">
                            <div class="form-label-row">
                                <label class="form-label" for="textarea-deskripsi">
                                    <span>DESKRIPSI LENGKAP &amp; HISTORI BARANG <span class="text-required">*</span></span>
                                </label>
                                <span id="desc-char-counter" class="desc-counter-pill<?= !empty($errors['deskripsi']) ? ' is-error' : '' ?>">
                                    <?= strlen($deskripsi) ?> / MINIMAL 60 KARAKTER
                                </span>
                            </div>

                            <div class="textarea-wrap">
                                <textarea id="textarea-deskripsi"
                                          name="deskripsi"
                                          class="form-textarea<?= !empty($errors['deskripsi']) ? ' input-error' : '' ?>"
                                          rows="4"
                                          required="required"
                                          placeholder="Ceritakan histori pakaian, detail bahan, ukuran PxL aktual, serta cara perawatan..."><?= htmlspecialchars($deskripsi, ENT_QUOTES | ENT_XML1, 'UTF-8') ?></textarea>
                            </div>

                            <?php if (!empty($errors['deskripsi'])): ?>
                                <div class="validation-error-banner">
                                    <span class="material-symbols-outlined">error</span>
                                    <div>
                                        <span class="verr-title">VALIDATION ERROR: DESKRIPSI KURANG LENGKAP!</span>
                                        <p class="verr-desc"><?= htmlspecialchars((string) $errors['deskripsi'], ENT_QUOTES | ENT_XML1, 'UTF-8') ?></p>
                                    </div>
                                </div>
                            <?php endif; ?>
                        </div>
                    </section>

                    <!-- BOTTOM FORM ACTIONS BAR -->
                    <div class="curate-actions-bar">
                        <a class="btn-form-cancel" href="<?= url('/barang-saya') ?>">
                            <span class="material-symbols-outlined">close</span>
                            <span>Batal &amp; Kembali</span>
                        </a>

                        <div class="curate-actions-right">
                            <?php if ($isEdit): ?>
                                <button type="submit"
                                        name="action_type"
                                        value="delete"
                                        id="btn-delete-item"
                                        class="btn-form-delete">
                                    <span class="material-symbols-outlined">delete</span>
                                    <span>Hapus Barang</span>
                                </button>
                            <?php else: ?>
                                <button type="submit" name="action_type" value="draft" class="btn-form-draft">
                                    <span class="material-symbols-outlined">draft</span>
                                    <span>Simpan Draf</span>
                                </button>
                            <?php endif; ?>

                            <button type="submit" name="action_type" value="publish" class="btn-form-submit">
                                <span class="material-symbols-outlined">verified</span>
                                <span><?= $isEdit ? 'Simpan Perubahan' : 'Simpan &amp; Publikasikan Baju' ?></span>
                            </button>
                        </div>
                    </div>
                </form>

                <!-- QUICK STATUS METADATA BARCODE CARD -->
                <section class="barcode-footer-card" aria-label="Verifikasi Kurasi Kilat">
                    <div class="barcode-left">
                        <div class="barcode-box" aria-hidden="true">
                            <span>|||||||||||||||||||||</span>
                            <span>BATHRIFT-ITEM-KURASI</span>
                        </div>
                        <div>
                            <h3 class="barcode-title">VERIFIKASI KURASI KILAT</h3>
                            <p class="barcode-desc">
                                Pakaian dengan status &#34;Ada Minus&#34; akan ditinjau moderator dalam 15-30 menit sebelum tayang di feed pasar loak.
                            </p>
                        </div>
                    </div>
                    <div class="barcode-right">
                        <span class="seller-dot seller-dot-green"></span>
                        <span>GATEWAY REKBER KILAT READY</span>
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

    <script src="<?= url('/assets/js/form-barang.js') ?>"></script>
</body>

</html>
