<?php

function getActiveCategories(): array {
    global $conn;

    $stmt = mysqli_prepare(
        $conn,
        "SELECT id, name FROM categories WHERE is_active = 1 ORDER BY name ASC"
    );
    mysqli_stmt_execute($stmt);
    $result = mysqli_stmt_get_result($stmt);

    return $result ? mysqli_fetch_all($result, MYSQLI_ASSOC) : [];
}

function categoryExists(int $categoryId): bool {
    global $conn;

    $stmt = mysqli_prepare(
        $conn,
        "SELECT id FROM categories WHERE id = ? AND is_active = 1 LIMIT 1"
    );
    mysqli_stmt_bind_param($stmt, 'i', $categoryId);
    mysqli_stmt_execute($stmt);
    $result = mysqli_stmt_get_result($stmt);

    return mysqli_fetch_assoc($result) !== null;
}

function createItem(array $data): int {
    global $conn;

    $stmt = mysqli_prepare(
        $conn,
        "INSERT INTO items (store_id, category_id, name, description, price, size, item_condition, defect_notes, main_photo, status) "
        . "VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?)"
    );
    mysqli_stmt_bind_param(
        $stmt,
        'iissdsssss',
        $data['store_id'],
        $data['category_id'],
        $data['name'],
        $data['description'],
        $data['price'],
        $data['size'],
        $data['item_condition'],
        $data['defect_notes'],
        $data['main_photo'],
        $data['status']
    );
    mysqli_stmt_execute($stmt);

    return (int) mysqli_insert_id($conn);
}

function addItemPhotos(int $itemId, array $filenames): void {
    global $conn;

    if (empty($filenames)) {
        return;
    }

    $stmt = mysqli_prepare(
        $conn,
        "INSERT INTO item_photos (item_id, photo_file, sort_order) VALUES (?, ?, ?)"
    );

    foreach ($filenames as $index => $filename) {
        $sortOrder = (int) $index;
        mysqli_stmt_bind_param($stmt, 'isi', $itemId, $filename, $sortOrder);
        mysqli_stmt_execute($stmt);
    }
}

function getSellerItemsByStoreId(int $storeId): array {
    global $conn;

    $stmt = mysqli_prepare(
        $conn,
        "SELECT i.*, c.name AS category_name "
        . "FROM items i "
        . "LEFT JOIN categories c ON c.id = i.category_id "
        . "WHERE i.store_id = ? "
        . "ORDER BY i.created_at DESC, i.id DESC"
    );
    mysqli_stmt_bind_param($stmt, 'i', $storeId);
    mysqli_stmt_execute($stmt);
    $result = mysqli_stmt_get_result($stmt);

    return $result ? mysqli_fetch_all($result, MYSQLI_ASSOC) : [];
}

function getItemByIdAndStoreId(int $itemId, int $storeId): ?array {
    global $conn;

    $stmt = mysqli_prepare(
        $conn,
        "SELECT * FROM items WHERE id = ? AND store_id = ? LIMIT 1"
    );
    mysqli_stmt_bind_param($stmt, 'ii', $itemId, $storeId);
    mysqli_stmt_execute($stmt);
    $result = mysqli_stmt_get_result($stmt);

    return mysqli_fetch_assoc($result) ?: null;
}

function getItemPhotos(int $itemId): array {
    global $conn;

    $stmt = mysqli_prepare(
        $conn,
        "SELECT id, item_id, photo_file, sort_order "
        . "FROM item_photos "
        . "WHERE item_id = ? "
        . "ORDER BY sort_order ASC, id ASC"
    );
    mysqli_stmt_bind_param($stmt, 'i', $itemId);
    mysqli_stmt_execute($stmt);
    $result = mysqli_stmt_get_result($stmt);

    return $result ? mysqli_fetch_all($result, MYSQLI_ASSOC) : [];
}

function itemHasOrders(int $itemId): bool {
    global $conn;

    $stmt = mysqli_prepare(
        $conn,
        "SELECT id FROM order_items WHERE item_id = ? LIMIT 1"
    );
    mysqli_stmt_bind_param($stmt, 'i', $itemId);
    mysqli_stmt_execute($stmt);
    $result = mysqli_stmt_get_result($stmt);

    return mysqli_fetch_assoc($result) !== null;
}

