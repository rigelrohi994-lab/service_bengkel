<?php
namespace App\Controllers\Api;

use App\Core\Controller;
use App\Helpers\ApiHelper;
use App\Models\User;
use App\Models\Pelanggan;

/**
 * API Controller Pelanggan
 * CRUD untuk data pelanggan (users dengan role 'pelanggan')
 * 
 * @package ServiceBengkel\Controllers\Api
 */
class PelangganApiController extends Controller
{
    private User $userModel;
    private Pelanggan $pelangganModel;

    public function __construct()
    {
        parent::__construct();
        $this->userModel = new User();
        $this->pelangganModel = new Pelanggan();
    }

    /**
     * GET /api/pelanggan
     * Daftar semua pelanggan (dengan filter & pagination)
     */
    public function index(): void
    {
        $params = ApiHelper::parseQueryParams();
        $page = $params['page'];
        $perPage = $params['perPage'];
        $filters = $params['filters'];

        $keyword = $filters['keyword'] ?? '';

        if (!empty($keyword)) {
            $sql = "SELECT u.*, pd.no_telepon, pd.alamat, pd.nik,
                    (SELECT COUNT(*) FROM kendaraan k WHERE k.id_user = u.id_user) as total_kendaraan,
                    (SELECT COUNT(*) FROM work_order wo WHERE wo.id_user_pelanggan = u.id_user) as total_service
                    FROM users u
                    LEFT JOIN pelanggan_detail pd ON u.id_user = pd.id_user
                    WHERE u.role = 'pelanggan'
                    AND (u.nama LIKE :keyword OR u.username LIKE :keyword2 OR pd.no_telepon LIKE :keyword3)
                    ORDER BY u.created_at DESC
                    LIMIT {$perPage} OFFSET " . (($page - 1) * $perPage);

            $like = "%{$keyword}%";
            $data = $this->db->fetchAll($sql, [
                'keyword'  => $like,
                'keyword2' => $like,
                'keyword3' => $like,
            ]);

            $countSql = "SELECT COUNT(*) as total FROM users u
                         LEFT JOIN pelanggan_detail pd ON u.id_user = pd.id_user
                         WHERE u.role = 'pelanggan'
                         AND (u.nama LIKE :keyword OR u.username LIKE :keyword2 OR pd.no_telepon LIKE :keyword3)";
            $totalResult = $this->db->fetchOne($countSql, [
                'keyword'  => $like,
                'keyword2' => $like,
                'keyword3' => $like,
            ]);
            $total = (int)$totalResult['total'];
        } else {
            $sql = "SELECT u.*, pd.no_telepon, pd.alamat, pd.nik,
                    (SELECT COUNT(*) FROM kendaraan k WHERE k.id_user = u.id_user) as total_kendaraan,
                    (SELECT COUNT(*) FROM work_order wo WHERE wo.id_user_pelanggan = u.id_user) as total_service
                    FROM users u
                    LEFT JOIN pelanggan_detail pd ON u.id_user = pd.id_user
                    WHERE u.role = 'pelanggan'
                    ORDER BY u.created_at DESC
                    LIMIT {$perPage} OFFSET " . (($page - 1) * $perPage);

            $data = $this->db->fetchAll($sql);
            $total = $this->userModel->count("role = 'pelanggan'");
        }

        $totalPages = ceil($total / $perPage);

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
     * GET /api/pelanggan/{id}
     * Detail pelanggan
     */
    public function show(int $id): void
    {
        $pelanggan = $this->userModel->getPelangganDetail($id);
        if (!$pelanggan) {
            ApiHelper::jsonError('Pelanggan tidak ditemukan', 404);
            return;
        }

        $kendaraan = $this->pelangganModel->getKendaraan($id);
        $riwayat = $this->pelangganModel->getRiwayatServis($id);

        $pelanggan['kendaraan'] = $kendaraan;
        $pelanggan['riwayat_servis'] = $riwayat;

        ApiHelper::jsonSuccess($pelanggan);
    }

    /**
     * POST /api/pelanggan
     * Tambah pelanggan baru
     */
    public function store(): void
    {
        $data = ApiHelper::getJsonBody();

        $rules = [
            'username'   => 'required|min_length:3|max_length:50',
            'password'   => 'required|min_length:6',
            'nama'       => 'required|max_length:100',
            'no_telepon' => 'max_length:20',
            'nik'        => 'max_length:16',
        ];

        $errors = ApiHelper::validate($data, $rules);
        if (!empty($errors)) {
            ApiHelper::jsonError('Validasi gagal', 422, $errors);
            return;
        }

        $existing = $this->userModel->findByUsername($data['username']);
        if ($existing) {
            ApiHelper::jsonError('Username sudah digunakan', 409);
            return;
        }

        try {
            $detailData = [];
            if (!empty($data['no_telepon'])) $detailData['no_telepon'] = $data['no_telepon'];
            if (!empty($data['alamat'])) $detailData['alamat'] = $data['alamat'];
            if (!empty($data['nik'])) $detailData['nik'] = $data['nik'];

            $userId = $this->userModel->createUser([
                'username' => $data['username'],
                'password' => $data['password'],
                'nama'     => $data['nama'],
                'role'     => 'pelanggan',
            ], $detailData);

            $pelanggan = $this->userModel->getPelangganDetail($userId);
            ApiHelper::jsonSuccess($pelanggan, 'Pelanggan berhasil ditambahkan', 201);

        } catch (\Exception $e) {
            ApiHelper::jsonError('Gagal menambahkan pelanggan: ' . $e->getMessage(), 500);
        }
    }

    /**
     * PUT /api/pelanggan/{id}
     * Update pelanggan
     */
    public function update(int $id): void
    {
        $pelanggan = $this->userModel->getPelangganDetail($id);
        if (!$pelanggan) {
            ApiHelper::jsonError('Pelanggan tidak ditemukan', 404);
            return;
        }

        $data = ApiHelper::getJsonBody();

        $rules = [
            'nama'       => 'max_length:100',
            'no_telepon' => 'max_length:20',
            'nik'        => 'max_length:16',
        ];

        $errors = ApiHelper::validate($data, $rules);
        if (!empty($errors)) {
            ApiHelper::jsonError('Validasi gagal', 422, $errors);
            return;
        }

        try {
            $userData = [];
            if (!empty($data['nama'])) $userData['nama'] = $data['nama'];
            if (!empty($data['password'])) $userData['password'] = $data['password'];

            $detailData = [];
            if (isset($data['no_telepon'])) $detailData['no_telepon'] = $data['no_telepon'];
            if (isset($data['alamat'])) $detailData['alamat'] = $data['alamat'];
            if (isset($data['nik'])) $detailData['nik'] = $data['nik'];

            $this->userModel->updateUser($id, $userData, $detailData);

            $pelanggan = $this->userModel->getPelangganDetail($id);
            ApiHelper::jsonSuccess($pelanggan, 'Pelanggan berhasil diperbarui');

        } catch (\Exception $e) {
            ApiHelper::jsonError('Gagal memperbarui pelanggan: ' . $e->getMessage(), 500);
        }
    }

    /**
     * DELETE /api/pelanggan/{id}
     * Hapus pelanggan
     */
    public function destroy(int $id): void
    {
        $pelanggan = $this->userModel->getPelangganDetail($id);
        if (!$pelanggan) {
            ApiHelper::jsonError('Pelanggan tidak ditemukan', 404);
            return;
        }

        try {
            $this->db->beginTransaction();

            // Hapus detail jika ada
            $detail = $this->db->fetchOne(
                "SELECT id_pelanggan_detail FROM pelanggan_detail WHERE id_user = :id",
                ['id' => $id]
            );
            if ($detail) {
                $this->db->delete('pelanggan_detail', 'id_user = :id', ['id' => $id]);
            }

            // Hapus user (cascade ke kendaraan, work_order, dll via FK)
            $this->userModel->delete($id);

            $this->db->commit();
            ApiHelper::jsonSuccess(null, 'Pelanggan berhasil dihapus');

        } catch (\Exception $e) {
            $this->db->rollback();
            ApiHelper::jsonError('Gagal menghapus pelanggan: ' . $e->getMessage(), 500);
        }
    }

    /**
     * GET /api/pelanggan/{id}/kendaraan
     * Dapatkan kendaraan milik pelanggan
     */
    public function kendaraan(int $id): void
    {
        $pelanggan = $this->userModel->getPelangganDetail($id);
        if (!$pelanggan) {
            ApiHelper::jsonError('Pelanggan tidak ditemukan', 404);
            return;
        }

        $kendaraan = $this->pelangganModel->getKendaraan($id);
        ApiHelper::jsonSuccess([
            'pelanggan'  => $pelanggan,
            'kendaraan'  => $kendaraan,
        ]);
    }
}

