-- phpMyAdmin SQL Dump
-- version 5.2.1
-- https://www.phpmyadmin.net/
--
-- Host: 127.0.0.1
-- Generation Time: Aug 13, 2026 at 11:11 PM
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
-- Database: `lead_capture_db`
--

-- --------------------------------------------------------

--
-- Table structure for table `leads`
--

CREATE TABLE `leads` (
  `id` int(10) UNSIGNED NOT NULL,
  `user_id` int(10) UNSIGNED NOT NULL,
  `name` varchar(100) NOT NULL,
  `email` varchar(150) NOT NULL,
  `phone` varchar(20) NOT NULL,
  `source` varchar(50) NOT NULL,
  `notes` text DEFAULT NULL,
  `status` enum('new','contacted','qualified','converted','lost') NOT NULL DEFAULT 'new',
  `created_at` datetime NOT NULL DEFAULT current_timestamp(),
  `updated_at` datetime NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `leads`
--

INSERT INTO `leads` (`id`, `user_id`, `name`, `email`, `phone`, `source`, `notes`, `status`, `created_at`, `updated_at`) VALUES
(10, 1, 'Muralivasa', 'vasa@gmail.com.com', '+86 138 0013 8000', 'other', 'tesing1', 'qualified', '2026-08-13 17:49:56', '2026-08-14 02:39:04'),
(11, 1, 'Vasanth', 'vasanth@gmail.com', '5551000010', 'website', 'test', 'converted', '2026-08-13 17:49:56', '2026-08-14 02:39:13'),
(13, 1, 'Murali', 'murali@gmail.com', '7911123456', 'referral', 'testing', 'contacted', '2026-08-13 17:49:57', '2026-08-14 02:39:27'),
(16, 1, 'Raj', 'raj@gmail.com', '7094930793', 'other', 'its testing', 'qualified', '2026-08-13 18:30:14', '2026-08-13 19:33:03'),
(17, 1, 'Arun', 'Arun@gmail.com', '9095739867', 'website', 'its testing', 'new', '2026-08-13 18:31:55', '2026-08-13 21:21:47'),
(18, 1, 'praveenmani', 'praveen@gmail.com', '9095739534', 'referral', 'test', 'contacted', '2026-08-13 22:00:57', '2026-08-14 02:24:52'),
(19, 1, 'Anantharaj M', 'ananth1999@gmail.com', '9095739843', 'referral', 'test', 'new', '2026-08-13 22:15:21', '2026-08-13 22:15:21'),
(20, 1, 'mani', 'mani@gmail.com', '7348783376', 'other', 'test', 'lost', '2026-08-13 22:34:09', '2026-08-14 01:02:24'),
(21, 1, 'arun', 'arun@gmail.com', '5673367236', 'social', 'test', 'new', '2026-08-13 22:37:31', '2026-08-14 02:25:35'),
(22, 1, 'mani', 'main@gmail.com', '378564774', 'social', 'test', 'new', '2026-08-14 00:05:37', '2026-08-14 01:02:17'),
(23, 1, 'Anantharaj M', 'ananthmpk1999@gmail.com', '9095739812', 'phone', 'text', 'qualified', '2026-08-14 02:34:02', '2026-08-14 02:34:42'),
(24, 1, 'Praveen', 'praveen@gamail.com', '6745363622', 'phone', 'testing', 'new', '2026-08-14 02:40:16', '2026-08-14 02:40:16');

-- --------------------------------------------------------

--
-- Table structure for table `rate_limits`
--

CREATE TABLE `rate_limits` (
  `ip_address` varchar(45) NOT NULL,
  `window_start` int(10) UNSIGNED NOT NULL,
  `request_count` int(10) UNSIGNED NOT NULL DEFAULT 1
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `rate_limits`
--

INSERT INTO `rate_limits` (`ip_address`, `window_start`, `request_count`) VALUES
('::1', 1786623420, 1),
('::1', 1786623660, 1),
('::1', 1786624320, 1),
('::1', 1786626000, 1),
('::1', 1786626060, 1),
('::1', 1786638600, 1),
('::1', 1786639500, 2),
('::1', 1786639560, 1),
('::1', 1786640640, 1),
('::1', 1786640820, 1),
('::1', 1786646100, 1),
('::1', 1786655040, 1),
('::1', 1786655400, 1);

-- --------------------------------------------------------

--
-- Table structure for table `users`
--

CREATE TABLE `users` (
  `id` int(10) UNSIGNED NOT NULL,
  `name` varchar(100) NOT NULL,
  `email` varchar(150) NOT NULL,
  `password` varchar(255) NOT NULL,
  `created_at` datetime NOT NULL DEFAULT current_timestamp(),
  `updated_at` datetime NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `users`
--

INSERT INTO `users` (`id`, `name`, `email`, `password`, `created_at`, `updated_at`) VALUES
(1, 'Admin User', 'admin@gmail.com', '$2a$10$Hy4LOqUw/H1fZz9wxHtYGe3kY8UvNd67IDJcorW0L0AIYX.y3eqQW', '2026-08-13 17:49:56', '2026-08-13 21:15:39');

--
-- Indexes for dumped tables
--

--
-- Indexes for table `leads`
--
ALTER TABLE `leads`
  ADD PRIMARY KEY (`id`),
  ADD KEY `idx_leads_user_id` (`user_id`),
  ADD KEY `idx_leads_status` (`status`),
  ADD KEY `idx_leads_source` (`source`),
  ADD KEY `idx_leads_created_at` (`created_at`),
  ADD KEY `idx_leads_user_status` (`user_id`,`status`),
  ADD KEY `idx_leads_user_source` (`user_id`,`source`),
  ADD KEY `idx_leads_user_created` (`user_id`,`created_at`);

--
-- Indexes for table `rate_limits`
--
ALTER TABLE `rate_limits`
  ADD PRIMARY KEY (`ip_address`,`window_start`);

--
-- Indexes for table `users`
--
ALTER TABLE `users`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `uq_users_email` (`email`);

--
-- AUTO_INCREMENT for dumped tables
--

--
-- AUTO_INCREMENT for table `leads`
--
ALTER TABLE `leads`
  MODIFY `id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=25;

--
-- AUTO_INCREMENT for table `users`
--
ALTER TABLE `users`
  MODIFY `id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=2;

--
-- Constraints for dumped tables
--

--
-- Constraints for table `leads`
--
ALTER TABLE `leads`
  ADD CONSTRAINT `fk_leads_user` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE ON UPDATE CASCADE;
COMMIT;

/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;
