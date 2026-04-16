-- phpMyAdmin SQL Dump
-- version 5.2.1
-- https://www.phpmyadmin.net/
--
-- Host: 127.0.0.1
-- Generation Time: Apr 16, 2026 at 08:08 PM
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
-- Database: `realestate`
--

-- --------------------------------------------------------

--
-- Table structure for table `favorites`
--

CREATE TABLE `favorites` (
  `id` int(11) NOT NULL,
  `user_id` int(11) NOT NULL,
  `property_id` int(11) NOT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `favorites`
--

INSERT INTO `favorites` (`id`, `user_id`, `property_id`, `created_at`) VALUES
(14, 22, 9, '2026-04-13 03:51:56'),
(15, 22, 14, '2026-04-13 04:01:15'),
(16, 22, 19, '2026-04-13 04:46:19'),
(18, 22, 15, '2026-04-13 04:46:20');

-- --------------------------------------------------------

--
-- Table structure for table `properties`
--

CREATE TABLE `properties` (
  `id` int(11) NOT NULL,
  `title` varchar(255) DEFAULT NULL,
  `description` text DEFAULT NULL,
  `location` varchar(100) DEFAULT NULL,
  `latitude` decimal(10,8) DEFAULT NULL,
  `longitude` decimal(11,8) DEFAULT NULL,
  `price` float DEFAULT NULL,
  `booking_type` varchar(50) NOT NULL,
  `type` enum('house','apartment','land','commercial') DEFAULT NULL,
  `bedrooms` int(11) DEFAULT NULL,
  `bathrooms` int(11) DEFAULT NULL,
  `area` int(11) DEFAULT NULL,
  `photo_paths` text DEFAULT NULL,
  `document_paths` text DEFAULT NULL,
  `seller_id` int(11) DEFAULT NULL,
  `status` enum('pending','approved','rejected') DEFAULT 'pending',
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `approved` tinyint(1) DEFAULT 0,
  `availability_status` enum('available','sold','taken') NOT NULL DEFAULT 'available'
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `properties`
--

INSERT INTO `properties` (`id`, `title`, `description`, `location`, `latitude`, `longitude`, `price`, `booking_type`, `type`, `bedrooms`, `bathrooms`, `area`, `photo_paths`, `document_paths`, `seller_id`, `status`, `created_at`, `approved`, `availability_status`) VALUES
(7, '1bhk', 'This a 1bhk full furnished flat', 'Chabahil', 27.71660000, 85.34850000, 200000, 'sale', 'house', 1, 1, 100, 'uploads/photos/1753381795_jpg6.jpg,uploads/photos/1753381795_jpg7.jpg,uploads/photos/1753381795_jpg8.jpg', 'uploads/docs/1753381795_proposal project.docx', 18, 'approved', '2025-07-24 18:29:55', 1, 'sold'),
(9, '2BHK Apartment', 'This is a full furnished apartment having 2 bedrooms.', 'Baneshwor', 27.69510000, 85.33517000, 20000, 'rent', 'apartment', 2, 2, 300, 'uploads/photos/1753674355_jpg3.jpg,uploads/photos/1753674355_jpg4.jpg,uploads/photos/1753674355_jpg5.jpg,uploads/photos/1753674355_jpg7.jpg,uploads/photos/1753674355_jpg8.jpg', 'uploads/docs/1753674355_proposal project.docx', 18, 'approved', '2025-07-28 03:45:55', 1, 'sold'),
(12, '2BHK', 'this is a fully furnished apartment', 'baneshwor', 27.71660000, 85.34850000, 20000, 'Sale', 'apartment', 2, 1, 200, 'uploads/photos/1754796861_images.jpeg,uploads/photos/1754796861_jpg4.jpg', 'uploads/docs/1754796861_proposal project.docx', 18, 'rejected', '2025-08-10 03:34:21', 0, 'available'),
(13, '2BHK', '2bhk in sukedhara', 'Sukedhara', 27.72940000, 85.34670000, 30000, 'Rent', 'apartment', 2, 1, 400, 'uploads/photos/1776052576_OIP (2).webp', '', 18, 'approved', '2026-04-13 03:56:16', 1, 'available'),
(14, '2 Anna Land', 'Land in Chabahil', 'Chabahil', 27.71660000, 85.34850000, 2500000, 'Sale', 'land', 0, 0, 0, 'uploads/photos/1776052810_OIP (1).webp', '', 18, 'approved', '2026-04-13 04:00:10', 1, 'available'),
(15, '4bhk', 'This a 4bhk full furnished apartment near sukedhara', 'sukedhara', 27.71660000, 85.34850000, 25000, 'Sale', 'apartment', 4, 2, 800, 'uploads/photos/1776053671_OIP (1).jpg', '', 18, 'approved', '2026-04-13 04:14:31', 1, 'available'),
(16, '1BHK', 'This is a full furnished 1BHK with parking available', 'Baneshwor', 27.71030000, 85.32220000, 25000, 'Rent', 'apartment', 1, 1, 200, 'uploads/photos/1776054130_OIP.webp', '', 18, 'approved', '2026-04-13 04:22:10', 1, 'available'),
(17, '1BHK', 'This is a full furnished 1BHK with parking available', 'Baneshwor', 27.71030000, 85.32220000, 25000, 'Rent', 'apartment', 1, 1, 200, 'uploads/photos/1776054135_OIP.webp', '', 18, 'rejected', '2026-04-13 04:22:15', 0, 'available'),
(18, '2 CR House', 'House in Bhaisepati', 'Bhaisepati', 27.71030000, 85.32220000, 2500000, 'Sale', 'house', 1, 1, 200, 'uploads/photos/1776054347_OIP.jpg', '', 18, 'approved', '2026-04-13 04:25:47', 1, 'available'),
(19, '2 BKH', 'Students only', 'Baneshwor', 27.71030000, 85.32220000, 2500000, 'Rent', 'apartment', 1, 1, 200, 'uploads/photos/1776055500_OIP (1).jpg', '', 18, 'approved', '2026-04-13 04:45:00', 1, 'available'),
(20, '2 BHK Apartment', 'Semi furnished apartment near city center', 'Baneshwor, Kathmandu', 27.71030000, 85.32220000, 22000, 'rent', 'apartment', 2, 2, 950, 'images/dream-home-logo.png', '', 18, 'approved', '2026-04-16 16:45:45', 1, 'available'),
(21, '3 BHK House', 'Family house with parking', 'Kupandol, Lalitpur', 27.62000000, 85.33000000, 35000000, 'sale', 'house', 3, 2, 1800, 'images/dream-home-logo.png', '', 18, 'approved', '2026-04-16 16:45:45', 1, 'available'),
(22, 'Commercial Space', 'Ground floor commercial rental', 'New Road, Kathmandu', 27.70460000, 85.31190000, 120000, 'lease', 'commercial', 0, 1, 600, 'images/dream-home-logo.png', '', 18, 'approved', '2026-04-16 16:45:45', 1, 'available'),
(23, 'Land Plot', 'Residential plot in peaceful area', 'Suryabinayak, Bhaktapur', 27.69550000, 85.44610000, 18000000, 'sale', 'land', 0, 0, 2500, 'images/dream-home-logo.png', '', 18, 'approved', '2026-04-16 16:45:45', 1, 'available'),
(24, '2 BHK Apartment', 'Semi furnished apartment near city center', 'Baneshwor, Kathmandu', 27.71030000, 85.32220000, 22000, 'rent', 'apartment', 2, 2, 950, 'images/dream-home-logo.png', '', 18, 'approved', '2026-04-16 17:17:04', 1, 'available'),
(25, '3 BHK House', 'Family house with parking', 'Kupandol, Lalitpur', 27.62000000, 85.33000000, 35000000, 'sale', 'house', 3, 2, 1800, 'images/dream-home-logo.png', '', 18, 'approved', '2026-04-16 17:17:04', 1, 'available'),
(26, 'Commercial Space', 'Ground floor commercial rental', 'New Road, Kathmandu', 27.70460000, 85.31190000, 120000, 'lease', 'commercial', 0, 1, 600, 'images/dream-home-logo.png', '', 18, 'approved', '2026-04-16 17:17:04', 1, 'available'),
(27, 'Land Plot', 'Residential plot in peaceful area', 'Suryabinayak, Bhaktapur', 27.69550000, 85.44610000, 18000000, 'sale', 'land', 0, 0, 2500, 'images/dream-home-logo.png', '', 18, 'approved', '2026-04-16 17:17:04', 1, 'available'),
(28, '2BHK Cozy Apartment', 'Well-lit 2BHK apartment suitable for small family.', 'Baneshwor, Kathmandu', 27.71030000, 85.32220000, 28000, 'rent', 'apartment', 2, 2, 950, 'images/dream-home-logo.png', '', 23, 'pending', '2026-04-16 17:35:57', 0, 'available'),
(29, '3BHK Family House', 'Spacious 3BHK house with parking and balcony.', 'Bhaisepati, Lalitpur', 27.65880000, 85.32470000, 32000000, 'sale', 'house', 3, 3, 2100, 'images/dream-home-logo.png', '', 23, 'approved', '2026-04-16 17:35:57', 1, 'available'),
(30, 'Commercial Office Space', 'Road-facing office/commercial space in prime area.', 'New Road, Kathmandu', 27.70460000, 85.31190000, 150000, 'lease', 'commercial', 0, 1, 1200, 'images/dream-home-logo.png', '', 23, 'approved', '2026-04-16 17:35:57', 1, 'available'),
(31, '2 BHK Apartment', 'Imported from Kaggle style dataset.', 'Baneshwor, Kathmandu', 27.71030000, 85.32220000, 24000, 'rent', 'apartment', 2, 2, 980, 'images/dream-home-logo.png', '', 23, 'approved', '2026-04-16 17:38:40', 1, 'available'),
(32, '1 BHK Apartment', 'Imported from Kaggle style dataset.', 'Chabahil, Kathmandu', 27.71660000, 85.34850000, 18000, 'rent', 'apartment', 1, 1, 650, 'images/dream-home-logo.png', '', 23, 'approved', '2026-04-16 17:38:40', 1, 'available'),
(33, '3 BHK House', 'Imported from Kaggle style dataset.', 'Jawalakhel, Lalitpur', 27.66120000, 85.32940000, 42000, 'rent', 'house', 3, 3, 1650, 'images/dream-home-logo.png', '', 23, 'approved', '2026-04-16 17:38:40', 1, 'available'),
(34, '4 BHK House', 'Imported from Kaggle style dataset.', 'Bhaisepati, Lalitpur', 27.65880000, 85.32470000, 60000, 'rent', 'house', 4, 3, 2400, 'images/dream-home-logo.png', '', 23, 'approved', '2026-04-16 17:38:40', 1, 'available'),
(35, '2 BHK Apartment', 'Imported from Kaggle style dataset.', 'Sukedhara, Kathmandu', 27.72940000, 85.34670000, 26000, 'rent', 'apartment', 2, 2, 1050, 'images/dream-home-logo.png', '', 23, 'approved', '2026-04-16 17:38:40', 1, 'available'),
(36, '3 BHK Apartment', 'Imported from Kaggle style dataset.', 'Koteshwor, Kathmandu', 27.69560000, 85.34310000, 36000, 'rent', 'apartment', 3, 2, 1500, 'images/dream-home-logo.png', '', 23, 'approved', '2026-04-16 17:38:40', 1, 'available'),
(37, '0 BHK Commercial', 'Imported from Kaggle style dataset.', 'New Road, Kathmandu', 27.70460000, 85.31190000, 140000, 'lease', 'commercial', 0, 1, 1200, 'images/dream-home-logo.png', '', 23, 'approved', '2026-04-16 17:38:40', 1, 'available'),
(38, '0 BHK Commercial', 'Imported from Kaggle style dataset.', 'Putalisadak, Kathmandu', 27.71350000, 85.31140000, 175000, 'lease', 'commercial', 0, 2, 1600, 'images/dream-home-logo.png', '', 23, 'approved', '2026-04-16 17:38:40', 1, 'available'),
(39, '2 BHK Apartment', 'Imported from Kaggle style dataset.', 'Satdobato, Lalitpur', 27.64640000, 85.34280000, 30000, 'rent', 'apartment', 2, 2, 1150, 'images/dream-home-logo.png', '', 23, 'approved', '2026-04-16 17:38:40', 1, 'available'),
(40, '3 BHK House', 'Imported from Kaggle style dataset.', 'Budhanilkantha, Kathmandu', 27.80780000, 85.33970000, 48000, 'rent', 'house', 3, 3, 1850, 'images/dream-home-logo.png', '', 23, 'approved', '2026-04-16 17:38:40', 1, 'available'),
(41, '2 BHK Apartment', 'Imported from Kaggle style dataset.', 'Thimi, Bhaktapur', 27.67180000, 85.42840000, 22000, 'rent', 'apartment', 2, 2, 900, 'images/dream-home-logo.png', '', 23, 'approved', '2026-04-16 17:38:40', 1, 'available'),
(42, '1 BHK Apartment', 'Imported from Kaggle style dataset.', 'Kalanki, Kathmandu', 27.71840000, 85.28310000, 16000, 'rent', 'apartment', 1, 1, 600, 'images/dream-home-logo.png', '', 23, 'rejected', '2026-04-16 17:38:40', 0, 'available'),
(43, '5 BHK House', 'Imported from Kaggle style dataset.', 'Dhapakhel, Lalitpur', 27.62340000, 85.38720000, 90000, 'rent', 'house', 5, 4, 3200, 'images/dream-home-logo.png', '', 23, 'approved', '2026-04-16 17:38:40', 1, 'available'),
(44, '0 BHK Land', 'Imported from Kaggle style dataset.', 'Suryabinayak, Bhaktapur', 27.69550000, 85.44610000, 19000000, 'sale', 'land', 0, 0, 2500, 'images/dream-home-logo.png', '', 23, 'approved', '2026-04-16 17:38:40', 1, 'available'),
(45, '0 BHK Land', 'Imported from Kaggle style dataset.', 'Imadol, Lalitpur', 27.58940000, 85.36390000, 16500000, 'sale', 'land', 0, 0, 2200, 'images/dream-home-logo.png', '', 23, 'rejected', '2026-04-16 17:38:40', 0, 'available'),
(46, '2 BHK Apartment', 'Imported from Kaggle dataset.', 'Baneshwor, Kathmandu', 27.71030000, 85.32220000, 24000, 'rent', 'apartment', 2, 2, 980, 'images/dream-home-logo.png', '', 18, 'approved', '2026-04-16 17:39:38', 1, 'available'),
(47, '1 BHK Apartment', 'Imported from Kaggle dataset.', 'Chabahil, Kathmandu', 27.71660000, 85.34850000, 18000, 'rent', 'apartment', 1, 1, 650, 'images/dream-home-logo.png', '', 18, 'approved', '2026-04-16 17:39:38', 1, 'available'),
(48, '3 BHK House', 'Imported from Kaggle dataset.', 'Jawalakhel, Lalitpur', 27.66120000, 85.32940000, 42000, 'rent', 'house', 3, 3, 1650, 'images/dream-home-logo.png', '', 18, 'approved', '2026-04-16 17:39:38', 1, 'available'),
(49, '4 BHK House', 'Imported from Kaggle dataset.', 'Bhaisepati, Lalitpur', 27.65880000, 85.32470000, 60000, 'rent', 'house', 4, 3, 2400, 'images/dream-home-logo.png', '', 18, 'approved', '2026-04-16 17:39:38', 1, 'available'),
(50, '2 BHK Apartment', 'Imported from Kaggle dataset.', 'Sukedhara, Kathmandu', 27.72940000, 85.34670000, 26000, 'rent', 'apartment', 2, 2, 1050, 'images/dream-home-logo.png', '', 18, 'approved', '2026-04-16 17:39:38', 1, 'available'),
(51, '3 BHK Apartment', 'Imported from Kaggle dataset.', 'Koteshwor, Kathmandu', 27.69560000, 85.34310000, 36000, 'rent', 'apartment', 3, 2, 1500, 'images/dream-home-logo.png', '', 18, 'approved', '2026-04-16 17:39:38', 1, 'available'),
(52, '0 BHK Commercial', 'Imported from Kaggle dataset.', 'New Road, Kathmandu', 27.70460000, 85.31190000, 140000, 'lease', 'commercial', 0, 1, 1200, 'images/dream-home-logo.png', '', 18, 'approved', '2026-04-16 17:39:38', 1, 'available'),
(53, '0 BHK Commercial', 'Imported from Kaggle dataset.', 'Putalisadak, Kathmandu', 27.71350000, 85.31140000, 175000, 'lease', 'commercial', 0, 2, 1600, 'images/dream-home-logo.png', '', 18, 'approved', '2026-04-16 17:39:38', 1, 'available'),
(54, '2 BHK Apartment', 'Imported from Kaggle dataset.', 'Satdobato, Lalitpur', 27.64640000, 85.34280000, 30000, 'rent', 'apartment', 2, 2, 1150, 'images/dream-home-logo.png', '', 18, 'approved', '2026-04-16 17:39:38', 1, 'available'),
(55, '3 BHK House', 'Imported from Kaggle dataset.', 'Budhanilkantha, Kathmandu', 27.80780000, 85.33970000, 48000, 'rent', 'house', 3, 3, 1850, 'images/dream-home-logo.png', '', 18, 'approved', '2026-04-16 17:39:38', 1, 'available'),
(56, '2 BHK Apartment', 'Imported from Kaggle dataset.', 'Thimi, Bhaktapur', 27.67180000, 85.42840000, 22000, 'rent', 'apartment', 2, 2, 900, 'images/dream-home-logo.png', '', 18, 'approved', '2026-04-16 17:39:38', 1, 'available'),
(57, '1 BHK Apartment', 'Imported from Kaggle dataset.', 'Kalanki, Kathmandu', 27.71840000, 85.28310000, 16000, 'rent', 'apartment', 1, 1, 600, 'images/dream-home-logo.png', '', 18, 'approved', '2026-04-16 17:39:38', 1, 'available'),
(58, '5 BHK House', 'Imported from Kaggle dataset.', 'Dhapakhel, Lalitpur', 27.62340000, 85.38720000, 90000, 'rent', 'house', 5, 4, 3200, 'images/dream-home-logo.png', '', 18, 'approved', '2026-04-16 17:39:38', 1, 'available'),
(59, '0 BHK Land', 'Imported from Kaggle dataset.', 'Suryabinayak, Bhaktapur', 27.69550000, 85.44610000, 19000000, 'sale', 'land', 0, 0, 2500, 'images/dream-home-logo.png', '', 18, 'approved', '2026-04-16 17:39:38', 1, 'available'),
(60, '0 BHK Land', 'Imported from Kaggle dataset.', 'Imadol, Lalitpur', 27.58940000, 85.36390000, 16500000, 'sale', 'land', 0, 0, 2200, 'images/dream-home-logo.png', '', 18, 'approved', '2026-04-16 17:39:38', 1, 'available');

-- --------------------------------------------------------

--
-- Table structure for table `property_views`
--

CREATE TABLE `property_views` (
  `id` int(11) NOT NULL,
  `user_id` int(11) NOT NULL,
  `property_id` int(11) NOT NULL,
  `viewed_at` datetime DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `property_views`
--

INSERT INTO `property_views` (`id`, `user_id`, `property_id`, `viewed_at`) VALUES
(7, 19, 7, '2026-04-27 00:57:59'),
(8, 19, 9, '2026-04-28 09:33:57'),
(17, 22, 9, '2026-04-13 09:48:48'),
(18, 22, 14, '2026-04-13 10:13:01'),
(19, 22, 15, '2026-04-16 22:42:47'),
(20, 22, 13, '2026-04-16 23:07:20'),
(21, 24, 58, '2026-04-16 23:39:07'),
(22, 22, 20, '2026-04-16 23:47:55');

-- --------------------------------------------------------

--
-- Table structure for table `users`
--

CREATE TABLE `users` (
  `id` int(11) NOT NULL,
  `username` varchar(100) NOT NULL,
  `email` varchar(100) NOT NULL,
  `password` varchar(255) NOT NULL,
  `role` enum('buyer','seller','admin') NOT NULL,
  `otp_code` varchar(6) DEFAULT NULL,
  `is_verified` tinyint(1) DEFAULT 0,
  `status` enum('pending','approved') DEFAULT 'pending',
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `contact_number` varchar(20) DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `users`
--

INSERT INTO `users` (`id`, `username`, `email`, `password`, `role`, `otp_code`, `is_verified`, `status`, `created_at`, `contact_number`) VALUES
(12, 'Admin', 'amaniupreti@gmail.com', '$2y$10$HzBzpokxIv/JMtpVctgKSuGupVdlRfrY8D15U7HdRrYMaZ3xDnTAu', 'admin', '0', 1, 'approved', '2026-01-25 13:13:13', '9840501969'),
(18, 'SimranShakya', 'simranshakya85@gmail.com', '$2y$10$VjxxjuHUSFOv6fHTWOnhte.FoOVnTXaqzYuFB.y7piZ6JI2j8cdgC', 'seller', '558929', 1, 'approved', '2026-01-25 13:04:11', '9848542574'),
(19, 'Simran', 'simranshakya@gmail.com', 'simran@900', 'buyer', '828080', 1, 'approved', '2026-01-25 13:16:33', '970-0042594'),
(22, 'amani', 'amanisart7@gmail.com', '$2y$10$WSpypBGW.wcva6kTG/SYL.mDXgVO2Cc.yBeZ9yhy0YOncA3A/.ami', 'buyer', '783538', 1, 'approved', '2026-01-25 18:03:42', '9705917927'),
(23, 'salinbajacharya', 'salinbajacharya@gmail.com', '$2y$10$kfeDLaj8GTaaTpA47xQZGOZRJv/oIcOErEJnN1S/s1QIPhI.klitu', 'seller', '710712', 1, 'approved', '2026-04-16 17:29:07', '9834032043'),
(24, 'Shreeram', 'shreeram@gmail.com', '$2y$10$FJ0flBPL5IvLZhUTCks5.OlXluhz1BLCIYyhg0h6blR/.TzpGEC2e', 'buyer', '760766', 1, '', '2026-04-16 17:44:09', '9840501969');

-- --------------------------------------------------------

--
-- Table structure for table `visit_requests`
--

CREATE TABLE `visit_requests` (
  `id` int(11) NOT NULL,
  `property_id` int(11) NOT NULL,
  `user_id` int(11) NOT NULL,
  `preferred_date` date NOT NULL,
  `message` text DEFAULT NULL,
  `created_at` datetime DEFAULT current_timestamp(),
  `status` varchar(50) DEFAULT 'pending',
  `seller_response` text DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `visit_requests`
--

INSERT INTO `visit_requests` (`id`, `property_id`, `user_id`, `preferred_date`, `message`, `created_at`, `status`, `seller_response`) VALUES
(4, 14, 22, '2026-04-13', 'I am available at 1 PM', '2026-04-13 10:13:17', 'pending', NULL);

--
-- Indexes for dumped tables
--

--
-- Indexes for table `favorites`
--
ALTER TABLE `favorites`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `user_id` (`user_id`,`property_id`),
  ADD KEY `property_id` (`property_id`);

--
-- Indexes for table `properties`
--
ALTER TABLE `properties`
  ADD PRIMARY KEY (`id`),
  ADD KEY `properties_ibfk_1` (`seller_id`);

--
-- Indexes for table `property_views`
--
ALTER TABLE `property_views`
  ADD PRIMARY KEY (`id`),
  ADD KEY `property_views_ibfk_2` (`property_id`),
  ADD KEY `property_views_ibfk_1` (`user_id`);

--
-- Indexes for table `users`
--
ALTER TABLE `users`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `username` (`username`),
  ADD UNIQUE KEY `email` (`email`);

--
-- Indexes for table `visit_requests`
--
ALTER TABLE `visit_requests`
  ADD PRIMARY KEY (`id`),
  ADD KEY `property_id` (`property_id`),
  ADD KEY `user_id` (`user_id`);

--
-- AUTO_INCREMENT for dumped tables
--

--
-- AUTO_INCREMENT for table `favorites`
--
ALTER TABLE `favorites`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=19;

--
-- AUTO_INCREMENT for table `properties`
--
ALTER TABLE `properties`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=61;

--
-- AUTO_INCREMENT for table `property_views`
--
ALTER TABLE `property_views`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=23;

--
-- AUTO_INCREMENT for table `users`
--
ALTER TABLE `users`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=25;

--
-- AUTO_INCREMENT for table `visit_requests`
--
ALTER TABLE `visit_requests`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=5;

--
-- Constraints for dumped tables
--

--
-- Constraints for table `favorites`
--
ALTER TABLE `favorites`
  ADD CONSTRAINT `favorites_ibfk_1` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `favorites_ibfk_2` FOREIGN KEY (`property_id`) REFERENCES `properties` (`id`) ON DELETE CASCADE;

--
-- Constraints for table `properties`
--
ALTER TABLE `properties`
  ADD CONSTRAINT `properties_ibfk_1` FOREIGN KEY (`seller_id`) REFERENCES `users` (`id`) ON DELETE CASCADE;

--
-- Constraints for table `property_views`
--
ALTER TABLE `property_views`
  ADD CONSTRAINT `property_views_ibfk_1` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `property_views_ibfk_2` FOREIGN KEY (`property_id`) REFERENCES `properties` (`id`) ON DELETE CASCADE;

--
-- Constraints for table `visit_requests`
--
ALTER TABLE `visit_requests`
  ADD CONSTRAINT `visit_requests_ibfk_1` FOREIGN KEY (`property_id`) REFERENCES `properties` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `visit_requests_ibfk_2` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE;
COMMIT;

/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;
