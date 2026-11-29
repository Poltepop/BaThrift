<?php

define('ORDERS_TABLE', 'orders');
define('ORDER_ITEMS_TABLE', 'order_items');

/**
 * Menghasilkan kode order unik format BT-YYYYMMDD-XXXX.
 */
function generateOrderCode(): string {
    global $conn;

    $datePart = date('Ymd');
    for ($attempt = 0; $attempt < 10; $attempt++) {
        $randomPart = str_pad((string) random_int(1, 9999), 4, '0', STR_PAD_LEFT);
        $code = 'BT-' . $datePart . '-' . $randomPart;

        $stmt = mysqli_prepare($conn, 'SELECT id FROM ' . ORDERS_TABLE . ' WHERE order_code = ? LIMIT 1');
        mysqli_stmt_bind_param($stmt, 's', $code);
        mysqli_stmt_execute($stmt);
        $res = mysqli_stmt_get_result($stmt);
        $exists = $res ? mysqli_fetch_assoc($res) : null;
        mysqli_stmt_close($stmt);

        if (!$exists) {
            return $code;
        }
    }

    return 'BT-' . $datePart . '-' . strtoupper(substr(bin2hex(random_bytes(3)), 0, 5));
}

/**
 * Membuat satu atau lebih pesanan (1 order per toko) dalam 1 transaksi DB atomik.
 *
 * @param int   $buyerId
 * @param array $address      Row dari tabel addresses
 * @param array $storeGroups  [store_id => ['store_id' => int, 'store_name' => string, 'item_ids' => int[]]]
 * @param array $notesByStore [store_id => string]
 * @param int   $deadlineHours
 * @return array ['ok' => bool, 'orders' => array, 'message' => string]
 */
