-- phpMyAdmin SQL Dump
-- version 5.2.1
-- https://www.phpmyadmin.net/
--
-- Host: 127.0.0.1:3306
-- Generation Time: Feb 13, 2026 at 12:39 AM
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
-- Database: `sales_system_db`
--

-- --------------------------------------------------------

--
-- Table structure for table `audit_logs`
--

CREATE TABLE `audit_logs` (
  `id` int(11) NOT NULL,
  `user_id` int(11) NOT NULL,
  `action` text NOT NULL,
  `log_date` datetime DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `audit_logs`
--

INSERT INTO `audit_logs` (`id`, `user_id`, `action`, `log_date`) VALUES
(1, 1, 'LOGOUT', '2025-12-03 20:01:20'),
(2, 1, 'User logged in successfully', '2025-12-04 14:17:57'),
(3, 1, 'LOGOUT', '2025-12-04 15:01:49'),
(4, 2, 'User logged in successfully', '2025-12-04 15:01:53'),
(5, 2, 'LOGOUT', '2025-12-04 15:02:42'),
(6, 1, 'User logged in successfully', '2025-12-04 15:02:47'),
(7, 1, 'CREATE_PRODUCT: Grasya WorldWide Shirts', '2025-12-04 16:32:27'),
(8, 1, 'CREATE_CUSTOMER: Kurt Simon Claridad', '2025-12-04 16:33:22'),
(9, 1, 'CREATE_SALE: #1 - ₱ 500.00', '2025-12-04 16:35:09'),
(10, 1, 'RECORD_PAYMENT: Sale #1 - ₱ 500.00', '2025-12-04 16:35:27'),
(11, 1, 'LOGOUT', '2025-12-04 16:35:52'),
(12, 1, 'User logged in successfully', '2025-12-04 21:57:17'),
(13, 1, 'CREATE_PRODUCT: Ear Buds', '2025-12-04 22:09:07'),
(14, 1, 'CREATE_CUSTOMER: Dexter Nequia', '2025-12-04 22:10:17'),
(15, 1, 'CREATE_SALE: #2 - ₱ 1,500.00', '2025-12-04 22:10:47'),
(16, 1, 'User logged in successfully', '2025-12-05 15:18:26'),
(17, 1, 'LOGOUT', '2025-12-07 16:09:04'),
(18, 1, 'User logged in successfully', '2025-12-07 16:09:20'),
(19, 1, 'LOGOUT', '2025-12-10 15:28:43'),
(20, 1, 'User logged in successfully', '2025-12-10 15:28:50'),
(21, 1, 'User logged in successfully', '2025-12-10 17:15:21'),
(22, 1, 'CREATE_CUSTOMER: Fritz Importante', '2025-12-10 17:16:53'),
(23, 1, 'CREATE_PRODUCT: Nestle', '2025-12-10 17:17:38'),
(24, 1, 'CREATE_SALE: #3 - ₱ 700.00', '2025-12-10 17:18:48'),
(25, 1, 'RECORD_PAYMENT: Sale #3 - ₱ 200.00', '2025-12-10 17:19:20'),
(26, 1, 'RECORD_PAYMENT: Sale #3 - ₱ 150.00', '2025-12-10 17:19:55'),
(27, 1, 'User logged in successfully', '2025-12-11 18:16:49'),
(28, 1, 'User logged in successfully', '2025-12-11 18:30:17'),
(29, 1, 'User logged in successfully', '2025-12-14 17:48:23'),
(30, 1, 'User logged in successfully', '2025-12-14 19:14:31'),
(31, 1, 'CREATE_SALE: #4 - ₱ 1,500.00', '2025-12-14 19:16:50'),
(32, 1, 'CREATE_CUSTOMER: Remy Waylang', '2025-12-14 19:26:14'),
(33, 1, 'CREATE_PRODUCT: Fries', '2025-12-14 19:26:56'),
(34, 1, 'CREATE_SALE: #5 - ₱ 600.00', '2025-12-14 19:27:38'),
(35, 1, 'RECORD_PAYMENT: Sale #5 - ₱ 300.00', '2025-12-14 19:28:00'),
(36, 1, 'RECORD_PAYMENT: Sale #5 - ₱ 300.00', '2025-12-14 19:29:06'),
(37, 1, 'LOGOUT', '2025-12-14 19:30:06'),
(38, 2, 'User logged in successfully', '2025-12-14 19:30:14'),
(39, 2, 'LOGOUT', '2025-12-14 19:31:02'),
(40, 1, 'User logged in successfully', '2025-12-14 19:31:12'),
(41, 1, 'LOGOUT', '2025-12-14 19:51:42'),
(42, 2, 'User logged in successfully', '2025-12-14 19:52:01'),
(43, 1, 'User logged in successfully', '2025-12-14 20:01:37'),
(44, 1, 'CREATE_PRODUCT: Red Dragon Mouse', '2025-12-26 20:25:27'),
(45, 1, 'CREATE_SALE: #11 - ₱ 8,800.00', '2025-12-26 20:37:13'),
(46, 1, 'RECORD_PAYMENT: Sale #11 - ₱ 5,600.00', '2025-12-26 20:40:15'),
(47, 1, 'LOGOUT', '2026-01-06 21:38:26'),
(48, 1, 'User logged in successfully', '2026-01-06 21:38:31'),
(49, 1, 'LOGOUT', '2026-01-07 02:11:42'),
(50, 1, 'User logged in successfully', '2026-01-07 02:12:33'),
(51, 1, 'LOGOUT', '2026-01-07 02:38:18'),
(52, 1, 'User logged in successfully', '2026-01-07 02:58:09'),
(53, 1, 'User logged in successfully', '2026-01-10 14:03:51'),
(54, 1, 'LOGOUT', '2026-01-10 14:04:45'),
(55, 1, 'LOGOUT', '2026-01-11 20:37:43'),
(56, 1, 'User logged in successfully', '2026-01-11 20:37:48'),
(57, 1, 'LOGOUT', '2026-01-11 20:54:37'),
(58, 1, 'User logged in successfully', '2026-01-11 20:59:44'),
(59, 1, 'LOGOUT', '2026-01-11 21:01:05'),
(60, 1, 'User logged in successfully', '2026-01-11 21:01:20'),
(61, 1, 'LOGOUT', '2026-01-11 21:01:35'),
(62, 2, 'User logged in successfully', '2026-01-11 21:01:40'),
(63, 2, 'LOGOUT', '2026-01-11 21:01:46'),
(64, 1, 'User logged in successfully', '2026-01-11 21:02:11'),
(65, 1, 'CREATE_SALE: #12 - ₱ 5,000.00', '2026-01-11 21:05:55'),
(66, 1, 'CREATE_SALE: #13 - ₱ 6,000.00', '2026-01-11 21:07:28'),
(67, 1, 'RECORD_PAYMENT: Sale #13 - ₱ 1,200.00', '2026-01-11 21:07:48'),
(68, 1, 'CREATE_CUSTOMER: Remy Waylang', '2026-01-11 21:08:53'),
(69, 1, 'CREATE_CUSTOMER: DA Sionomio', '2026-01-11 21:12:19'),
(70, 1, 'CREATE_PRODUCT: Mang Thomas', '2026-01-11 21:13:38'),
(71, 1, 'CREATE_SALE: #14 - ₱ 5,700.00', '2026-01-11 21:14:23'),
(72, 1, 'RECORD_PAYMENT: Sale #14 - ₱ 4,200.00', '2026-01-11 21:14:59'),
(73, 1, 'LOGOUT', '2026-01-13 07:50:51'),
(74, 1, 'LOGOUT', '2026-01-13 08:04:20'),
(75, 1, 'LOGOUT', '2026-01-13 08:28:53'),
(76, 1, 'User logged in successfully', '2026-01-13 08:29:14'),
(77, 1, 'LOGOUT', '2026-01-13 08:31:53'),
(78, 2, 'User logged in successfully', '2026-01-13 08:32:14'),
(79, 2, 'LOGOUT', '2026-01-13 08:32:58'),
(80, 1, 'User logged in successfully', '2026-01-13 08:33:07'),
(81, 1, 'LOGOUT', '2026-01-13 08:33:43'),
(82, 1, 'User logged in successfully', '2026-01-13 08:33:53'),
(83, 1, 'LOGOUT', '2026-01-13 11:05:46'),
(84, 2, 'User logged in successfully', '2026-01-13 11:05:58'),
(85, 2, 'LOGOUT', '2026-01-13 11:06:45'),
(86, 1, 'User logged in successfully', '2026-01-13 11:06:52'),
(87, 1, 'RECORD_PAYMENT: Sale #4 - ₱ 200.00', '2026-01-13 11:13:06'),
(88, 1, 'LOGOUT', '2026-01-13 13:31:23'),
(89, 1, 'User logged in successfully', '2026-01-13 13:43:45'),
(90, 1, 'RECORD_PAYMENT: Sale #6 - ₱ 1,500.00', '2026-01-13 13:45:12'),
(91, 1, 'CREATE_SALE: #15 - ₱ 1,200.00', '2026-01-13 13:47:42'),
(92, 1, 'LOGOUT', '2026-01-13 14:11:44'),
(93, 1, 'User logged in successfully', '2026-01-13 14:12:05'),
(94, 1, 'CREATE_PRODUCT: Chuckie', '2026-01-13 14:15:11'),
(95, 1, 'CREATE_CUSTOMER: RALP', '2026-01-13 14:17:07'),
(96, 1, 'CREATE_SALE: #16 - ₱ 14,250.00', '2026-01-13 14:18:38'),
(97, 1, 'RECORD_PAYMENT: Sale #16 - ₱ 14,000.00', '2026-01-13 14:19:40'),
(98, 1, 'LOGOUT', '2026-01-13 14:59:47'),
(99, 1, 'User logged in successfully', '2026-01-13 15:00:10'),
(100, 1, 'LOGOUT', '2026-01-13 15:30:45'),
(101, 1, 'User logged in successfully', '2026-01-13 15:31:14'),
(102, 1, 'User logged in successfully', '2026-01-22 11:41:37'),
(103, 1, 'CREATE_CUSTOMER: Arvin Barnuevo (with web account)', '2026-01-22 12:05:26'),
(104, 1, 'User logged in successfully', '2026-01-22 14:10:28'),
(105, 1, 'UPDATE_CUSTOMER: Arvin Barnuevo (web account enabled)', '2026-01-22 14:12:31'),
(106, 1, 'UPDATE_CUSTOMER: Arvin Barnuevo (web account enabled)', '2026-01-22 14:18:04'),
(107, 1, 'LOGOUT', '2026-01-22 14:18:08'),
(108, 1, 'User logged in successfully', '2026-01-23 11:33:40'),
(109, 1, 'LOGOUT', '2026-01-23 11:33:42'),
(110, 1, 'User logged in successfully', '2026-01-29 21:57:06'),
(111, 1, 'UPDATE_CUSTOMER: Arvin Barnuevo (web account enabled)', '2026-01-29 21:58:00'),
(112, 1, 'LOGOUT', '2026-01-29 21:58:04'),
(113, 1, 'User logged in successfully', '2026-01-29 22:03:58'),
(114, 1, 'UPDATE_CUSTOMER: Fritz Importante (web account enabled)', '2026-01-29 22:05:00'),
(115, 1, 'LOGOUT', '2026-01-29 22:05:03'),
(116, 1, 'User logged in successfully', '2026-02-01 19:52:11'),
(117, 1, 'UPDATE_CUSTOMER: Fritz Importante (web account enabled)', '2026-02-01 20:17:34'),
(118, 1, 'LOGOUT', '2026-02-01 20:17:37'),
(119, 1, 'User logged in successfully', '2026-02-01 20:19:08'),
(120, 1, 'DELETE_CUSTOMER: Remy Waylang', '2026-02-01 20:20:09'),
(121, 1, 'LOGOUT', '2026-02-01 20:23:41'),
(122, 1, 'User logged in successfully', '2026-02-01 20:24:26'),
(123, 1, 'User logged in successfully', '2026-02-01 21:23:33'),
(124, 1, 'LOGOUT', '2026-02-01 21:23:49'),
(125, 1, 'LOGOUT', '2026-02-04 10:20:16'),
(126, 1, 'User logged in successfully', '2026-02-09 10:55:27'),
(127, 1, 'LOGOUT', '2026-02-09 10:57:07'),
(128, 1, 'User logged in successfully', '2026-02-09 10:57:29'),
(129, 1, 'LOGOUT', '2026-02-09 10:57:40'),
(130, 1, 'User logged in successfully', '2026-02-09 10:58:07'),
(131, 1, 'User logged in successfully', '2026-02-13 07:37:43');

-- --------------------------------------------------------

--
-- Table structure for table `customers`
--

CREATE TABLE `customers` (
  `id` int(11) NOT NULL,
  `name` varchar(120) NOT NULL,
  `contact` varchar(50) DEFAULT NULL,
  `address` text DEFAULT NULL,
  `credit_limit` decimal(10,2) DEFAULT 0.00,
  `credit_term_days` int(11) DEFAULT 0,
  `email` varchar(100) DEFAULT NULL,
  `username` varchar(50) DEFAULT NULL,
  `password` varchar(255) DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `customers`
--

INSERT INTO `customers` (`id`, `name`, `contact`, `address`, `credit_limit`, `credit_term_days`, `email`, `username`, `password`) VALUES
(1, 'ABC Trading Corporation', '09171234567', '123 Main Street, Manila', 50000.00, 30, NULL, NULL, NULL),
(2, 'XYZ Enterprises', '09189876543', '456 Business Ave, Makati', 100000.00, 45, NULL, NULL, NULL),
(3, 'Juan Dela Cruz', '09201112233', '789 Residential Blvd, Quezon City', 25000.00, 30, NULL, NULL, NULL),
(4, 'Kurt Simon Claridad', '09982066107', 'Bacolod City', 10000.00, 365, NULL, NULL, NULL),
(5, 'Dexter Nequia', '09828372718', 'Tangub', 100000.00, 30, NULL, NULL, NULL),
(6, 'Fritz Importante', '098273627273', 'Brgy. Tangub', 200000.00, 30, 'fritz@gmail.com', NULL, '$2y$10$3TXsZrdDIDSbrshtj0GgU.1wPmng3v3iCB452dvWQytDtnbnx7AbC'),
(7, 'Remy Waylang', '09827362383', 'Tangub', 5000.00, 31, NULL, NULL, NULL),
(9, 'DA Sionomio', '09982066103', 'Brgy. Bata', 50000.00, 60, NULL, NULL, NULL),
(10, 'RALP', '0989778642', 'Barangay Maao Bago City', 50000.00, 60, NULL, NULL, NULL),
(11, 'Arvin Barnuevo', '09827362671', 'Talisay', 10000.00, 60, 'arvin@gmail.com', 'arvin', '$2y$10$2iMG653Z0Lrquc9IsHpyCuH0Z3/r40F.Ws47.0zI8Jdr.rlb2jtz.'),
(12, 'Test Customer Username', '09301234568', '999 Test Street, Manila', 30000.00, 30, 'testcustomer@example.com', 'testcustomer', '$2y$10$zjyDlLYItkjelJF5dRVKoO8deB5r2kDDGD1hV8RjBbyyN.ZwgTB4a');

-- --------------------------------------------------------

--
-- Table structure for table `interest_rates`
--

CREATE TABLE `interest_rates` (
  `id` int(11) NOT NULL,
  `bucket_name` varchar(20) NOT NULL,
  `min_days` int(11) NOT NULL,
  `max_days` int(11) DEFAULT NULL,
  `rate_percent` decimal(5,2) NOT NULL DEFAULT 0.00
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `interest_rates`
--

INSERT INTO `interest_rates` (`id`, `bucket_name`, `min_days`, `max_days`, `rate_percent`) VALUES
(6, 'current', 0, 30, 0.00),
(7, '31-60', 31, 60, 1.50),
(8, '61-90', 61, 90, 3.00),
(9, '91-120', 91, 120, 5.00),
(10, '121+', 121, NULL, 8.00);

-- --------------------------------------------------------

--
-- Table structure for table `payments`
--

CREATE TABLE `payments` (
  `id` int(11) NOT NULL,
  `customer_id` int(11) NOT NULL,
  `sale_id` int(11) DEFAULT NULL,
  `payment_date` datetime DEFAULT current_timestamp(),
  `payment_amount` decimal(10,2) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `payments`
--

INSERT INTO `payments` (`id`, `customer_id`, `sale_id`, `payment_date`, `payment_amount`) VALUES
(1, 4, 1, '2025-12-04 16:35:27', 500.00),
(2, 5, 2, '2025-12-04 22:10:47', 1500.00),
(3, 6, 3, '2025-12-10 17:19:20', 200.00),
(4, 6, 3, '2025-12-10 17:19:55', 150.00),
(5, 7, 5, '2025-12-14 19:28:00', 300.00),
(6, 7, 5, '2025-12-14 19:29:06', 300.00),
(7, 6, 11, '2025-12-26 20:40:15', 5600.00),
(8, 6, 12, '2026-01-11 21:05:55', 5000.00),
(9, 6, 13, '2026-01-11 21:07:48', 1200.00),
(10, 9, 14, '2026-01-11 21:14:59', 4200.00),
(11, 6, 4, '2026-01-13 11:13:06', 200.00),
(12, 1, 6, '2026-01-13 13:45:12', 1500.00),
(13, 10, 16, '2026-01-13 14:19:40', 14000.00);

-- --------------------------------------------------------

--
-- Table structure for table `products`
--

CREATE TABLE `products` (
  `id` int(11) NOT NULL,
  `product_code` varchar(50) NOT NULL,
  `name` varchar(120) NOT NULL,
  `price` decimal(10,2) NOT NULL DEFAULT 0.00,
  `stock_qty` int(11) NOT NULL DEFAULT 0,
  `reorder_level` int(11) NOT NULL DEFAULT 5
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `products`
--

INSERT INTO `products` (`id`, `product_code`, `name`, `price`, `stock_qty`, `reorder_level`) VALUES
(1, 'PRD-001', 'Office Chair - Executive', 4500.00, 25, 5),
(2, 'PRD-002', 'Office Desk - Standard', 6500.00, 15, 3),
(3, 'PRD-003', 'Ballpoint Pen (Box of 12)', 85.00, 100, 20),
(4, 'PRD-004', 'A4 Bond Paper (500 sheets)', 250.00, 200, 50),
(5, 'PRD-005', 'Laptop Stand - Adjustable', 1200.00, 24, 10),
(6, 'PRD-006', 'Grasya WorldWide Shirts', 500.00, 39, 5),
(7, 'PRD-007', 'Ear Buds', 500.00, 93, 5),
(8, 'PRD-009', 'Nestle', 200.00, 19, 5),
(9, '2039481', 'Fries', 200.00, 197, 10),
(10, 'DLC-333', 'Red Dragon Mouse', 800.00, 489, 10),
(11, 'PRD-0101', 'Mang Thomas', 60.00, 5, 10),
(12, 'PRD-098', 'Chuckie', 150.00, 5, 5);

-- --------------------------------------------------------

--
-- Table structure for table `sales`
--

CREATE TABLE `sales` (
  `id` int(11) NOT NULL,
  `customer_id` int(11) NOT NULL,
  `sales_agent_id` int(11) DEFAULT NULL,
  `sale_date` datetime DEFAULT current_timestamp(),
  `total_amount` decimal(10,2) NOT NULL,
  `payment_type` enum('cash','credit') NOT NULL,
  `due_date` datetime DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `sales`
--

INSERT INTO `sales` (`id`, `customer_id`, `sales_agent_id`, `sale_date`, `total_amount`, `payment_type`, `due_date`) VALUES
(1, 4, 1, '2025-10-01 16:35:09', 500.00, 'credit', '2026-12-04 09:35:09'),
(2, 5, 1, '2025-12-04 22:10:47', 1500.00, 'cash', NULL),
(3, 6, 1, '2025-12-10 17:18:48', 700.00, 'credit', '2026-01-09 10:18:48'),
(4, 6, 1, '2025-09-01 19:16:50', 1500.00, 'credit', '2026-01-13 12:16:50'),
(5, 7, 1, '2025-12-14 19:27:38', 600.00, 'credit', '2026-01-14 12:27:38'),
(6, 1, 1, '2025-11-29 00:00:00', 8500.00, 'credit', '2025-12-29 00:00:00'),
(7, 1, 1, '2025-10-30 00:00:00', 12000.00, 'credit', '2025-11-29 00:00:00'),
(8, 1, 1, '2025-09-30 00:00:00', 15000.00, 'credit', '2025-10-30 00:00:00'),
(9, 1, 1, '2025-08-31 00:00:00', 20000.00, 'credit', '2025-09-30 00:00:00'),
(10, 1, 1, '2025-06-17 00:00:00', 25000.00, 'credit', '2025-07-17 00:00:00'),
(11, 6, 1, '2025-12-26 20:37:13', 8800.00, 'credit', '2026-01-25 13:37:13'),
(12, 6, 1, '2026-01-11 21:05:55', 5000.00, 'cash', NULL),
(13, 6, 1, '2026-01-11 21:07:28', 6000.00, 'credit', '2026-02-10 14:07:28'),
(14, 9, 1, '2026-01-11 21:14:23', 5700.00, 'credit', '2026-03-12 14:14:23'),
(15, 6, 1, '2026-01-13 13:47:42', 1200.00, 'credit', '2026-02-12 06:47:42'),
(16, 10, 1, '2026-01-13 14:18:38', 14250.00, 'credit', '2026-03-14 07:18:38');

-- --------------------------------------------------------

--
-- Table structure for table `sales_items`
--

CREATE TABLE `sales_items` (
  `id` int(11) NOT NULL,
  `sale_id` int(11) NOT NULL,
  `product_id` int(11) NOT NULL,
  `quantity` int(11) NOT NULL,
  `line_total` decimal(10,2) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `sales_items`
--

INSERT INTO `sales_items` (`id`, `sale_id`, `product_id`, `quantity`, `line_total`) VALUES
(1, 1, 6, 1, 500.00),
(2, 2, 7, 3, 1500.00),
(3, 3, 8, 1, 200.00),
(4, 3, 7, 1, 500.00),
(5, 4, 7, 3, 1500.00),
(6, 5, 9, 3, 600.00),
(7, 6, 1, 2, 5000.00),
(8, 6, 2, 1, 3500.00),
(9, 7, 1, 3, 12000.00),
(10, 8, 2, 5, 15000.00),
(11, 9, 3, 4, 20000.00),
(12, 10, 1, 10, 25000.00),
(13, 11, 10, 11, 8800.00),
(14, 12, 6, 10, 5000.00),
(15, 13, 5, 5, 6000.00),
(16, 14, 11, 95, 5700.00),
(17, 15, 5, 1, 1200.00),
(18, 16, 12, 95, 14250.00);

-- --------------------------------------------------------

--
-- Table structure for table `users`
--

CREATE TABLE `users` (
  `id` int(11) NOT NULL,
  `name` varchar(100) NOT NULL,
  `username` varchar(50) NOT NULL,
  `password` varchar(255) NOT NULL,
  `role` enum('admin','sales_agent') NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `users`
--

INSERT INTO `users` (`id`, `name`, `username`, `password`, `role`) VALUES
(1, 'System Administrator', 'admin', '$2y$10$eHtYA.vbx13eUYvrNbiMte/10.2X3NkHo/csccmpkpzUee8151ITi', 'admin'),
(2, 'Sales Agent', 'agent', '$2y$10$mznZguz8xrlXpn0d0yl0teTHo7F66WUu51meOlChk2rjs2txbXorC', 'sales_agent');

-- --------------------------------------------------------

--
-- Stand-in structure for view `v_aging_summary`
-- (See below for the actual view)
--
CREATE TABLE `v_aging_summary` (
`id` int(11)
,`invoice_number` int(11)
,`customer_name` varchar(120)
,`total_amount` decimal(10,2)
,`balance` decimal(33,2)
,`due_date` datetime
,`days_overdue` int(7)
,`aging_bucket` varchar(7)
);

-- --------------------------------------------------------

--
-- Stand-in structure for view `v_customer_balances`
-- (See below for the actual view)
--
CREATE TABLE `v_customer_balances` (
`id` int(11)
,`name` varchar(120)
,`credit_limit` decimal(10,2)
,`total_balance` decimal(33,2)
,`available_credit` decimal(34,2)
,`open_invoices` bigint(21)
);

-- --------------------------------------------------------

--
-- Structure for view `v_aging_summary`
--
DROP TABLE IF EXISTS `v_aging_summary`;

CREATE ALGORITHM=UNDEFINED DEFINER=`root`@`localhost` SQL SECURITY DEFINER VIEW `v_aging_summary`  AS SELECT `s`.`id` AS `id`, `s`.`id` AS `invoice_number`, `c`.`name` AS `customer_name`, `s`.`total_amount` AS `total_amount`, `s`.`total_amount`- coalesce((select sum(`p`.`payment_amount`) from `payments` `p` where `p`.`sale_id` = `s`.`id`),0) AS `balance`, `s`.`due_date` AS `due_date`, to_days(curdate()) - to_days(`s`.`due_date`) AS `days_overdue`, CASE WHEN to_days(curdate()) - to_days(`s`.`due_date`) <= 0 THEN 'current' WHEN to_days(curdate()) - to_days(`s`.`due_date`) between 1 and 30 THEN '1-30' WHEN to_days(curdate()) - to_days(`s`.`due_date`) between 31 and 60 THEN '31-60' WHEN to_days(curdate()) - to_days(`s`.`due_date`) between 61 and 90 THEN '61-90' ELSE '90+' END AS `aging_bucket` FROM (`sales` `s` join `customers` `c` on(`s`.`customer_id` = `c`.`id`)) WHERE `s`.`payment_type` = 'credit' AND `s`.`total_amount` - coalesce((select sum(`p`.`payment_amount`) from `payments` `p` where `p`.`sale_id` = `s`.`id`),0) > 0 ;

-- --------------------------------------------------------

--
-- Structure for view `v_customer_balances`
--
DROP TABLE IF EXISTS `v_customer_balances`;

CREATE ALGORITHM=UNDEFINED DEFINER=`root`@`localhost` SQL SECURITY DEFINER VIEW `v_customer_balances`  AS SELECT `c`.`id` AS `id`, `c`.`name` AS `name`, `c`.`credit_limit` AS `credit_limit`, coalesce(sum(`s`.`total_amount`),0) - coalesce((select sum(`p`.`payment_amount`) from `payments` `p` where `p`.`customer_id` = `c`.`id`),0) AS `total_balance`, `c`.`credit_limit`- (coalesce(sum(`s`.`total_amount`),0) - coalesce((select sum(`p`.`payment_amount`) from `payments` `p` where `p`.`customer_id` = `c`.`id`),0)) AS `available_credit`, count(`s`.`id`) AS `open_invoices` FROM (`customers` `c` left join `sales` `s` on(`c`.`id` = `s`.`customer_id` and `s`.`payment_type` = 'credit')) GROUP BY `c`.`id` ;

--
-- Indexes for dumped tables
--

--
-- Indexes for table `audit_logs`
--
ALTER TABLE `audit_logs`
  ADD PRIMARY KEY (`id`),
  ADD KEY `idx_audit_user` (`user_id`),
  ADD KEY `idx_audit_date` (`log_date`);

--
-- Indexes for table `customers`
--
ALTER TABLE `customers`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `username` (`username`),
  ADD KEY `idx_customers_name` (`name`),
  ADD KEY `idx_customers_email` (`email`),
  ADD KEY `idx_customers_username` (`username`);

--
-- Indexes for table `interest_rates`
--
ALTER TABLE `interest_rates`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `bucket_name` (`bucket_name`);

--
-- Indexes for table `payments`
--
ALTER TABLE `payments`
  ADD PRIMARY KEY (`id`),
  ADD KEY `idx_payments_customer` (`customer_id`),
  ADD KEY `idx_payments_sale` (`sale_id`);

--
-- Indexes for table `products`
--
ALTER TABLE `products`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `product_code` (`product_code`);

--
-- Indexes for table `sales`
--
ALTER TABLE `sales`
  ADD PRIMARY KEY (`id`),
  ADD KEY `idx_sales_customer` (`customer_id`),
  ADD KEY `idx_sales_agent` (`sales_agent_id`),
  ADD KEY `idx_sales_date` (`sale_date`),
  ADD KEY `idx_sales_due_date` (`due_date`);

--
-- Indexes for table `sales_items`
--
ALTER TABLE `sales_items`
  ADD PRIMARY KEY (`id`),
  ADD KEY `sale_id` (`sale_id`),
  ADD KEY `product_id` (`product_id`);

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
-- AUTO_INCREMENT for table `audit_logs`
--
ALTER TABLE `audit_logs`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=132;

--
-- AUTO_INCREMENT for table `customers`
--
ALTER TABLE `customers`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=13;

--
-- AUTO_INCREMENT for table `interest_rates`
--
ALTER TABLE `interest_rates`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=11;

--
-- AUTO_INCREMENT for table `payments`
--
ALTER TABLE `payments`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=14;

--
-- AUTO_INCREMENT for table `products`
--
ALTER TABLE `products`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=13;

--
-- AUTO_INCREMENT for table `sales`
--
ALTER TABLE `sales`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=17;

--
-- AUTO_INCREMENT for table `sales_items`
--
ALTER TABLE `sales_items`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=19;

--
-- AUTO_INCREMENT for table `users`
--
ALTER TABLE `users`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=3;

--
-- Constraints for dumped tables
--

--
-- Constraints for table `audit_logs`
--
ALTER TABLE `audit_logs`
  ADD CONSTRAINT `audit_logs_ibfk_1` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`);

--
-- Constraints for table `payments`
--
ALTER TABLE `payments`
  ADD CONSTRAINT `payments_ibfk_1` FOREIGN KEY (`customer_id`) REFERENCES `customers` (`id`),
  ADD CONSTRAINT `payments_ibfk_2` FOREIGN KEY (`sale_id`) REFERENCES `sales` (`id`);

--
-- Constraints for table `sales`
--
ALTER TABLE `sales`
  ADD CONSTRAINT `sales_ibfk_1` FOREIGN KEY (`customer_id`) REFERENCES `customers` (`id`),
  ADD CONSTRAINT `sales_ibfk_2` FOREIGN KEY (`sales_agent_id`) REFERENCES `users` (`id`);

--
-- Constraints for table `sales_items`
--
ALTER TABLE `sales_items`
  ADD CONSTRAINT `sales_items_ibfk_1` FOREIGN KEY (`sale_id`) REFERENCES `sales` (`id`),
  ADD CONSTRAINT `sales_items_ibfk_2` FOREIGN KEY (`product_id`) REFERENCES `products` (`id`);
COMMIT;

/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;
