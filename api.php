<?php
/**
 * API Routes
 * 
 * Definisi semua endpoint REST API untuk Sistem Informasi Bengkel.
 * Format: [pattern, method, handler, middleware?]
 * - pattern: Regex untuk URL matching
 * - method: HTTP method (GET, POST, PUT, DELETE)
 * - handler: [ControllerClass, actionMethod] atau callable
 * - middleware: (optional) callable untuk autentikasi dll
 * 
 * @package ServiceBengkel\Routes
 */

use App\Helpers\ApiHelper;
use App\Controllers\Api\AuthApiController;
use App\Controllers\Api\PelangganApiController;
use App\Controllers\Api\KendaraanApiController;
use App\Controllers\Api\StokAksesorisApiController;
use App\Controllers\Api\ServiceApiController;
use App\Controllers\Api\TransaksiApiController;
use App\Controllers\Api\DashboardApiController;

/**
 * Middleware: Authentikasi (Bearer Token dari session login)
 */
$authMiddleware = function () {
    // Cek session login dari aplikasi web
    \App\Core\Session::start();
    if (!\App\Core\Session::isLoggedIn()) {
        ApiHelper::jsonError('Unauthorized. Silakan login terlebih dahulu.', 401);
    }
};

/**
 * Middleware: Role Admin
 */
$adminMiddleware = function () use ($authMiddleware) {
    $authMiddleware();
    if (!\App\Core\Session::hasRole('admin')) {
        ApiHelper::jsonError('Forbidden. Hanya untuk admin.', 403);
    }
};

/**
 * Middleware: Role Kasir atau Admin
 */
$kasirOrAdminMiddleware = function () use ($authMiddleware) {
    $authMiddleware();
    if (!\App\Core\Session::hasRole(['admin', 'kasir'])) {
        ApiHelper::jsonError('Forbidden. Hanya untuk kasir atau admin.', 403);
    }
};

