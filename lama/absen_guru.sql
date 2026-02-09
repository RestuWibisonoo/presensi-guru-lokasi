-- phpMyAdmin SQL Dump
-- version 5.2.1
-- https://www.phpmyadmin.net/
--
-- Host: 127.0.0.1
-- Generation Time: Jan 11, 2026 at 03:46 AM
-- Server version: 10.4.32-MariaDB
-- PHP Version: 8.2.12

SET SQL_MODE = "NO_AUTO_VALUE_ON_ZERO";
START TRANSACTION;
SET time_zone = "+00:00";


/*!40101 SET @OLD_CHARACTER_SET_CLIENT=@@CHARACTER_SET_CLIENT */;
/*!40101 SET @OLD_CHARACTER_SET_RESULTS=@@CHARACTER_SET_RESULTS */;
/*!40101 SET @OLD_COLLATION_CONNECTION=@@COLLATION_CONNECTION */;
/*!40101 SET NAMES utf8mb4 */;

--
-- Database: `guru`
--

-- --------------------------------------------------------

--
-- Table structure for table `absensi`
--

CREATE TABLE `absensi` (
  `id_absensi` int(11) NOT NULL,
  `id_jadwal` int(11) NOT NULL,
  `tanggal` date NOT NULL,
  `waktu_scan` time NOT NULL,
  `status` enum('Hadir','Telat','Alpha') NOT NULL,
  `latitude` decimal(10,8) DEFAULT NULL,
  `longitude` decimal(11,8) DEFAULT NULL,
  `jarak_meter` decimal(10,2) DEFAULT NULL,
  `lokasi_valid` enum('valid','invalid','no_gps') DEFAULT 'no_gps'
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `absensi`
--

INSERT INTO `absensi` (`id_absensi`, `id_jadwal`, `tanggal`, `waktu_scan`, `status`, `latitude`, `longitude`, `jarak_meter`, `lokasi_valid`) VALUES
(1, 149, '2026-01-07', '21:15:00', 'Alpha', NULL, NULL, NULL, 'no_gps'),
(2, 150, '2026-01-07', '22:11:00', 'Alpha', NULL, NULL, NULL, 'no_gps'),
(3, 151, '2026-01-08', '17:01:23', 'Hadir', -6.13921250, 106.99993100, 6.69, 'valid'),
(4, 153, '2026-01-08', '17:06:00', 'Alpha', NULL, NULL, NULL, 'no_gps'),
(5, 152, '2026-01-08', '18:53:00', 'Alpha', NULL, NULL, NULL, 'no_gps'),
(6, 154, '2026-01-08', '19:52:33', 'Telat', -6.13921260, 106.99993090, 6.69, 'valid'),
(7, 155, '2026-01-08', '20:42:01', 'Hadir', -6.13921280, 106.99992890, 6.84, 'valid');

-- --------------------------------------------------------

--
-- Table structure for table `jadwal`
--

CREATE TABLE `jadwal` (
  `id_jadwal` int(11) NOT NULL,
  `id_guru` int(11) NOT NULL,
  `id_ruangan` int(11) NOT NULL,
  `hari` enum('Senin','Selasa','Rabu','Kamis','Jumat','Sabtu') NOT NULL,
  `jam_mulai` time NOT NULL,
  `jam_selesai` time NOT NULL,
  `mapel` varchar(100) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `jadwal`
--

INSERT INTO `jadwal` (`id_jadwal`, `id_guru`, `id_ruangan`, `hari`, `jam_mulai`, `jam_selesai`, `mapel`) VALUES
(75, 12, 23, 'Sabtu', '15:50:00', '17:00:00', 'Mapel 10'),
(76, 34, 17, 'Sabtu', '13:00:00', '14:10:00', 'Mapel 7'),
(77, 31, 19, 'Sabtu', '15:50:00', '17:00:00', 'Mapel 9'),
(78, 33, 19, 'Sabtu', '14:10:00', '15:20:00', 'Mapel 6'),
(79, 9, 27, 'Sabtu', '13:00:00', '14:10:00', 'Mapel 9'),
(80, 9, 28, 'Sabtu', '15:50:00', '17:00:00', 'Mapel 9'),
(81, 9, 27, 'Sabtu', '13:00:00', '14:10:00', 'Mapel 1'),
(82, 29, 24, 'Sabtu', '13:00:00', '14:10:00', 'Mapel 10'),
(83, 33, 28, 'Sabtu', '15:50:00', '17:00:00', 'Mapel 3'),
(84, 5, 24, 'Sabtu', '15:50:00', '17:00:00', 'Mapel 3'),
(85, 29, 21, 'Sabtu', '13:00:00', '14:10:00', 'Mapel 9'),
(86, 30, 21, 'Sabtu', '15:50:00', '17:00:00', 'Mapel 10'),
(87, 22, 28, 'Sabtu', '14:10:00', '15:20:00', 'Mapel 1'),
(88, 27, 27, 'Sabtu', '13:00:00', '14:10:00', 'Mapel 8'),
(89, 30, 26, 'Sabtu', '14:10:00', '15:20:00', 'Mapel 2'),
(90, 11, 24, 'Sabtu', '15:50:00', '17:00:00', 'Mapel 8'),
(91, 33, 25, 'Sabtu', '14:10:00', '15:20:00', 'Mapel 7'),
(92, 23, 28, 'Sabtu', '15:50:00', '17:00:00', 'Mapel 6'),
(93, 21, 21, 'Sabtu', '13:00:00', '14:10:00', 'Mapel 10'),
(94, 30, 28, 'Sabtu', '15:50:00', '17:00:00', 'Mapel 9'),
(95, 7, 26, 'Sabtu', '15:50:00', '17:00:00', 'Mapel 2'),
(96, 10, 23, 'Sabtu', '14:10:00', '15:20:00', 'Mapel 1'),
(97, 35, 28, 'Sabtu', '15:50:00', '17:00:00', 'Mapel 8'),
(98, 25, 18, 'Sabtu', '14:10:00', '15:20:00', 'Mapel 3'),
(99, 1, 25, 'Sabtu', '14:10:00', '15:20:00', 'Mapel 2'),
(100, 29, 24, 'Sabtu', '14:10:00', '15:20:00', 'Mapel 3'),
(101, 17, 26, 'Sabtu', '15:50:00', '17:00:00', 'Mapel 5'),
(102, 3, 21, 'Sabtu', '15:50:00', '17:00:00', 'Mapel 9'),
(103, 12, 17, 'Sabtu', '13:00:00', '14:10:00', 'Mapel 8'),
(104, 8, 20, 'Sabtu', '13:00:00', '14:10:00', 'Mapel 3'),
(105, 30, 18, 'Sabtu', '14:10:00', '15:20:00', 'Mapel 2'),
(106, 31, 19, 'Sabtu', '13:00:00', '14:10:00', 'Mapel 7'),
(107, 10, 27, 'Sabtu', '14:10:00', '15:20:00', 'Mapel 2'),
(108, 4, 18, 'Sabtu', '13:00:00', '14:10:00', 'Mapel 2'),
(109, 7, 27, 'Sabtu', '15:50:00', '17:00:00', 'Mapel 8'),
(110, 8, 17, 'Sabtu', '13:00:00', '14:10:00', 'Mapel 10'),
(111, 12, 28, 'Sabtu', '14:10:00', '15:20:00', 'Mapel 2'),
(112, 10, 17, 'Sabtu', '15:50:00', '17:00:00', 'Mapel 5'),
(113, 18, 27, 'Sabtu', '14:10:00', '15:20:00', 'Mapel 6'),
(138, 7, 16, 'Sabtu', '06:00:00', '08:01:00', 'TIK'),
(139, 9, 17, 'Sabtu', '07:00:00', '07:40:00', 'PAI'),
(140, 21, 20, 'Sabtu', '07:48:00', '09:00:00', 'TKJ'),
(141, 7, 17, 'Sabtu', '08:09:00', '08:10:00', 'tik'),
(142, 5, 21, 'Sabtu', '14:20:00', '15:50:00', 'Tik'),
(143, 7, 16, 'Sabtu', '01:00:00', '01:13:00', 'tik'),
(144, 7, 16, 'Sabtu', '01:14:00', '02:13:00', 'Komputer'),
(145, 7, 16, 'Sabtu', '03:00:00', '04:00:00', 'Mtk'),
(146, 7, 26, 'Senin', '13:16:00', '13:20:00', 'mtk'),
(147, 7, 17, 'Senin', '13:31:00', '13:35:00', 'mtk'),
(148, 7, 16, 'Selasa', '19:45:00', '19:50:00', 'mtk'),
(149, 7, 25, 'Rabu', '21:09:00', '21:15:00', 'mtk'),
(150, 29, 17, 'Rabu', '21:10:00', '22:11:00', 'mtk'),
(151, 7, 16, 'Kamis', '16:52:00', '17:53:00', 'mtk'),
(152, 7, 17, 'Kamis', '17:57:00', '18:53:00', 'mtk'),
(153, 21, 18, 'Kamis', '17:03:00', '17:06:00', 'imfo'),
(154, 7, 16, 'Kamis', '19:32:00', '20:33:00', 'mtk'),
(155, 7, 16, 'Kamis', '20:39:00', '21:40:00', 'mtk');

-- --------------------------------------------------------

--
-- Table structure for table `lokasi_ruangan`
--

CREATE TABLE `lokasi_ruangan` (
  `id_lokasi` int(11) NOT NULL,
  `id_ruangan` int(11) NOT NULL,
  `latitude` decimal(10,8) NOT NULL,
  `longitude` decimal(11,8) NOT NULL,
  `radius_meter` int(11) DEFAULT 50,
  `tanggal_dibuat` timestamp NOT NULL DEFAULT current_timestamp(),
  `status` enum('active','inactive') DEFAULT 'active'
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `lokasi_ruangan`
--

INSERT INTO `lokasi_ruangan` (`id_lokasi`, `id_ruangan`, `latitude`, `longitude`, `radius_meter`, `tanggal_dibuat`, `status`) VALUES
(5, 16, -6.13912537, 107.00059712, 50, '2025-12-05 17:43:58', 'inactive'),
(6, 16, -6.13912537, 107.00059712, 50, '2025-12-05 17:43:59', 'inactive'),
(7, 16, -6.13912537, 107.00059712, 50, '2025-12-05 17:44:01', 'inactive'),
(8, 16, -6.13912537, 107.00059712, 50, '2025-12-05 17:44:03', 'inactive'),
(9, 16, -6.13912537, 107.00059712, 50, '2025-12-05 17:44:04', 'inactive'),
(10, 16, -6.13912537, 107.00059712, 50, '2025-12-05 17:44:06', 'inactive'),
(11, 16, -6.13912537, 107.00059712, 50, '2025-12-05 17:44:07', 'inactive'),
(12, 16, -6.13912537, 107.00059712, 50, '2025-12-05 17:44:09', 'inactive'),
(13, 16, -6.13912537, 107.00059712, 50, '2025-12-05 17:44:11', 'inactive'),
(14, 16, -6.13912537, 107.00059712, 50, '2025-12-05 17:44:12', 'inactive'),
(15, 16, -6.13912537, 107.00059712, 50, '2025-12-05 17:44:14', 'inactive'),
(16, 16, -6.13912537, 107.00059712, 50, '2025-12-05 17:44:15', 'inactive'),
(17, 16, -6.13912537, 107.00059712, 50, '2025-12-05 17:44:17', 'inactive'),
(18, 16, -6.13912537, 107.00059712, 50, '2025-12-05 17:44:19', 'inactive'),
(19, 16, -6.13912537, 107.00059712, 50, '2025-12-05 17:44:20', 'inactive'),
(20, 16, -6.13912537, 107.00059712, 50, '2025-12-05 17:44:22', 'inactive'),
(21, 16, -6.13912537, 107.00059712, 50, '2025-12-05 17:44:23', 'inactive'),
(22, 16, -6.13912537, 107.00059712, 50, '2025-12-05 17:44:25', 'inactive'),
(23, 16, -6.13912537, 107.00059712, 50, '2025-12-05 17:44:27', 'inactive'),
(24, 16, -6.13912537, 107.00059712, 50, '2025-12-05 17:44:28', 'inactive'),
(25, 16, -6.13912537, 107.00059712, 50, '2025-12-05 17:44:30', 'inactive'),
(26, 16, -6.13912537, 107.00059712, 50, '2025-12-05 17:44:31', 'inactive'),
(27, 16, -6.13912537, 107.00059712, 50, '2025-12-05 17:44:33', 'inactive'),
(28, 16, -6.13912537, 107.00059712, 50, '2025-12-05 17:44:34', 'inactive'),
(29, 16, -6.13912537, 107.00059712, 50, '2025-12-05 17:44:36', 'inactive'),
(30, 16, -6.13912537, 107.00059712, 50, '2025-12-05 17:44:38', 'inactive'),
(31, 16, -6.13912537, 107.00059712, 50, '2025-12-05 17:44:39', 'inactive'),
(32, 16, -6.13915737, 107.00000703, 50, '2025-12-05 17:59:36', 'inactive'),
(33, 16, -6.13915737, 107.00000703, 50, '2025-12-05 17:59:38', 'inactive'),
(34, 16, -6.13915737, 107.00000703, 50, '2025-12-05 17:59:39', 'inactive'),
(35, 16, -6.13915737, 107.00000703, 50, '2025-12-05 17:59:41', 'inactive'),
(36, 16, -6.13915737, 107.00000703, 50, '2025-12-05 17:59:42', 'inactive'),
(37, 16, -6.13915737, 107.00000703, 50, '2025-12-05 17:59:44', 'inactive'),
(38, 16, -6.13915737, 107.00000703, 50, '2025-12-05 17:59:45', 'inactive'),
(39, 16, -6.13915737, 107.00000703, 50, '2025-12-05 17:59:48', 'inactive'),
(40, 16, -6.13915737, 107.00000703, 50, '2025-12-05 17:59:49', 'inactive'),
(41, 16, -6.13915737, 107.00000703, 50, '2025-12-05 17:59:51', 'inactive'),
(42, 16, -6.13915737, 107.00000703, 50, '2025-12-05 17:59:52', 'inactive'),
(43, 16, -6.13905942, 107.00151583, 30, '2025-12-05 18:14:39', 'inactive'),
(44, 16, -6.13905942, 107.00151583, 30, '2025-12-05 18:14:40', 'inactive'),
(45, 16, -6.13905942, 107.00151583, 30, '2025-12-05 18:14:42', 'inactive'),
(46, 16, -6.13905942, 107.00151583, 30, '2025-12-05 18:14:43', 'inactive'),
(47, 16, -6.13905942, 107.00151583, 30, '2025-12-05 18:14:45', 'inactive'),
(48, 16, -6.13905942, 107.00151583, 30, '2025-12-05 18:14:47', 'inactive'),
(49, 16, -6.13939510, 107.00593778, 30, '2025-12-05 20:04:25', 'inactive'),
(50, 16, -6.13939510, 107.00593778, 30, '2025-12-05 20:04:27', 'inactive'),
(51, 16, -6.13939510, 107.00593778, 30, '2025-12-05 20:04:28', 'inactive'),
(52, 16, -6.13939510, 107.00593778, 30, '2025-12-05 20:04:30', 'inactive'),
(53, 16, -6.13960439, 107.00715780, 30, '2025-12-05 23:44:20', 'inactive'),
(54, 16, -6.13925250, 106.99997620, 30, '2025-12-05 23:45:20', 'active'),
(55, 17, -6.20860484, 106.84347868, 50, '2026-01-08 13:05:27', 'active');

-- --------------------------------------------------------

--
-- Table structure for table `pengaturan`
--

CREATE TABLE `pengaturan` (
  `id` int(11) NOT NULL,
  `nama_sekolah` varchar(255) DEFAULT 'Nama Sekolah Anda',
  `logo` varchar(255) DEFAULT 'logo.png',
  `zona_waktu` enum('Asia/Jakarta','Asia/Makassar','Asia/Jayapura') DEFAULT 'Asia/Jakarta'
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `pengaturan`
--

INSERT INTO `pengaturan` (`id`, `nama_sekolah`, `logo`, `zona_waktu`) VALUES
(1, 'ASOFA SCHOOL', 'logo_1768088684.png', 'Asia/Jayapura');

-- --------------------------------------------------------

--
-- Table structure for table `ruangan`
--

CREATE TABLE `ruangan` (
  `id_ruangan` int(11) NOT NULL,
  `nama_ruangan` varchar(50) NOT NULL,
  `kode_qr` varchar(50) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `ruangan`
--

INSERT INTO `ruangan` (`id_ruangan`, `nama_ruangan`, `kode_qr`) VALUES
(16, '10 TKJ-1', 'hQzIwpKaKlFvbUrNSCdwjDgYfLzQpTfCxRjNBZsOMyoEktA'),
(17, '10 TKJ-2', 'tFzPmaGHnVxLcYsDqOuSwIpkRjWnTzKfJYhQeCVoZbUuNlM'),
(18, '10 TKR-1', 'aObjKzPrWvYcQdZExLwFfHtCvXhNpuJkTmOgRnBsySAlIiV'),
(19, '10 TKR-2', 'SdeCrmHYjFwbTGlqKNanVspAkzXhufVLOPrQeDjiWycUzHtM'),
(20, '11 TKJ-1', 'GqjFWaKHzsImuTbOxjYRZfUlVQwEnkNACpLrSyvtcPdLhWb'),
(21, '11 TKJ-2', 'OnrYwqHJViTzDgSxWmtpZRsoQFaLkKNbIElUCjuFvYhPcaM'),
(23, '11 TKR-1', 'UkVqHbdCjOmTlxFNyYwZAReKiWpzLsJtnrSvQGfBoPChmVdU'),
(24, '11 TKR-2', 'bqLVUjftnxrGNdwmKZpAcyFJzYsWlHRvSukXiTgOQePjDoI'),
(25, '12 TKJ-1', 'GcfDpWJgKTzsbUNLwrhVQtkYxFmzSlpaCXioYvAeMnhjBvZ'),
(26, '12 TKJ-3', 'OqhpxSvmIbDctALyTezJkRnrFiWQuoYjGZlKwVNsPfUuXbH'),
(27, '12 TKJ-2', 'rPLtRdmqCbNaVzTHfGocXYiKwMnWpZuLhJjEpsQvSyFUIoA'),
(28, '12 TKR-1', 'hQGiRKmzDByWNkPjuTeqxZLfUzYoCvLrHjpTsJwFvXkSNiM'),
(29, '12 TKR-2', 'wjDgYfLzQpTfCxRjNBZsOMyoEktAtFzPmaGHnVxLcYsDqO');

-- --------------------------------------------------------

--
-- Table structure for table `users`
--

CREATE TABLE `users` (
  `id` int(11) NOT NULL,
  `username` varchar(50) NOT NULL,
  `password` varchar(255) NOT NULL,
  `nama_lengkap` varchar(100) NOT NULL,
  `role` enum('admin','guru') NOT NULL DEFAULT 'guru'
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `users`
--

INSERT INTO `users` (`id`, `username`, `password`, `nama_lengkap`, `role`) VALUES
(1, 'admin', '0192023a7bbd73250516f069df18b500', 'Administrator', 'admin'),
(2, 'munawaroh', '3836888ccb95ffab096b5c463b4164c6', 'Munawaroh, S.Pd.I', 'admin'),
(3, 'merlin', '3836888ccb95ffab096b5c463b4164c6', 'Merlin da Muhrim, S.Pd, Gr.', 'guru'),
(4, 'syarifah', '3836888ccb95ffab096b5c463b4164c6', 'Syarifah Nurazkiyah, S.Kom, Gr.', 'guru'),
(5, 'ali', '3836888ccb95ffab096b5c463b4164c6', 'Saidina Ali', 'guru'),
(6, 'fahrid', '3836888ccb95ffab096b5c463b4164c6', 'Fahrid, S.Pd, Gr.', 'guru'),
(7, 'solah', '3836888ccb95ffab096b5c463b4164c6', 'Solahudin Al Ayubih, S.Kom, Gr.', 'guru'),
(8, 'tuti', '3836888ccb95ffab096b5c463b4164c6', 'Tuti Alawiyah, SHI', 'guru'),
(9, 'iif', '3836888ccb95ffab096b5c463b4164c6', 'H. Iif Syarif Busthomy, Lc', 'guru'),
(10, 'arifin', '3836888ccb95ffab096b5c463b4164c6', 'Sofyan Arifin, S.Pd.I, Gr.', 'guru'),
(11, 'reny', '3836888ccb95ffab096b5c463b4164c6', 'Reny Widiyawati, S.Pd, Gr.', 'guru'),
(12, 'subarkah', '3836888ccb95ffab096b5c463b4164c6', 'Subarkah, S.Kom, Gr.', 'guru'),
(13, 'taufik', '3836888ccb95ffab096b5c463b4164c6', 'Taufik Hidayat, ST', 'guru'),
(14, 'erna', '3836888ccb95ffab096b5c463b4164c6', 'Erna Pebriana, S.Pd, Gr.', 'guru'),
(15, 'seha', '3836888ccb95ffab096b5c463b4164c6', 'Siti Nurseha Fauziah, S.Pd, Gr.', 'guru'),
(16, 'rosma', '3836888ccb95ffab096b5c463b4164c6', 'Rosmaliawati, S.Pd.', 'guru'),
(17, 'diah', '3836888ccb95ffab096b5c463b4164c6', 'Diah Wahyuningrum, S.Pd, Gr.', 'guru'),
(18, 'syamsu', '3836888ccb95ffab096b5c463b4164c6', 'Syamsu Dana, S.Pd.', 'guru'),
(19, 'umar', '3836888ccb95ffab096b5c463b4164c6', 'Umar Husein, S.Pd.I.', 'guru'),
(20, 'kokom', '3836888ccb95ffab096b5c463b4164c6', 'Hj. Komariah, SHI', 'guru'),
(21, 'rifky', '3836888ccb95ffab096b5c463b4164c6', 'M Rifky, S.Kom, Gr.', 'guru'),
(22, 'ahmad', '3836888ccb95ffab096b5c463b4164c6', 'Ahmad Falihudin, S.Pd.I', 'guru'),
(23, 'ichsan', '3836888ccb95ffab096b5c463b4164c6', 'Mochamad Ali Ichsan, S.Pd, Gr.', 'guru'),
(24, 'nurul', '3836888ccb95ffab096b5c463b4164c6', 'Nurul Asyifah, S.Kom.', 'guru'),
(25, 'abid', '3836888ccb95ffab096b5c463b4164c6', 'Ahmad Abid, A.Md', 'guru'),
(27, 'Iwan', '3836888ccb95ffab096b5c463b4164c6', 'Iwan Setiawan, S.Pd', 'guru'),
(28, 'Eka', '3836888ccb95ffab096b5c463b4164c6', 'Eka Maulana Habibi, S.T', 'guru'),
(29, 'Aziz', '3836888ccb95ffab096b5c463b4164c6', 'Abdul Aziz. HM. S.Pd.I', 'guru'),
(30, 'agus', '3836888ccb95ffab096b5c463b4164c6', 'Agus Rifai, S.Pd, Gr.', 'guru'),
(31, 'anggun', '3836888ccb95ffab096b5c463b4164c6', 'Anggun Novitasari, S.Pd', 'guru'),
(32, 'eva', '3836888ccb95ffab096b5c463b4164c6', 'Eva Yulianti', 'guru'),
(33, 'liska', '3836888ccb95ffab096b5c463b4164c6', 'Liska Diah Mastury', 'guru'),
(34, 'indri', '3836888ccb95ffab096b5c463b4164c6', 'Mega Indriati', 'guru'),
(35, 'saiful', '3836888ccb95ffab096b5c463b4164c6', 'Saiful Bahri, S.Pd', 'guru');

--
-- Indexes for dumped tables
--

--
-- Indexes for table `absensi`
--
ALTER TABLE `absensi`
  ADD PRIMARY KEY (`id_absensi`),
  ADD KEY `id_jadwal` (`id_jadwal`);

--
-- Indexes for table `jadwal`
--
ALTER TABLE `jadwal`
  ADD PRIMARY KEY (`id_jadwal`),
  ADD KEY `id_guru` (`id_guru`),
  ADD KEY `id_ruangan` (`id_ruangan`);

--
-- Indexes for table `lokasi_ruangan`
--
ALTER TABLE `lokasi_ruangan`
  ADD PRIMARY KEY (`id_lokasi`),
  ADD KEY `id_ruangan` (`id_ruangan`);

--
-- Indexes for table `pengaturan`
--
ALTER TABLE `pengaturan`
  ADD PRIMARY KEY (`id`);

--
-- Indexes for table `ruangan`
--
ALTER TABLE `ruangan`
  ADD PRIMARY KEY (`id_ruangan`),
  ADD UNIQUE KEY `kode_qr` (`kode_qr`);

--
-- Indexes for table `users`
--
ALTER TABLE `users`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `username` (`username`);

--
-- AUTO_INCREMENT for dumped tables
--

--
-- AUTO_INCREMENT for table `absensi`
--
ALTER TABLE `absensi`
  MODIFY `id_absensi` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=8;

--
-- AUTO_INCREMENT for table `jadwal`
--
ALTER TABLE `jadwal`
  MODIFY `id_jadwal` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=156;

--
-- AUTO_INCREMENT for table `lokasi_ruangan`
--
ALTER TABLE `lokasi_ruangan`
  MODIFY `id_lokasi` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=56;

--
-- AUTO_INCREMENT for table `pengaturan`
--
ALTER TABLE `pengaturan`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=2;

--
-- AUTO_INCREMENT for table `ruangan`
--
ALTER TABLE `ruangan`
  MODIFY `id_ruangan` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=30;

--
-- AUTO_INCREMENT for table `users`
--
ALTER TABLE `users`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=36;

--
-- Constraints for dumped tables
--

--
-- Constraints for table `absensi`
--
ALTER TABLE `absensi`
  ADD CONSTRAINT `absensi_ibfk_1` FOREIGN KEY (`id_jadwal`) REFERENCES `jadwal` (`id_jadwal`) ON DELETE CASCADE;

--
-- Constraints for table `jadwal`
--
ALTER TABLE `jadwal`
  ADD CONSTRAINT `jadwal_ibfk_1` FOREIGN KEY (`id_guru`) REFERENCES `users` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `jadwal_ibfk_2` FOREIGN KEY (`id_ruangan`) REFERENCES `ruangan` (`id_ruangan`) ON DELETE CASCADE;

--
-- Constraints for table `lokasi_ruangan`
--
ALTER TABLE `lokasi_ruangan`
  ADD CONSTRAINT `lokasi_ruangan_ibfk_1` FOREIGN KEY (`id_ruangan`) REFERENCES `ruangan` (`id_ruangan`) ON DELETE CASCADE;
COMMIT;

/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;
