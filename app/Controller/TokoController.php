<?php 

require_once __DIR__ . "/../Model/Store.php";
require_once __DIR__ . "/../Model/Item.php";
require_once __DIR__ . "/../Model/Address.php";
require_once __DIR__ . "/../Model/User.php";
require_once __DIR__ . "/../Model/BalanceTransaction.php";
require_once __DIR__ . "/../Model/Order.php";
require_once __DIR__ . "/../utils/getInitials.php";
require_once __DIR__ . "/../utils/formatRupiah.php";
require_once __DIR__ . "/../utils/splitCityProvince.php";
require_once __DIR__ . "/../utils/imageHelper.php";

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

function tambahProduk(): void {
    $userId = (int) ($_SESSION['user']['id'] ?? 0);
    $user = getUserById($userId);
    $store = getStoreByUserId($userId);

    if ($store === null) {
        redirect('/buka-toko');
        exit();
    }

    $storeId = (int) $store['id'];
    $categories = getActiveCategories();
    $orderStats = getStoreOrderStats($storeId);

    $errors = $_SESSION['errors-tambah-produk'] ?? [];
    $old = $_SESSION['old-tambah-produk'] ?? [];
    unset($_SESSION['errors-tambah-produk'], $_SESSION['old-tambah-produk']);

    Render('penjual/tambah-produk', [
        'title'      => 'Tambah Produk - ' . ($store['name'] ?? 'BaThrift'),
        'user'       => $user,
        'store'      => $store,
        'orderStats' => $orderStats,
        'categories' => $categories,
        'errors'     => $errors,
        'item'       => $old,
    ]);
}

