<?php
namespace App\Controllers\Api;

use App\Core\Controller;
use App\Helpers\ApiHelper;
use App\Models\Transaksi;
use App\Models\ServiceOrder;

/**
 * API Controller Dashboard
 * Statistik dan ringkasan untuk dashboard
 * 
 * @package ServiceBengkel\Controllers\Api
 */
class DashboardApiController extends Controller
{
    private Transaksi $transaksiModel;
    private ServiceOrder $serviceModel;

    public function __construct()
    {
        parent::__construct();
        $this->transaksiModel = new Transaksi();
        $this->serviceModel = new ServiceOrder();
    }

    /**
     * GET /api/dashboard/stats
     * Statistik utama dashboard (untuk kasir & admin)
     */
    public function stats(): void
    {
        // Pendapatan hari ini
        $pendapatanHariIni = $this->transaksiModel->getTotalPendapatanHariIni();

        // Transaksi hari ini
        $transaksiHariIni = $this->db->fetchOne(
            "SELECT COUNT(*) as total FROM transaksi WHERE DATE(created_at) = CURDATE()"
        );

        // Work Order hari ini
        $woHariIni = $this->db->fetchOne(
            "SELECT 
                COUNT(*) as total,
                SUM(CASE WHEN status = 'dikerjakan' THEN 1 ELSE 0 END) as dikerjakan,
                SUM(CASE WHEN status = 'menunggu' THEN 1 ELSE 0 END) as menunggu,
                SUM(CASE WHEN status = 'selesai' THEN 1 ELSE 0 END) as selesai
             FROM work_order WHERE DATE(created_at) = CURDATE()"
        );

        // Stok menipis
        $stokMenipis = $this->db->fetchAll(
            "SELECT id_aksesoris, nama_aksesoris, stok, satuan 
             FROM stok_aksesoris WHERE stok <= 5 ORDER BY stok ASC LIMIT 5"
        );

        // Work Order terbaru (5)
        $woTerbaru = $this->db->fetchAll(
            "SELECT wo.*, u.nama AS nama_pelanggan, k.merk, k.tipe, k.no_plat
             FROM work_order wo
             JOIN users u ON wo.id_user_pelanggan = u.id_user
             JOIN kendaraan k ON wo.id_kendaraan = k.id_kendaraan
             ORDER BY wo.created_at DESC LIMIT 5"
        );

        ApiHelper::jsonSuccess([
            'ringkasan' => [
                'pendapatan_hari_ini' => (float)$pendapatanHariIni,
                'transaksi_hari_ini'  => (int)($transaksiHariIni['total'] ?? 0),
                'wo_hari_ini'         => [
                    'total'       => (int)($woHariIni['total'] ?? 0),
                    'dikerjakan'  => (int)($woHariIni['dikerjakan'] ?? 0),
                    'menunggu'    => (int)($woHariIni['menunggu'] ?? 0),
                    'selesai'     => (int)($woHariIni['selesai'] ?? 0),
                ],
            ],
            'stok_menipis' => $stokMenipis,
            'wo_terbaru'   => $woTerbaru,
        ]);
    }

    /**
     * GET /api/dashboard/admin
     * Statistik lengkap untuk admin
     */
    public function adminStats(): void
    {
        // Total pelanggan
        $totalPelanggan = $this->db->fetchOne(
            "SELECT COUNT(*) as total FROM users WHERE role = 'pelanggan'"
        );

        // Total kendaraan
        $totalKendaraan = $this->db->fetchOne(
            "SELECT COUNT(*) as total FROM kendaraan"
        );

        // Total work order (semua status)
        $totalWo = $this->db->fetchOne(
            "SELECT 
                COUNT(*) as total,
                SUM(CASE WHEN status = 'draft' THEN 1 ELSE 0 END) as draft,
                SUM(CASE WHEN status = 'menunggu' THEN 1 ELSE 0 END) as menunggu,
                SUM(CASE WHEN status = 'disetujui' THEN 1 ELSE 0 END) as disetujui,
                SUM(CASE WHEN status = 'dikerjakan' THEN 1 ELSE 0 END) as dikerjakan,
                SUM(CASE WHEN status = 'selesai' THEN 1 ELSE 0 END) as selesai,
                SUM(CASE WHEN status = 'dibatalkan' THEN 1 ELSE 0 END) as dibatalkan
             FROM work_order"
        );

        // Total stok aksesoris
        $totalStok = $this->db->fetchOne(
            "SELECT 
                COUNT(*) as total_item,
                COALESCE(SUM(stok), 0) as total_unit,
                COALESCE(SUM(stok * harga_jual), 0) as total_nilai_stok
             FROM stok_aksesoris"
        );

        // Pendapatan bulan ini
        $pendapatanBulan = $this->db->fetchOne(
            "SELECT 
                COALESCE(SUM(total_biaya), 0) as total_pendapatan,
                COUNT(*) as total_transaksi
             FROM transaksi 
             WHERE MONTH(created_at) = MONTH(CURDATE()) 
             AND YEAR(created_at) = YEAR(CURDATE())"
        );

        // Pendapatan per bulan (grafik)
        $pendapatanPerBulan = $this->db->fetchAll(
            "SELECT 
                DATE_FORMAT(created_at, '%Y-%m') as bulan,
                COALESCE(SUM(total_biaya), 0) as total,
                COUNT(*) as jumlah_transaksi
             FROM transaksi
             WHERE created_at >= DATE_SUB(CURDATE(), INTERVAL 12 MONTH)
             GROUP BY DATE_FORMAT(created_at, '%Y-%m')
             ORDER BY bulan ASC"
        );

        // Statistik metode pembayaran
        $metodePembayaran = $this->db->fetchAll(
            "SELECT 
                metode_pembayaran,
                COUNT(*) as jumlah,
                COALESCE(SUM(total_biaya), 0) as total
             FROM transaksi
             GROUP BY metode_pembayaran"
        );

        ApiHelper::jsonSuccess([
            'total_pelanggan'       => (int)($totalPelanggan['total'] ?? 0),
            'total_kendaraan'       => (int)($totalKendaraan['total'] ?? 0),
            'work_order'            => [
                'total'       => (int)($totalWo['total'] ?? 0),
                'draft'       => (int)($totalWo['draft'] ?? 0),
                'menunggu'    => (int)($totalWo['menunggu'] ?? 0),
                'disetujui'   => (int)($totalWo['disetujui'] ?? 0),
                'dikerjakan'  => (int)($totalWo['dikerjakan'] ?? 0),
                'selesai'     => (int)($totalWo['selesai'] ?? 0),
                'dibatalkan'  => (int)($totalWo['dibatalkan'] ?? 0),
            ],
            'stok_aksesoris'        => $totalStok,
            'pendapatan_bulan_ini'  => $pendapatanBulan,
            'pendapatan_per_bulan'  => $pendapatanPerBulan,
            'metode_pembayaran'     => $metodePembayaran,
        ]);
    }
}

