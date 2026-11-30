<?php

require_once __DIR__ . '/../Model/Report.php';

function mapAdminReportStatus(string $status): array {
    return match ($status) {
        'pending'   => ['label' => 'MENUNGGU TINJAUAN', 'class' => 'lb-adm-status-pending'],
        'actioned'  => ['label' => 'DITINDAK (TAKEDOWN)', 'class' => 'lb-adm-status-actioned'],
        'dismissed' => ['label' => 'DITOLAK', 'class' => 'lb-adm-status-dismissed'],
        default     => ['label' => strtoupper($status), 'class' => 'lb-adm-status-pending'],
    };
}

function index(): void {
    $filters = [
        'status' => trim((string) ($_GET['status'] ?? 'all')),
        'q'      => trim((string) ($_GET['q'] ?? '')),
    ];

    $stats = getAdminReportStats();
    $rawReports = getAdminReports($filters);

    $reports = [];
    foreach ($rawReports as $row) {
        $stInfo = mapAdminReportStatus((string) ($row['status'] ?? 'pending'));
        $photoFile = (string) ($row['item_photo'] ?? '');
        $photoUrl = $photoFile !== ''
            ? url('/assets/img/items/' . $photoFile)
            : url('/assets/img/items/default.png');

        $reports[] = [
            'id'                => (int) ($row['id'] ?? 0),
            'item_id'           => (int) ($row['item_id'] ?? 0),
            'item_name'         => (string) ($row['item_name'] ?? 'Barang Thrift'),
            'item_photo'        => $photoUrl,
            'item_price'        => (int) round((float) ($row['item_price'] ?? 0)),
            'item_status'       => (string) ($row['item_status'] ?? 'available'),
            'store_name'        => (string) ($row['store_name'] ?? 'Toko'),
            'reporter_name'     => (string) ($row['reporter_name'] ?? 'Pembeli'),
            'reporter_username' => (string) ($row['reporter_username'] ?? ''),
            'reporter_email'    => (string) ($row['reporter_email'] ?? ''),
            'reason'            => (string) ($row['reason'] ?? ''),
            'status'            => (string) ($row['status'] ?? 'pending'),
            'status_label'      => $stInfo['label'],
            'status_class'      => $stInfo['class'],
            'admin_note'        => (string) ($row['admin_note'] ?? ''),
            'handled_by_name'   => (string) ($row['handled_by_name'] ?? ''),
            'handled_at_fmt'    => !empty($row['handled_at']) ? date('d M Y • H:i', strtotime((string) $row['handled_at'])) . ' WIB' : '',
            'created_at_fmt'    => !empty($row['created_at']) ? date('d M Y • H:i', strtotime((string) $row['created_at'])) . ' WIB' : '-',
        ];
    }

    $flashSuccess = (string) ($_SESSION['flash-admin-laporan'] ?? '');
    $flashError = (string) ($_SESSION['error-admin-laporan'] ?? '');
    unset($_SESSION['flash-admin-laporan'], $_SESSION['error-admin-laporan']);

    $user = $_SESSION['user'] ?? [];
    $adminUser = [
        'username'   => strtoupper((string) ($user['username'] ?? $user['name'] ?? 'ADMIN')),
        'role_label' => 'MASTER CONTROL',
    ];

    Render('admin/laporan-barang', [
        'title'        => 'Laporan Barang - Admin BaThrift',
        'admin_user'   => $adminUser,
        'stats'        => $stats,
        'reports'      => $reports,
        'filters'      => $filters,
        'flashSuccess' => $flashSuccess,
        'flashError'   => $flashError,
    ]);
}

function tindak(): void {
    if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
        redirect('/admin/laporan');
        exit();
    }

    $adminId = (int) ($_SESSION['user']['id'] ?? 0);
    $reportId = (int) ($_POST['report_id'] ?? 0);
    $decision = trim((string) ($_POST['decision'] ?? ''));
    $adminNote = trim((string) ($_POST['admin_note'] ?? ''));

    $res = handleItemReportByAdmin($reportId, $adminId, $decision, $adminNote);
    if ($res['ok']) {
        $_SESSION['flash-admin-laporan'] = $res['message'];
    } else {
        $_SESSION['error-admin-laporan'] = $res['message'];
    }

    redirect('/admin/laporan');
    exit();
}