function storeProduk(): void {
    global $conn;

    if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
        redirect('/tambah-produk');
        exit();
    }

    $userId = (int) ($_SESSION['user']['id'] ?? 0);
    $store = getStoreByUserId($userId);

    if ($store === null) {
        redirect('/buka-toko');
        exit();
    }

    $storeId = (int) $store['id'];
    $namaBarang = trim((string) ($_POST['nama_barang'] ?? ''));
    $categoryId = (int) ($_POST['category_id'] ?? 0);
    $size = trim((string) ($_POST['size'] ?? ''));
    $condition = trim((string) ($_POST['kondisi_barang'] ?? ''));
    $defectNotes = trim((string) ($_POST['catatan_minus'] ?? ''));
    $rawPrice = preg_replace('/[^0-9]/', '', (string) ($_POST['harga'] ?? ''));
    $price = (float) ($rawPrice !== '' ? $rawPrice : 0);
    $isNego = isset($_POST['is_nego']) ? 1 : 0;
    $description = trim((string) ($_POST['deskripsi'] ?? ''));

    $allowedSizes = ['XS', 'S', 'M', 'L', 'XL', 'XXL', 'all_size', 'other'];
    $allowedConditions = ['like_new', 'good', 'has_defects'];

    $errors = [];

    if ($msg = validate($namaBarang, required('Nama barang wajib diisi'), max_length(150))) {
        $errors['nama_barang'] = $msg;
    }

    if ($categoryId <= 0 || !categoryExists($categoryId)) {
        $errors['category_id'] = 'Kategori pakaian wajib dipilih dari daftar yang tersedia.';
    }

    if (!in_array($size, $allowedSizes, true)) {
        $errors['size'] = 'Ukuran pakaian tidak valid.';
    }

    if (!in_array($condition, $allowedConditions, true)) {
        $errors['kondisi_barang'] = 'Tingkat kelayakan kondisi pakaian wajib dipilih.';
    }

    if ($condition === 'has_defects') {
        if ($msg = validate($defectNotes, required('Catatan detail minus wajib diisi jika memilih Ada Minus'), max_length(300))) {
            $errors['catatan_minus'] = $msg;
        }
    } else {
        $defectNotes = '';
    }

    if ($price <= 0) {
        $errors['harga'] = 'Harga jual netto harus lebih besar dari Rp 0.';
    }

    if ($msg = validate($description, required('Deskripsi lengkap wajib diisi'), min_length(60))) {
        $errors['deskripsi'] = $msg;
    }

    // Validasi file foto yang diunggah (minimal 1, maksimal 8)
    $uploadedFiles = [];
    if (!empty($_FILES['photos']) && is_array($_FILES['photos']['name'])) {
        $count = count($_FILES['photos']['name']);
        for ($i = 0; $i < $count; $i++) {
            $errCode = $_FILES['photos']['error'][$i] ?? UPLOAD_ERR_NO_FILE;
            if ($errCode === UPLOAD_ERR_NO_FILE) {
                continue;
            }
            $uploadedFiles[] = [
                'name'     => $_FILES['photos']['name'][$i] ?? '',
                'type'     => $_FILES['photos']['type'][$i] ?? '',
                'tmp_name' => $_FILES['photos']['tmp_name'][$i] ?? '',
                'error'    => $errCode,
                'size'     => $_FILES['photos']['size'][$i] ?? 0,
            ];
        }
    }

    if (count($uploadedFiles) < 1) {
        $errors['photos'] = 'Minimal unggah 1 foto produk (JPG, PNG, atau WEBP).';
    } elseif (count($uploadedFiles) > 8) {
        $errors['photos'] = 'Maksimal 8 foto produk yang dapat diunggah.';
    }

    $oldInput = [
        'name'           => $namaBarang,
        'category_id'    => $categoryId,
        'size'           => $size,
        'item_condition' => $condition,
        'defect_notes'   => $defectNotes,
        'price'          => $rawPrice,
        'is_nego'        => $isNego,
        'description'    => $description,
    ];

    if (!empty($errors)) {
        $_SESSION['errors-tambah-produk'] = $errors;
        $_SESSION['old-tambah-produk'] = $oldInput;
        redirect('/tambah-produk');
        exit();
    }

    // Upload foto ke assets/img/items/
    $savedPhotos = [];
    try {
        foreach ($uploadedFiles as $file) {
            $savedPhotos[] = uploadItemPhoto($file);
        }
    } catch (Throwable $e) {
        foreach ($savedPhotos as $saved) {
            deleteItemPhotoFile($saved);
        }
        $_SESSION['errors-tambah-produk'] = ['photos' => $e->getMessage()];
        $_SESSION['old-tambah-produk'] = $oldInput;
        redirect('/tambah-produk');
        exit();
    }

    // Simpan item dan daftar foto dalam transaksi DB
    mysqli_begin_transaction($conn);
    try {
        $itemId = createItem([
            'store_id'       => $storeId,
            'category_id'    => $categoryId,
            'name'           => $namaBarang,
            'description'    => $description,
            'price'          => $price,
            'size'           => $size,
            'item_condition' => $condition,
            'defect_notes'   => $defectNotes !== '' ? $defectNotes : null,
            'main_photo'     => $savedPhotos[0],
            'status'         => 'available',
        ]);

        addItemPhotos($itemId, $savedPhotos);
        mysqli_commit($conn);
    } catch (Throwable $e) {
        mysqli_rollback($conn);
        foreach ($savedPhotos as $saved) {
            deleteItemPhotoFile($saved);
        }
        $_SESSION['errors-tambah-produk'] = ['general' => 'Gagal menyimpan produk ke database. Silakan coba lagi.'];
        $_SESSION['old-tambah-produk'] = $oldInput;
        redirect('/tambah-produk');
        exit();
    }

    $_SESSION['flash-success'] = 'Produk berhasil dipublikasikan ke etalase toko!';
    redirect('/barang-saya');
    exit();
}

function collectUploadedPhotoFiles(): array {
    $uploadedFiles = [];
    if (!empty($_FILES['photos']) && is_array($_FILES['photos']['name'])) {
        $count = count($_FILES['photos']['name']);
        for ($i = 0; $i < $count; $i++) {
            $errCode = $_FILES['photos']['error'][$i] ?? UPLOAD_ERR_NO_FILE;
            if ($errCode === UPLOAD_ERR_NO_FILE) {
                continue;
            }
            $uploadedFiles[] = [
                'name'     => $_FILES['photos']['name'][$i] ?? '',
                'type'     => $_FILES['photos']['type'][$i] ?? '',
                'tmp_name' => $_FILES['photos']['tmp_name'][$i] ?? '',
                'error'    => $errCode,
                'size'     => $_FILES['photos']['size'][$i] ?? 0,
            ];
        }
    }
    return $uploadedFiles;
}

