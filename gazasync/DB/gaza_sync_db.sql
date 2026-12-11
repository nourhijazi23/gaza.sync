-- phpMyAdmin SQL Dump
-- version 5.2.1
-- https://www.phpmyadmin.net/
--
-- Host: 127.0.0.1
-- Generation Time: 29 يوليو 2026 الساعة 08:50
-- إصدار الخادم: 10.4.32-MariaDB
-- PHP Version: 8.0.30

SET SQL_MODE = "NO_AUTO_VALUE_ON_ZERO";
START TRANSACTION;
SET time_zone = "+00:00";


/*!40101 SET @OLD_CHARACTER_SET_CLIENT=@@CHARACTER_SET_CLIENT */;
/*!40101 SET @OLD_CHARACTER_SET_RESULTS=@@CHARACTER_SET_RESULTS */;
/*!40101 SET @OLD_COLLATION_CONNECTION=@@COLLATION_CONNECTION */;
/*!40101 SET NAMES utf8mb4 */;

--
-- Database: `gaza_sync_db`
--

CREATE DATABASE IF NOT EXISTS `gaza_sync_db`
  CHARACTER SET utf8mb4 COLLATE utf8mb4_general_ci;
USE `gaza_sync_db`;

-- --------------------------------------------------------

--
-- بنية الجدول `beneficiaries`
--

