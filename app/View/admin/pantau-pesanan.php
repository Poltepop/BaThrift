<?php
echo '<?xml version="1.0" encoding="UTF-8"?>' . "\n";

if (!function_exists('url')) {
    require_once __DIR__ . '/../../Core/Router.php';
}

require_once __DIR__ . '/../components/admin-metric-card.php';

$page_title = $model['title'] ?? 'Pantau Pesanan - Admin BaThrift';
$extra_css = '/assets/css/pantau-pesanan.css';
$active_admin_nav = 'pesanan';
$topbar_breadcrumb = 'ADMIN CONSOLE > TRANSAKSI & ESCROW > PANTAU PESANAN';
$topbar_title = 'PANTAU PESANAN';
$topbar_date = $topbar_date ?? strtoupper(date('D, d M Y'));
$pending_report_count = $pending_report_count ?? 0;

$admin_user = $model['admin_user'] ?? [
    'username'   => 'SUPERADMIN',
    'role_label' => 'MASTER CONTROL',
];

$stats = $model['stats'] ?? [
    'total_orders'             => 0,
    'total_gmv'                => 0,
    'escrow_holding_amount'    => 0,
    'escrow_holding_count'     => 0,
    'completed_month_count'    => 0,
    'completed_total_count'    => 0,
    'cancelled_disputed_count' => 0,
];
$orders = $model['orders'] ?? [];
$filters = $model['filters'] ?? ['status' => 'all', 'from' => '', 'to' => '', 'q' => ''];
$adminAccounts = $model['adminAccounts'] ?? [];
$flashSuccess = (string) ($model['flashSuccess'] ?? '');
$flashError = (string) ($model['flashError'] ?? '');

$formatRp = static function (int $amount): string {
    return 'Rp ' . number_format($amount, 0, ',', '.');
};

$successRate = $stats['total_orders'] > 0
    ? number_format(($stats['completed_total_count'] / $stats['total_orders']) * 100, 1) . '%'
    : '0.0%';

