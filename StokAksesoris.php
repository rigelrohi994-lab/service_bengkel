<?php
namespace App\Models;

use App\Core\BaseModel;

/**
 * Model Stok Aksesoris
 * Mengelola data inventory sparepart & aksesoris
 * 
 * @package ServiceBengkel\Models
 */
class StokAksesoris extends BaseModel
{
    protected string $table = 'stok_aksesoris';
    protected string $primaryKey = 'id_aksesoris';
    
    protected array $fillable = [
        'nama_aksesoris',
        'merk',
        'deskripsi',
        'harga_beli',
        'harga_jual',
        'harga_jasa_pasang',
        'stok',
        'satuan',
        'kategori',
    ];

    /**
     * Cari aksesoris berdasarkan nama (partial match)
     */
    public function searchByName(string $keyword): array
    {
        $sql = "SELECT * FROM stok_aksesoris 
                WHERE nama_aksesoris LIKE :keyword 
                OR merk LIKE :keyword2 
                ORDER BY nama_aksesoris ASC";
        $like = "%{$keyword}%";
        return $this->db->fetchAll($sql, [
            'keyword'  => $like,
            'keyword2' => $like,
        ]);
    }

    /**
     * Dapatkan aksesoris berdasarkan kategori
     */
    public function getByKategori(string $kategori): array
    {
        return $this->where('kategori', $kategori);
    }

    /**
     * Dapatkan daftar kategori unik
     */
    public function getKategoriList(): array
    {
        $sql = "SELECT DISTINCT kategori FROM stok_aksesoris WHERE kategori IS NOT NULL ORDER BY kategori ASC";
        return $this->db->fetchAll($sql);
    }

    /**
     * Cek stok tersedia
     */
    public function isStokAvailable(int $idAksesoris, int $jumlahDiminta): bool
    {
        $item = $this->find($idAksesoris);
        if (!$item) return false;
        return (int)$item['stok'] >= $jumlahDiminta;
    }

    /**
     * Kurangi stok (setelah transaksi)
     */
    public function kurangiStok(int $idAksesoris, int $jumlah): bool
    {
        $sql = "UPDATE stok_aksesoris SET stok = stok - :jumlah 
                WHERE id_aksesoris = :id AND stok >= :jumlah2";
        $stmt = $this->db->query($sql, [
            'jumlah'  => $jumlah,
            'id'      => $idAksesoris,
            'jumlah2' => $jumlah,
        ]);
        return $stmt->rowCount() > 0;
    }

    /**
     * Tambah stok (retur, restock)
     */
    public function tambahStok(int $idAksesoris, int $jumlah): int
    {
        $sql = "UPDATE stok_aksesoris SET stok = stok + :jumlah WHERE id_aksesoris = :id";
        $stmt = $this->db->query($sql, [
            'jumlah' => $jumlah,
            'id'     => $idAksesoris,
        ]);
        return $stmt->rowCount();
    }

    /**
     * Dapatkan item dengan stok menipis (<= threshold)
     */
    public function getStokMenipis(int $threshold = 5): array
    {
        $sql = "SELECT * FROM stok_aksesoris WHERE stok <= :threshold ORDER BY stok ASC";
        return $this->db->fetchAll($sql, ['threshold' => $threshold]);
    }

    /**
     * Search dengan filter lengkap
     */
    public function searchWithFilter(array $filters = [], int $page = 1, int $perPage = 10): array
    {
        $conditions = [];
        $params = [];

        if (!empty($filters['keyword'])) {
            $conditions[] = "(sa.nama_aksesoris LIKE :keyword OR sa.merk LIKE :keyword2)";
            $like = "%{$filters['keyword']}%";
            $params['keyword'] = $like;
            $params['keyword2'] = $like;
        }

        if (!empty($filters['kategori'])) {
            $conditions[] = "sa.kategori = :kategori";
            $params['kategori'] = $filters['kategori'];
        }

        if (!empty($filters['stok_min'])) {
            $conditions[] = "sa.stok >= :stok_min";
            $params['stok_min'] = (int)$filters['stok_min'];
        }

        if (!empty($filters['stok_max'])) {
            $conditions[] = "sa.stok <= :stok_max";
            $params['stok_max'] = (int)$filters['stok_max'];
        }

        $where = '';
        if (!empty($conditions)) {
            $where = 'WHERE ' . implode(' AND ', $conditions);
        }

        $total = $this->count(str_replace('sa.', '', $where) ?: '1=1', $params);
        $totalPages = ceil($total / $perPage);
        $offset = ($page - 1) * $perPage;

        $sql = "SELECT sa.* FROM stok_aksesoris sa 
                {$where} 
                ORDER BY sa.nama_aksesoris ASC 
                LIMIT {$perPage} OFFSET {$offset}";

        $data = $this->db->fetchAll($sql, $params);

        return [
            'data'        => $data,
            'currentPage' => $page,
            'perPage'     => $perPage,
            'total'       => $total,
            'totalPages'  => $totalPages,
            'hasPrev'     => $page > 1,
            'hasNext'     => $page < $totalPages,
        ];
    }
}

