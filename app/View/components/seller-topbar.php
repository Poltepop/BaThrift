<?php
// app/View/components/seller-topbar.php
// Reusable Seller Center Topbar Component untuk BaThrift (XHTML5 Valid)

$topbar_user = $user ?? ($model['user'] ?? []);
$topbar_store = $store ?? ($model['store'] ?? []);
$topbar_username = $topbar_user['username'] ?? ($topbar_store['slug'] ?? 'seller');
$topbar_incoming = (int) ($orderStats['incoming_count'] ?? ($model['orderStats']['incoming_count'] ?? 0));
$topbar_store_status = ($topbar_store['status'] ?? '') === 'active' ? 'TOKO AKTIF' : 'PENDING';
?>
<header class="seller-topbar">
    <div class="seller-topbar-inner">
        <div class="seller-topbar-left">
            <div class="seller-search-wrap">
                <span class="material-symbols-outlined seller-search-icon">search</span>
                <input id="seller-order-search"
                       class="seller-search-input"
                       type="text"
                       placeholder="Cari No. Order, nama pembeli, atau item..." />
            </div>
            <div class="seller-status-pills">
                <span class="seller-pill-muted">LAPAK: <?= htmlspecialchars($topbar_store_status, ENT_QUOTES | ENT_XML1, 'UTF-8') ?></span>
                <span class="seller-pill-blue">SIAP BUNGKUS</span>
            </div>
        </div>

        <div class="seller-topbar-right">
            <a class="seller-notif-btn" href="<?= url('/pesanan-masuk') ?>" title="Pesanan Masuk">
                <span class="material-symbols-outlined">notifications</span>
                <?php if ($topbar_incoming > 0): ?>
                    <span class="seller-notif-count"><?= htmlspecialchars((string)$topbar_incoming, ENT_QUOTES | ENT_XML1, 'UTF-8') ?></span>
                <?php endif; ?>
            </a>
            <div class="seller-topbar-divider"></div>
            <a class="seller-profile-chip" href="<?= url('/profil') ?>" title="Pengaturan Profil &amp; Toko">
                <div class="seller-profile-text">
                    <span class="seller-profile-name"><?= htmlspecialchars($topbar_username, ENT_QUOTES | ENT_XML1, 'UTF-8') ?></span>
                    <span class="seller-profile-tier">Seller Center</span>
                </div>
                <div class="seller-profile-avatar">
                    <span class="material-symbols-outlined">person</span>
                </div>
            </a>
        </div>
    </div>
</header>
