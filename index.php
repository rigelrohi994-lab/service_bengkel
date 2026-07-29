<?php
/**
 * Entry Point / Front Controller
 * Semua request akan masuk melalui file ini
 * 
 * @package ServiceBengkel
 */

// Load autoloader
require_once __DIR__ . '/../bootstrap/autoload.php';

use App\Core\Session;
use App\Core\Router;
use App\Helpers\AuthHelper;
use App\Controllers\AuthController;
use App\Controllers\AdminController;
use App\Controllers\AdminPelangganController;
use App\Controllers\AdminKendaraanController;
use App\Controllers\AdminServiceController;
use App\Controllers\AdminLaporanController;
use App\Controllers\KasirController;
use App\Controllers\KasirTransaksiController;
use App\Controllers\PelangganController;

// Define BASE_URL
define('BASE_URL', rtrim(getenv('APP_URL') ?: 'http://localhost/service_bengkel', '/'));

// Start session
Session::start();

// Inisialisasi Router
$router = new Router();

// ============================================================
// ROUTES - Area Publik (Tanpa Login)
// ============================================================

$router->get('/login', function () {
    require __DIR__ . '/login.php';
});

$router->post('/login', [AuthController::class, 'login']);
$router->get('/logout', [AuthController::class, 'logout']);
$router->get('/', function () {
    if (\App\Helpers\AuthHelper::check()) {
        $role = \App\Core\Session::get('role');
        header('Location: ' . BASE_URL . '/' . $role . '/dashboard');
        exit;
    }
    header('Location: ' . BASE_URL . '/login');
    exit;
});

// ============================================================
// ROUTES - Admin
// ============================================================

$adminMiddleware = function () {
    \App\Helpers\AuthHelper::requireRole('admin');
};

$router->get('/admin/dashboard', [AdminController::class, 'dashboard'], [$adminMiddleware]);
$router->get('/admin', [AdminController::class, 'dashboard'], [$adminMiddleware]);

// Manajemen Pelanggan
$router->get('/admin/pelanggan', [AdminPelangganController::class, 'index'], [$adminMiddleware]);
$router->get('/admin/pelanggan/tambah', [AdminPelangganController::class, 'create'], [$adminMiddleware]);
$router->post('/admin/pelanggan/tambah', [AdminPelangganController::class, 'store'], [$adminMiddleware]);
$router->get('/admin/pelanggan/edit/{id}', [AdminPelangganController::class, 'edit'], [$adminMiddleware]);
$router->post('/admin/pelanggan/edit/{id}', [AdminPelangganController::class, 'update'], [$adminMiddleware]);
$router->get('/admin/pelanggan/hapus/{id}', [AdminPelangganController::class, 'delete'], [$adminMiddleware]);

// Manajemen Kendaraan
$router->get('/admin/kendaraan', [AdminKendaraanController::class, 'index'], [$adminMiddleware]);
$router->get('/admin/kendaraan/tambah', [AdminKendaraanController::class, 'create'], [$adminMiddleware]);
$router->post('/admin/kendaraan/tambah', [AdminKendaraanController::class, 'store'], [$adminMiddleware]);
$router->get('/admin/kendaraan/edit/{id}', [AdminKendaraanController::class, 'edit'], [$adminMiddleware]);
$router->post('/admin/kendaraan/edit/{id}', [AdminKendaraanController::class, 'update'], [$adminMiddleware]);
$router->get('/admin/kendaraan/hapus/{id}', [AdminKendaraanController::class, 'delete'], [$adminMiddleware]);

// Manajemen Service Order
$router->get('/admin/service', [AdminServiceController::class, 'index'], [$adminMiddleware]);
$router->get('/admin/service/tambah', [AdminServiceController::class, 'create'], [$adminMiddleware]);
$router->post('/admin/service/tambah', [AdminServiceController::class, 'store'], [$adminMiddleware]);
$router->get('/admin/service/detail/{id}', [AdminServiceController::class, 'detail'], [$adminMiddleware]);
$router->post('/admin/service/status/{id}', [AdminServiceController::class, 'updateStatus'], [$adminMiddleware]);
$router->get('/admin/service/hapus/{id}', [AdminServiceController::class, 'delete'], [$adminMiddleware]);

// Laporan
$router->get('/admin/laporan', [AdminLaporanController::class, 'index'], [$adminMiddleware]);
$router->get('/admin/laporan/pdf/{id}', [AdminLaporanController::class, 'exportPdf'], [$adminMiddleware]);

// ============================================================
// ROUTES - Kasir
// ============================================================

$kasirMiddleware = function () {
    \App\Helpers\AuthHelper::requireRole(['admin', 'kasir']);
};

$router->get('/kasir/dashboard', [KasirController::class, 'dashboard'], [$kasirMiddleware]);
$router->get('/kasir', [KasirController::class, 'dashboard'], [$kasirMiddleware]);

$router->get('/kasir/transaksi', [KasirTransaksiController::class, 'index'], [$kasirMiddleware]);
$router->get('/kasir/transaksi/bayar/{id}', [KasirTransaksiController::class, 'create'], [$kasirMiddleware]);
$router->post('/kasir/transaksi/bayar/{id}', [KasirTransaksiController::class, 'store'], [$kasirMiddleware]);
$router->get('/kasir/transaksi/detail/{id}', [KasirTransaksiController::class, 'detail'], [$kasirMiddleware]);

// ============================================================
// ROUTES - Pelanggan
// ============================================================

$pelangganMiddleware = function () {
    \App\Helpers\AuthHelper::requireRole(['admin', 'pelanggan']);
};

$router->get('/pelanggan/dashboard', [PelangganController::class, 'dashboard'], [$pelangganMiddleware]);
$router->get('/pelanggan', [PelangganController::class, 'dashboard'], [$pelangganMiddleware]);
$router->get('/pelanggan/profile', [PelangganController::class, 'profile'], [$pelangganMiddleware]);
$router->post('/pelanggan/profile', [PelangganController::class, 'updateProfile'], [$pelangganMiddleware]);
$router->get('/pelanggan/kendaraan', [PelangganController::class, 'kendaraan'], [$pelangganMiddleware]);
$router->get('/pelanggan/riwayat', [PelangganController::class, 'riwayat'], [$pelangganMiddleware]);

// ============================================================
// DISPATCH ROUTE
// ============================================================

// Ambil URI
$method = $_SERVER['REQUEST_METHOD'];
$uri = $_SERVER['REQUEST_URI'];

// Remove base path dari URI
$basePath = parse_url(BASE_URL, PHP_URL_PATH);
if ($basePath && strpos($uri, $basePath) === 0) {
    $uri = substr($uri, strlen($basePath));
}
$uri = $uri ?: '/';

// Dispatch
$router->dispatch($method, $uri);