function updateItem(int $itemId, int $storeId, array $data): bool {
    global $conn;

    $stmt = mysqli_prepare(
        $conn,
        "UPDATE items SET "
        . "category_id = ?, "
        . "name = ?, "
        . "description = ?, "
        . "price = ?, "
        . "size = ?, "
        . "item_condition = ?, "
        . "defect_notes = ?, "
        . "main_photo = ?, "
        . "updated_at = CURRENT_TIMESTAMP "
        . "WHERE id = ? AND store_id = ?"
    );
    mysqli_stmt_bind_param(
        $stmt,
        'issdssssii',
        $data['category_id'],
        $data['name'],
        $data['description'],
        $data['price'],
        $data['size'],
        $data['item_condition'],
        $data['defect_notes'],
        $data['main_photo'],
        $itemId,
        $storeId
    );

    return mysqli_stmt_execute($stmt);
}

function syncItemPhotosOnUpdate(int $itemId, array $keptPhotoIds, array $newFilenames): string {
    global $conn;

    $existing = getItemPhotos($itemId);
    $keptMap = array_flip(array_map('intval', $keptPhotoIds));
    $orderedFiles = [];

    foreach ($existing as $photo) {
        $photoId = (int) $photo['id'];
        if (isset($keptMap[$photoId])) {
            $orderedFiles[] = (string) $photo['photo_file'];
        } else {
            $delStmt = mysqli_prepare($conn, "DELETE FROM item_photos WHERE id = ? AND item_id = ?");
            mysqli_stmt_bind_param($delStmt, 'ii', $photoId, $itemId);
            mysqli_stmt_execute($delStmt);

            $filePath = __DIR__ . '/../../assets/img/items/' . $photo['photo_file'];
            if (!empty($photo['photo_file']) && is_file($filePath)) {
                @unlink($filePath);
            }
        }
    }

    $sortOrder = count($orderedFiles);
    if (!empty($newFilenames)) {
        $insStmt = mysqli_prepare(
            $conn,
            "INSERT INTO item_photos (item_id, photo_file, sort_order) VALUES (?, ?, ?)"
        );
        foreach ($newFilenames as $filename) {
            mysqli_stmt_bind_param($insStmt, 'isi', $itemId, $filename, $sortOrder);
            mysqli_stmt_execute($insStmt);
            $orderedFiles[] = $filename;
            $sortOrder++;
        }
    }

    return $orderedFiles[0] ?? '';
}

function deleteItemByIdAndStoreId(int $itemId, int $storeId): bool {
    global $conn;

    $photos = getItemPhotos($itemId);
    $item = getItemByIdAndStoreId($itemId, $storeId);
    if ($item === null) {
        return false;
    }

    mysqli_begin_transaction($conn);
    try {
        $delCart = mysqli_prepare($conn, "DELETE FROM cart_items WHERE item_id = ?");
        mysqli_stmt_bind_param($delCart, 'i', $itemId);
        mysqli_stmt_execute($delCart);

        $delPhotos = mysqli_prepare($conn, "DELETE FROM item_photos WHERE item_id = ?");
        mysqli_stmt_bind_param($delPhotos, 'i', $itemId);
        mysqli_stmt_execute($delPhotos);

        $delItem = mysqli_prepare($conn, "DELETE FROM items WHERE id = ? AND store_id = ?");
        mysqli_stmt_bind_param($delItem, 'ii', $itemId, $storeId);
        mysqli_stmt_execute($delItem);

        $affected = mysqli_stmt_affected_rows($delItem);
        mysqli_commit($conn);

        if ($affected > 0) {
            foreach ($photos as $photo) {
                $filePath = __DIR__ . '/../../assets/img/items/' . ($photo['photo_file'] ?? '');
                if (!empty($photo['photo_file']) && is_file($filePath)) {
                    @unlink($filePath);
                }
            }
            if (!empty($item['main_photo'])) {
                $mainPath = __DIR__ . '/../../assets/img/items/' . $item['main_photo'];
                if (is_file($mainPath)) {
                    @unlink($mainPath);
                }
            }
            return true;
        }
        return false;
    } catch (Throwable $e) {
        mysqli_rollback($conn);
        return false;
    }
}

