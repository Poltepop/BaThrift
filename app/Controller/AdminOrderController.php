<?php

require_once __DIR__ . '/../Model/Order.php';

function getAdminPaymentConfig(): array {
    $cfg = require __DIR__ . '/../config/payment.php';
    return is_array($cfg) ? $cfg : ['admin_accounts' => []];
}

function mapAdminOrderStatus(string $status): array {
    return match ($status) {
        'awaiting_payment' => ['label' => 'MENUNGGU BAYAR', 'class' => 'po-status-awaiting'],
        'processing'       => ['label' => 'DIPROSES', 'class' => 'po-status-processing'],
        'shipped'          => ['label' => 'DIKIRIM', 'class' => 'po-status-shipped'],
        'delivered'        => ['label' => 'DITERIMA', 'class' => 'po-status-delivered'],
        'completed'        => ['label' => 'SELESAI', 'class' => 'po-status-completed'],
        'disputed'         => ['label' => 'SENGKETA', 'class' => 'po-status-disputed'],
        'cancelled'        => ['label' => 'DIBATALKAN', 'class' => 'po-status-cancelled'],
        default            => ['label' => strtoupper($status), 'class' => 'po-status-awaiting'],
    };
}

function mapAdminPaymentStatus(?string $status): array {
    return match ($status) {
        'waiting_verification' => ['label' => 'PERLU VERIFIKASI', 'class' => 'po-pay-waiting'],
        'verified'             => ['label' => 'TERVERIFIKASI', 'class' => 'po-pay-verified'],
        'rejected'             => ['label' => 'DITOLAK', 'class' => 'po-pay-rejected'],
        default                => ['label' => 'BELUM UPLOAD', 'class' => 'po-pay-none'],
    };
}

function buildAdminInitials(string $name): string {
    $words = preg_split('/\s+/', trim($name)) ?: [];
    $initials = '';
    foreach ($words as $w) {
        if ($w !== '') {
            $initials .= strtoupper(mb_substr($w, 0, 1, 'UTF-8'));
        }
        if (mb_strlen($initials, 'UTF-8') >= 2) {
            break;
        }
    }
    return $initials !== '' ? $initials : 'BT';
}

function index(): void {
    $filters = [
        'status' => trim((string) ($_GET['status'] ?? 'all')),
        'from'   => trim((string) ($_GET['from'] ?? '')),
        'to'     => trim((string) ($_GET['to'] ?? '')),
        'q'      => trim((string) ($_GET['q'] ?? '')),
    ];

    $stats = getAdminOrderStats();
    $rawOrders = getAdminOrders($filters);
    $paymentConfig = getAdminPaymentConfig();

    $orders = [];
    foreach ($rawOrders as $row) {
        $orderStatusInfo = mapAdminOrderStatus((string) ($row['status'] ?? 'awaiting_payment'));
        $payStatusInfo = mapAdminPaymentStatus($row['payment_status'] ?? null);
        $buyerDisplay = !empty($row['buyer_username'])
            ? '@' . $row['buyer_username']
            : (string) ($row['buyer_name'] ?? 'Pembeli');

        $orders[] = [
            'id'                  => (int) $row['id'],
            'order_code'          => (string) $row['order_code'],
            'created_date'        => date('d M Y', strtotime((string) $row['created_at'])),
            'created_time'        => date('H:i', strtotime((string) $row['created_at'])) . ' WIB',
            'buyer_initials'      => buildAdminInitials((string) ($row['buyer_name'] ?? 'BT')),
            'buyer_display'       => $buyerDisplay,
            'buyer_city'          => (string) ($row['buyer_city'] ?: 'Indonesia'),
            'store_name'          => (string) ($row['store_name'] ?? 'Toko'),
            'store_status'        => (string) ($row['store_status'] ?? 'active'),
            'item_count'          => (int) ($row['item_count'] ?? 1),
            'first_item_name'     => (string) ($row['first_item_name'] ?? '-'),
            'total_price'         => (int) round((float) ($row['total_price'] ?? 0)),
            'status'              => (string) ($row['status'] ?? 'awaiting_payment'),
            'status_label'        => $orderStatusInfo['label'],
            'status_class'        => $orderStatusInfo['class'],
            'tracking_number'     => (string) ($row['tracking_number'] ?? ''),
            'payment_id'          => (int) ($row['payment_id'] ?? 0),
            'payment_status'      => (string) ($row['payment_status'] ?? ''),
            'payment_label'       => $payStatusInfo['label'],
            'payment_class'       => $payStatusInfo['class'],
            'payment_amount'      => (int) round((float) ($row['payment_amount'] ?? 0)),
            'sender_bank'         => (string) ($row['sender_bank'] ?? ''),
            'sender_account_name' => (string) ($row['sender_account_name'] ?? ''),
            'proof_photo'         => (string) ($row['proof_photo'] ?? ''),
            'payment_admin_note'  => (string) ($row['payment_admin_note'] ?? ''),
        ];
    }

    $flashSuccess = (string) ($_SESSION['flash-admin-pesanan'] ?? '');
    $flashError = (string) ($_SESSION['error-admin-pesanan'] ?? '');
    unset($_SESSION['flash-admin-pesanan'], $_SESSION['error-admin-pesanan']);

    $user = $_SESSION['user'] ?? [];
    $adminUser = [
        'username'   => strtoupper((string) ($user['username'] ?? $user['name'] ?? 'ADMIN')),
        'role_label' => 'MASTER CONTROL',
    ];

    Render('admin/pantau-pesanan', [
        'title'         => 'Pantau Pesanan - Admin BaThrift',
        'admin_user'    => $adminUser,
        'stats'         => $stats,
        'orders'        => $orders,
        'filters'       => $filters,
        'adminAccounts' => $paymentConfig['admin_accounts'] ?? [],
        'flashSuccess'  => $flashSuccess,
        'flashError'    => $flashError,
    ]);
}

