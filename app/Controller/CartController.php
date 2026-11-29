<?php

require_once __DIR__ . '/../Model/Cart.php';
require_once __DIR__ . '/../Model/Item.php';

function isAjaxRequest(): bool {
    $requestedWith = strtolower((string) ($_SERVER['HTTP_X_REQUESTED_WITH'] ?? ''));
    $accept = strtolower((string) ($_SERVER['HTTP_ACCEPT'] ?? ''));
    return $requestedWith === 'xmlhttprequest' || strpos($accept, 'application/json') !== false;
}

function sendCartJson(int $statusCode, array $payload): void {
    http_response_code($statusCode);
    header('Content-Type: application/json; charset=UTF-8');
    echo json_encode($payload);
    exit();
}

function buildCartInitials(string $name): string {
    $words = preg_split('/\s+/', trim($name)) ?: [];
    $initials = '';
    foreach ($words as $w) {
        if ($w !== '') {
            $initials .= strtoupper(mb_substr($w, 0, 1, 'UTF-8'));
        }
        if (mb_strlen($initials, 'UTF-8') >= 2) {
            break;
        }
    }
    return $initials !== '' ? $initials : 'BT';
}

function mapCartConditionBadge(string $cond): array {
    return match ($cond) {
        'like_new'    => ['label' => 'SEPERTI BARU', 'class' => 'cart-cond-mint'],
        'good'        => ['label' => 'KONDISI BAIK', 'class' => 'cart-cond-good'],
        'has_defects' => ['label' => 'ADA MINUS', 'class' => 'cart-cond-minus'],
        default       => ['label' => 'KONDISI BAIK', 'class' => 'cart-cond-good'],
    };
}

function formatCartSize(string $size): string {
    return match ($size) {
        'all_size' => 'ALL SIZE',
        'other'    => 'LAINNYA',
        default    => strtoupper($size),
    };
}

function keranjangIndex(): void {
    $userId = (int) ($_SESSION['user']['id'] ?? 0);
    $rawItems = getCartItemsByUserId($userId);

    $storesMap = [];
    $totalAvailablePrice = 0.0;
    $totalAvailableCount = 0;

    foreach ($rawItems as $row) {
        $storeId = (int) $row['store_id'];
        $storeName = (string) ($row['store_name'] ?? 'Toko BaThrift');
        if (!isset($storesMap[$storeId])) {
            $storesMap[$storeId] = [
                'store_id'   => $storeId,
                'store_name' => $storeName,
                'store_slug' => (string) ($row['store_slug'] ?? ''),
                'initials'   => buildCartInitials($storeName),
                'city'       => (string) ($row['seller_city'] ?: 'Indonesia'),
                'verified'   => ($row['store_status'] ?? '') === 'active',
                'subtotal'   => 0.0,
                'items'      => [],
            ];
        }

        $isAvailable = ($row['item_status'] ?? '') === 'available' && ($row['store_status'] ?? '') === 'active';
        $price = (float) ($row['price'] ?? 0);
        if ($isAvailable) {
            $storesMap[$storeId]['subtotal'] += $price;
            $totalAvailablePrice += $price;
            $totalAvailableCount++;
        }

        $condInfo = mapCartConditionBadge((string) ($row['item_condition'] ?? 'good'));
        $photoFile = (string) ($row['main_photo'] ?? '');
        $photoUrl = $photoFile !== ''
            ? url('/assets/img/items/' . $photoFile)
            : url('/assets/img/items/default.png');

        $storesMap[$storeId]['items'][] = [
            'cart_item_id'    => (int) $row['cart_item_id'],
            'item_id'         => (int) $row['item_id'],
            'name'            => (string) ($row['name'] ?? ''),
            'category_name'   => strtoupper((string) ($row['category_name'] ?? 'THRIFT')),
            'price'           => (int) round($price),
            'size'            => formatCartSize((string) ($row['size'] ?? '-')),
            'condition_label' => $condInfo['label'],
            'condition_class' => $condInfo['class'],
            'defect_notes'    => trim((string) ($row['defect_notes'] ?? '')),
            'photo_url'       => $photoUrl,
            'item_status'     => (string) ($row['item_status'] ?? 'available'),
            'is_available'    => $isAvailable,
        ];
    }

    $flashSuccess = (string) ($_SESSION['flash-keranjang'] ?? '');
    $flashError = (string) ($_SESSION['error-keranjang'] ?? '');
    unset($_SESSION['flash-keranjang'], $_SESSION['error-keranjang']);

    Render('pembeli/keranjang-belanja', [
        'title'               => 'Keranjang Belanja - BaThrift',
        'stores'              => array_values($storesMap),
        'totalItems'          => count($rawItems),
        'totalAvailableCount' => $totalAvailableCount,
        'totalAvailablePrice' => (int) round($totalAvailablePrice),
        'cart_count'          => count($rawItems),
        'flashSuccess'        => $flashSuccess,
        'flashError'          => $flashError,
    ]);
}