function getUserCartCount(int $userId): int {
    global $conn;

    if ($userId <= 0) {
        return 0;
    }

    $stmt = mysqli_prepare($conn, "SELECT COUNT(*) AS total FROM cart_items WHERE user_id = ?");
    mysqli_stmt_bind_param($stmt, 'i', $userId);
    mysqli_stmt_execute($stmt);
    $result = mysqli_stmt_get_result($stmt);
    $row = mysqli_fetch_assoc($result);

    return (int) ($row['total'] ?? 0);
}

function getCatalogItems(array $filters = [], int $limit = 12, int $offset = 0): array {
    global $conn;

    $where = [
        "i.status IN ('available', 'sold')",
        "s.status = 'active'",
    ];
    $types = '';
    $params = [];

    $keyword = trim((string) ($filters['keyword'] ?? ''));
    if ($keyword !== '') {
        $like = '%' . $keyword . '%';
        $where[] = "(i.name LIKE ? OR i.description LIKE ? OR s.name LIKE ? OR c.name LIKE ?)";
        $types .= 'ssss';
        $params[] = $like;
        $params[] = $like;
        $params[] = $like;
        $params[] = $like;
    }

    $categoryId = (int) ($filters['category_id'] ?? 0);
    if ($categoryId > 0) {
        $where[] = "i.category_id = ?";
        $types .= 'i';
        $params[] = $categoryId;
    }

    $size = trim((string) ($filters['size'] ?? ''));
    if ($size !== '') {
        $where[] = "i.size = ?";
        $types .= 's';
        $params[] = $size;
    }

    $condition = trim((string) ($filters['condition'] ?? ''));
    if ($condition !== '') {
        $where[] = "i.item_condition = ?";
        $types .= 's';
        $params[] = $condition;
    }

    $whereSql = implode(' AND ', $where);

    $countSql = "SELECT COUNT(*) AS total "
        . "FROM items i "
        . "INNER JOIN stores s ON s.id = i.store_id "
        . "LEFT JOIN categories c ON c.id = i.category_id "
        . "WHERE " . $whereSql;

    $countStmt = mysqli_prepare($conn, $countSql);
    if ($types !== '') {
        mysqli_stmt_bind_param($countStmt, $types, ...$params);
    }
    mysqli_stmt_execute($countStmt);
    $countRes = mysqli_stmt_get_result($countStmt);
    $countRow = mysqli_fetch_assoc($countRes);
    $total = (int) ($countRow['total'] ?? 0);

    $sort = (string) ($filters['sort'] ?? 'newest');
    $orderBy = match ($sort) {
        'price-low'  => "i.price ASC, i.id DESC",
        'price-high' => "i.price DESC, i.id DESC",
        default      => "i.created_at DESC, i.id DESC",
    };

    $dataSql = "SELECT i.*, "
        . "c.name AS category_name, "
        . "s.name AS store_name, s.slug AS store_slug, s.status AS store_status, "
        . "(SELECT a.city FROM addresses a WHERE a.user_id = s.user_id AND a.is_primary = 1 LIMIT 1) AS seller_city "
        . "FROM items i "
        . "INNER JOIN stores s ON s.id = i.store_id "
        . "LEFT JOIN categories c ON c.id = i.category_id "
        . "WHERE " . $whereSql . " "
        . "ORDER BY " . $orderBy . " "
        . "LIMIT ? OFFSET ?";

    $dataTypes = $types . 'ii';
    $dataParams = array_merge($params, [$limit, $offset]);

    $dataStmt = mysqli_prepare($conn, $dataSql);
    mysqli_stmt_bind_param($dataStmt, $dataTypes, ...$dataParams);
    mysqli_stmt_execute($dataStmt);
    $dataRes = mysqli_stmt_get_result($dataStmt);
    $items = $dataRes ? mysqli_fetch_all($dataRes, MYSQLI_ASSOC) : [];

    return [
        'items' => $items,
        'total' => $total,
    ];
}

