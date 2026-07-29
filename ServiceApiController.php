<?php
namespace App\Controllers\Api;

use App\Core\Controller;
use App\Helpers\ApiHelper;
use App\Models\ServiceOrder;
use App\Models\StokAksesoris;

/**
 * API Controller Service Order (Work Order)
 * CRUD untuk work order dan detail items
 * 
 * @package ServiceBengkel\Controllers\Api
 */
class ServiceApiController extends Controller
{
    private ServiceOrder $serviceModel;
    private StokAksesoris $stokModel;

    public function __construct()
    {
        parent::__construct();
        $this->serviceModel = new ServiceOrder();
        $this->stokModel = new StokAksesoris();
    }

    /**
     * GET /api/service
     * Daftar semua work order
     */
    public function index(): void
    {
        $params = ApiHelper::parseQueryParams();
        $page = $params['page'];
        $perPage = $params['perPage'];
        $filters = $params['filters'];

        $status = $filters['status'] ?? '';
        $idPelanggan = $filters['id_pelanggan'] ?? '';

        $conditions = [];
        $bindings = [];

        if (!empty($status)) {
            $conditions[] = "wo.status = :status";
            $bindings['status'] = $status;
        }

        if (!empty($idPelanggan)) {
            $conditions[] = "wo.id_user_pelanggan = :id_pelanggan";
            $bindings['id_pelanggan'] = (int)$idPelanggan;
        }

        $where = '';
        if (!empty($conditions)) {
            $where = 'WHERE ' . implode(' AND ', $conditions);
        }

        $countSql = "SELECT COUNT(*) as total FROM work_order wo {$where}";
        $totalResult = $this->db->fetchOne($countSql, $bindings);
        $total = (int)$totalResult['total'];
        $totalPages = ceil($total / $perPage);
        $offset = ($page - 1) * $perPage;

        $sql = "SELECT wo.*, 
                       u.nama AS nama_pelanggan, 
                       u.username AS username_pelanggan,
                       k.merk, k.tipe, k.no_plat,
                       admin.nama AS nama_admin,
                       (SELECT COUNT(*) FROM detail_work_order dwo WHERE dwo.id_wo = wo.id_wo) as total_item
                FROM work_order wo
                JOIN users u ON wo.id_user_pelanggan = u.id_user
                JOIN kendaraan k ON wo.id_kendaraan = k.id_kendaraan
                JOIN users admin ON wo.id_user_admin = admin.id_user
                {$where}
                ORDER BY wo.tanggal_estimasi DESC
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
     * GET /api/service/{id}
     * Detail work order dengan items
     */
    public function show(int $id): void
    {
        $wo = $this->serviceModel->getWithItems($id);
        if (!$wo) {
            ApiHelper::jsonError('Work order tidak ditemukan', 404);
            return;
        }

        ApiHelper::jsonSuccess($wo);
    }

    /**
     * POST /api/service
     * Buat work order baru
     */
    public function store(): void
    {
        $data = ApiHelper::getJsonBody();

        $rules = [
            'id_user_pelanggan' => 'required|integer',
            'id_kendaraan'     => 'required|integer',
            'id_user_admin'    => 'required|integer',
        ];

        $errors = ApiHelper::validate($data, $rules);
        if (!empty($errors)) {
            ApiHelper::jsonError('Validasi gagal', 422, $errors);
            return;
        }

        try {
            $id = $this->serviceModel->create([
                'no_wo'             => $this->serviceModel->generateNoWo(),
                'id_user_pelanggan' => (int)$data['id_user_pelanggan'],
                'id_kendaraan'      => (int)$data['id_kendaraan'],
                'id_user_admin'     => (int)$data['id_user_admin'],
                'status'            => 'draft',
                'total_estimasi'    => 0,
                'tanggal_estimasi'  => $data['tanggal_estimasi'] ?? date('Y-m-d H:i:s'),
                'catatan'           => $data['catatan'] ?? null,
            ]);

            $wo = $this->serviceModel->getWithItems($id);
            ApiHelper::jsonSuccess($wo, 'Work order berhasil dibuat', 201);

        } catch (\Exception $e) {
            ApiHelper::jsonError('Gagal membuat work order: ' . $e->getMessage(), 500);
        }
    }

    /**
     * PUT /api/service/{id}
     * Update work order
     */
    public function update(int $id): void
    {
        $wo = $this->serviceModel->find($id);
        if (!$wo) {
            ApiHelper::jsonError('Work order tidak ditemukan', 404);
            return;
        }

        $data = ApiHelper::getJsonBody();

        try {
            $updateData = [];
            if (isset($data['id_kendaraan'])) $updateData['id_kendaraan'] = (int)$data['id_kendaraan'];
            if (isset($data['tanggal_estimasi'])) $updateData['tanggal_estimasi'] = $data['tanggal_estimasi'];
            if (isset($data['catatan'])) $updateData['catatan'] = $data['catatan'];

            if (!empty($updateData)) {
                $this->serviceModel->update($id, $updateData);
            }

            $wo = $this->serviceModel->getWithItems($id);
            ApiHelper::jsonSuccess($wo, 'Work order berhasil diperbarui');

        } catch (\Exception $e) {
            ApiHelper::jsonError('Gagal memperbarui work order: ' . $e->getMessage(), 500);
        }
    }

    /**
     * DELETE /api/service/{id}
     * Hapus work order
     */
    public function destroy(int $id): void
    {
        $wo = $this->serviceModel->find($id);
        if (!$wo) {
            ApiHelper::jsonError('Work order tidak ditemukan', 404);
            return;
        }

        try {
            $this->serviceModel->delete($id);
            ApiHelper::jsonSuccess(null, 'Work order berhasil dihapus');

        } catch (\Exception $e) {
            ApiHelper::jsonError('Gagal menghapus work order: ' . $e->getMessage(), 500);
        }
    }

    /**
     * PUT /api/service/{id}/status
     * Update status work order
     */
    public function updateStatus(int $id): void
    {
        $wo = $this->serviceModel->find($id);
        if (!$wo) {
            ApiHelper::jsonError('Work order tidak ditemukan', 404);
            return;
        }

        $data = ApiHelper::getJsonBody();
        $status = $data['status'] ?? '';

        $allowedStatus = ['draft', 'menunggu', 'disetujui', 'dikerjakan', 'selesai', 'dibatalkan'];
        if (!in_array($status, $allowedStatus)) {
            ApiHelper::jsonError('Status tidak valid', 400);
            return;
        }

        try {
            $this->serviceModel->updateStatus($id, $status);
            $wo = $this->serviceModel->getWithItems($id);
            ApiHelper::jsonSuccess($wo, "Status work order berhasil diubah menjadi {$status}");

        } catch (\Exception $e) {
            ApiHelper::jsonError('Gagal mengubah status: ' . $e->getMessage(), 500);
        }
    }

    /**
     * POST /api/service/{id}/items
     * Tambah item ke work order
     */
    public function addItem(int $id): void
    {
        $wo = $this->serviceModel->find($id);
        if (!$wo) {
            ApiHelper::jsonError('Work order tidak ditemukan', 404);
            return;
        }

        if (!in_array($wo['status'], ['draft', 'menunggu'])) {
            ApiHelper::jsonError('Tidak dapat menambah item pada work order dengan status ' . $wo['status'], 400);
            return;
        }

        $data = ApiHelper::getJsonBody();

        $rules = [
            'id_aksesoris' => 'required|integer',
            'jumlah'       => 'required|integer|min:1',
        ];

        $errors = ApiHelper::validate($data, $rules);
        if (!empty($errors)) {
            ApiHelper::jsonError('Validasi gagal', 422, $errors);
            return;
        }

        // Ambil data aksesoris
        $aksesoris = $this->stokModel->find((int)$data['id_aksesoris']);
        if (!$aksesoris) {
            ApiHelper::jsonError('Aksesoris tidak ditemukan', 404);
            return;
        }

        // Cek stok
        if (!$this->stokModel->isStokAvailable((int)$data['id_aksesoris'], (int)$data['jumlah'])) {
            ApiHelper::jsonError('Stok aksesoris tidak mencukupi. Stok tersedia: ' . $aksesoris['stok'], 400);
            return;
        }

        try {
            $this->db->beginTransaction();

            $hargaSatuan = $data['harga_satuan'] ?? $aksesoris['harga_jual'];
            $jasaPasang  = $data['jasa_pasang'] ?? $aksesoris['harga_jasa_pasang'];
            $jumlah      = (int)$data['jumlah'];
            $subtotal    = $jumlah * (float)$hargaSatuan;

            $itemId = $this->db->insert('detail_work_order', [
                'id_wo'        => $id,
                'id_aksesoris' => (int)$data['id_aksesoris'],
                'jumlah'       => $jumlah,
                'harga_satuan' => $hargaSatuan,
                'jasa_pasang'  => $jasaPasang,
                'subtotal'     => $subtotal,
            ]);

            // Update total estimasi work order
            $this->db->query(
                "UPDATE work_order SET total_estimasi = (
                    SELECT COALESCE(SUM(subtotal + jasa_pasang), 0)
                    FROM detail_work_order WHERE id_wo = :id_wo
                ) WHERE id_wo = :id_wo2",
                ['id_wo' => $id, 'id_wo2' => $id]
            );

            $this->db->commit();

            $wo = $this->serviceModel->getWithItems($id);
            ApiHelper::jsonSuccess($wo, 'Item berhasil ditambahkan ke work order', 201);

        } catch (\Exception $e) {
            $this->db->rollback();
            ApiHelper::jsonError('Gagal menambah item: ' . $e->getMessage(), 500);
        }
    }

