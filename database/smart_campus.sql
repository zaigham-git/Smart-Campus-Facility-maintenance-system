-- phpMyAdmin SQL Dump
-- version 5.2.1
-- https://www.phpmyadmin.net/
--
-- Host: 127.0.0.1
-- Generation Time: Dec 18, 2026 at 05:11 PM
-- Server version: 8.0.44
-- PHP Version: 8.2.12

SET SQL_MODE = "NO_AUTO_VALUE_ON_ZERO";
START TRANSACTION;
SET time_zone = "+00:00";


/*!40101 SET @OLD_CHARACTER_SET_CLIENT=@@CHARACTER_SET_CLIENT */;
/*!40101 SET @OLD_CHARACTER_SET_RESULTS=@@CHARACTER_SET_RESULTS */;
/*!40101 SET @OLD_COLLATION_CONNECTION=@@COLLATION_CONNECTION */;
/*!40101 SET NAMES utf8mb4 */;

--
-- Database: `smart_campus`
--

-- --------------------------------------------------------

--
-- Table structure for table `buildings`
--

CREATE TABLE `buildings` (
  `id` int NOT NULL,
  `building_name` varchar(100) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

--
-- Dumping data for table `buildings`
--

INSERT INTO `buildings` (`id`, `building_name`) VALUES
(1, 'CS Building'),
(2, 'Law Building');

-- --------------------------------------------------------

--
-- Table structure for table `complaints`
--

CREATE TABLE `complaints` (
  `id` int NOT NULL,
  `student_id` int NOT NULL,
  `category` varchar(50) NOT NULL,
  `description` text NOT NULL,
  `image_path` varchar(255) DEFAULT NULL,
  `location_id` int NOT NULL,
  `room` varchar(50) DEFAULT NULL,
  `status` enum('Pending','In Progress','Resolved') DEFAULT 'Pending',
  `priority` enum('Low','Medium','High') DEFAULT 'Medium',
  `created_at` timestamp NULL DEFAULT CURRENT_TIMESTAMP,
  `assigned_to` int DEFAULT NULL,
  `resolution_remarks` text
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

--
-- Dumping data for table `complaints`
--

INSERT INTO `complaints` (`id`, `student_id`, `category`, `description`, `image_path`, `location_id`, `room`, `status`, `priority`, `created_at`, `assigned_to`, `resolution_remarks`) VALUES
(1, 2, 'Electrical', 'Unplugging', NULL, 1, '101', 'Resolved', 'Medium', '2026-11-25 19:05:23', NULL, NULL),
(2, 2, 'Electrical', 'Computers has been damaged', NULL, 1, '101', 'Resolved', 'High', '2026-11-25 19:05:58', NULL, NULL),
(3, 2, 'Furniture', 'furniture break', 'uploads/6874ebebdb2b69a668659cc609343835.jpg', 1, '101', 'Resolved', 'Medium', '2026-11-27 09:19:51', NULL, NULL),
(4, 4, 'Electrical', 'The projector and computer is not working', 'uploads/263dcbc4d31036e343094451283ce6f7.jpg', 7, '116', 'Resolved', 'Medium', '2026-12-04 07:50:31', NULL, NULL),
(5, 5, 'Furniture', 'Chairs Have been Broken', 'uploads/54bf3e4543f03308ef7dce9b02c67685.jpg', 7, '105', 'Pending', 'Medium', '2026-12-06 13:11:10', 2, 'bhai hogai solve');

-- --------------------------------------------------------

--
-- Table structure for table `locations`
--

CREATE TABLE `locations` (
  `id` int NOT NULL,
  `building_id` int NOT NULL,
  `room_number` varchar(20) NOT NULL,
  `location_name` varchar(100) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

--
-- Dumping data for table `locations`
--

INSERT INTO `locations` (`id`, `building_id`, `room_number`, `location_name`) VALUES
(1, 1, '101', '101'),
(2, 2, '100', '100'),
(3, 1, '100', '100'),
(4, 1, '102', '102'),
(5, 1, '103', '103'),
(6, 1, '104', '104'),
(7, 1, '105', '105'),
(8, 1, '106', '106'),
(10, 2, '101', '101'),
(11, 2, '102', '102'),
(12, 2, '103', '103'),
(13, 2, '104', '104'),
(14, 2, '105', '105'),
(16, 1, '113', 'Computer Lab');

-- --------------------------------------------------------

--
-- Table structure for table `notifications`
--

CREATE TABLE `notifications` (
  `id` int NOT NULL,
  `user_id` int NOT NULL,
  `complaint_id` int DEFAULT NULL,
  `message` varchar(255) NOT NULL,
  `is_read` tinyint DEFAULT '0',
  `created_at` timestamp NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

--
-- Dumping data for table `notifications`
--

INSERT INTO `notifications` (`id`, `user_id`, `complaint_id`, `message`, `is_read`, `created_at`) VALUES
(1, 2, 2, 'Your complaint #2 status changed to In Progress.', 1, '2026-11-25 19:15:35'),
(2, 2, 3, 'Your complaint #3 status changed to In Progress.', 0, '2026-11-27 09:20:55'),
(3, 2, 3, 'Your complaint #3 status changed to Resolved.', 0, '2026-12-04 07:44:19'),
(4, 2, 2, 'Your complaint #2 status changed to Resolved.', 0, '2026-12-04 07:44:25'),
(5, 2, 1, 'Your complaint #1 status changed to Resolved.', 0, '2026-12-04 07:44:30'),
(6, 4, 4, 'Your complaint #4 status changed to In Progress.', 0, '2026-12-04 07:52:25'),
(7, 4, 4, 'Your complaint #4 status changed to Resolved.', 0, '2026-12-05 13:57:27'),
(8, 2, 5, 'Complaint #5 has been assigned to you.', 0, '2026-12-06 13:12:41'),
(9, 5, 5, 'Your complaint #5 status changed to In Progress.', 0, '2026-12-06 13:13:08'),
(10, 5, 5, 'Your complaint #5 status changed to Pending.', 0, '2026-12-14 06:52:55'),
(11, 5, 5, 'Your complaint #5 status changed to Resolved.', 0, '2026-12-14 06:53:01'),
(12, 5, 5, 'Your complaint #5 status changed to Pending.', 0, '2026-12-14 06:53:05');

-- --------------------------------------------------------

--
-- Table structure for table `password_resets`
--

CREATE TABLE `password_resets` (
  `id` int NOT NULL,
  `email` varchar(255) NOT NULL,
  `otp_hash` varchar(255) NOT NULL,
  `expires_at` datetime NOT NULL,
  `attempts` int DEFAULT '0',
  `verified` tinyint(1) DEFAULT '0',
  `created_at` timestamp NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

-- --------------------------------------------------------

--
-- Table structure for table `users`
--

CREATE TABLE `users` (
  `id` int NOT NULL,
  `name` varchar(100) NOT NULL,
  `email` varchar(150) NOT NULL,
  `profile_image` varchar(255) DEFAULT NULL,
  `password` varchar(255) NOT NULL,
  `role` enum('student','admin','maintenance') NOT NULL DEFAULT 'student',
  `created_at` timestamp NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

--
-- Dumping data for table `users`
--

INSERT INTO `users` (`id`, `name`, `email`, `profile_image`, `password`, `role`, `created_at`) VALUES
(1, 'Zaigham', 'zaighamadmin@gmail.com', 'uploads/profiles/user_1_3aa1bb9c00c9.jpg', '$2y$10$0hbyz4GyvKQQWbIFqOH9wehLqacLICjntoDHkIxnnHBW8igExzQSK', 'admin', '2026-11-25 18:39:47'),
(2, 'Rohaan', 'trohaan257@gmail.com', NULL, '$2y$10$GFXc8P0uirE55QYXCiMGqeIn/Nqq8AiPoD/1nJ6BWZm5hfoAQ7s8C', 'maintenance', '2026-11-25 18:42:25'),
(3, 'Zaigham Alvi', 'zaighamalvi.official@gmail.com', NULL, '$2y$10$IGEC4Q/fC2jpNPpKOJwhCu9D0x0QJrE4GdyF/i1lY.YiIGT1S9b7S', 'student', '2026-11-27 10:50:45'),
(4, 'Hamna', 'devhamnah@gmail.com', NULL, '$2y$10$mITVk.kyXb6eBA/EQzlVAeulS/ko8VJnqKB.Vc7fa8INbp/AMuTuy', 'student', '2026-12-04 07:49:15'),
(5, 'Laraib Aftab', 'laraibalvi09@gmail.com', 'uploads/profiles/user_5_36096192011f.jpg', '$2y$10$Y7zdCEQWStjhL0pEwpEfCutc7W0iT.Zq8sy6BhGGdL3gaDlwIbc4i', 'student', '2026-12-06 13:07:41');

--
-- Indexes for dumped tables
--

--
-- Indexes for table `buildings`
--
ALTER TABLE `buildings`
  ADD PRIMARY KEY (`id`);

--
-- Indexes for table `complaints`
--
ALTER TABLE `complaints`
  ADD PRIMARY KEY (`id`),
  ADD KEY `student_id` (`student_id`),
  ADD KEY `location_id` (`location_id`),
  ADD KEY `fk_complaint_staff` (`assigned_to`);

--
-- Indexes for table `locations`
--
ALTER TABLE `locations`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `unique_room_number_per_building` (`building_id`,`room_number`);

--
-- Indexes for table `notifications`
--
ALTER TABLE `notifications`
  ADD PRIMARY KEY (`id`),
  ADD KEY `user_id` (`user_id`),
  ADD KEY `complaint_id` (`complaint_id`);

--
-- Indexes for table `password_resets`
--
ALTER TABLE `password_resets`
  ADD PRIMARY KEY (`id`);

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
-- AUTO_INCREMENT for table `buildings`
--
ALTER TABLE `buildings`
  MODIFY `id` int NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=3;

--
-- AUTO_INCREMENT for table `complaints`
--
ALTER TABLE `complaints`
  MODIFY `id` int NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=6;

--
-- AUTO_INCREMENT for table `locations`
--
ALTER TABLE `locations`
  MODIFY `id` int NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=17;

--
-- AUTO_INCREMENT for table `notifications`
--
ALTER TABLE `notifications`
  MODIFY `id` int NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=13;

--
-- AUTO_INCREMENT for table `password_resets`
--
ALTER TABLE `password_resets`
  MODIFY `id` int NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=11;

--
-- AUTO_INCREMENT for table `users`
--
ALTER TABLE `users`
  MODIFY `id` int NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=6;

--
-- Constraints for dumped tables
--

--
-- Constraints for table `complaints`
--
ALTER TABLE `complaints`
  ADD CONSTRAINT `complaints_ibfk_1` FOREIGN KEY (`student_id`) REFERENCES `users` (`id`),
  ADD CONSTRAINT `complaints_ibfk_2` FOREIGN KEY (`location_id`) REFERENCES `locations` (`id`),
  ADD CONSTRAINT `fk_complaint_staff` FOREIGN KEY (`assigned_to`) REFERENCES `users` (`id`);

--
-- Constraints for table `locations`
--
ALTER TABLE `locations`
  ADD CONSTRAINT `locations_ibfk_1` FOREIGN KEY (`building_id`) REFERENCES `buildings` (`id`);

--
-- Constraints for table `notifications`
--
ALTER TABLE `notifications`
  ADD CONSTRAINT `notifications_ibfk_1` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`),
  ADD CONSTRAINT `notifications_ibfk_2` FOREIGN KEY (`complaint_id`) REFERENCES `complaints` (`id`);
COMMIT;

/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;
