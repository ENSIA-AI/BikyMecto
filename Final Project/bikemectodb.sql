-- phpMyAdmin SQL Dump
-- version 5.2.1
-- https://www.phpmyadmin.net/
--
-- Host: 127.0.0.1
-- Generation Time: Feb 06, 2026 at 04:49 PM
-- Server version: 10.4.32-MariaDB
-- PHP Version: 8.0.30

SET SQL_MODE = "NO_AUTO_VALUE_ON_ZERO";
START TRANSACTION;
SET time_zone = "+00:00";


/*!40101 SET @OLD_CHARACTER_SET_CLIENT=@@CHARACTER_SET_CLIENT */;
/*!40101 SET @OLD_CHARACTER_SET_RESULTS=@@CHARACTER_SET_RESULTS */;
/*!40101 SET @OLD_COLLATION_CONNECTION=@@COLLATION_CONNECTION */;
/*!40101 SET NAMES utf8mb4 */;

--
-- Database: `bikemectodb`
--

-- --------------------------------------------------------

--
-- Table structure for table `admins`
--

CREATE TABLE `admins` (
  `admin_id` int(11) NOT NULL,
  `fullname` varchar(100) DEFAULT NULL,
  `email` varchar(100) DEFAULT NULL,
  `password_hash` varchar(255) DEFAULT NULL,
  `role` varchar(50) DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Table structure for table `bikes`
--

CREATE TABLE `bikes` (
  `bike_id` int(11) NOT NULL,
  `rental_id` int(11) DEFAULT NULL,
  `bike_type` varchar(50) DEFAULT NULL,
  `status_bike` varchar(20) DEFAULT NULL,
  `photo` varchar(255) DEFAULT NULL,
  `price_per_hour` decimal(10,2) DEFAULT NULL,
  `current_user_id` int(11) DEFAULT NULL,
  `description` text DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `bikes`
--

INSERT INTO `bikes` (`bike_id`, `rental_id`, `bike_type`, `status_bike`, `photo`, `price_per_hour`, `current_user_id`, `description`) VALUES
(2, NULL, 'Speed Racer', 'rented', 'r4.jpg', 10.00, 51, 'Lightweight and aerodynamic for speed enthusiasts.'),
(3, NULL, 'E-Bike Pro', 'Available', 'r3.jpg', 12.00, 42, 'Electric-powered bike for effortless long-distance rides.'),
(4, NULL, 'City Cruiser', 'rented', 'r1.jpg', 5.00, 37, 'Perfect for urban commuting with comfortable seating.'),
(5, NULL, 'Comfort Plus', 'rented', 'r5.jpg', 6.00, 52, 'Leisurely rides with maximum comfort and style.'),
(6, NULL, 'Hybrid Voyager', 'Available', 'r6.jpg', 7.00, NULL, 'Versatile bike suitable for both city streets and trails.'),
(10, NULL, 'Mountain Bike', 'available', 'bike1.jpg', 60.00, NULL, 'A strong mountain bike suitable for rough roads'),
(11, NULL, 'City Bike', 'available', 'citybike.jpg', 50.00, NULL, 'Comfortable bike for city use'),
(12, NULL, 'Kids Bike', 'available', 'kids_bike.jpg', 5.00, NULL, 'Small bike suitable for children'),
(13, NULL, 'Old City Bike', 'available', 'old_city_bike.jpg', 3.50, NULL, 'Old but functional bike for short rides'),
(14, NULL, 'Basic Bike', 'available', 'basic_bike.jpg', 1.00, NULL, 'Very basic bike, low cost rental');

-- --------------------------------------------------------

--
-- Table structure for table `booking_history`
--

CREATE TABLE `booking_history` (
  `history_id` int(11) NOT NULL,
  `rental_id` int(11) DEFAULT NULL,
  `user_id` int(11) DEFAULT NULL,
  `bike_id` int(11) DEFAULT NULL,
  `rental_start` datetime DEFAULT NULL,
  `rental_end` datetime DEFAULT NULL,
  `total_cost` decimal(10,2) DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Table structure for table `comments`
--

CREATE TABLE `comments` (
  `comment_id` int(11) NOT NULL,
  `name` varchar(100) NOT NULL,
  `message` text NOT NULL,
  `client_token` varchar(100) DEFAULT NULL,
  `user_id` int(11) DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `comments`
--

INSERT INTO `comments` (`comment_id`, `name`, `message`, `client_token`, `user_id`, `created_at`, `updated_at`) VALUES
(3, 'amina', 'so???', 'client_uud0h4tdsjmk55g01z', NULL, '2026-02-06 11:31:24', '2026-02-06 11:31:24'),
(4, 'roaa', 'yadra?', 'client_uud0h4tdsjmk55g01z', 42, '2026-02-06 11:48:14', '2026-02-06 11:48:14'),
(5, 'roaa', 'so??????', 'client_uud0h4tdsjmk55g01z', 42, '2026-02-06 11:51:40', '2026-02-06 11:51:40'),
(6, 'roaa', '???', 'client_uud0h4tdsjmk55g01z', 42, '2026-02-06 11:53:21', '2026-02-06 11:53:21'),
(7, 'roaa', 'dfdfdfsdf', 'client_uud0h4tdsjmk55g01z', 42, '2026-02-06 12:00:16', '2026-02-06 12:00:16'),
(8, 'sdsdssd', 'sdsdsd', 'client_uud0h4tdsjmk55g01z', 42, '2026-02-06 12:03:12', '2026-02-06 12:03:12'),
(9, 'roaa', 'ssdsds', 'client_uud0h4tdsjmk55g01z', 42, '2026-02-06 12:04:21', '2026-02-06 12:04:21'),
(10, 'Ferhaoui Amina', 'uuuu', 'client_7vjh3hprrt3mkvd4kmb', 53, '2026-02-06 13:37:20', '2026-02-06 13:37:20');

-- --------------------------------------------------------

--
-- Table structure for table `email_verifications`
--

CREATE TABLE `email_verifications` (
  `id` int(11) NOT NULL,
  `email` varchar(255) NOT NULL,
  `code_hash` varchar(64) NOT NULL,
  `fullname` varchar(255) DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `expires_at` datetime NOT NULL,
  `verified` tinyint(1) DEFAULT 0
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `email_verifications`
--

INSERT INTO `email_verifications` (`id`, `email`, `code_hash`, `fullname`, `created_at`, `expires_at`, `verified`) VALUES
(17, 'mmm@gmail.com', 'ea6fce8549e641cf6e569b6621521a0085ef2a88c765735101914178e39bdf4c', 'mm', '2026-02-05 20:06:50', '2026-02-05 21:21:50', 0),
(18, 'oooo@gmail.com', '656ad151ea249cdcdb6170b52314b84cb26c157acb244ffa78acb788a5889472', 'ooo', '2026-02-06 10:04:10', '2026-02-06 11:19:10', 0),
(21, 'kaspernix111@gmail.com', 'b470ed001829f0c8608cf3fc5bb8a08c45111b7de60f0781a473f2fd511136a4', 'Ferhaoui Amina', '2026-02-06 13:14:41', '2026-02-06 14:29:41', 0);

-- --------------------------------------------------------

--
-- Table structure for table `epayments`
--

CREATE TABLE `epayments` (
  `payment_id` int(11) NOT NULL,
  `user_id` int(11) DEFAULT NULL,
  `rental_id` int(11) DEFAULT NULL,
  `trip_id` int(11) DEFAULT NULL,
  `amount_paid` decimal(10,2) DEFAULT NULL,
  `payment_method` varchar(50) DEFAULT NULL,
  `status` varchar(50) DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Table structure for table `favorites`
--

CREATE TABLE `favorites` (
  `favorite_id` int(11) NOT NULL,
  `user_id` int(11) DEFAULT NULL,
  `bike_id` int(11) DEFAULT NULL,
  `trip_id` int(11) DEFAULT NULL,
  `added_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Table structure for table `notifications`
--

CREATE TABLE `notifications` (
  `notification_id` int(11) NOT NULL,
  `user_id` int(11) DEFAULT NULL,
  `sender_id` int(11) DEFAULT NULL,
  `type` varchar(50) NOT NULL,
  `title` varchar(100) DEFAULT NULL,
  `message` text DEFAULT NULL,
  `link` varchar(255) DEFAULT NULL,
  `related_id` int(11) DEFAULT NULL,
  `status` varchar(20) DEFAULT 'pending',
  `is_read` tinyint(1) DEFAULT 0,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `notifications`
--

INSERT INTO `notifications` (`notification_id`, `user_id`, `sender_id`, `type`, `title`, `message`, `link`, `related_id`, `status`, `is_read`, `created_at`) VALUES
(1, 32, NULL, 'request', 'New Trip Request', 'allaa wants to join your trip \'Trip from Bab Ezzouar to Algeirs Center\'', 'manage-requests.php?trip_id=24', 24, 'pending', 0, '2026-01-30 08:58:32'),
(2, 36, NULL, 'request', 'New Trip Request', 'allaa wants to join your trip \'Trip from Bab Ezzouar to Ensia\'', 'manage-requests.php?trip_id=27', 27, 'pending', 1, '2026-01-30 09:35:40'),
(3, 32, NULL, 'request', 'New Trip Request', 'Maria Malek wants to join your trip \'Trip from Bab Ezzouar to Algeirs Center\'', 'manage-requests.php?trip_id=24', 24, 'pending', 0, '2026-01-30 11:56:15'),
(4, 36, NULL, 'request', 'New Trip Request', 'allaa wants to join your trip \'Trip from abcd to efgh\'', 'manage-requests.php?trip_id=28', 28, 'pending', 1, '2026-01-30 13:15:16'),
(5, 36, 37, 'accepted', 'Request Accepted ✓', 'You accepted maya\'s request to join \'Trip from Tiaret to Batna\'.', 'manage-requests.php?trip_id=30', 30, 'accepted', 1, '2026-01-31 17:41:59'),
(6, 37, 36, 'accepted', 'Request Accepted! ????', 'Great news! Maria Malek has accepted your request to join \'Trip from Tiaret to Batna\'. You can now contact them to coordinate the trip.', 'notifications.php', 30, 'accepted', 1, '2026-01-31 17:47:17'),
(7, 36, 31, 'accepted', 'Request Accepted ✓', 'You accepted allaa\'s request to join \'Trip from Tiaret to Batna\'.', 'notifications.php', 30, 'accepted', 1, '2026-01-31 18:11:23'),
(8, 31, 36, 'accepted', 'Request Accepted! ????', 'Great news! Maria Malek has accepted your request to join \'Trip from Tiaret to Batna\'. You can now contact them to coordinate the trip.', 'notifications.php', 30, 'accepted', 1, '2026-01-31 18:11:57'),
(9, 36, 31, 'accepted', 'Request Accepted ✓', 'You accepted allaa\'s request to join \'Trip from Bab Ezzouar to uyuu\'.', 'notifications.php', 31, 'accepted', 1, '2026-01-31 18:21:42'),
(10, 31, 36, 'accepted', 'Request Accepted! ????', 'Great news! Maria Malek has accepted your request to join \'Trip from Bab Ezzouar to uyuu\'. You can now contact them to coordinate the trip.', 'notifications.php', 31, 'accepted', 1, '2026-01-31 18:22:08'),
(11, 36, 37, 'accepted', 'Request Accepted ✓', 'You accepted maya\'s request to join \'Trip from Bab Ezzouar to uyuu\'.', 'notifications.php', 31, 'accepted', 1, '2026-01-31 18:23:21'),
(12, 37, 36, 'accepted', 'Request Accepted! ????', 'Great news! Maria Malek has accepted your request to join \'Trip from Bab Ezzouar to uyuu\'. You can now contact them to coordinate the trip.', 'notifications.php', 31, 'accepted', 1, '2026-01-31 18:23:43'),
(13, 33, 36, 'request', 'New Trip Request', 'Maria Malek wants to join your trip \'Trip from Bab Ezzouar to nano\'. Message: \"iii\"', 'notifications.php', 23, 'pending', 0, '2026-01-31 18:29:24'),
(14, 36, 37, 'accepted', 'Request Accepted ✓', 'You accepted maya\'s request to join \'Trip from Ain Dheb to Tiaret\'.', 'notifications.php', 32, 'accepted', 1, '2026-02-01 22:25:01'),
(15, 37, 36, 'accepted', 'Request Accepted! ????', 'Great news! Maria Malek has accepted your request to join \'Trip from Ain Dheb to Tiaret\'. You can now contact them to coordinate the trip.', 'notifications.php', 32, 'accepted', 1, '2026-02-01 22:25:37'),
(16, 39, 37, 'accepted', 'Request Accepted ✓', 'You accepted maya\'s request to join \'Trip from Bab Ezzouar to Harach\'.', 'notifications.php', 34, 'accepted', 1, '2026-02-02 18:04:43'),
(17, 37, 39, 'accepted', 'Request Accepted! ????', 'Great news! hind has accepted your request to join \'Trip from Bab Ezzouar to Harach\'. You can now contact them to coordinate the trip.', 'notifications.php', 34, 'accepted', 1, '2026-02-02 18:05:09'),
(18, 37, 38, 'request', 'New Trip Request', 'lina wants to join your trip \'Trip from batna to maader\'', 'notifications.php', 33, 'pending', 1, '2026-02-04 18:40:44'),
(19, 33, 37, 'request', 'New Trip Request', 'maya wants to join your trip \'Trip from Bab Ezzouar to nano\'', 'notifications.php', 23, 'pending', 0, '2026-02-05 12:10:22');

-- --------------------------------------------------------

--
-- Table structure for table `ratings`
--

CREATE TABLE `ratings` (
  `rating_id` int(11) NOT NULL,
  `trip_id` int(11) DEFAULT NULL,
  `rated_by` int(11) DEFAULT NULL,
  `rated_user` int(11) DEFAULT NULL,
  `stars` int(11) DEFAULT NULL,
  `comment` text DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Table structure for table `rentals`
--

CREATE TABLE `rentals` (
  `rental_id` int(11) NOT NULL,
  `user_id` int(11) DEFAULT NULL,
  `status_rental` varchar(50) DEFAULT NULL,
  `bike_id` int(11) DEFAULT NULL,
  `rental_start_TIME` datetime DEFAULT NULL,
  `rental_end_TIME` datetime DEFAULT NULL,
  `distance` float DEFAULT NULL,
  `start_lat` double DEFAULT NULL,
  `start_lng` double DEFAULT NULL,
  `end_lat` double DEFAULT NULL,
  `end_lng` double DEFAULT NULL,
  `rental_start_position` varchar(255) DEFAULT NULL,
  `rental_end_position` varchar(255) DEFAULT NULL,
  `payment_method` varchar(50) DEFAULT NULL,
  `amount_paid` decimal(10,2) DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `rentals`
--

INSERT INTO `rentals` (`rental_id`, `user_id`, `status_rental`, `bike_id`, `rental_start_TIME`, `rental_end_TIME`, `distance`, `start_lat`, `start_lng`, `end_lat`, `end_lng`, `rental_start_position`, `rental_end_position`, `payment_method`, `amount_paid`) VALUES
(9, 1, 'Booked', 2, '2026-02-03 15:50:52', '2026-02-03 17:50:52', 652.62, NULL, NULL, NULL, NULL, 'constantine', 'tiaret', 'online', 22.00);

--
-- Triggers `rentals`
--
DELIMITER $$
CREATE TRIGGER `prevent_bike_double_booking` BEFORE INSERT ON `rentals` FOR EACH ROW BEGIN
    DECLARE conflict_count INT;
    
    -- Check if bike is already rented for this time period
    SELECT COUNT(*) INTO conflict_count
    FROM rentals
    WHERE bike_id = NEW.bike_id 
      AND status_rental = 'Booked'
      AND (
        (NEW.rental_start_TIME BETWEEN rental_start_TIME AND rental_end_TIME) OR
        (NEW.rental_end_TIME BETWEEN rental_start_TIME AND rental_end_TIME) OR
        (rental_start_TIME BETWEEN NEW.rental_start_TIME AND NEW.rental_end_TIME)
      );
    
    IF conflict_count > 0 THEN
        SIGNAL SQLSTATE '45000'
        SET MESSAGE_TEXT = 'Bike is already rented for this time!';
    END IF;
END
$$
DELIMITER ;
DELIMITER $$
CREATE TRIGGER `prevent_multiple_rentals` BEFORE INSERT ON `rentals` FOR EACH ROW BEGIN
    DECLARE active_count INT;
    
    -- Check if user already has an active rental
    SELECT COUNT(*) INTO active_count
    FROM rentals
    WHERE user_id = NEW.user_id 
      AND status_rental = 'Booked';
    
    IF active_count > 0 THEN
        SIGNAL SQLSTATE '45000'
        SET MESSAGE_TEXT = 'User already has an active rental!';
    END IF;
END
$$
DELIMITER ;

-- --------------------------------------------------------

--
-- Table structure for table `ride_interactions`
--

CREATE TABLE `ride_interactions` (
  `interaction_id` int(11) NOT NULL,
  `user1_id` int(11) NOT NULL,
  `user2_id` int(11) NOT NULL,
  `interaction_type` enum('ride_share','bike_rental','co_op_ride','other') NOT NULL DEFAULT 'other',
  `interaction_status` enum('pending','accepted','completed','cancelled') NOT NULL DEFAULT 'pending',
  `created_at` datetime NOT NULL DEFAULT current_timestamp(),
  `updated_at` datetime DEFAULT NULL ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `sessions`
--

CREATE TABLE `sessions` (
  `session_id` int(11) NOT NULL,
  `user_id` int(11) DEFAULT NULL,
  `ip_address` varchar(50) DEFAULT NULL,
  `device_info` varchar(255) DEFAULT NULL,
  `login_time` datetime DEFAULT NULL,
  `logout_time` datetime DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Table structure for table `trips`
--

CREATE TABLE `trips` (
  `trip_id` int(11) NOT NULL,
  `creator_id` int(11) DEFAULT NULL,
  `title` varchar(100) DEFAULT NULL,
  `starting_point` varchar(255) DEFAULT NULL,
  `destination` varchar(255) DEFAULT NULL,
  `trip_date_time` datetime DEFAULT NULL,
  `duration_minutes` int(11) DEFAULT NULL,
  `available_spots` int(11) NOT NULL DEFAULT 1,
  `condition` varchar(100) DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `trips`
--

INSERT INTO `trips` (`trip_id`, `creator_id`, `title`, `starting_point`, `destination`, `trip_date_time`, `duration_minutes`, `available_spots`, `condition`, `created_at`, `updated_at`) VALUES
(22, 33, 'Trip from Bab Ezzouar to Algeirs Center', 'Bab Ezzouar', 'Algeirs Center', '2029-01-31 09:00:00', 45, 2, 'No smoking', '2026-01-28 14:35:09', '2026-01-28 14:35:09'),
(23, 33, 'Trip from Bab Ezzouar to nano', 'Bab Ezzouar', 'nano', '2029-01-31 08:09:00', 45, 2, 'No smoking', '2026-01-28 15:48:43', '2026-01-28 15:48:43'),
(30, 36, 'Trip from Tiaret to Batna', 'Tiaret', 'Batna', '2026-02-10 08:09:00', 366, 0, 'No smoking', '2026-01-31 17:41:27', '2026-01-31 18:11:57'),
(33, 37, 'Trip from batna to maader', 'batna', 'maader', '2026-02-12 08:00:00', 366, 2, 'No smoking, helmet', '2026-02-02 11:18:03', '2026-02-02 11:18:03');

-- --------------------------------------------------------

--
-- Table structure for table `trip_history`
--

CREATE TABLE `trip_history` (
  `trip_id` int(11) NOT NULL,
  `creator_id` int(11) NOT NULL,
  `title` varchar(255) NOT NULL,
  `starting_point` varchar(255) NOT NULL,
  `destination` varchar(255) NOT NULL,
  `trip_date_time` datetime NOT NULL,
  `duration_minutes` int(11) NOT NULL,
  `available_spots` int(11) DEFAULT 0,
  `condition` text DEFAULT NULL,
  `rating` decimal(2,1) DEFAULT 5.0,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `archived_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Table structure for table `trip_participants`
--

CREATE TABLE `trip_participants` (
  `participant_id` int(11) NOT NULL,
  `trip_id` int(11) NOT NULL,
  `user_id` int(11) NOT NULL,
  `joined_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `trip_participants`
--

INSERT INTO `trip_participants` (`participant_id`, `trip_id`, `user_id`, `joined_at`) VALUES
(1, 30, 37, '2026-01-31 17:47:17'),
(2, 30, 31, '2026-01-31 18:11:57');

-- --------------------------------------------------------

--
-- Table structure for table `trip_requests`
--

CREATE TABLE `trip_requests` (
  `request_id` int(11) NOT NULL,
  `trip_id` int(11) DEFAULT NULL,
  `user_id` int(11) DEFAULT NULL,
  `message` text DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  `status` enum('pending','accepted','rejected') DEFAULT 'pending'
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `trip_requests`
--

INSERT INTO `trip_requests` (`request_id`, `trip_id`, `user_id`, `message`, `created_at`, `updated_at`, `status`) VALUES
(1, 23, 31, '', '2026-01-30 08:54:16', '2026-01-30 08:54:16', 'pending'),
(11, 23, 36, 'iii', '2026-01-31 18:29:24', '2026-01-31 18:29:24', 'pending'),
(14, 33, 38, '', '2026-02-04 18:40:44', '2026-02-04 18:40:44', 'pending'),
(15, 23, 37, '', '2026-02-05 12:10:22', '2026-02-05 12:10:22', 'pending');

-- --------------------------------------------------------

--
-- Table structure for table `users`
--

CREATE TABLE `users` (
  `user_id` int(11) NOT NULL,
  `fullname` varchar(100) DEFAULT NULL,
  `username` varchar(50) DEFAULT NULL,
  `email` varchar(100) DEFAULT NULL,
  `password_hash` varchar(255) DEFAULT NULL,
  `age` int(11) DEFAULT NULL,
  `phone` varchar(20) DEFAULT NULL,
  `profile_image` varchar(255) DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  `first_name` varchar(50) DEFAULT NULL,
  `last_name` varchar(50) DEFAULT NULL,
  `bio` text DEFAULT NULL COMMENT 'User biography/about section',
  `reset_token` varchar(255) DEFAULT NULL,
  `reset_token_expires` datetime DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `users`
--

INSERT INTO `users` (`user_id`, `fullname`, `username`, `email`, `password_hash`, `age`, `phone`, `profile_image`, `created_at`, `updated_at`, `first_name`, `last_name`, `bio`, `reset_token`, `reset_token_expires`) VALUES
(1, 'Sarah Ahmed', 'sarah22', 'sarah@gmail.com', 'hashedpassword123', 22, '0555123987', 'sarah.png', '2025-12-11 08:34:37', '2025-12-11 08:34:37', NULL, NULL, NULL, NULL, NULL),
(10, 'John Doe', 'john123', 'john@gmail.com', 'hashedpassword456', 25, '0555987654', 'john.png', '2025-12-11 08:41:07', '2025-12-11 08:41:07', NULL, NULL, NULL, NULL, NULL),
(11, 'Alice Smith', 'alice99', 'alice@gmail.com', 'hashedpassword789', 30, '0555123456', 'alice.png', '2025-12-11 08:41:07', '2025-12-11 08:41:07', NULL, NULL, NULL, NULL, NULL),
(14, 'hiba', 'hiba', 'hibahabouche76@gmail.com', '$2y$10$vAJZqYm/b3vD6nc/srrxjOeOob4Y9CXJGf5rnEVV4LXT9yDNKGo0.', NULL, NULL, NULL, '2025-12-11 11:02:57', '2026-02-05 18:38:17', NULL, NULL, NULL, NULL, NULL),
(15, 'Nour', 'nour', 'Nour@gmail.com', '$2y$10$CCdmmAIUgO3p6udZWfHKZuHajSIapY2.Fq1L6p7xyYcMesfsBrV26', NULL, NULL, NULL, '2025-12-11 11:09:29', '2025-12-11 11:09:29', NULL, NULL, NULL, NULL, NULL),
(17, 'hiba', 'hibaaa', 'hiba@gmail.com', '$2y$10$RH9wtNeeSqUEl7lFfnNYuuROIzUJqB5JRsWccFAi.1gaQpH1Xz3Cq', NULL, NULL, NULL, '2026-01-10 15:13:59', '2026-01-10 15:13:59', NULL, NULL, NULL, NULL, NULL),
(18, 'Ali Ben Ahmed', 'ali_ben', 'ali@example.com', '$2y$10$examplehash1', 25, '+213612345678', NULL, '2026-01-10 16:31:14', '2026-01-10 16:31:14', NULL, NULL, NULL, NULL, NULL),
(19, 'Sara Kacem', 'sara_k', 'sara@example.com', '$2y$10$examplehash2', 28, '+213612345679', NULL, '2026-01-10 16:31:14', '2026-01-10 16:31:14', NULL, NULL, NULL, NULL, NULL),
(20, 'Mohamed Amine', 'moh_amine', 'mohamed@example.com', '$2y$10$examplehash3', 30, '+213612345680', NULL, '2026-01-10 16:31:14', '2026-01-10 16:31:14', NULL, NULL, NULL, NULL, NULL),
(21, 'Yasmine Djerad', 'yasmine_d', 'yasmine@example.com', '$2y$10$examplehash4', 22, '+213612345681', NULL, '2026-01-10 16:31:14', '2026-01-10 16:31:14', NULL, NULL, NULL, NULL, NULL),
(22, 'Karim Boudjemaa', 'karim_b', 'karim@example.com', '$2y$10$examplehash5', 27, '+213612345682', NULL, '2026-01-10 16:31:14', '2026-01-10 16:31:14', NULL, NULL, NULL, NULL, NULL),
(23, 'Hiba', 'hibara', 'jjjj@kkk.com', '$2y$10$dGsntnCIzZOl6TdpWkeIXOOYzg6u2cDiZ1lqdmHLc226aIXF1s2Ry', NULL, NULL, NULL, '2026-01-25 14:26:55', '2026-01-25 14:26:55', NULL, NULL, NULL, NULL, NULL),
(24, 'tt', 'jju', 'uu@jj.com', '$2y$10$228yL2rMxtGJ9CfA8P1u..R6djBdl11aHaJLCZb0Uv9JSU2edo3.e', NULL, NULL, NULL, '2026-01-25 15:15:47', '2026-01-25 15:15:47', NULL, NULL, NULL, NULL, NULL),
(25, 'tthawnjhsyqawg', 'jjuiidkm', 'uul@jjkwqlnwqk.com', '$2y$10$SbmBvNFR1UAYji5BxSNZj.4ItrhpiA5cDM/3TbvvWEhS8xNMnMmQO', NULL, NULL, NULL, '2026-01-25 15:20:51', '2026-01-25 15:20:51', NULL, NULL, NULL, NULL, NULL),
(26, 'Ikbel Dhif', 'khabacha', 'dhifikbel@ensia.com', '$2y$10$w54m0RcpoVVlDd/oLsidK.YECIqXV5OGhdKCgiRb6nZqdbMzXudnW', NULL, '', NULL, '2026-01-25 15:21:55', '2026-01-25 15:22:34', NULL, NULL, NULL, NULL, NULL),
(27, 'Mohaned', 'moumou', 'Mohaned@ensia.edu', '$2y$10$jsph8.GQNhzww8ov5D91zeU8fI6K9jc..El6RSDaxUamb3D68XeXa', NULL, NULL, NULL, '2026-01-25 15:27:33', '2026-01-25 15:27:33', NULL, NULL, NULL, NULL, NULL),
(28, 'hhh', 'ueueje', 'uueue@hhe.com', '$2y$10$Z2yhWRI9BIRNGVN52vssruPJ5SuQ4WRfTmn6cyKu1dL0QNNYv3DJa', NULL, NULL, NULL, '2026-01-25 17:50:39', '2026-01-25 17:50:39', NULL, NULL, NULL, NULL, NULL),
(29, 'hibara', 'moumo', 'hibara@gmail.com', '$2y$10$ao1qzJvgNhT349gysZRveugSC8Fda8BhcGAUV5MMTdKZ2VX9tcanS', NULL, NULL, NULL, '2026-01-25 19:22:45', '2026-01-25 19:22:45', NULL, NULL, NULL, NULL, NULL),
(30, 'hibati', 'hibati', 'hiba@hiba.com', '$2y$10$yShR3P2kl9x4QqFQJJr/buQEMwTajF/8nH3wog8TDFCFDK7rH0zc2', NULL, NULL, NULL, '2026-01-25 19:26:52', '2026-01-25 19:26:52', NULL, NULL, NULL, NULL, NULL),
(31, 'hiba', 'allaa', 'allaa@allaa.com', '$2y$10$n3NiI3LyNYDT2rJmOrCAR.e/xtaWHudf3qLdUeF.tvSTxEKZB/ZOu', NULL, '', 'uploads/avatars/user_31_1769892206.jpg', '2026-01-25 19:27:52', '2026-01-31 20:43:26', NULL, NULL, NULL, NULL, NULL),
(32, 'allaa', NULL, NULL, NULL, 56, '+213779365431', NULL, '2026-01-26 18:35:17', '2026-01-29 08:46:24', NULL, NULL, NULL, NULL, NULL),
(33, 'allaa', NULL, NULL, NULL, 24, '0779365431', NULL, '2026-01-28 14:35:09', '2026-01-29 10:46:57', NULL, NULL, NULL, NULL, NULL),
(34, 'hiibaa hiba', 'ttt1', 'hiba11@gmail.com', '$2y$10$unlXxBwgK2V4Ov/ywd1S5uVFzRRP1AoWNSK14lvNWKwRlTDMtBBDa', NULL, NULL, NULL, '2026-01-29 12:48:50', '2026-01-29 12:48:50', NULL, NULL, NULL, NULL, NULL),
(35, 'tth', 'ttth', 'tth@gmail.com', '$2y$10$Oi0DueA5CEBt/Zh9igFZJOQiiTBrGN9xaqlwe/vQHouENMZbcVoDG', NULL, NULL, NULL, '2026-01-29 12:50:30', '2026-01-29 12:50:30', NULL, NULL, NULL, NULL, NULL),
(36, 'Maria Malek', 'malouuka', 'maria@gmail.com', '$2y$10$Fv/esdq/TnnN.kMyvg5b/u2pvyOiDkOV50tzy54tnbCEIcwmwIfu2', 19, '0566778899', 'uploads/avatars/user_36_1769982784.jpg', '2026-01-30 09:04:06', '2026-02-01 21:53:04', NULL, NULL, NULL, NULL, NULL),
(37, 'maya', 'mimi', 'maya@gmail.com', '$2y$10$GHhvutqiMvdlihLulygyV.caizVFuT4SCS.OllSKfimvbyb9k1t7K', 19, '0788999999', NULL, '2026-01-30 16:04:45', '2026-02-02 18:23:48', NULL, NULL, NULL, NULL, NULL),
(38, 'lina', 'liina', 'lina@gmail.com', '$2y$10$L1vzEkIFZPv0sKR4oB7Jg.buLnfjIlB6RtobuLbThU3d3rjs6vJtC', NULL, NULL, NULL, '2026-02-02 11:42:11', '2026-02-02 11:42:11', NULL, NULL, NULL, NULL, NULL),
(39, 'hind', 'hindou', 'hind@gmail.com', '$2y$10$MAShQlECQvjJLX5pSSvl6ud4/oj8GPIxThLFlFiiLL7sX/3YJsi9W', 21, '0779365431', NULL, '2026-02-02 16:36:30', '2026-02-02 18:03:57', NULL, NULL, NULL, NULL, NULL),
(40, 'moh', 'mooh', 'moh@gmail.com', '$2y$10$eSMvbW/EIXY2HM2Z6WQr1u4r.u2.VcqyMiEhmxsbC3GTYYHAr4JsW', NULL, NULL, NULL, '2026-02-02 18:25:14', '2026-02-02 18:25:14', NULL, NULL, NULL, NULL, NULL),
(41, 'mohamed', 'moh', 'mohamed@gmail.com', '$2y$10$iupfaPsazGUbwPLWOg6roeEibUQt5IAMvjTMI41JOCCV.7xh0fWw.', NULL, NULL, NULL, '2026-02-03 15:04:48', '2026-02-03 15:04:48', NULL, NULL, NULL, NULL, NULL),
(42, 'Roaa Gholal', 'roaa', 'bacwithhiba@gmail.com', '$2y$10$2XDet27Ht5/CKguwsJ82deTgHdfZ/wUri3Dj95PexxT9H9Vkv1CqG', NULL, '07999999999999999999', 'uploads/avatars/user_42_1770223346.jpg', '2026-02-04 16:38:03', '2026-02-04 16:42:53', NULL, NULL, NULL, NULL, NULL),
(43, 'loula', 'loula', 'loula@gmail.com', '$2y$10$9Z4rKhjVgQHrHw/daBAFTeqwh3XMSwZJDUT0g4CkIhBT3bTHrSOie', NULL, NULL, NULL, '2026-02-04 17:14:27', '2026-02-04 17:14:27', NULL, NULL, NULL, NULL, NULL),
(44, 'ii', 'ii', 'ii@gmail.com', '$2y$10$e9KWD/ivHaVPiyGLvw0T1OQd6rt8lGA5cY5.VefzJJYaF0SaAXt/u', NULL, NULL, NULL, '2026-02-04 17:21:08', '2026-02-04 17:21:08', NULL, NULL, NULL, NULL, NULL),
(45, 'oo', 'oo', 'oo@gmail.com', '$2y$10$f9Upg7B..luyiE.kHBBaXegscxHHpEab9aTYhOZTm2Ai3wx0xTbPe', NULL, NULL, NULL, '2026-02-04 17:23:59', '2026-02-04 17:23:59', NULL, NULL, NULL, NULL, NULL),
(46, 'pp', 'pp', 'hibat-errahmane.gholal@ensia.edu.dz', '$2y$10$Q7D2evmpn7.XqodsDgom5.yMNY1/OFC30URomVCLXOKrytjLVclaa', NULL, NULL, NULL, '2026-02-05 18:58:58', '2026-02-05 18:58:58', NULL, NULL, NULL, NULL, NULL),
(47, 'pp', 'roaaaa', 'mimit7865@gmail.com', '$2y$10$4iyAXweJdq6pMEBQi2DYGugwRikS8D7/PzkEkKNnbITydVlSpDSe.', NULL, NULL, NULL, '2026-02-05 19:25:35', '2026-02-05 19:25:35', NULL, NULL, NULL, NULL, NULL),
(48, 'kawtar', 'kawtarbn', 'kawtarbenabdelmoumene@gmail.com', '$2y$10$cglyNDSbplGbLXB7xT1EUOKu79hb6mjcoG1Zu1fdogDwUbzJ5A.a.', NULL, NULL, NULL, '2026-02-05 19:38:42', '2026-02-05 19:38:42', NULL, NULL, NULL, NULL, NULL),
(49, 'tr', 'tr', 'toutamimi873@gmail.com', '$2y$10$ujRneNY.HDTQ3TfUU5xOZu6EUHtWLjt2NUrCZKigyW/oFeIwa7qN2', NULL, NULL, NULL, '2026-02-05 19:45:32', '2026-02-05 19:45:32', NULL, NULL, NULL, NULL, NULL),
(50, 'uu', 'uu', 'uu@gmail.com', '$2y$10$O.nT2Wzg3b/AO4ceIJixeOGvNeVWRveKjk3VPT6fcKt.MvlYUlZce', NULL, NULL, NULL, '2026-02-06 09:47:44', '2026-02-06 09:47:44', NULL, NULL, NULL, NULL, NULL),
(51, 'ooo', 'ooo', 'hiba88981@gmail.com', '$2y$10$Iz0ypTYx8giDnW6jGS7YyeyMA9Thd.Fz8weVrS2lt8P8r7eqBAfoO', NULL, NULL, NULL, '2026-02-06 10:06:11', '2026-02-06 10:06:11', NULL, NULL, NULL, NULL, NULL),
(52, 'amina', 'amina', 'amina.ferhaoui@ensia.edu.dz', '$2y$10$h7LU5c4VkEevdVivWxRpueB3moNmtdXpxiHrZcAxd38b7NKj3.G4O', NULL, NULL, 'uploads/avatars/user_52_1770376058.png', '2026-02-06 10:20:24', '2026-02-06 11:07:38', NULL, NULL, NULL, NULL, NULL),
(53, 'Ferhaoui Amina', 'silanzio_', 'thornebella935@gmail.com', '$2y$10$bwvQEn7ILGUe5TUFHhl4Q.smhm4Jy0PGTIiviJeq6N34gPN90yuLS', NULL, NULL, NULL, '2026-02-06 13:16:06', '2026-02-06 13:16:06', NULL, NULL, NULL, NULL, NULL);

-- --------------------------------------------------------

--
-- Table structure for table `user_ratings`
--

CREATE TABLE `user_ratings` (
  `rating_id` int(11) NOT NULL,
  `rater_user_id` int(11) NOT NULL COMMENT 'User who is giving the rating',
  `rated_user_id` int(11) NOT NULL COMMENT 'User who is being rated',
  `rating` tinyint(1) NOT NULL CHECK (`rating` >= 1 and `rating` <= 5),
  `comment` text DEFAULT NULL,
  `created_at` datetime NOT NULL DEFAULT current_timestamp(),
  `updated_at` datetime DEFAULT NULL ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `user_ratings`
--

INSERT INTO `user_ratings` (`rating_id`, `rater_user_id`, `rated_user_id`, `rating`, `comment`, `created_at`, `updated_at`) VALUES
(1, 37, 33, 3, 'uuu', '2026-02-01 18:52:41', '2026-02-04 10:44:09'),
(2, 36, 33, 3, 'uuokgg', '2026-02-01 18:54:54', NULL),
(3, 37, 36, 3, 'hayla', '2026-02-02 12:14:46', NULL),
(4, 42, 37, 5, 'jhfjshjkshjkhsjdhs', '2026-02-06 12:09:02', '2026-02-06 12:09:23'),
(5, 52, 37, 3, 'not cool dude', '2026-02-06 12:10:25', NULL);

--
-- Triggers `user_ratings`
--
DELIMITER $$
CREATE TRIGGER `prevent_self_rating` BEFORE INSERT ON `user_ratings` FOR EACH ROW BEGIN
    IF NEW.rater_user_id = NEW.rated_user_id THEN
        SIGNAL SQLSTATE '45000' 
        SET MESSAGE_TEXT = 'Users cannot rate themselves';
    END IF;
END
$$
DELIMITER ;

-- --------------------------------------------------------

--
-- Stand-in structure for view `user_rating_stats`
-- (See below for the actual view)
--
CREATE TABLE `user_rating_stats` (
`user_id` int(11)
,`username` varchar(50)
,`fullname` varchar(100)
,`total_ratings` bigint(21)
,`average_rating` decimal(7,4)
,`five_star_count` decimal(22,0)
,`four_star_count` decimal(22,0)
,`three_star_count` decimal(22,0)
,`two_star_count` decimal(22,0)
,`one_star_count` decimal(22,0)
);

-- --------------------------------------------------------

--
-- Structure for view `user_rating_stats`
--
DROP TABLE IF EXISTS `user_rating_stats`;

CREATE ALGORITHM=UNDEFINED DEFINER=`root`@`localhost` SQL SECURITY DEFINER VIEW `user_rating_stats`  AS SELECT `u`.`user_id` AS `user_id`, `u`.`username` AS `username`, `u`.`fullname` AS `fullname`, count(`r`.`rating_id`) AS `total_ratings`, avg(`r`.`rating`) AS `average_rating`, sum(case when `r`.`rating` = 5 then 1 else 0 end) AS `five_star_count`, sum(case when `r`.`rating` = 4 then 1 else 0 end) AS `four_star_count`, sum(case when `r`.`rating` = 3 then 1 else 0 end) AS `three_star_count`, sum(case when `r`.`rating` = 2 then 1 else 0 end) AS `two_star_count`, sum(case when `r`.`rating` = 1 then 1 else 0 end) AS `one_star_count` FROM (`users` `u` left join `user_ratings` `r` on(`u`.`user_id` = `r`.`rated_user_id`)) GROUP BY `u`.`user_id`, `u`.`username`, `u`.`fullname` ;

--
-- Indexes for dumped tables
--

--
-- Indexes for table `admins`
--
ALTER TABLE `admins`
  ADD PRIMARY KEY (`admin_id`),
  ADD UNIQUE KEY `email` (`email`);

--
-- Indexes for table `bikes`
--
ALTER TABLE `bikes`
  ADD PRIMARY KEY (`bike_id`),
  ADD KEY `current_user_id` (`current_user_id`);

--
-- Indexes for table `booking_history`
--
ALTER TABLE `booking_history`
  ADD PRIMARY KEY (`history_id`),
  ADD KEY `rental_id` (`rental_id`),
  ADD KEY `user_id` (`user_id`),
  ADD KEY `bike_id` (`bike_id`);

--
-- Indexes for table `comments`
--
ALTER TABLE `comments`
  ADD PRIMARY KEY (`comment_id`);

--
-- Indexes for table `email_verifications`
--
ALTER TABLE `email_verifications`
  ADD PRIMARY KEY (`id`),
  ADD KEY `idx_email` (`email`),
  ADD KEY `idx_expires` (`expires_at`);

--
-- Indexes for table `epayments`
--
ALTER TABLE `epayments`
  ADD PRIMARY KEY (`payment_id`),
  ADD KEY `user_id` (`user_id`),
  ADD KEY `rental_id` (`rental_id`),
  ADD KEY `trip_id` (`trip_id`);

--
-- Indexes for table `favorites`
--
ALTER TABLE `favorites`
  ADD PRIMARY KEY (`favorite_id`),
  ADD KEY `user_id` (`user_id`),
  ADD KEY `bike_id` (`bike_id`),
  ADD KEY `trip_id` (`trip_id`);

--
-- Indexes for table `notifications`
--
ALTER TABLE `notifications`
  ADD PRIMARY KEY (`notification_id`),
  ADD KEY `idx_user_read` (`user_id`,`is_read`),
  ADD KEY `idx_created` (`created_at`),
  ADD KEY `idx_notifications_user_read` (`user_id`,`is_read`),
  ADD KEY `idx_notifications_created` (`created_at`),
  ADD KEY `idx_user_id` (`user_id`),
  ADD KEY `idx_sender_id` (`sender_id`),
  ADD KEY `idx_user_unread` (`user_id`,`is_read`),
  ADD KEY `idx_type` (`type`),
  ADD KEY `idx_created_at` (`created_at`);

--
-- Indexes for table `ratings`
--
ALTER TABLE `ratings`
  ADD PRIMARY KEY (`rating_id`),
  ADD KEY `trip_id` (`trip_id`),
  ADD KEY `rated_by` (`rated_by`),
  ADD KEY `rated_user` (`rated_user`);

--
-- Indexes for table `rentals`
--
ALTER TABLE `rentals`
  ADD PRIMARY KEY (`rental_id`),
  ADD KEY `user_id` (`user_id`),
  ADD KEY `bike_id` (`bike_id`);

--
-- Indexes for table `ride_interactions`
--
ALTER TABLE `ride_interactions`
  ADD PRIMARY KEY (`interaction_id`),
  ADD KEY `idx_user1` (`user1_id`),
  ADD KEY `idx_user2` (`user2_id`),
  ADD KEY `idx_interaction_type` (`interaction_type`),
  ADD KEY `idx_status` (`interaction_status`),
  ADD KEY `idx_interactions_users` (`user1_id`,`user2_id`);

--
-- Indexes for table `sessions`
--
ALTER TABLE `sessions`
  ADD PRIMARY KEY (`session_id`),
  ADD KEY `user_id` (`user_id`);

--
-- Indexes for table `trips`
--
ALTER TABLE `trips`
  ADD PRIMARY KEY (`trip_id`),
  ADD KEY `creator_id` (`creator_id`);

--
-- Indexes for table `trip_history`
--
ALTER TABLE `trip_history`
  ADD PRIMARY KEY (`trip_id`),
  ADD KEY `idx_creator` (`creator_id`),
  ADD KEY `idx_trip_date` (`trip_date_time`);

--
-- Indexes for table `trip_participants`
--
ALTER TABLE `trip_participants`
  ADD PRIMARY KEY (`participant_id`),
  ADD UNIQUE KEY `unique_participant` (`trip_id`,`user_id`),
  ADD UNIQUE KEY `unique_trip_user_participant` (`trip_id`,`user_id`),
  ADD KEY `idx_trip_participants_trip` (`trip_id`),
  ADD KEY `idx_trip_participants_user` (`user_id`);

--
-- Indexes for table `trip_requests`
--
ALTER TABLE `trip_requests`
  ADD PRIMARY KEY (`request_id`),
  ADD UNIQUE KEY `unique_trip_user_request` (`trip_id`,`user_id`),
  ADD KEY `idx_trip_requests_trip` (`trip_id`),
  ADD KEY `idx_trip_requests_user` (`user_id`);

--
-- Indexes for table `users`
--
ALTER TABLE `users`
  ADD PRIMARY KEY (`user_id`),
  ADD UNIQUE KEY `username` (`username`),
  ADD UNIQUE KEY `email` (`email`),
  ADD KEY `idx_reset_token` (`reset_token`),
  ADD KEY `idx_email` (`email`);

--
-- Indexes for table `user_ratings`
--
ALTER TABLE `user_ratings`
  ADD PRIMARY KEY (`rating_id`),
  ADD UNIQUE KEY `unique_rating` (`rater_user_id`,`rated_user_id`),
  ADD KEY `idx_rated_user` (`rated_user_id`),
  ADD KEY `idx_rater_user` (`rater_user_id`),
  ADD KEY `idx_rating` (`rating`),
  ADD KEY `idx_created_at` (`created_at`),
  ADD KEY `idx_user_ratings_rated` (`rated_user_id`,`created_at`);

--
-- AUTO_INCREMENT for dumped tables
--

--
-- AUTO_INCREMENT for table `admins`
--
ALTER TABLE `admins`
  MODIFY `admin_id` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `bikes`
--
ALTER TABLE `bikes`
  MODIFY `bike_id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=15;

--
-- AUTO_INCREMENT for table `booking_history`
--
ALTER TABLE `booking_history`
  MODIFY `history_id` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `comments`
--
ALTER TABLE `comments`
  MODIFY `comment_id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=12;

--
-- AUTO_INCREMENT for table `email_verifications`
--
ALTER TABLE `email_verifications`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=23;

--
-- AUTO_INCREMENT for table `epayments`
--
ALTER TABLE `epayments`
  MODIFY `payment_id` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `favorites`
--
ALTER TABLE `favorites`
  MODIFY `favorite_id` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `notifications`
--
ALTER TABLE `notifications`
  MODIFY `notification_id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=20;

--
-- AUTO_INCREMENT for table `ratings`
--
ALTER TABLE `ratings`
  MODIFY `rating_id` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `rentals`
--
ALTER TABLE `rentals`
  MODIFY `rental_id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=17;

--
-- AUTO_INCREMENT for table `ride_interactions`
--
ALTER TABLE `ride_interactions`
  MODIFY `interaction_id` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `sessions`
--
ALTER TABLE `sessions`
  MODIFY `session_id` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `trips`
--
ALTER TABLE `trips`
  MODIFY `trip_id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=35;

--
-- AUTO_INCREMENT for table `trip_participants`
--
ALTER TABLE `trip_participants`
  MODIFY `participant_id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=7;

--
-- AUTO_INCREMENT for table `trip_requests`
--
ALTER TABLE `trip_requests`
  MODIFY `request_id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=16;

--
-- AUTO_INCREMENT for table `users`
--
ALTER TABLE `users`
  MODIFY `user_id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=54;

--
-- AUTO_INCREMENT for table `user_ratings`
--
ALTER TABLE `user_ratings`
  MODIFY `rating_id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=6;

--
-- Constraints for dumped tables
--

--
-- Constraints for table `bikes`
--
ALTER TABLE `bikes`
  ADD CONSTRAINT `bikes_ibfk_1` FOREIGN KEY (`current_user_id`) REFERENCES `users` (`user_id`) ON DELETE SET NULL;

--
-- Constraints for table `booking_history`
--
ALTER TABLE `booking_history`
  ADD CONSTRAINT `booking_history_ibfk_1` FOREIGN KEY (`rental_id`) REFERENCES `rentals` (`rental_id`) ON DELETE CASCADE,
  ADD CONSTRAINT `booking_history_ibfk_2` FOREIGN KEY (`user_id`) REFERENCES `users` (`user_id`) ON DELETE CASCADE,
  ADD CONSTRAINT `booking_history_ibfk_3` FOREIGN KEY (`bike_id`) REFERENCES `bikes` (`bike_id`) ON DELETE CASCADE;

--
-- Constraints for table `epayments`
--
ALTER TABLE `epayments`
  ADD CONSTRAINT `epayments_ibfk_1` FOREIGN KEY (`user_id`) REFERENCES `users` (`user_id`) ON DELETE CASCADE,
  ADD CONSTRAINT `epayments_ibfk_2` FOREIGN KEY (`rental_id`) REFERENCES `rentals` (`rental_id`) ON DELETE SET NULL,
  ADD CONSTRAINT `epayments_ibfk_3` FOREIGN KEY (`trip_id`) REFERENCES `trips` (`trip_id`) ON DELETE SET NULL;

--
-- Constraints for table `favorites`
--
ALTER TABLE `favorites`
  ADD CONSTRAINT `favorites_ibfk_1` FOREIGN KEY (`user_id`) REFERENCES `users` (`user_id`) ON DELETE CASCADE,
  ADD CONSTRAINT `favorites_ibfk_2` FOREIGN KEY (`bike_id`) REFERENCES `bikes` (`bike_id`) ON DELETE SET NULL,
  ADD CONSTRAINT `favorites_ibfk_3` FOREIGN KEY (`trip_id`) REFERENCES `trips` (`trip_id`) ON DELETE SET NULL;

--
-- Constraints for table `notifications`
--
ALTER TABLE `notifications`
  ADD CONSTRAINT `notifications_ibfk_1` FOREIGN KEY (`user_id`) REFERENCES `users` (`user_id`) ON DELETE CASCADE,
  ADD CONSTRAINT `notifications_ibfk_2` FOREIGN KEY (`sender_id`) REFERENCES `users` (`user_id`) ON DELETE CASCADE;

--
-- Constraints for table `ratings`
--
ALTER TABLE `ratings`
  ADD CONSTRAINT `ratings_ibfk_1` FOREIGN KEY (`trip_id`) REFERENCES `trips` (`trip_id`) ON DELETE CASCADE,
  ADD CONSTRAINT `ratings_ibfk_2` FOREIGN KEY (`rated_by`) REFERENCES `users` (`user_id`) ON DELETE CASCADE,
  ADD CONSTRAINT `ratings_ibfk_3` FOREIGN KEY (`rated_user`) REFERENCES `users` (`user_id`) ON DELETE CASCADE;

--
-- Constraints for table `rentals`
--
ALTER TABLE `rentals`
  ADD CONSTRAINT `rentals_ibfk_1` FOREIGN KEY (`user_id`) REFERENCES `users` (`user_id`) ON DELETE CASCADE,
  ADD CONSTRAINT `rentals_ibfk_2` FOREIGN KEY (`bike_id`) REFERENCES `bikes` (`bike_id`) ON DELETE CASCADE;

--
-- Constraints for table `ride_interactions`
--
ALTER TABLE `ride_interactions`
  ADD CONSTRAINT `fk_interaction_user1` FOREIGN KEY (`user1_id`) REFERENCES `users` (`user_id`) ON DELETE CASCADE,
  ADD CONSTRAINT `fk_interaction_user2` FOREIGN KEY (`user2_id`) REFERENCES `users` (`user_id`) ON DELETE CASCADE;

--
-- Constraints for table `sessions`
--
ALTER TABLE `sessions`
  ADD CONSTRAINT `sessions_ibfk_1` FOREIGN KEY (`user_id`) REFERENCES `users` (`user_id`) ON DELETE CASCADE;

--
-- Constraints for table `trips`
--
ALTER TABLE `trips`
  ADD CONSTRAINT `trips_ibfk_1` FOREIGN KEY (`creator_id`) REFERENCES `users` (`user_id`) ON DELETE CASCADE;

--
-- Constraints for table `trip_participants`
--
ALTER TABLE `trip_participants`
  ADD CONSTRAINT `trip_participants_ibfk_1` FOREIGN KEY (`trip_id`) REFERENCES `trips` (`trip_id`) ON DELETE CASCADE,
  ADD CONSTRAINT `trip_participants_ibfk_2` FOREIGN KEY (`user_id`) REFERENCES `users` (`user_id`) ON DELETE CASCADE;

--
-- Constraints for table `trip_requests`
--
ALTER TABLE `trip_requests`
  ADD CONSTRAINT `trip_requests_ibfk_1` FOREIGN KEY (`trip_id`) REFERENCES `trips` (`trip_id`) ON DELETE CASCADE,
  ADD CONSTRAINT `trip_requests_ibfk_2` FOREIGN KEY (`user_id`) REFERENCES `users` (`user_id`) ON DELETE CASCADE;

--
-- Constraints for table `user_ratings`
--
ALTER TABLE `user_ratings`
  ADD CONSTRAINT `fk_rated_user` FOREIGN KEY (`rated_user_id`) REFERENCES `users` (`user_id`) ON DELETE CASCADE,
  ADD CONSTRAINT `fk_rater_user` FOREIGN KEY (`rater_user_id`) REFERENCES `users` (`user_id`) ON DELETE CASCADE;
COMMIT;

/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;
