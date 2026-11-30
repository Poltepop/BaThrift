<?php

define('USER_TABLE', 'users');

function getAllUser(): array{
    global $conn;
    $role = 'admin';

    $stmt = mysqli_prepare($conn, "SELECT * FROM " . USER_TABLE . " WHERE role != ?");
    mysqli_stmt_bind_param($stmt, 's', $role);
    mysqli_stmt_execute($stmt);

    $result = mysqli_stmt_get_result($stmt);
    return mysqli_fetch_all($result, MYSQLI_ASSOC);
}

function getUserById(int $id): array{
    global $conn;
    
    $stmt = mysqli_prepare($conn, "SELECT * FROM " . USER_TABLE . " WHERE id = ?");
    mysqli_stmt_bind_param($stmt, 'i', $id);
    mysqli_stmt_execute($stmt);

    $result = mysqli_stmt_get_result($stmt);
    return mysqli_fetch_assoc($result);
}

function updateUser(array $data = []): void {
    global $conn;

    $sql = "UPDATE " . USER_TABLE . " SET "
         . "name = ?, "
         . "username = ?, "
         . "email = ?, "
         . "phone = ?, "
         . "bio = ?, "
         . "photo = ? "
         . "WHERE id = ?";

    $stmt = mysqli_prepare($conn, $sql);

    if ($stmt === false) {
        return;
    }

    mysqli_stmt_bind_param(
        $stmt,
        'ssssssi',
        $data['name'],
        $data['username'],
        $data['email'],
        $data['phone'],
        $data['bio'],
        $data['photo'],
        $data['id']
    );

    mysqli_stmt_execute($stmt);
}

function getUserByEmail(string $email): ?array{
    global $conn;

    $stmt = mysqli_prepare($conn, "SELECT * FROM " . USER_TABLE . " WHERE EMAIL = ?");
    mysqli_stmt_bind_param($stmt, 's', $email);
    mysqli_stmt_execute($stmt);

    $result = mysqli_stmt_get_result($stmt);
    return mysqli_fetch_assoc($result) ?: [];
}

function userAuthenticate(string $email, string $password): array|null{
    global $conn;

    $stmt = mysqli_prepare($conn, "SELECT * FROM " . USER_TABLE . " WHERE EMAIL = ? AND PASSWORD = ?");
    mysqli_stmt_bind_param($stmt, 'ss', $email, $password);
    mysqli_stmt_execute($stmt);

    $result = mysqli_stmt_get_result($stmt);
    return mysqli_fetch_assoc($result);
}

function isEmailUnique(string $email): bool{
    global $conn;

    $stmt = mysqli_prepare($conn, "SELECT * FROM " . USER_TABLE . " WHERE EMAIL = ?");
    mysqli_stmt_bind_param($stmt, 's', $email);
    mysqli_stmt_execute($stmt);

    $result = mysqli_stmt_get_result($stmt);

    if(mysqli_fetch_assoc($result) !== null){
        return false;
    }

    return true;
}

function storeDataUser(array $data = []): void{
    global $conn;

    $stmt = mysqli_prepare($conn, "INSERT INTO " . USER_TABLE . " (name, email, password, phone) VALUES (? , ?, ?, ?)");
    mysqli_stmt_bind_param($stmt, 'ssss', $data['name'], $data['email'], $data['password'], $data['phone']);
    mysqli_stmt_execute($stmt);
}

function deleteUserPhoto(int $id): void{
    global $conn;

    $emptyPhoto = '';
    $stmt = mysqli_prepare($conn, "UPDATE " . USER_TABLE . " SET photo = ? WHERE id = ?");
    if ($stmt === false) {
        return;
    }
    mysqli_stmt_bind_param($stmt, 'si', $emptyPhoto, $id);
    mysqli_stmt_execute($stmt);
}

function updateUserRole(int $id, string $role): void {
    global $conn;

    $stmt = mysqli_prepare($conn, "UPDATE " . USER_TABLE . " SET role = ? WHERE id = ?");
    if ($stmt === false) {
        return;
    }
    mysqli_stmt_bind_param($stmt, 'si', $role, $id);
    mysqli_stmt_execute($stmt);
}

/**
 * Statistik pengguna non-admin untuk halaman Admin Kelola Pengguna.
 */
