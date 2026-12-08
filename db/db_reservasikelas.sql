-- phpMyAdmin SQL Dump
-- version 5.2.3
-- https://www.phpmyadmin.net/
--
-- Host: localhost:3306
-- Generation Time: Dec 07, 2026 at 07:52 AM
-- Server version: 8.4.3
-- PHP Version: 8.3.33

SET SQL_MODE = "NO_AUTO_VALUE_ON_ZERO";
START TRANSACTION;
SET time_zone = "+00:00";


/*!40101 SET @OLD_CHARACTER_SET_CLIENT=@@CHARACTER_SET_CLIENT */;
/*!40101 SET @OLD_CHARACTER_SET_RESULTS=@@CHARACTER_SET_RESULTS */;
/*!40101 SET @OLD_COLLATION_CONNECTION=@@COLLATION_CONNECTION */;
/*!40101 SET NAMES utf8mb4 */;

--
-- Database: `db_reservasikelas`
--

-- --------------------------------------------------------

--
-- Table structure for table `password_reset_tokens`
--

CREATE TABLE `password_reset_tokens` (
  `id_pengguna` int NOT NULL,
  `token_hash` char(64) NOT NULL,
  `expires_at` datetime NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

-- --------------------------------------------------------

--
-- Table structure for table `pengguna`
--

CREATE TABLE `pengguna` (
  `id_pengguna` int NOT NULL,
  `nim` varchar(20) NOT NULL,
  `nama` varchar(100) NOT NULL,
  `username` varchar(100) NOT NULL,
  `email` varchar(254) DEFAULT NULL,
  `password` varchar(255) NOT NULL,
  `kelas` varchar(20) NOT NULL,
  `role` enum('admin','mahasiswa') NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

--
-- Dumping data for table `pengguna`
--

INSERT INTO `pengguna` (`id_pengguna`, `nim`, `nama`, `username`, `email`, `password`, `kelas`, `role`) VALUES
(1, '', 'admin', 'admin', NULL, '$2y$12$LTDZO.E8JAX.eQpH.fUxLumZNjhbh6d3TPadc227f25yVCZuSDABm', '', 'admin'),
(4, '3312', 'wad', 'wad', 'asd@gmail.com', '$2y$10$9/PgAAIuP1kMeQBbVEOEO.sYYyW/VZmLnkxQmr73rKl9JM9NiTpCO', 'ti', 'mahasiswa');

-- --------------------------------------------------------

--
-- Table structure for table `reservasi`
--

CREATE TABLE `reservasi` (
  `id_reservasi` int NOT NULL,
  `id_ruang` int NOT NULL,
  `id_pengguna` int NOT NULL,
  `tanggal` date NOT NULL,
  `jam_mulai` time NOT NULL,
  `jam_selesai` time NOT NULL,
  `keperluan` varchar(200) NOT NULL,
  `status` enum('diajukan','disetujui','ditolak','batal','selesai') NOT NULL DEFAULT 'diajukan',
  `dibuat_pada` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

--
-- Dumping data for table `reservasi`
--

INSERT INTO `reservasi` (`id_reservasi`, `id_ruang`, `id_pengguna`, `tanggal`, `jam_mulai`, `jam_selesai`, `keperluan`, `status`, `dibuat_pada`) VALUES
(1, 1, 4, '2026-11-28', '14:00:00', '16:00:00', 'DUMMY - Rapat organisasi', 'disetujui', '2026-11-28 06:27:36'),
(2, 2, 4, '2026-11-28', '16:00:00', '17:00:00', 'DUMMY - Praktikum pemrograman', 'ditolak', '2026-11-28 06:27:36'),
(3, 3, 4, '2026-11-29', '09:00:00', '11:00:00', 'DUMMY - Diskusi kelompok', 'ditolak', '2026-11-28 06:27:36'),
(4, 4, 4, '2026-11-27', '10:00:00', '11:00:00', 'DUMMY - Presentasi selesai', 'disetujui', '2026-11-28 06:27:36'),
(5, 3, 4, '2026-11-30', '13:00:00', '14:00:00', 'DUMMY - Pengajuan ditolak', 'disetujui', '2026-11-28 06:27:36');

-- --------------------------------------------------------

--
-- Table structure for table `ruang`
--

CREATE TABLE `ruang` (
  `id_ruang` int NOT NULL,
  `nama_ruang` varchar(100) NOT NULL,
  `lokasi` varchar(100) NOT NULL,
  `kapasitas` int NOT NULL,
  `status_aktif` tinyint(1) NOT NULL,
  `dihapus_pada` datetime DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

--
-- Dumping data for table `ruang`
--

INSERT INTO `ruang` (`id_ruang`, `nama_ruang`, `lokasi`, `kapasitas`, `status_aktif`, `dihapus_pada`) VALUES
(1, 'DUMMY - Ruang A101', 'Gedung A Lt.1', 35, 1, NULL),
(2, 'DUMMY - Lab Komputer A201', 'Gedung A Lt.2', 30, 1, NULL),
(3, 'DUMMY - Ruang B202', 'Gedung B Lt.2', 50, 1, NULL),
(4, 'DUMMY - Ruang C301', 'Gedung C Lt.3', 25, 1, NULL),
(8, 'asdasd', '1231', 12312, 1, NULL);

--
-- Indexes for dumped tables
--

--
-- Indexes for table `password_reset_tokens`
--
ALTER TABLE `password_reset_tokens`
  ADD PRIMARY KEY (`id_pengguna`),
  ADD UNIQUE KEY `uq_password_reset_token_hash` (`token_hash`),
  ADD KEY `idx_password_reset_expires_at` (`expires_at`);

--
-- Indexes for table `pengguna`
--
ALTER TABLE `pengguna`
  ADD PRIMARY KEY (`id_pengguna`),
  ADD UNIQUE KEY `username` (`username`),
  ADD UNIQUE KEY `uq_pengguna_nim` (`nim`),
  ADD UNIQUE KEY `uq_pengguna_email` (`email`);

--
-- Indexes for table `reservasi`
--
ALTER TABLE `reservasi`
  ADD PRIMARY KEY (`id_reservasi`),
  ADD KEY `fk_reservasi_ruang` (`id_ruang`),
  ADD KEY `fk_reservasi_pengguna` (`id_pengguna`);

--
-- Indexes for table `ruang`
--
ALTER TABLE `ruang`
  ADD PRIMARY KEY (`id_ruang`);

--
-- AUTO_INCREMENT for dumped tables
--

--
-- AUTO_INCREMENT for table `pengguna`
--
ALTER TABLE `pengguna`
  MODIFY `id_pengguna` int NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=12;

--
-- AUTO_INCREMENT for table `reservasi`
--
ALTER TABLE `reservasi`
  MODIFY `id_reservasi` int NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=10;

--
-- AUTO_INCREMENT for table `ruang`
--
ALTER TABLE `ruang`
  MODIFY `id_ruang` int NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=9;

--
-- Constraints for dumped tables
--

--
-- Constraints for table `password_reset_tokens`
--
ALTER TABLE `password_reset_tokens`
  ADD CONSTRAINT `fk_password_reset_pengguna` FOREIGN KEY (`id_pengguna`) REFERENCES `pengguna` (`id_pengguna`) ON DELETE CASCADE;

--
-- Constraints for table `reservasi`
--
ALTER TABLE `reservasi`
  ADD CONSTRAINT `fk_reservasi_pengguna` FOREIGN KEY (`id_pengguna`) REFERENCES `pengguna` (`id_pengguna`),
  ADD CONSTRAINT `fk_reservasi_ruang` FOREIGN KEY (`id_ruang`) REFERENCES `ruang` (`id_ruang`);
COMMIT;

/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;
