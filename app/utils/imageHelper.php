<?php

define('ALLOWED', [
    'image/jpeg' => 'jpg',
    'image/png'  => 'png',
]);

define('UPLOAD_DIR', __DIR__ . "/../../assets/img/profile/");
define('ITEM_UPLOAD_DIR', __DIR__ . "/../../assets/img/items/");
define('ALLOWED_ITEM_TYPES', [
    'image/jpeg' => 'jpg',
    'image/png'  => 'png',
    'image/webp' => 'webp',
]);

function uploadImage(array $file = []): string{
    if ($file['error'] !== UPLOAD_ERR_OK) {
        throw new RuntimeException('Terjadi error saat upload file.');
    }

    if (!isset(ALLOWED[$file['type']])) {
        throw new InvalidArgumentException('Tipe file tidak di izinkan.');
    }

    $filename = bin2hex(random_bytes(16)) . '.' . ALLOWED[$file['type']];
    move_uploaded_file($file['tmp_name'], UPLOAD_DIR . $filename);
    return $filename;
}

function deleteImage(string $filename): void{
    if($filename === ''){
        throw new RuntimeException('Terjdai error saat menghapus file.');
    }

    $path = UPLOAD_DIR . basename($filename);

    if(is_file($path)){
        unlink($path);
    }
}

function uploadItemPhoto(array $file): string {
    if (($file['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_OK) {
        throw new RuntimeException('Gagal mengunggah salah satu foto produk.');
    }

    if (($file['size'] ?? 0) > 5 * 1024 * 1024) {
        throw new InvalidArgumentException('Ukuran foto maksimal 5MB per gambar.');
    }

    $mime = $file['type'] ?? '';
    if (function_exists('finfo_open') && !empty($file['tmp_name']) && is_file($file['tmp_name'])) {
        $finfo = finfo_open(FILEINFO_MIME_TYPE);
        if ($finfo !== false) {
            $detected = finfo_file($finfo, $file['tmp_name']);
            finfo_close($finfo);
            if (is_string($detected) && $detected !== '') {
                $mime = $detected;
            }
        }
    }

    if (!isset(ALLOWED_ITEM_TYPES[$mime])) {
        throw new InvalidArgumentException('Format foto harus JPG, PNG, atau WEBP.');
    }

    if (!is_dir(ITEM_UPLOAD_DIR)) {
        mkdir(ITEM_UPLOAD_DIR, 0755, true);
    }

    $filename = bin2hex(random_bytes(16)) . '.' . ALLOWED_ITEM_TYPES[$mime];
    if (!move_uploaded_file($file['tmp_name'], ITEM_UPLOAD_DIR . $filename)) {
        throw new RuntimeException('Gagal menyimpan file foto ke server.');
    }

    return $filename;
}

function deleteItemPhotoFile(string $filename): void {
    if ($filename === '') {
        return;
    }

    $path = ITEM_UPLOAD_DIR . basename($filename);
    if (is_file($path)) {
        unlink($path);
    }
}

