<?php
echo '<?xml version="1.0" encoding="UTF-8"?>' . "\n";

$page_title = (string) ($model['title'] ?? 'Detail Pesanan - BaThrift');
$active_nav = 'pesanan';
$cart_count = (int) ($model['cart_count'] ?? 0);

$order = $model['order'] ?? [];
$adminAccounts = $model['adminAccounts'] ?? [];
$flashSuccess = (string) ($model['flashSuccess'] ?? '');
$flashError = (string) ($model['flashError'] ?? '');

$formatRp = static function (int $amount): string {
    return 'Rp ' . number_format($amount, 0, ',', '.');
};

$status = (string) ($order['status'] ?? 'awaiting_payment');
$stepOrder = [
    'awaiting_payment' => 1,
    'processing'       => 2,
    'shipped'          => 3,
    'delivered'        => 4,
    'completed'        => 5,
];
$currentStep = $stepOrder[$status] ?? 0;
$isAbnormalStatus = in_array($status, ['cancelled', 'disputed'], true);

$timelineSteps = [
    [
        'num'   => 1,
        'title' => 'Pesanan Dibuat',
        'time'  => (string) ($order['created_at_fmt'] ?? '-'),
        'icon'  => 'receipt_long',
    ],
    [
        'num'   => 2,
        'title' => 'Bayar Terverifikasi',
        'time'  => (string) ($order['verified_at_fmt'] ?? ''),
        'icon'  => 'verified_user',
    ],
    [
        'num'   => 3,
        'title' => 'Sedang Dikirim',
        'time'  => (string) ($order['shipped_at_fmt'] ?? ''),
        'icon'  => 'local_shipping',
    ],
    [
        'num'   => 4,
        'title' => 'Paket Diterima',
        'time'  => (string) ($order['delivered_at_fmt'] ?? ''),
        'icon'  => 'mark_email_read',
    ],
    [
        'num'   => 5,
        'title' => 'Pesanan Selesai',
        'time'  => (string) ($order['completed_at_fmt'] ?? ''),
        'icon'  => 'check_circle',
    ],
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
    <link rel="stylesheet" href="<?= url('/assets/css/riwayat-pembelian.css') ?>" />
    <link rel="stylesheet" href="<?= url('/assets/css/detail-pesanan.css') ?>" />
</head>

<body>
    <!-- Komponen Header BaThrift -->
    <?php require __DIR__ . '/../components/header.php'; ?>

    <div id="dp-copy-toast" class="rp-toast" hidden="hidden">
        <span class="material-symbols-outlined">check_circle</span>
        <span id="dp-toast-text">Teks berhasil disalin!</span>
    </div>

    <main class="rp-main">
        <div class="rp-wrapper">

            <!-- BREADCRUMB -->
            <nav class="rp-breadcrumb" aria-label="Breadcrumb">
                <a href="<?= url('/') ?>">Beranda</a>
                <span>/</span>
                <a href="<?= url('/pesanan') ?>">Riwayat Pesanan</a>
                <span>/</span>
                <span class="rp-breadcrumb-current"><?= htmlspecialchars((string) ($order['order_code'] ?? ''), ENT_QUOTES | ENT_XML1, 'UTF-8') ?></span>
            </nav>

            <!-- HEADER BANNER -->
            <div class="dp-header-bar">
                <div class="dp-header-left">
                    <div class="rp-live-tag">
                        <span class="rp-live-dot"></span>
                        <span>#ORDER-DETAIL-P2P &#8226; INVOICE REKBER</span>
                    </div>
                    <div class="dp-title-row">
                        <h1 class="dp-title">DETAIL PESANAN</h1>
                        <span class="dp-code-pill"><?= htmlspecialchars((string) ($order['order_code'] ?? ''), ENT_QUOTES | ENT_XML1, 'UTF-8') ?></span>
                        <button
                            type="button"
                            class="rp-copy-btn js-copy-text"
                            data-copy="<?= htmlspecialchars((string) ($order['order_code'] ?? ''), ENT_QUOTES | ENT_XML1, 'UTF-8') ?>"
                            data-toast="Nomor pesanan berhasil disalin!"
                            title="Salin Nomor Pesanan"
                        >
                            <span class="material-symbols-outlined">content_copy</span>
                        </button>
                    </div>
                    <p class="dp-subtitle">
                        Dibuat pada <?= htmlspecialchars((string) ($order['created_at_fmt'] ?? '-'), ENT_QUOTES | ENT_XML1, 'UTF-8') ?>
                        &#8226; Toko: <strong><?= htmlspecialchars(strtoupper((string) ($order['store_name'] ?? '')), ENT_QUOTES | ENT_XML1, 'UTF-8') ?></strong>
                    </p>
                </div>

                <div class="dp-header-right">
                    <div class="rp-status-badge <?= htmlspecialchars((string) ($order['status_class'] ?? ''), ENT_QUOTES | ENT_XML1, 'UTF-8') ?>">
                        <span class="material-symbols-outlined"><?= htmlspecialchars((string) ($order['status_icon'] ?? 'receipt_long'), ENT_QUOTES | ENT_XML1, 'UTF-8') ?></span>
                        <span><?= htmlspecialchars((string) ($order['status_label'] ?? ''), ENT_QUOTES | ENT_XML1, 'UTF-8') ?></span>
                    </div>
                    <a class="rp-btn-outline" href="<?= url('/pesanan') ?>">
                        <span class="material-symbols-outlined">arrow_back</span>
                        <span>KEMBALI</span>
                    </a>
                </div>
            </div>

            <?php if ($flashSuccess !== ''): ?>
                <div class="rp-alert rp-alert-success" role="status">
                    <span class="material-symbols-outlined">check_circle</span>
                    <span><?= htmlspecialchars($flashSuccess, ENT_QUOTES | ENT_XML1, 'UTF-8') ?></span>
                </div>
            <?php endif; ?>

            <?php if ($flashError !== ''): ?>
                <div class="rp-alert rp-alert-error" role="alert">
                    <span class="material-symbols-outlined">error</span>
                    <span><?= htmlspecialchars($flashError, ENT_QUOTES | ENT_XML1, 'UTF-8') ?></span>
                </div>
            <?php endif; ?>

            <!-- STATUS TIMELINE / ABNORMAL BANNER -->
            <?php if ($isAbnormalStatus): ?>
                <section class="dp-abnormal-card <?= $status === 'cancelled' ? 'dp-abnormal-cancelled' : 'dp-abnormal-disputed' ?>" aria-label="Status Khusus Pesanan">
                    <span class="material-symbols-outlined"><?= $status === 'cancelled' ? 'cancel' : 'gavel' ?></span>
                    <div>
                        <h2><?= $status === 'cancelled' ? 'PESANAN DIBATALKAN' : 'PESANAN DALAM SENGKETA' ?></h2>
                        <?php if ($status === 'cancelled'): ?>
                            <p>
                                Dibatalkan oleh: <strong><?= htmlspecialchars(strtoupper((string) ($order['cancelled_by'] ?: 'SISTEM')), ENT_QUOTES | ENT_XML1, 'UTF-8') ?></strong>
                                <?php if (!empty($order['cancel_reason'])): ?>
                                    &#8226; Alasan: <?= htmlspecialchars((string) $order['cancel_reason'], ENT_QUOTES | ENT_XML1, 'UTF-8') ?>
                                <?php endif; ?>
                            </p>
                        <?php else: ?>
                            <p>
                                Alasan sengketa: <?= htmlspecialchars((string) ($order['dispute_reason'] ?: 'Sedang ditinjau oleh tim Rekber Admin.'), ENT_QUOTES | ENT_XML1, 'UTF-8') ?>
                            </p>
                        <?php endif; ?>
                    </div>
                </section>
            <?php else: ?>
                <section class="dp-timeline-card" aria-label="Progres Pesanan">
                    <div class="dp-timeline-grid">
                        <?php foreach ($timelineSteps as $step):
                            $isDone = $currentStep >= $step['num'];
                            $isCurrent = $currentStep === $step['num'];
                        ?>
                            <div class="dp-step <?= $isDone ? 'dp-step-done' : '' ?> <?= $isCurrent ? 'dp-step-current' : '' ?>">
                                <div class="dp-step-icon">
                                    <span class="material-symbols-outlined"><?= htmlspecialchars($step['icon'], ENT_QUOTES | ENT_XML1, 'UTF-8') ?></span>
                                </div>
                                <div class="dp-step-body">
                                    <div class="dp-step-title"><?= htmlspecialchars($step['title'], ENT_QUOTES | ENT_XML1, 'UTF-8') ?></div>
                                    <div class="dp-step-time">
                                        <?= $step['time'] !== '' ? htmlspecialchars($step['time'], ENT_QUOTES | ENT_XML1, 'UTF-8') : ($isDone ? 'Selesai' : 'Menunggu') ?>
                                    </div>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    </div>
                </section>
            <?php endif; ?>

            <!-- MAIN TWO-COLUMN LAYOUT -->
            <div class="dp-layout">

                <!-- LEFT COLUMN: ITEMS, SHIPPING, PAYMENT HISTORY -->
                <div class="dp-col-main">

                    <!-- CARD 1: DAFTAR BARANG -->
                    <section class="dp-card" aria-label="Daftar Barang Pesanan">
                        <div class="dp-card-head">
                            <div class="dp-card-head-left">
                                <span class="material-symbols-outlined">inventory_2</span>
                                <h2>BARANG PESANAN (<?= htmlspecialchars((string) count($order['items'] ?? []), ENT_QUOTES | ENT_XML1, 'UTF-8') ?> ITEM)</h2>
                            </div>
                            <?php if (!empty($order['store_slug'])): ?>
                                <a class="dp-store-link" href="<?= url('/toko/' . urlencode((string) $order['store_slug'])) ?>">
                                    <span class="material-symbols-outlined">storefront</span>
                                    <span><?= htmlspecialchars(strtoupper((string) $order['store_name']), ENT_QUOTES | ENT_XML1, 'UTF-8') ?></span>
                                </a>
                            <?php else: ?>
                                <span class="dp-store-tag"><?= htmlspecialchars(strtoupper((string) $order['store_name']), ENT_QUOTES | ENT_XML1, 'UTF-8') ?></span>
                            <?php endif; ?>
                        </div>

                        <div class="dp-items-list">
                            <?php foreach (($order['items'] ?? []) as $item): ?>
                                <article class="dp-item-row">
                                    <div class="dp-item-thumb">
                                        <img src="<?= htmlspecialchars((string) $item['photo_url'], ENT_QUOTES | ENT_XML1, 'UTF-8') ?>" alt="<?= htmlspecialchars((string) $item['name'], ENT_QUOTES | ENT_XML1, 'UTF-8') ?>" />
                                    </div>
                                    <div class="dp-item-info">
                                        <h3 class="dp-item-name">
                                            <a href="<?= url('/detail-barang/' . (int) $item['id']) ?>">
                                                <?= htmlspecialchars((string) $item['name'], ENT_QUOTES | ENT_XML1, 'UTF-8') ?>
                                            </a>
                                        </h3>
                                        <div class="dp-item-tags">
                                            <span class="dp-tag">SIZE: <?= htmlspecialchars((string) $item['size'], ENT_QUOTES | ENT_XML1, 'UTF-8') ?></span>
                                            <span class="dp-tag dp-tag-cond"><?= htmlspecialchars((string) $item['condition_label'], ENT_QUOTES | ENT_XML1, 'UTF-8') ?></span>
                                        </div>
                                        <?php if ($item['defect_notes'] !== ''): ?>
                                            <p class="dp-item-defect">Catatan kondisi: <?= htmlspecialchars((string) $item['defect_notes'], ENT_QUOTES | ENT_XML1, 'UTF-8') ?></p>
                                        <?php endif; ?>
                                    </div>
                                    <div class="dp-item-price">
                                        <?= htmlspecialchars($formatRp((int) $item['price']), ENT_QUOTES | ENT_XML1, 'UTF-8') ?>
                                    </div>
                                </article>
                            <?php endforeach; ?>
                        </div>
                    </section>

                    <!-- CARD 2: PENGIRIMAN & RESI -->
                    <section class="dp-card" aria-label="Informasi Pengiriman">
                        <div class="dp-card-head">
                            <div class="dp-card-head-left">
                                <span class="material-symbols-outlined">local_shipping</span>
                                <h2>PENGIRIMAN &amp; RESI</h2>
                            </div>
                            <?php if (!empty($order['tracking_number'])): ?>
                                <div class="dp-resi-box">
                                    <span>RESI: <strong><?= htmlspecialchars((string) $order['tracking_number'], ENT_QUOTES | ENT_XML1, 'UTF-8') ?></strong></span>
                                    <button
                                        type="button"
                                        class="rp-copy-btn js-copy-text"
                                        data-copy="<?= htmlspecialchars((string) $order['tracking_number'], ENT_QUOTES | ENT_XML1, 'UTF-8') ?>"
                                        data-toast="Nomor resi berhasil disalin!"
                                        title="Salin Nomor Resi"
                                    >
                                        <span class="material-symbols-outlined">content_copy</span>
                                    </button>
                                </div>
                            <?php endif; ?>
                        </div>

                        <div class="dp-info-grid">
                            <div class="dp-info-block">
                                <span class="dp-info-label">PENERIMA PAKET</span>
                                <strong><?= htmlspecialchars((string) ($order['recipient_name'] ?? '-'), ENT_QUOTES | ENT_XML1, 'UTF-8') ?></strong>
                                <div><?= htmlspecialchars((string) ($order['recipient_phone'] ?? '-'), ENT_QUOTES | ENT_XML1, 'UTF-8') ?></div>
                            </div>
                            <div class="dp-info-block">
                                <span class="dp-info-label">ALAMAT TUJUAN</span>
                                <p class="dp-info-text"><?= htmlspecialchars((string) ($order['shipping_address'] ?? '-'), ENT_QUOTES | ENT_XML1, 'UTF-8') ?></p>
                            </div>
                            <?php if (!empty($order['notes'])): ?>
                                <div class="dp-info-block dp-info-full">
                                    <span class="dp-info-label">CATATAN PEMBELI</span>
                                    <p class="dp-info-text"><?= htmlspecialchars((string) $order['notes'], ENT_QUOTES | ENT_XML1, 'UTF-8') ?></p>
                                </div>
                            <?php endif; ?>
                        </div>
                    </section>

                    <!-- CARD 3: PEMBAYARAN REKBER -->
                    <section class="dp-card" aria-label="Informasi Pembayaran Rekber">
                        <div class="dp-card-head">
                            <div class="dp-card-head-left">
                                <span class="material-symbols-outlined">account_balance</span>
                                <h2>PEMBAYARAN REKBER ADMIN</h2>
                            </div>
                            <span class="rp-pay-pill <?= htmlspecialchars((string) ($order['payment_class'] ?? ''), ENT_QUOTES | ENT_XML1, 'UTF-8') ?>">
                                <?= htmlspecialchars((string) ($order['payment_label'] ?? ''), ENT_QUOTES | ENT_XML1, 'UTF-8') ?>
                            </span>
                        </div>

                        <?php if ($order['payment_status'] === 'rejected' && !empty($order['payment_admin_note'])): ?>
                            <div class="rp-reject-note">
                                <strong>Catatan Penolakan Admin:</strong> <?= htmlspecialchars((string) $order['payment_admin_note'], ENT_QUOTES | ENT_XML1, 'UTF-8') ?>
                            </div>
                        <?php endif; ?>

                        <?php if ($status === 'awaiting_payment'): ?>
                            <div class="dp-bank-box">
                                <div class="dp-bank-title">Transfer sesuai total tagihan ke salah satu Rekening Admin BaThrift:</div>
                                <ul class="dp-bank-list">
                                    <?php foreach ($adminAccounts as $acc): ?>
                                        <li>
                                            <div>
                                                <strong><?= htmlspecialchars((string) ($acc['bank_name'] ?? ''), ENT_QUOTES | ENT_XML1, 'UTF-8') ?></strong>
                                                &#8226; <?= htmlspecialchars((string) ($acc['account_number'] ?? ''), ENT_QUOTES | ENT_XML1, 'UTF-8') ?>
                                                (a.n. <?= htmlspecialchars((string) ($acc['account_holder'] ?? ''), ENT_QUOTES | ENT_XML1, 'UTF-8') ?>)
                                            </div>
                                            <button
                                                type="button"
                                                class="rp-copy-btn js-copy-text"
                                                data-copy="<?= htmlspecialchars((string) ($acc['account_number'] ?? ''), ENT_QUOTES | ENT_XML1, 'UTF-8') ?>"
                                                data-toast="Nomor rekening admin disalin!"
                                                title="Salin Nomor Rekening"
                                            >
                                                <span class="material-symbols-outlined">content_copy</span>
                                            </button>
                                        </li>
                                    <?php endforeach; ?>
                                </ul>
                                <div class="dp-deadline-note">
                                    Batas waktu pembayaran: <strong><?= htmlspecialchars((string) ($order['payment_deadline_fmt'] ?? '-'), ENT_QUOTES | ENT_XML1, 'UTF-8') ?></strong>
                                </div>
                            </div>
                        <?php endif; ?>

                        <?php if (empty($order['payments'])): ?>
                            <div class="dp-pay-empty">
                                Belum ada bukti transfer yang diunggah untuk pesanan ini.
                            </div>
                        <?php else: ?>
                            <div class="dp-pay-history">
                                <?php foreach ($order['payments'] as $pay): ?>
                                    <div class="dp-pay-item">
                                        <?php if ($pay['proof_url'] !== ''): ?>
                                            <button
                                                type="button"
                                                class="dp-proof-thumb js-preview-proof"
                                                data-proof-url="<?= htmlspecialchars((string) $pay['proof_url'], ENT_QUOTES | ENT_XML1, 'UTF-8') ?>"
                                                title="Lihat Bukti Transfer"
                                            >
                                                <img src="<?= htmlspecialchars((string) $pay['proof_url'], ENT_QUOTES | ENT_XML1, 'UTF-8') ?>" alt="Bukti Transfer" />
                                            </button>
                                        <?php endif; ?>
                                        <div class="dp-pay-meta">
                                            <div class="dp-pay-top">
                                                <strong><?= htmlspecialchars((string) $pay['sender_bank'], ENT_QUOTES | ENT_XML1, 'UTF-8') ?> &#8226; <?= htmlspecialchars((string) $pay['sender_account_name'], ENT_QUOTES | ENT_XML1, 'UTF-8') ?></strong>
                                                <span class="rp-pay-pill <?= htmlspecialchars((string) $pay['status_class'], ENT_QUOTES | ENT_XML1, 'UTF-8') ?>">
                                                    <?= htmlspecialchars((string) $pay['status_label'], ENT_QUOTES | ENT_XML1, 'UTF-8') ?>
                                                </span>
                                            </div>
                                            <div class="dp-pay-sub">
                                                Nominal: <strong><?= htmlspecialchars($formatRp((int) $pay['amount']), ENT_QUOTES | ENT_XML1, 'UTF-8') ?></strong>
                                                &#8226; Waktu Transfer: <?= htmlspecialchars((string) $pay['transferred_at_fmt'], ENT_QUOTES | ENT_XML1, 'UTF-8') ?>
                                            </div>
                                            <?php if ($pay['admin_note'] !== ''): ?>
                                                <div class="dp-pay-note">Catatan Admin: <?= htmlspecialchars((string) $pay['admin_note'], ENT_QUOTES | ENT_XML1, 'UTF-8') ?></div>
                                            <?php endif; ?>
                                        </div>
                                    </div>
                                <?php endforeach; ?>
                            </div>
                        <?php endif; ?>
                    </section>
                </div>

                <!-- RIGHT COLUMN: INVOICE SUMMARY & BUYER ACTIONS -->
                <aside class="dp-col-side" aria-label="Ringkasan Tagihan dan Aksi">
                    <div class="dp-summary-card">
                        <h2 class="dp-summary-title">RINGKASAN INVOICE</h2>

                        <div class="dp-summary-rows">
                            <div class="dp-summary-row">
                                <span>Kode Pesanan</span>
                                <strong><?= htmlspecialchars((string) ($order['order_code'] ?? ''), ENT_QUOTES | ENT_XML1, 'UTF-8') ?></strong>
                            </div>
                            <div class="dp-summary-row">
                                <span>Jumlah Barang</span>
                                <strong><?= htmlspecialchars((string) count($order['items'] ?? []), ENT_QUOTES | ENT_XML1, 'UTF-8') ?> Item</strong>
                            </div>
                            <div class="dp-summary-row">
                                <span>Metode Bayar</span>
                                <strong>Transfer Rekber Admin</strong>
                            </div>
                            <div class="dp-summary-row dp-summary-total">
                                <span>TOTAL TAGIHAN</span>
                                <strong><?= htmlspecialchars($formatRp((int) ($order['total_price'] ?? 0)), ENT_QUOTES | ENT_XML1, 'UTF-8') ?></strong>
                            </div>
                        </div>

                        <!-- ACTION BUTTONS -->
                        <div class="dp-actions-stack">
                            <?php if (!empty($order['can_upload_proof'])): ?>
                                <button
                                    type="button"
                                    class="rp-btn-primary dp-btn-full"
                                    id="dp-open-upload-btn"
                                >
                                    <span class="material-symbols-outlined">upload_file</span>
                                    <span>UPLOAD BUKTI BAYAR</span>
                                </button>
                            <?php endif; ?>

                            <?php if (!empty($order['can_confirm_delivered'])): ?>
                                <form method="post" action="<?= url('/pesanan/terima') ?>">
                                    <input type="hidden" name="order_id" value="<?= htmlspecialchars((string) ($order['id'] ?? 0), ENT_QUOTES | ENT_XML1, 'UTF-8') ?>" />
                                    <input type="hidden" name="redirect_to" value="detail" />
                                    <button type="submit" class="rp-btn-outline dp-btn-full">
                                        <span class="material-symbols-outlined">mark_email_read</span>
                                        <span>KONFIRMASI PAKET DITERIMA</span>
                                    </button>
                                </form>
                            <?php endif; ?>

                            <?php if (!empty($order['can_complete_order'])): ?>
                                <form method="post" action="<?= url('/pesanan/selesai') ?>" class="js-confirm-form" data-confirm="Pastikan barang sudah diterima dengan baik dan sesuai. Setelah diselesaikan, dana rekber akan diteruskan ke saldo toko penjual. Lanjutkan?">
                                    <input type="hidden" name="order_id" value="<?= htmlspecialchars((string) ($order['id'] ?? 0), ENT_QUOTES | ENT_XML1, 'UTF-8') ?>" />
                                    <input type="hidden" name="redirect_to" value="detail" />
                                    <button type="submit" class="dp-btn-complete dp-btn-full">
                                        <span class="material-symbols-outlined">check_circle</span>
                                        <span>SELESAIKAN PESANAN</span>
                                    </button>
                                </form>
                                <p class="dp-escrow-hint">
                                    Dengan menekan <strong>Selesaikan Pesanan</strong>, Anda menyatakan barang aman dan menyetujui pelepasan dana rekber ke penjual.
                                </p>
                            <?php endif; ?>

                            <?php if (!empty($order['can_cancel'])): ?>
                                <form method="post" action="<?= url('/pesanan/batal') ?>" class="js-confirm-form" data-confirm="Batalkan pesanan ini? Barang akan dikembalikan ke katalog toko.">
                                    <input type="hidden" name="order_id" value="<?= htmlspecialchars((string) ($order['id'] ?? 0), ENT_QUOTES | ENT_XML1, 'UTF-8') ?>" />
                                    <input type="hidden" name="redirect_to" value="detail" />
                                    <button type="submit" class="rp-btn-danger dp-btn-full">
                                        <span class="material-symbols-outlined">cancel</span>
                                        <span>BATALKAN PESANAN</span>
                                    </button>
                                </form>
                            <?php endif; ?>

                            <?php if ($status === 'completed'): ?>
                                <div class="dp-completed-box">
                                    <span class="material-symbols-outlined">verified</span>
                                    <div>
                                        <strong>TRANSAKSI SELESAI</strong>
                                        <p>Dana rekber telah diteruskan ke saldo toko penjual pada <?= htmlspecialchars((string) ($order['completed_at_fmt'] ?? '-'), ENT_QUOTES | ENT_XML1, 'UTF-8') ?>.</p>
                                    </div>
                                </div>
                            <?php endif; ?>
                        </div>
                    </div>
                </aside>

            </div>
        </div>
    </main>

    <!-- MODAL UPLOAD BUKTI PEMBAYARAN -->
    <div id="dp-upload-modal" class="rp-modal-backdrop" hidden="hidden">
        <div class="rp-modal">
            <div class="rp-modal-head">
                <h2>UPLOAD BUKTI TRANSFER <?= htmlspecialchars((string) ($order['order_code'] ?? ''), ENT_QUOTES | ENT_XML1, 'UTF-8') ?></h2>
                <button type="button" class="rp-modal-close" id="dp-up-close-btn">X</button>
            </div>
            <form method="post" action="<?= url('/pesanan/upload-bukti') ?>" enctype="multipart/form-data">
                <div class="rp-modal-body">
                    <input type="hidden" name="order_id" value="<?= htmlspecialchars((string) ($order['id'] ?? 0), ENT_QUOTES | ENT_XML1, 'UTF-8') ?>" />
                    <input type="hidden" name="redirect_to" value="detail" />

                    <div class="rp-modal-bank-info">
                        <strong>Total yang harus ditransfer: <?= htmlspecialchars($formatRp((int) ($order['total_price'] ?? 0)), ENT_QUOTES | ENT_XML1, 'UTF-8') ?></strong>
                    </div>

                    <div class="rp-form-group">
                        <label for="dp-sender-bank">Bank Pengirim *</label>
                        <input id="dp-sender-bank" type="text" name="sender_bank" required="required" placeholder="Contoh: BCA / Mandiri / BRI / DANA" />
                    </div>

                    <div class="rp-form-group">
                        <label for="dp-sender-name">Nama Pemilik Rekening Pengirim *</label>
                        <input id="dp-sender-name" type="text" name="sender_account_name" required="required" placeholder="Nama sesuai rekening pengirim" />
                    </div>

                    <div class="rp-form-group">
                        <label for="dp-amount">Nominal Transfer (Rp) *</label>
                        <input id="dp-amount" type="number" name="amount" required="required" min="1" step="1" value="<?= htmlspecialchars((string) ($order['total_price'] ?? 0), ENT_QUOTES | ENT_XML1, 'UTF-8') ?>" />
                    </div>

                    <div class="rp-form-group">
                        <label for="dp-transferred-at">Waktu Transfer</label>
                        <input id="dp-transferred-at" type="datetime-local" name="transferred_at" />
                    </div>

                    <div class="rp-form-group">
                        <label for="dp-proof-photo">Foto / Screenshot Bukti Transfer (JPG/PNG/WEBP, Maks 5MB) *</label>
                        <input id="dp-proof-photo" type="file" name="proof_photo" accept="image/jpeg,image/png,image/webp" required="required" />
                    </div>
                </div>
                <div class="rp-modal-foot">
                    <button type="button" class="rp-btn-outline" id="dp-up-cancel-btn">BATAL</button>
                    <button type="submit" class="rp-btn-primary">KIRIM BUKTI BAYAR</button>
                </div>
            </form>
        </div>
    </div>

    <!-- MODAL PREVIEW FOTO BUKTI -->
    <div id="dp-proof-modal" class="rp-modal-backdrop" hidden="hidden">
        <div class="rp-modal dp-proof-modal-box">
            <div class="rp-modal-head">
                <h2>PREVIEW BUKTI TRANSFER</h2>
                <button type="button" class="rp-modal-close" id="dp-proof-close-btn">X</button>
            </div>
            <div class="dp-proof-preview-body">
                <img id="dp-proof-preview-img" src="" alt="Preview Bukti Transfer" />
            </div>
        </div>
    </div>

    <!-- Komponen Footer BaThrift -->
    <?php require_once __DIR__ . '/../components/footer.php'; ?>

    <script src="<?= url('/assets/js/detail-pesanan.js') ?>"></script>
</body>

</html>
