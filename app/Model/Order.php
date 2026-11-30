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

/**
 * Statistik pesanan & dana escrow untuk halaman Admin Pantau Pesanan.
 */
function getAdminOrderStats(): array {
    global $conn;

    $stats = [
        'total_orders'            => 0,
        'total_gmv'               => 0,
        'escrow_holding_amount'   => 0,
        'escrow_holding_count'    => 0,
        'completed_month_count'   => 0,
        'completed_total_count'   => 0,
        'cancelled_disputed_count'=> 0,
    ];

    $sql = "SELECT
                COUNT(*) AS total_orders,
                COALESCE(SUM(CASE WHEN status <> 'cancelled' THEN total_price ELSE 0 END), 0) AS total_gmv,
                COALESCE(SUM(CASE WHEN status IN ('processing', 'shipped', 'delivered', 'disputed') THEN total_price ELSE 0 END), 0) AS escrow_holding_amount,
                SUM(CASE WHEN status IN ('processing', 'shipped', 'delivered', 'disputed') THEN 1 ELSE 0 END) AS escrow_holding_count,
                SUM(CASE WHEN status = 'completed' AND YEAR(completed_at) = YEAR(CURDATE()) AND MONTH(completed_at) = MONTH(CURDATE()) THEN 1 ELSE 0 END) AS completed_month_count,
                SUM(CASE WHEN status = 'completed' THEN 1 ELSE 0 END) AS completed_total_count,
                SUM(CASE WHEN status IN ('cancelled', 'disputed') THEN 1 ELSE 0 END) AS cancelled_disputed_count
            FROM " . ORDERS_TABLE;

    $res = mysqli_query($conn, $sql);
    if ($res && ($row = mysqli_fetch_assoc($res))) {
        $stats['total_orders'] = (int) ($row['total_orders'] ?? 0);
        $stats['total_gmv'] = (int) round((float) ($row['total_gmv'] ?? 0));
        $stats['escrow_holding_amount'] = (int) round((float) ($row['escrow_holding_amount'] ?? 0));
        $stats['escrow_holding_count'] = (int) ($row['escrow_holding_count'] ?? 0);
        $stats['completed_month_count'] = (int) ($row['completed_month_count'] ?? 0);
        $stats['completed_total_count'] = (int) ($row['completed_total_count'] ?? 0);
        $stats['cancelled_disputed_count'] = (int) ($row['cancelled_disputed_count'] ?? 0);
    }

    return $stats;
}

/**
 * Daftar pesanan seluruh platform beserta info pembeli, toko, item, dan bukti bayar terbaru.
 */
