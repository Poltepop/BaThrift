<?php

require_once __DIR__ . '/../Model/Item.php';

function buildStoreInitials(string $name): string {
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

function mapCatalogCondition(string $dbCondition, bool $isSold): array {
    if ($isSold) {
        return ['code' => 'sold', 'label' => 'TERJUAL'];
    }
    return match ($dbCondition) {
        'like_new'    => ['code' => 'mint', 'label' => 'Seperti Baru'],
        'good'        => ['code' => 'good', 'label' => 'Baik'],
        'has_defects' => ['code' => 'minus', 'label' => 'Ada Minus'],
        default       => ['code' => 'good', 'label' => 'Baik'],
    };
}

function formatItemSizeLabel(string $size): string {
    return match ($size) {
        'all_size' => 'ALL SIZE',
        'other'    => 'LAINNYA',
        default    => 'SIZE ' . strtoupper($size),
    };
}

function index(): void {
    $userId = (int) ($_SESSION['user']['id'] ?? 0);

    $keyword = trim((string) ($_GET['keyword'] ?? ''));
    $categoryId = (int) ($_GET['category'] ?? 0);
    $size = trim((string) ($_GET['size'] ?? ''));
    $condParam = trim((string) ($_GET['cond'] ?? ''));
    $sort = trim((string) ($_GET['sort'] ?? 'newest'));
    $page = max(1, (int) ($_GET['page'] ?? 1));
    $perPage = 12;

    $allowedSizes = ['XS', 'S', 'M', 'L', 'XL', 'XXL', 'all_size', 'other'];
    if (!in_array($size, $allowedSizes, true)) {
        $size = '';
    }

    $condMap = [
        'mint'        => 'like_new',
        'like_new'    => 'like_new',
        'good'        => 'good',
        'minus'       => 'has_defects',
        'has_defects' => 'has_defects',
    ];
    $dbCond = $condMap[$condParam] ?? '';

    $filters = [
        'keyword'     => $keyword,
        'category_id' => $categoryId,
        'size'        => $size,
        'condition'   => $dbCond,
        'sort'        => $sort,
    ];

    $offset = ($page - 1) * $perPage;
    $catalogResult = getCatalogItems($filters, $perPage, $offset);
    $totalItems = $catalogResult['total'];
    $totalPages = max(1, (int) ceil($totalItems / $perPage));
    if ($page > $totalPages && $totalItems > 0) {
        $page = $totalPages;
        $offset = ($page - 1) * $perPage;
        $catalogResult = getCatalogItems($filters, $perPage, $offset);
    }

    $products = [];
    foreach ($catalogResult['items'] as $row) {
        $isSold = ($row['status'] ?? '') === 'sold';
        $condInfo = mapCatalogCondition((string) ($row['item_condition'] ?? 'good'), $isSold);
        $price = (int) round((float) ($row['price'] ?? 0));
        $storeName = (string) ($row['store_name'] ?? 'Toko BaThrift');
        $mainPhoto = (string) ($row['main_photo'] ?? '');
        $imageUrl = $mainPhoto !== ''
            ? url('/assets/img/items/' . $mainPhoto)
            : url('/assets/img/items/default.png');

        $specs = [];
        if (!empty($row['category_name'])) {
            $specs[] = (string) $row['category_name'];
        }
        $specs[] = '1-of-1 Piece';

        $products[] = [
            'id'              => (int) $row['id'],
            'title'           => (string) $row['name'],
            'brand'           => strtoupper((string) ($row['category_name'] ?? 'THRIFT ARCHIVE')),
            'image'           => $imageUrl,
            'alt'             => (string) $row['name'],
            'condition'       => $condInfo['code'],
            'condition_label' => $condInfo['label'],
            'size'            => formatItemSizeLabel((string) ($row['size'] ?? '')),
            'price'           => $price,
            'price_formatted' => 'Rp ' . number_format($price, 0, ',', '.'),
            'specs'           => $specs,
            'seller'          => [
                'name'     => $storeName,
                'initials' => buildStoreInitials($storeName),
                'city'     => (string) ($row['seller_city'] ?: 'Indonesia'),
                'verified' => ($row['store_status'] ?? '') === 'active',
            ],
            'is_sold'         => $isSold,
        ];
    }

    $categories = getActiveCategories();
    $cartCount = getUserCartCount($userId);

    Render('pembeli/katalog-belanja', [
        'title'      => 'Katalog Belanja - BaThrift',
        'products'   => $products,
        'categories' => $categories,
        'cart_count' => $cartCount,
        'filters'    => [
            'keyword'  => $keyword,
            'category' => $categoryId,
            'size'     => $size,
            'cond'     => $condParam,
            'sort'     => $sort,
        ],
        'pagination' => [
            'page'        => $page,
            'per_page'    => $perPage,
            'total'       => $totalItems,
            'total_pages' => $totalPages,
        ],
    ]);
}

function detail(string $id): void {
    $itemId = (int) $id;
    if ($itemId <= 0) {
        redirect('/');
        exit();
    }

    $row = getPublicItemDetail($itemId);
    if ($row === null) {
        http_response_code(404);
        echo '404 - Barang tidak ditemukan';
        return;
    }

    $userId = (int) ($_SESSION['user']['id'] ?? 0);
    $isOwner = ($userId > 0 && (int) ($row['seller_user_id'] ?? 0) === $userId);
    $status = (string) ($row['status'] ?? 'available');
    $isSold = in_array($status, ['sold', 'reserved'], true);

    $rawPhotos = getItemPhotos($itemId);
    $images = [];
    foreach ($rawPhotos as $idx => $photo) {
        $file = (string) ($photo['photo_file'] ?? '');
        if ($file === '') {
            continue;
        }
        $images[] = [
            'title'    => $idx === 0 ? 'Foto Utama' : ($idx === 1 ? 'Tag & Detail' : 'Detail Item ' . ($idx + 1)),
            'tag'      => $idx === 0 ? 'UTAMA' : ($idx === 1 ? 'TAG' : 'DETAIL'),
            'is_minus' => ($row['item_condition'] ?? '') === 'has_defects' && $idx === count($rawPhotos) - 1 && $idx > 0,
            'url'      => url('/assets/img/items/' . $file),
        ];
    }

    if (empty($images)) {
        $mainPhoto = (string) ($row['main_photo'] ?? '');
        $images[] = [
            'title'    => (string) $row['name'],
            'tag'      => 'UTAMA',
            'is_minus' => false,
            'url'      => $mainPhoto !== '' ? url('/assets/img/items/' . $mainPhoto) : url('/assets/img/items/default.png'),
        ];
    }

    $condInfo = mapCatalogCondition((string) ($row['item_condition'] ?? 'good'), $isSold);
    $price = (int) round((float) ($row['price'] ?? 0));
    $storeName = (string) ($row['store_name'] ?? 'Toko BaThrift');
    $categoryName = (string) ($row['category_name'] ?? 'Thrift Archive');
    $skuCode = 'BTH-' . str_pad((string) $itemId, 4, '0', STR_PAD_LEFT);

    $product = [
        'id'              => $itemId,
        'title'           => (string) $row['name'],
        'brand'           => strtoupper($categoryName),
        'category'        => $categoryName,
        'category_id'     => (int) ($row['category_id'] ?? 0),
        'category_tag'    => strtoupper($categoryName) . ' / 1-OF-1 CURATED',
        'price'           => $price,
        'price_formatted' => 'Rp ' . number_format($price, 0, ',', '.'),
        'size'            => formatItemSizeLabel((string) ($row['size'] ?? '')),
        'condition'       => $condInfo['code'],
        'condition_label' => strtoupper($condInfo['label']),
        'code'            => $skuCode,
        'description'     => (string) ($row['description'] ?? ''),
        'defect_notes'    => trim((string) ($row['defect_notes'] ?? '')),
        'status'          => $status,
        'images'          => $images,
    ];

    $seller = [
        'id'                      => (int) ($row['store_id'] ?? 0),
        'slug'                    => (string) ($row['store_slug'] ?? ''),
        'name'                    => $storeName,
        'initials'                => buildStoreInitials($storeName),
        'badge'                   => ($row['store_status'] ?? '') === 'active' ? 'VERIFIED STORE' : 'STORE',
        'successful_transactions' => (int) ($row['successful_transactions'] ?? 0),
        'city'                    => (string) ($row['seller_city'] ?: 'Indonesia'),
    ];

    Render('pembeli/detail-barang', [
        'title'      => $product['title'] . ' - BaThrift',
        'product'    => $product,
        'seller'     => $seller,
        'isSold'     => $isSold,
        'isOwner'    => $isOwner,
        'cart_count' => getUserCartCount($userId),
    ]);
}

function laporanBarang(): void {
    $user = $_SESSION['user'] ?? [];
    if (($user['role'] ?? '') === 'admin') {
        redirect('/admin/dashboard');
        exit();
    }

    $userId = (int) ($user['id'] ?? 0);
    $itemId = (int) ($_GET['item_id'] ?? 0);
    if ($itemId <= 0) {
        redirect('/katalog');
        exit();
    }

    $row = getPublicItemDetail($itemId);
    if (!$row) {
        http_response_code(404);
        echo '404 - Barang tidak ditemukan atau sudah diturunkan';
        exit();
    }

    $mainPhoto = (string) ($row['main_photo'] ?? '');
    $photoUrl = $mainPhoto !== ''
        ? url('/assets/img/items/' . $mainPhoto)
        : url('/assets/img/items/default.png');
    $price = (int) round((float) ($row['price'] ?? 0));

    $product = [
        'id'              => (int) $row['id'],
        'title'           => (string) ($row['name'] ?? 'Barang Thrift'),
        'category_name'   => (string) ($row['category_name'] ?? 'Lainnya'),
        'size'            => formatItemSizeLabel((string) ($row['size'] ?? '')),
        'price_formatted' => 'Rp ' . number_format($price, 0, ',', '.'),
        'photo_url'       => $photoUrl,
        'store_name'      => (string) ($row['store_name'] ?? 'Toko BaThrift'),
        'is_owner'        => (int) ($row['seller_user_id'] ?? 0) === $userId,
    ];

    $flashSuccess = (string) ($_SESSION['flash-laporan-barang'] ?? '');
    $flashError = (string) ($_SESSION['error-laporan-barang'] ?? '');
    $oldCategory = (string) ($_SESSION['old-laporan-category'] ?? '');
    $oldReason = (string) ($_SESSION['old-laporan-reason'] ?? '');
    unset(
        $_SESSION['flash-laporan-barang'],
        $_SESSION['error-laporan-barang'],
        $_SESSION['old-laporan-category'],
        $_SESSION['old-laporan-reason']
    );

    Render('pembeli/laporan-barang', [
        'title'        => 'Laporkan Barang - ' . $product['title'] . ' | BaThrift',
        'product'      => $product,
        'cart_count'   => getUserCartCount($userId),
        'flashSuccess' => $flashSuccess,
        'flashError'   => $flashError,
        'oldCategory'  => $oldCategory,
        'oldReason'    => $oldReason,
    ]);
}

function storeLaporanBarang(): void {
    if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
        redirect('/katalog');
        exit();
    }

    $user = $_SESSION['user'] ?? [];
    if (($user['role'] ?? '') === 'admin') {
        http_response_code(403);
        exit('Akses ditolak.');
    }

    $userId = (int) ($user['id'] ?? 0);
    $itemId = (int) ($_POST['item_id'] ?? 0);
    $category = trim((string) ($_POST['report_category'] ?? ''));
    $detail = trim((string) ($_POST['reason'] ?? ''));

    if ($itemId <= 0) {
        redirect('/katalog');
        exit();
    }

    $allowedCategories = [
        'Barang Palsu / KW',
        'Foto & Deskripsi Tidak Sesuai',
        'Barang Terlarang / Ilegal',
        'Indikasi Penipuan',
        'Lainnya',
    ];
    if (!in_array($category, $allowedCategories, true)) {
        $_SESSION['error-laporan-barang'] = 'Pilih kategori pelanggaran yang valid.';
        $_SESSION['old-laporan-category'] = $category;
        $_SESSION['old-laporan-reason'] = $detail;
        redirect('/laporan-barang?item_id=' . $itemId);
        exit();
    }

    $fullReason = '[' . $category . '] ' . $detail;
    if (mb_strlen($detail, 'UTF-8') < 10) {
        $_SESSION['error-laporan-barang'] = 'Detail alasan laporan wajib diisi minimal 10 karakter.';
        $_SESSION['old-laporan-category'] = $category;
        $_SESSION['old-laporan-reason'] = $detail;
        redirect('/laporan-barang?item_id=' . $itemId);
        exit();
    }

    $res = createItemReport($itemId, $userId, $fullReason);
    if ($res['ok']) {
        $_SESSION['flash-laporan-barang'] = $res['message'];
    } else {
        $_SESSION['error-laporan-barang'] = $res['message'];
        $_SESSION['old-laporan-category'] = $category;
        $_SESSION['old-laporan-reason'] = $detail;
    }

    redirect('/laporan-barang?item_id=' . $itemId);
    exit();
}