function validateSellerItemPayload(array $post): array {
    $namaBarang = trim((string) ($post['nama_barang'] ?? ''));
    $categoryId = (int) ($post['category_id'] ?? 0);
    $size = trim((string) ($post['size'] ?? ''));
    $condition = trim((string) ($post['kondisi_barang'] ?? ''));
    $defectNotes = trim((string) ($post['catatan_minus'] ?? ''));
    $rawPrice = preg_replace('/[^0-9]/', '', (string) ($post['harga'] ?? ''));
    $price = (float) ($rawPrice !== '' ? $rawPrice : 0);
    $isNego = isset($post['is_nego']) ? 1 : 0;
    $description = trim((string) ($post['deskripsi'] ?? ''));

    $allowedSizes = ['XS', 'S', 'M', 'L', 'XL', 'XXL', 'all_size', 'other'];
    $allowedConditions = ['like_new', 'good', 'has_defects'];

    $errors = [];

    if ($msg = validate($namaBarang, required('Nama barang wajib diisi'), max_length(150))) {
        $errors['nama_barang'] = $msg;
    }

    if ($categoryId <= 0 || !categoryExists($categoryId)) {
        $errors['category_id'] = 'Kategori pakaian wajib dipilih dari daftar yang tersedia.';
    }

    if (!in_array($size, $allowedSizes, true)) {
        $errors['size'] = 'Ukuran pakaian tidak valid.';
    }

    if (!in_array($condition, $allowedConditions, true)) {
        $errors['kondisi_barang'] = 'Tingkat kelayakan kondisi pakaian wajib dipilih.';
    }

    if ($condition === 'has_defects') {
        if ($msg = validate($defectNotes, required('Catatan detail minus wajib diisi jika memilih Ada Minus'), max_length(300))) {
            $errors['catatan_minus'] = $msg;
        }
    } else {
        $defectNotes = '';
    }

    if ($price <= 0) {
        $errors['harga'] = 'Harga jual netto harus lebih besar dari Rp 0.';
    }

    if ($msg = validate($description, required('Deskripsi lengkap wajib diisi'), min_length(60))) {
        $errors['deskripsi'] = $msg;
    }

    return [
        'errors' => $errors,
        'data'   => [
            'name'           => $namaBarang,
            'category_id'    => $categoryId,
            'size'           => $size,
            'item_condition' => $condition,
            'defect_notes'   => $defectNotes,
            'price'          => $price,
            'raw_price'      => $rawPrice,
            'is_nego'        => $isNego,
            'description'    => $description,
        ],
    ];
}

function barangSaya(): void {
    $userId = (int) ($_SESSION['user']['id'] ?? 0);
    $user = getUserById($userId);
    $store = getStoreByUserId($userId);

    if ($store === null) {
        redirect('/buka-toko');
        exit();
    }

    $storeId = (int) $store['id'];
    $items = getSellerItemsByStoreId($storeId);
    $categories = getActiveCategories();
    $orderStats = getStoreOrderStats($storeId);

    $totalCount = count($items);
    $availableCount = 0;
    $soldCount = 0;
    $totalInventoryValue = 0.0;

    foreach ($items as $it) {
        $status = (string) ($it['status'] ?? 'available');
        if ($status === 'available') {
            $availableCount++;
            $totalInventoryValue += (float) ($it['price'] ?? 0);
        } elseif ($status === 'sold') {
            $soldCount++;
        }
    }

    $flashSuccess = $_SESSION['flash-barang-saya'] ?? ($_SESSION['flash-success'] ?? '');
    $flashError = $_SESSION['errors-barang-saya'] ?? '';
    unset($_SESSION['flash-barang-saya'], $_SESSION['flash-success'], $_SESSION['errors-barang-saya']);

    Render('penjual/barang-saya', [
        'title'               => 'Barang Saya - ' . ($store['name'] ?? 'BaThrift'),
        'user'                => $user,
        'store'               => $store,
        'items'               => $items,
        'categories'          => $categories,
        'orderStats'          => $orderStats,
        'totalCount'          => $totalCount,
        'availableCount'      => $availableCount,
        'soldCount'           => $soldCount,
        'totalInventoryValue' => $totalInventoryValue,
        'flashSuccess'        => $flashSuccess,
        'flashError'          => $flashError,
    ]);
}