$exportQuery = http_build_query(array_filter($filters, static fn($v): bool => $v !== '' && $v !== 'all'));
$exportUrl = url('/admin/pesanan/export') . ($exportQuery !== '' ? '?' . $exportQuery : '');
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
            <div class="po-container">

                <!-- PAGE HEADER -->
                <header class="po-header">
                    <div class="po-header-left">
                        <div class="po-title-row">
                            <h1 class="po-title">PANTAU PESANAN</h1>
                            <span class="po-sticker-badge">
                                <span class="material-symbols-outlined">verified_user</span>
                                <span>ESCROW P2P CONTROL</span>
                            </span>
                        </div>
                        <p class="po-subtitle">
                            Pantau seluruh pesanan platform, verifikasi transfer buyer ke rekening Admin, serta selesaikan pesanan agar dana cair ke saldo toko.
                        </p>
                    </div>

                    <div class="po-header-actions">
                        <a class="po-btn-outline" href="<?= htmlspecialchars($exportUrl, ENT_QUOTES | ENT_XML1, 'UTF-8') ?>">
                            <span class="material-symbols-outlined">download</span>
                            <span>EXPORT CSV</span>
                        </a>
                        <a class="po-btn-primary" href="<?= htmlspecialchars(url('/admin/pesanan'), ENT_QUOTES | ENT_XML1, 'UTF-8') ?>">
                            <span class="material-symbols-outlined">sync</span>
                            <span>SINKRONISASI</span>
                        </a>
                    </div>
                </header>

                <?php if ($flashSuccess !== ''): ?>
                    <div class="po-alert po-alert-success" role="status">
                        <span class="material-symbols-outlined">check_circle</span>
                        <span><?= htmlspecialchars($flashSuccess, ENT_QUOTES | ENT_XML1, 'UTF-8') ?></span>
                    </div>
                <?php endif; ?>

                <?php if ($flashError !== ''): ?>
                    <div class="po-alert po-alert-error" role="alert">
                        <span class="material-symbols-outlined">error</span>
                        <span><?= htmlspecialchars($flashError, ENT_QUOTES | ENT_XML1, 'UTF-8') ?></span>
                    </div>
                <?php endif; ?>

                <!-- METRIC CARDS -->
                <section class="po-metrics-grid" aria-label="Statistik Pesanan">
                    <?php
                    renderAdminMetricCard([
                        'label'     => 'TOTAL PESANAN',
                        'value'     => number_format((int) $stats['total_orders'], 0, ',', '.'),
                        'unit'      => 'ORDER',
                        'note'      => 'GMV: ' . $formatRp((int) $stats['total_gmv']),
                        'note_tone' => 'neutral',
                        'icon'      => 'receipt_long',
                        'icon_tone' => 'yellow',
                        'icon_tilt' => 'cw',
                    ]);
                    renderAdminMetricCard([
                        'label'     => 'DANA TERTAMPUNG (ESCROW)',
                        'value'     => $formatRp((int) $stats['escrow_holding_amount']),
                        'note'      => $stats['escrow_holding_count'] . ' Pesanan Berjalan',
                        'note_tone' => 'neutral',
                        'icon'      => 'account_balance',
                        'icon_tone' => 'blue',
                        'icon_tilt' => 'ccw',
                    ]);
                    renderAdminMetricCard([
                        'label'     => 'SELESAI BULAN INI',
                        'value'     => number_format((int) $stats['completed_month_count'], 0, ',', '.'),
                        'unit'      => 'ORDER',
                        'note'      => 'Tingkat Sukses: ' . $successRate,
                        'note_tone' => 'success',
                        'icon'      => 'verified',
                        'icon_tone' => 'yellow',
                        'icon_tilt' => 'cw',
                    ]);
                    renderAdminMetricCard([
                        'label'     => 'DIBATALKAN / SENGKETA',
                        'value'     => number_format((int) $stats['cancelled_disputed_count'], 0, ',', '.'),
                        'unit'      => 'KASUS',
                        'note'      => 'Refund &amp; Dispute',
                        'note_tone' => 'danger',
                        'icon'      => 'cancel',
                        'icon_tone' => 'pink',
                        'icon_tilt' => 'ccw',
                    ]);
                    ?>
                </section>

                <!-- REKENING ADMIN INFO STRIP -->
                <?php if (!empty($adminAccounts)): ?>
                    <section class="po-admin-bank-strip" aria-label="Rekening Penampung Admin">
                        <div class="po-bank-strip-title">
                            <span class="material-symbols-outlined">account_balance_wallet</span>
                            <span>REKENING PENAMPUNG ADMIN (TUJUAN TRANSFER BUYER):</span>
                        </div>
                        <div class="po-bank-strip-list">
                            <?php foreach ($adminAccounts as $acc): ?>
                                <span class="po-bank-chip">
                                    <strong><?= htmlspecialchars((string) ($acc['bank_name'] ?? ''), ENT_QUOTES | ENT_XML1, 'UTF-8') ?></strong>
                                    <span><?= htmlspecialchars((string) ($acc['account_number'] ?? ''), ENT_QUOTES | ENT_XML1, 'UTF-8') ?></span>
                                </span>
                            <?php endforeach; ?>
                        </div>
                    </section>
                <?php endif; ?>

                <!-- FILTER & SEARCH CARD -->
                <section class="po-filter-card" aria-label="Filter Pesanan">
                    <form id="po-filter-form" method="get" action="<?= htmlspecialchars(url('/admin/pesanan'), ENT_QUOTES | ENT_XML1, 'UTF-8') ?>">
                        <div class="po-filter-grid">
                            <div class="po-field">
                                <label for="filter-status">STATUS PESANAN</label>
                                <select id="filter-status" name="status">
                                    <option value="all" <?= $filters['status'] === 'all' ? 'selected="selected"' : '' ?>>Semua Status</option>
                                    <option value="awaiting_payment" <?= $filters['status'] === 'awaiting_payment' ? 'selected="selected"' : '' ?>>Menunggu Pembayaran</option>
                                    <option value="processing" <?= $filters['status'] === 'processing' ? 'selected="selected"' : '' ?>>Diproses Penjual</option>
                                    <option value="shipped" <?= $filters['status'] === 'shipped' ? 'selected="selected"' : '' ?>>Sedang Dikirim</option>
                                    <option value="delivered" <?= $filters['status'] === 'delivered' ? 'selected="selected"' : '' ?>>Diterima Pembeli</option>
                                    <option value="completed" <?= $filters['status'] === 'completed' ? 'selected="selected"' : '' ?>>Selesai (Dana Cair)</option>
                                    <option value="disputed" <?= $filters['status'] === 'disputed' ? 'selected="selected"' : '' ?>>Sengketa</option>
                                    <option value="cancelled" <?= $filters['status'] === 'cancelled' ? 'selected="selected"' : '' ?>>Dibatalkan</option>
                                </select>
                            </div>

                            <div class="po-field">
                                <label for="filter-from">DARI TANGGAL</label>
                                <input id="filter-from" type="date" name="from" value="<?= htmlspecialchars((string) $filters['from'], ENT_QUOTES | ENT_XML1, 'UTF-8') ?>" />
                            </div>

                            <div class="po-field">
                                <label for="filter-to">SAMPAI TANGGAL</label>
                                <input id="filter-to" type="date" name="to" value="<?= htmlspecialchars((string) $filters['to'], ENT_QUOTES | ENT_XML1, 'UTF-8') ?>" />
                            </div>

                            <div class="po-field">
                                <label for="filter-q">CARI KODE / PEMBELI / TOKO</label>
                                <input id="filter-q" type="text" name="q" value="<?= htmlspecialchars((string) $filters['q'], ENT_QUOTES | ENT_XML1, 'UTF-8') ?>" placeholder="BT-2026... / @user / toko" />
                            </div>
                        </div>

                        <div class="po-filter-footer">
                            <div class="po-presets">
                                <span class="po-preset-label">PRESET:</span>
                                <button type="button" class="po-preset-btn" data-preset="today">Hari Ini</button>
                                <button type="button" class="po-preset-btn" data-preset="7days">7 Hari</button>
                                <button type="button" class="po-preset-btn" data-preset="month">Bulan Ini</button>
                            </div>
                            <div class="po-filter-btns">
                                <button type="submit" class="po-btn-primary">TERAPKAN</button>
                                <a class="po-btn-outline" href="<?= htmlspecialchars(url('/admin/pesanan'), ENT_QUOTES | ENT_XML1, 'UTF-8') ?>" title="Reset Filter">
                                    <span class="material-symbols-outlined">restart_alt</span>
                                </a>
                            </div>
                        </div>
                    </form>
                </section>

                <!-- ORDERS TABLE -->
                <section class="po-table-card" aria-label="Daftar Transaksi">
                    <div class="po-table-head-bar">
                        <div class="po-table-head-left">
                            <span class="material-symbols-outlined">list_alt</span>
                            <h2>DAFTAR TRANSAKSI SELURUH PLATFORM</h2>
                        </div>
                        <span class="po-live-badge">MENAMPILKAN <?= htmlspecialchars((string) count($orders), ENT_QUOTES | ENT_XML1, 'UTF-8') ?> PESANAN</span>
                    </div>

                    <?php if (empty($orders)): ?>
                        <div class="po-empty-state">
                            <span class="material-symbols-outlined">inbox</span>
                            <h3>BELUM ADA PESANAN</h3>
                            <p>Tidak ditemukan data pesanan yang sesuai dengan filter saat ini.</p>
                        </div>
                    <?php else: ?>
                        <div class="po-table-scroll">
                            <table class="po-table">
                                <thead>
                                    <tr>
                                        <th>ID Pesanan</th>
                                        <th>Tanggal &amp; Waktu</th>
                                        <th>Pembeli</th>
                                        <th>Penjual (Toko)</th>
                                        <th>Item</th>
                                        <th>Log Pembayaran (Rek. Admin)</th>
                                        <th>Status</th>
                                        <th>Aksi</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php foreach ($orders as $ord): ?>
                                        <tr>
                                            <td>
                                                <div class="po-code-row">
                                                    <strong><?= htmlspecialchars((string) $ord['order_code'], ENT_QUOTES | ENT_XML1, 'UTF-8') ?></strong>
                                                    <button type="button" class="po-copy-btn" data-copy="<?= htmlspecialchars((string) $ord['order_code'], ENT_QUOTES | ENT_XML1, 'UTF-8') ?>" title="Salin Kode">
                                                        <span class="material-symbols-outlined">content_copy</span>
                                                    </button>
                                                </div>
                                                <?php if ($ord['tracking_number'] !== ''): ?>
                                                    <span class="po-sub-meta">RESI: <?= htmlspecialchars((string) $ord['tracking_number'], ENT_QUOTES | ENT_XML1, 'UTF-8') ?></span>
                                                <?php endif; ?>
                                            </td>
                                            <td>
                                                <div class="po-date-main"><?= htmlspecialchars((string) $ord['created_date'], ENT_QUOTES | ENT_XML1, 'UTF-8') ?></div>
                                                <div class="po-sub-meta"><?= htmlspecialchars((string) $ord['created_time'], ENT_QUOTES | ENT_XML1, 'UTF-8') ?></div>
                                            </td>
                                            <td>
                                                <div class="po-buyer-cell">
                                                    <span class="po-avatar-box"><?= htmlspecialchars((string) $ord['buyer_initials'], ENT_QUOTES | ENT_XML1, 'UTF-8') ?></span>
                                                    <div>
                                                        <div class="po-bold"><?= htmlspecialchars((string) $ord['buyer_display'], ENT_QUOTES | ENT_XML1, 'UTF-8') ?></div>
                                                        <div class="po-sub-meta"><?= htmlspecialchars((string) $ord['buyer_city'], ENT_QUOTES | ENT_XML1, 'UTF-8') ?></div>
                                                    </div>
                                                </div>
                                            </td>
                                            <td>
                                                <div class="po-bold"><?= htmlspecialchars((string) $ord['store_name'], ENT_QUOTES | ENT_XML1, 'UTF-8') ?></div>
                                                <div class="po-sub-meta"><?= $ord['store_status'] === 'active' ? 'TOKO AKTIF' : 'SUSPENDED' ?></div>
                                            </td>
                                            <td>
                                                <div class="po-bold"><?= htmlspecialchars((string) $ord['item_count'], ENT_QUOTES | ENT_XML1, 'UTF-8') ?> Barang</div>
                                                <div class="po-sub-meta po-truncate"><?= htmlspecialchars((string) $ord['first_item_name'], ENT_QUOTES | ENT_XML1, 'UTF-8') ?></div>
                                            </td>
                                            <td>
                                                <div class="po-price-val"><?= htmlspecialchars($formatRp((int) $ord['total_price']), ENT_QUOTES | ENT_XML1, 'UTF-8') ?></div>
                                                <div class="po-sub-meta">
                                                    Transfer ke Rek. Admin
                                                    <?php if ($ord['sender_bank'] !== ''): ?>
                                                        (dari <?= htmlspecialchars((string) $ord['sender_bank'], ENT_QUOTES | ENT_XML1, 'UTF-8') ?>)
                                                    <?php endif; ?>
                                                </div>
                                                <span class="po-pay-pill <?= htmlspecialchars((string) $ord['payment_class'], ENT_QUOTES | ENT_XML1, 'UTF-8') ?>">
                                                    <?= htmlspecialchars((string) $ord['payment_label'], ENT_QUOTES | ENT_XML1, 'UTF-8') ?>
                                                </span>
                                            </td>
                                            <td class="po-center">
                                                <span class="po-status-badge <?= htmlspecialchars((string) $ord['status_class'], ENT_QUOTES | ENT_XML1, 'UTF-8') ?>">
                                                    <?= htmlspecialchars((string) $ord['status_label'], ENT_QUOTES | ENT_XML1, 'UTF-8') ?>
                                                </span>
                                            </td>
                                            <td class="po-actions-cell">
                                                <?php if ($ord['payment_status'] === 'waiting_verification' && $ord['status'] === 'awaiting_payment'): ?>
                                                    <form method="post" action="<?= htmlspecialchars(url('/admin/pesanan/verify-payment'), ENT_QUOTES | ENT_XML1, 'UTF-8') ?>" class="po-inline-form">
                                                        <input type="hidden" name="order_id" value="<?= htmlspecialchars((string) $ord['id'], ENT_QUOTES | ENT_XML1, 'UTF-8') ?>" />
                                                        <input type="hidden" name="payment_id" value="<?= htmlspecialchars((string) $ord['payment_id'], ENT_QUOTES | ENT_XML1, 'UTF-8') ?>" />
                                                        <button type="submit" class="po-btn-act po-btn-verify">VERIFIKASI</button>
                                                    </form>
                                                    <button
                                                        type="button"
                                                        class="po-btn-act po-btn-reject js-open-reject"
                                                        data-order-id="<?= htmlspecialchars((string) $ord['id'], ENT_QUOTES | ENT_XML1, 'UTF-8') ?>"
                                                        data-payment-id="<?= htmlspecialchars((string) $ord['payment_id'], ENT_QUOTES | ENT_XML1, 'UTF-8') ?>"
                                                        data-order-code="<?= htmlspecialchars((string) $ord['order_code'], ENT_QUOTES | ENT_XML1, 'UTF-8') ?>"
                                                    >TOLAK</button>
                                                <?php endif; ?>

                                                <?php if ($ord['payment_id'] > 0): ?>
                                                    <button
                                                        type="button"
                                                        class="po-btn-act po-btn-proof js-open-proof"
                                                        data-order-code="<?= htmlspecialchars((string) $ord['order_code'], ENT_QUOTES | ENT_XML1, 'UTF-8') ?>"
                                                        data-bank="<?= htmlspecialchars((string) $ord['sender_bank'], ENT_QUOTES | ENT_XML1, 'UTF-8') ?>"
                                                        data-holder="<?= htmlspecialchars((string) $ord['sender_account_name'], ENT_QUOTES | ENT_XML1, 'UTF-8') ?>"
                                                        data-amount="<?= htmlspecialchars($formatRp((int) $ord['payment_amount']), ENT_QUOTES | ENT_XML1, 'UTF-8') ?>"
                                                        data-photo-url="<?= htmlspecialchars($ord['proof_photo'] !== '' ? url('/assets/img/payments/' . $ord['proof_photo']) : '', ENT_QUOTES | ENT_XML1, 'UTF-8') ?>"
                                                    >BUKTI</button>
                                                <?php endif; ?>

                                                <?php if ($ord['status'] === 'delivered'): ?>
                                                    <form method="post" action="<?= htmlspecialchars(url('/admin/pesanan/complete'), ENT_QUOTES | ENT_XML1, 'UTF-8') ?>" class="po-inline-form">
                                                        <input type="hidden" name="order_id" value="<?= htmlspecialchars((string) $ord['id'], ENT_QUOTES | ENT_XML1, 'UTF-8') ?>" />
                                                        <button type="submit" class="po-btn-act po-btn-complete">SELESAIKAN</button>
                                                    </form>
                                                <?php endif; ?>

                                                <?php if (!in_array($ord['status'], ['completed', 'cancelled'], true)): ?>
                                                    <button
                                                        type="button"
                                                        class="po-btn-act po-btn-cancel js-open-cancel"
                                                        data-order-id="<?= htmlspecialchars((string) $ord['id'], ENT_QUOTES | ENT_XML1, 'UTF-8') ?>"
                                                        data-order-code="<?= htmlspecialchars((string) $ord['order_code'], ENT_QUOTES | ENT_XML1, 'UTF-8') ?>"
                                                    >BATALKAN</button>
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

    <!-- MODAL BUKTI PEMBAYARAN -->
    <div id="modal-proof" class="po-modal-backdrop" hidden="hidden">
        <div class="po-modal">
            <div class="po-modal-head">
                <h3>BUKTI TRANSFER <span id="proof-order-code"></span></h3>
                <button type="button" class="po-modal-close" data-close-modal="modal-proof">X</button>
            </div>
            <div class="po-modal-body">
                <p><strong>Bank Pengirim:</strong> <span id="proof-bank"></span></p>
                <p><strong>Atas Nama:</strong> <span id="proof-holder"></span></p>
                <p><strong>Nominal Transfer:</strong> <span id="proof-amount"></span></p>
                <div class="po-proof-img-wrap">
                    <img id="proof-img" src="" alt="Bukti Transfer" />
                </div>
            </div>
        </div>
    </div>

    <!-- MODAL TOLAK BUKTI PEMBAYARAN -->
    <div id="modal-reject" class="po-modal-backdrop" hidden="hidden">
        <div class="po-modal">
            <div class="po-modal-head">
                <h3>TOLAK BUKTI BAYAR <span id="reject-order-code"></span></h3>
                <button type="button" class="po-modal-close" data-close-modal="modal-reject">X</button>
            </div>
            <form method="post" action="<?= htmlspecialchars(url('/admin/pesanan/reject-payment'), ENT_QUOTES | ENT_XML1, 'UTF-8') ?>">
                <div class="po-modal-body">
                    <input type="hidden" id="reject-order-id" name="order_id" value="" />
                    <input type="hidden" id="reject-payment-id" name="payment_id" value="" />
                    <label for="reject-reason" class="po-modal-label">Alasan Penolakan (wajib diisi):</label>
                    <textarea id="reject-reason" name="reason" rows="3" required="required" placeholder="Contoh: Nominal tidak sesuai atau mutasi belum masuk."></textarea>
                </div>
                <div class="po-modal-foot">
                    <button type="button" class="po-btn-outline" data-close-modal="modal-reject">BATAL</button>
                    <button type="submit" class="po-btn-danger">TOLAK PEMBAYARAN</button>
                </div>
            </form>
        </div>
    </div>

    <!-- MODAL FORCE CANCEL -->
    <div id="modal-cancel" class="po-modal-backdrop" hidden="hidden">
        <div class="po-modal">
            <div class="po-modal-head">
                <h3>BATALKAN PESANAN <span id="cancel-order-code"></span></h3>
                <button type="button" class="po-modal-close" data-close-modal="modal-cancel">X</button>
            </div>
            <form method="post" action="<?= htmlspecialchars(url('/admin/pesanan/cancel'), ENT_QUOTES | ENT_XML1, 'UTF-8') ?>">
                <div class="po-modal-body">
                    <input type="hidden" id="cancel-order-id" name="order_id" value="" />
                    <label for="cancel-reason" class="po-modal-label">Alasan Pembatalan Admin (wajib diisi):</label>
                    <textarea id="cancel-reason" name="reason" rows="3" required="required" placeholder="Contoh: Melewati batas waktu pembayaran atau indikasi pelanggaran."></textarea>
                </div>
                <div class="po-modal-foot">
                    <button type="button" class="po-btn-outline" data-close-modal="modal-cancel">TUTUP</button>
                    <button type="submit" class="po-btn-danger">BATALKAN PESANAN</button>
                </div>
            </form>
        </div>
    </div>

    <script src="<?= htmlspecialchars(url('/assets/js/admin.js'), ENT_QUOTES | ENT_XML1, 'UTF-8') ?>"></script>
    <script src="<?= htmlspecialchars(url('/assets/js/pantau-pesanan.js'), ENT_QUOTES | ENT_XML1, 'UTF-8') ?>"></script>
</body>

</html>
