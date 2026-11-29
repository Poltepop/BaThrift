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