function getPublicItemDetail(int $itemId): ?array {
    global $conn;

    $stmt = mysqli_prepare(
        $conn,
        "SELECT i.*, "
        . "c.name AS category_name, "
        . "s.id AS store_id, s.user_id AS seller_user_id, s.name AS store_name, s.slug AS store_slug, s.status AS store_status, "
        . "(SELECT a.city FROM addresses a WHERE a.user_id = s.user_id AND a.is_primary = 1 LIMIT 1) AS seller_city, "
        . "(SELECT COUNT(*) FROM orders o WHERE o.store_id = s.id AND o.status = 'completed') AS successful_transactions "
        . "FROM items i "
        . "INNER JOIN stores s ON s.id = i.store_id "
        . "LEFT JOIN categories c ON c.id = i.category_id "
        . "WHERE i.id = ? AND i.status != 'taken_down' AND s.status = 'active' "
        . "LIMIT 1"
    );
    mysqli_stmt_bind_param($stmt, 'i', $itemId);
    mysqli_stmt_execute($stmt);
    $result = mysqli_stmt_get_result($stmt);

    return mysqli_fetch_assoc($result) ?: null;
}

/**
 * Mencatat laporan barang bermasalah ke tabel item_reports.
 */
function createItemReport(int $itemId, int $reporterId, string $reason): array {
    global $conn;

    $cleanReason = trim($reason);
    if ($itemId <= 0 || $reporterId <= 0) {
        return ['ok' => false, 'message' => 'Data barang atau pelapor tidak valid.'];
    }
    if ($cleanReason === '' || mb_strlen($cleanReason, 'UTF-8') < 10) {
        return ['ok' => false, 'message' => 'Alasan laporan wajib diisi minimal 10 karakter.'];
    }
    if (mb_strlen($cleanReason, 'UTF-8') > 1500) {
        $cleanReason = mb_substr($cleanReason, 0, 1500, 'UTF-8');
    }

    $stmtItem = mysqli_prepare(
        $conn,
        "SELECT i.id, i.name, i.status, s.user_id AS seller_user_id
         FROM items i
         INNER JOIN stores s ON s.id = i.store_id
         WHERE i.id = ? AND i.status <> 'taken_down'
         LIMIT 1"
    );
    mysqli_stmt_bind_param($stmtItem, 'i', $itemId);
    mysqli_stmt_execute($stmtItem);
    $itemRes = mysqli_stmt_get_result($stmtItem);
    $item = $itemRes ? mysqli_fetch_assoc($itemRes) : null;
    mysqli_stmt_close($stmtItem);

    if (!$item) {
        return ['ok' => false, 'message' => 'Barang tidak ditemukan atau sudah diturunkan.'];
    }
    if ((int) ($item['seller_user_id'] ?? 0) === $reporterId) {
        return ['ok' => false, 'message' => 'Anda tidak dapat melaporkan barang milik toko sendiri.'];
    }

    $stmtDup = mysqli_prepare(
        $conn,
        "SELECT id FROM item_reports WHERE item_id = ? AND reporter_id = ? AND status = 'pending' LIMIT 1"
    );
    mysqli_stmt_bind_param($stmtDup, 'ii', $itemId, $reporterId);
    mysqli_stmt_execute($stmtDup);
    $dupRes = mysqli_stmt_get_result($stmtDup);
    $existing = $dupRes ? mysqli_fetch_assoc($dupRes) : null;
    mysqli_stmt_close($stmtDup);

    if ($existing) {
        return ['ok' => false, 'message' => 'Anda sudah mengirim laporan untuk barang ini dan sedang menunggu peninjauan Admin.'];
    }

    $stmtIns = mysqli_prepare(
        $conn,
        "INSERT INTO item_reports (item_id, reporter_id, reason, status) VALUES (?, ?, ?, 'pending')"
    );
    mysqli_stmt_bind_param($stmtIns, 'iis', $itemId, $reporterId, $cleanReason);
    if (!mysqli_stmt_execute($stmtIns)) {
        mysqli_stmt_close($stmtIns);
        return ['ok' => false, 'message' => 'Gagal menyimpan laporan barang. Silakan coba lagi.'];
    }
    mysqli_stmt_close($stmtIns);

    return [
        'ok'      => true,
        'message' => 'Laporan untuk "' . ($item['name'] ?? 'barang') . '" berhasil dikirim dan akan ditinjau oleh tim Admin BaThrift.',
    ];
}

