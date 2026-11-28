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
