-- phpMyAdmin SQL Dump
-- version 5.2.0
-- https://www.phpmyadmin.net/
--
-- Host: 127.0.0.1
-- Generation Time: Dec 25, 2026 at 02:43 PM
-- Server version: 10.4.27-MariaDB
-- PHP Version: 8.0.25

SET SQL_MODE = "NO_AUTO_VALUE_ON_ZERO";
START TRANSACTION;
SET time_zone = "+00:00";


/*!40101 SET @OLD_CHARACTER_SET_CLIENT=@@CHARACTER_SET_CLIENT */;
/*!40101 SET @OLD_CHARACTER_SET_RESULTS=@@CHARACTER_SET_RESULTS */;
/*!40101 SET @OLD_COLLATION_CONNECTION=@@COLLATION_CONNECTION */;
/*!40101 SET NAMES utf8mb4 */;

--
-- Database: `owave_db`
--

-- --------------------------------------------------------

--
-- Table structure for table `bookings`
--

CREATE TABLE `bookings` (
  `id` int(11) NOT NULL,
  `slot_id` int(11) DEFAULT NULL,
  `student_id` int(11) NOT NULL,
  `lecturer_id` int(11) DEFAULT NULL,
  `title` varchar(150) NOT NULL,
  `consultation_type` enum('Individual','Group') NOT NULL DEFAULT 'Individual',
  `description` text DEFAULT NULL,
  `status` enum('Pending','Approved','Rejected','Rescheduled','Cancelled','Auto-Cancelled') NOT NULL DEFAULT 'Pending',
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `requested_date` date DEFAULT NULL,
  `requested_start` time DEFAULT NULL,
  `requested_end` time DEFAULT NULL,
  `requested_mode` enum('Physical','Online') DEFAULT 'Physical',
  `reschedule_note` varchar(255) DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `bookings`
--

INSERT INTO `bookings` (`id`, `slot_id`, `student_id`, `lecturer_id`, `title`, `consultation_type`, `description`, `status`, `created_at`, `requested_date`, `requested_start`, `requested_end`, `requested_mode`, `reschedule_note`) VALUES
(4, 3, 309743, 309742, 'Assignment 3', 'Individual', 'discussion ', 'Approved', '2026-12-23 23:35:32', NULL, NULL, NULL, 'Physical', NULL),
(8, NULL, 309743, 309742, 'test rejected', 'Individual', 'discussion', 'Rejected', '2026-12-24 01:00:05', '2026-12-27', '09:00:00', '10:00:00', 'Physical', NULL),
(12, NULL, 309743, 309742, 'test ', 'Individual', 'Email Notification', 'Approved', '2026-12-24 08:46:03', '2026-12-30', '09:00:00', '10:03:00', 'Physical', 'Test reschedule'),
(13, 9, 309743, 309742, 'Assignment SE', 'Group', 'discussion', 'Approved', '2026-12-24 10:07:38', NULL, NULL, NULL, 'Physical', NULL),
(14, NULL, 309743, 309742, 'FYP', 'Individual', 'fyp', 'Pending', '2026-12-24 10:10:30', '2026-12-30', '11:10:00', '14:00:00', 'Physical', NULL),
(15, 8, 309743, 309742, 'test auto cancel', 'Group', 'discussion', 'Auto-Cancelled', '2026-12-21 13:41:43', NULL, NULL, NULL, 'Physical', NULL);

-- --------------------------------------------------------

--
-- Table structure for table `notifications`
--

CREATE TABLE `notifications` (
  `id` int(11) NOT NULL,
  `user_id` int(11) NOT NULL,
  `booking_id` int(11) DEFAULT NULL,
  `message` varchar(500) NOT NULL,
  `is_read` tinyint(1) NOT NULL DEFAULT 0,
  `email_sent` tinyint(1) NOT NULL DEFAULT 0,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `notifications`
--

INSERT INTO `notifications` (`id`, `user_id`, `booking_id`, `message`, `is_read`, `email_sent`, `created_at`) VALUES
(1, 309742, NULL, 'Rauda requested a consultation on Tue, 15 Dec 2026, 16:24-18:24. Topic: Test Notification. Please approve or reject it.', 1, 1, '2026-12-07 04:25:43'),
(2, 309742, 4, 'Rauda requested a consultation on Fri, 25 Dec 2026, 10:00-12:00. Topic: Assignment 3 (Individual). Please approve or reject it.', 1, 0, '2026-12-23 23:35:32'),
(3, 309742, NULL, 'Rauda requested a consultation on Fri, 25 Dec 2026, 10:00-12:00. Topic: Assignment 3 (Individual). Please approve or reject it.', 1, 0, '2026-12-23 23:36:29'),
(4, 309743, NULL, 'Your consultation request \"Assignment 3 (Individual)\" with Shima on Fri, 25 Dec 2026, 10:00-12:00 was rejected.', 0, 0, '2026-12-23 23:38:49'),
(5, 309743, 4, 'Your consultation \"Assignment 3 (Individual)\" with Shima on Fri, 25 Dec 2026, 10:00-12:00 has been approved.', 0, 0, '2026-12-23 23:38:54'),
(6, 309742, NULL, 'Rauda requested a consultation on Mon, 28 Dec 2026, 10:30-12:30. Topic: testing auto cancel (Individual). Please approve or reject it.', 1, 0, '2026-12-24 00:13:23'),
(7, 309743, NULL, 'Your request \"Test Notification (Individual)\" for Tue, 15 Dec 2026, 16:24-18:24 was automatically cancelled because the lecturer did not respond within 3 days.', 0, 0, '2026-12-24 00:21:56'),
(8, 309742, NULL, 'The request \"Test Notification (Individual)\" from Rauda for Tue, 15 Dec 2026, 16:24-18:24 was automatically cancelled (no response within 3 days).', 1, 0, '2026-12-24 00:21:59'),
(9, 309743, NULL, 'Your request \"testing auto cancel (Individual)\" for Mon, 28 Dec 2026, 10:30-12:30 was automatically cancelled because the lecturer did not respond within 3 days.', 0, 0, '2026-12-24 00:24:53'),
(10, 309742, NULL, 'The request \"testing auto cancel (Individual)\" from Rauda for Mon, 28 Dec 2026, 10:30-12:30 was automatically cancelled (no response within 3 days).', 1, 0, '2026-12-24 00:24:55'),
(11, 309742, NULL, 'Shima requested a consultation on Mon, 28 Dec 2026, 10:30-12:30. Topic: Project 2 (Group). Please approve or reject it.', 1, 0, '2026-12-24 00:58:04'),
(12, 309742, 8, 'Shima requested a consultation on Sun, 27 Dec 2026, 09:00-10:00. Topic: test rejected (Individual). Please approve or reject it.', 1, 0, '2026-12-24 01:00:05'),
(13, 309743, 8, 'Your consultation request \"test rejected (Individual)\" with Dr Rauda Binti Haidil on Sun, 27 Dec 2026, 09:00-10:00 was rejected.', 0, 0, '2026-12-24 01:00:44'),
(14, 309742, NULL, 'Shima requested a consultation on Sun, 27 Dec 2026, 00:03-13:03. Topic: test (Individual). Please approve or reject it.', 1, 0, '2026-12-24 01:03:25'),
(15, 309742, NULL, 'Shima requested a consultation on Mon, 28 Dec 2026, 10:30-12:30. Topic: Test (Group). Please approve or reject it.', 1, 0, '2026-12-24 08:00:21'),
(21, 309742, 13, 'SHIMA requested a consultation on Fri, 01 Jan 2027, 12:05-15:08. Topic: Assignment SE (Group). Please approve or reject it.', 1, 1, '2026-12-24 10:07:38'),
(22, 309743, 13, 'Your consultation \"Assignment SE (Group)\" with DR RAUDA BINTI HAIDIL on Fri, 01 Jan 2027, 12:05-15:08 has been approved.', 0, 1, '2026-12-24 10:08:25'),
(23, 309742, 14, 'SHIMA requested a consultation on Wed, 30 Dec 2026, 11:10-14:00. Topic: FYP (Individual). Please approve or reject it.', 1, 1, '2026-12-24 10:10:30'),
(24, 309742, 12, 'SHIMA proposed a new time for \"test  (Individual)\": Wed, 30 Dec 2026, 09:00-10:03. Reason: Test reschedule. Please approve or reject.', 0, 0, '2026-12-25 13:03:45'),
(25, 309743, 12, 'Your consultation \"test  (Individual)\" with DR RAUDA BINTI HAIDIL on Wed, 30 Dec 2026, 09:00-10:03 has been approved.', 0, 0, '2026-12-25 13:07:21'),
(26, 309742, 15, 'SHIMA requested a consultation on Tue, 29 Dec 2026, 09:00-11:30. Topic: test auto cancel (Group). Please approve or reject it.', 0, 0, '2026-12-25 13:41:00'),
(27, 309743, 15, 'Your request \"test auto cancel (Group)\" for Tue, 29 Dec 2026, 09:00-11:30 was automatically cancelled because the lecturer did not respond within 3 days.', 0, 0, '2026-12-25 13:41:51'),
(28, 309742, 15, 'The request \"test auto cancel (Group)\" from SHIMA for Tue, 29 Dec 2026, 09:00-11:30 was automatically cancelled (no response within 3 days).', 0, 0, '2026-12-25 13:41:51');

-- --------------------------------------------------------

--
-- Table structure for table `slots`
--

CREATE TABLE `slots` (
  `id` int(11) NOT NULL,
  `lecturer_id` int(11) NOT NULL,
  `slot_date` date NOT NULL,
  `start_time` time NOT NULL,
  `end_time` time NOT NULL,
  `mode` enum('Physical','Online') NOT NULL,
  `location_or_link` varchar(255) NOT NULL,
  `status` enum('Open','Booked') DEFAULT 'Open'
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `slots`
--

INSERT INTO `slots` (`id`, `lecturer_id`, `slot_date`, `start_time`, `end_time`, `mode`, `location_or_link`, `status`) VALUES
(1, 309738, '2026-12-02', '12:00:00', '14:30:00', 'Physical', 'SOC Room 24', 'Booked'),
(3, 309742, '2026-12-25', '10:00:00', '12:00:00', 'Physical', 'SOC Room 24', 'Booked'),
(4, 309742, '2026-12-28', '10:30:00', '12:30:00', 'Physical', 'SOC Room 24', 'Booked'),
(5, 309738, '2026-12-29', '10:00:00', '13:30:00', 'Online', 'https://meet.google.com/sez-hent-hdf', 'Open'),
(6, 309740, '2026-12-30', '15:00:00', '17:00:00', 'Physical', 'SOC Room 37', 'Open'),
(8, 309742, '2026-12-29', '09:00:00', '11:30:00', 'Physical', 'SOC Room 37', 'Open'),
(9, 309742, '2027-01-01', '12:05:00', '15:08:00', 'Physical', 'SOC Room 37', 'Booked');

-- --------------------------------------------------------

--
-- Table structure for table `unavailable_dates`
--

CREATE TABLE `unavailable_dates` (
  `id` int(11) NOT NULL,
  `lecturer_id` int(11) NOT NULL,
  `unavailable_date` date NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `unavailable_dates`
--

INSERT INTO `unavailable_dates` (`id`, `lecturer_id`, `unavailable_date`) VALUES
(1, 309742, '2026-12-27');

-- --------------------------------------------------------

--
-- Table structure for table `users`
--

CREATE TABLE `users` (
  `id` int(11) NOT NULL,
  `full_name` varchar(100) NOT NULL,
  `email` varchar(100) NOT NULL,
  `password` varchar(255) NOT NULL,
  `role` enum('student','lecturer') NOT NULL,
  `school` enum('TISSA','SBM','SEFB','SOC','SMMTC','SQS','SAPSP','SoE','SOG','SOIS') DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `users`
--

INSERT INTO `users` (`id`, `full_name`, `email`, `password`, `role`, `school`, `created_at`) VALUES
(309738, 'DR SYAHIDAH BINTI IBRAHIM', 'syahidah@gmail.com', '$2y$10$XXxu6j3e7Hed8oznx.T7guct9Bz2HWZzsbU7EGTCTmcBYYVROXBN.', 'lecturer', 'SOC', '2026-12-01 05:59:05'),
(309740, 'DR FATHI BIN MEGAT', 'fathimegat@gmail.com', '$2y$10$M8HQ9Y5.jetjom8OyMFr..QY4wLG1goyWZKVqKOex9aPbPB654Ir2', 'lecturer', 'SOC', '2026-12-04 08:31:40'),
(309741, 'Farah Athirah', 'frh@gmail.com', '$2y$10$OR4YYynEEMI5vEiIwTZ9.OqVY56ZLIMkWYei34iBwXpBYWEQvb6Hi', 'student', 'TISSA', '2026-12-04 08:34:02'),
(309742, 'DR RAUDA BINTI HAIDIL', 'icelemonwithtea@gmail.com', '$2y$12$KX/mKOg952VRbbfziIhId.OPDZnepAaP2gErmmLbKZtPBcM1m94Cy', 'lecturer', 'SOC', '2026-12-07 04:24:01'),
(309743, 'SHIMA', 'rdtshm@gmail.com', '$2y$12$8JcM2KS14O2l6oTUlvHKaeE39dgL8AdCqaLf2rOYDYvdcS6fErI6K', 'student', 'SOC', '2026-12-07 04:24:28'),
(309744, 'NUR FATINI ANIS', 'nurfatinianis73@gmail.com', '$2y$10$DMiCQAXy.ycE/4kT9CIL8eUNgEDPzFKRPwJbc2mx.4InYi5CogWO6', 'student', 'SOC', '2026-12-24 08:03:29');

--
-- Indexes for dumped tables
--

--
-- Indexes for table `bookings`
--
ALTER TABLE `bookings`
  ADD PRIMARY KEY (`id`),
  ADD KEY `slot_id` (`slot_id`),
  ADD KEY `student_id` (`student_id`),
  ADD KEY `fk_booking_lecturer` (`lecturer_id`);

--
-- Indexes for table `notifications`
--
ALTER TABLE `notifications`
  ADD PRIMARY KEY (`id`),
  ADD KEY `user_id` (`user_id`),
  ADD KEY `booking_id` (`booking_id`);

--
-- Indexes for table `slots`
--
ALTER TABLE `slots`
  ADD PRIMARY KEY (`id`),
  ADD KEY `lecturer_id` (`lecturer_id`);

--
-- Indexes for table `unavailable_dates`
--
ALTER TABLE `unavailable_dates`
  ADD PRIMARY KEY (`id`),
  ADD KEY `lecturer_id` (`lecturer_id`);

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
-- AUTO_INCREMENT for table `bookings`
--
ALTER TABLE `bookings`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=16;

--
-- AUTO_INCREMENT for table `notifications`
--
ALTER TABLE `notifications`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=29;

--
-- AUTO_INCREMENT for table `slots`
--
ALTER TABLE `slots`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=10;

--
-- AUTO_INCREMENT for table `unavailable_dates`
--
ALTER TABLE `unavailable_dates`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=2;

--
-- AUTO_INCREMENT for table `users`
--
ALTER TABLE `users`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=309745;

--
-- Constraints for dumped tables
--

--
-- Constraints for table `bookings`
--
ALTER TABLE `bookings`
  ADD CONSTRAINT `bookings_ibfk_1` FOREIGN KEY (`slot_id`) REFERENCES `slots` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `bookings_ibfk_2` FOREIGN KEY (`student_id`) REFERENCES `users` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `fk_booking_lecturer` FOREIGN KEY (`lecturer_id`) REFERENCES `users` (`id`) ON DELETE CASCADE;

--
-- Constraints for table `notifications`
--
ALTER TABLE `notifications`
  ADD CONSTRAINT `notifications_ibfk_1` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `notifications_ibfk_2` FOREIGN KEY (`booking_id`) REFERENCES `bookings` (`id`) ON DELETE SET NULL;

--
-- Constraints for table `slots`
--
ALTER TABLE `slots`
  ADD CONSTRAINT `slots_ibfk_1` FOREIGN KEY (`lecturer_id`) REFERENCES `users` (`id`) ON DELETE CASCADE;

--
-- Constraints for table `unavailable_dates`
--
ALTER TABLE `unavailable_dates`
  ADD CONSTRAINT `unavailable_dates_ibfk_1` FOREIGN KEY (`lecturer_id`) REFERENCES `users` (`id`) ON DELETE CASCADE;
COMMIT;

/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;
