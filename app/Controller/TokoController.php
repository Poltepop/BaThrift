<?php 

require_once __DIR__ . "/../Model/Store.php";
require_once __DIR__ . "/../Model/Address.php";
require_once __DIR__ . "/../Model/User.php";
require_once __DIR__ . "/../Model/BalanceTransaction.php";
require_once __DIR__ . "/../utils/getInitials.php";
require_once __DIR__ . "/../utils/formatRupiah.php";
require_once __DIR__ . "/../utils/splitCityProvince.php";

function buildStoreSlug(string $text): string {
    $slug = strtolower(trim($text));
    $slug = preg_replace('/[^a-z0-9_-]+/', '-', $slug) ?? '';
    $slug = preg_replace('/-+/', '-', $slug) ?? '';
    return trim($slug, '-');
}

function bukaToko(): void{
    $userId = (int) ($_SESSION['user']['id'] ?? 0);
    $user = getUserById($userId);

    if (getStoreByUserId($userId) !== null) {
        redirect('/dashboard-toko');
        exit();
    }

    $errors = $_SESSION['errors-buka-toko'] ?? [];
    $old = $_SESSION['old-buka-toko'] ?? [];
    unset($_SESSION['errors-buka-toko'], $_SESSION['old-buka-toko']);

    Render('penjual/buka-toko', [
        'user'   => $user,
        'errors' => $errors,
        'old'    => $old,
    ]);
}

function store(): void {
    global $conn;

    if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
        redirect('/buka-toko');
        exit();
    }

    $userId = (int) ($_SESSION['user']['id'] ?? 0);
    $user = getUserById($userId);

    if (getStoreByUserId($userId) !== null) {
        redirect('/profil');
        exit();
    }

    $namaToko = trim($_POST['nama_toko'] ?? '');
    $rawSlug = trim($_POST['slug_toko'] ?? '');
    $slugToko = ($rawSlug !== '' && $rawSlug !== 'nama-toko-kamu')
        ? buildStoreSlug($rawSlug)
        : buildStoreSlug($namaToko);
    $deskripsiToko = trim($_POST['deskripsi_toko'] ?? '');
    $kotaAsal = trim($_POST['kota_asal'] ?? '');
    $setujuKodeEtik = ($_POST['setuju_kode_etik'] ?? '') === '1';

    $location = splitCityProvince($kotaAsal);

    $errors = array_filter([
        'nama_toko'        => validate($namaToko, required(), max_length(30)),
        'slug_toko'        => validate($slugToko, required('Slug toko tidak valid'), max_length(255)),
        'deskripsi_toko'   => validate($deskripsiToko, required()),
        'kota_asal'        => ($kotaAsal === '' || $location['city'] === '' || $location['province'] === '')
            ? 'Pilih kota dan provinsi asal pengiriman yang valid'
            : null,
        'setuju_kode_etik' => !$setujuKodeEtik ? 'Anda wajib menyetujui Kode Etik Penjual BaThrift' : null,
    ]);

    if (empty($errors['nama_toko']) && isStoreNameTaken($namaToko)) {
        $errors['nama_toko'] = 'Nama toko sudah digunakan, silakan pilih nama lain';
    }

    if (empty($errors['slug_toko']) && isStoreSlugTaken($slugToko)) {
        $errors['slug_toko'] = 'Slug toko sudah digunakan, silakan ubah nama toko';
    }

    if (!empty($errors)) {
        $_SESSION['errors-buka-toko'] = $errors;
        $_SESSION['old-buka-toko'] = [
            'nama_toko'      => $namaToko,
            'slug_toko'      => $slugToko !== '' ? $slugToko : 'nama-toko-kamu',
            'deskripsi_toko' => $deskripsiToko,
            'kota_asal'      => $kotaAsal,
        ];
        redirect('/buka-toko');
        exit();
    }

    $existingAddresses = getAddressUser($userId);

    mysqli_begin_transaction($conn);
    try {
        createStore([
            'user_id'     => $userId,
            'name'        => $namaToko,
            'slug'        => $slugToko,
            'description' => $deskripsiToko,
        ]);

        createAddress([
            'user_id'         => $userId,
            'label'           => 'Gudang Toko',
            'recipient_name'  => $user['name'] ?? $namaToko,
            'recipient_phone' => $user['phone'] ?? '',
            'full_address'    => $kotaAsal,
            'city'            => $location['city'],
            'province'        => $location['province'],
            'postal_code'     => '',
            'is_primary'      => empty($existingAddresses) ? 1 : 0,
        ]);

        if (($user['role'] ?? 'buyer') === 'buyer') {
            updateUserRole($userId, 'seller');
        }

        mysqli_commit($conn);
    } catch (Throwable $e) {
        mysqli_rollback($conn);
        $_SESSION['errors-buka-toko'] = [
            'nama_toko' => 'Terjadi kesalahan saat menyimpan data toko. Silakan coba lagi.',
        ];
        $_SESSION['old-buka-toko'] = [
            'nama_toko'      => $namaToko,
            'slug_toko'      => $slugToko,
            'deskripsi_toko' => $deskripsiToko,
            'kota_asal'      => $kotaAsal,
        ];
        redirect('/buka-toko');
        exit();
    }

    $_SESSION['user'] = getUserById($userId);
    redirect('/profil');
    exit();
}

