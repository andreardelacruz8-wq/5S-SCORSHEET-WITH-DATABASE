-- phpMyAdmin SQL Dump
-- version 5.2.1
-- https://www.phpmyadmin.net/
--
-- Host: 127.0.0.1
-- Generation Time: May 04, 2026 at 05:16 AM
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
-- Database: `5s_audit_system`
--

-- --------------------------------------------------------

--
-- Table structure for table `action_plan_items`
--

CREATE TABLE `action_plan_items` (
  `id` int(11) NOT NULL,
  `audit_session_id` int(11) NOT NULL,
  `quarter` varchar(50) DEFAULT NULL,
  `ref_criteria` varchar(50) DEFAULT NULL,
  `description` text DEFAULT NULL,
  `findings` int(11) DEFAULT 0,
  `target_date` date DEFAULT NULL,
  `status` enum('open','closed') DEFAULT 'open',
  `for_action` varchar(100) DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `additional_auditors`
--

CREATE TABLE `additional_auditors` (
  `id` int(11) NOT NULL,
  `audit_session_id` int(11) NOT NULL,
  `quarter` varchar(10) DEFAULT NULL,
  `auditor_name` varchar(255) DEFAULT NULL,
  `audit_date` date DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `audit_photos`
--

CREATE TABLE `audit_photos` (
  `id` int(11) NOT NULL,
  `audit_session_id` int(11) NOT NULL,
  `quarter` int(11) NOT NULL,
  `question_id` varchar(20) NOT NULL,
  `file_name` varchar(255) NOT NULL,
  `file_path` varchar(500) NOT NULL,
  `file_size` int(11) DEFAULT NULL,
  `uploaded_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `audit_remarks`
--

CREATE TABLE `audit_remarks` (
  `id` int(11) NOT NULL,
  `audit_session_id` int(11) NOT NULL,
  `remarks` text DEFAULT NULL,
  `signature` varchar(255) DEFAULT NULL,
  `signature_date` date DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `audit_scores`
--

CREATE TABLE `audit_scores` (
  `id` int(11) NOT NULL,
  `audit_session_id` int(11) NOT NULL,
  `quarter` int(11) DEFAULT 1,
  `question_id` varchar(20) NOT NULL,
  `score` int(11) DEFAULT 0,
  `findings` int(11) DEFAULT 0,
  `comment` text DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `audit_sessions`
--

CREATE TABLE `audit_sessions` (
  `id` int(11) NOT NULL,
  `user_id` int(11) DEFAULT NULL,
  `site_name` varchar(255) NOT NULL,
  `auditor_name` varchar(255) DEFAULT NULL,
  `observer_name` varchar(255) DEFAULT NULL,
  `audit_date` date DEFAULT NULL,
  `year` int(11) DEFAULT NULL,
  `status` enum('draft','in_progress','completed') DEFAULT 'draft',
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  `completed_at` timestamp NULL DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `quarter_auditors`
--

CREATE TABLE `quarter_auditors` (
  `id` int(11) NOT NULL,
  `audit_session_id` int(11) NOT NULL,
  `quarter` int(11) DEFAULT 1,
  `auditor_name` varchar(255) DEFAULT NULL,
  `observer_name` varchar(255) DEFAULT NULL,
  `audit_date` date DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `users`
--

CREATE TABLE `users` (
  `id` int(11) NOT NULL,
  `username` varchar(100) NOT NULL,
  `email` varchar(255) NOT NULL,
  `password` varchar(255) NOT NULL,
  `full_name` varchar(255) DEFAULT NULL,
  `role` enum('admin','auditor','viewer') DEFAULT 'auditor',
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `users`
--

INSERT INTO `users` (`id`, `username`, `email`, `password`, `full_name`, `role`, `created_at`, `updated_at`) VALUES
(1, 'admin', 'admin@example.com', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'Administrator', 'admin', '2026-04-30 11:13:23', '2026-04-30 11:13:23');

--
-- Indexes for dumped tables
--

--
-- Indexes for table `action_plan_items`
--
ALTER TABLE `action_plan_items`
  ADD PRIMARY KEY (`id`),
  ADD KEY `fk_action_plan_session` (`audit_session_id`);

--
-- Indexes for table `additional_auditors`
--
ALTER TABLE `additional_auditors`
  ADD PRIMARY KEY (`id`),
  ADD KEY `fk_additional_auditors_session` (`audit_session_id`);

--
-- Indexes for table `audit_photos`
--
ALTER TABLE `audit_photos`
  ADD PRIMARY KEY (`id`),
  ADD KEY `fk_audit_photos_session` (`audit_session_id`);

--
-- Indexes for table `audit_remarks`
--
ALTER TABLE `audit_remarks`
  ADD PRIMARY KEY (`id`),
  ADD KEY `fk_audit_remarks_session` (`audit_session_id`);

--
-- Indexes for table `audit_scores`
--
ALTER TABLE `audit_scores`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `unique_audit_question` (`audit_session_id`,`quarter`,`question_id`);

--
-- Indexes for table `audit_sessions`
--
ALTER TABLE `audit_sessions`
  ADD PRIMARY KEY (`id`),
  ADD KEY `fk_audit_sessions_user` (`user_id`);

--
-- Indexes for table `quarter_auditors`
--
ALTER TABLE `quarter_auditors`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `unique_quarter` (`audit_session_id`,`quarter`);

--
-- Indexes for table `users`
--
ALTER TABLE `users`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `username_unique` (`username`),
  ADD UNIQUE KEY `email_unique` (`email`);

--
-- AUTO_INCREMENT for dumped tables
--

--
-- AUTO_INCREMENT for table `action_plan_items`
--
ALTER TABLE `action_plan_items`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `additional_auditors`
--
ALTER TABLE `additional_auditors`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `audit_photos`
--
ALTER TABLE `audit_photos`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `audit_remarks`
--
ALTER TABLE `audit_remarks`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `audit_scores`
--
ALTER TABLE `audit_scores`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `audit_sessions`
--
ALTER TABLE `audit_sessions`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `quarter_auditors`
--
ALTER TABLE `quarter_auditors`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `users`
--
ALTER TABLE `users`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=2;

--
-- Constraints for dumped tables
--

--
-- Constraints for table `action_plan_items`
--
ALTER TABLE `action_plan_items`
  ADD CONSTRAINT `fk_action_plan_session` FOREIGN KEY (`audit_session_id`) REFERENCES `audit_sessions` (`id`) ON DELETE CASCADE;

--
-- Constraints for table `additional_auditors`
--
ALTER TABLE `additional_auditors`
  ADD CONSTRAINT `fk_additional_auditors_session` FOREIGN KEY (`audit_session_id`) REFERENCES `audit_sessions` (`id`) ON DELETE CASCADE;

--
-- Constraints for table `audit_photos`
--
ALTER TABLE `audit_photos`
  ADD CONSTRAINT `fk_audit_photos_session` FOREIGN KEY (`audit_session_id`) REFERENCES `audit_sessions` (`id`) ON DELETE CASCADE;

--
-- Constraints for table `audit_remarks`
--
ALTER TABLE `audit_remarks`
  ADD CONSTRAINT `fk_audit_remarks_session` FOREIGN KEY (`audit_session_id`) REFERENCES `audit_sessions` (`id`) ON DELETE CASCADE;

--
-- Constraints for table `audit_scores`
--
ALTER TABLE `audit_scores`
  ADD CONSTRAINT `fk_audit_scores_session` FOREIGN KEY (`audit_session_id`) REFERENCES `audit_sessions` (`id`) ON DELETE CASCADE;

--
-- Constraints for table `audit_sessions`
--
ALTER TABLE `audit_sessions`
  ADD CONSTRAINT `fk_audit_sessions_user` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE SET NULL;

--
-- Constraints for table `quarter_auditors`
--
ALTER TABLE `quarter_auditors`
  ADD CONSTRAINT `fk_quarter_auditors_session` FOREIGN KEY (`audit_session_id`) REFERENCES `audit_sessions` (`id`) ON DELETE CASCADE;
COMMIT;

/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;
