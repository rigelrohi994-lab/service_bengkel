<?php
namespace App\Models;

use App\Core\BaseModel;

/**
 * Model Kendaraan
 * 
 * @package ServiceBengkel\Models
 */
class Kendaraan extends BaseModel
{
    protected string $table = 'kendaraan';
    protected string $primaryKey = 'id_kendaraan';
    
    protected array $fillable = [
        'id_user',
        'merk',
        'tipe',
        'no_plat',
        'tahun_pembuatan',
        'no_rangka',
    ];

    /**
     * Dapatkan kendaraan dengan data pemilik
     */
    public function getAllWithOwner(): array
    {
        $sql = "SELECT k.*, u.nama AS nama_pemilik, u.username
                FROM kendaraan k
                JOIN users u ON k.id_user = u.id_user
                ORDER BY k.id_kendaraan DESC";
        
        return $this->db->fetchAll($sql);
    }

    /**
     * Cari kendaraan berdasarkan no plat
     */
    public function findByPlat(string $noPlat): ?array
    {
        return $this->findWhere('no_plat', $noPlat);
    }

    /**
     * Cek apakah no plat sudah digunakan (untuk validasi)
     */
    public function isPlatExist(string $noPlat, ?int $exceptId = null): bool
    {
        if ($exceptId) {
            $result = $this->db->fetchOne(
                "SELECT COUNT(*) as total FROM kendaraan WHERE no_plat = :no_plat AND id_kendaraan != :id",
                ['no_plat' => $noPlat, 'id' => $exceptId]
            );
        } else {
            $result = $this->db->fetchOne(
                "SELECT COUNT(*) as total FROM kendaraan WHERE no_plat = :no_plat",
                ['no_plat' => $noPlat]
            );
        }
        
        return (int)($result['total'] ?? 0) > 0;
    }
}
