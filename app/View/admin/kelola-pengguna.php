<?php
echo '<?xml version="1.0" encoding="UTF-8"?>' . "\n";

if (!function_exists('url')) {
    require_once __DIR__ . '/../../Core/Router.php';
}

require_once __DIR__ . '/../components/admin-metric-card.php';

$page_title = (string) ($model['title'] ?? 'Kelola Pengguna - Admin BaThrift');
$extra_css = '/assets/css/kelola-pengguna.css';
$active_admin_nav = 'pengguna';
$topbar_breadcrumb = 'ADMIN CONSOLE > MANAJEMEN PENGGUNA > KELOLA PENGGUNA';
$topbar_title = 'KELOLA PENGGUNA';
$topbar_date = $topbar_date ?? strtoupper(date('D, d M Y'));
$pending_report_count = $pending_report_count ?? 14;

$admin_user = $model['admin_user'] ?? [
    'username'   => 'SUPERADMIN',
    'role_label' => 'MASTER CONTROL',
];

$stats = $model['stats'] ?? [
    'total_users'     => 0,
    'active_users'    => 0,
    'suspended_users' => 0,
    'seller_users'    => 0,
    'buyer_users'     => 0,
];
$users = $model['users'] ?? [];
$filters = $model['filters'] ?? ['role' => 'all', 'status' => 'all', 'q' => ''];
$flashSuccess = (string) ($model['flashSuccess'] ?? '');
$flashError = (string) ($model['flashError'] ?? '');
?>
<!DOCTYPE html>
<html xmlns="http://www.w3.org/1999/xhtml" lang="id" xml:lang="id">

<?php require __DIR__ . '/../partials/admin-head.php'; ?>

