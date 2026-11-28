<?php

require_once __DIR__ . '/../Core/View.php';
require_once __DIR__ . '/../Core/Validator.php';
require_once __DIR__ . '/../Model/Category.php';

/**
 * Buat slug URL tampilan dari nama kategori.
 */
function buildCategorySlug(string $name): string {
    $slug = strtolower(trim($name));
    $slug = preg_replace('/[^a-z0-9\s-]/', '', $slug) ?? '';
    $slug = preg_replace('/[\s_-]+/', '-', $slug) ?? '';
    $slug = trim($slug, '-');

    return '/' . ($slug !== '' ? $slug : 'kategori');
}

/**
 * Pilih ikon Material Symbols berdasarkan kata kunci nama kategori.
 */
function resolveCategoryIcon(string $name, int $index = 0): string {
    $lower = strtolower($name);
    $keywordMap = [
        'jaket'      => 'checkroom',
        'varsity'    => 'sports_score',
        'kulit'      => 'sports_score',
        'kaos'       => 'album',
        'tee'        => 'album',
        'band'       => 'album',
        'workwear'   => 'construction',
        'canvas'     => 'construction',
        'denim'      => 'dry_cleaning',
        'jeans'      => 'dry_cleaning',
        'selvedge'   => 'dry_cleaning',
        'sport'      => 'directions_run',
        'track'      => 'directions_run',
        'knit'       => 'styler',
        'cardigan'   => 'styler',
        'sweater'    => 'styler',
        'streetwear' => 'skateboarding',
        'sepatu'     => 'steps',
        'boots'      => 'steps',
        'aksesoris'  => 'watch',
        'topi'       => 'watch',
        'tas'        => 'shopping_bag',
        'military'   => 'military_tech',
        'cargo'      => 'military_tech',
        'kemeja'     => 'dry_cleaning',
        'celana'     => 'straighten',
    ];

    foreach ($keywordMap as $keyword => $icon) {
        if (str_contains($lower, $keyword)) {
            return $icon;
        }
    }

    $fallbacks = ['category', 'checkroom', 'styler', 'sell', 'inventory_2'];
    return $fallbacks[$index % count($fallbacks)];
}

/**
 * Petakan data kategori dari database untuk kebutuhan tampilan.
 */
function mapCategoriesForView(array $rows): array {
    $accentCycle = ['yellow', 'pink', 'yellow', 'blue', 'yellow', 'pink'];
    $mapped = [];

    foreach ($rows as $idx => $row) {
        $name = (string) ($row['name'] ?? '');
        $itemCount = (int) ($row['item_count'] ?? 0);
        $isActive = !empty($row['is_active']);

        $mapped[] = [
            'id'          => (int) ($row['id'] ?? 0),
            'name'        => $name,
            'slug'        => buildCategorySlug($name),
            'description' => (string) ($row['description'] ?? ''),
            'is_active'   => $isActive,
            'status_key'  => $isActive ? 'active' : 'inactive',
            'item_count'  => $itemCount,
            'icon'        => resolveCategoryIcon($name, $idx),
            'accent'      => $accentCycle[$idx % count($accentCycle)],
            'can_delete'  => ($itemCount === 0),
            'created_at'  => (string) ($row['created_at'] ?? ''),
        ];
    }

    return $mapped;
}

/**
 * Tampilkan halaman Kelola Kategori Admin.
 */
