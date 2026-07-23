-- Database: tk_nurusshobah
-- Project: Sistem Absensi Kelas TK Nurusshobah

CREATE DATABASE IF NOT EXISTS `tk_nurusshobah` DEFAULT CHARACTER SET utf8mb4 COLLATE utf8mb4_general_ci;
USE `tk_nurusshobah`;

-- 1. Tabel Users
CREATE TABLE IF NOT EXISTS `users` (
  `id` INT AUTO_INCREMENT PRIMARY KEY,
  `username` VARCHAR(50) NOT NULL UNIQUE,
  `password` VARCHAR(255) NOT NULL,
  `nama_lengkap` VARCHAR(100) NOT NULL,
  `role` ENUM('admin', 'guru') NOT NULL DEFAULT 'guru',
  `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- Data Akun Default (admin / admin123)
INSERT INTO `users` (`id`, `username`, `password`, `nama_lengkap`, `role`) VALUES
(1, 'admin', '$2y$10$iUsXQlC72xercExw6G6t3eqXVodZkZKrxbk5TS9R0xCR.5TqMlyk2', 'Administrator Utama', 'admin'),
(2, 'guru_a', '$2y$10$iUsXQlC72xercExw6G6t3eqXVodZkZKrxbk5TS9R0xCR.5TqMlyk2', 'Ibu Siti Aminah, S.Pd', 'guru'),
(3, 'guru_b', '$2y$10$iUsXQlC72xercExw6G6t3eqXVodZkZKrxbk5TS9R0xCR.5TqMlyk2', 'Ibu Nurhayati, S.Pd', 'guru')
ON DUPLICATE KEY UPDATE `id`=`id`;

-- 2. Tabel Kelas
CREATE TABLE IF NOT EXISTS `kelas` (
  `id` INT AUTO_INCREMENT PRIMARY KEY,
  `nama_kelas` VARCHAR(50) NOT NULL,
  `kelompok` ENUM('A', 'B') NOT NULL,
  `tahun_ajaran` VARCHAR(20) NOT NULL,
  `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- Data Kelas Sampel
INSERT INTO `kelas` (`id`, `nama_kelas`, `kelompok`, `tahun_ajaran`) VALUES
(1, 'Kelompok A - Bintang', 'A', '2025/2026'),
(2, 'Kelompok A - Bulan', 'A', '2025/2026'),
(3, 'Kelompok B - Matahari', 'B', '2025/2026'),
(4, 'Kelompok B - Pelangi', 'B', '2025/2026')
ON DUPLICATE KEY UPDATE `id`=`id`;

-- 3. Tabel Siswa
CREATE TABLE IF NOT EXISTS `siswa` (
  `id` INT AUTO_INCREMENT PRIMARY KEY,
  `nis` VARCHAR(20) NOT NULL UNIQUE,
  `nama_siswa` VARCHAR(100) NOT NULL,
  `jenis_kelamin` ENUM('L', 'P') NOT NULL,
  `id_kelas` INT NOT NULL,
  `status` ENUM('aktif', 'alumni') DEFAULT 'aktif',
  `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  FOREIGN KEY (`id_kelas`) REFERENCES `kelas`(`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- Data Siswa Sampel
INSERT INTO `siswa` (`id`, `nis`, `nama_siswa`, `jenis_kelamin`, `id_kelas`, `status`) VALUES
(1, '2025001', 'Ahmad Zaki Al-Faris', 'L', 1, 'aktif'),
(2, '2025002', 'Aisyah Humaira', 'P', 1, 'aktif'),
(3, '2025003', 'Bilal Ramadhan', 'L', 1, 'aktif'),
(4, '2025004', 'Citra Kirana', 'P', 1, 'aktif'),
(5, '2025005', 'Daffa Ibnu Hafiz', 'L', 1, 'aktif'),
(6, '2025006', 'Elsa Putri', 'P', 2, 'aktif'),
(7, '2025007', 'Faris Abdillah', 'L', 2, 'aktif'),
(8, '2025008', 'Gisella Anastasya', 'P', 2, 'aktif'),
(9, '2025009', 'Hasan Al-Banna', 'L', 3, 'aktif'),
(10, '2025010', 'Indah Permata', 'P', 3, 'aktif')
ON DUPLICATE KEY UPDATE `id`=`id`;

-- 4. Tabel Absensi
CREATE TABLE IF NOT EXISTS `absensi` (
  `id` INT AUTO_INCREMENT PRIMARY KEY,
  `id_siswa` INT NOT NULL,
  `tanggal` DATE NOT NULL,
  `status` ENUM('hadir', 'sakit', 'izin', 'alpa') NOT NULL DEFAULT 'hadir',
  `keterangan` VARCHAR(255) DEFAULT NULL,
  `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  UNIQUE KEY `unique_absensi` (`id_siswa`, `tanggal`),
  FOREIGN KEY (`id_siswa`) REFERENCES `siswa`(`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- Sample Absensi Hari Ini
INSERT INTO `absensi` (`id_siswa`, `tanggal`, `status`, `keterangan`) VALUES
(1, CURDATE(), 'hadir', 'Hadir tepat waktu'),
(2, CURDATE(), 'hadir', 'Hadir tepat waktu'),
(3, CURDATE(), 'sakit', 'Demam ringan'),
(4, CURDATE(), 'hadir', 'Hadir tepat waktu'),
(5, CURDATE(), 'izin', 'Acara keluarga'),
(6, CURDATE(), 'hadir', 'Hadir tepat waktu'),
(7, CURDATE(), 'hadir', 'Hadir tepat waktu'),
(8, CURDATE(), 'hadir', 'Hadir tepat waktu')
ON DUPLICATE KEY UPDATE `status`=VALUES(`status`), `keterangan`=VALUES(`keterangan`);
