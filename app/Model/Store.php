<?php

define('STORE_TABLE', 'stores');

function getStoreByUserId(int $userId): ?array{
    global $conn;
    
    $stmt = mysqli_prepare($conn, "SELECT * FROM stores WHERE user_id = ?");
    mysqli_stmt_bind_param($stmt, 'i', $userId);
    mysqli_stmt_execute($stmt);

    $result = mysqli_stmt_get_result($stmt);
    return mysqli_fetch_assoc($result) ?: null;
}

function updateToko(array $data = []): void{
    global $conn;

    $stmt = mysqli_prepare($conn, "UPDATE " . STORE_TABLE 
        . " SET "
        . "name = ?, "
        . "slug = ?, "
        . "description = ? "
        . "WHERE id = ?"
    );

    mysqli_stmt_bind_param($stmt, 'sssi', 
        $data['name'], 
        $data['slug'], 
        $data['description'], 
        $data['store_id']
    );

    mysqli_stmt_execute($stmt);
}

function isStoreNameTaken(string $name): bool {
    global $conn;

    $stmt = mysqli_prepare($conn, "SELECT id FROM " . STORE_TABLE . " WHERE name = ? LIMIT 1");
    mysqli_stmt_bind_param($stmt, 's', $name);
    mysqli_stmt_execute($stmt);
    $result = mysqli_stmt_get_result($stmt);

    return mysqli_fetch_assoc($result) !== null;
}

function isStoreSlugTaken(string $slug): bool {
    global $conn;

    $stmt = mysqli_prepare($conn, "SELECT id FROM " . STORE_TABLE . " WHERE slug = ? LIMIT 1");
    mysqli_stmt_bind_param($stmt, 's', $slug);
    mysqli_stmt_execute($stmt);
    $result = mysqli_stmt_get_result($stmt);

    return mysqli_fetch_assoc($result) !== null;
}

function createStore(array $data): int {
    global $conn;

    $stmt = mysqli_prepare(
        $conn,
        "INSERT INTO " . STORE_TABLE . " (user_id, name, slug, description) VALUES (?, ?, ?, ?)"
    );
    mysqli_stmt_bind_param(
        $stmt,
        'isss',
        $data['user_id'],
        $data['name'],
        $data['slug'],
        $data['description']
    );
    mysqli_stmt_execute($stmt);

    return (int) mysqli_insert_id($conn);
}

function getStoreBySlug(string $slug): ?array {
    global $conn;

    $stmt = mysqli_prepare(
        $conn,
        "SELECT s.*, u.name AS owner_name, u.username AS owner_username "
        . "FROM " . STORE_TABLE . " s "
        . "INNER JOIN users u ON u.id = s.user_id "
        . "WHERE s.slug = ? LIMIT 1"
    );
    mysqli_stmt_bind_param($stmt, 's', $slug);
    mysqli_stmt_execute($stmt);
    $result = mysqli_stmt_get_result($stmt);

    return mysqli_fetch_assoc($result) ?: null;
}

function getStoreItems(int $storeId): array {
    global $conn;

    $stmt = mysqli_prepare(
        $conn,
        "SELECT i.*, c.name AS category_name "
        . "FROM items i "
        . "LEFT JOIN categories c ON c.id = i.category_id "
        . "WHERE i.store_id = ? AND i.status IN ('available', 'sold') "
        . "ORDER BY i.created_at DESC"
    );
    mysqli_stmt_bind_param($stmt, 'i', $storeId);
    mysqli_stmt_execute($stmt);
    $result = mysqli_stmt_get_result($stmt);

    return $result ? mysqli_fetch_all($result, MYSQLI_ASSOC) : [];
}

function getStoreStats(int $storeId): array {
    global $conn;

    $stmt = mysqli_prepare(
        $conn,
        "SELECT "
        . "SUM(CASE WHEN status = 'available' THEN 1 ELSE 0 END) AS ready_count, "
        . "SUM(CASE WHEN status = 'sold' THEN 1 ELSE 0 END) AS sold_count, "
        . "COUNT(*) AS total_count "
        . "FROM items WHERE store_id = ? AND status IN ('available', 'sold')"
    );
    mysqli_stmt_bind_param($stmt, 'i', $storeId);
    mysqli_stmt_execute($stmt);
    $result = mysqli_stmt_get_result($stmt);
    $row = mysqli_fetch_assoc($result) ?: [];

    return [
        'ready_count' => (int) ($row['ready_count'] ?? 0),
        'sold_count'  => (int) ($row['sold_count'] ?? 0),
        'total_count' => (int) ($row['total_count'] ?? 0),
    ];
}

