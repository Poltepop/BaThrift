<?php
echo '<?xml version="1.0" encoding="UTF-8"?>' . "\n";

// DATA: Variabel kontrol halaman & navigasi
$active_nav = 'akun';
$cart_count = (int) ($model['cart_count'] ?? 0);

// DATA: user (dummy fallback bila belum disuplai dari controller)
$user = $model['user'] ?? [
    'name'       => 'Dimas Ramadhan',
    'username'   => 'dimas_vintage',
    'created_at' => '2023-01-15',
    'status'     => 'TERVERIFIKASI'
];
$saldo = $model['saldo'] ?? 1450000;
$has_store = !empty($model['store'] ?? true);

// DATA: addresses (daftar alamat dari database)
$addresses = $model['addresses'] ?? [];
$errors = $model['errors'] ?? [];
$old = $model['old'] ?? [];
$success_message = $model['success'] ?? '';
$open_modal = !empty($errors);

// DATA: daftar kota & provinsi (format: "Kota, Provinsi")
$kota_list = [
    'Jakarta Barat, DKI Jakarta',
    'Jakarta Selatan, DKI Jakarta',
    'Jakarta Pusat, DKI Jakarta',
    'Jakarta Timur, DKI Jakarta',
    'Jakarta Utara, DKI Jakarta',
    'Bandung, Jawa Barat',
    'Surabaya, Jawa Timur',
    'Yogyakarta, DI Yogyakarta',
    'Semarang, Jawa Tengah',
    'Denpasar, Bali',
    'Medan, Sumatera Utara',
];

$old_id = $old['address_id'] ?? '';
$old_label = $old['label_alamat'] ?? '';
$old_penerima = $old['nama_penerima'] ?? '';
$old_no_wa = $old['no_wa'] ?? '';
$old_kota = $old['kota_kecamatan'] ?? '';
$old_kode_pos = $old['kode_pos'] ?? '';
$old_alamat = $old['alamat_lengkap'] ?? '';
$old_is_utama = ($old['is_utama'] ?? '0') === '1';

$total_addresses = count($addresses);
$initials = function_exists('getInitials')
    ? getInitials($user['name'] ?? 'DR')
    : 'DR';
$saldo_formatted = function_exists('formatRupiah')
    ? formatRupiah($saldo)
    : 'Rp 1.450.000';
$member_year = !empty($user['created_at'])
    ? date('Y', strtotime($user['created_at']))
    : '2023';
?>
<!DOCTYPE html>
<html xmlns="http://www.w3.org/1999/xhtml" lang="id" xml:lang="id">

<head>
    <meta charset="UTF-8" />
    <meta name="viewport" content="width=device-width, initial-scale=1.0" />
    <title><?= htmlspecialchars($model['title'] ?? 'Daftar Alamat Pengiriman - BaThrift', ENT_QUOTES | ENT_XML1, 'UTF-8') ?></title>

    <!-- Google Fonts & Icons -->
    <link rel="preconnect" href="https://fonts.googleapis.com" />
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin="crossorigin" />
    <link href="https://fonts.googleapis.com/css2?family=DM+Sans:ital,wght@0,400;0,500;0,700;1,400&amp;family=Space+Grotesk:wght@500;700;800&amp;display=swap" rel="stylesheet" />
    <link href="https://fonts.googleapis.com/css2?family=Material+Symbols+Outlined:wght,FILL@100..700,0..1&amp;display=swap" rel="stylesheet" />

    <!-- Pure Native Stylesheets (Neo-Brutalisme BaThrift) -->
    <link rel="stylesheet" href="<?= url('/assets/css/katalog.css') ?>" />
    <link rel="stylesheet" href="<?= url('/assets/css/profil.css') ?>" />
    <link rel="stylesheet" href="<?= url('/assets/css/daftar-alamat.css') ?>" />
</head>

