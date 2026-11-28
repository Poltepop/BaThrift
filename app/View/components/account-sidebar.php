<?php
// app/View/components/account-sidebar.php
// Reusable Account Sidebar Component untuk BaThrift (XHTML5 Valid)

/**
 * @var string|null $active_sidebar Active menu ('profil', 'alamat', 'toko', 'pesanan', 'wishlist', 'keamanan')
 * @var array|null  $sidebar_help   Optional bottom box config ['variant' => 'help'|'tips', 'icon' => string, 'title' => string, 'desc' => string]
 */
$active_sidebar = $active_sidebar ?? 'profil';
$sidebar_user = $user ?? ($model['user'] ?? []);
$sidebar_store = $model['store'] ?? null;
$sidebar_has_store = $has_store ?? !empty($sidebar_store);
$sidebar_saldo = $saldo ?? ($model['saldo'] ?? 0);

$sidebar_addresses = $addresses ?? ($model['addresses'] ?? []);
$sidebar_address_count = $total_addresses ?? count($sidebar_addresses);
$sidebar_order_count = $order_count ?? 3;
$sidebar_wishlist_count = $wishlist_count ?? 14;

$sidebar_initials = function_exists('getInitials')
    ? getInitials($sidebar_user['name'] ?? '')
    : 'BT';
$sidebar_saldo_formatted = function_exists('formatRupiah')
    ? formatRupiah($sidebar_saldo)
    : 'Rp 0';
$sidebar_member_year = !empty($sidebar_user['created_at'])
    ? date('Y', strtotime($sidebar_user['created_at']))
    : date('Y');

