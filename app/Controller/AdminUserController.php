<?php

require_once __DIR__ . '/../Model/User.php';
require_once __DIR__ . '/../utils/getInitials.php';

function index(): void {
    $filters = [
        'role'   => trim((string) ($_GET['role'] ?? 'all')),
        'status' => trim((string) ($_GET['status'] ?? 'all')),
        'q'      => trim((string) ($_GET['q'] ?? '')),
    ];

    $stats = getAdminUserStats();
    $rawUsers = getAdminUsers($filters);

    $users = [];
    foreach ($rawUsers as $row) {
        $role = (string) ($row['role'] ?? 'buyer');
        $status = (string) ($row['status'] ?? 'active');
        $name = (string) ($row['name'] ?? 'Pengguna');

        $users[] = [
            'id'             => (int) ($row['id'] ?? 0),
            'name'           => $name,
            'initials'       => getInitials($name),
            'username'       => (string) ($row['username'] ?? ''),
            'email'          => (string) ($row['email'] ?? ''),
            'phone'          => (string) ($row['phone'] ?: '-'),
            'city'           => (string) ($row['user_city'] ?: 'Indonesia'),
            'role'           => $role,
            'role_label'     => $role === 'seller' ? 'SELLER / TOKO' : 'BUYER',
            'status'         => $status,
            'status_label'   => $status === 'suspended' ? 'SUSPENDED' : 'AKTIF',
            'suspend_reason' => (string) ($row['suspend_reason'] ?? ''),
            'store_name'     => (string) ($row['store_name'] ?? ''),
            'store_status'   => (string) ($row['store_status'] ?? ''),
            'order_count'    => (int) ($row['order_count'] ?? 0),
            'joined_fmt'     => !empty($row['created_at']) ? date('d M Y', strtotime((string) $row['created_at'])) : '-',
        ];
    }

    $flashSuccess = (string) ($_SESSION['flash-admin-pengguna'] ?? '');
    $flashError = (string) ($_SESSION['error-admin-pengguna'] ?? '');
    unset($_SESSION['flash-admin-pengguna'], $_SESSION['error-admin-pengguna']);

    $user = $_SESSION['user'] ?? [];
    $adminUser = [
        'username'   => strtoupper((string) ($user['username'] ?? $user['name'] ?? 'ADMIN')),
        'role_label' => 'MASTER CONTROL',
    ];

    Render('admin/kelola-pengguna', [
        'title'        => 'Kelola Pengguna - Admin BaThrift',
        'admin_user'   => $adminUser,
        'stats'        => $stats,
        'users'        => $users,
        'filters'      => $filters,
        'flashSuccess' => $flashSuccess,
        'flashError'   => $flashError,
    ]);
}

function suspend(): void {
    if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
        redirect('/admin/pengguna');
        exit();
    }

    $adminId = (int) ($_SESSION['user']['id'] ?? 0);
    $userId = (int) ($_POST['user_id'] ?? 0);
    $reason = trim((string) ($_POST['reason'] ?? ''));

    $res = suspendUserByAdmin($userId, $adminId, $reason);
    if ($res['ok']) {
        $_SESSION['flash-admin-pengguna'] = $res['message'];
    } else {
        $_SESSION['error-admin-pengguna'] = $res['message'];
    }

    redirect('/admin/pengguna');
    exit();
}

function activate(): void {
    if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
        redirect('/admin/pengguna');
        exit();
    }

    $adminId = (int) ($_SESSION['user']['id'] ?? 0);
    $userId = (int) ($_POST['user_id'] ?? 0);

    $res = activateUserByAdmin($userId, $adminId);
    if ($res['ok']) {
        $_SESSION['flash-admin-pengguna'] = $res['message'];
    } else {
        $_SESSION['error-admin-pengguna'] = $res['message'];
    }

    redirect('/admin/pengguna');
    exit();
}
