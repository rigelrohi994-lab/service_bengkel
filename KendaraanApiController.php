<?php
namespace App\Controllers\Api;

use App\Core\Controller;
use App\Helpers\ApiHelper;
use App\Models\Kendaraan;

/**
 * API Controller Kendaraan
 * CRUD untuk data kendaraan
 * 
 * @package ServiceBengkel\Controllers\Api
 */
class KendaraanApiController extends Controller
{
    private Kendaraan $kendaraanModel;

    public function __construct()
    {
        parent::__construct();
        $this->kendaraanModel = new Kendaraan();
    }

    /**
     * GET /api/kendaraan
     * Daftar semua kendaraan
     */
    public function index(): void
    {
        $params = ApiHelper::parseQueryParams();
        $page = $params['page'];
        $perPage = $params['perPage'];
        $filters = $params['filters'];

        $keyword = $filters['keyword'] ?? '';
        $idUser = $filters['id_user'] ?? '';

        $conditions = [];
        $bindings = [];

        if (!empty($keyword)) {
            $conditions[] = "(k.merk LIKE :keyword OR k.tipe LIKE :keyword2 OR k.no_plat LIKE :keyword3)";
            $like = "%{$keyword}%";
            $bindings['keyword'] = $like;
            $bindings['keyword2'] = $like;
            $bindings['keyword3'] = $like;
        }

        if (!empty($idUser)) {
            $conditions[] = "k.id_user = :id_user";
            $bindings['id_user'] = (int)$idUser;
        }

        $where = '';
        if (!empty($conditions)) {
            $where = 'WHERE ' . implode(' AND ', $conditions);
        }

        $countSql = "SELECT COUNT(*) as total FROM kendaraan k {$where}";
        $totalResult = $this->db->fetchOne($countSql, $bindings);
        $total = (int)$totalResult['total'];
        $totalPages = ceil($total / $perPage);
        $offset = ($page - 1) * $perPage;

        $sql = "SELECT k.*, u.nama AS nama_pemilik, u.username
                FROM kendaraan k
                JOIN users u ON k.id_user = u.id_user
                {$where}
                ORDER BY k.id_kendaraan DESC
                LIMIT {$perPage} OFFSET {$offset}";

        $data = $this->db->fetchAll($sql, $bindings);

        ApiHelper::jsonPaginated([
            'data'        => $data,
            'currentPage' => $page,
            'perPage'     => $perPage,
            'total'       => $total,
            'totalPages'  => $totalPages,
            'hasPrev'     => $page > 1,
            'hasNext'     => $page < $totalPages,
        ]);
    }

    /**
     * GET /api/kendaraan/{id}
     * Detail kendaraan
     */
    public function show(int $id): void
    {
        $sql = "SELECT k.*, u.nama AS nama_pemilik, u.username, u.no_telepon
                FROM kendaraan k
                JOIN users u ON k.id_user = u.id_user
                WHERE k.id_kendaraan = :id";

        $kendaraan = $this->db->fetchOne($sql, ['id' => $id]);
        if (!$kendaraan) {
            ApiHelper::jsonError('Kendaraan tidak ditemukan', 404);
            return;
        }

        // Get riwayat servis kendaraan ini
        $riwayatSql = "SELECT wo.*, 
                       (SELECT COUNT(*) FROM detail_work_order dwo WHERE dwo.id_wo = wo.id_wo) as total_item
                       FROM work_order wo 
                       WHERE wo.id_kendaraan = :id_kendaraan 
                       ORDER BY wo.created_at DESC LIMIT 10";
        $kendaraan['riwayat_servis'] = $this->db->fetchAll($riwayatSql, ['id_kendaraan' => $id]);

        ApiHelper::jsonSuccess($kendaraan);
    }