/**
 * Statistik barang seluruh platform untuk halaman Admin Moderasi Barang.
 */
function getAdminItemStats(): array {
    global $conn;

    $sql = "SELECT
                COUNT(*) AS total_items,
                COALESCE(SUM(CASE WHEN status = 'available' THEN 1 ELSE 0 END), 0) AS available_items,
                COALESCE(SUM(CASE WHEN status IN ('reserved', 'sold') THEN 1 ELSE 0 END), 0) AS reserved_sold_items,
                COALESCE(SUM(CASE WHEN status = 'taken_down' THEN 1 ELSE 0 END), 0) AS taken_down_items
            FROM items";

    $res = mysqli_query($conn, $sql);
    $row = $res ? (mysqli_fetch_assoc($res) ?: []) : [];

    return [
        'total_items'         => (int) ($row['total_items'] ?? 0),
        'available_items'     => (int) ($row['available_items'] ?? 0),
        'reserved_sold_items' => (int) ($row['reserved_sold_items'] ?? 0),
        'taken_down_items'    => (int) ($row['taken_down_items'] ?? 0),
    ];
}

/**
 * Mengambil daftar barang seluruh toko untuk moderasi Admin.
 */
function getAdminItems(array $filters = []): array {
    global $conn;

    $where = [];
    $types = '';
    $params = [];

    $status = trim((string) ($filters['status'] ?? 'all'));
    if (in_array($status, ['available', 'reserved', 'sold', 'taken_down'], true)) {
        $where[] = 'i.status = ?';
        $types .= 's';
        $params[] = $status;
    }

    $categoryId = (int) ($filters['category_id'] ?? 0);
    if ($categoryId > 0) {
        $where[] = 'i.category_id = ?';
        $types .= 'i';
        $params[] = $categoryId;
    }

    $q = trim((string) ($filters['q'] ?? ''));
    if ($q !== '') {
        $like = '%' . $q . '%';
        $where[] = '(i.name LIKE ? OR s.name LIKE ? OR c.name LIKE ?)';
        $types .= 'sss';
        $params[] = $like;
        $params[] = $like;
        $params[] = $like;
    }

    $whereSql = !empty($where) ? 'WHERE ' . implode(' AND ', $where) : '';

    $sql = "SELECT
                i.id, i.name, i.description, i.price, i.size, i.item_condition,
                i.defect_notes, i.main_photo, i.status, i.created_at,
                c.name AS category_name,
                s.id AS store_id, s.name AS store_name, s.status AS store_status,
                (SELECT COUNT(*) FROM item_reports r WHERE r.item_id = i.id AND r.status = 'pending') AS pending_reports
            FROM items i
            INNER JOIN stores s ON s.id = i.store_id
            LEFT JOIN categories c ON c.id = i.category_id
            {$whereSql}
            ORDER BY pending_reports DESC, FIELD(i.status, 'available', 'taken_down', 'reserved', 'sold'), i.created_at DESC, i.id DESC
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
 * Admin menurunkan barang (taken_down) dengan alasan wajib dan mencatat activity_logs.
 */
function takedownItemByAdmin(int $itemId, int $adminId, string $reason): array {
    global $conn;

    $cleanReason = trim($reason);
    if ($itemId <= 0) {
        return ['ok' => false, 'message' => 'ID barang tidak valid.'];
    }
    if ($cleanReason === '') {
        return ['ok' => false, 'message' => 'Alasan takedown wajib diisi.'];
    }

    mysqli_begin_transaction($conn);
    try {
        $stmtSel = mysqli_prepare($conn, 'SELECT id, name, status FROM items WHERE id = ? FOR UPDATE');
        mysqli_stmt_bind_param($stmtSel, 'i', $itemId);
        mysqli_stmt_execute($stmtSel);
        $res = mysqli_stmt_get_result($stmtSel);
        $item = $res ? mysqli_fetch_assoc($res) : null;
        mysqli_stmt_close($stmtSel);

        if (!$item) {
            throw new RuntimeException('Barang tidak ditemukan.');
        }
        if (($item['status'] ?? '') === 'taken_down') {
            throw new RuntimeException('Barang ini sudah berstatus taken down.');
        }
        if (($item['status'] ?? '') === 'sold') {
            throw new RuntimeException('Barang yang sudah terjual tidak dapat diturunkan.');
        }

        $stmtUpd = mysqli_prepare(
            $conn,
            "UPDATE items SET status = 'taken_down', updated_at = CURRENT_TIMESTAMP WHERE id = ?"
        );
        mysqli_stmt_bind_param($stmtUpd, 'i', $itemId);
        mysqli_stmt_execute($stmtUpd);
        mysqli_stmt_close($stmtUpd);

        $desc = 'Takedown barang "' . ($item['name'] ?? '') . '": ' . $cleanReason;
        $stmtLog = mysqli_prepare(
            $conn,
            "INSERT INTO activity_logs (admin_id, action, target_type, target_id, description)
             VALUES (?, 'takedown_item', 'item', ?, ?)"
        );
        mysqli_stmt_bind_param($stmtLog, 'iis', $adminId, $itemId, $desc);
        mysqli_stmt_execute($stmtLog);
        mysqli_stmt_close($stmtLog);

        mysqli_commit($conn);
        return ['ok' => true, 'message' => 'Barang "' . ($item['name'] ?? '') . '" berhasil diturunkan (taken down).'];
    } catch (Throwable $e) {
        mysqli_rollback($conn);
        return ['ok' => false, 'message' => $e->getMessage()];
    }
}

/**
 * Admin memulihkan barang dari status taken_down kembali ke available dan mencatat activity_logs.
 */
function restoreItemByAdmin(int $itemId, int $adminId): array {
    global $conn;

    if ($itemId <= 0) {
        return ['ok' => false, 'message' => 'ID barang tidak valid.'];
    }

    mysqli_begin_transaction($conn);
    try {
        $stmtSel = mysqli_prepare($conn, 'SELECT id, name, status FROM items WHERE id = ? FOR UPDATE');
        mysqli_stmt_bind_param($stmtSel, 'i', $itemId);
        mysqli_stmt_execute($stmtSel);
        $res = mysqli_stmt_get_result($stmtSel);
        $item = $res ? mysqli_fetch_assoc($res) : null;
        mysqli_stmt_close($stmtSel);

        if (!$item) {
            throw new RuntimeException('Barang tidak ditemukan.');
        }
        if (($item['status'] ?? '') !== 'taken_down') {
            throw new RuntimeException('Hanya barang berstatus taken down yang dapat dipulihkan.');
        }

        $stmtUpd = mysqli_prepare(
            $conn,
            "UPDATE items SET status = 'available', updated_at = CURRENT_TIMESTAMP WHERE id = ?"
        );
        mysqli_stmt_bind_param($stmtUpd, 'i', $itemId);
        mysqli_stmt_execute($stmtUpd);
        mysqli_stmt_close($stmtUpd);

        $desc = 'Memulihkan barang "' . ($item['name'] ?? '') . '" kembali ke katalog (available)';
        $stmtLog = mysqli_prepare(
            $conn,
            "INSERT INTO activity_logs (admin_id, action, target_type, target_id, description)
             VALUES (?, 'restore_item', 'item', ?, ?)"
        );
        mysqli_stmt_bind_param($stmtLog, 'iis', $adminId, $itemId, $desc);
        mysqli_stmt_execute($stmtLog);
        mysqli_stmt_close($stmtLog);

        mysqli_commit($conn);
        return ['ok' => true, 'message' => 'Barang "' . ($item['name'] ?? '') . '" berhasil dipulihkan ke katalog.'];
    } catch (Throwable $e) {
        mysqli_rollback($conn);
        return ['ok' => false, 'message' => $e->getMessage()];
    }
}