function verifyPayment(): void {
    if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
        redirect('/admin/pesanan');
        exit();
    }

    $adminId = (int) ($_SESSION['user']['id'] ?? 0);
    $orderId = (int) ($_POST['order_id'] ?? 0);
    $paymentId = (int) ($_POST['payment_id'] ?? 0);

    $res = verifyOrderPaymentByAdmin($orderId, $paymentId, $adminId);
    if ($res['ok']) {
        $_SESSION['flash-admin-pesanan'] = $res['message'];
    } else {
        $_SESSION['error-admin-pesanan'] = $res['message'];
    }
    redirect('/admin/pesanan');
    exit();
}

function rejectPayment(): void {
    if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
        redirect('/admin/pesanan');
        exit();
    }

    $adminId = (int) ($_SESSION['user']['id'] ?? 0);
    $orderId = (int) ($_POST['order_id'] ?? 0);
    $paymentId = (int) ($_POST['payment_id'] ?? 0);
    $reason = trim((string) ($_POST['reason'] ?? ''));

    $res = rejectOrderPaymentByAdmin($orderId, $paymentId, $adminId, $reason);
    if ($res['ok']) {
        $_SESSION['flash-admin-pesanan'] = $res['message'];
    } else {
        $_SESSION['error-admin-pesanan'] = $res['message'];
    }
    redirect('/admin/pesanan');
    exit();
}

function completeOrder(): void {
    if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
        redirect('/admin/pesanan');
        exit();
    }

    $adminId = (int) ($_SESSION['user']['id'] ?? 0);
    $orderId = (int) ($_POST['order_id'] ?? 0);

    $res = completeOrderByAdmin($orderId, $adminId);
    if ($res['ok']) {
        $_SESSION['flash-admin-pesanan'] = $res['message'];
    } else {
        $_SESSION['error-admin-pesanan'] = $res['message'];
    }
    redirect('/admin/pesanan');
    exit();
}

function forceCancel(): void {
    if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
        redirect('/admin/pesanan');
        exit();
    }

    $adminId = (int) ($_SESSION['user']['id'] ?? 0);
    $orderId = (int) ($_POST['order_id'] ?? 0);
    $reason = trim((string) ($_POST['reason'] ?? ''));

    $res = forceCancelOrderByAdmin($orderId, $adminId, $reason);
    if ($res['ok']) {
        $_SESSION['flash-admin-pesanan'] = $res['message'];
    } else {
        $_SESSION['error-admin-pesanan'] = $res['message'];
    }
    redirect('/admin/pesanan');
    exit();
}

function exportCsv(): void {
    $filters = [
        'status' => trim((string) ($_GET['status'] ?? 'all')),
        'from'   => trim((string) ($_GET['from'] ?? '')),
        'to'     => trim((string) ($_GET['to'] ?? '')),
        'q'      => trim((string) ($_GET['q'] ?? '')),
    ];

    $orders = getAdminOrders($filters);

    header('Content-Type: text/csv; charset=UTF-8');
    header('Content-Disposition: attachment; filename="bathrift-orders-' . date('Ymd-His') . '.csv"');

    $out = fopen('php://output', 'w');
    fputcsv($out, ['Order Code', 'Tanggal', 'Pembeli', 'Toko', 'Jumlah Item', 'Total Harga', 'Status Order', 'Status Pembayaran', 'Bank Pengirim', 'Resi']);

    foreach ($orders as $row) {
        fputcsv($out, [
            $row['order_code'],
            $row['created_at'],
            $row['buyer_name'],
            $row['store_name'],
            $row['item_count'],
            $row['total_price'],
            $row['status'],
            $row['payment_status'] ?: 'belum_upload',
            $row['sender_bank'] ?: '-',
            $row['tracking_number'] ?: '-',
        ]);
    }
    fclose($out);
    exit();
}
