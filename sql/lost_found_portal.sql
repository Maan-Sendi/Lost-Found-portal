-- phpMyAdmin SQL Dump
-- version 5.2.1
-- https://www.phpmyadmin.net/
--
-- Host: 127.0.0.1
-- Generation Time: Dec 17, 2025 at 09:12 PM
-- Server version: 10.4.28-MariaDB
-- PHP Version: 8.2.4

SET SQL_MODE = "NO_AUTO_VALUE_ON_ZERO";
START TRANSACTION;
SET time_zone = "+00:00";


/*!40101 SET @OLD_CHARACTER_SET_CLIENT=@@CHARACTER_SET_CLIENT */;
/*!40101 SET @OLD_CHARACTER_SET_RESULTS=@@CHARACTER_SET_RESULTS */;
/*!40101 SET @OLD_COLLATION_CONNECTION=@@COLLATION_CONNECTION */;
/*!40101 SET NAMES utf8mb4 */;

--
-- Database: `lost_found_portal`
--

-- --------------------------------------------------------

--
-- Table structure for table `finders`
--

CREATE TABLE `finders` (
  `id` int(11) NOT NULL,
  `name` varchar(120) NOT NULL,
  `active` tinyint(1) NOT NULL DEFAULT 1
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `finders`
--

INSERT INTO `finders` (`id`, `name`, `active`) VALUES
(1, 'Operations Staff', 1),
(2, 'Security Staff', 1),
(3, 'Cleaning Team', 1),
(4, 'Airline Staff', 1),
(5, 'SGS Staff', 1),
(6, 'Nusuk Staff', 1),
(7, 'Passenger', 1),
(8, 'other', 1);

-- --------------------------------------------------------

--
-- Table structure for table `items`
--

CREATE TABLE `items` (
  `id` int(11) NOT NULL,
  `title` varchar(160) NOT NULL,
  `terminal_id` int(11) NOT NULL,
  `status` enum('lost','found','claimed') NOT NULL DEFAULT 'lost',
  `photo_path` varchar(255) DEFAULT NULL,
  `created_by` int(11) NOT NULL,
  `found_by` int(11) DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NULL DEFAULT NULL ON UPDATE current_timestamp(),
  `claimer_name` varchar(120) DEFAULT NULL,
  `claimer_phone` varchar(40) DEFAULT NULL,
  `claimer_national_id` varchar(30) DEFAULT NULL,
  `claimed_at` datetime DEFAULT NULL,
  `request_id` int(11) DEFAULT NULL,
  `claimer_email` varchar(120) DEFAULT NULL,
  `archived_at` datetime DEFAULT NULL,
  `archived_by` int(11) DEFAULT NULL,
  `finder_id` int(11) DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `items`
--

INSERT INTO `items` (`id`, `title`, `terminal_id`, `status`, `photo_path`, `created_by`, `found_by`, `created_at`, `updated_at`, `claimer_name`, `claimer_phone`, `claimer_national_id`, `claimed_at`, `request_id`, `claimer_email`, `archived_at`, `archived_by`, `finder_id`) VALUES
(1, 'black wallet', 2, 'found', '/uploads/items/20251214_225621_3017fa74abf7.jpg', 1, 1, '2025-12-14 21:56:21', '2025-12-14 21:56:42', NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL),
(2, 'Hand bag', 6, 'lost', '/uploads/items/20251216_204405_3f8e37cc7ba9.jpg', 1, 1, '2025-12-16 19:44:05', NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL);

-- --------------------------------------------------------

--
-- Table structure for table `requests`
--

CREATE TABLE `requests` (
  `id` int(11) NOT NULL,
  `photo_path` varchar(255) DEFAULT NULL,
  `description` text NOT NULL,
  `terminal_id` int(11) NOT NULL,
  `lost_location` varchar(160) NOT NULL,
  `lost_datetime` datetime NOT NULL,
  `requester_name` varchar(120) NOT NULL,
  `requester_phone` varchar(40) DEFAULT NULL,
  `requester_email` varchar(120) DEFAULT NULL,
  `requester_national_id` varchar(30) DEFAULT NULL,
  `status` enum('open','closed','matched') NOT NULL DEFAULT 'open',
  `matched_item_id` int(11) DEFAULT NULL,
  `created_by` int(11) NOT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NULL DEFAULT NULL ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `requests`
--

INSERT INTO `requests` (`id`, `photo_path`, `description`, `terminal_id`, `lost_location`, `lost_datetime`, `requester_name`, `requester_phone`, `requester_email`, `requester_national_id`, `status`, `matched_item_id`, `created_by`, `created_at`, `updated_at`) VALUES
(1, '/uploads/items/20251216_204326_9b6cf539cac9.jpg', 'Anker power bank', 4, 'customs seats', '2025-12-14 22:43:00', 'Mohammed', '0500000000', 'Moha@gmail.com', '1111111111', 'open', NULL, 1, '2025-12-16 19:43:26', NULL);

-- --------------------------------------------------------

--
-- Table structure for table `status_history`
--

CREATE TABLE `status_history` (
  `id` int(11) NOT NULL,
  `item_id` int(11) NOT NULL,
  `from_status` enum('lost','found') NOT NULL,
  `to_status` enum('lost','found') NOT NULL,
  `note` varchar(255) DEFAULT NULL,
  `changed_by` int(11) NOT NULL,
  `changed_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `status_history`
--

INSERT INTO `status_history` (`id`, `item_id`, `from_status`, `to_status`, `note`, `changed_by`, `changed_at`) VALUES
(1, 1, 'lost', 'lost', 'Item registered', 1, '2025-12-14 21:56:21'),
(2, 1, 'lost', 'found', 'Claim started', 1, '2025-12-14 21:56:42'),
(3, 2, 'lost', 'lost', 'Item registered', 1, '2025-12-16 19:44:05');

-- --------------------------------------------------------

--
-- Table structure for table `terminals`
--

CREATE TABLE `terminals` (
  `id` int(11) NOT NULL,
  `name` varchar(60) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `terminals`
--

INSERT INTO `terminals` (`id`, `name`) VALUES
(7, 'domestic arrival: baggage claim 2'),
(6, 'domestic departure'),
(2, 'Hajj terminals: L0 arrival'),
(1, 'Hajj terminals: L1 departure'),
(5, 'international arrival: baggage claim 1'),
(4, 'international arrival: customs'),
(3, 'international departure');

-- --------------------------------------------------------

--
-- Table structure for table `users`
--

CREATE TABLE `users` (
  `id` int(11) NOT NULL,
  `full_name` varchar(120) NOT NULL,
  `username` varchar(60) NOT NULL,
  `national_id` varchar(30) DEFAULT NULL,
  `age` int(11) DEFAULT NULL,
  `sex` enum('Male','Female') DEFAULT NULL,
  `password_hash` varchar(255) NOT NULL,
  `role` enum('staff','admin') NOT NULL DEFAULT 'staff',
  `phone` varchar(30) DEFAULT NULL,
  `email` varchar(120) DEFAULT NULL,
  `photo_path` varchar(255) DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NULL DEFAULT NULL ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `users`
--

INSERT INTO `users` (`id`, `full_name`, `username`, `national_id`, `age`, `sex`, `password_hash`, `role`, `phone`, `email`, `photo_path`, `created_at`, `updated_at`) VALUES
(1, 'Maan Sendi', 'admin', '4220163', 23, 'Male', '$2y$10$DujwXMXjE4zoXPZuFgw3ZeoryoZ0sVQfmRQjH.h6It/OWDblDydXe', 'admin', '0500000000', 'admin@gmail.com', '/uploads/users/20251214_224341_2f14cd414437.jpg', '2025-12-13 15:43:36', '2025-12-14 21:43:41'),
(3, 'Yousef Filmban', 'ysf', '4220202', 24, 'Male', '$2y$10$Hh20NGFj74Mk8TSs7/..IesSRtzA0yL8oVj/46NeRC53GwAQeX/oy', 'staff', '0500000000', 'ysf@gmail.com', NULL, '2025-12-14 21:28:31', NULL),
(4, 'Raghad Mohammed', 'rgh', '4220000', 20, 'Female', '$2y$10$9zL/jM.luduCnEPlqbIkl.3hAFZIrFcXcrtwYgCTHOmGY8b1jYxoq', 'staff', '0500000000', 'rgh@gmail.com', NULL, '2025-12-14 21:29:49', NULL);

--
-- Indexes for dumped tables
--

--
-- Indexes for table `finders`
--
ALTER TABLE `finders`
  ADD PRIMARY KEY (`id`);

--
-- Indexes for table `items`
--
ALTER TABLE `items`
  ADD PRIMARY KEY (`id`),
  ADD KEY `terminal_id` (`terminal_id`),
  ADD KEY `created_by` (`created_by`),
  ADD KEY `found_by` (`found_by`),
  ADD KEY `fk_items_request` (`request_id`),
  ADD KEY `fk_items_finder` (`finder_id`);

--
-- Indexes for table `requests`
--
ALTER TABLE `requests`
  ADD PRIMARY KEY (`id`),
  ADD KEY `terminal_id` (`terminal_id`),
  ADD KEY `created_by` (`created_by`),
  ADD KEY `matched_item_id` (`matched_item_id`);

--
-- Indexes for table `status_history`
--
ALTER TABLE `status_history`
  ADD PRIMARY KEY (`id`),
  ADD KEY `item_id` (`item_id`),
  ADD KEY `changed_by` (`changed_by`);

--
-- Indexes for table `terminals`
--
ALTER TABLE `terminals`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `name` (`name`);

--
-- Indexes for table `users`
--
ALTER TABLE `users`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `username` (`username`);

--
-- AUTO_INCREMENT for dumped tables
--

--
-- AUTO_INCREMENT for table `finders`
--
ALTER TABLE `finders`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=9;

--
-- AUTO_INCREMENT for table `items`
--
ALTER TABLE `items`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=3;

--
-- AUTO_INCREMENT for table `requests`
--
ALTER TABLE `requests`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=2;

--
-- AUTO_INCREMENT for table `status_history`
--
ALTER TABLE `status_history`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=4;

--
-- AUTO_INCREMENT for table `terminals`
--
ALTER TABLE `terminals`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=8;

--
-- AUTO_INCREMENT for table `users`
--
ALTER TABLE `users`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=5;

--
-- Constraints for dumped tables
--

--
-- Constraints for table `items`
--
ALTER TABLE `items`
  ADD CONSTRAINT `fk_items_finder` FOREIGN KEY (`finder_id`) REFERENCES `finders` (`id`),
  ADD CONSTRAINT `fk_items_request` FOREIGN KEY (`request_id`) REFERENCES `requests` (`id`) ON DELETE SET NULL,
  ADD CONSTRAINT `items_ibfk_1` FOREIGN KEY (`terminal_id`) REFERENCES `terminals` (`id`),
  ADD CONSTRAINT `items_ibfk_2` FOREIGN KEY (`created_by`) REFERENCES `users` (`id`),
  ADD CONSTRAINT `items_ibfk_3` FOREIGN KEY (`found_by`) REFERENCES `users` (`id`);

--
-- Constraints for table `requests`
--
ALTER TABLE `requests`
  ADD CONSTRAINT `requests_ibfk_1` FOREIGN KEY (`terminal_id`) REFERENCES `terminals` (`id`),
  ADD CONSTRAINT `requests_ibfk_2` FOREIGN KEY (`created_by`) REFERENCES `users` (`id`);

--
-- Constraints for table `status_history`
--
ALTER TABLE `status_history`
  ADD CONSTRAINT `status_history_ibfk_1` FOREIGN KEY (`item_id`) REFERENCES `items` (`id`),
  ADD CONSTRAINT `status_history_ibfk_2` FOREIGN KEY (`changed_by`) REFERENCES `users` (`id`);
COMMIT;

/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;
