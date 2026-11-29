<?php

function getCartItemsByUserId(int $userId): array {
    global $conn;

    if ($userId <= 0) {
        return [];
    }

    $stmt = mysqli_prepare(
        $conn,
        "SELECT ci.id AS cart_item_id, ci.created_at AS added_at, "
        . "i.id AS item_id, i.name, i.price, i.size, i.item_condition, i.defect_notes, i.main_photo, i.status AS item_status, "
        . "c.name AS category_name, "
        . "s.id AS store_id, s.name AS store_name, s.slug AS store_slug, s.status AS store_status, "
        . "(SELECT a.city FROM addresses a WHERE a.user_id = s.user_id AND a.is_primary = 1 LIMIT 1) AS seller_city "
        . "FROM cart_items ci "
        . "INNER JOIN items i ON i.id = ci.item_id "
        . "INNER JOIN stores s ON s.id = i.store_id "
        . "LEFT JOIN categories c ON c.id = i.category_id "
        . "WHERE ci.user_id = ? "
        . "ORDER BY s.id ASC, ci.created_at DESC, ci.id DESC"
    );
    mysqli_stmt_bind_param($stmt, 'i', $userId);
    mysqli_stmt_execute($stmt);
    $result = mysqli_stmt_get_result($stmt);

    return $result ? mysqli_fetch_all($result, MYSQLI_ASSOC) : [];
}

function isItemInCart(int $userId, int $itemId): bool {
    global $conn;

    $stmt = mysqli_prepare(
        $conn,
        "SELECT id FROM cart_items WHERE user_id = ? AND item_id = ? LIMIT 1"
    );
    mysqli_stmt_bind_param($stmt, 'ii', $userId, $itemId);
    mysqli_stmt_execute($stmt);
    $result = mysqli_stmt_get_result($stmt);

    return mysqli_fetch_assoc($result) !== null;
}

function addCartItem(int $userId, int $itemId): bool {
    global $conn;

    $stmt = mysqli_prepare(
        $conn,
        "INSERT INTO cart_items (user_id, item_id) VALUES (?, ?)"
    );
    mysqli_stmt_bind_param($stmt, 'ii', $userId, $itemId);

    return mysqli_stmt_execute($stmt);
}

function removeCartItemById(int $cartItemId, int $userId): bool {
    global $conn;

    $stmt = mysqli_prepare(
        $conn,
        "DELETE FROM cart_items WHERE id = ? AND user_id = ?"
    );
    mysqli_stmt_bind_param($stmt, 'ii', $cartItemId, $userId);
    mysqli_stmt_execute($stmt);

    return mysqli_stmt_affected_rows($stmt) > 0;
}

function clearUserCart(int $userId): bool {
    global $conn;

    $stmt = mysqli_prepare(
        $conn,
        "DELETE FROM cart_items WHERE user_id = ?"
    );
    mysqli_stmt_bind_param($stmt, 'i', $userId);

    return mysqli_stmt_execute($stmt);
}