    /**
     * DELETE /api/service/{id}/items/{itemId}
     * Hapus item dari work order
     */
    public function removeItem(int $id, int $itemId): void
    {
        $wo = $this->serviceModel->find($id);
        if (!$wo) {
            ApiHelper::jsonError('Work order tidak ditemukan', 404);
            return;
        }

        if (!in_array($wo['status'], ['draft', 'menunggu'])) {
            ApiHelper::jsonError('Tidak dapat menghapus item pada work order dengan status ' . $wo['status'], 400);
            return;
        }

        try {
            $this->db->beginTransaction();

            $this->db->delete('detail_work_order', 'id_detail_wo = :id', ['id' => $itemId]);

            // Update total estimasi
            $this->db->query(
                "UPDATE work_order SET total_estimasi = (
                    SELECT COALESCE(SUM(subtotal + jasa_pasang), 0)
                    FROM detail_work_order WHERE id_wo = :id_wo
                ) WHERE id_wo = :id_wo2",
                ['id_wo' => $id, 'id_wo2' => $id]
            );

            $this->db->commit();

            $wo = $this->serviceModel->getWithItems($id);
            ApiHelper::jsonSuccess($wo, 'Item berhasil dihapus dari work order');

        } catch (\Exception $e) {
            $this->db->rollback();
            ApiHelper::jsonError('Gagal menghapus item: ' . $e->getMessage(), 500);
        }
    }
}

