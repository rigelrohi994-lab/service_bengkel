<?php
namespace App\Controllers\Api;

use App\Core\Controller;
use App\Helpers\ApiHelper;
use App\Models\Transaksi;
use App\Models\ServiceOrder;

/**
 * API Controller Transaksi (Pembayaran)
 * CRUD untuk transaksi pembayaran work order
 * 
 * @package ServiceBengkel\Controllers\Api
 */
class TransaksiApiController extends Controller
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
     * GET /api/transaksi
     * Daftar semua transaksi
     */
    public function index(): void
    {
        $params = ApiHelper::parseQueryParams();
        $page = $params['page'];
        $perPage = $params['perPage'];
        $filters = $params['filters'];

        $startDate = $filters['start_date'] ?? '';
        $endDate = $filters['end_date'] ?? '';
        $metode = $filters['metode_pembayaran'] ?? '';

        $conditions = [];
        $bindings = [];

        if (!empty($startDate) && !empty($endDate)) {
            $conditions[] = "DATE(t.created_at) BETWEEN :start_date AND :end_date";
            $bindings['start_date'] = $startDate;
            $bindings['end_date'] = $endDate;
        }

        if (!empty($metode)) {
            $conditions[] = "t.metode_pembayaran = :metode";
            $bindings['metode'] = $metode;
        }

        $where = '';
        if (!empty($conditions)) {
            $where = 'WHERE ' . implode(' AND ', $conditions);
        }

        $countSql = "SELECT COUNT(*) as total FROM transaksi t {$where}";
        $totalResult = $this->db->fetchOne($countSql, $bindings);
        $total = (int)$totalResult['total'];
        $totalPages = ceil($total / $perPage);
        $offset = ($page - 1) * $perPage;

        $sql = "SELECT t.*, wo.no_wo, 
                       u.nama AS nama_pelanggan,
                       k.merk, k.tipe, k.no_plat,
                       kasir.nama AS nama_kasir
                FROM transaksi t
                JOIN work_order wo ON t.id_wo = wo.id_wo
                JOIN kendaraan k ON wo.id_kendaraan = k.id_kendaraan
                JOIN users u ON wo.id_user_pelanggan = u.id_user
                JOIN users kasir ON t.id_user_kasir = kasir.id_user
                {$where}
                ORDER BY t.created_at DESC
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
     * GET /api/transaksi/{id}
     * Detail transaksi
     */
    public function show(int $id): void
    {
        $sql = "SELECT t.*, wo.no_wo, wo.total_estimasi, wo.status as status_wo, wo.catatan,
                       u.nama AS nama_pelanggan, u.username, u.alamat, u.no_telepon,
                       k.merk, k.tipe, k.no_plat, k.tahun_pembuatan,
                       kasir.nama AS nama_kasir
                FROM transaksi t
                JOIN work_order wo ON t.id_wo = wo.id_wo
                JOIN kendaraan k ON wo.id_kendaraan = k.id_kendaraan
                JOIN users u ON wo.id_user_pelanggan = u.id_user
                JOIN users kasir ON t.id_user_kasir = kasir.id_user
                WHERE t.id_transaksi = :id";

        $transaksi = $this->db->fetchOne($sql, ['id' => $id]);
        if (!$transaksi) {
            ApiHelper::jsonError('Transaksi tidak ditemukan', 404);
            return;
        }

        // Get detail items dari work order
        $itemsSql = "SELECT dwo.*, sa.nama_aksesoris, sa.merk as merk_aksesoris
                     FROM detail_work_order dwo
                     JOIN stok_aksesoris sa ON dwo.id_aksesoris = sa.id_aksesoris
                     WHERE dwo.id_wo = :id_wo
                     ORDER BY dwo.id_detail_wo ASC";
        $transaksi['items'] = $this->db->fetchAll($itemsSql, ['id_wo' => $transaksi['id_wo']]);

        ApiHelper::jsonSuccess($transaksi);
    }

    /**
     * POST /api/transaksi
     * Buat transaksi baru (pembayaran)
     */
    public function store(): void
    {
        $data = ApiHelper::getJsonBody();

        $rules = [
            'id_wo'             => 'required|integer',
            'id_user_kasir'     => 'required|integer',
            'metode_pembayaran' => 'required|in:tunai,transfer,debit,kredit,qris',
            'jumlah_bayar'      => 'required|numeric|min:0',
        ];

        $errors = ApiHelper::validate($data, $rules);
        if (!empty($errors)) {
            ApiHelper::jsonError('Validasi gagal', 422, $errors);
            return;
        }

        // Cek work order
        $wo = $this->serviceModel->find((int)$data['id_wo']);
        if (!$wo) {
            ApiHelper::jsonError('Work order tidak ditemukan', 404);
            return;
        }

        // Cek apakah WO sudah dibayar
        $cekTransaksi = $this->db->fetchOne(
            "SELECT COUNT(*) as total FROM transaksi WHERE id_wo = :id_wo",
            ['id_wo' => (int)$data['id_wo']]
        );
        if ((int)$cekTransaksi['total'] > 0) {
            ApiHelper::jsonError('Work order ini sudah memiliki transaksi pembayaran', 409);
            return;
        }

        // WO harus berstatus 'disetujui' atau 'dikerjakan' atau 'selesai'
        if (!in_array($wo['status'], ['disetujui', 'dikerjakan', 'selesai'])) {
            ApiHelper::jsonError('Work order belum dapat dibayar. Status: ' . $wo['status'], 400);
            return;
        }

        try {
            $this->db->beginTransaction();

            $totalBiaya = (float)$wo['total_estimasi'];
            $jumlahBayar = (float)$data['jumlah_bayar'];
            $kembalian = max(0, $jumlahBayar - $totalBiaya);

            $id = $this->transaksiModel->create([
                'id_wo'                => (int)$data['id_wo'],
                'id_user_kasir'        => (int)$data['id_user_kasir'],
                'no_transaksi'         => $this->transaksiModel->generateNoTransaksi(),
                'total_biaya'          => $totalBiaya,
                'metode_pembayaran'    => $data['metode_pembayaran'],
                'jumlah_bayar'         => $jumlahBayar,
                'kembalian'            => $kembalian,
                'status_garansi'       => $data['status_garansi'] ?? 'tidak',
                'durasi_garansi_bulan' => (int)($data['durasi_garansi_bulan'] ?? 0),
            ]);

            // Update status WO menjadi 'selesai' jika belum
            if ($wo['status'] !== 'selesai') {
                $this->serviceModel->updateStatus((int)$data['id_wo'], 'selesai');
            }

            // Kurangi stok aksesoris yang digunakan
            $items = $this->db->fetchAll(
                "SELECT dwo.*, sa.nama_aksesoris FROM detail_work_order dwo
                 JOIN stok_aksesoris sa ON dwo.id_aksesoris = sa.id_aksesoris
                 WHERE dwo.id_wo = :id_wo",
                ['id_wo' => (int)$data['id_wo']]
            );

            foreach ($items as $item) {
                $this->db->query(
                    "UPDATE stok_aksesoris SET stok = stok - :jumlah WHERE id_aksesoris = :id AND stok >= :jumlah2",
                    [
                        'jumlah'  => (int)$item['jumlah'],
                        'id'      => (int)$item['id_aksesoris'],
                        'jumlah2' => (int)$item['jumlah'],
                    ]
                );
            }

            $this->db->commit();

            $transaksi = $this->db->fetchOne(
                "SELECT * FROM transaksi WHERE id_transaksi = :id",
                ['id' => $id]
            );
            ApiHelper::jsonSuccess($transaksi, 'Transaksi berhasil dibuat', 201);

        } catch (\Exception $e) {
            $this->db->rollback();
            ApiHelper::jsonError('Gagal membuat transaksi: ' . $e->getMessage(), 500);
        }
    }

    /**
     * DELETE /api/transaksi/{id}
     * Hapus transaksi (void)
     */
    public function destroy(int $id): void
    {
        $transaksi = $this->transaksiModel->find($id);
        if (!$transaksi) {
            ApiHelper::jsonError('Transaksi tidak ditemukan', 404);
            return;
        }

        try {
            $this->db->beginTransaction();

            // Kembalikan stok aksesoris
            $items = $this->db->fetchAll(
                "SELECT dwo.* FROM detail_work_order dwo WHERE dwo.id_wo = :id_wo",
                ['id_wo' => $transaksi['id_wo']]
            );

            foreach ($items as $item) {
                $this->db->query(
                    "UPDATE stok_aksesoris SET stok = stok + :jumlah WHERE id_aksesoris = :id",
                    [
                        'jumlah' => (int)$item['jumlah'],
                        'id'     => (int)$item['id_aksesoris'],
                    ]
                );
            }

            $this->transaksiModel->delete($id);
            $this->db->commit();

            ApiHelper::jsonSuccess(null, 'Transaksi berhasil dihapus (void)');

        } catch (\Exception $e) {
            $this->db->rollback();
            ApiHelper::jsonError('Gagal menghapus transaksi: ' . $e->getMessage(), 500);
        }
    }

    /**
     * GET /api/transaksi/report
     * Laporan transaksi berdasarkan rentang tanggal
     */
    public function report(): void
    {
        $startDate = $_GET['start_date'] ?? date('Y-m-01');
        $endDate = $_GET['end_date'] ?? date('Y-m-t');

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

        $data = $this->db->fetchAll($sql, [
            'start_date' => $startDate,
            'end_date'   => $endDate,
        ]);

        // Hitung ringkasan
        $totalTransaksi = count($data);
        $totalPendapatan = array_sum(array_column($data, 'total_biaya'));
        $totalTunai = 0;
        $totalNonTunai = 0;

        foreach ($data as $t) {
            if ($t['metode_pembayaran'] === 'tunai') {
                $totalTunai += $t['total_biaya'];
            } else {
                $totalNonTunai += $t['total_biaya'];
            }
        }

        ApiHelper::jsonSuccess([
            'ringkasan' => [
                'periode'          => $startDate . ' s/d ' . $endDate,
                'total_transaksi'  => $totalTransaksi,
                'total_pendapatan' => $totalPendapatan,
                'total_tunai'      => $totalTunai,
                'total_non_tunai'  => $totalNonTunai,
                'rata_rata'        => $totalTransaksi > 0 ? round($totalPendapatan / $totalTransaksi, 2) : 0,
            ],
            'data' => $data,
        ]);
    }

    /**
     * GET /api/transaksi/hari-ini
     * Transaksi hari ini
     */
    public function hariIni(): void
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
                WHERE DATE(t.created_at) = CURDATE()
                ORDER BY t.created_at DESC";

        $data = $this->db->fetchAll($sql);

        $totalPendapatan = array_sum(array_column($data, 'total_biaya'));

        ApiHelper::jsonSuccess([
            'total_pendapatan' => $totalPendapatan,
            'total_transaksi'  => count($data),
            'data'             => $data,
        ]);
    }
}

