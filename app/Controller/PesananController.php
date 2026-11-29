<?php

require_once __DIR__ . '/../Model/Order.php';
require_once __DIR__ . '/../Model/Cart.php';

function getBuyerPaymentConfig(): array {
    $cfg = require __DIR__ . '/../config/payment.php';
    return is_array($cfg) ? $cfg : ['payment_deadline_hours' => 24, 'admin_accounts' => []];
}

function mapBuyerOrderStatus(string $status): array {
    return match ($status) {
        'awaiting_payment' => ['label' => 'MENUNGGU PEMBAYARAN', 'class' => 'rp-badge-awaiting', 'icon' => 'hourglass_top'],
        'processing'       => ['label' => 'DIPROSES PENJUAL', 'class' => 'rp-badge-processing', 'icon' => 'inventory_2'],
        'shipped'          => ['label' => 'SEDANG DIKIRIM', 'class' => 'rp-badge-shipped', 'icon' => 'local_shipping'],
        'delivered'        => ['label' => 'PAKET DITERIMA', 'class' => 'rp-badge-delivered', 'icon' => 'mark_email_read'],
        'completed'        => ['label' => 'SELESAI (DANA CAIR)', 'class' => 'rp-badge-completed', 'icon' => 'check_circle'],
        'disputed'         => ['label' => 'DALAM SENGKETA', 'class' => 'rp-badge-disputed', 'icon' => 'gavel'],
        'cancelled'        => ['label' => 'DIBATALKAN', 'class' => 'rp-badge-cancelled', 'icon' => 'cancel'],
        default            => ['label' => strtoupper($status), 'class' => 'rp-badge-awaiting', 'icon' => 'receipt_long'],
    };
}

function mapBuyerPaymentStatus(?string $status): array {
    return match ($status) {
        'waiting_verification' => ['label' => 'MENUNGGU VERIFIKASI ADMIN', 'class' => 'rp-pay-waiting'],
        'verified'             => ['label' => 'PEMBAYARAN TERVERIFIKASI', 'class' => 'rp-pay-verified'],
        'rejected'             => ['label' => 'BUKTI DITOLAK - UPLOAD ULANG', 'class' => 'rp-pay-rejected'],
        default                => ['label' => 'BELUM UPLOAD BUKTI BAYAR', 'class' => 'rp-pay-none'],
    };
}

function formatBuyerSize(string $size): string {
    return match ($size) {
        'all_size' => 'ALL SIZE',
        'other'    => 'LAINNYA',
        default    => strtoupper($size),
    };
}

function index(): void {
    $user = $_SESSION['user'] ?? [];
    if (($user['role'] ?? '') === 'admin') {
        redirect('/admin/pesanan');
        exit();
    }

    $userId = (int) ($user['id'] ?? 0);
    $statusFilter = trim((string) ($_GET['status'] ?? 'all'));
    $search = trim((string) ($_GET['q'] ?? ''));

    $counts = getBuyerOrderStatusCounts($userId);
    $rawOrders = getBuyerOrders($userId, $statusFilter, $search);
    $paymentConfig = getBuyerPaymentConfig();
    $cartItems = getCartItemsByUserId($userId);

    $orders = [];
    foreach ($rawOrders as $row) {
        $stInfo = mapBuyerOrderStatus((string) ($row['status'] ?? 'awaiting_payment'));
        $payInfo = mapBuyerPaymentStatus($row['payment_status'] ?? null);
        $photoFile = (string) ($row['first_item_photo'] ?? '');
        $photoUrl = $photoFile !== ''
            ? url('/assets/img/items/' . $photoFile)
            : url('/assets/img/items/default.png');

        $canUploadProof = ($row['status'] ?? '') === 'awaiting_payment'
            && in_array($row['payment_status'] ?? '', ['', 'rejected'], true)
            && strtotime((string) ($row['payment_deadline'] ?? '')) >= time();

        $orders[] = [
            'id'                 => (int) $row['id'],
            'order_code'         => (string) $row['order_code'],
            'store_name'         => (string) $row['store_name'],
            'store_slug'         => (string) ($row['store_slug'] ?? ''),
            'total_price'        => (int) round((float) ($row['total_price'] ?? 0)),
            'status'             => (string) $row['status'],
            'status_label'       => $stInfo['label'],
            'status_class'       => $stInfo['class'],
            'status_icon'        => $stInfo['icon'],
            'payment_status'     => (string) ($row['payment_status'] ?? ''),
            'payment_label'      => $payInfo['label'],
            'payment_class'      => $payInfo['class'],
            'payment_admin_note' => (string) ($row['payment_admin_note'] ?? ''),
            'payment_deadline'   => date('d M Y H:i', strtotime((string) $row['payment_deadline'])) . ' WIB',
            'tracking_number'    => (string) ($row['tracking_number'] ?? ''),
            'created_at_fmt'     => date('d M Y • H:i', strtotime((string) $row['created_at'])) . ' WIB',
            'item_count'         => (int) ($row['item_count'] ?? 1),
            'first_item_name'    => (string) ($row['first_item_name'] ?? 'Produk Thrift'),
            'first_item_price'   => (int) round((float) ($row['first_item_price'] ?? 0)),
            'first_item_size'    => formatBuyerSize((string) ($row['first_item_size'] ?? '-')),
            'first_item_photo'   => $photoUrl,
            'can_upload_proof'   => $canUploadProof,
        ];
    }

    $flashSuccess = (string) ($_SESSION['flash-pesanan'] ?? '');
    $flashError = (string) ($_SESSION['error-pesanan'] ?? '');
    unset($_SESSION['flash-pesanan'], $_SESSION['error-pesanan']);

    Render('pembeli/riwayat-pembelian', [
        'title'         => 'Riwayat Pesanan Saya - BaThrift',
        'orders'        => $orders,
        'counts'        => $counts,
        'statusFilter'  => $statusFilter,
        'search'        => $search,
        'adminAccounts' => $paymentConfig['admin_accounts'] ?? [],
        'cart_count'    => count($cartItems),
        'flashSuccess'  => $flashSuccess,
        'flashError'    => $flashError,
    ]);
}