$sidebar_help = $sidebar_help ?? [
    'variant' => 'help',
    'icon'    => 'info',
    'title'   => 'Bantuan Support Lapak',
    'desc'    => 'Ada kendala verifikasi data KTP atau no. rekening? Hubungi tim Rekber BaThrift 24/7.',
];
$is_tips_box = ($sidebar_help['variant'] ?? 'help') === 'tips';
?>
<aside class="profil-sidebar">
    <!-- Profile Mini Passport Card -->
    <!-- DATA: user -->
    <div class="passport-card">
        <div class="passport-verified-ribbon">VERIFIED</div>
        <div class="passport-user-row">
            <div class="passport-avatar-box">
                <div class="passport-avatar-initials">
                    <span><?= htmlspecialchars($sidebar_initials, ENT_QUOTES | ENT_XML1, 'UTF-8') ?></span>
                </div>
                <span class="passport-pro-tag">PRO</span>
            </div>
            <div class="passport-user-info">
                <h2 class="passport-user-name"><?= htmlspecialchars($sidebar_user['name'] ?? '', ENT_QUOTES | ENT_XML1, 'UTF-8') ?></h2>
                <p class="passport-user-handle">@<?= htmlspecialchars($sidebar_user['username'] ?? 'username', ENT_QUOTES | ENT_XML1, 'UTF-8') ?></p>
                <span class="passport-since-tag">MEMBER SEJAK <?= htmlspecialchars($sidebar_member_year, ENT_QUOTES | ENT_XML1, 'UTF-8') ?></span>
            </div>
        </div>

        <!-- Dompet Rekber Box -->
        <?php if ($sidebar_has_store): ?>
            <div class="rekber-wallet-box">
                <div class="rekber-wallet-header">
                    <span>Saldo Dompet Rekber</span>
                    <span class="material-symbols-outlined">lock</span>
                </div>
                <div class="rekber-wallet-balance-row">
                    <span class="rekber-balance-amount"><?= htmlspecialchars($sidebar_saldo_formatted, ENT_QUOTES | ENT_XML1, 'UTF-8') ?></span>
                    <span class="rekber-status-badge">Tersedia</span>
                </div>
            </div>
        <?php endif; ?>
    </div>

    <!-- Navigation Menu -->
    <nav class="sidebar-menu-nav" aria-label="Menu Akun">
        <!-- Menu 1: Profil Saya -->
        <a class="sidebar-menu-item<?= $active_sidebar === 'profil' ? ' menu-active' : '' ?>" href="<?= url('/profil') ?>">
            <div class="sidebar-menu-left">
                <span class="material-symbols-outlined">person</span>
                <span>Profil Saya</span>
            </div>
            <span class="material-symbols-outlined"><?= $active_sidebar === 'profil' ? 'arrow_forward' : 'chevron_right' ?></span>
        </a>

        <!-- Menu 2: Daftar Alamat -->
        <a class="sidebar-menu-item<?= $active_sidebar === 'alamat' ? ' menu-active' : '' ?>" href="<?= url('/daftar-alamat') ?>">
            <div class="sidebar-menu-left">
                <span class="material-symbols-outlined">location_on</span>
                <span>Daftar Alamat</span>
            </div>
            <span class="menu-badge-pill menu-badge-pink" id="sidebar-alamat-badge"><?= htmlspecialchars((string)$sidebar_address_count, ENT_QUOTES | ENT_XML1, 'UTF-8') ?> ALAMAT</span>
        </a>

        <!-- Menu 3: Dashboard Toko -->
        <a class="sidebar-menu-item<?= $active_sidebar === 'toko' ? ' menu-active' : '' ?>" href="<?= url($sidebar_has_store ? '/dashboard-toko' : '/buka-toko') ?>">
            <div class="sidebar-menu-left">
                <span class="material-symbols-outlined">storefront</span>
                <span>Dashboard Toko</span>
            </div>
            <?php if ($sidebar_has_store): ?>
                <span class="menu-badge-pill menu-badge-green">SELLER MODE</span>
            <?php else: ?>
                <span class="menu-badge-pill menu-badge-pink">BUKA TOKO</span>
            <?php endif; ?>
        </a>

        <!-- Menu 4: Pesanan Saya -->
        <a class="sidebar-menu-item<?= $active_sidebar === 'pesanan' ? ' menu-active' : '' ?>" href="<?= url('/pesanan') ?>">
            <div class="sidebar-menu-left">
                <span class="material-symbols-outlined">receipt_long</span>
                <span>Pesanan Saya</span>
            </div>
            <span class="menu-badge-pill menu-badge-blue"><?= htmlspecialchars((string)$sidebar_order_count, ENT_QUOTES | ENT_XML1, 'UTF-8') ?> OTW</span>
        </a>

        <!-- Menu 5: Wishlist -->
        <a class="sidebar-menu-item<?= $active_sidebar === 'wishlist' ? ' menu-active' : '' ?>" href="<?= url('/wishlist') ?>">
            <div class="sidebar-menu-left">
                <span class="material-symbols-outlined">favorite</span>
                <span>Favorit / Wishlist</span>
            </div>
            <span class="menu-badge-pill"><?= htmlspecialchars((string)$sidebar_wishlist_count, ENT_QUOTES | ENT_XML1, 'UTF-8') ?></span>
        </a>

        <!-- Menu 6: Keamanan -->
        <a class="sidebar-menu-item<?= $active_sidebar === 'keamanan' ? ' menu-active' : '' ?>" href="<?= url('/keamanan') ?>">
            <div class="sidebar-menu-left">
                <span class="material-symbols-outlined">security</span>
                <span>Keamanan &amp; Sandi</span>
            </div>
            <span class="material-symbols-outlined">verified</span>
        </a>

        <!-- Tombol Keluar Akun -->
        <button type="button" class="btn-sidebar-logout" id="btn-sidebar-logout">
            <span class="material-symbols-outlined">logout</span>
            <span>KELUAR DARI AKUN</span>
        </button>
    </nav>

    <!-- Quick Help / Tips Box -->
    <div class="<?= $is_tips_box ? 'sidebar-tips-box' : 'sidebar-help-box' ?>">
        <div class="<?= $is_tips_box ? 'sidebar-tips-title' : 'sidebar-help-title' ?>">
            <span class="material-symbols-outlined"><?= htmlspecialchars($sidebar_help['icon'], ENT_QUOTES | ENT_XML1, 'UTF-8') ?></span>
            <span><?= htmlspecialchars($sidebar_help['title'], ENT_QUOTES | ENT_XML1, 'UTF-8') ?></span>
        </div>
        <p class="<?= $is_tips_box ? 'sidebar-tips-desc' : 'sidebar-help-desc' ?>">
            <?= htmlspecialchars($sidebar_help['desc'], ENT_QUOTES | ENT_XML1, 'UTF-8') ?>
        </p>
    </div>
</aside>
