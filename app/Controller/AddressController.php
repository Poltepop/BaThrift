<?php

require_once __DIR__ . "/../Model/User.php";
require_once __DIR__ . "/../Model/Store.php";
require_once __DIR__ . "/../Model/Address.php";
require_once __DIR__ . "/../Model/BalanceTransaction.php";
require_once __DIR__ . "/../Model/Cart.php";
require_once __DIR__ . "/../Model/Order.php";
require_once __DIR__ . "/../utils/getInitials.php";
require_once __DIR__ . "/../utils/formatRupiah.php";
require_once __DIR__ . "/../utils/splitCityProvince.php";

function mapAddressesForView(array $rows): array {
    $mapped = [];

    foreach ($rows as $row) {
        $isUtama = !empty($row['is_primary']);
        $labelText = trim((string) ($row['label'] ?? ''));
        $displayLabel = $labelText !== '' ? $labelText : 'Alamat Pengiriman';
        $city = trim((string) ($row['city'] ?? ''));
        $province = trim((string) ($row['province'] ?? ''));
        $kotaKec = $city . ($province !== '' ? ', ' . $province : '');
        $phone = trim((string) ($row['recipient_phone'] ?? ''));
        $postalCode = trim((string) ($row['postal_code'] ?? ''));

        $badges = [];
        if ($isUtama) {
            $badges[] = ['text' => 'ALAMAT UTAMA', 'icon' => 'stars', 'variant' => 'primary'];
        }
        $badges[] = ['text' => strtoupper($displayLabel), 'icon' => '', 'variant' => 'neutral'];

        $mapped[] = [
            'id'            => (int) ($row['id'] ?? 0),
            'is_utama'      => $isUtama,
            'badges'        => $badges,
            'label'         => $displayLabel,
            'penerima'      => (string) ($row['recipient_name'] ?? ''),
            'telepon'       => $phone,
            'wa_aktif'      => $phone !== '',
            'alamat'        => (string) ($row['full_address'] ?? ''),
            'patokan_label' => '',
            'patokan'       => '',
            'patokan_icon'  => 'signpost',
            'patokan_tone'  => 'primary',
            'kota'          => strtoupper($city !== '' ? $city : '-'),
            'kota_kec'      => $kotaKec,
            'kode_pos'      => $postalCode !== '' ? $postalCode : '-',
            'meta_label'    => 'PROVINSI:',
            'meta_value'    => strtoupper($province !== '' ? $province : '-'),
            'meta_tone'     => 'tertiary',
            'geo_coords'    => '',
            'catatan_bawah' => '',
        ];
    }

    return $mapped;
}

function normalizePhoneNumber(string $rawPhone): string {
    $digits = preg_replace('/[^0-9]/', '', $rawPhone) ?? '';
    if ($digits === '') {
        return '';
    }
    if (str_starts_with($digits, '62')) {
        $digits = '0' . substr($digits, 2);
    } elseif (!str_starts_with($digits, '0')) {
        $digits = '0' . $digits;
    }
    return $digits;
}

function index(): void {
    $userId = (int) ($_SESSION['user']['id'] ?? 0);
    $user = getUserById($userId);
    $store = getStoreByUserId($userId);
    $balance = $store ? getUserBalance((int) $store['id']) : ['saldo' => 0];
    $addresses = mapAddressesForView(getAddressUser($userId));
    $cartItems = getCartItemsByUserId($userId);
    $orderCounts = getBuyerOrderStatusCounts($userId);
    $activeOrderCount = (int) (($orderCounts['awaiting_payment'] ?? 0) + ($orderCounts['processing'] ?? 0) + ($orderCounts['shipped'] ?? 0));

    $errors = $_SESSION['errors-alamat'] ?? [];
    $old = $_SESSION['old-alamat'] ?? [];
    $success = $_SESSION['success-alamat'] ?? '';
    unset($_SESSION['errors-alamat'], $_SESSION['old-alamat'], $_SESSION['success-alamat']);

    Render('pembeli/daftar-alamat', [
        'title'       => 'Daftar Alamat Pengiriman - BaThrift',
        'user'        => $user,
        'store'       => $store,
        'saldo'       => $balance['saldo'] ?? 0,
        'addresses'   => $addresses,
        'cart_count'  => count($cartItems),
        'order_count' => $activeOrderCount,
        'errors'      => $errors,
        'old'         => $old,
        'success'     => $success,
    ]);
}

