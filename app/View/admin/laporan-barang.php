<?php
echo '<?xml version="1.0" encoding="UTF-8"?>' . "\n";

if (!function_exists('url')) {
    require_once __DIR__ . '/../../Core/Router.php';
}

require_once __DIR__ . '/../components/admin-metric-card.php';

$stats = $model['stats'] ?? [
    'total_reports'     => 0,
    'pending_reports'   => 0,
    'actioned_reports'  => 0,
    'dismissed_reports' => 0,
];
$reports = $model['reports'] ?? [];
$filters = $model['filters'] ?? ['status' => 'all', 'q' => ''];
$flashSuccess = (string) ($model['flashSuccess'] ?? '');
$flashError = (string) ($model['flashError'] ?? '');

$page_title = (string) ($model['title'] ?? 'Laporan Barang - Admin BaThrift');
$extra_css = '/assets/css/laporan-barang-admin.css';
$active_admin_nav = 'laporan';
$topbar_breadcrumb = 'ADMIN CONSOLE > MODERASI & KEAMANAN > LAPORAN BARANG';
$topbar_title = 'LAPORAN BARANG';
$topbar_date = $topbar_date ?? strtoupper(date('D, d M Y'));
$pending_report_count = (int) ($stats['pending_reports'] ?? 0);

$admin_user = $model['admin_user'] ?? [
    'username'   => 'SUPERADMIN',
    'role_label' => 'MASTER CONTROL',
];

