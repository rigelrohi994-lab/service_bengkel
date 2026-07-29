<?php
namespace App\Models;

use App\Core\BaseModel;

/**
 * Model Detail Pelanggan
 * 
 * @package ServiceBengkel\Models
 */
class Pelanggan extends BaseModel
{
    protected string $table = 'pelanggan_detail';
    protected string $primaryKey = 'id_pelanggan_detail';
    
    protected array $fillable = [
        'id_user',
        'no_telepon',
        'alamat',
        'nik',
    ];

    /**
     * Dapatkan kendaraan milik pelanggan
     */
    public function getKendaraan(int $idUser): array
    {
        $sql = "SELECT * FROM kendaraan WHERE id_user = :id_user ORDER BY id_kendaraan DESC";
        return $this->db->fetchAll($sql, ['id_user' => $idUser]);
    }

    /**
     * Dapatkan riwayat servis pelanggan
     */
    public function getRiwayatServis(int $idUser): array
    {
        $sql = "SELECT wo.*, k.merk, k.tipe, k.no_plat,
                       u.nama as nama_admin,
                       (SELECT COUNT(*) FROM detail_work_order dwo WHERE dwo.id_wo = wo.id_wo) as total_item
                FROM work_order wo
                JOIN kendaraan k ON wo.id_kendaraan = k.id_kendaraan
                JOIN users u ON wo.id_user_admin = u.id_user
                WHERE wo.id_user_pelanggan = :id_user
                ORDER BY wo.tanggal_estimasi DESC";
        
        return $this->db->fetchAll($sql, ['id_user' => $idUser]);
    }
}
