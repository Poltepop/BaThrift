<?php

define('ITEM_REPORTS_TABLE', 'item_reports');

/**
 * Statistik laporan barang untuk dashboard & halaman Admin Laporan Barang.
 */
function getAdminReportStats(): array {
    global $conn;

    $sql = "SELECT
                COUNT(*) AS total_reports,
                COALESCE(SUM(CASE WHEN status = 'pending' THEN 1 ELSE 0 END), 0) AS pending_reports,
                COALESCE(SUM(CASE WHEN status = 'actioned' THEN 1 ELSE 0 END), 0) AS actioned_reports,
                COALESCE(SUM(CASE WHEN status = 'dismissed' THEN 1 ELSE 0 END), 0) AS dismissed_reports
            FROM " . ITEM_REPORTS_TABLE;

    $res = mysqli_query($conn, $sql);
    $row = $res ? (mysqli_fetch_assoc($res) ?: []) : [];

    return [
        'total_reports'     => (int) ($row['total_reports'] ?? 0),
        'pending_reports'   => (int) ($row['pending_reports'] ?? 0),
        'actioned_reports'  => (int) ($row['actioned_reports'] ?? 0),
        'dismissed_reports' => (int) ($row['dismissed_reports'] ?? 0),
    ];
}

/**
 * Mengambil daftar laporan barang dari pembeli beserta detail barang, toko, dan pelapor.
 */
function getAdminReports(array $filters = []): array {
    global $conn;

    $where = [];
    $types = '';
    $params = [];

    $status = trim((string) ($filters['status'] ?? 'all'));
    if (in_array($status, ['pending', 'actioned', 'dismissed'], true)) {
        $where[] = 'r.status = ?';
        $types .= 's';
        $params[] = $status;
    }

    $q = trim((string) ($filters['q'] ?? ''));
    if ($q !== '') {
        $like = '%' . $q . '%';
        $where[] = '(i.name LIKE ? OR s.name LIKE ? OR u.name LIKE ? OR u.email LIKE ? OR r.reason LIKE ?)';
        $types .= 'sssss';
        $params[] = $like;
        $params[] = $like;
        $params[] = $like;
        $params[] = $like;
        $params[] = $like;
    }

    $whereSql = !empty($where) ? 'WHERE ' . implode(' AND ', $where) : '';

    $sql = "SELECT
                r.id, r.item_id, r.reporter_id, r.reason, r.status, r.admin_note,
                r.handled_by, r.handled_at, r.created_at,
                i.name AS item_name, i.main_photo AS item_photo, i.price AS item_price, i.status AS item_status,
                s.id AS store_id, s.name AS store_name,
                u.name AS reporter_name, u.username AS reporter_username, u.email AS reporter_email,
                adm.name AS handled_by_name
            FROM " . ITEM_REPORTS_TABLE . " r
            INNER JOIN items i ON i.id = r.item_id
            INNER JOIN stores s ON s.id = i.store_id
            INNER JOIN users u ON u.id = r.reporter_id
            LEFT JOIN users adm ON adm.id = r.handled_by
            {$whereSql}
            ORDER BY FIELD(r.status, 'pending', 'actioned', 'dismissed'), r.created_at DESC, r.id DESC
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
 * Admin menindaklanjuti laporan barang (actioned = takedown barang, dismissed = tolak laporan).
 */
function handleItemReportByAdmin(int $reportId, int $adminId, string $decision, string $adminNote): array {
    global $conn;

    $cleanNote = trim($adminNote);
    if ($reportId <= 0 || !in_array($decision, ['actioned', 'dismissed'], true)) {
        return ['ok' => false, 'message' => 'Parameter tindak lanjut laporan tidak valid.'];
    }
    if ($cleanNote === '') {
        return ['ok' => false, 'message' => 'Catatan admin wajib diisi.'];
    }

    mysqli_begin_transaction($conn);
    try {
        $stmtSel = mysqli_prepare(
            $conn,
            "SELECT r.id, r.item_id, r.status, i.name AS item_name
             FROM " . ITEM_REPORTS_TABLE . " r
             INNER JOIN items i ON i.id = r.item_id
             WHERE r.id = ? FOR UPDATE"
        );
        mysqli_stmt_bind_param($stmtSel, 'i', $reportId);
        mysqli_stmt_execute($stmtSel);
        $res = mysqli_stmt_get_result($stmtSel);
        $report = $res ? mysqli_fetch_assoc($res) : null;
        mysqli_stmt_close($stmtSel);

        if (!$report) {
            throw new RuntimeException('Laporan barang tidak ditemukan.');
        }
        if (($report['status'] ?? '') !== 'pending') {
            throw new RuntimeException('Laporan ini sudah ditindaklanjuti sebelumnya.');
        }

        $stmtUpd = mysqli_prepare(
            $conn,
            "UPDATE " . ITEM_REPORTS_TABLE . "
             SET status = ?, admin_note = ?, handled_by = ?, handled_at = CURRENT_TIMESTAMP
             WHERE id = ?"
        );
        mysqli_stmt_bind_param($stmtUpd, 'ssii', $decision, $cleanNote, $adminId, $reportId);
        mysqli_stmt_execute($stmtUpd);
        mysqli_stmt_close($stmtUpd);

        $itemId = (int) $report['item_id'];
        if ($decision === 'actioned') {
            $stmtItem = mysqli_prepare(
                $conn,
                "UPDATE items SET status = 'taken_down', updated_at = CURRENT_TIMESTAMP WHERE id = ? AND status IN ('available', 'reserved')"
            );
            mysqli_stmt_bind_param($stmtItem, 'i', $itemId);
            mysqli_stmt_execute($stmtItem);
            mysqli_stmt_close($stmtItem);
        }

        $actionName = $decision === 'actioned' ? 'takedown_item' : 'dismiss_report';
        $targetType = $decision === 'actioned' ? 'item' : 'report';
        $targetId = $decision === 'actioned' ? $itemId : $reportId;
        $desc = ($decision === 'actioned'
            ? 'Menurunkan barang "' . ($report['item_name'] ?? '') . '" dari laporan #' . $reportId
            : 'Menolak laporan barang #' . $reportId) . ': ' . $cleanNote;

        $stmtLog = mysqli_prepare(
            $conn,
            "INSERT INTO activity_logs (admin_id, action, target_type, target_id, description)
             VALUES (?, ?, ?, ?, ?)"
        );
        mysqli_stmt_bind_param($stmtLog, 'issis', $adminId, $actionName, $targetType, $targetId, $desc);
        mysqli_stmt_execute($stmtLog);
        mysqli_stmt_close($stmtLog);

        mysqli_commit($conn);
        return [
            'ok'      => true,
            'message' => $decision === 'actioned'
                ? 'Laporan #' . $reportId . ' ditindak: barang diturunkan (taken down).'
                : 'Laporan #' . $reportId . ' ditolak (dismissed).',
        ];
    } catch (Throwable $e) {
        mysqli_rollback($conn);
        return ['ok' => false, 'message' => $e->getMessage()];
    }
}
