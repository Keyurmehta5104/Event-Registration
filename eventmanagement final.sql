-- phpMyAdmin SQL Dump
-- version 5.2.1
-- https://www.phpmyadmin.net/
--
-- Host: 127.0.0.1
-- Generation Time: Sep 04, 2025 at 03:18 PM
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
-- Database: `eventmanagement`
--

-- --------------------------------------------------------

--
-- Table structure for table `bookings`
--

CREATE TABLE `bookings` (
  `id` int(11) NOT NULL,
  `event_id` int(11) NOT NULL,
  `user_id` int(11) NOT NULL,
  `ticket_number` varchar(255) NOT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `bookings`
--

INSERT INTO `bookings` (`id`, `event_id`, `user_id`, `ticket_number`, `created_at`, `updated_at`) VALUES
(1, 1, 2, 'TICKET-67358BBC563D6', '2024-11-14 05:33:48', '2024-11-14 05:33:48'),
(2, 4, 4, 'TICKET-686EB21AA30C7', '2025-07-09 18:16:58', '2025-07-09 18:16:58'),
(3, 6, 4, 'TICKET-686F469BD2281', '2025-07-10 04:50:35', '2025-07-10 04:50:35');

-- --------------------------------------------------------

--
-- Table structure for table `events`
--

CREATE TABLE `events` (
  `id` int(11) NOT NULL,
  `event_name` varchar(255) NOT NULL,
  `event_description` text NOT NULL,
  `event_date` datetime NOT NULL,
  `event_venue` varchar(255) NOT NULL,
  `event_price` decimal(10,2) NOT NULL DEFAULT 0.00,
  `event_image` varchar(255) DEFAULT NULL,
  `guest_count` int(11) NOT NULL,
  `event_type` varchar(100) NOT NULL,
  `venue_id` int(11) NOT NULL,
  `book_status` enum('Available','Booked') DEFAULT 'Available',
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  `max_tickets` int(11) DEFAULT 100,
  `user_id` int(11) NOT NULL,
  `event_type_id` int(11) DEFAULT NULL,
  `event_location` varchar(255) NOT NULL,
  `created_by` int(11) NOT NULL DEFAULT 1
) ENGINE=InnoDB DEFAULT CHARSET=latin1 COLLATE=latin1_swedish_ci;

--
-- Dumping data for table `events`
--

INSERT INTO `events` (`id`, `event_name`, `event_description`, `event_date`, `event_venue`, `event_price`, `event_image`, `guest_count`, `event_type`, `venue_id`, `book_status`, `created_at`, `updated_at`, `max_tickets`, `user_id`, `event_type_id`, `event_location`, `created_by`) VALUES
(1, 'Haldi Ceremony ', 'The Haldi ceremony, also known as Pithi or Mayian, is a pre-wedding ritual in Indian culture where a paste of turmeric (haldi), sandalwood, rosewater, and other auspicious ingredients is applied to the bride and groom by family and friendss', '2025-07-26 00:00:00', 'Gujarat', 20000.00, '1event7.jpg', 0, '', 0, 'Available', '2025-11-11 05:31:53', '2025-07-11 11:36:19', 100, 0, NULL, '', 1),
(2, 'Wedding Gala', 'A grand wedding celebration with full decor and catering.', '2024-12-20 00:00:00', 'Mumbai', 150000.00, '1event1.jpg', 0, '', 0, 'Available', '2024-11-20 04:30:00', '2025-07-11 11:23:12', 100, 0, NULL, '', 1),
(3, 'Corporate Meet', 'Annual corporate conference with keynote speakers.', '2025-04-25 00:00:00', 'Delhi', 50000.00, '1event6.jpg', 0, '', 0, 'Booked', '2024-09-10 03:45:00', '2025-07-11 11:23:43', 100, 0, NULL, '', 1),
(4, 'Birthday Bash', 'Colorful birthday celebration with fun games and magic show.', '2025-08-26 00:00:00', 'Bangalore', 25000.00, 'birthdaybash.jpg', 0, '', 0, 'Available', '2025-06-01 05:30:00', '2025-07-11 11:33:28', 100, 0, NULL, '', 1),
(5, 'DJ Night Fever', 'High-energy DJ night with laser lights and dance floor.', '2025-09-22 00:00:00', 'Goa', 40000.00, '1event2.jpg', 0, '', 0, 'Booked', '2024-09-01 02:30:00', '2025-07-11 11:25:28', 100, 0, NULL, '', 1),
(6, 'Engagement Ceremony', 'Traditional engagement function with floral decor.', '2025-11-02 00:00:00', 'Pune', 60000.00, '1event6.jpg', 0, '', 0, 'Booked', '2024-10-15 09:00:00', '2025-07-11 11:36:02', 100, 0, NULL, '', 1);

-- --------------------------------------------------------

--
-- Table structure for table `event_types`
--

CREATE TABLE `event_types` (
  `id` int(11) NOT NULL,
  `name` varchar(100) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Table structure for table `payments`
--

CREATE TABLE `payments` (
  `id` int(11) NOT NULL,
  `event_id` int(11) DEFAULT NULL,
  `event_name` varchar(255) DEFAULT NULL,
  `event_description` text DEFAULT NULL,
  `event_date` datetime DEFAULT NULL,
  `event_venue` varchar(255) DEFAULT NULL,
  `payment_method` varchar(50) DEFAULT NULL,
  `amount` decimal(10,2) DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Table structure for table `user`
--

CREATE TABLE `user` (
  `id` int(11) NOT NULL,
  `google_id` varchar(255) DEFAULT NULL,
  `google_email` varchar(100) DEFAULT NULL,
  `google_name` varchar(100) DEFAULT NULL,
  `google_picture` varchar(500) DEFAULT NULL,
  `auth_provider` enum('local','google') DEFAULT 'local',
  `role` enum('Admin','User','Guest') NOT NULL,
  `name` varchar(50) NOT NULL,
  `email` varchar(100) NOT NULL,
  `username` varchar(50) NOT NULL,
  `phone` varchar(15) NOT NULL,
  `password` varchar(255) NOT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=latin1 COLLATE=latin1_swedish_ci;

--
-- Dumping data for table `user`
--

INSERT INTO `user` (`id`, `google_id`, `google_email`, `google_name`, `google_picture`, `auth_provider`, `role`, `name`, `email`, `username`, `phone`, `password`, `created_at`, `updated_at`) VALUES
(3, NULL, NULL, NULL, NULL, 'local', 'Admin', 'Keyur', 'Keyurmehta5104@gmail.com', 'Keyur Mehta', '8866861775', '$2y$10$M3HpKZonMdoFIcn4J.kx7enX45v52A5NP4x0VvMLIAi7.5Upzon4q', '2025-07-09 15:07:38', '2025-07-09 15:07:38'),
(4, NULL, NULL, NULL, NULL, 'local', 'User', 'Heer Vora', 'heer@gmail.com', 'user123', '8541033669', '$2y$10$n82r5mKXB7pwL1hsPxVBwu09qHNUID9D8m74wvRyeNLQwud/79pSO', '2025-07-09 15:14:57', '2025-08-22 15:37:02'),
(5, NULL, NULL, NULL, NULL, 'local', 'Guest', 'Keval', 'keval@gmail.com', 'Keval Mehta', '8475696514', '$2y$10$ilIz4W3aHGpUph4owFLFueu6bVsjVCRtRoLRJRf6MKlnc8kzUSaFe', '2025-07-09 15:16:00', '2025-07-09 15:16:00'),
(6, NULL, NULL, NULL, NULL, 'local', 'User', 'user1', 'user@gmail.com', 'user1', '7852369651', '$2y$10$NBCmGP0GSg9RMq8EH0Ugxefq1CtFjz6bfADNxXDDOgFe87wskzafW', '2025-07-11 09:08:40', '2025-07-11 09:08:40'),
(7, NULL, NULL, NULL, NULL, 'local', 'User', 'user123', 'user12@gmail.com', 'user123', '6589365254', '$2y$10$3j6c0RXLOYwMLP2dAYGT9ePn//kRMqVZiKkuoH8JBEhAkweJ6G4qO', '2025-07-11 12:30:33', '2025-07-11 12:30:33'),
(8, NULL, NULL, NULL, NULL, 'local', 'User', 'Harsh Nagar', 'harshnagar@gmail.com', 'harsh5', '9106572154', '$2y$10$oka6RxP.pPPvZJbDWwmJ3.nkdO.eC58vmcV6gKjrlf8woYGo.8FQ2', '2025-07-12 02:35:07', '2025-07-12 02:35:07'),
(9, NULL, NULL, NULL, NULL, 'local', 'Admin', 'abc', 'abc@gmail.com', 'abc1', '8457851224', '$2y$10$5klAa6S/F7A/RLFPhClM6.OXK5h1S4/PJO6Uh8ZE6MebVu51jyfEu', '2025-08-06 18:58:53', '2025-08-06 18:58:53'),
(10, NULL, NULL, NULL, NULL, 'local', 'User', 'yashwee', 'yashweejoshi06@gmail.com', 'yashwee', '7852369651', '$2y$10$hf.nE9/3qy/OGxLqjcNM/ersYb3EPnFRGbnl26Bry7xWyQ2JUfDTa', '2025-08-22 04:45:52', '2025-08-22 04:45:52');

--
-- Indexes for dumped tables
--

--
-- Indexes for table `bookings`
--
ALTER TABLE `bookings`
  ADD PRIMARY KEY (`id`);

--
-- Indexes for table `events`
--
ALTER TABLE `events`
  ADD PRIMARY KEY (`id`),
  ADD KEY `fk_event_type` (`event_type_id`);

--
-- Indexes for table `event_types`
--
ALTER TABLE `event_types`
  ADD PRIMARY KEY (`id`);

--
-- Indexes for table `payments`
--
ALTER TABLE `payments`
  ADD PRIMARY KEY (`id`);

--
-- Indexes for table `user`
--
ALTER TABLE `user`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `email_unique` (`email`),
  ADD UNIQUE KEY `google_id_unique` (`google_id`),
  ADD KEY `idx_google_id` (`google_id`),
  ADD KEY `idx_email` (`email`);

--
-- AUTO_INCREMENT for dumped tables
--

--
-- AUTO_INCREMENT for table `bookings`
--
ALTER TABLE `bookings`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=4;

--
-- AUTO_INCREMENT for table `events`
--
ALTER TABLE `events`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=16;

--
-- AUTO_INCREMENT for table `event_types`
--
ALTER TABLE `event_types`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `payments`
--
ALTER TABLE `payments`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `user`
--
ALTER TABLE `user`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=11;

--
-- Constraints for dumped tables
--

--
-- Constraints for table `events`
--
ALTER TABLE `events`
  ADD CONSTRAINT `fk_event_type` FOREIGN KEY (`event_type_id`) REFERENCES `event_types` (`id`);
COMMIT;

/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;
