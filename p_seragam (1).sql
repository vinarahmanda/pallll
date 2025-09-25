-- phpMyAdmin SQL Dump
-- version 5.2.2
-- https://www.phpmyadmin.net/
--
-- Host: localhost:3306
-- Generation Time: Sep 25, 2025 at 12:47 PM
-- Server version: 8.4.3
-- PHP Version: 8.3.16

SET SQL_MODE = "NO_AUTO_VALUE_ON_ZERO";
START TRANSACTION;
SET time_zone = "+00:00";


/*!40101 SET @OLD_CHARACTER_SET_CLIENT=@@CHARACTER_SET_CLIENT */;
/*!40101 SET @OLD_CHARACTER_SET_RESULTS=@@CHARACTER_SET_RESULTS */;
/*!40101 SET @OLD_COLLATION_CONNECTION=@@COLLATION_CONNECTION */;
/*!40101 SET NAMES utf8mb4 */;

--
-- Database: `p_seragam`
--

-- --------------------------------------------------------

--
-- Table structure for table `pembayaran`
--

CREATE TABLE `pembayaran` (
  `id_pembayaran` int NOT NULL,
  `id_transaksi` int NOT NULL,
  `tanggal` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `jumlah_bayar` decimal(12,2) NOT NULL,
  `sisa` decimal(12,2) NOT NULL,
  `status` enum('Belum Lunas','Lunas') NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

--
-- Dumping data for table `pembayaran`
--

INSERT INTO `pembayaran` (`id_pembayaran`, `id_transaksi`, `tanggal`, `jumlah_bayar`, `sisa`, `status`) VALUES
(19, 26, '2025-09-11 11:32:19', 100000.00, 16000.00, 'Belum Lunas'),
(20, 26, '2025-09-11 11:35:52', 50000.00, 0.00, 'Lunas'),
(21, 27, '2025-09-11 23:20:43', 100000.00, 74000.00, 'Belum Lunas'),
(22, 27, '2025-09-11 23:25:05', 50000.00, 24000.00, 'Belum Lunas'),
(23, 29, '2025-09-15 20:49:52', 0.00, 74000.00, 'Belum Lunas'),
(24, 30, '2025-09-18 18:29:39', 9000.00, 100000.00, 'Belum Lunas'),
(25, 37, '2025-09-19 19:23:57', 1000.00, 3000.00, 'Belum Lunas'),
(26, 37, '2025-09-19 20:20:23', 1000.00, 2000.00, 'Belum Lunas'),
(27, 38, '2025-09-19 23:47:29', 1000.00, 19000.00, 'Belum Lunas'),
(28, 38, '2025-09-24 10:53:11', 19000.00, 0.00, 'Lunas');

-- --------------------------------------------------------

--
-- Table structure for table `pembelian`
--

CREATE TABLE `pembelian` (
  `id_pembelian` int NOT NULL,
  `id_supplier` int NOT NULL,
  `tanggal` date NOT NULL,
  `metode_bayar` enum('tunai','kredit') NOT NULL,
  `total` decimal(15,2) NOT NULL,
  `dibayar` decimal(15,2) DEFAULT '0.00',
  `sisa_hutang` decimal(15,2) DEFAULT '0.00',
  `nota_file` varchar(255) DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

--
-- Dumping data for table `pembelian`
--

INSERT INTO `pembelian` (`id_pembelian`, `id_supplier`, `tanggal`, `metode_bayar`, `total`, `dibayar`, `sisa_hutang`, `nota_file`) VALUES
(22, 13, '2025-09-10', 'kredit', 1600000.00, 1330000.00, 0.00, 'nota_1757514463_7299.jpg'),
(26, 14, '2025-09-11', 'kredit', 375000.00, 100000.00, 275000.00, 'nota_1757641183_7029.jpg'),
(27, 12, '2025-09-19', 'kredit', 2000.00, 0.00, 2000.00, 'nota_1758251129_3414b57775bf.jpg');

-- --------------------------------------------------------

--
-- Table structure for table `pembelian_detail`
--

CREATE TABLE `pembelian_detail` (
  `id_detail` int NOT NULL,
  `id_pembelian` int NOT NULL,
  `id_seragam` int NOT NULL,
  `harga_beli` decimal(15,2) NOT NULL,
  `harga_jual` decimal(15,2) NOT NULL,
  `jumlah` int NOT NULL,
  `subtotal` decimal(15,2) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

--
-- Dumping data for table `pembelian_detail`
--

INSERT INTO `pembelian_detail` (`id_detail`, `id_pembelian`, `id_seragam`, `harga_beli`, `harga_jual`, `jumlah`, `subtotal`) VALUES
(26, 22, 6, 80000.00, 100000.00, 20, 1600000.00),
(30, 26, 9, 25000.00, 50000.00, 5, 125000.00),
(31, 26, 7, 25000.00, 50000.00, 10, 250000.00),
(32, 27, 3, 2000.00, 20000.00, 1, 2000.00);

-- --------------------------------------------------------

--
-- Table structure for table `seragam`
--

CREATE TABLE `seragam` (
  `id_seragam` int NOT NULL,
  `kode_seragam` varchar(6) NOT NULL,
  `nama_seragam` varchar(100) NOT NULL,
  `ukuran` varchar(10) NOT NULL,
  `harga` decimal(10,2) NOT NULL,
  `stok` int NOT NULL,
  `status` enum('aktif','nonaktif') DEFAULT 'aktif'
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

--
-- Dumping data for table `seragam`
--

INSERT INTO `seragam` (`id_seragam`, `kode_seragam`, `nama_seragam`, `ukuran`, `harga`, `stok`, `status`) VALUES
(1, 'SRG001', 'Seragam Olahraga (s)', 'S', 70000.00, 19, 'aktif'),
(2, 'SRG002', 'Seragam Praktikum (s)', 'S', 150000.00, 9, 'aktif'),
(3, 'SRG003', 'Dasi ', 'S', 20000.00, 33, 'aktif'),
(4, 'SRG004', 'Seragam Olahraga (L)', 'L', 70000.00, 0, 'aktif'),
(5, 'SRG005', 'Seragam Olahraga (XL)', 'XL', 105000.00, 0, 'aktif'),
(6, 'SRG006', 'Seragam Praktikum', 'L', 100000.00, 18, 'aktif'),
(7, 'SRG007', 'topi', 'S', 20000.00, 10, 'aktif'),
(8, 'SRG008', 'Seragam Praktikum', 'XL', 0.00, 0, 'aktif'),
(9, 'SRG009', 'Gesper', 'S', 50000.00, 5, 'aktif');

-- --------------------------------------------------------

--
-- Table structure for table `siswa`
--

CREATE TABLE `siswa` (
  `id_siswa` int NOT NULL,
  `nis` varchar(7) CHARACTER SET utf8mb4 COLLATE utf8mb4_0900_ai_ci NOT NULL,
  `nama_siswa` varchar(100) NOT NULL,
  `kelas` enum('X','XI','XII') NOT NULL,
  `no_telp` varchar(25) DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

--
-- Dumping data for table `siswa`
--

INSERT INTO `siswa` (`id_siswa`, `nis`, `nama_siswa`, `kelas`, `no_telp`) VALUES
(32, '2025012', 'VI', 'X', '+6285714472092'),
(33, '2025003', 'VINA RAHMANDA', 'X', '+6285714472092'),
(34, '2025004', 'LABUBU', 'X', '+6285714472092'),
(35, '2025011', 'TOMIOKA GIYU', 'X', '+6285714472092'),
(36, '2025008', 'NANAMI ', 'X', '+626285714472092');

-- --------------------------------------------------------

--
-- Table structure for table `supplier`
--

CREATE TABLE `supplier` (
  `id_supplier` int NOT NULL,
  `nama_supplier` varchar(100) NOT NULL,
  `alamat` text,
  `no_telp` varchar(20) DEFAULT NULL,
  `status` enum('aktif','nonaktif') DEFAULT 'aktif'
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

--
-- Dumping data for table `supplier`
--

INSERT INTO `supplier` (`id_supplier`, `nama_supplier`, `alamat`, `no_telp`, `status`) VALUES
(11, 'syafakonfeksi', 'Nagreg', '+6285714472092', 'aktif'),
(12, 'AyoeFasihon', 'Tzimanggoeng', '+6285714472092', 'aktif'),
(13, 'Verna Collection', 'cipacing', '+6285714472092', 'aktif'),
(14, 'bila punya pacar baru baik', 'Tzimanggoeng', '+6285714472092', 'nonaktif');

-- --------------------------------------------------------

--
-- Table structure for table `tran`
--

CREATE TABLE `tran` (
  `id_transaksi` int NOT NULL,
  `kode_transaksi` varchar(22) CHARACTER SET utf8mb4 COLLATE utf8mb4_0900_ai_ci NOT NULL,
  `tanggal` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `id_siswa` int NOT NULL,
  `dibayar` decimal(10,2) NOT NULL,
  `kurang` decimal(10,2) DEFAULT '0.00',
  `metode` enum('Tunai','Kredit') NOT NULL,
  `status` enum('Lunas','Belum Lunas') NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

--
-- Dumping data for table `tran`
--

INSERT INTO `tran` (`id_transaksi`, `kode_transaksi`, `tanggal`, `id_siswa`, `dibayar`, `kurang`, `metode`, `status`) VALUES
(26, 'TRX20250911111535', '2025-09-11 11:35:52', 32, 150000.00, 0.00, 'Kredit', 'Lunas'),
(27, 'TRX20250911231840', '2025-09-11 23:25:05', 33, 150000.00, 24000.00, 'Kredit', 'Belum Lunas'),
(28, 'TRX20250912084107', '2025-09-12 08:41:56', 34, 60000.00, 0.00, 'Tunai', 'Lunas'),
(29, 'TRX20250912084304', '2025-09-12 08:43:49', 35, 0.00, 74000.00, 'Kredit', 'Belum Lunas'),
(30, 'TRX20250917215023', '2025-09-17 21:51:09', 32, 9000.00, 100000.00, 'Kredit', 'Belum Lunas'),
(37, 'TRX20250919081814', '2025-09-19 20:20:23', 36, 2000.00, 2000.00, 'Kredit', 'Belum Lunas'),
(38, 'TRX20250919233909', '2025-09-24 10:53:11', 34, 20000.00, 0.00, 'Kredit', 'Lunas');

-- --------------------------------------------------------

--
-- Table structure for table `tran_detail`
--

CREATE TABLE `tran_detail` (
  `id_detail` int NOT NULL,
  `id_transaksi` int DEFAULT NULL,
  `id_seragam` int DEFAULT NULL,
  `harga` decimal(10,2) DEFAULT NULL,
  `jumlah` int DEFAULT NULL,
  `subtotal` decimal(10,2) DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

--
-- Dumping data for table `tran_detail`
--

INSERT INTO `tran_detail` (`id_detail`, `id_transaksi`, `id_seragam`, `harga`, `jumlah`, `subtotal`) VALUES
(35, 26, 3, 16000.00, 1, 16000.00),
(36, 26, 6, 100000.00, 1, 100000.00),
(40, 27, 3, 4000.00, 1, 4000.00),
(41, 27, 1, 70000.00, 1, 70000.00),
(42, 27, 6, 100000.00, 1, 100000.00),
(43, 28, 2, 60000.00, 1, 60000.00),
(44, 29, 3, 4000.00, 1, 4000.00),
(45, 29, 1, 70000.00, 1, 70000.00),
(67, 30, 3, 4000.00, 1, 4000.00),
(68, 30, 5, 105000.00, 1, 105000.00),
(69, 37, 3, 4000.00, 1, 4000.00),
(70, 38, 3, 20000.00, 1, 20000.00);

-- --------------------------------------------------------

--
-- Table structure for table `users`
--

CREATE TABLE `users` (
  `id_user` int NOT NULL,
  `username` varchar(50) NOT NULL,
  `password` varchar(255) NOT NULL,
  `role` enum('Admin TU','Kepala Sekolah','Siswa') CHARACTER SET utf8mb4 COLLATE utf8mb4_0900_ai_ci NOT NULL,
  `nama_lengkap` varchar(100) NOT NULL,
  `status` enum('aktif','nonaktif') DEFAULT 'aktif',
  `id_siswa` int DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

--
-- Dumping data for table `users`
--

INSERT INTO `users` (`id_user`, `username`, `password`, `role`, `nama_lengkap`, `status`, `id_siswa`) VALUES
(1, 'admin', '$2y$10$x/B7IstLVxQpQVX1k6ODQuGtEc70W356lZljDO0sBhZuFdlUL3m0G', 'Admin TU', 'admin', 'aktif', NULL),
(2, 'kepsek', '$2y$10$EotQFmnsxhWSpE7uY3EArOSTWxMhCWfaP96KvYqpSPzYAjSvZcISK', 'Kepala Sekolah', 'Kepala Sekolah', 'aktif', NULL),
(11, '2025003', '$2y$10$emseYtgievzM5gdyUj0TtO0ZUNufGX39icba4AclAnwQa9Ru6iHoy', 'Siswa', 'VINA RAHMANDA', 'aktif', 33),
(12, '2025004', '$2y$10$NmzScyy9KxF.C0qpM7P.Z.E.qT5XIowEP.xbL6wFRSZTbxId4QAge', 'Siswa', 'LABUBU', 'aktif', 34),
(13, '2025011', '$2y$10$v7ooScsMt7laRY.ZEB9e5O.maMSluVM.hxd060qivfkPDpEsIbkLi', 'Siswa', 'TOMIOKA GIYU', 'aktif', 35),
(14, '2025008', '$2y$10$X8/NZKYClhbahoZvNPQ5t.NjHZGwEYY0Y0sDTyophJZyrg5KhjBlC', 'Siswa', 'NANAMI ', 'aktif', 36);

--
-- Indexes for dumped tables
--

--
-- Indexes for table `pembayaran`
--
ALTER TABLE `pembayaran`
  ADD PRIMARY KEY (`id_pembayaran`),
  ADD KEY `id_transaksi` (`id_transaksi`);

--
-- Indexes for table `pembelian`
--
ALTER TABLE `pembelian`
  ADD PRIMARY KEY (`id_pembelian`),
  ADD KEY `id_supplier` (`id_supplier`);

--
-- Indexes for table `pembelian_detail`
--
ALTER TABLE `pembelian_detail`
  ADD PRIMARY KEY (`id_detail`),
  ADD KEY `id_pembelian` (`id_pembelian`),
  ADD KEY `id_seragam` (`id_seragam`);

--
-- Indexes for table `seragam`
--
ALTER TABLE `seragam`
  ADD PRIMARY KEY (`id_seragam`);

--
-- Indexes for table `siswa`
--
ALTER TABLE `siswa`
  ADD PRIMARY KEY (`id_siswa`);

--
-- Indexes for table `supplier`
--
ALTER TABLE `supplier`
  ADD PRIMARY KEY (`id_supplier`);

--
-- Indexes for table `tran`
--
ALTER TABLE `tran`
  ADD PRIMARY KEY (`id_transaksi`),
  ADD KEY `id_siswa` (`id_siswa`);

--
-- Indexes for table `tran_detail`
--
ALTER TABLE `tran_detail`
  ADD PRIMARY KEY (`id_detail`),
  ADD KEY `id_transaksi` (`id_transaksi`),
  ADD KEY `id_seragam` (`id_seragam`);

--
-- Indexes for table `users`
--
ALTER TABLE `users`
  ADD PRIMARY KEY (`id_user`),
  ADD KEY `fk_users_siswa` (`id_siswa`);

--
-- AUTO_INCREMENT for dumped tables
--

--
-- AUTO_INCREMENT for table `pembayaran`
--
ALTER TABLE `pembayaran`
  MODIFY `id_pembayaran` int NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=29;

--
-- AUTO_INCREMENT for table `pembelian`
--
ALTER TABLE `pembelian`
  MODIFY `id_pembelian` int NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=30;

--
-- AUTO_INCREMENT for table `pembelian_detail`
--
ALTER TABLE `pembelian_detail`
  MODIFY `id_detail` int NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=35;

--
-- AUTO_INCREMENT for table `seragam`
--
ALTER TABLE `seragam`
  MODIFY `id_seragam` int NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=10;

--
-- AUTO_INCREMENT for table `siswa`
--
ALTER TABLE `siswa`
  MODIFY `id_siswa` int NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=37;

--
-- AUTO_INCREMENT for table `supplier`
--
ALTER TABLE `supplier`
  MODIFY `id_supplier` int NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=15;

--
-- AUTO_INCREMENT for table `tran`
--
ALTER TABLE `tran`
  MODIFY `id_transaksi` int NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=39;

--
-- AUTO_INCREMENT for table `tran_detail`
--
ALTER TABLE `tran_detail`
  MODIFY `id_detail` int NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=71;

--
-- AUTO_INCREMENT for table `users`
--
ALTER TABLE `users`
  MODIFY `id_user` int NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=15;

--
-- Constraints for dumped tables
--

--
-- Constraints for table `pembayaran`
--
ALTER TABLE `pembayaran`
  ADD CONSTRAINT `pembayaran_ibfk_1` FOREIGN KEY (`id_transaksi`) REFERENCES `tran` (`id_transaksi`) ON DELETE CASCADE ON UPDATE CASCADE;

--
-- Constraints for table `pembelian`
--
ALTER TABLE `pembelian`
  ADD CONSTRAINT `pembelian_ibfk_1` FOREIGN KEY (`id_supplier`) REFERENCES `supplier` (`id_supplier`);

--
-- Constraints for table `pembelian_detail`
--
ALTER TABLE `pembelian_detail`
  ADD CONSTRAINT `pembelian_detail_ibfk_1` FOREIGN KEY (`id_pembelian`) REFERENCES `pembelian` (`id_pembelian`),
  ADD CONSTRAINT `pembelian_detail_ibfk_2` FOREIGN KEY (`id_seragam`) REFERENCES `seragam` (`id_seragam`);

--
-- Constraints for table `tran`
--
ALTER TABLE `tran`
  ADD CONSTRAINT `tran_ibfk_1` FOREIGN KEY (`id_siswa`) REFERENCES `siswa` (`id_siswa`);

--
-- Constraints for table `tran_detail`
--
ALTER TABLE `tran_detail`
  ADD CONSTRAINT `tran_detail_ibfk_1` FOREIGN KEY (`id_transaksi`) REFERENCES `tran` (`id_transaksi`) ON DELETE CASCADE,
  ADD CONSTRAINT `tran_detail_ibfk_2` FOREIGN KEY (`id_seragam`) REFERENCES `seragam` (`id_seragam`);

--
-- Constraints for table `users`
--
ALTER TABLE `users`
  ADD CONSTRAINT `fk_users_siswa` FOREIGN KEY (`id_siswa`) REFERENCES `siswa` (`id_siswa`);
COMMIT;

/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;
