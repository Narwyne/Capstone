-- phpMyAdmin SQL Dump
-- version 5.2.1
-- https://www.phpmyadmin.net/
--
-- Host: 127.0.0.1
-- Generation Time: Dec 05, 2026 at 04:32 AM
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
-- Database: `campus_system`
--

-- --------------------------------------------------------

--
-- Table structure for table `branches`
--

CREATE TABLE `branches` (
  `id` int(10) UNSIGNED NOT NULL,
  `name` varchar(100) NOT NULL,
  `is_active` tinyint(1) NOT NULL DEFAULT 1,
  `sort_order` int(11) NOT NULL DEFAULT 0,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `branches`
--

INSERT INTO `branches` (`id`, `name`, `is_active`, `sort_order`, `created_at`) VALUES
(1, 'ACLC Real', 1, 0, '2026-09-24 08:29:14'),
(2, 'ACLC Fatima', 1, 0, '2026-09-24 08:29:14'),
(4, 'Main Campus', 1, 0, '2026-09-24 08:29:14'),
(5, 'Outside', 1, 0, '2026-09-24 15:44:56');

-- --------------------------------------------------------

--
-- Table structure for table `emergency_categories`
--

CREATE TABLE `emergency_categories` (
  `id` int(10) UNSIGNED NOT NULL,
  `slug` varchar(50) NOT NULL,
  `label` varchar(100) NOT NULL,
  `icon` varchar(10) NOT NULL,
  `badge_class` varchar(120) NOT NULL,
  `dot_class` varchar(60) NOT NULL,
  `sort_order` int(11) NOT NULL DEFAULT 0
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `emergency_categories`
--

INSERT INTO `emergency_categories` (`id`, `slug`, `label`, `icon`, `badge_class`, `dot_class`, `sort_order`) VALUES
(1, 'fire', 'Fire Department', '🔥', 'bg-red-100 text-red-700', 'bg-red-500', 1),
(2, 'medical', 'Medical / Ambulance', '🚑', 'bg-emerald-100 text-emerald-700', 'bg-emerald-500', 2),
(3, 'police', 'Police', '👮', 'bg-blue-100 text-blue-700', 'bg-blue-500', 3),
(4, 'campus', 'Campus Services', '🏫', 'bg-amber-100 text-amber-700', 'bg-amber-500', 4),
(5, 'other', 'Other', '📞', 'bg-gray-100 text-gray-600', 'bg-gray-400', 5);

-- --------------------------------------------------------

--
-- Table structure for table `emergency_services`
--

CREATE TABLE `emergency_services` (
  `id` int(10) UNSIGNED NOT NULL,
  `category_id` int(10) UNSIGNED NOT NULL,
  `name` varchar(150) NOT NULL,
  `number` varchar(50) NOT NULL,
  `address` varchar(255) DEFAULT NULL,
  `description` varchar(255) DEFAULT NULL,
  `is_active` tinyint(1) NOT NULL DEFAULT 1,
  `sort_order` int(11) NOT NULL DEFAULT 0,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `emergency_services`
--

INSERT INTO `emergency_services` (`id`, `category_id`, `name`, `number`, `address`, `description`, `is_active`, `sort_order`, `created_at`) VALUES
(1, 1, 'Tacloban Fire Station', '09951350245', 'Tacloban', 'Tacloban fire station', 1, 1, '2026-04-26 06:24:05'),
(3, 2, 'Tacloban City Hospital', '09318359253', 'Tacloban', '', 1, 1, '2026-04-26 06:24:05'),
(4, 2, 'Red Cross Philippines', '143', 'Manila', 'Ambulance and disaster response', 0, 2, '2026-04-26 06:24:05'),
(5, 2, 'PGH Emergency Room', '8554-8400', 'Taft Ave, Manila', 'Philippine General Hospital ER', 0, 3, '2026-04-26 06:24:05'),
(8, 3, 'NBI Hotline', '8523-8231', 'NBI Bldg, Taft Ave, Manila', 'National Bureau of Investigation', 0, 3, '2026-04-26 06:24:05'),
(9, 4, 'ACLC Campus Security', '0917-000-0001', 'ACLC Campus, Main Gate', 'On-duty 24/7', 0, 1, '2026-04-26 06:24:05'),
(10, 4, 'ACLC Clinic / School Nurse', '0917-000-0002', 'ACLC Campus, Admin Building', 'Medical assistance on campus', 0, 2, '2026-04-26 06:24:05'),
(11, 4, 'ACLC Admin Office', '0917-000-0003', 'ACLC Campus, Admin Building', 'For administrative emergencies', 0, 3, '2026-04-26 06:24:05'),
(12, 5, 'Cabrigas, John Narwyne P.', '09152154072', 'Calbiga', 'Dev test contact', 1, 0, '2026-05-03 04:19:41');

-- --------------------------------------------------------

--
-- Table structure for table `incidents`
--

CREATE TABLE `incidents` (
  `id` int(10) UNSIGNED NOT NULL,
  `incident_type` varchar(50) NOT NULL,
  `severity` enum('low','medium','high','critical') NOT NULL,
  `location` varchar(100) NOT NULL,
  `location_id` int(10) UNSIGNED DEFAULT NULL,
  `description` text NOT NULL,
  `reported_by` varchar(100) NOT NULL,
  `reported_by_user_id` int(10) UNSIGNED DEFAULT NULL,
  `photo_path` varchar(255) DEFAULT NULL,
  `status` enum('open','in_progress','resolved') NOT NULL DEFAULT 'open',
  `reported_at` datetime NOT NULL DEFAULT current_timestamp(),
  `updated_at` datetime DEFAULT NULL ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `incidents`
--

INSERT INTO `incidents` (`id`, `incident_type`, `severity`, `location`, `location_id`, `description`, `reported_by`, `reported_by_user_id`, `photo_path`, `status`, `reported_at`, `updated_at`) VALUES
(1, 'fire', 'high', 'laboratory', 8, 'Slab 2, one of the computer just when ablaze', 'Anonymous', NULL, 'uploads/incidents/inc_69ee195e1196c4.75006270.png', 'resolved', '2026-04-26 21:55:42', '2026-09-24 16:29:14'),
(2, 'medical', 'medium', 'library', 3, 'asdasdasdasdasdas', 'yotsugi', NULL, NULL, 'resolved', '2026-04-27 17:10:40', '2026-09-24 16:29:14'),
(3, 'accident', 'critical', 'entrance', 7, 'Na dismayo la tigda adi na student', 'narwyne ', NULL, NULL, 'resolved', '2026-05-01 15:58:49', '2026-11-06 16:14:46'),
(4, 'suspicious', 'low', 'laboratory', 8, 'this guy thats not our classmate is looking at us weird', 'narwyne', NULL, NULL, 'open', '2026-05-05 19:02:10', '2026-09-24 16:29:14'),
(5, 'fire', 'high', 'Slab 2', NULL, 'Computer just went on flames', 'narwyne', NULL, NULL, 'open', '2026-09-13 20:20:58', NULL),
(7, 'suspicious', 'high', 'Slab 2', NULL, 'Active student shooter outside, hiding in Slab 2', 'narwyne', NULL, NULL, 'open', '2026-09-13 21:29:53', NULL),
(9, 'medical', 'medium', 'Slab 2', NULL, 'Cut on the right hand, bleeding moderately', 'narwyne P. cabrigas', 1, NULL, 'open', '2026-09-26 22:16:09', NULL),
(10, 'medical', 'medium', 'Slab 2', NULL, 'Chest pain', 'narwyne P. cabrigas', 1, NULL, 'open', '2026-09-28 08:05:24', NULL),
(11, 'medical', 'high', 'Slab 2', NULL, 'Student injured, difficulty breathing', 'narwyne P. cabrigas', 1, NULL, 'open', '2026-10-12 08:05:54', NULL),
(12, 'fire', 'high', 'Slab 2', NULL, 'computer started smoking', 'narwyne P. cabrigas', 1, NULL, 'resolved', '2026-11-06 15:45:05', '2026-11-06 16:11:17'),
(13, 'accident', 'high', 'Real St. outside campus', NULL, 'car crashed on me', 'narwyne', 1, NULL, 'open', '2026-11-15 02:24:05', NULL),
(14, 'accident', 'high', 'outside', 24, '[via Medai] Car crashed into me, right arm bleeding.', 'narwyne', 1, NULL, 'open', '2026-11-15 02:34:11', NULL),
(15, 'fire', 'medium', 'library_3f', 3, 'the book near the computer went on fire', 'narwyne', 1, NULL, 'open', '2026-11-15 02:43:26', NULL),
(16, 'suspicious', 'medium', 'entrance', 7, 'a guy in the entrance in a mask that is not from the school is taking pictures of student', 'user123 idk', 13, 'uploads/incidents/inc_6af8ad85608fa3.31072443.png', 'open', '2026-11-15 02:50:45', NULL);

-- --------------------------------------------------------

--
-- Table structure for table `incident_types`
--

CREATE TABLE `incident_types` (
  `id` int(10) UNSIGNED NOT NULL,
  `slug` varchar(50) NOT NULL,
  `label` varchar(100) NOT NULL,
  `icon` varchar(16) NOT NULL DEFAULT '?',
  `is_active` tinyint(1) NOT NULL DEFAULT 1,
  `sort_order` int(11) NOT NULL DEFAULT 0,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `incident_types`
--

INSERT INTO `incident_types` (`id`, `slug`, `label`, `icon`, `is_active`, `sort_order`, `created_at`) VALUES
(1, 'fire', 'Fire / Smoke', '🔥', 1, 1, '2026-11-14 17:17:30'),
(2, 'medical', 'Medical Emergency', '🏥', 1, 2, '2026-11-14 17:17:30'),
(3, 'accident', 'Accident / Injury', '⚠️', 1, 3, '2026-11-14 17:17:30'),
(4, 'suspicious', 'Suspicious Activity', '👁️', 1, 4, '2026-11-14 17:17:30'),
(5, 'theft', 'Theft / Robbery', '🔓', 1, 5, '2026-11-14 17:17:30'),
(6, 'flooding', 'Flooding', '🌊', 1, 6, '2026-11-14 17:17:30'),
(7, 'earthquake', 'Earthquake Damage', '🌍', 1, 7, '2026-11-14 17:17:30'),
(8, 'other', 'Other', '📋', 1, 99, '2026-11-14 17:17:30'),
(10, 'trafic', 'Trafic', '🚧', 1, 8, '2026-11-14 17:39:36');

-- --------------------------------------------------------

--
-- Table structure for table `incident_updates`
--

CREATE TABLE `incident_updates` (
  `id` int(10) UNSIGNED NOT NULL,
  `incident_id` int(10) UNSIGNED NOT NULL,
  `admin_id` int(11) DEFAULT NULL,
  `status` enum('open','in_progress','resolved') NOT NULL,
  `note` varchar(500) DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `incident_updates`
--

INSERT INTO `incident_updates` (`id`, `incident_id`, `admin_id`, `status`, `note`, `created_at`) VALUES
(1, 12, 1, 'resolved', 'buwaon waray udog', '2026-11-06 08:11:17'),
(2, 3, 1, 'resolved', 'waray la kuno kaon', '2026-11-06 08:14:46');

-- --------------------------------------------------------

--
-- Table structure for table `locations`
--

CREATE TABLE `locations` (
  `id` int(10) UNSIGNED NOT NULL,
  `name` varchar(100) NOT NULL,
  `branch_id` int(10) UNSIGNED NOT NULL,
  `is_active` tinyint(1) NOT NULL DEFAULT 1,
  `sort_order` int(11) NOT NULL DEFAULT 0,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `locations`
--

INSERT INTO `locations` (`id`, `name`, `branch_id`, `is_active`, `sort_order`, `created_at`) VALUES
(2, 'administration_1f', 1, 1, 2, '2026-09-16 10:45:33'),
(3, 'library', 1, 1, 3, '2026-09-16 10:45:33'),
(5, 'gymnasium_1f', 1, 1, 5, '2026-09-16 10:45:33'),
(6, 'parking_real', 1, 1, 6, '2026-09-16 10:45:33'),
(7, 'entrance', 1, 1, 7, '2026-09-16 10:45:33'),
(10, 'comfort_room', 1, 1, 10, '2026-09-16 10:45:33'),
(11, 'grounds', 1, 1, 11, '2026-09-16 10:45:33'),
(12, 'other', 1, 1, 99, '2026-09-16 10:45:33'),
(13, 'canteen', 2, 1, 0, '2026-09-22 17:51:19'),
(14, 'faculty', 1, 1, 0, '2026-09-24 15:31:45'),
(15, 'accounting_office_1f', 1, 1, 0, '2026-09-24 15:32:06'),
(16, 'hlab_2f', 1, 1, 0, '2026-09-24 15:33:50'),
(17, 'slab_1_2f', 1, 1, 0, '2026-09-24 15:34:28'),
(18, 'slab_2_2f', 1, 1, 0, '2026-09-24 15:34:35'),
(19, 'slab_3_2f', 1, 1, 0, '2026-09-24 15:34:41'),
(20, 'technical_office_2f', 1, 1, 0, '2026-09-24 15:35:05'),
(21, 'registar_2f', 1, 1, 0, '2026-09-24 15:35:22'),
(22, 'scc_office_2f', 1, 1, 0, '2026-09-24 15:35:35'),
(24, 'outside', 5, 1, 0, '2026-09-24 15:44:56'),
(25, 'gym', 2, 1, 0, '2026-09-25 08:07:20'),
(27, 'parking_fatima', 2, 1, 0, '2026-09-25 08:07:54'),
(28, 'cashier', 2, 1, 0, '2026-09-25 08:09:02'),
(29, 'faculty_fatima', 2, 1, 0, '2026-09-25 08:09:16'),
(30, 'registar', 2, 1, 0, '2026-09-25 08:09:27'),
(31, 'library', 2, 1, 0, '2026-09-25 08:09:38'),
(32, 'nursing_office', 2, 1, 0, '2026-09-25 08:11:18');

-- --------------------------------------------------------

--
-- Table structure for table `login_attempts`
--

CREATE TABLE `login_attempts` (
  `id` int(10) UNSIGNED NOT NULL,
  `email` varchar(100) NOT NULL,
  `ip` varchar(45) NOT NULL,
  `attempted_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `login_attempts`
--

INSERT INTO `login_attempts` (`id`, `email`, `ip`, `attempted_at`) VALUES
(11, 'yotsugiononoki9029@gamil.com', '::1', '2026-12-04 06:30:58'),
(12, 'yotsugiononoki9029@gamil.com', '::1', '2026-12-04 06:31:06'),
(13, 'andree@gmail.com', '::1', '2026-12-04 06:32:02'),
(14, 'andree@gmail.com', '::1', '2026-12-04 06:32:18'),
(15, 'andree@gmail.com', '::1', '2026-12-04 06:32:26'),
(16, 'user@gmail.com', '::1', '2026-12-04 06:32:42');

-- --------------------------------------------------------

--
-- Table structure for table `password_resets`
--

CREATE TABLE `password_resets` (
  `id` int(10) UNSIGNED NOT NULL,
  `email` varchar(100) NOT NULL,
  `ip` varchar(45) NOT NULL,
  `user_id` int(11) DEFAULT NULL,
  `token_hash` char(64) DEFAULT NULL,
  `expires_at` datetime DEFAULT NULL,
  `used` tinyint(1) NOT NULL DEFAULT 0,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `password_resets`
--

INSERT INTO `password_resets` (`id`, `email`, `ip`, `user_id`, `token_hash`, `expires_at`, `used`, `created_at`) VALUES
(12, 'johnnarwynecabrigas@gmail.com', '::1', 6, '183b2d79b49237720cfceaf88e75a2baa77b8a0185eb8a328ddb5e6759f8fac9', '2026-12-05 09:33:32', 0, '2026-12-05 01:03:32'),
(13, 'johnnarwood@gmail.com', '::1', 27, 'cbb5a1bd83bd9d92dd45a089afea772eae93f0fbc76ee17ba56cff77eb4be490', '2026-12-05 10:21:11', 0, '2026-12-05 01:51:11');

-- --------------------------------------------------------

--
-- Table structure for table `pending_registrations`
--

CREATE TABLE `pending_registrations` (
  `id` int(10) UNSIGNED NOT NULL,
  `email` varchar(100) NOT NULL,
  `name` varchar(100) NOT NULL,
  `first_name` varchar(80) NOT NULL,
  `middle_name` varchar(80) DEFAULT NULL,
  `last_name` varchar(80) NOT NULL,
  `password_hash` varchar(255) NOT NULL,
  `phone` varchar(30) DEFAULT NULL,
  `department` varchar(100) DEFAULT NULL,
  `student_id` varchar(50) DEFAULT NULL,
  `code_hash` char(64) DEFAULT NULL,
  `expires_at` datetime DEFAULT NULL,
  `attempts` tinyint(4) NOT NULL DEFAULT 0,
  `sent_at` datetime DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Table structure for table `register_attempts`
--

CREATE TABLE `register_attempts` (
  `id` int(10) UNSIGNED NOT NULL,
  `ip` varchar(45) NOT NULL,
  `attempted_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `register_attempts`
--

INSERT INTO `register_attempts` (`id`, `ip`, `attempted_at`) VALUES
(8, '::1', '2026-12-05 00:49:49'),
(9, '::1', '2026-12-05 00:52:51'),
(10, '::1', '2026-12-05 00:53:20'),
(11, '::1', '2026-12-05 00:55:01'),
(12, '::1', '2026-12-05 00:55:44'),
(13, '::1', '2026-12-05 01:17:53'),
(14, '::1', '2026-12-05 01:26:44'),
(15, '::1', '2026-12-05 01:27:35'),
(16, '::1', '2026-12-05 01:27:39'),
(17, '::1', '2026-12-05 01:28:15'),
(18, '::1', '2026-12-05 01:28:17'),
(19, '::1', '2026-12-05 01:29:04'),
(20, '::1', '2026-12-05 01:30:55'),
(21, '::1', '2026-12-05 01:34:51'),
(22, '::1', '2026-12-05 01:38:05'),
(23, '::1', '2026-12-05 01:42:47'),
(24, '::1', '2026-12-05 01:50:23'),
(25, '::1', '2026-12-05 01:54:09'),
(26, '::1', '2026-12-05 01:57:11'),
(27, '::1', '2026-12-05 02:03:01');

-- --------------------------------------------------------

--
-- Table structure for table `users`
--

CREATE TABLE `users` (
  `id` int(11) NOT NULL,
  `name` varchar(100) DEFAULT NULL,
  `first_name` varchar(80) DEFAULT NULL,
  `middle_name` varchar(80) DEFAULT NULL,
  `last_name` varchar(80) DEFAULT NULL,
  `email` varchar(100) DEFAULT NULL,
  `password` varchar(255) DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `role` enum('user','admin') DEFAULT 'user',
  `is_banned` tinyint(1) NOT NULL DEFAULT 0,
  `avatar` varchar(255) DEFAULT NULL,
  `phone` varchar(30) DEFAULT NULL,
  `department` varchar(100) DEFAULT NULL,
  `student_id` varchar(50) DEFAULT NULL,
  `bio` text DEFAULT NULL,
  `notif_email` tinyint(1) NOT NULL DEFAULT 1,
  `notif_sms` tinyint(1) NOT NULL DEFAULT 0,
  `theme` enum('light','dark') NOT NULL DEFAULT 'light',
  `updated_at` timestamp NULL DEFAULT NULL ON UPDATE current_timestamp(),
  `email_verified` tinyint(1) NOT NULL DEFAULT 0,
  `verify_token_hash` char(64) DEFAULT NULL,
  `verify_expires` datetime DEFAULT NULL,
  `verify_sent_at` datetime DEFAULT NULL,
  `verify_attempts` tinyint(4) NOT NULL DEFAULT 0
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `users`
--

INSERT INTO `users` (`id`, `name`, `first_name`, `middle_name`, `last_name`, `email`, `password`, `created_at`, `role`, `is_banned`, `avatar`, `phone`, `department`, `student_id`, `bio`, `notif_email`, `notif_sms`, `theme`, `updated_at`, `email_verified`, `verify_token_hash`, `verify_expires`, `verify_sent_at`, `verify_attempts`) VALUES
(1, 'John narwyne P. cabrigas', 'John narwyne', 'padayao', 'cabrigas', 'admin@gmail.com', '$2y$10$FDlQI2QgQEy9Qp7e0LmCV..XnU0pmqGY9ybM.cY5xIFHHJjsq6R8S', '2026-04-19 00:05:43', 'admin', 0, 'uploads/avatars/user_1.jpg', '09152154072', 'BSIT', '23000130800', 'Hello student narwyne tesing the profile bio', 0, 0, 'light', '2026-12-05 00:34:08', 1, NULL, NULL, NULL, 0),
(2, 'yotsugi ononoki', 'yotsugi', '', 'ononoki', 'yotsugiononoki9029@gmail.com', '$2y$10$L.7cqD.zpkSX11VeUsx5IenCktTvpWzj5KhiyzcYbL6KEvErWlXCS', '2026-04-19 00:20:20', 'user', 0, 'uploads/avatars/user_2.webp', '', 'BSIT', '23000130800', 'test account', 1, 0, 'light', '2026-12-05 00:34:08', 1, NULL, NULL, NULL, 0),
(6, 'john', 'john', NULL, NULL, 'johnnarwynecabrigas@gmail.com', '$2y$10$zTTJzr7jdDyW0F1WkKDBiuB/xmbP1WK5fYp9KTwxU7grOU6rJdrFO', '2026-04-19 00:47:39', 'user', 0, NULL, NULL, NULL, NULL, NULL, 1, 0, 'light', '2026-12-05 00:34:08', 1, NULL, NULL, NULL, 0),
(8, 'user', 'user', NULL, NULL, 'user@gmail.com', '$2y$10$BTOJFpuF7HN9Ja28/Ug/Vu1OxJ2Y1BiNOv2neQo3gug6FEU/kXomO', '2026-04-20 05:07:43', 'user', 0, NULL, NULL, NULL, NULL, NULL, 1, 0, 'light', '2026-12-05 00:34:08', 1, NULL, NULL, NULL, 0),
(12, 'luigi S. bardillion', 'luigi', 'sili', 'bardillion', 'luigi@gmail.com', '$2y$10$vNvyW82b1VipQ9bPPZ7x/en9rcJYp.P7St8gt7p9ydSKrNCGMtVTS', '2026-05-05 03:27:06', 'user', 0, NULL, '', '', '', '', 1, 0, 'light', '2026-12-05 00:34:08', 1, NULL, NULL, NULL, 0),
(13, 'user123 idk', 'user123', '', 'idk', 'user123@gmail.com', '$2y$10$zhRpK74qiReOegBfMAGQxuCrjAVNJGjBBxhflAaqmrUGa40jUopfe', '2026-11-14 18:05:28', 'user', 1, NULL, '', '', '', NULL, 0, 0, 'light', '2026-12-05 00:34:08', 1, NULL, NULL, NULL, 0),
(14, 'andree padayao superqda', 'andree', 'padayao', 'superqda', 'andree@gmail.com', '$2y$10$bBxCWfwdJclanq2/KTIyyOLU5QNYEZ0VmTEt7/0MpnIaZOOHX8YSy', '2026-11-25 06:28:29', 'user', 0, 'uploads/avatars/user_14.gif', '09925211084', 'BSIT', '23000154700', NULL, 1, 0, 'light', '2026-12-05 00:34:08', 1, NULL, NULL, NULL, 0),
(15, 'John narwyne cabrigas', 'John narwyne', '', 'cabrigas', 'jarlsdunat@gmail.com', '$2y$10$qheSl3Btzr3ytBHvcjDNFufGOFSVx5a2v1enlDL5Sow/tbMCsCGLe', '2026-11-25 06:36:05', 'user', 0, NULL, '09152154072', 'BSIT', '23000130800', '', 1, 0, 'light', '2026-12-05 00:34:08', 1, NULL, NULL, NULL, 0),
(28, 'john narwood', 'john', '', 'narwood', 'johnnarwood@gmail.com', '$2y$10$YMB9oVwmSzXefpUu0RqRQODU59Bbd8Q5lLzgUDO2fWXHkn8XjUkMO', '2026-12-05 02:03:26', 'user', 0, NULL, '', '', '', NULL, 1, 0, 'light', NULL, 1, NULL, NULL, NULL, 0);

--
-- Indexes for dumped tables
--

--
-- Indexes for table `branches`
--
ALTER TABLE `branches`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `uniq_branch_name` (`name`);

--
-- Indexes for table `emergency_categories`
--
ALTER TABLE `emergency_categories`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `uniq_ec_slug` (`slug`);

--
-- Indexes for table `emergency_services`
--
ALTER TABLE `emergency_services`
  ADD PRIMARY KEY (`id`),
  ADD KEY `idx_active` (`is_active`),
  ADD KEY `fk_es_category` (`category_id`);

--
-- Indexes for table `incidents`
--
ALTER TABLE `incidents`
  ADD PRIMARY KEY (`id`),
  ADD KEY `idx_severity` (`severity`),
  ADD KEY `idx_status` (`status`),
  ADD KEY `idx_reported_at` (`reported_at`);

--
-- Indexes for table `incident_types`
--
ALTER TABLE `incident_types`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `slug` (`slug`);

--
-- Indexes for table `incident_updates`
--
ALTER TABLE `incident_updates`
  ADD PRIMARY KEY (`id`),
  ADD KEY `idx_incident` (`incident_id`);

--
-- Indexes for table `locations`
--
ALTER TABLE `locations`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `uniq_branch_name` (`branch_id`,`name`);

--
-- Indexes for table `login_attempts`
--
ALTER TABLE `login_attempts`
  ADD PRIMARY KEY (`id`),
  ADD KEY `idx_email_time` (`email`,`attempted_at`),
  ADD KEY `idx_ip_time` (`ip`,`attempted_at`);

--
-- Indexes for table `password_resets`
--
ALTER TABLE `password_resets`
  ADD PRIMARY KEY (`id`),
  ADD KEY `idx_token` (`token_hash`),
  ADD KEY `idx_email_time` (`email`,`created_at`),
  ADD KEY `idx_ip_time` (`ip`,`created_at`);

--
-- Indexes for table `pending_registrations`
--
ALTER TABLE `pending_registrations`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `uniq_email` (`email`);

--
-- Indexes for table `register_attempts`
--
ALTER TABLE `register_attempts`
  ADD PRIMARY KEY (`id`),
  ADD KEY `idx_ip_time` (`ip`,`attempted_at`);

--
-- Indexes for table `users`
--
ALTER TABLE `users`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `email` (`email`);

--
-- AUTO_INCREMENT for dumped tables
--

--
-- AUTO_INCREMENT for table `branches`
--
ALTER TABLE `branches`
  MODIFY `id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=6;

--
-- AUTO_INCREMENT for table `emergency_categories`
--
ALTER TABLE `emergency_categories`
  MODIFY `id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=6;

--
-- AUTO_INCREMENT for table `emergency_services`
--
ALTER TABLE `emergency_services`
  MODIFY `id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=13;

--
-- AUTO_INCREMENT for table `incidents`
--
ALTER TABLE `incidents`
  MODIFY `id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=17;

--
-- AUTO_INCREMENT for table `incident_types`
--
ALTER TABLE `incident_types`
  MODIFY `id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=11;

--
-- AUTO_INCREMENT for table `incident_updates`
--
ALTER TABLE `incident_updates`
  MODIFY `id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=3;

--
-- AUTO_INCREMENT for table `locations`
--
ALTER TABLE `locations`
  MODIFY `id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=33;

--
-- AUTO_INCREMENT for table `login_attempts`
--
ALTER TABLE `login_attempts`
  MODIFY `id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=17;

--
-- AUTO_INCREMENT for table `password_resets`
--
ALTER TABLE `password_resets`
  MODIFY `id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=14;

--
-- AUTO_INCREMENT for table `pending_registrations`
--
ALTER TABLE `pending_registrations`
  MODIFY `id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=5;

--
-- AUTO_INCREMENT for table `register_attempts`
--
ALTER TABLE `register_attempts`
  MODIFY `id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=28;

--
-- AUTO_INCREMENT for table `users`
--
ALTER TABLE `users`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=29;

--
-- Constraints for dumped tables
--

--
-- Constraints for table `emergency_services`
--
ALTER TABLE `emergency_services`
  ADD CONSTRAINT `fk_es_category` FOREIGN KEY (`category_id`) REFERENCES `emergency_categories` (`id`);

--
-- Constraints for table `incident_updates`
--
ALTER TABLE `incident_updates`
  ADD CONSTRAINT `fk_upd_incident` FOREIGN KEY (`incident_id`) REFERENCES `incidents` (`id`) ON DELETE CASCADE;

--
-- Constraints for table `locations`
--
ALTER TABLE `locations`
  ADD CONSTRAINT `fk_locations_branch` FOREIGN KEY (`branch_id`) REFERENCES `branches` (`id`);
COMMIT;

/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;