<body class="admin-body">
    <!-- Partial Sidebar Admin -->
    <?php require __DIR__ . '/../partials/admin-sidebar.php'; ?>

    <div class="admin-shell">
        <!-- Partial Topbar Admin -->
        <?php require __DIR__ . '/../partials/admin-topbar.php'; ?>

        <main class="admin-main">
            <div class="admin-container">
                <div class="kp-stack">

                    <!-- HEADER HALAMAN -->
                    <section class="kp-header-section">
                        <div class="kp-breadcrumb-row">
                            <span>ADMIN CONSOLE</span>
                            <span>&gt;</span>
                            <span class="kp-breadcrumb-mid">MANAJEMEN PENGGUNA</span>
                            <span>&gt;</span>
                            <span class="kp-breadcrumb-pill">KELOLA PENGGUNA</span>
                        </div>
                        <div class="kp-title-row">
                            <div>
                                <h1 class="kp-page-title">KELOLA PENGGUNA</h1>
                                <p class="kp-page-subtitle">
                                    Pantau seluruh akun pembeli dan penjual di platform BaThrift, serta lakukan penangguhan (suspend) atau aktivasi akun bermasalah.
                                </p>
                            </div>
                        </div>
                    </section>

                    <!-- FLASH ALERTS -->
                    <?php if ($flashSuccess !== ''): ?>
                        <div class="kp-alert kp-alert-success" role="status">
                            <span class="material-symbols-outlined">check_circle</span>
                            <span><?= htmlspecialchars($flashSuccess, ENT_QUOTES | ENT_XML1, 'UTF-8') ?></span>
                        </div>
                    <?php endif; ?>

                    <?php if ($flashError !== ''): ?>
                        <div class="kp-alert kp-alert-error" role="alert">
                            <span class="material-symbols-outlined">error</span>
                            <span><?= htmlspecialchars($flashError, ENT_QUOTES | ENT_XML1, 'UTF-8') ?></span>
                        </div>
                    <?php endif; ?>

                    <!-- METRIC CARDS (Reusable Component) -->
                    <section class="kp-metrics-grid" aria-label="Ringkasan Pengguna">
                        <?php
                        renderAdminMetricCard([
                            'label'     => 'TOTAL PENGGUNA',
                            'value'     => (int) ($stats['total_users'] ?? 0),
                            'unit'      => 'AKUN',
                            'note'      => ((int) ($stats['buyer_users'] ?? 0)) . ' Buyer terdaftar',
                            'note_icon' => 'group',
                            'note_tone' => 'neutral',
                            'icon'      => 'group',
                            'icon_tone' => 'yellow',
                            'icon_tilt' => 'cw',
                        ]);
                        renderAdminMetricCard([
                            'label'     => 'AKUN AKTIF',
                            'value'     => (int) ($stats['active_users'] ?? 0),
                            'unit'      => 'AKTIF',
                            'note'      => 'Dapat bertransaksi normal',
                            'note_icon' => 'verified_user',
                            'note_tone' => 'success',
                            'icon'      => 'check_circle',
                            'icon_tone' => 'blue',
                            'icon_tilt' => 'ccw',
                        ]);
                        renderAdminMetricCard([
                            'label'     => 'AKUN SUSPENDED',
                            'value'     => (int) ($stats['suspended_users'] ?? 0),
                            'unit'      => 'BLOKIR',
                            'note'      => 'Akses login & transaksi ditahan',
                            'note_icon' => 'block',
                            'note_tone' => 'danger',
                            'icon'      => 'gavel',
                            'icon_tone' => 'pink',
                            'icon_tilt' => 'cw',
                        ]);
                        renderAdminMetricCard([
                            'label'     => 'SELLER / PEMILIK TOKO',
                            'value'     => (int) ($stats['seller_users'] ?? 0),
                            'unit'      => 'TOKO',
                            'note'      => 'Aktif berjualan di platform',
                            'note_icon' => 'storefront',
                            'note_tone' => 'neutral',
                            'icon'      => 'storefront',
                            'icon_tone' => 'neutral',
                            'icon_tilt' => 'ccw',
                        ]);
                        ?>
                    </section>

                    <!-- FILTER & SEARCH -->
                    <section class="kp-filter-card" aria-label="Filter dan Pencarian Pengguna">
                        <form class="kp-filter-form" method="get" action="<?= url('/admin/pengguna') ?>">
                            <div class="kp-filter-row">
                                <div class="kp-search-wrap">
                                    <span class="material-symbols-outlined">search</span>
                                    <input
                                        type="text"
                                        name="q"
                                        value="<?= htmlspecialchars((string) ($filters['q'] ?? ''), ENT_QUOTES | ENT_XML1, 'UTF-8') ?>"
                                        placeholder="Cari nama, @username, email, no. HP, atau nama toko..."
                                    />
                                </div>

                                <select name="role" class="kp-select" aria-label="Filter Peran">
                                    <option value="all" <?= ($filters['role'] ?? 'all') === 'all' ? 'selected="selected"' : '' ?>>Semua Peran</option>
                                    <option value="buyer" <?= ($filters['role'] ?? '') === 'buyer' ? 'selected="selected"' : '' ?>>Buyer</option>
                                    <option value="seller" <?= ($filters['role'] ?? '') === 'seller' ? 'selected="selected"' : '' ?>>Seller / Toko</option>
                                </select>

                                <select name="status" class="kp-select" aria-label="Filter Status">
                                    <option value="all" <?= ($filters['status'] ?? 'all') === 'all' ? 'selected="selected"' : '' ?>>Semua Status</option>
                                    <option value="active" <?= ($filters['status'] ?? '') === 'active' ? 'selected="selected"' : '' ?>>Aktif</option>
                                    <option value="suspended" <?= ($filters['status'] ?? '') === 'suspended' ? 'selected="selected"' : '' ?>>Suspended</option>
                                </select>

                                <button type="submit" class="btn-brutal btn-brutal-yellow">FILTER</button>
                                <a class="btn-brutal btn-brutal-white" href="<?= url('/admin/pengguna') ?>">RESET</a>
                            </div>
                        </form>
                    </section>

                    <!-- TABEL PENGGUNA -->
                    <section class="kp-table-card" aria-label="Daftar Akun Pengguna">
                        <div class="kp-table-head-bar">
                            <h2>DAFTAR AKUN PENGGUNA (<?= htmlspecialchars((string) count($users), ENT_QUOTES | ENT_XML1, 'UTF-8') ?>)</h2>
                        </div>

                        <?php if (empty($users)): ?>
                            <div class="kp-empty-state">
                                <span class="material-symbols-outlined">person_off</span>
                                <p>Tidak ada pengguna yang cocok dengan filter saat ini.</p>
                            </div>
                        <?php else: ?>
                            <div class="kp-table-scroll">
                                <table class="kp-table">
                                    <thead>
                                        <tr>
                                            <th>PENGGUNA</th>
                                            <th>KONTAK &amp; LOKASI</th>
                                            <th>PERAN &amp; TOKO</th>
                                            <th>STATUS AKUN</th>
                                            <th>AKSI</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        <?php foreach ($users as $u): ?>
                                            <tr class="<?= $u['status'] === 'suspended' ? 'kp-row-suspended' : '' ?>">
                                                <td>
                                                    <div class="kp-user-cell">
                                                        <div class="kp-avatar"><?= htmlspecialchars((string) $u['initials'], ENT_QUOTES | ENT_XML1, 'UTF-8') ?></div>
                                                        <div>
                                                            <div class="kp-user-name"><?= htmlspecialchars((string) $u['name'], ENT_QUOTES | ENT_XML1, 'UTF-8') ?></div>
                                                            <div class="kp-user-sub">
                                                                <?= $u['username'] !== '' ? '@' . htmlspecialchars((string) $u['username'], ENT_QUOTES | ENT_XML1, 'UTF-8') : 'Tanpa username' ?>
                                                            </div>
                                                            <div class="kp-user-joined">Gabung: <?= htmlspecialchars((string) $u['joined_fmt'], ENT_QUOTES | ENT_XML1, 'UTF-8') ?></div>
                                                        </div>
                                                    </div>
                                                </td>
                                                <td>
                                                    <div class="kp-contact-email"><?= htmlspecialchars((string) $u['email'], ENT_QUOTES | ENT_XML1, 'UTF-8') ?></div>
                                                    <div class="kp-user-sub">HP: <?= htmlspecialchars((string) $u['phone'], ENT_QUOTES | ENT_XML1, 'UTF-8') ?></div>
                                                    <div class="kp-city-pill"><?= htmlspecialchars((string) $u['city'], ENT_QUOTES | ENT_XML1, 'UTF-8') ?></div>
                                                </td>
                                                <td>
                                                    <span class="kp-role-pill <?= $u['role'] === 'seller' ? 'kp-role-seller' : 'kp-role-buyer' ?>">
                                                        <?= htmlspecialchars((string) $u['role_label'], ENT_QUOTES | ENT_XML1, 'UTF-8') ?>
                                                    </span>
                                                    <?php if ($u['store_name'] !== ''): ?>
                                                        <div class="kp-store-name">Toko: <strong><?= htmlspecialchars((string) $u['store_name'], ENT_QUOTES | ENT_XML1, 'UTF-8') ?></strong></div>
                                                    <?php endif; ?>
                                                    <div class="kp-user-sub"><?= htmlspecialchars((string) $u['order_count'], ENT_QUOTES | ENT_XML1, 'UTF-8') ?> transaksi beli</div>
                                                </td>
                                                <td>
                                                    <span class="kp-status-pill <?= $u['status'] === 'suspended' ? 'kp-status-suspended' : 'kp-status-active' ?>">
                                                        <?= htmlspecialchars((string) $u['status_label'], ENT_QUOTES | ENT_XML1, 'UTF-8') ?>
                                                    </span>
                                                    <?php if ($u['status'] === 'suspended' && $u['suspend_reason'] !== ''): ?>
                                                        <div class="kp-suspend-reason">
                                                            Alasan: <?= htmlspecialchars((string) $u['suspend_reason'], ENT_QUOTES | ENT_XML1, 'UTF-8') ?>
                                                        </div>
                                                    <?php endif; ?>
                                                </td>
                                                <td>
                                                    <?php if ($u['status'] === 'active'): ?>
                                                        <button
                                                            type="button"
                                                            class="kp-btn-suspend js-open-suspend"
                                                            data-user-id="<?= htmlspecialchars((string) $u['id'], ENT_QUOTES | ENT_XML1, 'UTF-8') ?>"
                                                            data-user-name="<?= htmlspecialchars((string) $u['name'], ENT_QUOTES | ENT_XML1, 'UTF-8') ?>"
                                                            data-user-email="<?= htmlspecialchars((string) $u['email'], ENT_QUOTES | ENT_XML1, 'UTF-8') ?>"
                                                        >
                                                            <span class="material-symbols-outlined">block</span>
                                                            <span>SUSPEND</span>
                                                        </button>
                                                    <?php else: ?>
                                                        <form method="post" action="<?= url('/admin/pengguna/activate') ?>" class="kp-inline-form js-confirm-activate" data-confirm="Aktifkan kembali akun <?= htmlspecialchars((string) $u['name'], ENT_QUOTES | ENT_XML1, 'UTF-8') ?>?">
                                                            <input type="hidden" name="user_id" value="<?= htmlspecialchars((string) $u['id'], ENT_QUOTES | ENT_XML1, 'UTF-8') ?>" />
                                                            <button type="submit" class="kp-btn-activate">
                                                                <span class="material-symbols-outlined">check_circle</span>
                                                                <span>AKTIFKAN</span>
                                                            </button>
                                                        </form>
                                                    <?php endif; ?>
                                                </td>
                                            </tr>
                                        <?php endforeach; ?>
                                    </tbody>
                                </table>
                            </div>
                        <?php endif; ?>
                    </section>

                </div>
            </div>
        </main>
    </div>

    <!-- MODAL SUSPEND PENGGUNA -->
    <div id="kp-suspend-modal" class="kp-modal-backdrop" hidden="hidden">
        <div class="kp-modal">
            <div class="kp-modal-head">
                <h2>SUSPEND AKUN PENGGUNA</h2>
                <button type="button" class="kp-modal-close" id="kp-modal-close-btn">X</button>
            </div>
            <form method="post" action="<?= url('/admin/pengguna/suspend') ?>">
                <div class="kp-modal-body">
                    <input type="hidden" id="kp-suspend-user-id" name="user_id" value="" />
                    <div class="kp-modal-target">
                        Target Akun: <strong id="kp-suspend-user-name"></strong> (<span id="kp-suspend-user-email"></span>)
                    </div>
                    <div class="kp-form-group">
                        <label for="kp-suspend-reason">Alasan Penangguhan (Wajib) *</label>
                        <textarea id="kp-suspend-reason" name="reason" rows="3" required="required" placeholder="Contoh: Melakukan penipuan transaksi / spam / pelanggaran berulang..."></textarea>
                    </div>
                    <p class="kp-modal-note">
                        Akun yang di-suspend tidak dapat login atau melakukan transaksi sampai diaktifkan kembali oleh Admin.
                    </p>
                </div>
                <div class="kp-modal-foot">
                    <button type="button" class="btn-brutal btn-brutal-white" id="kp-modal-cancel-btn">BATAL</button>
                    <button type="submit" class="kp-btn-suspend">KONFIRMASI SUSPEND</button>
                </div>
            </form>
        </div>
    </div>

    <script src="<?= url('/assets/js/admin.js') ?>"></script>
    <script src="<?= url('/assets/js/kelola-pengguna.js') ?>"></script>
</body>

</html>
