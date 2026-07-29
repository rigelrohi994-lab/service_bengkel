-- ============================================================
-- SISTEM INFORMASI MANAJEMEN BENGKEL
-- Database Migration Script
-- 
-- Untuk menjalankan:
-- 1. Buka phpMyAdmin atau MySQL CLI
-- 2. Buat database: CREATE DATABASE service_bengkel;
-- 3. Import file ini: source database/migration.sql;
-- ============================================================

SET SQL_MODE = "NO_AUTO_VALUE_ON_ZERO";
SET AUTOCOMMIT = 0;
START TRANSACTION;
SET time_zone = "+07:00";

/*!40101 SET @OLD_CHARACTER_SET_CLIENT=@@CHARACTER_SET_CLIENT */;
/*!40101 SET @OLD_CHARACTER_SET_RESULTS=@@CHARACTER_SET_RESULTS */;
/*!40101 SET @OLD_COLLATION_CONNECTION=@@COLLATION_CONNECTION */;
/*!40101 SET NAMES utf8mb4 */;

-- ------------------------------------------------------------
-- 1. TABEL USERS (Multi-role: admin, kasir, pelanggan)
-- ------------------------------------------------------------
CREATE TABLE IF NOT EXISTS `users` (
  `id_user` INT(11) UNSIGNED NOT NULL AUTO_INCREMENT,
  `username` VARCHAR(50) NOT NULL,
  `password` VARCHAR(255) NOT NULL COMMENT 'Hash bcrypt dengan cost 12',
  `nama` VARCHAR(100) NOT NULL,
  `role` ENUM('admin', 'kasir', 'pelanggan') NOT NULL DEFAULT 'pelanggan',
  `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id_user`),
  UNIQUE KEY `uk_username` (`username`),
  KEY `idx_role` (`role`),
  KEY `idx_created_at` (`created_at`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ------------------------------------------------------------
-- 2. TABEL PELANGGAN_DETAIL (Data tambahan pelanggan)
-- ------------------------------------------------------------
CREATE TABLE IF NOT EXISTS `pelanggan_detail` (
  `id_pelanggan_detail` INT(11) UNSIGNED NOT NULL AUTO_INCREMENT,
  `id_user` INT(11) UNSIGNED NOT NULL,
  `no_telepon` VARCHAR(20) DEFAULT NULL,
  `alamat` TEXT DEFAULT NULL,
  `nik` VARCHAR(16) DEFAULT NULL COMMENT 'Nomor Induk Kependudukan',
  `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id_pelanggan_detail`),
  UNIQUE KEY `uk_id_user` (`id_user`),
  UNIQUE KEY `uk_nik` (`nik`),
  KEY `idx_no_telepon` (`no_telepon`),
  CONSTRAINT `fk_pelanggan_detail_user` FOREIGN KEY (`id_user`) REFERENCES `users` (`id_user`) ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ------------------------------------------------------------
-- 3. TABEL KENDARAAN
-- ------------------------------------------------------------
CREATE TABLE IF NOT EXISTS `kendaraan` (
  `id_kendaraan` INT(11) UNSIGNED NOT NULL AUTO_INCREMENT,
  `id_user` INT(11) UNSIGNED NOT NULL COMMENT 'Pemilik kendaraan',
  `merk` VARCHAR(50) NOT NULL COMMENT 'Contoh: Honda, Yamaha, Suzuki',
  `tipe` VARCHAR(100) NOT NULL COMMENT 'Contoh: Vario 125, NMAX, mobil X',
  `no_plat` VARCHAR(15) NOT NULL COMMENT 'Nomor polisi',
  `tahun_pembuatan` YEAR(4) DEFAULT NULL,
  `no_rangka` VARCHAR(50) DEFAULT NULL COMMENT 'Nomor rangka kendaraan',
  `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id_kendaraan`),
  UNIQUE KEY `uk_no_plat` (`no_plat`),
  KEY `idx_id_user` (`id_user`),
  KEY `idx_merk_tipe` (`merk`, `tipe`),
  CONSTRAINT `fk_kendaraan_user` FOREIGN KEY (`id_user`) REFERENCES `users` (`id_user`) ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ------------------------------------------------------------
-- 4. TABEL STOK_AKSESORIS (Inventory sparepart & aksesoris)
-- ------------------------------------------------------------
CREATE TABLE IF NOT EXISTS `stok_aksesoris` (
  `id_aksesoris` INT(11) UNSIGNED NOT NULL AUTO_INCREMENT,
  `nama_aksesoris` VARCHAR(100) NOT NULL,
  `merk` VARCHAR(50) DEFAULT NULL,
  `deskripsi` TEXT DEFAULT NULL,
  `harga_beli` DECIMAL(12,2) NOT NULL DEFAULT 0.00,
  `harga_jual` DECIMAL(12,2) NOT NULL DEFAULT 0.00,
  `harga_jasa_pasang` DECIMAL(12,2) NOT NULL DEFAULT 0.00 COMMENT 'Biaya jasa pemasangan',
  `stok` INT(11) NOT NULL DEFAULT 0,
  `satuan` VARCHAR(20) NOT NULL DEFAULT 'pcs' COMMENT 'pcs, unit, meter, dll',
  `kategori` VARCHAR(50) DEFAULT NULL COMMENT 'Lampu, Knalpot, Velg, dll',
  `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id_aksesoris`),
  KEY `idx_kategori` (`kategori`),
  KEY `idx_nama` (`nama_aksesoris`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ------------------------------------------------------------
-- 5. TABEL WORK_ORDER (Service order / perintah kerja)
-- ------------------------------------------------------------
CREATE TABLE IF NOT EXISTS `work_order` (
  `id_wo` INT(11) UNSIGNED NOT NULL AUTO_INCREMENT,
  `no_wo` VARCHAR(30) NOT NULL COMMENT 'Format: WO-YYYYMMDD-0001',
  `id_user_pelanggan` INT(11) UNSIGNED NOT NULL,
  `id_kendaraan` INT(11) UNSIGNED NOT NULL,
  `id_user_admin` INT(11) UNSIGNED NOT NULL COMMENT 'Admin yang membuat WO',
  `status` ENUM('draft', 'menunggu', 'disetujui', 'dikerjakan', 'selesai', 'dibatalkan') NOT NULL DEFAULT 'draft',
  `total_estimasi` DECIMAL(12,2) NOT NULL DEFAULT 0.00,
  `tanggal_estimasi` DATETIME DEFAULT NULL,
  `tanggal_approval` DATETIME DEFAULT NULL,
  `tanggal_selesai` DATETIME DEFAULT NULL,
  `catatan` TEXT DEFAULT NULL,
  `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id_wo`),
  UNIQUE KEY `uk_no_wo` (`no_wo`),
  KEY `idx_id_user_pelanggan` (`id_user_pelanggan`),
  KEY `idx_id_kendaraan` (`id_kendaraan`),
  KEY `idx_id_user_admin` (`id_user_admin`),
  KEY `idx_status` (`status`),
  KEY `idx_tanggal_estimasi` (`tanggal_estimasi`),
  CONSTRAINT `fk_wo_pelanggan` FOREIGN KEY (`id_user_pelanggan`) REFERENCES `users` (`id_user`) ON DELETE CASCADE ON UPDATE CASCADE,
  CONSTRAINT `fk_wo_kendaraan` FOREIGN KEY (`id_kendaraan`) REFERENCES `kendaraan` (`id_kendaraan`) ON DELETE CASCADE ON UPDATE CASCADE,
  CONSTRAINT `fk_wo_admin` FOREIGN KEY (`id_user_admin`) REFERENCES `users` (`id_user`) ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ------------------------------------------------------------
-- 6. TABEL DETAIL_WORK_ORDER (Item dalam work order)
-- ------------------------------------------------------------
CREATE TABLE IF NOT EXISTS `detail_work_order` (
  `id_detail_wo` INT(11) UNSIGNED NOT NULL AUTO_INCREMENT,
  `id_wo` INT(11) UNSIGNED NOT NULL,
  `id_aksesoris` INT(11) UNSIGNED NOT NULL,
  `jumlah` INT(11) NOT NULL DEFAULT 1,
  `harga_satuan` DECIMAL(12,2) NOT NULL DEFAULT 0.00,
  `jasa_pasang` DECIMAL(12,2) NOT NULL DEFAULT 0.00,
  `subtotal` DECIMAL(12,2) NOT NULL DEFAULT 0.00 COMMENT 'jumlah * harga_satuan',
  `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id_detail_wo`),
  KEY `idx_id_wo` (`id_wo`),
  KEY `idx_id_aksesoris` (`id_aksesoris`),
  CONSTRAINT `fk_dwo_wo` FOREIGN KEY (`id_wo`) REFERENCES `work_order` (`id_wo`) ON DELETE CASCADE ON UPDATE CASCADE,
  CONSTRAINT `fk_dwo_aksesoris` FOREIGN KEY (`id_aksesoris`) REFERENCES `stok_aksesoris` (`id_aksesoris`) ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ------------------------------------------------------------
-- 7. TABEL TRANSAKSI (Pembayaran)
-- ------------------------------------------------------------
CREATE TABLE IF NOT EXISTS `transaksi` (
  `id_transaksi` INT(11) UNSIGNED NOT NULL AUTO_INCREMENT,
  `id_wo` INT(11) UNSIGNED NOT NULL,
  `id_user_kasir` INT(11) UNSIGNED NOT NULL,
  `no_transaksi` VARCHAR(30) NOT NULL COMMENT 'Format: TX-YYYYMMDD-0001',
  `total_biaya` DECIMAL(12,2) NOT NULL DEFAULT 0.00,
  `metode_pembayaran` ENUM('tunai', 'transfer', 'debit', 'kredit', 'qris') NOT NULL DEFAULT 'tunai',
  `jumlah_bayar` DECIMAL(12,2) NOT NULL DEFAULT 0.00,
  `kembalian` DECIMAL(12,2) NOT NULL DEFAULT 0.00,
  `status_garansi` ENUM('tidak', 'aktif', 'kedaluwarsa') NOT NULL DEFAULT 'tidak',
  `durasi_garansi_bulan` INT(11) NOT NULL DEFAULT 0,
  `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id_transaksi`),
  UNIQUE KEY `uk_no_transaksi` (`no_transaksi`),
  KEY `idx_id_wo` (`id_wo`),
  KEY `idx_id_user_kasir` (`id_user_kasir`),
  KEY `idx_created_at` (`created_at`),
  CONSTRAINT `fk_transaksi_wo` FOREIGN KEY (`id_wo`) REFERENCES `work_order` (`id_wo`) ON DELETE CASCADE ON UPDATE CASCADE,
  CONSTRAINT `fk_transaksi_kasir` FOREIGN KEY (`id_user_kasir`) REFERENCES `users` (`id_user`) ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ------------------------------------------------------------
-- 8. INDEX UNTUK FULLTEXT SEARCH
-- ------------------------------------------------------------
ALTER TABLE `kendaraan` ADD FULLTEXT INDEX `ft_kendaraan` (`merk`, `tipe`, `no_plat`);
ALTER TABLE `stok_aksesoris` ADD FULLTEXT INDEX `ft_aksesoris` (`nama_aksesoris`, `merk`, `kategori`);
ALTER TABLE `users` ADD FULLTEXT INDEX `ft_users` (`username`, `nama`);

-- ------------------------------------------------------------
-- TRIGGER: Auto-update total_estimasi di work_order
-- ------------------------------------------------------------
DELIMITER ;;
CREATE TRIGGER `trg_update_total_estimasi_insert` AFTER INSERT ON `detail_work_order`
FOR EACH ROW
BEGIN
    UPDATE `work_order` 
    SET `total_estimasi` = (
        SELECT COALESCE(SUM(subtotal + jasa_pasang), 0) 
        FROM `detail_work_order` 
        WHERE `id_wo` = NEW.id_wo
    )
    WHERE `id_wo` = NEW.id_wo;
END;;

CREATE TRIGGER `trg_update_total_estimasi_update` AFTER UPDATE ON `detail_work_order`
FOR EACH ROW
BEGIN
    UPDATE `work_order` 
    SET `total_estimasi` = (
        SELECT COALESCE(SUM(subtotal + jasa_pasang), 0) 
        FROM `detail_work_order` 
        WHERE `id_wo` = NEW.id_wo
    )
    WHERE `id_wo` = NEW.id_wo;
END;;

CREATE TRIGGER `trg_update_total_estimasi_delete` AFTER DELETE ON `detail_work_order`
FOR EACH ROW
BEGIN
    UPDATE `work_order` 
    SET `total_estimasi` = (
        SELECT COALESCE(SUM(subtotal + jasa_pasang), 0) 
        FROM `detail_work_order` 
        WHERE `id_wo` = OLD.id_wo
    )
    WHERE `id_wo` = OLD.id_wo;
END;;
DELIMITER ;

COMMIT;

/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;