function addAddress(): void {
    global $conn;

    if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
        redirect('/daftar-alamat');
        exit();
    }

    $userId = (int) ($_SESSION['user']['id'] ?? 0);
    $addressId = (int) ($_POST['address_id'] ?? 0);
    $labelAlamat = trim($_POST['label_alamat'] ?? '');
    $namaPenerima = trim($_POST['nama_penerima'] ?? '');
    $noWa = trim($_POST['no_wa'] ?? '');
    $kotaKecamatan = trim($_POST['kota_kecamatan'] ?? '');
    $kodePos = trim($_POST['kode_pos'] ?? '');
    $alamatLengkap = trim($_POST['alamat_lengkap'] ?? '');
    $isUtamaChecked = ($_POST['is_utama'] ?? '') === '1';

    $existingTarget = null;
    if ($addressId > 0) {
        $existingTarget = getAddressByIdAndUser($addressId, $userId);
        if ($existingTarget === null) {
            redirect('/daftar-alamat');
            exit();
        }
    }

    $location = splitCityProvince($kotaKecamatan);

    $errors = array_filter([
        'label_alamat'   => validate($labelAlamat, required(), max_length(50)),
        'nama_penerima'  => validate($namaPenerima, required(), max_length(100)),
        'no_wa'          => validate($noWa, required(), max_length(20), phone_format()),
        'kota_kecamatan' => ($kotaKecamatan === '' || $location['city'] === '' || $location['province'] === '')
            ? 'Pilih kota dan provinsi yang valid'
            : null,
        'kode_pos'       => validate($kodePos, required(), max_length(10)),
        'alamat_lengkap' => validate($alamatLengkap, required()),
    ]);

    if (!empty($errors)) {
        $_SESSION['errors-alamat'] = $errors;
        $_SESSION['old-alamat'] = [
            'address_id'     => $addressId > 0 ? (string) $addressId : '',
            'label_alamat'   => $labelAlamat,
            'nama_penerima'  => $namaPenerima,
            'no_wa'          => $noWa,
            'kota_kecamatan' => $kotaKecamatan,
            'kode_pos'       => $kodePos,
            'alamat_lengkap' => $alamatLengkap,
            'is_utama'       => $isUtamaChecked ? '1' : '0',
        ];
        redirect('/daftar-alamat');
        exit();
    }

    $normalizedPhone = normalizePhoneNumber($noWa);
    $existingAddresses = getAddressUser($userId);

    if ($addressId > 0) {
        $wasPrimary = !empty($existingTarget['is_primary']);
        $isPrimary = ($isUtamaChecked || $wasPrimary) ? 1 : 0;
    } else {
        $isPrimary = ($isUtamaChecked || empty($existingAddresses)) ? 1 : 0;
    }

    mysqli_begin_transaction($conn);
    try {
        if ($isPrimary === 1) {
            clearPrimaryAddress($userId);
        }

        $payload = [
            'user_id'         => $userId,
            'label'           => $labelAlamat,
            'recipient_name'  => $namaPenerima,
            'recipient_phone' => $normalizedPhone,
            'full_address'    => $alamatLengkap,
            'city'            => $location['city'],
            'province'        => $location['province'],
            'postal_code'     => $kodePos,
            'is_primary'      => $isPrimary,
        ];

        if ($addressId > 0) {
            updateAddress($addressId, $userId, $payload);
        } else {
            createAddress($payload);
        }

        mysqli_commit($conn);
    } catch (Throwable $e) {
        mysqli_rollback($conn);
        $_SESSION['errors-alamat'] = [
            'label_alamat' => 'Terjadi kesalahan saat menyimpan alamat. Silakan coba lagi.',
        ];
        $_SESSION['old-alamat'] = [
            'address_id'     => $addressId > 0 ? (string) $addressId : '',
            'label_alamat'   => $labelAlamat,
            'nama_penerima'  => $namaPenerima,
            'no_wa'          => $noWa,
            'kota_kecamatan' => $kotaKecamatan,
            'kode_pos'       => $kodePos,
            'alamat_lengkap' => $alamatLengkap,
            'is_utama'       => $isUtamaChecked ? '1' : '0',
        ];
        redirect('/daftar-alamat');
        exit();
    }

    $_SESSION['success-alamat'] = $addressId > 0
        ? 'ALAMAT PENGIRIMAN BERHASIL DIPERBARUI!'
        : 'ALAMAT PENGIRIMAN BERHASIL DISIMPAN!';
    redirect('/daftar-alamat');
    exit();
}

function deleteAddress(): void {
    if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
        redirect('/daftar-alamat');
        exit();
    }

    $userId = (int) ($_SESSION['user']['id'] ?? 0);
    $addressId = (int) ($_POST['address_id'] ?? 0);
    $existing = $addressId > 0 ? getAddressByIdAndUser($addressId, $userId) : null;

    if ($existing === null) {
        redirect('/daftar-alamat');
        exit();
    }

    if (!empty($existing['is_primary'])) {
        $_SESSION['success-alamat'] = 'ALAMAT UTAMA TIDAK DAPAT DIHAPUS.';
        redirect('/daftar-alamat');
        exit();
    }

    deleteAddressById($addressId, $userId);
    $_SESSION['success-alamat'] = 'ALAMAT BERHASIL DIHAPUS.';
    redirect('/daftar-alamat');
    exit();
}

function setPrimaryAddress(): void {
    global $conn;

    if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
        redirect('/daftar-alamat');
        exit();
    }

    $userId = (int) ($_SESSION['user']['id'] ?? 0);
    $addressId = (int) ($_POST['address_id'] ?? 0);
    $existing = $addressId > 0 ? getAddressByIdAndUser($addressId, $userId) : null;

    if ($existing === null) {
        redirect('/daftar-alamat');
        exit();
    }

    mysqli_begin_transaction($conn);
    try {
        clearPrimaryAddress($userId);
        setPrimaryAddressById($addressId, $userId);
        mysqli_commit($conn);
    } catch (Throwable $e) {
        mysqli_rollback($conn);
        $_SESSION['success-alamat'] = 'GAGAL MENGUBAH ALAMAT UTAMA.';
        redirect('/daftar-alamat');
        exit();
    }

    $_SESSION['success-alamat'] = 'ALAMAT BERHASIL DIJADIKAN ALAMAT UTAMA!';
    redirect('/daftar-alamat');
    exit();
}