function mapItemCondition(string $condition): array {
    return match ($condition) {
        'like_new' => ['key' => 'mint', 'label' => 'Seperti Baru'],
        'has_defects' => ['key' => 'minus', 'label' => 'Ada Minus'],
        default => ['key' => 'good', 'label' => 'Baik'],
    };
}

function profilToko(string $slug = ''): void {
    $slug = trim($slug);
    $store = $slug !== '' ? getStoreBySlug($slug) : null;

    if ($store === null) {
        http_response_code(404);
        echo '404 - Toko tidak ditemukan';
        exit();
    }

    $storeId = (int) $store['id'];
    $addresses = getAddressUser((int) $store['user_id']);
    $storeAddress = $addresses[0] ?? null;
    $city = $storeAddress['city'] ?? 'Indonesia';
    $province = $storeAddress['province'] ?? '';
    $locationLabel = $province !== '' ? ($city . ', ' . $province) : $city;

    $rawItems = getStoreItems($storeId);
    $stats = getStoreStats($storeId);
    $storeInitials = getInitials($store['name'] ?? 'TH');

    $products = [];
    $categories = [];

    foreach ($rawItems as $item) {
        $cond = mapItemCondition($item['item_condition'] ?? 'good');
        $catName = $item['category_name'] ?? 'Lainnya';
        $catSlug = strtolower(preg_replace('/[^a-z0-9]+/i', '-', $catName) ?? 'lainnya');
        $categories[$catSlug] = $catName;

        $products[] = [
            'id'              => (int) $item['id'],
            'title'           => $item['name'],
            'brand'           => $catName,
            'image'           => url('/assets/img/items/' . $item['main_photo']),
            'alt'             => $item['name'],
            'size'            => strtoupper((string) ($item['size'] ?? '')),
            'condition'       => $cond['key'],
            'condition_label' => $cond['label'],
            'price'           => (int) $item['price'],
            'is_sold'         => ($item['status'] ?? '') === 'sold',
            'category_slug'   => $catSlug,
            'seller'          => [
                'name'     => $store['name'],
                'initials' => $storeInitials,
                'city'     => $city,
                'verified' => ($store['status'] ?? '') === 'active',
            ],
        ];
    }

    Render('penjual/profil-toko', [
        'title'         => ($store['name'] ?? 'Profil Toko') . ' - BaThrift',
        'store'         => $store,
        'storeInitials' => $storeInitials,
        'locationLabel' => $locationLabel,
        'city'          => $city,
        'stats'         => $stats,
        'products'      => $products,
        'categories'    => $categories,
    ]);
}