function index(): void {
    $rawCategories = getAllCategoriesWithItemCount();
    $categories = mapCategoriesForView($rawCategories);

    $totalKategori = count($categories);
    $totalBarang = 0;
    $aktifCount = 0;
    $nonaktifCount = 0;
    $kosongNonaktifCount = 0;

    foreach ($categories as $cat) {
        $totalBarang += $cat['item_count'];
        if ($cat['is_active']) {
            $aktifCount++;
        } else {
            $nonaktifCount++;
            if ($cat['item_count'] === 0) {
                $kosongNonaktifCount++;
            }
        }
    }

    $errors = $_SESSION['category_errors'] ?? [];
    $old = $_SESSION['category_old'] ?? [];
    $success = $_SESSION['category_success'] ?? '';
    $modalMode = $_SESSION['category_modal_mode'] ?? '';
    unset(
        $_SESSION['category_errors'],
        $_SESSION['category_old'],
        $_SESSION['category_success'],
        $_SESSION['category_modal_mode']
    );

    $sessionUser = $_SESSION['user'] ?? [];
    $adminUser = [
        'username'   => strtoupper((string) ($sessionUser['username'] ?? $sessionUser['name'] ?? 'ADMIN')),
        'role_label' => 'ADMIN KONTROL',
    ];

    Render('admin/kelola-kategori', [
        'title'               => 'Kelola Kategori - Admin BaThrift',
        'admin_user'          => $adminUser,
        'categories'          => $categories,
        'stats'               => [
            'total_kategori'        => $totalKategori,
            'total_barang'          => $totalBarang,
            'aktif_count'           => $aktifCount,
            'nonaktif_count'        => $nonaktifCount,
            'kosong_nonaktif_count' => $kosongNonaktifCount,
        ],
        'errors'              => $errors,
        'old'                 => $old,
        'success'             => $success,
        'modal_mode'          => $modalMode,
    ]);
}

/**
 * Simpan kategori baru (POST).
 */
function store(): void {
    if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
        redirect('/admin/kategori');
        return;
    }

    $name = trim((string) ($_POST['cat_name'] ?? ''));
    $description = trim((string) ($_POST['cat_desc'] ?? ''));
    $statusInput = (string) ($_POST['cat_status'] ?? 'active');
    $isActive = ($statusInput === 'inactive') ? 0 : 1;

    $errors = array_filter([
        'cat_name' => validate($name, required('Nama kategori wajib diisi'), min_length(2), max_length(100)),
        'cat_desc' => $description !== '' ? validate($description, max_length(500)) : null,
    ]);

    if (empty($errors['cat_name']) && !isCategoryNameUnique($name)) {
        $errors['cat_name'] = 'Nama kategori sudah terdaftar. Gunakan nama lain.';
    }

    if (!empty($errors)) {
        $_SESSION['category_errors'] = $errors;
        $_SESSION['category_old'] = [
            'cat_id'     => '',
            'cat_name'   => $name,
            'cat_desc'   => $description,
            'cat_status' => $isActive ? 'active' : 'inactive',
        ];
        $_SESSION['category_modal_mode'] = 'add';
        redirect('/admin/kategori');
        return;
    }

    $newId = createCategory($name, $description, $isActive);
    $adminId = (int) ($_SESSION['user']['id'] ?? 0);
    logCategoryActivity(
        $adminId,
        'create_category',
        $newId,
        'Menambahkan kategori baru: "' . $name . '" (' . ($isActive ? 'Aktif' : 'Nonaktif') . ').'
    );

    $_SESSION['category_success'] = 'Kategori "' . $name . '" berhasil ditambahkan.';
    redirect('/admin/kategori');
}

/**
 * Perbarui kategori yang sudah ada (POST).
 */
function update(): void {
    if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
        redirect('/admin/kategori');
        return;
    }

    $id = (int) ($_POST['cat_id'] ?? 0);
    $name = trim((string) ($_POST['cat_name'] ?? ''));
    $description = trim((string) ($_POST['cat_desc'] ?? ''));
    $statusInput = (string) ($_POST['cat_status'] ?? 'active');
    $isActive = ($statusInput === 'inactive') ? 0 : 1;

    $existing = $id > 0 ? getCategoryById($id) : null;
    if ($existing === null) {
        $_SESSION['category_errors'] = ['general' => 'Kategori yang dipilih tidak ditemukan.'];
        redirect('/admin/kategori');
        return;
    }

    $errors = array_filter([
        'cat_name' => validate($name, required('Nama kategori wajib diisi'), min_length(2), max_length(100)),
        'cat_desc' => $description !== '' ? validate($description, max_length(500)) : null,
    ]);

    if (empty($errors['cat_name']) && !isCategoryNameUnique($name, $id)) {
        $errors['cat_name'] = 'Nama kategori sudah digunakan oleh kategori lain.';
    }

    if (!empty($errors)) {
        $_SESSION['category_errors'] = $errors;
        $_SESSION['category_old'] = [
            'cat_id'     => (string) $id,
            'cat_name'   => $name,
            'cat_desc'   => $description,
            'cat_status' => $isActive ? 'active' : 'inactive',
        ];
        $_SESSION['category_modal_mode'] = 'edit';
        redirect('/admin/kategori');
        return;
    }

    updateCategory($id, $name, $description, $isActive);
    $adminId = (int) ($_SESSION['user']['id'] ?? 0);
    logCategoryActivity(
        $adminId,
        'update_category',
        $id,
        'Memperbarui kategori "' . $existing['name'] . '" menjadi "' . $name . '" (' . ($isActive ? 'Aktif' : 'Nonaktif') . ').'
    );

    $_SESSION['category_success'] = 'Kategori "' . $name . '" berhasil diperbarui.';
    redirect('/admin/kategori');
}