function getAdminOrders(array $filters = []): array {
    global $conn;

    $where = [];
    $types = '';
    $params = [];

    $status = trim((string) ($filters['status'] ?? 'all'));
    $allowedStatuses = ['awaiting_payment', 'processing', 'shipped', 'delivered', 'completed', 'disputed', 'cancelled'];
    if ($status !== '' && $status !== 'all' && in_array($status, $allowedStatuses, true)) {
        $where[] = 'o.status = ?';
        $types .= 's';
        $params[] = $status;
    }

    $from = trim((string) ($filters['from'] ?? ''));
    if ($from !== '' && preg_match('/^\d{4}-\d{2}-\d{2}$/', $from)) {
        $where[] = 'DATE(o.created_at) >= ?';
        $types .= 's';
        $params[] = $from;
    }

    $to = trim((string) ($filters['to'] ?? ''));
    if ($to !== '' && preg_match('/^\d{4}-\d{2}-\d{2}$/', $to)) {
        $where[] = 'DATE(o.created_at) <= ?';
        $types .= 's';
        $params[] = $to;
    }

    $q = trim((string) ($filters['q'] ?? ''));
    if ($q !== '') {
        $like = '%' . $q . '%';
        $where[] = '(o.order_code LIKE ? OR u.name LIKE ? OR u.username LIKE ? OR s.name LIKE ?)';
        $types .= 'ssss';
        $params[] = $like;
        $params[] = $like;
        $params[] = $like;
        $params[] = $like;
    }

    $whereSql = !empty($where) ? 'WHERE ' . implode(' AND ', $where) : '';

    $sql = "SELECT
                o.id, o.order_code, o.buyer_id, o.store_id, o.recipient_name, o.total_price,
                o.status, o.payment_deadline, o.tracking_number, o.created_at,
                u.name AS buyer_name, u.username AS buyer_username,
                (SELECT a.city FROM addresses a WHERE a.user_id = o.buyer_id AND a.is_primary = 1 LIMIT 1) AS buyer_city,
                s.name AS store_name, s.status AS store_status,
                (SELECT COUNT(*) FROM order_items oi WHERE oi.order_id = o.id) AS item_count,
                (SELECT oi.item_name FROM order_items oi WHERE oi.order_id = o.id ORDER BY oi.id ASC LIMIT 1) AS first_item_name,
                p.id AS payment_id, p.amount AS payment_amount, p.sender_bank, p.sender_account_name,
                p.proof_photo, p.transferred_at, p.status AS payment_status, p.admin_note AS payment_admin_note
            FROM " . ORDERS_TABLE . " o
            INNER JOIN users u ON u.id = o.buyer_id
            INNER JOIN stores s ON s.id = o.store_id
            LEFT JOIN payments p ON p.id = (
                SELECT p2.id FROM payments p2 WHERE p2.order_id = o.id ORDER BY p2.id DESC LIMIT 1
            )
            {$whereSql}
            ORDER BY o.created_at DESC, o.id DESC
            LIMIT 200";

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
 * Mencatat log aksi admin ke tabel activity_logs.
 */
function insertAdminActivityLog(int $adminId, string $action, string $targetType, int $targetId, string $description): void {
    global $conn;

    $stmt = mysqli_prepare(
        $conn,
        'INSERT INTO activity_logs (admin_id, action, target_type, target_id, description) VALUES (?, ?, ?, ?, ?)'
    );
    mysqli_stmt_bind_param($stmt, 'issis', $adminId, $action, $targetType, $targetId, $description);
    mysqli_stmt_execute($stmt);
    mysqli_stmt_close($stmt);
}

/**
 * Admin memverifikasi bukti transfer buyer -> order menjadi processing, item menjadi sold.
 */
function verifyOrderPaymentByAdmin(int $orderId, int $paymentId, int $adminId): array {
    global $conn;

    mysqli_begin_transaction($conn);
    try {
        $stmtOrd = mysqli_prepare($conn, 'SELECT id, order_code, total_price, status FROM orders WHERE id = ? FOR UPDATE');
        mysqli_stmt_bind_param($stmtOrd, 'i', $orderId);
        mysqli_stmt_execute($stmtOrd);
        $ordRes = mysqli_stmt_get_result($stmtOrd);
        $order = $ordRes ? mysqli_fetch_assoc($ordRes) : null;
        mysqli_stmt_close($stmtOrd);

        if (!$order) {
            throw new RuntimeException('Pesanan tidak ditemukan.');
        }
        if (($order['status'] ?? '') !== 'awaiting_payment') {
            throw new RuntimeException('Status pesanan tidak lagi menunggu pembayaran.');
        }

        $stmtPay = mysqli_prepare($conn, 'SELECT id, order_id, amount, status FROM payments WHERE id = ? AND order_id = ? FOR UPDATE');
        mysqli_stmt_bind_param($stmtPay, 'ii', $paymentId, $orderId);
        mysqli_stmt_execute($stmtPay);
        $payRes = mysqli_stmt_get_result($stmtPay);
        $payment = $payRes ? mysqli_fetch_assoc($payRes) : null;
        mysqli_stmt_close($stmtPay);

        if (!$payment || ($payment['status'] ?? '') !== 'waiting_verification') {
            throw new RuntimeException('Bukti pembayaran tidak ditemukan atau sudah diproses.');
        }

        if (abs((float) $payment['amount'] - (float) $order['total_price']) > 0.01) {
            throw new RuntimeException('Nominal transfer tidak sama dengan total tagihan pesanan.');
        }

        $stmtUpdPay = mysqli_prepare(
            $conn,
            "UPDATE payments SET status = 'verified', verified_by = ?, verified_at = CURRENT_TIMESTAMP WHERE id = ?"
        );
        mysqli_stmt_bind_param($stmtUpdPay, 'ii', $adminId, $paymentId);
        mysqli_stmt_execute($stmtUpdPay);
        mysqli_stmt_close($stmtUpdPay);

        $stmtUpdOrd = mysqli_prepare(
            $conn,
            "UPDATE orders SET status = 'processing', updated_at = CURRENT_TIMESTAMP WHERE id = ?"
        );
        mysqli_stmt_bind_param($stmtUpdOrd, 'i', $orderId);
        mysqli_stmt_execute($stmtUpdOrd);
        mysqli_stmt_close($stmtUpdOrd);

        $stmtUpdItems = mysqli_prepare(
            $conn,
            "UPDATE items i INNER JOIN order_items oi ON oi.item_id = i.id SET i.status = 'sold', i.updated_at = CURRENT_TIMESTAMP WHERE oi.order_id = ?"
        );
        mysqli_stmt_bind_param($stmtUpdItems, 'i', $orderId);
        mysqli_stmt_execute($stmtUpdItems);
        mysqli_stmt_close($stmtUpdItems);

        insertAdminActivityLog(
            $adminId,
            'verify_payment',
            'payment',
            $paymentId,
            'Verifikasi transfer buyer ke rekening admin untuk pesanan ' . $order['order_code']
        );

        mysqli_commit($conn);
        return ['ok' => true, 'message' => 'Pembayaran pesanan ' . $order['order_code'] . ' berhasil diverifikasi. Penjual dapat melanjutkan pengiriman.'];
    } catch (Throwable $e) {
        mysqli_rollback($conn);
        return ['ok' => false, 'message' => $e->getMessage()];
    }
}

/**
 * Admin menolak bukti transfer buyer -> payment rejected, order tetap awaiting_payment.
 */
function rejectOrderPaymentByAdmin(int $orderId, int $paymentId, int $adminId, string $reason): array {
    global $conn;

    if (trim($reason) === '') {
        return ['ok' => false, 'message' => 'Alasan penolakan wajib diisi.'];
    }

    mysqli_begin_transaction($conn);
    try {
        $stmtPay = mysqli_prepare($conn, 'SELECT id, order_id, status FROM payments WHERE id = ? AND order_id = ? FOR UPDATE');
        mysqli_stmt_bind_param($stmtPay, 'ii', $paymentId, $orderId);
        mysqli_stmt_execute($stmtPay);
        $payRes = mysqli_stmt_get_result($stmtPay);
        $payment = $payRes ? mysqli_fetch_assoc($payRes) : null;
        mysqli_stmt_close($stmtPay);

        if (!$payment || ($payment['status'] ?? '') !== 'waiting_verification') {
            throw new RuntimeException('Bukti pembayaran tidak ditemukan atau sudah diproses.');
        }

        $stmtUpdPay = mysqli_prepare(
            $conn,
            "UPDATE payments SET status = 'rejected', admin_note = ?, verified_by = ?, verified_at = CURRENT_TIMESTAMP WHERE id = ?"
        );
        mysqli_stmt_bind_param($stmtUpdPay, 'sii', $reason, $adminId, $paymentId);
        mysqli_stmt_execute($stmtUpdPay);
        mysqli_stmt_close($stmtUpdPay);

        insertAdminActivityLog(
            $adminId,
            'reject_payment',
            'payment',
            $paymentId,
            'Menolak bukti transfer untuk order ID #' . $orderId . ': ' . $reason
        );

        mysqli_commit($conn);
        return ['ok' => true, 'message' => 'Bukti pembayaran ditolak. Buyer dapat mengunggah ulang bukti transfer sebelum batas waktu.'];
    } catch (Throwable $e) {
        mysqli_rollback($conn);
        return ['ok' => false, 'message' => $e->getMessage()];
    }
}

/**
 * Admin menyelesaikan order (status delivered -> completed) dan mengkreditkan saldo toko.
 */
function completeOrderByAdmin(int $orderId, int $adminId): array {
    global $conn;

    mysqli_begin_transaction($conn);
    try {
        $stmtOrd = mysqli_prepare($conn, 'SELECT id, order_code, store_id, total_price, status FROM orders WHERE id = ? FOR UPDATE');
        mysqli_stmt_bind_param($stmtOrd, 'i', $orderId);
        mysqli_stmt_execute($stmtOrd);
        $ordRes = mysqli_stmt_get_result($stmtOrd);
        $order = $ordRes ? mysqli_fetch_assoc($ordRes) : null;
        mysqli_stmt_close($stmtOrd);

        if (!$order) {
            throw new RuntimeException('Pesanan tidak ditemukan.');
        }
        if (($order['status'] ?? '') !== 'delivered') {
            throw new RuntimeException('Pesanan hanya dapat diselesaikan jika paket sudah berstatus diterima (delivered).');
        }

        $stmtUpd = mysqli_prepare(
            $conn,
            "UPDATE orders SET status = 'completed', completed_at = CURRENT_TIMESTAMP, completed_by = ?, updated_at = CURRENT_TIMESTAMP WHERE id = ?"
        );
        mysqli_stmt_bind_param($stmtUpd, 'ii', $adminId, $orderId);
        mysqli_stmt_execute($stmtUpd);
        mysqli_stmt_close($stmtUpd);

        $storeId = (int) $order['store_id'];
        $amount = (float) $order['total_price'];
        $desc = 'Pendapatan penjualan pesanan ' . $order['order_code'];
        $stmtBal = mysqli_prepare(
            $conn,
            "INSERT INTO balance_transactions (store_id, order_id, type, amount, description) VALUES (?, ?, 'sale', ?, ?)"
        );
        mysqli_stmt_bind_param($stmtBal, 'iids', $storeId, $orderId, $amount, $desc);
        mysqli_stmt_execute($stmtBal);
        mysqli_stmt_close($stmtBal);

        insertAdminActivityLog(
            $adminId,
            'complete_order',
            'order',
            $orderId,
            'Menyelesaikan pesanan ' . $order['order_code'] . ' dan mengkreditkan saldo toko.'
        );

        mysqli_commit($conn);
        return ['ok' => true, 'message' => 'Pesanan ' . $order['order_code'] . ' selesai. Saldo toko telah dikreditkan.'];
    } catch (Throwable $e) {
        mysqli_rollback($conn);
        return ['ok' => false, 'message' => $e->getMessage()];
    }
}

/**
 * Admin membatalkan paksa pesanan (force cancel) dan mengembalikan status item jika belum taken_down.
 */
function forceCancelOrderByAdmin(int $orderId, int $adminId, string $reason): array {
    global $conn;

    if (trim($reason) === '') {
        return ['ok' => false, 'message' => 'Alasan pembatalan wajib diisi.'];
    }

    mysqli_begin_transaction($conn);
    try {
        $stmtOrd = mysqli_prepare($conn, 'SELECT id, order_code, status FROM orders WHERE id = ? FOR UPDATE');
        mysqli_stmt_bind_param($stmtOrd, 'i', $orderId);
        mysqli_stmt_execute($stmtOrd);
        $ordRes = mysqli_stmt_get_result($stmtOrd);
        $order = $ordRes ? mysqli_fetch_assoc($ordRes) : null;
        mysqli_stmt_close($stmtOrd);

        if (!$order) {
            throw new RuntimeException('Pesanan tidak ditemukan.');
        }
        if (in_array($order['status'] ?? '', ['completed', 'cancelled'], true)) {
            throw new RuntimeException('Pesanan yang sudah selesai atau dibatalkan tidak dapat dibatalkan ulang.');
        }

        $stmtUpd = mysqli_prepare(
            $conn,
            "UPDATE orders SET status = 'cancelled', cancelled_by = 'admin', cancel_reason = ?, updated_at = CURRENT_TIMESTAMP WHERE id = ?"
        );
        mysqli_stmt_bind_param($stmtUpd, 'si', $reason, $orderId);
        mysqli_stmt_execute($stmtUpd);
        mysqli_stmt_close($stmtUpd);

        $stmtRestore = mysqli_prepare(
            $conn,
            "UPDATE items i INNER JOIN order_items oi ON oi.item_id = i.id SET i.status = 'available', i.updated_at = CURRENT_TIMESTAMP WHERE oi.order_id = ? AND i.status IN ('reserved', 'sold')"
        );
        mysqli_stmt_bind_param($stmtRestore, 'i', $orderId);
        mysqli_stmt_execute($stmtRestore);
        mysqli_stmt_close($stmtRestore);

        insertAdminActivityLog(
            $adminId,
            'force_cancel_order',
            'order',
            $orderId,
            'Membatalkan pesanan ' . $order['order_code'] . ': ' . $reason
        );

        mysqli_commit($conn);
        return ['ok' => true, 'message' => 'Pesanan ' . $order['order_code'] . ' telah dibatalkan.'];
    } catch (Throwable $e) {
        mysqli_rollback($conn);
        return ['ok' => false, 'message' => $e->getMessage()];
    }
}

/**
 * Mengambil jumlah pesanan pembeli per status untuk filter chips.
 */
function getBuyerOrderStatusCounts(int $buyerId): array {
    global $conn;

    $counts = [
        'all'              => 0,
        'awaiting_payment' => 0,
        'processing'       => 0,
        'shipped'          => 0,
        'delivered'        => 0,
        'completed'        => 0,
        'disputed'         => 0,
        'cancelled'        => 0,
    ];

    $stmt = mysqli_prepare(
        $conn,
        'SELECT status, COUNT(*) AS cnt FROM ' . ORDERS_TABLE . ' WHERE buyer_id = ? GROUP BY status'
    );
    mysqli_stmt_bind_param($stmt, 'i', $buyerId);
    mysqli_stmt_execute($stmt);
    $res = mysqli_stmt_get_result($stmt);
    while ($res && ($row = mysqli_fetch_assoc($res))) {
        $st = (string) ($row['status'] ?? '');
        $cnt = (int) ($row['cnt'] ?? 0);
        if (array_key_exists($st, $counts)) {
            $counts[$st] = $cnt;
        }
        $counts['all'] += $cnt;
    }
    mysqli_stmt_close($stmt);

    return $counts;
}

/**
 * Mengambil daftar pesanan milik buyer (atau seller yang berbelanja) beserta info toko, item pertama, dan payment terbaru.
 */
function getBuyerOrders(int $buyerId, string $statusFilter = 'all', string $search = ''): array {
    global $conn;

    $where = ['o.buyer_id = ?'];
    $types = 'i';
    $params = [$buyerId];

    $allowedStatuses = ['awaiting_payment', 'processing', 'shipped', 'delivered', 'completed', 'disputed', 'cancelled'];
    if ($statusFilter !== '' && $statusFilter !== 'all' && in_array($statusFilter, $allowedStatuses, true)) {
        $where[] = 'o.status = ?';
        $types .= 's';
        $params[] = $statusFilter;
    }

    $q = trim($search);
    if ($q !== '') {
        $like = '%' . $q . '%';
        $where[] = '(o.order_code LIKE ? OR s.name LIKE ? OR EXISTS (SELECT 1 FROM order_items oi2 WHERE oi2.order_id = o.id AND oi2.item_name LIKE ?))';
        $types .= 'sss';
        $params[] = $like;
        $params[] = $like;
        $params[] = $like;
    }

    $whereSql = implode(' AND ', $where);

    $sql = "SELECT
                o.id, o.order_code, o.store_id, o.total_price, o.status, o.payment_deadline,
                o.tracking_number, o.shipped_at, o.delivered_at, o.completed_at, o.created_at,
                s.name AS store_name, s.slug AS store_slug,
                (SELECT COUNT(*) FROM order_items oi WHERE oi.order_id = o.id) AS item_count,
                (SELECT oi.item_name FROM order_items oi WHERE oi.order_id = o.id ORDER BY oi.id ASC LIMIT 1) AS first_item_name,
                (SELECT oi.price FROM order_items oi WHERE oi.order_id = o.id ORDER BY oi.id ASC LIMIT 1) AS first_item_price,
                (SELECT it.main_photo FROM order_items oi INNER JOIN items it ON it.id = oi.item_id WHERE oi.order_id = o.id ORDER BY oi.id ASC LIMIT 1) AS first_item_photo,
                (SELECT it.size FROM order_items oi INNER JOIN items it ON it.id = oi.item_id WHERE oi.order_id = o.id ORDER BY oi.id ASC LIMIT 1) AS first_item_size,
                (SELECT it.item_condition FROM order_items oi INNER JOIN items it ON it.id = oi.item_id WHERE oi.order_id = o.id ORDER BY oi.id ASC LIMIT 1) AS first_item_condition,
                p.id AS payment_id, p.status AS payment_status, p.admin_note AS payment_admin_note, p.sender_bank, p.transferred_at
            FROM " . ORDERS_TABLE . " o
            INNER JOIN stores s ON s.id = o.store_id
            LEFT JOIN payments p ON p.id = (
                SELECT p2.id FROM payments p2 WHERE p2.order_id = o.id ORDER BY p2.id DESC LIMIT 1
            )
            WHERE {$whereSql}
            ORDER BY o.created_at DESC, o.id DESC";

    $stmt = mysqli_prepare($conn, $sql);
    mysqli_stmt_bind_param($stmt, $types, ...$params);
    mysqli_stmt_execute($stmt);
    $res = mysqli_stmt_get_result($stmt);
    $rows = $res ? mysqli_fetch_all($res, MYSQLI_ASSOC) : [];
    mysqli_stmt_close($stmt);

    return $rows;
}

/**
 * Mengambil detail lengkap satu pesanan milik buyer (header, daftar item, riwayat bukti transfer).
 */
function getBuyerOrderDetail(int $orderId, int $buyerId): ?array {
    global $conn;

    $stmt = mysqli_prepare(
        $conn,
        "SELECT o.*, s.name AS store_name, s.slug AS store_slug, u.phone AS seller_phone
         FROM " . ORDERS_TABLE . " o
         INNER JOIN stores s ON s.id = o.store_id
         INNER JOIN users u ON u.id = s.user_id
         WHERE o.id = ? AND o.buyer_id = ?
         LIMIT 1"
    );
    mysqli_stmt_bind_param($stmt, 'ii', $orderId, $buyerId);
    mysqli_stmt_execute($stmt);
    $res = mysqli_stmt_get_result($stmt);
    $order = $res ? mysqli_fetch_assoc($res) : null;
    mysqli_stmt_close($stmt);

    if (!$order) {
        return null;
    }

    $stmtItems = mysqli_prepare(
        $conn,
        "SELECT oi.*, it.main_photo, it.size, it.item_condition, it.defect_notes
         FROM " . ORDER_ITEMS_TABLE . " oi
         INNER JOIN items it ON it.id = oi.item_id
         WHERE oi.order_id = ?
         ORDER BY oi.id ASC"
    );
    mysqli_stmt_bind_param($stmtItems, 'i', $orderId);
    mysqli_stmt_execute($stmtItems);
    $itemsRes = mysqli_stmt_get_result($stmtItems);
    $order['items'] = $itemsRes ? mysqli_fetch_all($itemsRes, MYSQLI_ASSOC) : [];
    mysqli_stmt_close($stmtItems);

    $stmtPay = mysqli_prepare(
        $conn,
        "SELECT * FROM payments WHERE order_id = ? ORDER BY id DESC"
    );
    mysqli_stmt_bind_param($stmtPay, 'i', $orderId);
    mysqli_stmt_execute($stmtPay);
    $payRes = mysqli_stmt_get_result($stmtPay);
    $order['payments'] = $payRes ? mysqli_fetch_all($payRes, MYSQLI_ASSOC) : [];
    mysqli_stmt_close($stmtPay);

    return $order;
}

/**
 * Buyer mengunggah bukti transfer ke rekening Admin -> insert ke tabel payments (status: waiting_verification).
 */
function uploadPaymentProof(int $orderId, int $buyerId, array $data): array {
    global $conn;

    mysqli_begin_transaction($conn);
    try {
        $stmtOrd = mysqli_prepare(
            $conn,
            'SELECT id, order_code, total_price, status, payment_deadline FROM orders WHERE id = ? AND buyer_id = ? FOR UPDATE'
        );
        mysqli_stmt_bind_param($stmtOrd, 'ii', $orderId, $buyerId);
        mysqli_stmt_execute($stmtOrd);
        $ordRes = mysqli_stmt_get_result($stmtOrd);
        $order = $ordRes ? mysqli_fetch_assoc($ordRes) : null;
        mysqli_stmt_close($stmtOrd);

        if (!$order) {
            throw new RuntimeException('Pesanan tidak ditemukan.');
        }
        if (($order['status'] ?? '') !== 'awaiting_payment') {
            throw new RuntimeException('Pesanan ini tidak lagi dalam status menunggu pembayaran.');
        }
        if (strtotime((string) $order['payment_deadline']) < time()) {
            throw new RuntimeException('Batas waktu pembayaran (24 jam) telah berakhir.');
        }

        $stmtCheckPay = mysqli_prepare(
            $conn,
            "SELECT id, status FROM payments WHERE order_id = ? AND status IN ('waiting_verification', 'verified') LIMIT 1"
        );
        mysqli_stmt_bind_param($stmtCheckPay, 'i', $orderId);
        mysqli_stmt_execute($stmtCheckPay);
        $payCheckRes = mysqli_stmt_get_result($stmtCheckPay);
        $existingActivePay = $payCheckRes ? mysqli_fetch_assoc($payCheckRes) : null;
        mysqli_stmt_close($stmtCheckPay);

        if ($existingActivePay) {
            throw new RuntimeException('Bukti pembayaran sedang menunggu verifikasi Admin atau sudah terverifikasi.');
        }

        $amount = (float) ($data['amount'] ?? 0);
        if (abs($amount - (float) $order['total_price']) > 0.01) {
            throw new RuntimeException('Nominal transfer harus sama persis dengan total tagihan pesanan (Rp ' . number_format((float) $order['total_price'], 0, ',', '.') . ').');
        }

        $senderBank = trim((string) ($data['sender_bank'] ?? ''));
        $senderName = trim((string) ($data['sender_account_name'] ?? ''));
        $proofPhoto = trim((string) ($data['proof_photo'] ?? ''));
        $transferredAt = trim((string) ($data['transferred_at'] ?? ''));
        if ($transferredAt === '') {
            $transferredAt = date('Y-m-d H:i:s');
        } else {
            $ts = strtotime($transferredAt);
            $transferredAt = $ts ? date('Y-m-d H:i:s', $ts) : date('Y-m-d H:i:s');
        }

        $stmtIns = mysqli_prepare(
            $conn,
            "INSERT INTO payments (order_id, amount, sender_bank, sender_account_name, proof_photo, transferred_at, status)
             VALUES (?, ?, ?, ?, ?, ?, 'waiting_verification')"
        );
        mysqli_stmt_bind_param($stmtIns, 'idssss', $orderId, $amount, $senderBank, $senderName, $proofPhoto, $transferredAt);
        if (!mysqli_stmt_execute($stmtIns)) {
            throw new RuntimeException('Gagal menyimpan bukti pembayaran.');
        }
        mysqli_stmt_close($stmtIns);

        mysqli_commit($conn);
        return ['ok' => true, 'message' => 'Bukti transfer untuk pesanan ' . $order['order_code'] . ' berhasil dikirim dan menunggu verifikasi Admin.'];
    } catch (Throwable $e) {
        mysqli_rollback($conn);
        return ['ok' => false, 'message' => $e->getMessage()];
    }
}

/**
 * Buyer mengonfirmasi paket telah diterima -> status menjadi delivered.
 */
function confirmOrderDeliveredByBuyer(int $orderId, int $buyerId): array {
    global $conn;

    $stmt = mysqli_prepare(
        $conn,
        "UPDATE orders SET status = 'delivered', delivered_at = CURRENT_TIMESTAMP, updated_at = CURRENT_TIMESTAMP
         WHERE id = ? AND buyer_id = ? AND status = 'shipped'"
    );
    mysqli_stmt_bind_param($stmt, 'ii', $orderId, $buyerId);
    mysqli_stmt_execute($stmt);
    $affected = mysqli_stmt_affected_rows($stmt);
    mysqli_stmt_close($stmt);

    if ($affected !== 1) {
        return ['ok' => false, 'message' => 'Konfirmasi terima barang gagal. Pastikan pesanan sedang berstatus dikirim.'];
    }
    return ['ok' => true, 'message' => 'Paket berhasil dikonfirmasi diterima. Silakan selesaikan pesanan jika barang sudah sesuai.'];
}

/**
 * Buyer menyelesaikan pesanan (status delivered atau shipped -> completed)
 * dan mengkreditkan saldo toko dalam satu transaksi DB atomik.
 */
function completeOrderByBuyer(int $orderId, int $buyerId): array {
    global $conn;

    if ($orderId <= 0 || $buyerId <= 0) {
        return ['ok' => false, 'message' => 'Parameter pesanan tidak valid.'];
    }

    mysqli_begin_transaction($conn);
    try {
        $stmtOrd = mysqli_prepare(
            $conn,
            'SELECT id, order_code, store_id, total_price, status FROM ' . ORDERS_TABLE . ' WHERE id = ? AND buyer_id = ? FOR UPDATE'
        );
        mysqli_stmt_bind_param($stmtOrd, 'ii', $orderId, $buyerId);
        mysqli_stmt_execute($stmtOrd);
        $ordRes = mysqli_stmt_get_result($stmtOrd);
        $order = $ordRes ? mysqli_fetch_assoc($ordRes) : null;
        mysqli_stmt_close($stmtOrd);

        if (!$order) {
            throw new RuntimeException('Pesanan tidak ditemukan atau bukan milik Anda.');
        }

        $currentStatus = (string) ($order['status'] ?? '');
        if ($currentStatus === 'completed') {
            throw new RuntimeException('Pesanan ini sudah berstatus selesai.');
        }
        if (!in_array($currentStatus, ['delivered', 'shipped'], true)) {
            throw new RuntimeException('Pesanan hanya dapat diselesaikan setelah dikirim atau diterima.');
        }

        $stmtCheckBal = mysqli_prepare(
            $conn,
            "SELECT id FROM balance_transactions WHERE order_id = ? AND type = 'sale' LIMIT 1"
        );
        mysqli_stmt_bind_param($stmtCheckBal, 'i', $orderId);
        mysqli_stmt_execute($stmtCheckBal);
        $balRes = mysqli_stmt_get_result($stmtCheckBal);
        $existingSale = $balRes ? mysqli_fetch_assoc($balRes) : null;
        mysqli_stmt_close($stmtCheckBal);

        $stmtUpd = mysqli_prepare(
            $conn,
            "UPDATE " . ORDERS_TABLE . "
             SET status = 'completed',
                 delivered_at = COALESCE(delivered_at, CURRENT_TIMESTAMP),
                 completed_at = CURRENT_TIMESTAMP,
                 completed_by = ?,
                 updated_at = CURRENT_TIMESTAMP
             WHERE id = ? AND buyer_id = ?"
        );
        mysqli_stmt_bind_param($stmtUpd, 'iii', $buyerId, $orderId, $buyerId);
        mysqli_stmt_execute($stmtUpd);
        if (mysqli_stmt_affected_rows($stmtUpd) !== 1) {
            mysqli_stmt_close($stmtUpd);
            throw new RuntimeException('Gagal memperbarui status pesanan.');
        }
        mysqli_stmt_close($stmtUpd);

        if (!$existingSale) {
            $storeId = (int) $order['store_id'];
            $amount = (float) $order['total_price'];
            $desc = 'Pendapatan penjualan pesanan ' . $order['order_code'] . ' (diselesaikan pembeli)';
            $stmtBal = mysqli_prepare(
                $conn,
                "INSERT INTO balance_transactions (store_id, order_id, type, amount, description) VALUES (?, ?, 'sale', ?, ?)"
            );
            mysqli_stmt_bind_param($stmtBal, 'iids', $storeId, $orderId, $amount, $desc);
            if (!mysqli_stmt_execute($stmtBal)) {
                mysqli_stmt_close($stmtBal);
                throw new RuntimeException('Gagal mencatat saldo penjualan toko.');
            }
            mysqli_stmt_close($stmtBal);
        }

        mysqli_commit($conn);
        return [
            'ok'      => true,
            'message' => 'Pesanan ' . $order['order_code'] . ' selesai! Dana rekber telah diteruskan ke saldo toko penjual.',
        ];
    } catch (Throwable $e) {
        mysqli_rollback($conn);
        return ['ok' => false, 'message' => $e->getMessage()];
    }
}

/**
 * Buyer membatalkan pesanan yang masih awaiting_payment (belum terbayar/verified).
 */
function cancelOrderByBuyer(int $orderId, int $buyerId, string $reason = ''): array {
    global $conn;

    mysqli_begin_transaction($conn);
    try {
        $stmtOrd = mysqli_prepare($conn, 'SELECT id, order_code, status FROM orders WHERE id = ? AND buyer_id = ? FOR UPDATE');
        mysqli_stmt_bind_param($stmtOrd, 'ii', $orderId, $buyerId);
        mysqli_stmt_execute($stmtOrd);
        $ordRes = mysqli_stmt_get_result($stmtOrd);
        $order = $ordRes ? mysqli_fetch_assoc($ordRes) : null;
        mysqli_stmt_close($stmtOrd);

        if (!$order) {
            throw new RuntimeException('Pesanan tidak ditemukan.');
        }
        if (($order['status'] ?? '') !== 'awaiting_payment') {
            throw new RuntimeException('Pesanan yang sudah diproses tidak dapat dibatalkan langsung oleh pembeli.');
        }

        $cancelReason = trim($reason) !== '' ? trim($reason) : 'Dibatalkan oleh pembeli sebelum verifikasi pembayaran.';
        $stmtUpd = mysqli_prepare(
            $conn,
            "UPDATE orders SET status = 'cancelled', cancelled_by = 'buyer', cancel_reason = ?, updated_at = CURRENT_TIMESTAMP WHERE id = ?"
        );
        mysqli_stmt_bind_param($stmtUpd, 'si', $cancelReason, $orderId);
        mysqli_stmt_execute($stmtUpd);
        mysqli_stmt_close($stmtUpd);

        $stmtRestore = mysqli_prepare(
            $conn,
            "UPDATE items i INNER JOIN order_items oi ON oi.item_id = i.id
             SET i.status = 'available', i.updated_at = CURRENT_TIMESTAMP
             WHERE oi.order_id = ? AND i.status = 'reserved'"
        );
        mysqli_stmt_bind_param($stmtRestore, 'i', $orderId);
        mysqli_stmt_execute($stmtRestore);
        mysqli_stmt_close($stmtRestore);

        mysqli_commit($conn);
        return ['ok' => true, 'message' => 'Pesanan ' . $order['order_code'] . ' berhasil dibatalkan.'];
    } catch (Throwable $e) {
        mysqli_rollback($conn);
        return ['ok' => false, 'message' => $e->getMessage()];
    }
}

/**
 * Mengambil daftar pesanan masuk untuk toko penjual tertentu.
 */
function getSellerOrders(int $storeId, string $statusFilter = 'all', string $search = ''): array {
    global $conn;

    $where = ['o.store_id = ?'];
    $types = 'i';
    $params = [$storeId];

    $allowedStatuses = ['awaiting_payment', 'processing', 'shipped', 'delivered', 'completed', 'disputed', 'cancelled'];
    if ($statusFilter !== '' && $statusFilter !== 'all' && in_array($statusFilter, $allowedStatuses, true)) {
        $where[] = 'o.status = ?';
        $types .= 's';
        $params[] = $statusFilter;
    }

    $q = trim($search);
    if ($q !== '') {
        $like = '%' . $q . '%';
        $where[] = '(o.order_code LIKE ? OR o.recipient_name LIKE ? OR u.name LIKE ? OR u.username LIKE ? OR EXISTS (SELECT 1 FROM order_items oi2 WHERE oi2.order_id = o.id AND oi2.item_name LIKE ?))';
        $types .= 'sssss';
        $params[] = $like;
        $params[] = $like;
        $params[] = $like;
        $params[] = $like;
        $params[] = $like;
    }

    $whereSql = implode(' AND ', $where);

    $sql = "SELECT
                o.id, o.order_code, o.buyer_id, o.store_id, o.recipient_name, o.recipient_phone,
                o.shipping_address, o.total_price, o.status, o.payment_deadline,
                o.tracking_number, o.shipped_at, o.delivered_at, o.completed_at, o.notes, o.created_at,
                u.name AS buyer_name, u.username AS buyer_username,
                (SELECT COUNT(*) FROM order_items oi WHERE oi.order_id = o.id) AS item_count,
                (SELECT oi.item_name FROM order_items oi WHERE oi.order_id = o.id ORDER BY oi.id ASC LIMIT 1) AS first_item_name,
                (SELECT oi.price FROM order_items oi WHERE oi.order_id = o.id ORDER BY oi.id ASC LIMIT 1) AS first_item_price,
                (SELECT it.main_photo FROM order_items oi INNER JOIN items it ON it.id = oi.item_id WHERE oi.order_id = o.id ORDER BY oi.id ASC LIMIT 1) AS first_item_photo,
                (SELECT it.size FROM order_items oi INNER JOIN items it ON it.id = oi.item_id WHERE oi.order_id = o.id ORDER BY oi.id ASC LIMIT 1) AS first_item_size,
                p.status AS payment_status
            FROM " . ORDERS_TABLE . " o
            INNER JOIN users u ON u.id = o.buyer_id
            LEFT JOIN payments p ON p.id = (
                SELECT p2.id FROM payments p2 WHERE p2.order_id = o.id ORDER BY p2.id DESC LIMIT 1
            )
            WHERE {$whereSql}
            ORDER BY FIELD(o.status, 'processing', 'awaiting_payment', 'shipped', 'delivered', 'disputed', 'completed', 'cancelled'), o.created_at DESC, o.id DESC";

    $stmt = mysqli_prepare($conn, $sql);
    mysqli_stmt_bind_param($stmt, $types, ...$params);
    mysqli_stmt_execute($stmt);
    $res = mysqli_stmt_get_result($stmt);
    $rows = $res ? mysqli_fetch_all($res, MYSQLI_ASSOC) : [];
    mysqli_stmt_close($stmt);

    return $rows;
}

/**
 * Penjual memproses pengiriman pesanan (status processing -> shipped) dengan menginput nomor resi.
 */
function shipOrderBySeller(int $orderId, int $storeId, string $trackingNumber): array {
    global $conn;

    $resi = trim($trackingNumber);
    if ($orderId <= 0 || $storeId <= 0) {
        return ['ok' => false, 'message' => 'Data pesanan tidak valid.'];
    }
    if ($resi === '' || mb_strlen($resi, 'UTF-8') > 50) {
        return ['ok' => false, 'message' => 'Nomor resi wajib diisi (maksimal 50 karakter).'];
    }

    mysqli_begin_transaction($conn);
    try {
        $stmtOrd = mysqli_prepare(
            $conn,
            'SELECT id, order_code, status FROM ' . ORDERS_TABLE . ' WHERE id = ? AND store_id = ? FOR UPDATE'
        );
        mysqli_stmt_bind_param($stmtOrd, 'ii', $orderId, $storeId);
        mysqli_stmt_execute($stmtOrd);
        $res = mysqli_stmt_get_result($stmtOrd);
        $order = $res ? mysqli_fetch_assoc($res) : null;
        mysqli_stmt_close($stmtOrd);

        if (!$order) {
            throw new RuntimeException('Pesanan tidak ditemukan untuk toko Anda.');
        }

        $status = (string) ($order['status'] ?? '');
        if (!in_array($status, ['processing', 'shipped'], true)) {
            throw new RuntimeException('Hanya pesanan berstatus Diproses / Siap Kirim yang dapat diinput resinya.');
        }

        if ($status === 'processing') {
            $stmtUpd = mysqli_prepare(
                $conn,
                "UPDATE " . ORDERS_TABLE . "
                 SET status = 'shipped', tracking_number = ?, shipped_at = CURRENT_TIMESTAMP, updated_at = CURRENT_TIMESTAMP
                 WHERE id = ? AND store_id = ?"
            );
            $msg = 'Pesanan ' . $order['order_code'] . ' berhasil dikirim dengan resi ' . $resi . '.';
        } else {
            $stmtUpd = mysqli_prepare(
                $conn,
                "UPDATE " . ORDERS_TABLE . "
                 SET tracking_number = ?, updated_at = CURRENT_TIMESTAMP
                 WHERE id = ? AND store_id = ?"
            );
            $msg = 'Nomor resi pesanan ' . $order['order_code'] . ' berhasil diperbarui menjadi ' . $resi . '.';
        }

        mysqli_stmt_bind_param($stmtUpd, 'sii', $resi, $orderId, $storeId);
        if (!mysqli_stmt_execute($stmtUpd)) {
            mysqli_stmt_close($stmtUpd);
            throw new RuntimeException('Gagal menyimpan nomor resi pengiriman.');
        }
        mysqli_stmt_close($stmtUpd);

        mysqli_commit($conn);
        return ['ok' => true, 'message' => $msg];
    } catch (Throwable $e) {
        mysqli_rollback($conn);
        return ['ok' => false, 'message' => $e->getMessage()];
    }
}

/**
 * Penjual membatalkan pesanan yang masih awaiting_payment (belum terverifikasi Admin).
 */
function cancelOrderBySeller(int $orderId, int $storeId, string $reason = ''): array {
    global $conn;

    if ($orderId <= 0 || $storeId <= 0) {
        return ['ok' => false, 'message' => 'Data pesanan tidak valid.'];
    }

    mysqli_begin_transaction($conn);
    try {
        $stmtOrd = mysqli_prepare(
            $conn,
            'SELECT id, order_code, status FROM ' . ORDERS_TABLE . ' WHERE id = ? AND store_id = ? FOR UPDATE'
        );
        mysqli_stmt_bind_param($stmtOrd, 'ii', $orderId, $storeId);
        mysqli_stmt_execute($stmtOrd);
        $res = mysqli_stmt_get_result($stmtOrd);
        $order = $res ? mysqli_fetch_assoc($res) : null;
        mysqli_stmt_close($stmtOrd);

        if (!$order) {
            throw new RuntimeException('Pesanan tidak ditemukan untuk toko Anda.');
        }
        if (($order['status'] ?? '') !== 'awaiting_payment') {
            throw new RuntimeException('Pesanan yang pembayarannya sudah diverifikasi tidak dapat dibatalkan langsung oleh penjual.');
        }

        $cancelReason = trim($reason) !== '' ? trim($reason) : 'Dibatalkan oleh penjual sebelum verifikasi pembayaran.';
        $stmtUpd = mysqli_prepare(
            $conn,
            "UPDATE " . ORDERS_TABLE . "
             SET status = 'cancelled', cancelled_by = 'seller', cancel_reason = ?, updated_at = CURRENT_TIMESTAMP
             WHERE id = ? AND store_id = ?"
        );
        mysqli_stmt_bind_param($stmtUpd, 'sii', $cancelReason, $orderId, $storeId);
        mysqli_stmt_execute($stmtUpd);
        mysqli_stmt_close($stmtUpd);

        $stmtRestore = mysqli_prepare(
            $conn,
            "UPDATE items i INNER JOIN order_items oi ON oi.item_id = i.id
             SET i.status = 'available', i.updated_at = CURRENT_TIMESTAMP
             WHERE oi.order_id = ? AND i.status = 'reserved'"
        );
        mysqli_stmt_bind_param($stmtRestore, 'i', $orderId);
        mysqli_stmt_execute($stmtRestore);
        mysqli_stmt_close($stmtRestore);

        mysqli_commit($conn);
        return ['ok' => true, 'message' => 'Pesanan ' . $order['order_code'] . ' berhasil dibatalkan.'];
    } catch (Throwable $e) {
        mysqli_rollback($conn);
        return ['ok' => false, 'message' => $e->getMessage()];
    }
}