CREATE TABLE `beneficiaries` (
  `id` int(11) NOT NULL,
  `user_id` int(11) NOT NULL,
  `full_name` varchar(255) NOT NULL,
  `nationality` varchar(100) DEFAULT NULL,
  `birth_date` date DEFAULT NULL,
  `gender` enum('ذكر','أنثى') DEFAULT NULL,
  `marital_status` enum('أعزب','متزوج','مطلق','أرمل') DEFAULT NULL,
  `previous_residence` varchar(100) DEFAULT NULL,
  `email` varchar(254) DEFAULT NULL,
  `national_id` varchar(9) NOT NULL,
  `phone` varchar(15) NOT NULL,
  `zone` varchar(100) NOT NULL,
  `status` enum('pending','delivered') DEFAULT 'pending',
  `last_received_date` date DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- إرجاع أو استيراد بيانات الجدول `beneficiaries`
--

INSERT INTO `beneficiaries` (`id`, `user_id`, `full_name`, `national_id`, `phone`, `zone`, `status`, `last_received_date`) VALUES
(10, 13, 'نور عاطف ديب حجازي', '408663979', '0597145279', 'غزة', 'pending', NULL),
(11, 14, 'علي محمد أحمد علي', '901825539', '05912312312', 'رفح', 'pending', NULL),
(13, 16, 'تسنيم حيدر اشتيوي', '409048972', '0567948822', 'غزة', 'pending', NULL),
(14, 17, 'نجاح القيق', '407722859', '0599508529', 'خانيونس', 'pending', NULL),
(15, 18, 'علي محمد أحمد علي', '999999999', '0598265088', 'جباليا', 'pending', NULL),
(16, 19, 'محمد أحمد قسي علي', '444444444', '0599999999', 'جباليا', 'pending', NULL),
(17, 20, 'محمد أحمد قسي علي', '123456789', '0598265088', 'خانيونس', 'pending', NULL);

-- --------------------------------------------------------

--
-- بنية الجدول `family_members`
--

CREATE TABLE `family_members` (
  `id` int(11) NOT NULL,
  `beneficiary_id` int(11) NOT NULL,
  `member_name` varchar(255) NOT NULL,
  `member_national_id` varchar(9) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- إرجاع أو استيراد بيانات الجدول `family_members`
--

INSERT INTO `family_members` (`id`, `beneficiary_id`, `member_name`, `member_national_id`) VALUES
(9, 13, 'أحمد', '111111111'),
(10, 13, 'يوسف', '222222222'),
(11, 13, 'تالا', '333333333'),
(12, 14, 'سارة', '444444444'),
(13, 14, 'محمد', '555555555'),
(14, 16, 'سارة', '407445496'),
(15, 16, 'سما', '940897639'),
(16, 16, 'سمير', '305478367'),
(17, 17, 'عبود', '940897639'),
(18, 17, 'سمر', '098765432');

-- --------------------------------------------------------

--
-- بنية الجدول `shipments`
--

CREATE TABLE `shipments` (
  `id` int(11) NOT NULL,
  `supplier_id` int(11) NOT NULL,
  `item_type` varchar(255) NOT NULL,
  `quantity` int(11) NOT NULL,
  `target_zone` varchar(100) NOT NULL,
  `status` enum('pending','approved','rejected') DEFAULT 'pending',
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- إرجاع أو استيراد بيانات الجدول `shipments`
--

INSERT INTO `shipments` (`id`, `supplier_id`, `item_type`, `quantity`, `target_zone`, `status`, `created_at`) VALUES
(7, 13, 'زيت', 100, 'الوسطى', 'pending', '2026-06-16 10:42:46'),
(8, 13, 'دقيق', 20, 'رفح', 'pending', '2026-06-16 10:43:14'),
(9, 13, 'دقيق', 4980, 'رفح', 'pending', '2026-06-16 10:56:15'),
(10, 13, 'دقيق', 4980, 'رفح', 'pending', '2026-06-16 11:00:17'),
(11, 13, 'معكرونة', 8, 'الوسطى', 'pending', '2026-06-20 19:03:08'),
(12, 13, 'بقوليات', 6, 'غزة الشمالية', 'pending', '2026-06-20 19:04:23'),
(13, 13, 'معكرونة', 8, 'الوسطى', 'approved', '2026-06-20 19:05:42'),
(14, 13, 'مياه', 80, 'غزة', 'pending', '2026-06-21 13:05:22'),
(15, 13, 'بقوليات', 18, 'غزة الشمالية', 'pending', '2026-06-21 13:52:23'),
(16, 13, 'سكر', 1000, 'الوسطى', 'approved', '2026-06-21 13:53:08');

-- --------------------------------------------------------

--
-- بنية الجدول `users`
--

CREATE TABLE `users` (
  `id` int(11) NOT NULL,
  `username` varchar(50) NOT NULL,
  `password` varchar(255) NOT NULL,
  `role` enum('admin','supplier','beneficiary','field_worker','organization') NOT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- بنية الجدول `complaints`
--

CREATE TABLE `complaints` (
  `id` int(11) NOT NULL,
  `id_number` varchar(14) NOT NULL,
  `email` varchar(254) NOT NULL,
  `complaint_text` text NOT NULL,
  `status` enum('pending','resolved') NOT NULL DEFAULT 'pending',
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- إرجاع أو استيراد بيانات الجدول `users`
--

INSERT INTO `users` (`id`, `username`, `password`, `role`, `created_at`) VALUES
(13, '408663979', '$2y$10$7IQD1tro/V3JcdmBqAxiPOh7oFCJ5SZpeBzrmne0verI5aN75zaj.', 'supplier', '2026-06-16 10:32:16'),
(14, '901825539', '$2y$10$y2bW5zIqu3SQi9E7P1ywW.MR/7F.y8icaK7U1NXy/w3T1t5x18tiO', 'beneficiary', '2026-06-16 10:33:23'),
(16, '409048972', '$2y$10$t220QZni.kfxr.6Wc6Xy2.RXo4DPUSCs9sFEyp6Uil0LL1HzPzcei', 'supplier', '2026-06-16 14:47:05'),
(17, '407722859', '$2y$10$UrlX9lROHClaHnIFwN1M5e95AlPKDnt.0GYZz8QJvUo5abXicBOJm', 'admin', '2026-06-16 14:48:54'),
(18, '999999999', '$2y$10$gMBN2CnpCDvME2YIiQ38vecj1gWUYakN0LUsnduPbYjpyNR2N7uma', 'beneficiary', '2026-06-16 14:50:04'),
(19, '444444444', '$2y$10$F3pBN68M2mZlxP/XIMZyFeMRn5ySIX4nXch8UvGwCHDfPTcW8Ofqm', 'beneficiary', '2026-06-18 13:10:23'),
(20, '123456789', '$2y$10$iiOemcKk44lzu1PrbOFcFeqMryJ9X4oy1kF9yUCw4xWZ7rCwrD5kK', 'beneficiary', '2026-06-18 14:09:52');

--
-- Indexes for dumped tables
--

--
-- Indexes for table `beneficiaries`
--
ALTER TABLE `beneficiaries`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `national_id` (`national_id`),
  ADD KEY `user_id` (`user_id`);

--
-- Indexes for table `family_members`
--
ALTER TABLE `family_members`
  ADD PRIMARY KEY (`id`),
  ADD KEY `beneficiary_id` (`beneficiary_id`);

--
-- Indexes for table `shipments`
--
ALTER TABLE `shipments`
  ADD PRIMARY KEY (`id`),
  ADD KEY `supplier_id` (`supplier_id`);

--
-- Indexes for table `users`
--
ALTER TABLE `users`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `username` (`username`);

--
-- Indexes for table `complaints`
--
ALTER TABLE `complaints`
  ADD PRIMARY KEY (`id`),
  ADD KEY `status_created_at` (`status`,`created_at`);

--
-- AUTO_INCREMENT for dumped tables
--

--
-- AUTO_INCREMENT for table `beneficiaries`
--
ALTER TABLE `beneficiaries`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=18;

--
-- AUTO_INCREMENT for table `family_members`
--
ALTER TABLE `family_members`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=19;

--
-- AUTO_INCREMENT for table `shipments`
--
ALTER TABLE `shipments`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=17;

--
-- AUTO_INCREMENT for table `users`
--
ALTER TABLE `users`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=21;

--
-- AUTO_INCREMENT for dumped tables
--

ALTER TABLE `complaints`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT;

--
-- قيود الجداول المُلقاة.
--

--
-- قيود الجداول `beneficiaries`
--
ALTER TABLE `beneficiaries`
  ADD CONSTRAINT `beneficiaries_ibfk_1` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE;

--
-- قيود الجداول `family_members`
--
ALTER TABLE `family_members`
  ADD CONSTRAINT `family_members_ibfk_1` FOREIGN KEY (`beneficiary_id`) REFERENCES `beneficiaries` (`id`) ON DELETE CASCADE;

--
-- قيود الجداول `shipments`
--
ALTER TABLE `shipments`
  ADD CONSTRAINT `shipments_ibfk_1` FOREIGN KEY (`supplier_id`) REFERENCES `users` (`id`) ON DELETE CASCADE;
COMMIT;

/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;
