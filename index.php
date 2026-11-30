<?php

session_start();

require_once __DIR__ . '/app/Core/Database.php';
require_once __DIR__ . '/app/Core/View.php';
require_once __DIR__ . '/app/Core/Middleware.php';
require_once __DIR__ . '/app/Core/Router.php';
require_once __DIR__ . '/app/Core/Validator.php';

// Auth Route
add('GET', '/login', 'AuthController', 'login');
add('POST', '/authenticate', 'AuthController', 'auth');
add('GET', '/register', 'AuthController', 'register');
add('POST', '/storeRegister', 'AuthController', 'storeRegister');
add('GET', '/logout', 'AuthController', 'logout');

//Pembeli
add('GET', '/', 'KatalogController', 'index', ['auth']);
add('GET', '/katalog', 'KatalogController', 'index', ['auth']);
add('GET', '/detail-barang/{id}', 'KatalogController', 'detail', ['auth']);
add('GET', '/laporan-barang', 'KatalogController', 'laporanBarang', ['auth']);
add('POST', '/laporan-barang/store', 'KatalogController', 'storeLaporanBarang', ['auth']);
add('GET', '/keranjang', 'CartController', 'keranjangIndex', ['auth']);
add('POST', '/keranjang/add', 'CartController', 'addToCart', ['auth']);
add('POST', '/keranjang/remove', 'CartController', 'removeFromCart', ['auth']);
add('POST', '/keranjang/clear', 'CartController', 'clearCart', ['auth']);
add('GET', '/checkout', 'CheckoutController', 'checkoutIndex', ['auth']);
add('POST', '/checkout/process', 'CheckoutController', 'processCheckout', ['auth']);
add('GET', '/pesanan', 'PesananController', 'index', ['auth']);
add('GET', '/pesanan/detail', 'PesananController', 'detail', ['auth']);
add('POST', '/pesanan/upload-bukti', 'PesananController', 'uploadBukti', ['auth']);
add('POST', '/pesanan/terima', 'PesananController', 'confirmDelivered', ['auth']);
add('POST', '/pesanan/selesai', 'PesananController', 'completeOrder', ['auth']);
add('POST', '/pesanan/batal', 'PesananController', 'cancelOrder', ['auth']);
add('GET', '/profil', 'UserController', 'index', ['auth']);
add('POST', '/update-user', 'UserController', 'update', ['auth']);
add('POST', '/delete-avatar', 'UserController', 'deleteAvatar', ['auth']);
add('POST', '/update-toko', 'TokoController', 'update', ['auth']);
add('GET', '/daftar-alamat', 'AddressController', 'index', ['auth']);
add('POST', '/add-alamat', 'AddressController', 'addAddress', ['auth']);
add('POST', '/delete-alamat', 'AddressController', 'deleteAddress', ['auth']);
add('POST', '/set-utama-alamat', 'AddressController', 'setPrimaryAddress', ['auth']);


//Penjual 
add('GET', '/buka-toko', 'TokoController', 'bukaToko', ['auth']);
add('POST', '/buka-toko', 'TokoController', 'store', ['auth']);
add('GET', '/dashboard-toko', 'TokoController', 'dashboardToko', ['auth']);
add('GET', '/barang-saya', 'TokoController', 'barangSaya', ['auth']);
add('GET', '/barang-saya/edit', 'TokoController', 'editProduk', ['auth']);
add('POST', '/barang-saya/update', 'TokoController', 'updateProduk', ['auth']);
add('POST', '/barang-saya/delete', 'TokoController', 'deleteProduk', ['auth']);
add('GET', '/tambah-produk', 'TokoController', 'tambahProduk', ['auth']);
add('POST', '/tambah-produk', 'TokoController', 'storeProduk', ['auth']);
add('GET', '/pesanan-masuk', 'TokoController', 'pesananMasuk', ['auth']);
add('POST', '/pesanan-masuk/kirim', 'TokoController', 'kirimPesanan', ['auth']);
add('POST', '/pesanan-masuk/batal', 'TokoController', 'batalPesananMasuk', ['auth']);
add('GET', '/daftar-pembeli', 'TokoController', 'daftarPembeli', ['auth']);
add('GET', '/toko/{slug}', 'TokoController', 'profilToko', ['auth']);

// Admin
add('GET', '/dashboard', 'dashboardController', 'index', ['auth', 'admin']);
add('GET', '/admin/dashboard', 'dashboardController', 'index', ['auth', 'admin']);
add('GET', '/admin/kategori', 'CategoryController', 'index', ['auth', 'admin']);
add('POST', '/admin/kategori/store', 'CategoryController', 'store', ['auth', 'admin']);
add('POST', '/admin/kategori/update', 'CategoryController', 'update', ['auth', 'admin']);
add('POST', '/admin/kategori/toggle', 'CategoryController', 'toggleStatus', ['auth', 'admin']);
add('POST', '/admin/kategori/delete', 'CategoryController', 'delete', ['auth', 'admin']);
add('GET', '/admin/pengguna', 'AdminUserController', 'index', ['auth', 'admin']);
add('POST', '/admin/pengguna/suspend', 'AdminUserController', 'suspend', ['auth', 'admin']);
add('POST', '/admin/pengguna/activate', 'AdminUserController', 'activate', ['auth', 'admin']);
add('GET', '/admin/barang', 'AdminItemController', 'index', ['auth', 'admin']);
add('POST', '/admin/barang/takedown', 'AdminItemController', 'takedown', ['auth', 'admin']);
add('POST', '/admin/barang/restore', 'AdminItemController', 'restore', ['auth', 'admin']);
add('GET', '/admin/laporan', 'AdminReportController', 'index', ['auth', 'admin']);
add('POST', '/admin/laporan/tindak', 'AdminReportController', 'tindak', ['auth', 'admin']);
add('GET', '/admin/pesanan', 'AdminOrderController', 'index', ['auth', 'admin']);
add('GET', '/admin/pesanan/export', 'AdminOrderController', 'exportCsv', ['auth', 'admin']);
add('POST', '/admin/pesanan/verify-payment', 'AdminOrderController', 'verifyPayment', ['auth', 'admin']);
add('POST', '/admin/pesanan/reject-payment', 'AdminOrderController', 'rejectPayment', ['auth', 'admin']);
add('POST', '/admin/pesanan/complete', 'AdminOrderController', 'completeOrder', ['auth', 'admin']);
add('POST', '/admin/pesanan/cancel', 'AdminOrderController', 'forceCancel', ['auth', 'admin']);
run();