-- phpMyAdmin SQL Dump
-- version 5.2.1
-- https://www.phpmyadmin.net/
--
-- Host: 127.0.0.1
-- Generation Time: Dec 15, 2026 at 12:21 PM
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
-- Database: `otak_desa`
--

-- --------------------------------------------------------

--
-- Table structure for table `ai_conversations`
--

CREATE TABLE `ai_conversations` (
  `id` bigint(20) UNSIGNED NOT NULL,
  `user_id` bigint(20) UNSIGNED DEFAULT NULL,
  `session_id` varchar(255) DEFAULT NULL COMMENT 'Untuk melacak sesi warga tanpa login',
  `channel` enum('public','staff') NOT NULL DEFAULT 'public',
  `title` varchar(255) DEFAULT NULL,
  `started_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `last_activity_at` timestamp NULL DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `ai_messages`
--

CREATE TABLE `ai_messages` (
  `id` bigint(20) UNSIGNED NOT NULL,
  `ai_conversation_id` bigint(20) UNSIGNED NOT NULL,
  `role` enum('user','assistant') NOT NULL,
  `message` text NOT NULL,
  `tokens_used` int(10) UNSIGNED DEFAULT NULL,
  `response_time_ms` int(10) UNSIGNED DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `ai_message_sources`
--

CREATE TABLE `ai_message_sources` (
  `id` bigint(20) UNSIGNED NOT NULL,
  `ai_message_id` bigint(20) UNSIGNED NOT NULL,
  `document_id` bigint(20) UNSIGNED NOT NULL,
  `excerpt` text DEFAULT NULL COMMENT 'Cuplikan teks yang dijadikan rujukan',
  `relevance_score` decimal(5,4) DEFAULT NULL,
  `page_number` int(10) UNSIGNED DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `apbdes_items`
--

CREATE TABLE `apbdes_items` (
  `id` bigint(20) UNSIGNED NOT NULL,
  `year` smallint(5) UNSIGNED NOT NULL,
  `component` varchar(20) NOT NULL COMMENT 'pendapatan | belanja | pembiayaan',
  `category` varchar(80) NOT NULL COMMENT 'Bidang / sumber, mis. Dana Desa, Bidang Pembangunan',
  `name` varchar(255) NOT NULL,
  `budget` decimal(15,2) NOT NULL DEFAULT 0.00,
  `realized` decimal(15,2) NOT NULL DEFAULT 0.00,
  `village_program_id` bigint(20) UNSIGNED DEFAULT NULL,
  `notes` text DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `apbdes_items`
--

INSERT INTO `apbdes_items` (`id`, `year`, `component`, `category`, `name`, `budget`, `realized`, `village_program_id`, `notes`, `created_at`, `updated_at`) VALUES
(1, 2026, 'pendapatan', 'Transfer', 'Dana Desa', 1300000000.00, 975000000.00, NULL, NULL, '2026-11-24 22:54:21', '2026-11-24 22:54:21'),
(2, 2026, 'pendapatan', 'Transfer', 'Alokasi Dana Desa (ADD)', 680000000.00, 510000000.00, NULL, NULL, '2026-11-24 22:54:21', '2026-11-24 22:54:21'),
(3, 2026, 'pendapatan', 'Transfer', 'Bagi Hasil Pajak & Retribusi Daerah', 210000000.00, 150000000.00, NULL, NULL, '2026-11-24 22:54:21', '2026-11-24 22:54:21'),
(4, 2026, 'pendapatan', 'Pendapatan Asli Desa', 'Sewa Aset & Retribusi Pasar', 180000000.00, 132000000.00, NULL, NULL, '2026-11-24 22:54:21', '2026-11-24 22:54:21'),
(5, 2026, 'pendapatan', 'Transfer', 'Bantuan Keuangan Provinsi', 130000000.00, 90000000.00, NULL, NULL, '2026-11-24 22:54:21', '2026-11-24 22:54:21'),
(6, 2026, 'belanja', 'Bidang Penyelenggaraan Pemerintahan', 'Penghasilan tetap & tunjangan perangkat', 620000000.00, 540000000.00, NULL, NULL, '2026-11-24 22:54:21', '2026-11-24 22:54:21'),
(7, 2026, 'belanja', 'Bidang Penyelenggaraan Pemerintahan', 'Operasional kantor & pelayanan', 95000000.00, 85000000.00, NULL, NULL, '2026-11-24 22:54:21', '2026-11-24 22:54:21'),
(8, 2026, 'belanja', 'Bidang Pembangunan', 'Pembangunan Jalan Dusun A', 350000000.00, 252000000.00, 1, NULL, '2026-11-24 22:54:21', '2026-11-24 22:54:21'),
(9, 2026, 'belanja', 'Bidang Pembangunan', 'Pembangunan Drainase RT 03 RW 02', 120000000.00, 66000000.00, 2, NULL, '2026-11-24 22:54:21', '2026-11-24 22:54:21'),
(10, 2026, 'belanja', 'Bidang Pembangunan', 'Rehabilitasi Balai Dusun B', 180000000.00, 84000000.00, 3, NULL, '2026-11-24 22:54:21', '2026-11-24 22:54:21'),
(11, 2026, 'belanja', 'Bidang Pembangunan', 'Pemasangan Penerangan Jalan Umum', 95000000.00, 95000000.00, 4, NULL, '2026-11-24 22:54:21', '2026-11-24 22:54:21'),
(12, 2026, 'belanja', 'Bidang Pembangunan', 'Pembangunan Gapura Batas Desa', 55000000.00, 33000000.00, 8, NULL, '2026-11-24 22:54:21', '2026-11-24 22:54:21'),
(13, 2026, 'belanja', 'Bidang Pembangunan', 'Pengerasan Jalan Usaha Tani', 210000000.00, 84000000.00, 10, NULL, '2026-11-24 22:54:21', '2026-11-24 22:54:21'),
(14, 2026, 'belanja', 'Bidang Pembinaan Kemasyarakatan', 'Kegiatan keagamaan & budaya', 60000000.00, 38000000.00, NULL, NULL, '2026-11-24 22:54:21', '2026-11-24 22:54:21'),
(15, 2026, 'belanja', 'Bidang Pembinaan Kemasyarakatan', 'Karang Taruna & olahraga', 45000000.00, 28000000.00, NULL, NULL, '2026-11-24 22:54:21', '2026-11-24 22:54:21'),
(16, 2026, 'belanja', 'Bidang Pemberdayaan Masyarakat', 'Pelatihan UMKM Digital', 45000000.00, 27000000.00, 5, NULL, '2026-11-24 22:54:21', '2026-11-24 22:54:21'),
(17, 2026, 'belanja', 'Bidang Pemberdayaan Masyarakat', 'Bank Sampah Desa', 75000000.00, 0.00, 7, NULL, '2026-11-24 22:54:21', '2026-11-24 22:54:21'),
(18, 2026, 'belanja', 'Bidang Kesehatan', 'Posyandu dan Gizi Balita', 60000000.00, 39000000.00, 6, NULL, '2026-11-24 22:54:21', '2026-11-24 22:54:21'),
(19, 2026, 'belanja', 'Bidang Penanggulangan Kemiskinan', 'Bantuan Langsung Tunai Dana Desa', 180000000.00, 150000000.00, 11, NULL, '2026-11-24 22:54:21', '2026-11-24 22:54:21'),
(20, 2026, 'belanja', 'Bidang Penyelenggaraan Pemerintahan', 'Pengembangan Sistem Informasi Desa', 40000000.00, 30000000.00, 9, NULL, '2026-11-24 22:54:21', '2026-11-24 22:54:21'),
(21, 2026, 'belanja', 'Belanja Tidak Terduga', 'Belanja tidak terduga & cadangan', 270000000.00, 199000000.00, NULL, NULL, '2026-11-24 22:54:22', '2026-11-24 22:54:22'),
(22, 2026, 'pembiayaan', 'Penerimaan Pembiayaan', 'SiLPA tahun sebelumnya', 150000000.00, 150000000.00, NULL, NULL, '2026-11-24 22:54:22', '2026-11-24 22:54:22'),
(23, 2026, 'pembiayaan', 'Pengeluaran Pembiayaan', 'Penyertaan modal BUMDes', 100000000.00, 60000000.00, NULL, NULL, '2026-11-24 22:54:22', '2026-11-24 22:54:22');

-- --------------------------------------------------------

--
-- Table structure for table `archive_access_logs`
--

CREATE TABLE `archive_access_logs` (
  `id` bigint(20) UNSIGNED NOT NULL,
  `resident_archive_id` bigint(20) UNSIGNED NOT NULL,
  `user_id` bigint(20) UNSIGNED NOT NULL,
  `action` enum('view','download','print') NOT NULL DEFAULT 'view',
  `ip_address` varchar(255) DEFAULT NULL,
  `accessed_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `archive_access_logs`
--

INSERT INTO `archive_access_logs` (`id`, `resident_archive_id`, `user_id`, `action`, `ip_address`, `accessed_at`) VALUES
(1, 3, 4, 'view', '127.0.0.1', '2026-11-24 23:35:38');

-- --------------------------------------------------------

--
-- Table structure for table `audit_logs`
--

CREATE TABLE `audit_logs` (
  `id` bigint(20) UNSIGNED NOT NULL,
  `user_id` bigint(20) UNSIGNED DEFAULT NULL,
  `user_name` varchar(255) DEFAULT NULL COMMENT 'Disalin agar log tetap terbaca walau user dihapus',
  `action` varchar(40) NOT NULL COMMENT 'login, logout, create, update, delete, publish, download, view_sensitive, ai_query, ...',
  `module` varchar(40) NOT NULL,
  `record_type` varchar(255) DEFAULT NULL,
  `record_id` varchar(64) DEFAULT NULL,
  `description` text DEFAULT NULL,
  `ip_address` varchar(45) DEFAULT NULL,
  `user_agent` varchar(255) DEFAULT NULL,
  `metadata` longtext CHARACTER SET utf8mb4 COLLATE utf8mb4_bin DEFAULT NULL CHECK (json_valid(`metadata`)),
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `audit_logs`
--

INSERT INTO `audit_logs` (`id`, `user_id`, `user_name`, `action`, `module`, `record_type`, `record_id`, `description`, `ip_address`, `user_agent`, `metadata`, `created_at`) VALUES
(1, 1, 'Kepala Desa Penambangan', 'login', 'auth', NULL, NULL, 'Login berhasil', '127.0.0.1', 'Seeder (data demo)', NULL, '2026-11-23 16:54:35'),
(2, 8, 'Operator Berita Desa', 'login', 'auth', NULL, NULL, 'Login berhasil', '127.0.0.1', 'Seeder (data demo)', NULL, '2026-11-23 18:54:35'),
(3, 8, 'Operator Berita Desa', 'create', 'berita', NULL, NULL, 'Berita: Bazar UMKM Akhir Pekan di Balai Desa', '127.0.0.1', 'Seeder (data demo)', NULL, '2026-11-23 19:54:35'),
(4, 8, 'Operator Berita Desa', 'ai_query', 'berita', NULL, NULL, 'Draft berita AI: Bazar UMKM', '127.0.0.1', 'Seeder (data demo)', NULL, '2026-11-23 20:06:35'),
(5, 1, 'Kepala Desa Penambangan', 'publish', 'berita', NULL, NULL, 'Berita: Pengumuman Jadwal Pelayanan Akhir Tahun', '127.0.0.1', 'Seeder (data demo)', NULL, '2026-11-24 02:54:35'),
(6, 4, 'Siti Aminah', 'view_sensitive', 'pelayanan', NULL, NULL, 'Lihat permohonan SRT-2026-0003 (memuat NIK pemohon)', '127.0.0.1', 'Seeder (data demo)', NULL, '2026-11-24 07:54:35'),
(7, 4, 'Siti Aminah', 'update', 'pelayanan', NULL, NULL, 'Status SRT-2026-0012 menjadi needs_revision', '127.0.0.1', 'Seeder (data demo)', NULL, '2026-11-24 08:54:35'),
(8, 1, 'Kepala Desa Penambangan', 'download', 'dokumen', NULL, NULL, 'Unduh: apbdes-2026.txt', '127.0.0.1', 'Seeder (data demo)', NULL, '2026-11-24 13:54:35'),
(9, 1, 'Kepala Desa Penambangan', 'ai_query', 'ai-desa', NULL, NULL, 'Berapa anggaran pembangunan jalan?', '127.0.0.1', 'Seeder (data demo)', NULL, '2026-11-24 16:54:35'),
(10, 4, 'Siti Aminah', 'update', 'pengaduan', NULL, NULL, 'Tanggapan untuk ADU-2026-0001', '127.0.0.1', 'Seeder (data demo)', NULL, '2026-11-24 19:54:35'),
(11, 4, 'Siti Aminah', 'login', 'auth', 'User', '4', 'Login berhasil', '127.0.0.1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36', NULL, '2026-11-24 22:59:30'),
(12, 4, 'Siti Aminah', 'view_sensitive', 'pelayanan', 'LetterRequest', '22', 'Lihat permohonan SRT-2026-0022 (memuat NIK pemohon)', '127.0.0.1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36', NULL, '2026-11-24 23:19:46'),
(13, 4, 'Siti Aminah', 'view_sensitive', 'pelayanan', 'LetterRequest', '22', 'Lihat permohonan SRT-2026-0022 (memuat NIK pemohon)', '127.0.0.1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36', NULL, '2026-11-24 23:20:07'),
(14, 4, 'Siti Aminah', 'update', 'pelayanan', 'LetterRequest', '22', 'Status SRT-2026-0022 menjadi approved', '127.0.0.1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36', NULL, '2026-11-24 23:20:36'),
(15, 4, 'Siti Aminah', 'view_sensitive', 'pelayanan', 'LetterRequest', '22', 'Lihat permohonan SRT-2026-0022 (memuat NIK pemohon)', '127.0.0.1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36', NULL, '2026-11-24 23:20:36'),
(16, 4, 'Siti Aminah', 'view_sensitive', 'pelayanan', 'LetterRequest', '22', 'Lihat permohonan SRT-2026-0022 (memuat NIK pemohon)', '127.0.0.1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36', NULL, '2026-11-24 23:21:15'),
(17, 4, 'Siti Aminah', 'update', 'pelayanan', 'LetterRequest', '22', 'Status SRT-2026-0022 menjadi processing', '127.0.0.1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36', NULL, '2026-11-24 23:21:18'),
(18, 4, 'Siti Aminah', 'view_sensitive', 'pelayanan', 'LetterRequest', '22', 'Lihat permohonan SRT-2026-0022 (memuat NIK pemohon)', '127.0.0.1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36', NULL, '2026-11-24 23:21:18'),
(19, 4, 'Siti Aminah', 'view_sensitive', 'arsip', 'arsip-warga', NULL, 'Membuka arsip warga NIK 9930********0026', '127.0.0.1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36', NULL, '2026-11-24 23:35:38'),
(20, 4, 'Siti Aminah', 'logout', 'auth', 'User', '4', 'Logout', '127.0.0.1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36', NULL, '2026-11-24 23:37:43'),
(21, 12, 'Axl Rafael Gladwin', 'register', 'auth', 'User', '12', 'Pendaftaran akun warga', '127.0.0.1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36', NULL, '2026-11-24 23:39:03'),
(22, NULL, NULL, 'login_failed', 'auth', NULL, NULL, 'Gagal login warga: axlrafa3l@gmail.com', '127.0.0.1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36', NULL, '2026-11-25 02:03:45'),
(23, 1, 'Kepala Desa Penambangan', 'login', 'auth', 'User', '1', 'Login berhasil', '127.0.0.1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36', NULL, '2026-11-25 02:04:13'),
(24, 1, 'Kepala Desa Penambangan', 'logout', 'auth', 'User', '1', 'Logout', '127.0.0.1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36', NULL, '2026-11-25 02:05:20'),
(25, 1, 'Kepala Desa Penambangan', 'login', 'auth', 'User', '1', 'Login berhasil', '127.0.0.1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36', NULL, '2026-11-25 02:22:11'),
(26, 1, 'Kepala Desa Penambangan', 'logout', 'auth', 'User', '1', 'Logout', '127.0.0.1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36', NULL, '2026-11-25 02:26:55');

-- --------------------------------------------------------

--
-- Table structure for table `budget_realizations`
--

CREATE TABLE `budget_realizations` (
  `id` bigint(20) UNSIGNED NOT NULL,
  `village_program_id` bigint(20) UNSIGNED NOT NULL,
  `period_year` smallint(5) UNSIGNED NOT NULL,
  `period_month` tinyint(3) UNSIGNED DEFAULT NULL,
  `type` enum('income','expense') NOT NULL DEFAULT 'expense',
  `planned_amount` decimal(15,2) NOT NULL DEFAULT 0.00,
  `realized_amount` decimal(15,2) NOT NULL DEFAULT 0.00,
  `notes` text DEFAULT NULL,
  `recorded_by` bigint(20) UNSIGNED NOT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `budget_realizations`
--

INSERT INTO `budget_realizations` (`id`, `village_program_id`, `period_year`, `period_month`, `type`, `planned_amount`, `realized_amount`, `notes`, `recorded_by`, `created_at`, `updated_at`) VALUES
(1, 1, 2026, 8, 'expense', 116666666.00, 84000000.00, 'Realisasi contoh (data demo).', 5, '2026-11-24 22:54:21', '2026-11-24 22:54:21'),
(2, 1, 2026, 9, 'expense', 116666666.00, 84000000.00, 'Realisasi contoh (data demo).', 5, '2026-11-24 22:54:21', '2026-11-24 22:54:21'),
(3, 1, 2026, 10, 'expense', 116666666.00, 84000000.00, 'Realisasi contoh (data demo).', 5, '2026-11-24 22:54:21', '2026-11-24 22:54:21'),
(4, 2, 2026, 8, 'expense', 40000000.00, 22000000.00, 'Realisasi contoh (data demo).', 5, '2026-11-24 22:54:21', '2026-11-24 22:54:21'),
(5, 2, 2026, 9, 'expense', 40000000.00, 22000000.00, 'Realisasi contoh (data demo).', 5, '2026-11-24 22:54:21', '2026-11-24 22:54:21'),
(6, 2, 2026, 10, 'expense', 40000000.00, 22000000.00, 'Realisasi contoh (data demo).', 5, '2026-11-24 22:54:21', '2026-11-24 22:54:21'),
(7, 3, 2026, 8, 'expense', 60000000.00, 28000000.00, 'Realisasi contoh (data demo).', 5, '2026-11-24 22:54:21', '2026-11-24 22:54:21'),
(8, 3, 2026, 9, 'expense', 60000000.00, 28000000.00, 'Realisasi contoh (data demo).', 5, '2026-11-24 22:54:21', '2026-11-24 22:54:21'),
(9, 3, 2026, 10, 'expense', 60000000.00, 28000000.00, 'Realisasi contoh (data demo).', 5, '2026-11-24 22:54:21', '2026-11-24 22:54:21'),
(10, 4, 2026, 8, 'expense', 31666666.00, 31666666.00, 'Realisasi contoh (data demo).', 5, '2026-11-24 22:54:21', '2026-11-24 22:54:21'),
(11, 4, 2026, 9, 'expense', 31666666.00, 31666666.00, 'Realisasi contoh (data demo).', 5, '2026-11-24 22:54:21', '2026-11-24 22:54:21'),
(12, 4, 2026, 10, 'expense', 31666666.00, 31666668.00, 'Realisasi contoh (data demo).', 5, '2026-11-24 22:54:21', '2026-11-24 22:54:21'),
(13, 5, 2026, 8, 'expense', 15000000.00, 9000000.00, 'Realisasi contoh (data demo).', 5, '2026-11-24 22:54:21', '2026-11-24 22:54:21'),
(14, 5, 2026, 9, 'expense', 15000000.00, 9000000.00, 'Realisasi contoh (data demo).', 5, '2026-11-24 22:54:21', '2026-11-24 22:54:21'),
(15, 5, 2026, 10, 'expense', 15000000.00, 9000000.00, 'Realisasi contoh (data demo).', 5, '2026-11-24 22:54:21', '2026-11-24 22:54:21'),
(16, 6, 2026, 8, 'expense', 20000000.00, 13000000.00, 'Realisasi contoh (data demo).', 5, '2026-11-24 22:54:21', '2026-11-24 22:54:21'),
(17, 6, 2026, 9, 'expense', 20000000.00, 13000000.00, 'Realisasi contoh (data demo).', 5, '2026-11-24 22:54:21', '2026-11-24 22:54:21'),
(18, 6, 2026, 10, 'expense', 20000000.00, 13000000.00, 'Realisasi contoh (data demo).', 5, '2026-11-24 22:54:21', '2026-11-24 22:54:21'),
(19, 8, 2026, 8, 'expense', 18333333.00, 11000000.00, 'Realisasi contoh (data demo).', 5, '2026-11-24 22:54:21', '2026-11-24 22:54:21'),
(20, 8, 2026, 9, 'expense', 18333333.00, 11000000.00, 'Realisasi contoh (data demo).', 5, '2026-11-24 22:54:21', '2026-11-24 22:54:21'),
(21, 8, 2026, 10, 'expense', 18333333.00, 11000000.00, 'Realisasi contoh (data demo).', 5, '2026-11-24 22:54:21', '2026-11-24 22:54:21'),
(22, 9, 2026, 8, 'expense', 13333333.00, 10000000.00, 'Realisasi contoh (data demo).', 5, '2026-11-24 22:54:21', '2026-11-24 22:54:21'),
(23, 9, 2026, 9, 'expense', 13333333.00, 10000000.00, 'Realisasi contoh (data demo).', 5, '2026-11-24 22:54:21', '2026-11-24 22:54:21'),
(24, 9, 2026, 10, 'expense', 13333333.00, 10000000.00, 'Realisasi contoh (data demo).', 5, '2026-11-24 22:54:21', '2026-11-24 22:54:21'),
(25, 10, 2026, 8, 'expense', 70000000.00, 28000000.00, 'Realisasi contoh (data demo).', 5, '2026-11-24 22:54:21', '2026-11-24 22:54:21'),
(26, 10, 2026, 9, 'expense', 70000000.00, 28000000.00, 'Realisasi contoh (data demo).', 5, '2026-11-24 22:54:21', '2026-11-24 22:54:21'),
(27, 10, 2026, 10, 'expense', 70000000.00, 28000000.00, 'Realisasi contoh (data demo).', 5, '2026-11-24 22:54:21', '2026-11-24 22:54:21'),
(28, 11, 2026, 8, 'expense', 60000000.00, 50000000.00, 'Realisasi contoh (data demo).', 5, '2026-11-24 22:54:21', '2026-11-24 22:54:21'),
(29, 11, 2026, 9, 'expense', 60000000.00, 50000000.00, 'Realisasi contoh (data demo).', 5, '2026-11-24 22:54:21', '2026-11-24 22:54:21'),
(30, 11, 2026, 10, 'expense', 60000000.00, 50000000.00, 'Realisasi contoh (data demo).', 5, '2026-11-24 22:54:21', '2026-11-24 22:54:21');

-- --------------------------------------------------------

--
-- Table structure for table `cache`
--

CREATE TABLE `cache` (
  `key` varchar(255) NOT NULL,
  `value` mediumtext NOT NULL,
  `expiration` int(11) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `cache`
--

INSERT INTO `cache` (`key`, `value`, `expiration`) VALUES
('otak-desa-penambangan-cache-5c785c036466adea360111aa28563bfd556b5fba', 'i:1;', 1795573390),
('otak-desa-penambangan-cache-5c785c036466adea360111aa28563bfd556b5fba:timer', 'i:1795573390;', 1795573390),
('otak-desa-penambangan-cache-stats.budget.v2.2026', 'a:8:{s:4:\"year\";i:2026;s:7:\"planned\";d:2500000000;s:8:\"realized\";d:1750000000;s:7:\"percent\";d:70;s:13:\"income_budget\";d:2500000000;s:15:\"income_realized\";d:1857000000;s:16:\"financing_budget\";d:250000000;s:18:\"financing_realized\";d:210000000;}', 1795573631),
('otak-desa-penambangan-cache-stats.overview.v2', 'a:16:{s:10:\"population\";i:135;s:4:\"male\";i:67;s:6:\"female\";i:68;s:8:\"families\";i:41;s:2:\"rw\";i:3;s:2:\"rt\";i:12;s:5:\"dusun\";i:3;s:13:\"letters_total\";i:22;s:12:\"letters_done\";i:9;s:12:\"letters_open\";i:12;s:16:\"complaints_total\";i:17;s:15:\"complaints_done\";i:11;s:8:\"programs\";i:11;s:16:\"programs_ongoing\";i:8;s:9:\"documents\";i:25;s:4:\"news\";i:18;}', 1795573631),
('otak-desa-penambangan-cache-warga-login-email:axlrafa3l@gmail.com', 'i:1;', 1795573125),
('otak-desa-penambangan-cache-warga-login-email:axlrafa3l@gmail.com:timer', 'i:1795573125;', 1795573125),
('otak-desa-penambangan-cache-warga-login:127.0.0.1|axlrafa3l@gmail.com', 'i:1;', 1795572285),
('otak-desa-penambangan-cache-warga-login:127.0.0.1|axlrafa3l@gmail.com:timer', 'i:1795572285;', 1795572285);

-- --------------------------------------------------------

--
-- Table structure for table `cache_locks`
--

CREATE TABLE `cache_locks` (
  `key` varchar(255) NOT NULL,
  `owner` varchar(255) NOT NULL,
  `expiration` int(11) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `complaints`
--

CREATE TABLE `complaints` (
  `id` bigint(20) UNSIGNED NOT NULL,
  `complaint_number` varchar(255) NOT NULL COMMENT 'Mis. PGD-2026-001',
  `user_id` bigint(20) UNSIGNED DEFAULT NULL,
  `reporter_name` varchar(255) NOT NULL DEFAULT 'Anonim',
  `reporter_contact` varchar(255) DEFAULT NULL,
  `category` varchar(255) DEFAULT NULL,
  `subject` varchar(255) NOT NULL,
  `description` text NOT NULL,
  `attachment` varchar(255) DEFAULT NULL,
  `location` varchar(255) DEFAULT NULL,
  `status` enum('open','in_progress','resolved','closed') NOT NULL DEFAULT 'open',
  `priority` enum('low','medium','high') NOT NULL DEFAULT 'medium',
  `submitted_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `resolved_at` timestamp NULL DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  `reporter_nik` varchar(16) DEFAULT NULL,
  `tracking_code` varchar(12) DEFAULT NULL,
  `is_anonymous` tinyint(1) NOT NULL DEFAULT 0
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `complaints`
--

INSERT INTO `complaints` (`id`, `complaint_number`, `user_id`, `reporter_name`, `reporter_contact`, `category`, `subject`, `description`, `attachment`, `location`, `status`, `priority`, `submitted_at`, `resolved_at`, `created_at`, `updated_at`, `reporter_nik`, `tracking_code`, `is_anonymous`) VALUES
(1, 'ADU-2026-0001', NULL, 'Budi Santoso', '08129990000', 'infrastruktur', 'Jalan berlubang di RT 01 RW 03', 'Laporan contoh (data demo): Jalan berlubang di RT 01 RW 03. Mohon ditindaklanjuti oleh pihak berwenang.', NULL, 'RT 01 RW 03', 'in_progress', 'medium', '2026-11-03 03:15:00', NULL, '2026-11-24 22:54:35', '2026-11-24 22:54:35', NULL, 'DEMO01', 0),
(2, 'ADU-2026-0002', NULL, 'Siti Aminah', '08129990001', 'infrastruktur', 'Lampu jalan padam di gang menuju balai dusun', 'Laporan contoh (data demo): Lampu jalan padam di gang menuju balai dusun. Mohon ditindaklanjuti oleh pihak berwenang.', NULL, 'Dusun B', 'open', 'medium', '2026-11-06 06:15:00', NULL, '2026-11-24 22:54:35', '2026-11-24 22:54:35', NULL, 'F138BB', 0),
(3, 'ADU-2026-0003', NULL, 'Andi Pratama', '08129990002', 'infrastruktur', 'Saluran air tersumbat saat hujan', 'Laporan contoh (data demo): Saluran air tersumbat saat hujan. Mohon ditindaklanjuti oleh pihak berwenang.', NULL, 'RT 04 RW 02', 'open', 'high', '2026-11-10 02:15:00', NULL, '2026-11-24 22:54:35', '2026-11-24 22:54:35', NULL, '139D27', 0),
(4, 'ADU-2026-0004', NULL, 'Dewi Lestari', '08129990003', 'infrastruktur', 'Genangan air di depan balai dusun', 'Laporan contoh (data demo): Genangan air di depan balai dusun. Mohon ditindaklanjuti oleh pihak berwenang.', NULL, 'Dusun A', 'open', 'medium', '2026-11-13 05:15:00', NULL, '2026-11-24 22:54:35', '2026-11-24 22:54:35', NULL, '172E61', 0),
(5, 'ADU-2026-0005', NULL, 'Budi Santoso', '08129990004', 'lingkungan', 'Sampah menumpuk di TPS lingkungan', 'Laporan contoh (data demo): Sampah menumpuk di TPS lingkungan. Mohon ditindaklanjuti oleh pihak berwenang.', NULL, 'RT 02 RW 01', 'in_progress', 'medium', '2026-11-15 07:15:00', NULL, '2026-11-24 22:54:35', '2026-11-24 22:54:35', NULL, 'CA6E48', 0),
(6, 'ADU-2026-0006', NULL, 'Anonim', NULL, 'whistleblowing', 'Dugaan pungutan di luar ketentuan pada pelayanan', 'Laporan contoh (data demo): Dugaan pungutan di luar ketentuan pada pelayanan. Mohon ditindaklanjuti oleh pihak berwenang.', NULL, '-', 'in_progress', 'high', '2026-11-16 08:15:00', NULL, '2026-11-24 22:54:35', '2026-11-24 22:54:35', NULL, 'D41164', 1),
(7, 'ADU-2026-0007', NULL, 'Andi Pratama', '08129990006', 'infrastruktur', 'Jalan rusak setelah hujan deras', 'Laporan contoh (data demo): Jalan rusak setelah hujan deras. Mohon ditindaklanjuti oleh pihak berwenang.', NULL, 'RT 03 RW 01', 'resolved', 'medium', '2026-10-04 04:15:00', '2026-10-08 04:15:00', '2026-11-24 22:54:35', '2026-11-24 22:54:35', NULL, 'B83EC1', 0),
(8, 'ADU-2026-0008', NULL, 'Dewi Lestari', '08129990007', 'pelayanan', 'Antrean pelayanan terlalu lama', 'Laporan contoh (data demo): Antrean pelayanan terlalu lama. Mohon ditindaklanjuti oleh pihak berwenang.', NULL, 'Kantor Desa', 'resolved', 'low', '2026-10-09 01:15:00', '2026-10-13 01:15:00', '2026-11-24 22:54:35', '2026-11-24 22:54:35', NULL, 'D0FB77', 0),
(9, 'ADU-2026-0009', NULL, 'Budi Santoso', '08129990008', 'sosial', 'Usulan pendataan penerima bantuan', 'Laporan contoh (data demo): Usulan pendataan penerima bantuan. Mohon ditindaklanjuti oleh pihak berwenang.', NULL, 'Dusun C', 'closed', 'medium', '2026-10-13 05:15:00', '2026-10-17 05:15:00', '2026-11-24 22:54:35', '2026-11-24 22:54:35', NULL, '3BE85C', 0),
(10, 'ADU-2026-0010', NULL, 'Siti Aminah', '08129990009', 'keamanan', 'Kendaraan parkir sembarangan di jalan sempit', 'Laporan contoh (data demo): Kendaraan parkir sembarangan di jalan sempit. Mohon ditindaklanjuti oleh pihak berwenang.', NULL, 'RT 01 RW 02', 'resolved', 'low', '2026-10-18 02:15:00', '2026-10-22 02:15:00', '2026-11-24 22:54:35', '2026-11-24 22:54:35', NULL, 'CBA037', 0),
(11, 'ADU-2026-0011', NULL, 'Andi Pratama', '08129990010', 'lingkungan', 'Bau limbah dari usaha rumahan', 'Laporan contoh (data demo): Bau limbah dari usaha rumahan. Mohon ditindaklanjuti oleh pihak berwenang.', NULL, 'RT 04 RW 03', 'resolved', 'medium', '2026-10-22 06:15:00', '2026-10-26 06:15:00', '2026-11-24 22:54:35', '2026-11-24 22:54:35', NULL, 'D9F103', 0),
(12, 'ADU-2026-0012', NULL, 'Dewi Lestari', '08129990011', 'pelayanan', 'Informasi persyaratan surat kurang jelas', 'Laporan contoh (data demo): Informasi persyaratan surat kurang jelas. Mohon ditindaklanjuti oleh pihak berwenang.', NULL, 'Portal', 'closed', 'low', '2026-09-06 06:15:00', '2026-09-10 06:15:00', '2026-11-24 22:54:35', '2026-11-24 22:54:35', NULL, 'F3BB66', 0),
(13, 'ADU-2026-0013', NULL, 'Budi Santoso', '08129990012', 'sosial', 'Permohonan bantuan sembako warga lansia', 'Laporan contoh (data demo): Permohonan bantuan sembako warga lansia. Mohon ditindaklanjuti oleh pihak berwenang.', NULL, 'Dusun B', 'resolved', 'medium', '2026-09-14 06:15:00', '2026-09-18 06:15:00', '2026-11-24 22:54:35', '2026-11-24 22:54:35', NULL, '2277B6', 0),
(14, 'ADU-2026-0014', NULL, 'Siti Aminah', '08129990013', 'lingkungan', 'Selokan dangkal dan berbau', 'Laporan contoh (data demo): Selokan dangkal dan berbau. Mohon ditindaklanjuti oleh pihak berwenang.', NULL, 'RT 02 RW 02', 'closed', 'low', '2026-09-23 07:15:00', '2026-09-27 07:15:00', '2026-11-24 22:54:35', '2026-11-24 22:54:35', NULL, 'FD6A72', 0),
(15, 'ADU-2026-0015', NULL, 'Andi Pratama', '08129990014', 'infrastruktur', 'Permintaan perbaikan jembatan kecil', 'Laporan contoh (data demo): Permintaan perbaikan jembatan kecil. Mohon ditindaklanjuti oleh pihak berwenang.', NULL, 'Dusun C', 'resolved', 'medium', '2026-08-07 07:15:00', '2026-08-11 07:15:00', '2026-11-24 22:54:35', '2026-11-24 22:54:35', NULL, '8A41F7', 0),
(16, 'ADU-2026-0016', NULL, 'Dewi Lestari', '08129990015', 'pelayanan', 'Keterlambatan penerbitan surat keterangan', 'Laporan contoh (data demo): Keterlambatan penerbitan surat keterangan. Mohon ditindaklanjuti oleh pihak berwenang.', NULL, 'Kantor Desa', 'closed', 'low', '2026-08-20 04:15:00', '2026-08-24 04:15:00', '2026-11-24 22:54:35', '2026-11-24 22:54:35', NULL, 'C104E7', 0),
(17, 'ADU-2026-0017', NULL, 'Budi Santoso', '08129990016', 'permohonan_informasi', 'Permohonan salinan APBDes 2026', 'Laporan contoh (data demo): Permohonan salinan APBDes 2026. Mohon ditindaklanjuti oleh pihak berwenang.', NULL, '-', 'resolved', 'low', '2026-11-11 03:15:00', '2026-11-15 03:15:00', '2026-11-24 22:54:35', '2026-11-24 22:54:35', NULL, 'EC4C02', 0);

-- --------------------------------------------------------

--
-- Table structure for table `complaint_responses`
--

CREATE TABLE `complaint_responses` (
  `id` bigint(20) UNSIGNED NOT NULL,
  `complaint_id` bigint(20) UNSIGNED NOT NULL,
  `user_id` bigint(20) UNSIGNED NOT NULL,
  `response` text NOT NULL,
  `attachment` varchar(255) DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `complaint_responses`
--

INSERT INTO `complaint_responses` (`id`, `complaint_id`, `user_id`, `response`, `attachment`, `created_at`) VALUES
(1, 1, 4, 'Laporan diterima dan sedang ditindaklanjuti oleh petugas terkait.', NULL, '2026-11-04 03:15:00'),
(2, 5, 4, 'Laporan diterima dan sedang ditindaklanjuti oleh petugas terkait.', NULL, '2026-11-16 07:15:00'),
(3, 6, 4, 'Laporan diterima dan sedang ditindaklanjuti oleh petugas terkait.', NULL, '2026-11-17 08:15:00'),
(4, 7, 4, 'Terima kasih atas laporannya. Laporan telah ditindaklanjuti dan dinyatakan selesai.', NULL, '2026-10-05 04:15:00'),
(5, 8, 4, 'Terima kasih atas laporannya. Laporan telah ditindaklanjuti dan dinyatakan selesai.', NULL, '2026-10-10 01:15:00'),
(6, 9, 4, 'Terima kasih atas laporannya. Laporan telah ditindaklanjuti dan dinyatakan selesai.', NULL, '2026-10-14 05:15:00'),
(7, 10, 4, 'Terima kasih atas laporannya. Laporan telah ditindaklanjuti dan dinyatakan selesai.', NULL, '2026-10-19 02:15:00'),
(8, 11, 4, 'Terima kasih atas laporannya. Laporan telah ditindaklanjuti dan dinyatakan selesai.', NULL, '2026-10-23 06:15:00'),
(9, 12, 4, 'Terima kasih atas laporannya. Laporan telah ditindaklanjuti dan dinyatakan selesai.', NULL, '2026-09-07 06:15:00'),
(10, 13, 4, 'Terima kasih atas laporannya. Laporan telah ditindaklanjuti dan dinyatakan selesai.', NULL, '2026-09-15 06:15:00'),
(11, 14, 4, 'Terima kasih atas laporannya. Laporan telah ditindaklanjuti dan dinyatakan selesai.', NULL, '2026-09-24 07:15:00'),
(12, 15, 4, 'Terima kasih atas laporannya. Laporan telah ditindaklanjuti dan dinyatakan selesai.', NULL, '2026-08-08 07:15:00'),
(13, 16, 4, 'Terima kasih atas laporannya. Laporan telah ditindaklanjuti dan dinyatakan selesai.', NULL, '2026-08-21 04:15:00'),
(14, 17, 4, 'Terima kasih atas laporannya. Laporan telah ditindaklanjuti dan dinyatakan selesai.', NULL, '2026-11-12 03:15:00');

-- --------------------------------------------------------

--
-- Table structure for table `development_progress`
--

CREATE TABLE `development_progress` (
  `id` bigint(20) UNSIGNED NOT NULL,
  `village_program_id` bigint(20) UNSIGNED NOT NULL,
  `title` varchar(255) NOT NULL,
  `percentage` tinyint(3) UNSIGNED NOT NULL DEFAULT 0 COMMENT '0-100',
  `description` text DEFAULT NULL,
  `photo` varchar(255) DEFAULT NULL,
  `location` varchar(255) DEFAULT NULL,
  `reported_by` bigint(20) UNSIGNED NOT NULL,
  `reported_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `development_progress`
--

INSERT INTO `development_progress` (`id`, `village_program_id`, `title`, `percentage`, `description`, `photo`, `location`, `reported_by`, `reported_at`, `created_at`, `updated_at`) VALUES
(1, 1, 'Laporan progres 1', 29, 'Laporan contoh (data demo).', NULL, 'Dusun A', 6, '2026-09-25 22:54:21', '2026-11-24 22:54:21', '2026-11-24 22:54:21'),
(2, 1, 'Laporan progres 2', 54, 'Laporan contoh (data demo).', NULL, 'Dusun A', 6, '2026-10-25 22:54:21', '2026-11-24 22:54:21', '2026-11-24 22:54:21'),
(3, 1, 'Laporan progres 3', 72, 'Laporan contoh (data demo).', NULL, 'Dusun A', 6, '2026-11-21 22:54:21', '2026-11-24 22:54:21', '2026-11-24 22:54:21'),
(4, 2, 'Laporan progres 1', 22, 'Laporan contoh (data demo).', NULL, 'RT 03 RW 02', 6, '2026-09-30 22:54:21', '2026-11-24 22:54:21', '2026-11-24 22:54:21'),
(5, 2, 'Laporan progres 2', 41, 'Laporan contoh (data demo).', NULL, 'RT 03 RW 02', 6, '2026-10-30 22:54:21', '2026-11-24 22:54:21', '2026-11-24 22:54:21'),
(6, 2, 'Laporan progres 3', 55, 'Laporan contoh (data demo).', NULL, 'RT 03 RW 02', 6, '2026-11-20 22:54:21', '2026-11-24 22:54:21', '2026-11-24 22:54:21'),
(7, 3, 'Laporan progres 1', 12, 'Laporan contoh (data demo).', NULL, 'Dusun B', 6, '2026-08-26 22:54:21', '2026-11-24 22:54:21', '2026-11-24 22:54:21'),
(8, 3, 'Laporan progres 2', 23, 'Laporan contoh (data demo).', NULL, 'Dusun B', 6, '2026-10-10 22:54:21', '2026-11-24 22:54:21', '2026-11-24 22:54:21'),
(9, 3, 'Laporan progres 3', 30, 'Laporan contoh (data demo).', NULL, 'Dusun B', 6, '2026-11-12 22:54:21', '2026-11-24 22:54:21', '2026-11-24 22:54:21'),
(10, 4, 'Laporan progres 1', 40, 'Laporan contoh (data demo).', NULL, 'Jalan utama & gang', 6, '2026-07-27 22:54:21', '2026-11-24 22:54:21', '2026-11-24 22:54:21'),
(11, 4, 'Laporan progres 2', 75, 'Laporan contoh (data demo).', NULL, 'Jalan utama & gang', 6, '2026-09-15 22:54:21', '2026-11-24 22:54:21', '2026-11-24 22:54:21'),
(12, 4, 'Laporan progres 3', 100, 'Laporan contoh (data demo).', NULL, 'Jalan utama & gang', 6, '2026-10-15 22:54:21', '2026-11-24 22:54:21', '2026-11-24 22:54:21'),
(13, 5, 'Laporan progres 1', 24, 'Laporan contoh (data demo).', NULL, 'Balai Desa', 2, '2026-09-15 22:54:21', '2026-11-24 22:54:21', '2026-11-24 22:54:21'),
(14, 5, 'Laporan progres 2', 45, 'Laporan contoh (data demo).', NULL, 'Balai Desa', 2, '2026-10-20 22:54:21', '2026-11-24 22:54:21', '2026-11-24 22:54:21'),
(15, 5, 'Laporan progres 3', 60, 'Laporan contoh (data demo).', NULL, 'Balai Desa', 2, '2026-11-18 22:54:21', '2026-11-24 22:54:21', '2026-11-24 22:54:21'),
(16, 6, 'Laporan progres 1', 26, 'Laporan contoh (data demo).', NULL, 'Seluruh dusun', 4, '2026-09-05 22:54:21', '2026-11-24 22:54:21', '2026-11-24 22:54:21'),
(17, 6, 'Laporan progres 2', 49, 'Laporan contoh (data demo).', NULL, 'Seluruh dusun', 4, '2026-10-15 22:54:21', '2026-11-24 22:54:21', '2026-11-24 22:54:21'),
(18, 6, 'Laporan progres 3', 65, 'Laporan contoh (data demo).', NULL, 'Seluruh dusun', 4, '2026-11-16 22:54:21', '2026-11-24 22:54:21', '2026-11-24 22:54:21'),
(19, 8, 'Laporan progres 1', 8, 'Laporan contoh (data demo).', NULL, 'Batas desa', 6, '2026-10-15 22:54:21', '2026-11-24 22:54:21', '2026-11-24 22:54:21'),
(20, 8, 'Laporan progres 2', 15, 'Laporan contoh (data demo).', NULL, 'Batas desa', 6, '2026-11-10 22:54:21', '2026-11-24 22:54:21', '2026-11-24 22:54:21'),
(21, 8, 'Laporan progres 3', 20, 'Laporan contoh (data demo).', NULL, 'Batas desa', 6, '2026-11-19 22:54:21', '2026-11-24 22:54:21', '2026-11-24 22:54:21'),
(22, 9, 'Laporan progres 1', 32, 'Laporan contoh (data demo).', NULL, 'Kantor Desa', 2, '2026-08-26 22:54:21', '2026-11-24 22:54:21', '2026-11-24 22:54:21'),
(23, 9, 'Laporan progres 2', 60, 'Laporan contoh (data demo).', NULL, 'Kantor Desa', 2, '2026-10-10 22:54:21', '2026-11-24 22:54:21', '2026-11-24 22:54:21'),
(24, 9, 'Laporan progres 3', 80, 'Laporan contoh (data demo).', NULL, 'Kantor Desa', 2, '2026-11-17 22:54:21', '2026-11-24 22:54:21', '2026-11-24 22:54:21'),
(25, 10, 'Laporan progres 1', 16, 'Laporan contoh (data demo).', NULL, 'Area persawahan', 6, '2026-09-10 22:54:21', '2026-11-24 22:54:21', '2026-11-24 22:54:21'),
(26, 10, 'Laporan progres 2', 30, 'Laporan contoh (data demo).', NULL, 'Area persawahan', 6, '2026-10-05 22:54:21', '2026-11-24 22:54:21', '2026-11-24 22:54:21'),
(27, 10, 'Laporan progres 3', 40, 'Laporan contoh (data demo).', NULL, 'Area persawahan', 6, '2026-10-17 22:54:21', '2026-11-24 22:54:21', '2026-11-24 22:54:21'),
(28, 11, 'Laporan progres 1', 30, 'Laporan contoh (data demo).', NULL, 'Seluruh dusun', 4, '2026-08-26 22:54:21', '2026-11-24 22:54:21', '2026-11-24 22:54:21'),
(29, 11, 'Laporan progres 2', 56, 'Laporan contoh (data demo).', NULL, 'Seluruh dusun', 4, '2026-10-10 22:54:21', '2026-11-24 22:54:21', '2026-11-24 22:54:21'),
(30, 11, 'Laporan progres 3', 75, 'Laporan contoh (data demo).', NULL, 'Seluruh dusun', 4, '2026-11-14 22:54:21', '2026-11-24 22:54:21', '2026-11-24 22:54:21');

-- --------------------------------------------------------

--
-- Table structure for table `dispositions`
--

CREATE TABLE `dispositions` (
  `id` bigint(20) UNSIGNED NOT NULL,
  `disposition_number` varchar(255) NOT NULL COMMENT 'Mis. DSP-2026-001',
  `from_user_id` bigint(20) UNSIGNED NOT NULL,
  `to_user_id` bigint(20) UNSIGNED NOT NULL,
  `related_type` varchar(255) DEFAULT NULL,
  `related_id` bigint(20) UNSIGNED DEFAULT NULL,
  `subject` varchar(255) NOT NULL,
  `instruction` text DEFAULT NULL,
  `status` enum('pending','in_progress','done','rejected') NOT NULL DEFAULT 'pending',
  `due_date` date DEFAULT NULL,
  `completed_at` timestamp NULL DEFAULT NULL,
  `notes` text DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `dispositions`
--

INSERT INTO `dispositions` (`id`, `disposition_number`, `from_user_id`, `to_user_id`, `related_type`, `related_id`, `subject`, `instruction`, `status`, `due_date`, `completed_at`, `notes`, `created_at`, `updated_at`) VALUES
(1, 'DSP-2026-001', 1, 6, 'App\\Models\\Complaint', 1, 'Tinjau lokasi jalan berlubang RT 01 RW 03', 'Lakukan survei lokasi dan laporkan estimasi perbaikan.', 'in_progress', '2026-11-28', NULL, NULL, '2026-11-24 22:54:35', '2026-11-24 22:54:35'),
(2, 'DSP-2026-002', 1, 6, 'App\\Models\\Complaint', 2, 'Perbaiki lampu jalan padam di Dusun B', 'Koordinasikan penggantian lampu dengan tim PJU.', 'pending', '2026-11-30', NULL, NULL, '2026-11-24 22:54:35', '2026-11-24 22:54:35'),
(3, 'DSP-2026-003', 1, 6, 'App\\Models\\Complaint', 3, 'Bersihkan saluran tersumbat RT 04 RW 02', 'Jadwalkan kerja bakti bersama ketua RT.', 'pending', '2026-11-27', NULL, NULL, '2026-11-24 22:54:35', '2026-11-24 22:54:35'),
(4, 'DSP-2026-004', 1, 4, NULL, NULL, 'Percepat penyelesaian permohonan yang melewati SLA', 'Tinjau permohonan berstatus diproses lebih dari batas waktu.', 'in_progress', '2026-11-26', NULL, NULL, '2026-11-24 22:54:35', '2026-11-24 22:54:35'),
(5, 'DSP-DEMO-L06', 2, 5, 'App\\Models\\IncomingLetter', 6, 'Tindak lanjut: Usulan musyawarah desa perencanaan pembangunan', 'Mohon ditindaklanjuti sesuai untuk dijadwalkan (data demo).', 'in_progress', '2026-11-17', NULL, NULL, '2026-11-24 22:54:35', '2026-11-24 22:54:35'),
(6, 'DSP-DEMO-L07', 2, 5, 'App\\Models\\IncomingLetter', 7, 'Tindak lanjut: Verifikasi lokasi perbaikan jalan lingkungan', 'Mohon ditindaklanjuti sesuai untuk verifikasi lapangan (data demo).', 'in_progress', '2026-11-12', NULL, NULL, '2026-11-24 22:54:35', '2026-11-24 22:54:35'),
(7, 'DSP-DEMO-L08', 2, 5, 'App\\Models\\IncomingLetter', 8, 'Tindak lanjut: Permintaan laporan realisasi dana desa semester', 'Mohon ditindaklanjuti sesuai untuk dilaporkan (data demo).', 'in_progress', '2026-11-10', NULL, NULL, '2026-11-24 22:54:35', '2026-11-24 22:54:35'),
(8, 'DSP-DEMO-L09', 2, 5, 'App\\Models\\IncomingLetter', 9, 'Tindak lanjut: Verifikasi administratif daftar penerima bantuan', 'Mohon ditindaklanjuti sesuai untuk verifikasi administratif (data demo).', 'done', '2026-11-04', '2026-11-02 17:00:00', NULL, '2026-11-24 22:54:35', '2026-11-24 22:54:35'),
(9, 'DSP-DEMO-L10', 2, 5, 'App\\Models\\IncomingLetter', 10, 'Tindak lanjut: Permohonan penggunaan balai desa untuk kegiatan pemuda', 'Mohon ditindaklanjuti sesuai untuk persetujuan (data demo).', 'done', '2026-11-01', '2026-10-30 17:00:00', NULL, '2026-11-24 22:54:35', '2026-11-24 22:54:35'),
(10, 'DSP-DEMO-L11', 2, 5, 'App\\Models\\IncomingLetter', 11, 'Tindak lanjut: Sosialisasi pemanfaatan sistem informasi desa', 'Mohon ditindaklanjuti sesuai untuk diketahui (data demo).', 'done', '2026-10-29', '2026-10-27 17:00:00', NULL, '2026-11-24 22:54:35', '2026-11-24 22:54:35'),
(11, 'DSP-DEMO-L12', 2, 5, 'App\\Models\\IncomingLetter', 12, 'Tindak lanjut: Permintaan klarifikasi dokumen perencanaan', 'Mohon ditindaklanjuti sesuai untuk klarifikasi (data demo).', 'done', '2026-10-26', '2026-10-24 17:00:00', NULL, '2026-11-24 22:54:35', '2026-11-24 22:54:35');

-- --------------------------------------------------------

--
-- Table structure for table `documents`
--

CREATE TABLE `documents` (
  `id` bigint(20) UNSIGNED NOT NULL,
  `category_id` bigint(20) UNSIGNED NOT NULL,
  `title` varchar(255) NOT NULL,
  `slug` varchar(255) NOT NULL,
  `description` text DEFAULT NULL,
  `file_path` varchar(255) NOT NULL,
  `file_name` varchar(255) NOT NULL,
  `file_type` varchar(20) DEFAULT NULL,
  `file_size` bigint(20) UNSIGNED DEFAULT NULL COMMENT 'Ukuran file dalam byte',
  `period` varchar(255) DEFAULT NULL COMMENT 'Mis. "2021-2026" atau "2025"',
  `access_level` enum('public','staff','kades') NOT NULL DEFAULT 'staff' COMMENT 'Menentukan siapa yang bisa melihat dokumen ini',
  `status` enum('draft','published','archived') NOT NULL DEFAULT 'draft',
  `views_count` int(10) UNSIGNED NOT NULL DEFAULT 0,
  `uploaded_by` bigint(20) UNSIGNED NOT NULL,
  `published_at` timestamp NULL DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  `deleted_at` timestamp NULL DEFAULT NULL,
  `year` smallint(5) UNSIGNED DEFAULT NULL,
  `tags` longtext CHARACTER SET utf8mb4 COLLATE utf8mb4_bin DEFAULT NULL CHECK (json_valid(`tags`)),
  `version` smallint(5) UNSIGNED NOT NULL DEFAULT 1,
  `extraction_status` varchar(20) NOT NULL DEFAULT 'pending' COMMENT 'pending | extracted | ocr | metadata_only | failed',
  `page_count` smallint(5) UNSIGNED DEFAULT NULL,
  `indexed_at` timestamp NULL DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `documents`
--

INSERT INTO `documents` (`id`, `category_id`, `title`, `slug`, `description`, `file_path`, `file_name`, `file_type`, `file_size`, `period`, `access_level`, `status`, `views_count`, `uploaded_by`, `published_at`, `created_at`, `updated_at`, `deleted_at`, `year`, `tags`, `version`, `extraction_status`, `page_count`, `indexed_at`) VALUES
(1, 1, 'RPJMDes 2021-2027', 'rpjmdes-2021-2027', 'Rencana Pembangunan Jangka Menengah Desa Penambangan periode 2021-2027 (dokumen contoh).', 'documents/seed/rpjmdes-2021-2027.txt', 'rpjmdes-2021-2027.txt', 'txt', 480, '2021-2027', 'public', 'published', 6, 5, '2026-11-21 22:54:22', '2026-11-24 22:54:22', '2026-11-24 22:54:22', NULL, 2021, '[\"perencanaan\",\"jangka menengah\"]', 1, 'extracted', 2, '2026-11-24 22:54:22'),
(2, 1, 'RPJMDes Perubahan 2024', 'rpjmdes-perubahan-2024', 'Perubahan RPJMDes tahun 2024 untuk menyesuaikan prioritas pembangunan (dokumen contoh).', 'documents/seed/rpjmdes-perubahan-2024.txt', 'rpjmdes-perubahan-2024.txt', 'txt', 287, 'Tahun 2024', 'public', 'published', 107, 5, '2026-11-17 22:54:24', '2026-11-24 22:54:24', '2026-11-24 22:54:24', NULL, 2024, '[\"perencanaan\",\"perubahan\"]', 1, 'extracted', 2, '2026-11-24 22:54:24'),
(3, 2, 'RKPDes 2026', 'rkpdes-2026', 'Rencana Kerja Pemerintah Desa Penambangan tahun 2026 beserta target dan penanggung jawab (dokumen contoh).', 'documents/seed/rkpdes-2026.txt', 'rkpdes-2026.txt', 'txt', 552, 'Tahun 2026', 'public', 'published', 107, 5, '2026-11-13 22:54:24', '2026-11-24 22:54:24', '2026-11-24 22:54:24', NULL, 2026, '[\"rencana kerja\",\"2026\",\"target\"]', 1, 'extracted', 2, '2026-11-24 22:54:24'),
(4, 2, 'RKPDes 2025', 'rkpdes-2025', 'Rencana Kerja Pemerintah Desa tahun 2025 (dokumen contoh).', 'documents/seed/rkpdes-2025.txt', 'rkpdes-2025.txt', 'txt', 255, 'Tahun 2025', 'public', 'published', 191, 5, '2026-11-09 22:54:26', '2026-11-24 22:54:26', '2026-11-24 22:54:26', NULL, 2025, '[\"rencana kerja\",\"2025\"]', 1, 'extracted', 2, '2026-11-24 22:54:26'),
(5, 2, 'RKPDes 2024', 'rkpdes-2024', 'RKPDes tahun 2024 (diarsipkan).', 'documents/seed/rkpdes-2024.txt', 'rkpdes-2024.txt', 'txt', 99, 'Tahun 2024', 'public', 'archived', 0, 5, NULL, '2026-11-24 22:54:26', '2026-11-24 22:54:26', NULL, 2024, '[\"rencana kerja\",\"2024\",\"arsip\"]', 1, 'extracted', 1, '2026-11-24 22:54:26'),
(6, 3, 'APBDes 2026', 'apbdes-2026', 'Anggaran Pendapatan dan Belanja Desa Penambangan tahun 2026 (data dummy).', 'documents/seed/apbdes-2026.txt', 'apbdes-2026.txt', 'txt', 610, 'Tahun 2026', 'public', 'published', 157, 5, '2026-11-01 22:54:26', '2026-11-24 22:54:26', '2026-11-24 22:54:26', NULL, 2026, '[\"anggaran\",\"belanja\",\"pendapatan\",\"2026\"]', 1, 'extracted', 2, '2026-11-24 22:54:26'),
(7, 3, 'APBDes Perubahan 2026', 'apbdes-perubahan-2026', 'Rancangan perubahan APBDes 2026 (draft internal).', 'documents/seed/apbdes-perubahan-2026.txt', 'apbdes-perubahan-2026.txt', 'txt', 192, 'Tahun 2026', 'staff', 'draft', 0, 5, NULL, '2026-11-24 22:54:28', '2026-11-24 22:54:28', NULL, 2026, '[\"anggaran\",\"perubahan\",\"draft\"]', 1, 'extracted', 1, '2026-11-24 22:54:28'),
(8, 3, 'APBDes 2025', 'apbdes-2025', 'APBDes tahun 2025 (data dummy).', 'documents/seed/apbdes-2025.txt', 'apbdes-2025.txt', 'txt', 230, 'Tahun 2025', 'public', 'published', 62, 5, '2026-10-24 22:54:28', '2026-11-24 22:54:28', '2026-11-24 22:54:28', NULL, 2025, '[\"anggaran\",\"2025\"]', 1, 'extracted', 2, '2026-11-24 22:54:28'),
(9, 4, 'Peraturan Desa tentang APBDes 2026', 'peraturan-desa-tentang-apbdes-2026', 'Peraturan Desa penetapan APBDes tahun anggaran 2026 (dokumen contoh).', 'documents/seed/peraturan-desa-tentang-apbdes-2026.txt', 'peraturan-desa-tentang-apbdes-2026.txt', 'txt', 327, 'Tahun 2026', 'public', 'published', 54, 5, '2026-10-20 22:54:28', '2026-11-24 22:54:28', '2026-11-24 22:54:28', NULL, 2026, '[\"perdes\",\"apbdes\"]', 1, 'extracted', 2, '2026-11-24 22:54:28'),
(10, 4, 'Peraturan Desa tentang Retribusi Pasar Desa', 'peraturan-desa-tentang-retribusi-pasar-desa', 'Pengaturan retribusi pasar desa (dokumen contoh).', 'documents/seed/peraturan-desa-tentang-retribusi-pasar-desa.txt', 'peraturan-desa-tentang-retribusi-pasar-desa.txt', 'txt', 259, 'Tahun 2023', 'public', 'published', 183, 5, '2026-10-16 22:54:28', '2026-11-24 22:54:28', '2026-11-24 22:54:28', NULL, 2023, '[\"perdes\",\"retribusi\",\"pasar\"]', 1, 'extracted', 2, '2026-11-24 22:54:28'),
(11, 4, 'Peraturan Desa tentang Kerja Sama Antar Desa', 'peraturan-desa-tentang-kerja-sama-antar-desa', 'Ketentuan kerja sama antar desa (dokumen contoh).', 'documents/seed/peraturan-desa-tentang-kerja-sama-antar-desa.txt', 'peraturan-desa-tentang-kerja-sama-antar-desa.txt', 'txt', 159, 'Tahun 2022', 'public', 'published', 18, 5, '2026-10-12 22:54:28', '2026-11-24 22:54:28', '2026-11-24 22:54:28', NULL, 2022, '[\"perdes\",\"kerja sama\"]', 1, 'extracted', 1, '2026-11-24 22:54:28'),
(12, 5, 'Peraturan Kepala Desa tentang Pengelolaan Aset Desa', 'peraturan-kepala-desa-tentang-pengelolaan-aset-desa', 'Tata cara inventarisasi dan pemeliharaan aset desa (internal).', 'documents/seed/peraturan-kepala-desa-tentang-pengelolaan-aset-desa.txt', 'peraturan-kepala-desa-tentang-pengelolaan-aset-desa.txt', 'txt', 164, 'Tahun 2024', 'staff', 'published', 206, 5, '2026-10-08 22:54:28', '2026-11-24 22:54:28', '2026-11-24 22:54:28', NULL, 2024, '[\"perkades\",\"aset\"]', 1, 'extracted', 1, '2026-11-24 22:54:28'),
(13, 5, 'Peraturan Kepala Desa tentang Pedoman Pelayanan Publik', 'peraturan-kepala-desa-tentang-pedoman-pelayanan-publik', 'Pedoman standar pelayanan publik desa (dokumen contoh).', 'documents/seed/peraturan-kepala-desa-tentang-pedoman-pelayanan-publik.txt', 'peraturan-kepala-desa-tentang-pedoman-pelayanan-publik.txt', 'txt', 261, 'Tahun 2025', 'public', 'published', 93, 5, '2026-10-04 22:54:28', '2026-11-24 22:54:28', '2026-11-24 22:54:28', NULL, 2025, '[\"perkades\",\"pelayanan\"]', 1, 'extracted', 2, '2026-11-24 22:54:28'),
(14, 6, 'SK Kepala Desa tentang Tim Pelaksana Kegiatan 2026', 'sk-kepala-desa-tentang-tim-pelaksana-kegiatan-2026', 'Penetapan Tim Pelaksana Kegiatan pembangunan tahun 2026 (dokumen contoh).', 'documents/seed/sk-kepala-desa-tentang-tim-pelaksana-kegiatan-2026.txt', 'sk-kepala-desa-tentang-tim-pelaksana-kegiatan-2026.txt', 'txt', 303, 'Tahun 2026', 'public', 'published', 168, 5, '2026-09-30 22:54:28', '2026-11-24 22:54:28', '2026-11-24 22:54:28', NULL, 2026, '[\"sk\",\"tpk\",\"2026\"]', 1, 'extracted', 2, '2026-11-24 22:54:28'),
(15, 6, 'SK Kepala Desa tentang Penetapan PPID', 'sk-kepala-desa-tentang-penetapan-ppid', 'Penetapan Pejabat Pengelola Informasi dan Dokumentasi desa (dokumen contoh).', 'documents/seed/sk-kepala-desa-tentang-penetapan-ppid.txt', 'sk-kepala-desa-tentang-penetapan-ppid.txt', 'txt', 149, 'Tahun 2025', 'public', 'published', 203, 5, '2026-09-26 22:54:28', '2026-11-24 22:54:28', '2026-11-24 22:54:28', NULL, 2025, '[\"sk\",\"ppid\"]', 1, 'extracted', 1, '2026-11-24 22:54:28'),
(16, 6, 'SK Kepala Desa tentang Kader Posyandu', 'sk-kepala-desa-tentang-kader-posyandu', 'Penetapan kader posyandu (dokumen contoh).', 'documents/seed/sk-kepala-desa-tentang-kader-posyandu.txt', 'sk-kepala-desa-tentang-kader-posyandu.txt', 'txt', 135, 'Tahun 2026', 'public', 'published', 97, 5, '2026-09-22 22:54:28', '2026-11-24 22:54:28', '2026-11-24 22:54:28', NULL, 2026, '[\"sk\",\"posyandu\"]', 1, 'extracted', 1, '2026-11-24 22:54:28'),
(17, 7, 'SOP Pelayanan Surat Keterangan Domisili', 'sop-pelayanan-surat-keterangan-domisili', 'Prosedur pelayanan surat keterangan domisili (dokumen contoh).', 'documents/seed/sop-pelayanan-surat-keterangan-domisili.txt', 'sop-pelayanan-surat-keterangan-domisili.txt', 'txt', 317, 'Tahun 2025', 'public', 'published', 37, 5, '2026-09-18 22:54:28', '2026-11-24 22:54:28', '2026-11-24 22:54:28', NULL, 2025, '[\"sop\",\"domisili\",\"surat\"]', 1, 'extracted', 2, '2026-11-24 22:54:28'),
(18, 7, 'SOP Pengelolaan Pengaduan Masyarakat', 'sop-pengelolaan-pengaduan-masyarakat', 'Alur penerimaan dan penanganan pengaduan (dokumen contoh).', 'documents/seed/sop-pengelolaan-pengaduan-masyarakat.txt', 'sop-pengelolaan-pengaduan-masyarakat.txt', 'txt', 301, 'Tahun 2025', 'public', 'published', 193, 5, '2026-09-14 22:54:30', '2026-11-24 22:54:30', '2026-11-24 22:54:30', NULL, 2025, '[\"sop\",\"pengaduan\"]', 1, 'extracted', 2, '2026-11-24 22:54:30'),
(19, 7, 'SOP Permohonan Informasi Publik', 'sop-permohonan-informasi-publik', 'Prosedur permohonan informasi publik (dokumen contoh).', 'documents/seed/sop-permohonan-informasi-publik.txt', 'sop-permohonan-informasi-publik.txt', 'txt', 174, 'Tahun 2025', 'public', 'published', 12, 5, '2026-09-10 22:54:30', '2026-11-24 22:54:30', '2026-11-24 22:54:30', NULL, 2025, '[\"sop\",\"ppid\"]', 1, 'extracted', 1, '2026-11-24 22:54:30'),
(20, 8, 'Laporan Realisasi APBDes Semester I 2026', 'laporan-realisasi-apbdes-semester-i-2026', 'Laporan realisasi anggaran semester I tahun 2026 (data dummy).', 'documents/seed/laporan-realisasi-apbdes-semester-i-2026.txt', 'laporan-realisasi-apbdes-semester-i-2026.txt', 'txt', 355, 'Tahun 2026', 'public', 'published', 195, 5, '2026-09-06 22:54:30', '2026-11-24 22:54:30', '2026-11-24 22:54:30', NULL, 2026, '[\"laporan\",\"realisasi\",\"semester I\"]', 1, 'extracted', 2, '2026-11-24 22:54:30'),
(21, 8, 'Laporan Pertanggungjawaban Realisasi APBDes 2025', 'laporan-pertanggungjawaban-realisasi-apbdes-2025', 'LPJ realisasi APBDes tahun 2025 (dokumen contoh).', 'documents/seed/laporan-pertanggungjawaban-realisasi-apbdes-2025.txt', 'laporan-pertanggungjawaban-realisasi-apbdes-2025.txt', 'txt', 163, 'Tahun 2025', 'public', 'published', 164, 5, '2026-09-02 22:54:32', '2026-11-24 22:54:32', '2026-11-24 22:54:32', NULL, 2025, '[\"laporan\",\"lpj\",\"2025\"]', 1, 'extracted', 1, '2026-11-24 22:54:32'),
(22, 8, 'Laporan Kinerja Pemerintah Desa 2025', 'laporan-kinerja-pemerintah-desa-2025', 'Laporan kinerja instansi pemerintah desa tahun 2025 (dokumen contoh).', 'documents/seed/laporan-kinerja-pemerintah-desa-2025.txt', 'laporan-kinerja-pemerintah-desa-2025.txt', 'txt', 213, 'Tahun 2025', 'public', 'published', 140, 5, '2026-08-29 22:54:32', '2026-11-24 22:54:32', '2026-11-24 22:54:32', NULL, 2025, '[\"laporan\",\"kinerja\",\"sakip\"]', 1, 'extracted', 1, '2026-11-24 22:54:32'),
(23, 9, 'Proposal Bantuan Alat UMKM', 'proposal-bantuan-alat-umkm', 'Proposal pengadaan alat bagi kelompok UMKM (internal).', 'documents/seed/proposal-bantuan-alat-umkm.txt', 'proposal-bantuan-alat-umkm.txt', 'txt', 133, 'Tahun 2026', 'staff', 'published', 137, 5, '2026-08-25 22:54:32', '2026-11-24 22:54:32', '2026-11-24 22:54:32', NULL, 2026, '[\"proposal\",\"umkm\"]', 1, 'extracted', 1, '2026-11-24 22:54:32'),
(24, 9, 'Proposal Rehabilitasi Balai Dusun B', 'proposal-rehabilitasi-balai-dusun-b', 'Proposal rehabilitasi Balai Dusun B (internal).', 'documents/seed/proposal-rehabilitasi-balai-dusun-b.txt', 'proposal-rehabilitasi-balai-dusun-b.txt', 'txt', 165, 'Tahun 2026', 'staff', 'published', 94, 5, '2026-08-21 22:54:32', '2026-11-24 22:54:32', '2026-11-24 22:54:32', NULL, 2026, '[\"proposal\",\"balai dusun\"]', 1, 'extracted', 1, '2026-11-24 22:54:32'),
(25, 10, 'Notulen Musyawarah Desa Penyusunan RKPDes 2026', 'notulen-musyawarah-desa-penyusunan-rkpdes-2026', 'Notulen musyawarah desa penyusunan RKPDes 2026 (dokumen contoh).', 'documents/seed/notulen-musyawarah-desa-penyusunan-rkpdes-2026.txt', 'notulen-musyawarah-desa-penyusunan-rkpdes-2026.txt', 'txt', 372, 'Tahun 2026', 'public', 'published', 111, 5, '2026-08-17 22:54:32', '2026-11-24 22:54:32', '2026-11-24 22:54:32', NULL, 2026, '[\"notulen\",\"musdes\",\"rkpdes\"]', 1, 'extracted', 2, '2026-11-24 22:54:32'),
(26, 10, 'Notulen Rapat Koordinasi Pemerintah Desa Agustus 2026', 'notulen-rapat-koordinasi-pemerintah-desa-agustus-2026', 'Notulen rapat koordinasi bulanan (internal).', 'documents/seed/notulen-rapat-koordinasi-pemerintah-desa-agustus-2026.txt', 'notulen-rapat-koordinasi-pemerintah-desa-agustus-2026.txt', 'txt', 194, 'Tahun 2026', 'staff', 'published', 137, 5, '2026-08-13 22:54:32', '2026-11-24 22:54:32', '2026-11-24 22:54:32', NULL, 2026, '[\"notulen\",\"rakor\"]', 1, 'extracted', 1, '2026-11-24 22:54:32'),
(27, 11, 'Dokumentasi Progres Jalan Dusun A Agustus 2026', 'dokumentasi-progres-jalan-dusun-a-agustus-2026', 'Dokumentasi progres pembangunan jalan Dusun A bulan Agustus 2026 (data dummy).', 'documents/seed/dokumentasi-progres-jalan-dusun-a-agustus-2026.txt', 'dokumentasi-progres-jalan-dusun-a-agustus-2026.txt', 'txt', 350, 'Tahun 2026', 'public', 'published', 210, 5, '2026-08-09 22:54:32', '2026-11-24 22:54:32', '2026-11-24 22:54:32', NULL, 2026, '[\"jalan\",\"dusun a\",\"progres\",\"dokumentasi\"]', 1, 'extracted', 2, '2026-11-24 22:54:32'),
(28, 11, 'Dokumentasi Progres Drainase RT 03 RW 02', 'dokumentasi-progres-drainase-rt-03-rw-02', 'Dokumentasi progres drainase RT 03 RW 02 (data dummy).', 'documents/seed/dokumentasi-progres-drainase-rt-03-rw-02.txt', 'dokumentasi-progres-drainase-rt-03-rw-02.txt', 'txt', 180, 'Tahun 2026', 'public', 'published', 150, 5, '2026-08-05 22:54:34', '2026-11-24 22:54:34', '2026-11-24 22:54:34', NULL, 2026, '[\"drainase\",\"progres\"]', 1, 'extracted', 1, '2026-11-24 22:54:34'),
(29, 11, 'Berita Acara Serah Terima Penerangan Jalan Umum', 'berita-acara-serah-terima-penerangan-jalan-umum', 'Berita acara serah terima PJU (dokumen contoh).', 'documents/seed/berita-acara-serah-terima-penerangan-jalan-umum.txt', 'berita-acara-serah-terima-penerangan-jalan-umum.txt', 'txt', 159, 'Tahun 2026', 'public', 'published', 184, 5, '2026-08-01 22:54:34', '2026-11-24 22:54:34', '2026-11-24 22:54:34', NULL, 2026, '[\"pju\",\"berita acara\"]', 1, 'extracted', 1, '2026-11-24 22:54:34'),
(30, 8, 'Laporan Kegiatan Posyandu Triwulan III 2026', 'laporan-kegiatan-posyandu-triwulan-iii-2026', 'Laporan kegiatan posyandu triwulan III (data dummy).', 'documents/seed/laporan-kegiatan-posyandu-triwulan-iii-2026.txt', 'laporan-kegiatan-posyandu-triwulan-iii-2026.txt', 'txt', 221, 'Tahun 2026', 'public', 'published', 181, 5, '2026-07-28 22:54:34', '2026-11-24 22:54:34', '2026-11-24 22:54:34', NULL, 2026, '[\"posyandu\",\"kesehatan\",\"laporan\"]', 1, 'extracted', 1, '2026-11-24 22:54:34'),
(31, 12, 'Surat Edaran Kerja Bakti Lingkungan', 'surat-edaran-kerja-bakti-lingkungan', 'Surat edaran ajakan kerja bakti lingkungan (dokumen contoh).', 'documents/seed/surat-edaran-kerja-bakti-lingkungan.txt', 'surat-edaran-kerja-bakti-lingkungan.txt', 'txt', 151, 'Tahun 2026', 'public', 'published', 174, 5, '2026-07-24 22:54:34', '2026-11-24 22:54:34', '2026-11-24 22:54:34', NULL, 2026, '[\"surat edaran\",\"kerja bakti\"]', 1, 'extracted', 1, '2026-11-24 22:54:34'),
(32, 12, 'Daftar Inventaris Aset Desa 2026', 'daftar-inventaris-aset-desa-2026', 'Daftar inventaris aset desa (internal).', 'documents/seed/daftar-inventaris-aset-desa-2026.txt', 'daftar-inventaris-aset-desa-2026.txt', 'txt', 161, 'Tahun 2026', 'staff', 'published', 74, 5, '2026-07-20 22:54:34', '2026-11-24 22:54:34', '2026-11-24 22:54:34', NULL, 2026, '[\"aset\",\"inventaris\"]', 1, 'extracted', 1, '2026-11-24 22:54:34'),
(33, 12, 'Catatan Evaluasi Kinerja Perangkat Desa', 'catatan-evaluasi-kinerja-perangkat-desa', 'Catatan evaluasi kinerja perangkat desa - hanya Kepala Desa.', 'documents/seed/catatan-evaluasi-kinerja-perangkat-desa.txt', 'catatan-evaluasi-kinerja-perangkat-desa.txt', 'txt', 168, 'Tahun 2026', 'kades', 'published', 111, 5, '2026-07-16 22:54:34', '2026-11-24 22:54:34', '2026-11-24 22:54:34', NULL, 2026, '[\"evaluasi\",\"internal\",\"rahasia\"]', 1, 'extracted', 1, '2026-11-24 22:54:34');

-- --------------------------------------------------------

--
-- Table structure for table `document_alerts`
--

CREATE TABLE `document_alerts` (
  `id` bigint(20) UNSIGNED NOT NULL,
  `alertable_type` varchar(255) DEFAULT NULL,
  `alertable_id` bigint(20) UNSIGNED DEFAULT NULL,
  `alert_type` varchar(255) NOT NULL COMMENT 'Mis. dokumen_kadaluarsa, persyaratan_kurang',
  `title` varchar(255) NOT NULL,
  `message` text NOT NULL,
  `severity` enum('info','warning','critical') NOT NULL DEFAULT 'warning',
  `status` enum('active','resolved','ignored') NOT NULL DEFAULT 'active',
  `resolved_by` bigint(20) UNSIGNED DEFAULT NULL,
  `resolved_at` timestamp NULL DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `document_alerts`
--

INSERT INTO `document_alerts` (`id`, `alertable_type`, `alertable_id`, `alert_type`, `title`, `message`, `severity`, `status`, `resolved_by`, `resolved_at`, `created_at`, `updated_at`) VALUES
(1, 'App\\Models\\VillageProgram', 3, 'dokumen_program_belum_tersedia', 'Dokumen program belum lengkap: Rehabilitasi Balai Dusun B', 'Dokumen RAB revisi belum diunggah.', 'warning', 'active', NULL, NULL, '2026-11-24 22:54:22', '2026-11-24 22:54:22'),
(2, 'App\\Models\\VillageProgram', 8, 'dokumen_program_belum_tersedia', 'Dokumen program belum lengkap: Pembangunan Gapura Batas Desa', 'Foto dokumentasi progres belum tersedia.', 'warning', 'active', NULL, NULL, '2026-11-24 22:54:22', '2026-11-24 22:54:22');

-- --------------------------------------------------------

--
-- Table structure for table `document_categories`
--

CREATE TABLE `document_categories` (
  `id` bigint(20) UNSIGNED NOT NULL,
  `name` varchar(255) NOT NULL,
  `slug` varchar(255) NOT NULL,
  `icon` varchar(255) DEFAULT NULL COMMENT 'Nama ikon Lucide, mis. file-text',
  `description` text DEFAULT NULL,
  `order_number` int(10) UNSIGNED NOT NULL DEFAULT 0,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `document_categories`
--

INSERT INTO `document_categories` (`id`, `name`, `slug`, `icon`, `description`, `order_number`, `created_at`, `updated_at`) VALUES
(1, 'RPJMDes', 'rpjmdes', 'target', 'Rencana Pembangunan Jangka Menengah Desa', 1, '2026-11-24 22:54:15', '2026-11-24 22:54:15'),
(2, 'RKPDes', 'rkpdes', 'calendar-clock', 'Rencana Kerja Pemerintah Desa (tahunan)', 2, '2026-11-24 22:54:15', '2026-11-24 22:54:15'),
(3, 'APBDes', 'apbdes', 'wallet', 'Anggaran Pendapatan dan Belanja Desa', 3, '2026-11-24 22:54:15', '2026-11-24 22:54:15'),
(4, 'Perdes', 'perdes', 'gavel', 'Peraturan Desa', 4, '2026-11-24 22:54:15', '2026-11-24 22:54:15'),
(5, 'Perkades', 'perkades', 'scroll-text', 'Peraturan Kepala Desa', 5, '2026-11-24 22:54:15', '2026-11-24 22:54:15'),
(6, 'SK Desa', 'sk-desa', 'stamp', 'Surat Keputusan Kepala Desa', 6, '2026-11-24 22:54:15', '2026-11-24 22:54:15'),
(7, 'SOP', 'sop', 'list-checks', 'Standar Operasional Prosedur pelayanan desa', 7, '2026-11-24 22:54:15', '2026-11-24 22:54:15'),
(8, 'Laporan', 'laporan', 'file-bar-chart', 'Laporan pertanggungjawaban & kegiatan desa', 8, '2026-11-24 22:54:15', '2026-11-24 22:54:15'),
(9, 'Proposal', 'proposal', 'file-signature', 'Proposal kegiatan/bantuan', 9, '2026-11-24 22:54:15', '2026-11-24 22:54:15'),
(10, 'Notulen', 'notulen', 'notebook-pen', 'Notulen rapat & musyawarah', 10, '2026-11-24 22:54:15', '2026-11-24 22:54:15'),
(11, 'Dokumentasi Pembangunan', 'dokumentasi-pembangunan', 'hard-hat', 'Dokumentasi progres pembangunan', 11, '2026-11-24 22:54:15', '2026-11-24 22:54:15'),
(12, 'Dokumen Administrasi', 'administrasi', 'folder-archive', 'Surat-menyurat & dokumen administrasi', 12, '2026-11-24 22:54:15', '2026-11-24 22:54:15');

-- --------------------------------------------------------

--
-- Table structure for table `document_chunks`
--

CREATE TABLE `document_chunks` (
  `id` bigint(20) UNSIGNED NOT NULL,
  `document_id` bigint(20) UNSIGNED NOT NULL,
  `chunk_index` int(10) UNSIGNED NOT NULL,
  `page_number` int(10) UNSIGNED DEFAULT NULL,
  `content` text NOT NULL,
  `char_count` int(10) UNSIGNED NOT NULL DEFAULT 0,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `document_chunks`
--

INSERT INTO `document_chunks` (`id`, `document_id`, `chunk_index`, `page_number`, `content`, `char_count`, `created_at`, `updated_at`) VALUES
(1, 1, 0, NULL, 'Judul: RPJMDes 2021-2027. Kategori: RPJMDes. Tahun: 2021. Periode: 2021-2027. Deskripsi: Rencana Pembangunan Jangka Menengah Desa Penambangan periode 2021-2027 (dokumen contoh). Tag: perencanaan, jangka menengah.', 212, '2026-11-24 22:54:22', '2026-11-24 22:54:22'),
(2, 1, 1, 1, 'RPJMDes Desa Penambangan 2021-2027 memuat visi mewujudkan desa yang mandiri dan sejahtera melalui pelayanan publik yang transparan, pembangunan infrastruktur yang merata, dan pemberdayaan ekonomi warga.', 202, '2026-11-24 22:54:22', '2026-11-24 22:54:22'),
(3, 1, 2, 2, 'Prioritas RPJMDes meliputi peningkatan jalan dan drainase dusun, penguatan UMKM, peningkatan layanan kesehatan dasar (posyandu), serta digitalisasi pelayanan administrasi desa. Target akhir periode: seluruh jalan dusun dalam kondisi baik.', 238, '2026-11-24 22:54:22', '2026-11-24 22:54:22'),
(4, 2, 0, NULL, 'Judul: RPJMDes Perubahan 2024. Kategori: RPJMDes. Tahun: 2024. Periode: Tahun 2024. Deskripsi: Perubahan RPJMDes tahun 2024 untuk menyesuaikan prioritas pembangunan (dokumen contoh). Tag: perencanaan, perubahan.', 211, '2026-11-24 22:54:24', '2026-11-24 22:54:24'),
(5, 2, 1, 1, 'Perubahan RPJMDes 2024 menambahkan kegiatan pengembangan sistem informasi desa dan bank sampah sebagai prioritas baru berdasarkan hasil musyawarah desa.', 152, '2026-11-24 22:54:24', '2026-11-24 22:54:24'),
(6, 2, 2, 2, 'Anggaran indikatif perubahan disesuaikan dengan Dana Desa dan Alokasi Dana Desa tahun berjalan.', 95, '2026-11-24 22:54:24', '2026-11-24 22:54:24'),
(7, 3, 0, NULL, 'Judul: RKPDes 2026. Kategori: RKPDes. Tahun: 2026. Periode: Tahun 2026. Deskripsi: Rencana Kerja Pemerintah Desa Penambangan tahun 2026 beserta target dan penanggung jawab (dokumen contoh). Tag: rencana kerja, 2026, target.', 223, '2026-11-24 22:54:24', '2026-11-24 22:54:24'),
(8, 3, 1, 1, 'Target RKPDes 2026: (1) penyelesaian Pembangunan Jalan Dusun A hingga 100 persen pada akhir tahun, (2) pembangunan drainase RT 03 RW 02, (3) dua angkatan Pelatihan UMKM Digital, (4) posyandu balita dan lansia sebanyak 12 kali, (5) penerapan layanan surat online.', 262, '2026-11-24 22:54:24', '2026-11-24 22:54:24'),
(9, 3, 2, 2, 'Penanggung jawab kegiatan: Kaur Umum dan Perencanaan sebagai koordinator perencanaan, Dewi Lestari (Staff Pembangunan) untuk pekerjaan fisik seperti Jalan Dusun A dan drainase, serta Kasi Kesejahteraan dan Pelayanan untuk bidang sosial dan kesehatan.', 250, '2026-11-24 22:54:24', '2026-11-24 22:54:24'),
(10, 4, 0, NULL, 'Judul: RKPDes 2025. Kategori: RKPDes. Tahun: 2025. Periode: Tahun 2025. Deskripsi: Rencana Kerja Pemerintah Desa tahun 2025 (dokumen contoh). Tag: rencana kerja, 2025.', 167, '2026-11-24 22:54:26', '2026-11-24 22:54:26'),
(11, 4, 1, 1, 'Target RKPDes 2025: pemasangan penerangan jalan umum, dua kali pelatihan UMKM, dan penyusunan portal informasi desa.', 116, '2026-11-24 22:54:26', '2026-11-24 22:54:26'),
(12, 4, 2, 2, 'Penanggung jawab umum kegiatan tahun 2025 adalah Sekretaris Desa bersama Kaur Umum dan Perencanaan.', 99, '2026-11-24 22:54:26', '2026-11-24 22:54:26'),
(13, 5, 0, NULL, 'Judul: RKPDes 2024. Kategori: RKPDes. Tahun: 2024. Periode: Tahun 2024. Deskripsi: RKPDes tahun 2024 (diarsipkan). Tag: rencana kerja, 2024, arsip.', 147, '2026-11-24 22:54:26', '2026-11-24 22:54:26'),
(14, 5, 1, 1, 'Target RKPDes 2024: revitalisasi sarana balai dusun dan program bantuan sosial.', 79, '2026-11-24 22:54:26', '2026-11-24 22:54:26'),
(15, 6, 0, NULL, 'Judul: APBDes 2026. Kategori: APBDes. Tahun: 2026. Periode: Tahun 2026. Deskripsi: Anggaran Pendapatan dan Belanja Desa Penambangan tahun 2026 (data dummy). Tag: anggaran, belanja, pendapatan, 2026.', 198, '2026-11-24 22:54:26', '2026-11-24 22:54:26'),
(16, 6, 1, 1, 'APBDes 2026: total pendapatan Rp 2.500.000.000 yang bersumber dari Dana Desa Rp 1.300.000.000, Alokasi Dana Desa Rp 680.000.000, bagi hasil pajak dan retribusi Rp 210.000.000, pendapatan asli desa Rp 180.000.000, dan bantuan keuangan provinsi Rp 130.000.000. Total belanja Rp 2.500.000.000.', 290, '2026-11-24 22:54:26', '2026-11-24 22:54:26'),
(17, 6, 2, 2, 'Belanja Bidang Pembangunan: anggaran pembangunan jalan Dusun A sebesar Rp 350.000.000; drainase RT 03 RW 02 Rp 120.000.000; rehabilitasi Balai Dusun B Rp 180.000.000; penerangan jalan umum Rp 95.000.000; gapura batas desa Rp 55.000.000; pengerasan jalan usaha tani Rp 210.000.000.', 280, '2026-11-24 22:54:26', '2026-11-24 22:54:26'),
(18, 7, 0, NULL, 'Judul: APBDes Perubahan 2026. Kategori: APBDes. Tahun: 2026. Periode: Tahun 2026. Deskripsi: Rancangan perubahan APBDes 2026 (draft internal). Tag: anggaran, perubahan, draft.', 175, '2026-11-24 22:54:28', '2026-11-24 22:54:28'),
(19, 7, 1, 1, 'Rancangan perubahan APBDes 2026 mengusulkan penambahan anggaran pengerasan jalan usaha tani sebesar Rp 40.000.000 yang bersumber dari SiLPA. Dokumen masih dalam pembahasan.', 172, '2026-11-24 22:54:28', '2026-11-24 22:54:28'),
(20, 8, 0, NULL, 'Judul: APBDes 2025. Kategori: APBDes. Tahun: 2025. Periode: Tahun 2025. Deskripsi: APBDes tahun 2025 (data dummy). Tag: anggaran, 2025.', 135, '2026-11-24 22:54:28', '2026-11-24 22:54:28'),
(21, 8, 1, 1, 'APBDes 2025: total belanja Rp 2.310.000.000 dengan alokasi penerangan jalan umum Rp 95.000.000 dan pelatihan UMKM Rp 30.000.000.', 128, '2026-11-24 22:54:28', '2026-11-24 22:54:28'),
(22, 8, 2, 2, 'Realisasi belanja tahun 2025 mencapai 94 persen dari anggaran.', 62, '2026-11-24 22:54:28', '2026-11-24 22:54:28'),
(23, 9, 0, NULL, 'Judul: Peraturan Desa tentang APBDes 2026. Kategori: Perdes. Tahun: 2026. Periode: Tahun 2026. Deskripsi: Peraturan Desa penetapan APBDes tahun anggaran 2026 (dokumen contoh). Tag: perdes, apbdes.', 196, '2026-11-24 22:54:28', '2026-11-24 22:54:28'),
(24, 9, 1, 1, 'Peraturan Desa ini menetapkan APBDes tahun anggaran 2026 dengan pendapatan dan belanja masing-masing Rp 2.500.000.000 serta mengatur pelaksanaan dan pertanggungjawabannya.', 171, '2026-11-24 22:54:28', '2026-11-24 22:54:28'),
(25, 9, 2, 2, 'Kepala Desa menetapkan pelaksana kegiatan dan bertanggung jawab atas pelaksanaan APBDes kepada Bupati melalui camat.', 116, '2026-11-24 22:54:28', '2026-11-24 22:54:28'),
(26, 10, 0, NULL, 'Judul: Peraturan Desa tentang Retribusi Pasar Desa. Kategori: Perdes. Tahun: 2023. Periode: Tahun 2023. Deskripsi: Pengaturan retribusi pasar desa (dokumen contoh). Tag: perdes, retribusi, pasar.', 195, '2026-11-24 22:54:28', '2026-11-24 22:54:28'),
(27, 10, 1, 1, 'Retribusi pasar desa dipungut dari pedagang sesuai kategori lapak dan digunakan untuk kebersihan, keamanan, serta pemeliharaan pasar.', 133, '2026-11-24 22:54:28', '2026-11-24 22:54:28'),
(28, 10, 2, 2, 'Besaran retribusi ditetapkan dalam lampiran dan ditinjau paling lama setiap dua tahun.', 86, '2026-11-24 22:54:28', '2026-11-24 22:54:28'),
(29, 11, 0, NULL, 'Judul: Peraturan Desa tentang Kerja Sama Antar Desa. Kategori: Perdes. Tahun: 2022. Periode: Tahun 2022. Deskripsi: Ketentuan kerja sama antar desa (dokumen contoh). Tag: perdes, kerja sama.', 190, '2026-11-24 22:54:28', '2026-11-24 22:54:28'),
(30, 11, 1, 1, 'Kerja sama antar desa dapat dilakukan untuk pengelolaan wisata sungai, pasar, dan infrastruktur bersama dengan persetujuan musyawarah desa.', 139, '2026-11-24 22:54:28', '2026-11-24 22:54:28'),
(31, 12, 0, NULL, 'Judul: Peraturan Kepala Desa tentang Pengelolaan Aset Desa. Kategori: Perkades. Tahun: 2024. Periode: Tahun 2024. Deskripsi: Tata cara inventarisasi dan pemeliharaan aset desa (internal). Tag: perkades, aset.', 208, '2026-11-24 22:54:28', '2026-11-24 22:54:28'),
(32, 12, 1, 1, 'Aset desa dicatat dalam buku inventaris, diperiksa sekurang-kurangnya sekali setahun, dan pemanfaatannya harus mendapat persetujuan Kepala Desa.', 144, '2026-11-24 22:54:28', '2026-11-24 22:54:28'),
(33, 13, 0, NULL, 'Judul: Peraturan Kepala Desa tentang Pedoman Pelayanan Publik. Kategori: Perkades. Tahun: 2025. Periode: Tahun 2025. Deskripsi: Pedoman standar pelayanan publik desa (dokumen contoh). Tag: perkades, pelayanan.', 209, '2026-11-24 22:54:28', '2026-11-24 22:54:28'),
(34, 13, 1, 1, 'Pelayanan publik desa diselenggarakan tanpa pungutan biaya, dengan standar waktu yang diumumkan, dan wajib menyediakan kanal pengaduan.', 135, '2026-11-24 22:54:28', '2026-11-24 22:54:28'),
(35, 13, 2, 2, 'Setiap permohonan surat memperoleh nomor permohonan dan status dapat dipantau pemohon.', 86, '2026-11-24 22:54:28', '2026-11-24 22:54:28'),
(36, 14, 0, NULL, 'Judul: SK Kepala Desa tentang Tim Pelaksana Kegiatan 2026. Kategori: SK Desa. Tahun: 2026. Periode: Tahun 2026. Deskripsi: Penetapan Tim Pelaksana Kegiatan pembangunan tahun 2026 (dokumen contoh). Tag: sk, tpk, 2026.', 216, '2026-11-24 22:54:28', '2026-11-24 22:54:28'),
(37, 14, 1, 1, 'Menetapkan Tim Pelaksana Kegiatan (TPK) tahun 2026 dengan Dewi Lestari (Staff Pembangunan) sebagai koordinator pelaksanaan pekerjaan fisik, dibantu unsur perangkat desa dan masyarakat.', 184, '2026-11-24 22:54:28', '2026-11-24 22:54:28'),
(38, 14, 2, 2, 'TPK bertanggung jawab melaporkan progres fisik setiap bulan kepada Kepala Desa.', 79, '2026-11-24 22:54:28', '2026-11-24 22:54:28'),
(39, 15, 0, NULL, 'Judul: SK Kepala Desa tentang Penetapan PPID. Kategori: SK Desa. Tahun: 2025. Periode: Tahun 2025. Deskripsi: Penetapan Pejabat Pengelola Informasi dan Dokumentasi desa (dokumen contoh). Tag: sk, ppid.', 201, '2026-11-24 22:54:28', '2026-11-24 22:54:28'),
(40, 15, 1, 1, 'Menetapkan Sekretaris Desa sebagai PPID Pelaksana dan Kepala Desa sebagai atasan PPID untuk melayani permohonan informasi publik.', 129, '2026-11-24 22:54:28', '2026-11-24 22:54:28'),
(41, 16, 0, NULL, 'Judul: SK Kepala Desa tentang Kader Posyandu. Kategori: SK Desa. Tahun: 2026. Periode: Tahun 2026. Deskripsi: Penetapan kader posyandu (dokumen contoh). Tag: sk, posyandu.', 171, '2026-11-24 22:54:28', '2026-11-24 22:54:28'),
(42, 16, 1, 1, 'Menetapkan kader posyandu Desa Penambangan yang bertugas dalam penimbangan balita, pencatatan, dan penyuluhan gizi.', 115, '2026-11-24 22:54:28', '2026-11-24 22:54:28'),
(43, 17, 0, NULL, 'Judul: SOP Pelayanan Surat Keterangan Domisili. Kategori: SOP. Tahun: 2025. Periode: Tahun 2025. Deskripsi: Prosedur pelayanan surat keterangan domisili (dokumen contoh). Tag: sop, domisili, surat.', 197, '2026-11-24 22:54:28', '2026-11-24 22:54:28'),
(44, 17, 1, 1, 'Langkah pelayanan: pemohon mengajukan permohonan online atau langsung, melampirkan KTP dan KK, petugas memverifikasi berkas, Kepala Desa menandatangani, dan surat diserahkan kepada pemohon.', 189, '2026-11-24 22:54:28', '2026-11-24 22:54:28'),
(45, 17, 2, 2, 'Waktu penyelesaian: 1 hari kerja setelah berkas lengkap. Pelayanan tidak dipungut biaya.', 88, '2026-11-24 22:54:28', '2026-11-24 22:54:28'),
(46, 18, 0, NULL, 'Judul: SOP Pengelolaan Pengaduan Masyarakat. Kategori: SOP. Tahun: 2025. Periode: Tahun 2025. Deskripsi: Alur penerimaan dan penanganan pengaduan (dokumen contoh). Tag: sop, pengaduan.', 184, '2026-11-24 22:54:30', '2026-11-24 22:54:30'),
(47, 18, 1, 1, 'Pengaduan diterima melalui portal atau kantor desa, dicatat dengan nomor ADU, didisposisikan kepada petugas, ditindaklanjuti dengan tenggat, dan dijawab kepada pelapor.', 168, '2026-11-24 22:54:30', '2026-11-24 22:54:30'),
(48, 18, 2, 2, 'Pengaduan whistleblowing diberi prioritas tinggi dan identitas pelapor dijaga kerahasiaannya.', 93, '2026-11-24 22:54:30', '2026-11-24 22:54:30'),
(49, 19, 0, NULL, 'Judul: SOP Permohonan Informasi Publik. Kategori: SOP. Tahun: 2025. Periode: Tahun 2025. Deskripsi: Prosedur permohonan informasi publik (dokumen contoh). Tag: sop, ppid.', 170, '2026-11-24 22:54:30', '2026-11-24 22:54:30'),
(50, 19, 1, 1, 'Pemohon mengisi formulir permohonan informasi, PPID mencatat dan menanggapi sesuai batas waktu, dan informasi dikecualikan dijelaskan alasan penolakannya.', 154, '2026-11-24 22:54:30', '2026-11-24 22:54:30'),
(51, 20, 0, NULL, 'Judul: Laporan Realisasi APBDes Semester I 2026. Kategori: Laporan. Tahun: 2026. Periode: Tahun 2026. Deskripsi: Laporan realisasi anggaran semester I tahun 2026 (data dummy). Tag: laporan, realisasi, semester I.', 212, '2026-11-24 22:54:30', '2026-11-24 22:54:30'),
(52, 20, 1, 1, 'Realisasi belanja hingga akhir semester I mencapai 70 persen atau Rp 1.750.000.000 dari total anggaran Rp 2.500.000.000. Realisasi pembangunan jalan Dusun A mencapai Rp 252.000.000 (72 persen).', 193, '2026-11-24 22:54:30', '2026-11-24 22:54:30'),
(53, 20, 2, 2, 'Serapan rendah terjadi pada rehabilitasi Balai Dusun B dan bank sampah desa; tindak lanjut disusun dalam rapat koordinasi.', 122, '2026-11-24 22:54:30', '2026-11-24 22:54:30'),
(54, 21, 0, NULL, 'Judul: Laporan Pertanggungjawaban Realisasi APBDes 2025. Kategori: Laporan. Tahun: 2025. Periode: Tahun 2025. Deskripsi: LPJ realisasi APBDes tahun 2025 (dokumen contoh). Tag: laporan, lpj, 2025.', 195, '2026-11-24 22:54:32', '2026-11-24 22:54:32'),
(55, 21, 1, 1, 'Realisasi belanja APBDes 2025 sebesar 94 persen dari anggaran, dengan sisa lebih perhitungan anggaran Rp 150.000.000 yang dibawa ke tahun 2026.', 143, '2026-11-24 22:54:32', '2026-11-24 22:54:32'),
(56, 22, 0, NULL, 'Judul: Laporan Kinerja Pemerintah Desa 2025. Kategori: Laporan. Tahun: 2025. Periode: Tahun 2025. Deskripsi: Laporan kinerja instansi pemerintah desa tahun 2025 (dokumen contoh). Tag: laporan, kinerja, sakip.', 208, '2026-11-24 22:54:32', '2026-11-24 22:54:32'),
(57, 22, 1, 1, 'Capaian kinerja tahun 2025: penerangan jalan umum terpasang, pelatihan UMKM terlaksana dua kali, dan layanan surat kini dapat diajukan online. Capaian kinerja keseluruhan 94 persen dari target.', 193, '2026-11-24 22:54:32', '2026-11-24 22:54:32'),
(58, 23, 0, NULL, 'Judul: Proposal Bantuan Alat UMKM. Kategori: Proposal. Tahun: 2026. Periode: Tahun 2026. Deskripsi: Proposal pengadaan alat bagi kelompok UMKM (internal). Tag: proposal, umkm.', 175, '2026-11-24 22:54:32', '2026-11-24 22:54:32'),
(59, 23, 1, 1, 'Proposal mengajukan bantuan peralatan produksi bagi tiga kelompok UMKM makanan dengan nilai usulan Rp 35.000.000.', 113, '2026-11-24 22:54:32', '2026-11-24 22:54:32'),
(60, 24, 0, NULL, 'Judul: Proposal Rehabilitasi Balai Dusun B. Kategori: Proposal. Tahun: 2026. Periode: Tahun 2026. Deskripsi: Proposal rehabilitasi Balai Dusun B (internal). Tag: proposal, balai dusun.', 184, '2026-11-24 22:54:32', '2026-11-24 22:54:32'),
(61, 24, 1, 1, 'Proposal rehabilitasi Balai Dusun B meliputi perbaikan atap, lantai, dan sanitasi dengan anggaran Rp 180.000.000. RAB revisi menunggu pengesahan.', 145, '2026-11-24 22:54:32', '2026-11-24 22:54:32'),
(62, 25, 0, NULL, 'Judul: Notulen Musyawarah Desa Penyusunan RKPDes 2026. Kategori: Notulen. Tahun: 2026. Periode: Tahun 2026. Deskripsi: Notulen musyawarah desa penyusunan RKPDes 2026 (dokumen contoh). Tag: notulen, musdes, rkpdes.', 213, '2026-11-24 22:54:32', '2026-11-24 22:54:32'),
(63, 25, 1, 1, 'Musyawarah desa menyepakati prioritas 2026: pembangunan jalan Dusun A, drainase RT 03 RW 02, pelatihan UMKM digital, dan layanan surat online. Peserta terdiri dari BPD, perangkat desa, dan perwakilan warga.', 206, '2026-11-24 22:54:32', '2026-11-24 22:54:32'),
(64, 25, 2, 2, 'Warga Dusun A mengusulkan agar pembangunan jalan diprioritaskan sebelum musim hujan. Usulan diterima dan dimasukkan ke RKPDes.', 126, '2026-11-24 22:54:32', '2026-11-24 22:54:32'),
(65, 26, 0, NULL, 'Judul: Notulen Rapat Koordinasi Pemerintah Desa Agustus 2026. Kategori: Notulen. Tahun: 2026. Periode: Tahun 2026. Deskripsi: Notulen rapat koordinasi bulanan (internal). Tag: notulen, rakor.', 191, '2026-11-24 22:54:32', '2026-11-24 22:54:32'),
(66, 26, 1, 1, 'Rapat mengevaluasi progres pembangunan: Jalan Dusun A 72 persen, drainase RT 03 RW 02 55 persen. Kepala Desa meminta laporan RAB revisi Balai Dusun B paling lambat dua pekan.', 174, '2026-11-24 22:54:32', '2026-11-24 22:54:32'),
(67, 27, 0, NULL, 'Judul: Dokumentasi Progres Jalan Dusun A Agustus 2026. Kategori: Dokumentasi Pembangunan. Tahun: 2026. Periode: Tahun 2026. Deskripsi: Dokumentasi progres pembangunan jalan Dusun A bulan Agustus 2026 (data dummy). Tag: jalan, dusun a, progres, dokumentasi.', 256, '2026-11-24 22:54:32', '2026-11-24 22:54:32'),
(68, 27, 1, 1, 'Progres fisik pembangunan jalan Dusun A mencapai 72 persen. Penanggung jawab kegiatan: Dewi Lestari (Staff Pembangunan) selaku koordinator Tim Pelaksana Kegiatan.', 162, '2026-11-24 22:54:32', '2026-11-24 22:54:32'),
(69, 27, 2, 2, 'Realisasi anggaran Rp 252.000.000 dari Rp 350.000.000. Kendala: cuaca hujan menunda pengecoran satu pekan; target selesai sesuai jadwal RKPDes 2026.', 148, '2026-11-24 22:54:32', '2026-11-24 22:54:32'),
(70, 28, 0, NULL, 'Judul: Dokumentasi Progres Drainase RT 03 RW 02. Kategori: Dokumentasi Pembangunan. Tahun: 2026. Periode: Tahun 2026. Deskripsi: Dokumentasi progres drainase RT 03 RW 02 (data dummy). Tag: drainase, progres.', 207, '2026-11-24 22:54:34', '2026-11-24 22:54:34'),
(71, 28, 1, 1, 'Pemasangan saluran drainase RT 03 RW 02 mencapai 55 persen dengan realisasi Rp 66.000.000 dari Rp 120.000.000. Pekerjaan dikoordinasikan oleh Staff Pembangunan.', 160, '2026-11-24 22:54:34', '2026-11-24 22:54:34'),
(72, 29, 0, NULL, 'Judul: Berita Acara Serah Terima Penerangan Jalan Umum. Kategori: Dokumentasi Pembangunan. Tahun: 2026. Periode: Tahun 2026. Deskripsi: Berita acara serah terima PJU (dokumen contoh). Tag: pju, berita acara.', 207, '2026-11-24 22:54:34', '2026-11-24 22:54:34'),
(73, 29, 1, 1, 'Pekerjaan pemasangan penerangan jalan umum senilai Rp 95.000.000 dinyatakan selesai 100 persen dan diserahterimakan kepada pemerintah desa.', 139, '2026-11-24 22:54:34', '2026-11-24 22:54:34'),
(74, 30, 0, NULL, 'Judul: Laporan Kegiatan Posyandu Triwulan III 2026. Kategori: Laporan. Tahun: 2026. Periode: Tahun 2026. Deskripsi: Laporan kegiatan posyandu triwulan III (data dummy). Tag: posyandu, kesehatan, laporan.', 203, '2026-11-24 22:54:34', '2026-11-24 22:54:34'),
(75, 30, 1, 1, 'Selama triwulan III posyandu digelar sesuai jadwal di tiga dusun dengan penimbangan balita, pemberian makanan tambahan, dan penyuluhan gizi. Realisasi anggaran program Rp 39.000.000 dari Rp 60.000.000.', 201, '2026-11-24 22:54:34', '2026-11-24 22:54:34'),
(76, 31, 0, NULL, 'Judul: Surat Edaran Kerja Bakti Lingkungan. Kategori: Dokumen Administrasi. Tahun: 2026. Periode: Tahun 2026. Deskripsi: Surat edaran ajakan kerja bakti lingkungan (dokumen contoh). Tag: surat edaran, kerja bakti.', 213, '2026-11-24 22:54:34', '2026-11-24 22:54:34'),
(77, 31, 1, 1, 'Surat edaran mengajak seluruh warga mengikuti kerja bakti membersihkan lingkungan setiap RT sesuai jadwal yang ditetapkan ketua RT.', 131, '2026-11-24 22:54:34', '2026-11-24 22:54:34'),
(78, 32, 0, NULL, 'Judul: Daftar Inventaris Aset Desa 2026. Kategori: Dokumen Administrasi. Tahun: 2026. Periode: Tahun 2026. Deskripsi: Daftar inventaris aset desa (internal). Tag: aset, inventaris.', 180, '2026-11-24 22:54:34', '2026-11-24 22:54:34'),
(79, 32, 1, 1, 'Inventaris aset desa mencakup tanah kas desa, gedung balai desa, balai dusun, peralatan kantor, dan kendaraan operasional beserta kondisinya.', 141, '2026-11-24 22:54:34', '2026-11-24 22:54:34'),
(80, 33, 0, NULL, 'Judul: Catatan Evaluasi Kinerja Perangkat Desa. Kategori: Dokumen Administrasi. Tahun: 2026. Periode: Tahun 2026. Deskripsi: Catatan evaluasi kinerja perangkat desa - hanya Kepala Desa. Tag: evaluasi, internal, rahasia.', 219, '2026-11-24 22:54:34', '2026-11-24 22:54:34'),
(81, 33, 1, 1, 'Catatan internal Kepala Desa mengenai evaluasi kinerja perangkat desa semester I. Dokumen ini bersifat terbatas dan tidak untuk publik maupun staff.', 148, '2026-11-24 22:54:34', '2026-11-24 22:54:34');

-- --------------------------------------------------------

--
-- Table structure for table `document_embeddings`
--

CREATE TABLE `document_embeddings` (
  `id` bigint(20) UNSIGNED NOT NULL,
  `document_chunk_id` bigint(20) UNSIGNED NOT NULL,
  `model` varchar(80) NOT NULL,
  `dimensions` smallint(5) UNSIGNED NOT NULL,
  `vector` longtext CHARACTER SET utf8mb4 COLLATE utf8mb4_bin NOT NULL CHECK (json_valid(`vector`)),
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `document_embeddings`
--

INSERT INTO `document_embeddings` (`id`, `document_chunk_id`, `model`, `dimensions`, `vector`, `created_at`, `updated_at`) VALUES
(1, 1, 'hash-ngram-256', 256, '[0,-0.09035,0,-0.09035,0.09035,-0.13553,0.09035,0,-0.31623,0.09035,-0.13553,0.04518,0.31623,0,0,0.1807,-0.04518,0,0,0,-0.04518,0,0,0,0,0,0,0,0,-0.1807,0,0.09035,0,0,0,-0.09035,0,0,0,0,0,0.09035,0.09035,0,0,0,-0.04518,0,0.09035,0,0,0,0,0,0,0,0,-0.1807,0,0,0,0,0.04518,0,0.1807,0,0,0,0,0.09035,0,0.04518,0,0,0,-0.04518,0,0.09035,0,0,0,0,0,0,-0.09035,0,0,0,-0.04518,-0.04518,0.04518,0,0,0,0.1807,-0.1807,0,0,0.1807,0,-0.04518,0,0,0,0,0.04518,0,-0.13553,0,0,0.27105,0,0,0.09035,0.09035,0,0,-0.09035,0,0,0,0,0,0,-0.04518,0,0,0,0,0.04518,-0.1807,0,0,0.09035,0,-0.04518,0,0,0,0,0,0,0,0,0,0,-0.09035,0,0.09035,0,-0.1807,0,0,0,0.04518,0,-0.04518,0,0,0,0,0,0,0,0,0,0,0,0,0,0,-0.04518,-0.22588,0,0,0,0,0,0,0,-0.09035,0,0,-0.04518,0,-0.04518,0,0,0.04518,0,0,0,0,0,0,0,0,0,0,0,0,0,-0.09035,-0.04518,0,0,0,0,0.09035,0,-0.09035,0.04518,0,0,0,0,-0.09035,0,0,0,-0.04518,0.1807,0,0,0,0,-0.09035,0,0.13553,0,0,0.04518,0,0,0,0,-0.09035,0,0,-0.04518,0.04518,0,0,0,0,0,0,0,0,-0.09035,0,0,0,0,0,0]', '2026-11-24 22:54:22', '2026-11-24 22:54:22'),
(2, 2, 'hash-ngram-256', 256, '[0,0,0.07625,0,0,-0.07625,0,0.07625,-0.1525,0,0.07625,0.07625,0.07625,0,0,0.07625,-0.07625,0,0.07625,0,-0.1525,-0.07625,0,0.07625,0.07625,0,0,0,0,-0.1525,0,0,0,0,0.07625,-0.07625,0,0,0,0,0,0.1525,0,0,0,0,0,0,0,0,0,0,0.07625,0,-0.07625,0,0.07625,-0.305,0,0,0,0.07625,0,0,0.1525,0,0,0.07625,0.07625,0,0,0,0,-0.1525,0,0,0,0.1525,0,0.07625,0,0,0,0,0.07625,0.07625,0,0,0,0,0,0,-0.1525,0,0.07625,0,0,0,0.07625,0,-0.07625,0,0,0,0.07625,0,0,-0.07625,0,0.07625,0.305,0,0.1525,0.1525,0.1525,0.07625,0,0,0,0.07625,0,0,0,-0.07625,-0.07625,0,0,0,0,0.07625,0,-0.07625,0,0,0,-0.07625,0,0,-0.07625,0,0,0,-0.07625,0,0,0,-0.07625,0.07625,0,0,0,0,0,0,0.07625,0,0.07625,0,0.07625,0,0.07625,0,0,0,0,0.07625,0,0,0,0,0.07625,0,-0.1525,-0.07625,0.07625,0,0,0,0,-0.07625,0.22875,0,0,0.1525,0,0,0,0.1525,0.07625,0,0,0.07625,-0.07625,0.1525,0,0,0,0,0,0,0,0.07625,0,0.07625,-0.07625,0,-0.07625,0,0.07625,0,0,0,0,0,0.07625,0,0,0,0,-0.07625,0,0,0,0,0,-0.07625,0,0,0.07625,0,0,0,0,0,0,-0.07625,0,-0.07625,0,0,-0.07625,0,0,-0.07625,0.07625,-0.07625,-0.07625,0,0,0,-0.07625,0.07625,0,-0.07625,0,0]', '2026-11-24 22:54:22', '2026-11-24 22:54:22'),
(3, 3, 'hash-ngram-256', 256, '[0,0,0,-0.05227,-0.10454,-0.05227,0,0,0,0,0.10454,0.05227,-0.10454,0,0,0,-0.26135,0.05227,0,0.15681,-0.10454,0.10454,-0.10454,-0.10454,0,-0.05227,0,0,0.05227,-0.15681,0,0.10454,0,0,0,-0.05227,0,0,0.15681,-0.05227,0,0,0,0,0,0,0,0.05227,0.05227,0,0,0,0,-0.05227,0,0,0,0.26135,0,-0.05227,0,0,0,0.10454,0,0,0,0.05227,0,0,0,0,0,0,0,0,-0.10454,0.10454,0.05227,0,0,0,-0.05227,0,0,0,0,0,0,0,0,0,-0.10454,0.10454,0,-0.10454,0.10454,0.15681,-0.10454,0,0,-0.10454,0,0.15681,0,-0.15681,0,0,0,0,0.15681,0,0,0,0,0.05227,0,0,0,0,0.10454,0,-0.05227,0,0,0,0,-0.05227,0,0,-0.15681,0,0,0,0,-0.10454,0,0.10454,0,0,0,0,0,0,0,0,-0.10454,0.05227,0.05227,0,0,0.05227,0,0,0.05227,0,0.05227,0,-0.10454,0,0,0.05227,-0.05227,0.10454,0,0,0,0,0,-0.15681,0,0,-0.05227,0,0,0,0,0,0,-0.05227,0.05227,0,0,0,0.20908,0,0,0,0.10454,0,0,-0.05227,0,0,0.05227,-0.05227,0,0,0,-0.05227,0,0,0.10454,0.20908,0,0.05227,0,0.05227,0.05227,0.10454,0,0,0.10454,0,-0.26135,0,-0.05227,0,0,0.05227,0,0,-0.05227,0,0,0,0,-0.10454,0,0,-0.10454,-0.05227,0,0,0,0.05227,0,0,0,0,-0.10454,0,0,0,0,-0.05227,0,-0.10454,-0.10454,-0.10454,-0.05227,0.10454,0,0,0,0]', '2026-11-24 22:54:22', '2026-11-24 22:54:22'),
(4, 4, 'hash-ngram-256', 256, '[0,0,0,-0.04613,0.09225,-0.09225,0.04613,0,-0.18451,0,0,0.09225,-0.04613,0,0,0,-0.09225,0,0,0,-0.04613,0,-0.04613,0,0,0,0,0,0,-0.32289,0,0,0,0,0,-0.09225,-0.04613,0,0.09225,-0.18451,0,0.09225,0.09225,0,0,0,-0.04613,0,0.04613,0,0,0,0,0,0,0,0,0.13838,0,0,0,0,0.04613,0,0.04613,0,0,0,0,0.04613,0,-0.09225,0,0,0,-0.04613,0,0.04613,0,0,0,0,-0.04613,0,0,0,0,0,-0.04613,-0.04613,0.04613,0,0,-0.04613,0,-0.09225,0,0,0,0,0,0,0,0,0,0,0,0,0,0,0.36901,0,-0.04613,0,0.04613,0,0,-0.04613,0,0,0,0,0,0,0.09225,-0.09225,0,0,0,0.04613,-0.13838,0.36901,0,0.04613,0,-0.04613,0,0,0,0,0,0,0,0,0,0,0,0.04613,0.09225,0,-0.23063,0.04613,0,0,0.04613,0,0.04613,0,0,0,0,0,0,0,0,0,0,0,0,0,0,-0.04613,-0.18451,0,0,0,0,0,0,0,0,0,0.13838,-0.04613,0,-0.04613,0,0,0.04613,0,0,0,0,0,0,0,0,0,0,0,0.04613,0,0,-0.04613,0,0,0,0,0.13838,0.18451,-0.04613,0.32289,0,-0.13838,0,0.04613,-0.13838,0,0,0,-0.04613,0.09225,0,0,0,0,-0.04613,0,0,0,0,0.04613,0.04613,0,0,0,-0.04613,0,0,-0.04613,0.04613,-0.04613,0,0,0,0,0,0,0,-0.04613,0,0,0,0,0,0]', '2026-11-24 22:54:24', '2026-11-24 22:54:24'),
(5, 5, 'hash-ngram-256', 256, '[-0.07931,0,0,0,-0.15861,0,0,0,-0.07931,0,0.07931,0.07931,-0.15861,0,0.07931,-0.07931,-0.15861,-0.07931,0,0,0,0,-0.07931,0,0,-0.07931,0,0,0.07931,0,0,0,0,0,0,0.07931,0,0,0.15861,-0.07931,0.15861,0,0.07931,0.15861,0,0,0,0,0,0,0,0,0,0,0,-0.07931,0,0.07931,-0.07931,0,0,-0.07931,0,0,0.07931,0,0,0,0.07931,0,0,-0.15861,0,0,0,0,0,0.15861,0,0,0,0,-0.07931,0,0,0.07931,0.15861,0,0,-0.07931,0,0.07931,0,-0.07931,0,0,0,0,0,0,-0.07931,0,0,0,0.07931,-0.15861,0,0.07931,-0.15861,-0.07931,0,0,-0.07931,0,0.15861,0,0,0,-0.07931,0,0,0,-0.07931,0,0.07931,-0.07931,0,0,0,0,-0.07931,0.15861,0,0,0,0,0,0,-0.07931,0,0,0,0,-0.07931,0,0,0,0.07931,0,0,-0.31722,0.07931,0,0,0.15861,-0.15861,0.07931,0,0,0,0,0,0,-0.07931,0.15861,-0.15861,0.07931,0,0,-0.23792,0,0,-0.07931,0,0,0,0,0,0,0,0,0,0.07931,0,0.07931,0,0,0,0,0,0,0,0,0,0,0.07931,0,0,0,0,0,0,0.15861,0.07931,0,0,0.07931,0,0.15861,0.07931,0,0.15861,0,-0.07931,0,0,-0.07931,0,0,0,0,0,0,0,0,0,0,0,-0.07931,0,0,0,0,-0.07931,0,0,0,0.07931,0,0,0,0,0,0,0,0,0,0,0,0,0,0,0,0.07931,0,0]', '2026-11-24 22:54:24', '2026-11-24 22:54:24'),
(6, 6, 'hash-ngram-256', 256, '[0,0,0,0,0,0,0,0,0,0,0,0,-0.10206,0,0,0,0,0,0,0,0,0,0,0,0,0,0,0,0.20412,0,0,0,0,0,0,0,-0.20412,0,0,0,0,0,0,0,0,0,0,0,0,0,0,0,0.10206,0,0,0,0,-0.10206,0.10206,0,0,0,0,0,0.10206,0,0.10206,0,0,0,0,0,0,0,-0.20412,0,0,0.10206,0,0,0,0,0,0,0,0,0,0,-0.10206,-0.40825,0,0,0,0,0,0,0,0,0,0,0,0,0,0,0,0,0,0,0,0,0,0,0,0,0,0,0,-0.20412,0,0,0,-0.10206,0,0,0,-0.20412,0,0,0,0,0,-0.10206,0,0,0,-0.10206,-0.10206,0,-0.10206,0,0,0,0.10206,0,0,0,-0.10206,0.10206,0,0,-0.10206,0,0,0,0,0,-0.10206,0,0,0,-0.10206,0,0,0,0,0,0,0,0,0,0,0,0,0,0,0,0,0,0,0,0,0,0.10206,0,0,0,0,0.20412,0,0,0,0,-0.30619,0,0,0,0,0,-0.20412,0,0.20412,0,0,0,0,0,0,0,0,0,0,0.20412,0,-0.10206,0.10206,0.10206,0,0,0,0,0,0,0,0,0,0,-0.20412,0,-0.10206,0,-0.10206,0,0.10206,0,0,0,0,0,0,0,-0.20412,-0.10206,0,0,0,0,0,0,0,0,0,0,0,0,0,0]', '2026-11-24 22:54:24', '2026-11-24 22:54:24'),
(7, 7, 'hash-ngram-256', 256, '[0,0,0,-0.0434,0.08679,-0.13019,0.08679,0,-0.21698,0,0.0434,-0.0434,0.0434,0,0.08679,0,-0.0434,0,0,0,-0.0434,0,0,-0.08679,0,0,0,0,0.0434,-0.17359,0,0.0434,0,0,0,-0.08679,0,0,-0.0434,-0.0434,0,0,0.08679,0,0,0,-0.0434,0,0.0434,0,0,0,0.0434,0,0,0,0,0,0,0,0,0,0.13019,0,0.08679,0,0,0,-0.0434,0.08679,0,0.0434,0,0,0,-0.0434,0,0.21698,0,0,-0.0434,0,0,0,0,0,0,0,-0.13019,-0.0434,0.0434,0,0,0,0,-0.08679,0,0,0,0,-0.08679,0,0,0,0,0.0434,0,0,0,-0.0434,0.26038,0,0,0.08679,0.0434,0,0,-0.08679,0,0,0,0,0,0,-0.08679,0,-0.0434,0,0,0.0434,0,-0.0434,0,0.13019,0,0,0,0,0,0,0,0,0,0,0,0,-0.0434,0.0434,0.08679,0,-0.13019,0,0,0,0,0,0,0,0,0,-0.17359,-0.08679,0,0.17359,0,-0.21698,0,0,0,0,0,-0.0434,-0.26038,0,0,0.47736,-0.0434,0,0,0,0,0,0.08679,-0.0434,0,-0.0434,0,0,0,0,0,0,0,0,-0.0434,0,0,0,0.0434,0,0,0,-0.08679,-0.0434,0,0,0,-0.08679,0.08679,0,-0.08679,0.0434,0,-0.08679,0,0,0,0,0,0,-0.0434,0.08679,0,0,0,0,-0.08679,0,0,0,0,-0.0434,0,0,0,0.08679,-0.08679,0,0,-0.0434,0.0434,0,0,-0.0434,0,0,0,0,0,-0.0434,0,0,0,0.21698,0,0.08679]', '2026-11-24 22:54:24', '2026-11-24 22:54:24'),
(8, 8, 'hash-ngram-256', 256, '[0,0,0,0,0.11128,-0.05564,0,0,-0.05564,0,-0.05564,0,0.16692,0,0,0,-0.11128,0,0,0,-0.16692,0,-0.11128,-0.11128,0,0,0,0,0,-0.05564,0,0.05564,-0.05564,-0.05564,0.05564,-0.11128,0,0,0,-0.05564,0,0.22257,0,0,0,0,0.16692,-0.05564,0,0.05564,-0.16692,0,0.05564,-0.05564,-0.11128,0,0,-0.11128,0,-0.05564,0,0.05564,0,0,0.16692,0,0,0.05564,0.05564,0,-0.05564,0.05564,0,0,0,0,-0.05564,-0.11128,0.05564,0,0,0,0,0,-0.05564,0.05564,0,0,0,0.05564,0,0,-0.22257,0,0.16692,0,0.05564,0.11128,0,0,0,0,0.05564,0.16692,0,0,0,0,-0.05564,0.05564,0.11128,0.05564,0,0,0.16692,0.05564,0,0,0,0,0.05564,0,0,0,-0.11128,-0.05564,0,0.05564,0,0,-0.05564,-0.05564,0,0,0.11128,-0.05564,0,0.22257,0,0,0,-0.05564,0.11128,0,0,0,-0.11128,0.05564,0,0,0.05564,0.11128,0,0,0.16692,0,-0.11128,0,-0.11128,0,0,0,0,0.11128,0,0,0,0,0,-0.11128,0,0,0.05564,0,0,0.11128,0,0,0,0,0,-0.05564,0,0,0.05564,0,0,0,0.16692,0,0,-0.11128,0,0,0.11128,-0.05564,0,0.05564,0,0,0.05564,0,0,0.11128,0.05564,0.05564,0,0.05564,0.05564,-0.05564,0,0.05564,-0.05564,-0.05564,-0.11128,0.05564,0,0,0,0,0,-0.11128,0.05564,0,0,0,0.05564,-0.11128,0,0,-0.11128,-0.05564,0,0,0,0.11128,0,0.05564,0,0,0,0,0,-0.05564,-0.05564,-0.05564,0,-0.11128,-0.05564,0,-0.05564,0.05564,0,0.11128,0,-0.05564]', '2026-11-24 22:54:24', '2026-11-24 22:54:24'),
(9, 9, 'hash-ngram-256', 256, '[0.0635,0,0,0,0,-0.1905,0.127,0,0,0,0.0635,0,0,0.0635,0,0,-0.127,0.0635,0,0,-0.0635,-0.0635,0,0,0.0635,0,0,0,0.0635,0,0,0.0635,0,-0.127,0,-0.0635,-0.0635,0,0,-0.127,-0.0635,0.127,0,0.127,0,0,0,0.0635,0,-0.0635,0,0,0.0635,0,0,0,0.0635,0,0,0,0,0,0.0635,0,0.1905,0,0,-0.127,-0.127,0.127,0,-0.127,0,0,0,0.127,-0.0635,0.127,0,0,-0.0635,0.0635,0,0,0,0,0,0,-0.0635,0,0,0.0635,-0.127,0,-0.0635,0,0.0635,0.127,-0.0635,0,-0.0635,-0.127,0,0.0635,0,0,0,0,0.0635,-0.0635,0,0,0.0635,-0.0635,0.0635,0,0,-0.127,0.127,0,0.0635,0,0,0,-0.127,0,0,0,0,0,0.0635,-0.0635,0,0.127,0,0,0,0,0,0,0,-0.0635,0,0,0,0,-0.1905,0.127,0,0,0,0,0,0,0.0635,0,0,-0.0635,-0.127,-0.127,-0.1905,0.0635,0,0,0,0.0635,0,0,-0.0635,0.0635,0,0,0,0.127,0,-0.127,0.0635,0,-0.0635,0,0,0,0.0635,0,0.0635,0,0,0,0.127,0,0,-0.127,0.0635,0,0,-0.0635,0,-0.0635,0,0,0.0635,0.0635,-0.0635,0.127,-0.127,0.127,0,0.0635,0,0,-0.127,0.127,0.0635,0,-0.127,0,0,0,0,0,0,0.127,0,0,0.0635,-0.0635,-0.0635,-0.0635,-0.0635,-0.0635,-0.0635,0,0.127,-0.0635,0,0,-0.0635,0,0,0,0,0,0,0.0635,-0.0635,0,-0.0635,-0.0635,0.127,0,0,-0.0635,0,0,0,0.127]', '2026-11-24 22:54:24', '2026-11-24 22:54:24'),
(10, 10, 'hash-ngram-256', 256, '[0,0,0,-0.0488,0.09759,-0.14639,0.09759,0,-0.24398,0,-0.0488,-0.0488,0,0,0,0,-0.0488,0,0,0,-0.0488,-0.48795,0,0,0,0,0,0,0,-0.14639,0,0,0,0,0,-0.09759,0,0,-0.0488,-0.0488,0,0,0.09759,0,0,0,-0.0488,0,0.0488,0,0,0,0,0,0,0,0,0,0,0,0,0,0.14639,0,0,0,0,0,0,0.09759,0,-0.19518,0,0,0,-0.0488,0,0.0488,0,0,-0.0488,0,0,0,0,0,0,0,-0.14639,-0.0488,0.0488,0,0,0,0,-0.09759,0,0,0,0,0,0,0.24398,0,0,0.0488,0,0,0,0,0.29277,0,0,0,0,0,0,-0.09759,0,0,0,0,0,0,-0.09759,0,0,0,0,0.0488,0,0,0,0.14639,0,-0.0488,0,0,0,0,0,0,0,0,0,0,0,0.0488,0.09759,0,-0.14639,0,0,0,0,0,0,0,0,0,-0.19518,-0.09759,0,0,0,0,0,0,0,0,0,-0.0488,-0.24398,0,0,0,0,0,0,0,0,0,0.09759,-0.0488,0,-0.0488,0,0,0,0,0,0,0,0,0,0,0,0,0.0488,0,0,0,-0.09759,-0.0488,0.0488,0,0,-0.09759,0.09759,0,-0.09759,0.0488,0,-0.09759,0,0,0,0,0,0,-0.0488,0.19518,0,0,0,0,-0.09759,0,0,0,0,0.0488,0,0,0,0.09759,-0.0488,0,0,-0.0488,0.0488,0,0,-0.09759,0,0,0,0,0,-0.0488,0,0,0,0,0,0]', '2026-11-24 22:54:26', '2026-11-24 22:54:26'),
(11, 11, 'hash-ngram-256', 256, '[0,0,0.17678,0,0.17678,-0.08839,0,0,-0.08839,0,0,0,0.08839,0,0,0,-0.08839,0,0,0,-0.08839,-0.17678,0,-0.08839,0,0,0,0,0,-0.17678,0,0,0,0,0,0,0,0,0,-0.17678,0,0,0,0,0,0,0.08839,0,0,0,-0.17678,0,0,0.08839,0,0,0,0,0,0,0,0,0,0,0.17678,0,0,0,-0.17678,0,0,-0.08839,0,0.08839,0,0,0,0.08839,0.08839,0,0,0,0,0,-0.08839,0,0,0,0,0,0,0,0,0,0,0,0.08839,0.08839,0,0,-0.17678,0,0.08839,0.08839,0,-0.08839,0,0,0,0,0.17678,0,0,0,0,0.08839,0,0,0.17678,0.17678,0.08839,0,0,0,0,0,0,0,0,0,0,0,0.08839,0,0.17678,0.08839,0,0,0,0,0,-0.08839,0,0,0,0,-0.17678,0,0,0,0,0,0,0,0,0,-0.17678,0,0,0,-0.08839,-0.08839,0,0.17678,0,0,0,0,0,-0.17678,0,0,-0.08839,0.08839,0,-0.17678,0,0,0,0,0,0.08839,0,0,0.08839,0.08839,0,0,0.08839,0,0,-0.17678,0,0,0,0,-0.17678,0.08839,0,0,0,-0.08839,0,0,0,0,0,0,0.08839,-0.08839,0,0.08839,0,-0.08839,0,0,0,0,0,0,0,0,0,0,0,0,0,0,0,0,-0.08839,-0.08839,0,0,0,0.08839,0,0,0,0,0,0,0,-0.08839,-0.08839,0,0,-0.17678,0,0,0,0.08839,0,0,0,0.08839]', '2026-11-24 22:54:26', '2026-11-24 22:54:26'),
(12, 12, 'hash-ngram-256', 256, '[-0.10314,0,0,0,0,-0.10314,0.10314,0,-0.10314,0,0.10314,0,0,0.10314,0,0,0,0.10314,0,0,0,-0.20628,0,0,0,0,-0.10314,0,0.10314,0,0,0,0,0,0,0,0,0,0,-0.20628,0,0,0,0.20628,0,0,0,0,0,-0.10314,0,0,0.10314,0,0,0,0,0,0,0,0,0,0,0,0.10314,0,0,0,-0.20628,0.10314,0,-0.10314,0,0,0,0.20628,0,0.10314,0,0,0,0,0,0,0,0,0,0,0,0,0,0,0,0,0,0,0,0,0,0,-0.10314,0,0.10314,-0.20628,0,0,0,0,0,-0.10314,0,0,0,0,-0.10314,0,0,-0.10314,0.41257,0,0,0,0,0,0.10314,0,0,-0.20628,0,0,0,0,0,0.10314,0,0,0,0,-0.10314,0,0,0,0,-0.10314,0,0,-0.10314,0,0,0,0,0,0,0,0,0,0,0,0,0,-0.20628,0,0,0,0,0,0,0,0,0,0,0,-0.10314,0,0,0,-0.10314,0,0,0,0.10314,0,0.10314,0,0,0,0,-0.10314,0.20628,0,0,0,0,0,-0.10314,0,0,0,0,0,0,0,0,0.10314,-0.10314,0,0,0,0,0,-0.10314,0,0,0,0,0,0,0,0,0,0,0,0,0,0,-0.10314,0.10314,0,0,0,0,0.10314,0,-0.10314,0,0,-0.10314,0.10314,0,0,0,0,0,0.10314,0,0,0,0,0,0,0,0,0,0,0,0.10314]', '2026-11-24 22:54:26', '2026-11-24 22:54:26'),
(13, 13, 'hash-ngram-256', 256, '[0,0,0,-0.048,0.096,-0.096,0.048,0,-0.24001,0,0,0,0,0,0,0,-0.048,0,0,0,-0.048,0,0,0,0,0,0,0,0,-0.19201,0,0,0,0.19201,0,-0.096,0,0,0,-0.24001,0,0,0,0,0,0,-0.048,0,0.048,0,0,0,0,0,0,0,0,0,0,0,0,0,0.096,0,0,0,0,0,0,0.048,0,0.048,0,0,0,-0.048,0,0.048,0,0,0,0,0,0,0,0,0,0,-0.096,-0.048,0.048,0,0,0,0.096,-0.096,-0.096,0,0,0,0,0,0,0,0,0.048,0,0,0,0,0.38401,0,0,0,0.096,0,0,-0.048,0,-0.096,0,0,0,0,-0.048,0,0,0,0,0.048,0,0.48002,0,0.048,0,-0.144,0,0,0,0,0,0,0,0,0,0,0,0,0,0,-0.096,0,0,0,0,0,0.048,0,0,0,-0.096,-0.144,0,0,0,0,0,0,0,0,0,-0.048,-0.24001,0,0,0,0,0,0,0,0,0,0.048,-0.048,0,-0.048,0,0,0,0,0,0,0,0,0,0,0,0,0,0,0,0,-0.048,0,0.048,0,0,0,0.144,0.24001,-0.048,0.048,0,-0.144,0,0,0,0,0,0,0,0.096,0,0,0,0,-0.048,0,0,0,0,0.048,0,0,0,0.144,-0.048,0,0,-0.048,0.048,0,0,-0.144,0,0,0,0,0,-0.048,0,0,0,0,0,0]', '2026-11-24 22:54:26', '2026-11-24 22:54:26'),
(14, 14, 'hash-ngram-256', 256, '[0,0,0.10314,0,0,0,0,0.20628,-0.10314,0,0,0,0,0,0,0,0,0.10314,0,0,0,0,-0.10314,-0.10314,0,0,0,0,0,-0.20628,0,0,0,0,0,0,0,0,0,-0.10314,0,0,0,0,0,0,0,0,0.20628,0,0,0,0,0,0,0,0,0,0,0,0,0,0,0,0,0,0,0,0,0,0,-0.20628,0,0,0,0,-0.10314,0.10314,0,0,0.10314,0.10314,0,0,0,0,0,0,0,0,0,0,0,0,0.10314,0,0.10314,0.10314,-0.10314,0,0,0,0,0,0.10314,0,0,0,0,0,0.20628,0,0,0,0.10314,0,0,-0.10314,0,0,0,0,-0.10314,0,0,0,0,0,0,0,0,0.20628,0,0,0,0,0,-0.20628,-0.10314,0,-0.10314,-0.10314,0,0,0,0,-0.10314,0,0,0,0,0.10314,0,-0.20628,0.10314,0,-0.10314,0,0.10314,0,0,-0.10314,0,0.20628,0,0,0,0,0,-0.10314,0,0,0.10314,0,0,0,0,0,0,0,0,0,0,0,0,0,0,0,0.10314,0,0,-0.10314,0,0,0.10314,0,0,0.10314,0,0,0,0,0,0,0,0,0,0,0.10314,0.20628,-0.10314,0.10314,0,-0.10314,-0.20628,0,0,0,0,0,0,0,0,0,0,0,-0.10314,0,0,0,0,-0.10314,-0.10314,0,0,0.10314,0.10314,0,0.10314,0,0,0,0,-0.10314,0,0,0,-0.10314,0,0,0,0,0,0.20628,0,0.10314]', '2026-11-24 22:54:26', '2026-11-24 22:54:26'),
(15, 15, 'hash-ngram-256', 256, '[0,0,0,-0.04725,0.09449,-0.04725,0,0,-0.23623,0,0.04725,0,-0.04725,0,0,0,-0.14174,0,0,0,-0.04725,0,0.09449,0,0,0,0,0,0.14174,-0.09449,0,0,0,0,0,-0.09449,0,0,0,0,0,0,0,0.09449,0,0,-0.04725,0.04725,0.04725,-0.04725,-0.09449,0,0.09449,0,0,0,0,0,0,0,0,0,0.14174,0,0.14174,0,0,0,0.04725,0,0,0.04725,0,0,0,-0.04725,-0.09449,0.18898,0,0,0,0,0,0,0,0,0,0,-0.04725,-0.04725,0.14174,0,0,0,0,-0.09449,0,0.04725,0,0,-0.04725,0,0,0,0.18898,0.04725,0,0,0,0,0.09449,0,0,0.09449,0.04725,0,0,0,0,0,0.09449,0,0,0,0,0,0,0,0,0.04725,0.09449,-0.09449,0.04725,0,0,-0.04725,0,0,0,0,0,0,0.09449,0,0,0,0,0,0,0,-0.09449,0,0,0,0,0,0.04725,0,0,0,0,0,0,0.09449,0,-0.23623,0,0,0,0,0.09449,-0.14174,-0.23623,0,0.04725,0.47246,0,0.09449,0,0,0,0,0,-0.04725,0,-0.04725,-0.04725,0,0,0,0,-0.09449,0,-0.18898,0,0,0,0,-0.18898,0,0.09449,0,0,0.09449,0.04725,0,0,0,0.09449,0,0,0.04725,0,0,0.09449,0,0,0,0,0,0.18898,0,0,0,0,0,0.04725,0,0,0,0,0.04725,0,0,0,0,-0.04725,0,0,-0.04725,0.04725,0,0,0,0,0,0,0,0,-0.04725,0,0,0,0.14174,0,0]', '2026-11-24 22:54:26', '2026-11-24 22:54:26'),
(16, 16, 'hash-ngram-256', 256, '[0,0,0,0,-0.02241,0,0,0,-0.02241,0,0,0,-0.04481,0,0.02241,0,-0.04481,0.02241,0,-0.02241,-0.04481,0,0.04481,0,0,0,0,0,0.08962,-0.02241,0,0,0,-0.02241,0,0.08962,-0.02241,0,0,0,0,0,0.02241,0.02241,0,0,-0.31368,0,0.04481,-0.02241,0,0,0,0,0,-0.31368,0,0.13443,0,0,0.04481,0,0.02241,0,0.02241,0,0,0,0.04481,-0.02241,0,0,0,0.02241,-0.26887,0,-0.02241,-0.38089,-0.04481,0,0,0,0,0.08962,0,0.02241,0,0,0,-0.08962,0.02241,0.02241,0,-0.02241,0,0,0,0,0,0,-0.02241,0,0,0,0.11203,0,0,0.04481,0,0,-0.04481,0,0,-0.02241,-0.02241,0,0,-0.04481,0,0,0.02241,-0.06722,-0.02241,0,0.02241,-0.02241,0,0,0,0.02241,0,-0.02241,0.02241,-0.02241,0,-0.02241,0,0,0,0,0,0,0,0,0,-0.06722,-0.04481,0,0,0,-0.04481,0.02241,0,0,0.06722,0,-0.04481,0,0.02241,0,0.04481,0.04481,0,0.04481,0.04481,-0.02241,0,0,0,0,0.04481,-0.02241,-0.04481,0,0,0.04481,0,0.02241,0,0,0,0,0,0,0,0,0,0.04481,-0.02241,0,0.02241,-0.02241,-0.04481,-0.04481,0,0,0,0.04481,0,0,-0.62736,0,0,0.04481,0,0,0,0,0.02241,0,-0.02241,0,0.02241,-0.02241,0.04481,0,0,0,-0.04481,0.02241,0.04481,0,0,0,0,0,-0.04481,0,0.02241,0,0.15684,0.04481,0,0,0,0,0,0.02241,0.02241,0,-0.04481,0,0,0,0,0.04481,0,0.02241,0,0,0,0,0,0,0.02241,0]', '2026-11-24 22:54:26', '2026-11-24 22:54:26'),
(17, 17, 'hash-ngram-256', 256, '[0.02686,0,0,0,0,0,0,0.05372,0.02686,0,-0.02686,0,-0.02686,0,0,0,-0.08058,0,0,0,0,0,-0.02686,0,0,0,0,0,0,0,0,0,-0.02686,-0.02686,0,-0.05372,0,0,0,-0.02686,0,0.10744,0,0.02686,0,0,-0.26861,0.02686,0,0,0,-0.02686,0.02686,0,0,-0.32233,0,0.16116,0.02686,0,0,0,0.02686,0,0.1343,0,0,0.02686,0.02686,0,0,0,0,0,-0.32233,-0.02686,-0.08058,-0.24175,0,0,0.02686,0,0,0,-0.02686,0,0,0,0,0,0.02686,0,0,-0.02686,0.02686,0,0.05372,0.05372,0.02686,0,-0.02686,0.02686,0,0.1343,0,-0.05372,0,0,0,0,0,0,0.02686,0,0.05372,0,0,0.02686,0.02686,0,0.10744,0,-0.05372,0,-0.05372,-0.08058,-0.05372,-0.02686,0,0,0,-0.08058,-0.02686,0,0,-0.02686,0,0,0,0,-0.02686,0,0.05372,-0.02686,0,0,-0.02686,0,-0.02686,0,0,0,0,0,0.08058,0,0,0,-0.05372,0,-0.02686,0.02686,0,0,0,0,0.02686,0,-0.02686,0,0,-0.05372,0,0,0.02686,0.02686,-0.02686,0,0,0,0,0.02686,0,-0.05372,0.05372,0,0,0,0.10744,0,0,0,-0.02686,-0.05372,0.02686,-0.02686,-0.05372,0,-0.05372,0,-0.6178,0,0,0,-0.05372,0.02686,0,0,0,0,-0.02686,0.05372,0.05372,0,-0.08058,0.02686,0,0,0,0.02686,0,0,0,-0.02686,0,0,0.02686,-0.02686,0.02686,0,0.1343,0.05372,-0.02686,0,-0.02686,0,0,0,0,0,0,0,0,-0.08058,-0.10744,0.02686,-0.02686,-0.05372,0,0,0.02686,0.02686,0,-0.02686,0,-0.02686]', '2026-11-24 22:54:26', '2026-11-24 22:54:26'),
(18, 18, 'hash-ngram-256', 256, '[0,0,0.04527,-0.04527,0.09054,-0.09054,0,0,-0.18107,0,0,0,0,0,0,0,-0.18107,0,0,0,-0.04527,0,0,0,0,0,0,0,0,-0.18107,0,0,0,0,0,-0.09054,0,0,-0.04527,0,0,0,0,0,0,0,-0.04527,0,-0.04527,0,0,0,0.04527,0,0,0,0,0,0.04527,0,0,0,0.04527,0,0.09054,0,0,0,0,0.04527,0,-0.09054,0,0,0,-0.04527,0,0.09054,-0.09054,0,0,0,0,0,0,0,0,0,-0.04527,-0.09054,0.04527,0,-0.04527,0,0,-0.09054,0,0,0,0,-0.04527,0.04527,0,0,0,0.04527,0,0,0,0,0.09054,0,0,0,0,0,0,0,0,0,0,0,0,0,0.1358,0,0,0,0,0.04527,0,0,0,0,0,-0.04527,0,0,-0.04527,0,0,0,0.04527,0,0,0,-0.04527,0,0,0,-0.31688,0,0,-0.18107,0,0,0.04527,0,0,0,0,0,0,0,0,-0.18107,0,0,0,0,0,-0.18107,-0.18107,0,0,0.36214,0,0.22634,0,0,0,0,0.1358,-0.04527,0,-0.04527,0,0,0,0,0,-0.1358,-0.04527,0,0.09054,-0.09054,0,0,-0.09054,0,0.04527,0,0,0.04527,0.04527,0,0,0,0.1358,0,0,0.31688,0,-0.1358,0.04527,0,0,0,0,0,0.27161,0,0,0,0,0,0,0,0,0,0,0.04527,0,0,0,0,-0.04527,0,0,-0.04527,0.04527,0,0,0,0,0,0,0,0,-0.04527,0,0.04527,0,0.18107,0.09054,0]', '2026-11-24 22:54:28', '2026-11-24 22:54:28'),
(19, 19, 'hash-ngram-256', 256, '[-0.07255,0,0.07255,0,-0.07255,-0.07255,0,0.1451,0,0,0.07255,0,-0.21764,0,0,0,-0.1451,-0.07255,0,0,0,0,0,0,0,0,0,0,0,0,0,0,0,0,0,0,0.1451,0,0,0,0,0,-0.07255,0,0,0,-0.07255,0,0,0,0,0,0.07255,0,0,-0.1451,0,0,0,0,0,0,0.07255,0,0.1451,0,0,0,0.1451,0.07255,0,-0.1451,0,0,-0.1451,0,0.07255,0.1451,-0.1451,0,0.07255,0,0,0,0,0.07255,0,0,0,-0.07255,0,0.07255,0,0,0,0,0,0,0,0,-0.07255,0,0,0.1451,0,0,0,0,0,0,0,0,0,0,0,0,0,0,0,0,0.07255,0,-0.07255,0,0.07255,-0.07255,0,0,0,0,0,-0.1451,0,0,0,0,0,0,0,0,0,0,0.07255,0,0,0,0.07255,0,0,0,-0.07255,0,-0.07255,0,-0.07255,0,0,0,0,0,0.07255,0,0,-0.1451,0,-0.07255,0,0,0,0,0,-0.21764,-0.07255,0,0,0.21764,-0.07255,0.07255,0,0,0,0.07255,0.07255,0,0.1451,0,0,0,0,0.07255,0,-0.07255,0,0,0,0,0,0.07255,-0.1451,0,-0.21764,0,0.1451,0.07255,0,0,0,0,0.07255,0,0,0.1451,0,-0.07255,0.07255,0,0,0,-0.07255,0.07255,0.1451,0,0,0,0,0,0,0,0,0,0,0,0,0,0.07255,0,0,0,0,0,0,0,0,-0.29019,-0.21764,0,0,-0.1451,0,0.07255,0.1451,0,0,0.07255,0.1451,0]', '2026-11-24 22:54:28', '2026-11-24 22:54:28'),
(20, 20, 'hash-ngram-256', 256, '[0,0,0,-0.05164,0.10328,-0.05164,0,0,-0.2582,0,0,0,0,0,0,0,-0.20656,0,0,0,-0.05164,-0.5164,0,0,0,0,0,0,0.05164,-0.20656,0,0,0,0,0,-0.10328,0,0,0,0,0,0,0,0,0,0,-0.05164,0.05164,0.05164,-0.05164,-0.10328,0,0.05164,0,0,0,0,0,0,0,0,0,0.05164,0,0.05164,0,0,0,0.05164,0,0,-0.20656,0,0,0,-0.05164,0,0.10328,0,0,0,0,0,0,0,0,0,0,-0.05164,-0.05164,0.05164,0,0,0,0,-0.10328,0,0.05164,0,0,0,0,0.2582,0,0,0.05164,0,0,0,0,0.10328,0,0,0,0,0,0,0,0,0,0,0,0,0,0,0,0,0,0,0.05164,0.10328,0,0.05164,0,0,-0.05164,0,0,0,0,0,0,0.05164,0,0,0,0,0,0,0,-0.10328,0,0,0,0,0,0.05164,0,0,0,0,0,0,0,0,0,0,0,0,0,0,-0.20656,-0.2582,0,0.05164,0,0,0.15492,0,0,0,0,0,-0.05164,0,-0.05164,-0.05164,0,0,0,0,-0.15492,0,0,0,0,0,0,-0.10328,0,0.05164,0,0,0,0.05164,0,0,0,0.15492,0,0,0.05164,0,0,0.05164,0,0,0,0,0,0.30984,0,0,0,0,0,0.05164,0,0,0,0,0.05164,0,0,0,0,-0.05164,0,0,-0.05164,0.05164,0,0,0,0,0,0,0,0,-0.05164,0,0,0,0,0,0]', '2026-11-24 22:54:28', '2026-11-24 22:54:28'),
(21, 21, 'hash-ngram-256', 256, '[0,0,0.09914,0,0.04957,-0.04957,0,0,-0.04957,0,0,0,-0.04957,0,0,0,-0.09914,0,0,0,-0.09914,-0.09914,0,0,0,0,0,0,0,-0.04957,0,0,0,0,0,0,-0.04957,0,0,-0.09914,0,0,0,0.04957,0,0,-0.24784,0,0,0,-0.09914,0,0,0,0,-0.29741,0,0.1487,0.04957,0,0,0,0.04957,0,0.04957,0,0,0,0.04957,0,0,-0.04957,0,0,-0.24784,0,-0.04957,-0.29741,0,0,0,0,0.04957,0.09914,-0.04957,0,0,0,0,0,0.04957,0,0,0,0,0,0,0,0,0,-0.04957,0,0.04957,0.04957,0,0,0,0,0,0,0,0,0,0,0,0,0,0,0.09914,0,0.09914,-0.04957,-0.04957,-0.04957,0,0,0,0,0,0,0,-0.04957,0,0,0,-0.04957,0,0,0,0,0,-0.04957,0,0,0,0,-0.09914,0,0,0,0,0,0,0,0,0,-0.09914,0,0,0,-0.04957,0,0,0,0.04957,0,0,0,0,-0.09914,0,-0.04957,-0.04957,0,0,0,0,0.04957,0,0,0,0,0,0,0,0,0,0.09914,0,0,0,-0.04957,0,-0.09914,0,0,-0.09914,0,0,0,-0.59482,0,0,0,0,0,0,0,0.1487,0,0,0,0,0,0,0,0,0,0,0,0.09914,0,0,0,0,0,0,-0.09914,0.04957,0,0.19827,0,-0.04957,0,0,0,0,0.04957,0,0,-0.04957,0,0,0,-0.04957,0,0,-0.04957,0,0,0,0.04957,0,-0.04957,0,0]', '2026-11-24 22:54:28', '2026-11-24 22:54:28'),
(22, 22, 'hash-ngram-256', 256, '[0,0,0,0,0,0,0,0,-0.12599,0,0,0,-0.12599,0,0,0,0,0,0,0,0,-0.25198,0,0,0,0,0,0,0,0,0,0,0,0,0,0,0,0,-0.12599,-0.25198,0,0,0,0.12599,0,0,0,0,0,0.12599,0,0,0.12599,0,0,0,0,0,0,0,0,0,0.12599,-0.25198,0.12599,0,0,0,0,0,0,-0.12599,0,0,0,0,-0.12599,0.12599,0,0,0,0,0,0,0,0,0,0,0,0.12599,0.12599,0,0,0,0.25198,0,0,0,0,0,0,0,0.12599,0,0,0,0,0,0,0,0,0,-0.25198,0,0,0,0,0,0,0,0.12599,0,0,0,0,0,0.12599,0,0,0,0,-0.25198,0,0,0,0,0,0,0,0,0,0,0.12599,0,0,0,0,0,0,0,0,-0.12599,-0.12599,0,0,0,0,0,0,0,0,0,0,0,0,0,0,0,0,-0.12599,0.12599,0,-0.12599,0,0,0,0,0,0,0,0,0,0,0,0,0,0,0,0,0,0,0,0,-0.25198,0,0,0,0.12599,-0.12599,0,0.12599,0,0,0,0.12599,0,0,0,0,0.12599,-0.12599,0,0,0,0.12599,0,0,0,0,-0.25198,0,0,0,0,0,0,0,0,0,0,0,0,0,0,0,0,0.12599,0,0,0,0,0,0,0,0,0,0,0,0,0,0,0,0,-0.12599,0,0]', '2026-11-24 22:54:28', '2026-11-24 22:54:28'),
(23, 23, 'hash-ngram-256', 256, '[0,0,0,-0.04897,0.09794,-0.04897,0,0,-0.19588,0,0,-0.04897,0,0,0,0,-0.19588,0,0,0,-0.04897,0,0,0,0,0,0,0,0,-0.29382,0,0,0,0,0,-0.09794,0,0,0,0,0,0,0.09794,0,0,0,-0.04897,0,0.04897,0,0,0,0.04897,0,0,0,0,0,0,0,0,0,0.04897,0,0.04897,0,0,0,0.09794,0,0,0.04897,0,0,0,-0.04897,0,0.09794,0,0,0,0,0,0,-0.04897,0,0,0,-0.04897,-0.04897,0.04897,0,0,0,0,-0.09794,0,0,0,0,0,0,0,0,0,0.04897,0,0,0,0,0.09794,0,0,0,-0.24485,0,0,0,0,0,0.19588,0,0,0,0,0,0,0,0,0.04897,0,0,0,0,0,-0.04897,0,0,0,0,0,0,0.04897,0,0,0,0,0,0.09794,0,-0.09794,0,0,0,0,0,0,0,0,0,0,0,0,0,0,-0.19588,0,0,0,0,0.09794,-0.19588,-0.19588,0,0,0.39176,0,0.14691,0,0,0,0,0,-0.04897,0,-0.04897,0,0,0,0,0,-0.14691,0,0,0,0,0,0,-0.09794,0,0.04897,0,0,0.04897,0.04897,0,-0.04897,-0.04897,0.24485,0,0,0.19588,0,0,0.04897,0,0,0,0,0,0.24485,0,0,0,0,-0.09794,0,0,0,0,0,0.04897,0,0,0,0,-0.04897,0,0,-0.04897,0.04897,0,0,0,0,0,0.19588,0,0,-0.04897,0,0,0,0.19588,0,0]', '2026-11-24 22:54:28', '2026-11-24 22:54:28'),
(24, 24, 'hash-ngram-256', 256, '[0,0,0,0,0,0,0,0,-0.07255,0,0.07255,0,0,0,0,0,-0.07255,0,0,0,-0.07255,0,0.07255,0,0,0,0,0,0.1451,-0.07255,0,0,-0.07255,0,0,0.1451,0,0,0,0,0,0,0,0.07255,0,0,-0.1451,0,0,0,0,0,0.1451,0.07255,0,-0.1451,0,0.07255,0,0,0,-0.1451,0.07255,0,0.1451,0,0,0,0,0,0,0,0,0,-0.1451,0,-0.07255,-0.1451,0,0,0,0,0,0,-0.07255,0.1451,0,0,0,0,-0.07255,0.1451,0,0,0,0,0,0,0,0,-0.1451,0,0,0,0.1451,0,0,0.07255,0,-0.07255,0,0,0,0,-0.07255,0,0,-0.07255,0,0,0.21764,0,0,0,0,0,0,0,0,0,0,-0.07255,0,0,0,0.07255,0,-0.07255,-0.29019,0,0,0,0.07255,0,0,0,0,0,0,0,0.1451,0,0,0,0,0,0,0,0,0,0,0.07255,0,0.07255,0,-0.07255,0,0,0,0,0.21764,-0.07255,-0.07255,0,0,0.1451,-0.07255,0.07255,0.07255,0,0.1451,0,0,-0.1451,0,0,0,0,0,0,0,0,0,-0.1451,-0.07255,0.07255,0,0,-0.1451,0,-0.21764,0,0,0.1451,-0.07255,0,-0.07255,0.07255,0.07255,0,0,0.21764,0,0,0.07255,0,0,0,0,0,0.1451,0,0,0,0,-0.1451,-0.07255,0,0,0,0.07255,0,0,0,0,0,-0.07255,0,0,0,0,0,0,0.07255,0,0,0.1451,0.07255,-0.1451,0,0,0,0,0,0,0]', '2026-11-24 22:54:28', '2026-11-24 22:54:28'),
(25, 25, 'hash-ngram-256', 256, '[-0.25,0,0,0,0,0,-0.08333,0,0,0,0.08333,0,-0.08333,0,0,0,-0.08333,0,0,0.16667,-0.25,0,0.08333,0,0,0,0,-0.16667,0.08333,-0.08333,0,0,0,0,0,0,0,0,0,0,0,0,0,0.16667,0,0,0,0,0,0,0,0,0.16667,0.25,0,0,0,0,0,0,0,0,0,0,0.16667,0,0,0,-0.25,0,0,0,0,0,0,0,0,0.08333,0,0,0,0,0,0,0,0,0,0,0,0,0,0.16667,0,0,0,0,0,0,0,0,-0.08333,0,0,0,0,-0.08333,0,0,0,-0.08333,0,0,0,0,-0.16667,0,0,-0.16667,0,-0.16667,0,0,0,0,0,0,0,0,0,0,0,0,0,0,0,0,0,0,-0.08333,0,-0.08333,0,0,0,0,0,-0.08333,0,0,0,0,0,0,0,0,0,0,0,0,0,0,0,0,0,0,0,0,0,0,0,0,-0.08333,0,0,0.08333,0,-0.08333,0.08333,0.08333,0,0,0,0.08333,-0.33333,0,0,0,0,0,0,0,0.08333,0,0,-0.08333,0,0,0,0,0,0,0,0,0.25,-0.08333,0,-0.08333,0.08333,0.08333,0,0,0.08333,0,0,0,0,0,-0.08333,0,-0.08333,0.16667,-0.16667,0,0,0,0,-0.16667,0,0,0,0,0.08333,0,-0.08333,0,0,-0.08333,0.08333,0,0,0,0,0,0.08333,0,0,0,0.08333,0,0,0,0,0,0,0,0]', '2026-11-24 22:54:28', '2026-11-24 22:54:28'),
(26, 26, 'hash-ngram-256', 256, '[0,0,0,-0.05143,0.10287,-0.05143,0,0,-0.10287,0,0,-0.05143,0,0,0,0,-0.05143,0,0,0,-0.05143,0,0,0,0,0,0,0,0,-0.1543,0,0,0.20574,-0.1543,0,-0.10287,0,0,0,0,0,0,0.10287,0,0,0,-0.05143,0,0.05143,0,0,0,0,0,0,0,0,0,0,0,0,0,0.05143,0,0,0,0,0,0.10287,0,-0.30861,0.05143,0,0.1543,0,-0.05143,0,0.20574,0,0,0,0,0,0,0,0,0,0,-0.05143,-0.05143,0.05143,0,0,0,0,-0.10287,0,0,0,0,0,0,0,0,0,-0.10287,0,0,0,0,0.10287,0,0,0,-0.10287,0,0,0,0,0,0.05143,0,-0.1543,0,0.1543,0,0,0,0,0.20574,0,0,0,0,0,-0.05143,0,0,0,0,0,0,0,0,0,0,0,0,0.10287,0,-0.10287,0,0,0,0,0,0,0,0,0,0.1543,0,0,0,0,0,0,0,0,0,0.10287,-0.05143,-0.25717,0,0,0,0,0,0.05143,0,0.10287,0.1543,0,-0.05143,0,-0.05143,0,0,-0.1543,0,0,0,0,0,0,0,0,0,0,0,0,0,0,0,0.05143,0,0,-0.10287,0.10287,0,-0.1543,0.1543,0,0,0,0,0,0,0,0,-0.05143,0,0,0,0.10287,-0.10287,0,0,0,0,0,0.05143,0,0,0,0,-0.05143,0,0,-0.05143,0.05143,0,0,0,0,0,0.10287,0,0,-0.05143,0,0,0,0,0.46291,0]', '2026-11-24 22:54:28', '2026-11-24 22:54:28'),
(27, 27, 'hash-ngram-256', 256, '[0,0,0,0,0.16609,0,0,0,0.08305,0,0.16609,0,0,0,0,0,-0.16609,0,0,0,-0.08305,0,0,0,0,-0.08305,0,-0.24914,0.08305,0,0,0,0,-0.08305,0,0,0,0,0,0,0.08305,0,0,0,0,0,0.08305,0,0,0,0.16609,0,0.08305,0,0,0,0,0,0,0,-0.08305,0,0,0,0.08305,0,0,0,0.08305,0.08305,-0.33218,0.08305,0,0.16609,-0.16609,0.08305,0,0.16609,0,0.08305,-0.08305,0.16609,0,0,0,0.24914,0,0,-0.08305,0,0,0,0.16609,0,0,0,0,0,0,0,-0.16609,0,0,-0.08305,0,-0.16609,0,0,0,0,0,0,0,0,0,0.08305,0,0,0,0,0,0,-0.16609,0,0,0,0,0,0,0.24914,0,-0.08305,0,0,0,-0.08305,0,0,0,0,0,0,0,0,0,0,0,0.08305,0,0,0,0,0,-0.08305,0,0,0,0,0,0,0.08305,0,-0.08305,0,0,0,0,0,0,0,0.08305,0,-0.08305,0,0,0,0,0,0,0,0,0.16609,0,-0.08305,0,0,0,0,0,0,0,0,0,0,0,0,0,0,0,0,0.08305,0,0,0,-0.08305,0,0,0,0,0,-0.08305,0.08305,0,0,0,0,0,0.08305,0,0,0,0,0,0,0,0,-0.08305,0.08305,0,0,0,0.08305,0.08305,0,0,0.08305,-0.08305,0,0,0,0,-0.08305,0,0,0,0,-0.08305,0,0,0,0,0,0,0,0.24914,0]', '2026-11-24 22:54:28', '2026-11-24 22:54:28'),
(28, 28, 'hash-ngram-256', 256, '[0,0,0,0,0.1026,0,-0.2052,0,0,0,0,0,0,0,0,0,0,0,0,0,-0.2052,0,0,0,0,0,0,0,0,0,0,0,0,-0.1026,0,0,0,0,0.1026,0,0,-0.1026,0,0.1026,0,0,0,0,0,0,0,0,0,0,0,0,0,0,0,0,0,0,0,0,0.1026,0,0,-0.2052,0.1026,0.1026,0,0,0,0.1026,0,0,-0.1026,0.1026,0,0,0.2052,0,0,0,-0.1026,0,0,0,0,0,0,0,0,0,0,0,0,0.1026,0,0,-0.1026,0,0,0,0,0,0,0,0,0,0,0,-0.1026,0,-0.1026,0.1026,0,0.2052,0,0,0.2052,0,-0.1026,0,0.1026,0,0,-0.2052,0,0.1026,0,-0.1026,0.2052,0,0.2052,0,0,0,-0.1026,0,0,0,0,0,0,0,0,0,0,0,0,0,0,0,0,0,0,0,0,0,0.1026,0,0,0,0,0,0,0,0,0,0,0,-0.1026,0,0,0.1026,0,0,0,0,0,0.1026,0.1026,0,0.1026,0,0,-0.1026,-0.1026,0,0,0,0,0,-0.2052,0,0,0.1026,0,0,0,0,0,0,0,0,-0.1026,0.2052,0,0,-0.1026,0.1026,0,0,0,0,0,0,0,0,0,0,0,0,0,0,0,0,0,0,0,0,0,0,0,0,0,0,0,0,0.1026,0,0,-0.2052,0,-0.1026,0,0,-0.1026,0,0,0,-0.1026,0,0.30779,0]', '2026-11-24 22:54:28', '2026-11-24 22:54:28'),
(29, 29, 'hash-ngram-256', 256, '[0,0,0,-0.05599,0.11198,-0.05599,0,0,-0.11198,0,0,-0.05599,0,0,0,0,-0.05599,0.05599,0,0,-0.05599,0,0,0,0,0,0,0,0,-0.16797,0,0,0,0,0,-0.11198,0,0,0,0,0,0,0.11198,0,0,0,-0.05599,0,0.05599,0,0,0,0,0,0,0,0,0,0,0,0,0,0.22396,0,0,0,-0.05599,0,0.11198,0.11198,0,0.05599,0,0,0,-0.05599,0,0.16797,0,0,0,0,0,0,-0.05599,0,0,0,-0.22396,-0.05599,0.05599,0,0,0,0,-0.11198,0,0,0,0,0,0,0,0,0,0.05599,0,0,0,0,0.11198,0,0,0,-0.22396,0,0,0,0,0,0.05599,0,0,0,-0.16797,0,0,0,0,0.05599,0,0,0,0,0,-0.05599,0,0,-0.16797,0,0,0,0,-0.16797,0,0,0,0.11198,0.11198,0,-0.11198,0,0,0,0,0,0,0,0.11198,0,-0.33594,-0.11198,0,0,0,0,0,-0.22396,0,0,0.05599,-0.05599,-0.11198,0,0,0,0,0,0,0,-0.05599,0,0.11198,-0.05599,0,-0.05599,0,-0.16797,0.33594,0,0,0,0,0,0,0,0,0,0,0,0.11198,0,-0.16797,0,0.05599,0,0,-0.11198,0.11198,0,0,0.11198,0,0,0,0,0,0,0,0,-0.05599,0,0,0,0,-0.05599,0,0,-0.11198,0,0,0.05599,0,0,0,0,-0.05599,0,0.05599,-0.05599,0.05599,0,0,0,0,0,0.11198,0,0,-0.05599,0,0,0,0,0,0.11198]', '2026-11-24 22:54:28', '2026-11-24 22:54:28'),
(30, 30, 'hash-ngram-256', 256, '[0,-0.08192,0,0,0,-0.08192,0,0,0,0,0,0,0,0,0,-0.08192,0,0,0,0,-0.08192,0,0,0,0,0,0,0,0,0,0,0,0,0,0,0.08192,0,0.16385,0,0,0.16385,0,0,0,0.08192,0,0,0,0,0,0,0,0,0,0,-0.08192,0.08192,0,0,0,0,0,0.08192,0,0,0,0,0,0.08192,0,-0.16385,0,0,0.08192,0,0.08192,0,0.24577,0,0.08192,0,0,0,0,0,0,0,0,-0.08192,0.08192,0,0,0.08192,0,0,0,0.08192,0,0,0,0,0,0,0,0,-0.08192,0,0.08192,0,0,0.16385,0,0,0,0,0,0,0,0,0.08192,0,0,-0.08192,0,-0.08192,0,0,0,0,0,0.08192,-0.08192,0,0,0,0,0,0,-0.16385,0,-0.08192,0,0.16385,-0.16385,0,0,0,0.16385,0,0,-0.08192,0,0,0,0,0,0,0,0.16385,0,-0.08192,0,0,0,0,0,0.08192,-0.16385,0,-0.16385,0.08192,0,0,-0.08192,0.08192,0,0,0,0,0,0,0.08192,0.24577,0,0,0.16385,0,-0.16385,0.40962,0,0,0,-0.08192,0,0,0.08192,0,0,0,0,0.08192,0,-0.08192,0,0,0,-0.08192,0,0,0.08192,0,0,0,0,0,0,0.08192,0,-0.08192,0.08192,0,0,0,0,-0.08192,-0.08192,0,0,0,0,0,0,0,0,0,0,-0.08192,0,-0.16385,0,0,0,0,0,0.16385,0,0,0,0,0,0,0,0.08192,0,0,0.08192]', '2026-11-24 22:54:28', '2026-11-24 22:54:28'),
(31, 31, 'hash-ngram-256', 256, '[0,0,0,-0.0559,0.1118,-0.0559,0,0,-0.16771,0,-0.1118,0,-0.0559,0,0,0,-0.0559,0.16771,0,0.1118,-0.0559,0,0,-0.16771,0,0.0559,-0.0559,0,0,-0.27951,0,0,0,0,0,-0.1118,0,0,-0.0559,-0.1118,0.1118,0,0,0,0.0559,0,-0.0559,0,0.0559,0,0,0,0,0,0,0,0,0,0.0559,0,0,0,0.0559,0,0.0559,0,-0.0559,0,0.1118,0.0559,0,0.0559,0,0.0559,0,0.16771,0,0.1118,0,0,-0.0559,0,0,0,0,0.44721,0,0,-0.0559,-0.0559,0.0559,0,-0.0559,0,0,-0.1118,0,0,0,0,0,0.0559,0,0,0,0.0559,0,0,0,0,0.1118,0,0.16771,0,0,0,0,0,0,0,0.0559,0,0,0,0,0,0,0,0,0.0559,0,0.22361,0,0,0,-0.0559,0,0,-0.0559,0,-0.1118,0,0,0,0,0,-0.0559,0.0559,-0.22361,0,-0.1118,0,0,0,0,0,0.0559,0,0,0,0,0,0,0,0,0,0,0,0,0,0.0559,-0.0559,-0.1118,0,0.0559,0,0,0.1118,0,0,0,0,0,-0.0559,0,-0.0559,0,0,0,-0.1118,0,0,-0.1118,0,0,0,0,0,0,0,0,0,-0.0559,0.0559,0.0559,0,0,0,0.1118,0.16771,0,0.0559,0,-0.1118,0,0,0,-0.1118,-0.1118,-0.0559,0,0,0,0,0.0559,-0.0559,0,0.1118,0,0,-0.1118,0.0559,0,0,0,0.0559,0,0,-0.1118,-0.0559,0.0559,0,0,0,0,0,0,-0.0559,0,-0.0559,0,0.0559,0,-0.0559,0,0.0559]', '2026-11-24 22:54:28', '2026-11-24 22:54:28'),
(32, 32, 'hash-ngram-256', 256, '[0,0,0.15294,0,0,0,0,0,-0.38236,0,-0.07647,0,0,-0.15294,0,-0.07647,0,0.22942,0,0.15294,0,0,0.07647,-0.07647,0,0,-0.07647,0,0.07647,0,0,0,0,0,0,0,0,0,0,-0.07647,0,0,0,0,0,0,0,0,0,0,0,0,0,0,0,0,0,0,0,0,0,0,0,0.15294,0.15294,0,-0.07647,0,0,0,0,0,0,0.15294,0,0.15294,0,0.07647,0,0,-0.07647,0.07647,0,0,0,0.15294,0,0,0,0.07647,0,0,0.07647,0,0,0,0,0,0,0,-0.15294,0,0,0,0.15294,0,-0.15294,0.07647,0.07647,0,0,0,0.07647,0,0,0,0,0,0,0,0,0,0,0,0,0,0,0,0,0,0,-0.07647,-0.15294,0,0,0,0,0,0,0,-0.07647,0,-0.07647,0,0,0,-0.07647,0.15294,0,0,0,0,0,0,0,0,0,0,0,0,0.07647,0,0,0.07647,-0.15294,0,0,0,0.07647,0,0.07647,0,0,0,0.22942,0,0,0,0,0,0.07647,0,0,0,0,0.15294,0,0,0.07647,0,0.07647,0.07647,0,-0.07647,0,0,0,0,0.07647,0,0,0,-0.07647,0.22942,0,0,0,0,0,-0.07647,0,-0.07647,0,0,-0.07647,0,0,-0.15294,-0.07647,-0.07647,0,0,0,0,0,-0.07647,0,0,0,0,0,0.22942,0,0,0,0,-0.07647,0,0,0,0,-0.07647,0,0,-0.15294,0,0,-0.07647,0,0,0,0,0.07647,0,0,0.07647]', '2026-11-24 22:54:28', '2026-11-24 22:54:28'),
(33, 33, 'hash-ngram-256', 256, '[0,0,0,-0.05842,0.11684,-0.05842,0,0,-0.11684,0,0,-0.05842,0,0,0,0,-0.23368,0,0.11684,0.11684,-0.23368,-0.23368,0,0,0,0.11684,0,0,0,-0.17526,0,0,0,0,0,-0.11684,-0.11684,0,0,0,0,0,0.11684,0,0,0,-0.05842,0,0.05842,0,0,0,0.11684,0,0,0,0,0,0,0,0,0,0.05842,0,0.05842,0,0,0,0,0,0,-0.05842,0,0.05842,0,-0.05842,0,0.11684,0,0,-0.11684,0,0,0,0,0,0,0,-0.05842,-0.05842,0.05842,0,-0.35052,0,0,-0.11684,0,0.05842,0,0,0,0,0.11684,0,0.11684,0.05842,0,0,0,0,0.11684,0,0.23368,0,0,0,0,0,-0.11684,0,0.05842,0,0,0,0,0,0,0,0,0.05842,0,0,0,0,0,-0.05842,0,0,0,0,-0.05842,0,0,0.05842,0,0,0,0,-0.11684,0,-0.11684,0,0,0,0,0,0.11684,0,0,-0.23368,0,0.11684,0,0,0,0,0,0,0,0,0.05842,-0.05842,-0.11684,0,0,0,0,0,0,0,0,0,0,-0.05842,0,-0.05842,0,0,0,0,0,-0.17526,0,0,0.05842,0,0,0,0,0,0,0,0,0,0.05842,0,0,0,0.11684,0,0,0.11684,0,-0.11684,0,0,0,0.11684,0,0,-0.05842,0,0,0,0,-0.05842,0,0.11684,0,0,-0.11684,0.05842,0,0,0,0,-0.05842,-0.11684,0,-0.05842,0.05842,0,0,0,-0.11684,0,0.11684,-0.05842,0,-0.05842,-0.05842,0,0,0,0,-0.11684]', '2026-11-24 22:54:28', '2026-11-24 22:54:28'),
(34, 34, 'hash-ngram-256', 256, '[0,0,0,0,0,-0.0898,0,0,0,0,0,0,0,0,0,0,-0.0898,0.17961,0.0898,0,-0.0898,0,0,0.0898,0,0,0,0,0,0.0898,0,0,0,0,0,0,0,0,0,-0.0898,0.0898,-0.17961,-0.17961,0,0,0,0,-0.0898,0,0,-0.0898,0,0.26941,0,0,0,0,0.0898,0.0898,0,0,0,0,0,-0.17961,0,0,0.0898,0,0,0,0,0,0,0,0,0,0.17961,0,0,0,0,0,0,0.0898,0,0,0,0,-0.0898,0,0,-0.17961,0,0,0,0,0.17961,0,0,0,0,-0.0898,-0.0898,0.0898,0,0,0.17961,0,0,0,0,0.17961,0,0,0,0,-0.0898,0.17961,0,0,0,0,0,0,0,0,-0.0898,0,0.17961,0.0898,0,0,0,0,0,0,0,0,0,0,0,-0.0898,0.0898,0,0,-0.0898,0.17961,0,0.17961,0,0.0898,-0.0898,0,0,0,0,0,0,0,-0.0898,0.17961,0,0,-0.0898,0,0,0,-0.0898,0,0,0,0,0,0,0,-0.0898,0,0,0,0,0,-0.0898,0,0,0,0,0,0,0,0,-0.0898,0,0,0.0898,0,0,0.17961,0,0,0,0,0,0,0,0,0,0,0,0,0.17961,0.0898,0,0,0.0898,0,0,0,0,-0.0898,0,0,0,-0.0898,0,0,-0.17961,0.0898,0,0,0,0,0,0.0898,0,0.0898,-0.0898,-0.0898,0,0,0.0898,0,0,0,0,0,-0.0898,0,0,0,-0.0898,0,0,-0.0898,0,-0.0898]', '2026-11-24 22:54:28', '2026-11-24 22:54:28'),
(35, 35, 'hash-ngram-256', 256, '[0,0,0,0,0,0,0,0,0,0,0,0,0,0,0,0,0,0,0,0,0,0,0,0,0,0,-0.26726,0,0,0,0,0,0,0,0.08909,0,0,-0.17817,0,-0.08909,0,-0.26726,0.26726,0,0,0,0,-0.08909,-0.35635,0,0,0,0,0,0,0,0,0,0,0,-0.08909,0,0,0,0,0,0,-0.35635,0,0,0,0.08909,0,0,0.08909,0,0,0,0.08909,0,-0.08909,0,0,0,0,0,0,0,0,0,0,0,-0.08909,0,0,0,0,0.08909,-0.17817,0,0,0,0,0,0,0,0,0,0.08909,0,0,0,0,0,0,0,0,0,0,0,0.08909,0,0,0,0,0,0,-0.08909,0,0,0,0,-0.08909,0,0,0,0,0,-0.08909,0,0,0,0.08909,0,0,-0.08909,0,0.08909,0,0,0,0,0.17817,0,0,0,0,0,0.08909,0,0,0,0,0,0,0,0,0,0,0,0,0,0,0,0,0,0.08909,0,0,0,0,0,0,0,0,0,0,0.08909,0,0,0,0,0,0,0,0,0,0,0,0,0,0,-0.08909,0.08909,0,0,0,0.08909,0,0,0,0.08909,0,0,0,0.08909,0,0,0,0,0,0,0,0,0.17817,0,0,0,0.08909,0,0,0,0,0,0,0,0,0,0,0,0.08909,0,0,-0.26726,0.17817,0,0,-0.08909,0,0,0,0,0,0,-0.26726,0]', '2026-11-24 22:54:28', '2026-11-24 22:54:28'),
(36, 36, 'hash-ngram-256', 256, '[-0.09492,0,-0.09492,-0.04746,0.09492,-0.04746,0,0,-0.23729,0,0,-0.04746,0,0,0,0,-0.04746,0,0.04746,0.09492,-0.14237,0,0,0,0,0,0,0,0,-0.04746,0,0,0,0,0,-0.09492,0,0,0,0,0,0.09492,0.09492,0.18983,0,0,-0.04746,0.04746,0.04746,0,0,0,0,0.09492,0,0,0,0,0,0,0,0,0.04746,0,0.09492,0,0,0,0,0,0,0.04746,0,0.04746,0,0.09492,0,0.04746,0,0,0,0,0,0,-0.04746,0,0,0,-0.04746,-0.04746,0.04746,0,0,0,0,-0.09492,0,0,0,0,0,0,0,0,0,0.04746,0,-0.09492,0,0,0.09492,0,0,0,0,0,0,-0.09492,0,0,0,0,0,0,-0.04746,0,0,-0.09492,-0.18983,0.04746,0,0,0,0,0,-0.04746,0,0,0,0,-0.04746,0,0,0,0,0,0,0,0.23729,0,-0.09492,0,0,0,-0.23729,0,0,0,0,0,0,0,0,0,0,-0.23729,0,0,0,0,0,-0.04746,-0.23729,0.09492,0,0.47458,0,0,0,0,0,0,0,-0.23729,0,-0.04746,0,0,0.04746,0,0,0.14237,0,0,0,0,0,0,0,0,0,0,0,0.04746,0,0,-0.04746,0.04746,0,0,0,0.09492,0,0,0,0,0,0,0,0,-0.04746,0,0,0,0,0,-0.09492,0,0,0,0,0.04746,0,-0.09492,0,0,-0.04746,0.09492,0,-0.04746,0.04746,0,0,0,0,0,0,0.04746,0,-0.04746,0,0,0,0.23729,0,0]', '2026-11-24 22:54:28', '2026-11-24 22:54:28'),
(37, 37, 'hash-ngram-256', 256, '[-0.06901,0,0,0,0.06901,-0.06901,0,0,-0.06901,0,0,0,0,0.06901,0,0,0,0.06901,0.06901,0,-0.27603,-0.06901,0,0,0,0,0,0,0,0,0,0.06901,0,0,0,0,0,0,0,0,0.06901,0.06901,0,0.13801,0,0,0,0,0.20702,0,0,0,0,0.27603,0,0,0,0,0,0,0,0,0.06901,-0.06901,0.13801,0,0,-0.13801,0,0,0,0.06901,0,0,0,0,0,0.06901,0,0,0,0,0,0,-0.06901,0.06901,0,0,-0.06901,0,0,0,0,0,-0.06901,0,0,0.06901,0,0,0,0,0,0,0,0,0,-0.06901,0.06901,0,-0.13801,0,0,-0.06901,0.06901,0,0,-0.13801,0,0,0,0,0,0,-0.13801,0,0,0,-0.13801,0,0,-0.06901,0,0,0,-0.13801,0,0,0,0,0,0.06901,0,0,0,-0.06901,0,0,0,0,0.06901,0,0,0,0.13801,0,0,0,0.06901,-0.13801,-0.13801,0,0,0,0,0,0,0,0,0.06901,0,0,-0.06901,0.20702,0,0,0.13801,0,-0.06901,0,0,0,0.06901,-0.27603,0,0,0,0,0.06901,0,0,0.20702,0,0,0,0,0,0,0,0,0.06901,0,-0.06901,0.27603,-0.06901,0.06901,-0.06901,0.06901,0,0,0,0.06901,0.06901,0,0,0,0,0,0,0,0,0,0.06901,0,0.06901,-0.06901,-0.13801,-0.06901,-0.06901,-0.06901,0,0,0.13801,-0.06901,0,0,0,0,0.06901,0,0,0,0,0,0,0,0,0.13801,0.13801,0,0,0,0,0.13801,0,0.06901]', '2026-11-24 22:54:28', '2026-11-24 22:54:28'),
(38, 38, 'hash-ngram-256', 256, '[0,0,0,0,0,0,0,0,0,0,0.09129,0.09129,0,0,0,0,-0.09129,0,0.27386,0.18257,-0.09129,0,0,0,0,0,0,-0.27386,0.09129,0,0,0,0,0,0,0,0,0,0,0,-0.09129,-0.09129,0,0,0,0,0,0.09129,0,0,0,0,0.18257,0,0,0,0,0,0,0,0,0,0,0,0.18257,0,0,-0.36515,-0.18257,0,0,0.09129,0,0.18257,0,0,0,0.09129,0,0,0,0,0,0,0,0,0,0,0,0,0,0.09129,0,0,0,0,0,0,0,0,-0.09129,0,0,0,0.09129,0,0,0,0,-0.09129,-0.18257,0,0,0,-0.09129,0,0,0,0,0,0.09129,0,0,0,0,0,0,0,0,0,0,0.09129,0,0,0,0,0,0,0,0,-0.09129,0,0,0,0,0,-0.09129,0,0,0,0,0.09129,0,0,-0.18257,0,0,0,0,0,0,0,0,0,0,0,0,0,0,0,0,0,-0.09129,0.36515,0,0,-0.09129,0,-0.09129,0,0,0,0,0,0,0,0,0,0,0,0,0.09129,0,0,-0.09129,0,0,0,0,0,0,0,0,0,-0.09129,0,0,0.09129,0.09129,0,0,0,0,0,0,0,0,0,0,0,0,-0.18257,0,0.09129,0,0,0,-0.09129,0,0,0,0.09129,-0.09129,0,0,0,-0.09129,-0.09129,0,0,0.09129,0,0,0.09129,0,0,0,-0.09129,0,0,0,0,0,0,0,0.09129]', '2026-11-24 22:54:28', '2026-11-24 22:54:28'),
(39, 39, 'hash-ngram-256', 256, '[0,0,0,0,0.125,-0.0625,0,0,-0.0625,0,0,-0.0625,-0.0625,0,0,0,-0.0625,0,0.0625,0.125,-0.0625,-0.25,0,0.125,0,0,0,0.0625,0,-0.0625,0,0,0,0,-0.125,-0.125,0,0,0,0,0,0,0.125,0,0.0625,0,-0.0625,0,0.0625,0,0,0,0,0,0,0,0,0,0,0,0,0,0.0625,0,0.0625,0,-0.0625,0,0,0,0,0,0,0.0625,0,0.1875,0,0.0625,0,0,0,0,0,0,-0.125,0,0,0,-0.0625,-0.0625,0.0625,0,0,0,0,-0.125,0,0,0,0,0,0,0.125,0,0,0,0,0,0,0,0.125,0,0,0,-0.125,0,0,0,0,0,0.25,0.0625,0.125,0,0,0,0,0,0,0.0625,0,0,0,0,0,-0.0625,0,0,0,0,-0.125,0,0,0,0,0,-0.0625,0.0625,0.3125,0,-0.125,0,0,0,-0.375,0,0,0,-0.25,0,0,0,0,0,0,0,0,0,0,0,0,-0.0625,-0.125,0,0,0,0,0,0,0,0,0,0,-0.0625,0,-0.0625,0,0.125,0,0,0,0,0,0.0625,0,0,0,0,0,0,0,0,0,0,0.0625,0,-0.125,0.125,0,0,0,0.1875,0,0,0,0,0,0,-0.0625,0,-0.0625,0,0,-0.125,0.0625,-0.0625,0,0,0,0,0,0.0625,0,0,0,0,-0.0625,0,-0.125,-0.0625,0.0625,0,0,0,0,0,0,-0.1875,0,-0.0625,0,0,0,-0.0625,0,0]', '2026-11-24 22:54:28', '2026-11-24 22:54:28'),
(40, 40, 'hash-ngram-256', 256, '[0,0,0,0,0,0,0,0,0,0,0,0,-0.10153,0.10153,0,0,-0.10153,0,0.10153,0.20307,-0.20307,0,0,0,0,0,-0.20307,0,0,0,0,0,0,0,-0.20307,0,0,0,0,0,0,0,0.10153,0,0,0,0,0,-0.20307,0,0,0,0.10153,0.10153,0,0,0,0,0,0,0,0,0,0,0.10153,0,0,0,0,0,0,0,0,0.10153,0,0,0,0,0,0,0,0,0,0,-0.10153,0,0,0,0,0,0,0,-0.20307,0,0,0,0,0,0,0,0,0,0,0,0.10153,-0.10153,0,0,0,0,0,0,0.20307,0,-0.20307,0,0,-0.10153,0,-0.20307,0.10153,0,0.20307,0,0.10153,0,0,0,0,0,0,0,0,0,0,0,0,0,0,0,-0.10153,0,0,0,0,0,0,0,0,0,0,0,0.10153,0,0,0,0.10153,0,-0.40614,0,0,0,0,0,0,0,0,0,0,0,0,0,0,0,0.10153,0,0,0,0.10153,0,0.10153,0,0,-0.20307,0,0,0,0.20307,0,0,0,0,0,0,0,0,0,0,0,0,0,0,0,0,0,0,-0.10153,0.10153,0,0,0,0,0,0,0,0,0,0,0,0,0,0,0,-0.20307,0.10153,0,0.10153,0,0,0,0,0.10153,0,0,0,0,0,-0.10153,0,0,0,0,0,0,0.10153,0,0,0,0,0,0,0,0,0,-0.10153,0]', '2026-11-24 22:54:28', '2026-11-24 22:54:28'),
(41, 41, 'hash-ngram-256', 256, '[0,0,0,-0.05581,0.11163,-0.05581,0,0,-0.11163,0,0,-0.05581,0,0,0,0,-0.05581,0,0,0.11163,-0.05581,0,0,0,0,0,0,0,0,-0.05581,0,0,0,0,0,-0.11163,0.22326,0,0,0,0,0,0.11163,0,0,0,-0.05581,0,0.05581,0,0,0,0,-0.16744,0,0,0,0,0,-0.16744,0,0,0.05581,0,0.05581,0,0,0,0,0,0,0.05581,0,0.05581,0,0.11163,0,0.05581,0.16744,0,0,0,0,0,-0.05581,0,0,0,-0.05581,-0.05581,0.05581,0,0,0,0,-0.11163,0,0.16744,0,0,0,0,0,0,0,0.05581,0,0,0,0,0.11163,0,0,0,-0.05581,0,0,0,0,0,0.11163,0,0,0,0,0,0,0,0,0.05581,0,0,0,0,0,-0.05581,0,0,0,0.11163,-0.05581,0,0,0,0,-0.11163,0,0,0.27907,0,-0.11163,0,0,0,-0.33489,0,0,0,0,0,0,0,0,0,0,-0.11163,0,0,0,0,0,-0.05581,-0.11163,0,0,0.22326,0,0,0,0,0,0,0,-0.05581,0,-0.05581,0,0,0,0,0,0.16744,0,0,0,0,0,0,0,0,0,0,0.33489,-0.05581,0.05581,0,-0.05581,0.05581,0,0,0,0.22326,0,0,0,0,0,0,0,0,-0.05581,0,0,0,0,0,0,-0.05581,0,0,-0.11163,0.05581,0,0,0,0,-0.05581,0,0,-0.05581,0.05581,0,0,0,0,0,0,-0.05581,0,-0.05581,-0.16744,0,0,0.27907,0,0]', '2026-11-24 22:54:28', '2026-11-24 22:54:28'),
(42, 42, 'hash-ngram-256', 256, '[0,0,-0.10847,0,0,0,0,0,0,0,0,0,-0.21693,0,0,0,0,0,0,0,0,0,-0.10847,0,-0.10847,0,0,0,-0.21693,0.21693,0,0,0,0,0,0,0.21693,0,0.10847,0,0,0,0,0,0,0,0,0,0.10847,0,0,0,0,-0.10847,0,0,0,0,0.10847,-0.10847,0.21693,0,0,0.10847,0.10847,-0.10847,0,0,0.10847,0,-0.10847,0,0,0,0,0,0.10847,0.10847,0.10847,0,0,0,0,0,-0.10847,0,0,0,0,0,0,0,0,0,0.10847,0,0,0.10847,0,0,-0.21693,0,0,0,0.21693,0,0,0,0,0,0,0,0,0.21693,0.10847,0,0.21693,0,0,0,0,0,0,0,0,0,0,-0.10847,0,0,0,0,0,0,0,0,0,0,0,0.10847,0,0,0,0,0.10847,-0.10847,0,0,0,0,0,0,0,0,0.10847,0,0,0,0,0,0,0,0,0,-0.21693,0,0,0,0,0,-0.10847,0,0,0,0.10847,0,0,0,0,0,0.10847,0,0,0,0,0,0,0,0,0,0,0.10847,0,0,0,0,0,0.10847,0,0,0,0,0.10847,0.10847,0,0,-0.10847,0.10847,0,0,0,0.21693,0,0,0,0,0,0,0,-0.10847,0,0,0,0,0,0,0,0,0,0,-0.10847,0,0,0,0,0,0.10847,0.10847,0,0,0,0,0,0,0,0,0,-0.10847,0,0,-0.10847,0,0,0.10847,0,0]', '2026-11-24 22:54:28', '2026-11-24 22:54:28'),
(43, 43, 'hash-ngram-256', 256, '[0,0,0.089,-0.0445,0.089,-0.0445,0,0,-0.089,0,0,-0.0445,0,0,0,0,-0.1335,-0.1335,0,0,-0.1335,-0.178,0,0,0,0,0,0.1335,0,-0.0445,0,0,0,0,0,-0.089,0,0,0,0,0,0,0.2225,0,0,0,-0.0445,-0.178,0.0445,0,0,0,0,0,0,0,0,0,0,0,0,0,0.0445,0,0.089,0,0,0,0,0,0,-0.0445,0,0,0,-0.0445,0,0.0445,0,0,0,0,0,0,-0.089,-0.0445,0,0,-0.0445,-0.0445,0.3115,0,-0.44499,0,-0.0445,-0.089,0,0,0,0,-0.089,0,0.089,0,0.0445,0.0445,0,0,0,0,0.089,0,0,0,0,0,0,0,0,0,0.1335,0,0.0445,0,0,0,0,0,0,0.0445,0,0,-0.1335,0,0,-0.0445,0,0,0,0,0,-0.1335,-0.1335,0,0,0,0,0,0.089,0,-0.089,0.0445,0,0,0,0,0,0,-0.1335,0.267,0,0,0,0,0,0,0,0,0,0,0,-0.0445,-0.089,0,0,0,0,0,0,0,0,0,0,-0.1335,0,-0.0445,0,0,0,0,0,-0.089,0,0,0,0,-0.178,0.1335,0,0,0,0,0,0.089,0.0445,0,0,0,0,0,0,0.0445,0,0,0,0,0.1335,0,0.0445,0,-0.0445,0,0,0,0,-0.0445,0,-0.1335,0,0,0,0.0445,0,0,0,0,-0.0445,0,0,-0.0445,0.0445,0,0,0,-0.2225,0,0,-0.1335,0,-0.0445,0,0.089,0,0,0,0]', '2026-11-24 22:54:28', '2026-11-24 22:54:28'),
(44, 44, 'hash-ngram-256', 256, '[0,-0.06238,0,0,0,0,0,0,-0.12476,0,0,0,-0.24951,0,0,0,-0.12476,0,0.12476,0.12476,-0.24951,0,0,0,0,0.06238,-0.18713,-0.12476,0,0,0,0,0,0,0,0,-0.24951,-0.24951,-0.12476,0,0,0.06238,0.18713,0.06238,0,0,0,-0.06238,-0.06238,0,0,0,0.06238,0,0,-0.06238,0,-0.06238,0,0,0,0,0,0,0.18713,-0.06238,0,0,0.06238,0,-0.06238,0,0,0.18713,0,0,0,0.06238,0.12476,0,0.12476,0,0,0,-0.06238,0,0,0,0,0,0,0,-0.24951,0,0,0,0.06238,0,0,0,-0.12476,0,0,0,0,0,0,0.06238,0,0,0,0,-0.06238,0,-0.06238,0,0.12476,0,0,0,0.18713,0,0,0,0,0,-0.06238,0,0.06238,0,0,0,-0.06238,0,0,0,-0.06238,0,-0.06238,0,-0.18713,0,0,0,0.06238,0,0,0.06238,0,0.06238,-0.06238,0,0.06238,-0.06238,0,0,0,0,0,0,0,0,0,0,0,0,0.06238,0,0,0,0,0,0,0,0.06238,0,-0.12476,0,0,0,0,-0.12476,0,0,0.12476,0,-0.06238,0,0,0,0,-0.06238,0,0,0.06238,0.12476,0,0,0.06238,0,0,0,0,0.06238,0,-0.06238,0.12476,0,0,0,0,0,-0.06238,0,-0.06238,0.12476,0,0,0,0,0,0,0,-0.06238,0.06238,0,0,0,0,0,-0.06238,0,0,0,0.06238,0,-0.06238,0,0,0,0,0,0,0,0,-0.06238,0,-0.06238,0.06238,0,-0.06238,0,-0.06238,0,-0.18713,0.06238]', '2026-11-24 22:54:28', '2026-11-24 22:54:28'),
(45, 45, 'hash-ngram-256', 256, '[0,0,0,0,0,-0.09407,0,0,0,0,0,0,-0.09407,0.09407,0,0,-0.18814,0.09407,0,0,-0.09407,0,0,0.09407,0,0.09407,-0.09407,0,0,0.09407,0,0.09407,0,0,0,0,-0.09407,0,-0.18814,0,0,-0.18814,0,0,0,0,0,0,0,0,-0.09407,0,0.09407,0,-0.18814,0,0,0,0,0,0,0,0.09407,0,0.09407,0,0,0,0,0,0,-0.09407,0,0,0,0.09407,0,0,0,-0.09407,0,0,0,0,0.09407,0.09407,0,0,-0.09407,0,0,0,-0.37629,0,0,0,0,0.18814,0,0,0,0,-0.09407,-0.09407,0,0,0,0.09407,0,0,0,0,0,0,0,0,0,0,0,0,0,0,0,0,-0.09407,0,0,-0.09407,0,0.18814,-0.09407,-0.09407,0,0,0,0,0,0,0,0,0,0,-0.28222,0,0,0,0,0.18814,0,0,0.09407,0,0,0,0,0,-0.09407,0,0.09407,0,-0.18814,0,0,0,0,0.09407,-0.09407,0,-0.09407,0,0,0,0,0,0,0,0,0,0,0,0,0.09407,0,0,0,0,0,0,0,0,0,-0.09407,0,0,0,0,0,0,0,0,0,0,-0.09407,0,0,0,0,0.09407,0,0,0.18814,0,0,0,0,0.09407,0,0,0,-0.09407,0,0,0,0,0,0,0,0.09407,0,0,0,0,0,0,0.09407,0.18814,-0.09407,0,0,0,0,0,0.18814,0,0,0,0,0,0,0,0,0,0,0,0.09407,0]', '2026-11-24 22:54:28', '2026-11-24 22:54:28'),
(46, 46, 'hash-ngram-256', 256, '[0,-0.0635,0,-0.0635,0.127,-0.0635,0,0,-0.127,0,0,-0.0635,0,0,-0.0635,0,-0.127,0,0,0,-0.1905,-0.254,0,0,0,0,0,0,0,-0.0635,0,0,0,0,0,-0.127,0,0,0,0,0.0635,0,0.127,0,0.0635,0,-0.0635,0,0.127,0,0,0,0,0,0,0,0,0,0,0,0,0,0.0635,-0.0635,-0.3175,0,0,0,0,0,0,-0.0635,0,0,0,-0.0635,0,0.127,0,0,0,0,0,0,-0.0635,0.0635,0,0,-0.0635,-0.0635,0.4445,0,0,0,0,-0.127,0,0.1905,-0.0635,0,0,0,0.127,0,0,0.0635,0,0,0,0,0.127,0,0,0,0,0,0,0,0,0,0,0,0,0,-0.127,0,0,0,0,0.0635,0.1905,0,0,0,0,0.0635,0,0,0.0635,0,-0.0635,-0.127,0,0,0,0,0,0,0.127,0,-0.0635,0,0,-0.0635,0,0,0,0,0,0,0,0,0,0,0,0,0,0,0,0,0,-0.0635,-0.0635,0,0,0,0,0,0,0,0,0,0,-0.0635,0,-0.0635,0,-0.0635,0,0,0,0,0,0,0,0,0,0.1905,0.0635,0,0,0,0,0,0.0635,0,0,0,0,0,0,0.0635,0,0,0,0,0.1905,0,-0.0635,0,-0.0635,0,0,-0.1905,0.0635,-0.0635,0,0,0.0635,0,0,0.0635,0,0,0,0,-0.0635,0,-0.127,-0.0635,0.0635,0,0,0,0,0,0,0,0,-0.0635,-0.127,0.0635,0,0,0,0]', '2026-11-24 22:54:30', '2026-11-24 22:54:30'),
(47, 47, 'hash-ngram-256', 256, '[0.14213,0,0,0,0,0,0,0,0,0,0.07107,0,-0.07107,0,-0.07107,0,0,0.07107,0.14213,0,-0.14213,0,0,0,0,0,0,-0.35533,0.07107,0,0,0,0,0.07107,0.07107,0.07107,0,0,0.14213,0,0,0,0,0,0,0,-0.07107,0,0.07107,-0.07107,0,0,0.2132,0,0,0,0,0,0,-0.07107,0,0,0,0.07107,-0.2132,-0.07107,0.07107,0,0,0,0,0.2132,0,0,0,0,0,0,0.07107,-0.07107,0,0.07107,0,0,-0.07107,0,0,0,0,0,0,0,-0.14213,0,0,0,0,0.14213,-0.14213,0,0,0,0,-0.07107,0,0,0,0,0,-0.07107,0,0,0,-0.07107,-0.14213,0,0.14213,0,0,0,0.07107,0,0,0,0,0,0,-0.07107,0,0,0.14213,0,0,0,0,0.14213,0,0,0.07107,0,0,-0.07107,0.14213,0,0.07107,-0.07107,-0.14213,0,0.07107,0,0,0,0,0,0,0,-0.14213,0,0.07107,0,-0.14213,0,0,0,-0.14213,0,0,0,0,0,-0.14213,0,0,0.2132,0.07107,-0.14213,0.07107,0,0,0.07107,-0.07107,0,0,0,0.07107,0,0,0,0,0,0,0,0,0,0,0,0,0,0.07107,0,0,0,-0.07107,0.14213,0,0,0,0,0,0,0,0.07107,0,0,-0.07107,0,0,-0.07107,0,-0.07107,0,-0.14213,0,-0.07107,0,0,0,-0.14213,-0.07107,-0.07107,0,0,0,0,0,0,0,0,0,0,0,0,0,0,0,0,0,0,0,0,0,0.07107,0,-0.14213,0,0.14213]', '2026-11-24 22:54:30', '2026-11-24 22:54:30'),
(48, 48, 'hash-ngram-256', 256, '[0,0,0,-0.09713,0,0,0,0,0,0,0,0,-0.19426,-0.09713,0,0,-0.09713,0,0.19426,0,-0.09713,0,-0.19426,0,0.09713,0,0,-0.09713,0,0,0,0,0,0,0,0.19426,0,0,0.19426,0.19426,0,0,-0.09713,0,0,0,-0.09713,0,0,0,0,0,0.09713,0,0.09713,-0.09713,0,-0.29139,-0.09713,0,-0.09713,0,0,0,-0.19426,0,-0.09713,0,0,0,0,0.09713,0,0,0,0,0,0,0,0,0,0,-0.09713,0,0,0.09713,0,0.09713,0,0,0,0.09713,0,-0.09713,0.09713,0,0,0.09713,0,0,-0.09713,0,0,0.09713,0,-0.19426,0,0,0,0.09713,-0.09713,0,-0.09713,0,0,0,0,0,0,0,0,0,0,0,0,-0.09713,0,-0.09713,0,0,0.09713,0,0,0,0,-0.09713,0,0,0,0,0,0,0,0,0,-0.09713,-0.09713,0,0,0,0,0.09713,0,0,0,0,0.09713,0,0,0,0,-0.09713,0,0,0,0,0,0,-0.19426,-0.09713,0,0,0.09713,0.19426,0,0,0,0,0,0,0,0,0,0,0.09713,0,0,0,0,0,0,0,0,0,0.09713,0,-0.09713,0,0,0,0,0,0,0.09713,0,0,0,0,0,-0.19426,0,0,0,0,0,0,0.09713,0,0,0,0,0,0.09713,-0.09713,0,0.09713,0,0.09713,0,0,0,0,0,0,0,0.09713,0,0,0,0,0,0,0,-0.09713,0,0,0,0,-0.19426,0,0,0,0,0,0,0]', '2026-11-24 22:54:30', '2026-11-24 22:54:30'),
(49, 49, 'hash-ngram-256', 256, '[0,0,0,-0.06075,0.12149,-0.06075,0,0,-0.12149,0,0,-0.06075,0,0,0,0,-0.06075,0,0.12149,0,-0.06075,-0.24298,0,0,0,0,-0.12149,0,0,-0.06075,0,0,0,0,-0.06075,-0.12149,0,0,0,0,0,0,0.24298,0,0,0,-0.06075,-0.06075,-0.18224,0,0,0,0.12149,0,0,0,0,0,0,0,0,0,0.06075,0,0,0,0,0,0,0,0,-0.06075,0,0,0,-0.06075,0,0.06075,0,0,0,0,0,0,0,-0.06075,0,0,-0.06075,-0.06075,0.42522,0,0,0,-0.06075,-0.12149,0,0,0,0,0,0,0.12149,0,0.18224,0.06075,0,0,0,0,0.12149,0,0.24298,0,0,0,0,0,0,0,0,0,0.12149,0,0,0,0,0,0,0.06075,0,0,0,0,0,-0.06075,0,0,0,0,0,-0.18224,0,0,0,0,0,0,0.12149,0,-0.12149,0.06075,0.12149,0,0,0,0.12149,0,-0.12149,0,0,0,0,0,0,0,0,0,0,0,0,-0.06075,-0.12149,0,0,0,0,0,0,0,0,0,0,-0.18224,0,-0.06075,0,0.06075,0,0,0,0,0,0,0,0,0,0.18224,0,0,0,0,0,-0.06075,0.06075,0,0,0,0,0,0,0.06075,0,0,0,0,0.18224,0,0.06075,0,-0.06075,0,0,-0.06075,0.12149,-0.06075,0,0,0,0,0,0.06075,0,0,0,0,-0.06075,-0.12149,0,-0.06075,0.06075,0,0,0,0.12149,0,0,0,0,-0.06075,0,0,0,0,-0.12149,-0.12149]', '2026-11-24 22:54:30', '2026-11-24 22:54:30');
INSERT INTO `document_embeddings` (`id`, `document_chunk_id`, `model`, `dimensions`, `vector`, `created_at`, `updated_at`) VALUES
(50, 50, 'hash-ngram-256', 256, '[-0.16784,0,0,0,0,-0.08392,0,0,0.08392,0.08392,0,0,-0.25175,0,0,0,0,0.08392,0,0,0,0,0,0,0,0,-0.16784,0,0,0,0,0,0,0,-0.08392,0,0,-0.16784,0,0,0,0,0.16784,0.08392,0,0,0,0,-0.16784,0,0,0.08392,0.08392,0,0.08392,0,0,0,0,0,0,0,0,0.16784,0.08392,0,0,0,0.08392,0,0,0,0.08392,0,-0.16784,0,0,0.08392,0.08392,0,0,0,0,0,0,0,0,0,0,0,0,0,0,0,0,0,0,0,0,0,0,0,-0.08392,0,0,-0.16784,0,0,0,0,0,-0.08392,0,0,0,0.08392,0,0,0,0,0,0,0.08392,0,0,0,0,0,0,-0.08392,-0.16784,0,0.08392,0,0,0,0,0,0,0.08392,-0.08392,0,0,0,0,-0.08392,0,0.08392,0,0,0,0,0.08392,0.16784,0.08392,0,0,0,-0.16784,0,0,0.16784,0,0.08392,-0.16784,0,0,0,0,0,0,-0.08392,0,0,0.16784,0,-0.08392,0,0,0,0,0.16784,0,-0.16784,0,0,0,0.08392,0,0,0,0.16784,0,0,0,0,0,0.08392,0,0,0.08392,-0.16784,-0.16784,0.08392,0,0,0,0.08392,0,0,0,0,0,0,0,0.08392,0,0,0,-0.16784,0,0,0,-0.08392,0.08392,0,0,0,0.08392,0,0,0,0.08392,0.16784,0,0,0,0,0,0,0,-0.08392,0,0,0.08392,-0.08392,0,-0.08392,0,0,0.08392,0,0,-0.08392,-0.16784,0]', '2026-11-24 22:54:30', '2026-11-24 22:54:30'),
(51, 51, 'hash-ngram-256', 256, '[0,0,0,-0.04006,0.08013,-0.04006,0,0,-0.16026,0,0,0,-0.12019,0,0,0,-0.08013,0,0.32051,0,-0.20032,0,0,0,0,0,0,-0.16026,0.04006,-0.08013,0,0,0,0,0,-0.08013,0,0,0,-0.24038,0,0,0,0,0,0,-0.04006,0.04006,0.04006,-0.04006,-0.08013,0,0.04006,0,0,0,0,0,0,0,0,0,0.04006,0,0.04006,0,0,0,0.04006,0,0,0.20032,0,0.24038,0,-0.04006,-0.12019,0.08013,0,0,0,0,0,0,0,0,0,0,-0.04006,-0.04006,0.04006,0,0,0,-0.12019,-0.08013,0,0.04006,0,0,0,0,0,0,0,0.04006,0,0,0,0,0.08013,0,0,0,0,0,0,0,0,0,0,0,0,0,0,0,0,0,0,0.04006,0.08013,0,0.04006,0,0,-0.04006,0,0,0,0,0,0,0.04006,0,0,-0.12019,0.12019,0,0,0,-0.08013,-0.12019,0,0,0,0,0.04006,0,0,0,0,0,0,0,0,-0.16026,0,0,0,-0.24038,0,-0.08013,-0.16026,0.32051,0.04006,0.32051,0,0.04006,0,0,0,0,0,-0.04006,0,-0.04006,-0.04006,0,0,0,0,-0.04006,0,0,0,0,0,0.12019,-0.08013,0,0.04006,0,0,0,0.04006,0,0,0,0.04006,0.12019,-0.12019,0.04006,0,0,0.04006,0,0,0,0,-0.12019,0.08013,0,0,0,0,0,0.04006,0,0,0,0,0.04006,0,0,0,0,0.08013,0,0,-0.04006,0.04006,0,0,0,0,0,0,0,0,-0.04006,0,0.12019,0,0.16026,0,0]', '2026-11-24 22:54:30', '2026-11-24 22:54:30'),
(52, 52, 'hash-ngram-256', 256, '[0,0,0,0,0,0,0,0,-0.09245,0,0,0,-0.09245,0,0,0,-0.04623,0,0,0,0,0,0,-0.04623,0,0,0,0,0,0,0,0,0,0,0.04623,0.04623,0.04623,0,-0.09245,-0.1849,0,0.09245,0,0.04623,0,0,-0.27735,0,0,0.09245,0,0,0.09245,0,0,-0.27735,0,0.13868,0,0,0,0,0.04623,-0.1849,0.09245,0,0,0,0.04623,0,0,0.04623,0,0.09245,-0.1849,0,-0.13868,-0.23113,0,0,0,0,0,0.09245,0,0,0,0,0,0.09245,0.04623,0,0,0,0.13868,0,0.04623,0.04623,0,0,0,0,0.04623,0.09245,0,0,0,0.04623,0,0.04623,0,0,0,0,0.04623,0,0,0,0,0,0.09245,0,0,0,-0.04623,0,0,0,0,0,0,-0.13868,0,0,0,0,0,0.09245,-0.04623,0,0,0,0.09245,0,0,-0.04623,-0.04623,0,0.04623,0,0,-0.09245,-0.09245,0,0.04623,0,-0.04623,0,0,0,0,0.04623,0,0,0.04623,0,0.04623,0,0,-0.13868,0.09245,0,0.04623,0,0,0,0,0,0,0,0,0,0,0,0.04623,0,0,0,0.09245,0,0,0,0,-0.09245,0,0,0,0.13868,-0.09245,0,-0.46225,0,0,-0.09245,0.13868,0,0,0.09245,0,0.09245,-0.09245,0,0,0,-0.04623,0,0,0,0,-0.1849,0,0,0,0,0,0,0,-0.04623,0,0,0.09245,-0.09245,0,0.04623,0,0,0.09245,0,0,0,0,0,0,0,0,-0.04623,0,-0.04623,-0.04623,0,0,0.04623,0,-0.04623,0,0]', '2026-11-24 22:54:30', '2026-11-24 22:54:30'),
(53, 53, 'hash-ngram-256', 256, '[0,0,0,0,0,0,0.07857,0.15713,0,0,-0.07857,0,-0.15713,0,0,0,0,0,0,0,-0.07857,0,0,0,0,0,0,0,0,0,0,0,0,0,0,0,0,0,0.07857,0,0,0,0,0,0,0,0,0.07857,0,-0.07857,0,-0.07857,0,0,0,0,0,0,0,0,0,0,0,0,0,0,0.07857,0,-0.07857,0,0,0,0,0,0.15713,-0.2357,-0.07857,0,0,-0.07857,-0.15713,0,0,0,-0.07857,0.07857,-0.07857,0,-0.07857,-0.07857,0,0,0,0,0.07857,0,0.15713,-0.07857,0,0,0,0,0,-0.07857,0.07857,-0.07857,0,0.07857,-0.15713,0,0,0,0.15713,0,0.07857,0,0,0,0,0,0.07857,0,0,0,-0.07857,-0.07857,-0.07857,-0.07857,0,0,0,0,0,0,0,0,0,0,-0.07857,0.15713,-0.07857,0,0,-0.15713,0,0,0,0.07857,0,0,-0.15713,0,0,0,0.2357,-0.15713,0,0,0,0,0,0,0,0,0,0,0,0,0,0,0.07857,0,0,0.07857,0,0,0,0,0,0,0,0,0,0,0.2357,0.07857,0,0,0.15713,0,0,0,0,0,0.15713,0,0,0,0,0,0.07857,0,0,0.15713,0,0.07857,0.07857,0.15713,0,0,-0.15713,0.15713,0.15713,0,-0.15713,0,0,0,-0.15713,0,0,0,0,0,0.07857,0,0,0,-0.07857,-0.15713,0,0,0,0,0,0,0,-0.15713,0,0,0,0,0,0,-0.07857,0.07857,0,-0.15713,0,0,0,0.07857,0,-0.07857,0,0]', '2026-11-24 22:54:30', '2026-11-24 22:54:30'),
(54, 54, 'hash-ngram-256', 256, '[0,0,0,-0.04657,0.09315,-0.04657,0,0,-0.23287,0,0.04657,-0.04657,-0.09315,0,0,0,-0.13972,0,0.27945,0,-0.1863,-0.46575,0,0,0,0,0,-0.13972,0.04657,-0.13972,0,0,-0.04657,0,0,-0.09315,0,0,0,-0.1863,0,0,0.09315,0,0,0,-0.04657,0,0.04657,0,0,0,0.04657,0,0,0,0,0,0,0,0,0,0.04657,0,0.04657,0,0,0,0,0,0,-0.04657,0,0,0,-0.04657,0,0.04657,0,0,0,0,0,-0.09315,0,0,0,0,-0.04657,-0.04657,-0.04657,0,0,0,0,-0.09315,0,0,0,0,0,0,0.23287,0,0,0.04657,0,0,0,-0.04657,0.09315,0,0,0.09315,0,0,0,0,0,0,0,0,0,0,0,0,0,0,0,0.04657,0,0,0,0,0,0,0,-0.04657,0,0,0,0,0,0,0,0,0,0,0.09315,0,-0.09315,-0.09315,0,0,0,0,0,0,0,0,0,0,0,0,0,0,0,0,0,-0.09315,0,-0.13972,-0.23287,0.27945,0,0,-0.04657,0.09315,0,0,0,0,0,-0.04657,0,-0.04657,0,0,0,0,0,-0.09315,0,0,-0.04657,0.04657,0,0.09315,0,0,0,0,0,-0.04657,0,0,0,0,0.09315,0.09315,-0.09315,0.04657,0,0,0,0,0,0,0,-0.09315,0.13972,0,0,0,0,0,0,0,0,0,-0.09315,0.04657,0,0,0,0,0,0,0,-0.04657,0.04657,0,0,0.23287,0,0,0,0,0,-0.04657,0,0,0,0,0,0]', '2026-11-24 22:54:32', '2026-11-24 22:54:32'),
(55, 55, 'hash-ngram-256', 256, '[0,0,0,0,0,0,0,0,-0.16116,0,0,0,-0.08058,0,0,0,-0.08058,0,0,0,0,-0.16116,0,0,0,0,0,0,0,0,0,0,0,0,0,0,0,0,0,-0.16116,0,0,0,0.08058,0,0,-0.16116,0,0,0.08058,0,0,0.16116,0,0,-0.16116,0.08058,0.08058,0,0,0,0,0.08058,0,0.16116,0,0,0,0,0,0,-0.08058,0,0,-0.16116,0,-0.08058,0.08058,0,0,0,0,0,0,0,0,0,0,0,0.08058,0.08058,0,0,0,0.16116,0,0,0,0,0,-0.08058,0,0.08058,0,0,0,0,-0.08058,0,-0.08058,0,0.08058,-0.16116,0,0,0,0,0,0,0,0.08058,0,-0.08058,0,0,0,0.08058,0,0,0,0,-0.24175,0,0,0,0,0,0,0,0,0,0,0.16116,0,0,0,0,0,0,0,0,-0.08058,0,0,0.08058,0,0,0.16116,0,0,0,0,0,0,0,-0.08058,0.08058,0,0,-0.08058,0,-0.08058,0,0,0,0.24175,0,0.08058,-0.08058,0,0,0.08058,0,0,0.08058,0,0.16116,0,0,0,0,-0.08058,0,-0.24175,0,0,0,0.08058,-0.24175,0,-0.16116,0,0,0,0.08058,0,0,0,0.08058,0.16116,-0.08058,0,0,0,0.24175,0,0,0,0,0.08058,0.16116,0,0,0,0.08058,0,0,0,-0.08058,-0.08058,0.08058,0,0.08058,0,0,0,0,0,0,0,0,0,0,-0.16116,0,0,0,0,0,0,0,0,0,0,0,0]', '2026-11-24 22:54:32', '2026-11-24 22:54:32'),
(56, 56, 'hash-ngram-256', 256, '[0,0,-0.0434,-0.0434,0.08679,-0.0434,0,0,-0.17359,0,-0.08679,-0.0434,0,0,0,0,-0.0434,0,0.34717,0,-0.21698,-0.34717,0,0,0,0,0,-0.17359,0,-0.0434,0,0,0,0,0,-0.08679,0,0,-0.08679,-0.08679,0,0,0.08679,0,0,0,-0.0434,0,0.0434,-0.0434,0,0,0,0,0,0,0,0,0,0,0,0.0434,0.17359,0,0,0,0,0,0,0,0,0.0434,0,0,-0.26038,-0.0434,0,0.0434,0,0,-0.08679,0,0,0,0,0,0,0,-0.17359,-0.0434,0.0434,0,0,-0.13019,0,-0.08679,0,0,0,0,0,0,0.17359,0,0,0.0434,0,0,0,0,0.08679,0,0,0,0,0,0,0,0,-0.13019,0,0,-0.08679,0,-0.13019,0,0,0,0,0.0434,0,0,0,0.0434,0,-0.0434,0,0,-0.0434,0,0,0,0,0,0,0,0,0.08679,0.08679,0,-0.21698,0,0,0,0,0,0,0,0,0,0,0,0,0,0,0,0,0,0,0,0,-0.0434,-0.17359,0.34717,0,0,0,0,0,0,0,0,0,-0.0434,0,-0.0434,0.0434,0,0,0,0,0.0434,-0.0434,0,0,0,0,0,0.08679,0,0,0,0,-0.0434,0.0434,0,0,-0.17359,0,0,0,0.0434,-0.13019,0,0,0,0,0,0,0,-0.0434,0,0,0,0,-0.13019,0,0,0,0,0,0.0434,0,0,0,0,-0.0434,0,0,-0.0434,0.0434,0,0,0,0,0.13019,0,0,0,-0.0434,0,0,0,0,0,0]', '2026-11-24 22:54:32', '2026-11-24 22:54:32'),
(57, 57, 'hash-ngram-256', 256, '[0,0,0.12082,0,0.12082,-0.06041,0,0,-0.06041,0,0,0,0,0,0,0,-0.12082,0,0,0,-0.18124,-0.12082,0,-0.06041,0,0,0,0,0,0,0,0,0,0,0,0,0,0,-0.12082,-0.12082,0,0,0,0,0,0,0,-0.06041,0,0.06041,-0.12082,0,0,0.12082,0,0,0,0,0.06041,0,0,0,0.12082,0,0.12082,0,0,0,0,0,-0.06041,-0.06041,0,0.06041,-0.24165,0,0,0.06041,0,0,0,0,0,0,-0.06041,0,0.06041,0,-0.12082,0,0,0,-0.24165,-0.24165,0.12082,0,0,0.06041,-0.12082,0,-0.12082,0,0.06041,0.06041,0,-0.06041,0,0.06041,0,0,0,0,-0.18124,0,0,0.06041,0,-0.06041,0.12082,0.12082,0.06041,0,0,0,-0.12082,0,0.06041,0,0,0,0,-0.06041,0,0.12082,0.12082,0,0,0,0.06041,0,0,-0.06041,0,0,0,0,-0.06041,0.06041,0,0,0,0,0,0,0,0,-0.06041,-0.12082,0,0,-0.06041,0.24165,0,0.12082,0,0,0,0,0,-0.12082,0.12082,0,-0.06041,0,0,0,0,0,0,0,0,-0.06041,0,-0.12082,0,0,0,0,0,0,0,-0.12082,0,0,0.06041,0,-0.12082,0.06041,0.06041,0,0,0,0,0.06041,0.06041,0,0,0.12082,0,-0.06041,0,0.06041,-0.18124,0,0,0.12082,0,0,0,-0.12082,0,0,0,0,0,-0.18124,-0.06041,0,0,0,-0.12082,-0.06041,0,0,0.06041,0,0,0,0,0,0,0,0,0,-0.06041,0.18124,0,-0.06041,0.06041,-0.06041,0,0.06041,0,0,0,0]', '2026-11-24 22:54:32', '2026-11-24 22:54:32'),
(58, 58, 'hash-ngram-256', 256, '[0,0,0.09724,-0.04862,0.24311,-0.19449,0,0,-0.09724,0,0,0,0,0,0.04862,0,-0.04862,0.04862,0,-0.04862,-0.04862,0,0,0,0,0.19449,0,0,0.19449,-0.04862,0,0,0,0,0,-0.09724,0,0,-0.04862,-0.14586,0,0,0,0,0,0,-0.04862,0,0.14586,0,0,0,0.04862,0,0,0,0,0,0.04862,-0.19449,0,-0.09724,0.04862,0,0,0,0,0,0,0,0,0.04862,0,0,0,-0.04862,0.04862,0.04862,0.04862,0,0,0,0,0,0,0,0,0,-0.04862,-0.04862,0.04862,0,-0.04862,0,0,-0.04862,0,0,0,-0.19449,0,0,0,0,0.19449,0.04862,0,0,0,-0.04862,0.09724,0,0,0,0.04862,0,0,0,0,-0.09724,0,0,0,0,0,0,0,0.14586,0,0.04862,0,0,0,0,0,0,0,0,-0.04862,0,0,0,0,0,0,0,-0.24311,0,0,0,-0.09724,0.19449,0,0,0.09724,0,0.04862,0,0.04862,0,0,0,0,0,0,-0.09724,0,0.19449,0,-0.29173,0,-0.04862,-0.09724,0,0,0.19449,0,0.09724,0,0,0,0,0,-0.04862,0,-0.04862,0,0,0,0,0,0,0.34035,0,0,0,0,0,0,0,0,0.04862,0,0.09724,0.04862,0,0,0,0,0,0,0.04862,0,0,0.04862,0,0,0,0,0,0,0,0,-0.04862,0,0,0,0,0.09724,0,0,0.04862,0,0,0,0,-0.04862,0,0.04862,0.14586,0.04862,0,0,0,0,0,0,-0.09724,0,-0.04862,0,0.04862,0,0.09724,-0.09724,0.04862]', '2026-11-24 22:54:32', '2026-11-24 22:54:32'),
(59, 59, 'hash-ngram-256', 256, '[0,0,0.08006,0,0.08006,-0.08006,0,-0.16013,0,0,0,0,-0.08006,0,0.08006,0,-0.08006,0.08006,0,-0.08006,0,0,0,0,0,0.08006,-0.08006,0,0.08006,0,0,0,0,0,0,0,0,0,0,-0.08006,0,0,0,0,0,0,-0.08006,0,0.24019,0,-0.08006,0,0,0,0,-0.32026,0,0.08006,0,-0.08006,0,0,0.08006,0,0,0,0,0,0.08006,0,0,0,0,0,-0.16013,0,0.16013,-0.16013,0.08006,0.08006,0,0.08006,0,0,0,0.08006,0,0,0,0,0,0,0,0,0.16013,0.08006,0,0,0.08006,-0.08006,0,-0.08006,0,0,0.16013,0,0,0.08006,-0.16013,0,0,0,0,0,0.08006,0,0,0,0,-0.16013,0,0,0,0,0,0,0,0.16013,0.08006,0,0,0,0.08006,0,0,0,0.08006,0,0,0,-0.08006,0,0,0,0,0,0,0,0,0,0,0.16013,0,0,0,0,0,0,0.08006,0,0,0,0,0,0.08006,0,0,0.08006,0,-0.16013,0,0,0,0,0,0,0,0,0,0,0,0,0,0,0.08006,0,0,0,0,0,0,0,0.24019,0,0,0,0,0,0,0,-0.32026,0.08006,0,0.16013,0,0,0.16013,0,0,0,0,0,0.08006,0,0.08006,0,0,0,0.08006,0,0,0,0,-0.08006,0,0,0,0,0,0,0.08006,0,0,0,0,0,0,0,0.08006,0.08006,0,0,-0.16013,0,0,0,0,-0.08006,0,0,0,0,0,-0.08006,-0.16013,0]', '2026-11-24 22:54:32', '2026-11-24 22:54:32'),
(60, 60, 'hash-ngram-256', 256, '[0,0,0,-0.04522,0.09044,-0.04522,0,0.27133,-0.09044,0,-0.09044,0,-0.09044,0,0,0,-0.04522,0,0,0,-0.04522,0,-0.09044,0,0,0.18089,0,0,0,-0.04522,0,0,0,0,0,-0.09044,0,0,-0.04522,0,0,0,0,0,0,0,-0.04522,0.09044,0.04522,0,0,-0.09044,0,0,0,0,0,0,0.04522,-0.18089,0,0,0.04522,0,0,0,0,0,0,0,0,0.04522,0,0,0,-0.13566,-0.13566,0.04522,0,0,0,0,0,0,0,0,-0.09044,0,-0.04522,-0.04522,0.04522,0,-0.04522,0,0.13566,-0.09044,0.13566,0.13566,0,-0.18089,0,0.04522,0,0,0.18089,-0.04522,0,0,0,0,0.09044,0,0,0,0,0,0,0,0,0,0,0,0,0,0,-0.09044,0,0,0,0.04522,0,0,0,0,0,-0.04522,0,0,-0.04522,0,-0.13566,0,0,-0.09044,0,0,-0.22611,0,0,0,-0.09044,0.18089,0,0,0.13566,0,0.04522,0,0,0,0,0,0,0,0,-0.09044,0,0.18089,0,0,0,-0.04522,-0.09044,0,0,0.18089,0,0.09044,0,0,0,0,0,-0.04522,0.13566,-0.04522,0,0,0.13566,0,0,0,0.31655,0,0,0,0,0,0,0,0,0,0,0,0.04522,0,0,0,0,0,-0.09044,0.22611,0,0,-0.27133,0,0,0,0,0,0,0,0,0,0,0,0,0,0,0,0,0.04522,0,0,0,0,-0.04522,0,0,0.13566,0.04522,0,0,0,0,0,0,-0.13566,0,-0.04522,0,0.04522,0,0.09044,0,0]', '2026-11-24 22:54:32', '2026-11-24 22:54:32'),
(61, 61, 'hash-ngram-256', 256, '[-0.07956,0,0,0,0.15911,0,0,0,0,0,-0.07956,0,-0.15911,0,0,0.07956,0,0,0,0.23867,-0.07956,0.07956,-0.15911,0,0,0.07956,0,0,0.07956,0,0,0,0,0,0,0,0,0,0.07956,0,0,0.07956,0,0,0.15911,0,-0.15911,0.07956,0.07956,0,0,-0.07956,0.15911,0.07956,0,-0.15911,0.07956,0.07956,0,-0.07956,0,0,0,0,0.07956,0,0,0.07956,0.07956,0,0,0.07956,0,-0.15911,-0.15911,-0.07956,-0.07956,-0.07956,0,0,0.15911,0,0,0,0,0,-0.07956,0,0,0,0,0,0,-0.07956,0.07956,0,0.07956,0.07956,0,-0.07956,-0.07956,0,0,-0.07956,0.07956,-0.15911,0,0,0,0,0,-0.07956,0,-0.07956,0,0,0,0.07956,0,0,0.07956,0,0,0,0,-0.07956,0,0,0,0,0,0,0,0,0,0,0,0,-0.07956,0,-0.07956,0,0.07956,-0.07956,0,0,-0.07956,0.07956,0,0,-0.07956,0.07956,0,0,0.07956,0,0,0,0.07956,0,0,0,0,0,0,0,0,0.07956,0,0,0,0.15911,0,0,0.07956,0,0,0,0.07956,0,0.07956,0.07956,0,0,0.07956,0,0,0,0.07956,0,0.15911,0,0.15911,0,0.07956,0,0,0,-0.15911,0,-0.23867,0,0,0.07956,0,0.15911,0,0.07956,0,0.07956,0,0.23867,0,0,-0.07956,0.07956,0,0,0,0,0,0,0,0,0,0,0,0,0,-0.07956,0.07956,0,0,0,0,0,-0.07956,0,0,0.07956,0,0,0,0.07956,0,0.07956,0,0.07956,0,0,0,0,0,0,0,0]', '2026-11-24 22:54:32', '2026-11-24 22:54:32'),
(62, 62, 'hash-ngram-256', 256, '[0,0,0,-0.03959,0.07918,-0.03959,0,0,-0.15836,0,0,-0.03959,0,0,0,0,-0.03959,0,0,0,-0.03959,0,0,0,0,0,0,0,0,-0.19795,0,0,0,0,0,0,0,0,0,0,0.19795,0,0.07918,0,0,-0.07918,-0.03959,0,0.03959,0,0,0,0,0,0,-0.07918,0,0,0,0,0,0,0.03959,0,0,0,-0.15836,0,-0.15836,0,0,0.03959,0,0,0.03959,-0.03959,0,0.03959,0,0,0,0,0,0,0,0,0,0,-0.03959,-0.03959,0.03959,0,0,0,0,-0.07918,0.07918,0,0,0,0,0,0,0,0.31672,0.03959,0,0,0,-0.07918,0.31672,0,0,0,0,0,0,0,0,0,0,0,0,0,0.15836,0,0,0,0,0.03959,0,0,0,0,0,-0.03959,0,0,0,0,0,0,0,0,0,-0.15836,0,0.07918,0.07918,0,-0.15836,0,0,0,0,0,0,0,0,0,0,-0.11877,0,0,0,-0.15836,0.07918,0,0,-0.15836,0,-0.03959,-0.15836,0,0,0.31672,0,0,0,0,0,0,0,-0.03959,0.07918,0.03959,0,0,0.07918,0,0,0,0,0,0,0.11877,0,0,0,0,0,-0.15836,0,-0.03959,0.19795,0,0,0,0.15836,0,0,0.03959,0,-0.11877,0,0,0,0.15836,0,0,-0.03959,0,0,0,0,0,-0.15836,0,0,0,0,0.03959,0,0,0,0.11877,-0.03959,0,0,-0.03959,0.03959,0,0,-0.11877,0,0,0,-0.07918,-0.03959,-0.03959,0,0,0,0.23754,0,0]', '2026-11-24 22:54:32', '2026-11-24 22:54:32'),
(63, 63, 'hash-ngram-256', 256, '[0,0,0,0.12649,0.06325,-0.06325,0,0,-0.06325,0,0,0,0.06325,0,0,0,-0.18974,0,0,0,-0.12649,-0.06325,-0.12649,0,0,0,0,0,0,-0.06325,0,0.12649,-0.06325,-0.06325,0,0,0,0,0.12649,-0.06325,0.12649,0.12649,0.06325,0,0,0,0.18974,-0.06325,0.06325,0,-0.12649,0,0,0,0,-0.06325,0,-0.12649,0,0,0.12649,0,0,0,0.12649,0,0,0,0,0,-0.06325,0,0,0,0,0,-0.06325,0,0,0,0,0,-0.12649,0,-0.06325,0,0,0,0,0,0,0,-0.25298,-0.06325,0,0,0.06325,0.06325,0,0,0,0,-0.06325,0.12649,0.06325,-0.06325,0,0,0,0,-0.12649,0,-0.06325,0,0.06325,0,0,0,-0.06325,0,0.12649,0,0,-0.06325,0,0,-0.06325,0.06325,0,0,-0.06325,0,-0.06325,0,0,-0.12649,0,0,0,0,0,-0.06325,0,0,0,0,-0.12649,0.18974,-0.06325,0,-0.06325,0.06325,0,0,0.06325,0,-0.06325,0,-0.12649,0,0,0.06325,0,0,0,-0.06325,0.12649,0,0,-0.25298,0,0,-0.06325,0,0,0.12649,0,0,0,0,0,-0.12649,0,0,0.06325,0,0,0,0.12649,0,0,-0.06325,0,0,0.12649,0,0,-0.06325,0,0,0,0,0,0.25298,-0.06325,0.06325,0,0,0,0,0,0.12649,-0.06325,0,-0.12649,0,0,0.06325,0,0,0,-0.06325,0,0,0,0,0.06325,0.06325,-0.06325,0,-0.12649,0,0,0,0,0.06325,0,0.06325,0,0,0,0,0,0.12649,0,-0.06325,0,-0.12649,0.06325,0,0,0.06325,0,0.12649,0.12649,0]', '2026-11-24 22:54:32', '2026-11-24 22:54:32'),
(64, 64, 'hash-ngram-256', 256, '[0,0,0,0,0,0,0,0,0,0,0,0,-0.08639,0,-0.08639,0,-0.25916,0,0,0,-0.08639,-0.08639,-0.08639,0,0,0,0,0,0,-0.17277,-0.17277,0,0,0,0,0,0,0,0.17277,0,0.08639,0.17277,0,0,0,0,0,0,0,0,0,0,0,0,0,0,0,-0.17277,0,0,0,0,0.17277,0,-0.08639,0,0,0,0.17277,0,0,0,0,0,0,0,0.08639,0,0,0,0,0,-0.08639,0,-0.08639,0.08639,0.08639,0,0,0,0.08639,0,0,-0.08639,0,0,0.08639,0.08639,0,0,0,0,0,0.17277,0,-0.08639,0,-0.08639,0,0,0.17277,0,-0.08639,0,0.08639,0,0,0,0,0,0.08639,0,0,0,-0.08639,0.17277,0,-0.08639,0,0,0,-0.08639,0,0,0,0.08639,0,0,0.17277,0,0,0,-0.08639,0,0,0,-0.08639,0,0,0,0.08639,0,0,0,-0.25916,0,0.08639,0,0,0,0,-0.08639,0,0,0,0,0.08639,0,0,0,0,0,0,0,0,0,0.08639,0,0,0,0,0,0,0,0.25916,0,0,-0.08639,0.17277,0,0,0,0,0,0,0.08639,0,0,0.08639,0,0,0,-0.08639,0,-0.08639,0,0,0,0.08639,0,0,0,0,-0.08639,-0.17277,0,0,0,0,0,0,0.08639,0,0,0.17277,0,0,0,0,0,-0.08639,0,0.08639,0,0,0.08639,0,0,0,0.08639,0,0,0,-0.08639,0,0,0,-0.17277,0,-0.08639,0,0.08639,0,0,0,0]', '2026-11-24 22:54:32', '2026-11-24 22:54:32'),
(65, 65, 'hash-ngram-256', 256, '[0,0,0,-0.04618,0.09235,-0.04618,0,0,-0.13853,0,-0.04618,0.04618,-0.09235,0,0,0,-0.09235,0,0,0,-0.04618,-0.04618,0.09235,0,0,0,0,0,0,-0.04618,0,0,0,0,0,-0.09235,0,0,-0.09235,-0.04618,0,0,0,0,0,0,-0.09235,0,0.04618,0,0,0,0,0,0,0.04618,0,0,0.04618,0,-0.09235,0,0.04618,0,0,-0.04618,-0.1847,0,0,0,0,0.09235,0,0,0.1847,-0.04618,0,0.04618,0,0,-0.04618,0,0,0,0,0,0,0,-0.04618,-0.04618,0.04618,0.04618,-0.04618,0,0,-0.09235,-0.09235,-0.09235,0,0,0,0.04618,0,0,0.36941,0.04618,0,0,0.04618,0,0,0,0,0,0,0,0,0,0,0,0.04618,0,0,0,0.1847,0,0,0,0,0.04618,0,0,0,0.04618,0,-0.04618,0,0,-0.04618,0.1847,0,0.04618,0,0,0,-0.1847,-0.04618,0.04618,0,0,-0.13853,0,0,0,0,0,0.04618,0,0,0,0.04618,0,0,0,0,-0.13853,0,0,0,0,0.09235,-0.04618,-0.13853,0.09235,0,0.27705,0,0.09235,0,0,0,0,0,-0.04618,0,-0.04618,0,0,0,0,0,0,-0.13853,0,0,0,0,0,0.04618,0,0.09235,-0.1847,0,0.23088,0.23088,0.13853,0,0,0,0,0,0.04618,0.09235,0,0,0,0,0.1847,0,0,0,0,0,0,0.09235,0,-0.1847,0,-0.09235,-0.09235,0,0.09235,0,0,0,0,-0.04618,0,0,-0.04618,0.04618,0,0,0,0,0,0,0,0,-0.04618,0,0.04618,0,0.13853,0,0]', '2026-11-24 22:54:32', '2026-11-24 22:54:32'),
(66, 66, 'hash-ngram-256', 256, '[0,0,-0.06131,0,0.30657,0,-0.12263,0.12263,0.06131,0,0,0,0,0,0,0.06131,-0.12263,0,0.12263,0.12263,-0.12263,0,0.06131,0,0,0,0,-0.06131,0.06131,0.06131,0,0,-0.06131,-0.06131,0,-0.06131,0,0,-0.06131,0,-0.06131,0.18394,0,0,0,0,0.12263,0,0,0.12263,0,0,0,0,0,0,0,0,0,0,0,0,0,0,0.30657,0,0,0,0.06131,0,0,0.06131,0,0.12263,0.18394,0,-0.12263,0,0,0,0,0,0,0,0,0,0,0,0,0.12263,0,0,0,0,0.24526,0,0.12263,0.12263,0,0,-0.12263,0,0,0.12263,0.06131,0,0,0,0,0,0,0,0,0,0.06131,0.18394,0,0,0,0,0.06131,0,0,-0.06131,-0.06131,0,0,0,0,0,0,-0.06131,0,0,0.12263,0,0,0,-0.06131,0,-0.12263,0,0.06131,0,0,0,-0.06131,0.06131,-0.06131,0,-0.12263,0.06131,0,0,0,0,0,0,-0.12263,0,0,0.06131,0,0,0,0,0,0,0,0,0.06131,0.12263,0,0.12263,0,0,0,0,0,0,0.06131,0,0,0,0.12263,0,0,0,0.12263,0,0,0,0,0,0.06131,-0.06131,0,0.06131,0,0,0,0,0,0.12263,0.06131,0.06131,0,0,0.06131,0,-0.06131,0,0,0,-0.24526,0,0,0,0,0,0,0,0,0.06131,0,0,0.06131,-0.06131,0.06131,0,-0.06131,0.06131,-0.06131,0,-0.12263,0,-0.06131,0,0,0,-0.06131,0,-0.06131,0,0,0,0,-0.18394,-0.06131,0,0,0,0,-0.06131,0,0]', '2026-11-24 22:54:32', '2026-11-24 22:54:32'),
(67, 67, 'hash-ngram-256', 256, '[0,0,0,0.10534,0.07023,-0.03511,0,0,-0.14046,0,0,0.03511,-0.14046,0,0,0,-0.17557,0,0.14046,0,-0.03511,-0.07023,0,0,0,0,0,0.14046,0.03511,-0.03511,0,0,0,0,0,-0.07023,0,0,0,0,-0.10534,0.14046,0,0,0,0,-0.10534,0.03511,0.03511,-0.03511,-0.07023,0,0,0,0,0,0,0,0,0,-0.07023,0,0.03511,0,0.07023,-0.07023,-0.14046,0,0.03511,0,0,0.17557,0,0,0,0.10534,-0.10534,0.03511,0,0,0,0,0,0,0,0,0,0,-0.03511,-0.03511,0.03511,0.03511,0,0,0,-0.07023,0.10534,0.14046,0,0,0,0,0,0.21069,0.10534,-0.10534,0,0,0.07023,0,0,0,0,0,0.07023,0,0,0,0,0,0.14046,0,0,0,-0.07023,0,0,0,0,0.03511,0.07023,0.10534,0.03511,0,0,-0.03511,0,0,0,0,0,0,0,0,0,0,-0.10534,0.14046,0,0,-0.07023,0.10534,0,0,-0.14046,0,0.03511,0,0,0,0.07023,0,0,0,0,-0.14046,0,0,0,0,0,-0.03511,-0.14046,0,0.03511,0.28092,0,0,0,0,0,0,0,-0.03511,0.10534,-0.03511,-0.03511,0,0.17557,0,0,0,-0.14046,0.14046,0,0,0,0,0,0,0,0,0,0,-0.03511,0.07023,0,0,0.10534,0,0,0.03511,0,0,-0.21069,0,0,0,0,0,0,0,0,0.10534,0,0,0.03511,0,0,0,-0.10534,0.07023,-0.10534,0,0,0,-0.03511,0,0,-0.03511,0.03511,0,0,0,0,0,0,-0.38626,0,-0.03511,0,0,0,0.14046,0,0]', '2026-11-24 22:54:32', '2026-11-24 22:54:32'),
(68, 68, 'hash-ngram-256', 256, '[-0.14037,0,-0.07019,0,0.07019,-0.07019,0,0,0,0,0.07019,0,0,0.07019,0,0,-0.07019,0,0,0,-0.07019,-0.07019,0,0,0,0,0,0,0.07019,0.07019,0,0,0,0.14037,0,0,0,0,-0.07019,0,-0.07019,0.28074,0,0.35093,0,0,0,0,0,0.07019,0,0,0.07019,0.07019,0,0,0,0,0,0,0,0,0,-0.14037,0.21056,0,0,-0.14037,-0.14037,0,0,0.07019,0,0,0.07019,0,-0.07019,0.14037,0,0,0,0,0,0,0,0,0,0,0,0.07019,0,0,0,0,0.07019,0,0.07019,0.14037,0,0,-0.07019,0,0,0.14037,0.07019,0,0,-0.07019,0.07019,-0.07019,0,0,0,-0.07019,0.14037,0,0,-0.07019,0,0,0,0,0,0,-0.14037,0,0,0,-0.14037,0,0.07019,-0.07019,0,0,0,0,0,0,0,0,-0.07019,0,0,0,0,0,-0.14037,0.07019,0,0,0,0.07019,-0.07019,0,0,0,0,-0.07019,0,-0.14037,0,0,0,0,0,0.07019,0,0,0,0.07019,0.07019,0,-0.07019,0.07019,0,-0.14037,0.07019,0,-0.07019,0,0,0,0,-0.14037,0.07019,0,0,0,0.21056,0,0,0.07019,0,0,-0.07019,0,0,0.07019,0,0,0.07019,0,0,0,-0.14037,0.07019,0,0,0.07019,0,0,0,0.07019,0,-0.14037,0,0,0,0,-0.07019,0,-0.14037,0.07019,0.07019,0.07019,0,-0.07019,-0.07019,-0.07019,-0.07019,-0.07019,0,0.07019,-0.14037,0,0,-0.07019,0.07019,0,0,0,0,0,0.07019,0,0,0,0,0.14037,0,0,0,0,0,0,0.07019]', '2026-11-24 22:54:32', '2026-11-24 22:54:32'),
(69, 69, 'hash-ngram-256', 256, '[0,0,0,0,0,0,0,0,-0.06202,0,0,0,0,0.06202,0,0,-0.12403,0.06202,0,0,0,0,0,-0.06202,0,-0.06202,-0.12403,0,0,-0.12403,0,0,0,0,0,-0.06202,0.06202,0,0,-0.12403,0,0.12403,0,0,0,0,-0.24807,0,0.06202,0,0,0,0.12403,0,0,-0.24807,-0.06202,0.12403,0.06202,0,0,0,0,0,0.06202,0,0,0,0,0,0,0.06202,0,0,-0.3721,0,0,-0.06202,0,0.06202,-0.06202,0,0,0,0,0,0.12403,0,0,0,0,0,0,0,0,0,0,0,0.06202,0,0,0,0,0,0,0,0,0,0,-0.06202,0.12403,0,0,-0.06202,0,0.06202,0,0,0.12403,0,0,0,0,0,0,0.12403,0,0,0,-0.06202,0,0,0.06202,0,0.06202,0,0,0,-0.06202,0,-0.06202,0,0.06202,0,0,0,-0.12403,0.06202,0,0,-0.12403,-0.06202,0,0,0,0,0,0,0.12403,0,0,-0.06202,0,0.12403,0,0,0,0,0,-0.06202,0,0,-0.06202,0,0.06202,0.12403,0,-0.06202,0,0,0,0.06202,0,0,0,0,0,0,0,0,0,0,0,-0.06202,0.12403,0,0,0,-0.12403,0,-0.3721,0,-0.06202,0,0,0.12403,0,0.12403,0.06202,0.06202,-0.06202,0.06202,0.18605,-0.06202,0.06202,0,0,0.12403,0,-0.06202,0,0.06202,0,0,0,0,0,0.06202,0,-0.06202,0.12403,0,0.12403,0,0,0.06202,-0.06202,0,0,0,0,-0.06202,0,-0.06202,0,0,-0.12403,-0.06202,0,0,0,0,0,0,0,0.06202]', '2026-11-24 22:54:32', '2026-11-24 22:54:32'),
(70, 70, 'hash-ngram-256', 256, '[0,0,-0.09225,0.09225,0.09225,-0.04613,0,0,-0.09225,0,0,0,0.04613,0,0,0,-0.04613,0,0.13838,0,-0.04613,0,0,0,0,0,0,0.13838,0.04613,-0.04613,0,0,-0.09225,-0.09225,0,-0.23063,0,0,0,0,-0.13838,0.09225,0,0,0,0,0.13838,0.04613,0.04613,-0.04613,-0.09225,0,0,0,0,0,0,0,0,0,0,0,0.04613,0,0.04613,0,-0.13838,0,0.04613,0,0,0.18451,0,0,0,0.09225,0,0.04613,0,0,0,0,0,0,0,0,0,0,-0.04613,-0.04613,0.04613,0,0,0,0,-0.09225,0,0.04613,0,0,0,0,0,0,0.13838,-0.09225,0,0,0,0,0.09225,0,0.13838,0,0.04613,0,0,0,0,0,0,0,0,0,-0.04613,0,0,0,0,0.04613,0.09225,0.13838,0.04613,0,0,-0.04613,0,0,0,0,0,0,0.09225,0,0,0,0,0.13838,-0.09225,0,-0.09225,0.13838,0,0,-0.32289,0,0.04613,0,-0.27676,0,0,0.13838,0,0,0,-0.09225,0,0,0,0,0,-0.04613,-0.09225,0,0.04613,0.18451,0,0,0,0,0,0,0,-0.04613,0,-0.04613,-0.04613,0,0.04613,0,0,0,0,0.13838,0.13838,-0.13838,0,-0.13838,0,0,0,0,0,0,0,0.13838,0,0.04613,0.13838,0,0,0.04613,0,0,0,0,0,0,0,0,0,0,0,0.13838,0,0,0.13838,0,0,0,0,0.04613,-0.13838,0,0,0,-0.04613,0,0,-0.04613,0.04613,0,0,0,0,0,0,-0.27676,0,-0.04613,0,0,0,0.09225,0,0]', '2026-11-24 22:54:34', '2026-11-24 22:54:34'),
(71, 71, 'hash-ngram-256', 256, '[0,0,-0.06565,0,0,0,0,0,0,0,0,0,0.06565,0,0,0,0,0,0,0,0,0,0,0,0,0.06565,0,0,0,0,0,0,-0.06565,-0.06565,0,-0.13131,0,0,-0.06565,-0.13131,0,0.13131,0,0,0,0,-0.13131,0,0,0.06565,0,0,0,0.06565,0,-0.26261,0,0.13131,0,0,0,0,0.06565,-0.13131,0.13131,0,0,0.06565,0,0,0,0,0,0.06565,-0.26261,0,0,-0.26261,0,0,0,0,0,0,0,0,0,0,-0.06565,0.06565,0,0.06565,0,0,0.13131,0,0,0.06565,-0.06565,0,-0.06565,0,0,0,0,-0.06565,0,0,0,0,0,0,0.06565,0,0.06565,0,0,0,0,0.13131,0,0.06565,0,0,-0.13131,-0.13131,0,0,0,0,0.06565,-0.06565,0,0,0,0,0,0,-0.13131,0,0,0,-0.06565,0,0,0,0,-0.13131,-0.06565,0,0,-0.06565,-0.06565,0,0,0,0,0,-0.13131,-0.13131,-0.13131,0.06565,0,0,0,0,0,0,0,-0.06565,0.06565,0,0,0.06565,0,0,0.06565,0,0,0,0,0.06565,0.06565,0,0,0,0,0,0.06565,0,0,0,0,0,0.06565,-0.06565,0,0,0,0,-0.45957,0.06565,-0.06565,0,0,0.13131,0,0.06565,0,0.06565,-0.06565,0,0.06565,0,0,0,0,0,0,-0.13131,0,0,0.06565,0,0.06565,-0.06565,0.06565,-0.06565,0,-0.06565,0.13131,0,0,0,-0.13131,0,0.06565,0,0,0,0,0,0,0,0,-0.13131,0,0,0,0,0,0,0,0,0,-0.06565]', '2026-11-24 22:54:34', '2026-11-24 22:54:34'),
(72, 72, 'hash-ngram-256', 256, '[0,0,0.04632,0,0.09265,-0.04632,0,0,-0.09265,0,-0.13897,-0.04632,-0.04632,0,-0.09265,0,-0.09265,0,0.04632,0,-0.32427,0,-0.13897,0,0,0,0,0.04632,0,-0.04632,0,0,0,0,0,-0.09265,0,0,0,-0.04632,0.13897,0.09265,0.09265,0,0,0,-0.04632,0,0.04632,0,0,0,0,0,0,-0.09265,-0.13897,-0.13897,0,0,0,0,0.04632,0,0.09265,0,-0.04632,0,0.13897,0,0,0.09265,0,0,0,-0.09265,0,0.04632,0,0,0,0,0,0,-0.13897,0,0,0,-0.04632,-0.04632,0.04632,0,0,0,0,-0.09265,0,0,0,0,-0.04632,0,0,0.04632,0,0,0,0.09265,0,0,0.09265,0,-0.13897,0,0.04632,0,0,-0.13897,0.09265,0,0.04632,0,0,0,-0.04632,0,-0.09265,-0.04632,0,0.04632,0,-0.13897,0,0,0,-0.04632,0,0,0.1853,0,-0.1853,0,0,0,0,0,-0.04632,0.13897,0.09265,0,-0.1853,0,0,0,0.04632,0,0,0,0,0,-0.04632,0,0,0,0,-0.09265,0,0,0,0,0,-0.04632,-0.09265,-0.27794,0,0.1853,0.09265,0,0,0,0,0,0,-0.04632,0,-0.04632,0,-0.09265,0.04632,0,0,0,0,0.13897,0,0,-0.09265,0,0.23162,0,0,-0.1853,0,-0.04632,0,0,0,0,0,0,0,0.04632,0,0,0,0,0,0,0,0,-0.04632,0,0,0,0,0,0,0,0,0,-0.04632,0.04632,0,0,0,0,-0.04632,0,0,-0.04632,0.04632,0,0,0,-0.13897,0,-0.13897,-0.13897,0,-0.04632,0,0.13897,0,0.09265,0,0]', '2026-11-24 22:54:34', '2026-11-24 22:54:34'),
(73, 73, 'hash-ngram-256', 256, '[0,-0.14704,0.07352,0,0,0,0,-0.14704,0,0,-0.07352,0,0,0.07352,-0.07352,0,-0.07352,0,0,0,0,0,0,0,0.07352,0,0,-0.14704,0,0,0,0,0,0,0,0,0,0,-0.07352,-0.14704,0,0,0,0,0,0,-0.14704,0,0,0.07352,-0.07352,0,0.07352,0.07352,0,-0.22056,0.07352,0.07352,0,0,0,0,0.07352,0,0.14704,0,0,0,0.07352,0,0,0,0,0.14704,-0.14704,0,0,-0.22056,0,0.07352,-0.07352,0,0,0,-0.07352,0,0,0,-0.07352,0.07352,0,0,0,0,0.14704,0,0,0,0,0,-0.14704,0,0,0.07352,0,-0.07352,0,0,0,0,0,0.07352,0,0,-0.07352,0,0,0,0.29409,0.14704,0.07352,0,0,0,-0.07352,-0.07352,-0.07352,0.07352,0,0,0,-0.07352,0,0.07352,0,-0.07352,0,0,0,0,-0.07352,0,0,0,0,0,-0.07352,0.14704,0,0,-0.07352,0,0,-0.07352,0,0,0,0,0,0,-0.22056,0,0,0,0.07352,0.07352,0,0,0,0,0,0,0,0,0.07352,0,0.07352,0,0,0,0,0.14704,0.07352,0,0,0,0,-0.07352,0,0,0,0,-0.07352,-0.07352,0,0,-0.14704,0,0.14704,0,-0.29409,0,-0.07352,0,0.07352,0,0,-0.14704,0,0,0,0,0,0,0,0,0,0,0,0,0,0,0.07352,0,0,0,0,0,0,0,0.14704,0,-0.07352,0,0,0,0,0,0,0,0,0,0,0,-0.14704,0,0,-0.07352,0,0,0,0.14704,0,0,0,-0.07352]', '2026-11-24 22:54:34', '2026-11-24 22:54:34'),
(74, 74, 'hash-ngram-256', 256, '[-0.08165,0,0,-0.04082,0.04082,-0.04082,0,0,-0.12247,0,0,0,0,0,0,0,-0.04082,0,0.3266,0,-0.20412,0,0,0,0.1633,0,0,-0.1633,0.04082,-0.04082,0,0,0,0,0,-0.08165,0,0,0,0,0,0,0,0.1633,0,0,-0.04082,0.08165,0.04082,-0.04082,-0.08165,0,0,-0.12247,0,0,0.08165,0,0,-0.12247,0,0,0.12247,0,0,0,0,0,0.04082,0,0,0.20412,0,0,0,-0.04082,0,0.04082,0.12247,0,0,0,0,0,0,0,0,0,-0.04082,-0.04082,0.04082,0,0,0,0,-0.08165,0,0.1633,0,-0.08165,0,-0.08165,0,0,0,0.04082,0,0,0,0,0.08165,-0.08165,0,0,0,0,0,0,0,0,0,0,0,0,0,0,0,0,0,0.12247,0.08165,0,0.04082,0,0,-0.04082,0,0,0,0,0,0,0,0,-0.08165,0,0,0.12247,0,0,-0.08165,0,0,0,0,0,0.04082,0,0,0,0,0,0,0,0,-0.12247,0,0,0.08165,0,0,-0.04082,-0.12247,0.3266,0.04082,0.24495,0,0,0,0,0,0,0,-0.04082,0,-0.04082,0.12247,0,0,0,0,0.12247,0,0,0,0,0,0,0,0,0,0,0.3266,0.12247,0.04082,0,0,0,0,0,0,0.04082,0,0,0,0,0,0,0,0,0,0,-0.04082,0,0,0,0.04082,-0.12247,0,0,0,0.04082,0,-0.08165,0,0,-0.04082,0.08165,0,-0.04082,0.04082,0,0,0,0,0,0,0,0,-0.04082,-0.12247,0,0,0.24495,0,0]', '2026-11-24 22:54:34', '2026-11-24 22:54:34'),
(75, 75, 'hash-ngram-256', 256, '[0,0,-0.05556,0,0,0,0,0,0,0,0,0,-0.11111,0,0,0,-0.05556,0,0,0,-0.05556,0,-0.05556,0,0.05556,0,0,0,-0.05556,0.11111,0,0,0,0,0,0,0,0,0.05556,-0.11111,-0.05556,0.11111,0,0.05556,0,0,-0.22222,0,0.05556,0,0,0,0.05556,-0.05556,-0.11111,-0.38889,0.05556,0.05556,0.05556,-0.05556,0.11111,0,0.05556,0,0.11111,0,0,0,0.05556,0,-0.05556,-0.16667,0,0.05556,-0.33333,0,0,-0.05556,0.05556,0,0,0,0,0,0,0.05556,0,0,0,0,0,0,0,-0.05556,0.05556,0,0.05556,0.11111,0,-0.05556,-0.05556,0,0,0,0.16667,0,0,0,0,0.05556,0,-0.05556,0,0,0.05556,0.05556,0,0.11111,0,0,-0.11111,0,0,0,0,0,0,-0.11111,0,0.05556,0,-0.05556,0.05556,0,0.05556,0,0,0,0,0,0,0,0.05556,0,-0.05556,0,-0.11111,0.11111,0,0,-0.05556,0,0,0,0,0,0,0,0,0,0,0,0,0,0,0,0.11111,0,0,-0.05556,-0.05556,0,0,0,0.05556,0,0,-0.05556,0,0,0.05556,0,0.05556,0,0,0,0.11111,-0.05556,0.05556,0,0,0.05556,0.05556,0,-0.05556,0,0,0.05556,0,0,-0.33333,0,0.27778,0,0,0,-0.11111,0,0,0.05556,-0.05556,0.05556,0.05556,0,-0.05556,0,0,0,0,-0.05556,0,0,0,0,0,0,0,-0.05556,0,0,0.11111,0,0,0,0,0,0.11111,0.05556,0,0,0,-0.05556,-0.11111,0,0,0,0,-0.05556,0,0,-0.05556,0,0,0.11111,0.05556,0.05556]', '2026-11-24 22:54:34', '2026-11-24 22:54:34'),
(76, 76, 'hash-ngram-256', 256, '[0,0,0,-0.0445,0.089,0.1335,0,0,-0.089,0,0.089,-0.0445,-0.0445,0,0,0,-0.0445,0,0,0,-0.0445,0,0,0,0,0,0,0,0,-0.178,0,0.089,0,0,0,-0.2225,0,0,0.089,0,0,0,0.089,0.267,0,0,-0.0445,-0.1335,0.0445,0,0,0,0,0,0,0,0,0,-0.0445,0,0,0,0.178,0,0,0,0,0,0,-0.0445,0,0,0,0,0,-0.0445,0,0.178,0,0,0,0,0,0,0,0.0445,0,0,-0.178,-0.0445,0.0445,-0.089,-0.267,0,0,-0.089,0,0,0,0,-0.089,0,0,0,0,0.0445,0,0,0,0,0.1335,0.0445,-0.089,-0.0445,0,0,0,0,0,0,0.1335,0,0,0,-0.1335,0,0,0,0,0.0445,0,0,-0.1335,0,0,-0.0445,0,0,0,0,0,0,0,0.1335,0,0,0,0,0.089,0,-0.089,0,0,0,0.1335,0,0,0,0,0,-0.267,0,0,0,0,-0.089,0,0,-0.089,0,0,-0.0445,-0.089,0,0,0.178,0,0,0,-0.0445,0,0,0.1335,-0.0445,0,-0.0445,0,0,0,0,0,0,0,0,0,0,0,0,0.267,-0.0445,0,0,-0.1335,0.089,0.0445,0,0,0,0,-0.0445,-0.1335,0.0445,0.0445,0,-0.0445,0,0,0,0,-0.089,-0.0445,0,0,0,0,0,0,0,0,0,0,0.0445,0,0,0,0,-0.1335,0,0,-0.0445,0.0445,0,0,0,0,0,0,-0.1335,-0.089,-0.0445,0,0,0,0.2225,0,-0.1335]', '2026-11-24 22:54:34', '2026-11-24 22:54:34'),
(77, 77, 'hash-ngram-256', 256, '[0,0,0,0,0,0.14704,0,0,0.07352,0,0.14704,0,0,0,0,-0.07352,0,0,0,0,0,0.07352,0,0,0,0,0,0,0,-0.14704,0,0.07352,-0.14704,0,0,-0.22056,0,0,0.07352,0,0,0.07352,0,0.14704,0,0,0.36761,-0.07352,0,0,0,0,0,0,0,0,0,-0.22056,0.07352,0,0,0,0.07352,0,0,0,0,-0.14704,0,-0.07352,0,0,0,0,-0.14704,0,0,0.07352,0,-0.07352,0,0,0,0,-0.07352,0.07352,0,0,-0.07352,0,0,-0.14704,-0.14704,0,0,0,0,0,-0.14704,0,-0.07352,0,0,-0.07352,0,-0.07352,0,0,0,0.07352,0,0,-0.07352,-0.07352,0,0.14704,0.07352,0,0,0,0.22056,0,0,0,-0.07352,0,0,-0.07352,0,0,0,-0.14704,-0.07352,0,0.07352,0,0,0,0,0,0.14704,0,-0.07352,0.07352,0,0,-0.14704,0.07352,0,0,0,0,0,0,0.07352,0,0,0,0,0,-0.14704,0,0,0,0,0,0.07352,0,-0.07352,0,0,0,0,0,0.07352,0,0,0,0,0,0,0,0.07352,0,0,0,0,0,0.07352,0,0,0,0,0,0,0,0,-0.07352,0.14704,0,0.07352,0,-0.14704,0.07352,0,0,-0.07352,0.14704,0,-0.07352,-0.14704,0.07352,0.07352,0,0,0,0,0,0,-0.07352,0,0,0,0,0,0,0.14704,0,0,0,0,0,0.07352,0,0,0,-0.07352,0,0,0,0.07352,-0.07352,0,0,0,-0.07352,0,-0.07352,-0.07352,-0.07352,0,0,0,0.07352,0,-0.07352]', '2026-11-24 22:54:34', '2026-11-24 22:54:34'),
(78, 78, 'hash-ngram-256', 256, '[0,0,0,-0.05006,0.10013,-0.05006,0,0,-0.30038,0,-0.05006,0,-0.05006,0,0,0,-0.05006,0.15019,0,0,-0.05006,0,0,-0.15019,0,0,-0.15019,0,0.10013,-0.05006,0,0,0,0,0,-0.10013,0,0,-0.05006,0,0,0,0,-0.10013,0,0,-0.05006,0,0.05006,0,0,0,0,0,0,0,0,0,0,0,0,0,0.05006,0,-0.30038,0,-0.15019,0,0,0,0,0,0,0,0,0.10013,0,0.15019,0,0,0,0,0,0,0,0.30038,0,0,-0.05006,-0.05006,0.05006,0,-0.05006,0,0,-0.10013,0,0,0,0,0,0.05006,0,0,0,0.05006,0,0,0,0,0.15019,0.05006,0.15019,0,0,0,0,0,0,0,0,0,0,0,0,0,0,0,0,0.05006,0,0,0,0,0,-0.05006,0,0,-0.05006,0,0,0,0,0,0,0,-0.05006,0.15019,0,0,-0.20025,0,0,0,0,0,0.05006,0,0,0,0,0,0,0,0,-0.15019,0,0,0,0,0,-0.05006,-0.15019,0,0,0.30038,0,0.10013,0,-0.05006,0.15019,0,0,-0.05006,0,-0.05006,0,0,0,0,0,0,-0.20025,0,0,0,0,0,0,-0.05006,0,0,0,0,0.05006,0,0,0,0,0,0,-0.10013,0.05006,0,-0.05006,0,0,0,-0.15019,0.05006,0,0,0,0,0,0,0,0,0,0,0,0.05006,0.20025,0,0,0,-0.05006,0,0,-0.05006,0.05006,0,0.10013,0,0,0,0,0,0,-0.05006,0,0.05006,0,0.15019,0,0.20025]', '2026-11-24 22:54:34', '2026-11-24 22:54:34'),
(79, 79, 'hash-ngram-256', 256, '[0,0,0.07581,0,0,0,0,0.30324,-0.07581,0,-0.07581,0,-0.07581,0,0.15162,0,0,0.15162,0,0,0,0,0,-0.07581,0,-0.07581,-0.07581,0,0,0.07581,0.15162,0.07581,0,0,0,-0.07581,-0.07581,0.07581,0,-0.07581,0.07581,0,0,0,0,0,0.07581,0,0,0,0,0,0,0,0,0,0,0,0.07581,0,0,0,0,0,-0.15162,0,-0.07581,0,0.07581,0,0,0.07581,0,0,0,0.07581,-0.07581,0.15162,0,0,0,0,0,0,0,0.15162,0,0,0,0,0,0.07581,-0.15162,0.15162,0.22743,0,0.07581,0.07581,0,-0.07581,-0.07581,0,0,0,0,0,0,0,0,0,0,0,0.07581,-0.07581,0,0.07581,0,-0.07581,0,0,0,0,0,0,0,0,-0.07581,-0.07581,0,0,0,0,0,0,0,0.07581,0,0,0,0,-0.15162,0,0,0.07581,0,0,-0.07581,0.07581,0.07581,-0.07581,-0.07581,0,0,0,0.15162,0,0,0,0.07581,0,0,0,0,0,0,0.15162,-0.15162,0,0,0,0,0.07581,-0.07581,0,0,0.07581,-0.07581,0,0,-0.15162,0.15162,0,0,0,0.07581,-0.07581,0,0,0.07581,0,0,0,-0.07581,0,0.07581,0,0,0.15162,0.07581,0,0,0,0.07581,0.22743,0,0,0,0,0,0,0,0.07581,0.07581,0,-0.15162,0,0,0,-0.07581,0,0,0,0,-0.15162,0,0,0,0,0,0,0,0,0,0,0,0,-0.07581,0,0,0,-0.15162,0,0,0,-0.07581,0,-0.07581,-0.22743,0,0,0,0,0,-0.07581,0,0.07581]', '2026-11-24 22:54:34', '2026-11-24 22:54:34'),
(80, 80, 'hash-ngram-256', 256, '[0,0,0.09782,-0.04891,0.39129,-0.04891,0,0,-0.09782,0,0.09782,0,-0.19565,0,0,0,-0.09782,0,0,0.09782,-0.04891,0,0,0.04891,0,0,0,0,0,-0.04891,0,0.09782,0,0,0,-0.14673,0,0,-0.04891,0,0,0,0,0,0,0,-0.04891,0,0.04891,0,0,0,0,0,0,-0.04891,0,-0.09782,0,0,0,0,0.14673,0.09782,0.14673,0,0,0,0,0,0,0,0,0.04891,-0.19565,-0.04891,0,0.04891,0,0,0,0,0,0,0,0,0,0,-0.14673,-0.04891,0.04891,0.04891,-0.04891,-0.09782,-0.14673,-0.09782,0,0,0,0,0,0.04891,0,0.04891,0,0.04891,0,0,0,0,-0.04891,0.04891,0,0,0,0,0,0,0,0,0,0,0,0,-0.09782,-0.04891,0,0,0,0.04891,-0.09782,0,0,0,0,-0.14673,0,0,-0.19565,0,-0.04891,0,0,0,0,0,-0.04891,0,0,0,-0.09782,0,0,0,0.14673,0,0.04891,0,0,0,0,0.09782,0,0,-0.24456,-0.09782,0,0,0,0,0,-0.04891,-0.04891,0,0.09782,0.19565,0,0.09782,0,-0.04891,0,0,0,-0.04891,0,-0.04891,0,0,-0.14673,0,0,0,-0.04891,0,0,0,0,0,0,-0.04891,0,0,-0.09782,0.34238,0.04891,0,0,0,0,0,0,0.04891,-0.04891,0,-0.04891,0,0,0,0,-0.04891,0,0,0.04891,0,0,-0.09782,0,0,0,0,0,0.04891,0,0,0,0,-0.04891,0,0,-0.04891,-0.09782,0,-0.14673,-0.04891,0,0.09782,0,-0.04891,0,-0.04891,0,0.04891,0,0.09782,0,-0.04891]', '2026-11-24 22:54:34', '2026-11-24 22:54:34'),
(81, 81, 'hash-ngram-256', 256, '[0,0,0.07906,0,0.15811,0,0,0,0.07906,0,0,0,-0.15811,0,0,0.07906,0,0,0.07906,0.15811,0,0,0,0,0,0,0,0,0,-0.07906,0,0.07906,0,0,0,0,0,0,-0.07906,0,0,0,0,0,0,0,0,0,0,0,0,0,0.07906,0,0,0,0,0.07906,0.07906,0,0,0,0.07906,0.07906,0.15811,0,0,0,0,0,0,-0.07906,0,0.23717,-0.15811,0,-0.07906,0,0,-0.07906,0,0,0,0,0,0.15811,0,0,-0.07906,0,0,0,-0.23717,-0.07906,-0.15811,0,0,0.07906,0,0,0,0.07906,0,0,0.07906,-0.07906,0,0,0,0,-0.15811,0,0.15811,0,0,0,0,0,0,0,0,0,0,-0.07906,-0.07906,0,0,-0.07906,0,0,0,0,0,0,0,-0.07906,0,0,-0.15811,0,-0.07906,0,0,0,0,-0.07906,0,0,0,0,0,-0.15811,0,0,0.15811,0,0.07906,-0.07906,0,-0.15811,0,0,0,-0.07906,-0.15811,0,-0.07906,0,0,-0.07906,0,0,0,0,0.15811,0,0.07906,0.15811,0,0,0,0,0,-0.15811,0.07906,0,0,0,0,0,0,0,-0.07906,0,0,0,0,-0.07906,0,0,0,0,-0.07906,0.31623,0,0,0,0,0,0,0,0,-0.15811,0,0,-0.15811,0,0,0,-0.07906,0,0,0.07906,0,0,-0.07906,0,0,0,0,0,0,0,0,0,0,0,-0.07906,0,0,-0.07906,0,-0.07906,0,0,0.07906,0,-0.07906,0,0,0,0.15811,0,0,0,-0.07906]', '2026-11-24 22:54:34', '2026-11-24 22:54:34');

-- --------------------------------------------------------

--
-- Table structure for table `document_summaries`
--

CREATE TABLE `document_summaries` (
  `id` bigint(20) UNSIGNED NOT NULL,
  `document_id` bigint(20) UNSIGNED NOT NULL,
  `summary` text NOT NULL,
  `key_points` longtext CHARACTER SET utf8mb4 COLLATE utf8mb4_bin DEFAULT NULL COMMENT 'Poin-poin penting hasil ekstraksi AI' CHECK (json_valid(`key_points`)),
  `generated_by` enum('ai','manual') NOT NULL DEFAULT 'ai',
  `generated_by_user_id` bigint(20) UNSIGNED DEFAULT NULL,
  `model_used` varchar(255) DEFAULT NULL COMMENT 'Mis. nama model AI yang dipakai',
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `document_summaries`
--

INSERT INTO `document_summaries` (`id`, `document_id`, `summary`, `key_points`, `generated_by`, `generated_by_user_id`, `model_used`, `created_at`, `updated_at`) VALUES
(1, 1, 'RPJMDes Desa Penambangan 2021-2027 memuat visi mewujudkan desa yang mandiri dan sejahtera melalui pelayanan publik yang transparan, pembangunan infrastruktur yang merata, dan pemberdayaan ekonomi warga. Prioritas RPJMDes meliputi peningkatan jalan dan drainase dusun, penguatan UMKM, peningkatan layanan kesehatan dasar (posyandu), serta digitalisasi pelayanan administrasi desa.', NULL, 'ai', 5, 'mock-enhanced-v2', '2026-11-24 22:54:24', '2026-11-24 22:54:24'),
(2, 3, 'Target RKPDes 2026: (1) penyelesaian Pembangunan Jalan Dusun A hingga 100 persen pada akhir tahun, (2) pembangunan drainase RT 03 RW 02, (3) dua angkatan Pelatihan UMKM Digital, (4) posyandu balita dan lansia sebanyak 12 kali, (5) penerapan layanan surat online. Penanggung jawab kegiatan: Kaur Umum dan Perencanaan sebagai koordinator perencanaan, Dewi Lestari (Staff Pembangunan) untuk pekerjaan fisik seperti Jalan Dusun A dan drainase, serta Kasi Kesejahteraan dan Pelayanan untuk bidang sosial dan kesehatan.', NULL, 'ai', 5, 'mock-enhanced-v2', '2026-11-24 22:54:26', '2026-11-24 22:54:26'),
(3, 6, 'APBDes 2026: total pendapatan Rp 2.500.000.000 yang bersumber dari Dana Desa Rp 1.300.000.000, Alokasi Dana Desa Rp 680.000.000, bagi hasil pajak dan retribusi Rp 210.000.000, pendapatan asli desa Rp 180.000.000, dan bantuan keuangan provinsi Rp 130.000.000. Belanja Bidang Pembangunan: anggaran pembangunan jalan Dusun A sebesar Rp 350.000.000; drainase RT 03 RW 02 Rp 120.000.000; rehabilitasi Balai Dusun B Rp 180.000.000; penerangan jalan umum Rp 95.000.000; gapura batas desa Rp 55.000.000; pengerasan jalan usaha tani Rp 210.000.000.', NULL, 'ai', 5, 'mock-enhanced-v2', '2026-11-24 22:54:28', '2026-11-24 22:54:28'),
(4, 17, 'Langkah pelayanan: pemohon mengajukan permohonan online atau langsung, melampirkan KTP dan KK, petugas memverifikasi berkas, Kepala Desa menandatangani, dan surat diserahkan kepada pemohon. Waktu penyelesaian: 1 hari kerja setelah berkas lengkap.', NULL, 'ai', 5, 'mock-enhanced-v2', '2026-11-24 22:54:30', '2026-11-24 22:54:30'),
(5, 20, 'Realisasi belanja hingga akhir semester I mencapai 70 persen atau Rp 1.750.000.000 dari total anggaran Rp 2.500.000.000. Realisasi pembangunan jalan Dusun A mencapai Rp 252.000.000 (72 persen).', NULL, 'ai', 5, 'mock-enhanced-v2', '2026-11-24 22:54:32', '2026-11-24 22:54:32'),
(6, 27, 'Penanggung jawab kegiatan: Dewi Lestari (Staff Pembangunan) selaku koordinator Tim Pelaksana Kegiatan. Realisasi anggaran Rp 252.000.000 dari Rp 350.000.000.', NULL, 'ai', 5, 'mock-enhanced-v2', '2026-11-24 22:54:34', '2026-11-24 22:54:34');

-- --------------------------------------------------------

--
-- Table structure for table `failed_jobs`
--

CREATE TABLE `failed_jobs` (
  `id` bigint(20) UNSIGNED NOT NULL,
  `uuid` varchar(255) NOT NULL,
  `connection` text NOT NULL,
  `queue` text NOT NULL,
  `payload` longtext NOT NULL,
  `exception` longtext NOT NULL,
  `failed_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `families`
--

CREATE TABLE `families` (
  `id` bigint(20) UNSIGNED NOT NULL,
  `demo_id` varchar(20) DEFAULT NULL,
  `no_kk` varchar(16) NOT NULL,
  `head_name` varchar(255) NOT NULL,
  `address` text DEFAULT NULL,
  `rt` varchar(3) NOT NULL,
  `rw` varchar(3) NOT NULL,
  `dusun` varchar(60) DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `families`
--

INSERT INTO `families` (`id`, `demo_id`, `no_kk`, `head_name`, `address`, `rt`, `rw`, `dusun`, `created_at`, `updated_at`) VALUES
(1, 'DEMO-KK-0001', '9920260000000001', 'Bambang Lestari', 'Dusun C, RT 04 RW 03, Desa Penambangan', '04', '03', 'Dusun C', '2026-11-24 22:54:20', '2026-11-24 22:54:20'),
(2, 'DEMO-KK-0002', '9920260000000002', 'Rini Utami', 'Dusun A, RT 04 RW 01, Desa Penambangan', '04', '01', 'Dusun A', '2026-11-24 22:54:20', '2026-11-24 22:54:20'),
(3, 'DEMO-KK-0003', '9920260000000003', 'Dedi Pratama', 'Dusun B, RT 03 RW 02, Desa Penambangan', '03', '02', 'Dusun B', '2026-11-24 22:54:20', '2026-11-24 22:54:20'),
(4, 'DEMO-KK-0004', '9920260000000004', 'Wahyu Pratama', 'Dusun C, RT 02 RW 03, Desa Penambangan', '02', '03', 'Dusun C', '2026-11-24 22:54:20', '2026-11-24 22:54:20'),
(5, 'DEMO-KK-0005', '9920260000000005', 'Slamet Pratama', 'Dusun A, RT 02 RW 01, Desa Penambangan', '02', '01', 'Dusun A', '2026-11-24 22:54:20', '2026-11-24 22:54:20'),
(6, 'DEMO-KK-0006', '9920260000000006', 'Hendra Firmansyah', 'Dusun B, RT 04 RW 02, Desa Penambangan', '04', '02', 'Dusun B', '2026-11-24 22:54:20', '2026-11-24 22:54:20'),
(7, 'DEMO-KK-0007', '9920260000000007', 'Fajar Kurniawan', 'Dusun A, RT 02 RW 01, Desa Penambangan', '02', '01', 'Dusun A', '2026-11-24 22:54:20', '2026-11-24 22:54:20'),
(8, 'DEMO-KK-0008', '9920260000000008', 'Wahyu Aminah', 'Dusun C, RT 02 RW 03, Desa Penambangan', '02', '03', 'Dusun C', '2026-11-24 22:54:20', '2026-11-24 22:54:20'),
(9, 'DEMO-KK-0009', '9920260000000009', 'Slamet Pratama', 'Dusun C, RT 03 RW 03, Desa Penambangan', '03', '03', 'Dusun C', '2026-11-24 22:54:20', '2026-11-24 22:54:20'),
(10, 'DEMO-KK-0010', '9920260000000010', 'Hadi Firmansyah', 'Dusun B, RT 03 RW 02, Desa Penambangan', '03', '02', 'Dusun B', '2026-11-24 22:54:20', '2026-11-24 22:54:20'),
(11, 'DEMO-KK-0011', '9920260000000011', 'Dedi Handayani', 'Dusun A, RT 03 RW 01, Desa Penambangan', '03', '01', 'Dusun A', '2026-11-24 22:54:20', '2026-11-24 22:54:20'),
(12, 'DEMO-KK-0012', '9920260000000012', 'Dimas Firmansyah', 'Dusun C, RT 01 RW 03, Desa Penambangan', '01', '03', 'Dusun C', '2026-11-24 22:54:20', '2026-11-24 22:54:20'),
(13, 'DEMO-KK-0013', '9920260000000013', 'Bayu Handayani', 'Dusun B, RT 01 RW 02, Desa Penambangan', '01', '02', 'Dusun B', '2026-11-24 22:54:20', '2026-11-24 22:54:20'),
(14, 'DEMO-KK-0014', '9920260000000014', 'Siti Permana', 'Dusun C, RT 01 RW 03, Desa Penambangan', '01', '03', 'Dusun C', '2026-11-24 22:54:20', '2026-11-24 22:54:20'),
(15, 'DEMO-KK-0015', '9920260000000015', 'Rudi Handayani', 'Dusun C, RT 01 RW 03, Desa Penambangan', '01', '03', 'Dusun C', '2026-11-24 22:54:20', '2026-11-24 22:54:20'),
(16, 'DEMO-KK-0016', '9920260000000016', 'Bambang Hidayat', 'Dusun A, RT 01 RW 01, Desa Penambangan', '01', '01', 'Dusun A', '2026-11-24 22:54:20', '2026-11-24 22:54:20'),
(17, 'DEMO-KK-0017', '9920260000000017', 'Eko Purnomo', 'Dusun C, RT 04 RW 03, Desa Penambangan', '04', '03', 'Dusun C', '2026-11-24 22:54:20', '2026-11-24 22:54:20'),
(18, 'DEMO-KK-0018', '9920260000000018', 'Eko Santoso', 'Dusun B, RT 01 RW 02, Desa Penambangan', '01', '02', 'Dusun B', '2026-11-24 22:54:20', '2026-11-24 22:54:20'),
(19, 'DEMO-KK-0019', '9920260000000019', 'Bambang Rahayu', 'Dusun C, RT 03 RW 03, Desa Penambangan', '03', '03', 'Dusun C', '2026-11-24 22:54:20', '2026-11-24 22:54:20'),
(20, 'DEMO-KK-0020', '9920260000000020', 'Arif Rahayu', 'Dusun C, RT 03 RW 03, Desa Penambangan', '03', '03', 'Dusun C', '2026-11-24 22:54:20', '2026-11-24 22:54:20'),
(21, 'DEMO-KK-0021', '9920260000000021', 'Lina Wibowo', 'Dusun A, RT 03 RW 01, Desa Penambangan', '03', '01', 'Dusun A', '2026-11-24 22:54:20', '2026-11-24 22:54:20'),
(22, 'DEMO-KK-0022', '9920260000000022', 'Siti Saputra', 'Dusun A, RT 02 RW 01, Desa Penambangan', '02', '01', 'Dusun A', '2026-11-24 22:54:20', '2026-11-24 22:54:20'),
(23, 'DEMO-KK-0023', '9920260000000023', 'Sri Purnomo', 'Dusun C, RT 01 RW 03, Desa Penambangan', '01', '03', 'Dusun C', '2026-11-24 22:54:20', '2026-11-24 22:54:20'),
(24, 'DEMO-KK-0024', '9920260000000024', 'Bayu Purnomo', 'Dusun B, RT 01 RW 02, Desa Penambangan', '01', '02', 'Dusun B', '2026-11-24 22:54:20', '2026-11-24 22:54:20'),
(25, 'DEMO-KK-0025', '9920260000000025', 'Hendra Susanto', 'Dusun C, RT 04 RW 03, Desa Penambangan', '04', '03', 'Dusun C', '2026-11-24 22:54:20', '2026-11-24 22:54:20'),
(26, 'DEMO-KK-0026', '9920260000000026', 'Bambang Purnomo', 'Dusun C, RT 01 RW 03, Desa Penambangan', '01', '03', 'Dusun C', '2026-11-24 22:54:20', '2026-11-24 22:54:20'),
(27, 'DEMO-KK-0027', '9920260000000027', 'Siti Wibowo', 'Dusun B, RT 03 RW 02, Desa Penambangan', '03', '02', 'Dusun B', '2026-11-24 22:54:20', '2026-11-24 22:54:20'),
(28, 'DEMO-KK-0028', '9920260000000028', 'Rudi Rahayu', 'Dusun C, RT 01 RW 03, Desa Penambangan', '01', '03', 'Dusun C', '2026-11-24 22:54:20', '2026-11-24 22:54:20'),
(29, 'DEMO-KK-0029', '9920260000000029', 'Fajar Susanto', 'Dusun B, RT 03 RW 02, Desa Penambangan', '03', '02', 'Dusun B', '2026-11-24 22:54:20', '2026-11-24 22:54:20'),
(30, 'DEMO-KK-0030', '9920260000000030', 'Siti Utami', 'Dusun C, RT 04 RW 03, Desa Penambangan', '04', '03', 'Dusun C', '2026-11-24 22:54:20', '2026-11-24 22:54:20'),
(31, 'DEMO-KK-0031', '9920260000000031', 'Dimas Susanto', 'Dusun C, RT 02 RW 03, Desa Penambangan', '02', '03', 'Dusun C', '2026-11-24 22:54:20', '2026-11-24 22:54:20'),
(32, 'DEMO-KK-0032', '9920260000000032', 'Bayu Permana', 'Dusun C, RT 01 RW 03, Desa Penambangan', '01', '03', 'Dusun C', '2026-11-24 22:54:20', '2026-11-24 22:54:20'),
(33, 'DEMO-KK-0033', '9920260000000033', 'Agus Aminah', 'Dusun C, RT 03 RW 03, Desa Penambangan', '03', '03', 'Dusun C', '2026-11-24 22:54:20', '2026-11-24 22:54:20'),
(34, 'DEMO-KK-0034', '9920260000000034', 'Hendra Aminah', 'Dusun B, RT 03 RW 02, Desa Penambangan', '03', '02', 'Dusun B', '2026-11-24 22:54:20', '2026-11-24 22:54:20'),
(35, 'DEMO-KK-0035', '9920260000000035', 'Fajar Hidayat', 'Dusun B, RT 01 RW 02, Desa Penambangan', '01', '02', 'Dusun B', '2026-11-24 22:54:20', '2026-11-24 22:54:20'),
(36, 'DEMO-KK-0036', '9920260000000036', 'Yuni Handayani', 'Dusun A, RT 03 RW 01, Desa Penambangan', '03', '01', 'Dusun A', '2026-11-24 22:54:20', '2026-11-24 22:54:20'),
(37, 'DEMO-KK-0037', '9920260000000037', 'Maya Lestari', 'Dusun B, RT 01 RW 02, Desa Penambangan', '01', '02', 'Dusun B', '2026-11-24 22:54:20', '2026-11-24 22:54:20'),
(38, 'DEMO-KK-0038', '9920260000000038', 'Slamet Setiawan', 'Dusun B, RT 02 RW 02, Desa Penambangan', '02', '02', 'Dusun B', '2026-11-24 22:54:20', '2026-11-24 22:54:20'),
(39, 'DEMO-KK-0039', '9920260000000039', 'Budi Hidayat', 'Dusun B, RT 03 RW 02, Desa Penambangan', '03', '02', 'Dusun B', '2026-11-24 22:54:20', '2026-11-24 22:54:20'),
(40, 'DEMO-KK-0040', '9920260000000040', 'Imam Pratama', 'Dusun B, RT 02 RW 02, Desa Penambangan', '02', '02', 'Dusun B', '2026-11-24 22:54:20', '2026-11-24 22:54:20'),
(41, 'DEMO-KK-0041', '9920260000000041', 'Imam Firmansyah', 'Dusun C, RT 02 RW 03, Desa Penambangan', '02', '03', 'Dusun C', '2026-11-24 22:54:20', '2026-11-24 22:54:20');

-- --------------------------------------------------------

--
-- Table structure for table `gallery_items`
--

CREATE TABLE `gallery_items` (
  `id` bigint(20) UNSIGNED NOT NULL,
  `title` varchar(255) NOT NULL,
  `category` varchar(40) NOT NULL,
  `caption` text DEFAULT NULL,
  `media_id` bigint(20) UNSIGNED NOT NULL,
  `taken_at` date DEFAULT NULL,
  `is_published` tinyint(1) NOT NULL DEFAULT 1,
  `sort_order` int(10) UNSIGNED NOT NULL DEFAULT 0,
  `created_by` bigint(20) UNSIGNED DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `gallery_items`
--

INSERT INTO `gallery_items` (`id`, `title`, `category`, `caption`, `media_id`, `taken_at`, `is_published`, `sort_order`, `created_by`, `created_at`, `updated_at`) VALUES
(1, 'Kerja Bakti RT 02 RW 01', 'kegiatan-desa', 'Dokumentasi contoh (data demo).', 20, '2026-11-22', 1, 0, 8, '2026-11-24 22:54:35', '2026-11-24 22:54:35'),
(2, 'Rapat Koordinasi Bulanan', 'kegiatan-desa', 'Dokumentasi contoh (data demo).', 21, '2026-11-16', 1, 1, 8, '2026-11-24 22:54:35', '2026-11-24 22:54:35'),
(3, 'Musyawarah Desa', 'kegiatan-desa', 'Dokumentasi contoh (data demo).', 22, '2026-11-10', 1, 2, 8, '2026-11-24 22:54:35', '2026-11-24 22:54:35'),
(4, 'Progres Jalan Dusun A', 'pembangunan', 'Dokumentasi contoh (data demo).', 23, '2026-11-04', 1, 3, 8, '2026-11-24 22:54:35', '2026-11-24 22:54:35'),
(5, 'Pemasangan Drainase RT 03', 'pembangunan', 'Dokumentasi contoh (data demo).', 24, '2026-10-29', 1, 4, 8, '2026-11-24 22:54:35', '2026-11-24 22:54:35'),
(6, 'Penerangan Jalan Umum', 'pembangunan', 'Dokumentasi contoh (data demo).', 25, '2026-10-23', 1, 5, 8, '2026-11-24 22:54:35', '2026-11-24 22:54:35'),
(7, 'Loket Pelayanan Kantor Desa', 'pelayanan', 'Dokumentasi contoh (data demo).', 26, '2026-10-17', 1, 6, 8, '2026-11-24 22:54:35', '2026-11-24 22:54:35'),
(8, 'Sosialisasi Layanan Online', 'pelayanan', 'Dokumentasi contoh (data demo).', 27, '2026-10-11', 1, 7, 8, '2026-11-24 22:54:35', '2026-11-24 22:54:35'),
(9, 'Posyandu Balita', 'sosial', 'Dokumentasi contoh (data demo).', 28, '2026-10-05', 1, 8, 8, '2026-11-24 22:54:35', '2026-11-24 22:54:35'),
(10, 'Penyaluran Bantuan Sosial', 'sosial', 'Dokumentasi contoh (data demo).', 29, '2026-09-29', 1, 9, 8, '2026-11-24 22:54:35', '2026-11-24 22:54:35'),
(11, 'Karnaval Kemerdekaan', 'budaya', 'Dokumentasi contoh (data demo).', 30, '2026-09-23', 1, 10, 8, '2026-11-24 22:54:35', '2026-11-24 22:54:35'),
(12, 'Pentas Seni Karang Taruna', 'budaya', 'Dokumentasi contoh (data demo).', 31, '2026-09-17', 1, 11, 8, '2026-11-24 22:54:35', '2026-11-24 22:54:35');

-- --------------------------------------------------------

--
-- Table structure for table `incoming_letters`
--

CREATE TABLE `incoming_letters` (
  `id` bigint(20) UNSIGNED NOT NULL,
  `agenda_number` varchar(30) NOT NULL COMMENT 'Nomor agenda otomatis, mis. SM-2026-0001',
  `letter_number` varchar(100) NOT NULL COMMENT 'Nomor surat dari pengirim',
  `sender` varchar(150) NOT NULL,
  `subject` varchar(255) NOT NULL,
  `letter_date` date NOT NULL,
  `received_date` date NOT NULL,
  `priority` varchar(10) NOT NULL DEFAULT 'normal' COMMENT 'low|normal|high|urgent',
  `required_action` varchar(150) DEFAULT NULL,
  `status` varchar(30) NOT NULL DEFAULT 'new' COMMENT 'new|pending_disposition|in_progress|done|archived',
  `recipient_id` bigint(20) UNSIGNED DEFAULT NULL,
  `notes` text DEFAULT NULL,
  `attachment_path` varchar(255) DEFAULT NULL,
  `attachment_name` varchar(255) DEFAULT NULL,
  `created_by` bigint(20) UNSIGNED DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `incoming_letters`
--

INSERT INTO `incoming_letters` (`id`, `agenda_number`, `letter_number`, `sender`, `subject`, `letter_date`, `received_date`, `priority`, `required_action`, `status`, `recipient_id`, `notes`, `attachment_path`, `attachment_name`, `created_by`, `created_at`, `updated_at`) VALUES
(1, 'SM-2026-0001', 'DEMO/100/2026', 'Kecamatan Balongbendo', 'Undangan rapat koordinasi kepala desa se-kecamatan', '2026-11-22', '2026-11-23', 'high', 'Untuk dihadiri', 'new', 2, 'Surat contoh (data demo).', NULL, NULL, 5, '2026-11-24 22:54:35', '2026-11-24 22:54:35'),
(2, 'SM-2026-0002', 'DEMO/101/2026', 'Dinas PMD Kabupaten Sidoarjo', 'Permintaan data profil desa tahun berjalan', '2026-11-18', '2026-11-20', 'normal', 'Untuk dilaporkan', 'new', 5, 'Surat contoh (data demo).', NULL, NULL, 5, '2026-11-24 22:54:35', '2026-11-24 22:54:35'),
(3, 'SM-2026-0003', 'DEMO/102/2026', 'Puskesmas Balongbendo', 'Jadwal posyandu dan imunisasi triwulan', '2026-11-14', '2026-11-17', 'low', 'Untuk diketahui', 'new', 2, 'Surat contoh (data demo).', NULL, NULL, 5, '2026-11-24 22:54:35', '2026-11-24 22:54:35'),
(4, 'SM-2026-0004', 'DEMO/103/2026', 'Polsek Balongbendo', 'Pemberitahuan kegiatan keamanan lingkungan', '2026-11-13', '2026-11-14', 'normal', 'Untuk diketahui', 'pending_disposition', 5, 'Surat contoh (data demo).', NULL, NULL, 5, '2026-11-24 22:54:35', '2026-11-24 22:54:35'),
(5, 'SM-2026-0005', 'DEMO/104/2026', 'Dinas Pendidikan Kabupaten Sidoarjo', 'Pendataan anak tidak sekolah', '2026-11-09', '2026-11-11', 'high', 'Untuk ditindaklanjuti', 'pending_disposition', 2, 'Surat contoh (data demo).', NULL, NULL, 5, '2026-11-24 22:54:35', '2026-11-24 22:54:35'),
(6, 'SM-2026-0006', 'DEMO/105/2026', 'Badan Permusyawaratan Desa (demo)', 'Usulan musyawarah desa perencanaan pembangunan', '2026-11-05', '2026-11-08', 'urgent', 'Untuk dijadwalkan', 'in_progress', 5, 'Surat contoh (data demo).', NULL, NULL, 5, '2026-11-24 22:54:35', '2026-11-24 22:54:35'),
(7, 'SM-2026-0007', 'DEMO/106/2026', 'Dinas Pekerjaan Umum (demo)', 'Verifikasi lokasi perbaikan jalan lingkungan', '2026-11-04', '2026-11-05', 'high', 'Untuk verifikasi lapangan', 'in_progress', 2, 'Surat contoh (data demo).', NULL, NULL, 5, '2026-11-24 22:54:35', '2026-11-24 22:54:35'),
(8, 'SM-2026-0008', 'DEMO/107/2026', 'Kecamatan Balongbendo', 'Permintaan laporan realisasi dana desa semester', '2026-10-31', '2026-11-02', 'urgent', 'Untuk dilaporkan', 'in_progress', 5, 'Surat contoh (data demo).', NULL, NULL, 5, '2026-11-24 22:54:35', '2026-11-24 22:54:35'),
(9, 'SM-2026-0009', 'DEMO/108/2026', 'Dinas Sosial (demo)', 'Verifikasi administratif daftar penerima bantuan', '2026-10-27', '2026-10-30', 'normal', 'Untuk verifikasi administratif', 'done', 2, 'Surat contoh (data demo).', NULL, NULL, 5, '2026-11-24 22:54:35', '2026-11-24 22:54:35'),
(10, 'SM-2026-0010', 'DEMO/109/2026', 'Karang Taruna Desa (demo)', 'Permohonan penggunaan balai desa untuk kegiatan pemuda', '2026-10-26', '2026-10-27', 'low', 'Untuk persetujuan', 'done', 5, 'Surat contoh (data demo).', NULL, NULL, 5, '2026-11-24 22:54:35', '2026-11-24 22:54:35'),
(11, 'SM-2026-0011', 'DEMO/110/2026', 'Dinas Kominfo (demo)', 'Sosialisasi pemanfaatan sistem informasi desa', '2026-10-22', '2026-10-24', 'low', 'Untuk diketahui', 'archived', 2, 'Surat contoh (data demo).', NULL, NULL, 5, '2026-11-24 22:54:35', '2026-11-24 22:54:35'),
(12, 'SM-2026-0012', 'DEMO/111/2026', 'Inspektorat Kabupaten (demo)', 'Permintaan klarifikasi dokumen perencanaan', '2026-10-18', '2026-10-21', 'normal', 'Untuk klarifikasi', 'archived', 5, 'Surat contoh (data demo).', NULL, NULL, 5, '2026-11-24 22:54:35', '2026-11-24 22:54:35');

-- --------------------------------------------------------

--
-- Table structure for table `incoming_letter_logs`
--

CREATE TABLE `incoming_letter_logs` (
  `id` bigint(20) UNSIGNED NOT NULL,
  `incoming_letter_id` bigint(20) UNSIGNED NOT NULL,
  `user_id` bigint(20) UNSIGNED DEFAULT NULL,
  `from_status` varchar(30) DEFAULT NULL,
  `to_status` varchar(30) NOT NULL,
  `note` text DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `incoming_letter_logs`
--

INSERT INTO `incoming_letter_logs` (`id`, `incoming_letter_id`, `user_id`, `from_status`, `to_status`, `note`, `created_at`) VALUES
(1, 1, 5, NULL, 'new', 'Surat dicatat', '2026-11-22 19:00:00'),
(2, 2, 5, NULL, 'new', 'Surat dicatat', '2026-11-19 19:00:00'),
(3, 3, 5, NULL, 'new', 'Surat dicatat', '2026-11-16 19:00:00'),
(4, 4, 5, NULL, 'new', 'Surat dicatat', '2026-11-13 19:00:00'),
(5, 4, 2, 'new', 'pending_disposition', 'Data demo (seeder)', '2026-11-14 15:00:00'),
(6, 5, 5, NULL, 'new', 'Surat dicatat', '2026-11-10 19:00:00'),
(7, 5, 2, 'new', 'pending_disposition', 'Data demo (seeder)', '2026-11-11 15:00:00'),
(8, 6, 5, NULL, 'new', 'Surat dicatat', '2026-11-07 19:00:00'),
(9, 6, 2, 'new', 'pending_disposition', 'Data demo (seeder)', '2026-11-08 15:00:00'),
(10, 6, 2, 'pending_disposition', 'in_progress', 'Data demo (seeder)', '2026-11-09 11:00:00'),
(11, 7, 5, NULL, 'new', 'Surat dicatat', '2026-11-04 19:00:00'),
(12, 7, 2, 'new', 'pending_disposition', 'Data demo (seeder)', '2026-11-05 15:00:00'),
(13, 7, 2, 'pending_disposition', 'in_progress', 'Data demo (seeder)', '2026-11-06 11:00:00'),
(14, 8, 5, NULL, 'new', 'Surat dicatat', '2026-11-01 19:00:00'),
(15, 8, 2, 'new', 'pending_disposition', 'Data demo (seeder)', '2026-11-02 15:00:00'),
(16, 8, 2, 'pending_disposition', 'in_progress', 'Data demo (seeder)', '2026-11-03 11:00:00'),
(17, 9, 5, NULL, 'new', 'Surat dicatat', '2026-10-29 19:00:00'),
(18, 9, 2, 'new', 'pending_disposition', 'Data demo (seeder)', '2026-10-30 15:00:00'),
(19, 9, 2, 'pending_disposition', 'in_progress', 'Data demo (seeder)', '2026-10-31 11:00:00'),
(20, 9, 2, 'in_progress', 'done', 'Data demo (seeder)', '2026-11-01 07:00:00'),
(21, 10, 5, NULL, 'new', 'Surat dicatat', '2026-10-26 19:00:00'),
(22, 10, 2, 'new', 'pending_disposition', 'Data demo (seeder)', '2026-10-27 15:00:00'),
(23, 10, 2, 'pending_disposition', 'in_progress', 'Data demo (seeder)', '2026-10-28 11:00:00'),
(24, 10, 2, 'in_progress', 'done', 'Data demo (seeder)', '2026-10-29 07:00:00'),
(25, 11, 5, NULL, 'new', 'Surat dicatat', '2026-10-23 19:00:00'),
(26, 11, 2, 'new', 'pending_disposition', 'Data demo (seeder)', '2026-10-24 15:00:00'),
(27, 11, 2, 'pending_disposition', 'in_progress', 'Data demo (seeder)', '2026-10-25 11:00:00'),
(28, 11, 2, 'in_progress', 'done', 'Data demo (seeder)', '2026-10-26 07:00:00'),
(29, 11, 2, 'done', 'archived', 'Data demo (seeder)', '2026-10-27 03:00:00'),
(30, 12, 5, NULL, 'new', 'Surat dicatat', '2026-10-20 19:00:00'),
(31, 12, 2, 'new', 'pending_disposition', 'Data demo (seeder)', '2026-10-21 15:00:00'),
(32, 12, 2, 'pending_disposition', 'in_progress', 'Data demo (seeder)', '2026-10-22 11:00:00'),
(33, 12, 2, 'in_progress', 'done', 'Data demo (seeder)', '2026-10-23 07:00:00'),
(34, 12, 2, 'done', 'archived', 'Data demo (seeder)', '2026-10-24 03:00:00');

-- --------------------------------------------------------

--
-- Table structure for table `jobs`
--

CREATE TABLE `jobs` (
  `id` bigint(20) UNSIGNED NOT NULL,
  `queue` varchar(255) NOT NULL,
  `payload` longtext NOT NULL,
  `attempts` tinyint(3) UNSIGNED NOT NULL,
  `reserved_at` int(10) UNSIGNED DEFAULT NULL,
  `available_at` int(10) UNSIGNED NOT NULL,
  `created_at` int(10) UNSIGNED NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `job_batches`
--

CREATE TABLE `job_batches` (
  `id` varchar(255) NOT NULL,
  `name` varchar(255) NOT NULL,
  `total_jobs` int(11) NOT NULL,
  `pending_jobs` int(11) NOT NULL,
  `failed_jobs` int(11) NOT NULL,
  `failed_job_ids` longtext NOT NULL,
  `options` mediumtext DEFAULT NULL,
  `cancelled_at` int(11) DEFAULT NULL,
  `created_at` int(11) NOT NULL,
  `finished_at` int(11) DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `letter_requests`
--

CREATE TABLE `letter_requests` (
  `id` bigint(20) UNSIGNED NOT NULL,
  `request_number` varchar(255) NOT NULL COMMENT 'Mis. SRT-2026-001',
  `user_id` bigint(20) UNSIGNED DEFAULT NULL,
  `letter_type_id` bigint(20) UNSIGNED NOT NULL,
  `nik` varchar(16) NOT NULL,
  `applicant_name` varchar(255) NOT NULL,
  `phone_number` varchar(255) NOT NULL,
  `address` text DEFAULT NULL,
  `purpose` text DEFAULT NULL COMMENT 'Keperluan surat',
  `status` enum('submitted','verified','processing','needs_revision','approved','rejected','completed') NOT NULL DEFAULT 'submitted',
  `rejection_reason` text DEFAULT NULL,
  `ai_check_result` text DEFAULT NULL COMMENT 'Hasil pengecekan kelengkapan dokumen oleh AI',
  `processed_by` bigint(20) UNSIGNED DEFAULT NULL,
  `processed_at` timestamp NULL DEFAULT NULL,
  `completed_at` timestamp NULL DEFAULT NULL,
  `submitted_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `letter_requests`
--

INSERT INTO `letter_requests` (`id`, `request_number`, `user_id`, `letter_type_id`, `nik`, `applicant_name`, `phone_number`, `address`, `purpose`, `status`, `rejection_reason`, `ai_check_result`, `processed_by`, `processed_at`, `completed_at`, `submitted_at`, `created_at`, `updated_at`) VALUES
(1, 'SRT-2026-0001', NULL, 1, '9930000000000013', 'Bambang Lestari', '081234560001', 'Dusun C, RT 04 RW 03', 'Keperluan administrasi (data demo)', 'completed', NULL, 'Pemeriksaan otomatis (berbasis aturan): seluruh persyaratan tampak terlampir. Petugas tetap memverifikasi keaslian berkas.', 4, '2026-09-18 04:10:00', '2026-09-19 01:10:00', '2026-09-18 01:10:00', '2026-11-24 22:54:34', '2026-11-24 22:54:34'),
(2, 'SRT-2026-0002', NULL, 3, '9930000000000026', 'Wati Nugroho', '081234560002', 'Dusun C, RT 04 RW 03', 'Keperluan administrasi (data demo)', 'completed', NULL, 'Pemeriksaan otomatis (berbasis aturan): seluruh persyaratan tampak terlampir. Petugas tetap memverifikasi keaslian berkas.', 4, '2026-09-25 05:11:00', '2026-09-27 02:11:00', '2026-09-25 02:11:00', '2026-11-24 22:54:34', '2026-11-24 22:54:34'),
(3, 'SRT-2026-0003', NULL, 2, '9930000000000039', 'Putri Lestari', '081234560003', 'Dusun C, RT 04 RW 03', 'Keperluan administrasi (data demo)', 'completed', NULL, 'Pemeriksaan otomatis (berbasis aturan): seluruh persyaratan tampak terlampir. Petugas tetap memverifikasi keaslian berkas.', 4, '2026-09-28 06:12:00', '2026-09-30 03:12:00', '2026-09-28 03:12:00', '2026-11-24 22:54:34', '2026-11-24 22:54:34'),
(4, 'SRT-2026-0004', NULL, 4, '9930000000000052', 'Rini Utami', '081234560004', 'Dusun A, RT 04 RW 01', 'Keperluan administrasi (data demo)', 'completed', NULL, 'Pemeriksaan otomatis (berbasis aturan): seluruh persyaratan tampak terlampir. Petugas tetap memverifikasi keaslian berkas.', 4, '2026-10-04 07:13:00', '2026-10-05 04:13:00', '2026-10-04 04:13:00', '2026-11-24 22:54:34', '2026-11-24 22:54:34'),
(5, 'SRT-2026-0005', NULL, 1, '9930000000000065', 'Dedi Pratama', '081234560005', 'Dusun B, RT 03 RW 02', 'Keperluan administrasi (data demo)', 'completed', NULL, 'Pemeriksaan otomatis (berbasis aturan): seluruh persyaratan tampak terlampir. Petugas tetap memverifikasi keaslian berkas.', 4, '2026-10-09 08:14:00', '2026-10-10 05:14:00', '2026-10-09 05:14:00', '2026-11-24 22:54:34', '2026-11-24 22:54:34'),
(6, 'SRT-2026-0006', NULL, 5, '9930000000000078', 'Sri Aminah', '081234560006', 'Dusun B, RT 03 RW 02', 'Keperluan administrasi (data demo)', 'completed', NULL, 'Pemeriksaan otomatis (berbasis aturan): seluruh persyaratan tampak terlampir. Petugas tetap memverifikasi keaslian berkas.', 4, '2026-10-15 09:15:00', '2026-10-16 06:15:00', '2026-10-15 06:15:00', '2026-11-24 22:54:34', '2026-11-24 22:54:34'),
(7, 'SRT-2026-0007', NULL, 6, '9930000000000091', 'Devi Firmansyah', '081234560007', 'Dusun B, RT 03 RW 02', 'Keperluan administrasi (data demo)', 'completed', NULL, 'Pemeriksaan otomatis (berbasis aturan): seluruh persyaratan tampak terlampir. Petugas tetap memverifikasi keaslian berkas.', 4, '2026-10-20 04:16:00', '2026-10-22 01:16:00', '2026-10-20 01:16:00', '2026-11-24 22:54:34', '2026-11-24 22:54:34'),
(8, 'SRT-2026-0008', NULL, 1, '9930000000000104', 'Wahyu Pratama', '081234560008', 'Dusun C, RT 02 RW 03', 'Keperluan administrasi (data demo)', 'completed', NULL, 'Pemeriksaan otomatis (berbasis aturan): seluruh persyaratan tampak terlampir. Petugas tetap memverifikasi keaslian berkas.', 4, '2026-10-26 05:17:00', '2026-10-27 02:17:00', '2026-10-26 02:17:00', '2026-11-24 22:54:34', '2026-11-24 22:54:34'),
(9, 'SRT-2026-0009', NULL, 3, '9930000000000117', 'Fitri Saputra', '081234560009', 'Dusun C, RT 02 RW 03', 'Keperluan administrasi (data demo)', 'completed', NULL, 'Pemeriksaan otomatis (berbasis aturan): seluruh persyaratan tampak terlampir. Petugas tetap memverifikasi keaslian berkas.', 4, '2026-11-01 06:18:00', '2026-11-04 03:18:00', '2026-11-01 03:18:00', '2026-11-24 22:54:34', '2026-11-24 22:54:34'),
(10, 'SRT-2026-0010', NULL, 2, '9930000000000130', 'Maya Utami', '081234560010', 'Dusun C, RT 02 RW 03', 'Keperluan administrasi (data demo)', 'rejected', 'Data pemohon tidak sesuai dengan dokumen pendukung (contoh).', 'Pemeriksaan otomatis (berbasis aturan): seluruh persyaratan tampak terlampir. Petugas tetap memverifikasi keaslian berkas.', 4, '2026-11-03 07:19:00', NULL, '2026-11-03 04:19:00', '2026-11-24 22:54:34', '2026-11-24 22:54:34'),
(11, 'SRT-2026-0011', NULL, 1, '9930000000000143', 'Imam Permana', '081234560011', 'Dusun C, RT 02 RW 03', 'Keperluan administrasi (data demo)', 'approved', NULL, 'Pemeriksaan otomatis (berbasis aturan): seluruh persyaratan tampak terlampir. Petugas tetap memverifikasi keaslian berkas.', 4, '2026-11-16 08:20:00', NULL, '2026-11-16 05:20:00', '2026-11-24 22:54:35', '2026-11-24 22:54:35'),
(12, 'SRT-2026-0012', NULL, 5, '9930000000000156', 'Wati Wibowo', '081234560012', 'Dusun C, RT 02 RW 03', 'Keperluan administrasi (data demo)', 'needs_revision', NULL, 'Pemeriksaan otomatis (berbasis aturan): seluruh persyaratan tampak terlampir. Petugas tetap memverifikasi keaslian berkas.', 4, '2026-11-17 09:21:00', NULL, '2026-11-17 06:21:00', '2026-11-24 22:54:35', '2026-11-24 22:54:35'),
(13, 'SRT-2026-0013', NULL, 3, '9930000000000169', 'Slamet Pratama', '081234560013', 'Dusun A, RT 02 RW 01', 'Keperluan administrasi (data demo)', 'processing', NULL, 'Pemeriksaan otomatis (berbasis aturan): seluruh persyaratan tampak terlampir. Petugas tetap memverifikasi keaslian berkas.', 4, '2026-11-18 04:22:00', NULL, '2026-11-18 01:22:00', '2026-11-24 22:54:35', '2026-11-24 22:54:35'),
(14, 'SRT-2026-0014', NULL, 1, '9930000000000182', 'Hendra Firmansyah', '081234560014', 'Dusun B, RT 04 RW 02', 'Keperluan administrasi (data demo)', 'processing', NULL, 'Pemeriksaan otomatis (berbasis aturan): seluruh persyaratan tampak terlampir. Petugas tetap memverifikasi keaslian berkas.', 4, '2026-11-19 05:23:00', NULL, '2026-11-19 02:23:00', '2026-11-24 22:54:35', '2026-11-24 22:54:35'),
(15, 'SRT-2026-0015', NULL, 4, '9930000000000195', 'Wati Rahayu', '081234560015', 'Dusun B, RT 04 RW 02', 'Keperluan administrasi (data demo)', 'verified', NULL, 'Pemeriksaan otomatis (berbasis aturan): seluruh persyaratan tampak terlampir. Petugas tetap memverifikasi keaslian berkas.', 4, '2026-11-20 06:24:00', NULL, '2026-11-20 03:24:00', '2026-11-24 22:54:35', '2026-11-24 22:54:35'),
(16, 'SRT-2026-0016', NULL, 7, '9930000000000208', 'Rini Wijaya', '081234560016', 'Dusun B, RT 04 RW 02', 'Keperluan administrasi (data demo)', 'needs_revision', NULL, 'Pemeriksaan otomatis (berbasis aturan): seluruh persyaratan tampak terlampir. Petugas tetap memverifikasi keaslian berkas.', 4, '2026-11-21 07:25:00', NULL, '2026-11-21 04:25:00', '2026-11-24 22:54:35', '2026-11-24 22:54:35'),
(17, 'SRT-2026-0017', NULL, 2, '9930000000000221', 'Putri Lestari', '081234560017', 'Dusun B, RT 04 RW 02', 'Keperluan administrasi (data demo)', 'submitted', NULL, 'Pemeriksaan otomatis (berbasis aturan): seluruh persyaratan tampak terlampir. Petugas tetap memverifikasi keaslian berkas.', NULL, NULL, NULL, '2026-11-22 05:26:00', '2026-11-24 22:54:35', '2026-11-24 22:54:35'),
(18, 'SRT-2026-0018', NULL, 1, '9930000000000234', 'Arif Handayani', '081234560018', 'Dusun B, RT 04 RW 02', 'Keperluan administrasi (data demo)', 'submitted', NULL, 'Pemeriksaan otomatis (berbasis aturan): seluruh persyaratan tampak terlampir. Petugas tetap memverifikasi keaslian berkas.', NULL, NULL, NULL, '2026-11-23 06:27:00', '2026-11-24 22:54:35', '2026-11-24 22:54:35'),
(19, 'SRT-2026-0019', NULL, 3, '9930000000000247', 'Eko Permana', '081234560019', 'Dusun B, RT 04 RW 02', 'Keperluan administrasi (data demo)', 'verified', NULL, 'Pemeriksaan otomatis (berbasis aturan): seluruh persyaratan tampak terlampir. Petugas tetap memverifikasi keaslian berkas.', 4, '2026-11-23 04:28:00', NULL, '2026-11-23 01:28:00', '2026-11-24 22:54:35', '2026-11-24 22:54:35'),
(20, 'SRT-2026-0020', NULL, 5, '9930000000000260', 'Fajar Kurniawan', '081234560020', 'Dusun A, RT 02 RW 01', 'Keperluan administrasi (data demo)', 'submitted', NULL, 'Pemeriksaan otomatis (berbasis aturan): seluruh persyaratan tampak terlampir. Petugas tetap memverifikasi keaslian berkas.', NULL, NULL, NULL, '2026-11-24 02:29:00', '2026-11-24 22:54:35', '2026-11-24 22:54:35'),
(21, 'SRT-2026-0021', NULL, 6, '9930000000000273', 'Ayu Susanto', '081234560021', 'Dusun A, RT 02 RW 01', 'Keperluan administrasi (data demo)', 'submitted', NULL, 'Pemeriksaan otomatis (berbasis aturan): seluruh persyaratan tampak terlampir. Petugas tetap memverifikasi keaslian berkas.', NULL, NULL, NULL, '2026-11-24 03:30:00', '2026-11-24 22:54:35', '2026-11-24 22:54:35'),
(22, 'SRT-2026-0022', NULL, 1, '9930000000000286', 'Dimas Wibowo', '081234560022', 'Dusun A, RT 02 RW 01', 'Keperluan administrasi (data demo)', 'processing', NULL, 'Pemeriksaan otomatis (berbasis aturan): seluruh persyaratan tampak terlampir. Petugas tetap memverifikasi keaslian berkas.', 4, '2026-11-24 23:21:18', NULL, '2026-11-25 04:31:00', '2026-11-24 22:54:35', '2026-11-24 23:21:18');

-- --------------------------------------------------------

--
-- Table structure for table `letter_request_attachments`
--

CREATE TABLE `letter_request_attachments` (
  `id` bigint(20) UNSIGNED NOT NULL,
  `letter_request_id` bigint(20) UNSIGNED NOT NULL,
  `document_name` varchar(255) NOT NULL COMMENT 'Mis. KTP, KK, Foto Usaha',
  `file_path` varchar(255) NOT NULL,
  `file_type` varchar(20) DEFAULT NULL,
  `uploaded_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `letter_request_attachments`
--

INSERT INTO `letter_request_attachments` (`id`, `letter_request_id`, `document_name`, `file_path`, `file_type`, `uploaded_at`, `created_at`, `updated_at`) VALUES
(1, 1, 'KTP', 'letter_attachments/seed/SRT-2026-0001-ktp.txt', 'txt', '2026-09-18 01:10:00', '2026-11-24 22:54:34', '2026-11-24 22:54:34'),
(2, 1, 'KK', 'letter_attachments/seed/SRT-2026-0001-kk.txt', 'txt', '2026-09-18 01:10:00', '2026-11-24 22:54:34', '2026-11-24 22:54:34'),
(3, 2, 'KTP', 'letter_attachments/seed/SRT-2026-0002-ktp.txt', 'txt', '2026-09-25 02:11:00', '2026-11-24 22:54:34', '2026-11-24 22:54:34'),
(4, 2, 'KK', 'letter_attachments/seed/SRT-2026-0002-kk.txt', 'txt', '2026-09-25 02:11:00', '2026-11-24 22:54:34', '2026-11-24 22:54:34'),
(5, 3, 'KTP', 'letter_attachments/seed/SRT-2026-0003-ktp.txt', 'txt', '2026-09-28 03:12:00', '2026-11-24 22:54:34', '2026-11-24 22:54:34'),
(6, 3, 'KK', 'letter_attachments/seed/SRT-2026-0003-kk.txt', 'txt', '2026-09-28 03:12:00', '2026-11-24 22:54:34', '2026-11-24 22:54:34'),
(7, 4, 'KTP', 'letter_attachments/seed/SRT-2026-0004-ktp.txt', 'txt', '2026-10-04 04:13:00', '2026-11-24 22:54:34', '2026-11-24 22:54:34'),
(8, 4, 'KK', 'letter_attachments/seed/SRT-2026-0004-kk.txt', 'txt', '2026-10-04 04:13:00', '2026-11-24 22:54:34', '2026-11-24 22:54:34'),
(9, 5, 'KTP', 'letter_attachments/seed/SRT-2026-0005-ktp.txt', 'txt', '2026-10-09 05:14:00', '2026-11-24 22:54:34', '2026-11-24 22:54:34'),
(10, 5, 'KK', 'letter_attachments/seed/SRT-2026-0005-kk.txt', 'txt', '2026-10-09 05:14:00', '2026-11-24 22:54:34', '2026-11-24 22:54:34'),
(11, 6, 'KTP', 'letter_attachments/seed/SRT-2026-0006-ktp.txt', 'txt', '2026-10-15 06:15:00', '2026-11-24 22:54:34', '2026-11-24 22:54:34'),
(12, 6, 'KK', 'letter_attachments/seed/SRT-2026-0006-kk.txt', 'txt', '2026-10-15 06:15:00', '2026-11-24 22:54:34', '2026-11-24 22:54:34'),
(13, 7, 'KTP', 'letter_attachments/seed/SRT-2026-0007-ktp.txt', 'txt', '2026-10-20 01:16:00', '2026-11-24 22:54:34', '2026-11-24 22:54:34'),
(14, 7, 'KK', 'letter_attachments/seed/SRT-2026-0007-kk.txt', 'txt', '2026-10-20 01:16:00', '2026-11-24 22:54:34', '2026-11-24 22:54:34'),
(15, 8, 'KTP', 'letter_attachments/seed/SRT-2026-0008-ktp.txt', 'txt', '2026-10-26 02:17:00', '2026-11-24 22:54:34', '2026-11-24 22:54:34'),
(16, 8, 'KK', 'letter_attachments/seed/SRT-2026-0008-kk.txt', 'txt', '2026-10-26 02:17:00', '2026-11-24 22:54:34', '2026-11-24 22:54:34');

-- --------------------------------------------------------

--
-- Table structure for table `letter_request_logs`
--

CREATE TABLE `letter_request_logs` (
  `id` bigint(20) UNSIGNED NOT NULL,
  `letter_request_id` bigint(20) UNSIGNED NOT NULL,
  `status` varchar(255) NOT NULL,
  `note` text DEFAULT NULL,
  `changed_by` bigint(20) UNSIGNED DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `letter_request_logs`
--

INSERT INTO `letter_request_logs` (`id`, `letter_request_id`, `status`, `note`, `changed_by`, `created_at`) VALUES
(1, 1, 'submitted', 'Permohonan diterima sistem.', NULL, '2026-09-18 01:10:00'),
(2, 1, 'verified', 'Status diperbarui oleh petugas.', 4, '2026-09-18 06:10:00'),
(3, 1, 'processing', 'Status diperbarui oleh petugas.', 4, '2026-09-18 11:10:00'),
(4, 1, 'approved', 'Status diperbarui oleh petugas.', 4, '2026-09-18 16:10:00'),
(5, 1, 'completed', 'Status diperbarui oleh petugas.', 4, '2026-09-18 21:10:00'),
(6, 2, 'submitted', 'Permohonan diterima sistem.', NULL, '2026-09-25 02:11:00'),
(7, 2, 'verified', 'Status diperbarui oleh petugas.', 4, '2026-09-25 07:11:00'),
(8, 2, 'processing', 'Status diperbarui oleh petugas.', 4, '2026-09-25 12:11:00'),
(9, 2, 'approved', 'Status diperbarui oleh petugas.', 4, '2026-09-25 17:11:00'),
(10, 2, 'completed', 'Status diperbarui oleh petugas.', 4, '2026-09-25 22:11:00'),
(11, 3, 'submitted', 'Permohonan diterima sistem.', NULL, '2026-09-28 03:12:00'),
(12, 3, 'verified', 'Status diperbarui oleh petugas.', 4, '2026-09-28 08:12:00'),
(13, 3, 'processing', 'Status diperbarui oleh petugas.', 4, '2026-09-28 13:12:00'),
(14, 3, 'approved', 'Status diperbarui oleh petugas.', 4, '2026-09-28 18:12:00'),
(15, 3, 'completed', 'Status diperbarui oleh petugas.', 4, '2026-09-28 23:12:00'),
(16, 4, 'submitted', 'Permohonan diterima sistem.', NULL, '2026-10-04 04:13:00'),
(17, 4, 'verified', 'Status diperbarui oleh petugas.', 4, '2026-10-04 09:13:00'),
(18, 4, 'processing', 'Status diperbarui oleh petugas.', 4, '2026-10-04 14:13:00'),
(19, 4, 'approved', 'Status diperbarui oleh petugas.', 4, '2026-10-04 19:13:00'),
(20, 4, 'completed', 'Status diperbarui oleh petugas.', 4, '2026-10-05 00:13:00'),
(21, 5, 'submitted', 'Permohonan diterima sistem.', NULL, '2026-10-09 05:14:00'),
(22, 5, 'verified', 'Status diperbarui oleh petugas.', 4, '2026-10-09 10:14:00'),
(23, 5, 'processing', 'Status diperbarui oleh petugas.', 4, '2026-10-09 15:14:00'),
(24, 5, 'approved', 'Status diperbarui oleh petugas.', 4, '2026-10-09 20:14:00'),
(25, 5, 'completed', 'Status diperbarui oleh petugas.', 4, '2026-10-10 01:14:00'),
(26, 6, 'submitted', 'Permohonan diterima sistem.', NULL, '2026-10-15 06:15:00'),
(27, 6, 'verified', 'Status diperbarui oleh petugas.', 4, '2026-10-15 11:15:00'),
(28, 6, 'processing', 'Status diperbarui oleh petugas.', 4, '2026-10-15 16:15:00'),
(29, 6, 'approved', 'Status diperbarui oleh petugas.', 4, '2026-10-15 21:15:00'),
(30, 6, 'completed', 'Status diperbarui oleh petugas.', 4, '2026-10-16 02:15:00'),
(31, 7, 'submitted', 'Permohonan diterima sistem.', NULL, '2026-10-20 01:16:00'),
(32, 7, 'verified', 'Status diperbarui oleh petugas.', 4, '2026-10-20 06:16:00'),
(33, 7, 'processing', 'Status diperbarui oleh petugas.', 4, '2026-10-20 11:16:00'),
(34, 7, 'approved', 'Status diperbarui oleh petugas.', 4, '2026-10-20 16:16:00'),
(35, 7, 'completed', 'Status diperbarui oleh petugas.', 4, '2026-10-20 21:16:00'),
(36, 8, 'submitted', 'Permohonan diterima sistem.', NULL, '2026-10-26 02:17:00'),
(37, 8, 'verified', 'Status diperbarui oleh petugas.', 4, '2026-10-26 07:17:00'),
(38, 8, 'processing', 'Status diperbarui oleh petugas.', 4, '2026-10-26 12:17:00'),
(39, 8, 'approved', 'Status diperbarui oleh petugas.', 4, '2026-10-26 17:17:00'),
(40, 8, 'completed', 'Status diperbarui oleh petugas.', 4, '2026-10-26 22:17:00'),
(41, 9, 'submitted', 'Permohonan diterima sistem.', NULL, '2026-11-01 03:18:00'),
(42, 9, 'verified', 'Status diperbarui oleh petugas.', 4, '2026-11-01 08:18:00'),
(43, 9, 'processing', 'Status diperbarui oleh petugas.', 4, '2026-11-01 13:18:00'),
(44, 9, 'approved', 'Status diperbarui oleh petugas.', 4, '2026-11-01 18:18:00'),
(45, 9, 'completed', 'Status diperbarui oleh petugas.', 4, '2026-11-01 23:18:00'),
(46, 10, 'submitted', 'Permohonan diterima sistem.', NULL, '2026-11-03 04:19:00'),
(47, 10, 'verified', 'Status diperbarui oleh petugas.', 4, '2026-11-03 09:19:00'),
(48, 10, 'rejected', 'Status diperbarui oleh petugas.', 4, '2026-11-03 14:19:00'),
(49, 11, 'submitted', 'Permohonan diterima sistem.', NULL, '2026-11-16 05:20:00'),
(50, 11, 'verified', 'Status diperbarui oleh petugas.', 4, '2026-11-16 10:20:00'),
(51, 11, 'processing', 'Status diperbarui oleh petugas.', 4, '2026-11-16 15:20:00'),
(52, 11, 'approved', 'Status diperbarui oleh petugas.', 4, '2026-11-16 20:20:00'),
(53, 12, 'submitted', 'Permohonan diterima sistem.', NULL, '2026-11-17 06:21:00'),
(54, 12, 'verified', 'Status diperbarui oleh petugas.', 4, '2026-11-17 11:21:00'),
(55, 12, 'needs_revision', 'Foto KK kurang jelas, mohon diperjelas.', 4, '2026-11-17 16:21:00'),
(56, 13, 'submitted', 'Permohonan diterima sistem.', NULL, '2026-11-18 01:22:00'),
(57, 13, 'verified', 'Status diperbarui oleh petugas.', 4, '2026-11-18 06:22:00'),
(58, 13, 'processing', 'Status diperbarui oleh petugas.', 4, '2026-11-18 11:22:00'),
(59, 14, 'submitted', 'Permohonan diterima sistem.', NULL, '2026-11-19 02:23:00'),
(60, 14, 'verified', 'Status diperbarui oleh petugas.', 4, '2026-11-19 07:23:00'),
(61, 14, 'processing', 'Status diperbarui oleh petugas.', 4, '2026-11-19 12:23:00'),
(62, 15, 'submitted', 'Permohonan diterima sistem.', NULL, '2026-11-20 03:24:00'),
(63, 15, 'verified', 'Status diperbarui oleh petugas.', 4, '2026-11-20 08:24:00'),
(64, 16, 'submitted', 'Permohonan diterima sistem.', NULL, '2026-11-21 04:25:00'),
(65, 16, 'verified', 'Status diperbarui oleh petugas.', 4, '2026-11-21 09:25:00'),
(66, 16, 'needs_revision', 'Foto KK kurang jelas, mohon diperjelas.', 4, '2026-11-21 14:25:00'),
(67, 17, 'submitted', 'Permohonan diterima sistem.', NULL, '2026-11-22 05:26:00'),
(68, 18, 'submitted', 'Permohonan diterima sistem.', NULL, '2026-11-23 06:27:00'),
(69, 19, 'submitted', 'Permohonan diterima sistem.', NULL, '2026-11-23 01:28:00'),
(70, 19, 'verified', 'Status diperbarui oleh petugas.', 4, '2026-11-23 06:28:00'),
(71, 20, 'submitted', 'Permohonan diterima sistem.', NULL, '2026-11-24 02:29:00'),
(72, 21, 'submitted', 'Permohonan diterima sistem.', NULL, '2026-11-24 03:30:00'),
(73, 22, 'submitted', 'Permohonan diterima sistem.', NULL, '2026-11-25 04:31:00'),
(74, 22, 'verified', 'Status diperbarui oleh petugas.', 4, '2026-11-25 09:31:00'),
(75, 22, 'processing', 'Status diperbarui oleh petugas.', 4, '2026-11-25 14:31:00'),
(76, 22, 'approved', 'Status diperbarui oleh petugas.', 4, '2026-11-24 23:20:36'),
(77, 22, 'processing', 'Status diperbarui oleh petugas.', 4, '2026-11-24 23:21:18');

-- --------------------------------------------------------

--
-- Table structure for table `letter_types`
--

CREATE TABLE `letter_types` (
  `id` bigint(20) UNSIGNED NOT NULL,
  `name` varchar(255) NOT NULL,
  `code` varchar(255) NOT NULL,
  `description` text DEFAULT NULL,
  `requirements` longtext CHARACTER SET utf8mb4 COLLATE utf8mb4_bin DEFAULT NULL COMMENT 'Daftar syarat dokumen, mis. ["KTP","KK"]' CHECK (json_valid(`requirements`)),
  `processing_days` int(10) UNSIGNED NOT NULL DEFAULT 3,
  `is_active` tinyint(1) NOT NULL DEFAULT 1,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `letter_types`
--

INSERT INTO `letter_types` (`id`, `name`, `code`, `description`, `requirements`, `processing_days`, `is_active`, `created_at`, `updated_at`) VALUES
(1, 'Surat Keterangan Domisili', 'SKD', NULL, '[\"KTP\",\"KK\"]', 1, 1, '2026-11-24 22:54:15', '2026-11-24 22:54:15'),
(2, 'Surat Keterangan Tidak Mampu (SKTM)', 'SKTM', NULL, '[\"KTP\",\"KK\",\"Surat Pengantar RT\\/RW\"]', 2, 1, '2026-11-24 22:54:15', '2026-11-24 22:54:15'),
(3, 'Surat Keterangan Usaha (SKU)', 'SKU', NULL, '[\"KTP\",\"KK\",\"Foto Lokasi Usaha\"]', 3, 1, '2026-11-24 22:54:16', '2026-11-24 22:54:16'),
(4, 'Surat Pengantar Nikah', 'N1', NULL, '[\"KTP\",\"KK\",\"Akta Kelahiran\"]', 2, 1, '2026-11-24 22:54:16', '2026-11-24 22:54:16'),
(5, 'Surat Pengantar SKCK', 'SKCK', NULL, '[\"KTP\",\"KK\"]', 1, 1, '2026-11-24 22:54:16', '2026-11-24 22:54:16'),
(6, 'Surat Keterangan Kelahiran', 'SKL', NULL, '[\"Surat Keterangan Bidan\\/RS\",\"KK\"]', 2, 1, '2026-11-24 22:54:16', '2026-11-24 22:54:16'),
(7, 'Surat Keterangan Kematian', 'SKM', NULL, '[\"KTP Almarhum\\/ah\",\"KK\"]', 1, 1, '2026-11-24 22:54:16', '2026-11-24 22:54:16');

-- --------------------------------------------------------

--
-- Table structure for table `media_files`
--

CREATE TABLE `media_files` (
  `id` bigint(20) UNSIGNED NOT NULL,
  `disk` varchar(20) NOT NULL DEFAULT 'public',
  `path` varchar(255) NOT NULL,
  `original_name` varchar(255) NOT NULL,
  `mime_type` varchar(100) NOT NULL,
  `size` bigint(20) UNSIGNED NOT NULL DEFAULT 0,
  `width` int(10) UNSIGNED DEFAULT NULL,
  `height` int(10) UNSIGNED DEFAULT NULL,
  `alt_text` varchar(255) DEFAULT NULL,
  `category` varchar(40) DEFAULT NULL,
  `uploaded_by` bigint(20) UNSIGNED DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `media_files`
--

INSERT INTO `media_files` (`id`, `disk`, `path`, `original_name`, `mime_type`, `size`, `width`, `height`, `alt_text`, `category`, `uploaded_by`, `created_at`, `updated_at`) VALUES
(1, 'public', 'seed/news/gotong-royong-warga-desa-penambangan.svg', 'gotong-royong-warga-desa-penambangan.svg', 'image/svg+xml', 1812, 1200, 750, 'Gotong Royong Warga Desa Penambangan', 'berita', 8, '2026-11-24 22:54:21', '2026-11-24 22:54:21'),
(2, 'public', 'seed/news/musyawarah-desa-tahun-2026.svg', 'musyawarah-desa-tahun-2026.svg', 'image/svg+xml', 1802, 1200, 750, 'Musyawarah Desa Tahun 2026', 'berita', 8, '2026-11-24 22:54:21', '2026-11-24 22:54:21'),
(3, 'public', 'seed/news/pelayanan-administrasi-desa-kini-bisa-online.svg', 'pelayanan-administrasi-desa-kini-bisa-online.svg', 'image/svg+xml', 1820, 1200, 750, 'Pelayanan Administrasi Desa Kini Bisa Online', 'berita', 8, '2026-11-24 22:54:21', '2026-11-24 22:54:21'),
(4, 'public', 'seed/news/penyaluran-bantuan-sosial-tahap-ketiga.svg', 'penyaluran-bantuan-sosial-tahap-ketiga.svg', 'image/svg+xml', 1814, 1200, 750, 'Penyaluran Bantuan Sosial Tahap Ketiga', 'berita', 8, '2026-11-24 22:54:21', '2026-11-24 22:54:21'),
(5, 'public', 'seed/news/pemeliharaan-jalan-desa-dimulai.svg', 'pemeliharaan-jalan-desa-dimulai.svg', 'image/svg+xml', 1807, 1200, 750, 'Pemeliharaan Jalan Desa Dimulai', 'berita', 8, '2026-11-24 22:54:21', '2026-11-24 22:54:21'),
(6, 'public', 'seed/news/posyandu-desa-penambangan-rutin-digelar.svg', 'posyandu-desa-penambangan-rutin-digelar.svg', 'image/svg+xml', 1933, 1200, 750, 'Posyandu Desa Penambangan Rutin Digelar', 'berita', 8, '2026-11-24 22:54:21', '2026-11-24 22:54:21'),
(7, 'public', 'seed/news/pelatihan-umkm-digital-untuk-pelaku-usaha-desa.svg', 'pelatihan-umkm-digital-untuk-pelaku-usaha-desa.svg', 'image/svg+xml', 1822, 1200, 750, 'Pelatihan UMKM Digital untuk Pelaku Usaha Desa', 'berita', 8, '2026-11-24 22:54:21', '2026-11-24 22:54:21'),
(8, 'public', 'seed/news/kegiatan-karang-taruna-lomba-dan-bakti-sosial.svg', 'kegiatan-karang-taruna-lomba-dan-bakti-sosial.svg', 'image/svg+xml', 1822, 1200, 750, 'Kegiatan Karang Taruna: Lomba dan Bakti Sosial', 'berita', 8, '2026-11-24 22:54:21', '2026-11-24 22:54:21'),
(9, 'public', 'seed/news/rapat-koordinasi-pemerintah-desa-bulanan.svg', 'rapat-koordinasi-pemerintah-desa-bulanan.svg', 'image/svg+xml', 1816, 1200, 750, 'Rapat Koordinasi Pemerintah Desa Bulanan', 'berita', 8, '2026-11-24 22:54:21', '2026-11-24 22:54:21'),
(10, 'public', 'seed/news/peringatan-hari-kemerdekaan-di-desa-penambangan.svg', 'peringatan-hari-kemerdekaan-di-desa-penambangan.svg', 'image/svg+xml', 1941, 1200, 750, 'Peringatan Hari Kemerdekaan di Desa Penambangan', 'berita', 8, '2026-11-24 22:54:21', '2026-11-24 22:54:21'),
(11, 'public', 'seed/news/sosialisasi-portal-desa-dan-layanan-online.svg', 'sosialisasi-portal-desa-dan-layanan-online.svg', 'image/svg+xml', 1818, 1200, 750, 'Sosialisasi Portal Desa dan Layanan Online', 'berita', 8, '2026-11-24 22:54:21', '2026-11-24 22:54:21'),
(12, 'public', 'seed/news/pembangunan-drainase-rt-03-rw-02-berjalan.svg', 'pembangunan-drainase-rt-03-rw-02-berjalan.svg', 'image/svg+xml', 1817, 1200, 750, 'Pembangunan Drainase RT 03 RW 02 Berjalan', 'berita', 8, '2026-11-24 22:54:21', '2026-11-24 22:54:21'),
(13, 'public', 'seed/news/penerangan-jalan-umum-selesai-dipasang.svg', 'penerangan-jalan-umum-selesai-dipasang.svg', 'image/svg+xml', 1814, 1200, 750, 'Penerangan Jalan Umum Selesai Dipasang', 'berita', 8, '2026-11-24 22:54:21', '2026-11-24 22:54:21'),
(14, 'public', 'seed/news/senam-sehat-dan-cek-kesehatan-lansia.svg', 'senam-sehat-dan-cek-kesehatan-lansia.svg', 'image/svg+xml', 1812, 1200, 750, 'Senam Sehat dan Cek Kesehatan Lansia', 'berita', 8, '2026-11-24 22:54:21', '2026-11-24 22:54:21'),
(15, 'public', 'seed/news/pengumuman-jadwal-pelayanan-akhir-tahun.svg', 'pengumuman-jadwal-pelayanan-akhir-tahun.svg', 'image/svg+xml', 1815, 1200, 750, 'Pengumuman Jadwal Pelayanan Akhir Tahun', 'berita', 8, '2026-11-24 22:54:21', '2026-11-24 22:54:21'),
(16, 'public', 'seed/news/rencana-lomba-kebersihan-antar-rt.svg', 'rencana-lomba-kebersihan-antar-rt.svg', 'image/svg+xml', 1809, 1200, 750, 'Rencana Lomba Kebersihan Antar RT', 'berita', 8, '2026-11-24 22:54:21', '2026-11-24 22:54:21'),
(17, 'public', 'seed/news/draft-laporan-realisasi-anggaran-semester-i.svg', 'draft-laporan-realisasi-anggaran-semester-i.svg', 'image/svg+xml', 1819, 1200, 750, 'Draft Laporan Realisasi Anggaran Semester I', 'berita', 8, '2026-11-24 22:54:21', '2026-11-24 22:54:21'),
(18, 'public', 'seed/news/bazar-umkm-akhir-pekan-di-balai-desa.svg', 'bazar-umkm-akhir-pekan-di-balai-desa.svg', 'image/svg+xml', 1812, 1200, 750, 'Bazar UMKM Akhir Pekan di Balai Desa', 'berita', 8, '2026-11-24 22:54:21', '2026-11-24 22:54:21'),
(19, 'public', 'seed/news/pengumuman-kerja-bakti-bulan-lalu.svg', 'pengumuman-kerja-bakti-bulan-lalu.svg', 'image/svg+xml', 1809, 1200, 750, 'Pengumuman Kerja Bakti Bulan Lalu', 'berita', 8, '2026-11-24 22:54:21', '2026-11-24 22:54:21'),
(20, 'public', 'seed/gallery/kerja-bakti-rt-02-rw-01.svg', 'kerja-bakti-rt-02-rw-01.svg', 'image/svg+xml', 1681, 1200, 750, 'Kerja Bakti RT 02 RW 01', 'galeri', 8, '2026-11-24 22:54:35', '2026-11-24 22:54:35'),
(21, 'public', 'seed/gallery/rapat-koordinasi-bulanan.svg', 'rapat-koordinasi-bulanan.svg', 'image/svg+xml', 1682, 1200, 750, 'Rapat Koordinasi Bulanan', 'galeri', 8, '2026-11-24 22:54:35', '2026-11-24 22:54:35'),
(22, 'public', 'seed/gallery/musyawarah-desa.svg', 'musyawarah-desa.svg', 'image/svg+xml', 1673, 1200, 750, 'Musyawarah Desa', 'galeri', 8, '2026-11-24 22:54:35', '2026-11-24 22:54:35'),
(23, 'public', 'seed/gallery/progres-jalan-dusun-a.svg', 'progres-jalan-dusun-a.svg', 'image/svg+xml', 1679, 1200, 750, 'Progres Jalan Dusun A', 'galeri', 8, '2026-11-24 22:54:35', '2026-11-24 22:54:35'),
(24, 'public', 'seed/gallery/pemasangan-drainase-rt-03.svg', 'pemasangan-drainase-rt-03.svg', 'image/svg+xml', 1801, 1200, 750, 'Pemasangan Drainase RT 03', 'galeri', 8, '2026-11-24 22:54:35', '2026-11-24 22:54:35'),
(25, 'public', 'seed/gallery/penerangan-jalan-umum.svg', 'penerangan-jalan-umum.svg', 'image/svg+xml', 1679, 1200, 750, 'Penerangan Jalan Umum', 'galeri', 8, '2026-11-24 22:54:35', '2026-11-24 22:54:35'),
(26, 'public', 'seed/gallery/loket-pelayanan-kantor-desa.svg', 'loket-pelayanan-kantor-desa.svg', 'image/svg+xml', 1803, 1200, 750, 'Loket Pelayanan Kantor Desa', 'galeri', 8, '2026-11-24 22:54:35', '2026-11-24 22:54:35'),
(27, 'public', 'seed/gallery/sosialisasi-layanan-online.svg', 'sosialisasi-layanan-online.svg', 'image/svg+xml', 1802, 1200, 750, 'Sosialisasi Layanan Online', 'galeri', 8, '2026-11-24 22:54:35', '2026-11-24 22:54:35'),
(28, 'public', 'seed/gallery/posyandu-balita.svg', 'posyandu-balita.svg', 'image/svg+xml', 1673, 1200, 750, 'Posyandu Balita', 'galeri', 8, '2026-11-24 22:54:35', '2026-11-24 22:54:35'),
(29, 'public', 'seed/gallery/penyaluran-bantuan-sosial.svg', 'penyaluran-bantuan-sosial.svg', 'image/svg+xml', 1801, 1200, 750, 'Penyaluran Bantuan Sosial', 'galeri', 8, '2026-11-24 22:54:35', '2026-11-24 22:54:35'),
(30, 'public', 'seed/gallery/karnaval-kemerdekaan.svg', 'karnaval-kemerdekaan.svg', 'image/svg+xml', 1678, 1200, 750, 'Karnaval Kemerdekaan', 'galeri', 8, '2026-11-24 22:54:35', '2026-11-24 22:54:35'),
(31, 'public', 'seed/gallery/pentas-seni-karang-taruna.svg', 'pentas-seni-karang-taruna.svg', 'image/svg+xml', 1801, 1200, 750, 'Pentas Seni Karang Taruna', 'galeri', 8, '2026-11-24 22:54:35', '2026-11-24 22:54:35');

-- --------------------------------------------------------

--
-- Table structure for table `migrations`
--

CREATE TABLE `migrations` (
  `id` int(10) UNSIGNED NOT NULL,
  `migration` varchar(255) NOT NULL,
  `batch` int(11) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `migrations`
--

INSERT INTO `migrations` (`id`, `migration`, `batch`) VALUES
(1, '0001_01_01_000000_create_users_table', 1),
(2, '0001_01_01_000001_create_cache_table', 1),
(3, '0001_01_01_000002_create_jobs_table', 1),
(4, '2026_09_21_040344_add_pin_and_role_to_users_table', 1),
(5, '2026_09_21_050001_create_staff_roles_table', 1),
(6, '2026_09_21_050002_create_permissions_table', 1),
(7, '2026_09_21_050003_create_permission_staff_role_table', 1),
(8, '2026_09_21_050004_add_staff_role_id_to_users_table', 1),
(9, '2026_09_21_050101_create_document_categories_table', 1),
(10, '2026_09_21_050102_create_documents_table', 1),
(11, '2026_09_21_050103_create_document_summaries_table', 1),
(12, '2026_09_21_050104_create_village_histories_table', 1),
(13, '2026_09_21_050201_create_letter_types_table', 1),
(14, '2026_09_21_050202_create_letter_requests_table', 1),
(15, '2026_09_21_050203_create_letter_request_attachments_table', 1),
(16, '2026_09_21_050204_create_letter_request_logs_table', 1),
(17, '2026_09_21_050205_create_service_notifications_table', 1),
(18, '2026_09_21_050301_create_resident_archives_table', 1),
(19, '2026_09_21_050302_create_archive_access_logs_table', 1),
(20, '2026_09_21_050401_create_service_counters_table', 1),
(21, '2026_09_21_050402_create_service_queues_table', 1),
(22, '2026_09_21_050403_create_complaints_table', 1),
(23, '2026_09_21_050404_create_complaint_responses_table', 1),
(24, '2026_09_21_050405_create_dispositions_table', 1),
(25, '2026_09_21_050406_create_village_events_table', 1),
(26, '2026_09_21_050407_create_task_notifications_table', 1),
(27, '2026_09_21_050501_create_village_programs_table', 1),
(28, '2026_09_21_050502_create_budget_realizations_table', 1),
(29, '2026_09_21_050503_create_development_progresses_table', 1),
(30, '2026_09_21_050504_create_document_alerts_table', 1),
(31, '2026_09_21_050601_create_ai_conversations_table', 1),
(32, '2026_09_21_050602_create_ai_messages_table', 1),
(33, '2026_09_21_050603_create_ai_message_sources_table', 1),
(34, '2026_09_27_060001_alter_pin_column_length_on_users_table', 1),
(35, '2026_09_27_060002_create_village_profiles_table', 1),
(36, '2026_09_27_060003_create_village_officials_table', 1),
(37, '2026_09_27_060004_create_news_table', 1),
(38, '2026_09_29_100001_create_audit_logs_table', 1),
(39, '2026_09_29_100002_create_news_taxonomy_tables', 1),
(40, '2026_09_29_100003_upgrade_news_table_for_cms', 1),
(41, '2026_09_29_100004_create_media_files_table', 1),
(42, '2026_09_29_100005_create_families_and_residents_tables', 1),
(43, '2026_09_29_100006_add_rag_columns_and_chunk_tables', 1),
(44, '2026_09_29_100007_create_site_pages_table', 1),
(45, '2026_09_29_100008_create_sakip_reports_table', 1),
(46, '2026_09_29_100009_create_gallery_items_table', 1),
(47, '2026_09_29_100010_create_notifications_table', 1),
(48, '2026_09_29_100011_harden_complaints_table', 1),
(49, '2026_09_29_100012_create_apbdes_items_table', 1),
(50, '2026_10_10_100001_add_database_desa_fields', 1),
(51, '2026_10_10_100002_create_letters_tables', 1),
(52, '2026_10_14_100001_add_updated_by_to_village_events_table', 1),
(53, '2026_10_19_100001_add_file_size_kb_to_resident_archives', 1),
(54, '2026_10_26_221809_add_profile_fields_to_village_officials_table', 1),
(55, '2026_11_22_100000_add_profile_fields_to_users_and_village_officials', 1),
(56, '2026_11_22_100001_add_warga_accounts_and_anonymous_flag', 1);

-- --------------------------------------------------------

--
-- Table structure for table `news`
--

CREATE TABLE `news` (
  `id` bigint(20) UNSIGNED NOT NULL,
  `title` varchar(255) NOT NULL,
  `slug` varchar(255) NOT NULL,
  `excerpt` varchar(500) DEFAULT NULL,
  `content` longtext DEFAULT NULL,
  `category` enum('Berita Desa','Pemerintahan','Kegiatan','Pengumuman','Pelayanan','Pembangunan','Potensi Desa','Lainnya') NOT NULL DEFAULT 'Lainnya',
  `image_path` varchar(255) DEFAULT NULL,
  `published_at` timestamp NULL DEFAULT NULL,
  `views_count` int(10) UNSIGNED NOT NULL DEFAULT 0,
  `source_type` enum('internal','kecamatan','kabupaten','dummy') NOT NULL DEFAULT 'internal',
  `source_url` varchar(255) DEFAULT NULL,
  `village_relevance` tinyint(1) NOT NULL DEFAULT 1 COMMENT 'true = relevan langsung untuk Desa Penambangan, false = info umum kecamatan/kabupaten',
  `scraped_at` timestamp NULL DEFAULT NULL,
  `created_by` bigint(20) UNSIGNED DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  `status` varchar(20) NOT NULL DEFAULT 'draft',
  `category_id` bigint(20) UNSIGNED DEFAULT NULL,
  `author_name` varchar(255) DEFAULT NULL,
  `seo_title` varchar(120) DEFAULT NULL,
  `meta_description` varchar(200) DEFAULT NULL,
  `read_time` smallint(5) UNSIGNED NOT NULL DEFAULT 1,
  `image_alt` varchar(255) DEFAULT NULL,
  `image_caption` varchar(255) DEFAULT NULL,
  `thumbnail_path` varchar(255) DEFAULT NULL,
  `gallery` longtext CHARACTER SET utf8mb4 COLLATE utf8mb4_bin DEFAULT NULL CHECK (json_valid(`gallery`)),
  `ai_generated` tinyint(1) NOT NULL DEFAULT 0,
  `reviewed_by` bigint(20) UNSIGNED DEFAULT NULL,
  `published_by` bigint(20) UNSIGNED DEFAULT NULL,
  `deleted_at` timestamp NULL DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `news`
--

INSERT INTO `news` (`id`, `title`, `slug`, `excerpt`, `content`, `category`, `image_path`, `published_at`, `views_count`, `source_type`, `source_url`, `village_relevance`, `scraped_at`, `created_by`, `created_at`, `updated_at`, `status`, `category_id`, `author_name`, `seo_title`, `meta_description`, `read_time`, `image_alt`, `image_caption`, `thumbnail_path`, `gallery`, `ai_generated`, `reviewed_by`, `published_by`, `deleted_at`) VALUES
(1, 'Pasar Surungan Direvitalisasi Jadi Pasar Wisata Modern', 'pasar-surungan-direvitalisasi-jadi-pasar-wisata-modern', 'Pasar Surungan yang telah berdiri sejak 1912 kini direvitalisasi menjadi pasar wisata modern dengan sekitar 250 lapak, diresmikan bertahap sejak Desember 2024.', '<p>Pasar Surungan di Desa Penambangan, yang telah berdiri sejak tahun 1912, direvitalisasi menjadi pasar wisata modern. Peresmian dilakukan bertahap - tahap awal pada akhir Desember 2024, dan peresmian Pasar Wisata dengan sekitar 250 lapak pada akhir November 2025. Revitalisasi ini menjadikan Pasar Surungan sebagai salah satu ikon perekonomian sekaligus wisata sejarah Desa Penambangan.</p>', 'Potensi Desa', NULL, '2025-11-28 17:00:00', 0, 'kabupaten', NULL, 1, '2026-11-24 22:54:20', NULL, '2026-11-24 22:54:20', '2026-11-24 22:54:20', 'published', 8, NULL, NULL, NULL, 1, NULL, NULL, NULL, NULL, 0, NULL, NULL, NULL),
(2, 'TMMD ke-120 Digelar di Desa Penambangan', 'tmmd-ke-120-digelar-di-desa-penambangan', 'Program TNI Manunggal Membangun Desa (TMMD) ke-120 Tahun Anggaran 2024 dilaksanakan di Desa Penambangan pada 8 Mei - 6 Juni 2024.', '<p>Desa Penambangan menjadi lokasi pelaksanaan TNI Manunggal Membangun Desa (TMMD) ke-120 Tahun Anggaran 2024, berlangsung sejak 8 Mei hingga 6 Juni 2024. Program ini merupakan bentuk sinergi TNI dan masyarakat dalam mempercepat pembangunan infrastruktur desa secara gotong-royong.</p>', 'Pembangunan', NULL, '2024-06-05 17:00:00', 0, 'kabupaten', NULL, 1, '2026-11-24 22:54:20', NULL, '2026-11-24 22:54:20', '2026-11-24 22:54:20', 'published', 4, NULL, NULL, NULL, 1, NULL, NULL, NULL, NULL, 0, NULL, NULL, NULL),
(3, 'Wisata Sungai Mangetan Kanal Masuk Nominasi SIDO RESIK 2023', 'wisata-sungai-mangetan-kanal-masuk-nominasi-sido-resik-2023', 'Kawasan wisata sungai Mangetan Kanal di Desa Penambangan sempat masuk nominasi 10 besar ajang SIDO RESIK 2023.', '<p>Kawasan wisata sungai Mangetan Kanal yang dikelola warga Desa Penambangan sempat masuk nominasi 10 besar dalam ajang SIDO RESIK 2023, sebuah program penilaian kebersihan dan pengelolaan lingkungan berbasis sungai di Kabupaten Sidoarjo. Kepala Desa Penambangan saat itu turut mendorong pengembangan potensi wisata ini sebagai penggerak ekonomi warga.</p>', 'Potensi Desa', NULL, '2023-11-14 17:00:00', 0, 'kabupaten', NULL, 1, '2026-11-24 22:54:20', NULL, '2026-11-24 22:54:20', '2026-11-24 22:54:20', 'published', 8, NULL, NULL, NULL, 1, NULL, NULL, NULL, NULL, 0, NULL, NULL, NULL),
(4, 'Gotong Royong Warga Desa Penambangan', 'gotong-royong-warga-desa-penambangan', 'Warga Desa Penambangan bersama perangkat desa menggelar kerja bakti membersihkan lingkungan di RT 02 RW 01. Kegiatan berlangsung pagi hari dan diikuti warga dari berbagai usia. Beberapa poin penting…', '<p>Warga Desa Penambangan bersama perangkat desa menggelar kerja bakti membersihkan lingkungan di RT 02 RW 01. Kegiatan berlangsung pagi hari dan diikuti warga dari berbagai usia.</p><p>Beberapa poin penting dari kegiatan ini:</p><ul><li>Pembersihan saluran air dan pinggir jalan</li><li>Pemilahan sampah rumah tangga</li><li>Penataan taman lingkungan</li></ul><p>Kegiatan gotong royong diharapkan menjadi kebiasaan rutin untuk menjaga kebersihan dan kekompakan warga.</p>', 'Lainnya', 'seed/news/gotong-royong-warga-desa-penambangan.svg', '2026-11-23 02:00:00', 143, 'dummy', NULL, 1, NULL, 8, '2026-11-24 22:54:21', '2026-11-24 22:54:21', 'published', 2, NULL, 'Gotong Royong Warga Desa Penambangan | Desa Penambangan', 'Warga Desa Penambangan bersama perangkat desa menggelar kerja bakti membersihkan lingkungan di RT 02 RW 01. Kegiatan berlangsung pagi hari dan diikuti…', 1, 'Ilustrasi: Gotong Royong Warga Desa Penambangan', NULL, 'seed/news/gotong-royong-warga-desa-penambangan.svg', NULL, 0, NULL, 1, NULL),
(5, 'Musyawarah Desa Tahun 2026', 'musyawarah-desa-tahun-2026', 'Pemerintah Desa Penambangan menyelenggarakan Musyawarah Desa untuk membahas rencana kerja dan prioritas pembangunan tahun 2026 bersama BPD, tokoh masyarakat, dan perwakilan warga. Beberapa poin…', '<p>Pemerintah Desa Penambangan menyelenggarakan Musyawarah Desa untuk membahas rencana kerja dan prioritas pembangunan tahun 2026 bersama BPD, tokoh masyarakat, dan perwakilan warga.</p><p>Beberapa poin penting dari kegiatan ini:</p><ul><li>Pembahasan prioritas pembangunan infrastruktur</li><li>Penyerapan aspirasi warga per dusun</li><li>Penetapan kegiatan dalam RKPDes</li></ul><p>Hasil musyawarah dituangkan dalam berita acara dan dipublikasikan pada menu Dokumen.</p>', 'Lainnya', 'seed/news/musyawarah-desa-tahun-2026.svg', '2026-11-20 02:00:00', 361, 'dummy', NULL, 1, NULL, 8, '2026-11-24 22:54:21', '2026-11-24 22:54:21', 'published', 5, NULL, 'Musyawarah Desa Tahun 2026 | Desa Penambangan', 'Pemerintah Desa Penambangan menyelenggarakan Musyawarah Desa untuk membahas rencana kerja dan prioritas pembangunan tahun 2026 bersama BPD, tokoh…', 1, 'Ilustrasi: Musyawarah Desa Tahun 2026', NULL, 'seed/news/musyawarah-desa-tahun-2026.svg', NULL, 0, NULL, 1, NULL),
(6, 'Pelayanan Administrasi Desa Kini Bisa Online', 'pelayanan-administrasi-desa-kini-bisa-online', 'Warga kini dapat mengajukan surat keterangan secara online melalui portal desa. Permohonan memperoleh nomor dan statusnya dapat dipantau kapan saja. Beberapa poin penting dari kegiatan ini: Ajukan…', '<p>Warga kini dapat mengajukan surat keterangan secara online melalui portal desa. Permohonan memperoleh nomor dan statusnya dapat dipantau kapan saja.</p><p>Beberapa poin penting dari kegiatan ini:</p><ul><li>Ajukan surat dari rumah</li><li>Unggah persyaratan (KTP, KK)</li><li>Pantau status dengan nomor permohonan dan nomor HP</li></ul><p>Warga yang belum terbiasa tetap dapat dilayani langsung di kantor desa pada jam pelayanan.</p>', 'Lainnya', 'seed/news/pelayanan-administrasi-desa-kini-bisa-online.svg', '2026-11-17 02:00:00', 430, 'dummy', NULL, 1, NULL, 8, '2026-11-24 22:54:21', '2026-11-24 22:54:21', 'published', 5, NULL, 'Pelayanan Administrasi Desa Kini Bisa Online | Desa Penambangan', 'Warga kini dapat mengajukan surat keterangan secara online melalui portal desa. Permohonan memperoleh nomor dan statusnya dapat dipantau kapan saja…', 1, 'Ilustrasi: Pelayanan Administrasi Desa Kini Bisa Online', NULL, 'seed/news/pelayanan-administrasi-desa-kini-bisa-online.svg', NULL, 0, NULL, 1, NULL),
(7, 'Penyaluran Bantuan Sosial Tahap Ketiga', 'penyaluran-bantuan-sosial-tahap-ketiga', 'Pemerintah Desa Penambangan menyalurkan bantuan sosial tahap ketiga kepada keluarga penerima manfaat yang telah diverifikasi melalui musyawarah dusun. Beberapa poin penting dari kegiatan ini…', '<p>Pemerintah Desa Penambangan menyalurkan bantuan sosial tahap ketiga kepada keluarga penerima manfaat yang telah diverifikasi melalui musyawarah dusun.</p><p>Beberapa poin penting dari kegiatan ini:</p><ul><li>Penyaluran dilakukan di balai desa</li><li>Penerima membawa identitas dan undangan</li><li>Pendataan ulang bagi penerima yang belum terdata</li></ul><p>Warga yang merasa layak namun belum terdata dapat mengajukan melalui kepala dusun atau layanan pengaduan.</p>', 'Lainnya', 'seed/news/penyaluran-bantuan-sosial-tahap-ketiga.svg', '2026-11-14 02:00:00', 47, 'dummy', NULL, 1, NULL, 8, '2026-11-24 22:54:21', '2026-11-24 22:54:21', 'published', 6, NULL, 'Penyaluran Bantuan Sosial Tahap Ketiga | Desa Penambangan', 'Pemerintah Desa Penambangan menyalurkan bantuan sosial tahap ketiga kepada keluarga penerima manfaat yang telah diverifikasi melalui musyawarah dusun…', 1, 'Ilustrasi: Penyaluran Bantuan Sosial Tahap Ketiga', NULL, 'seed/news/penyaluran-bantuan-sosial-tahap-ketiga.svg', NULL, 0, NULL, 1, NULL),
(8, 'Pemeliharaan Jalan Desa Dimulai', 'pemeliharaan-jalan-desa-dimulai', 'Pemerintah desa memulai pemeliharaan dan pengerasan jalan di beberapa ruas untuk memperlancar mobilitas warga dan hasil pertanian. Beberapa poin penting dari kegiatan ini: Pengerasan ruas jalan dusun…', '<p>Pemerintah desa memulai pemeliharaan dan pengerasan jalan di beberapa ruas untuk memperlancar mobilitas warga dan hasil pertanian.</p><p>Beberapa poin penting dari kegiatan ini:</p><ul><li>Pengerasan ruas jalan dusun</li><li>Perbaikan lubang dan bahu jalan</li><li>Pemasangan rambu sederhana</li></ul><p>Progres pembangunan dapat dipantau warga pada menu Statistik Pembangunan.</p>', 'Lainnya', 'seed/news/pemeliharaan-jalan-desa-dimulai.svg', '2026-11-11 02:00:00', 253, 'dummy', NULL, 1, NULL, 8, '2026-11-24 22:54:21', '2026-11-24 22:54:21', 'published', 4, NULL, 'Pemeliharaan Jalan Desa Dimulai | Desa Penambangan', 'Pemerintah desa memulai pemeliharaan dan pengerasan jalan di beberapa ruas untuk memperlancar mobilitas warga dan hasil pertanian. Beberapa poin penting…', 1, 'Ilustrasi: Pemeliharaan Jalan Desa Dimulai', NULL, 'seed/news/pemeliharaan-jalan-desa-dimulai.svg', NULL, 0, NULL, 1, NULL),
(9, 'Posyandu Desa Penambangan Rutin Digelar', 'posyandu-desa-penambangan-rutin-digelar', 'Kegiatan posyandu balita dan lansia kembali digelar dengan pemeriksaan berat badan, tinggi badan, serta penyuluhan gizi oleh kader dan tenaga kesehatan. Beberapa poin penting dari kegiatan ini…', '<p>Kegiatan posyandu balita dan lansia kembali digelar dengan pemeriksaan berat badan, tinggi badan, serta penyuluhan gizi oleh kader dan tenaga kesehatan.</p><p>Beberapa poin penting dari kegiatan ini:</p><ul><li>Penimbangan dan pengukuran balita</li><li>Pemberian makanan tambahan</li><li>Penyuluhan pola makan sehat</li></ul><p>Orang tua diimbau membawa buku KIA pada setiap kegiatan posyandu.</p>', 'Lainnya', 'seed/news/posyandu-desa-penambangan-rutin-digelar.svg', '2026-11-08 02:00:00', 176, 'dummy', NULL, 1, NULL, 8, '2026-11-24 22:54:21', '2026-11-24 22:54:21', 'published', 6, NULL, 'Posyandu Desa Penambangan Rutin Digelar | Desa Penambangan', 'Kegiatan posyandu balita dan lansia kembali digelar dengan pemeriksaan berat badan, tinggi badan, serta penyuluhan gizi oleh kader dan tenaga kesehatan…', 1, 'Ilustrasi: Posyandu Desa Penambangan Rutin Digelar', NULL, 'seed/news/posyandu-desa-penambangan-rutin-digelar.svg', NULL, 0, NULL, 1, NULL),
(10, 'Pelatihan UMKM Digital untuk Pelaku Usaha Desa', 'pelatihan-umkm-digital-untuk-pelaku-usaha-desa', 'Puluhan pelaku UMKM mengikuti pelatihan pemasaran digital, mulai dari foto produk sederhana hingga penggunaan media sosial untuk berjualan. Beberapa poin penting dari kegiatan ini: Teknik foto produk…', '<p>Puluhan pelaku UMKM mengikuti pelatihan pemasaran digital, mulai dari foto produk sederhana hingga penggunaan media sosial untuk berjualan.</p><p>Beberapa poin penting dari kegiatan ini:</p><ul><li>Teknik foto produk dengan ponsel</li><li>Pembuatan katalog digital</li><li>Dasar pencatatan keuangan usaha</li></ul><p>Pelatihan akan dilanjutkan dengan pendampingan bagi peserta yang siap membuka toko daring.</p>', 'Lainnya', 'seed/news/pelatihan-umkm-digital-untuk-pelaku-usaha-desa.svg', '2026-11-05 02:00:00', 292, 'dummy', NULL, 1, NULL, 8, '2026-11-24 22:54:21', '2026-11-24 22:54:21', 'published', 8, NULL, 'Pelatihan UMKM Digital untuk Pelaku Usaha Desa | Desa Penambangan', 'Puluhan pelaku UMKM mengikuti pelatihan pemasaran digital, mulai dari foto produk sederhana hingga penggunaan media sosial untuk berjualan. Beberapa poin…', 1, 'Ilustrasi: Pelatihan UMKM Digital untuk Pelaku Usaha Desa', NULL, 'seed/news/pelatihan-umkm-digital-untuk-pelaku-usaha-desa.svg', NULL, 0, NULL, 1, NULL),
(11, 'Kegiatan Karang Taruna: Lomba dan Bakti Sosial', 'kegiatan-karang-taruna-lomba-dan-bakti-sosial', 'Karang Taruna Desa Penambangan menyelenggarakan rangkaian lomba dan bakti sosial untuk mempererat kebersamaan generasi muda. Beberapa poin penting dari kegiatan ini: Lomba olahraga tradisional Bakti…', '<p>Karang Taruna Desa Penambangan menyelenggarakan rangkaian lomba dan bakti sosial untuk mempererat kebersamaan generasi muda.</p><p>Beberapa poin penting dari kegiatan ini:</p><ul><li>Lomba olahraga tradisional</li><li>Bakti sosial lingkungan</li><li>Pengumpulan donasi buku bacaan</li></ul><p>Pemerintah desa mengapresiasi inisiatif pemuda dan siap mendukung kegiatan positif berikutnya.</p>', 'Lainnya', 'seed/news/kegiatan-karang-taruna-lomba-dan-bakti-sosial.svg', '2026-11-01 02:00:00', 257, 'dummy', NULL, 1, NULL, 8, '2026-11-24 22:54:21', '2026-11-24 22:54:21', 'published', 2, NULL, 'Kegiatan Karang Taruna: Lomba dan Bakti Sosial | Desa Penambangan', 'Karang Taruna Desa Penambangan menyelenggarakan rangkaian lomba dan bakti sosial untuk mempererat kebersamaan generasi muda. Beberapa poin penting dari…', 1, 'Ilustrasi: Kegiatan Karang Taruna: Lomba dan Bakti Sosial', NULL, 'seed/news/kegiatan-karang-taruna-lomba-dan-bakti-sosial.svg', NULL, 0, NULL, 1, NULL),
(12, 'Rapat Koordinasi Pemerintah Desa Bulanan', 'rapat-koordinasi-pemerintah-desa-bulanan', 'Kepala Desa memimpin rapat koordinasi bulanan bersama perangkat desa untuk mengevaluasi pelayanan, progres pembangunan, dan realisasi anggaran. Beberapa poin penting dari kegiatan ini: Evaluasi…', '<p>Kepala Desa memimpin rapat koordinasi bulanan bersama perangkat desa untuk mengevaluasi pelayanan, progres pembangunan, dan realisasi anggaran.</p><p>Beberapa poin penting dari kegiatan ini:</p><ul><li>Evaluasi pelayanan dan pengaduan</li><li>Tinjauan progres program pembangunan</li><li>Rencana kegiatan bulan berikutnya</li></ul><p>Hasil rapat menjadi dasar penyusunan disposisi tugas kepada masing-masing bidang.</p>', 'Lainnya', 'seed/news/rapat-koordinasi-pemerintah-desa-bulanan.svg', '2026-10-29 02:00:00', 193, 'dummy', NULL, 1, NULL, 8, '2026-11-24 22:54:21', '2026-11-24 22:54:21', 'published', 5, NULL, 'Rapat Koordinasi Pemerintah Desa Bulanan | Desa Penambangan', 'Kepala Desa memimpin rapat koordinasi bulanan bersama perangkat desa untuk mengevaluasi pelayanan, progres pembangunan, dan realisasi anggaran. Beberapa…', 1, 'Ilustrasi: Rapat Koordinasi Pemerintah Desa Bulanan', NULL, 'seed/news/rapat-koordinasi-pemerintah-desa-bulanan.svg', NULL, 0, NULL, 1, NULL),
(13, 'Peringatan Hari Kemerdekaan di Desa Penambangan', 'peringatan-hari-kemerdekaan-di-desa-penambangan', 'Warga memeriahkan peringatan Hari Kemerdekaan dengan upacara bendera, karnaval, dan berbagai perlombaan yang diikuti semua kalangan. Beberapa poin penting dari kegiatan ini: Upacara bendera di…', '<p>Warga memeriahkan peringatan Hari Kemerdekaan dengan upacara bendera, karnaval, dan berbagai perlombaan yang diikuti semua kalangan.</p><p>Beberapa poin penting dari kegiatan ini:</p><ul><li>Upacara bendera di lapangan desa</li><li>Karnaval dan pawai budaya</li><li>Lomba tradisional anak dan dewasa</li></ul><p>Semangat kemerdekaan diharapkan terus menguatkan gotong royong warga.</p>', 'Lainnya', 'seed/news/peringatan-hari-kemerdekaan-di-desa-penambangan.svg', '2026-10-11 02:00:00', 67, 'dummy', NULL, 1, NULL, 8, '2026-11-24 22:54:21', '2026-11-24 22:54:21', 'published', 7, NULL, 'Peringatan Hari Kemerdekaan di Desa Penambangan | Desa Penambangan', 'Warga memeriahkan peringatan Hari Kemerdekaan dengan upacara bendera, karnaval, dan berbagai perlombaan yang diikuti semua kalangan. Beberapa poin penting…', 1, 'Ilustrasi: Peringatan Hari Kemerdekaan di Desa Penambangan', NULL, 'seed/news/peringatan-hari-kemerdekaan-di-desa-penambangan.svg', NULL, 0, NULL, 1, NULL),
(14, 'Sosialisasi Portal Desa dan Layanan Online', 'sosialisasi-portal-desa-dan-layanan-online', 'Pemerintah desa mensosialisasikan portal desa kepada perwakilan RT/RW agar informasi layanan, pengaduan, dan dokumen publik dapat diakses seluruh warga. Beberapa poin penting dari kegiatan ini: Cara…', '<p>Pemerintah desa mensosialisasikan portal desa kepada perwakilan RT/RW agar informasi layanan, pengaduan, dan dokumen publik dapat diakses seluruh warga.</p><p>Beberapa poin penting dari kegiatan ini:</p><ul><li>Cara mengajukan surat online</li><li>Cara membuat pengaduan dan mengecek statusnya</li><li>Cara mencari dokumen publik</li></ul><p>Perwakilan RT/RW diminta membantu warga yang belum terbiasa menggunakan layanan digital.</p>', 'Lainnya', 'seed/news/sosialisasi-portal-desa-dan-layanan-online.svg', '2026-10-26 02:00:00', 262, 'dummy', NULL, 1, NULL, 8, '2026-11-24 22:54:21', '2026-11-24 22:54:21', 'published', 1, NULL, 'Sosialisasi Portal Desa dan Layanan Online | Desa Penambangan', 'Pemerintah desa mensosialisasikan portal desa kepada perwakilan RT/RW agar informasi layanan, pengaduan, dan dokumen publik dapat diakses seluruh warga…', 1, 'Ilustrasi: Sosialisasi Portal Desa dan Layanan Online', NULL, 'seed/news/sosialisasi-portal-desa-dan-layanan-online.svg', NULL, 0, NULL, 1, NULL),
(15, 'Pembangunan Drainase RT 03 RW 02 Berjalan', 'pembangunan-drainase-rt-03-rw-02-berjalan', 'Pekerjaan drainase di RT 03 RW 02 memasuki tahap pemasangan saluran untuk mengurangi genangan saat musim hujan. Beberapa poin penting dari kegiatan ini: Penggalian dan pemasangan saluran Pengawasan…', '<p>Pekerjaan drainase di RT 03 RW 02 memasuki tahap pemasangan saluran untuk mengurangi genangan saat musim hujan.</p><p>Beberapa poin penting dari kegiatan ini:</p><ul><li>Penggalian dan pemasangan saluran</li><li>Pengawasan oleh tim pelaksana kegiatan</li><li>Pelibatan tenaga kerja warga setempat</li></ul><p>Warga diharapkan turut menjaga saluran agar tidak tersumbat sampah.</p>', 'Lainnya', 'seed/news/pembangunan-drainase-rt-03-rw-02-berjalan.svg', '2026-10-23 02:00:00', 106, 'dummy', NULL, 1, NULL, 8, '2026-11-24 22:54:21', '2026-11-24 22:54:21', 'published', 4, NULL, 'Pembangunan Drainase RT 03 RW 02 Berjalan | Desa Penambangan', 'Pekerjaan drainase di RT 03 RW 02 memasuki tahap pemasangan saluran untuk mengurangi genangan saat musim hujan. Beberapa poin penting dari kegiatan ini…', 1, 'Ilustrasi: Pembangunan Drainase RT 03 RW 02 Berjalan', NULL, 'seed/news/pembangunan-drainase-rt-03-rw-02-berjalan.svg', NULL, 0, NULL, 1, NULL),
(16, 'Penerangan Jalan Umum Selesai Dipasang', 'penerangan-jalan-umum-selesai-dipasang', 'Pemasangan penerangan jalan umum di sejumlah titik rawan gelap telah selesai untuk meningkatkan keamanan dan kenyamanan warga. Beberapa poin penting dari kegiatan ini: Titik lampu di jalan utama dan…', '<p>Pemasangan penerangan jalan umum di sejumlah titik rawan gelap telah selesai untuk meningkatkan keamanan dan kenyamanan warga.</p><p>Beberapa poin penting dari kegiatan ini:</p><ul><li>Titik lampu di jalan utama dan gang</li><li>Pemeliharaan oleh petugas desa</li><li>Laporan lampu mati lewat kanal pengaduan</li></ul><p>Warga dapat melaporkan lampu yang padam melalui menu Pengaduan Publik.</p>', 'Lainnya', 'seed/news/penerangan-jalan-umum-selesai-dipasang.svg', '2026-10-18 02:00:00', 152, 'dummy', NULL, 1, NULL, 8, '2026-11-24 22:54:21', '2026-11-24 22:54:21', 'published', 4, NULL, 'Penerangan Jalan Umum Selesai Dipasang | Desa Penambangan', 'Pemasangan penerangan jalan umum di sejumlah titik rawan gelap telah selesai untuk meningkatkan keamanan dan kenyamanan warga. Beberapa poin penting dari…', 1, 'Ilustrasi: Penerangan Jalan Umum Selesai Dipasang', NULL, 'seed/news/penerangan-jalan-umum-selesai-dipasang.svg', NULL, 0, NULL, 1, NULL),
(17, 'Senam Sehat dan Cek Kesehatan Lansia', 'senam-sehat-dan-cek-kesehatan-lansia', 'Kegiatan senam sehat dan pemeriksaan tekanan darah bagi lansia digelar di balai dusun bersama kader kesehatan. Beberapa poin penting dari kegiatan ini: Senam ringan bersama Pemeriksaan tekanan darah…', '<p>Kegiatan senam sehat dan pemeriksaan tekanan darah bagi lansia digelar di balai dusun bersama kader kesehatan.</p><p>Beberapa poin penting dari kegiatan ini:</p><ul><li>Senam ringan bersama</li><li>Pemeriksaan tekanan darah</li><li>Konsultasi gizi sederhana</li></ul><p>Kegiatan dijadwalkan rutin setiap bulan.</p>', 'Lainnya', 'seed/news/senam-sehat-dan-cek-kesehatan-lansia.svg', '2026-10-15 02:00:00', 220, 'dummy', NULL, 1, NULL, 8, '2026-11-24 22:54:21', '2026-11-24 22:54:21', 'published', 6, NULL, 'Senam Sehat dan Cek Kesehatan Lansia | Desa Penambangan', 'Kegiatan senam sehat dan pemeriksaan tekanan darah bagi lansia digelar di balai dusun bersama kader kesehatan. Beberapa poin penting dari kegiatan ini…', 1, 'Ilustrasi: Senam Sehat dan Cek Kesehatan Lansia', NULL, 'seed/news/senam-sehat-dan-cek-kesehatan-lansia.svg', NULL, 0, NULL, 1, NULL),
(18, 'Pengumuman Jadwal Pelayanan Akhir Tahun', 'pengumuman-jadwal-pelayanan-akhir-tahun', 'Kantor Desa Penambangan memberitahukan penyesuaian jam pelayanan menjelang akhir tahun. Warga dianjurkan mengajukan surat lebih awal melalui portal. Beberapa poin penting dari kegiatan ini: Pelayanan…', '<p>Kantor Desa Penambangan memberitahukan penyesuaian jam pelayanan menjelang akhir tahun. Warga dianjurkan mengajukan surat lebih awal melalui portal.</p><p>Beberapa poin penting dari kegiatan ini:</p><ul><li>Pelayanan tetap dibuka pada hari kerja</li><li>Permohonan online diproses sesuai antrean</li><li>Informasi lanjutan akan diumumkan di portal</li></ul><p>Terima kasih atas perhatian dan kerja sama seluruh warga.</p>', 'Lainnya', 'seed/news/pengumuman-jadwal-pelayanan-akhir-tahun.svg', '2026-11-22 02:00:00', 429, 'dummy', NULL, 1, NULL, 8, '2026-11-24 22:54:21', '2026-11-24 22:54:21', 'published', 3, NULL, 'Pengumuman Jadwal Pelayanan Akhir Tahun | Desa Penambangan', 'Kantor Desa Penambangan memberitahukan penyesuaian jam pelayanan menjelang akhir tahun. Warga dianjurkan mengajukan surat lebih awal melalui portal…', 1, 'Ilustrasi: Pengumuman Jadwal Pelayanan Akhir Tahun', NULL, 'seed/news/pengumuman-jadwal-pelayanan-akhir-tahun.svg', NULL, 0, NULL, 1, NULL),
(19, 'Rencana Lomba Kebersihan Antar RT', 'rencana-lomba-kebersihan-antar-rt', 'Draft: pemerintah desa merencanakan lomba kebersihan antar RT. Rincian penilaian dan jadwal masih disusun. Isi berita akan dilengkapi setelah rapat panitia.', '<p>Draft: pemerintah desa merencanakan lomba kebersihan antar RT. Rincian penilaian dan jadwal masih disusun.</p><p>Isi berita akan dilengkapi setelah rapat panitia.</p>', 'Lainnya', 'seed/news/rencana-lomba-kebersihan-antar-rt.svg', NULL, 0, 'dummy', NULL, 1, NULL, 8, '2026-11-24 22:54:21', '2026-11-24 22:54:21', 'draft', 2, NULL, 'Rencana Lomba Kebersihan Antar RT | Desa Penambangan', 'Draft: pemerintah desa merencanakan lomba kebersihan antar RT. Rincian penilaian dan jadwal masih disusun. Isi berita akan dilengkapi setelah rapat…', 1, 'Ilustrasi: Rencana Lomba Kebersihan Antar RT', NULL, 'seed/news/rencana-lomba-kebersihan-antar-rt.svg', NULL, 0, NULL, NULL, NULL),
(20, 'Draft Laporan Realisasi Anggaran Semester I', 'draft-laporan-realisasi-anggaran-semester-i', 'Draft ringkasan laporan realisasi anggaran semester I yang akan dipublikasikan setelah diperiksa Sekretaris Desa. Angka final menunggu rekonsiliasi Kaur Keuangan.', '<p>Draft ringkasan laporan realisasi anggaran semester I yang akan dipublikasikan setelah diperiksa Sekretaris Desa.</p><p>Angka final menunggu rekonsiliasi Kaur Keuangan.</p>', 'Lainnya', 'seed/news/draft-laporan-realisasi-anggaran-semester-i.svg', NULL, 0, 'dummy', NULL, 1, NULL, 8, '2026-11-24 22:54:21', '2026-11-24 22:54:21', 'draft', 5, NULL, 'Draft Laporan Realisasi Anggaran Semester I | Desa Penambangan', 'Draft ringkasan laporan realisasi anggaran semester I yang akan dipublikasikan setelah diperiksa Sekretaris Desa. Angka final menunggu rekonsiliasi Kaur…', 1, 'Ilustrasi: Draft Laporan Realisasi Anggaran Semester I', NULL, 'seed/news/draft-laporan-realisasi-anggaran-semester-i.svg', NULL, 0, NULL, NULL, NULL),
(21, 'Bazar UMKM Akhir Pekan di Balai Desa', 'bazar-umkm-akhir-pekan-di-balai-desa', 'Pemerintah Desa Penambangan menggelar bazar UMKM akhir pekan di balai desa. Draft ini dibuat dengan bantuan AI dan menunggu review sebelum terbit. Beberapa poin penting dari kegiatan ini: Stan produk…', '<p>Pemerintah Desa Penambangan menggelar bazar UMKM akhir pekan di balai desa. Draft ini dibuat dengan bantuan AI dan menunggu review sebelum terbit.</p><p>Beberapa poin penting dari kegiatan ini:</p><ul><li>Stan produk makanan dan kerajinan</li><li>Pojok edukasi pemasaran digital</li></ul><p>Menunggu persetujuan untuk diterbitkan.</p>', 'Lainnya', 'seed/news/bazar-umkm-akhir-pekan-di-balai-desa.svg', NULL, 0, 'dummy', NULL, 1, NULL, 8, '2026-11-24 22:54:21', '2026-11-24 22:54:21', 'review', 8, NULL, 'Bazar UMKM Akhir Pekan di Balai Desa | Desa Penambangan', 'Pemerintah Desa Penambangan menggelar bazar UMKM akhir pekan di balai desa. Draft ini dibuat dengan bantuan AI dan menunggu review sebelum terbit…', 1, 'Ilustrasi: Bazar UMKM Akhir Pekan di Balai Desa', NULL, 'seed/news/bazar-umkm-akhir-pekan-di-balai-desa.svg', NULL, 1, NULL, NULL, NULL),
(22, 'Pengumuman Kerja Bakti Bulan Lalu', 'pengumuman-kerja-bakti-bulan-lalu', 'Pengumuman ini telah lewat waktu dan diarsipkan sehingga tidak tampil lagi di situs warga. Arsip disimpan untuk dokumentasi.', '<p>Pengumuman ini telah lewat waktu dan diarsipkan sehingga tidak tampil lagi di situs warga.</p><p>Arsip disimpan untuk dokumentasi.</p>', 'Lainnya', 'seed/news/pengumuman-kerja-bakti-bulan-lalu.svg', '2026-08-27 02:00:00', 0, 'dummy', NULL, 1, NULL, 8, '2026-11-24 22:54:21', '2026-11-24 22:54:21', 'archived', 3, NULL, 'Pengumuman Kerja Bakti Bulan Lalu | Desa Penambangan', 'Pengumuman ini telah lewat waktu dan diarsipkan sehingga tidak tampil lagi di situs warga. Arsip disimpan untuk dokumentasi.', 1, 'Ilustrasi: Pengumuman Kerja Bakti Bulan Lalu', NULL, 'seed/news/pengumuman-kerja-bakti-bulan-lalu.svg', NULL, 0, NULL, NULL, NULL);

-- --------------------------------------------------------

--
-- Table structure for table `news_categories`
--

CREATE TABLE `news_categories` (
  `id` bigint(20) UNSIGNED NOT NULL,
  `name` varchar(80) NOT NULL,
  `slug` varchar(100) NOT NULL,
  `description` varchar(255) DEFAULT NULL,
  `sort_order` int(10) UNSIGNED NOT NULL DEFAULT 0,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `news_categories`
--

INSERT INTO `news_categories` (`id`, `name`, `slug`, `description`, `sort_order`, `created_at`, `updated_at`) VALUES
(1, 'Berita', 'berita', 'Kabar terbaru seputar desa', 1, '2026-11-24 22:54:15', '2026-11-24 22:54:15'),
(2, 'Kegiatan', 'kegiatan', 'Dokumentasi kegiatan desa dan warga', 2, '2026-11-24 22:54:15', '2026-11-24 22:54:15'),
(3, 'Pengumuman', 'pengumuman', 'Pengumuman resmi pemerintah desa', 3, '2026-11-24 22:54:15', '2026-11-24 22:54:15'),
(4, 'Pembangunan', 'pembangunan', 'Pembangunan dan infrastruktur desa', 4, '2026-11-24 22:54:15', '2026-11-24 22:54:15'),
(5, 'Pemerintahan', 'pemerintahan', 'Penyelenggaraan pemerintahan desa', 5, '2026-11-24 22:54:15', '2026-11-24 22:54:15'),
(6, 'Sosial', 'sosial', 'Kegiatan sosial dan kesejahteraan warga', 6, '2026-11-24 22:54:15', '2026-11-24 22:54:15'),
(7, 'Budaya', 'budaya', 'Seni, tradisi, dan budaya desa', 7, '2026-11-24 22:54:15', '2026-11-24 22:54:15'),
(8, 'Ekonomi', 'ekonomi', 'UMKM, pasar, dan potensi ekonomi desa', 8, '2026-11-24 22:54:15', '2026-11-24 22:54:15'),
(9, 'Artikel', 'artikel', 'Artikel dan informasi edukatif', 9, '2026-11-24 22:54:15', '2026-11-24 22:54:15');

-- --------------------------------------------------------

--
-- Table structure for table `news_news_tag`
--

CREATE TABLE `news_news_tag` (
  `news_id` bigint(20) UNSIGNED NOT NULL,
  `news_tag_id` bigint(20) UNSIGNED NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `news_news_tag`
--

INSERT INTO `news_news_tag` (`news_id`, `news_tag_id`) VALUES
(4, 1),
(4, 2),
(5, 3),
(5, 4),
(6, 5),
(6, 6),
(7, 7),
(7, 8),
(8, 9),
(8, 10),
(9, 11),
(9, 12),
(10, 13),
(10, 14),
(11, 15),
(11, 16),
(12, 17),
(12, 18),
(13, 19),
(13, 20),
(14, 6),
(14, 21),
(15, 9),
(15, 22),
(16, 9),
(16, 23),
(17, 12),
(17, 24),
(18, 5),
(18, 25),
(19, 26),
(19, 27),
(20, 28),
(20, 29),
(21, 13),
(21, 30),
(22, 31);

-- --------------------------------------------------------

--
-- Table structure for table `news_tags`
--

CREATE TABLE `news_tags` (
  `id` bigint(20) UNSIGNED NOT NULL,
  `name` varchar(60) NOT NULL,
  `slug` varchar(80) NOT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `news_tags`
--

INSERT INTO `news_tags` (`id`, `name`, `slug`, `created_at`, `updated_at`) VALUES
(1, 'Gotong Royong', 'gotong-royong', '2026-11-24 22:54:21', '2026-11-24 22:54:21'),
(2, 'Lingkungan', 'lingkungan', '2026-11-24 22:54:21', '2026-11-24 22:54:21'),
(3, 'Musdes', 'musdes', '2026-11-24 22:54:21', '2026-11-24 22:54:21'),
(4, 'Perencanaan', 'perencanaan', '2026-11-24 22:54:21', '2026-11-24 22:54:21'),
(5, 'Pelayanan', 'pelayanan', '2026-11-24 22:54:21', '2026-11-24 22:54:21'),
(6, 'Digital', 'digital', '2026-11-24 22:54:21', '2026-11-24 22:54:21'),
(7, 'Bantuan Sosial', 'bantuan-sosial', '2026-11-24 22:54:21', '2026-11-24 22:54:21'),
(8, 'Kesejahteraan', 'kesejahteraan', '2026-11-24 22:54:21', '2026-11-24 22:54:21'),
(9, 'Infrastruktur', 'infrastruktur', '2026-11-24 22:54:21', '2026-11-24 22:54:21'),
(10, 'Jalan', 'jalan', '2026-11-24 22:54:21', '2026-11-24 22:54:21'),
(11, 'Posyandu', 'posyandu', '2026-11-24 22:54:21', '2026-11-24 22:54:21'),
(12, 'Kesehatan', 'kesehatan', '2026-11-24 22:54:21', '2026-11-24 22:54:21'),
(13, 'UMKM', 'umkm', '2026-11-24 22:54:21', '2026-11-24 22:54:21'),
(14, 'Pelatihan', 'pelatihan', '2026-11-24 22:54:21', '2026-11-24 22:54:21'),
(15, 'Karang Taruna', 'karang-taruna', '2026-11-24 22:54:21', '2026-11-24 22:54:21'),
(16, 'Pemuda', 'pemuda', '2026-11-24 22:54:21', '2026-11-24 22:54:21'),
(17, 'Rakor', 'rakor', '2026-11-24 22:54:21', '2026-11-24 22:54:21'),
(18, 'Pemerintahan', 'pemerintahan', '2026-11-24 22:54:21', '2026-11-24 22:54:21'),
(19, 'Kemerdekaan', 'kemerdekaan', '2026-11-24 22:54:21', '2026-11-24 22:54:21'),
(20, 'Budaya', 'budaya', '2026-11-24 22:54:21', '2026-11-24 22:54:21'),
(21, 'Sosialisasi', 'sosialisasi', '2026-11-24 22:54:21', '2026-11-24 22:54:21'),
(22, 'Drainase', 'drainase', '2026-11-24 22:54:21', '2026-11-24 22:54:21'),
(23, 'PJU', 'pju', '2026-11-24 22:54:21', '2026-11-24 22:54:21'),
(24, 'Lansia', 'lansia', '2026-11-24 22:54:21', '2026-11-24 22:54:21'),
(25, 'Pengumuman', 'pengumuman', '2026-11-24 22:54:21', '2026-11-24 22:54:21'),
(26, 'Lomba', 'lomba', '2026-11-24 22:54:21', '2026-11-24 22:54:21'),
(27, 'Kebersihan', 'kebersihan', '2026-11-24 22:54:21', '2026-11-24 22:54:21'),
(28, 'APBDes', 'apbdes', '2026-11-24 22:54:21', '2026-11-24 22:54:21'),
(29, 'Transparansi', 'transparansi', '2026-11-24 22:54:21', '2026-11-24 22:54:21'),
(30, 'Bazar', 'bazar', '2026-11-24 22:54:21', '2026-11-24 22:54:21'),
(31, 'Arsip', 'arsip', '2026-11-24 22:54:21', '2026-11-24 22:54:21');

-- --------------------------------------------------------

--
-- Table structure for table `notifications`
--

CREATE TABLE `notifications` (
  `id` char(36) NOT NULL,
  `type` varchar(255) NOT NULL,
  `notifiable_type` varchar(255) NOT NULL,
  `notifiable_id` bigint(20) UNSIGNED NOT NULL,
  `data` text NOT NULL,
  `read_at` timestamp NULL DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `notifications`
--

INSERT INTO `notifications` (`id`, `type`, `notifiable_type`, `notifiable_id`, `data`, `read_at`, `created_at`, `updated_at`) VALUES
('035a9479-d74d-4aa7-8497-e8d61b25599c', 'App\\Notifications\\GeneralNotice', 'App\\Models\\User', 1, '{\"title\":\"Berita menunggu review\",\"message\":\"\\\"Bazar UMKM Akhir Pekan di Balai Desa\\\" diajukan oleh Operator Berita Desa.\",\"url\":\"\\/staff\\/berita?status=review\",\"kind\":\"news\"}', NULL, '2026-11-24 22:54:35', '2026-11-24 22:54:35'),
('1dd991ae-9e9c-4c17-8fa7-a3c4d2def8ac', 'App\\Notifications\\GeneralNotice', 'App\\Models\\User', 1, '{\"title\":\"3 pelayanan melewati SLA\",\"message\":\"Tinjau permohonan yang belum selesai melewati batas waktu layanan.\",\"url\":\"\\/staff\\/pelayanan\",\"kind\":\"service\"}', NULL, '2026-11-24 22:54:35', '2026-11-24 22:54:35'),
('cb257336-dc22-4df7-b68a-6fcac8f3feef', 'App\\Notifications\\GeneralNotice', 'App\\Models\\User', 4, '{\"title\":\"Permohonan surat baru\",\"message\":\"Ada permohonan baru yang menunggu verifikasi.\",\"url\":\"\\/staff\\/pelayanan\",\"kind\":\"service\"}', NULL, '2026-11-24 22:54:35', '2026-11-24 22:54:35');

-- --------------------------------------------------------

--
-- Table structure for table `outgoing_letters`
--

CREATE TABLE `outgoing_letters` (
  `id` bigint(20) UNSIGNED NOT NULL,
  `letter_number` varchar(60) DEFAULT NULL COMMENT 'Diberikan saat disetujui, mis. SK-2026-0001',
  `destination` varchar(150) NOT NULL,
  `subject` varchar(255) NOT NULL,
  `letter_date` date NOT NULL,
  `created_by` bigint(20) UNSIGNED DEFAULT NULL,
  `approval_status` varchar(20) NOT NULL DEFAULT 'draft' COMMENT 'draft|submitted|approved|rejected',
  `approved_by` bigint(20) UNSIGNED DEFAULT NULL,
  `approved_at` timestamp NULL DEFAULT NULL,
  `rejection_reason` text DEFAULT NULL,
  `delivery_status` varchar(20) NOT NULL DEFAULT 'not_sent' COMMENT 'not_sent|sent',
  `sent_at` timestamp NULL DEFAULT NULL,
  `notes` text DEFAULT NULL,
  `attachment_path` varchar(255) DEFAULT NULL,
  `attachment_name` varchar(255) DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `outgoing_letters`
--

INSERT INTO `outgoing_letters` (`id`, `letter_number`, `destination`, `subject`, `letter_date`, `created_by`, `approval_status`, `approved_by`, `approved_at`, `rejection_reason`, `delivery_status`, `sent_at`, `notes`, `attachment_path`, `attachment_name`, `created_at`, `updated_at`) VALUES
(1, NULL, 'Kecamatan Balongbendo', 'Laporan kegiatan bulanan pemerintah desa', '2026-11-24', 5, 'draft', NULL, NULL, NULL, 'not_sent', NULL, 'Surat contoh (data demo).', NULL, NULL, '2026-11-24 22:54:35', '2026-11-24 22:54:35'),
(2, NULL, 'Dinas PMD Kabupaten Sidoarjo', 'Penyampaian data profil desa', '2026-11-20', 5, 'draft', NULL, NULL, NULL, 'not_sent', NULL, 'Surat contoh (data demo).', NULL, NULL, '2026-11-24 22:54:35', '2026-11-24 22:54:35'),
(3, NULL, 'Dinas Pendidikan Kabupaten Sidoarjo', 'Tanggapan pendataan anak tidak sekolah', '2026-11-16', 5, 'submitted', NULL, NULL, NULL, 'not_sent', NULL, 'Surat contoh (data demo).', NULL, NULL, '2026-11-24 22:54:35', '2026-11-24 22:54:35'),
(4, NULL, 'Badan Permusyawaratan Desa (demo)', 'Undangan musyawarah desa', '2026-11-12', 5, 'submitted', NULL, NULL, NULL, 'not_sent', NULL, 'Surat contoh (data demo).', NULL, NULL, '2026-11-24 22:54:35', '2026-11-24 22:54:35'),
(5, 'SK-2026-0001', 'Seluruh Ketua RT/RW (demo)', 'Pemberitahuan jadwal kerja bakti', '2026-11-08', 5, 'approved', 1, '2026-11-08 17:00:00', NULL, 'sent', '2026-11-09 17:00:00', 'Surat contoh (data demo).', NULL, NULL, '2026-11-24 22:54:35', '2026-11-24 22:54:35'),
(6, 'SK-2026-0002', 'Kecamatan Balongbendo', 'Konfirmasi kehadiran rapat koordinasi', '2026-11-04', 5, 'approved', 1, '2026-11-04 17:00:00', NULL, 'sent', '2026-11-05 17:00:00', 'Surat contoh (data demo).', NULL, NULL, '2026-11-24 22:54:35', '2026-11-24 22:54:35'),
(7, 'SK-2026-0003', 'Dinas Sosial (demo)', 'Hasil verifikasi administratif penerima bantuan', '2026-10-31', 5, 'approved', 1, '2026-10-31 17:00:00', NULL, 'not_sent', NULL, 'Surat contoh (data demo).', NULL, NULL, '2026-11-24 22:54:35', '2026-11-24 22:54:35'),
(8, NULL, 'Inspektorat Kabupaten (demo)', 'Jawaban klarifikasi dokumen perencanaan', '2026-10-27', 5, 'rejected', 1, '2026-10-27 17:00:00', 'Perihal belum sesuai dokumen sumber; mohon lengkapi rujukan dan ajukan kembali (data demo).', 'not_sent', NULL, 'Surat contoh (data demo).', NULL, NULL, '2026-11-24 22:54:35', '2026-11-24 22:54:35');

-- --------------------------------------------------------

--
-- Table structure for table `password_reset_tokens`
--

CREATE TABLE `password_reset_tokens` (
  `email` varchar(255) NOT NULL,
  `token` varchar(255) NOT NULL,
  `created_at` timestamp NULL DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `permissions`
--

CREATE TABLE `permissions` (
  `id` bigint(20) UNSIGNED NOT NULL,
  `name` varchar(255) NOT NULL,
  `slug` varchar(255) NOT NULL,
  `module` varchar(255) NOT NULL,
  `description` text DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `permissions`
--

INSERT INTO `permissions` (`id`, `name`, `slug`, `module`, `description`, `created_at`, `updated_at`) VALUES
(1, 'Melihat dashboard', 'dashboard.view', 'dashboard', NULL, '2026-11-24 22:54:15', '2026-11-24 22:54:15'),
(2, 'Membuat berita', 'news.create', 'berita', NULL, '2026-11-24 22:54:15', '2026-11-24 22:54:15'),
(3, 'Mengedit berita', 'news.edit', 'berita', NULL, '2026-11-24 22:54:15', '2026-11-24 22:54:15'),
(4, 'Mereview berita', 'news.review', 'berita', NULL, '2026-11-24 22:54:15', '2026-11-24 22:54:15'),
(5, 'Menerbitkan berita', 'news.publish', 'berita', NULL, '2026-11-24 22:54:15', '2026-11-24 22:54:15'),
(6, 'Menghapus berita', 'news.delete', 'berita', NULL, '2026-11-24 22:54:15', '2026-11-24 22:54:15'),
(7, 'Mengunggah dokumen', 'document.upload', 'dokumen', NULL, '2026-11-24 22:54:15', '2026-11-24 22:54:15'),
(8, 'Melihat dokumen', 'document.view', 'dokumen', NULL, '2026-11-24 22:54:15', '2026-11-24 22:54:15'),
(9, 'Menghapus dokumen', 'document.delete', 'dokumen', NULL, '2026-11-24 22:54:15', '2026-11-24 22:54:15'),
(10, 'Melihat arsip & data penduduk', 'resident.view', 'penduduk', NULL, '2026-11-24 22:54:15', '2026-11-24 22:54:15'),
(11, 'Mengubah data penduduk & keluarga', 'resident.edit', 'penduduk', NULL, '2026-11-24 22:54:15', '2026-11-24 22:54:15'),
(12, 'Menambah penduduk & keluarga', 'resident.create', 'penduduk', NULL, '2026-11-24 22:54:15', '2026-11-24 22:54:15'),
(13, 'Mengarsipkan data penduduk', 'resident.delete', 'penduduk', NULL, '2026-11-24 22:54:15', '2026-11-24 22:54:15'),
(14, 'Mengekspor data penduduk', 'resident.export', 'penduduk', NULL, '2026-11-24 22:54:15', '2026-11-24 22:54:15'),
(15, 'Mengimpor data penduduk', 'resident.import', 'penduduk', NULL, '2026-11-24 22:54:15', '2026-11-24 22:54:15'),
(16, 'Melihat NIK & No. KK lengkap', 'resident.sensitive', 'penduduk', NULL, '2026-11-24 22:54:15', '2026-11-24 22:54:15'),
(17, 'Melihat surat masuk & keluar', 'mail.view', 'sekretariat', NULL, '2026-11-24 22:54:15', '2026-11-24 22:54:15'),
(18, 'Mengelola surat masuk & keluar', 'mail.manage', 'sekretariat', NULL, '2026-11-24 22:54:15', '2026-11-24 22:54:15'),
(19, 'Menyetujui surat keluar', 'mail.approve', 'sekretariat', NULL, '2026-11-24 22:54:15', '2026-11-24 22:54:15'),
(20, 'Mengelola pelayanan', 'service.manage', 'pelayanan', NULL, '2026-11-24 22:54:15', '2026-11-24 22:54:15'),
(21, 'Mengelola pengaduan', 'complaint.manage', 'pengaduan', NULL, '2026-11-24 22:54:15', '2026-11-24 22:54:15'),
(22, 'Mengelola monitoring & anggaran', 'monitoring.manage', 'monitoring', NULL, '2026-11-24 22:54:15', '2026-11-24 22:54:15'),
(23, 'Menggunakan AI Desa', 'ai.use', 'ai', NULL, '2026-11-24 22:54:15', '2026-11-24 22:54:15'),
(24, 'Melihat laporan & analitik', 'reports.view', 'laporan', NULL, '2026-11-24 22:54:15', '2026-11-24 22:54:15'),
(25, 'Melihat audit log', 'audit.view', 'sistem', NULL, '2026-11-24 22:54:15', '2026-11-24 22:54:15'),
(26, 'Mengelola pengguna', 'users.manage', 'sistem', NULL, '2026-11-24 22:54:15', '2026-11-24 22:54:15'),
(27, 'Melihat role & izin', 'roles.manage', 'sistem', NULL, '2026-11-24 22:54:15', '2026-11-24 22:54:15');

-- --------------------------------------------------------

--
-- Table structure for table `permission_staff_role`
--

CREATE TABLE `permission_staff_role` (
  `id` bigint(20) UNSIGNED NOT NULL,
  `staff_role_id` bigint(20) UNSIGNED NOT NULL,
  `permission_id` bigint(20) UNSIGNED NOT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `permission_staff_role`
--

INSERT INTO `permission_staff_role` (`id`, `staff_role_id`, `permission_id`, `created_at`, `updated_at`) VALUES
(1, 1, 23, NULL, NULL),
(2, 1, 25, NULL, NULL),
(3, 1, 21, NULL, NULL),
(4, 1, 1, NULL, NULL),
(5, 1, 9, NULL, NULL),
(6, 1, 7, NULL, NULL),
(7, 1, 8, NULL, NULL),
(8, 1, 19, NULL, NULL),
(9, 1, 18, NULL, NULL),
(10, 1, 17, NULL, NULL),
(11, 1, 22, NULL, NULL),
(12, 1, 2, NULL, NULL),
(13, 1, 6, NULL, NULL),
(14, 1, 3, NULL, NULL),
(15, 1, 5, NULL, NULL),
(16, 1, 4, NULL, NULL),
(17, 1, 24, NULL, NULL),
(18, 1, 12, NULL, NULL),
(19, 1, 13, NULL, NULL),
(20, 1, 11, NULL, NULL),
(21, 1, 14, NULL, NULL),
(22, 1, 15, NULL, NULL),
(23, 1, 16, NULL, NULL),
(24, 1, 10, NULL, NULL),
(25, 1, 27, NULL, NULL),
(26, 1, 20, NULL, NULL),
(27, 1, 26, NULL, NULL),
(28, 3, 23, NULL, NULL),
(29, 3, 25, NULL, NULL),
(30, 3, 21, NULL, NULL),
(31, 3, 1, NULL, NULL),
(32, 3, 9, NULL, NULL),
(33, 3, 7, NULL, NULL),
(34, 3, 8, NULL, NULL),
(35, 3, 18, NULL, NULL),
(36, 3, 17, NULL, NULL),
(37, 3, 22, NULL, NULL),
(38, 3, 2, NULL, NULL),
(39, 3, 6, NULL, NULL),
(40, 3, 3, NULL, NULL),
(41, 3, 4, NULL, NULL),
(42, 3, 24, NULL, NULL),
(43, 3, 12, NULL, NULL),
(44, 3, 13, NULL, NULL),
(45, 3, 11, NULL, NULL),
(46, 3, 14, NULL, NULL),
(47, 3, 15, NULL, NULL),
(48, 3, 10, NULL, NULL),
(49, 3, 27, NULL, NULL),
(50, 3, 20, NULL, NULL),
(51, 3, 26, NULL, NULL),
(52, 2, 23, NULL, NULL),
(53, 2, 25, NULL, NULL),
(54, 2, 21, NULL, NULL),
(55, 2, 1, NULL, NULL),
(56, 2, 9, NULL, NULL),
(57, 2, 7, NULL, NULL),
(58, 2, 8, NULL, NULL),
(59, 2, 19, NULL, NULL),
(60, 2, 18, NULL, NULL),
(61, 2, 17, NULL, NULL),
(62, 2, 22, NULL, NULL),
(63, 2, 2, NULL, NULL),
(64, 2, 3, NULL, NULL),
(65, 2, 4, NULL, NULL),
(66, 2, 24, NULL, NULL),
(67, 2, 12, NULL, NULL),
(68, 2, 13, NULL, NULL),
(69, 2, 11, NULL, NULL),
(70, 2, 14, NULL, NULL),
(71, 2, 15, NULL, NULL),
(72, 2, 16, NULL, NULL),
(73, 2, 10, NULL, NULL),
(74, 2, 20, NULL, NULL),
(75, 4, 23, NULL, NULL),
(76, 4, 1, NULL, NULL),
(77, 4, 8, NULL, NULL),
(78, 4, 22, NULL, NULL),
(79, 4, 24, NULL, NULL),
(80, 5, 23, NULL, NULL),
(81, 5, 1, NULL, NULL),
(82, 5, 7, NULL, NULL),
(83, 5, 8, NULL, NULL),
(84, 5, 18, NULL, NULL),
(85, 5, 17, NULL, NULL),
(86, 5, 22, NULL, NULL),
(87, 5, 4, NULL, NULL),
(88, 5, 24, NULL, NULL),
(89, 6, 23, NULL, NULL),
(90, 6, 1, NULL, NULL),
(91, 6, 8, NULL, NULL),
(92, 6, 17, NULL, NULL),
(93, 6, 12, NULL, NULL),
(94, 6, 11, NULL, NULL),
(95, 6, 14, NULL, NULL),
(96, 6, 16, NULL, NULL),
(97, 6, 10, NULL, NULL),
(98, 6, 20, NULL, NULL),
(99, 7, 23, NULL, NULL),
(100, 7, 21, NULL, NULL),
(101, 7, 1, NULL, NULL),
(102, 7, 8, NULL, NULL),
(103, 7, 17, NULL, NULL),
(104, 7, 11, NULL, NULL),
(105, 7, 10, NULL, NULL),
(106, 7, 20, NULL, NULL),
(107, 8, 23, NULL, NULL),
(108, 8, 1, NULL, NULL),
(109, 8, 7, NULL, NULL),
(110, 8, 8, NULL, NULL),
(111, 8, 24, NULL, NULL),
(112, 8, 12, NULL, NULL),
(113, 8, 11, NULL, NULL),
(114, 8, 14, NULL, NULL),
(115, 8, 15, NULL, NULL),
(116, 8, 16, NULL, NULL),
(117, 8, 10, NULL, NULL),
(118, 9, 23, NULL, NULL),
(119, 9, 21, NULL, NULL),
(120, 9, 1, NULL, NULL),
(121, 9, 8, NULL, NULL),
(122, 9, 10, NULL, NULL),
(123, 9, 20, NULL, NULL),
(124, 10, 23, NULL, NULL),
(125, 10, 1, NULL, NULL),
(126, 10, 7, NULL, NULL),
(127, 10, 8, NULL, NULL),
(128, 10, 18, NULL, NULL),
(129, 10, 17, NULL, NULL),
(130, 10, 4, NULL, NULL),
(131, 10, 24, NULL, NULL),
(132, 10, 12, NULL, NULL),
(133, 10, 11, NULL, NULL),
(134, 10, 10, NULL, NULL),
(135, 11, 23, NULL, NULL),
(136, 11, 1, NULL, NULL),
(137, 11, 7, NULL, NULL),
(138, 11, 8, NULL, NULL),
(139, 11, 22, NULL, NULL),
(140, 11, 24, NULL, NULL),
(141, 12, 23, NULL, NULL),
(142, 12, 21, NULL, NULL),
(143, 12, 1, NULL, NULL),
(144, 12, 9, NULL, NULL),
(145, 12, 7, NULL, NULL),
(146, 12, 8, NULL, NULL),
(147, 12, 24, NULL, NULL),
(148, 13, 23, NULL, NULL),
(149, 13, 1, NULL, NULL),
(150, 13, 2, NULL, NULL),
(151, 13, 3, NULL, NULL);

-- --------------------------------------------------------

--
-- Table structure for table `residents`
--

CREATE TABLE `residents` (
  `id` bigint(20) UNSIGNED NOT NULL,
  `demo_id` varchar(20) DEFAULT NULL,
  `family_id` bigint(20) UNSIGNED DEFAULT NULL,
  `nik` varchar(16) NOT NULL,
  `name` varchar(255) NOT NULL,
  `gender` varchar(1) NOT NULL COMMENT 'L / P',
  `birth_place` varchar(255) DEFAULT NULL,
  `birth_date` date DEFAULT NULL,
  `religion` varchar(30) DEFAULT NULL,
  `education` varchar(60) DEFAULT NULL,
  `occupation` varchar(80) DEFAULT NULL,
  `marital_status` varchar(30) DEFAULT NULL,
  `family_relation` varchar(40) DEFAULT NULL,
  `rt` varchar(3) NOT NULL,
  `rw` varchar(3) NOT NULL,
  `dusun` varchar(60) DEFAULT NULL,
  `is_active` tinyint(1) NOT NULL DEFAULT 1,
  `data_status` varchar(20) NOT NULL DEFAULT 'needs_verification',
  `verified_at` timestamp NULL DEFAULT NULL,
  `verified_by` bigint(20) UNSIGNED DEFAULT NULL,
  `archived_at` timestamp NULL DEFAULT NULL,
  `archive_reason` varchar(255) DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `residents`
--

INSERT INTO `residents` (`id`, `demo_id`, `family_id`, `nik`, `name`, `gender`, `birth_place`, `birth_date`, `religion`, `education`, `occupation`, `marital_status`, `family_relation`, `rt`, `rw`, `dusun`, `is_active`, `data_status`, `verified_at`, `verified_by`, `archived_at`, `archive_reason`, `created_at`, `updated_at`) VALUES
(1, 'DEMO-PEND-0001', 1, '9930000000000013', 'Bambang Lestari', 'L', 'Surabaya', '1970-10-16', 'Islam', 'SMP/Sederajat', 'Karyawan Swasta', 'Kawin', 'Kepala Keluarga', '04', '03', 'Dusun C', 1, 'verified', '2026-11-23 22:54:20', 2, NULL, NULL, '2026-11-24 22:54:20', '2026-11-23 22:47:20'),
(2, 'DEMO-PEND-0002', 1, '9930000000000026', 'Wati Nugroho', 'P', 'Sidoarjo', '1969-12-03', 'Islam', 'Sarjana (S1)', 'Guru', 'Kawin', 'Istri/Suami', '04', '03', 'Dusun C', 1, 'verified', '2026-11-22 22:54:20', 2, NULL, NULL, '2026-11-24 22:54:20', '2026-11-22 22:40:20'),
(3, 'DEMO-PEND-0003', 1, '9930000000000039', 'Putri Lestari', 'P', NULL, '2009-01-25', 'Islam', 'SMA/Sederajat', 'Pelajar/Mahasiswa', 'Belum Kawin', 'Anak', '04', '03', 'Dusun C', 1, 'verified', '2026-11-21 22:54:20', 2, NULL, NULL, '2026-11-24 22:54:20', '2026-11-21 22:33:20'),
(4, 'DEMO-PEND-0004', 2, '9930000000000052', 'Rini Utami', 'P', 'Surabaya', '1994-08-02', 'Islam', 'Pascasarjana (S2)', 'PNS', 'Kawin', 'Kepala Keluarga', '04', '01', 'Dusun A', 1, 'verified', '2026-11-20 22:54:20', 2, NULL, NULL, '2026-11-24 22:54:20', '2026-11-20 22:26:20'),
(5, 'DEMO-PEND-0005', 3, '9930000000000065', 'Dedi Pratama', 'L', 'Sidoarjo', '1967-08-12', 'Islam', 'SMA/Sederajat', NULL, 'Kawin', 'Kepala Keluarga', '03', '02', 'Dusun B', 1, 'verified', '2026-11-19 22:54:20', 2, NULL, NULL, '2026-11-24 22:54:20', '2026-11-19 22:19:20'),
(6, 'DEMO-PEND-0006', 3, '9930000000000078', 'Sri Aminah', 'P', 'Sidoarjo', '1971-03-20', 'Islam', 'SMA/Sederajat', 'PNS', 'Kawin', 'Istri/Suami', '03', '02', 'Dusun B', 1, 'verified', '2026-11-18 22:54:20', 2, NULL, NULL, '2026-11-24 22:54:20', '2026-11-18 22:12:20'),
(7, 'DEMO-PEND-0007', 3, '9930000000000091', 'Devi Firmansyah', 'P', 'Sidoarjo', '2018-11-17', 'Hindu', 'SD/Sederajat', 'Pelajar/Mahasiswa', 'Belum Kawin', 'Anak', '03', '02', 'Dusun B', 1, 'needs_verification', NULL, NULL, NULL, NULL, '2026-11-24 22:54:20', '2026-11-17 22:05:20'),
(8, 'DEMO-PEND-0008', 4, '9930000000000104', 'Wahyu Pratama', 'L', 'Sidoarjo', '1989-03-29', 'Islam', 'SMA/Sederajat', 'Buruh Pabrik', 'Kawin', 'Kepala Keluarga', '02', '03', 'Dusun C', 1, 'needs_verification', NULL, NULL, NULL, NULL, '2026-11-24 22:54:20', '2026-11-16 21:58:20'),
(9, 'DEMO-PEND-0009', 4, '9930000000000117', 'Fitri Saputra', 'P', 'Sidoarjo', '1995-02-11', 'Islam', 'Diploma (D1-D3)', 'PNS', 'Kawin', 'Istri/Suami', '02', '03', 'Dusun C', 1, 'needs_verification', NULL, NULL, NULL, NULL, '2026-11-24 22:54:20', '2026-11-15 21:51:20'),
(10, 'DEMO-PEND-0010', 4, '9930000000000130', 'Maya Utami', 'P', 'Sidoarjo', '2015-06-07', 'Islam', 'SD/Sederajat', 'Pelajar/Mahasiswa', 'Belum Kawin', 'Anak', '02', '03', 'Dusun C', 1, 'verified', '2026-11-14 22:54:21', 2, NULL, NULL, '2026-11-24 22:54:20', '2026-11-14 21:44:21'),
(11, 'DEMO-PEND-0011', 4, '9930000000000143', 'Imam Permana', 'L', 'Sidoarjo', '2012-12-27', 'Islam', 'SMP/Sederajat', 'Pelajar/Mahasiswa', 'Belum Kawin', 'Anak', '02', '03', 'Dusun C', 1, 'verified', '2026-11-13 22:54:21', 2, NULL, NULL, '2026-11-24 22:54:20', '2026-11-13 21:37:21'),
(12, 'DEMO-PEND-0012', 4, '9930000000000156', 'Wati Wibowo', 'P', 'Sidoarjo', '2024-05-11', 'Islam', 'Belum Sekolah', 'Belum/Tidak Bekerja', 'Belum Kawin', 'Anak', '02', '03', 'Dusun C', 1, 'verified', '2026-11-12 22:54:21', 2, NULL, NULL, '2026-11-24 22:54:20', '2026-11-12 21:30:21'),
(13, 'DEMO-PEND-0013', 5, '9930000000000169', 'Slamet Pratama', 'L', 'Sidoarjo', '1973-05-17', 'Islam', 'SMA/Sederajat', 'Buruh Pabrik', 'Kawin', 'Kepala Keluarga', '02', '01', 'Dusun A', 1, 'verified', '2026-11-11 22:54:21', 2, NULL, NULL, '2026-11-24 22:54:20', '2026-11-11 21:23:21'),
(14, 'DEMO-PEND-0014', 6, '9930000000000182', 'Hendra Firmansyah', 'L', 'Sidoarjo', '1973-01-27', 'Islam', 'SD/Sederajat', 'Buruh Harian Lepas', 'Kawin', 'Kepala Keluarga', '04', '02', 'Dusun B', 1, 'verified', '2026-11-10 22:54:21', 2, NULL, NULL, '2026-11-24 22:54:20', '2026-11-10 21:16:21'),
(15, 'DEMO-PEND-0015', 6, '9930000000000195', 'Wati Rahayu', 'P', 'Sidoarjo', '1970-05-14', 'Islam', 'SMA/Sederajat', 'Mengurus Rumah Tangga', 'Kawin', 'Istri/Suami', '04', '02', 'Dusun B', 1, 'verified', '2026-11-09 22:54:21', 2, NULL, NULL, '2026-11-24 22:54:20', '2026-11-09 21:09:21'),
(16, 'DEMO-PEND-0016', 6, '9930000000000208', 'Rini Wijaya', 'P', 'Surabaya', '2022-05-27', 'Islam', 'Belum Sekolah', 'Belum/Tidak Bekerja', 'Belum Kawin', 'Anak', '04', '02', 'Dusun B', 1, 'verified', '2026-11-08 22:54:21', 2, NULL, NULL, '2026-11-24 22:54:20', '2026-11-08 21:02:21'),
(17, 'DEMO-PEND-0017', 6, '9930000000000221', 'Putri Lestari', 'P', 'Sidoarjo', '2020-03-05', 'Islam', 'SD/Sederajat', 'Belum/Tidak Bekerja', 'Belum Kawin', 'Anak', '04', '02', 'Dusun B', 1, 'needs_verification', NULL, NULL, NULL, NULL, '2026-11-24 22:54:20', '2026-11-07 20:55:21'),
(18, 'DEMO-PEND-0018', 6, '9930000000000234', 'Arif Handayani', 'L', 'Sidoarjo', '1998-05-29', 'Islam', 'SMA/Sederajat', 'Wiraswasta', 'Belum Kawin', 'Anak', '04', '02', 'Dusun B', 1, 'needs_verification', NULL, NULL, NULL, NULL, '2026-11-24 22:54:20', '2026-11-06 20:48:21'),
(19, 'DEMO-PEND-0019', 6, '9930000000000247', 'Eko Permana', 'L', 'Sidoarjo', '1946-09-24', 'Islam', 'Sarjana (S1)', 'Belum/Tidak Bekerja', 'Cerai Mati', 'Orang Tua', '04', '02', 'Dusun B', 1, 'needs_verification', NULL, NULL, NULL, NULL, '2026-11-24 22:54:20', '2026-11-05 20:41:21'),
(20, 'DEMO-PEND-0020', 7, '9930000000000260', 'Fajar Kurniawan', 'L', 'Sidoarjo', '1972-01-28', 'Islam', 'Diploma (D1-D3)', 'Guru', 'Kawin', 'Kepala Keluarga', '02', '01', 'Dusun A', 1, 'verified', '2026-11-04 22:54:21', 2, NULL, NULL, '2026-11-24 22:54:20', '2026-11-04 20:34:21'),
(21, 'DEMO-PEND-0021', 7, '9930000000000273', 'Ayu Susanto', 'P', 'Sidoarjo', '1973-06-22', 'Islam', 'SD/Sederajat', NULL, 'Kawin', 'Istri/Suami', '02', '01', 'Dusun A', 1, 'verified', '2026-11-03 22:54:21', 2, NULL, NULL, '2026-11-24 22:54:20', '2026-11-03 20:27:21'),
(22, 'DEMO-PEND-0022', 7, '9930000000000286', 'Dimas Wibowo', 'L', 'Sidoarjo', '2007-07-16', 'Islam', 'Sarjana (S1)', 'Pelajar/Mahasiswa', 'Belum Kawin', 'Anak', '02', '01', 'Dusun A', 1, 'verified', '2026-11-02 22:54:21', 2, NULL, NULL, '2026-11-24 22:54:20', '2026-11-02 20:20:21'),
(23, 'DEMO-PEND-0023', 8, '9930000000000299', 'Wahyu Aminah', 'L', 'Surabaya', '1998-10-06', 'Islam', 'SD/Sederajat', 'Pedagang', 'Kawin', 'Kepala Keluarga', '02', '03', 'Dusun C', 1, 'verified', '2026-11-01 22:54:21', 2, NULL, NULL, '2026-11-24 22:54:20', '2026-11-01 20:13:21'),
(24, 'DEMO-PEND-0024', 8, '9930000000000312', 'Lina Wijaya', 'P', 'Surabaya', '1995-10-26', 'Islam', 'SMP/Sederajat', 'PNS', 'Kawin', 'Istri/Suami', '02', '03', 'Dusun C', 1, 'verified', '2026-10-31 22:54:21', 2, NULL, NULL, '2026-11-24 22:54:20', '2026-10-31 20:06:21'),
(25, 'DEMO-PEND-0025', 8, '9930000000000325', 'Sari Lestari', 'P', 'Sidoarjo', '2022-07-26', 'Kristen', 'Belum Sekolah', 'Belum/Tidak Bekerja', 'Belum Kawin', 'Anak', '02', '03', 'Dusun C', 1, 'verified', '2026-10-30 22:54:21', 2, NULL, NULL, '2026-11-24 22:54:20', '2026-10-30 19:59:21'),
(26, 'DEMO-PEND-0026', 8, '9930000000000338', 'Agus Handayani', 'L', NULL, '2026-10-29', 'Islam', 'Belum Sekolah', 'Belum/Tidak Bekerja', 'Belum Kawin', 'Anak', '02', '03', 'Dusun C', 1, 'verified', '2026-10-29 22:54:21', 2, NULL, NULL, '2026-11-24 22:54:20', '2026-10-29 19:52:21'),
(27, 'DEMO-PEND-0027', 9, '9930000000000351', 'Slamet Pratama', 'L', 'Sidoarjo', '1971-02-27', 'Islam', 'Diploma (D1-D3)', 'Karyawan Swasta', 'Kawin', 'Kepala Keluarga', '03', '03', 'Dusun C', 1, 'needs_verification', NULL, NULL, NULL, NULL, '2026-11-24 22:54:20', '2026-10-28 19:45:21'),
(28, 'DEMO-PEND-0028', 10, '9930000000000364', 'Hadi Firmansyah', 'L', 'Sidoarjo', '1985-08-06', 'Islam', 'Tidak Tamat SD', 'Buruh Harian Lepas', 'Kawin', 'Kepala Keluarga', '03', '02', 'Dusun B', 1, 'needs_verification', NULL, NULL, NULL, NULL, '2026-11-24 22:54:20', '2026-10-27 19:38:21'),
(29, 'DEMO-PEND-0029', 10, '9930000000000377', 'Ratna Setiawan', 'P', 'Sidoarjo', '1984-06-04', 'Islam', 'Sarjana (S1)', 'Mengurus Rumah Tangga', 'Kawin', 'Istri/Suami', '03', '02', 'Dusun B', 1, 'needs_verification', NULL, NULL, NULL, NULL, '2026-11-24 22:54:20', '2026-10-26 19:31:21'),
(30, 'DEMO-PEND-0030', 10, '9930000000000390', 'Rizky Susanto', 'L', 'Sidoarjo', '2009-08-20', 'Islam', 'SMA/Sederajat', 'Pelajar/Mahasiswa', 'Belum Kawin', 'Anak', '03', '02', 'Dusun B', 1, 'verified', '2026-11-24 22:54:21', 2, NULL, NULL, '2026-11-24 22:54:20', '2026-10-25 19:24:21'),
(31, 'DEMO-PEND-0031', 10, '9930000000000403', 'Wati Susanto', 'P', 'Sidoarjo', '2024-12-29', 'Islam', 'Belum Sekolah', 'Belum/Tidak Bekerja', 'Belum Kawin', 'Anak', '03', '02', 'Dusun B', 1, 'verified', '2026-11-23 22:54:21', 2, NULL, NULL, '2026-11-24 22:54:20', '2026-10-24 19:17:21'),
(32, 'DEMO-PEND-0032', 10, '9930000000000416', 'Hendra Firmansyah', 'L', 'Surabaya', '2017-04-27', 'Islam', 'SD/Sederajat', 'Pelajar/Mahasiswa', 'Belum Kawin', 'Anak', '03', '02', 'Dusun B', 1, 'verified', '2026-11-22 22:54:21', 2, NULL, NULL, '2026-11-24 22:54:20', '2026-10-23 19:10:21'),
(33, 'DEMO-PEND-0033', 11, '9930000000000429', 'Dedi Handayani', 'L', 'Sidoarjo', '1970-06-13', 'Islam', 'SMA/Sederajat', 'Wiraswasta', 'Kawin', 'Kepala Keluarga', '03', '01', 'Dusun A', 1, 'verified', '2026-11-21 22:54:21', 2, NULL, NULL, '2026-11-24 22:54:20', '2026-10-22 19:03:21'),
(34, 'DEMO-PEND-0034', 11, '9930000000000442', 'Putri Handayani', 'P', 'Sidoarjo', '1969-04-21', 'Islam', 'SMA/Sederajat', 'Wiraswasta', 'Kawin', 'Istri/Suami', '03', '01', 'Dusun A', 1, 'verified', '2026-11-20 22:54:21', 2, NULL, NULL, '2026-11-24 22:54:20', '2026-10-21 18:56:21'),
(35, 'DEMO-PEND-0035', 11, '9930000000000455', 'Ratna Santoso', 'P', 'Sidoarjo', '2020-11-30', 'Islam', 'Belum Sekolah', 'Belum/Tidak Bekerja', 'Belum Kawin', 'Anak', '03', '01', 'Dusun A', 1, 'verified', '2026-11-19 22:54:21', 2, NULL, NULL, '2026-11-24 22:54:20', '2026-10-20 18:49:21'),
(36, 'DEMO-PEND-0036', 11, '9930000000000468', 'Rizky Wibowo', 'L', 'Sidoarjo', '2003-10-04', 'Islam', 'Pascasarjana (S2)', 'Petani', 'Belum Kawin', 'Anak', '03', '01', 'Dusun A', 1, 'verified', '2026-11-18 22:54:21', 2, NULL, NULL, '2026-11-24 22:54:20', '2026-10-19 18:42:21'),
(37, 'DEMO-PEND-0037', 12, '9930000000000481', 'Dimas Firmansyah', 'L', 'Sidoarjo', '1969-11-09', 'Islam', 'Diploma (D1-D3)', NULL, 'Kawin', 'Kepala Keluarga', '01', '03', 'Dusun C', 1, 'needs_verification', NULL, NULL, NULL, NULL, '2026-11-24 22:54:20', '2026-10-18 18:35:21'),
(38, 'DEMO-PEND-0038', 13, '9930000000000494', 'Bayu Handayani', 'L', 'Sidoarjo', '1984-07-22', 'Islam', 'SMP/Sederajat', 'Guru', 'Kawin', 'Kepala Keluarga', '01', '02', 'Dusun B', 1, 'needs_verification', NULL, NULL, NULL, NULL, '2026-11-24 22:54:20', '2026-10-17 18:28:21'),
(39, 'DEMO-PEND-0039', 13, '9930000000000507', 'Nur Kurniawan', 'P', 'Sidoarjo', '1982-12-25', 'Islam', 'SMA/Sederajat', 'Wiraswasta', 'Kawin', 'Istri/Suami', '01', '02', 'Dusun B', 1, 'needs_verification', NULL, NULL, NULL, NULL, '2026-11-24 22:54:20', '2026-10-16 18:21:21'),
(40, 'DEMO-PEND-0040', 13, '9930000000000520', 'Maya Utami', 'P', 'Sidoarjo', '2018-01-26', 'Katolik', 'SD/Sederajat', 'Pelajar/Mahasiswa', 'Belum Kawin', 'Anak', '01', '02', 'Dusun B', 1, 'verified', '2026-11-14 22:54:21', 2, NULL, NULL, '2026-11-24 22:54:20', '2026-10-15 18:14:21'),
(41, 'DEMO-PEND-0041', 13, '9930000000000533', 'Agus Aminah', 'L', 'Sidoarjo', '2006-08-29', 'Islam', 'SMA/Sederajat', 'Pelajar/Mahasiswa', 'Belum Kawin', 'Anak', '01', '02', 'Dusun B', 1, 'verified', '2026-11-13 22:54:21', 2, NULL, NULL, '2026-11-24 22:54:20', '2026-10-14 18:07:21'),
(42, 'DEMO-PEND-0042', 14, '9930000000000546', 'Siti Permana', 'P', 'Sidoarjo', '1971-12-28', 'Islam', 'SMP/Sederajat', 'Buruh Pabrik', 'Kawin', 'Kepala Keluarga', '01', '03', 'Dusun C', 1, 'verified', '2026-11-12 22:54:21', 2, NULL, NULL, '2026-11-24 22:54:20', '2026-10-13 18:00:21'),
(43, 'DEMO-PEND-0043', 14, '9930000000000559', 'Teguh Rahayu', 'L', 'Sidoarjo', '1973-08-05', 'Islam', 'SD/Sederajat', 'Petani', 'Kawin', 'Istri/Suami', '01', '03', 'Dusun C', 1, 'verified', '2026-11-11 22:54:21', 2, NULL, NULL, '2026-11-24 22:54:20', '2026-10-12 17:53:21'),
(44, 'DEMO-PEND-0044', 14, '9930000000000572', 'Rudi Aminah', 'L', 'Sidoarjo', '2018-08-20', 'Islam', 'SD/Sederajat', 'Pelajar/Mahasiswa', 'Belum Kawin', 'Anak', '01', '03', 'Dusun C', 1, 'verified', '2026-11-10 22:54:21', 2, NULL, NULL, '2026-11-24 22:54:20', '2026-10-11 17:46:21'),
(45, 'DEMO-PEND-0045', 14, '9930000000000585', 'Lina Aminah', 'P', 'Sidoarjo', '1999-11-08', 'Islam', 'Pascasarjana (S2)', 'Mengurus Rumah Tangga', 'Belum Kawin', 'Anak', '01', '03', 'Dusun C', 1, 'verified', '2026-11-09 22:54:21', 2, NULL, NULL, '2026-11-24 22:54:20', '2026-11-24 17:39:21'),
(46, 'DEMO-PEND-0046', 14, '9930000000000598', 'Nur Utami', 'P', 'Sidoarjo', '2013-10-10', 'Islam', 'SMP/Sederajat', 'Pelajar/Mahasiswa', 'Belum Kawin', 'Anak', '01', '03', 'Dusun C', 1, 'verified', '2026-11-08 22:54:21', 2, NULL, NULL, '2026-11-24 22:54:20', '2026-11-23 17:32:21'),
(47, 'DEMO-PEND-0047', 15, '9930000000000611', 'Rudi Handayani', 'L', 'Sidoarjo', '1968-09-11', 'Islam', 'Sarjana (S1)', 'Pedagang', 'Kawin', 'Kepala Keluarga', '01', '03', 'Dusun C', 1, 'needs_verification', NULL, NULL, NULL, NULL, '2026-11-24 22:54:20', '2026-11-22 17:25:21'),
(48, 'DEMO-PEND-0048', 16, '9930000000000624', 'Bambang Hidayat', 'L', 'Surabaya', '1985-06-15', 'Islam', 'Pascasarjana (S2)', 'Buruh Harian Lepas', 'Kawin', 'Kepala Keluarga', '01', '01', 'Dusun A', 1, 'needs_verification', NULL, NULL, NULL, NULL, '2026-11-24 22:54:20', '2026-11-21 17:18:21'),
(49, 'DEMO-PEND-0049', 16, '9930000000000637', 'Lestari Wijaya', 'P', NULL, '1987-03-31', 'Islam', 'Tidak Tamat SD', 'Buruh Pabrik', 'Kawin', 'Istri/Suami', '01', '01', 'Dusun A', 1, 'needs_verification', NULL, NULL, NULL, NULL, '2026-11-24 22:54:20', '2026-11-20 17:11:21'),
(50, 'DEMO-PEND-0050', 16, '9930000000000650', 'Fajar Purnomo', 'L', 'Sidoarjo', '2014-08-14', 'Kristen', 'SD/Sederajat', 'Pelajar/Mahasiswa', 'Belum Kawin', 'Anak', '01', '01', 'Dusun A', 1, 'verified', '2026-11-04 22:54:21', 2, NULL, NULL, '2026-11-24 22:54:20', '2026-11-19 17:04:21'),
(51, 'DEMO-PEND-0051', 16, '9930000000000663', 'Sari Wibowo', 'P', 'Sidoarjo', '2022-09-20', 'Islam', 'Belum Sekolah', 'Belum/Tidak Bekerja', 'Belum Kawin', 'Anak', '01', '01', 'Dusun A', 1, 'verified', '2026-11-03 22:54:21', 2, NULL, NULL, '2026-11-24 22:54:20', '2026-11-18 16:57:21'),
(52, 'DEMO-PEND-0052', 17, '9930000000000676', 'Eko Purnomo', 'L', 'Sidoarjo', '1983-09-01', 'Islam', 'SD/Sederajat', 'Buruh Harian Lepas', 'Kawin', 'Kepala Keluarga', '04', '03', 'Dusun C', 1, 'verified', '2026-11-02 22:54:21', 2, NULL, NULL, '2026-11-24 22:54:20', '2026-11-17 16:50:21'),
(53, 'DEMO-PEND-0053', 17, '9930000000000689', 'Nur Handayani', 'P', 'Sidoarjo', '1982-07-04', 'Islam', 'Pascasarjana (S2)', NULL, 'Kawin', 'Istri/Suami', '04', '03', 'Dusun C', 1, 'verified', '2026-11-01 22:54:21', 2, NULL, NULL, '2026-11-24 22:54:20', '2026-11-16 16:43:21'),
(54, 'DEMO-PEND-0054', 18, '9930000000000702', 'Eko Santoso', 'L', 'Sidoarjo', '1982-07-17', 'Islam', 'SMA/Sederajat', 'Wiraswasta', 'Kawin', 'Kepala Keluarga', '01', '02', 'Dusun B', 1, 'verified', '2026-10-31 22:54:21', 2, NULL, NULL, '2026-11-24 22:54:20', '2026-11-15 16:36:21'),
(55, 'DEMO-PEND-0055', 18, '9930000000000715', 'Siti Santoso', 'P', 'Sidoarjo', '1987-03-26', 'Islam', 'Diploma (D1-D3)', 'PNS', 'Kawin', 'Istri/Suami', '01', '02', 'Dusun B', 1, 'verified', '2026-10-30 22:54:21', 2, NULL, NULL, '2026-11-24 22:54:20', '2026-11-14 16:29:21'),
(56, 'DEMO-PEND-0056', 19, '9930000000000728', 'Bambang Rahayu', 'L', 'Sidoarjo', '1957-12-09', 'Islam', 'Sarjana (S1)', 'Petani', 'Kawin', 'Kepala Keluarga', '03', '03', 'Dusun C', 1, 'verified', '2026-10-29 22:54:21', 2, NULL, NULL, '2026-11-24 22:54:20', '2026-11-13 16:22:21'),
(57, 'DEMO-PEND-0057', 19, '9930000000000741', 'Siti Rahayu', 'P', 'Sidoarjo', '1961-07-08', 'Islam', 'SMA/Sederajat', 'Petani', 'Kawin', 'Istri/Suami', '03', '03', 'Dusun C', 1, 'needs_verification', NULL, NULL, NULL, NULL, '2026-11-24 22:54:20', '2026-11-12 16:15:21'),
(58, 'DEMO-PEND-0058', 19, '9930000000000754', 'Budi Purnomo', 'L', 'Sidoarjo', '2013-06-08', 'Islam', 'SMP/Sederajat', 'Pelajar/Mahasiswa', 'Belum Kawin', 'Anak', '03', '03', 'Dusun C', 1, 'needs_verification', NULL, NULL, NULL, NULL, '2026-11-24 22:54:20', '2026-11-11 16:08:21'),
(59, 'DEMO-PEND-0059', 19, '9930000000000767', 'Sari Santoso', 'P', 'Surabaya', '2016-07-08', 'Islam', 'SD/Sederajat', 'Pelajar/Mahasiswa', 'Belum Kawin', 'Anak', '03', '03', 'Dusun C', 1, 'needs_verification', NULL, NULL, NULL, NULL, '2026-11-24 22:54:20', '2026-11-10 16:01:21'),
(60, 'DEMO-PEND-0060', 19, '9930000000000780', 'Nur Aminah', 'P', 'Surabaya', '2014-06-11', 'Islam', 'SD/Sederajat', 'Pelajar/Mahasiswa', 'Belum Kawin', 'Anak', '03', '03', 'Dusun C', 1, 'verified', '2026-11-24 22:54:21', 2, NULL, NULL, '2026-11-24 22:54:20', '2026-11-09 15:54:21'),
(61, 'DEMO-PEND-0061', 20, '9930000000000793', 'Arif Rahayu', 'L', 'Surabaya', '1981-11-12', 'Islam', 'Sarjana (S1)', 'Buruh Pabrik', 'Kawin', 'Kepala Keluarga', '03', '03', 'Dusun C', 1, 'verified', '2026-11-23 22:54:21', 2, NULL, NULL, '2026-11-24 22:54:20', '2026-11-08 15:47:21'),
(62, 'DEMO-PEND-0062', 20, '9930000000000806', 'Dewi Saputra', 'P', 'Sidoarjo', '1986-08-28', 'Islam', 'Pascasarjana (S2)', 'Wiraswasta', 'Kawin', 'Istri/Suami', '03', '03', 'Dusun C', 1, 'verified', '2026-11-22 22:54:21', 2, NULL, NULL, '2026-11-24 22:54:20', '2026-11-07 15:40:21'),
(63, 'DEMO-PEND-0063', 21, '9930000000000819', 'Lina Wibowo', 'P', 'Surabaya', '1961-10-27', 'Islam', 'SMP/Sederajat', 'Petani', 'Kawin', 'Kepala Keluarga', '03', '01', 'Dusun A', 1, 'verified', '2026-11-21 22:54:21', 2, NULL, NULL, '2026-11-24 22:54:20', '2026-11-06 15:33:21'),
(64, 'DEMO-PEND-0064', 21, '9930000000000832', 'Joko Santoso', 'L', 'Sidoarjo', '1963-09-24', 'Islam', 'Tidak Tamat SD', 'Belum/Tidak Bekerja', 'Kawin', 'Istri/Suami', '03', '01', 'Dusun A', 1, 'verified', '2026-11-20 22:54:21', 2, NULL, NULL, '2026-11-24 22:54:20', '2026-11-05 15:26:21'),
(65, 'DEMO-PEND-0065', 22, '9930000000000845', 'Siti Saputra', 'P', 'Sidoarjo', '1999-09-29', 'Islam', 'Sarjana (S1)', 'Buruh Pabrik', 'Kawin', 'Kepala Keluarga', '02', '01', 'Dusun A', 1, 'verified', '2026-11-19 22:54:21', 2, NULL, NULL, '2026-11-24 22:54:20', '2026-11-04 15:19:21'),
(66, 'DEMO-PEND-0066', 22, '9930000000000858', 'Yusuf Utami', 'L', 'Sidoarjo', '2004-03-26', 'Islam', 'SMA/Sederajat', 'Petani', 'Kawin', 'Istri/Suami', '02', '01', 'Dusun A', 1, 'verified', '2026-11-18 22:54:21', 2, NULL, NULL, '2026-11-24 22:54:20', '2026-11-03 15:12:21'),
(67, 'DEMO-PEND-0067', 22, '9930000000000871', 'Dewi Rahayu', 'P', 'Sidoarjo', '2022-08-24', 'Hindu', 'Belum Sekolah', 'Belum/Tidak Bekerja', 'Belum Kawin', 'Anak', '02', '01', 'Dusun A', 1, 'needs_verification', NULL, NULL, NULL, NULL, '2026-11-24 22:54:20', '2026-11-02 15:05:21'),
(68, 'DEMO-PEND-0068', 22, '9930000000000884', 'Dimas Lestari', 'L', 'Sidoarjo', '2023-08-24', 'Islam', 'Belum Sekolah', 'Belum/Tidak Bekerja', 'Belum Kawin', 'Anak', '02', '01', 'Dusun A', 1, 'needs_verification', NULL, NULL, NULL, NULL, '2026-11-24 22:54:20', '2026-11-01 14:58:21'),
(69, 'DEMO-PEND-0069', 23, '9930000000000897', 'Sri Purnomo', 'P', 'Sidoarjo', '1983-10-02', 'Islam', 'Sarjana (S1)', NULL, 'Kawin', 'Kepala Keluarga', '01', '03', 'Dusun C', 1, 'needs_verification', NULL, NULL, NULL, NULL, '2026-11-24 22:54:20', '2026-10-31 14:51:21'),
(70, 'DEMO-PEND-0070', 23, '9930000000000910', 'Imam Firmansyah', 'L', 'Sidoarjo', '1981-09-02', 'Islam', 'SD/Sederajat', 'Guru', 'Kawin', 'Istri/Suami', '01', '03', 'Dusun C', 1, 'verified', '2026-11-14 22:54:21', 2, NULL, NULL, '2026-11-24 22:54:20', '2026-10-30 14:44:21'),
(71, 'DEMO-PEND-0071', 23, '9930000000000923', 'Rudi Rahayu', 'L', 'Sidoarjo', '2025-01-09', 'Islam', 'Belum Sekolah', 'Belum/Tidak Bekerja', 'Belum Kawin', 'Anak', '01', '03', 'Dusun C', 1, 'verified', '2026-11-13 22:54:21', 2, NULL, NULL, '2026-11-24 22:54:20', '2026-10-29 14:37:21'),
(72, 'DEMO-PEND-0072', 24, '9930000000000936', 'Bayu Purnomo', 'L', NULL, '1992-04-30', 'Islam', 'Sarjana (S1)', 'Karyawan Swasta', 'Kawin', 'Kepala Keluarga', '01', '02', 'Dusun B', 1, 'verified', '2026-11-12 22:54:21', 2, NULL, NULL, '2026-11-24 22:54:20', '2026-10-28 14:30:21'),
(73, 'DEMO-PEND-0073', 24, '9930000000000949', 'Maya Permana', 'P', 'Sidoarjo', '1991-01-05', 'Islam', 'Diploma (D1-D3)', 'Mengurus Rumah Tangga', 'Kawin', 'Istri/Suami', '01', '02', 'Dusun B', 1, 'verified', '2026-11-11 22:54:21', 2, NULL, NULL, '2026-11-24 22:54:20', '2026-10-27 14:23:21'),
(74, 'DEMO-PEND-0074', 24, '9930000000000962', 'Andi Handayani', 'L', 'Surabaya', '2016-03-19', 'Islam', 'SD/Sederajat', 'Pelajar/Mahasiswa', 'Belum Kawin', 'Anak', '01', '02', 'Dusun B', 1, 'verified', '2026-11-10 22:54:21', 2, NULL, NULL, '2026-11-24 22:54:20', '2026-10-26 14:16:21'),
(75, 'DEMO-PEND-0075', 24, '9930000000000975', 'Fitri Kurniawan', 'P', 'Sidoarjo', '2019-04-30', 'Kristen', 'SD/Sederajat', 'Pelajar/Mahasiswa', 'Belum Kawin', 'Anak', '01', '02', 'Dusun B', 1, 'verified', '2026-11-09 22:54:21', 2, NULL, NULL, '2026-11-24 22:54:20', '2026-10-25 14:09:21'),
(76, 'DEMO-PEND-0076', 24, '9930000000000988', 'Ratna Santoso', 'P', 'Sidoarjo', '1965-11-14', 'Islam', 'Sarjana (S1)', 'Karyawan Swasta', 'Cerai Mati', 'Orang Tua', '01', '02', 'Dusun B', 1, 'verified', '2026-11-08 22:54:21', 2, NULL, NULL, '2026-11-24 22:54:20', '2026-10-24 14:02:21'),
(77, 'DEMO-PEND-0077', 25, '9930000000001001', 'Hendra Susanto', 'L', 'Sidoarjo', '1964-03-27', 'Islam', 'SMA/Sederajat', 'Belum/Tidak Bekerja', 'Kawin', 'Kepala Keluarga', '04', '03', 'Dusun C', 1, 'needs_verification', NULL, NULL, NULL, NULL, '2026-11-24 22:54:20', '2026-10-23 13:55:21'),
(78, 'DEMO-PEND-0078', 26, '9930000000001014', 'Bambang Purnomo', 'L', 'Sidoarjo', '1962-03-14', 'Islam', 'Sarjana (S1)', 'Petani', 'Kawin', 'Kepala Keluarga', '01', '03', 'Dusun C', 1, 'needs_verification', NULL, NULL, NULL, NULL, '2026-11-24 22:54:20', '2026-10-22 13:48:21'),
(79, 'DEMO-PEND-0079', 27, '9930000000001027', 'Siti Wibowo', 'P', 'Sidoarjo', '1975-07-29', 'Islam', 'Sarjana (S1)', 'Karyawan Swasta', 'Kawin', 'Kepala Keluarga', '03', '02', 'Dusun B', 1, 'needs_verification', NULL, NULL, NULL, NULL, '2026-11-24 22:54:20', '2026-10-21 13:41:21'),
(80, 'DEMO-PEND-0080', 27, '9930000000001040', 'Novi Pratama', 'P', 'Sidoarjo', '1948-07-29', 'Katolik', 'Sarjana (S1)', 'Belum/Tidak Bekerja', 'Cerai Mati', 'Orang Tua', '03', '02', 'Dusun B', 1, 'verified', '2026-11-04 22:54:21', 2, NULL, NULL, '2026-11-24 22:54:20', '2026-10-20 13:34:21'),
(81, 'DEMO-PEND-0081', 28, '9930000000001053', 'Rudi Rahayu', 'L', 'Sidoarjo', '1977-10-12', 'Islam', 'Pascasarjana (S2)', 'Karyawan Swasta', 'Kawin', 'Kepala Keluarga', '01', '03', 'Dusun C', 1, 'verified', '2026-11-03 22:54:21', 2, NULL, NULL, '2026-11-24 22:54:20', '2026-10-19 13:27:21'),
(82, 'DEMO-PEND-0082', 28, '9930000000001066', 'Lina Pratama', 'P', 'Sidoarjo', '1982-06-04', 'Islam', 'SD/Sederajat', 'Pedagang', 'Kawin', 'Istri/Suami', '01', '03', 'Dusun C', 1, 'verified', '2026-11-02 22:54:21', 2, NULL, NULL, '2026-11-24 22:54:20', '2026-10-18 13:20:21'),
(83, 'DEMO-PEND-0083', 29, '9930000000001079', 'Fajar Susanto', 'L', 'Sidoarjo', '1972-05-07', 'Islam', 'Pascasarjana (S2)', 'Karyawan Swasta', 'Kawin', 'Kepala Keluarga', '03', '02', 'Dusun B', 1, 'verified', '2026-11-01 22:54:21', 2, NULL, NULL, '2026-11-24 22:54:20', '2026-10-17 13:13:21'),
(84, 'DEMO-PEND-0084', 29, '9930000000001092', 'Maya Handayani', 'P', 'Surabaya', '1976-04-05', 'Islam', 'Sarjana (S1)', 'Wiraswasta', 'Kawin', 'Istri/Suami', '03', '02', 'Dusun B', 1, 'verified', '2026-10-31 22:54:21', 2, NULL, NULL, '2026-11-24 22:54:20', '2026-10-16 13:06:21'),
(85, 'DEMO-PEND-0085', 29, '9930000000001105', 'Wahyu Utami', 'L', 'Sidoarjo', '2000-01-10', 'Islam', 'SMA/Sederajat', NULL, 'Belum Kawin', 'Anak', '03', '02', 'Dusun B', 1, 'verified', '2026-10-30 22:54:21', 2, NULL, NULL, '2026-11-24 22:54:20', '2026-10-15 12:59:21'),
(86, 'DEMO-PEND-0086', 29, '9930000000001118', 'Wati Kurniawan', 'P', 'Surabaya', '1999-03-20', 'Islam', 'Sarjana (S1)', 'Wiraswasta', 'Belum Kawin', 'Anak', '03', '02', 'Dusun B', 1, 'verified', '2026-10-29 22:54:21', 2, NULL, NULL, '2026-11-24 22:54:20', '2026-10-14 22:52:21'),
(87, 'DEMO-PEND-0087', 30, '9930000000001131', 'Siti Utami', 'P', 'Sidoarjo', '1978-12-01', 'Islam', 'SMA/Sederajat', 'Guru', 'Kawin', 'Kepala Keluarga', '04', '03', 'Dusun C', 1, 'needs_verification', NULL, NULL, NULL, NULL, '2026-11-24 22:54:20', '2026-10-13 22:45:21'),
(88, 'DEMO-PEND-0088', 30, '9930000000001144', 'Wahyu Aminah', 'L', 'Sidoarjo', '1982-01-04', 'Islam', 'Diploma (D1-D3)', 'Buruh Harian Lepas', 'Kawin', 'Istri/Suami', '04', '03', 'Dusun C', 1, 'needs_verification', NULL, NULL, NULL, NULL, '2026-11-24 22:54:20', '2026-10-12 22:38:21'),
(89, 'DEMO-PEND-0089', 30, '9930000000001157', 'Sari Wijaya', 'P', 'Sidoarjo', '2015-03-18', 'Islam', 'SD/Sederajat', 'Pelajar/Mahasiswa', 'Belum Kawin', 'Anak', '04', '03', 'Dusun C', 1, 'needs_verification', NULL, NULL, NULL, NULL, '2026-11-24 22:54:20', '2026-10-11 22:31:21'),
(90, 'DEMO-PEND-0090', 31, '9930000000001170', 'Dimas Susanto', 'L', 'Sidoarjo', '1967-05-09', 'Islam', 'SD/Sederajat', 'Sopir', 'Kawin', 'Kepala Keluarga', '02', '03', 'Dusun C', 1, 'verified', '2026-11-24 22:54:21', 2, NULL, NULL, '2026-11-24 22:54:20', '2026-11-24 22:24:21'),
(91, 'DEMO-PEND-0091', 32, '9930000000001183', 'Bayu Permana', 'L', 'Sidoarjo', '1994-09-29', 'Islam', 'SMP/Sederajat', 'Guru', 'Kawin', 'Kepala Keluarga', '01', '03', 'Dusun C', 1, 'verified', '2026-11-23 22:54:21', 2, NULL, NULL, '2026-11-24 22:54:20', '2026-11-23 22:17:21'),
(92, 'DEMO-PEND-0092', 32, '9930000000001196', 'Yuni Kurniawan', 'P', 'Sidoarjo', '1994-04-25', 'Islam', 'Tidak Tamat SD', 'Karyawan Swasta', 'Kawin', 'Istri/Suami', '01', '03', 'Dusun C', 1, 'verified', '2026-11-22 22:54:21', 2, NULL, NULL, '2026-11-24 22:54:20', '2026-11-22 22:10:21'),
(93, 'DEMO-PEND-0093', 32, '9930000000001209', 'Hadi Permana', 'L', 'Sidoarjo', '2020-08-27', 'Islam', 'SD/Sederajat', 'Belum/Tidak Bekerja', 'Belum Kawin', 'Anak', '01', '03', 'Dusun C', 1, 'verified', '2026-11-21 22:54:21', 2, NULL, NULL, '2026-11-24 22:54:20', '2026-11-21 22:03:21'),
(94, 'DEMO-PEND-0094', 32, '9930000000001222', 'Rizky Saputra', 'L', 'Sidoarjo', '1967-09-10', 'Islam', 'SMP/Sederajat', 'Buruh Pabrik', 'Kawin', 'Orang Tua', '01', '03', 'Dusun C', 1, 'verified', '2026-11-20 22:54:21', 2, NULL, NULL, '2026-11-24 22:54:20', '2026-11-20 21:56:21'),
(95, 'DEMO-PEND-0095', 33, '9930000000001235', 'Agus Aminah', 'L', NULL, '1994-10-25', 'Islam', 'Diploma (D1-D3)', 'Buruh Harian Lepas', 'Kawin', 'Kepala Keluarga', '03', '03', 'Dusun C', 1, 'verified', '2026-11-19 22:54:21', 2, NULL, NULL, '2026-11-24 22:54:20', '2026-11-19 21:49:21'),
(96, 'DEMO-PEND-0096', 33, '9930000000001248', 'Rina Santoso', 'P', 'Sidoarjo', '2000-06-10', 'Islam', 'Diploma (D1-D3)', 'Buruh Pabrik', 'Kawin', 'Istri/Suami', '03', '03', 'Dusun C', 1, 'verified', '2026-11-18 22:54:21', 2, NULL, NULL, '2026-11-24 22:54:20', '2026-11-18 21:42:21'),
(97, 'DEMO-PEND-0097', 33, '9930000000001261', 'Novi Rahayu', 'P', 'Sidoarjo', '2018-10-06', 'Islam', 'SD/Sederajat', 'Pelajar/Mahasiswa', 'Belum Kawin', 'Anak', '03', '03', 'Dusun C', 1, 'needs_verification', NULL, NULL, NULL, NULL, '2026-11-24 22:54:20', '2026-11-17 21:35:21'),
(98, 'DEMO-PEND-0098', 33, '9930000000001274', 'Hadi Susanto', 'L', 'Sidoarjo', '1966-11-01', 'Islam', 'Tidak Tamat SD', 'Wiraswasta', 'Cerai Mati', 'Orang Tua', '03', '03', 'Dusun C', 1, 'needs_verification', NULL, NULL, NULL, NULL, '2026-11-24 22:54:20', '2026-11-16 21:28:21'),
(99, 'DEMO-PEND-0099', 34, '9930000000001287', 'Hendra Aminah', 'L', 'Sidoarjo', '1976-10-09', 'Islam', 'SMP/Sederajat', 'PNS', 'Kawin', 'Kepala Keluarga', '03', '02', 'Dusun B', 1, 'needs_verification', NULL, NULL, NULL, NULL, '2026-11-24 22:54:20', '2026-11-15 21:21:21'),
(100, 'DEMO-PEND-0100', 34, '9930000000001300', 'Putri Santoso', 'P', 'Sidoarjo', '1977-12-05', 'Kristen', 'SMA/Sederajat', 'Mengurus Rumah Tangga', 'Kawin', 'Istri/Suami', '03', '02', 'Dusun B', 1, 'verified', '2026-11-14 22:54:21', 2, NULL, NULL, '2026-11-24 22:54:20', '2026-11-14 21:14:21'),
(101, 'DEMO-PEND-0101', 34, '9930000000001313', 'Hendra Hidayat', 'L', 'Sidoarjo', '2001-01-27', 'Islam', 'Pascasarjana (S2)', NULL, 'Belum Kawin', 'Anak', '03', '02', 'Dusun B', 1, 'verified', '2026-11-13 22:54:21', 2, NULL, NULL, '2026-11-24 22:54:20', '2026-11-13 21:07:21'),
(102, 'DEMO-PEND-0102', 34, '9930000000001326', 'Devi Firmansyah', 'P', 'Sidoarjo', '2008-11-04', 'Islam', 'SMA/Sederajat', 'Pelajar/Mahasiswa', 'Belum Kawin', 'Anak', '03', '02', 'Dusun B', 1, 'verified', '2026-11-12 22:54:21', 2, NULL, NULL, '2026-11-24 22:54:20', '2026-11-12 21:00:21'),
(103, 'DEMO-PEND-0103', 34, '9930000000001339', 'Sari Wijaya', 'P', 'Sidoarjo', '2024-03-31', 'Islam', 'Belum Sekolah', 'Belum/Tidak Bekerja', 'Belum Kawin', 'Anak', '03', '02', 'Dusun B', 1, 'verified', '2026-11-11 22:54:21', 2, NULL, NULL, '2026-11-24 22:54:20', '2026-11-11 20:53:21'),
(104, 'DEMO-PEND-0104', 35, '9930000000001352', 'Fajar Hidayat', 'L', 'Sidoarjo', '1975-05-01', 'Islam', 'SD/Sederajat', 'Buruh Pabrik', 'Kawin', 'Kepala Keluarga', '01', '02', 'Dusun B', 1, 'verified', '2026-11-10 22:54:21', 2, NULL, NULL, '2026-11-24 22:54:20', '2026-11-10 20:46:21'),
(105, 'DEMO-PEND-0105', 35, '9930000000001365', 'Novi Kurniawan', 'P', 'Surabaya', '1976-04-29', 'Islam', 'SMA/Sederajat', 'Mengurus Rumah Tangga', 'Kawin', 'Istri/Suami', '01', '02', 'Dusun B', 1, 'verified', '2026-11-09 22:54:21', 2, NULL, NULL, '2026-11-24 22:54:20', '2026-11-09 20:39:21'),
(106, 'DEMO-PEND-0106', 35, '9930000000001378', 'Joko Wibowo', 'L', 'Sidoarjo', '2015-03-11', 'Islam', 'SD/Sederajat', 'Pelajar/Mahasiswa', 'Belum Kawin', 'Anak', '01', '02', 'Dusun B', 1, 'verified', '2026-11-08 22:54:21', 2, NULL, NULL, '2026-11-24 22:54:20', '2026-11-08 20:32:21'),
(107, 'DEMO-PEND-0107', 35, '9930000000001391', 'Nur Rahayu', 'P', 'Sidoarjo', '2007-06-27', 'Islam', 'Sarjana (S1)', 'Pelajar/Mahasiswa', 'Belum Kawin', 'Anak', '01', '02', 'Dusun B', 1, 'needs_verification', NULL, NULL, NULL, NULL, '2026-11-24 22:54:20', '2026-11-07 20:25:21'),
(108, 'DEMO-PEND-0108', 36, '9930000000001404', 'Yuni Handayani', 'P', 'Sidoarjo', '1996-07-19', 'Islam', 'Diploma (D1-D3)', 'Mengurus Rumah Tangga', 'Kawin', 'Kepala Keluarga', '03', '01', 'Dusun A', 1, 'needs_verification', NULL, NULL, NULL, NULL, '2026-11-24 22:54:20', '2026-11-06 20:18:21'),
(109, 'DEMO-PEND-0109', 36, '9930000000001417', 'Bayu Rahayu', 'L', 'Sidoarjo', '1997-09-25', 'Islam', 'Diploma (D1-D3)', 'Guru', 'Kawin', 'Istri/Suami', '03', '01', 'Dusun A', 1, 'needs_verification', NULL, NULL, NULL, NULL, '2026-11-24 22:54:20', '2026-11-05 20:11:21'),
(110, 'DEMO-PEND-0110', 36, '9930000000001430', 'Budi Saputra', 'L', 'Sidoarjo', '2023-06-24', 'Islam', 'Belum Sekolah', 'Belum/Tidak Bekerja', 'Belum Kawin', 'Anak', '03', '01', 'Dusun A', 1, 'verified', '2026-11-04 22:54:21', 2, NULL, NULL, '2026-11-24 22:54:20', '2026-11-04 20:04:21'),
(111, 'DEMO-PEND-0111', 36, '9930000000001443', 'Sri Purnomo', 'P', 'Sidoarjo', '2021-03-04', 'Islam', 'Belum Sekolah', 'Belum/Tidak Bekerja', 'Belum Kawin', 'Anak', '03', '01', 'Dusun A', 1, 'verified', '2026-11-03 22:54:21', 2, NULL, NULL, '2026-11-24 22:54:20', '2026-11-03 19:57:21'),
(112, 'DEMO-PEND-0112', 37, '9930000000001456', 'Maya Lestari', 'P', 'Sidoarjo', '1973-09-13', 'Islam', 'Sarjana (S1)', 'Mengurus Rumah Tangga', 'Kawin', 'Kepala Keluarga', '01', '02', 'Dusun B', 1, 'verified', '2026-11-02 22:54:21', 2, NULL, NULL, '2026-11-24 22:54:20', '2026-11-02 19:50:21'),
(113, 'DEMO-PEND-0113', 37, '9930000000001469', 'Fajar Aminah', 'L', 'Sidoarjo', '1973-04-15', 'Islam', 'SMA/Sederajat', 'Petani', 'Kawin', 'Istri/Suami', '01', '02', 'Dusun B', 1, 'verified', '2026-11-01 22:54:21', 2, NULL, NULL, '2026-11-24 22:54:20', '2026-11-01 19:43:21'),
(114, 'DEMO-PEND-0114', 37, '9930000000001482', 'Bayu Wibowo', 'L', 'Sidoarjo', '2011-06-09', 'Islam', 'SMP/Sederajat', 'Pelajar/Mahasiswa', 'Belum Kawin', 'Anak', '01', '02', 'Dusun B', 1, 'verified', '2026-10-31 22:54:21', 2, NULL, NULL, '2026-11-24 22:54:20', '2026-10-31 19:36:21'),
(115, 'DEMO-PEND-0115', 37, '9930000000001495', 'Joko Hidayat', 'L', 'Sidoarjo', '2010-06-25', 'Islam', 'SMA/Sederajat', 'Pelajar/Mahasiswa', 'Belum Kawin', 'Anak', '01', '02', 'Dusun B', 1, 'verified', '2026-10-30 22:54:21', 2, NULL, NULL, '2026-11-24 22:54:20', '2026-10-30 19:29:21'),
(116, 'DEMO-PEND-0116', 37, '9930000000001508', 'Nur Wibowo', 'P', 'Sidoarjo', '2002-05-25', 'Islam', 'SMP/Sederajat', 'Karyawan Swasta', 'Belum Kawin', 'Anak', '01', '02', 'Dusun B', 1, 'verified', '2026-10-29 22:54:21', 2, NULL, NULL, '2026-11-24 22:54:20', '2026-10-29 19:22:21'),
(117, 'DEMO-PEND-0117', 38, '9930000000001521', 'Slamet Setiawan', 'L', 'Sidoarjo', '1988-12-04', 'Islam', 'SD/Sederajat', NULL, 'Kawin', 'Kepala Keluarga', '02', '02', 'Dusun B', 1, 'needs_verification', NULL, NULL, NULL, NULL, '2026-11-24 22:54:20', '2026-10-28 19:15:21'),
(118, 'DEMO-PEND-0118', 38, '9930000000001534', 'Ani Rahayu', 'P', NULL, '1993-11-25', 'Islam', 'SMA/Sederajat', 'Mengurus Rumah Tangga', 'Kawin', 'Istri/Suami', '02', '02', 'Dusun B', 1, 'needs_verification', NULL, NULL, NULL, NULL, '2026-11-24 22:54:20', '2026-10-27 19:08:21'),
(119, 'DEMO-PEND-0119', 38, '9930000000001547', 'Fajar Permana', 'L', 'Surabaya', '2017-10-09', 'Islam', 'SD/Sederajat', 'Pelajar/Mahasiswa', 'Belum Kawin', 'Anak', '02', '02', 'Dusun B', 1, 'needs_verification', NULL, NULL, NULL, NULL, '2026-11-24 22:54:20', '2026-10-26 19:01:21'),
(120, 'DEMO-PEND-0120', 38, '9930000000001560', 'Lestari Aminah', 'P', 'Surabaya', '2012-05-20', 'Katolik', 'SMP/Sederajat', 'Pelajar/Mahasiswa', 'Belum Kawin', 'Anak', '02', '02', 'Dusun B', 1, 'verified', '2026-11-24 22:54:21', 2, NULL, NULL, '2026-11-24 22:54:20', '2026-10-25 18:54:21'),
(121, 'DEMO-PEND-0121', 39, '9930000000001573', 'Budi Hidayat', 'L', 'Sidoarjo', '1983-05-21', 'Islam', 'Sarjana (S1)', 'Sopir', 'Kawin', 'Kepala Keluarga', '03', '02', 'Dusun B', 1, 'verified', '2026-11-23 22:54:21', 2, NULL, NULL, '2026-11-24 22:54:20', '2026-10-24 18:47:21'),
(122, 'DEMO-PEND-0122', 39, '9930000000001586', 'Nur Handayani', 'P', 'Sidoarjo', '1980-01-20', 'Islam', 'Sarjana (S1)', 'Pedagang', 'Kawin', 'Istri/Suami', '03', '02', 'Dusun B', 1, 'verified', '2026-11-22 22:54:21', 2, NULL, NULL, '2026-11-24 22:54:20', '2026-10-23 18:40:21'),
(123, 'DEMO-PEND-0123', 39, '9930000000001599', 'Siti Wibowo', 'P', 'Surabaya', '2017-09-25', 'Islam', 'SD/Sederajat', 'Pelajar/Mahasiswa', 'Belum Kawin', 'Anak', '03', '02', 'Dusun B', 1, 'verified', '2026-11-21 22:54:21', 2, NULL, NULL, '2026-11-24 22:54:20', '2026-10-22 18:33:21'),
(124, 'DEMO-PEND-0124', 40, '9930000000001612', 'Imam Pratama', 'L', 'Surabaya', '1993-02-11', 'Islam', 'Pascasarjana (S2)', 'Guru', 'Kawin', 'Kepala Keluarga', '02', '02', 'Dusun B', 1, 'verified', '2026-11-20 22:54:21', 2, NULL, NULL, '2026-11-24 22:54:20', '2026-10-21 18:26:21'),
(125, 'DEMO-PEND-0125', 40, '9930000000001625', 'Ratna Wibowo', 'P', 'Surabaya', '1992-12-17', 'Kristen', 'Tidak Tamat SD', 'Karyawan Swasta', 'Kawin', 'Istri/Suami', '02', '02', 'Dusun B', 1, 'verified', '2026-11-19 22:54:21', 2, NULL, NULL, '2026-11-24 22:54:20', '2026-10-20 18:19:21'),
(126, 'DEMO-PEND-0126', 40, '9930000000001638', 'Andi Kurniawan', 'L', 'Surabaya', '2017-12-03', 'Islam', 'SD/Sederajat', 'Pelajar/Mahasiswa', 'Belum Kawin', 'Anak', '02', '02', 'Dusun B', 1, 'verified', '2026-11-18 22:54:21', 2, NULL, NULL, '2026-11-24 22:54:20', '2026-10-19 18:12:21'),
(127, 'DEMO-PEND-0127', 40, '9930000000001651', 'Bambang Firmansyah', 'L', 'Surabaya', '2015-02-09', 'Hindu', 'SD/Sederajat', 'Pelajar/Mahasiswa', 'Belum Kawin', 'Anak', '02', '02', 'Dusun B', 1, 'needs_verification', NULL, NULL, NULL, NULL, '2026-11-24 22:54:20', '2026-10-18 18:05:21'),
(128, 'DEMO-PEND-0128', 41, '9930000000001664', 'Imam Firmansyah', 'L', 'Sidoarjo', '1984-10-22', 'Islam', 'Sarjana (S1)', 'Sopir', 'Kawin', 'Kepala Keluarga', '02', '03', 'Dusun C', 1, 'needs_verification', NULL, NULL, NULL, NULL, '2026-11-24 22:54:20', '2026-10-17 17:58:21'),
(129, 'DEMO-PEND-0129', 41, '9930000000001677', 'Lina Setiawan', 'P', 'Sidoarjo', '1989-09-22', 'Islam', 'Diploma (D1-D3)', 'Mengurus Rumah Tangga', 'Kawin', 'Istri/Suami', '02', '03', 'Dusun C', 1, 'needs_verification', NULL, NULL, NULL, NULL, '2026-11-24 22:54:20', '2026-10-16 17:51:21'),
(130, 'DEMO-PEND-0130', 41, '9930000000001690', 'Yusuf Saputra', 'L', 'Surabaya', '2010-06-08', 'Islam', 'SMA/Sederajat', 'Pelajar/Mahasiswa', 'Belum Kawin', 'Anak', '02', '03', 'Dusun C', 1, 'verified', '2026-11-14 22:54:21', 2, NULL, NULL, '2026-11-24 22:54:20', '2026-10-15 17:44:21'),
(131, 'DEMO-PEND-0131', 41, '9930000000001703', 'Dewi Aminah', 'P', 'Sidoarjo', '2015-03-21', 'Islam', 'SD/Sederajat', 'Pelajar/Mahasiswa', 'Belum Kawin', 'Anak', '02', '03', 'Dusun C', 1, 'verified', '2026-11-13 22:54:21', 2, NULL, NULL, '2026-11-24 22:54:20', '2026-10-14 17:37:21'),
(132, 'DEMO-PEND-0132', 41, '9930000000001716', 'Putri Wijaya', 'P', 'Sidoarjo', '2024-03-15', 'Islam', 'Belum Sekolah', 'Belum/Tidak Bekerja', 'Belum Kawin', 'Anak', '02', '03', 'Dusun C', 1, 'verified', '2026-11-12 22:54:21', 2, NULL, NULL, '2026-11-24 22:54:20', '2026-10-13 17:30:21'),
(133, 'DEMO-PEND-0133', 41, '9930000000001729', 'Yuni Utami', 'P', 'Sidoarjo', '1960-02-18', 'Islam', 'SMA/Sederajat', NULL, 'Cerai Mati', 'Orang Tua', '02', '03', 'Dusun C', 1, 'verified', '2026-11-11 22:54:21', 2, NULL, NULL, '2026-11-24 22:54:20', '2026-10-12 17:23:21'),
(134, 'DEMO-PEND-0134', 27, '9930000000011700', 'Maya Utami', 'P', 'Sidoarjo', '2015-06-07', 'Islam', 'SD/Sederajat', 'Pelajar/Mahasiswa', 'Belum Kawin', 'Famili Lain', '03', '02', 'Dusun B', 1, 'needs_verification', NULL, NULL, NULL, NULL, '2026-11-24 22:54:21', '2026-11-24 22:54:21'),
(135, 'DEMO-PEND-0135', 27, '9930000000011713', 'Siti Santoso', 'P', 'Sidoarjo', '1987-03-26', 'Islam', 'Diploma (D1-D3)', 'PNS', 'Kawin', 'Famili Lain', '03', '02', 'Dusun B', 1, 'needs_verification', NULL, NULL, NULL, NULL, '2026-11-24 22:54:21', '2026-11-24 22:54:21');

-- --------------------------------------------------------

--
-- Table structure for table `resident_archives`
--

CREATE TABLE `resident_archives` (
  `id` bigint(20) UNSIGNED NOT NULL,
  `letter_request_id` bigint(20) UNSIGNED DEFAULT NULL,
  `letter_type_id` bigint(20) UNSIGNED DEFAULT NULL,
  `nik` varchar(16) NOT NULL,
  `resident_name` varchar(255) NOT NULL,
  `user_id` bigint(20) UNSIGNED DEFAULT NULL,
  `document_name` varchar(255) NOT NULL,
  `file_path` varchar(255) NOT NULL,
  `file_type` varchar(20) DEFAULT NULL,
  `file_size_kb` int(10) UNSIGNED DEFAULT NULL COMMENT 'Ukuran file dalam kilobyte',
  `description` text DEFAULT NULL,
  `archived_by` bigint(20) UNSIGNED NOT NULL,
  `archived_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  `deleted_at` timestamp NULL DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `resident_archives`
--

INSERT INTO `resident_archives` (`id`, `letter_request_id`, `letter_type_id`, `nik`, `resident_name`, `user_id`, `document_name`, `file_path`, `file_type`, `file_size_kb`, `description`, `archived_by`, `archived_at`, `created_at`, `updated_at`, `deleted_at`) VALUES
(1, NULL, NULL, '9930000000000013', 'Bambang Lestari', NULL, 'Kartu Keluarga (KK)', 'archives/seed/9930000000000013-kartukeluargakk.txt', 'txt', NULL, 'Arsip contoh (data demo).', 5, '2026-10-03 22:54:35', '2026-11-24 22:54:35', '2026-11-24 22:54:35', NULL),
(2, NULL, NULL, '9930000000000013', 'Bambang Lestari', NULL, 'Kartu Tanda Penduduk (KTP)', 'archives/seed/9930000000000013-kartutandapendudukktp.txt', 'txt', NULL, 'Arsip contoh (data demo).', 5, '2026-11-12 22:54:35', '2026-11-24 22:54:35', '2026-11-24 22:54:35', NULL),
(3, NULL, NULL, '9930000000000026', 'Wati Nugroho', NULL, 'Kartu Keluarga (KK)', 'archives/seed/9930000000000026-kartukeluargakk.txt', 'txt', NULL, 'Arsip contoh (data demo).', 5, '2026-11-15 22:54:35', '2026-11-24 22:54:35', '2026-11-24 22:54:35', NULL),
(4, NULL, NULL, '9930000000000026', 'Wati Nugroho', NULL, 'Kartu Tanda Penduduk (KTP)', 'archives/seed/9930000000000026-kartutandapendudukktp.txt', 'txt', NULL, 'Arsip contoh (data demo).', 5, '2026-10-30 22:54:35', '2026-11-24 22:54:35', '2026-11-24 22:54:35', NULL),
(5, NULL, NULL, '9930000000000039', 'Putri Lestari', NULL, 'Kartu Keluarga (KK)', 'archives/seed/9930000000000039-kartukeluargakk.txt', 'txt', NULL, 'Arsip contoh (data demo).', 5, '2026-11-08 22:54:35', '2026-11-24 22:54:35', '2026-11-24 22:54:35', NULL),
(6, NULL, NULL, '9930000000000039', 'Putri Lestari', NULL, 'Kartu Tanda Penduduk (KTP)', 'archives/seed/9930000000000039-kartutandapendudukktp.txt', 'txt', NULL, 'Arsip contoh (data demo).', 5, '2026-09-27 22:54:35', '2026-11-24 22:54:35', '2026-11-24 22:54:35', NULL),
(7, NULL, NULL, '9930000000000052', 'Rini Utami', NULL, 'Kartu Keluarga (KK)', 'archives/seed/9930000000000052-kartukeluargakk.txt', 'txt', NULL, 'Arsip contoh (data demo).', 5, '2026-10-26 22:54:35', '2026-11-24 22:54:35', '2026-11-24 22:54:35', NULL),
(8, NULL, NULL, '9930000000000052', 'Rini Utami', NULL, 'Kartu Tanda Penduduk (KTP)', 'archives/seed/9930000000000052-kartutandapendudukktp.txt', 'txt', NULL, 'Arsip contoh (data demo).', 5, '2026-10-11 22:54:35', '2026-11-24 22:54:35', '2026-11-24 22:54:35', NULL);

-- --------------------------------------------------------

--
-- Table structure for table `sakip_reports`
--

CREATE TABLE `sakip_reports` (
  `id` bigint(20) UNSIGNED NOT NULL,
  `year` smallint(5) UNSIGNED NOT NULL,
  `title` varchar(255) NOT NULL,
  `doc_type` varchar(40) NOT NULL DEFAULT 'laporan_kinerja' COMMENT 'perjanjian_kinerja | laporan_kinerja | rencana_kinerja',
  `target_value` decimal(6,2) DEFAULT NULL,
  `realized_value` decimal(6,2) DEFAULT NULL,
  `performance_score` decimal(5,2) DEFAULT NULL,
  `summary` text DEFAULT NULL,
  `document_id` bigint(20) UNSIGNED DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `sakip_reports`
--

INSERT INTO `sakip_reports` (`id`, `year`, `title`, `doc_type`, `target_value`, `realized_value`, `performance_score`, `summary`, `document_id`, `created_at`, `updated_at`) VALUES
(1, 2019, 'Perjanjian Kinerja Desa Penambangan 2019', 'perjanjian_kinerja', 100.00, NULL, NULL, 'Target kinerja tahun 2019 (data demo).', NULL, '2026-11-24 22:54:35', '2026-11-24 22:54:35'),
(2, 2019, 'Laporan Kinerja Desa Penambangan 2019', 'laporan_kinerja', 100.00, 82.00, 78.50, 'Fokus penataan administrasi dan jalan lingkungan. (data demo)', NULL, '2026-11-24 22:54:35', '2026-11-24 22:54:35'),
(3, 2020, 'Perjanjian Kinerja Desa Penambangan 2020', 'perjanjian_kinerja', 100.00, NULL, NULL, 'Target kinerja tahun 2020 (data demo).', NULL, '2026-11-24 22:54:35', '2026-11-24 22:54:35'),
(4, 2020, 'Laporan Kinerja Desa Penambangan 2020', 'laporan_kinerja', 100.00, 76.00, 74.00, 'Kegiatan disesuaikan dengan pembatasan; anggaran dialihkan ke bantuan sosial. (data demo)', NULL, '2026-11-24 22:54:35', '2026-11-24 22:54:35'),
(5, 2021, 'Perjanjian Kinerja Desa Penambangan 2021', 'perjanjian_kinerja', 100.00, NULL, NULL, 'Target kinerja tahun 2021 (data demo).', NULL, '2026-11-24 22:54:35', '2026-11-24 22:54:35'),
(6, 2021, 'Laporan Kinerja Desa Penambangan 2021', 'laporan_kinerja', 100.00, 85.00, 80.20, 'Pemulihan kegiatan dan digitalisasi awal layanan. (data demo)', NULL, '2026-11-24 22:54:35', '2026-11-24 22:54:35'),
(7, 2022, 'Perjanjian Kinerja Desa Penambangan 2022', 'perjanjian_kinerja', 100.00, NULL, NULL, 'Target kinerja tahun 2022 (data demo).', NULL, '2026-11-24 22:54:35', '2026-11-24 22:54:35'),
(8, 2022, 'Laporan Kinerja Desa Penambangan 2022', 'laporan_kinerja', 100.00, 88.00, 83.60, 'Perbaikan drainase dan penguatan UMKM. (data demo)', NULL, '2026-11-24 22:54:35', '2026-11-24 22:54:35'),
(9, 2023, 'Perjanjian Kinerja Desa Penambangan 2023', 'perjanjian_kinerja', 100.00, NULL, NULL, 'Target kinerja tahun 2023 (data demo).', NULL, '2026-11-24 22:54:35', '2026-11-24 22:54:35'),
(10, 2023, 'Laporan Kinerja Desa Penambangan 2023', 'laporan_kinerja', 100.00, 90.00, 85.10, 'Pengembangan wisata sungai dan pasar desa. (data demo)', NULL, '2026-11-24 22:54:35', '2026-11-24 22:54:35'),
(11, 2024, 'Perjanjian Kinerja Desa Penambangan 2024', 'perjanjian_kinerja', 100.00, NULL, NULL, 'Target kinerja tahun 2024 (data demo).', NULL, '2026-11-24 22:54:35', '2026-11-24 22:54:35'),
(12, 2024, 'Laporan Kinerja Desa Penambangan 2024', 'laporan_kinerja', 100.00, 92.00, 87.40, 'Revitalisasi sarana balai dusun dan bantuan sosial. (data demo)', NULL, '2026-11-24 22:54:35', '2026-11-24 22:54:35'),
(13, 2025, 'Perjanjian Kinerja Desa Penambangan 2025', 'perjanjian_kinerja', 100.00, NULL, NULL, 'Target kinerja tahun 2025 (data demo).', NULL, '2026-11-24 22:54:35', '2026-11-24 22:54:35'),
(14, 2025, 'Laporan Kinerja Desa Penambangan 2025', 'laporan_kinerja', 100.00, 94.00, 89.90, 'PJU terpasang, pelatihan UMKM, layanan surat online. (data demo)', 21, '2026-11-24 22:54:35', '2026-11-24 22:54:35'),
(15, 2026, 'Perjanjian Kinerja Desa Penambangan 2026', 'perjanjian_kinerja', 100.00, NULL, NULL, 'Target kinerja tahun 2026 (data demo).', NULL, '2026-11-24 22:54:35', '2026-11-24 22:54:35'),
(16, 2026, 'Laporan Kinerja Desa Penambangan 2026', 'laporan_kinerja', 100.00, 71.00, NULL, 'Tahun berjalan: pembangunan jalan Dusun A, drainase, dan pelatihan UMKM digital. (data demo)', 20, '2026-11-24 22:54:35', '2026-11-24 22:54:35'),
(17, 2027, 'Perjanjian Kinerja Desa Penambangan 2027', 'perjanjian_kinerja', 100.00, NULL, NULL, 'Target kinerja tahun 2027 (data demo).', NULL, '2026-11-24 22:54:35', '2026-11-24 22:54:35'),
(18, 2027, 'Laporan Kinerja Desa Penambangan 2027', 'laporan_kinerja', 100.00, NULL, NULL, 'Perencanaan: target ditetapkan setelah musyawarah desa. (data demo)', NULL, '2026-11-24 22:54:35', '2026-11-24 22:54:35');

-- --------------------------------------------------------

--
-- Table structure for table `service_counters`
--

CREATE TABLE `service_counters` (
  `id` bigint(20) UNSIGNED NOT NULL,
  `name` varchar(255) NOT NULL COMMENT 'Mis. Loket 1 - Pelayanan Umum',
  `code` varchar(255) NOT NULL,
  `description` text DEFAULT NULL,
  `is_active` tinyint(1) NOT NULL DEFAULT 1,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `service_counters`
--

INSERT INTO `service_counters` (`id`, `name`, `code`, `description`, `is_active`, `created_at`, `updated_at`) VALUES
(1, 'Loket 1 - Administrasi', 'L1', NULL, 1, '2026-11-24 22:54:35', '2026-11-24 22:54:35'),
(2, 'Loket 2 - Kependudukan', 'L2', NULL, 1, '2026-11-24 22:54:35', '2026-11-24 22:54:35');

-- --------------------------------------------------------

--
-- Table structure for table `service_notifications`
--

CREATE TABLE `service_notifications` (
  `id` bigint(20) UNSIGNED NOT NULL,
  `letter_request_id` bigint(20) UNSIGNED NOT NULL,
  `user_id` bigint(20) UNSIGNED DEFAULT NULL,
  `recipient_contact` varchar(255) DEFAULT NULL COMMENT 'No. HP/email tujuan notifikasi',
  `title` varchar(255) NOT NULL,
  `message` text NOT NULL,
  `channel` enum('app','whatsapp','sms','email') NOT NULL DEFAULT 'whatsapp',
  `is_read` tinyint(1) NOT NULL DEFAULT 0,
  `read_at` timestamp NULL DEFAULT NULL,
  `sent_at` timestamp NULL DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `service_notifications`
--

INSERT INTO `service_notifications` (`id`, `letter_request_id`, `user_id`, `recipient_contact`, `title`, `message`, `channel`, `is_read`, `read_at`, `sent_at`, `created_at`, `updated_at`) VALUES
(1, 1, NULL, '081234560001', 'Update Permohonan SRT-2026-0001', 'Surat Anda sudah selesai dan siap diambil di kantor desa.', 'app', 0, NULL, '2026-09-19 01:10:00', '2026-11-24 22:54:34', '2026-11-24 22:54:34'),
(2, 2, NULL, '081234560002', 'Update Permohonan SRT-2026-0002', 'Surat Anda sudah selesai dan siap diambil di kantor desa.', 'app', 0, NULL, '2026-09-26 02:11:00', '2026-11-24 22:54:34', '2026-11-24 22:54:34'),
(3, 3, NULL, '081234560003', 'Update Permohonan SRT-2026-0003', 'Surat Anda sudah selesai dan siap diambil di kantor desa.', 'app', 0, NULL, '2026-09-29 03:12:00', '2026-11-24 22:54:34', '2026-11-24 22:54:34'),
(4, 4, NULL, '081234560004', 'Update Permohonan SRT-2026-0004', 'Surat Anda sudah selesai dan siap diambil di kantor desa.', 'app', 0, NULL, '2026-10-05 04:13:00', '2026-11-24 22:54:34', '2026-11-24 22:54:34'),
(5, 5, NULL, '081234560005', 'Update Permohonan SRT-2026-0005', 'Surat Anda sudah selesai dan siap diambil di kantor desa.', 'app', 0, NULL, '2026-10-10 05:14:00', '2026-11-24 22:54:34', '2026-11-24 22:54:34'),
(6, 6, NULL, '081234560006', 'Update Permohonan SRT-2026-0006', 'Surat Anda sudah selesai dan siap diambil di kantor desa.', 'app', 0, NULL, '2026-10-16 06:15:00', '2026-11-24 22:54:34', '2026-11-24 22:54:34'),
(7, 7, NULL, '081234560007', 'Update Permohonan SRT-2026-0007', 'Surat Anda sudah selesai dan siap diambil di kantor desa.', 'app', 0, NULL, '2026-10-21 01:16:00', '2026-11-24 22:54:34', '2026-11-24 22:54:34'),
(8, 8, NULL, '081234560008', 'Update Permohonan SRT-2026-0008', 'Surat Anda sudah selesai dan siap diambil di kantor desa.', 'app', 0, NULL, '2026-10-27 02:17:00', '2026-11-24 22:54:34', '2026-11-24 22:54:34'),
(9, 9, NULL, '081234560009', 'Update Permohonan SRT-2026-0009', 'Surat Anda sudah selesai dan siap diambil di kantor desa.', 'app', 0, NULL, '2026-11-02 03:18:00', '2026-11-24 22:54:34', '2026-11-24 22:54:34'),
(10, 10, NULL, '081234560010', 'Update Permohonan SRT-2026-0010', 'Permohonan surat ditolak. Silakan hubungi petugas.', 'app', 0, NULL, '2026-11-04 04:19:00', '2026-11-24 22:54:35', '2026-11-24 22:54:35'),
(11, 12, NULL, '081234560012', 'Update Permohonan SRT-2026-0012', 'Permohonan perlu diperbaiki: Foto KK kurang jelas, mohon diperjelas.', 'app', 0, NULL, '2026-11-18 06:21:00', '2026-11-24 22:54:35', '2026-11-24 22:54:35'),
(12, 16, NULL, '081234560016', 'Update Permohonan SRT-2026-0016', 'Permohonan perlu diperbaiki: Foto KK kurang jelas, mohon diperjelas.', 'app', 0, NULL, '2026-11-22 04:25:00', '2026-11-24 22:54:35', '2026-11-24 22:54:35'),
(13, 22, NULL, '081234560022', 'Update Permohonan SRT-2026-0022', 'Permohonan Anda disetujui. Surat sedang disiapkan.', 'app', 0, NULL, '2026-11-24 23:20:36', '2026-11-24 23:20:36', '2026-11-24 23:20:36'),
(14, 22, NULL, '081234560022', 'Update Permohonan SRT-2026-0022', 'Permohonan surat Anda sedang diproses.', 'app', 0, NULL, '2026-11-24 23:21:18', '2026-11-24 23:21:18', '2026-11-24 23:21:18');

-- --------------------------------------------------------

--
-- Table structure for table `service_queues`
--

CREATE TABLE `service_queues` (
  `id` bigint(20) UNSIGNED NOT NULL,
  `queue_number` varchar(255) NOT NULL COMMENT 'Mis. A-01',
  `service_counter_id` bigint(20) UNSIGNED DEFAULT NULL,
  `letter_type_id` bigint(20) UNSIGNED DEFAULT NULL,
  `user_id` bigint(20) UNSIGNED DEFAULT NULL,
  `resident_name` varchar(255) NOT NULL,
  `phone_number` varchar(255) DEFAULT NULL,
  `status` enum('waiting','called','serving','served','skipped','canceled') NOT NULL DEFAULT 'waiting',
  `called_at` timestamp NULL DEFAULT NULL,
  `served_at` timestamp NULL DEFAULT NULL,
  `queue_date` date NOT NULL DEFAULT curdate(),
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `service_queues`
--

INSERT INTO `service_queues` (`id`, `queue_number`, `service_counter_id`, `letter_type_id`, `user_id`, `resident_name`, `phone_number`, `status`, `called_at`, `served_at`, `queue_date`, `created_at`, `updated_at`) VALUES
(1, 'A-001', 1, NULL, NULL, 'Budi Santoso', '08123456000', 'served', '2026-11-24 22:14:35', '2026-11-24 22:24:35', '2026-11-25', '2026-11-24 22:54:35', '2026-11-24 22:54:35'),
(2, 'A-002', 2, NULL, NULL, 'Siti Aminah', '08123456001', 'served', '2026-11-24 22:22:35', '2026-11-24 22:32:35', '2026-11-25', '2026-11-24 22:54:35', '2026-11-24 22:54:35'),
(3, 'A-003', 1, NULL, NULL, 'Andi Pratama', '08123456002', 'serving', '2026-11-24 22:30:35', NULL, '2026-11-25', '2026-11-24 22:54:35', '2026-11-24 22:54:35'),
(4, 'A-004', NULL, NULL, NULL, 'Dewi Lestari', '08123456003', 'waiting', NULL, NULL, '2026-11-25', '2026-11-24 22:54:35', '2026-11-24 22:54:35'),
(5, 'A-005', NULL, NULL, NULL, 'Rina Wulandari', '08123456004', 'waiting', NULL, NULL, '2026-11-25', '2026-11-24 22:54:35', '2026-11-24 22:54:35');

-- --------------------------------------------------------

--
-- Table structure for table `sessions`
--

CREATE TABLE `sessions` (
  `id` varchar(255) NOT NULL,
  `user_id` bigint(20) UNSIGNED DEFAULT NULL,
  `ip_address` varchar(45) DEFAULT NULL,
  `user_agent` text DEFAULT NULL,
  `payload` longtext NOT NULL,
  `last_activity` int(11) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `sessions`
--

INSERT INTO `sessions` (`id`, `user_id`, `ip_address`, `user_agent`, `payload`, `last_activity`) VALUES
('5NtNnD4gpbMSJRbFiWCQKw8xJzybDstKjHo9OtXj', NULL, '127.0.0.1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36', 'YTozOntzOjY6Il90b2tlbiI7czo0MDoiTjE2QVpIR3NIN0FvbzlMRnZZVHM5d1ZtRHZYdFhTWm9Jc0FUMVd2NyI7czo2OiJfZmxhc2giO2E6Mjp7czozOiJuZXciO2E6MDp7fXM6Mzoib2xkIjthOjA6e319czo5OiJfcHJldmlvdXMiO2E6Mjp7czozOiJ1cmwiO3M6NDE6Imh0dHA6Ly8xMjcuMC4wLjE6ODAwMC9hcGkvYWktY2hhdC9oaXN0b3J5IjtzOjU6InJvdXRlIjtzOjE3OiJwdWJsaWMuYWkuaGlzdG9yeSI7fX0=', 1795573618);

-- --------------------------------------------------------

--
-- Table structure for table `site_pages`
--

CREATE TABLE `site_pages` (
  `id` bigint(20) UNSIGNED NOT NULL,
  `section` varchar(40) NOT NULL,
  `slug` varchar(120) NOT NULL,
  `title` varchar(255) NOT NULL,
  `summary` varchar(300) DEFAULT NULL,
  `body` longtext NOT NULL,
  `icon` varchar(40) DEFAULT NULL,
  `sort_order` int(10) UNSIGNED NOT NULL DEFAULT 0,
  `is_published` tinyint(1) NOT NULL DEFAULT 1,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `site_pages`
--

INSERT INTO `site_pages` (`id`, `section`, `slug`, `title`, `summary`, `body`, `icon`, `sort_order`, `is_published`, `created_at`, `updated_at`) VALUES
(1, 'profil', 'kepala-desa', 'Kepala Desa', 'Profil singkat pimpinan pemerintah desa.', '<p>Kepala Desa adalah pimpinan penyelenggara pemerintahan desa yang dipilih langsung oleh warga melalui pemilihan kepala desa. Kepala Desa bertanggung jawab atas pemerintahan, pembangunan, pembinaan kemasyarakatan, dan pemberdayaan masyarakat.</p><p>Nama, masa jabatan, dan riwayat lengkap Kepala Desa yang sedang menjabat dapat dilihat pada halaman Struktur Pemerintahan Desa.</p><p><em>Catatan: konten halaman ini adalah contoh/demo edukatif dan perlu disesuaikan dengan dokumen resmi Pemerintah Desa Penambangan.</em></p>', NULL, 1, 1, '2026-11-24 22:54:21', '2026-11-24 22:54:21'),
(2, 'profil', 'perangkat-desa', 'Perangkat Desa', 'Unsur pembantu Kepala Desa dalam menjalankan pemerintahan.', '<p>Perangkat desa membantu Kepala Desa melaksanakan tugas pemerintahan. Perangkat desa terdiri atas sekretariat desa, pelaksana kewilayahan, dan pelaksana teknis.</p><ul><li>Sekretaris Desa dan kepala urusan (Keuangan, Umum &amp; Perencanaan)</li><li>Kepala seksi (Pemerintahan, Kesejahteraan &amp; Pelayanan)</li><li>Kepala dusun sebagai pelaksana kewilayahan</li></ul><p><em>Catatan: konten halaman ini adalah contoh/demo edukatif dan perlu disesuaikan dengan dokumen resmi Pemerintah Desa Penambangan.</em></p>', NULL, 2, 1, '2026-11-24 22:54:21', '2026-11-24 22:54:21'),
(3, 'profil', 'tugas-dan-fungsi', 'Tugas dan Fungsi', 'Pembagian tugas pokok dan fungsi pemerintah desa.', '<p>Pemerintah desa menyelenggarakan urusan pemerintahan, pembangunan, pembinaan kemasyarakatan, dan pemberdayaan masyarakat berdasarkan prinsip transparansi, akuntabilitas, dan partisipasi.</p><ul><li>Kepala Desa: memimpin penyelenggaraan pemerintahan dan menetapkan peraturan desa bersama BPD</li><li>Sekretaris Desa: membantu administrasi, tata usaha, dan pelayanan</li><li>Kaur &amp; Kasi: melaksanakan urusan teknis sesuai bidangnya</li></ul><p><em>Catatan: konten halaman ini adalah contoh/demo edukatif dan perlu disesuaikan dengan dokumen resmi Pemerintah Desa Penambangan.</em></p>', NULL, 3, 1, '2026-11-24 22:54:21', '2026-11-24 22:54:21'),
(4, 'profil', 'program-desa', 'Program Desa', 'Ringkasan program pembangunan dan pemberdayaan.', '<p>Program desa disusun melalui musyawarah desa dan dituangkan dalam RPJMDes serta RKPDes tahunan. Pantau progres pembangunan dan realisasi anggaran secara terbuka pada menu SAKIP dan Statistik Pembangunan.</p><ul><li>Infrastruktur: jalan dusun, drainase, penerangan jalan</li><li>Pemberdayaan: pelatihan UMKM digital, bank sampah</li><li>Kesehatan &amp; sosial: posyandu, bantuan sosial</li></ul><p><em>Catatan: konten halaman ini adalah contoh/demo edukatif dan perlu disesuaikan dengan dokumen resmi Pemerintah Desa Penambangan.</em></p>', NULL, 4, 1, '2026-11-24 22:54:21', '2026-11-24 22:54:21'),
(5, 'profil', 'prestasi-desa', 'Prestasi Desa', 'Catatan penghargaan dan capaian desa.', '<p>Kawasan wisata sungai Mangetan Kanal yang dikelola warga sempat masuk nominasi 10 besar ajang SIDO RESIK 2023 (sumber: publikasi pemerintah daerah yang tercatat pada berita portal ini).</p><p>Prestasi lain akan ditambahkan oleh operator setelah dokumen penghargaan resmi tersedia.</p><p><em>Catatan: konten halaman ini adalah contoh/demo edukatif dan perlu disesuaikan dengan dokumen resmi Pemerintah Desa Penambangan.</em></p>', NULL, 5, 1, '2026-11-24 22:54:21', '2026-11-24 22:54:21'),
(6, 'profil', 'potensi-desa', 'Potensi Desa', 'Potensi ekonomi, wisata, dan sumber daya desa.', '<p>Desa Penambangan memiliki potensi ekonomi dan wisata, antara lain Pasar Surungan yang telah berdiri sejak 1912 dan direvitalisasi menjadi pasar wisata modern, serta kawasan wisata sungai Mangetan Kanal.</p><p>Potensi lain, seperti UMKM makanan, kerajinan, dan pertanian, dikembangkan lewat pelatihan dan pendampingan usaha.</p><p><em>Catatan: konten halaman ini adalah contoh/demo edukatif dan perlu disesuaikan dengan dokumen resmi Pemerintah Desa Penambangan.</em></p>', NULL, 6, 1, '2026-11-24 22:54:21', '2026-11-24 22:54:21'),
(7, 'layanan', 'layanan-pemerintahan', 'Layanan Pemerintahan', 'Layanan administrasi kependudukan dan surat-menyurat.', '<p>Layanan pemerintahan mencakup surat keterangan domisili, surat pengantar, surat keterangan usaha, surat keterangan tidak mampu, dan surat keterangan kelahiran/kematian.</p><p>Warga dapat mengajukan permohonan secara online melalui menu Permohonan Surat, lalu memantau statusnya dengan nomor permohonan dan nomor HP.</p><p><em>Catatan: konten halaman ini adalah contoh/demo edukatif dan perlu disesuaikan dengan dokumen resmi Pemerintah Desa Penambangan.</em></p>', NULL, 1, 1, '2026-11-24 22:54:21', '2026-11-24 22:54:21'),
(8, 'layanan', 'layanan-publik', 'Layanan Publik', 'Layanan informasi, pengaduan, dan konsultasi warga.', '<p>Layanan publik meliputi pengaduan masyarakat, permintaan informasi publik (PPID), dan konsultasi layanan di kantor desa pada jam pelayanan.</p><ul><li>Pengaduan online dengan nomor dan kode cek</li><li>Permohonan &amp; keberatan informasi publik</li><li>Asisten AI Desa untuk menanyakan persyaratan layanan</li></ul><p><em>Catatan: konten halaman ini adalah contoh/demo edukatif dan perlu disesuaikan dengan dokumen resmi Pemerintah Desa Penambangan.</em></p>', NULL, 2, 1, '2026-11-24 22:54:21', '2026-11-24 22:54:21'),
(9, 'layanan', 'standar-pelayanan', 'Standar Pelayanan', 'Persyaratan, waktu, dan alur pelayanan.', '<p>Setiap layanan memiliki persyaratan dan estimasi waktu penyelesaian yang dicantumkan pada halaman Permohonan Surat. Pelayanan tanpa pungutan biaya; laporkan bila ada permintaan pembayaran di luar ketentuan.</p><ul><li>Warga mengisi formulir dan mengunggah persyaratan</li><li>Petugas memverifikasi berkas</li><li>Surat diproses, disetujui, lalu diambil di kantor desa</li></ul><p><em>Catatan: konten halaman ini adalah contoh/demo edukatif dan perlu disesuaikan dengan dokumen resmi Pemerintah Desa Penambangan.</em></p>', NULL, 3, 1, '2026-11-24 22:54:21', '2026-11-24 22:54:21'),
(10, 'layanan', 'faq-pelayanan', 'FAQ Pelayanan', 'Pertanyaan yang sering diajukan.', '<p>Berapa lama surat selesai? Umumnya 1-3 hari kerja setelah berkas lengkap, tergantung jenis surat.</p><p>Apakah dikenakan biaya? Tidak. Pelayanan administrasi desa tidak dipungut biaya.</p><p>Bagaimana jika berkas ditolak atau perlu diperbaiki? Status akan berubah menjadi \"Perlu Perbaikan\" beserta catatan petugas; unggah ulang berkas melalui petugas desa.</p><p><em>Catatan: konten halaman ini adalah contoh/demo edukatif dan perlu disesuaikan dengan dokumen resmi Pemerintah Desa Penambangan.</em></p>', NULL, 4, 1, '2026-11-24 22:54:21', '2026-11-24 22:54:21'),
(11, 'ppid', 'profil-ppid', 'Profil PPID', 'Pejabat Pengelola Informasi dan Dokumentasi desa.', '<p>PPID Desa Penambangan bertugas mengelola, mendokumentasikan, dan melayani permintaan informasi publik sesuai Undang-Undang Keterbukaan Informasi Publik.</p><p><em>Catatan: konten halaman ini adalah contoh/demo edukatif dan perlu disesuaikan dengan dokumen resmi Pemerintah Desa Penambangan.</em></p>', NULL, 1, 1, '2026-11-24 22:54:21', '2026-11-24 22:54:21'),
(12, 'ppid', 'visi-misi-ppid', 'Visi Misi PPID', 'Arah layanan informasi publik.', '<p>Visi: terwujudnya keterbukaan informasi desa yang cepat, tepat, dan mudah diakses seluruh warga.</p><ul><li>Menyediakan informasi publik yang akurat dan mutakhir</li><li>Menjamin hak warga memperoleh informasi</li><li>Memanfaatkan teknologi digital dalam layanan informasi</li></ul><p><em>Catatan: konten halaman ini adalah contoh/demo edukatif dan perlu disesuaikan dengan dokumen resmi Pemerintah Desa Penambangan.</em></p>', NULL, 2, 1, '2026-11-24 22:54:21', '2026-11-24 22:54:21'),
(13, 'ppid', 'struktur-ppid', 'Struktur PPID', 'Susunan pengelola informasi publik.', '<p>Atasan PPID: Kepala Desa. PPID Pelaksana: Sekretaris Desa dibantu operator sistem informasi desa dan staff administrasi.</p><p><em>Catatan: konten halaman ini adalah contoh/demo edukatif dan perlu disesuaikan dengan dokumen resmi Pemerintah Desa Penambangan.</em></p>', NULL, 3, 1, '2026-11-24 22:54:21', '2026-11-24 22:54:21'),
(14, 'ppid', 'sk-ppid', 'SK PPID', 'Surat keputusan penetapan PPID.', '<p>Surat Keputusan Kepala Desa tentang penetapan PPID diunggah pada menu Dokumen (kategori SK Desa) setelah ditandatangani.</p><p><em>Catatan: konten halaman ini adalah contoh/demo edukatif dan perlu disesuaikan dengan dokumen resmi Pemerintah Desa Penambangan.</em></p>', NULL, 4, 1, '2026-11-24 22:54:21', '2026-11-24 22:54:21'),
(15, 'ppid', 'maklumat-pelayanan', 'Maklumat Pelayanan', 'Janji layanan informasi kepada masyarakat.', '<p>Kami berjanji melayani permintaan informasi publik dengan ramah, tanpa diskriminasi, dan sesuai jangka waktu yang ditetapkan peraturan.</p><p><em>Catatan: konten halaman ini adalah contoh/demo edukatif dan perlu disesuaikan dengan dokumen resmi Pemerintah Desa Penambangan.</em></p>', NULL, 5, 1, '2026-11-24 22:54:21', '2026-11-24 22:54:21'),
(16, 'ppid', 'kebijakan-regulasi', 'Kebijakan & Regulasi', 'Dasar hukum keterbukaan informasi.', '<p>Layanan informasi publik mengacu pada peraturan keterbukaan informasi publik dan peraturan desa yang berlaku. Daftar peraturan desa dapat dibaca pada menu Dokumen &gt; Peraturan Desa.</p><p><em>Catatan: konten halaman ini adalah contoh/demo edukatif dan perlu disesuaikan dengan dokumen resmi Pemerintah Desa Penambangan.</em></p>', NULL, 6, 1, '2026-11-24 22:54:21', '2026-11-24 22:54:21'),
(17, 'ppid', 'daftar-informasi-publik', 'Daftar Informasi Publik', 'Daftar informasi yang tersedia untuk publik.', '<p>Informasi publik desa dikelompokkan menjadi informasi berkala, serta merta, setiap saat, dan dikecualikan. Dokumen publik dapat dicari dan diunduh pada menu Dokumen.</p><p><em>Catatan: konten halaman ini adalah contoh/demo edukatif dan perlu disesuaikan dengan dokumen resmi Pemerintah Desa Penambangan.</em></p>', NULL, 7, 1, '2026-11-24 22:54:21', '2026-11-24 22:54:21'),
(18, 'ppid', 'informasi-berkala', 'Informasi Berkala', 'Informasi yang wajib diumumkan secara rutin.', '<p>Contoh: profil desa, RPJMDes, RKPDes, APBDes, laporan realisasi anggaran, dan laporan kinerja yang diperbarui secara berkala.</p><p><em>Catatan: konten halaman ini adalah contoh/demo edukatif dan perlu disesuaikan dengan dokumen resmi Pemerintah Desa Penambangan.</em></p>', NULL, 8, 1, '2026-11-24 22:54:21', '2026-11-24 22:54:21'),
(19, 'ppid', 'informasi-serta-merta', 'Informasi Serta Merta', 'Informasi yang harus segera diumumkan.', '<p>Informasi yang dapat mengancam hajat hidup orang banyak, seperti bencana atau gangguan ketertiban, diumumkan segera melalui portal, pengumuman, dan kanal komunikasi warga.</p><p><em>Catatan: konten halaman ini adalah contoh/demo edukatif dan perlu disesuaikan dengan dokumen resmi Pemerintah Desa Penambangan.</em></p>', NULL, 9, 1, '2026-11-24 22:54:21', '2026-11-24 22:54:21'),
(20, 'ppid', 'informasi-setiap-saat', 'Informasi Setiap Saat', 'Informasi yang tersedia kapan pun diminta.', '<p>Contoh: daftar aset desa, peraturan desa, dan prosedur pelayanan. Permintaan dapat diajukan lewat menu Permohonan Informasi.</p><p><em>Catatan: konten halaman ini adalah contoh/demo edukatif dan perlu disesuaikan dengan dokumen resmi Pemerintah Desa Penambangan.</em></p>', NULL, 10, 1, '2026-11-24 22:54:21', '2026-11-24 22:54:21'),
(21, 'ppid', 'informasi-dikecualikan', 'Informasi Dikecualikan', 'Informasi yang tidak dapat dibuka ke publik.', '<p>Informasi pribadi warga (NIK, nomor KK, berkas kependudukan), dokumen yang membahayakan keamanan, dan rahasia jabatan dikecualikan dari akses publik. Sistem ini membatasi akses dokumen internal hanya untuk perangkat desa berwenang.</p><p><em>Catatan: konten halaman ini adalah contoh/demo edukatif dan perlu disesuaikan dengan dokumen resmi Pemerintah Desa Penambangan.</em></p>', NULL, 11, 1, '2026-11-24 22:54:21', '2026-11-24 22:54:21'),
(22, 'ppid', 'permohonan-informasi', 'Permohonan Informasi', 'Cara meminta informasi publik.', '<p>Ajukan permohonan melalui formulir Pengaduan Publik dengan memilih kategori \"Permohonan Informasi (PPID)\". Anda akan menerima nomor dan kode cek untuk memantau tanggapan.</p><ul><li>Sebutkan informasi yang diminta secara jelas</li><li>Cantumkan kontak yang dapat dihubungi</li><li>Tanggapan diberikan sesuai batas waktu peraturan</li></ul><p><em>Catatan: konten halaman ini adalah contoh/demo edukatif dan perlu disesuaikan dengan dokumen resmi Pemerintah Desa Penambangan.</em></p>', NULL, 12, 1, '2026-11-24 22:54:21', '2026-11-24 22:54:21'),
(23, 'ppid', 'keberatan-informasi', 'Keberatan Informasi', 'Cara mengajukan keberatan atas layanan informasi.', '<p>Jika permohonan informasi ditolak atau tidak ditanggapi, ajukan keberatan melalui formulir Pengaduan Publik dengan kategori \"Keberatan Informasi (PPID)\". Keberatan ditinjau oleh atasan PPID.</p><p><em>Catatan: konten halaman ini adalah contoh/demo edukatif dan perlu disesuaikan dengan dokumen resmi Pemerintah Desa Penambangan.</em></p>', NULL, 13, 1, '2026-11-24 22:54:21', '2026-11-24 22:54:21'),
(24, 'inovasi', 'layanan-surat-online', 'Layanan Surat Online \"Otak Desa\"', 'Ajukan surat dari rumah, pantau status secara transparan.', '<p>Warga mengajukan surat lewat portal, mengunggah persyaratan, dan menerima nomor permohonan. Status diperbarui real-time oleh petugas: Diajukan, Diverifikasi, Diproses, Disetujui, Selesai.</p><p><em>Catatan: konten halaman ini adalah contoh/demo edukatif dan perlu disesuaikan dengan dokumen resmi Pemerintah Desa Penambangan.</em></p>', NULL, 1, 1, '2026-11-24 22:54:21', '2026-11-24 22:54:21'),
(25, 'inovasi', 'ai-desa', 'AI Desa: Asisten Pengetahuan Desa', 'Tanya dokumen desa, jawaban selalu disertai sumber.', '<p>AI Desa menjawab pertanyaan hanya berdasarkan dokumen yang boleh diakses penanya, menyebut nama dokumen dan halaman, dan menyatakan bila informasi tidak ditemukan.</p><p><em>Catatan: konten halaman ini adalah contoh/demo edukatif dan perlu disesuaikan dengan dokumen resmi Pemerintah Desa Penambangan.</em></p>', NULL, 2, 1, '2026-11-24 22:54:21', '2026-11-24 22:54:21'),
(26, 'inovasi', 'bank-sampah-digital', 'Bank Sampah Digital', 'Pencatatan setoran sampah warga secara digital (contoh inovasi).', '<p>Contoh inovasi: warga menyetor sampah terpilah dan poin tercatat digital untuk dikonversi menjadi manfaat. Data pada halaman ini adalah contoh demo.</p><p><em>Catatan: konten halaman ini adalah contoh/demo edukatif dan perlu disesuaikan dengan dokumen resmi Pemerintah Desa Penambangan.</em></p>', NULL, 3, 1, '2026-11-24 22:54:21', '2026-11-24 22:54:21'),
(27, 'inovasi', 'pasar-wisata-digital', 'Pasar Wisata Go Digital', 'Promosi UMKM pasar wisata melalui kanal digital (contoh inovasi).', '<p>Contoh inovasi: pelaku UMKM pasar wisata dibantu membuat katalog digital dan promosi kegiatan lewat portal desa. Data pada halaman ini adalah contoh demo.</p><p><em>Catatan: konten halaman ini adalah contoh/demo edukatif dan perlu disesuaikan dengan dokumen resmi Pemerintah Desa Penambangan.</em></p>', NULL, 4, 1, '2026-11-24 22:54:21', '2026-11-24 22:54:21'),
(28, 'pengaduan', 'daftar-kanal-pengaduan', 'Daftar Kanal Pengaduan', 'Saluran resmi untuk menyampaikan pengaduan.', '<p>Pengaduan dapat disampaikan melalui portal ini, datang langsung ke kantor desa pada jam pelayanan, atau kanal pemerintah yang lebih luas.</p><ul><li>Portal desa: menu Pengaduan Publik (nomor ADU + kode cek)</li><li>Kantor desa: pada jam pelayanan</li><li>Kanal daerah/nasional: layanan aduan pemerintah daerah dan SP4N-LAPOR!</li><li>Layanan darurat: hubungi 112</li></ul><p><em>Catatan: konten halaman ini adalah contoh/demo edukatif dan perlu disesuaikan dengan dokumen resmi Pemerintah Desa Penambangan.</em></p>', NULL, 1, 1, '2026-11-24 22:54:21', '2026-11-24 22:54:21'),
(29, 'zona-integritas', 'anti-korupsi', 'Anti Korupsi', 'Komitmen pencegahan korupsi di lingkungan desa.', '<p>Korupsi adalah penyalahgunaan kewenangan untuk keuntungan pribadi atau kelompok. Pemerintah desa berkomitmen mencegahnya lewat transparansi anggaran (APBDes dipublikasikan), pengadaan yang akuntabel, dan pengawasan oleh BPD serta warga.</p><ul><li>Pantau realisasi anggaran pada menu SAKIP dan Statistik Pembangunan</li><li>Laporkan dugaan penyimpangan lewat Whistle Blowing System</li></ul><p><em>Catatan: konten halaman ini adalah contoh/demo edukatif dan perlu disesuaikan dengan dokumen resmi Pemerintah Desa Penambangan.</em></p>', NULL, 1, 1, '2026-11-24 22:54:21', '2026-11-24 22:54:21'),
(30, 'zona-integritas', 'anti-gratifikasi', 'Anti Gratifikasi', 'Larangan menerima pemberian yang berkaitan dengan jabatan.', '<p>Gratifikasi adalah pemberian dalam arti luas yang berkaitan dengan jabatan. Perangkat desa wajib menolak atau melaporkan pemberian yang dapat memengaruhi keputusan pelayanan.</p><ul><li>Tolak pemberian yang berhubungan dengan pelayanan</li><li>Laporkan bila ditawari atau diminta imbalan</li><li>Pelayanan administrasi desa tidak dipungut biaya</li></ul><p><em>Catatan: konten halaman ini adalah contoh/demo edukatif dan perlu disesuaikan dengan dokumen resmi Pemerintah Desa Penambangan.</em></p>', NULL, 2, 1, '2026-11-24 22:54:21', '2026-11-24 22:54:21'),
(31, 'zona-integritas', 'benturan-kepentingan', 'Benturan Kepentingan', 'Mencegah kepentingan pribadi memengaruhi keputusan jabatan.', '<p>Benturan kepentingan terjadi ketika kepentingan pribadi memengaruhi keputusan jabatan. Perangkat desa wajib mengungkapkan dan mengundurkan diri dari pengambilan keputusan yang berkaitan dengan dirinya atau keluarganya.</p><p><em>Catatan: konten halaman ini adalah contoh/demo edukatif dan perlu disesuaikan dengan dokumen resmi Pemerintah Desa Penambangan.</em></p>', NULL, 3, 1, '2026-11-24 22:54:21', '2026-11-24 22:54:21'),
(32, 'zona-integritas', 'whistle-blowing-system', 'Whistle Blowing System', 'Saluran aman melaporkan dugaan pelanggaran.', '<p>Whistle Blowing System (WBS) memungkinkan warga dan perangkat desa melaporkan dugaan pelanggaran dengan aman. Gunakan menu Pengaduan Publik, pilih kategori \"Whistle Blowing System\", dan centang opsi anonim bila perlu.</p><ul><li>Sertakan waktu, tempat, dan pihak terkait</li><li>Lampirkan bukti bila ada</li><li>Laporan whistleblowing otomatis diberi prioritas tinggi</li></ul><p><em>Catatan: konten halaman ini adalah contoh/demo edukatif dan perlu disesuaikan dengan dokumen resmi Pemerintah Desa Penambangan.</em></p>', NULL, 4, 1, '2026-11-24 22:54:21', '2026-11-24 22:54:21'),
(33, 'zona-integritas', 'penyalahgunaan-wewenang', 'Penyalahgunaan Wewenang', 'Batasan wewenang dan mekanisme pengawasan.', '<p>Penyalahgunaan wewenang adalah tindakan melampaui, mencampuradukkan, atau bertindak sewenang-wenang dalam jabatan. Setiap keputusan harus memiliki dasar hukum, prosedur, dan dapat dipertanggungjawabkan; seluruh aktivitas penting sistem ini dicatat dalam audit log.</p><p><em>Catatan: konten halaman ini adalah contoh/demo edukatif dan perlu disesuaikan dengan dokumen resmi Pemerintah Desa Penambangan.</em></p>', NULL, 5, 1, '2026-11-24 22:54:21', '2026-11-24 22:54:21');

-- --------------------------------------------------------

--
-- Table structure for table `staff_roles`
--

CREATE TABLE `staff_roles` (
  `id` bigint(20) UNSIGNED NOT NULL,
  `name` varchar(255) NOT NULL,
  `slug` varchar(255) NOT NULL,
  `description` text DEFAULT NULL,
  `is_active` tinyint(1) NOT NULL DEFAULT 1,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `staff_roles`
--

INSERT INTO `staff_roles` (`id`, `name`, `slug`, `description`, `is_active`, `created_at`, `updated_at`) VALUES
(1, 'Kepala Desa', 'kepala-desa', NULL, 1, '2026-11-24 22:54:15', '2026-11-24 22:54:15'),
(2, 'Sekretaris Desa', 'sekretaris-desa', NULL, 1, '2026-11-24 22:54:15', '2026-11-24 22:54:15'),
(3, 'Admin Sistem', 'admin', NULL, 1, '2026-11-24 22:54:15', '2026-11-24 22:54:15'),
(4, 'Staff Keuangan (Kaur Keuangan)', 'kaur-keuangan', NULL, 1, '2026-11-24 22:54:15', '2026-11-24 22:54:15'),
(5, 'Kaur Umum & Perencanaan', 'kaur-umum-perencanaan', NULL, 1, '2026-11-24 22:54:15', '2026-11-24 22:54:15'),
(6, 'Kasi Pemerintahan', 'kasi-pemerintahan', NULL, 1, '2026-11-24 22:54:15', '2026-11-24 22:54:15'),
(7, 'Kasi Kesejahteraan & Pelayanan', 'kasi-kesra-pelayanan', NULL, 1, '2026-11-24 22:54:15', '2026-11-24 22:54:15'),
(8, 'Operator Database (SID)', 'operator-sid', NULL, 1, '2026-11-24 22:54:15', '2026-11-24 22:54:15'),
(9, 'Staff Pelayanan', 'staff-pelayanan', NULL, 1, '2026-11-24 22:54:15', '2026-11-24 22:54:15'),
(10, 'Staff Administrasi', 'staff-administrasi', NULL, 1, '2026-11-24 22:54:15', '2026-11-24 22:54:15'),
(11, 'Staff Pembangunan', 'staff-pembangunan', NULL, 1, '2026-11-24 22:54:15', '2026-11-24 22:54:15'),
(12, 'PPID', 'ppid', NULL, 1, '2026-11-24 22:54:15', '2026-11-24 22:54:15'),
(13, 'Operator Berita', 'operator-berita', NULL, 1, '2026-11-24 22:54:15', '2026-11-24 22:54:15');

-- --------------------------------------------------------

--
-- Table structure for table `task_notifications`
--

CREATE TABLE `task_notifications` (
  `id` bigint(20) UNSIGNED NOT NULL,
  `user_id` bigint(20) UNSIGNED NOT NULL,
  `notifiable_type` varchar(255) DEFAULT NULL,
  `notifiable_id` bigint(20) UNSIGNED DEFAULT NULL,
  `title` varchar(255) NOT NULL,
  `message` text NOT NULL,
  `is_completed` tinyint(1) NOT NULL DEFAULT 0,
  `due_date` date DEFAULT NULL,
  `completed_at` timestamp NULL DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `task_notifications`
--

INSERT INTO `task_notifications` (`id`, `user_id`, `notifiable_type`, `notifiable_id`, `title`, `message`, `is_completed`, `due_date`, `completed_at`, `created_at`, `updated_at`) VALUES
(1, 6, 'App\\Models\\Disposition', 1, 'Tugas mendekati tenggat: Tinjau lokasi jalan berlubang RT 01 RW 03', 'Tenggat 28 November 2026.', 0, '2026-11-28', NULL, '2026-11-24 22:54:35', '2026-11-24 22:54:35'),
(2, 6, 'App\\Models\\Disposition', 2, 'Tugas mendekati tenggat: Perbaiki lampu jalan padam di Dusun B', 'Tenggat 30 November 2026.', 0, '2026-11-30', NULL, '2026-11-24 22:54:35', '2026-11-24 22:54:35'),
(3, 6, 'App\\Models\\Disposition', 3, 'Tugas mendekati tenggat: Bersihkan saluran tersumbat RT 04 RW 02', 'Tenggat 27 November 2026.', 0, '2026-11-27', NULL, '2026-11-24 22:54:35', '2026-11-24 22:54:35'),
(4, 4, 'App\\Models\\Disposition', 4, 'Tugas mendekati tenggat: Percepat penyelesaian permohonan yang melewati SLA', 'Tenggat 26 November 2026.', 0, '2026-11-26', NULL, '2026-11-24 22:54:35', '2026-11-24 22:54:35');

-- --------------------------------------------------------

--
-- Table structure for table `users`
--

CREATE TABLE `users` (
  `id` bigint(20) UNSIGNED NOT NULL,
  `name` varchar(255) NOT NULL,
  `nik` varchar(16) DEFAULT NULL,
  `email` varchar(255) NOT NULL,
  `phone_number` varchar(255) DEFAULT NULL,
  `photo_path` varchar(255) DEFAULT NULL,
  `office_address` varchar(255) DEFAULT NULL,
  `period` varchar(255) DEFAULT NULL,
  `vision` text DEFAULT NULL,
  `missions` text DEFAULT NULL,
  `email_verified_at` timestamp NULL DEFAULT NULL,
  `password` varchar(255) NOT NULL,
  `pin` varchar(255) DEFAULT NULL,
  `role` enum('warga','staff','kades') NOT NULL DEFAULT 'warga',
  `staff_role_id` bigint(20) UNSIGNED DEFAULT NULL,
  `is_active` tinyint(1) NOT NULL DEFAULT 1,
  `last_login_at` timestamp NULL DEFAULT NULL,
  `last_login_ip` varchar(45) DEFAULT NULL,
  `remember_token` varchar(100) DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `users`
--

INSERT INTO `users` (`id`, `name`, `nik`, `email`, `phone_number`, `photo_path`, `office_address`, `period`, `vision`, `missions`, `email_verified_at`, `password`, `pin`, `role`, `staff_role_id`, `is_active`, `last_login_at`, `last_login_ip`, `remember_token`, `created_at`, `updated_at`) VALUES
(1, 'Kepala Desa Penambangan', NULL, 'kades@penambangan.test', NULL, NULL, NULL, NULL, NULL, NULL, NULL, '$2y$12$Ax77/PFWCLFuENzppNgO9uWg9XupK.1/rLrPWSJIeKDYojkZyb8eC', '$2y$12$prqQJlwvM.LtNtFhTglvS.RdXsSb4nHd7yJbr8SI2AF3dPi1c4Lj2', 'kades', 1, 1, '2026-11-25 02:22:11', '127.0.0.1', NULL, '2026-11-24 22:54:16', '2026-11-25 02:22:11'),
(2, 'Budi Santoso', NULL, 'sekdes@penambangan.test', NULL, NULL, NULL, NULL, NULL, NULL, NULL, '$2y$12$kffz3t2YVlTOoHASp4jGwebBLCw6iMFR4ny2tIcqBjahAillnJDnK', '$2y$12$8yKzAU3nWMZagzXerFKiKeWXrPNpjAE7mdv4pGXhKbdpn5LuDfW66', 'staff', 2, 1, NULL, NULL, NULL, '2026-11-24 22:54:16', '2026-11-24 22:54:16'),
(3, 'Admin Sistem Desa', NULL, 'admin@penambangan.test', NULL, NULL, NULL, NULL, NULL, NULL, NULL, '$2y$12$/ACMdno8EKEJH6i8jlux5.770KDd7OlgGYkDNQvXtmjleBsGJLz/G', '$2y$12$cuxHywSyCeF2tNJYcv1Swulq.PT69B6VZb.teErCKz5aL8GiUgDne', 'staff', 3, 1, NULL, NULL, NULL, '2026-11-24 22:54:17', '2026-11-24 22:54:17'),
(4, 'Siti Aminah', NULL, 'staff@penambangan.test', NULL, NULL, NULL, NULL, NULL, NULL, NULL, '$2y$12$BpbXUhuFhNNYQgR4dFFS9OSx5stPoyLM1mFfEk0ByvRTCzivaIvzS', '$2y$12$cUoj2wtqT7IheSRQmJgzx./3qP5P/uqAX4rJ50E/EZd2kHsF7ThNy', 'staff', 9, 1, '2026-11-24 22:59:30', '127.0.0.1', NULL, '2026-11-24 22:54:17', '2026-11-24 22:59:30'),
(5, 'Andi Pratama', NULL, 'administrasi@penambangan.test', NULL, NULL, NULL, NULL, NULL, NULL, NULL, '$2y$12$SEurnKiN43z4/7C7Q1gSZ.7HOa3yeo/auvdGw/ArZra1k/jCvPnbC', '$2y$12$vKjvJKNR7mTLQzOxBM8Bqutl2Uh77WQvVLUan9Yg03K.uvpvynrsK', 'staff', 10, 1, NULL, NULL, NULL, '2026-11-24 22:54:18', '2026-11-24 22:54:18'),
(6, 'Dewi Lestari', NULL, 'pembangunan@penambangan.test', NULL, NULL, NULL, NULL, NULL, NULL, NULL, '$2y$12$5DqaJtA8gw/Dz.lL0etZB.OiHgRtjVzSvOJ2vhhGQfekJ8K.EkPQG', '$2y$12$LIUbNv7rjuGSy66zljYr.eYp0hTD/3Tz8/ikIdB.YOnwbn4nnMc4G', 'staff', 11, 1, NULL, NULL, NULL, '2026-11-24 22:54:18', '2026-11-24 22:54:18'),
(7, 'Rina Wulandari', NULL, 'ppid@penambangan.test', NULL, NULL, NULL, NULL, NULL, NULL, NULL, '$2y$12$TRnPebyoCuoosgMeD5QNmemz8MGvtu27Jp15xptSfP4z8LpWQRZOy', '$2y$12$j1hL/qWdHvtuP8TFTnLBz.Ic0/jSbe9FOw.4uxD/i/VboBCVtOeQa', 'staff', 12, 1, NULL, NULL, NULL, '2026-11-24 22:54:18', '2026-11-24 22:54:18'),
(8, 'Operator Berita Desa', NULL, 'berita@penambangan.test', NULL, NULL, NULL, NULL, NULL, NULL, NULL, '$2y$12$pC9O2KSByeb3FlhA1KThiuNLPlv3yObZs/63Nv.mBM2CodBkr7lN2', '$2y$12$ky2SmduX2S49pFksdlXFIOkcB9dAhtcialQIl.I2HJwqUZPsYr3e2', 'staff', 13, 1, NULL, NULL, NULL, '2026-11-24 22:54:19', '2026-11-24 22:54:19'),
(9, 'Operator Database Desa', NULL, 'database@penambangan.test', NULL, NULL, NULL, NULL, NULL, NULL, NULL, '$2y$12$j3w4ebIxrXal7wXU168Y4uFqn.663Y5F6QVtz9MY1bY9R6gWUa0y.', '$2y$12$kSgR4Ez2..lfrPz39nQlweMJp.FVrGkwJAtvPZR6khqYkEtcHZpCG', 'staff', 8, 1, NULL, NULL, NULL, '2026-11-24 22:54:19', '2026-11-24 22:54:19'),
(10, 'Staff Keuangan Desa', NULL, 'keuangan@penambangan.test', NULL, NULL, NULL, NULL, NULL, NULL, NULL, '$2y$12$elmvPtpyuie39V0P5sfZDOHiSLuKSYQToNaGgqRcoWUB8Gpv.Ecr.', '$2y$12$HvXoYQU.A3iagHCsZ1k7FeHdUwFKOswwxFFqprcyu2C7eD02m4Oba', 'staff', 4, 1, NULL, NULL, NULL, '2026-11-24 22:54:20', '2026-11-24 22:54:20'),
(11, 'Warga Demo', NULL, 'demo.warga@penambangan.test', '081234500000', NULL, NULL, NULL, NULL, NULL, '2026-11-24 22:54:20', '$2y$12$i1dyJ51ct0PnBixK4DsnUe/O.zADKU9o/Elqf7zZJbqxIHZGt7rnG', NULL, 'warga', NULL, 1, NULL, NULL, NULL, '2026-11-24 22:54:20', '2026-11-24 22:54:20'),
(12, 'Axl Rafael Gladwin', NULL, 'axlrafa3l@gmail.com', '081357697808', NULL, NULL, NULL, NULL, NULL, NULL, '$2y$12$bLgsV0RWUae95whuBXhGxO6REM4QxMOed9OwFJ4TYJWvlLdJ9HTaS', NULL, 'warga', NULL, 1, '2026-11-24 23:39:03', '127.0.0.1', NULL, '2026-11-24 23:38:58', '2026-11-24 23:39:03');

-- --------------------------------------------------------

--
-- Table structure for table `village_events`
--

CREATE TABLE `village_events` (
  `id` bigint(20) UNSIGNED NOT NULL,
  `title` varchar(255) NOT NULL,
  `slug` varchar(255) NOT NULL,
  `description` text DEFAULT NULL,
  `location` varchar(255) DEFAULT NULL,
  `category` varchar(255) DEFAULT NULL COMMENT 'Mis. Musyawarah, Kesehatan, Sosial',
  `start_at` datetime NOT NULL,
  `end_at` datetime DEFAULT NULL,
  `is_public` tinyint(1) NOT NULL DEFAULT 1 COMMENT 'Tampil di kalender warga atau internal saja',
  `created_by` bigint(20) UNSIGNED NOT NULL,
  `updated_by` bigint(20) UNSIGNED DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `village_events`
--

INSERT INTO `village_events` (`id`, `title`, `slug`, `description`, `location`, `category`, `start_at`, `end_at`, `is_public`, `created_by`, `updated_by`, `created_at`, `updated_at`) VALUES
(1, 'Peringatan Hari Kemerdekaan RI', 'peringatan-hari-kemerdekaan-ri-20261011', 'Agenda contoh (data demo). Warga dipersilakan hadir sesuai undangan.', 'Lapangan Desa', 'Budaya', '2026-10-11 08:00:00', '2026-10-11 11:00:00', 1, 5, NULL, '2026-11-24 22:54:21', '2026-11-24 22:54:21'),
(2, 'Musyawarah Desa Penyusunan RKPDes', 'musyawarah-desa-penyusunan-rkpdes-20261105', 'Agenda contoh (data demo). Warga dipersilakan hadir sesuai undangan.', 'Balai Desa', 'Musyawarah', '2026-11-05 19:30:00', '2026-11-05 22:30:00', 1, 5, NULL, '2026-11-24 22:54:21', '2026-11-24 22:54:21'),
(3, 'Posyandu Balita Dusun A', 'posyandu-balita-dusun-a-20261117', 'Agenda contoh (data demo). Warga dipersilakan hadir sesuai undangan.', 'Balai Dusun A', 'Posyandu', '2026-11-17 08:30:00', '2026-11-17 11:30:00', 1, 5, NULL, '2026-11-24 22:54:21', '2026-11-24 22:54:21'),
(4, 'Rapat Koordinasi Pemerintah Desa', 'rapat-koordinasi-pemerintah-desa-20261127', 'Agenda contoh (data demo). Warga dipersilakan hadir sesuai undangan.', 'Kantor Desa', 'Rapat', '2026-11-27 09:00:00', '2026-11-27 12:00:00', 1, 5, NULL, '2026-11-24 22:54:21', '2026-11-24 22:54:21'),
(5, 'Musyawarah Dusun A', 'musyawarah-dusun-a-20261129', 'Agenda contoh (data demo). Warga dipersilakan hadir sesuai undangan.', 'Balai Dusun A', 'Musyawarah', '2026-11-29 19:30:00', '2026-11-29 22:30:00', 1, 5, NULL, '2026-11-24 22:54:21', '2026-11-24 22:54:21'),
(6, 'Rapat Evaluasi Pembangunan (Internal)', 'rapat-evaluasi-pembangunan-internal-20261130', 'Agenda contoh (data demo). Warga dipersilakan hadir sesuai undangan.', 'Ruang Rapat Kantor Desa', 'Rapat', '2026-11-30 13:00:00', '2026-11-30 16:00:00', 0, 5, NULL, '2026-11-24 22:54:21', '2026-11-24 22:54:21'),
(7, 'Posyandu Balita Dusun B', 'posyandu-balita-dusun-b-20261201', 'Agenda contoh (data demo). Warga dipersilakan hadir sesuai undangan.', 'Balai Dusun B', 'Posyandu', '2026-12-01 08:30:00', '2026-12-01 11:30:00', 1, 5, NULL, '2026-11-24 22:54:21', '2026-11-24 22:54:21'),
(8, 'Gotong Royong RT 02 RW 01', 'gotong-royong-rt-02-rw-01-20261204', 'Agenda contoh (data demo). Warga dipersilakan hadir sesuai undangan.', 'Lingkungan RT 02 RW 01', 'Gotong Royong', '2026-12-04 06:30:00', '2026-12-04 09:30:00', 1, 5, NULL, '2026-11-24 22:54:21', '2026-11-24 22:54:21'),
(9, 'Pelatihan UMKM Digital Angkatan 2', 'pelatihan-umkm-digital-angkatan-2-20261207', 'Agenda contoh (data demo). Warga dipersilakan hadir sesuai undangan.', 'Balai Desa', 'Pelatihan', '2026-12-07 09:00:00', '2026-12-07 12:00:00', 1, 5, NULL, '2026-11-24 22:54:21', '2026-11-24 22:54:21'),
(10, 'Senam Sehat Lansia', 'senam-sehat-lansia-20261209', 'Agenda contoh (data demo). Warga dipersilakan hadir sesuai undangan.', 'Lapangan Desa', 'Kegiatan Desa', '2026-12-09 07:00:00', '2026-12-09 10:00:00', 1, 5, NULL, '2026-11-24 22:54:21', '2026-11-24 22:54:21'),
(11, 'Penyaluran Bantuan Sosial Tahap 4', 'penyaluran-bantuan-sosial-tahap-4-20261213', 'Agenda contoh (data demo). Warga dipersilakan hadir sesuai undangan.', 'Balai Desa', 'Kegiatan Desa', '2026-12-13 09:00:00', '2026-12-13 12:00:00', 1, 5, NULL, '2026-11-24 22:54:21', '2026-11-24 22:54:21'),
(12, 'Rapat BPD dan Pemerintah Desa', 'rapat-bpd-dan-pemerintah-desa-20261216', 'Agenda contoh (data demo). Warga dipersilakan hadir sesuai undangan.', 'Kantor Desa', 'Rapat', '2026-12-16 19:30:00', '2026-12-16 22:30:00', 1, 5, NULL, '2026-11-24 22:54:21', '2026-11-24 22:54:21'),
(13, 'Kerja Bakti Sungai Mangetan Kanal', 'kerja-bakti-sungai-mangetan-kanal-20261220', 'Agenda contoh (data demo). Warga dipersilakan hadir sesuai undangan.', 'Bantaran Sungai Mangetan Kanal', 'Gotong Royong', '2026-12-20 06:30:00', '2026-12-20 09:30:00', 1, 5, NULL, '2026-11-24 22:54:21', '2026-11-24 22:54:21');

-- --------------------------------------------------------

--
-- Table structure for table `village_histories`
--

CREATE TABLE `village_histories` (
  `id` bigint(20) UNSIGNED NOT NULL,
  `title` varchar(255) NOT NULL,
  `slug` varchar(255) NOT NULL,
  `year` varchar(4) NOT NULL,
  `period` varchar(255) DEFAULT NULL COMMENT 'Mis. "2018-2020" bila berupa rentang',
  `description` text NOT NULL,
  `cover_image` varchar(255) DEFAULT NULL,
  `category` enum('sejarah','pembangunan','prestasi') NOT NULL DEFAULT 'pembangunan',
  `order_number` int(10) UNSIGNED NOT NULL DEFAULT 0,
  `created_by` bigint(20) UNSIGNED NOT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `village_histories`
--

INSERT INTO `village_histories` (`id`, `title`, `slug`, `year`, `period`, `description`, `cover_image`, `category`, `order_number`, `created_by`, `created_at`, `updated_at`) VALUES
(1, 'Berdirinya Pasar Penambangan (Pasar Surungan)', 'berdirinya-pasar-penambangan-pasar-surungan', '1912', NULL, 'Pasar Penambangan, yang oleh warga sekitar lebih dikenal dengan nama Pasar Surungan, mulai berdiri di atas lahan seluas kurang lebih 3.400 meter persegi di tepi Kali Surabaya dan Kali Pelayaran. Berdasarkan catatan surat tanah (kretek) yang masih tersimpan, keberadaannya menjadikan pasar ini salah satu pasar tradisional tertua di Kabupaten Sidoarjo. Nama \"Surungan\" dipercaya berasal dari kebiasaan pedagang dan pembeli yang menyeberangi sungai dengan tambang (rakit) dan kerap berhenti sejenak di tengah sungai.', NULL, 'sejarah', 1, 1, '2026-11-24 22:54:20', '2026-11-24 22:54:20'),
(2, 'Masuk Nominasi Program Revitalisasi Sungai SIDO RESIK', 'masuk-nominasi-program-revitalisasi-sungai-sido-resik', '2023', NULL, 'Desa Penambangan terpilih sebagai salah satu dari 10 nominasi dalam program Revitalisasi Fungsi Kali (SIDO RESIK) yang digagas Pemerintah Kabupaten Sidoarjo. Aliran Kali Mangetan yang jernih dan memiliki spot menyerupai arum jeram mendorong pemerintah desa bersama pengurus RT/RW, PKK, dan Karang Taruna mengembangkan kawasan tersebut menjadi destinasi wisata sungai bernama Mangetan Kanal.', NULL, 'prestasi', 2, 1, '2026-11-24 22:54:20', '2026-11-24 22:54:20'),
(3, 'Pelaksanaan TNI Manunggal Membangun Desa (TMMD) ke-120', 'pelaksanaan-tni-manunggal-membangun-desa-tmmd-ke-120', '2024', '8 Mei – 6 Juni 2024', 'Selama 30 hari, Desa Penambangan menjadi lokasi pelaksanaan TMMD ke-120 Tahun Anggaran 2024. Sekitar 150 personel gabungan TNI, Polri, dan instansi Pemerintah Kabupaten Sidoarjo dikerahkan untuk mempercepat pembangunan infrastruktur desa, dengan puluhan rumah warga turut menjadi tempat tinggal sementara satuan tugas selama program berlangsung.', NULL, 'pembangunan', 3, 1, '2026-11-24 22:54:20', '2026-11-24 22:54:20'),
(4, 'Peresmian Pasar Wisata Surungan', 'peresmian-pasar-wisata-surungan', '2025', NULL, 'Pasar Surungan yang telah berdiri lebih dari seabad diresmikan kembali sebagai Pasar Wisata Surungan oleh Kepala Dinas Pemuda, Olahraga, Kebudayaan, dan Pariwisata Kabupaten Sidoarjo. Peresmian ini menandai babak baru pelestarian pasar bersejarah tersebut sekaligus penguatan potensi wisata sungai dan ekonomi lokal warga Desa Penambangan.', NULL, 'pembangunan', 4, 1, '2026-11-24 22:54:20', '2026-11-24 22:54:20');

-- --------------------------------------------------------

--
-- Table structure for table `village_officials`
--

CREATE TABLE `village_officials` (
  `id` bigint(20) UNSIGNED NOT NULL,
  `name` varchar(255) NOT NULL,
  `title` varchar(255) DEFAULT NULL COMMENT 'Gelar akademik, mis. S.H., S.Pd.',
  `position` varchar(255) NOT NULL,
  `email` varchar(255) DEFAULT NULL,
  `phone_number` varchar(255) DEFAULT NULL,
  `office_address` varchar(255) DEFAULT NULL,
  `period` varchar(255) DEFAULT NULL COMMENT 'Periode menjabat, mis. 2020–2026',
  `photo_path` varchar(255) DEFAULT NULL,
  `phone` varchar(255) DEFAULT NULL COMMENT 'Kontak resmi kantor desa',
  `email_official` varchar(255) DEFAULT NULL COMMENT 'Email dinas/resmi',
  `office_hours` varchar(255) DEFAULT NULL COMMENT 'Jam pelayanan, mis. Senin-Jumat 08.00-16.00',
  `vision` text DEFAULT NULL COMMENT 'Visi jabatan',
  `missions` text DEFAULT NULL,
  `mission` text DEFAULT NULL COMMENT 'Misi jabatan',
  `bio` text DEFAULT NULL COMMENT 'Narasi singkat tentang perangkat ini',
  `order_number` int(10) UNSIGNED NOT NULL DEFAULT 0,
  `is_active` tinyint(1) NOT NULL DEFAULT 1,
  `source_url` varchar(255) DEFAULT NULL,
  `source_type` varchar(255) DEFAULT NULL COMMENT 'mis. berita_resmi, dummy_demo',
  `scraped_at` timestamp NULL DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  `user_id` bigint(20) UNSIGNED DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `village_officials`
--

INSERT INTO `village_officials` (`id`, `name`, `title`, `position`, `email`, `phone_number`, `office_address`, `period`, `photo_path`, `phone`, `email_official`, `office_hours`, `vision`, `missions`, `mission`, `bio`, `order_number`, `is_active`, `source_url`, `source_type`, `scraped_at`, `created_at`, `updated_at`, `user_id`) VALUES
(1, 'Helmy Firmansyah', 'S.H.', 'Kepala Desa', NULL, NULL, NULL, '2020–2026', NULL, NULL, NULL, 'Senin–Jumat 08.00–16.00 WIB', NULL, NULL, NULL, NULL, 1, 1, 'https://balongbendo.sidoarjokab.go.id/index-1.php', 'berita_resmi', '2026-11-24 22:54:20', '2026-11-24 22:54:20', '2026-11-24 22:54:20', 1),
(2, 'Budi Santoso', NULL, 'Sekretaris Desa', NULL, NULL, NULL, NULL, NULL, NULL, NULL, 'Senin–Jumat 08.00–16.00 WIB', NULL, NULL, NULL, NULL, 2, 1, NULL, 'user_input', NULL, '2026-11-24 22:54:20', '2026-11-24 22:54:20', 2),
(3, 'Admin Sistem Desa', NULL, 'Admin Sistem', NULL, NULL, NULL, NULL, NULL, NULL, NULL, 'Senin–Jumat 08.00–16.00 WIB', NULL, NULL, NULL, NULL, 3, 1, NULL, 'user_input', NULL, '2026-11-24 22:54:20', '2026-11-24 22:54:20', 3),
(4, 'Siti Aminah', NULL, 'Staff Pelayanan', NULL, NULL, NULL, NULL, NULL, NULL, NULL, 'Senin–Jumat 08.00–15.00 WIB', NULL, NULL, NULL, NULL, 4, 1, NULL, 'user_input', NULL, '2026-11-24 22:54:20', '2026-11-24 22:54:20', 4),
(5, 'Andi Pratama', NULL, 'Staff Administrasi', NULL, NULL, NULL, NULL, NULL, NULL, NULL, 'Senin–Jumat 08.00–15.00 WIB', NULL, NULL, NULL, NULL, 5, 1, NULL, 'user_input', NULL, '2026-11-24 22:54:20', '2026-11-24 22:54:20', 5),
(6, 'Dewi Lestari', NULL, 'Staff Pembangunan', NULL, NULL, NULL, NULL, NULL, NULL, NULL, 'Senin–Jumat 08.00–15.00 WIB', NULL, NULL, NULL, NULL, 6, 1, NULL, 'user_input', NULL, '2026-11-24 22:54:20', '2026-11-24 22:54:20', 6),
(7, 'Rina Wulandari', NULL, 'PPID (Pejabat Pengelola Informasi & Dokumentasi)', NULL, NULL, NULL, NULL, NULL, NULL, NULL, 'Senin–Jumat 08.00–15.00 WIB', NULL, NULL, NULL, NULL, 7, 1, NULL, 'user_input', NULL, '2026-11-24 22:54:20', '2026-11-24 22:54:20', 7),
(8, 'Operator Berita Desa', NULL, 'Operator Berita & Publikasi', NULL, NULL, NULL, NULL, NULL, NULL, NULL, 'Senin–Jumat 08.00–15.00 WIB', NULL, NULL, NULL, NULL, 8, 1, NULL, 'user_input', NULL, '2026-11-24 22:54:20', '2026-11-24 22:54:20', 8),
(9, 'Operator Database Desa', NULL, 'Operator Sistem Informasi Desa', NULL, NULL, NULL, NULL, NULL, NULL, NULL, 'Senin–Jumat 08.00–15.00 WIB', NULL, NULL, NULL, NULL, 9, 1, NULL, 'user_input', NULL, '2026-11-24 22:54:20', '2026-11-24 22:54:20', 9),
(10, 'Staff Keuangan Desa', NULL, 'Kaur Keuangan', NULL, NULL, NULL, NULL, NULL, NULL, NULL, 'Senin–Jumat 08.00–15.00 WIB', NULL, NULL, NULL, NULL, 10, 1, NULL, 'user_input', NULL, '2026-11-24 22:54:20', '2026-11-24 22:54:20', 10);

-- --------------------------------------------------------

--
-- Table structure for table `village_profiles`
--

CREATE TABLE `village_profiles` (
  `id` bigint(20) UNSIGNED NOT NULL,
  `village_name` varchar(255) NOT NULL DEFAULT 'Desa Penambangan',
  `district_name` varchar(255) NOT NULL DEFAULT 'Kecamatan Balongbendo',
  `regency_name` varchar(255) NOT NULL DEFAULT 'Kabupaten Sidoarjo',
  `province_name` varchar(255) NOT NULL DEFAULT 'Jawa Timur',
  `vision` text DEFAULT NULL,
  `missions` longtext CHARACTER SET utf8mb4 COLLATE utf8mb4_bin DEFAULT NULL COMMENT 'Array string poin-poin misi' CHECK (json_valid(`missions`)),
  `history` text DEFAULT NULL,
  `welcome_message` text DEFAULT NULL COMMENT 'Sambutan Kepala Desa',
  `office_address` varchar(255) DEFAULT NULL,
  `office_phone` varchar(255) DEFAULT NULL,
  `office_email` varchar(255) DEFAULT NULL,
  `service_hours` varchar(255) DEFAULT NULL,
  `dusun_count` int(10) UNSIGNED DEFAULT NULL,
  `boundaries` longtext CHARACTER SET utf8mb4 COLLATE utf8mb4_bin DEFAULT NULL COMMENT 'Batas wilayah utara/selatan/timur/barat' CHECK (json_valid(`boundaries`)),
  `source_url` varchar(255) DEFAULT NULL,
  `source_type` varchar(255) DEFAULT NULL COMMENT 'mis. wikipedia, berita_resmi, blog_bpd, dummy',
  `source_note` text DEFAULT NULL COMMENT 'Keterangan/atribusi ditampilkan di halaman publik',
  `scraped_at` timestamp NULL DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `village_profiles`
--

INSERT INTO `village_profiles` (`id`, `village_name`, `district_name`, `regency_name`, `province_name`, `vision`, `missions`, `history`, `welcome_message`, `office_address`, `office_phone`, `office_email`, `service_hours`, `dusun_count`, `boundaries`, `source_url`, `source_type`, `source_note`, `scraped_at`, `created_at`, `updated_at`) VALUES
(1, 'Desa Penambangan', 'Kecamatan Balongbendo', 'Kabupaten Sidoarjo', 'Jawa Timur', 'Mewujudkan Desa Penambangan yang mandiri dan sejahtera melalui pengembangan potensi wisata sungai, pelestarian Pasar Surungan sebagai warisan sejarah, dan tata kelola pemerintahan desa yang transparan serta partisipatif.', '[\"Mengembangkan kawasan wisata sungai Mangetan Kanal sebagai penggerak ekonomi dan pariwisata desa.\",\"Melestarikan dan merevitalisasi Pasar Surungan sebagai warisan sejarah sekaligus pusat perekonomian warga.\",\"Melanjutkan semangat gotong-royong pembangunan infrastruktur desa yang partisipatif, sebagaimana diteladankan program TMMD.\",\"Meningkatkan pelayanan publik yang transparan, cepat, dan mudah diakses secara digital.\"]', 'Desa Penambangan berada di Kecamatan Balongbendo, Kabupaten Sidoarjo, Jawa Timur, dan dikenal dengan Pasar Surungan yang telah berdiri sejak tahun 1912 - kini direvitalisasi menjadi pasar wisata modern (diresmikan bertahap pada Desember 2024 dan November 2025). Desa ini juga memiliki ikon wisata sungai Mangetan Kanal yang sempat masuk nominasi 10 besar SIDO RESIK 2023, serta menjadi lokasi pelaksanaan TMMD ke-120 pada Mei-Juni 2024.', NULL, NULL, NULL, NULL, NULL, 3, NULL, 'https://balongbendo.sidoarjokab.go.id/index-1.php', 'berita_resmi', 'Dikompilasi dari berita resmi Pemerintah Kabupaten Sidoarjo/Kecamatan Balongbendo dan Wikipedia per September 2026 (Pasar Surungan, TMMD ke-120, wisata Mangetan Kanal). Mohon dikonfirmasi & dilengkapi oleh perangkat Desa Penambangan.', '2026-11-24 22:54:16', '2026-11-24 22:54:16', '2026-11-24 22:54:16');

-- --------------------------------------------------------

--
-- Table structure for table `village_programs`
--

CREATE TABLE `village_programs` (
  `id` bigint(20) UNSIGNED NOT NULL,
  `name` varchar(255) NOT NULL,
  `code` varchar(255) DEFAULT NULL,
  `description` text DEFAULT NULL,
  `category` enum('fisik','non_fisik') NOT NULL DEFAULT 'fisik',
  `budget_planned` decimal(15,2) NOT NULL DEFAULT 0.00,
  `funding_source` varchar(255) DEFAULT NULL COMMENT 'Mis. Dana Desa, APBD, Swadaya',
  `start_date` date NOT NULL,
  `end_date` date DEFAULT NULL,
  `status` enum('planned','ongoing','completed','delayed') NOT NULL DEFAULT 'planned',
  `pic_user_id` bigint(20) UNSIGNED NOT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `village_programs`
--

INSERT INTO `village_programs` (`id`, `name`, `code`, `description`, `category`, `budget_planned`, `funding_source`, `start_date`, `end_date`, `status`, `pic_user_id`, `created_at`, `updated_at`) VALUES
(1, 'Pembangunan Jalan Dusun A', 'PRG-01', 'Program contoh (data demo) bidang pembangunan fisik Desa Penambangan.', 'fisik', 350000000.00, 'Dana Desa', '2026-06-28', '2027-01-14', 'ongoing', 6, '2026-11-24 22:54:21', '2026-11-24 22:54:21'),
(2, 'Pembangunan Drainase RT 03 RW 02', 'PRG-02', 'Program contoh (data demo) bidang pembangunan fisik Desa Penambangan.', 'fisik', 120000000.00, 'Dana Desa', '2026-07-28', '2027-01-24', 'ongoing', 6, '2026-11-24 22:54:21', '2026-11-24 22:54:21'),
(3, 'Rehabilitasi Balai Dusun B', 'PRG-03', 'Program contoh (data demo) bidang pembangunan fisik Desa Penambangan.', 'fisik', 180000000.00, 'ADD', '2026-03-30', '2026-11-15', 'delayed', 6, '2026-11-24 22:54:21', '2026-11-24 22:54:21'),
(4, 'Pemasangan Penerangan Jalan Umum', 'PRG-04', 'Program contoh (data demo) bidang pembangunan fisik Desa Penambangan.', 'fisik', 95000000.00, 'Dana Desa', '2026-05-09', '2026-10-16', 'completed', 6, '2026-11-24 22:54:21', '2026-11-24 22:54:21'),
(5, 'Pelatihan UMKM Digital', 'PRG-05', 'Program contoh (data demo) bidang pemberdayaan/non-fisik Desa Penambangan.', 'non_fisik', 45000000.00, 'ADD', '2026-08-17', '2026-12-25', 'ongoing', 2, '2026-11-24 22:54:21', '2026-11-24 22:54:21'),
(6, 'Posyandu dan Gizi Balita', 'PRG-06', 'Program contoh (data demo) bidang pemberdayaan/non-fisik Desa Penambangan.', 'non_fisik', 60000000.00, 'ADD', '2026-05-09', '2027-03-05', 'ongoing', 4, '2026-11-24 22:54:21', '2026-11-24 22:54:21'),
(7, 'Bank Sampah Desa', 'PRG-07', 'Program contoh (data demo) bidang pembangunan fisik Desa Penambangan.', 'fisik', 75000000.00, 'Dana Desa', '2026-12-10', '2027-03-25', 'planned', 2, '2026-11-24 22:54:21', '2026-11-24 22:54:21'),
(8, 'Pembangunan Gapura Batas Desa', 'PRG-08', 'Program contoh (data demo) bidang pembangunan fisik Desa Penambangan.', 'fisik', 55000000.00, 'PAD', '2026-09-26', '2027-01-24', 'ongoing', 6, '2026-11-24 22:54:21', '2026-11-24 22:54:21'),
(9, 'Pengembangan Sistem Informasi Desa (Otak Desa)', 'PRG-09', 'Program contoh (data demo) bidang pemberdayaan/non-fisik Desa Penambangan.', 'non_fisik', 40000000.00, 'ADD', '2026-05-29', '2026-12-15', 'ongoing', 2, '2026-11-24 22:54:21', '2026-11-24 22:54:21'),
(10, 'Pengerasan Jalan Usaha Tani', 'PRG-10', 'Program contoh (data demo) bidang pembangunan fisik Desa Penambangan.', 'fisik', 210000000.00, 'Dana Desa', '2026-06-28', '2027-01-27', 'ongoing', 6, '2026-11-24 22:54:21', '2026-11-24 22:54:21'),
(11, 'Bantuan Langsung Tunai Dana Desa', 'PRG-11', 'Program contoh (data demo) bidang pemberdayaan/non-fisik Desa Penambangan.', 'non_fisik', 180000000.00, 'Dana Desa', '2026-05-09', '2027-02-13', 'ongoing', 4, '2026-11-24 22:54:21', '2026-11-24 22:54:21');

--
-- Indexes for dumped tables
--

--
-- Indexes for table `ai_conversations`
--
ALTER TABLE `ai_conversations`
  ADD PRIMARY KEY (`id`),
  ADD KEY `ai_conversations_user_id_foreign` (`user_id`),
  ADD KEY `ai_conversations_session_id_index` (`session_id`);

--
-- Indexes for table `ai_messages`
--
ALTER TABLE `ai_messages`
  ADD PRIMARY KEY (`id`),
  ADD KEY `ai_messages_ai_conversation_id_foreign` (`ai_conversation_id`);

--
-- Indexes for table `ai_message_sources`
--
ALTER TABLE `ai_message_sources`
  ADD PRIMARY KEY (`id`),
  ADD KEY `ai_message_sources_ai_message_id_foreign` (`ai_message_id`),
  ADD KEY `ai_message_sources_document_id_foreign` (`document_id`);

--
-- Indexes for table `apbdes_items`
--
ALTER TABLE `apbdes_items`
  ADD PRIMARY KEY (`id`),
  ADD KEY `apbdes_items_village_program_id_foreign` (`village_program_id`),
  ADD KEY `apbdes_items_year_component_index` (`year`,`component`);

--
-- Indexes for table `archive_access_logs`
--
ALTER TABLE `archive_access_logs`
  ADD PRIMARY KEY (`id`),
  ADD KEY `archive_access_logs_resident_archive_id_foreign` (`resident_archive_id`),
  ADD KEY `archive_access_logs_user_id_foreign` (`user_id`);

--
-- Indexes for table `audit_logs`
--
ALTER TABLE `audit_logs`
  ADD PRIMARY KEY (`id`),
  ADD KEY `audit_logs_user_id_foreign` (`user_id`),
  ADD KEY `audit_logs_module_action_index` (`module`,`action`),
  ADD KEY `audit_logs_created_at_index` (`created_at`);

--
-- Indexes for table `budget_realizations`
--
ALTER TABLE `budget_realizations`
  ADD PRIMARY KEY (`id`),
  ADD KEY `budget_realizations_recorded_by_foreign` (`recorded_by`),
  ADD KEY `budget_realizations_village_program_id_period_year_index` (`village_program_id`,`period_year`);

--
-- Indexes for table `cache`
--
ALTER TABLE `cache`
  ADD PRIMARY KEY (`key`),
  ADD KEY `cache_expiration_index` (`expiration`);

--
-- Indexes for table `cache_locks`
--
ALTER TABLE `cache_locks`
  ADD PRIMARY KEY (`key`),
  ADD KEY `cache_locks_expiration_index` (`expiration`);

--
-- Indexes for table `complaints`
--
ALTER TABLE `complaints`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `complaints_complaint_number_unique` (`complaint_number`),
  ADD KEY `complaints_user_id_foreign` (`user_id`),
  ADD KEY `complaints_status_index` (`status`);

--
-- Indexes for table `complaint_responses`
--
ALTER TABLE `complaint_responses`
  ADD PRIMARY KEY (`id`),
  ADD KEY `complaint_responses_complaint_id_foreign` (`complaint_id`),
  ADD KEY `complaint_responses_user_id_foreign` (`user_id`);

--
-- Indexes for table `development_progress`
--
ALTER TABLE `development_progress`
  ADD PRIMARY KEY (`id`),
  ADD KEY `development_progress_village_program_id_foreign` (`village_program_id`),
  ADD KEY `development_progress_reported_by_foreign` (`reported_by`);

--
-- Indexes for table `dispositions`
--
ALTER TABLE `dispositions`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `dispositions_disposition_number_unique` (`disposition_number`),
  ADD KEY `dispositions_from_user_id_foreign` (`from_user_id`),
  ADD KEY `dispositions_to_user_id_foreign` (`to_user_id`),
  ADD KEY `dispositions_related_type_related_id_index` (`related_type`,`related_id`);

--
-- Indexes for table `documents`
--
ALTER TABLE `documents`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `documents_slug_unique` (`slug`),
  ADD KEY `documents_uploaded_by_foreign` (`uploaded_by`),
  ADD KEY `documents_category_id_status_index` (`category_id`,`status`),
  ADD KEY `documents_year_index` (`year`);

--
-- Indexes for table `document_alerts`
--
ALTER TABLE `document_alerts`
  ADD PRIMARY KEY (`id`),
  ADD KEY `document_alerts_alertable_type_alertable_id_index` (`alertable_type`,`alertable_id`),
  ADD KEY `document_alerts_resolved_by_foreign` (`resolved_by`),
  ADD KEY `document_alerts_status_severity_index` (`status`,`severity`);

--
-- Indexes for table `document_categories`
--
ALTER TABLE `document_categories`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `document_categories_slug_unique` (`slug`);

--
-- Indexes for table `document_chunks`
--
ALTER TABLE `document_chunks`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `document_chunks_document_id_chunk_index_unique` (`document_id`,`chunk_index`);

--
-- Indexes for table `document_embeddings`
--
ALTER TABLE `document_embeddings`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `document_embeddings_document_chunk_id_unique` (`document_chunk_id`);

--
-- Indexes for table `document_summaries`
--
ALTER TABLE `document_summaries`
  ADD PRIMARY KEY (`id`),
  ADD KEY `document_summaries_document_id_foreign` (`document_id`),
  ADD KEY `document_summaries_generated_by_user_id_foreign` (`generated_by_user_id`);

--
-- Indexes for table `failed_jobs`
--
ALTER TABLE `failed_jobs`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `failed_jobs_uuid_unique` (`uuid`);

--
-- Indexes for table `families`
--
ALTER TABLE `families`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `families_no_kk_unique` (`no_kk`),
  ADD UNIQUE KEY `families_demo_id_unique` (`demo_id`),
  ADD KEY `families_head_name_index` (`head_name`),
  ADD KEY `families_dusun_index` (`dusun`);

--
-- Indexes for table `gallery_items`
--
ALTER TABLE `gallery_items`
  ADD PRIMARY KEY (`id`),
  ADD KEY `gallery_items_media_id_foreign` (`media_id`),
  ADD KEY `gallery_items_created_by_foreign` (`created_by`),
  ADD KEY `gallery_items_category_is_published_index` (`category`,`is_published`);

--
-- Indexes for table `incoming_letters`
--
ALTER TABLE `incoming_letters`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `incoming_letters_agenda_number_unique` (`agenda_number`),
  ADD KEY `incoming_letters_recipient_id_foreign` (`recipient_id`),
  ADD KEY `incoming_letters_created_by_foreign` (`created_by`),
  ADD KEY `incoming_letters_status_index` (`status`),
  ADD KEY `incoming_letters_priority_index` (`priority`),
  ADD KEY `incoming_letters_received_date_index` (`received_date`),
  ADD KEY `incoming_letters_sender_index` (`sender`);

--
-- Indexes for table `incoming_letter_logs`
--
ALTER TABLE `incoming_letter_logs`
  ADD PRIMARY KEY (`id`),
  ADD KEY `incoming_letter_logs_user_id_foreign` (`user_id`),
  ADD KEY `incoming_letter_logs_incoming_letter_id_created_at_index` (`incoming_letter_id`,`created_at`);

--
-- Indexes for table `jobs`
--
ALTER TABLE `jobs`
  ADD PRIMARY KEY (`id`),
  ADD KEY `jobs_queue_index` (`queue`);

--
-- Indexes for table `job_batches`
--
ALTER TABLE `job_batches`
  ADD PRIMARY KEY (`id`);

--
-- Indexes for table `letter_requests`
--
ALTER TABLE `letter_requests`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `letter_requests_request_number_unique` (`request_number`),
  ADD KEY `letter_requests_user_id_foreign` (`user_id`),
  ADD KEY `letter_requests_letter_type_id_foreign` (`letter_type_id`),
  ADD KEY `letter_requests_processed_by_foreign` (`processed_by`),
  ADD KEY `letter_requests_nik_index` (`nik`),
  ADD KEY `letter_requests_status_index` (`status`);

--
-- Indexes for table `letter_request_attachments`
--
ALTER TABLE `letter_request_attachments`
  ADD PRIMARY KEY (`id`),
  ADD KEY `letter_request_attachments_letter_request_id_foreign` (`letter_request_id`);

--
-- Indexes for table `letter_request_logs`
--
ALTER TABLE `letter_request_logs`
  ADD PRIMARY KEY (`id`),
  ADD KEY `letter_request_logs_letter_request_id_foreign` (`letter_request_id`),
  ADD KEY `letter_request_logs_changed_by_foreign` (`changed_by`);

--
-- Indexes for table `letter_types`
--
ALTER TABLE `letter_types`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `letter_types_code_unique` (`code`);

--
-- Indexes for table `media_files`
--
ALTER TABLE `media_files`
  ADD PRIMARY KEY (`id`),
  ADD KEY `media_files_uploaded_by_foreign` (`uploaded_by`),
  ADD KEY `media_files_category_index` (`category`);

--
-- Indexes for table `migrations`
--
ALTER TABLE `migrations`
  ADD PRIMARY KEY (`id`);

--
-- Indexes for table `news`
--
ALTER TABLE `news`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `news_slug_unique` (`slug`),
  ADD KEY `news_created_by_foreign` (`created_by`),
  ADD KEY `news_category_published_at_index` (`category`,`published_at`),
  ADD KEY `news_category_id_foreign` (`category_id`),
  ADD KEY `news_reviewed_by_foreign` (`reviewed_by`),
  ADD KEY `news_published_by_foreign` (`published_by`),
  ADD KEY `news_status_published_at_index` (`status`,`published_at`);

--
-- Indexes for table `news_categories`
--
ALTER TABLE `news_categories`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `news_categories_slug_unique` (`slug`);

--
-- Indexes for table `news_news_tag`
--
ALTER TABLE `news_news_tag`
  ADD PRIMARY KEY (`news_id`,`news_tag_id`),
  ADD KEY `news_news_tag_news_tag_id_foreign` (`news_tag_id`);

--
-- Indexes for table `news_tags`
--
ALTER TABLE `news_tags`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `news_tags_slug_unique` (`slug`);

--
-- Indexes for table `notifications`
--
ALTER TABLE `notifications`
  ADD PRIMARY KEY (`id`),
  ADD KEY `notifications_notifiable_type_notifiable_id_index` (`notifiable_type`,`notifiable_id`);

--
-- Indexes for table `outgoing_letters`
--
ALTER TABLE `outgoing_letters`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `outgoing_letters_letter_number_unique` (`letter_number`),
  ADD KEY `outgoing_letters_created_by_foreign` (`created_by`),
  ADD KEY `outgoing_letters_approved_by_foreign` (`approved_by`),
  ADD KEY `outgoing_letters_approval_status_index` (`approval_status`),
  ADD KEY `outgoing_letters_delivery_status_index` (`delivery_status`),
  ADD KEY `outgoing_letters_letter_date_index` (`letter_date`),
  ADD KEY `outgoing_letters_destination_index` (`destination`);

--
-- Indexes for table `password_reset_tokens`
--
ALTER TABLE `password_reset_tokens`
  ADD PRIMARY KEY (`email`);

--
-- Indexes for table `permissions`
--
ALTER TABLE `permissions`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `permissions_slug_unique` (`slug`),
  ADD KEY `permissions_module_index` (`module`);

--
-- Indexes for table `permission_staff_role`
--
ALTER TABLE `permission_staff_role`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `staff_role_permission_unique` (`staff_role_id`,`permission_id`),
  ADD KEY `permission_staff_role_permission_id_foreign` (`permission_id`);

--
-- Indexes for table `residents`
--
ALTER TABLE `residents`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `residents_nik_unique` (`nik`),
  ADD UNIQUE KEY `residents_demo_id_unique` (`demo_id`),
  ADD KEY `residents_family_id_foreign` (`family_id`),
  ADD KEY `residents_gender_index` (`gender`),
  ADD KEY `residents_rw_rt_index` (`rw`,`rt`),
  ADD KEY `residents_education_index` (`education`),
  ADD KEY `residents_occupation_index` (`occupation`),
  ADD KEY `residents_verified_by_foreign` (`verified_by`),
  ADD KEY `residents_data_status_index` (`data_status`),
  ADD KEY `residents_name_index` (`name`),
  ADD KEY `residents_birth_date_index` (`birth_date`),
  ADD KEY `residents_dusun_index` (`dusun`);

--
-- Indexes for table `resident_archives`
--
ALTER TABLE `resident_archives`
  ADD PRIMARY KEY (`id`),
  ADD KEY `resident_archives_letter_request_id_foreign` (`letter_request_id`),
  ADD KEY `resident_archives_letter_type_id_foreign` (`letter_type_id`),
  ADD KEY `resident_archives_user_id_foreign` (`user_id`),
  ADD KEY `resident_archives_archived_by_foreign` (`archived_by`),
  ADD KEY `resident_archives_nik_index` (`nik`);

--
-- Indexes for table `sakip_reports`
--
ALTER TABLE `sakip_reports`
  ADD PRIMARY KEY (`id`),
  ADD KEY `sakip_reports_document_id_foreign` (`document_id`),
  ADD KEY `sakip_reports_year_index` (`year`);

--
-- Indexes for table `service_counters`
--
ALTER TABLE `service_counters`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `service_counters_code_unique` (`code`);

--
-- Indexes for table `service_notifications`
--
ALTER TABLE `service_notifications`
  ADD PRIMARY KEY (`id`),
  ADD KEY `service_notifications_letter_request_id_foreign` (`letter_request_id`),
  ADD KEY `service_notifications_user_id_foreign` (`user_id`);

--
-- Indexes for table `service_queues`
--
ALTER TABLE `service_queues`
  ADD PRIMARY KEY (`id`),
  ADD KEY `service_queues_service_counter_id_foreign` (`service_counter_id`),
  ADD KEY `service_queues_letter_type_id_foreign` (`letter_type_id`),
  ADD KEY `service_queues_user_id_foreign` (`user_id`);

--
-- Indexes for table `sessions`
--
ALTER TABLE `sessions`
  ADD PRIMARY KEY (`id`),
  ADD KEY `sessions_user_id_index` (`user_id`),
  ADD KEY `sessions_last_activity_index` (`last_activity`);

--
-- Indexes for table `site_pages`
--
ALTER TABLE `site_pages`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `site_pages_section_slug_unique` (`section`,`slug`),
  ADD KEY `site_pages_section_index` (`section`);

--
-- Indexes for table `staff_roles`
--
ALTER TABLE `staff_roles`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `staff_roles_slug_unique` (`slug`);

--
-- Indexes for table `task_notifications`
--
ALTER TABLE `task_notifications`
  ADD PRIMARY KEY (`id`),
  ADD KEY `task_notifications_notifiable_type_notifiable_id_index` (`notifiable_type`,`notifiable_id`),
  ADD KEY `task_notifications_user_id_is_completed_index` (`user_id`,`is_completed`);

--
-- Indexes for table `users`
--
ALTER TABLE `users`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `users_email_unique` (`email`),
  ADD UNIQUE KEY `users_nik_unique` (`nik`),
  ADD KEY `users_staff_role_id_foreign` (`staff_role_id`),
  ADD KEY `users_role_index` (`role`);

--
-- Indexes for table `village_events`
--
ALTER TABLE `village_events`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `village_events_slug_unique` (`slug`),
  ADD KEY `village_events_created_by_foreign` (`created_by`),
  ADD KEY `village_events_updated_by_foreign` (`updated_by`);

--
-- Indexes for table `village_histories`
--
ALTER TABLE `village_histories`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `village_histories_slug_unique` (`slug`),
  ADD KEY `village_histories_created_by_foreign` (`created_by`);

--
-- Indexes for table `village_officials`
--
ALTER TABLE `village_officials`
  ADD PRIMARY KEY (`id`),
  ADD KEY `village_officials_user_id_foreign` (`user_id`);

--
-- Indexes for table `village_profiles`
--
ALTER TABLE `village_profiles`
  ADD PRIMARY KEY (`id`);

--
-- Indexes for table `village_programs`
--
ALTER TABLE `village_programs`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `village_programs_code_unique` (`code`),
  ADD KEY `village_programs_pic_user_id_foreign` (`pic_user_id`);

--
-- AUTO_INCREMENT for dumped tables
--

--
-- AUTO_INCREMENT for table `ai_conversations`
--
ALTER TABLE `ai_conversations`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `ai_messages`
--
ALTER TABLE `ai_messages`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `ai_message_sources`
--
ALTER TABLE `ai_message_sources`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `apbdes_items`
--
ALTER TABLE `apbdes_items`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=24;

--
-- AUTO_INCREMENT for table `archive_access_logs`
--
ALTER TABLE `archive_access_logs`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=2;

--
-- AUTO_INCREMENT for table `audit_logs`
--
ALTER TABLE `audit_logs`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=27;

--
-- AUTO_INCREMENT for table `budget_realizations`
--
ALTER TABLE `budget_realizations`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=31;

--
-- AUTO_INCREMENT for table `complaints`
--
ALTER TABLE `complaints`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=18;

--
-- AUTO_INCREMENT for table `complaint_responses`
--
ALTER TABLE `complaint_responses`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=15;

--
-- AUTO_INCREMENT for table `development_progress`
--
ALTER TABLE `development_progress`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=31;

--
-- AUTO_INCREMENT for table `dispositions`
--
ALTER TABLE `dispositions`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=12;

--
-- AUTO_INCREMENT for table `documents`
--
ALTER TABLE `documents`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=34;

--
-- AUTO_INCREMENT for table `document_alerts`
--
ALTER TABLE `document_alerts`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=3;

--
-- AUTO_INCREMENT for table `document_categories`
--
ALTER TABLE `document_categories`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=13;

--
-- AUTO_INCREMENT for table `document_chunks`
--
ALTER TABLE `document_chunks`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=82;

--
-- AUTO_INCREMENT for table `document_embeddings`
--
ALTER TABLE `document_embeddings`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=82;

--
-- AUTO_INCREMENT for table `document_summaries`
--
ALTER TABLE `document_summaries`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=7;

--
-- AUTO_INCREMENT for table `failed_jobs`
--
ALTER TABLE `failed_jobs`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `families`
--
ALTER TABLE `families`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=42;

--
-- AUTO_INCREMENT for table `gallery_items`
--
ALTER TABLE `gallery_items`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=13;

--
-- AUTO_INCREMENT for table `incoming_letters`
--
ALTER TABLE `incoming_letters`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=13;

--
-- AUTO_INCREMENT for table `incoming_letter_logs`
--
ALTER TABLE `incoming_letter_logs`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=35;

--
-- AUTO_INCREMENT for table `jobs`
--
ALTER TABLE `jobs`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `letter_requests`
--
ALTER TABLE `letter_requests`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=23;

--
-- AUTO_INCREMENT for table `letter_request_attachments`
--
ALTER TABLE `letter_request_attachments`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=17;

--
-- AUTO_INCREMENT for table `letter_request_logs`
--
ALTER TABLE `letter_request_logs`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=78;

--
-- AUTO_INCREMENT for table `letter_types`
--
ALTER TABLE `letter_types`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=8;

--
-- AUTO_INCREMENT for table `media_files`
--
ALTER TABLE `media_files`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=32;

--
-- AUTO_INCREMENT for table `migrations`
--
ALTER TABLE `migrations`
  MODIFY `id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=57;

--
-- AUTO_INCREMENT for table `news`
--
ALTER TABLE `news`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=23;

--
-- AUTO_INCREMENT for table `news_categories`
--
ALTER TABLE `news_categories`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=10;

--
-- AUTO_INCREMENT for table `news_tags`
--
ALTER TABLE `news_tags`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=32;

--
-- AUTO_INCREMENT for table `outgoing_letters`
--
ALTER TABLE `outgoing_letters`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=9;

--
-- AUTO_INCREMENT for table `permissions`
--
ALTER TABLE `permissions`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=28;

--
-- AUTO_INCREMENT for table `permission_staff_role`
--
ALTER TABLE `permission_staff_role`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=152;

--
-- AUTO_INCREMENT for table `residents`
--
ALTER TABLE `residents`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=136;

--
-- AUTO_INCREMENT for table `resident_archives`
--
ALTER TABLE `resident_archives`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=9;

--
-- AUTO_INCREMENT for table `sakip_reports`
--
ALTER TABLE `sakip_reports`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=19;

--
-- AUTO_INCREMENT for table `service_counters`
--
ALTER TABLE `service_counters`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=3;

--
-- AUTO_INCREMENT for table `service_notifications`
--
ALTER TABLE `service_notifications`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=15;

--
-- AUTO_INCREMENT for table `service_queues`
--
ALTER TABLE `service_queues`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=6;

--
-- AUTO_INCREMENT for table `site_pages`
--
ALTER TABLE `site_pages`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=34;

--
-- AUTO_INCREMENT for table `staff_roles`
--
ALTER TABLE `staff_roles`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=14;

--
-- AUTO_INCREMENT for table `task_notifications`
--
ALTER TABLE `task_notifications`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=5;

--
-- AUTO_INCREMENT for table `users`
--
ALTER TABLE `users`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=13;

--
-- AUTO_INCREMENT for table `village_events`
--
ALTER TABLE `village_events`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=14;

--
-- AUTO_INCREMENT for table `village_histories`
--
ALTER TABLE `village_histories`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=5;

--
-- AUTO_INCREMENT for table `village_officials`
--
ALTER TABLE `village_officials`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=11;

--
-- AUTO_INCREMENT for table `village_profiles`
--
ALTER TABLE `village_profiles`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=2;

--
-- AUTO_INCREMENT for table `village_programs`
--
ALTER TABLE `village_programs`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=12;

--
-- Constraints for dumped tables
--

--
-- Constraints for table `ai_conversations`
--
ALTER TABLE `ai_conversations`
  ADD CONSTRAINT `ai_conversations_user_id_foreign` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE SET NULL;

--
-- Constraints for table `ai_messages`
--
ALTER TABLE `ai_messages`
  ADD CONSTRAINT `ai_messages_ai_conversation_id_foreign` FOREIGN KEY (`ai_conversation_id`) REFERENCES `ai_conversations` (`id`) ON DELETE CASCADE;

--
-- Constraints for table `ai_message_sources`
--
ALTER TABLE `ai_message_sources`
  ADD CONSTRAINT `ai_message_sources_ai_message_id_foreign` FOREIGN KEY (`ai_message_id`) REFERENCES `ai_messages` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `ai_message_sources_document_id_foreign` FOREIGN KEY (`document_id`) REFERENCES `documents` (`id`) ON DELETE CASCADE;

--
-- Constraints for table `apbdes_items`
--
ALTER TABLE `apbdes_items`
  ADD CONSTRAINT `apbdes_items_village_program_id_foreign` FOREIGN KEY (`village_program_id`) REFERENCES `village_programs` (`id`) ON DELETE SET NULL;

--
-- Constraints for table `archive_access_logs`
--
ALTER TABLE `archive_access_logs`
  ADD CONSTRAINT `archive_access_logs_resident_archive_id_foreign` FOREIGN KEY (`resident_archive_id`) REFERENCES `resident_archives` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `archive_access_logs_user_id_foreign` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE;

--
-- Constraints for table `audit_logs`
--
ALTER TABLE `audit_logs`
  ADD CONSTRAINT `audit_logs_user_id_foreign` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE SET NULL;

--
-- Constraints for table `budget_realizations`
--
ALTER TABLE `budget_realizations`
  ADD CONSTRAINT `budget_realizations_recorded_by_foreign` FOREIGN KEY (`recorded_by`) REFERENCES `users` (`id`),
  ADD CONSTRAINT `budget_realizations_village_program_id_foreign` FOREIGN KEY (`village_program_id`) REFERENCES `village_programs` (`id`) ON DELETE CASCADE;

--
-- Constraints for table `complaints`
--
ALTER TABLE `complaints`
  ADD CONSTRAINT `complaints_user_id_foreign` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE SET NULL;

--
-- Constraints for table `complaint_responses`
--
ALTER TABLE `complaint_responses`
  ADD CONSTRAINT `complaint_responses_complaint_id_foreign` FOREIGN KEY (`complaint_id`) REFERENCES `complaints` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `complaint_responses_user_id_foreign` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`);

--
-- Constraints for table `development_progress`
--
ALTER TABLE `development_progress`
  ADD CONSTRAINT `development_progress_reported_by_foreign` FOREIGN KEY (`reported_by`) REFERENCES `users` (`id`),
  ADD CONSTRAINT `development_progress_village_program_id_foreign` FOREIGN KEY (`village_program_id`) REFERENCES `village_programs` (`id`) ON DELETE CASCADE;

--
-- Constraints for table `dispositions`
--
ALTER TABLE `dispositions`
  ADD CONSTRAINT `dispositions_from_user_id_foreign` FOREIGN KEY (`from_user_id`) REFERENCES `users` (`id`),
  ADD CONSTRAINT `dispositions_to_user_id_foreign` FOREIGN KEY (`to_user_id`) REFERENCES `users` (`id`);

--
-- Constraints for table `documents`
--
ALTER TABLE `documents`
  ADD CONSTRAINT `documents_category_id_foreign` FOREIGN KEY (`category_id`) REFERENCES `document_categories` (`id`),
  ADD CONSTRAINT `documents_uploaded_by_foreign` FOREIGN KEY (`uploaded_by`) REFERENCES `users` (`id`);

--
-- Constraints for table `document_alerts`
--
ALTER TABLE `document_alerts`
  ADD CONSTRAINT `document_alerts_resolved_by_foreign` FOREIGN KEY (`resolved_by`) REFERENCES `users` (`id`) ON DELETE SET NULL;

--
-- Constraints for table `document_chunks`
--
ALTER TABLE `document_chunks`
  ADD CONSTRAINT `document_chunks_document_id_foreign` FOREIGN KEY (`document_id`) REFERENCES `documents` (`id`) ON DELETE CASCADE;

--
-- Constraints for table `document_embeddings`
--
ALTER TABLE `document_embeddings`
  ADD CONSTRAINT `document_embeddings_document_chunk_id_foreign` FOREIGN KEY (`document_chunk_id`) REFERENCES `document_chunks` (`id`) ON DELETE CASCADE;

--
-- Constraints for table `document_summaries`
--
ALTER TABLE `document_summaries`
  ADD CONSTRAINT `document_summaries_document_id_foreign` FOREIGN KEY (`document_id`) REFERENCES `documents` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `document_summaries_generated_by_user_id_foreign` FOREIGN KEY (`generated_by_user_id`) REFERENCES `users` (`id`) ON DELETE SET NULL;

--
-- Constraints for table `gallery_items`
--
ALTER TABLE `gallery_items`
  ADD CONSTRAINT `gallery_items_created_by_foreign` FOREIGN KEY (`created_by`) REFERENCES `users` (`id`) ON DELETE SET NULL,
  ADD CONSTRAINT `gallery_items_media_id_foreign` FOREIGN KEY (`media_id`) REFERENCES `media_files` (`id`) ON DELETE CASCADE;

--
-- Constraints for table `incoming_letters`
--
ALTER TABLE `incoming_letters`
  ADD CONSTRAINT `incoming_letters_created_by_foreign` FOREIGN KEY (`created_by`) REFERENCES `users` (`id`) ON DELETE SET NULL,
  ADD CONSTRAINT `incoming_letters_recipient_id_foreign` FOREIGN KEY (`recipient_id`) REFERENCES `users` (`id`) ON DELETE SET NULL;

--
-- Constraints for table `incoming_letter_logs`
--
ALTER TABLE `incoming_letter_logs`
  ADD CONSTRAINT `incoming_letter_logs_incoming_letter_id_foreign` FOREIGN KEY (`incoming_letter_id`) REFERENCES `incoming_letters` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `incoming_letter_logs_user_id_foreign` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE SET NULL;

--
-- Constraints for table `letter_requests`
--
ALTER TABLE `letter_requests`
  ADD CONSTRAINT `letter_requests_letter_type_id_foreign` FOREIGN KEY (`letter_type_id`) REFERENCES `letter_types` (`id`),
  ADD CONSTRAINT `letter_requests_processed_by_foreign` FOREIGN KEY (`processed_by`) REFERENCES `users` (`id`) ON DELETE SET NULL,
  ADD CONSTRAINT `letter_requests_user_id_foreign` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE SET NULL;

--
-- Constraints for table `letter_request_attachments`
--
ALTER TABLE `letter_request_attachments`
  ADD CONSTRAINT `letter_request_attachments_letter_request_id_foreign` FOREIGN KEY (`letter_request_id`) REFERENCES `letter_requests` (`id`) ON DELETE CASCADE;

--
-- Constraints for table `letter_request_logs`
--
ALTER TABLE `letter_request_logs`
  ADD CONSTRAINT `letter_request_logs_changed_by_foreign` FOREIGN KEY (`changed_by`) REFERENCES `users` (`id`) ON DELETE SET NULL,
  ADD CONSTRAINT `letter_request_logs_letter_request_id_foreign` FOREIGN KEY (`letter_request_id`) REFERENCES `letter_requests` (`id`) ON DELETE CASCADE;

--
-- Constraints for table `media_files`
--
ALTER TABLE `media_files`
  ADD CONSTRAINT `media_files_uploaded_by_foreign` FOREIGN KEY (`uploaded_by`) REFERENCES `users` (`id`) ON DELETE SET NULL;

--
-- Constraints for table `news`
--
ALTER TABLE `news`
  ADD CONSTRAINT `news_category_id_foreign` FOREIGN KEY (`category_id`) REFERENCES `news_categories` (`id`) ON DELETE SET NULL,
  ADD CONSTRAINT `news_created_by_foreign` FOREIGN KEY (`created_by`) REFERENCES `users` (`id`) ON DELETE SET NULL,
  ADD CONSTRAINT `news_published_by_foreign` FOREIGN KEY (`published_by`) REFERENCES `users` (`id`) ON DELETE SET NULL,
  ADD CONSTRAINT `news_reviewed_by_foreign` FOREIGN KEY (`reviewed_by`) REFERENCES `users` (`id`) ON DELETE SET NULL;

--
-- Constraints for table `news_news_tag`
--
ALTER TABLE `news_news_tag`
  ADD CONSTRAINT `news_news_tag_news_id_foreign` FOREIGN KEY (`news_id`) REFERENCES `news` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `news_news_tag_news_tag_id_foreign` FOREIGN KEY (`news_tag_id`) REFERENCES `news_tags` (`id`) ON DELETE CASCADE;

--
-- Constraints for table `outgoing_letters`
--
ALTER TABLE `outgoing_letters`
  ADD CONSTRAINT `outgoing_letters_approved_by_foreign` FOREIGN KEY (`approved_by`) REFERENCES `users` (`id`) ON DELETE SET NULL,
  ADD CONSTRAINT `outgoing_letters_created_by_foreign` FOREIGN KEY (`created_by`) REFERENCES `users` (`id`) ON DELETE SET NULL;

--
-- Constraints for table `permission_staff_role`
--
ALTER TABLE `permission_staff_role`
  ADD CONSTRAINT `permission_staff_role_permission_id_foreign` FOREIGN KEY (`permission_id`) REFERENCES `permissions` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `permission_staff_role_staff_role_id_foreign` FOREIGN KEY (`staff_role_id`) REFERENCES `staff_roles` (`id`) ON DELETE CASCADE;

--
-- Constraints for table `residents`
--
ALTER TABLE `residents`
  ADD CONSTRAINT `residents_family_id_foreign` FOREIGN KEY (`family_id`) REFERENCES `families` (`id`) ON DELETE SET NULL,
  ADD CONSTRAINT `residents_verified_by_foreign` FOREIGN KEY (`verified_by`) REFERENCES `users` (`id`) ON DELETE SET NULL;

--
-- Constraints for table `resident_archives`
--
ALTER TABLE `resident_archives`
  ADD CONSTRAINT `resident_archives_archived_by_foreign` FOREIGN KEY (`archived_by`) REFERENCES `users` (`id`),
  ADD CONSTRAINT `resident_archives_letter_request_id_foreign` FOREIGN KEY (`letter_request_id`) REFERENCES `letter_requests` (`id`) ON DELETE SET NULL,
  ADD CONSTRAINT `resident_archives_letter_type_id_foreign` FOREIGN KEY (`letter_type_id`) REFERENCES `letter_types` (`id`) ON DELETE SET NULL,
  ADD CONSTRAINT `resident_archives_user_id_foreign` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE SET NULL;

--
-- Constraints for table `sakip_reports`
--
ALTER TABLE `sakip_reports`
  ADD CONSTRAINT `sakip_reports_document_id_foreign` FOREIGN KEY (`document_id`) REFERENCES `documents` (`id`) ON DELETE SET NULL;

--
-- Constraints for table `service_notifications`
--
ALTER TABLE `service_notifications`
  ADD CONSTRAINT `service_notifications_letter_request_id_foreign` FOREIGN KEY (`letter_request_id`) REFERENCES `letter_requests` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `service_notifications_user_id_foreign` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE SET NULL;

--
-- Constraints for table `service_queues`
--
ALTER TABLE `service_queues`
  ADD CONSTRAINT `service_queues_letter_type_id_foreign` FOREIGN KEY (`letter_type_id`) REFERENCES `letter_types` (`id`) ON DELETE SET NULL,
  ADD CONSTRAINT `service_queues_service_counter_id_foreign` FOREIGN KEY (`service_counter_id`) REFERENCES `service_counters` (`id`) ON DELETE SET NULL,
  ADD CONSTRAINT `service_queues_user_id_foreign` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE SET NULL;

--
-- Constraints for table `task_notifications`
--
ALTER TABLE `task_notifications`
  ADD CONSTRAINT `task_notifications_user_id_foreign` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE;

--
-- Constraints for table `users`
--
ALTER TABLE `users`
  ADD CONSTRAINT `users_staff_role_id_foreign` FOREIGN KEY (`staff_role_id`) REFERENCES `staff_roles` (`id`) ON DELETE SET NULL;

--
-- Constraints for table `village_events`
--
ALTER TABLE `village_events`
  ADD CONSTRAINT `village_events_created_by_foreign` FOREIGN KEY (`created_by`) REFERENCES `users` (`id`),
  ADD CONSTRAINT `village_events_updated_by_foreign` FOREIGN KEY (`updated_by`) REFERENCES `users` (`id`) ON DELETE SET NULL;

--
-- Constraints for table `village_histories`
--
ALTER TABLE `village_histories`
  ADD CONSTRAINT `village_histories_created_by_foreign` FOREIGN KEY (`created_by`) REFERENCES `users` (`id`);

--
-- Constraints for table `village_officials`
--
ALTER TABLE `village_officials`
  ADD CONSTRAINT `village_officials_user_id_foreign` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE SET NULL;

--
-- Constraints for table `village_programs`
--
ALTER TABLE `village_programs`
  ADD CONSTRAINT `village_programs_pic_user_id_foreign` FOREIGN KEY (`pic_user_id`) REFERENCES `users` (`id`);
COMMIT;

/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;