function update(): void{
    if($_SERVER['REQUEST_METHOD'] === 'POST'){
        $data = [
            'store_id' => trim($_POST['store_id']),
            'name' => trim($_POST['nama_toko']),
            'slug' => trim($_POST['slug_toko']),
            'description' => trim($_POST['deskripsi_toko']) ?? '',
        ];

        $errors = array_filter([
            'name' => validate($data['name'], required(), max_length(100)),
            'slug' => validate($data['slug'], required(), max_length(100)),
        ]);

        if(!empty($errors)){
            $_SESSION['errors-toko'] = $errors;
            redirect('/profil');
            exit();
        }

        //Success
        updateToko($data);
        redirect('/profil');
        exit();
    }
}

function mapOrderStatusBadge(string $status): array {
    return match ($status) {
        'awaiting_payment' => ['label' => 'MENUNGGU BAYAR', 'tone' => 'warning', 'filter' => 'need-response'],
        'processing'       => ['label' => 'PERLU PACKING', 'tone' => 'pink', 'filter' => 'ready-ship'],
        'shipped'          => ['label' => 'SEDANG DIKIRIM', 'tone' => 'blue', 'filter' => 'shipped'],
        'delivered'        => ['label' => 'SAMPAI TUJUAN', 'tone' => 'mint', 'filter' => 'completed'],
        'completed'        => ['label' => 'SELESAI', 'tone' => 'green', 'filter' => 'completed'],
        'disputed'         => ['label' => 'KOMPLAIN', 'tone' => 'danger', 'filter' => 'need-response'],
        'cancelled'        => ['label' => 'DIBATALKAN', 'tone' => 'muted', 'filter' => 'all'],
        default            => ['label' => strtoupper($status), 'tone' => 'muted', 'filter' => 'all'],
    };
}

function dashboardToko(): void {
    $userId = (int) ($_SESSION['user']['id'] ?? 0);
    $user = getUserById($userId);
    $store = getStoreByUserId($userId);

    if ($store === null) {
        redirect('/buka-toko');
        exit();
    }

    $storeId = (int) $store['id'];
    $balance = getUserBalance($storeId);
    $itemStats = getStoreDashboardItemStats($storeId);
    $orderStats = getStoreOrderStats($storeId);
    $rawOrders = getRecentStoreOrders($storeId, 5);

    $recentOrders = [];
    foreach ($rawOrders as $order) {
        $badge = mapOrderStatusBadge((string) ($order['status'] ?? ''));
        $buyerName = (string) ($order['buyer_name'] ?: $order['recipient_name']);
        $recentOrders[] = [
            'id'             => (int) $order['id'],
            'order_code'     => (string) $order['order_code'],
            'created_at'     => date('d M Y, H:i', strtotime((string) $order['created_at'])) . ' WIB',
            'buyer_name'     => $buyerName,
            'buyer_initials' => getInitials($buyerName),
            'shipping_addr'  => (string) $order['shipping_address'],
            'item_name'      => (string) ($order['first_item_name'] ?? 'Item Thrift'),
            'item_count'     => (int) ($order['item_count'] ?? 1),
            'item_photo'     => !empty($order['first_item_photo']) ? url('/assets/img/items/' . $order['first_item_photo']) : '',
            'item_size'      => strtoupper((string) ($order['first_item_size'] ?? '-')),
            'category_name'  => strtoupper((string) ($order['first_category_name'] ?? 'THRIFT')),
            'total_price'    => (float) ($order['total_price'] ?? 0),
            'tracking_no'    => (string) ($order['tracking_number'] ?? ''),
            'status'         => (string) ($order['status'] ?? ''),
            'status_label'   => $badge['label'],
            'status_tone'    => $badge['tone'],
            'filter_group'   => $badge['filter'],
        ];
    }

    Render('penjual/dashboard-toko', [
        'title'        => 'Dashboard Toko - ' . ($store['name'] ?? 'BaThrift'),
        'user'         => $user,
        'store'        => $store,
        'saldo'        => (float) ($balance['saldo'] ?? 0),
        'itemStats'    => $itemStats,
        'orderStats'   => $orderStats,
        'recentOrders' => $recentOrders,
    ]);
}