<?php
// app/View/components/seller-sidebar.php
// Reusable Seller Center Sidebar Component untuk BaThrift (XHTML5 Valid)

/**
 * @var string|null $active_seller_menu Active menu ('dashboard', 'barang-saya', 'pesanan-masuk', 'daftar-pembeli', 'pengaturan-toko')
 */
$active_seller_menu = $active_seller_menu ?? 'dashboard';
$sidebar_store = $store ?? ($model['store'] ?? []);
$sidebar_incoming = (int) ($orderStats['incoming_count'] ?? ($model['orderStats']['incoming_count'] ?? 0));
$store_name_upper = strtoupper((string) ($sidebar_store['name'] ?? 'TOKO SAYA'));
$is_store_verified = ($sidebar_store['status'] ?? '') === 'active';
?>
<aside class="seller-sidebar" aria-label="Navigasi Seller Center">
    <div class="seller-sidebar-top">
        <!-- Brand Header -->
        <a class="seller-brand-box" href="<?= url('/') ?>" title="Kembali ke Katalog BaThrift">
            <div class="seller-brand-logo">B</div>
            <div class="seller-brand-text">
                <span class="seller-brand-title">BaThrift</span>
                <span class="seller-brand-sub">Seller Center</span>
            </div>
        </a>

        <!-- Store Identity Box -->
        <div class="seller-store-wrap">
            <div class="seller-store-card">
                <div class="seller-store-info">
                    <span class="seller-store-label">Official Store</span>
                    <span class="seller-store-name"><?= htmlspecialchars($store_name_upper, ENT_QUOTES | ENT_XML1, 'UTF-8') ?></span>
                </div>
                <?php if ($is_store_verified): ?>
                    <span class="material-symbols-outlined seller-store-verified" title="Toko Terverifikasi">verified</span>
                <?php endif; ?>
            </div>
        </div>

        <!-- Navigation Menu -->
        <nav class="seller-nav" aria-label="Menu Penjual">
            <a class="seller-nav-item<?= $active_seller_menu === 'dashboard' ? ' seller-nav-active' : '' ?>" href="<?= url('/dashboard-toko') ?>">
                <div class="seller-nav-left">
                    <span class="material-symbols-outlined">grid_view</span>
                    <span>Dashboard</span>
                </div>
            </a>

            <a class="seller-nav-item<?= $active_seller_menu === 'barang-saya' ? ' seller-nav-active' : '' ?>" href="<?= url('/barang-saya') ?>">
                <div class="seller-nav-left">
                    <span class="material-symbols-outlined">checkroom</span>
                    <span>Barang Saya</span>
                </div>
            </a>

            <a class="seller-nav-item<?= $active_seller_menu === 'pesanan-masuk' ? ' seller-nav-active' : '' ?>" href="<?= url('/pesanan-masuk') ?>">
                <div class="seller-nav-left">
                    <span class="material-symbols-outlined">local_shipping</span>
                    <span>Pesanan Masuk</span>
                </div>
                <?php if ($sidebar_incoming > 0): ?>
                    <span class="seller-nav-badge"><?= htmlspecialchars((string)$sidebar_incoming, ENT_QUOTES | ENT_XML1, 'UTF-8') ?></span>
                <?php endif; ?>
            </a>

            <a class="seller-nav-item<?= $active_seller_menu === 'daftar-pembeli' ? ' seller-nav-active' : '' ?>" href="<?= url('/daftar-pembeli') ?>">
                <div class="seller-nav-left">
                    <span class="material-symbols-outlined">group</span>
                    <span>Daftar Pembeli</span>
                </div>
            </a>

            <a class="seller-nav-item<?= $active_seller_menu === 'pengaturan-toko' ? ' seller-nav-active' : '' ?>" href="<?= url('/profil') ?>">
                <div class="seller-nav-left">
                    <span class="material-symbols-outlined">settings</span>
                    <span>Pengaturan Toko</span>
                </div>
            </a>
        </nav>
    </div>

    <!-- Bottom CTA -->
    <div class="seller-sidebar-bottom">
        <a class="seller-cta-post" href="<?= url('/tambah-produk') ?>">
            <span class="material-symbols-outlined">add_circle</span>
            <span>+ Posting Baju</span>
        </a>
        <a class="seller-back-link" href="<?= url('/') ?>">
            <span class="material-symbols-outlined">arrow_back</span>
            <span>Kembali ke Belanja</span>
        </a>
    </div>
</aside>