function editProduk(): void {
    $userId = (int) ($_SESSION['user']['id'] ?? 0);
    $user = getUserById($userId);
    $store = getStoreByUserId($userId);

    if ($store === null) {
        redirect('/buka-toko');
        exit();
    }

    $storeId = (int) $store['id'];
    $itemId = (int) ($_GET['id'] ?? 0);
    $item = getItemByIdAndStoreId($itemId, $storeId);

    if ($item === null) {
        $_SESSION['errors-barang-saya'] = 'Barang tidak ditemukan atau bukan milik toko Anda.';
        redirect('/barang-saya');
        exit();
    }

    if (in_array((string) ($item['status'] ?? ''), ['sold', 'reserved'], true) || itemHasOrders($itemId)) {
        $_SESSION['errors-barang-saya'] = 'Barang yang sudah terjual atau sedang dalam pesanan tidak dapat diubah.';
        redirect('/barang-saya');
        exit();
    }

    $rawPhotos = getItemPhotos($itemId);
    $formattedPhotos = [];
    foreach ($rawPhotos as $photo) {
        $file = (string) ($photo['photo_file'] ?? '');
        if ($file === '') {
            continue;
        }
        $formattedPhotos[] = [
            'id'   => (int) $photo['id'],
            'url'  => url('/assets/img/items/' . $file),
            'name' => $file,
            'size' => 'Tersimpan',
        ];
    }

    if (empty($formattedPhotos) && !empty($item['main_photo'])) {
        $formattedPhotos[] = [
            'id'   => 0,
            'url'  => url('/assets/img/items/' . $item['main_photo']),
            'name' => (string) $item['main_photo'],
            'size' => 'Tersimpan',
        ];
    }

    $errors = $_SESSION['errors-edit-produk'] ?? [];
    $old = $_SESSION['old-edit-produk'] ?? [];
    unset($_SESSION['errors-edit-produk'], $_SESSION['old-edit-produk']);

    if (!empty($old)) {
        $item = array_merge($item, $old);
        $item['id'] = $itemId;
    }
    $item['photos'] = $formattedPhotos;

    $categories = getActiveCategories();
    $orderStats = getStoreOrderStats($storeId);

    Render('penjual/tambah-produk', [
        'title'      => 'Edit Barang - ' . ($store['name'] ?? 'BaThrift'),
        'user'       => $user,
        'store'      => $store,
        'orderStats' => $orderStats,
        'categories' => $categories,
        'errors'     => $errors,
        'item'       => $item,
    ]);
}

function handleDeleteItem(int $itemId, int $storeId): void {
    $item = getItemByIdAndStoreId($itemId, $storeId);
    if ($item === null) {
        $_SESSION['errors-barang-saya'] = 'Barang tidak ditemukan atau bukan milik toko Anda.';
        redirect('/barang-saya');
        exit();
    }

    if (in_array((string) ($item['status'] ?? ''), ['sold', 'reserved'], true) || itemHasOrders($itemId)) {
        $_SESSION['errors-barang-saya'] = 'Barang yang sudah terjual atau memiliki riwayat pesanan tidak dapat dihapus.';
        redirect('/barang-saya');
        exit();
    }

    if (deleteItemByIdAndStoreId($itemId, $storeId)) {
        $_SESSION['flash-barang-saya'] = 'Barang "' . ($item['name'] ?? '') . '" berhasil dihapus dari etalase.';
    } else {
        $_SESSION['errors-barang-saya'] = 'Gagal menghapus barang. Silakan coba lagi.';
    }

    redirect('/barang-saya');
    exit();
}