<body>
    <!-- Komponen Header BaThrift (Reusable) -->
    <?php require __DIR__ . '/../components/header.php'; ?>

    <!-- Konten Utama Daftar Alamat -->
    <main class="profil-main">
        <div class="profil-wrapper alamat-wrapper">
            <!-- Top Breadcrumb & Page Header -->
            <div class="profil-header-section">
                <div class="profil-breadcrumbs">
                    <span class="badge-breadcrumb">
                        <span class="material-symbols-outlined">location_on</span>
                        <span>#AKUN-SAYA &#8226; BUKU ALAMAT</span>
                    </span>
                    <span class="breadcrumb-trail">/ PENGIRIMAN &amp; LOGISTIK P2P</span>
                </div>

                <div class="profil-title-row">
                    <div>
                        <h1 class="profil-title">DAFTAR ALAMAT PENGIRIMAN</h1>
                        <p class="profil-subtitle">
                            Kelola alamat tujuan pengiriman, detail patokan kurir, dan alamat utama untuk transaksi P2P BaThrift.
                        </p>
                    </div>
                    <div class="badge-kyc-status">
                        <span class="kyc-pulse-dot"></span>
                        <span class="kyc-text"><?= htmlspecialchars($user['status'] ?? 'ACTIVE', ENT_QUOTES | ENT_XML1, 'UTF-8') ?></span>
                    </div>
                </div>
            </div>

            <!-- Top Breadcrumb Ticker Bar -->
            <div class="alamat-ticker-bar">
                <div class="alamat-ticker-left">
                    <span class="alamat-ticker-square"></span>
                    <span class="alamat-ticker-muted">#AKUN-SAYA</span>
                    <span>&#8226;</span>
                    <span class="alamat-ticker-bold">BUKU ALAMAT &amp; LOGISTIK P2P</span>
                </div>
                <div class="alamat-ticker-right">
                    <span class="alamat-courier-pill">
                        <span class="material-symbols-outlined">local_shipping</span>
                        <span>JNE &#8226; J&amp;T &#8226; SICEPAT &#8226; GOSEND</span>
                    </span>
                    <span class="alamat-status-pill" id="alamat-status-pill">STATUS: <?= htmlspecialchars((string)$total_addresses, ENT_QUOTES | ENT_XML1, 'UTF-8') ?> ALAMAT AKTIF</span>
                </div>
            </div>

            <!-- Main Layout: Sidebar Kiri + Konten Kanan -->
            <div class="profil-content-grid">
                <!-- LEFT SIDEBAR -->
                <?php
                $active_sidebar = 'alamat';
                $sidebar_help = [
                    'variant' => 'tips',
                    'icon'    => 'local_shipping',
                    'title'   => 'TIPS ONGKIR CEPAT',
                    'desc'    => 'Gunakan patokan detail & pastikan titik maps sesuai agar kurir sameday (GoSend / GrabExpress) bisa langsung sampai tanpa salah gang.',
                ];
                require __DIR__ . '/../components/account-sidebar.php';
                ?>

                <!-- RIGHT MAIN CONTENT: Manajemen Alamat -->
                <section class="alamat-main-col" aria-label="Daftar Alamat Pengiriman">
                    <!-- Header Section Card -->
                    <div class="alamat-header-card">
                        <div class="alamat-header-top">
                            <div>
                                <div class="alamat-hero-badge">LOGISTIK STREETWEAR &#8226; P2P ESCROW</div>
                                <h1 class="alamat-hero-title">DAFTAR ALAMAT PENGIRIMAN</h1>
                                <p class="alamat-hero-desc">
                                    Kelola alamat kirim untuk transaksi P2P, kalkulasi ongkos kirim otomatis kurir, dan lokasi drop-off seller lapak thrift Anda.
                                </p>
                            </div>
                            <div class="alamat-counter-tag">
                                <span class="material-symbols-outlined">pin_drop</span>
                                <span id="alamat-count-text"><?= htmlspecialchars((string)$total_addresses, ENT_QUOTES | ENT_XML1, 'UTF-8') ?> Alamat Tersimpan</span>
                            </div>
                        </div>

                        <!-- Action & Search Bar -->
                        <div class="alamat-action-bar">
                            <div class="alamat-search-box">
                                <span class="material-symbols-outlined alamat-search-icon">search</span>
                                <input id="alamat-search-input" class="alamat-search-input" type="text" placeholder="Cari alamat, kecamatan, atau nama penerima..." />
                            </div>
                            <button type="button" class="btn-tambah-alamat" id="btn-tambah-alamat">
                                <span class="material-symbols-outlined">add_circle</span>
                                <span>+ TAMBAH ALAMAT BARU</span>
                            </button>
                        </div>
                    </div>

                    <!-- ADDRESS LIST -->
                    <!-- LOOP: addresses -->
                    <div class="alamat-list" id="alamat-list">
                        <?php if (empty($addresses)): ?>
                            <div class="alamat-empty-state" id="alamat-empty-initial">
                                <span class="material-symbols-outlined">location_off</span>
                                <p>Belum ada alamat pengiriman tersimpan. Klik "+ TAMBAH ALAMAT BARU" untuk menambahkan alamat.</p>
                            </div>
                        <?php else: ?>
                            <?php foreach ($addresses as $addr): ?>
                            <article class="alamat-card"
                                     data-address-id="<?= htmlspecialchars((string)$addr['id'], ENT_QUOTES | ENT_XML1, 'UTF-8') ?>"
                                     data-search="<?= htmlspecialchars(strtolower($addr['label'] . ' ' . $addr['penerima'] . ' ' . $addr['alamat'] . ' ' . $addr['kota']), ENT_QUOTES | ENT_XML1, 'UTF-8') ?>"
                                     data-label="<?= htmlspecialchars($addr['label'], ENT_QUOTES | ENT_XML1, 'UTF-8') ?>"
                                     data-penerima="<?= htmlspecialchars($addr['penerima'], ENT_QUOTES | ENT_XML1, 'UTF-8') ?>"
                                     data-telepon="<?= htmlspecialchars(preg_replace('/[^0-9]/', '', $addr['telepon']), ENT_QUOTES | ENT_XML1, 'UTF-8') ?>"
                                     data-kota-kec="<?= htmlspecialchars($addr['kota_kec'], ENT_QUOTES | ENT_XML1, 'UTF-8') ?>"
                                     data-kode-pos="<?= htmlspecialchars($addr['kode_pos'], ENT_QUOTES | ENT_XML1, 'UTF-8') ?>"
                                     data-alamat="<?= htmlspecialchars($addr['alamat'], ENT_QUOTES | ENT_XML1, 'UTF-8') ?>"
                                     data-patokan="<?= htmlspecialchars($addr['patokan'], ENT_QUOTES | ENT_XML1, 'UTF-8') ?>"
                                     data-utama="<?= $addr['is_utama'] ? '1' : '0' ?>">

                                <?php if (!empty($addr['is_utama'])): ?>
                                    <div class="alamat-corner-ribbon-wrap">
                                        <div class="alamat-corner-ribbon">UTAMA</div>
                                    </div>
                                <?php endif; ?>

                                <!-- Badges Row -->
                                <div class="alamat-badges-row <?= !empty($addr['is_utama']) ? 'has-ribbon' : '' ?>">
                                    <?php foreach ($addr['badges'] as $badge): ?>
                                        <span class="alamat-badge alamat-badge-<?= htmlspecialchars($badge['variant'], ENT_QUOTES | ENT_XML1, 'UTF-8') ?>">
                                            <?php if (!empty($badge['icon'])): ?>
                                                <span class="material-symbols-outlined"><?= htmlspecialchars($badge['icon'], ENT_QUOTES | ENT_XML1, 'UTF-8') ?></span>
                                            <?php endif; ?>
                                            <span><?= htmlspecialchars($badge['text'], ENT_QUOTES | ENT_XML1, 'UTF-8') ?></span>
                                        </span>
                                    <?php endforeach; ?>
                                </div>

                                <!-- Header Info -->
                                <div class="alamat-card-head">
                                    <div class="alamat-card-title-group">
                                        <h2 class="alamat-card-title"><?= htmlspecialchars($addr['label'], ENT_QUOTES | ENT_XML1, 'UTF-8') ?></h2>
                                        <span class="alamat-card-recipient">| <?= htmlspecialchars($addr['penerima'], ENT_QUOTES | ENT_XML1, 'UTF-8') ?></span>
                                    </div>
                                    <div class="alamat-card-contact">
                                        <span class="alamat-card-phone"><?= htmlspecialchars($addr['telepon'], ENT_QUOTES | ENT_XML1, 'UTF-8') ?></span>
                                        <?php if (!empty($addr['wa_aktif'])): ?>
                                            <span class="alamat-wa-tag">
                                                <span class="material-symbols-outlined">chat</span>
                                                <span>WhatsApp Aktif</span>
                                            </span>
                                        <?php endif; ?>
                                    </div>
                                </div>

                                <!-- Address Text & Metadata -->
                                <div class="alamat-card-body">
                                    <div class="alamat-card-text-col">
                                        <p class="alamat-full-text"><?= htmlspecialchars($addr['alamat'], ENT_QUOTES | ENT_XML1, 'UTF-8') ?></p>
                                        <?php if (!empty($addr['patokan'])): ?>
                                            <div class="alamat-patokan-box">
                                                <span class="material-symbols-outlined patokan-icon-<?= htmlspecialchars($addr['patokan_tone'], ENT_QUOTES | ENT_XML1, 'UTF-8') ?>"><?= htmlspecialchars($addr['patokan_icon'], ENT_QUOTES | ENT_XML1, 'UTF-8') ?></span>
                                                <div class="alamat-patokan-text">
                                                    <strong><?= htmlspecialchars($addr['patokan_label'], ENT_QUOTES | ENT_XML1, 'UTF-8') ?></strong>
                                                    <?= htmlspecialchars($addr['patokan'], ENT_QUOTES | ENT_XML1, 'UTF-8') ?>
                                                </div>
                                            </div>
                                        <?php endif; ?>
                                    </div>

                                    <!-- Location Metadata Mini-Table -->
                                    <div class="alamat-meta-box">
                                        <div class="alamat-meta-rows">
                                            <div class="alamat-meta-row">
                                                <span class="alamat-meta-key">KOTA:</span>
                                                <span class="alamat-meta-val"><?= htmlspecialchars($addr['kota'], ENT_QUOTES | ENT_XML1, 'UTF-8') ?></span>
                                            </div>
                                            <div class="alamat-meta-row">
                                                <span class="alamat-meta-key">KODE POS:</span>
                                                <span class="alamat-meta-val"><?= htmlspecialchars($addr['kode_pos'], ENT_QUOTES | ENT_XML1, 'UTF-8') ?></span>
                                            </div>
                                            <div class="alamat-meta-row">
                                                <span class="alamat-meta-key"><?= htmlspecialchars($addr['meta_label'], ENT_QUOTES | ENT_XML1, 'UTF-8') ?></span>
                                                <span class="alamat-meta-val meta-tone-<?= htmlspecialchars($addr['meta_tone'], ENT_QUOTES | ENT_XML1, 'UTF-8') ?>"><?= htmlspecialchars($addr['meta_value'], ENT_QUOTES | ENT_XML1, 'UTF-8') ?></span>
                                            </div>
                                        </div>
                                        <?php if (!empty($addr['geo_coords'])): ?>
                                            <div class="alamat-geo-coords">
                                                GEO-COORDS: <?= htmlspecialchars($addr['geo_coords'], ENT_QUOTES | ENT_XML1, 'UTF-8') ?>
                                            </div>
                                        <?php endif; ?>
                                    </div>
                                </div>

                                <!-- Actions Row -->
                                <div class="alamat-card-actions">
                                    <?php if (!empty($addr['is_utama'])): ?>
                                        <div class="alamat-default-pill">
                                            <span class="material-symbols-outlined">check_box</span>
                                            <span>Alamat Pengiriman Default</span>
                                        </div>
                                    <?php elseif (!empty($addr['catatan_bawah'])): ?>
                                        <span class="alamat-origin-note">
                                            <span class="material-symbols-outlined">info</span>
                                            <span><?= htmlspecialchars($addr['catatan_bawah'], ENT_QUOTES | ENT_XML1, 'UTF-8') ?></span>
                                        </span>
                                    <?php else: ?>
                                        <form action="<?= url('/set-utama-alamat') ?>" method="post">
                                            <input type="hidden" name="address_id" value="<?= htmlspecialchars((string)$addr['id'], ENT_QUOTES | ENT_XML1, 'UTF-8') ?>" />
                                            <button type="submit" class="btn-set-utama">
                                                <span class="material-symbols-outlined">radio_button_unchecked</span>
                                                <span>Jadikan Alamat Utama</span>
                                            </button>
                                        </form>
                                    <?php endif; ?>

                                    <div class="alamat-action-btns">
                                        <button type="button" class="btn-ubah-alamat">
                                            <span class="material-symbols-outlined">edit</span>
                                            <span>Ubah</span>
                                        </button>
                                        <?php if (!empty($addr['is_utama'])): ?>
                                            <button type="button" class="btn-locked-utama" disabled="disabled" title="Alamat default tidak dapat dihapus. Jadikan alamat lain sebagai default terlebih dahulu.">
                                                Utama (Terkunci)
                                            </button>
                                        <?php else: ?>
                                            <button type="button" class="btn-hapus-alamat">
                                                <span class="material-symbols-outlined">delete</span>
                                                <span>Hapus</span>
                                            </button>
                                        <?php endif; ?>
                                    </div>
                                </div>
                            </article>
                        <?php endforeach; ?>
                        <?php endif; ?>
                    </div>

                    <!-- Empty search state -->
                    <div class="alamat-empty-state is-hidden" id="alamat-empty-state">
                        <span class="material-symbols-outlined">location_off</span>
                        <p>Tidak ada alamat yang cocok dengan pencarian Anda.</p>
                    </div>

                    <!-- Courier Integration Partner Footer Strip -->
                    <div class="courier-sync-strip">
                        <div class="courier-sync-left">
                            <span class="material-symbols-outlined courier-sync-icon">sync_alt</span>
                            <div>
                                <div class="courier-sync-title">SINKRONISASI API LOGISTIK AKTIF</div>
                                <div class="courier-sync-desc">Ongkir dihitung real-time berdasarkan titik koordinat dan berat volumetrik streetwear.</div>
                            </div>
                        </div>
                        <div class="courier-sync-tags">
                            <span class="courier-tag">JNE REG/YES</span>
                            <span class="courier-tag">SICEPAT</span>
                            <span class="courier-tag">GOSEND</span>
                        </div>
                    </div>
                </section>
            </div>
        </div>

        <!-- NEO-BRUTALIST MODAL: TAMBAH / UBAH ALAMAT PENGIRIMAN -->
        <div class="alamat-modal-overlay<?= $open_modal ? '' : ' is-hidden' ?>" id="modal-tambah-alamat">
            <div class="alamat-modal-card">
                <div class="alamat-modal-top-strip"></div>

                <!-- Modal Header -->
                <div class="alamat-modal-header">
                    <div>
                        <div class="alamat-modal-badge">FORM LOGISTIK P2P</div>
                        <h2 class="alamat-modal-title" id="modal-alamat-title">TAMBAH / UBAH ALAMAT PENGIRIMAN</h2>
                        <p class="alamat-modal-subtitle">
                            Pastikan alamat presisi agar kurir instan &amp; reguler tidak salah alamat atau tersasar di gang.
                        </p>
                    </div>
                    <button type="button" class="btn-modal-close" id="btn-close-modal-alamat" title="Tutup Form">&#10005;</button>
                </div>

                <!-- Modal Form Body -->
                <form class="alamat-modal-form" id="form-alamat" action="<?= url('/add-alamat') ?>" method="post">
                    <input type="hidden" id="alamat-id-input" name="address_id" value="<?= htmlspecialchars($old_id, ENT_QUOTES | ENT_XML1, 'UTF-8') ?>" />

                    <!-- Field 1: Label Alamat -->
                    <div class="form-group">
                        <div class="form-label-row">
                            <label class="form-label" for="input-label-alamat">
                                Label Alamat <span class="text-required">*</span>
                                <span class="label-hint-inline">(contoh: Rumah, Kantor, Kos, Studio)</span>
                            </label>
                        </div>
                        <input id="input-label-alamat" class="form-input" name="label_alamat" type="text" required="required" placeholder="Contoh: Rumah Utama / Kost Senayan / Studio Thrift" value="<?= htmlspecialchars($old_label, ENT_QUOTES | ENT_XML1, 'UTF-8') ?>" />
                        <?php if (!empty($errors['label_alamat'])): ?>
                            <div class="input-error-box">
                                <span class="material-symbols-outlined icon-fill">error</span>
                                <span class="error-text"><?= htmlspecialchars($errors['label_alamat'], ENT_QUOTES | ENT_XML1, 'UTF-8') ?></span>
                            </div>
                        <?php endif; ?>
                    </div>

                    <!-- Field 2 & 3: Penerima & WhatsApp Phone -->
                    <div class="form-grid-2">
                        <div class="form-group">
                            <div class="form-label-row">
                                <label class="form-label" for="input-nama-penerima">Nama Penerima <span class="text-required">*</span></label>
                            </div>
                            <input id="input-nama-penerima" class="form-input" name="nama_penerima" type="text" required="required" placeholder="Nama Lengkap Penerima Paket" value="<?= htmlspecialchars($old_penerima, ENT_QUOTES | ENT_XML1, 'UTF-8') ?>" />
                            <?php if (!empty($errors['nama_penerima'])): ?>
                                <div class="input-error-box">
                                    <span class="material-symbols-outlined icon-fill">error</span>
                                    <span class="error-text"><?= htmlspecialchars($errors['nama_penerima'], ENT_QUOTES | ENT_XML1, 'UTF-8') ?></span>
                                </div>
                            <?php endif; ?>
                        </div>
                        <div class="form-group">
                            <div class="form-label-row">
                                <label class="form-label" for="input-no-wa">Nomor WhatsApp / HP <span class="text-required">*</span></label>
                            </div>
                            <div class="alamat-phone-group">
                                <span class="alamat-phone-prefix">+62</span>
                                <input id="input-no-wa" class="form-input alamat-phone-input" name="no_wa" type="tel" required="required" placeholder="812-3456-7890" value="<?= htmlspecialchars($old_no_wa, ENT_QUOTES | ENT_XML1, 'UTF-8') ?>" />
                            </div>
                            <span class="label-hint">Kurir akan mengirim notifikasi drop via WhatsApp ini.</span>
                            <?php if (!empty($errors['no_wa'])): ?>
                                <div class="input-error-box">
                                    <span class="material-symbols-outlined icon-fill">error</span>
                                    <span class="error-text"><?= htmlspecialchars($errors['no_wa'], ENT_QUOTES | ENT_XML1, 'UTF-8') ?></span>
                                </div>
                            <?php endif; ?>
                        </div>
                    </div>

                    <!-- Field 4 & 5: Kota/Kecamatan & Kode Pos -->
                    <div class="alamat-grid-3">
                        <div class="form-group alamat-col-span-2">
                            <div class="form-label-row">
                                <label class="form-label" for="input-kota-kec">Kota &amp; Provinsi <span class="text-required">*</span></label>
                            </div>
                            <div class="form-select-wrapper">
                                <select id="input-kota-kec" class="form-select" name="kota_kecamatan" required="required">
                                    <option value="" disabled="disabled"<?php if ($old_kota === ''): ?> selected="selected"<?php endif; ?>>Pilih Kota &amp; Provinsi...</option>
                                    <?php foreach ($kota_list as $kota): ?>
                                        <option value="<?= htmlspecialchars($kota, ENT_QUOTES | ENT_XML1, 'UTF-8') ?>"<?php if ($old_kota === $kota): ?> selected="selected"<?php endif; ?>>
                                            <?= htmlspecialchars($kota, ENT_QUOTES | ENT_XML1, 'UTF-8') ?>
                                        </option>
                                    <?php endforeach; ?>
                                </select>
                                <span class="material-symbols-outlined select-arrow">expand_more</span>
                            </div>
                            <?php if (!empty($errors['kota_kecamatan'])): ?>
                                <div class="input-error-box">
                                    <span class="material-symbols-outlined icon-fill">error</span>
                                    <span class="error-text"><?= htmlspecialchars($errors['kota_kecamatan'], ENT_QUOTES | ENT_XML1, 'UTF-8') ?></span>
                                </div>
                            <?php endif; ?>
                        </div>
                        <div class="form-group">
                            <div class="form-label-row">
                                <label class="form-label" for="input-kode-pos">Kode Pos <span class="text-required">*</span></label>
                            </div>
                            <input id="input-kode-pos" class="form-input alamat-mono-input" name="kode_pos" type="text" required="required" placeholder="12820" value="<?= htmlspecialchars($old_kode_pos, ENT_QUOTES | ENT_XML1, 'UTF-8') ?>" />
                            <?php if (!empty($errors['kode_pos'])): ?>
                                <div class="input-error-box">
                                    <span class="material-symbols-outlined icon-fill">error</span>
                                    <span class="error-text"><?= htmlspecialchars($errors['kode_pos'], ENT_QUOTES | ENT_XML1, 'UTF-8') ?></span>
                                </div>
                            <?php endif; ?>
                        </div>
                    </div>

                    <!-- Field 6: Alamat Lengkap & Patokan -->
                    <div class="form-group">
                        <div class="form-label-row">
                            <label class="form-label" for="input-alamat-lengkap">Alamat Lengkap &amp; Nomor Bangunan <span class="text-required">*</span></label>
                        </div>
                        <textarea id="input-alamat-lengkap" class="form-textarea" name="alamat_lengkap" rows="3" required="required" placeholder="Nama jalan, nomor rumah, RT/RW, kelurahan, kecamatan, blok atau nomor unit kamar kos..."><?= htmlspecialchars($old_alamat, ENT_QUOTES | ENT_XML1, 'UTF-8') ?></textarea>
                        <?php if (!empty($errors['alamat_lengkap'])): ?>
                            <div class="input-error-box">
                                <span class="material-symbols-outlined icon-fill">error</span>
                                <span class="error-text"><?= htmlspecialchars($errors['alamat_lengkap'], ENT_QUOTES | ENT_XML1, 'UTF-8') ?></span>
                            </div>
                        <?php endif; ?>
                    </div>

                    <div class="form-group">
                        <div class="form-label-row">
                            <label class="form-label" for="input-patokan">Catatan Driver / Patokan Kurir (Opsional)</label>
                        </div>
                        <input id="input-patokan" class="form-input" name="patokan" type="text" placeholder="Contoh: Pagar besi hitam, cat tembok abu-abu, seberang warung Madura..." value="" />
                    </div>

                    <!-- Checkbox: Jadikan Utama -->
                    <div class="alamat-checkbox-box">
                        <label class="alamat-checkbox-label" for="input-is-utama">
                            <input id="input-is-utama" class="alamat-checkbox-input" name="is_utama" type="checkbox" value="1"<?php if ($old_is_utama): ?> checked="checked"<?php endif; ?> />
                            <span>Jadikan sebagai Alamat Utama pengiriman &amp; penagihan BaThrift</span>
                        </label>
                    </div>

                    <!-- Modal Footer Actions -->
                    <div class="alamat-modal-footer">
                        <button type="button" class="btn-modal-cancel" id="btn-batal-modal-alamat">BATAL</button>
                        <button type="submit" class="btn-modal-save" id="btn-simpan-modal-alamat">
                            <span class="material-symbols-outlined">save</span>
                            <span>SIMPAN ALAMAT</span>
                        </button>
                    </div>
                </form>
            </div>
        </div>

        <!-- Toast Feedback Banner -->
        <div class="toast-success-banner" id="toast-success" data-toast="<?= htmlspecialchars($success_message, ENT_QUOTES | ENT_XML1, 'UTF-8') ?>">
            <div class="toast-success-box">
                <span class="material-symbols-outlined">check_circle</span>
                <span id="toast-message">ALAMAT PENGIRIMAN BERHASIL DISIMPAN!</span>
            </div>
        </div>

        <!-- Modal Dialog Konfirmasi Hapus Alamat Neo-Brutalist -->
        <div class="logout-confirm-overlay is-hidden" id="delete-confirm-overlay">
            <div class="logout-confirm-card">
                <div class="logout-confirm-header">
                    <span class="material-symbols-outlined icon-logout-warning">delete</span>
                    <span class="logout-confirm-title">KONFIRMASI HAPUS ALAMAT</span>
                </div>
                <p class="logout-confirm-message">
                    Apakah Anda yakin ingin menghapus alamat <strong id="delete-confirm-label">ini</strong>? Tindakan ini tidak dapat dibatalkan.
                </p>
                <form class="logout-confirm-actions" id="form-delete-alamat" action="<?= url('/delete-alamat') ?>" method="post">
                    <input type="hidden" id="delete-address-id" name="address_id" value="" />
                    <button type="button" class="btn-logout-cancel" id="btn-cancel-delete">BATAL</button>
                    <button type="submit" class="btn-logout-confirm" id="btn-confirm-delete">
                        <span class="material-symbols-outlined">delete</span>
                        <span>YA, HAPUS</span>
                    </button>
                </form>
            </div>
        </div>

        <!-- Modal Dialog Konfirmasi Logout Neo-Brutalist -->
        <div class="logout-confirm-overlay is-hidden" id="logout-confirm-overlay">
            <div class="logout-confirm-card">
                <div class="logout-confirm-header">
                    <span class="material-symbols-outlined icon-logout-warning">logout</span>
                    <span class="logout-confirm-title">KONFIRMASI KELUAR</span>
                </div>
                <p class="logout-confirm-message">
                    Apakah Anda yakin ingin keluar dari akun BaThrift? Anda perlu masuk kembali untuk mengakses keranjang dan etalase toko.
                </p>
                <div class="logout-confirm-actions">
                    <button type="button" class="btn-logout-cancel" id="btn-cancel-logout">BATAL</button>
                    <a class="btn-logout-confirm" id="btn-confirm-logout" href="<?= url('/logout') ?>">
                        <span class="material-symbols-outlined">check</span>
                        <span>YA, KELUAR</span>
                    </a>
                </div>
            </div>
        </div>
    </main>

    <!-- Komponen Footer BaThrift (Reusable) -->
    <?php require __DIR__ . '/../components/footer.php'; ?>

    <!-- JavaScript Interaktif DOM -->
    <script src="<?= url('/assets/js/daftar-alamat.js') ?>"></script>
</body>

</html>