return [
    // ============================================================
    // 1. AUTH ENDPOINTS (tanpa middleware)
    // ============================================================
    ['#^/auth/login$#',        'POST', [AuthApiController::class, 'login']],
    ['#^/auth/register$#',     'POST', [AuthApiController::class, 'register']],
    ['#^/auth/me$#',           'GET',  [AuthApiController::class, 'me'], $authMiddleware],
    ['#^/auth/logout$#',       'POST', [AuthApiController::class, 'logout'], $authMiddleware],

    // ============================================================
    // 2. PELANGGAN ENDPOINTS
    // ============================================================
    ['#^/pelanggan$#',                    'GET',    [PelangganApiController::class, 'index'], $kasirOrAdminMiddleware],
    ['#^/pelanggan$#',                    'POST',   [PelangganApiController::class, 'store'], $kasirOrAdminMiddleware],
    ['#^/pelanggan/(?P<id>\d+)$#',        'GET',    [PelangganApiController::class, 'show'], $authMiddleware],
    ['#^/pelanggan/(?P<id>\d+)$#',        'PUT',    [PelangganApiController::class, 'update'], $kasirOrAdminMiddleware],
    ['#^/pelanggan/(?P<id>\d+)$#',        'DELETE', [PelangganApiController::class, 'destroy'], $adminMiddleware],
    ['#^/pelanggan/(?P<id>\d+)/kendaraan$#', 'GET', [PelangganApiController::class, 'kendaraan'], $authMiddleware],
    ['#^/pelanggan/(?P<id>\d+)/riwayat$#',   'GET', [PelangganApiController::class, 'riwayatServis'], $authMiddleware],

    // ============================================================
    // 3. KENDARAAN ENDPOINTS
    // ============================================================
    ['#^/kendaraan$#',                       'GET',    [KendaraanApiController::class, 'index'], $kasirOrAdminMiddleware],
    ['#^/kendaraan$#',                       'POST',   [KendaraanApiController::class, 'store'], $kasirOrAdminMiddleware],
    ['#^/kendaraan/(?P<id>\d+)$#',           'GET',    [KendaraanApiController::class, 'show'], $authMiddleware],
    ['#^/kendaraan/(?P<id>\d+)$#',           'PUT',    [KendaraanApiController::class, 'update'], $kasirOrAdminMiddleware],
    ['#^/kendaraan/(?P<id>\d+)$#',           'DELETE', [KendaraanApiController::class, 'destroy'], $adminMiddleware],
    ['#^/kendaraan/search$#',                'GET',    [KendaraanApiController::class, 'search'], $authMiddleware],

    // ============================================================
    // 4. STOK AKSESORIS ENDPOINTS
    // ============================================================
    ['#^/stok$#',                              'GET',    [StokAksesorisApiController::class, 'index'], $kasirOrAdminMiddleware],
    ['#^/stok$#',                              'POST',   [StokAksesorisApiController::class, 'store'], $adminMiddleware],
    ['#^/stok/(?P<id>\d+)$#',                  'GET',    [StokAksesorisApiController::class, 'show'], $authMiddleware],
    ['#^/stok/(?P<id>\d+)$#',                  'PUT',    [StokAksesorisApiController::class, 'update'], $adminMiddleware],
    ['#^/stok/(?P<id>\d+)$#',                  'DELETE', [StokAksesorisApiController::class, 'destroy'], $adminMiddleware],
    ['#^/stok/search$#',                        'GET',    [StokAksesorisApiController::class, 'search'], $authMiddleware],
    ['#^/stok/kategori$#',                      'GET',    [StokAksesorisApiController::class, 'kategoriList'], $authMiddleware],
    ['#^/stok/kategori/(?P<kategori>[^/]+)$#',  'GET',    [StokAksesorisApiController::class, 'byKategori'], $authMiddleware],
    ['#^/stok/stok-menipis$#',                  'GET',    [StokAksesorisApiController::class, 'stokMenipis'], $kasirOrAdminMiddleware],

    // ============================================================
    // 5. SERVICE ORDER (WORK ORDER) ENDPOINTS
    // ============================================================
    ['#^/service$#',                              'GET',    [ServiceApiController::class, 'index'], $kasirOrAdminMiddleware],
    ['#^/service$#',                              'POST',   [ServiceApiController::class, 'store'], $adminMiddleware],
    ['#^/service/(?P<id>\d+)$#',                  'GET',    [ServiceApiController::class, 'show'], $authMiddleware],
    ['#^/service/(?P<id>\d+)$#',                  'PUT',    [ServiceApiController::class, 'update'], $adminMiddleware],
    ['#^/service/(?P<id>\d+)$#',                  'DELETE', [ServiceApiController::class, 'destroy'], $adminMiddleware],
    ['#^/service/(?P<id>\d+)/status$#',           'PUT',    [ServiceApiController::class, 'updateStatus'], $kasirOrAdminMiddleware],
    ['#^/service/(?P<id>\d+)/items$#',            'GET',    [ServiceApiController::class, 'items'], $authMiddleware],
    ['#^/service/(?P<id>\d+)/items$#',            'POST',   [ServiceApiController::class, 'addItem'], $adminMiddleware],
    ['#^/service/(?P<id>\d+)/items/(?P<itemId>\d+)$#', 'DELETE', [ServiceApiController::class, 'removeItem'], $adminMiddleware],
    ['#^/service/by-status/(?P<status>[^/]+)$#',   'GET',    [ServiceApiController::class, 'byStatus'], $kasirOrAdminMiddleware],

    // ============================================================
    // 6. TRANSAKSI ENDPOINTS
    // ============================================================
    ['#^/transaksi$#',                            'GET',    [TransaksiApiController::class, 'index'], $kasirOrAdminMiddleware],
    ['#^/transaksi$#',                            'POST',   [TransaksiApiController::class, 'store'], $kasirOrAdminMiddleware],
    ['#^/transaksi/(?P<id>\d+)$#',                'GET',    [TransaksiApiController::class, 'show'], $kasirOrAdminMiddleware],
    ['#^/transaksi/(?P<id>\d+)$#',                'DELETE', [TransaksiApiController::class, 'destroy'], $adminMiddleware],
    ['#^/transaksi/report$#',                     'GET',    [TransaksiApiController::class, 'report'], $adminMiddleware],
    ['#^/transaksi/hari-ini$#',                   'GET',    [TransaksiApiController::class, 'hariIni'], $kasirOrAdminMiddleware],

    // ============================================================
    // 7. DASHBOARD ENDPOINTS
    // ============================================================
    ['#^/dashboard/stats$#',  'GET', [DashboardApiController::class, 'stats'], $kasirOrAdminMiddleware],
    ['#^/dashboard/admin$#',  'GET', [DashboardApiController::class, 'adminStats'], $adminMiddleware],

];

