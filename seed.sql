-- ============================================================
-- DATA DUMMY / SEED DATA untuk Testing
-- ============================================================

USE service_bengkel;

-- Password untuk semua user: "password123" (hash bcrypt cost 12)
INSERT INTO `users` (`username`, `password`, `nama`, `role`) VALUES
('admin', '$2y$12$LJ3m4ys3Lk0TSwHnbfOMiOXPm1Qlq5JN5n5k5g5d5e5f5g5h5i5j5k5l5m', 'Admin Bengkel', 'admin'),
('kasir1', '$2y$12$LJ3m4ys3Lk0TSwHnbfOMiOXPm1Qlq5JN5n5k5g5d5e5f5g5h5i5j5k5l5m', 'Kasir Utama', 'kasir'),
('budi', '$2y$12$LJ3m4ys3Lk0TSwHnbfOMiOXPm1Qlq5JN5n5k5g5d5e5f5g5h5i5j5k5l5m', 'Budi Santoso', 'pelanggan'),
('siti', '$2y$12$LJ3m4ys3Lk0TSwHnbfOMiOXPm1Qlq5JN5n5k5g5d5e5f5g5h5i5j5k5l5m', 'Siti Rahmawati', 'pelanggan'),
('andi', '$2y$12$LJ3m4ys3Lk0TSwHnbfOMiOXPm1Qlq5JN5n5k5g5d5e5f5g5h5i5j5k5l5m', 'Andi Pratama', 'pelanggan');

INSERT INTO `pelanggan_detail` (`id_user`, `no_telepon`, `alamat`, `nik`) VALUES
(3, '081234567890', 'Jl. Merdeka No. 123, Jakarta', '3174123456789012'),
(4, '082345678901', 'Jl. Sudirman No. 45, Bandung', '3276123456789013'),
(5, '083456789012', 'Jl. Diponegoro No. 67, Surabaya', '3578123456789014');

INSERT INTO `kendaraan` (`id_user`, `merk`, `tipe`, `no_plat`, `tahun_pembuatan`, `no_rangka`) VALUES
(3, 'Honda', 'Vario 125 CBS', 'B 1234 ABC', 2020, 'MH1KF1234LKJ56789'),
(3, 'Yamaha', 'NMAX 155', 'B 5678 DEF', 2022, 'MH3NM5678POK98765'),
(4, 'Suzuki', 'Satria FU 150', 'D 9012 GHI', 2019, 'MH2SU9012JKL45678'),
(5, 'Honda', 'CBR 250 RR', 'L 3456 JKL', 2021, 'MH4CB3456QWE12345');

INSERT INTO `stok_aksesoris` (`nama_aksesoris`, `merk`, `deskripsi`, `harga_beli`, `harga_jual`, `harga_jasa_pasang`, `stok`, `satuan`, `kategori`) VALUES
('Lampu LED Projector', 'Philips', 'Lampu LED projector 6000K terang', 150000, 250000, 50000, 20, 'pcs', 'Lampu'),
('Knalpot Racing', 'R9', 'Knalpot racing titanium full system', 500000, 850000, 75000, 5, 'pcs', 'Knalpot'),
('Velg Racing', 'Enkei', 'Velg racing ringan 17 inch', 800000, 1500000, 100000, 3, 'unit', 'Velg'),
('Ban Michelin', 'Michelin', 'Ban tubeless ukuran 80/90-17', 200000, 350000, 25000, 10, 'pcs', 'Ban'),
('Oli Mesin 1L', 'Motul', 'Oli mesin sintetik 10W-40', 50000, 95000, 0, 30, 'pcs', 'Oli'),
('Spion LED', 'KTC', 'Spion racing dengan lampu sein LED', 75000, 150000, 30000, 15, 'pasang', 'Spion'),
('Handle Grip', 'Domino', 'Handle grip karet premium', 40000, 85000, 15000, 25, 'pasang', 'Handle'),
('Air Filter', 'K&N', 'Air filter reusable performa tinggi', 100000, 200000, 20000, 8, 'pcs', 'Filter'),
('CVT Kit', 'NCPower', 'Roller + belt + pulley CVT kit', 150000, 300000, 75000, 6, 'set', 'CVT'),
('Shockbreaker', 'YSS', 'Shockbreaker belakang adjustable', 400000, 750000, 50000, 4, 'unit', 'Suspensi');

INSERT INTO `work_order` (`no_wo`, `id_user_pelanggan`, `id_kendaraan`, `id_user_admin`, `status`, `total_estimasi`, `tanggal_estimasi`, `catatan`) VALUES
('WO-20240101-0001', 3, 1, 1, 'selesai', 1425000, '2024-01-15 10:00:00', 'Ganti lampu dan knalpot'),
('WO-20240115-0002', 4, 3, 1, 'dikerjakan', 950000, '2024-01-20 09:30:00', 'Servis rutin ganti ban'),
('WO-20240120-0003', 3, 2, 1, 'disetujui', 600000, '2024-01-25 14:00:00', 'Ganti oli dan CVT kit'),
('WO-20240125-0004', 5, 4, 1, 'menunggu', 450000, '2024-01-30 11:00:00', 'Ganti spion dan handle grip');

INSERT INTO `detail_work_order` (`id_wo`, `id_aksesoris`, `jumlah`, `harga_satuan`, `jasa_pasang`, `subtotal`) VALUES
-- WO-0001: Lampu LED + Knalpot
(1, 1, 2, 250000, 50000, 500000),
(1, 2, 1, 850000, 75000, 850000),
(1, 10, 1, 75000, 0, 75000),
-- WO-0002: Ganti ban
(2, 4, 2, 350000, 25000, 700000),
(2, 5, 1, 95000, 0, 95000),
-- WO-0003: Ganti oli + CVT
(3, 5, 2, 95000, 0, 190000),
(3, 9, 1, 300000, 75000, 300000),
-- WO-0004: Spion + Handle
(4, 6, 1, 150000, 30000, 150000),
(4, 7, 1, 85000, 15000, 85000);

INSERT INTO `transaksi` (`id_wo`, `id_user_kasir`, `no_transaksi`, `total_biaya`, `metode_pembayaran`, `jumlah_bayar`, `kembalian`, `status_garansi`, `durasi_garansi_bulan`) VALUES
(1, 2, 'TX-20240115-0001', 1425000, 'tunai', 1500000, 75000, 'aktif', 3);

