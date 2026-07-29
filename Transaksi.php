<?php
namespace App\Models;

use App\Core\BaseModel;

/**
 * Model Transaksi
 * 
 * @package ServiceBengkel\Models
 */
class Transaksi extends BaseModel
{
    protected string $table = 'transaksi';
    protected string $primaryKey = 'id_transaksi';
    
    protected array $fillable = [
        'id_wo',
        'id_user_kasir',
        'no_transaksi',
        'total_biaya',
        'metode_pembayaran',
        'jumlah_bayar',
        'kembalian',
        'status_garansi',
        'durasi_garansi_bulan',
    ];

    /**
     * Generate nomor transaksi otomatis
     */
    public function generateNoTransaksi(): string
    {
        $date = date('Ymd');
        $lastTx = $this->db->fetchOne(
            "SELECT no_transaksi FROM transaksi WHERE no_transaksi LIKE :pattern ORDER BY id_transaksi DESC LIMIT 1",
            ['pattern' => "TX-{$date}-%"]
        );

        if ($lastTx) {
            $lastNumber = (int) substr($lastTx['no_transaksi'], -4);
            $newNumber = $lastNumber + 1;
        } else {
            $newNumber = 1;
        }

        return sprintf("TX-%s-%04d", $date, $newNumber);
    }

    /**
     * Dapatkan semua transaksi dengan relasi
     */
    public function getAllWithRelations(): array
    {
        $sql = "SELECT t.*, wo.no_wo, 
                       u.nama AS nama_pelanggan,
                       k.merk, k.tipe, k.no_plat,
                       kasir.nama AS nama_kasir
                FROM transaksi t
                JOIN work_order wo ON t.id_wo = wo.id_wo
                JOIN kendaraan k ON wo.id_kendaraan = k.id_kendaraan
                JOIN users u ON wo.id_user_pelanggan = u.id_user
                JOIN users kasir ON t.id_user_kasir = kasir.id_user
                ORDER BY t.created_at DESC";
        
        return $this->db->fetchAll($sql);
    }

    /**
     * Dapatkan transaksi berdasarkan rentang tanggal
     */
    public function getByDateRange(string $startDate, string $endDate): array
    {
        $sql = "SELECT t.*, wo.no_wo, 
                       u.nama AS nama_pelanggan,
                       k.merk, k.tipe, k.no_plat,
                       kasir.nama AS nama_kasir
                FROM transaksi t
                JOIN work_order wo ON t.id_wo = wo.id_wo
                JOIN kendaraan k ON wo.id_kendaraan = k.id_kendaraan
                JOIN users u ON wo.id_user_pelanggan = u.id_user
                JOIN users kasir ON t.id_user_kasir = kasir.id_user
                WHERE DATE(t.created_at) BETWEEN :start_date AND :end_date
                ORDER BY t.created_at DESC";
        
        return $this->db->fetchAll($sql, [
            'start_date' => $startDate,
            'end_date'   => $endDate,
        ]);
    }

    /**
     * Hitung total pendapatan hari ini
     */
    public function getTotalPendapatanHariIni(): float
    {
        $result = $this->db->fetchOne(
            "SELECT COALESCE(SUM(total_biaya), 0) as total 
             FROM transaksi 
             WHERE DATE(created_at) = CURDATE()"
        );
        return (float)($result['total'] ?? 0);
    }

    /**
     * Stats transaksi untuk dashboard
     */
    public function getDashboardStats(): array
    {
        $sql = "SELECT 
                    COUNT(*) as total_transaksi,
                    COALESCE(SUM(total_biaya), 0) as total_pendapatan,
                    AVG(total_biaya) as rata_rata_transaksi,
                    COUNT(DISTINCT id_wo) as total_wo_dibayar
                FROM transaksi 
                WHERE DATE(created_at) = CURDATE()";
        
        return $this->db->fetchOne($sql) ?? [];
    }
}