/**
 * Ubah status aktif/nonaktif kategori (POST).
 */
function toggleStatus(): void {
    if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
        redirect('/admin/kategori');
        return;
    }

    $id = (int) ($_POST['cat_id'] ?? 0);
    $existing = $id > 0 ? getCategoryById($id) : null;

    if ($existing === null) {
        $_SESSION['category_errors'] = ['general' => 'Kategori tidak ditemukan.'];
        redirect('/admin/kategori');
        return;
    }

    $newActive = empty($existing['is_active']) ? 1 : 0;
    updateCategoryStatus($id, $newActive);

    $adminId = (int) ($_SESSION['user']['id'] ?? 0);
    $action = $newActive === 1 ? 'activate_category' : 'deactivate_category';
    $statusLabel = $newActive === 1 ? 'diaktifkan' : 'dinonaktifkan';

    logCategoryActivity(
        $adminId,
        $action,
        $id,
        'Kategori "' . $existing['name'] . '" ' . $statusLabel . ' oleh admin.'
    );

    $_SESSION['category_success'] = 'Kategori "' . $existing['name'] . '" berhasil ' . $statusLabel . '.';
    redirect('/admin/kategori');
}

/**
 * Hapus kategori permanen jika tidak memiliki barang (POST).
 */
function delete(): void {
    if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
        redirect('/admin/kategori');
        return;
    }

    $id = (int) ($_POST['cat_id'] ?? 0);
    $reason = trim((string) ($_POST['delete_reason'] ?? ''));

    $existing = $id > 0 ? getCategoryById($id) : null;
    if ($existing === null) {
        $_SESSION['category_errors'] = ['general' => 'Kategori tidak ditemukan.'];
        redirect('/admin/kategori');
        return;
    }

    if ((int) ($existing['item_count'] ?? 0) > 0) {
        $_SESSION['category_errors'] = [
            'general' => 'Kategori "' . $existing['name'] . '" masih memiliki ' . (int) $existing['item_count'] . ' barang dan tidak dapat dihapus, hanya bisa dinonaktifkan.',
        ];
        redirect('/admin/kategori');
        return;
    }

    $reasonError = validate($reason, required('Alasan penghapusan wajib diisi untuk log audit'), min_length(5), max_length(500));
    if ($reasonError !== null) {
        $_SESSION['category_errors'] = ['delete_reason' => $reasonError];
        $_SESSION['category_old'] = [
            'delete_cat_id'     => (string) $id,
            'delete_cat_name'   => (string) $existing['name'],
            'delete_reason'     => $reason,
        ];
        $_SESSION['category_modal_mode'] = 'delete';
        redirect('/admin/kategori');
        return;
    }

    $deleted = deleteCategoryById($id);
    if (!$deleted) {
        $_SESSION['category_errors'] = ['general' => 'Gagal menghapus kategori karena masih terhubung dengan data lain.'];
        redirect('/admin/kategori');
        return;
    }

    $adminId = (int) ($_SESSION['user']['id'] ?? 0);
    logCategoryActivity(
        $adminId,
        'delete_category',
        $id,
        'Menghapus permanen kategori "' . $existing['name'] . '". Alasan: ' . $reason
    );

    $_SESSION['category_success'] = 'Kategori "' . $existing['name'] . '" berhasil dihapus permanen.';
    redirect('/admin/kategori');
}