$formatRp = static function (int $amount): string {
    return 'Rp ' . number_format($amount, 0, ',', '.');
};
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
                <div class="lba-stack">

                    <!-- HEADER HALAMAN -->
                    <section class="lba-header-section">
                        <div class="lba-breadcrumb-row">
                            <span>ADMIN CONSOLE</span>
                            <span>&gt;</span>
                            <span>MODERASI &amp; KEAMANAN</span>
                            <span>&gt;</span>
                            <span class="lba-breadcrumb-pill">LAPORAN BARANG</span>
                        </div>
                        <h1 class="lba-page-title">LAPORAN BARANG DARI PEMBELI</h1>
                        <p class="lba-page-subtitle">
                            Tinjau seluruh laporan pelanggaran barang yang dikirim oleh pembeli. Kamu dapat menurunkan barang bermasalah (takedown) atau menolak laporan yang tidak terbukti.
                        </p>
                    </section>

                    <!-- FLASH ALERTS -->
                    <?php if ($flashSuccess !== ''): ?>
                        <div class="lba-alert lba-alert-success" role="status">
                            <span class="material-symbols-outlined">check_circle</span>
                            <span><?= htmlspecialchars($flashSuccess, ENT_QUOTES | ENT_XML1, 'UTF-8') ?></span>
                        </div>
                    <?php endif; ?>

                    <?php if ($flashError !== ''): ?>
                        <div class="lba-alert lba-alert-error" role="alert">
                            <span class="material-symbols-outlined">error</span>
                            <span><?= htmlspecialchars($flashError, ENT_QUOTES | ENT_XML1, 'UTF-8') ?></span>
                        </div>
                    <?php endif; ?>

                    <!-- METRIC CARDS (Reusable Component) -->
                    <section class="lba-metrics-grid" aria-label="Ringkasan Laporan Barang">
                        <?php
                        renderAdminMetricCard([
                            'label'     => 'MENUNGGU TINJAUAN',
                            'value'     => (int) ($stats['pending_reports'] ?? 0),
                            'unit'      => 'LAPORAN',
                            'note'      => 'Perlu investigasi admin',
                            'note_icon' => 'pending_actions',
                            'note_tone' => 'danger',
                            'icon'      => 'report',
                            'icon_tone' => 'pink',
                            'icon_tilt' => 'cw',
                        ]);
                        renderAdminMetricCard([
                            'label'     => 'TOTAL LAPORAN',
                            'value'     => (int) ($stats['total_reports'] ?? 0),
                            'unit'      => 'MASUK',
                            'note'      => 'Akumulasi laporan platform',
                            'note_icon' => 'receipt_long',
                            'note_tone' => 'neutral',
                            'icon'      => 'flag',
                            'icon_tone' => 'yellow',
                            'icon_tilt' => 'ccw',
                        ]);
                        renderAdminMetricCard([
                            'label'     => 'DITINDAK (TAKEDOWN)',
                            'value'     => (int) ($stats['actioned_reports'] ?? 0),
                            'unit'      => 'ITEM',
                            'note'      => 'Barang telah diturunkan',
                            'note_icon' => 'gavel',
                            'note_tone' => 'success',
                            'icon'      => 'delete_sweep',
                            'icon_tone' => 'blue',
                            'icon_tilt' => 'cw',
                        ]);
                        renderAdminMetricCard([
                            'label'     => 'DITOLAK / DISMISSED',
                            'value'     => (int) ($stats['dismissed_reports'] ?? 0),
                            'unit'      => 'LAPORAN',
                            'note'      => 'Tidak terbukti melanggar',
                            'note_icon' => 'done_all',
                            'note_tone' => 'neutral',
                            'icon'      => 'verified',
                            'icon_tone' => 'neutral',
                            'icon_tilt' => 'ccw',
                        ]);
                        ?>
                    </section>

                    <!-- FILTER & SEARCH -->
                    <section class="lba-filter-card" aria-label="Filter dan Cari Laporan">
                        <form method="get" action="<?= url('/admin/laporan') ?>">
                            <div class="lba-filter-row">
                                <div class="lba-search-wrap">
                                    <span class="material-symbols-outlined">search</span>
                                    <input
                                        type="text"
                                        name="q"
                                        value="<?= htmlspecialchars((string) ($filters['q'] ?? ''), ENT_QUOTES | ENT_XML1, 'UTF-8') ?>"
                                        placeholder="Cari nama barang, nama toko, pelapor, atau alasan laporan..."
                                    />
                                </div>

                                <select name="status" class="lba-select" aria-label="Filter Status Laporan">
                                    <option value="all" <?= ($filters['status'] ?? 'all') === 'all' ? 'selected="selected"' : '' ?>>Semua Status</option>
                                    <option value="pending" <?= ($filters['status'] ?? '') === 'pending' ? 'selected="selected"' : '' ?>>Menunggu Tinjauan</option>
                                    <option value="actioned" <?= ($filters['status'] ?? '') === 'actioned' ? 'selected="selected"' : '' ?>>Ditindak (Takedown)</option>
                                    <option value="dismissed" <?= ($filters['status'] ?? '') === 'dismissed' ? 'selected="selected"' : '' ?>>Ditolak</option>
                                </select>

                                <button type="submit" class="btn-brutal btn-brutal-yellow">FILTER</button>
                                <a class="btn-brutal btn-brutal-white" href="<?= url('/admin/laporan') ?>">RESET</a>
                            </div>
                        </form>
                    </section>

                    <!-- TABEL LAPORAN -->
                    <section class="lba-table-card" aria-label="Daftar Laporan Barang">
                        <div class="lba-table-head-bar">
                            <h2>DAFTAR LAPORAN MASUK (<?= htmlspecialchars((string) count($reports), ENT_QUOTES | ENT_XML1, 'UTF-8') ?>)</h2>
                        </div>

                        <?php if (empty($reports)): ?>
                            <div class="lba-empty-state">
                                <span class="material-symbols-outlined">inbox</span>
                                <p>Belum ada laporan barang yang cocok dengan filter saat ini.</p>
                            </div>
                        <?php else: ?>
                            <div class="lba-table-scroll">
                                <table class="lba-table">
                                    <thead>
                                        <tr>
                                            <th>ID &amp; WAKTU</th>
                                            <th>BARANG &amp; TOKO</th>
                                            <th>PELAPOR</th>
                                            <th>ALASAN LAPORAN</th>
                                            <th>STATUS</th>
                                            <th>AKSI</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        <?php foreach ($reports as $rep): ?>
                                            <tr>
                                                <td>
                                                    <div class="lba-rep-id">#REP-<?= htmlspecialchars((string) $rep['id'], ENT_QUOTES | ENT_XML1, 'UTF-8') ?></div>
                                                    <div class="lba-sub-text"><?= htmlspecialchars((string) $rep['created_at_fmt'], ENT_QUOTES | ENT_XML1, 'UTF-8') ?></div>
                                                </td>
                                                <td>
                                                    <div class="lba-item-cell">
                                                        <div class="lba-item-thumb">
                                                            <img src="<?= htmlspecialchars((string) $rep['item_photo'], ENT_QUOTES | ENT_XML1, 'UTF-8') ?>" alt="<?= htmlspecialchars((string) $rep['item_name'], ENT_QUOTES | ENT_XML1, 'UTF-8') ?>" />
                                                        </div>
                                                        <div>
                                                            <div class="lba-item-name"><?= htmlspecialchars((string) $rep['item_name'], ENT_QUOTES | ENT_XML1, 'UTF-8') ?></div>
                                                            <div class="lba-sub-text">
                                                                Toko: <strong><?= htmlspecialchars((string) $rep['store_name'], ENT_QUOTES | ENT_XML1, 'UTF-8') ?></strong>
                                                                &#8226; <?= htmlspecialchars($formatRp((int) $rep['item_price']), ENT_QUOTES | ENT_XML1, 'UTF-8') ?>
                                                            </div>
                                                            <div class="lba-item-status-tag">ITEM: <?= htmlspecialchars(strtoupper((string) $rep['item_status']), ENT_QUOTES | ENT_XML1, 'UTF-8') ?></div>
                                                        </div>
                                                    </div>
                                                </td>
                                                <td>
                                                    <div class="lba-reporter-name"><?= htmlspecialchars((string) $rep['reporter_name'], ENT_QUOTES | ENT_XML1, 'UTF-8') ?></div>
                                                    <div class="lba-sub-text">
                                                        <?= $rep['reporter_username'] !== '' ? '@' . htmlspecialchars((string) $rep['reporter_username'], ENT_QUOTES | ENT_XML1, 'UTF-8') : '' ?>
                                                    </div>
                                                    <div class="lba-sub-text"><?= htmlspecialchars((string) $rep['reporter_email'], ENT_QUOTES | ENT_XML1, 'UTF-8') ?></div>
                                                </td>
                                                <td>
                                                    <p class="lba-reason-text"><?= htmlspecialchars((string) $rep['reason'], ENT_QUOTES | ENT_XML1, 'UTF-8') ?></p>
                                                    <?php if ($rep['admin_note'] !== ''): ?>
                                                        <div class="lba-admin-note">Catatan Admin: <?= htmlspecialchars((string) $rep['admin_note'], ENT_QUOTES | ENT_XML1, 'UTF-8') ?></div>
                                                    <?php endif; ?>
                                                </td>
                                                <td>
                                                    <span class="lba-status-pill <?= htmlspecialchars((string) $rep['status_class'], ENT_QUOTES | ENT_XML1, 'UTF-8') ?>">
                                                        <?= htmlspecialchars((string) $rep['status_label'], ENT_QUOTES | ENT_XML1, 'UTF-8') ?>
                                                    </span>
                                                    <?php if ($rep['handled_at_fmt'] !== ''): ?>
                                                        <div class="lba-sub-text">Oleh: <?= htmlspecialchars((string) ($rep['handled_by_name'] ?: 'Admin'), ENT_QUOTES | ENT_XML1, 'UTF-8') ?></div>
                                                        <div class="lba-sub-text"><?= htmlspecialchars((string) $rep['handled_at_fmt'], ENT_QUOTES | ENT_XML1, 'UTF-8') ?></div>
                                                    <?php endif; ?>
                                                </td>
                                                <td>
                                                    <?php if ($rep['status'] === 'pending'): ?>
                                                        <button
                                                            type="button"
                                                            class="btn-brutal btn-brutal-yellow js-open-tindak"
                                                            data-report-id="<?= htmlspecialchars((string) $rep['id'], ENT_QUOTES | ENT_XML1, 'UTF-8') ?>"
                                                            data-item-name="<?= htmlspecialchars((string) $rep['item_name'], ENT_QUOTES | ENT_XML1, 'UTF-8') ?>"
                                                            data-reason="<?= htmlspecialchars((string) $rep['reason'], ENT_QUOTES | ENT_XML1, 'UTF-8') ?>"
                                                        >
                                                            <span class="material-symbols-outlined">gavel</span>
                                                            <span>TINDAK</span>
                                                        </button>
                                                    <?php else: ?>
                                                        <span class="lba-done-label">SELESAI</span>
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

    <!-- MODAL TINDAK LANJUT LAPORAN -->
    <div id="lba-tindak-modal" class="lba-modal-backdrop" hidden="hidden">
        <div class="lba-modal">
            <div class="lba-modal-head">
                <h2>TINDAK LANJUT LAPORAN <span id="lba-modal-rep-id"></span></h2>
                <button type="button" class="lba-modal-close" id="lba-modal-close-btn">X</button>
            </div>
            <form method="post" action="<?= url('/admin/laporan/tindak') ?>">
                <div class="lba-modal-body">
                    <input type="hidden" id="lba-report-id-input" name="report_id" value="" />
                    <div class="lba-modal-info">
                        <div>Barang: <strong id="lba-modal-item-name"></strong></div>
                        <div class="lba-modal-reason">Alasan: <span id="lba-modal-reason"></span></div>
                    </div>

                    <div class="lba-form-group">
                        <label for="lba-decision-select">Keputusan Admin *</label>
                        <select id="lba-decision-select" name="decision" required="required">
                            <option value="actioned">Takedown Barang (Setuju Laporan)</option>
                            <option value="dismissed">Tolak Laporan (Barang Aman)</option>
                        </select>
                    </div>

                    <div class="lba-form-group">
                        <label for="lba-admin-note-input">Catatan Admin (Wajib) *</label>
                        <textarea id="lba-admin-note-input" name="admin_note" rows="3" required="required" placeholder="Tuliskan hasil investigasi dan alasan keputusan admin..."></textarea>
                    </div>
                </div>
                <div class="lba-modal-foot">
                    <button type="button" class="btn-brutal btn-brutal-white" id="lba-modal-cancel-btn">BATAL</button>
                    <button type="submit" class="btn-brutal btn-brutal-yellow">SIMPAN KEPUTUSAN</button>
                </div>
            </form>
        </div>
    </div>

    <script src="<?= url('/assets/js/admin.js') ?>"></script>
    <script src="<?= url('/assets/js/laporan-barang-admin.js') ?>"></script>
</body>

</html>