function addToCart(): void {
    if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
        redirect('/keranjang');
        exit();
    }

    $userId = (int) ($_SESSION['user']['id'] ?? 0);
    $itemId = (int) ($_POST['item_id'] ?? 0);
    $ajax = isAjaxRequest();

    if ($itemId <= 0) {
        if ($ajax) {
            sendCartJson(400, ['ok' => false, 'message' => 'ID barang tidak valid.']);
        }
        $_SESSION['error-keranjang'] = 'ID barang tidak valid.';
        redirect('/keranjang');
        exit();
    }

    $item = getPublicItemDetail($itemId);
    if ($item === null) {
        if ($ajax) {
            sendCartJson(404, ['ok' => false, 'message' => 'Barang tidak ditemukan atau tidak tersedia.']);
        }
        $_SESSION['error-keranjang'] = 'Barang tidak ditemukan atau tidak tersedia.';
        redirect('/keranjang');
        exit();
    }

    if ((int) ($item['seller_user_id'] ?? 0) === $userId) {
        if ($ajax) {
            sendCartJson(422, ['ok' => false, 'message' => 'Tidak dapat menambahkan barang milik toko sendiri ke keranjang.']);
        }
        $_SESSION['error-keranjang'] = 'Tidak dapat menambahkan barang milik toko sendiri ke keranjang.';
        redirect('/detail-barang/' . $itemId);
        exit();
    }

    if (($item['status'] ?? '') !== 'available') {
        if ($ajax) {
            sendCartJson(422, ['ok' => false, 'message' => 'Barang sudah terjual atau sedang dipesan.']);
        }
        $_SESSION['error-keranjang'] = 'Barang sudah terjual atau sedang dipesan.';
        redirect('/detail-barang/' . $itemId);
        exit();
    }

    if (isItemInCart($userId, $itemId)) {
        $count = getUserCartCount($userId);
        if ($ajax) {
            sendCartJson(200, [
                'ok'         => true,
                'already'    => true,
                'message'    => 'Barang sudah ada di keranjang belanja kamu.',
                'cart_count' => $count,
            ]);
        }
        $_SESSION['flash-keranjang'] = 'Barang sudah ada di keranjang belanja kamu.';
        redirect('/keranjang');
        exit();
    }

    if (!addCartItem($userId, $itemId)) {
        if ($ajax) {
            sendCartJson(500, ['ok' => false, 'message' => 'Gagal menambahkan barang ke keranjang.']);
        }
        $_SESSION['error-keranjang'] = 'Gagal menambahkan barang ke keranjang.';
        redirect('/keranjang');
        exit();
    }

    $newCount = getUserCartCount($userId);
    if ($ajax) {
        sendCartJson(200, [
            'ok'         => true,
            'message'    => '"' . ($item['name'] ?? 'Barang') . '" ditambahkan ke keranjang!',
            'cart_count' => $newCount,
        ]);
    }

    $_SESSION['flash-keranjang'] = '"' . ($item['name'] ?? 'Barang') . '" berhasil ditambahkan ke keranjang!';
    redirect('/keranjang');
    exit();
}

function removeFromCart(): void {
    if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
        redirect('/keranjang');
        exit();
    }

    $userId = (int) ($_SESSION['user']['id'] ?? 0);
    $cartItemId = (int) ($_POST['cart_item_id'] ?? 0);

    if ($cartItemId <= 0 || !removeCartItemById($cartItemId, $userId)) {
        $_SESSION['error-keranjang'] = 'Item keranjang tidak ditemukan.';
    } else {
        $_SESSION['flash-keranjang'] = 'Barang berhasil dihapus dari keranjang.';
    }

    redirect('/keranjang');
    exit();
}

function clearCart(): void {
    if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
        redirect('/keranjang');
        exit();
    }

    $userId = (int) ($_SESSION['user']['id'] ?? 0);
    clearUserCart($userId);
    $_SESSION['flash-keranjang'] = 'Seluruh isi keranjang berhasil dikosongkan.';
    redirect('/keranjang');
    exit();
}