function createOrdersFromCheckout(
    int $buyerId,
    array $address,
    array $storeGroups,
    array $notesByStore = [],
    int $deadlineHours = 24
): array {
    global $conn;

    if (empty($storeGroups)) {
        return ['ok' => false, 'orders' => [], 'message' => 'Tidak ada barang yang dapat di-checkout.'];
    }

    $shippingParts = array_filter([
        trim((string) ($address['full_address'] ?? '')),
        trim((string) ($address['city'] ?? '')),
        trim((string) ($address['province'] ?? '')),
        trim((string) ($address['postal_code'] ?? '')),
    ], static fn(string $v): bool => $v !== '');

    $shippingAddressSnapshot = implode(', ', $shippingParts);
    $recipientName = trim((string) ($address['recipient_name'] ?? ''));
    $recipientPhone = trim((string) ($address['recipient_phone'] ?? ''));
    $deadlineDatetime = date('Y-m-d H:i:s', time() + ($deadlineHours * 3600));

    mysqli_begin_transaction($conn);

    try {
        $createdOrders = [];

        $stmtLockItem = mysqli_prepare(
            $conn,
            'SELECT i.id, i.store_id, i.name, i.price, i.status AS item_status, '
            . 's.name AS store_name, s.user_id AS seller_user_id, s.status AS store_status '
            . 'FROM items i '
            . 'INNER JOIN stores s ON s.id = i.store_id '
            . 'WHERE i.id = ? FOR UPDATE'
        );

        $stmtInsertOrder = mysqli_prepare(
            $conn,
            'INSERT INTO ' . ORDERS_TABLE
            . ' (order_code, buyer_id, store_id, recipient_name, recipient_phone, shipping_address, total_price, status, payment_deadline, notes)'
            . ' VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?)'
        );

        $stmtInsertOrderItem = mysqli_prepare(
            $conn,
            'INSERT INTO ' . ORDER_ITEMS_TABLE . ' (order_id, item_id, item_name, price) VALUES (?, ?, ?, ?)'
        );

        $stmtReserveItem = mysqli_prepare(
            $conn,
            "UPDATE items SET status = 'reserved', updated_at = CURRENT_TIMESTAMP WHERE id = ? AND status = 'available'"
        );

        $stmtDeleteCart = mysqli_prepare(
            $conn,
            'DELETE FROM cart_items WHERE user_id = ? AND item_id = ?'
        );

        foreach ($storeGroups as $storeId => $group) {
            $storeId = (int) $storeId;
            $itemIds = array_values(array_unique(array_map('intval', $group['item_ids'] ?? [])));
            if ($storeId <= 0 || empty($itemIds)) {
                continue;
            }

            $lockedItems = [];
            $totalPrice = 0.0;
            $storeName = (string) ($group['store_name'] ?? 'Toko BaThrift');

            foreach ($itemIds as $itemId) {
                mysqli_stmt_bind_param($stmtLockItem, 'i', $itemId);
                mysqli_stmt_execute($stmtLockItem);
                $res = mysqli_stmt_get_result($stmtLockItem);
                $itemRow = $res ? mysqli_fetch_assoc($res) : null;

                if (!$itemRow) {
                    throw new RuntimeException('Salah satu barang tidak ditemukan.');
                }
                if ((int) $itemRow['store_id'] !== $storeId) {
                    throw new RuntimeException('Data toko barang tidak konsisten.');
                }
                if ((int) $itemRow['seller_user_id'] === $buyerId) {
                    throw new RuntimeException('Anda tidak dapat membeli barang dari toko milik sendiri.');
                }
                if (($itemRow['store_status'] ?? '') !== 'active') {
                    throw new RuntimeException('Toko ' . $itemRow['store_name'] . ' sedang tidak aktif.');
                }
                if (($itemRow['item_status'] ?? '') !== 'available') {
                    throw new RuntimeException('Maaf, barang "' . $itemRow['name'] . '" sudah tidak tersedia / baru saja dibeli orang lain.');
                }

                $storeName = (string) $itemRow['store_name'];
                $price = (float) $itemRow['price'];
                $totalPrice += $price;
                $lockedItems[] = $itemRow;
            }

            $orderCode = generateOrderCode();
            $status = 'awaiting_payment';
            $note = trim((string) ($notesByStore[$storeId] ?? ''));
            if (mb_strlen($note, 'UTF-8') > 500) {
                $note = mb_substr($note, 0, 500, 'UTF-8');
            }

            mysqli_stmt_bind_param(
                $stmtInsertOrder,
                'siisssdsss',
                $orderCode,
                $buyerId,
                $storeId,
                $recipientName,
                $recipientPhone,
                $shippingAddressSnapshot,
                $totalPrice,
                $status,
                $deadlineDatetime,
                $note
            );
            if (!mysqli_stmt_execute($stmtInsertOrder)) {
                throw new RuntimeException('Gagal membuat pesanan untuk toko ' . $storeName . '.');
            }
            $orderId = (int) mysqli_insert_id($conn);

            foreach ($lockedItems as $locked) {
                $lItemId = (int) $locked['id'];
                $lItemName = (string) $locked['name'];
                $lItemPrice = (float) $locked['price'];

                mysqli_stmt_bind_param($stmtInsertOrderItem, 'iisd', $orderId, $lItemId, $lItemName, $lItemPrice);
                if (!mysqli_stmt_execute($stmtInsertOrderItem)) {
                    throw new RuntimeException('Gagal menyimpan detail barang pesanan.');
                }

                mysqli_stmt_bind_param($stmtReserveItem, 'i', $lItemId);
                mysqli_stmt_execute($stmtReserveItem);
                if (mysqli_stmt_affected_rows($stmtReserveItem) !== 1) {
                    throw new RuntimeException('Barang "' . $lItemName . '" gagal dikunci karena sudah terjual.');
                }

                mysqli_stmt_bind_param($stmtDeleteCart, 'ii', $buyerId, $lItemId);
                mysqli_stmt_execute($stmtDeleteCart);
            }

            $createdOrders[] = [
                'order_id'         => $orderId,
                'order_code'       => $orderCode,
                'store_id'         => $storeId,
                'store_name'       => $storeName,
                'total_price'      => (int) round($totalPrice),
                'item_count'       => count($lockedItems),
                'payment_deadline' => $deadlineDatetime,
            ];
        }

        mysqli_stmt_close($stmtLockItem);
        mysqli_stmt_close($stmtInsertOrder);
        mysqli_stmt_close($stmtInsertOrderItem);
        mysqli_stmt_close($stmtReserveItem);
        mysqli_stmt_close($stmtDeleteCart);

        if (empty($createdOrders)) {
            throw new RuntimeException('Tidak ada pesanan yang berhasil dibuat.');
        }

        mysqli_commit($conn);

        return [
            'ok'      => true,
            'orders'  => $createdOrders,
            'message' => 'Pesanan berhasil dibuat.',
        ];
    } catch (Throwable $e) {
        mysqli_rollback($conn);
        return [
            'ok'      => false,
            'orders'  => [],
            'message' => $e->getMessage(),
        ];
    }
}