function getAdminUserStats(): array {
    global $conn;

    $sql = "SELECT
                COUNT(*) AS total_users,
                COALESCE(SUM(CASE WHEN status = 'active' THEN 1 ELSE 0 END), 0) AS active_users,
                COALESCE(SUM(CASE WHEN status = 'suspended' THEN 1 ELSE 0 END), 0) AS suspended_users,
                COALESCE(SUM(CASE WHEN role = 'seller' THEN 1 ELSE 0 END), 0) AS seller_users,
                COALESCE(SUM(CASE WHEN role = 'buyer' THEN 1 ELSE 0 END), 0) AS buyer_users
            FROM " . USER_TABLE . "
            WHERE role <> 'admin'";

    $res = mysqli_query($conn, $sql);
    $row = $res ? (mysqli_fetch_assoc($res) ?: []) : [];

    return [
        'total_users'     => (int) ($row['total_users'] ?? 0),
        'active_users'    => (int) ($row['active_users'] ?? 0),
        'suspended_users' => (int) ($row['suspended_users'] ?? 0),
        'seller_users'    => (int) ($row['seller_users'] ?? 0),
        'buyer_users'     => (int) ($row['buyer_users'] ?? 0),
    ];
}

/**
 * Mengambil daftar pengguna non-admin beserta info toko & statistik pesanan untuk Admin.
 */
function getAdminUsers(array $filters = []): array {
    global $conn;

    $where = ["u.role <> 'admin'"];
    $types = '';
    $params = [];

    $role = trim((string) ($filters['role'] ?? 'all'));
    if (in_array($role, ['buyer', 'seller'], true)) {
        $where[] = 'u.role = ?';
        $types .= 's';
        $params[] = $role;
    }

    $status = trim((string) ($filters['status'] ?? 'all'));
    if (in_array($status, ['active', 'suspended'], true)) {
        $where[] = 'u.status = ?';
        $types .= 's';
        $params[] = $status;
    }

    $q = trim((string) ($filters['q'] ?? ''));
    if ($q !== '') {
        $like = '%' . $q . '%';
        $where[] = '(u.name LIKE ? OR u.username LIKE ? OR u.email LIKE ? OR u.phone LIKE ? OR s.name LIKE ?)';
        $types .= 'sssss';
        $params[] = $like;
        $params[] = $like;
        $params[] = $like;
        $params[] = $like;
        $params[] = $like;
    }

    $whereSql = implode(' AND ', $where);

    $sql = "SELECT
                u.id, u.role, u.status, u.suspend_reason, u.name, u.username, u.email, u.phone, u.created_at,
                s.id AS store_id, s.name AS store_name, s.status AS store_status,
                (SELECT a.city FROM addresses a WHERE a.user_id = u.id ORDER BY a.is_primary DESC, a.id DESC LIMIT 1) AS user_city,
                (SELECT COUNT(*) FROM orders o WHERE o.buyer_id = u.id) AS order_count
            FROM " . USER_TABLE . " u
            LEFT JOIN stores s ON s.user_id = u.id
            WHERE {$whereSql}
            ORDER BY FIELD(u.status, 'suspended', 'active'), u.created_at DESC, u.id DESC
            LIMIT 250";

    $stmt = mysqli_prepare($conn, $sql);
    if ($types !== '') {
        mysqli_stmt_bind_param($stmt, $types, ...$params);
    }
    mysqli_stmt_execute($stmt);
    $res = mysqli_stmt_get_result($stmt);
    $rows = $res ? mysqli_fetch_all($res, MYSQLI_ASSOC) : [];
    mysqli_stmt_close($stmt);

    return $rows;
}

/**
 * Admin men-suspend akun pengguna dengan alasan wajib dan mencatat activity_logs.
 */