function updateProduk(): void {
    global $conn;

    if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
        redirect('/barang-saya');
        exit();
    }

    $userId = (int) ($_SESSION['user']['id'] ?? 0);
    $store = getStoreByUserId($userId);

    if ($store === null) {
        redirect('/buka-toko');
        exit();
    }

    $storeId = (int) $store['id'];
    $itemId = (int) ($_POST['item_id'] ?? 0);
    $item = getItemByIdAndStoreId($itemId, $storeId);

    if ($item === null) {
        $_SESSION['errors-barang-saya'] = 'Barang tidak ditemukan atau bukan milik toko Anda.';
        redirect('/barang-saya');
        exit();
    }

    if (($_POST['action_type'] ?? '') === 'delete') {
        handleDeleteItem($itemId, $storeId);
        return;
    }

    if (in_array((string) ($item['status'] ?? ''), ['sold', 'reserved'], true) || itemHasOrders($itemId)) {
        $_SESSION['errors-barang-saya'] = 'Barang yang sudah terjual atau sedang dalam pesanan tidak dapat diubah.';
        redirect('/barang-saya');
        exit();
    }

    $validation = validateSellerItemPayload($_POST);
    $errors = $validation['errors'];
    $data = $validation['data'];

    $existingPhotos = getItemPhotos($itemId);
    $validExistingIds = array_map(static fn(array $p): int => (int) $p['id'], $existingPhotos);
    $postedKeptIds = array_map('intval', (array) ($_POST['kept_photo_ids'] ?? []));
    $keptPhotoIds = array_values(array_intersect($postedKeptIds, $validExistingIds));

    $uploadedFiles = collectUploadedPhotoFiles();
    $totalPhotos = count($keptPhotoIds) + count($uploadedFiles);

    if ($totalPhotos < 1) {
        $errors['photos'] = 'Minimal harus ada 1 foto produk (JPG, PNG, atau WEBP).';
    } elseif ($totalPhotos > 8) {
        $errors['photos'] = 'Maksimal 8 foto produk yang dapat disimpan.';
    }

    $oldInput = [
        'name'           => $data['name'],
        'category_id'    => $data['category_id'],
        'size'           => $data['size'],
        'item_condition' => $data['item_condition'],
        'defect_notes'   => $data['defect_notes'],
        'price'          => $data['raw_price'],
        'is_nego'        => $data['is_nego'],
        'description'    => $data['description'],
    ];

    if (!empty($errors)) {
        $_SESSION['errors-edit-produk'] = $errors;
        $_SESSION['old-edit-produk'] = $oldInput;
        redirect('/barang-saya/edit?id=' . $itemId);
        exit();
    }

    $savedPhotos = [];
    try {
        foreach ($uploadedFiles as $file) {
            $savedPhotos[] = uploadItemPhoto($file);
        }
    } catch (Throwable $e) {
        foreach ($savedPhotos as $saved) {
            deleteItemPhotoFile($saved);
        }
        $_SESSION['errors-edit-produk'] = ['photos' => $e->getMessage()];
        $_SESSION['old-edit-produk'] = $oldInput;
        redirect('/barang-saya/edit?id=' . $itemId);
        exit();
    }

    mysqli_begin_transaction($conn);
    try {
        $mainPhoto = syncItemPhotosOnUpdate($itemId, $keptPhotoIds, $savedPhotos);
        if ($mainPhoto === '') {
            $mainPhoto = (string) ($item['main_photo'] ?? '');
        }

        updateItem($itemId, $storeId, [
            'category_id'    => $data['category_id'],
            'name'           => $data['name'],
            'description'    => $data['description'],
            'price'          => $data['price'],
            'size'           => $data['size'],
            'item_condition' => $data['item_condition'],
            'defect_notes'   => $data['defect_notes'] !== '' ? $data['defect_notes'] : null,
            'main_photo'     => $mainPhoto,
        ]);

        mysqli_commit($conn);
    } catch (Throwable $e) {
        mysqli_rollback($conn);
        foreach ($savedPhotos as $saved) {
            deleteItemPhotoFile($saved);
        }
        $_SESSION['errors-edit-produk'] = ['general' => 'Gagal memperbarui barang. Silakan coba lagi.'];
        $_SESSION['old-edit-produk'] = $oldInput;
        redirect('/barang-saya/edit?id=' . $itemId);
        exit();
    }

    $_SESSION['flash-barang-saya'] = 'Perubahan barang "' . $data['name'] . '" berhasil disimpan!';
    redirect('/barang-saya');
    exit();
}