    /**
     * POST /api/kendaraan
     * Tambah kendaraan baru
     */
    public function store(): void
    {
        $data = ApiHelper::getJsonBody();

        $rules = [
            'id_user' => 'required|integer',
            'merk'    => 'required|max_length:50',
            'tipe'    => 'required|max_length:100',
            'no_plat' => 'required|max_length:15',
        ];

        $errors = ApiHelper::validate($data, $rules);
        if (!empty($errors)) {
            ApiHelper::jsonError('Validasi gagal', 422, $errors);
            return;
        }

        // Cek no plat sudah ada
        if ($this->kendaraanModel->findByPlat($data['no_plat'])) {
            ApiHelper::jsonError('Nomor plat sudah terdaftar', 409);
            return;
        }

        try {
            $id = $this->kendaraanModel->create([
                'id_user'         => (int)$data['id_user'],
                'merk'            => $data['merk'],
                'tipe'            => $data['tipe'],
                'no_plat'         => strtoupper($data['no_plat']),
                'tahun_pembuatan' => $data['tahun_pembuatan'] ?? null,
                'no_rangka'       => $data['no_rangka'] ?? null,
            ]);

            $kendaraan = $this->kendaraanModel->find($id);
            ApiHelper::jsonSuccess($kendaraan, 'Kendaraan berhasil ditambahkan', 201);

        } catch (\Exception $e) {
            ApiHelper::jsonError('Gagal menambahkan kendaraan: ' . $e->getMessage(), 500);
        }
    }

    /**
     * PUT /api/kendaraan/{id}
     * Update kendaraan
     */
    public function update(int $id): void
    {
        $kendaraan = $this->kendaraanModel->find($id);
        if (!$kendaraan) {
            ApiHelper::jsonError('Kendaraan tidak ditemukan', 404);
            return;
        }

        $data = ApiHelper::getJsonBody();

        $rules = [
            'merk'    => 'max_length:50',
            'tipe'    => 'max_length:100',
            'no_plat' => 'max_length:15',
        ];

        $errors = ApiHelper::validate($data, $rules);
        if (!empty($errors)) {
            ApiHelper::jsonError('Validasi gagal', 422, $errors);
            return;
        }

        // Cek no plat sudah ada (kecuali milik sendiri)
        if (!empty($data['no_plat']) && $data['no_plat'] !== $kendaraan['no_plat']) {
            if ($this->kendaraanModel->isPlatExist($data['no_plat'], $id)) {
                ApiHelper::jsonError('Nomor plat sudah digunakan kendaraan lain', 409);
                return;
            }
        }

        try {
            $updateData = [];
            if (isset($data['merk'])) $updateData['merk'] = $data['merk'];
            if (isset($data['tipe'])) $updateData['tipe'] = $data['tipe'];
            if (isset($data['no_plat'])) $updateData['no_plat'] = strtoupper($data['no_plat']);
            if (isset($data['tahun_pembuatan'])) $updateData['tahun_pembuatan'] = $data['tahun_pembuatan'];
            if (isset($data['no_rangka'])) $updateData['no_rangka'] = $data['no_rangka'];

            $this->kendaraanModel->update($id, $updateData);

            $kendaraan = $this->kendaraanModel->find($id);
            ApiHelper::jsonSuccess($kendaraan, 'Kendaraan berhasil diperbarui');

        } catch (\Exception $e) {
            ApiHelper::jsonError('Gagal memperbarui kendaraan: ' . $e->getMessage(), 500);
        }
    }

    /**
     * DELETE /api/kendaraan/{id}
     * Hapus kendaraan
     */
    public function destroy(int $id): void
    {
        $kendaraan = $this->kendaraanModel->find($id);
        if (!$kendaraan) {
            ApiHelper::jsonError('Kendaraan tidak ditemukan', 404);
            return;
        }

        try {
            $this->kendaraanModel->delete($id);
            ApiHelper::jsonSuccess(null, 'Kendaraan berhasil dihapus');

        } catch (\Exception $e) {
            ApiHelper::jsonError('Gagal menghapus kendaraan: ' . $e->getMessage(), 500);
        }
    }

    /**
     * GET /api/kendaraan/search?plat=...
     * Cari kendaraan berdasarkan nomor plat
     */
    public function searchByPlat(): void
    {
        $plat = $_GET['plat'] ?? '';
        if (empty($plat)) {
            ApiHelper::jsonError('Parameter plat diperlukan', 400);
            return;
        }

        $kendaraan = $this->kendaraanModel->findByPlat($plat);
        if (!$kendaraan) {
            ApiHelper::jsonError('Kendaraan tidak ditemukan', 404);
            return;
        }

        ApiHelper::jsonSuccess($kendaraan);
    }
}

