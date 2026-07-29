<?php
namespace App\Models;

use App\Core\BaseModel;

/**
 * Model Work Order / Service Order
 * 
 * @package ServiceBengkel\Models
 */
class ServiceOrder extends BaseModel
{
    protected string $table = 'work_order';
    protected string $primaryKey = 'id_wo';
    
    protected array $fillable = [
        'id_user_pelanggan',
        'id_kendaraan',
        'id_user_admin',
        'no_wo',
        'status',
        'total_estimasi',
        'tanggal_estimasi',
        'tanggal_approval',
        'tanggal_selesai',
        'catatan',
    ];

    /**
     * Generate nomor WO otomatis
     */
    public function generateNoWo(): string
    {
        $date = date('Ymd');
        $lastWo = $this->db->fetchOne(
            "SELECT no_wo FROM work_order WHERE no_wo LIKE :pattern ORDER BY id_wo DESC LIMIT 1",
            ['pattern' => "WO-{$date}-%"]
        );

        if ($lastWo) {
            $lastNumber = (int) substr($lastWo['no_wo'], -4);
            $newNumber = $lastNumber + 1;
        } else {
            $newNumber = 1;
        }

        return sprintf("WO-%s-%04d", $date, $newNumber);
    }

    /**
     * Dapatkan semua WO dengan relasi
     */
    public function getAllWithRelations(string $status = ''): array
    {
        $sql = "SELECT wo.*, 
                       u.nama AS nama_pelanggan, 
                       u.username AS username_pelanggan,
                       k.merk, k.tipe, k.no_plat,
                       admin.nama AS nama_admin,
                       (SELECT COUNT(*) FROM detail_work_order dwo WHERE dwo.id_wo = wo.id_wo) as total_item
                FROM work_order wo
                JOIN users u ON wo.id_user_pelanggan = u.id_user
                JOIN kendaraan k ON wo.id_kendaraan = k.id_kendaraan
                JOIN users admin ON wo.id_user_admin = admin.id_user";
        
        $params = [];
        if (!empty($status)) {
            $sql .= " WHERE wo.status = :status";
            $params['status'] = $status;
        }
        
        $sql .= " ORDER BY wo.tanggal_estimasi DESC";
        
        return $this->db->fetchAll($sql, $params);
    }

    /**
     * Dapatkan WO detail dengan items
     */
    public function getWithItems(int $idWo): ?array
    {
        $sql = "SELECT wo.*, 
                       u.nama AS nama_pelanggan, 
                       u.username, u.no_telepon, u.alamat,
                       k.merk, k.tipe, k.no_plat, k.tahun_pembuatan, k.no_rangka,
                       admin.nama AS nama_admin
                FROM work_order wo
                JOIN users u ON wo.id_user_pelanggan = u.id_user
                JOIN kendaraan k ON wo.id_kendaraan = k.id_kendaraan
                JOIN users admin ON wo.id_user_admin = admin.id_user
                WHERE wo.id_wo = :id_wo";
        
        $wo = $this->db->fetchOne($sql, ['id_wo' => $idWo]);
        if (!$wo) return null;

        // Get items
        $itemsSql = "SELECT dwo.*, sa.nama_aksesoris, sa.merk as merk_aksesoris
                     FROM detail_work_order dwo
                     JOIN stok_aksesoris sa ON dwo.id_aksesoris = sa.id_aksesoris
                     WHERE dwo.id_wo = :id_wo
                     ORDER BY dwo.id_detail_wo ASC";
        
        $wo['items'] = $this->db->fetchAll($itemsSql, ['id_wo' => $idWo]);
        
        return $wo;
    }

    /**
     * Dapatkan WO untuk role Kasir (yang sudah disetujui)
     */
    public function getForKasir(): array
    {
        $sql = "SELECT wo.*, 
                       u.nama AS nama_pelanggan,
                       k.merk, k.tipe, k.no_plat,
                       sa.nama_aksesoris, sa.merk as merk_aksesoris,
                       dwo.jumlah, dwo.harga_satuan, dwo.jasa_pasang, dwo.subtotal
                FROM work_order wo
                JOIN users u ON wo.id_user_pelanggan = u.id_user
                JOIN kendaraan k ON wo.id_kendaraan = k.id_kendaraan
                JOIN detail_work_order dwo ON wo.id_wo = dwo.id_wo
                JOIN stok_aksesoris sa ON dwo.id_aksesoris = sa.id_aksesoris
                WHERE wo.status IN ('disetujui', 'dikerjakan')
                ORDER BY wo.tanggal_estimasi DESC";
        
        return $this->db->fetchAll($sql);
    }

    /**
     * Update status WO
     */
    public function updateStatus(int $idWo, string $status): int
    {
        $data = ['status' => $status];
        
        if ($status === 'disetujui') {
            $data['tanggal_approval'] = date('Y-m-d H:i:s');
        } elseif ($status === 'selesai') {
            $data['tanggal_selesai'] = date('Y-m-d H:i:s');
        }
        
        return $this->update($idWo, $data);
    }

    /**
     * Hitung total estimasi WO dari detail items
     */
    public function hitungTotalEstimasi(int $idWo): float
    {
        $result = $this->db->fetchOne(
            "SELECT COALESCE(SUM(subtotal + jasa_pasang), 0) as total 
             FROM detail_work_order WHERE id_wo = :id_wo",
            ['id_wo' => $idWo]
        );
        
        return (float)($result['total'] ?? 0);
    }
}