function deleteProduk(): void {
    if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
        redirect('/barang-saya');
        exit();
    }

    $userId = (int) ($_SESSION['user']['id'] ?? 0);
    $store = getStoreByUserId($userId);

    if ($store === null) {
        redirect('/buka-toko');
        exit();
    }

    $itemId = (int) ($_POST['item_id'] ?? 0);
    handleDeleteItem($itemId, (int) $store['id']);
}

function pesananMasuk(): void {
    $user = $_SESSION['user'] ?? [];
    if (($user['role'] ?? '') === 'admin') {
        redirect('/admin/pesanan');
        exit();
    }

    $userId = (int) ($user['id'] ?? 0);
    $userData = getUserById($userId);
    $store = getStoreByUserId($userId);

    if ($store === null) {
        redirect('/buka-toko');
        exit();
    }

    $storeId = (int) $store['id'];
    $statusFilter = trim((string) ($_GET['status'] ?? 'all'));
    $search = trim((string) ($_GET['q'] ?? ''));

    $orderStats = getStoreOrderStats($storeId);
    $rawOrders = getSellerOrders($storeId, $statusFilter, $search);

    $orders = [];
    foreach ($rawOrders as $row) {
        $badge = mapOrderStatusBadge((string) ($row['status'] ?? 'awaiting_payment'));
        $photoFile = (string) ($row['first_item_photo'] ?? '');
        $photoUrl = $photoFile !== ''
            ? url('/assets/img/items/' . $photoFile)
            : url('/assets/img/items/default.png');

        $status = (string) ($row['status'] ?? 'awaiting_payment');
        $orders[] = [
            'id'               => (int) $row['id'],
            'order_code'       => (string) $row['order_code'],
            'buyer_name'       => (string) ($row['buyer_name'] ?? 'Pembeli'),
            'buyer_username'   => (string) ($row['buyer_username'] ?? ''),
            'recipient_name'   => (string) ($row['recipient_name'] ?? ''),
            'recipient_phone'  => (string) ($row['recipient_phone'] ?? ''),
            'shipping_address' => (string) ($row['shipping_address'] ?? ''),
            'total_price'      => (int) round((float) ($row['total_price'] ?? 0)),
            'status'           => $status,
            'status_label'     => $badge['label'],
            'status_tone'      => $badge['tone'],
            'payment_status'   => (string) ($row['payment_status'] ?? ''),
            'tracking_number'  => (string) ($row['tracking_number'] ?? ''),
            'notes'            => (string) ($row['notes'] ?? ''),
            'created_at_fmt'   => !empty($row['created_at']) ? date('d M Y • H:i', strtotime((string) $row['created_at'])) . ' WIB' : '-',
            'shipped_at_fmt'   => !empty($row['shipped_at']) ? date('d M Y • H:i', strtotime((string) $row['shipped_at'])) . ' WIB' : '',
            'item_count'       => (int) ($row['item_count'] ?? 1),
            'first_item_name'  => (string) ($row['first_item_name'] ?? 'Produk Thrift'),
            'first_item_size'  => strtoupper((string) ($row['first_item_size'] ?? '-')),
            'first_item_photo' => $photoUrl,
            'can_ship'         => $status === 'processing',
            'can_edit_resi'    => $status === 'shipped',
            'can_cancel'       => $status === 'awaiting_payment',
        ];
    }

    $flashSuccess = (string) ($_SESSION['flash-pesanan-masuk'] ?? '');
    $flashError = (string) ($_SESSION['error-pesanan-masuk'] ?? '');
    unset($_SESSION['flash-pesanan-masuk'], $_SESSION['error-pesanan-masuk']);

    Render('penjual/pesanan-masuk', [
        'title'        => 'Pesanan Masuk - ' . ($store['name'] ?? 'Toko') . ' | BaThrift',
        'user'         => $userData,
        'store'        => $store,
        'orderStats'   => $orderStats,
        'orders'       => $orders,
        'statusFilter' => $statusFilter,
        'search'       => $search,
        'flashSuccess' => $flashSuccess,
        'flashError'   => $flashError,
    ]);
}