function uploadBukti(): void {
    if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
        redirect('/pesanan');
        exit();
    }

    $user = $_SESSION['user'] ?? [];
    if (($user['role'] ?? '') === 'admin') {
        http_response_code(403);
        exit('Akses ditolak.');
    }

    $userId = (int) ($user['id'] ?? 0);
    $orderId = (int) ($_POST['order_id'] ?? 0);
    $redirectTo = (string) ($_POST['redirect_to'] ?? 'list');
    $backUrl = $redirectTo === 'detail' && $orderId > 0 ? '/pesanan/detail?id=' . $orderId : '/pesanan';

    $senderBank = trim((string) ($_POST['sender_bank'] ?? ''));
    $senderName = trim((string) ($_POST['sender_account_name'] ?? ''));
    $amount = (float) ($_POST['amount'] ?? 0);
    $transferredAt = trim((string) ($_POST['transferred_at'] ?? ''));

    if ($orderId <= 0 || $senderBank === '' || $senderName === '' || $amount <= 0) {
        $_SESSION['error-pesanan'] = 'Lengkapi bank pengirim, nama pemilik rekening, dan nominal transfer.';
        redirect($backUrl);
        exit();
    }

    if (empty($_FILES['proof_photo']) || ($_FILES['proof_photo']['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_OK) {
        $_SESSION['error-pesanan'] = 'Foto/screenshot bukti transfer wajib diunggah.';
        redirect($backUrl);
        exit();
    }

    $file = $_FILES['proof_photo'];
    if ((int) $file['size'] > 5 * 1024 * 1024) {
        $_SESSION['error-pesanan'] = 'Ukuran file bukti transfer maksimal 5 MB.';
        redirect($backUrl);
        exit();
    }

    $finfo = finfo_open(FILEINFO_MIME_TYPE);
    $mime = $finfo ? finfo_file($finfo, $file['tmp_name']) : '';
    if ($finfo) {
        finfo_close($finfo);
    }

    $allowedMimes = [
        'image/jpeg' => 'jpg',
        'image/png'  => 'png',
        'image/webp' => 'webp',
    ];
    if (!isset($allowedMimes[$mime])) {
        $_SESSION['error-pesanan'] = 'Format bukti transfer harus berupa JPG, PNG, atau WEBP.';
        redirect($backUrl);
        exit();
    }

    $uploadDir = __DIR__ . '/../../assets/img/payments';
    if (!is_dir($uploadDir)) {
        mkdir($uploadDir, 0755, true);
    }

    $filename = 'pay_' . $orderId . '_' . bin2hex(random_bytes(8)) . '.' . $allowedMimes[$mime];
    $destPath = $uploadDir . '/' . $filename;

    if (!move_uploaded_file($file['tmp_name'], $destPath)) {
        $_SESSION['error-pesanan'] = 'Gagal menyimpan file bukti transfer di server.';
        redirect($backUrl);
        exit();
    }

    $res = uploadPaymentProof($orderId, $userId, [
        'amount'              => $amount,
        'sender_bank'         => $senderBank,
        'sender_account_name' => $senderName,
        'proof_photo'         => $filename,
        'transferred_at'      => $transferredAt,
    ]);

    if ($res['ok']) {
        $_SESSION['flash-pesanan'] = $res['message'];
    } else {
        @unlink($destPath);
        $_SESSION['error-pesanan'] = $res['message'];
    }

    redirect($backUrl);
    exit();
}

function confirmDelivered(): void {
    if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
        redirect('/pesanan');
        exit();
    }

    $userId = (int) ($_SESSION['user']['id'] ?? 0);
    $orderId = (int) ($_POST['order_id'] ?? 0);
    $redirectTo = (string) ($_POST['redirect_to'] ?? 'list');
    $backUrl = $redirectTo === 'detail' && $orderId > 0 ? '/pesanan/detail?id=' . $orderId : '/pesanan';

    $res = confirmOrderDeliveredByBuyer($orderId, $userId);
    if ($res['ok']) {
        $_SESSION['flash-pesanan'] = $res['message'];
    } else {
        $_SESSION['error-pesanan'] = $res['message'];
    }
    redirect($backUrl);
    exit();
}

function cancelOrder(): void {
    if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
        redirect('/pesanan');
        exit();
    }

    $userId = (int) ($_SESSION['user']['id'] ?? 0);
    $orderId = (int) ($_POST['order_id'] ?? 0);
    $reason = trim((string) ($_POST['reason'] ?? ''));
    $redirectTo = (string) ($_POST['redirect_to'] ?? 'list');
    $backUrl = $redirectTo === 'detail' && $orderId > 0 ? '/pesanan/detail?id=' . $orderId : '/pesanan';

    $res = cancelOrderByBuyer($orderId, $userId, $reason);
    if ($res['ok']) {
        $_SESSION['flash-pesanan'] = $res['message'];
    } else {
        $_SESSION['error-pesanan'] = $res['message'];
    }
    redirect($backUrl);
    exit();
}
