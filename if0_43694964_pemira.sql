-- phpMyAdmin SQL Dump
-- version 5.2.3
-- https://www.phpmyadmin.net/
--
-- Host: sql312.infinityfree.com
-- Generation Time: Dec 17, 2026 at 10:04 AM
-- Server version: 11.8.10-MariaDB
-- PHP Version: 8.4.28

SET SQL_MODE = "NO_AUTO_VALUE_ON_ZERO";
START TRANSACTION;


/*!40101 SET @OLD_CHARACTER_SET_CLIENT=@@CHARACTER_SET_CLIENT */;
/*!40101 SET @OLD_CHARACTER_SET_RESULTS=@@CHARACTER_SET_RESULTS */;
/*!40101 SET @OLD_COLLATION_CONNECTION=@@COLLATION_CONNECTION */;
/*!40101 SET NAMES utf8mb4 */;

--
-- Database: `if0_43694964_pemira`
--

-- --------------------------------------------------------

--
-- Table structure for table `t_admin`
--

CREATE TABLE `t_admin` (
  `id_admin` tinyint(1) NOT NULL,
  `username` varchar(35) NOT NULL,
  `fullname` varchar(50) NOT NULL,
  `password` varchar(255) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=latin1 COLLATE=latin1_swedish_ci;

--
-- Dumping data for table `t_admin`
--

INSERT INTO `t_admin` (`id_admin`, `username`, `fullname`, `password`) VALUES
(1, 'dpmpemira', 'administrator', '$2y$12$DiglVHCUBflo0iVo6Mp5auUFm8G.Gk9apcr.MVthzNPBbBdAVgpJq');

-- --------------------------------------------------------

--
-- Table structure for table `t_kandidat`
--

CREATE TABLE `t_kandidat` (
  `id_kandidat` smallint(4) NOT NULL,
  `nama_calon` varchar(50) NOT NULL,
  `foto` varchar(255) NOT NULL,
  `visi` varchar(5000) NOT NULL,
  `misi` varchar(5000) NOT NULL,
  `suara` smallint(4) NOT NULL DEFAULT 0,
  `periode` varchar(9) NOT NULL,
  `kandidat_for` enum('bem','himatek','himadef','himasif') NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=latin1 COLLATE=latin1_swedish_ci;

--
-- Dumping data for table `t_kandidat`
--

INSERT INTO `t_kandidat` (`id_kandidat`, `nama_calon`, `foto`, `visi`, `misi`, `suara`, `periode`, `kandidat_for`) VALUES
(14, '1', 'user(1).png', '123', '12345', 0, '2022/2023', 'bem'),
(15, '2', '0.36654600 1666519107.jpg', '123', '1234', 0, '2022/2023', 'bem');

-- --------------------------------------------------------

--
-- Table structure for table `t_kelas`
--

CREATE TABLE `t_kelas` (
  `id_kelas` varchar(3) NOT NULL,
  `nama_kelas` varchar(10) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=latin1 COLLATE=latin1_swedish_ci;

--
-- Dumping data for table `t_kelas`
--

INSERT INTO `t_kelas` (`id_kelas`, `nama_kelas`) VALUES
('K01', 'Trial'),
('K02', 'A2026'),
('K03', 'A2025'),
('K04', 'A2024'),
('K05', 'Tpf b');

-- --------------------------------------------------------

--
-- Table structure for table `t_pemilih`
--

CREATE TABLE `t_pemilih` (
  `nis` varchar(25) NOT NULL,
  `periode` varchar(9) NOT NULL,
  `waktu` datetime DEFAULT NULL,
  `waktu_bem` datetime DEFAULT NULL,
  `waktu_hima` datetime DEFAULT NULL,
  `pilihan_bem` varchar(255) CHARACTER SET ascii COLLATE ascii_general_ci DEFAULT NULL,
  `pilihan_hima` varchar(255) CHARACTER SET ascii COLLATE ascii_general_ci DEFAULT NULL,
  `hima_org` enum('himasif','himatek','himadef') DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `t_pemilih`
--

INSERT INTO `t_pemilih` (`nis`, `periode`, `waktu`, `waktu_bem`, `waktu_hima`, `pilihan_bem`, `pilihan_hima`, `hima_org`) VALUES
('1', '2022/2023', NULL, NULL, NULL, NULL, NULL, NULL);

-- --------------------------------------------------------

--
-- Table structure for table `t_percobaan`
--

CREATE TABLE `t_percobaan` (
  `id` bigint(20) UNSIGNED NOT NULL,
  `kunci` char(64) CHARACTER SET ascii COLLATE ascii_general_ci NOT NULL,
  `waktu` datetime NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `t_percobaan`
--

INSERT INTO `t_percobaan` (`id`, `kunci`, `waktu`) VALUES
(1, '1a76d068a0f81e925e6ea12c6cb77b6643952d65281e5bcb1d27087862b51047', '2026-12-14 20:21:41'),
(6, '26ac484ab33dea0a0737411fff787c6a3a0c5427838f0196e8377b13c8ccf892', '2026-12-17 11:42:27'),
(4, '53dc0ea1771c694a137f14ecc6538c9eceb84cbee65b6829176901db7cf3e67b', '2026-12-14 20:23:40'),
(3, '5aa297d1e2b534fc28c274d8a678bea11078f73d6802f662e75082996eb9ef61', '2026-12-14 20:23:40'),
(7, '640f533b9825220c0e6a025e4e85b1ea97ba8d3929190981105bd182604ac63f', '2026-12-17 11:42:34'),
(2, '6b92f902a74996f9bea8ba96ba4e0db9ba9d03137cedf03d87c4398033fccd1e', '2026-12-14 20:21:41'),
(10, '6b92f902a74996f9bea8ba96ba4e0db9ba9d03137cedf03d87c4398033fccd1e', '2026-12-17 11:52:50'),
(12, '6b92f902a74996f9bea8ba96ba4e0db9ba9d03137cedf03d87c4398033fccd1e', '2026-12-17 11:58:32'),
(14, '6b92f902a74996f9bea8ba96ba4e0db9ba9d03137cedf03d87c4398033fccd1e', '2026-12-17 11:58:52'),
(5, '769d13fad1ba41befecf11aadae76f3bd0f67c91e96a485544684a3fd4ce7a7a', '2026-12-17 11:42:27'),
(15, '91308492bd863e391b391e2e977abe81c728bfbb9cd1ff718fed35bfd363f33d', '2026-12-17 12:01:06'),
(16, 'a3d083f08d77406e238c399c6e5541ee51621987c255b9cf60f57e31a397a873', '2026-12-17 12:01:06'),
(11, 'bd7f8def8f58c4f3e9d95a7af9432719c6b4294f25234f6d99f7884c09943b00', '2026-12-17 11:58:32'),
(13, 'bd7f8def8f58c4f3e9d95a7af9432719c6b4294f25234f6d99f7884c09943b00', '2026-12-17 11:58:52'),
(9, 'd0c73d5dcb032b090295fa81f7adde9474d768b4ad60d1fe2dacf5b41f115995', '2026-12-17 11:52:50'),
(8, 'e8ce94298687164e40f9b7bfed44433be741ab6b132aea49a57c26ea5fbc48a1', '2026-12-17 11:42:34');

-- --------------------------------------------------------

--
-- Table structure for table `t_reset`
--

CREATE TABLE `t_reset` (
  `id_reset` int(10) UNSIGNED NOT NULL,
  `nis` varchar(25) NOT NULL,
  `periode` varchar(9) NOT NULL,
  `kandidat_for` enum('bem','himatek','himadef','himasif') NOT NULL DEFAULT 'bem',
  `waktu_memilih` datetime DEFAULT NULL,
  `waktu_reset` datetime NOT NULL,
  `alasan` varchar(255) NOT NULL,
  `id_admin` int(11) NOT NULL,
  `nama_admin` varchar(50) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Table structure for table `t_user`
--

CREATE TABLE `t_user` (
  `id_user` varchar(15) NOT NULL,
  `fullname` varchar(50) NOT NULL,
  `fakultas` varchar(200) NOT NULL,
  `jk` enum('L','P') NOT NULL,
  `pemilih` enum('Y','N') NOT NULL DEFAULT 'Y'
) ENGINE=InnoDB DEFAULT CHARSET=latin1 COLLATE=latin1_swedish_ci;

--
-- Indexes for dumped tables
--

--
-- Indexes for table `t_admin`
--
ALTER TABLE `t_admin`
  ADD PRIMARY KEY (`id_admin`);

--
-- Indexes for table `t_kandidat`
--
ALTER TABLE `t_kandidat`
  ADD PRIMARY KEY (`id_kandidat`),
  ADD KEY `per_org` (`periode`,`kandidat_for`);

--
-- Indexes for table `t_kelas`
--
ALTER TABLE `t_kelas`
  ADD PRIMARY KEY (`id_kelas`);

--
-- Indexes for table `t_pemilih`
--
ALTER TABLE `t_pemilih`
  ADD UNIQUE KEY `satu_suara` (`nis`,`periode`);

--
-- Indexes for table `t_percobaan`
--
ALTER TABLE `t_percobaan`
  ADD PRIMARY KEY (`id`),
  ADD KEY `cari` (`kunci`,`waktu`),
  ADD KEY `lama` (`waktu`);

--
-- Indexes for table `t_reset`
--
ALTER TABLE `t_reset`
  ADD PRIMARY KEY (`id_reset`),
  ADD KEY `per_periode` (`periode`,`waktu_reset`);

--
-- Indexes for table `t_user`
--
ALTER TABLE `t_user`
  ADD PRIMARY KEY (`id_user`);

--
-- AUTO_INCREMENT for dumped tables
--

--
-- AUTO_INCREMENT for table `t_admin`
--
ALTER TABLE `t_admin`
  MODIFY `id_admin` tinyint(1) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=5;

--
-- AUTO_INCREMENT for table `t_kandidat`
--
ALTER TABLE `t_kandidat`
  MODIFY `id_kandidat` smallint(4) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=16;

--
-- AUTO_INCREMENT for table `t_percobaan`
--
ALTER TABLE `t_percobaan`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=17;

--
-- AUTO_INCREMENT for table `t_reset`
--
ALTER TABLE `t_reset`
  MODIFY `id_reset` int(10) UNSIGNED NOT NULL AUTO_INCREMENT;
COMMIT;

/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;