function kirimPesanan(): void {
    if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
        redirect('/pesanan-masuk');
        exit();
    }

    $userId = (int) ($_SESSION['user']['id'] ?? 0);
    $store = getStoreByUserId($userId);
    if ($store === null) {
        redirect('/buka-toko');
        exit();
    }

    $orderId = (int) ($_POST['order_id'] ?? 0);
    $trackingNumber = trim((string) ($_POST['tracking_number'] ?? ''));

    $res = shipOrderBySeller($orderId, (int) $store['id'], $trackingNumber);
    if ($res['ok']) {
        $_SESSION['flash-pesanan-masuk'] = $res['message'];
    } else {
        $_SESSION['error-pesanan-masuk'] = $res['message'];
    }

    redirect('/pesanan-masuk');
    exit();
}

function batalPesananMasuk(): void {
    if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
        redirect('/pesanan-masuk');
        exit();
    }

    $userId = (int) ($_SESSION['user']['id'] ?? 0);
    $store = getStoreByUserId($userId);
    if ($store === null) {
        redirect('/buka-toko');
        exit();
    }

    $orderId = (int) ($_POST['order_id'] ?? 0);
    $reason = trim((string) ($_POST['reason'] ?? ''));

    $res = cancelOrderBySeller($orderId, (int) $store['id'], $reason);
    if ($res['ok']) {
        $_SESSION['flash-pesanan-masuk'] = $res['message'];
    } else {
        $_SESSION['error-pesanan-masuk'] = $res['message'];
    }

    redirect('/pesanan-masuk');
    exit();
}

function daftarPembeli(): void {
    $user = $_SESSION['user'] ?? [];
    if (($user['role'] ?? '') === 'admin') {
        redirect('/admin/dashboard');
        exit();
    }

    $userId = (int) ($user['id'] ?? 0);
    $userData = getUserById($userId);
    $store = getStoreByUserId($userId);

    if ($store === null) {
        redirect('/buka-toko');
        exit();
    }

    $storeId = (int) $store['id'];
    $search = trim((string) ($_GET['q'] ?? ''));
    $segment = trim((string) ($_GET['segment'] ?? 'all'));
    if (!in_array($segment, ['all', 'repeat', 'active'], true)) {
        $segment = 'all';
    }

    $orderStats = getStoreOrderStats($storeId);
    $buyerStats = getStoreBuyerStats($storeId);
    $rawBuyers = getStoreBuyers($storeId, $search, $segment);

    $buyers = [];
    foreach ($rawBuyers as $row) {
        $totalOrders = (int) ($row['total_orders'] ?? 0);
        $activeOrders = (int) ($row['active_orders'] ?? 0);
        $buyerName = (string) ($row['buyer_name'] ?? 'Pembeli');

        $buyers[] = [
            'buyer_id'         => (int) ($row['buyer_id'] ?? 0),
            'name'             => $buyerName,
            'initials'         => getInitials($buyerName),
            'username'         => (string) ($row['buyer_username'] ?? ''),
            'email'            => (string) ($row['buyer_email'] ?? ''),
            'phone'            => (string) ($row['buyer_phone'] ?? '-'),
            'location'         => (string) ($row['buyer_location'] ?: 'Indonesia'),
            'total_orders'     => $totalOrders,
            'completed_orders' => (int) ($row['completed_orders'] ?? 0),
            'active_orders'    => $activeOrders,
            'total_spent'      => (int) round((float) ($row['total_spent'] ?? 0)),
            'last_order_fmt'   => !empty($row['last_order_at']) ? date('d M Y • H:i', strtotime((string) $row['last_order_at'])) . ' WIB' : '-',
            'last_order_code'  => (string) ($row['last_order_code'] ?? '-'),
            'last_item_name'   => (string) ($row['last_item_name'] ?? '-'),
            'is_repeat'        => $totalOrders >= 2,
            'has_active'       => $activeOrders > 0,
        ];
    }

    Render('penjual/daftar-pembeli', [
        'title'      => 'Daftar Pembeli - ' . ($store['name'] ?? 'Toko') . ' | BaThrift',
        'user'       => $userData,
        'store'      => $store,
        'orderStats' => $orderStats,
        'buyerStats' => $buyerStats,
        'buyers'     => $buyers,
        'search'     => $search,
        'segment'    => $segment,
    ]);
}