function getStoreDashboardItemStats(int $storeId): array {
    global $conn;

    $stmt = mysqli_prepare(
        $conn,
        "SELECT "
        . "COALESCE(SUM(CASE WHEN status = 'available' THEN 1 ELSE 0 END), 0) AS ready_count, "
        . "COALESCE(SUM(CASE WHEN status = 'sold' THEN 1 ELSE 0 END), 0) AS sold_count, "
        . "COUNT(*) AS total_items, "
        . "COUNT(DISTINCT category_id) AS category_count "
        . "FROM items WHERE store_id = ?"
    );
    mysqli_stmt_bind_param($stmt, 'i', $storeId);
    mysqli_stmt_execute($stmt);
    $result = mysqli_stmt_get_result($stmt);
    $row = $result ? (mysqli_fetch_assoc($result) ?: []) : [];

    return [
        'ready_count'    => (int) ($row['ready_count'] ?? 0),
        'sold_count'     => (int) ($row['sold_count'] ?? 0),
        'total_items'    => (int) ($row['total_items'] ?? 0),
        'category_count' => (int) ($row['category_count'] ?? 0),
    ];
}

function getStoreOrderStats(int $storeId): array {
    global $conn;

    $stmt = mysqli_prepare(
        $conn,
        "SELECT "
        . "COALESCE(SUM(CASE WHEN status IN ('awaiting_payment', 'processing') THEN 1 ELSE 0 END), 0) AS incoming_count, "
        . "COALESCE(SUM(CASE WHEN status = 'awaiting_payment' THEN 1 ELSE 0 END), 0) AS awaiting_count, "
        . "COALESCE(SUM(CASE WHEN status = 'processing' THEN 1 ELSE 0 END), 0) AS processing_count, "
        . "COALESCE(SUM(CASE WHEN status = 'shipped' THEN 1 ELSE 0 END), 0) AS shipped_count, "
        . "COALESCE(SUM(CASE WHEN status = 'completed' THEN 1 ELSE 0 END), 0) AS completed_count, "
        . "COALESCE(SUM(CASE WHEN status = 'processing' AND created_at < DATE_SUB(NOW(), INTERVAL 24 HOUR) THEN 1 ELSE 0 END), 0) AS overdue_count, "
        . "COALESCE(SUM(CASE WHEN DATE(created_at) = CURDATE() THEN 1 ELSE 0 END), 0) AS today_count, "
        . "COUNT(*) AS total_orders, "
        . "COALESCE(SUM(CASE WHEN status IN ('processing', 'shipped', 'delivered', 'completed') THEN total_price ELSE 0 END), 0) AS gross_gmv "
        . "FROM orders WHERE store_id = ?"
    );
    mysqli_stmt_bind_param($stmt, 'i', $storeId);
    mysqli_stmt_execute($stmt);
    $result = mysqli_stmt_get_result($stmt);
    $row = $result ? (mysqli_fetch_assoc($result) ?: []) : [];

    return [
        'incoming_count'   => (int) ($row['incoming_count'] ?? 0),
        'awaiting_count'   => (int) ($row['awaiting_count'] ?? 0),
        'processing_count' => (int) ($row['processing_count'] ?? 0),
        'shipped_count'    => (int) ($row['shipped_count'] ?? 0),
        'completed_count'  => (int) ($row['completed_count'] ?? 0),
        'overdue_count'    => (int) ($row['overdue_count'] ?? 0),
        'today_count'      => (int) ($row['today_count'] ?? 0),
        'total_orders'     => (int) ($row['total_orders'] ?? 0),
        'gross_gmv'        => (float) ($row['gross_gmv'] ?? 0),
    ];
}

function getRecentStoreOrders(int $storeId, int $limit = 5): array {
    global $conn;

    $stmt = mysqli_prepare(
        $conn,
        "SELECT o.id, o.order_code, o.recipient_name, o.shipping_address, o.total_price, o.status, "
        . "o.tracking_number, o.created_at, u.name AS buyer_name, "
        . "MIN(oi.item_name) AS first_item_name, COUNT(oi.id) AS item_count, "
        . "MIN(i.main_photo) AS first_item_photo, MIN(i.size) AS first_item_size, "
        . "MIN(c.name) AS first_category_name "
        . "FROM orders o "
        . "INNER JOIN users u ON u.id = o.buyer_id "
        . "LEFT JOIN order_items oi ON oi.order_id = o.id "
        . "LEFT JOIN items i ON i.id = oi.item_id "
        . "LEFT JOIN categories c ON c.id = i.category_id "
        . "WHERE o.store_id = ? "
        . "GROUP BY o.id, o.order_code, o.recipient_name, o.shipping_address, o.total_price, o.status, o.tracking_number, o.created_at, u.name "
        . "ORDER BY o.created_at DESC "
        . "LIMIT ?"
    );
    mysqli_stmt_bind_param($stmt, 'ii', $storeId, $limit);
    mysqli_stmt_execute($stmt);
    $result = mysqli_stmt_get_result($stmt);

    return $result ? mysqli_fetch_all($result, MYSQLI_ASSOC) : [];
}