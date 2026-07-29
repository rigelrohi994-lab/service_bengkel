<?php
namespace App\Controllers\Api;

use App\Core\Controller;
use App\Helpers\ApiHelper;
use App\Models\StokAksesoris;

/**
 * API Controller Stok Aksesoris
 * CRUD untuk inventory sparepart & aksesoris
 * 
 * @package ServiceBengkel\Controllers\Api
 */
class StokAksesorisApiController extends Controller
{
    private StokAksesoris $stokModel;

    public function __construct()
    {
        parent::__construct();
        $this->stokModel = new StokAksesoris();
    }

    /**
     * GET /api/stok
     * Daftar semua stok aksesoris
     */
    public function index(): void
    {
        $params = ApiHelper::parseQueryParams();
        $page = $params['page'];
        $perPage = $params['perPage'];
        $filters = $params['filters'];

        $result = $this->stokModel->searchWithFilter($filters, $page, $perPage);
        ApiHelper::jsonPaginated($result);
    }

    /**
     * GET /api/stok/{id}
     * Detail stok aksesoris
     */
    public function show(int $id): void
    {
        $item = $this->stokModel->find($id);
        if (!$item) {
            ApiHelper::jsonError('Aksesoris tidak ditemukan', 404);
            return;
        }

        ApiHelper::jsonSuccess($item);
    }

    /**
     * POST /api/stok
     * Tambah aksesoris baru
     */
    public function store(): void
    {
        $data = ApiHelper::getJsonBody();

        $rules = [
            'nama_aksesoris' => 'required|max_length:100',
            'harga_beli'     => 'required|numeric|min:0',
            'harga_jual'     => 'required|numeric|min:0',
            'stok'           => 'required|integer|min:0',
            'satuan'         => 'required|max_length:20',
        ];

        $errors = ApiHelper::validate($data, $rules);
        if (!empty($errors)) {
            ApiHelper::jsonError('Validasi gagal', 422, $errors);
            return;
        }

        try {
            $id = $this->stokModel->create([
                'nama_aksesoris'   => $data['nama_aksesoris'],
                'merk'             => $data['merk'] ?? null,
                'deskripsi'        => $data['deskripsi'] ?? null,
                'harga_beli'       => (float)$data['harga_beli'],
                'harga_jual'       => (float)$data['harga_jual'],
                'harga_jasa_pasang'=> (float)($data['harga_jasa_pasang'] ?? 0),
                'stok'             => (int)$data['stok'],
                'satuan'           => $data['satuan'],
                'kategori'         => $data['kategori'] ?? null,
            ]);

            $item = $this->stokModel->find($id);
            ApiHelper::jsonSuccess($item, 'Aksesoris berhasil ditambahkan', 201);

        } catch (\Exception $e) {
            ApiHelper::jsonError('Gagal menambahkan aksesoris: ' . $e->getMessage(), 500);
        }
    }

    /**
     * PUT /api/stok/{id}
     * Update aksesoris
     */
    public function update(int $id): void
    {
        $item = $this->stokModel->find($id);
        if (!$item) {
            ApiHelper::jsonError('Aksesoris tidak ditemukan', 404);
            return;
        }

        $data = ApiHelper::getJsonBody();

        try {
            $updateData = [];
            if (isset($data['nama_aksesoris'])) $updateData['nama_aksesoris'] = $data['nama_aksesoris'];
            if (isset($data['merk'])) $updateData['merk'] = $data['merk'];
            if (isset($data['deskripsi'])) $updateData['deskripsi'] = $data['deskripsi'];
            if (isset($data['harga_beli'])) $updateData['harga_beli'] = (float)$data['harga_beli'];
            if (isset($data['harga_jual'])) $updateData['harga_jual'] = (float)$data['harga_jual'];
            if (isset($data['harga_jasa_pasang'])) $updateData['harga_jasa_pasang'] = (float)$data['harga_jasa_pasang'];
            if (isset($data['stok'])) $updateData['stok'] = (int)$data['stok'];
            if (isset($data['satuan'])) $updateData['satuan'] = $data['satuan'];
            if (isset($data['kategori'])) $updateData['kategori'] = $data['kategori'];

            if (!empty($updateData)) {
                $this->stokModel->update($id, $updateData);
            }

            $item = $this->stokModel->find($id);
            ApiHelper::jsonSuccess($item, 'Aksesoris berhasil diperbarui');

        } catch (\Exception $e) {
            ApiHelper::jsonError('Gagal memperbarui aksesoris: ' . $e->getMessage(), 500);
        }
    }

    /**
     * DELETE /api/stok/{id}
     * Hapus aksesoris
     */
    public function destroy(int $id): void
    {
        $item = $this->stokModel->find($id);
        if (!$item) {
            ApiHelper::jsonError('Aksesoris tidak ditemukan', 404);
            return;
        }

        try {
            $this->stokModel->delete($id);
            ApiHelper::jsonSuccess(null, 'Aksesoris berhasil dihapus');

        } catch (\Exception $e) {
            ApiHelper::jsonError('Gagal menghapus aksesoris: ' . $e->getMessage(), 500);
        }
    }

    /**
     * GET /api/stok/kategori
     * Daftar kategori unik
     */
    public function kategoriList(): void
    {
        $kategori = $this->stokModel->getKategoriList();
        ApiHelper::jsonSuccess($kategori);
    }

    /**
     * GET /api/stok/kategori/{kategori}
     * Stok berdasarkan kategori
     */
    public function byKategori(string $kategori): void
    {
        $items = $this->stokModel->getByKategori($kategori);
        ApiHelper::jsonSuccess($items);
    }

    /**
     * GET /api/stok/stok-menipis?threshold=5
     * Stok yang menipis
     */
    public function stokMenipis(): void
    {
        $threshold = max(1, (int)($_GET['threshold'] ?? 5));
        $items = $this->stokModel->getStokMenipis($threshold);
        ApiHelper::jsonSuccess($items);
    }

    /**
     * POST /api/stok/{id}/tambah-stok
     * Tambah stok (restock)
     */
    public function tambahStok(int $id): void
    {
        $item = $this->stokModel->find($id);
        if (!$item) {
            ApiHelper::jsonError('Aksesoris tidak ditemukan', 404);
            return;
        }

        $data = ApiHelper::getJsonBody();
        $jumlah = (int)($data['jumlah'] ?? 0);

        if ($jumlah <= 0) {
            ApiHelper::jsonError('Jumlah harus lebih dari 0', 400);
            return;
        }

        try {
            $this->stokModel->tambahStok($id, $jumlah);
            $item = $this->stokModel->find($id);
            ApiHelper::jsonSuccess($item, "Stok berhasil ditambah {$jumlah}");

        } catch (\Exception $e) {
            ApiHelper::jsonError('Gagal menambah stok: ' . $e->getMessage(), 500);
        }
    }
}

