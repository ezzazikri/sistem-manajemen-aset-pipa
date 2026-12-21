-- 67yur_cleaned.sql
-- Clean version without potential syntax issues

SET FOREIGN_KEY_CHECKS = 0;

-- Create database
CREATE DATABASE IF NOT EXISTS `67yur` CHARACTER SET utf8mb4 COLLATE utf8mb4_0900_ai_ci;
USE `67yur`;

-- Table structure for table `assets`
CREATE TABLE `assets` (
  `id_asset` int NOT NULL AUTO_INCREMENT,
  `kode_asset` varchar(50) NOT NULL,
  `nama_pipa` varchar(255) NOT NULL,
  `jenis_pipa` enum('PVC','HDPE','GIP','PE','Lainnya') NOT NULL,
  `diameter` int NOT NULL,
  `panjang_meter` decimal(10,2) NOT NULL,
  `material` varchar(100) NOT NULL,
  `lokasi_alamat` text NOT NULL,
  `koordinat_lat` decimal(10,8) DEFAULT NULL,
  `koordinat_lng` decimal(11,8) DEFAULT NULL,
  `wilayah` varchar(100) NOT NULL,
  `tahun_pemasangan` year NOT NULL,
  `umur_ekonomis` int DEFAULT '20',
  `nilai_asset` decimal(15,2) NOT NULL,
  `status_kondisi` enum('Baik','Rusak Ringan','Rusak Berat','Tidak Aktif') DEFAULT 'Baik',
  `status_operasional` enum('Aktif','Nonaktif','Maintenance') DEFAULT 'Aktif',
  `qr_code` varchar(255) DEFAULT NULL,
  `gambar` varchar(255) DEFAULT NULL,
  `tanggal_input` datetime DEFAULT CURRENT_TIMESTAMP,
  `user_input` int DEFAULT NULL,
  `keterangan` text,
  PRIMARY KEY (`id_asset`),
  UNIQUE KEY `kode_asset` (`kode_asset`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

-- Table structure for table `customers`
CREATE TABLE `customers` (
  `id_customer` int NOT NULL AUTO_INCREMENT,
  `nomor_pelanggan` varchar(20) NOT NULL,
  `nama_lengkap` varchar(100) NOT NULL,
  `email` varchar(100) NOT NULL,
  `no_telepon` varchar(15) NOT NULL,
  `alamat` text NOT NULL,
  `wilayah` varchar(100) NOT NULL,
  `password` varchar(255) NOT NULL,
  `status` enum('aktif','nonaktif') DEFAULT 'aktif',
  `created_at` datetime DEFAULT CURRENT_TIMESTAMP,
  `last_login` datetime DEFAULT NULL,
  `reset_token` varchar(255) DEFAULT NULL,
  `reset_expiry` datetime DEFAULT NULL,
  `updated_at` datetime DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id_customer`),
  UNIQUE KEY `nomor_pelanggan` (`nomor_pelanggan`),
  UNIQUE KEY `email` (`email`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

-- Table structure for table `users`
CREATE TABLE `users` (
  `id_user` int NOT NULL AUTO_INCREMENT,
  `username` varchar(50) NOT NULL,
  `password` varchar(255) NOT NULL,
  `nama_lengkap` varchar(100) NOT NULL,
  `email` varchar(100) NOT NULL,
  `role` enum('admin','supervisor','teknisi') NOT NULL,
  `wilayah_kerja` varchar(100) DEFAULT NULL,
  `status` enum('aktif','nonaktif') DEFAULT 'aktif',
  `last_login` datetime DEFAULT NULL,
  `created_at` datetime DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id_user`),
  UNIQUE KEY `username` (`username`),
  UNIQUE KEY `email` (`email`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

-- Table structure for table `leak_reports`
CREATE TABLE `leak_reports` (
  `id_report` int NOT NULL AUTO_INCREMENT,
  `id_customer` int NOT NULL,
  `kode_asset` varchar(50) DEFAULT NULL,
  `judul_laporan` varchar(200) NOT NULL,
  `wilayah` varchar(100) NOT NULL,
  `tingkat_kerusakan` enum('Ringan','Sedang','Berat','Darurat') NOT NULL,
  `deskripsi` text NOT NULL,
  `foto_laporan` varchar(255) DEFAULT NULL,
  `foto_bukti` varchar(255) DEFAULT NULL,
  `foto_kebocoran` varchar(255) DEFAULT NULL,
  `alamat_kejadian` text NOT NULL,
  `status_laporan` enum('Baru','Menunggu Review','Diproses','Sedang Diperbaiki','Menunggu Verifikasi','Selesai','Ditolak','Perlu Perbaikan Ulang') DEFAULT 'Baru',
  `prioritas` enum('Rendah','Normal','Tinggi','Darurat') DEFAULT 'Normal',
  `catatan_admin` text,
  `estimasi_biaya` decimal(15,2) DEFAULT NULL,
  `admin_handler` int DEFAULT NULL,
  `tanggal_laporan` datetime DEFAULT CURRENT_TIMESTAMP,
  `tanggal_proses` datetime DEFAULT NULL,
  `tanggal_selesai` datetime DEFAULT NULL,
  `assigned_teknisi` int DEFAULT NULL,
  `bukti_perbaikan` varchar(255) DEFAULT NULL,
  `converted_to_maintenance` int DEFAULT NULL,
  PRIMARY KEY (`id_report`),
  KEY `kode_asset` (`kode_asset`),
  KEY `admin_handler` (`admin_handler`),
  KEY `idx_status` (`status_laporan`),
  KEY `idx_customer` (`id_customer`),
  KEY `idx_tanggal` (`tanggal_laporan`),
  KEY `idx_leak_status` (`status_laporan`),
  KEY `idx_leak_wilayah` (`wilayah`),
  KEY `idx_assigned_teknisi` (`assigned_teknisi`),
  KEY `idx_converted_to_maintenance` (`converted_to_maintenance`),
  CONSTRAINT `leak_reports_ibfk_1` FOREIGN KEY (`id_customer`) REFERENCES `customers` (`id_customer`),
  CONSTRAINT `leak_reports_ibfk_2` FOREIGN KEY (`kode_asset`) REFERENCES `assets` (`kode_asset`),
  CONSTRAINT `leak_reports_ibfk_3` FOREIGN KEY (`admin_handler`) REFERENCES `users` (`id_user`),
  CONSTRAINT `leak_reports_ibfk_4` FOREIGN KEY (`assigned_teknisi`) REFERENCES `users` (`id_user`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

-- Table structure for table `maintenance_history`
CREATE TABLE `maintenance_history` (
  `id_maintenance` int NOT NULL AUTO_INCREMENT,
  `id_asset` int NOT NULL,
  `tanggal_maintenance` date NOT NULL,
  `jenis_maintenance` enum('Rutin','Darurat','Perbaikan','Penggantian') NOT NULL,
  `deskripsi` text NOT NULL,
  `biaya` decimal(12,2) DEFAULT '0.00',
  `teknisi` varchar(100) NOT NULL,
  `status_selesai` enum('Dalam Proses','Sedang Dikerjakan','Menunggu Verifikasi','Selesai','Ditunda','Perlu Perbaikan Ulang') DEFAULT 'Dalam Proses',
  `foto_maintenance` varchar(255) DEFAULT NULL,
  `user_input` int DEFAULT NULL,
  `created_at` datetime DEFAULT CURRENT_TIMESTAMP,
  `from_leak_report` int DEFAULT NULL,
  `assigned_teknisi_id` int DEFAULT NULL,
  `bukti_selesai` varchar(255) DEFAULT NULL,
  `tanggal_mulai_kerja` datetime DEFAULT NULL,
  `verified_by` int DEFAULT NULL,
  `verified_at` datetime DEFAULT NULL,
  `verification_notes` text,
  PRIMARY KEY (`id_maintenance`),
  KEY `id_asset` (`id_asset`),
  KEY `from_leak_report` (`from_leak_report`),
  KEY `verified_by` (`verified_by`),
  KEY `idx_maintenance_status` (`status_selesai`),
  KEY `idx_maintenance_teknisi` (`assigned_teknisi_id`),
  CONSTRAINT `maintenance_history_ibfk_1` FOREIGN KEY (`id_asset`) REFERENCES `assets` (`id_asset`) ON DELETE CASCADE,
  CONSTRAINT `maintenance_history_ibfk_2` FOREIGN KEY (`assigned_teknisi_id`) REFERENCES `users` (`id_user`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

-- Table structure for table `maintenance_workflow`
CREATE TABLE `maintenance_workflow` (
  `id_workflow` int NOT NULL AUTO_INCREMENT,
  `id_report` int DEFAULT NULL,
  `id_maintenance` int DEFAULT NULL,
  `status_workflow` varchar(50) DEFAULT NULL,
  `assigned_teknisi` int DEFAULT NULL,
  `catatan` text,
  `created_at` datetime DEFAULT CURRENT_TIMESTAMP,
  `updated_by` int DEFAULT NULL,
  PRIMARY KEY (`id_workflow`),
  KEY `assigned_teknisi` (`assigned_teknisi`),
  KEY `updated_by` (`updated_by`),
  KEY `idx_workflow_report` (`id_report`),
  KEY `idx_workflow_maintenance` (`id_maintenance`),
  CONSTRAINT `maintenance_workflow_ibfk_1` FOREIGN KEY (`id_report`) REFERENCES `leak_reports` (`id_report`),
  CONSTRAINT `maintenance_workflow_ibfk_2` FOREIGN KEY (`id_maintenance`) REFERENCES `maintenance_history` (`id_maintenance`),
  CONSTRAINT `maintenance_workflow_ibfk_3` FOREIGN KEY (`assigned_teknisi`) REFERENCES `users` (`id_user`),
  CONSTRAINT `maintenance_workflow_ibfk_4` FOREIGN KEY (`updated_by`) REFERENCES `users` (`id_user`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

-- Table structure for table `notifications`
CREATE TABLE `notifications` (
  `id` int NOT NULL AUTO_INCREMENT,
  `type` varchar(50) NOT NULL,
  `title` varchar(200) NOT NULL,
  `message` text NOT NULL,
  `target_type` enum('customer','admin') NOT NULL,
  `target_id` int NOT NULL,
  `is_read` tinyint(1) DEFAULT '0',
  `created_at` datetime DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `idx_target` (`target_type`,`target_id`),
  KEY `idx_created` (`created_at`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

-- Table structure for table `qr_scans`
CREATE TABLE `qr_scans` (
  `id_scan` int NOT NULL AUTO_INCREMENT,
  `id_asset` int NOT NULL,
  `user_scanner` int NOT NULL,
  `tanggal_scan` datetime DEFAULT CURRENT_TIMESTAMP,
  `lokasi_scan` varchar(255) DEFAULT NULL,
  `catatan` text,
  PRIMARY KEY (`id_scan`),
  KEY `id_asset` (`id_asset`),
  KEY `user_scanner` (`user_scanner`),
  CONSTRAINT `qr_scans_ibfk_1` FOREIGN KEY (`id_asset`) REFERENCES `assets` (`id_asset`),
  CONSTRAINT `qr_scans_ibfk_2` FOREIGN KEY (`user_scanner`) REFERENCES `users` (`id_user`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

SET FOREIGN_KEY_CHECKS = 1;