<?php

require_once __DIR__ . '/../Model/Cart.php';
require_once __DIR__ . '/../Model/Address.php';
require_once __DIR__ . '/../Model/Order.php';

function getPaymentConfig(): array {
    $config = require __DIR__ . '/../config/payment.php';
    return is_array($config) ? $config : ['payment_deadline_hours' => 24, 'admin_accounts' => []];
}

function mapCheckoutCondition(string $cond): array {
    return match ($cond) {
        'like_new'    => ['label' => 'SEPERTI BARU', 'class' => 'co-badge-mint'],
        'good'        => ['label' => 'KONDISI BAIK', 'class' => 'co-badge-good'],
        'has_defects' => ['label' => 'ADA MINUS', 'class' => 'co-badge-minus'],
        default       => ['label' => 'KONDISI BAIK', 'class' => 'co-badge-good'],
    };
}

function formatCheckoutSize(string $size): string {
    return match ($size) {
        'all_size' => 'ALL SIZE',
        'other'    => 'LAINNYA',
        default    => strtoupper($size),
    };
}

function groupAvailableCartByStore(array $rawItems): array {
    $storesMap = [];
    $grandTotal = 0;
    $totalItems = 0;

    foreach ($rawItems as $row) {
        $isAvailable = ($row['item_status'] ?? '') === 'available' && ($row['store_status'] ?? '') === 'active';
        if (!$isAvailable) {
            continue;
        }

        $storeId = (int) $row['store_id'];
        $storeName = (string) ($row['store_name'] ?? 'Toko BaThrift');
        if (!isset($storesMap[$storeId])) {
            $storesMap[$storeId] = [
                'store_id'   => $storeId,
                'store_name' => $storeName,
                'store_slug' => (string) ($row['store_slug'] ?? ''),
                'city'       => (string) ($row['seller_city'] ?: 'Indonesia'),
                'subtotal'   => 0,
                'item_ids'   => [],
                'items'      => [],
            ];
        }

        $price = (int) round((float) ($row['price'] ?? 0));
        $condInfo = mapCheckoutCondition((string) ($row['item_condition'] ?? 'good'));
        $photoFile = (string) ($row['main_photo'] ?? '');
        $photoUrl = $photoFile !== ''
            ? url('/assets/img/items/' . $photoFile)
            : url('/assets/img/items/default.png');

        $storesMap[$storeId]['subtotal'] += $price;
        $storesMap[$storeId]['item_ids'][] = (int) $row['item_id'];
        $storesMap[$storeId]['items'][] = [
            'item_id'         => (int) $row['item_id'],
            'name'            => (string) ($row['name'] ?? ''),
            'category_name'   => strtoupper((string) ($row['category_name'] ?? 'THRIFT')),
            'price'           => $price,
            'size'            => formatCheckoutSize((string) ($row['size'] ?? '-')),
            'condition_label' => $condInfo['label'],
            'condition_class' => $condInfo['class'],
            'defect_notes'    => trim((string) ($row['defect_notes'] ?? '')),
            'photo_url'       => $photoUrl,
        ];

        $grandTotal += $price;
        $totalItems++;
    }

    return [
        'stores'     => array_values($storesMap),
        'storesMap'  => $storesMap,
        'grandTotal' => $grandTotal,
        'totalItems' => $totalItems,
    ];
}

