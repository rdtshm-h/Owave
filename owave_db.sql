-- phpMyAdmin SQL Dump
-- version 5.2.3
-- https://www.phpmyadmin.net/
--
-- Host: 127.0.0.1
-- Generation Time: Dec 23, 2026 at 03:40 PM
-- Server version: 10.11.16-MariaDB
-- PHP Version: 8.3.36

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
  `description` text DEFAULT NULL,
  `consultation_type` enum('Individual','Group') NOT NULL DEFAULT 'Individual',
  `status` enum('Pending','Approved','Rejected','Cancelled','Completed','Rescheduled') DEFAULT 'Pending',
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

INSERT INTO `bookings` (`id`, `slot_id`, `student_id`, `lecturer_id`, `title`, `description`, `consultation_type`, `status`, `created_at`, `requested_date`, `requested_start`, `requested_end`, `requested_mode`, `reschedule_note`) VALUES
(1, 1, 309737, NULL, 'FYP', 'haha', 'Individual', 'Approved', '2026-12-01 06:06:23', NULL, NULL, NULL, 'Physical', NULL),
(2, NULL, 309737, 309738, 'SAD', 'DISCUSSION', 'Individual', 'Pending', '2026-12-02 07:13:14', '2026-12-08', '11:00:00', '14:00:00', 'Physical', NULL),
(3, 2, 309743, NULL, 'Test Notification', 'Testing', 'Individual', 'Pending', '2026-12-07 04:25:43', NULL, NULL, NULL, 'Physical', NULL);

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
(1, 309742, 3, 'Rauda requested a consultation on Tue, 15 Dec 2026, 16:24-18:24. Topic: Test Notification. Please approve or reject it.', 0, 1, '2026-12-07 04:25:43');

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
(2, 309742, '2026-12-15', '16:24:00', '18:24:00', 'Online', 'Tolong buat link meeting', 'Booked');

-- --------------------------------------------------------

--
-- Table structure for table `unavailable_dates`
--

CREATE TABLE `unavailable_dates` (
  `id` int(11) NOT NULL,
  `lecturer_id` int(11) NOT NULL,
  `unavailable_date` date NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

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
(309657, 'NUR FATINI ANIS', 'nurfatinianis@gmail.com', '1234', 'student', 'SOC', '2026-12-01 05:56:14'),
(309736, 'NUR SYUHADA', 'nursyuhada@gmail.com', '1234', 'lecturer', 'SOC', '2026-12-01 05:56:59'),
(309737, 'fatini', 'nurfatinianis1@gmail.com', '$2y$10$cRvR2afxJoNQh12mRHUkGOmDj8QLcvY.pKPYd5aJbY7k40.yT0sMS', 'student', NULL, '2026-12-01 05:57:44'),
(309738, 'syu', 'syuhada@gmail.com', '$2y$10$XXxu6j3e7Hed8oznx.T7guct9Bz2HWZzsbU7EGTCTmcBYYVROXBN.', 'lecturer', 'SOC', '2026-12-01 05:59:05'),
(309740, 'Shahira Wahid', 'shahira@gmail.com', '$2y$10$M8HQ9Y5.jetjom8OyMFr..QY4wLG1goyWZKVqKOex9aPbPB654Ir2', 'lecturer', 'SOC', '2026-12-04 08:31:40'),
(309741, 'Farah Athirah', 'frh@gmail.com', '$2y$10$OR4YYynEEMI5vEiIwTZ9.OqVY56ZLIMkWYei34iBwXpBYWEQvb6Hi', 'student', 'TISSA', '2026-12-04 08:34:02'),
(309742, 'Shima', 'icelemonwithtea@gmail.com', '$2y$12$KX/mKOg952VRbbfziIhId.OPDZnepAaP2gErmmLbKZtPBcM1m94Cy', 'lecturer', 'SOC', '2026-12-07 04:24:01'),
(309743, 'Rauda', 'rdtshm@gmail.com', '$2y$12$8JcM2KS14O2l6oTUlvHKaeE39dgL8AdCqaLf2rOYDYvdcS6fErI6K', 'student', 'SOC', '2026-12-07 04:24:28'),
(309744, 'Alia', 'alia@gmail.com', '$2y$10$Lut2aGjmzOM4wA42qUDek.XKb5Pt6ZMzlwSEzQPVhM02iQ95/9Hsa', 'student', 'SoE', '2026-12-23 13:47:02');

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
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=4;

--
-- AUTO_INCREMENT for table `notifications`
--
ALTER TABLE `notifications`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=2;

--
-- AUTO_INCREMENT for table `slots`
--
ALTER TABLE `slots`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=3;

--
-- AUTO_INCREMENT for table `unavailable_dates`
--
ALTER TABLE `unavailable_dates`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT;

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