function suspendUserByAdmin(int $userId, int $adminId, string $reason): array {
    global $conn;

    $cleanReason = trim($reason);
    if ($userId <= 0) {
        return ['ok' => false, 'message' => 'ID pengguna tidak valid.'];
    }
    if ($cleanReason === '') {
        return ['ok' => false, 'message' => 'Alasan suspend wajib diisi.'];
    }

    mysqli_begin_transaction($conn);
    try {
        $stmtSel = mysqli_prepare(
            $conn,
            'SELECT id, name, email, role, status FROM ' . USER_TABLE . ' WHERE id = ? FOR UPDATE'
        );
        mysqli_stmt_bind_param($stmtSel, 'i', $userId);
        mysqli_stmt_execute($stmtSel);
        $res = mysqli_stmt_get_result($stmtSel);
        $target = $res ? mysqli_fetch_assoc($res) : null;
        mysqli_stmt_close($stmtSel);

        if (!$target) {
            throw new RuntimeException('Akun pengguna tidak ditemukan.');
        }
        if (($target['role'] ?? '') === 'admin') {
            throw new RuntimeException('Akun administrator tidak dapat di-suspend.');
        }
        if (($target['status'] ?? '') === 'suspended') {
            throw new RuntimeException('Akun pengguna ini sudah berstatus suspended.');
        }

        $stmtUpd = mysqli_prepare(
            $conn,
            "UPDATE " . USER_TABLE . "
             SET status = 'suspended', suspend_reason = ?, updated_at = CURRENT_TIMESTAMP
             WHERE id = ?"
        );
        mysqli_stmt_bind_param($stmtUpd, 'si', $cleanReason, $userId);
        mysqli_stmt_execute($stmtUpd);
        mysqli_stmt_close($stmtUpd);

        $desc = 'Suspend akun ' . ($target['name'] ?? '') . ' (' . ($target['email'] ?? '') . '): ' . $cleanReason;
        $stmtLog = mysqli_prepare(
            $conn,
            "INSERT INTO activity_logs (admin_id, action, target_type, target_id, description)
             VALUES (?, 'suspend_user', 'user', ?, ?)"
        );
        mysqli_stmt_bind_param($stmtLog, 'iis', $adminId, $userId, $desc);
        mysqli_stmt_execute($stmtLog);
        mysqli_stmt_close($stmtLog);

        mysqli_commit($conn);
        return ['ok' => true, 'message' => 'Akun "' . ($target['name'] ?? '') . '" berhasil di-suspend.'];
    } catch (Throwable $e) {
        mysqli_rollback($conn);
        return ['ok' => false, 'message' => $e->getMessage()];
    }
}

/**
 * Admin mengaktifkan kembali akun pengguna yang di-suspend dan mencatat activity_logs.
 */
function activateUserByAdmin(int $userId, int $adminId): array {
    global $conn;

    if ($userId <= 0) {
        return ['ok' => false, 'message' => 'ID pengguna tidak valid.'];
    }

    mysqli_begin_transaction($conn);
    try {
        $stmtSel = mysqli_prepare(
            $conn,
            'SELECT id, name, email, role, status FROM ' . USER_TABLE . ' WHERE id = ? FOR UPDATE'
        );
        mysqli_stmt_bind_param($stmtSel, 'i', $userId);
        mysqli_stmt_execute($stmtSel);
        $res = mysqli_stmt_get_result($stmtSel);
        $target = $res ? mysqli_fetch_assoc($res) : null;
        mysqli_stmt_close($stmtSel);

        if (!$target) {
            throw new RuntimeException('Akun pengguna tidak ditemukan.');
        }
        if (($target['role'] ?? '') === 'admin') {
            throw new RuntimeException('Akun administrator tidak dapat diubah di halaman ini.');
        }
        if (($target['status'] ?? '') === 'active') {
            throw new RuntimeException('Akun pengguna ini sudah berstatus aktif.');
        }

        $stmtUpd = mysqli_prepare(
            $conn,
            "UPDATE " . USER_TABLE . "
             SET status = 'active', suspend_reason = NULL, updated_at = CURRENT_TIMESTAMP
             WHERE id = ?"
        );
        mysqli_stmt_bind_param($stmtUpd, 'i', $userId);
        mysqli_stmt_execute($stmtUpd);
        mysqli_stmt_close($stmtUpd);

        $desc = 'Mengaktifkan kembali akun ' . ($target['name'] ?? '') . ' (' . ($target['email'] ?? '') . ')';
        $stmtLog = mysqli_prepare(
            $conn,
            "INSERT INTO activity_logs (admin_id, action, target_type, target_id, description)
             VALUES (?, 'activate_user', 'user', ?, ?)"
        );
        mysqli_stmt_bind_param($stmtLog, 'iis', $adminId, $userId, $desc);
        mysqli_stmt_execute($stmtLog);
        mysqli_stmt_close($stmtLog);

        mysqli_commit($conn);
        return ['ok' => true, 'message' => 'Akun "' . ($target['name'] ?? '') . '" berhasil diaktifkan kembali.'];
    } catch (Throwable $e) {
        mysqli_rollback($conn);
        return ['ok' => false, 'message' => $e->getMessage()];
    }
}
