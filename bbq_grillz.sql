-- phpMyAdmin SQL Dump
-- version 5.2.1
-- https://www.phpmyadmin.net/
--
-- Host: 127.0.0.1:3306
-- Generation Time: Aug 06, 2026 at 11:58 AM
-- Server version: 9.1.0
-- PHP Version: 8.3.14

SET SQL_MODE = "NO_AUTO_VALUE_ON_ZERO";
START TRANSACTION;
SET time_zone = "+00:00";


/*!40101 SET @OLD_CHARACTER_SET_CLIENT=@@CHARACTER_SET_CLIENT */;
/*!40101 SET @OLD_CHARACTER_SET_RESULTS=@@CHARACTER_SET_RESULTS */;
/*!40101 SET @OLD_COLLATION_CONNECTION=@@COLLATION_CONNECTION */;
/*!40101 SET NAMES utf8mb4 */;

--
-- Database: `bbq_grillz`
--

-- --------------------------------------------------------

--
-- Table structure for table `bbq_pits`
--

DROP TABLE IF EXISTS `bbq_pits`;
CREATE TABLE IF NOT EXISTS `bbq_pits` (
  `id` int NOT NULL AUTO_INCREMENT,
  `name` varchar(100) COLLATE utf8mb4_unicode_ci NOT NULL,
  `location` varchar(100) COLLATE utf8mb4_unicode_ci NOT NULL,
  `image` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `area` varchar(20) COLLATE utf8mb4_unicode_ci NOT NULL,
  `price` decimal(10,2) NOT NULL,
  `description` text COLLATE utf8mb4_unicode_ci,
  `created_at` timestamp NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB AUTO_INCREMENT=16 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `bbq_pits`
--

INSERT INTO `bbq_pits` (`id`, `name`, `location`, `image`, `area`, `price`, `description`, `created_at`) VALUES
(1, 'Labrador Nature Reserve', 'Labrador Nature Reserve Pit B', 'lnr-kct-3.jpg', 'South', 22.00, 'A peaceful pit nestled alongside natural cliffs and maritime history.', '2026-07-09 09:19:08'),
(2, 'Bedok East Villa', 'Bedok East Villa Lawn', '20230324_151925-01-01_600x600.jpg', 'East', 35.00, 'Premium private chalet BBQ pit experience with wooden flooring and luxury grills.', '2026-07-09 09:19:08'),
(3, 'Khatib Deluxe Mancave', 'Khatib Recreation Club', 'MLS39826-scaled-1.jpg', 'North', 45.00, 'Top-tier luxury grill station with marble counters and steel equipment.', '2026-07-09 09:19:08'),
(4, 'West Coast Park', 'West Coast Park Pit 7', 'west-coast-park-hero-path.jpg', 'West', 18.00, 'Excellent pit next to massive playgrounds and family activity fields.', '2026-07-09 09:19:08'),
(5, 'Pasir ris park', 'Pasir Ris Park Pit 2', 'pasir-ris-park-hero-therapeutic-garden.jpg', 'East', 17.00, 'Cozy pit near the mangrove boardwalk forest and pony ride stables.', '2026-07-09 09:19:08'),
(6, 'Changi beach park', 'Changi beach park Pit 11', 'Changi_Beach_Park_5,_Jul_06.jpg', 'East', 16.00, 'Traditional sea-facing pit overlooking the rustic Changi coastline.', '2026-07-09 09:19:08'),
(7, 'East Coast Park', 'East Coast Park Pit 15', 'EastCoast.jpg', 'East', 20.00, 'A beautiful seaside BBQ pit surrounded by refreshing breezes and coconut trees.', '2026-07-09 09:19:08'),
(8, 'Jurong Lake Garden', 'Jurong Lake Garden Pit 3', 'image1.png', 'West', 25.00, 'A serene nature-surrounded BBQ pit by the lake, perfect for family get-togethers.', '2026-07-09 09:19:08'),
(9, 'Sembawang Park', 'Sembawang Park Pit A', 'sembawang-park-hero-lawn.jpg', 'North', 15.00, 'A cozy pit in a historical park close to the beach, offering peace and quiet.', '2026-07-09 09:19:08'),
(11, 'CSC @ Changi', 'CSC @ Changi', 'CSC Changi.jpg', 'East', 65.00, 'CSC @ Changi', '2026-07-14 04:21:50'),
(14, 'SAFRA Tampines', 'SAFRA Tampines', 'SAFRA_Tampines.jpg', 'North', 25.00, 'SAFRA Tampines', '2026-07-14 04:27:47'),
(15, 'Home Team NS Bedok Reservoir East Villa', 'Home Team NS Bedok Reservoir East Villa', 'images.jpg', 'East', 65.00, 'Home Team NS Bedok Reservoir East Villa', '2026-07-14 04:29:26');

-- --------------------------------------------------------

--
-- Table structure for table `reservations`
--

DROP TABLE IF EXISTS `reservations`;
CREATE TABLE IF NOT EXISTS `reservations` (
  `id` int NOT NULL AUTO_INCREMENT,
  `user_id` int NOT NULL,
  `pit_id` int NOT NULL,
  `date` date NOT NULL,
  `time` varchar(50) COLLATE utf8mb4_unicode_ci NOT NULL,
  `name` varchar(100) COLLATE utf8mb4_unicode_ci NOT NULL,
  `phone` varchar(20) COLLATE utf8mb4_unicode_ci NOT NULL,
  `addons` text COLLATE utf8mb4_unicode_ci,
  `total_price` decimal(10,2) NOT NULL,
  `created_at` timestamp NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `user_id` (`user_id`),
  KEY `pit_id` (`pit_id`)
) ENGINE=InnoDB AUTO_INCREMENT=9 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `reservations`
--

INSERT INTO `reservations` (`id`, `user_id`, `pit_id`, `date`, `time`, `name`, `phone`, `addons`, `total_price`, `created_at`) VALUES
(6, 4, 1, '2026-12-18', '9:00 AM - 1:00 PM', 'Rakshan', '12345678', 'Charcoal & Fire Starter (+$5.00) | Notes: Extra charcoal', 27.00, '2026-07-14 04:06:35'),
(7, 6, 11, '2027-01-01', '3:00 PM - 7:00 PM', 'SantaClaus', '10293847', 'Charcoal & Fire Starter (+$5.00), BBQ Skewers & Wire Mesh (+$7.00), Post-Event Cleaning (+$15.00) | Notes: More meat please', 92.00, '2026-07-16 06:25:27'),
(8, 3, 14, '2026-12-12', '4:00 PM - 8:00 PM', 'Ethan', '87654321', 'Charcoal & Fire Starter (+$5.00), BBQ Skewers & Wire Mesh (+$7.00), Post-Event Cleaning (+$15.00) | Notes: Can you add on Wagyu Beef', 52.00, '2026-07-27 06:05:01');

-- --------------------------------------------------------

--
-- Table structure for table `users`
--

DROP TABLE IF EXISTS `users`;
CREATE TABLE IF NOT EXISTS `users` (
  `id` int NOT NULL AUTO_INCREMENT,
  `username` varchar(50) COLLATE utf8mb4_unicode_ci NOT NULL,
  `email` varchar(100) COLLATE utf8mb4_unicode_ci NOT NULL,
  `password` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `contact` varchar(20) COLLATE utf8mb4_unicode_ci NOT NULL,
  `dob` date NOT NULL,
  `address` text COLLATE utf8mb4_unicode_ci,
  `postal` varchar(20) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `role` varchar(20) COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'user',
  `created_at` timestamp NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `username` (`username`),
  UNIQUE KEY `email` (`email`)
) ENGINE=InnoDB AUTO_INCREMENT=7 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `users`
--

INSERT INTO `users` (`id`, `username`, `email`, `password`, `contact`, `dob`, `address`, `postal`, `role`, `created_at`) VALUES
(1, 'admin', 'leecayden887@gmail.com', 'Admin', '93430982', '1990-01-01', 'Admin Headquarters', '123456', 'admin', '2026-07-10 02:59:34'),
(2, 'user1', 'user@gmail.com', 'User123!', '87654321', '2000-01-01', 'Block 123 Ang Mo Kio Ave 4', '560123', 'user', '2026-07-10 02:59:34'),
(3, 'Ethan', 'EthanTan@gmail.com', 'Ethan@Tan1', '87654321', '2000-12-12', 'BABALAND', '654321', 'user', '2026-07-10 03:02:33'),
(4, 'Rakshan', 'Rakshan@gmail.com', 'Rakshan@1', '12345678', '2000-04-12', 'KAKALAND', '999333', 'user', '2026-07-10 03:03:21'),
(5, 'AT04ST', 'AT04ST@gmail.com', 'AT04ST@1', '11112222', '2004-08-16', 'HOHOLAND', '888444', 'user', '2026-07-14 04:04:06'),
(6, 'SantaClaus', 'SantaClaus@gmail.com', 'SantaClaus@1', '10293847', '0001-01-01', 'HEHELAND', '345890', 'user', '2026-07-16 06:23:24');

--
-- Constraints for dumped tables
--

--
-- Constraints for table `reservations`
--
ALTER TABLE `reservations`
  ADD CONSTRAINT `reservations_ibfk_1` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `reservations_ibfk_2` FOREIGN KEY (`pit_id`) REFERENCES `bbq_pits` (`id`) ON DELETE CASCADE;
COMMIT;

/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;
