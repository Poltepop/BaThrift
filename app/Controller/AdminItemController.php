<?php

require_once __DIR__ . '/../Model/Item.php';
require_once __DIR__ . '/../Model/Report.php';

function mapAdminItemStatus(string $status): array {
    return match ($status) {
        'available'  => ['label' => 'TERSEDIA', 'class' => 'mb-status-available'],
        'reserved'   => ['label' => 'DIKUNCI ORDER', 'class' => 'mb-status-reserved'],
        'sold'       => ['label' => 'TERJUAL', 'class' => 'mb-status-sold'],
        'taken_down' => ['label' => 'TAKEN DOWN', 'class' => 'mb-status-takedown'],
        default      => ['label' => strtoupper($status), 'class' => 'mb-status-reserved'],
    };
}

function mapAdminItemCondition(string $condition): string {
    return match ($condition) {
        'like_new'    => 'LIKE NEW',
        'good'        => 'BAIK',
        'has_defects' => 'ADA MINUS',
        default       => strtoupper($condition),
    };
}

function index(): void {
    $filters = [
        'status'      => trim((string) ($_GET['status'] ?? 'all')),
        'category_id' => (int) ($_GET['category_id'] ?? 0),
        'q'           => trim((string) ($_GET['q'] ?? '')),
    ];

    $stats = getAdminItemStats();
    $reportStats = getAdminReportStats();
    $categories = getActiveCategories();
    $rawItems = getAdminItems($filters);

    $items = [];
    foreach ($rawItems as $row) {
        $status = (string) ($row['status'] ?? 'available');
        $stInfo = mapAdminItemStatus($status);
        $photoFile = (string) ($row['main_photo'] ?? '');
        $photoUrl = $photoFile !== ''
            ? url('/assets/img/items/' . $photoFile)
            : url('/assets/img/items/default.png');

        $items[] = [
            'id'              => (int) ($row['id'] ?? 0),
            'name'            => (string) ($row['name'] ?? 'Barang Thrift'),
            'description'     => (string) ($row['description'] ?? ''),
            'price'           => (int) round((float) ($row['price'] ?? 0)),
            'size'            => strtoupper((string) ($row['size'] ?? '-')),
            'condition_label' => mapAdminItemCondition((string) ($row['item_condition'] ?? 'good')),
            'defect_notes'    => (string) ($row['defect_notes'] ?? ''),
            'photo_url'       => $photoUrl,
            'status'          => $status,
            'status_label'    => $stInfo['label'],
            'status_class'    => $stInfo['class'],
            'category_name'   => (string) ($row['category_name'] ?? 'Lainnya'),
            'store_name'      => (string) ($row['store_name'] ?? 'Toko'),
            'store_status'    => (string) ($row['store_status'] ?? 'active'),
            'pending_reports' => (int) ($row['pending_reports'] ?? 0),
            'created_at_fmt'  => !empty($row['created_at']) ? date('d M Y • H:i', strtotime((string) $row['created_at'])) . ' WIB' : '-',
            'can_takedown'    => in_array($status, ['available', 'reserved'], true),
            'can_restore'     => $status === 'taken_down',
        ];
    }

    $flashSuccess = (string) ($_SESSION['flash-admin-barang'] ?? '');
    $flashError = (string) ($_SESSION['error-admin-barang'] ?? '');
    unset($_SESSION['flash-admin-barang'], $_SESSION['error-admin-barang']);

    $user = $_SESSION['user'] ?? [];
    $adminUser = [
        'username'   => strtoupper((string) ($user['username'] ?? $user['name'] ?? 'ADMIN')),
        'role_label' => 'MASTER CONTROL',
    ];

    Render('admin/moderasi-barang', [
        'title'         => 'Moderasi Barang - Admin BaThrift',
        'admin_user'    => $adminUser,
        'stats'         => $stats,
        'pendingReport' => (int) ($reportStats['pending_reports'] ?? 0),
        'categories'    => $categories,
        'items'         => $items,
        'filters'       => $filters,
        'flashSuccess'  => $flashSuccess,
        'flashError'    => $flashError,
    ]);
}

function takedown(): void {
    if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
        redirect('/admin/barang');
        exit();
    }

    $adminId = (int) ($_SESSION['user']['id'] ?? 0);
    $itemId = (int) ($_POST['item_id'] ?? 0);
    $reason = trim((string) ($_POST['reason'] ?? ''));

    $res = takedownItemByAdmin($itemId, $adminId, $reason);
    if ($res['ok']) {
        $_SESSION['flash-admin-barang'] = $res['message'];
    } else {
        $_SESSION['error-admin-barang'] = $res['message'];
    }

    redirect('/admin/barang');
    exit();
}

function restore(): void {
    if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
        redirect('/admin/barang');
        exit();
    }

    $adminId = (int) ($_SESSION['user']['id'] ?? 0);
    $itemId = (int) ($_POST['item_id'] ?? 0);

    $res = restoreItemByAdmin($itemId, $adminId);
    if ($res['ok']) {
        $_SESSION['flash-admin-barang'] = $res['message'];
    } else {
        $_SESSION['error-admin-barang'] = $res['message'];
    }

    redirect('/admin/barang');
    exit();
}
