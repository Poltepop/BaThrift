<?php

define('CATEGORY_TABLE', 'categories');

/**
 * Ambil seluruh kategori beserta jumlah barang yang menggunakan kategori tersebut.
 *
 * @return array
 */
function getAllCategoriesWithItemCount(): array {
    global $conn;

    $sql = 'SELECT c.id, c.name, c.description, c.is_active, c.created_at, c.updated_at, '
         . 'COUNT(i.id) AS item_count '
         . 'FROM ' . CATEGORY_TABLE . ' c '
         . 'LEFT JOIN items i ON i.category_id = c.id '
         . 'GROUP BY c.id '
         . 'ORDER BY c.id DESC';

    $stmt = mysqli_prepare($conn, $sql);
    mysqli_stmt_execute($stmt);
    $result = mysqli_stmt_get_result($stmt);

    return $result ? mysqli_fetch_all($result, MYSQLI_ASSOC) : [];
}

/**
 * Ambil satu kategori berdasarkan ID beserta jumlah barangnya.
 *
 * @param int $id
 * @return array|null
 */
function getCategoryById(int $id): ?array {
    global $conn;

    $sql = 'SELECT c.id, c.name, c.description, c.is_active, c.created_at, c.updated_at, '
         . 'COUNT(i.id) AS item_count '
         . 'FROM ' . CATEGORY_TABLE . ' c '
         . 'LEFT JOIN items i ON i.category_id = c.id '
         . 'WHERE c.id = ? '
         . 'GROUP BY c.id '
         . 'LIMIT 1';

    $stmt = mysqli_prepare($conn, $sql);
    mysqli_stmt_bind_param($stmt, 'i', $id);
    mysqli_stmt_execute($stmt);
    $result = mysqli_stmt_get_result($stmt);
    $row = $result ? mysqli_fetch_assoc($result) : null;

    return $row ?: null;
}

/**
 * Cek apakah nama kategori unik (case-insensitive).
 *
 * @param string $name
 * @param int|null $excludeId
 * @return bool
 */
function isCategoryNameUnique(string $name, ?int $excludeId = null): bool {
    global $conn;

    if ($excludeId !== null && $excludeId > 0) {
        $stmt = mysqli_prepare(
            $conn,
            'SELECT id FROM ' . CATEGORY_TABLE . ' WHERE LOWER(name) = LOWER(?) AND id != ? LIMIT 1'
        );
        mysqli_stmt_bind_param($stmt, 'si', $name, $excludeId);
    } else {
        $stmt = mysqli_prepare(
            $conn,
            'SELECT id FROM ' . CATEGORY_TABLE . ' WHERE LOWER(name) = LOWER(?) LIMIT 1'
        );
        mysqli_stmt_bind_param($stmt, 's', $name);
    }

    mysqli_stmt_execute($stmt);
    $result = mysqli_stmt_get_result($stmt);

    return !($result && mysqli_fetch_assoc($result));
}

/**
 * Tambah kategori baru dan kembalikan ID kategori yang baru dibuat.
 *
 * @param string $name
 * @param string $description
 * @param int $isActive
 * @return int
 */
function createCategory(string $name, string $description, int $isActive): int {
    global $conn;

    $stmt = mysqli_prepare(
        $conn,
        'INSERT INTO ' . CATEGORY_TABLE . ' (name, description, is_active) VALUES (?, ?, ?)'
    );
    mysqli_stmt_bind_param($stmt, 'ssi', $name, $description, $isActive);
    mysqli_stmt_execute($stmt);

    return (int) mysqli_insert_id($conn);
}

/**
 * Perbarui data kategori berdasarkan ID.
 *
 * @param int $id
 * @param string $name
 * @param string $description
 * @param int $isActive
 * @return bool
 */
function updateCategory(int $id, string $name, string $description, int $isActive): bool {
    global $conn;

    $stmt = mysqli_prepare(
        $conn,
        'UPDATE ' . CATEGORY_TABLE . ' SET name = ?, description = ?, is_active = ?, updated_at = CURRENT_TIMESTAMP WHERE id = ?'
    );
    mysqli_stmt_bind_param($stmt, 'ssii', $name, $description, $isActive, $id);

    return mysqli_stmt_execute($stmt);
}

/**
 * Ubah status aktif/nonaktif kategori.
 *
 * @param int $id
 * @param int $isActive
 * @return bool
 */
function updateCategoryStatus(int $id, int $isActive): bool {
    global $conn;

    $stmt = mysqli_prepare(
        $conn,
        'UPDATE ' . CATEGORY_TABLE . ' SET is_active = ?, updated_at = CURRENT_TIMESTAMP WHERE id = ?'
    );
    mysqli_stmt_bind_param($stmt, 'ii', $isActive, $id);

    return mysqli_stmt_execute($stmt);
}

/**
 * Hapus kategori permanen berdasarkan ID (hanya jika tidak memiliki item).
 *
 * @param int $id
 * @return bool
 */
function deleteCategoryById(int $id): bool {
    global $conn;

    $stmt = mysqli_prepare($conn, 'DELETE FROM ' . CATEGORY_TABLE . ' WHERE id = ?');
    mysqli_stmt_bind_param($stmt, 'i', $id);

    return mysqli_stmt_execute($stmt);
}

/**
 * Catat aktivitas admin pada tabel activity_logs.
 *
 * @param int $adminId
 * @param string $action
 * @param int $targetId
 * @param string $description
 * @return void
 */
function logCategoryActivity(int $adminId, string $action, int $targetId, string $description): void {
    global $conn;

    if ($adminId <= 0) {
        return;
    }

    $targetType = 'category';
    $stmt = mysqli_prepare(
        $conn,
        'INSERT INTO activity_logs (admin_id, action, target_type, target_id, description) VALUES (?, ?, ?, ?, ?)'
    );
    mysqli_stmt_bind_param($stmt, 'issis', $adminId, $action, $targetType, $targetId, $description);
    mysqli_stmt_execute($stmt);
}