function checkoutIndex(): void {
    $user = $_SESSION['user'] ?? [];
    if (($user['role'] ?? '') === 'admin') {
        redirect('/admin/dashboard');
        exit();
    }

    $userId = (int) ($user['id'] ?? 0);
    $paymentConfig = getPaymentConfig();
    $adminAccounts = $paymentConfig['admin_accounts'] ?? [];
    $deadlineHours = (int) ($paymentConfig['payment_deadline_hours'] ?? 24);

    // Jika baru saja menyelesaikan checkout, tampilkan ringkasan pesanan & instruksi transfer ke rekening admin
    $createdOrders = $_SESSION['checkout_created_orders'] ?? null;
    if (is_array($createdOrders) && !empty($createdOrders)) {
        unset($_SESSION['checkout_created_orders']);
        $remainingCart = getCartItemsByUserId($userId);

        Render('pembeli/checkout', [
            'title'         => 'Instruksi Pembayaran Checkout - BaThrift',
            'mode'          => 'success',
            'createdOrders' => $createdOrders,
            'adminAccounts' => $adminAccounts,
            'deadlineHours' => $deadlineHours,
            'cart_count'    => count($remainingCart),
            'flashSuccess'  => 'Pesanan berhasil dibuat! Silakan transfer sesuai total tagihan ke rekening Admin.',
            'flashError'    => '',
        ]);
        return;
    }

    $rawItems = getCartItemsByUserId($userId);
    $grouped = groupAvailableCartByStore($rawItems);

    if ($grouped['totalItems'] === 0) {
        $_SESSION['error-keranjang'] = 'Tidak ada barang yang tersedia untuk di-checkout.';
        redirect('/keranjang');
        exit();
    }

    $addresses = getAddressUser($userId);
    $flashSuccess = (string) ($_SESSION['flash-checkout'] ?? '');
    $flashError = (string) ($_SESSION['error-checkout'] ?? '');
    unset($_SESSION['flash-checkout'], $_SESSION['error-checkout']);

    Render('pembeli/checkout', [
        'title'         => 'Checkout Pesanan - BaThrift',
        'mode'          => 'form',
        'addresses'     => $addresses,
        'stores'        => $grouped['stores'],
        'totalItems'    => $grouped['totalItems'],
        'grandTotal'    => $grouped['grandTotal'],
        'adminAccounts' => $adminAccounts,
        'deadlineHours' => $deadlineHours,
        'cart_count'    => count($rawItems),
        'flashSuccess'  => $flashSuccess,
        'flashError'    => $flashError,
    ]);
}

function processCheckout(): void {
    if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
        redirect('/checkout');
        exit();
    }

    $user = $_SESSION['user'] ?? [];
    if (($user['role'] ?? '') === 'admin') {
        http_response_code(403);
        echo 'Admin tidak dapat melakukan checkout.';
        exit();
    }

    $userId = (int) ($user['id'] ?? 0);
    $addressId = (int) ($_POST['address_id'] ?? 0);

    if ($addressId <= 0) {
        $_SESSION['error-checkout'] = 'Silakan pilih alamat pengiriman terlebih dahulu.';
        redirect('/checkout');
        exit();
    }

    $address = getAddressByIdAndUser($addressId, $userId);
    if ($address === null) {
        $_SESSION['error-checkout'] = 'Alamat pengiriman tidak valid atau bukan milik Anda.';
        redirect('/checkout');
        exit();
    }

    $rawItems = getCartItemsByUserId($userId);
    $grouped = groupAvailableCartByStore($rawItems);
    if (empty($grouped['storesMap'])) {
        $_SESSION['error-keranjang'] = 'Keranjang kosong atau barang sudah tidak tersedia.';
        redirect('/keranjang');
        exit();
    }

    $rawNotes = $_POST['notes'] ?? [];
    $notesByStore = [];
    if (is_array($rawNotes)) {
        foreach ($rawNotes as $sId => $noteText) {
            $notesByStore[(int) $sId] = trim((string) $noteText);
        }
    }

    $paymentConfig = getPaymentConfig();
    $deadlineHours = (int) ($paymentConfig['payment_deadline_hours'] ?? 24);

    $result = createOrdersFromCheckout(
        $userId,
        $address,
        $grouped['storesMap'],
        $notesByStore,
        $deadlineHours
    );

    if (!$result['ok']) {
        $_SESSION['error-checkout'] = $result['message'] ?: 'Gagal memproses checkout.';
        redirect('/checkout');
        exit();
    }

    $_SESSION['checkout_created_orders'] = $result['orders'];
    redirect('/checkout');
    exit();
}
