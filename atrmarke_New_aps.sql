-- phpMyAdmin SQL Dump
-- version 5.2.2
-- https://www.phpmyadmin.net/
--
-- Host: localhost:3306
-- Generation Time: Jul 15, 2026 at 11:04 AM
-- Server version: 8.0.46-cll-lve
-- PHP Version: 8.4.22

SET SQL_MODE = "NO_AUTO_VALUE_ON_ZERO";
START TRANSACTION;
SET time_zone = "+00:00";


/*!40101 SET @OLD_CHARACTER_SET_CLIENT=@@CHARACTER_SET_CLIENT */;
/*!40101 SET @OLD_CHARACTER_SET_RESULTS=@@CHARACTER_SET_RESULTS */;
/*!40101 SET @OLD_COLLATION_CONNECTION=@@COLLATION_CONNECTION */;
/*!40101 SET NAMES utf8mb4 */;

--
-- Database: `atrmarke_New_aps`
--

-- --------------------------------------------------------

--
-- Table structure for table `bank_accounts`
--

CREATE TABLE `bank_accounts` (
  `id` int NOT NULL,
  `bank_name` varchar(100) COLLATE utf8mb4_unicode_ci NOT NULL,
  `account_title` varchar(200) COLLATE utf8mb4_unicode_ci NOT NULL,
  `account_number` varchar(50) COLLATE utf8mb4_unicode_ci NOT NULL,
  `balance` decimal(12,2) DEFAULT '0.00',
  `date_time` varchar(50) COLLATE utf8mb4_unicode_ci NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `bank_accounts`
--

INSERT INTO `bank_accounts` (`id`, `bank_name`, `account_title`, `account_number`, `balance`, `date_time`) VALUES
(1, 'Meezan Bank', 'Alfateh Petroleum Service', 'PK00MEZN0001234567', 229000.00, '2026-07-06 10:56:37');

-- --------------------------------------------------------

--
-- Table structure for table `bank_book`
--

CREATE TABLE `bank_book` (
  `id` int NOT NULL,
  `bank_id` int NOT NULL,
  `entry_type` enum('Deposit','Withdrawal','Online Receive','Bank Expense','Opening Balance') COLLATE utf8mb4_unicode_ci NOT NULL,
  `amount` decimal(12,2) NOT NULL,
  `description` text COLLATE utf8mb4_unicode_ci,
  `reference_no` varchar(100) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `date_time` varchar(50) COLLATE utf8mb4_unicode_ci NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `bank_book`
--

INSERT INTO `bank_book` (`id`, `bank_id`, `entry_type`, `amount`, `description`, `reference_no`, `date_time`) VALUES
(1, 1, 'Opening Balance', 500000.00, 'Opening balance at account creation', 'OB-1', '2026-07-06 10:56:37'),
(2, 1, 'Withdrawal', 300000.00, 'Fuel Purchase - DO: DO-1001 - Test Diesel Purchase', 'DO-1001', '2026-07-05'),
(3, 1, 'Deposit', 10000.00, 'Test deposit', 'REF-001', '2026-07-06 11:01:38'),
(4, 1, 'Deposit', 19000.00, 'Employee Recovery - Test Employee Bilal', 'EMP-REC-1', '2026-07-08');

-- --------------------------------------------------------

--
-- Table structure for table `cashbook_opening_balance`
--

CREATE TABLE `cashbook_opening_balance` (
  `id` int NOT NULL,
  `opening_balance` decimal(12,2) NOT NULL DEFAULT '0.00',
  `date` date NOT NULL,
  `notes` text COLLATE utf8mb4_unicode_ci,
  `updated_by` varchar(50) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `updated_at` varchar(50) COLLATE utf8mb4_unicode_ci NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `cash_book`
--

CREATE TABLE `cash_book` (
  `id` int NOT NULL,
  `entry_type` enum('income','expense') COLLATE utf8mb4_unicode_ci NOT NULL,
  `amount` decimal(10,2) NOT NULL,
  `description` text COLLATE utf8mb4_unicode_ci,
  `reference_no` varchar(100) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `reference_table` varchar(50) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `reference_id` int DEFAULT NULL,
  `date_time` varchar(50) COLLATE utf8mb4_unicode_ci NOT NULL,
  `user_name` varchar(50) COLLATE utf8mb4_unicode_ci DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `cash_book`
--

INSERT INTO `cash_book` (`id`, `entry_type`, `amount`, `description`, `reference_no`, `reference_table`, `reference_id`, `date_time`, `user_name`) VALUES
(1, 'expense', 25000.00, 'Employee Salary - Test Employee Bilal', 'EMP-1', 'employee_ledger', 1, '2026-07-06', 'admin'),
(2, 'income', 10000.00, 'Employee Recovery - Test Employee Bilal', 'EMP-REC-1', 'employee_ledger', 2, '2026-07-06', 'admin'),
(3, 'income', 6400.00, 'Lube Sale - Invoice: LS-1001 (Walk-in Customer)', 'LS-1001', 'lube_sales', 1, '2026-07-06 11:03:06', 'admin'),
(4, 'expense', 10000.00, 'Employee Advance - Test Employee Bilal', 'EMP-1', 'employee_ledger', 3, '2026-07-08', 'admin');

-- --------------------------------------------------------

--
-- Table structure for table `credit_sales`
--

CREATE TABLE `credit_sales` (
  `id` int NOT NULL,
  `customer_id` int NOT NULL,
  `shift_id` int NOT NULL,
  `fuel_type_id` int DEFAULT NULL,
  `amount` decimal(10,2) NOT NULL,
  `advance_used` decimal(10,2) DEFAULT '0.00',
  `liters` decimal(10,2) NOT NULL,
  `date_time` varchar(50) COLLATE utf8mb4_unicode_ci NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `credit_sales`
--

INSERT INTO `credit_sales` (`id`, `customer_id`, `shift_id`, `fuel_type_id`, `amount`, `advance_used`, `liters`, `date_time`) VALUES
(1, 1, 1, 1, 6099.00, 0.00, 20.00, '2026-07-06'),
(2, 1, 3, 2, 3200.00, 0.00, 10.00, '2026-06-20'),
(3, 1, 1, 1, 4574.25, 0.00, 15.00, '2026-07-06'),
(4, 1, 4, 1, 3354.45, 0.00, 11.00, '2026-07-08');

-- --------------------------------------------------------

--
-- Table structure for table `customers`
--

CREATE TABLE `customers` (
  `id` int NOT NULL,
  `name` varchar(100) COLLATE utf8mb4_unicode_ci NOT NULL,
  `phone` varchar(20) COLLATE utf8mb4_unicode_ci NOT NULL,
  `vehicle_no` varchar(50) COLLATE utf8mb4_unicode_ci NOT NULL,
  `balance` decimal(10,2) DEFAULT '0.00',
  `advance_balance` decimal(10,2) NOT NULL DEFAULT '0.00',
  `date_time` varchar(50) COLLATE utf8mb4_unicode_ci NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `customers`
--

INSERT INTO `customers` (`id`, `name`, `phone`, `vehicle_no`, `balance`, `advance_balance`, `date_time`) VALUES
(1, 'Test Customer Ali', '03001234567', 'LEA-1234', 20727.70, 0.00, '2026-07-06 10:56:37');

-- --------------------------------------------------------

--
-- Table structure for table `customer_payments`
--

CREATE TABLE `customer_payments` (
  `id` int NOT NULL,
  `customer_id` int NOT NULL,
  `amount` decimal(10,2) NOT NULL,
  `payment_method` varchar(50) COLLATE utf8mb4_unicode_ci DEFAULT 'cash',
  `advance_amount` decimal(10,2) DEFAULT '0.00',
  `payment_type` varchar(50) COLLATE utf8mb4_unicode_ci DEFAULT 'payment',
  `transaction_type` varchar(50) COLLATE utf8mb4_unicode_ci DEFAULT 'payment',
  `notes` text COLLATE utf8mb4_unicode_ci,
  `date_time` varchar(50) COLLATE utf8mb4_unicode_ci NOT NULL,
  `shift_id` int DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `customer_payments`
--

INSERT INTO `customer_payments` (`id`, `customer_id`, `amount`, `payment_method`, `advance_amount`, `payment_type`, `transaction_type`, `notes`, `date_time`, `shift_id`) VALUES
(1, 1, 1000.00, 'cash', 0.00, 'opening_balance', 'payment', 'Opening balance added', '2026-07-06 10:56:37', NULL),
(2, 1, 500.00, 'cash', 0.00, 'payment', 'payment', 'Partial recovery', '2026-07-06', NULL),
(3, 1, 6099.00, 'cash', 0.00, 'credit_sale', 'credit_sale', 'Credit Sale - Fuel Amount Rs 6099, Cash Advance Rs 0, Total Rs 6099', '2026-07-06', NULL),
(4, 1, 4200.00, 'cash', 0.00, 'credit_sale', 'credit_sale', 'Credit Sale - Fuel Amount Rs 3200, Cash Advance Rs 1000, Total Rs 4200', '2026-06-20', NULL),
(5, 1, 1000.00, 'cash', 0.00, 'cash_advance', 'cash_advance', 'Cash Advance given - Test backdated advance', '2026-06-20', NULL),
(6, 1, 4574.25, 'cash', 0.00, 'credit_sale', 'credit_sale', 'Credit Sale - Fuel Amount Rs 4574.25, Cash Advance Rs 0, Total Rs 4574.25', '2026-07-06', NULL),
(7, 1, 5354.45, 'cash', 0.00, 'credit_sale', 'credit_sale', 'Credit Sale - Fuel Amount Rs 3354.45, Cash Advance Rs 2000, Total Rs 5354.45', '2026-07-08', NULL),
(8, 1, 2000.00, 'cash', 0.00, 'cash_advance', 'cash_advance', 'Cash Advance given - ', '2026-07-08', NULL);

-- --------------------------------------------------------

--
-- Table structure for table `employees`
--

CREATE TABLE `employees` (
  `id` int NOT NULL,
  `employee_name` varchar(100) COLLATE utf8mb4_unicode_ci NOT NULL,
  `phone` varchar(20) COLLATE utf8mb4_unicode_ci NOT NULL,
  `designation` varchar(100) COLLATE utf8mb4_unicode_ci NOT NULL,
  `basic_salary` decimal(10,2) NOT NULL DEFAULT '0.00',
  `balance` decimal(10,2) DEFAULT '0.00',
  `opening_balance` decimal(10,2) NOT NULL DEFAULT '0.00',
  `opening_balance_type` enum('payable','receivable') COLLATE utf8mb4_unicode_ci DEFAULT 'payable',
  `date_time` varchar(50) COLLATE utf8mb4_unicode_ci NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `employee_ledger`
--

CREATE TABLE `employee_ledger` (
  `id` int NOT NULL,
  `employee_id` int NOT NULL,
  `entry_type` enum('Salary','Advance','Bonus','Recovery') COLLATE utf8mb4_unicode_ci NOT NULL,
  `amount` decimal(10,2) NOT NULL,
  `payment_method` varchar(50) COLLATE utf8mb4_unicode_ci DEFAULT 'cash',
  `bank_id` int DEFAULT NULL,
  `description` text COLLATE utf8mb4_unicode_ci,
  `date_time` varchar(50) COLLATE utf8mb4_unicode_ci NOT NULL,
  `shift_id` int DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `expenses`
--

CREATE TABLE `expenses` (
  `id` int NOT NULL,
  `expense_amount` decimal(10,2) NOT NULL,
  `category` varchar(100) COLLATE utf8mb4_unicode_ci NOT NULL,
  `description` text COLLATE utf8mb4_unicode_ci,
  `date_time` varchar(50) COLLATE utf8mb4_unicode_ci NOT NULL,
  `title` varchar(200) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `amount` decimal(10,2) DEFAULT NULL,
  `payment_method` varchar(50) COLLATE utf8mb4_unicode_ci DEFAULT 'cash',
  `shift_id` int DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `expenses`
--

INSERT INTO `expenses` (`id`, `expense_amount`, `category`, `description`, `date_time`, `title`, `amount`, `payment_method`, `shift_id`) VALUES
(1, 5000.00, 'General', 'Monthly rent test', '2026-07-06', 'Shop Rent', 5000.00, 'cash', NULL),
(2, 3000.00, 'General', 'June backdated expense', '2026-06-20', 'Backdated Electricity Bill', 3000.00, 'cash', NULL);

-- --------------------------------------------------------

--
-- Table structure for table `fuel_types`
--

CREATE TABLE `fuel_types` (
  `id` int NOT NULL,
  `name` varchar(100) COLLATE utf8mb4_unicode_ci NOT NULL,
  `date_time` varchar(50) COLLATE utf8mb4_unicode_ci NOT NULL,
  `price` decimal(10,2) NOT NULL DEFAULT '0.00',
  `sale_price` decimal(10,2) DEFAULT '0.00',
  `purchase_price` decimal(10,2) DEFAULT '0.00'
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `fuel_types`
--

INSERT INTO `fuel_types` (`id`, `name`, `date_time`, `price`, `sale_price`, `purchase_price`) VALUES
(1, 'SUPER', '2026-07-03 16:23:45', 0.00, 304.95, 291.45),
(2, 'DIESEL', '2026-07-03 16:24:10', 0.00, 350.00, 307.00);

-- --------------------------------------------------------

--
-- Table structure for table `general_parties`
--

CREATE TABLE `general_parties` (
  `id` int NOT NULL,
  `gp_id` varchar(50) COLLATE utf8mb4_unicode_ci NOT NULL,
  `gp_name` varchar(100) COLLATE utf8mb4_unicode_ci NOT NULL,
  `gp_address` text COLLATE utf8mb4_unicode_ci,
  `gp_phone` varchar(20) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `opening_balance` decimal(10,2) DEFAULT '0.00',
  `current_balance` decimal(10,2) DEFAULT '0.00',
  `date_time` varchar(50) COLLATE utf8mb4_unicode_ci NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `general_parties`
--

INSERT INTO `general_parties` (`id`, `gp_id`, `gp_name`, `gp_address`, `gp_phone`, `opening_balance`, `current_balance`, `date_time`) VALUES
(1, 'GP-TEST-001', 'Test General Party', 'Main Blvd Lahore', '03211234567', 2000.00, 2500.00, '2026-07-06 10:56:37');

-- --------------------------------------------------------

--
-- Table structure for table `gp_openings`
--

CREATE TABLE `gp_openings` (
  `id` int NOT NULL,
  `gp_id` int NOT NULL,
  `gp_name` varchar(100) COLLATE utf8mb4_unicode_ci NOT NULL,
  `amount` decimal(10,2) NOT NULL,
  `date_time` varchar(50) COLLATE utf8mb4_unicode_ci NOT NULL,
  `notes` text COLLATE utf8mb4_unicode_ci,
  `user_name` varchar(50) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `date_created` varchar(50) COLLATE utf8mb4_unicode_ci NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `gp_openings`
--

INSERT INTO `gp_openings` (`id`, `gp_id`, `gp_name`, `amount`, `date_time`, `notes`, `user_name`, `date_created`) VALUES
(1, 1, 'Test General Party', 2000.00, '2026-07-06 10:56:37', 'Opening balance added', 'admin', '2026-07-06 10:56:37');

-- --------------------------------------------------------

--
-- Table structure for table `gp_paid`
--

CREATE TABLE `gp_paid` (
  `id` int NOT NULL,
  `gp_id` int NOT NULL,
  `gp_name` varchar(100) COLLATE utf8mb4_unicode_ci NOT NULL,
  `amount` decimal(10,2) NOT NULL,
  `description` text COLLATE utf8mb4_unicode_ci,
  `payment_method` varchar(50) COLLATE utf8mb4_unicode_ci DEFAULT 'cash',
  `date_time` varchar(50) COLLATE utf8mb4_unicode_ci NOT NULL,
  `user_name` varchar(50) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `date_created` varchar(50) COLLATE utf8mb4_unicode_ci NOT NULL,
  `shift_id` int DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `gp_paid`
--

INSERT INTO `gp_paid` (`id`, `gp_id`, `gp_name`, `amount`, `description`, `payment_method`, `date_time`, `user_name`, `date_created`, `shift_id`) VALUES
(1, 1, 'Test General Party', 1000.00, 'Test GP paid', 'cash', '2026-07-06', 'admin', '2026-07-06 11:01:38', NULL);

-- --------------------------------------------------------

--
-- Table structure for table `gp_payable`
--

CREATE TABLE `gp_payable` (
  `id` int NOT NULL,
  `gp_id` int NOT NULL,
  `gp_name` varchar(100) COLLATE utf8mb4_unicode_ci NOT NULL,
  `amount` decimal(10,2) NOT NULL,
  `description` text COLLATE utf8mb4_unicode_ci,
  `date_time` varchar(50) COLLATE utf8mb4_unicode_ci NOT NULL,
  `user_name` varchar(50) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `date_created` varchar(50) COLLATE utf8mb4_unicode_ci NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `gp_received`
--

CREATE TABLE `gp_received` (
  `id` int NOT NULL,
  `gp_id` int NOT NULL,
  `gp_name` varchar(100) COLLATE utf8mb4_unicode_ci NOT NULL,
  `amount` decimal(10,2) NOT NULL,
  `description` text COLLATE utf8mb4_unicode_ci,
  `payment_method` varchar(50) COLLATE utf8mb4_unicode_ci DEFAULT 'cash',
  `date_time` varchar(50) COLLATE utf8mb4_unicode_ci NOT NULL,
  `user_name` varchar(50) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `date_created` varchar(50) COLLATE utf8mb4_unicode_ci NOT NULL,
  `shift_id` int DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `gp_received`
--

INSERT INTO `gp_received` (`id`, `gp_id`, `gp_name`, `amount`, `description`, `payment_method`, `date_time`, `user_name`, `date_created`, `shift_id`) VALUES
(1, 1, 'Test General Party', 1500.00, 'Test GP received', 'cash', '2026-07-06', 'admin', '2026-07-06 11:01:38', NULL);

-- --------------------------------------------------------

--
-- Table structure for table `lube_products`
--

CREATE TABLE `lube_products` (
  `id` int NOT NULL,
  `product_code` varchar(50) COLLATE utf8mb4_unicode_ci NOT NULL,
  `product_name` varchar(200) COLLATE utf8mb4_unicode_ci NOT NULL,
  `brand` varchar(100) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `pack_size` varchar(50) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `category` varchar(100) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `purchase_price` decimal(10,2) NOT NULL DEFAULT '0.00',
  `sale_price` decimal(10,2) NOT NULL DEFAULT '0.00',
  `current_stock` decimal(10,2) NOT NULL DEFAULT '0.00',
  `minimum_stock` decimal(10,2) DEFAULT '0.00',
  `barcode` varchar(100) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `status` enum('active','inactive') COLLATE utf8mb4_unicode_ci DEFAULT 'active',
  `created_at` varchar(50) COLLATE utf8mb4_unicode_ci NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `lube_products`
--

INSERT INTO `lube_products` (`id`, `product_code`, `product_name`, `brand`, `pack_size`, `category`, `purchase_price`, `sale_price`, `current_stock`, `minimum_stock`, `barcode`, `status`, `created_at`) VALUES
(1, 'LUBE-20260706-001', 'Shell Helix 5W30', 'Shell', '4L', 'Engine Oil', 2500.00, 3200.00, 32.00, 5.00, NULL, 'active', '2026-07-06 11:01:38');

-- --------------------------------------------------------

--
-- Table structure for table `lube_purchases`
--

CREATE TABLE `lube_purchases` (
  `id` int NOT NULL,
  `purchase_invoice` varchar(100) COLLATE utf8mb4_unicode_ci NOT NULL,
  `supplier_id` int NOT NULL,
  `purchase_date` varchar(50) COLLATE utf8mb4_unicode_ci NOT NULL,
  `subtotal` decimal(10,2) NOT NULL DEFAULT '0.00',
  `discount` decimal(10,2) DEFAULT '0.00',
  `total_amount` decimal(10,2) NOT NULL DEFAULT '0.00',
  `payment_type` varchar(50) COLLATE utf8mb4_unicode_ci DEFAULT 'credit',
  `status` varchar(20) COLLATE utf8mb4_unicode_ci DEFAULT 'completed',
  `notes` text COLLATE utf8mb4_unicode_ci,
  `created_by` varchar(50) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `created_at` varchar(50) COLLATE utf8mb4_unicode_ci NOT NULL,
  `shift_id` int DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `lube_purchases`
--

INSERT INTO `lube_purchases` (`id`, `purchase_invoice`, `supplier_id`, `purchase_date`, `subtotal`, `discount`, `total_amount`, `payment_type`, `status`, `notes`, `created_by`, `created_at`, `shift_id`) VALUES
(1, 'LP-1001', 1, '2026-07-06', 25000.00, 0.00, 25000.00, 'cash', 'completed', 'Test lube purchase cash', 'admin', '2026-07-06 11:03:06', NULL),
(2, 'LP-1002', 1, '2026-07-06', 12500.00, 0.00, 12500.00, 'cash', 'completed', 'Test cash purchase 2', 'admin', '2026-07-06 12:41:54', NULL);

-- --------------------------------------------------------

--
-- Table structure for table `lube_purchase_items`
--

CREATE TABLE `lube_purchase_items` (
  `id` int NOT NULL,
  `purchase_id` int NOT NULL,
  `product_id` int NOT NULL,
  `quantity` decimal(10,2) NOT NULL,
  `purchase_price` decimal(10,2) NOT NULL,
  `total` decimal(10,2) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `lube_purchase_items`
--

INSERT INTO `lube_purchase_items` (`id`, `purchase_id`, `product_id`, `quantity`, `purchase_price`, `total`) VALUES
(1, 1, 1, 10.00, 2500.00, 25000.00),
(2, 2, 1, 5.00, 2500.00, 12500.00);

-- --------------------------------------------------------

--
-- Table structure for table `lube_sales`
--

CREATE TABLE `lube_sales` (
  `id` int NOT NULL,
  `sale_invoice` varchar(100) COLLATE utf8mb4_unicode_ci NOT NULL,
  `sale_date` varchar(50) COLLATE utf8mb4_unicode_ci NOT NULL,
  `customer_type` enum('walkin','credit_customer') COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'walkin',
  `customer_id` int DEFAULT NULL,
  `subtotal` decimal(10,2) NOT NULL DEFAULT '0.00',
  `discount` decimal(10,2) DEFAULT '0.00',
  `total_amount` decimal(10,2) NOT NULL DEFAULT '0.00',
  `payment_method` varchar(50) COLLATE utf8mb4_unicode_ci DEFAULT 'cash',
  `advance_used` decimal(10,2) DEFAULT '0.00',
  `cash_received` decimal(10,2) DEFAULT '0.00',
  `status` varchar(20) COLLATE utf8mb4_unicode_ci DEFAULT 'completed',
  `created_by` varchar(50) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `created_at` varchar(50) COLLATE utf8mb4_unicode_ci NOT NULL,
  `shift_id` int DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `lube_sales`
--

INSERT INTO `lube_sales` (`id`, `sale_invoice`, `sale_date`, `customer_type`, `customer_id`, `subtotal`, `discount`, `total_amount`, `payment_method`, `advance_used`, `cash_received`, `status`, `created_by`, `created_at`, `shift_id`) VALUES
(1, 'LS-1001', '2026-07-06', 'walkin', NULL, 6400.00, 0.00, 6400.00, 'cash', 0.00, 6400.00, 'completed', 'admin', '2026-07-06 11:03:06', NULL),
(2, 'INV-20260708104302', '2026-07-08', 'walkin', NULL, 3200.00, 0.00, 3200.00, 'credit', 0.00, 0.00, 'completed', 'admin', '2026-07-08 10:43:12', NULL);

-- --------------------------------------------------------

--
-- Table structure for table `lube_sale_items`
--

CREATE TABLE `lube_sale_items` (
  `id` int NOT NULL,
  `sale_id` int NOT NULL,
  `product_id` int NOT NULL,
  `quantity` decimal(10,2) NOT NULL,
  `sale_price` decimal(10,2) NOT NULL,
  `total` decimal(10,2) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `lube_sale_items`
--

INSERT INTO `lube_sale_items` (`id`, `sale_id`, `product_id`, `quantity`, `sale_price`, `total`) VALUES
(1, 1, 1, 2.00, 3200.00, 6400.00),
(2, 2, 1, 1.00, 3200.00, 3200.00);

-- --------------------------------------------------------

--
-- Table structure for table `manual_entries`
--

CREATE TABLE `manual_entries` (
  `id` int NOT NULL,
  `serial_no` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `entry_date` date NOT NULL,
  `vehicle_no` varchar(50) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `customer_name` varchar(200) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `hsd_liters` decimal(10,2) DEFAULT '0.00',
  `super_liters` decimal(10,2) DEFAULT '0.00',
  `other_liters` decimal(10,2) DEFAULT '0.00',
  `other_description` varchar(200) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `hsd_amount` decimal(12,2) DEFAULT '0.00',
  `super_amount` decimal(12,2) DEFAULT '0.00',
  `amount` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `other_amount` decimal(12,2) DEFAULT '0.00',
  `total_amount` decimal(12,2) DEFAULT '0.00',
  `hsd_rate` decimal(10,2) DEFAULT NULL,
  `super_rate` decimal(10,2) DEFAULT NULL,
  `other_rate` decimal(10,2) DEFAULT NULL,
  `notes` text COLLATE utf8mb4_unicode_ci,
  `created_by` varchar(50) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `created_at` varchar(50) COLLATE utf8mb4_unicode_ci NOT NULL,
  `updated_by` varchar(50) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `updated_at` varchar(50) COLLATE utf8mb4_unicode_ci DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `manual_entries`
--

INSERT INTO `manual_entries` (`id`, `serial_no`, `entry_date`, `vehicle_no`, `customer_name`, `hsd_liters`, `super_liters`, `other_liters`, `other_description`, `hsd_amount`, `super_amount`, `amount`, `other_amount`, `total_amount`, `hsd_rate`, `super_rate`, `other_rate`, `notes`, `created_by`, `created_at`, `updated_by`, `updated_at`) VALUES
(1, 'MAN-001', '2026-07-06', 'LEB-9999', NULL, 50.00, 0.00, 0.00, '', 0.00, 0.00, '15750', 0.00, 0.00, 314.99, 304.95, 0.00, 'Test manual entry', 'admin', '2026-07-06 11:03:06', NULL, NULL),
(2, 'MAN-002', '2026-07-06', 'LEA-5555', NULL, 20.00, 10.00, 0.00, '', 6400.00, 3049.50, '0', 0.00, 9449.50, 320.00, 304.95, 0.00, 'Test manual entry 2 - amount calc', 'admin', '2026-07-06 12:42:13', NULL, NULL);

-- --------------------------------------------------------

--
-- Table structure for table `nozzles`
--

CREATE TABLE `nozzles` (
  `id` int NOT NULL,
  `tank_id` int NOT NULL,
  `nozzle_name` varchar(100) COLLATE utf8mb4_unicode_ci NOT NULL,
  `meter_reading` decimal(10,2) DEFAULT '0.00',
  `date_time` varchar(50) COLLATE utf8mb4_unicode_ci NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `nozzles`
--

INSERT INTO `nozzles` (`id`, `tank_id`, `nozzle_name`, `meter_reading`, `date_time`) VALUES
(1, 6, 'SUPER METER 1', 224684.00, '2026-07-03 16:25:52'),
(2, 6, 'SUPER METER 2', 311494.00, '2026-07-03 16:26:13'),
(3, 5, 'DIESEL METER 3', 6578843.00, '2026-07-03 16:26:38'),
(4, 5, 'DIESEL METER 4', 5908513.00, '2026-07-03 16:26:55');

-- --------------------------------------------------------

--
-- Table structure for table `nozzle_readings`
--

CREATE TABLE `nozzle_readings` (
  `id` int NOT NULL,
  `shift_id` int NOT NULL,
  `nozzle_id` int NOT NULL,
  `opening_reading` decimal(10,2) NOT NULL,
  `closing_reading` decimal(10,2) NOT NULL,
  `sale_liters` decimal(10,2) NOT NULL,
  `date_time` varchar(50) COLLATE utf8mb4_unicode_ci NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `nozzle_readings`
--

INSERT INTO `nozzle_readings` (`id`, `shift_id`, `nozzle_id`, `opening_reading`, `closing_reading`, `sale_liters`, `date_time`) VALUES
(1, 1, 1, 224544.00, 224644.00, 100.00, '2026-07-06 10:58:58'),
(2, 1, 2, 311354.00, 311454.00, 100.00, '2026-07-06 10:58:58'),
(3, 1, 3, 6578593.00, 6578793.00, 200.00, '2026-07-06 10:58:58'),
(4, 1, 4, 5908313.00, 5908463.00, 150.00, '2026-07-06 10:58:58'),
(5, 2, 1, 224644.00, 224664.00, 20.00, '2026-07-06 11:07:30'),
(6, 2, 2, 311454.00, 311474.00, 20.00, '2026-07-06 11:07:30'),
(7, 2, 3, 6578793.00, 6578813.00, 20.00, '2026-07-06 11:07:30'),
(8, 2, 4, 5908463.00, 5908483.00, 20.00, '2026-07-06 11:07:30'),
(9, 3, 1, 224664.00, 224684.00, 20.00, '2026-07-06 12:41:01'),
(10, 3, 2, 311474.00, 311494.00, 20.00, '2026-07-06 12:41:01'),
(11, 3, 3, 6578813.00, 6578843.00, 30.00, '2026-07-06 12:41:01'),
(12, 3, 4, 5908483.00, 5908513.00, 30.00, '2026-07-06 12:41:01');

-- --------------------------------------------------------

--
-- Table structure for table `purchases`
--

CREATE TABLE `purchases` (
  `id` int NOT NULL,
  `fuel_type_id` int NOT NULL,
  `tank_id` int NOT NULL,
  `supplier_id` int DEFAULT NULL,
  `payment_method` varchar(50) COLLATE utf8mb4_unicode_ci DEFAULT 'credit',
  `quantity` decimal(10,2) NOT NULL,
  `rate` decimal(10,2) NOT NULL,
  `total_amount` decimal(10,2) NOT NULL,
  `do_number` varchar(100) COLLATE utf8mb4_unicode_ci NOT NULL,
  `description` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `date_time` varchar(50) COLLATE utf8mb4_unicode_ci NOT NULL,
  `shift_id` int DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `purchases`
--

INSERT INTO `purchases` (`id`, `fuel_type_id`, `tank_id`, `supplier_id`, `payment_method`, `quantity`, `rate`, `total_amount`, `do_number`, `description`, `date_time`, `shift_id`) VALUES
(2, 1, 6, 1, 'credit', 1500.00, 290.00, 435000.00, 'DO-1002', 'Test Super Purchase Credit', '2026-07-05', NULL),
(3, 2, 5, 1, 'bank', 1000.00, 300.00, 300000.00, 'DO-1001', 'Test Diesel Purchase', '2026-07-05', NULL),
(4, 2, 5, 1, 'credit', 500.00, 300.00, 150000.00, 'DO-BACKDATE-1', 'Backdated test purchase', '2026-06-20', NULL);

-- --------------------------------------------------------

--
-- Table structure for table `rate_revisions`
--

CREATE TABLE `rate_revisions` (
  `id` int NOT NULL,
  `fuel_type_id` int NOT NULL,
  `old_rate` decimal(10,2) NOT NULL,
  `new_rate` decimal(10,2) NOT NULL,
  `stock_quantity` decimal(10,2) NOT NULL,
  `gain_loss` decimal(12,2) NOT NULL,
  `status` varchar(20) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `date_time` varchar(50) COLLATE utf8mb4_unicode_ci NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `rate_revisions`
--

INSERT INTO `rate_revisions` (`id`, `fuel_type_id`, `old_rate`, `new_rate`, `stock_quantity`, `gain_loss`, `status`, `date_time`) VALUES
(1, 2, 314.99, 320.00, 7692.61, 38849.99, 'GAIN', '2026-07-06 11:07:54'),
(2, 2, 320.00, 350.00, 1890.00, 56700.00, 'GAIN', '2026-07-08 10:54:48');

-- --------------------------------------------------------

--
-- Table structure for table `sales`
--

CREATE TABLE `sales` (
  `id` int NOT NULL,
  `sale_amount` decimal(10,2) NOT NULL,
  `fuel_type` varchar(50) COLLATE utf8mb4_unicode_ci NOT NULL,
  `quantity` decimal(10,2) NOT NULL,
  `date_time` varchar(50) COLLATE utf8mb4_unicode_ci NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `shift_cashbook`
--

CREATE TABLE `shift_cashbook` (
  `id` int NOT NULL,
  `shift_id` int NOT NULL,
  `entry_type` enum('opening_balance','fuel_sale','lube_sale','customer_payment','customer_recovery','customer_advance','expense','supplier_payment','lube_purchase','gp_paid','gp_received','employee_payment','employee_recovery','credit_sale_refund') COLLATE utf8mb4_unicode_ci NOT NULL,
  `amount` decimal(12,2) NOT NULL,
  `transaction_type` enum('inflow','outflow') COLLATE utf8mb4_unicode_ci NOT NULL,
  `reference_id` int DEFAULT NULL,
  `reference_table` varchar(50) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `description` text COLLATE utf8mb4_unicode_ci,
  `date_time` varchar(50) COLLATE utf8mb4_unicode_ci NOT NULL,
  `created_by` varchar(50) COLLATE utf8mb4_unicode_ci DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `shift_cashbook`
--

INSERT INTO `shift_cashbook` (`id`, `shift_id`, `entry_type`, `amount`, `transaction_type`, `reference_id`, `reference_table`, `description`, `date_time`, `created_by`) VALUES
(1, 3, 'customer_recovery', 500.00, 'inflow', 2, 'customer_payments', 'Customer Payment Received: Test Customer Ali - Partial recovery', '2026-07-06', 'admin'),
(2, 3, 'expense', 5000.00, 'outflow', 1, 'expenses', 'Expense: General - Shop Rent', '2026-07-06', 'admin'),
(3, 3, 'expense', 3000.00, 'outflow', 2, 'expenses', 'Expense: General - Backdated Electricity Bill', '2026-06-20', 'admin'),
(4, 3, 'supplier_payment', 2000.00, 'outflow', 2, 'supplier_payments', 'Supplier Payment to: Test Fuel Supplier Co - Test supplier payment', '2026-07-06 11:01:38', 'admin'),
(5, 3, 'lube_purchase', 25000.00, 'outflow', 1, 'lube_purchases', 'Lube Purchase: LP-1001 - Test Fuel Supplier Co', '2026-07-06 11:03:06', 'admin'),
(6, 3, 'lube_sale', 6400.00, 'inflow', 1, 'lube_sales', 'Lube Sale (Walk-in): LS-1001', '2026-07-06 11:03:06', 'admin'),
(7, 3, 'gp_received', 1500.00, 'inflow', 1, 'gp_received', 'GP Received from: Test General Party - Test GP received', '2026-07-06', 'admin'),
(8, 3, 'gp_paid', 1000.00, 'outflow', 1, 'gp_paid', 'GP Paid to: Test General Party - Test GP paid', '2026-07-06', 'admin'),
(9, 3, 'employee_payment', 25000.00, 'outflow', 1, 'employee_ledger', 'Employee: Salary - Test Employee Bilal - Monthly Salary Due', '2026-07-06', 'admin'),
(10, 3, 'employee_recovery', 10000.00, 'inflow', 2, 'employee_ledger', 'Employee: Recovery - Test Employee Bilal - Partial salary paid', '2026-07-06', 'admin'),
(11, 4, 'customer_recovery', 500.00, 'inflow', 2, 'customer_payments', 'Customer Payment Received: Test Customer Ali - Partial recovery', '2026-07-06', 'admin'),
(12, 4, 'customer_advance', 1000.00, 'outflow', 5, 'customer_payments', 'Cash Advance Given to Customer: Test Customer Ali - Cash Advance given - Test backdated advance', '2026-06-20', 'admin'),
(13, 4, 'customer_advance', 2000.00, 'outflow', 8, 'customer_payments', 'Cash Advance Given to Customer: Test Customer Ali - Cash Advance given - ', '2026-07-08', 'admin'),
(14, 4, 'expense', 5000.00, 'outflow', 1, 'expenses', 'Expense: General - Shop Rent', '2026-07-06', 'admin'),
(15, 4, 'expense', 3000.00, 'outflow', 2, 'expenses', 'Expense: General - Backdated Electricity Bill', '2026-06-20', 'admin'),
(16, 4, 'supplier_payment', 2000.00, 'outflow', 2, 'supplier_payments', 'Supplier Payment to: Test Fuel Supplier Co - Test supplier payment', '2026-07-06 11:01:38', 'admin'),
(17, 4, 'lube_purchase', 25000.00, 'outflow', 1, 'lube_purchases', 'Lube Purchase: LP-1001 - Test Fuel Supplier Co', '2026-07-06 11:03:06', 'admin'),
(18, 4, 'lube_purchase', 12500.00, 'outflow', 2, 'lube_purchases', 'Lube Purchase: LP-1002 - Test Fuel Supplier Co', '2026-07-06 12:41:54', 'admin'),
(19, 4, 'lube_sale', 6400.00, 'inflow', 1, 'lube_sales', 'Lube Sale (Walk-in): LS-1001', '2026-07-06 11:03:06', 'admin'),
(20, 4, 'lube_sale', 3200.00, 'inflow', 2, 'lube_sales', 'Lube Sale (Walk-in): INV-20260708104302', '2026-07-08 10:43:12', 'admin'),
(21, 4, 'gp_received', 1500.00, 'inflow', 1, 'gp_received', 'GP Received from: Test General Party - Test GP received', '2026-07-06', 'admin'),
(22, 4, 'gp_paid', 1000.00, 'outflow', 1, 'gp_paid', 'GP Paid to: Test General Party - Test GP paid', '2026-07-06', 'admin'),
(23, 4, 'employee_payment', 25000.00, 'outflow', 1, 'employee_ledger', 'Employee: Salary - Test Employee Bilal - Monthly Salary Due', '2026-07-06', 'admin'),
(24, 4, 'employee_recovery', 10000.00, 'inflow', 2, 'employee_ledger', 'Employee: Recovery - Test Employee Bilal - Partial salary paid', '2026-07-06', 'admin'),
(25, 4, 'employee_payment', 10000.00, 'outflow', 3, 'employee_ledger', 'Employee: Advance - Test Employee Bilal - ', '2026-07-08', 'admin'),
(26, 4, 'employee_recovery', 19000.00, 'inflow', 4, 'employee_ledger', 'Employee: Recovery - Test Employee Bilal - ', '2026-07-08', 'admin');

-- --------------------------------------------------------

--
-- Table structure for table `shift_entries`
--

CREATE TABLE `shift_entries` (
  `id` int NOT NULL,
  `shift_name` varchar(20) COLLATE utf8mb4_unicode_ci NOT NULL,
  `date_time` varchar(50) COLLATE utf8mb4_unicode_ci NOT NULL,
  `status` varchar(10) COLLATE utf8mb4_unicode_ci DEFAULT 'OPEN'
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `shift_entries`
--

INSERT INTO `shift_entries` (`id`, `shift_name`, `date_time`, `status`) VALUES
(1, '24 Hours Shift', '2026-07-06', 'CLOSED'),
(2, '24 Hours Shift', '2026-07-07', 'CLOSED'),
(3, '24 Hours Shift', '2026-06-20', 'CLOSED'),
(4, '24 Hours Shift', '2026-07-08', 'OPEN');

-- --------------------------------------------------------

--
-- Table structure for table `shift_nozzle_readings`
--

CREATE TABLE `shift_nozzle_readings` (
  `id` int NOT NULL,
  `shift_id` int NOT NULL,
  `nozzle_number` int NOT NULL,
  `petrol_reading` decimal(12,2) DEFAULT '0.00',
  `diesel_reading` decimal(12,2) DEFAULT '0.00',
  `created_at` timestamp NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` timestamp NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `shift_opening_balance`
--

CREATE TABLE `shift_opening_balance` (
  `id` int NOT NULL,
  `shift_id` int NOT NULL,
  `opening_balance` decimal(12,2) DEFAULT '0.00',
  `date` date NOT NULL,
  `notes` text COLLATE utf8mb4_unicode_ci,
  `updated_by` varchar(50) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `updated_at` varchar(50) COLLATE utf8mb4_unicode_ci NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `stock_movements`
--

CREATE TABLE `stock_movements` (
  `id` int NOT NULL,
  `product_id` int NOT NULL,
  `movement_type` enum('purchase','sale','adjustment') COLLATE utf8mb4_unicode_ci NOT NULL,
  `reference_no` varchar(100) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `quantity_in` decimal(10,2) DEFAULT '0.00',
  `quantity_out` decimal(10,2) DEFAULT '0.00',
  `balance_stock` decimal(10,2) NOT NULL,
  `date_time` varchar(50) COLLATE utf8mb4_unicode_ci NOT NULL,
  `user_name` varchar(50) COLLATE utf8mb4_unicode_ci DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `stock_movements`
--

INSERT INTO `stock_movements` (`id`, `product_id`, `movement_type`, `reference_no`, `quantity_in`, `quantity_out`, `balance_stock`, `date_time`, `user_name`) VALUES
(1, 1, 'purchase', 'OPENING-1', 20.00, 0.00, 20.00, '2026-07-06 11:01:38', 'admin'),
(2, 1, 'purchase', 'LP-1001', 10.00, 0.00, 30.00, '2026-07-06 11:03:06', 'admin'),
(3, 6, 'sale', 'CS-1', 0.00, 20.00, 13047.66, '2026-07-06', 'admin'),
(4, 5, 'sale', 'CS-1', 0.00, 10.00, 8182.61, '2026-06-20', 'admin'),
(5, 1, 'purchase', 'LP-1002', 5.00, 0.00, 33.00, '2026-07-06 12:41:54', 'admin'),
(6, 6, 'sale', 'CS-1', 0.00, 15.00, 13032.66, '2026-07-06', 'admin'),
(7, 6, 'sale', 'CS-1', 0.00, 11.00, 13021.66, '2026-07-08', 'admin');

-- --------------------------------------------------------

--
-- Table structure for table `suppliers`
--

CREATE TABLE `suppliers` (
  `id` int NOT NULL,
  `name` varchar(100) COLLATE utf8mb4_unicode_ci NOT NULL,
  `contact_person` varchar(100) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `phone` varchar(20) COLLATE utf8mb4_unicode_ci NOT NULL,
  `email` varchar(100) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `address` text COLLATE utf8mb4_unicode_ci,
  `opening_balance` decimal(10,2) DEFAULT '0.00',
  `current_balance` decimal(10,2) DEFAULT '0.00',
  `date_time` varchar(50) COLLATE utf8mb4_unicode_ci NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `suppliers`
--

INSERT INTO `suppliers` (`id`, `name`, `contact_person`, `phone`, `email`, `address`, `opening_balance`, `current_balance`, `date_time`) VALUES
(1, 'Test Fuel Supplier Co', 'Mr Ahmed', '03331234567', 'test@example.com', 'Industrial Area Lahore', 5000.00, 613000.00, '2026-07-06 10:56:37');

-- --------------------------------------------------------

--
-- Table structure for table `supplier_payments`
--

CREATE TABLE `supplier_payments` (
  `id` int NOT NULL,
  `supplier_id` int NOT NULL,
  `amount` decimal(10,2) NOT NULL,
  `payment_method` varchar(50) COLLATE utf8mb4_unicode_ci DEFAULT 'cash',
  `notes` text COLLATE utf8mb4_unicode_ci,
  `date_time` varchar(50) COLLATE utf8mb4_unicode_ci NOT NULL,
  `shift_id` int DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `supplier_payments`
--

INSERT INTO `supplier_payments` (`id`, `supplier_id`, `amount`, `payment_method`, `notes`, `date_time`, `shift_id`) VALUES
(1, 1, 5000.00, 'opening_balance', 'Opening balance added', '2026-07-06 10:56:37', NULL),
(2, 1, 2000.00, 'cash', 'Test supplier payment', '2026-07-06 11:01:38', NULL);

-- --------------------------------------------------------

--
-- Table structure for table `tanks`
--

CREATE TABLE `tanks` (
  `id` int NOT NULL,
  `fuel_type_id` int NOT NULL,
  `tank_name` varchar(100) COLLATE utf8mb4_unicode_ci NOT NULL,
  `capacity` decimal(10,2) NOT NULL,
  `current_stock` decimal(10,2) DEFAULT '0.00',
  `date_time` varchar(50) COLLATE utf8mb4_unicode_ci NOT NULL,
  `opening_stock` decimal(10,2) DEFAULT '0.00',
  `purchase_stock` decimal(10,2) DEFAULT '0.00',
  `total_sale` decimal(10,2) DEFAULT '0.00',
  `dip_reading` decimal(10,2) DEFAULT '0.00',
  `loss_gain` decimal(10,2) DEFAULT '0.00',
  `closing_stock` decimal(10,2) DEFAULT '0.00',
  `calibration_type` varchar(50) COLLATE utf8mb4_unicode_ci DEFAULT 'dip_chart' COMMENT 'dip_chart or linear',
  `tank_length` decimal(10,2) DEFAULT NULL COMMENT 'Tank length in mm',
  `tank_diameter` decimal(10,2) DEFAULT NULL COMMENT 'Tank diameter in mm'
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `tanks`
--

INSERT INTO `tanks` (`id`, `fuel_type_id`, `tank_name`, `capacity`, `current_stock`, `date_time`, `opening_stock`, `purchase_stock`, `total_sale`, `dip_reading`, `loss_gain`, `closing_stock`, `calibration_type`, `tank_length`, `tank_diameter`) VALUES
(5, 2, 'DIESEL', 25000.00, 8182.61, '2026-07-03 16:24:34', 840.00, 9500.00, 2157.39, 0.00, 0.00, 0.00, 'dip_chart', NULL, NULL),
(6, 1, 'SUPER', 15000.00, 13021.66, '2026-07-03 16:25:11', 3614.00, 9500.00, 92.34, 0.00, 0.00, 0.00, 'dip_chart', NULL, NULL);

-- --------------------------------------------------------

--
-- Table structure for table `tank_calibration`
--

CREATE TABLE `tank_calibration` (
  `id` int NOT NULL,
  `fuel_type_id` int NOT NULL,
  `dip_meter` decimal(10,4) NOT NULL COMMENT 'Dip height in meters',
  `volume_liters` decimal(12,2) NOT NULL COMMENT 'Volume in liters at this dip'
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `tank_calibration`
--

INSERT INTO `tank_calibration` (`id`, `fuel_type_id`, `dip_meter`, `volume_liters`) VALUES
(1, 1, 0.0050, 2.64),
(2, 1, 0.0100, 7.46),
(3, 1, 0.0150, 13.69),
(4, 1, 0.0200, 21.07),
(5, 1, 0.0250, 29.42),
(6, 1, 0.0300, 38.65),
(7, 1, 0.0350, 48.68),
(8, 1, 0.0400, 59.44),
(9, 1, 0.0450, 70.87),
(10, 1, 0.0500, 82.96),
(11, 1, 0.0550, 95.64),
(12, 1, 0.0600, 108.91),
(13, 1, 0.0650, 122.72),
(14, 1, 0.0700, 137.06),
(15, 1, 0.0750, 151.90),
(16, 1, 0.0800, 167.23),
(17, 1, 0.0850, 183.03),
(18, 1, 0.0900, 199.29),
(19, 1, 0.0950, 215.98),
(20, 1, 0.1000, 233.10),
(21, 1, 0.1050, 250.64),
(22, 1, 0.1100, 268.57),
(23, 1, 0.1150, 286.90),
(24, 1, 0.1200, 305.61),
(25, 1, 0.1250, 324.69),
(26, 1, 0.1300, 344.14),
(27, 1, 0.1350, 363.94),
(28, 1, 0.1400, 384.09),
(29, 1, 0.1450, 404.58),
(30, 1, 0.1500, 425.40),
(31, 1, 0.1550, 446.54),
(32, 1, 0.1600, 468.01),
(33, 1, 0.1650, 489.79),
(34, 1, 0.1700, 511.87),
(35, 1, 0.1750, 534.26),
(36, 1, 0.1800, 556.95),
(37, 1, 0.1850, 579.92),
(38, 1, 0.1900, 603.18),
(39, 1, 0.1950, 626.72),
(40, 1, 0.2000, 650.54),
(41, 1, 0.2050, 674.62),
(42, 1, 0.2100, 698.98),
(43, 1, 0.2150, 723.60),
(44, 1, 0.2200, 748.47),
(45, 1, 0.2250, 773.60),
(46, 1, 0.2300, 798.98),
(47, 1, 0.2350, 824.61),
(48, 1, 0.2400, 850.48),
(49, 1, 0.2450, 876.60),
(50, 1, 0.2500, 902.94),
(51, 1, 0.2550, 929.53),
(52, 1, 0.2600, 956.34),
(53, 1, 0.2650, 983.37),
(54, 1, 0.2700, 1010.63),
(55, 1, 0.2750, 1038.11),
(56, 1, 0.2800, 1065.81),
(57, 1, 0.2850, 1093.73),
(58, 1, 0.2900, 1121.85),
(59, 1, 0.2950, 1150.18),
(60, 1, 0.3000, 1178.72),
(61, 1, 0.3050, 1207.47),
(62, 1, 0.3100, 1236.41),
(63, 1, 0.3150, 1265.55),
(64, 1, 0.3200, 1294.89),
(65, 1, 0.3250, 1324.42),
(66, 1, 0.3300, 1354.15),
(67, 1, 0.3350, 1384.06),
(68, 1, 0.3400, 1414.16),
(69, 1, 0.3450, 1444.44),
(70, 1, 0.3500, 1474.90),
(71, 1, 0.3550, 1505.55),
(72, 1, 0.3600, 1536.37),
(73, 1, 0.3650, 1567.87),
(74, 1, 0.3700, 1598.54),
(75, 1, 0.3750, 1629.89),
(76, 1, 0.3800, 1661.40),
(77, 1, 0.3850, 1693.07),
(78, 1, 0.3900, 1724.92),
(79, 1, 0.3950, 1756.93),
(80, 1, 0.4000, 1789.10),
(81, 1, 0.4050, 1821.42),
(82, 1, 0.4100, 1853.92),
(83, 1, 0.4150, 1886.56),
(84, 1, 0.4200, 1919.36),
(85, 1, 0.4250, 1952.31),
(86, 1, 0.4300, 1985.42),
(87, 1, 0.4350, 2018.67),
(88, 1, 0.4400, 2052.07),
(89, 1, 0.4450, 2085.62),
(90, 1, 0.4500, 2119.31),
(91, 1, 0.4550, 2153.15),
(92, 1, 0.4600, 2187.12),
(93, 1, 0.4650, 2221.24),
(94, 1, 0.4700, 2255.49),
(95, 1, 0.4750, 2289.88),
(96, 1, 0.4800, 2324.41),
(97, 1, 0.4850, 2359.06),
(98, 1, 0.4900, 2393.86),
(99, 1, 0.4950, 2428.78),
(100, 1, 0.5000, 2463.00),
(101, 1, 0.5050, 2499.01),
(102, 1, 0.5100, 2534.31),
(103, 1, 0.5150, 2569.74),
(104, 1, 0.5200, 2605.30),
(105, 1, 0.5250, 2640.97),
(106, 1, 0.5300, 2676.77),
(107, 1, 0.5350, 2712.69),
(108, 1, 0.5400, 2748.72),
(109, 1, 0.5450, 2784.87),
(110, 1, 0.5500, 2821.14),
(111, 1, 0.5550, 2857.52),
(112, 1, 0.5600, 2894.02),
(113, 1, 0.5650, 2930.62),
(114, 1, 0.5700, 2967.34),
(115, 1, 0.5750, 3004.17),
(116, 1, 0.5800, 3041.10),
(117, 1, 0.5850, 3078.14),
(118, 1, 0.5900, 3115.29),
(119, 1, 0.5950, 3152.54),
(120, 1, 0.6000, 3189.89),
(121, 1, 0.6050, 3227.35),
(122, 1, 0.6100, 3264.87),
(123, 1, 0.6150, 3302.57),
(124, 1, 0.6200, 3340.32),
(125, 1, 0.6250, 3378.18),
(126, 1, 0.6300, 3416.12),
(127, 1, 0.6350, 3454.12),
(128, 1, 0.6400, 3492.12),
(129, 1, 0.6450, 3530.12),
(130, 1, 0.6500, 3568.12),
(131, 1, 0.6550, 3606.12),
(132, 1, 0.6600, 3644.12),
(133, 1, 0.6650, 3682.12),
(134, 1, 0.6700, 3720.12),
(135, 1, 0.6750, 3758.12),
(136, 1, 0.6800, 3796.12),
(137, 1, 0.6850, 3834.12),
(138, 1, 0.6900, 3872.12),
(139, 1, 0.6950, 3910.12),
(140, 1, 0.7000, 3948.12),
(141, 1, 0.7050, 3986.12),
(142, 1, 0.7100, 4024.12),
(143, 1, 0.7150, 4062.12),
(144, 1, 0.7200, 4100.12),
(145, 1, 0.7250, 4138.12),
(146, 1, 0.7300, 4176.12),
(147, 1, 0.7350, 4214.12),
(148, 1, 0.7400, 4252.12),
(149, 1, 0.7450, 4290.12),
(150, 1, 0.7500, 4328.12),
(151, 1, 0.7550, 4366.12),
(152, 1, 0.7600, 4404.12),
(153, 1, 0.7650, 4442.12),
(192, 1, 0.7700, 4513.44),
(193, 1, 0.7750, 4553.72),
(194, 1, 0.7800, 4594.07),
(195, 1, 0.7850, 4634.48),
(196, 1, 0.7900, 4674.96),
(197, 1, 0.7950, 4715.50),
(198, 1, 0.8000, 4756.10),
(199, 1, 0.8050, 4796.76),
(200, 1, 0.8100, 4837.41),
(201, 1, 0.8150, 4878.26),
(202, 1, 0.8200, 4919.09),
(203, 1, 0.8250, 4959.92),
(204, 1, 0.8300, 5004.84),
(205, 1, 0.8350, 5051.77),
(206, 1, 0.8400, 5103.69),
(207, 1, 0.8450, 5156.60),
(208, 1, 0.8500, 5207.53),
(209, 1, 0.8550, 5261.45),
(210, 1, 0.8600, 5315.38),
(211, 1, 0.8650, 5369.30),
(212, 1, 0.8700, 5427.24),
(213, 1, 0.8750, 5475.17),
(214, 1, 0.8800, 5523.11),
(215, 1, 0.8850, 5571.04),
(216, 1, 0.8900, 5621.02),
(217, 1, 0.8950, 5670.97),
(218, 1, 0.9000, 5729.91),
(219, 1, 0.9050, 5789.85),
(220, 1, 0.9100, 5838.79),
(221, 1, 0.9150, 5887.72),
(222, 1, 0.9200, 5936.65),
(223, 1, 0.9250, 5985.58),
(224, 1, 0.9300, 6034.51),
(225, 1, 0.9350, 6083.44),
(226, 1, 0.9400, 6132.37),
(227, 1, 0.9450, 6181.30),
(228, 1, 0.9500, 6230.23),
(229, 1, 0.9550, 6279.16),
(230, 1, 0.9600, 6328.09),
(231, 1, 0.9650, 6377.01),
(232, 1, 0.9700, 6425.94),
(233, 1, 0.9750, 6474.87),
(234, 1, 0.9800, 6523.80),
(235, 1, 0.9850, 6572.73),
(236, 1, 0.9900, 6621.66),
(237, 1, 0.9950, 6670.59),
(238, 1, 1.0000, 6719.52),
(239, 1, 1.0050, 6768.45),
(240, 1, 1.0100, 6817.38),
(241, 1, 1.0150, 6866.30),
(242, 1, 1.0200, 6915.23),
(243, 1, 1.0250, 6964.15),
(244, 1, 1.0300, 7013.07),
(245, 1, 1.0350, 7062.99),
(246, 1, 1.0400, 7111.91),
(247, 1, 1.0450, 7160.83),
(248, 1, 1.0500, 7209.75),
(249, 1, 1.0550, 7258.67),
(250, 1, 1.0600, 7307.58),
(251, 1, 1.0650, 7356.50),
(252, 1, 1.0700, 7405.42),
(253, 1, 1.0750, 7454.34),
(254, 1, 1.0800, 7503.26),
(255, 1, 1.0850, 7552.17),
(256, 1, 1.0900, 7601.09),
(257, 1, 1.0950, 7650.01),
(258, 1, 1.1000, 7698.93),
(259, 1, 1.1050, 7747.85),
(260, 1, 1.1100, 7796.76),
(261, 1, 1.1150, 7845.68),
(262, 1, 1.1200, 7894.60),
(263, 1, 1.1250, 7943.52),
(264, 1, 1.1300, 7992.44),
(265, 1, 1.1350, 8041.35),
(266, 1, 1.1400, 8090.27),
(267, 1, 1.1450, 8139.18),
(268, 1, 1.1500, 8188.09),
(269, 1, 1.1550, 8237.00),
(270, 1, 1.1600, 8285.90),
(271, 1, 1.1650, 8334.81),
(272, 1, 1.1700, 8383.72),
(273, 1, 1.1750, 8432.63),
(274, 1, 1.1800, 8481.54),
(275, 1, 1.1850, 8530.44),
(276, 1, 1.1900, 8579.35),
(277, 1, 1.1950, 8628.26),
(278, 1, 1.2000, 8677.17),
(279, 1, 1.2050, 8726.08),
(280, 1, 1.2100, 8774.99),
(281, 1, 1.2150, 8823.90),
(282, 1, 1.2200, 8872.81),
(283, 1, 1.2250, 8921.72),
(284, 1, 1.2300, 8970.63),
(285, 1, 1.2350, 9019.54),
(286, 1, 1.2400, 9068.45),
(287, 1, 1.2450, 9117.36),
(288, 1, 1.2500, 9166.27),
(289, 1, 1.2550, 9215.18),
(290, 1, 1.2600, 9264.09),
(291, 1, 1.2650, 9313.00),
(292, 1, 1.2700, 9361.91),
(293, 1, 1.2750, 9410.82),
(294, 1, 1.2800, 9459.73),
(295, 1, 1.2850, 9508.64),
(296, 1, 1.2900, 9557.55),
(297, 1, 1.2950, 9606.46),
(298, 1, 1.3000, 9655.37),
(299, 1, 1.3050, 9704.28),
(300, 1, 1.3100, 9753.19),
(301, 1, 1.3150, 9802.10),
(302, 1, 1.3200, 9851.01),
(303, 1, 1.3250, 9899.92),
(304, 1, 1.3300, 9948.83),
(305, 1, 1.3350, 9997.74),
(306, 1, 1.3400, 10046.65),
(307, 1, 1.3450, 10095.56),
(308, 1, 1.3500, 10144.47),
(309, 1, 1.3550, 10193.38),
(310, 1, 1.3600, 10242.29),
(311, 1, 1.3650, 10291.20),
(312, 1, 1.3700, 10340.11),
(313, 1, 1.3750, 10389.02),
(314, 1, 1.3800, 10437.93),
(315, 1, 1.3850, 10486.84),
(316, 1, 1.3900, 10535.75),
(317, 1, 1.3950, 10584.66),
(318, 1, 1.4000, 10633.57),
(319, 1, 1.4050, 10682.48),
(320, 1, 1.4100, 10731.39),
(321, 1, 1.4150, 10780.30),
(322, 1, 1.4200, 10829.21),
(323, 1, 1.4250, 10878.12),
(324, 1, 1.4300, 10927.03),
(325, 1, 1.4350, 10975.94),
(326, 1, 1.4400, 11024.85),
(327, 1, 1.4450, 11073.76),
(328, 1, 1.4500, 11122.67),
(329, 1, 1.4550, 11171.58),
(330, 1, 1.4600, 11220.49),
(331, 1, 1.4650, 11269.40),
(332, 1, 1.4700, 11318.31),
(333, 1, 1.4750, 11367.22),
(334, 1, 1.4800, 11416.13),
(335, 1, 1.4850, 11465.04),
(336, 1, 1.4900, 11513.95),
(337, 1, 1.4950, 11562.86),
(338, 1, 1.5000, 11611.77),
(339, 1, 1.5050, 11660.68),
(340, 1, 1.5100, 11709.59),
(341, 1, 1.5150, 11758.50),
(342, 1, 1.5200, 11807.41),
(343, 1, 1.5250, 11856.32),
(344, 1, 1.5300, 11905.23),
(345, 1, 1.5350, 11954.14),
(346, 1, 1.5400, 12003.05),
(347, 1, 1.5450, 12051.96),
(348, 1, 1.5500, 12100.87),
(349, 1, 1.5550, 12149.78),
(350, 1, 1.5600, 12198.69),
(351, 1, 1.5650, 12247.60),
(352, 1, 1.5700, 12296.51),
(353, 1, 1.5750, 12345.42),
(354, 1, 1.5800, 12394.33),
(355, 1, 1.5850, 12443.24),
(356, 1, 1.5900, 12492.15),
(357, 1, 1.5950, 12541.06),
(358, 1, 1.6000, 12589.97),
(359, 1, 1.6050, 12638.88),
(360, 1, 1.6100, 12687.79),
(361, 1, 1.6150, 12736.70),
(362, 1, 1.6200, 12785.61),
(363, 1, 1.6250, 12834.52),
(364, 1, 1.6300, 12883.43),
(365, 1, 1.6350, 11745.45),
(366, 1, 1.6400, 11784.68),
(367, 1, 1.6450, 11823.83),
(368, 1, 1.6500, 11862.90),
(369, 1, 1.6550, 11901.86),
(370, 1, 1.6600, 11940.79),
(371, 1, 1.6650, 11979.61),
(372, 1, 1.6700, 12018.34),
(373, 1, 1.6750, 12056.99),
(374, 1, 1.6800, 12095.54),
(375, 1, 1.6850, 12134.01),
(376, 1, 1.6900, 12172.39),
(377, 1, 1.6950, 12210.68),
(378, 1, 1.7000, 12248.87),
(379, 1, 1.7050, 12286.97),
(380, 1, 1.7100, 12324.98),
(381, 1, 1.7150, 12362.89),
(382, 1, 1.7200, 12400.70),
(383, 1, 1.7250, 12438.42),
(384, 1, 1.7300, 12476.04),
(385, 1, 1.7350, 12513.55),
(386, 1, 1.7400, 12550.97),
(387, 1, 1.7450, 12578.28),
(388, 1, 1.7500, 12606.49),
(389, 1, 1.7550, 12634.59),
(390, 1, 1.7600, 12662.69),
(391, 1, 1.7650, 12690.79),
(392, 1, 1.7700, 12708.89),
(393, 1, 1.7750, 12726.99),
(394, 1, 1.7800, 12744.99),
(395, 1, 1.7850, 12762.99),
(396, 1, 1.7900, 12780.99),
(397, 1, 1.7950, 12800.98),
(398, 1, 1.8000, 12820.98),
(399, 1, 1.8050, 12840.98),
(400, 1, 1.8100, 12860.98),
(401, 1, 1.8150, 12880.98),
(402, 1, 1.8200, 12890.98),
(403, 1, 1.8250, 12900.98),
(404, 1, 1.8300, 12910.98),
(405, 1, 1.8350, 12920.98),
(406, 1, 1.8400, 12930.98),
(407, 1, 1.8450, 12940.97),
(408, 1, 1.8500, 12950.97),
(409, 1, 1.8550, 12960.97),
(410, 1, 1.8600, 12970.97),
(411, 1, 1.8650, 12980.97),
(412, 1, 1.8700, 12990.97),
(413, 1, 1.8750, 13000.97),
(414, 1, 1.8800, 13010.97),
(415, 1, 1.8850, 13020.97),
(416, 1, 1.8900, 13030.97),
(417, 1, 1.8950, 13040.96),
(418, 1, 1.9000, 13050.96),
(419, 1, 1.9050, 13060.96),
(420, 1, 1.9100, 13070.96),
(421, 1, 1.9150, 13080.96),
(422, 1, 1.9200, 13819.69),
(423, 1, 1.9250, 13852.43),
(424, 1, 1.9300, 13885.01),
(425, 1, 1.9350, 13917.43),
(426, 1, 1.9400, 13949.70),
(427, 1, 1.9450, 13981.81),
(428, 1, 1.9500, 14013.75),
(429, 1, 1.9550, 14045.53),
(430, 1, 1.9600, 14077.14),
(431, 1, 1.9650, 14108.59),
(432, 1, 1.9700, 14139.86),
(433, 1, 1.9750, 14170.96),
(434, 1, 1.9800, 14201.89),
(435, 1, 1.9850, 14232.85),
(436, 1, 1.9900, 14263.91),
(437, 1, 1.9950, 14294.97),
(438, 1, 2.0000, 14325.02),
(439, 1, 2.0050, 14356.08),
(440, 1, 2.0100, 14387.14),
(441, 1, 2.0150, 14418.20),
(442, 1, 2.0200, 14449.26),
(443, 1, 2.0250, 14480.32),
(444, 1, 2.0300, 14511.38),
(445, 1, 2.0350, 14542.44),
(446, 1, 2.0400, 14573.50),
(447, 1, 2.0450, 14604.56),
(448, 1, 2.0500, 14635.62),
(449, 1, 2.0550, 14666.68),
(450, 1, 2.0600, 14697.74),
(451, 1, 2.0650, 14728.80),
(452, 1, 2.0700, 14759.86),
(453, 1, 2.0750, 14790.92),
(454, 1, 2.0800, 14821.98),
(455, 1, 2.0850, 14852.04),
(456, 1, 2.0900, 14883.10),
(457, 1, 2.0950, 14914.16),
(458, 1, 2.1000, 14945.22),
(459, 1, 2.1050, 14976.28),
(460, 1, 2.1100, 15007.29),
(461, 1, 2.1150, 15038.30),
(462, 1, 2.1200, 15069.31),
(463, 1, 2.1250, 15100.32),
(464, 1, 2.1300, 15131.33),
(465, 1, 2.1350, 15162.34),
(466, 1, 2.1400, 15193.35),
(467, 1, 2.1450, 15224.36),
(468, 1, 2.1500, 15255.37),
(469, 1, 2.1550, 15286.38),
(470, 1, 2.1600, 15317.39),
(471, 1, 2.1650, 15348.40),
(472, 1, 2.1700, 15379.41),
(473, 1, 2.1750, 15410.42),
(474, 1, 2.1800, 15441.43),
(475, 1, 2.1850, 15472.44),
(476, 1, 2.1900, 15503.45),
(477, 1, 2.1950, 15534.46),
(478, 1, 2.2000, 15565.47),
(479, 1, 2.2050, 15596.48),
(480, 1, 2.2100, 15627.49),
(481, 1, 2.2150, 15658.50),
(482, 1, 2.2200, 15689.51),
(483, 1, 2.2250, 15720.52),
(484, 1, 2.2300, 15751.53),
(485, 1, 2.2350, 15782.54),
(486, 1, 2.2400, 15813.55),
(487, 1, 2.2450, 15844.56),
(488, 1, 2.2500, 15875.57),
(489, 1, 2.2550, 15906.58),
(490, 1, 2.2600, 15937.59),
(491, 1, 2.2650, 15968.60),
(492, 1, 2.2700, 15999.61),
(493, 1, 2.2750, 16030.62),
(494, 1, 2.2800, 16061.63),
(495, 1, 2.2850, 16092.64),
(496, 1, 2.2900, 16123.65),
(497, 1, 2.2950, 16154.66),
(498, 1, 2.3000, 16185.67),
(499, 1, 2.3050, 16216.68),
(500, 1, 2.3100, 16247.69),
(501, 1, 2.3150, 16278.70),
(502, 1, 2.3200, 16309.71),
(503, 1, 2.3250, 16340.72),
(504, 1, 2.3300, 16371.73),
(505, 1, 2.3350, 16392.74),
(506, 1, 2.3400, 16413.75),
(507, 1, 2.3450, 16434.76),
(508, 1, 2.3500, 16455.77),
(509, 1, 2.3550, 16476.78),
(510, 1, 2.3600, 16497.79),
(511, 1, 2.3650, 16518.80),
(512, 1, 2.3700, 16539.81),
(513, 1, 2.3750, 16560.82),
(514, 1, 2.3800, 16581.83),
(515, 1, 2.3850, 16602.84),
(516, 1, 2.3900, 16623.85),
(517, 1, 2.3950, 16644.86),
(518, 1, 2.4000, 16665.87),
(519, 1, 2.4050, 16686.88),
(520, 1, 2.4100, 16707.89),
(521, 1, 2.4150, 16728.90),
(522, 1, 2.4200, 16749.91),
(523, 1, 2.4250, 16770.92),
(524, 1, 2.4300, 16791.93),
(525, 1, 2.4350, 16812.94),
(526, 1, 2.4400, 16834.95),
(527, 1, 2.4450, 16855.96),
(528, 1, 2.4500, 16877.97),
(529, 1, 2.4550, 16898.98),
(530, 1, 2.4600, 16920.99),
(531, 1, 2.4650, 16942.00),
(532, 1, 2.4700, 16963.01),
(533, 1, 2.4750, 16984.02),
(534, 1, 2.4800, 17004.03),
(535, 1, 2.4850, 17025.04),
(536, 1, 2.4900, 17046.05),
(537, 1, 2.4950, 17066.06),
(538, 1, 2.5000, 17087.07),
(539, 1, 2.5050, 17107.08),
(540, 1, 2.5100, 17128.09),
(541, 1, 2.5150, 17148.10),
(542, 1, 2.5200, 17168.11),
(543, 1, 2.5250, 17188.12),
(544, 1, 2.5300, 17208.13),
(545, 1, 2.5350, 17228.14),
(546, 1, 2.5400, 17248.15),
(547, 1, 2.5450, 17268.16),
(548, 1, 2.5500, 17288.17),
(549, 1, 2.5550, 17308.18),
(550, 1, 2.5600, 17328.19),
(551, 1, 2.5650, 17348.20),
(552, 1, 2.5700, 17368.21),
(553, 1, 2.5750, 17388.22),
(554, 1, 2.5800, 17408.23),
(555, 1, 2.5850, 17428.24),
(556, 1, 2.5900, 17448.25),
(557, 2, 0.0050, 3.40),
(558, 2, 0.0100, 9.61),
(559, 2, 0.0150, 17.65),
(560, 2, 0.0200, 27.16),
(561, 2, 0.0250, 37.93),
(562, 2, 0.0300, 49.83),
(563, 2, 0.0350, 62.76),
(564, 2, 0.0400, 76.63),
(565, 2, 0.0450, 91.39),
(566, 2, 0.0500, 106.97),
(567, 2, 0.0550, 123.34),
(568, 2, 0.0600, 140.45),
(569, 2, 0.0650, 158.27),
(570, 2, 0.0700, 176.77),
(571, 2, 0.0750, 195.93),
(572, 2, 0.0800, 215.72),
(573, 2, 0.0850, 236.11),
(574, 2, 0.0900, 257.10),
(575, 2, 0.0950, 278.65),
(576, 2, 0.1000, 300.76),
(577, 2, 0.1050, 323.40),
(578, 2, 0.1100, 346.56),
(579, 2, 0.1150, 370.24),
(580, 2, 0.1200, 394.40),
(581, 2, 0.1250, 419.06),
(582, 2, 0.1300, 444.18),
(583, 2, 0.1350, 469.77),
(584, 2, 0.1400, 495.81),
(585, 2, 0.1450, 522.28),
(586, 2, 0.1500, 549.20),
(587, 2, 0.1550, 576.53),
(588, 2, 0.1600, 604.29),
(589, 2, 0.1650, 632.45),
(590, 2, 0.1700, 661.01),
(591, 2, 0.1750, 689.96),
(592, 2, 0.1800, 719.30),
(593, 2, 0.1850, 749.02),
(594, 2, 0.1900, 779.11),
(595, 2, 0.1950, 809.57),
(596, 2, 0.2000, 840.39),
(597, 2, 0.2050, 871.56),
(598, 2, 0.2100, 903.08),
(599, 2, 0.2150, 934.95),
(600, 2, 0.2200, 957.15),
(601, 2, 0.2250, 989.69),
(602, 2, 0.2300, 1023.55),
(603, 2, 0.2350, 1065.74),
(604, 2, 0.2400, 1099.25),
(605, 2, 0.2450, 1133.08),
(606, 2, 0.2500, 1167.21),
(607, 2, 0.2550, 1201.65),
(608, 2, 0.2600, 1236.39),
(609, 2, 0.2650, 1271.43),
(610, 2, 0.2700, 1306.76),
(611, 2, 0.2750, 1342.38),
(612, 2, 0.2800, 1378.29),
(613, 2, 0.2850, 1414.48),
(614, 2, 0.2900, 1450.95),
(615, 2, 0.2950, 1487.70),
(616, 2, 0.3000, 1524.71),
(617, 2, 0.3050, 1562.00),
(618, 2, 0.3100, 1599.55),
(619, 2, 0.3150, 1637.36),
(620, 2, 0.3200, 1675.44),
(621, 2, 0.3250, 1713.76),
(622, 2, 0.3300, 1752.35),
(623, 2, 0.3350, 1791.18),
(624, 2, 0.3400, 1830.25),
(625, 2, 0.3450, 1869.58),
(626, 2, 0.3500, 1909.14),
(627, 2, 0.3550, 1948.94),
(628, 2, 0.3600, 1988.98),
(629, 2, 0.3650, 2029.25),
(630, 2, 0.3700, 2069.76),
(631, 2, 0.3750, 2110.48),
(632, 2, 0.3800, 2151.44),
(633, 2, 0.3850, 2192.62),
(634, 2, 0.3900, 2234.02),
(635, 2, 0.3950, 2275.64),
(636, 2, 0.4000, 2317.48),
(637, 2, 0.4050, 2359.53),
(638, 2, 0.4100, 2401.79),
(639, 2, 0.4150, 2444.25),
(640, 2, 0.4200, 2486.90),
(641, 2, 0.4250, 2529.81),
(642, 2, 0.4300, 2572.90),
(643, 2, 0.4350, 2616.18),
(644, 2, 0.4400, 2659.66),
(645, 2, 0.4450, 2703.34),
(646, 2, 0.4500, 2747.21),
(647, 2, 0.4550, 2791.28),
(648, 2, 0.4600, 2835.54),
(649, 2, 0.4650, 2879.98),
(650, 2, 0.4700, 2924.61),
(651, 2, 0.4750, 2969.43),
(652, 2, 0.4800, 3015.13),
(653, 2, 0.4850, 3059.60),
(654, 2, 0.4900, 3104.96),
(655, 2, 0.4950, 3150.50),
(656, 2, 0.5000, 3196.21),
(657, 2, 0.5050, 3242.09),
(658, 2, 0.5100, 3288.15),
(659, 2, 0.5150, 3334.37),
(660, 2, 0.5200, 3380.77),
(661, 2, 0.5250, 3427.33),
(662, 2, 0.5300, 3474.05),
(663, 2, 0.5350, 3520.94),
(664, 2, 0.5400, 3567.99),
(665, 2, 0.5450, 3615.21),
(666, 2, 0.5500, 3662.57),
(667, 2, 0.5550, 3710.10),
(668, 2, 0.5600, 3757.78),
(669, 2, 0.5650, 3805.62),
(670, 2, 0.5700, 3853.60),
(671, 2, 0.5750, 3901.74),
(672, 2, 0.5800, 3950.03),
(673, 2, 0.5850, 3998.46),
(674, 2, 0.5900, 4047.04),
(675, 2, 0.5950, 4095.77),
(676, 2, 0.6000, 4143.64),
(677, 2, 0.6050, 4193.65),
(678, 2, 0.6100, 4242.80),
(679, 2, 0.6150, 4292.09),
(680, 2, 0.6200, 4341.51),
(681, 2, 0.6250, 4391.08),
(682, 2, 0.6300, 4440.77),
(683, 2, 0.6350, 4490.60),
(684, 2, 0.6400, 4540.57),
(685, 2, 0.6450, 4590.66),
(686, 2, 0.6500, 4640.88),
(687, 2, 0.6550, 4691.23),
(688, 2, 0.6600, 4741.70),
(689, 2, 0.6650, 4792.31),
(690, 2, 0.6700, 4843.03),
(691, 2, 0.6750, 4893.88),
(692, 2, 0.6800, 4944.85),
(693, 2, 0.6850, 4995.94),
(694, 2, 0.6900, 5047.14),
(695, 2, 0.6950, 5098.47),
(696, 2, 0.7000, 5149.91),
(697, 2, 0.7050, 5201.46),
(698, 2, 0.7100, 5253.13),
(699, 2, 0.7150, 5304.92),
(700, 2, 0.7200, 5356.81),
(701, 2, 0.7250, 5408.81),
(702, 2, 0.7300, 5460.93),
(703, 2, 0.7350, 5513.13),
(704, 2, 0.7400, 5565.47),
(705, 2, 0.7450, 5617.90),
(706, 2, 0.7500, 5670.44),
(707, 2, 0.7550, 5723.08),
(708, 2, 0.7600, 5775.82),
(709, 2, 0.7650, 5828.66),
(710, 2, 0.7700, 5881.60),
(711, 2, 0.7750, 5934.64),
(712, 2, 0.7800, 5987.77),
(713, 2, 0.7850, 6041.00),
(714, 2, 0.7900, 6094.00),
(715, 2, 0.7950, 6147.75),
(716, 2, 0.8000, 6201.26),
(717, 2, 0.8050, 6254.87),
(718, 2, 0.8100, 6308.56),
(719, 2, 0.8150, 6362.35),
(720, 2, 0.8200, 6416.22),
(721, 2, 0.8250, 6470.18),
(722, 2, 0.8300, 6524.23),
(723, 2, 0.8350, 6578.36),
(724, 2, 0.8400, 6623.57),
(725, 2, 0.8450, 6668.87),
(726, 2, 0.8500, 6714.25),
(727, 2, 0.8550, 6779.71),
(728, 2, 0.8600, 6820.44),
(729, 2, 0.8650, 6875.57),
(730, 2, 0.8700, 6925.84),
(731, 2, 0.8750, 6976.11),
(732, 2, 0.8800, 7026.38),
(733, 2, 0.8850, 7077.65),
(734, 2, 0.8900, 7128.92),
(735, 2, 0.8950, 7180.19),
(736, 2, 0.9000, 7230.46),
(737, 2, 0.9050, 7281.73),
(738, 2, 0.9100, 7330.99),
(739, 2, 0.9150, 7380.27),
(740, 2, 0.9200, 7421.60),
(741, 2, 0.9250, 7472.93),
(742, 2, 0.9300, 7523.25),
(743, 2, 0.9350, 7574.57),
(744, 2, 0.9400, 7624.90),
(745, 2, 0.9450, 7675.23),
(746, 2, 0.9500, 7726.56),
(747, 2, 0.9550, 7777.89),
(748, 2, 0.9600, 7827.22),
(749, 2, 0.9650, 7878.55),
(750, 2, 0.9700, 7928.88),
(751, 2, 0.9750, 7980.15),
(752, 2, 0.9800, 8031.42),
(753, 2, 0.9850, 8082.69),
(754, 2, 0.9900, 8132.96),
(755, 2, 0.9950, 8183.24),
(756, 2, 1.0000, 8233.52),
(757, 2, 1.0050, 8283.80),
(758, 2, 1.0100, 8333.88),
(759, 2, 1.0150, 8383.96),
(760, 2, 1.0200, 8433.94),
(761, 2, 1.0250, 8483.92),
(762, 2, 1.0300, 8533.90),
(763, 2, 1.0350, 8583.88),
(764, 2, 1.0400, 8633.86),
(765, 2, 1.0450, 8683.84),
(766, 2, 1.0500, 8733.82),
(767, 2, 1.0550, 8783.80),
(768, 2, 1.0600, 8833.78),
(769, 2, 1.0650, 8883.76),
(770, 2, 1.0700, 8933.74),
(771, 2, 1.0750, 8983.72),
(772, 2, 1.0800, 9033.70),
(773, 2, 1.0850, 9083.68),
(774, 2, 1.0900, 9133.66),
(775, 2, 1.0950, 9183.64),
(776, 2, 1.1000, 9233.62),
(777, 2, 1.1050, 9283.60),
(778, 2, 1.1100, 9333.58),
(779, 2, 1.1150, 9383.56),
(780, 2, 1.1200, 9433.54),
(781, 2, 1.1250, 9483.52),
(782, 2, 1.1300, 9533.50),
(783, 2, 1.1350, 9583.48),
(784, 2, 1.1400, 9633.46),
(785, 2, 1.1450, 9683.44),
(786, 2, 1.1500, 9733.42),
(787, 2, 1.1550, 9783.40),
(788, 2, 1.1600, 9833.38),
(789, 2, 1.1650, 9883.36),
(790, 2, 1.1700, 9933.34),
(791, 2, 1.1750, 9983.32),
(792, 2, 1.1800, 10033.30),
(793, 2, 1.1850, 10083.28),
(794, 2, 1.1900, 10133.26),
(795, 2, 1.1950, 10183.24),
(796, 2, 1.2000, 10233.22),
(797, 2, 1.2050, 10283.20),
(798, 2, 1.2100, 10333.18),
(799, 2, 1.2150, 10383.16),
(800, 2, 1.2200, 10433.14),
(801, 2, 1.2250, 10483.12),
(802, 2, 1.2300, 10533.10),
(803, 2, 1.2350, 10583.08),
(804, 2, 1.2400, 11153.94),
(805, 2, 1.2450, 11211.72),
(806, 2, 1.2500, 11269.51),
(807, 2, 1.2550, 11337.31),
(808, 2, 1.2600, 11385.11),
(809, 2, 1.2650, 11442.92),
(810, 2, 1.2700, 11500.72),
(811, 2, 1.2750, 11558.53),
(812, 2, 1.2800, 11615.34),
(813, 2, 1.2850, 11651.03),
(814, 2, 1.2900, 11677.15),
(815, 2, 1.2950, 11789.78),
(816, 2, 1.3000, 11847.59),
(817, 2, 1.3050, 11905.39),
(818, 2, 1.3100, 11963.19),
(819, 2, 1.3150, 12020.99),
(820, 2, 1.3200, 12078.78),
(821, 2, 1.3250, 12136.57),
(822, 2, 1.3300, 12194.34),
(823, 2, 1.3350, 12252.11),
(824, 2, 1.3400, 12311.88),
(825, 2, 1.3450, 12370.63),
(826, 2, 1.3500, 12429.58),
(827, 2, 1.3550, 12488.09),
(828, 2, 1.3600, 12548.60),
(829, 2, 1.3650, 12508.51),
(830, 2, 1.3700, 12568.18),
(831, 2, 1.3750, 12528.86),
(832, 2, 1.3800, 12588.53),
(833, 2, 1.3850, 12648.21),
(834, 2, 1.3900, 12698.88),
(835, 2, 1.3950, 12749.56),
(836, 2, 1.4000, 12799.24),
(837, 2, 1.4050, 12849.91),
(838, 2, 1.4100, 12899.59),
(839, 2, 1.4150, 12949.27),
(840, 2, 1.4200, 12999.94),
(841, 2, 1.4250, 13049.62),
(842, 2, 1.4300, 13099.29),
(843, 2, 1.4350, 13149.97),
(844, 2, 1.4400, 13199.65),
(845, 2, 1.4450, 13249.32),
(846, 2, 1.4500, 13299.99),
(847, 2, 1.4550, 13349.67),
(848, 2, 1.4600, 13399.35),
(849, 2, 1.4650, 13449.03),
(850, 2, 1.4700, 13499.70),
(851, 2, 1.4750, 13549.38),
(852, 2, 1.4800, 13599.05),
(853, 2, 1.4850, 13649.73),
(854, 2, 1.4900, 13699.41),
(855, 2, 1.4950, 13749.08),
(856, 2, 1.5000, 13799.76),
(857, 2, 1.5050, 13849.43),
(858, 2, 1.5100, 13899.11),
(859, 2, 1.5150, 13949.79),
(860, 2, 1.5200, 13999.46),
(861, 2, 1.5250, 14049.14),
(862, 2, 1.5300, 14099.81),
(863, 2, 1.5350, 14149.49),
(864, 2, 1.5400, 14199.17),
(865, 2, 1.5450, 14249.84),
(866, 2, 1.5500, 14299.52),
(867, 2, 1.5550, 14349.39),
(868, 2, 1.5600, 14399.06),
(869, 2, 1.5650, 14448.73),
(870, 2, 1.5700, 14498.40),
(871, 2, 1.5750, 14548.07),
(872, 2, 1.5800, 14597.74),
(873, 2, 1.5850, 14647.41),
(874, 2, 1.5900, 14697.08),
(875, 2, 1.5950, 14746.75),
(876, 2, 1.6000, 14796.42),
(877, 2, 1.6050, 14846.09),
(878, 2, 1.6100, 14895.76),
(879, 2, 1.6150, 14945.43),
(880, 2, 1.6200, 14995.10),
(881, 2, 1.6250, 15044.77),
(882, 2, 1.6300, 15094.44),
(883, 2, 1.6350, 15144.11),
(884, 2, 1.6400, 15193.78),
(885, 2, 1.6450, 15243.45),
(886, 2, 1.6500, 15293.12),
(887, 2, 1.6550, 15342.79),
(888, 2, 1.6600, 15392.46),
(889, 2, 1.6650, 15442.13),
(890, 2, 1.6700, 15491.80),
(891, 2, 1.6750, 15541.47),
(892, 2, 1.6800, 15591.14),
(893, 2, 1.6850, 15640.81),
(894, 2, 1.6900, 15690.48),
(895, 2, 1.6950, 15740.15),
(896, 2, 1.7000, 15789.82),
(897, 2, 1.7050, 15839.49),
(898, 2, 1.7100, 15889.16),
(899, 2, 1.7150, 15938.83),
(900, 2, 1.7200, 15988.50),
(901, 2, 1.7250, 16038.17),
(902, 2, 1.7300, 16087.84),
(903, 2, 1.7350, 16137.51),
(904, 2, 1.7400, 16187.18),
(905, 2, 1.7450, 16236.85),
(906, 2, 1.7500, 16286.52),
(907, 2, 1.7550, 16336.19),
(908, 2, 1.7600, 16385.86),
(909, 2, 1.7650, 16435.53),
(910, 2, 1.7700, 16485.20),
(911, 2, 1.7750, 16534.87),
(912, 2, 1.7800, 16584.54),
(913, 2, 1.7850, 16634.21),
(914, 2, 1.7900, 16683.88),
(915, 2, 1.7950, 16733.55),
(916, 2, 1.8000, 16783.22),
(917, 2, 1.8050, 16832.89),
(918, 2, 1.8100, 16882.56),
(919, 2, 1.8150, 16932.23),
(920, 2, 1.8200, 16981.90),
(921, 2, 1.8250, 17031.57),
(922, 2, 1.8300, 17081.24),
(923, 2, 1.8350, 17130.91),
(924, 2, 1.8400, 17180.58),
(925, 2, 1.8450, 17230.25),
(926, 2, 1.8500, 17279.92),
(927, 2, 1.8550, 17329.59),
(928, 2, 1.8600, 17379.26),
(929, 2, 1.8650, 17428.93),
(930, 2, 1.8700, 17478.60),
(931, 2, 1.8750, 17528.27),
(932, 2, 1.8800, 17577.94),
(933, 2, 1.8850, 17627.61),
(934, 2, 1.8900, 17677.28),
(935, 2, 1.8950, 17726.95),
(936, 2, 1.9000, 17776.62),
(937, 2, 1.9050, 17826.29),
(938, 2, 1.9100, 17875.96),
(939, 2, 1.9150, 17925.63),
(940, 2, 1.9200, 17975.30),
(941, 2, 1.9250, 18024.97),
(942, 2, 1.9300, 18074.64),
(943, 2, 1.9350, 18124.31),
(944, 2, 1.9400, 18173.98),
(945, 2, 1.9450, 18223.65),
(946, 2, 1.9500, 18273.32),
(947, 2, 1.9550, 18322.99),
(948, 2, 1.9600, 18372.66),
(949, 2, 1.9650, 18422.33),
(950, 2, 1.9700, 18472.00),
(951, 2, 1.9750, 18521.67),
(952, 2, 1.9800, 18571.34),
(953, 2, 1.9850, 18621.01),
(954, 2, 1.9900, 18670.68),
(955, 2, 1.9950, 18720.35),
(956, 2, 2.0000, 18770.02),
(957, 2, 2.0050, 18819.69),
(958, 2, 2.0100, 18869.36),
(959, 2, 2.0150, 18919.03),
(960, 2, 2.0200, 18968.70),
(961, 2, 2.0250, 19018.37),
(962, 2, 2.0300, 19068.04),
(963, 2, 2.0350, 19117.71),
(964, 2, 2.0400, 19167.38),
(965, 2, 2.0450, 19217.05),
(966, 2, 2.0500, 19266.72),
(967, 2, 2.0550, 19316.39),
(968, 2, 2.0600, 19366.06),
(969, 2, 2.0650, 19415.73),
(970, 2, 2.0700, 19465.40),
(971, 2, 2.0750, 19515.07),
(972, 2, 2.0800, 19564.74),
(973, 2, 2.0850, 19614.41),
(974, 2, 2.0900, 19664.08),
(975, 2, 2.0950, 19713.75),
(976, 2, 2.1000, 19763.42),
(977, 2, 2.1050, 19813.09),
(978, 2, 2.1100, 19862.76),
(979, 2, 2.1150, 19912.43),
(980, 2, 2.1200, 19962.10),
(981, 2, 2.1250, 20011.77),
(982, 2, 2.1300, 20061.44),
(983, 2, 2.1350, 20111.11),
(984, 2, 2.1400, 20160.78),
(985, 2, 2.1450, 20210.45),
(986, 2, 2.1500, 20260.12),
(987, 2, 2.1550, 20309.79),
(988, 2, 2.1600, 20359.46),
(989, 2, 2.1650, 20409.13),
(990, 2, 2.1700, 20458.80),
(991, 2, 2.1750, 20508.47),
(992, 2, 2.1800, 20558.14),
(993, 2, 2.1850, 20607.81),
(994, 2, 2.1900, 20657.48),
(995, 2, 2.1950, 20707.15),
(996, 2, 2.2000, 20756.82),
(997, 2, 2.2050, 20806.49),
(998, 2, 2.2100, 20856.16),
(999, 2, 2.2150, 20905.83),
(1000, 2, 2.2200, 20955.50),
(1001, 2, 2.2250, 21005.17),
(1002, 2, 2.2300, 21054.84),
(1003, 2, 2.2350, 21104.51),
(1004, 2, 2.2400, 21154.18),
(1005, 2, 2.2450, 21203.85),
(1006, 2, 2.2500, 21253.52),
(1007, 2, 2.2550, 21303.19),
(1008, 2, 2.2600, 21352.86),
(1009, 2, 2.2650, 21402.53),
(1010, 2, 2.2700, 21452.20),
(1011, 2, 2.2750, 21501.87),
(1012, 2, 2.2800, 21551.54),
(1013, 2, 2.2850, 21601.21),
(1014, 2, 2.2900, 21650.88),
(1015, 2, 2.2950, 21700.55),
(1016, 2, 2.3000, 21750.22),
(1017, 2, 2.3050, 21799.89),
(1018, 2, 2.3100, 21849.56),
(1019, 2, 2.3150, 21899.23),
(1020, 2, 2.3200, 21948.90),
(1021, 2, 2.3250, 21998.57),
(1022, 2, 2.3300, 22048.24),
(1023, 2, 2.3350, 22097.91),
(1024, 2, 2.3400, 22147.58),
(1025, 2, 2.3450, 22197.25),
(1026, 2, 2.3500, 22246.92),
(1027, 2, 2.3550, 22296.59),
(1028, 2, 2.3600, 22346.26),
(1029, 2, 2.3650, 22395.93),
(1030, 2, 2.3700, 22445.60),
(1031, 2, 2.3750, 22495.27),
(1032, 2, 2.3800, 22544.94),
(1033, 2, 2.3850, 22594.61),
(1034, 2, 2.3900, 22644.28),
(1035, 2, 2.3950, 22693.95),
(1036, 2, 2.4000, 22743.62),
(1037, 2, 2.4050, 22793.29),
(1038, 2, 2.4100, 22842.96),
(1039, 2, 2.4150, 22892.63),
(1040, 2, 2.4200, 22942.30),
(1041, 2, 2.4250, 22991.97),
(1042, 2, 2.4300, 23041.64),
(1043, 2, 2.4350, 23091.31),
(1044, 2, 2.4400, 23140.98),
(1045, 2, 2.4450, 23190.65),
(1046, 2, 2.4500, 23240.32),
(1047, 2, 2.4550, 23289.99),
(1048, 2, 2.4600, 23339.66),
(1049, 2, 2.4650, 23389.33),
(1050, 2, 2.4700, 23439.00),
(1051, 2, 2.4750, 23488.67),
(1052, 2, 2.4800, 23538.34),
(1053, 2, 2.4850, 23588.01),
(1054, 2, 2.4900, 23637.68),
(1055, 2, 2.4950, 23687.35),
(1056, 2, 2.5000, 23737.02),
(1057, 2, 2.5050, 23786.69),
(1058, 2, 2.5100, 23836.36),
(1059, 2, 2.5150, 23886.03),
(1060, 2, 2.5200, 23935.70),
(1061, 2, 2.5250, 23985.37),
(1062, 2, 2.5300, 24035.04),
(1063, 2, 2.5350, 24084.71),
(1064, 2, 2.5400, 24134.38),
(1065, 2, 2.5450, 24184.05),
(1066, 2, 2.5500, 24233.72),
(1067, 2, 2.5550, 24283.39),
(1068, 2, 2.5600, 24333.06),
(1069, 2, 2.5650, 24382.73),
(1070, 2, 2.5700, 24432.40),
(1071, 2, 2.5750, 24482.07),
(1072, 2, 2.5800, 24531.74),
(1073, 2, 2.5850, 24581.41),
(1074, 2, 2.5900, 24631.08),
(1075, 2, 2.5950, 24680.75),
(1076, 2, 2.6000, 24730.42),
(1077, 2, 2.6050, 24780.09),
(1078, 2, 2.6100, 24829.76),
(1079, 2, 2.6150, 24879.43),
(1080, 2, 2.6200, 24929.10),
(1081, 2, 2.6250, 24978.77),
(1082, 2, 2.6300, 25028.44),
(1083, 2, 2.6350, 25078.11),
(1084, 2, 2.6400, 25127.78),
(1085, 2, 2.6450, 25177.45),
(1086, 2, 2.6500, 25227.12),
(1087, 2, 2.6550, 25276.79),
(1088, 2, 2.6600, 25326.46),
(1089, 2, 2.6650, 25376.13),
(1090, 2, 2.6700, 25425.80),
(1091, 2, 2.6750, 25475.47),
(1092, 2, 2.6800, 25525.14),
(1093, 2, 2.6850, 25574.81),
(1094, 2, 2.6900, 25624.48),
(1095, 2, 2.6950, 25674.15),
(1096, 2, 2.7000, 25723.82),
(1097, 2, 2.7050, 25773.49),
(1098, 2, 2.7100, 25823.16),
(1099, 2, 2.7150, 25872.83),
(1100, 2, 2.7200, 25922.50),
(1101, 2, 2.7250, 25972.17),
(1102, 2, 2.7300, 26021.84),
(1103, 2, 2.7350, 26071.51),
(1104, 2, 2.7400, 26121.18),
(1105, 2, 2.7450, 26170.85),
(1106, 2, 2.7500, 26220.52),
(1107, 2, 2.7550, 26270.19),
(1108, 2, 2.7600, 26319.86),
(1109, 2, 2.7650, 26369.53),
(1110, 2, 2.7700, 26419.20),
(1111, 2, 2.7750, 26468.87),
(1112, 2, 2.7800, 26518.54),
(1113, 2, 2.7850, 26568.21),
(1114, 2, 2.7900, 26617.88),
(1115, 2, 2.7950, 26667.55),
(1116, 2, 2.8000, 26717.22),
(1117, 2, 2.8050, 26766.89),
(1118, 2, 2.8100, 26816.56),
(1119, 2, 2.8150, 26866.23),
(1120, 2, 2.8200, 26915.90),
(1121, 2, 2.8250, 26965.57),
(1122, 2, 2.8300, 27015.24),
(1123, 2, 2.8350, 27064.91),
(1124, 2, 2.8400, 27114.58),
(1125, 2, 2.8450, 27164.25),
(1126, 2, 2.8500, 27213.92),
(1127, 2, 2.8550, 27263.59),
(1128, 2, 2.8600, 27313.26),
(1129, 2, 2.8650, 27362.93),
(1130, 2, 2.8700, 27412.60),
(1131, 2, 2.8750, 27462.27),
(1132, 2, 2.8800, 27511.94),
(1133, 2, 2.8850, 27561.61),
(1134, 2, 2.8900, 27611.28),
(1135, 2, 2.8950, 27660.95),
(1136, 2, 2.9000, 27710.62),
(1137, 2, 2.9050, 27760.29),
(1138, 2, 2.9100, 27809.96),
(1139, 2, 2.9150, 27859.63),
(1140, 2, 2.9200, 27909.30),
(1141, 2, 2.9250, 27958.97),
(1142, 2, 2.9300, 28008.64),
(1143, 2, 2.9350, 28058.31),
(1144, 2, 2.9400, 28107.98),
(1145, 2, 2.9450, 28157.65),
(1146, 2, 2.9500, 28207.32),
(1147, 2, 2.9550, 28256.99),
(1148, 2, 2.9600, 28306.66),
(1149, 2, 2.9650, 28356.33),
(1150, 2, 2.9700, 28406.00),
(1151, 2, 2.9750, 28455.67),
(1152, 2, 2.9800, 28505.34),
(1153, 2, 2.9850, 28555.01),
(1154, 2, 2.9900, 28604.68),
(1155, 2, 2.9950, 28654.35),
(1156, 2, 3.0000, 28704.02),
(1157, 2, 3.0050, 28753.69),
(1158, 2, 3.0100, 28803.36),
(1159, 2, 3.0150, 28853.03),
(1160, 2, 3.0200, 28902.70),
(1161, 2, 3.0250, 28952.37),
(1162, 2, 3.0300, 29002.04),
(1163, 2, 3.0350, 29051.71),
(1164, 2, 3.0400, 29101.38),
(1165, 2, 3.0450, 29151.05),
(1166, 2, 3.0500, 29200.72),
(1167, 2, 3.0550, 29250.39),
(1168, 2, 3.0600, 29300.06),
(1169, 2, 3.0650, 29349.73),
(1170, 2, 3.0700, 29399.40),
(1171, 2, 3.0750, 29449.07),
(1172, 2, 3.0800, 29498.74),
(1173, 2, 3.0850, 29548.41),
(1174, 2, 3.0900, 29598.08),
(1175, 2, 3.0950, 29647.75),
(1176, 2, 3.1000, 29697.42),
(1177, 2, 3.1050, 29747.09),
(1178, 2, 3.1100, 29796.76),
(1179, 2, 3.1150, 29846.43),
(1180, 2, 3.1200, 29896.10),
(1181, 2, 3.1250, 29945.77),
(1182, 2, 3.1300, 29995.44),
(1183, 2, 3.1350, 30045.11),
(1184, 2, 3.1400, 30094.78),
(1185, 2, 3.1450, 30144.45),
(1186, 2, 3.1500, 30194.12),
(1187, 2, 3.1550, 30243.79),
(1188, 2, 3.1600, 30293.46),
(1189, 2, 3.1650, 30343.13),
(1190, 2, 3.1700, 30392.80),
(1191, 2, 3.1750, 30442.47),
(1192, 2, 3.1800, 30492.14),
(1193, 2, 3.1850, 30541.81),
(1194, 2, 3.1900, 30591.48),
(1195, 2, 3.1950, 30641.15),
(1196, 2, 3.2000, 30690.82),
(1197, 2, 3.2050, 30740.49),
(1198, 2, 3.2100, 30790.16),
(1199, 2, 3.2150, 30839.83),
(1200, 2, 3.2200, 30889.50),
(1201, 2, 3.2250, 30939.17),
(1202, 2, 3.2300, 30988.84),
(1203, 2, 3.2350, 31038.51),
(1204, 2, 3.2400, 31088.18),
(1205, 2, 3.2450, 31137.85),
(1206, 2, 3.2500, 31187.52),
(1207, 2, 3.2550, 31237.19),
(1208, 2, 3.2600, 31286.86),
(1209, 2, 3.2650, 31336.53),
(1210, 2, 3.2700, 31386.20),
(1211, 2, 3.2750, 31435.87),
(1212, 2, 3.2800, 31485.54),
(1213, 2, 3.2850, 31535.21),
(1214, 2, 3.2900, 31584.88),
(1215, 2, 3.2950, 31634.55),
(1216, 2, 3.3000, 31684.22),
(1217, 2, 3.3050, 31733.89),
(1218, 2, 3.3100, 31783.56),
(1219, 2, 3.3150, 31833.23),
(1220, 2, 3.3200, 31882.90),
(1221, 2, 3.3250, 31932.57),
(1222, 2, 3.3300, 31982.24),
(1223, 2, 3.3350, 32031.91),
(1224, 2, 3.3400, 32081.58),
(1225, 2, 3.3450, 32131.25),
(1226, 2, 3.3500, 32180.92),
(1227, 2, 3.3550, 32230.59),
(1228, 2, 3.3600, 32280.26),
(1229, 2, 3.3650, 32329.93),
(1230, 2, 3.3700, 32379.60),
(1231, 2, 3.3750, 32429.27),
(1232, 2, 3.3800, 32478.94),
(1233, 2, 3.3850, 32528.61),
(1234, 2, 3.3900, 32578.28),
(1235, 2, 3.3950, 32627.95),
(1236, 2, 3.4000, 32677.62),
(1237, 2, 3.4050, 32727.29),
(1238, 2, 3.4100, 32776.96),
(1239, 2, 3.4150, 32826.63),
(1240, 2, 3.4200, 32876.30),
(1241, 2, 3.4250, 32925.97),
(1242, 2, 3.4300, 32975.64),
(1243, 2, 3.4350, 33025.31),
(1244, 2, 3.4400, 33074.98),
(1245, 2, 3.4450, 33124.65),
(1246, 2, 3.4500, 33174.32),
(1247, 2, 3.4550, 33223.99),
(1248, 2, 3.4600, 33273.66),
(1249, 2, 3.4650, 33323.33),
(1250, 2, 3.4700, 33373.00),
(1251, 2, 3.4750, 33422.67),
(1252, 2, 3.4800, 33472.34),
(1253, 2, 3.4850, 33522.01),
(1254, 2, 3.4900, 33571.68),
(1255, 2, 3.4950, 33621.35),
(1256, 2, 3.5000, 33671.02),
(1257, 2, 3.5050, 33720.69),
(1258, 2, 3.5100, 33770.36),
(1259, 2, 3.5150, 33820.03),
(1260, 2, 3.5200, 33869.70),
(1261, 2, 3.5250, 33919.37),
(1262, 2, 3.5300, 33969.04),
(1263, 2, 3.5350, 34018.71),
(1264, 2, 3.5400, 34068.38),
(1265, 2, 3.5450, 34118.05),
(1266, 2, 3.5500, 34167.72),
(1267, 2, 3.5550, 34217.39),
(1268, 2, 3.5600, 34267.06),
(1269, 2, 3.5650, 34316.73),
(1270, 2, 3.5700, 34366.40),
(1271, 2, 3.5750, 34416.07),
(1272, 2, 3.5800, 34465.74),
(1273, 2, 3.5850, 34515.41),
(1274, 2, 3.5900, 34565.08),
(1275, 2, 3.5950, 34614.75),
(1276, 2, 3.6000, 34664.42),
(1277, 2, 3.6050, 34714.09),
(1278, 2, 3.6100, 34763.76),
(1279, 2, 3.6150, 34813.43),
(1280, 2, 3.6200, 34863.10),
(1281, 2, 3.6250, 34912.77),
(1282, 2, 3.6300, 34962.44),
(1283, 2, 3.6350, 35012.11),
(1284, 2, 3.6400, 35061.78),
(1285, 2, 3.6450, 35111.45),
(1286, 2, 3.6500, 35161.12),
(1287, 2, 3.6550, 35210.79),
(1288, 2, 3.6600, 35260.46),
(1289, 2, 3.6650, 35310.13),
(1290, 2, 3.6700, 35359.80),
(1291, 2, 3.6750, 35409.47),
(1292, 2, 3.6800, 35459.14),
(1293, 2, 3.6850, 35508.81),
(1294, 2, 3.6900, 35558.48),
(1295, 2, 3.6950, 35608.15),
(1296, 2, 3.7000, 35657.82),
(1297, 2, 3.7050, 35707.49),
(1298, 2, 3.7100, 35757.16),
(1299, 2, 3.7150, 35806.83),
(1300, 2, 3.7200, 35856.50),
(1301, 2, 3.7250, 35906.17),
(1302, 2, 3.7300, 35955.84),
(1303, 2, 3.7350, 36005.51),
(1304, 2, 3.7400, 36055.18),
(1305, 2, 3.7450, 36104.85),
(1306, 2, 3.7500, 36154.52),
(1307, 2, 3.7550, 36204.19),
(1308, 2, 3.7600, 36253.86),
(1309, 2, 3.7650, 36303.53),
(1310, 2, 3.7700, 36353.20),
(1311, 2, 3.7750, 36402.87),
(1312, 2, 3.7800, 36452.54),
(1313, 2, 3.7850, 36502.21),
(1314, 2, 3.7900, 36551.88),
(1315, 2, 3.7950, 36601.55),
(1316, 2, 3.8000, 36651.22),
(1317, 2, 3.8050, 36700.89),
(1318, 2, 3.8100, 36750.56),
(1319, 2, 3.8150, 36800.23),
(1320, 2, 3.8200, 36849.90),
(1321, 2, 3.8250, 36899.57),
(1322, 2, 3.8300, 36949.24),
(1323, 2, 3.8350, 36998.91),
(1324, 2, 3.8400, 37048.58),
(1325, 2, 3.8450, 37098.25),
(1326, 2, 3.8500, 37147.92),
(1327, 2, 3.8550, 37197.59),
(1328, 2, 3.8600, 37247.26),
(1329, 2, 3.8650, 37296.93),
(1330, 2, 3.8700, 37346.60),
(1331, 2, 3.8750, 37396.27),
(1332, 2, 3.8800, 37445.94),
(1333, 2, 3.8850, 37495.61),
(1334, 2, 3.8900, 37545.28),
(1335, 2, 3.8950, 37594.95),
(1336, 2, 3.9000, 37644.62),
(1337, 2, 3.9050, 37694.29),
(1338, 2, 3.9100, 37743.96),
(1339, 2, 3.9150, 37793.63),
(1340, 2, 3.9200, 37843.30),
(1341, 2, 3.9250, 37892.97),
(1342, 2, 3.9300, 37942.64),
(1343, 2, 3.9350, 37992.31),
(1344, 2, 3.9400, 38041.98),
(1345, 2, 3.9450, 38091.65),
(1346, 2, 3.9500, 38141.32),
(1347, 2, 3.9550, 38190.99),
(1348, 2, 3.9600, 38240.66),
(1349, 2, 3.9650, 38290.33),
(1350, 2, 3.9700, 38340.00),
(1351, 2, 3.9750, 38389.67),
(1352, 2, 3.9800, 38439.34),
(1353, 2, 3.9850, 38489.01),
(1354, 2, 3.9900, 38538.68),
(1355, 2, 3.9950, 38588.35),
(1356, 2, 4.0000, 38638.02),
(1357, 2, 4.0050, 38687.69),
(1358, 2, 4.0100, 38737.36),
(1359, 2, 4.0150, 38787.03),
(1360, 2, 4.0200, 38836.70),
(1361, 2, 4.0250, 38886.37),
(1362, 2, 4.0300, 38936.04),
(1363, 2, 4.0350, 38985.71),
(1364, 2, 4.0400, 39035.38),
(1365, 2, 4.0450, 39085.05),
(1366, 2, 4.0500, 39134.72),
(1367, 2, 4.0550, 39184.39),
(1368, 2, 4.0600, 39234.06),
(1369, 2, 4.0650, 39283.73),
(1370, 2, 4.0700, 39333.40),
(1371, 2, 4.0750, 39383.07),
(1372, 2, 4.0800, 39432.74),
(1373, 2, 4.0850, 39482.41),
(1374, 2, 4.0900, 39532.08),
(1375, 2, 4.0950, 39581.75),
(1376, 2, 4.1000, 39631.42),
(1377, 2, 4.1050, 39681.09),
(1378, 2, 4.1100, 39730.76),
(1379, 2, 4.1150, 39780.43),
(1380, 2, 4.1200, 39830.10),
(1381, 2, 4.1250, 39879.77),
(1382, 2, 4.1300, 39929.44),
(1383, 2, 4.1350, 39979.11),
(1384, 2, 4.1400, 40028.78),
(1385, 2, 4.1450, 40078.45),
(1386, 2, 4.1500, 40128.12),
(1387, 2, 4.1550, 40177.79),
(1388, 2, 4.1600, 40227.46),
(1389, 2, 4.1650, 40277.13),
(1390, 2, 4.1700, 40326.80),
(1391, 2, 4.1750, 40376.47),
(1392, 2, 4.1800, 40426.14),
(1393, 2, 4.1850, 40475.81),
(1394, 2, 4.1900, 40525.48),
(1395, 2, 4.1950, 40575.15),
(1396, 2, 4.2000, 40624.82),
(1397, 2, 4.2050, 40674.49),
(1398, 2, 4.2100, 40724.16),
(1399, 2, 4.2150, 40773.83),
(1400, 2, 4.2200, 40823.50),
(1401, 2, 4.2250, 40873.17),
(1402, 2, 4.2300, 40922.84),
(1403, 2, 4.2350, 40972.51),
(1404, 2, 4.2400, 41022.18),
(1405, 2, 4.2450, 41071.85),
(1406, 2, 4.2500, 41121.52),
(1407, 2, 4.2550, 41171.19),
(1408, 2, 4.2600, 41220.86),
(1409, 2, 4.2650, 41270.53),
(1410, 2, 4.2700, 41320.20),
(1411, 2, 4.2750, 41369.87),
(1412, 2, 4.2800, 41419.54),
(1413, 2, 4.2850, 41469.21),
(1414, 2, 4.2900, 41518.88),
(1415, 2, 4.2950, 41568.55),
(1416, 2, 4.3000, 41618.22),
(1417, 2, 4.3050, 41667.89),
(1418, 2, 4.3100, 41717.56),
(1419, 2, 4.3150, 41767.23),
(1420, 2, 4.3200, 41816.90),
(1421, 2, 4.3250, 41866.57),
(1422, 2, 4.3300, 41916.24),
(1423, 2, 4.3350, 41965.91),
(1424, 2, 4.3400, 42015.58),
(1425, 2, 4.3450, 42065.25),
(1426, 2, 4.3500, 42114.92),
(1427, 2, 4.3550, 42164.59),
(1428, 2, 4.3600, 42214.26),
(1429, 2, 4.3650, 42263.93),
(1430, 2, 4.3700, 42313.60),
(1431, 2, 4.3750, 42363.27),
(1432, 2, 4.3800, 42412.94),
(1433, 2, 4.3850, 42462.61),
(1434, 2, 4.3900, 42512.28),
(1435, 2, 4.3950, 42561.95),
(1436, 2, 4.4000, 42611.62),
(1437, 2, 4.4050, 42661.29),
(1438, 2, 4.4100, 42710.96),
(1439, 2, 4.4150, 42760.63),
(1440, 2, 4.4200, 42810.30),
(1441, 2, 4.4250, 42859.97),
(1442, 2, 4.4300, 42909.64),
(1443, 2, 4.4350, 42959.31),
(1444, 2, 4.4400, 43008.98),
(1445, 2, 4.4450, 43058.65),
(1446, 2, 4.4500, 43108.32),
(1447, 2, 4.4550, 43157.99),
(1448, 2, 4.4600, 43207.66),
(1449, 2, 4.4650, 43257.33),
(1450, 2, 4.4700, 43307.00),
(1451, 2, 4.4750, 43356.67),
(1452, 2, 4.4800, 43406.34),
(1453, 2, 4.4850, 43456.01),
(1454, 2, 4.4900, 43505.68),
(1455, 2, 4.4950, 43555.35),
(1456, 2, 4.5000, 43605.02),
(1457, 2, 4.5050, 43654.69),
(1458, 2, 4.5100, 43704.36),
(1459, 2, 4.5150, 43754.03),
(1460, 2, 4.5200, 43803.70),
(1461, 2, 4.5250, 43853.37),
(1462, 2, 4.5300, 43903.04),
(1463, 2, 4.5350, 43952.71),
(1464, 2, 4.5400, 44002.38),
(1465, 2, 4.5450, 44052.05),
(1466, 2, 4.5500, 44101.72),
(1467, 2, 4.5550, 44151.39),
(1468, 2, 4.5600, 44201.06),
(1469, 2, 4.5650, 44250.73),
(1470, 2, 4.5700, 44300.40),
(1471, 2, 4.5750, 44350.07),
(1472, 2, 4.5800, 44399.74),
(1473, 2, 4.5850, 44449.41),
(1474, 2, 4.5900, 44499.08),
(1475, 2, 4.5950, 44548.75),
(1476, 2, 4.6000, 44598.42),
(1477, 2, 4.6050, 44648.09),
(1478, 2, 4.6100, 44697.76),
(1479, 2, 4.6150, 44747.43),
(1480, 2, 4.6200, 44797.10),
(1481, 2, 4.6250, 44846.77),
(1482, 2, 4.6300, 44896.44),
(1483, 2, 4.6350, 44946.11),
(1484, 2, 4.6400, 44995.78),
(1485, 2, 4.6450, 45045.45),
(1486, 2, 4.6500, 45095.12),
(1487, 2, 4.6550, 45144.79),
(1488, 2, 4.6600, 45194.46),
(1489, 2, 4.6650, 45244.13),
(1490, 2, 4.6700, 45293.80),
(1491, 2, 4.6750, 45343.47),
(1492, 2, 4.6800, 45393.14),
(1493, 2, 4.6850, 45442.81),
(1494, 2, 4.6900, 45492.48),
(1495, 2, 4.6950, 45542.15),
(1496, 2, 4.7000, 45591.82),
(1497, 2, 4.7050, 45641.49),
(1498, 2, 4.7100, 45691.16),
(1499, 2, 4.7150, 45740.83),
(1500, 2, 4.7200, 45790.50),
(1501, 2, 4.7250, 45840.17),
(1502, 2, 4.7300, 45889.84),
(1503, 2, 4.7350, 45939.51),
(1504, 2, 4.7400, 45989.18),
(1505, 2, 4.7450, 46038.85),
(1506, 2, 4.7500, 46088.52),
(1507, 2, 4.7550, 46138.19),
(1508, 2, 4.7600, 46187.86),
(1509, 2, 4.7650, 46237.53),
(1510, 2, 4.7700, 46287.20),
(1511, 2, 4.7750, 46336.87),
(1512, 2, 4.7800, 46386.54),
(1513, 2, 4.7850, 46436.21),
(1514, 2, 4.7900, 46485.88),
(1515, 2, 4.7950, 46535.55),
(1516, 2, 4.8000, 46585.22),
(1517, 2, 4.8050, 46634.89),
(1518, 2, 4.8100, 46684.56),
(1519, 2, 4.8150, 46734.23),
(1520, 2, 4.8200, 46783.90),
(1521, 2, 4.8250, 46833.57),
(1522, 2, 4.8300, 46883.24),
(1523, 2, 4.8350, 46932.91),
(1524, 2, 4.8400, 46982.58),
(1525, 2, 4.8450, 47032.25),
(1526, 2, 4.8500, 47081.92),
(1527, 2, 4.8550, 47131.59),
(1528, 2, 4.8600, 47181.26),
(1529, 2, 4.8650, 47230.93),
(1530, 2, 4.8700, 47280.60),
(1531, 2, 4.8750, 47330.27),
(1532, 2, 4.8800, 47379.94),
(1533, 2, 4.8850, 47429.61),
(1534, 2, 4.8900, 47479.28),
(1535, 2, 4.8950, 47528.95),
(1536, 2, 4.9000, 47578.62),
(1537, 2, 4.9050, 47628.29),
(1538, 2, 4.9100, 47677.96),
(1539, 2, 4.9150, 47727.63),
(1540, 2, 4.9200, 47777.30),
(1541, 2, 4.9250, 47826.97),
(1542, 2, 4.9300, 47876.64),
(1543, 2, 4.9350, 47926.31),
(1544, 2, 4.9400, 47975.98),
(1545, 2, 4.9450, 48025.65),
(1546, 2, 4.9500, 48075.32),
(1547, 2, 4.9550, 48124.99),
(1548, 2, 4.9600, 48174.66),
(1549, 2, 4.9650, 48224.33),
(1550, 2, 4.9700, 48274.00),
(1551, 2, 4.9750, 48323.67),
(1552, 2, 4.9800, 48373.34),
(1553, 2, 4.9850, 48423.01),
(1554, 2, 4.9900, 48472.68),
(1555, 2, 4.9950, 48522.35),
(1556, 2, 5.0000, 48572.02),
(1557, 2, 5.0050, 48621.69),
(1558, 2, 5.0100, 48671.36),
(1559, 2, 5.0150, 48721.03),
(1560, 2, 5.0200, 48770.70),
(1561, 2, 5.0250, 48820.37),
(1562, 2, 5.0300, 48870.04),
(1563, 2, 5.0350, 48919.71),
(1564, 2, 5.0400, 48969.38),
(1565, 2, 5.0450, 49019.05),
(1566, 2, 5.0500, 49068.72),
(1567, 2, 5.0550, 49118.39),
(1568, 2, 5.0600, 49168.06),
(1569, 2, 5.0650, 49217.73),
(1570, 2, 5.0700, 49267.40),
(1571, 2, 5.0750, 49317.07),
(1572, 2, 5.0800, 49366.74),
(1573, 2, 5.0850, 49416.41),
(1574, 2, 5.0900, 49466.08),
(1575, 2, 5.0950, 49515.75),
(1576, 2, 5.1000, 49565.42),
(1577, 2, 5.1050, 49615.09),
(1578, 2, 5.1100, 49664.76),
(1579, 2, 5.1150, 49714.43),
(1580, 2, 5.1200, 49764.10),
(1581, 2, 5.1250, 49813.77),
(1582, 2, 5.1300, 49863.44),
(1583, 2, 5.1350, 49913.11),
(1584, 2, 5.1400, 49962.78),
(1585, 2, 5.1450, 50012.45),
(1586, 2, 5.1500, 50062.12),
(1587, 2, 5.1550, 50111.79),
(1588, 2, 5.1600, 50161.46),
(1589, 2, 5.1650, 50211.13),
(1590, 2, 5.1700, 50260.80),
(1591, 2, 5.1750, 50310.47),
(1592, 2, 5.1800, 50360.14),
(1593, 2, 5.1850, 50409.81),
(1594, 2, 5.1900, 50459.48),
(1595, 2, 5.1950, 50509.15),
(1596, 2, 5.2000, 50558.82),
(1597, 2, 5.2050, 50608.49),
(1598, 2, 5.2100, 50658.16),
(1599, 2, 5.2150, 50707.83),
(1600, 2, 5.2200, 50757.50),
(1601, 2, 5.2250, 50807.17),
(1602, 2, 5.2300, 50856.84),
(1603, 2, 5.2350, 50906.51),
(1604, 2, 5.2400, 50956.18),
(1605, 2, 5.2450, 51005.85),
(1606, 2, 5.2500, 51055.52),
(1607, 2, 5.2550, 51105.19),
(1608, 2, 5.2600, 51154.86),
(1609, 2, 5.2650, 51204.53),
(1610, 2, 5.2700, 51254.20),
(1611, 2, 5.2750, 51303.87),
(1612, 2, 5.2800, 51353.54),
(1613, 2, 5.2850, 51403.21),
(1614, 2, 5.2900, 51452.88),
(1615, 2, 5.2950, 51502.55),
(1616, 2, 5.3000, 51552.22),
(1617, 2, 5.3050, 51601.89),
(1618, 2, 5.3100, 51651.56),
(1619, 2, 5.3150, 51701.23),
(1620, 2, 5.3200, 51750.90),
(1621, 2, 5.3250, 51800.57),
(1622, 2, 5.3300, 51850.24),
(1623, 2, 5.3350, 51899.91),
(1624, 2, 5.3400, 51949.58),
(1625, 2, 5.3450, 51999.25),
(1626, 2, 0.1540, 570.00),
(1627, 1, 1252.0000, 8573.00),
(1628, 1, 2.6000, 15500.00);

-- --------------------------------------------------------

--
-- Table structure for table `tank_dips`
--

CREATE TABLE `tank_dips` (
  `id` int NOT NULL,
  `tank_id` int NOT NULL,
  `dip_value` decimal(10,2) NOT NULL,
  `date_time` varchar(50) COLLATE utf8mb4_unicode_ci NOT NULL,
  `dip_meter` decimal(10,4) DEFAULT NULL,
  `converted_liters` decimal(12,2) DEFAULT NULL,
  `difference` decimal(12,2) DEFAULT NULL,
  `status` varchar(20) COLLATE utf8mb4_unicode_ci DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `tank_dips`
--

INSERT INTO `tank_dips` (`id`, `tank_id`, `dip_value`, `date_time`, `dip_meter`, `converted_liters`, `difference`, `status`) VALUES
(1, 5, 570.00, '2026-07-03 12:28', 0.1540, 570.00, 16.00, 'GAIN'),
(2, 6, 2463.00, '2026-07-05 12:30', 0.5000, 2463.00, 10.00, 'GAIN'),
(3, 5, 6094.00, '2026-07-05 10:43', 0.7900, 6094.00, -7965.00, 'LOSS'),
(4, 6, 8573.00, '2026-07-05 10:43', 1252.0000, 8573.00, 7971.00, 'GAIN'),
(5, 6, 2463.00, '2026-07-06 11:00', 0.5000, 2463.00, -2451.00, 'LOSS');

-- --------------------------------------------------------

--
-- Table structure for table `users`
--

CREATE TABLE `users` (
  `id` int NOT NULL,
  `username` varchar(50) COLLATE utf8mb4_unicode_ci NOT NULL,
  `password` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `role` varchar(50) COLLATE utf8mb4_unicode_ci DEFAULT 'staff'
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `users`
--

INSERT INTO `users` (`id`, `username`, `password`, `role`) VALUES
(1, 'admin', '$2y$10$QFj6oNWnrw/r.OLSx4l6deWZU2y0yvrRmh3iSG9c3YLFCOwnjdgiO', 'administrator'),
(2, 'staff1', 'staff123', 'staff');

--
-- Indexes for dumped tables
--

--
-- Indexes for table `bank_accounts`
--
ALTER TABLE `bank_accounts`
  ADD PRIMARY KEY (`id`);

--
-- Indexes for table `bank_book`
--
ALTER TABLE `bank_book`
  ADD PRIMARY KEY (`id`),
  ADD KEY `bank_id` (`bank_id`);

--
-- Indexes for table `cashbook_opening_balance`
--
ALTER TABLE `cashbook_opening_balance`
  ADD PRIMARY KEY (`id`);

--
-- Indexes for table `cash_book`
--
ALTER TABLE `cash_book`
  ADD PRIMARY KEY (`id`);

--
-- Indexes for table `credit_sales`
--
ALTER TABLE `credit_sales`
  ADD PRIMARY KEY (`id`),
  ADD KEY `customer_id` (`customer_id`),
  ADD KEY `shift_id` (`shift_id`),
  ADD KEY `credit_sales_ibfk_3` (`fuel_type_id`);

--
-- Indexes for table `customers`
--
ALTER TABLE `customers`
  ADD PRIMARY KEY (`id`);

--
-- Indexes for table `customer_payments`
--
ALTER TABLE `customer_payments`
  ADD PRIMARY KEY (`id`),
  ADD KEY `customer_id` (`customer_id`);

--
-- Indexes for table `employees`
--
ALTER TABLE `employees`
  ADD PRIMARY KEY (`id`);

--
-- Indexes for table `employee_ledger`
--
ALTER TABLE `employee_ledger`
  ADD PRIMARY KEY (`id`),
  ADD KEY `employee_id` (`employee_id`),
  ADD KEY `bank_id` (`bank_id`);

--
-- Indexes for table `expenses`
--
ALTER TABLE `expenses`
  ADD PRIMARY KEY (`id`);

--
-- Indexes for table `fuel_types`
--
ALTER TABLE `fuel_types`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `name` (`name`);

--
-- Indexes for table `general_parties`
--
ALTER TABLE `general_parties`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `gp_id` (`gp_id`);

--
-- Indexes for table `gp_openings`
--
ALTER TABLE `gp_openings`
  ADD PRIMARY KEY (`id`),
  ADD KEY `gp_id` (`gp_id`);

--
-- Indexes for table `gp_paid`
--
ALTER TABLE `gp_paid`
  ADD PRIMARY KEY (`id`),
  ADD KEY `gp_id` (`gp_id`);

--
-- Indexes for table `gp_payable`
--
ALTER TABLE `gp_payable`
  ADD PRIMARY KEY (`id`),
  ADD KEY `gp_id` (`gp_id`);

--
-- Indexes for table `gp_received`
--
ALTER TABLE `gp_received`
  ADD PRIMARY KEY (`id`),
  ADD KEY `gp_id` (`gp_id`);

--
-- Indexes for table `lube_products`
--
ALTER TABLE `lube_products`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `product_code` (`product_code`),
  ADD KEY `barcode` (`barcode`);

--
-- Indexes for table `lube_purchases`
--
ALTER TABLE `lube_purchases`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `purchase_invoice` (`purchase_invoice`),
  ADD KEY `supplier_id` (`supplier_id`);

--
-- Indexes for table `lube_purchase_items`
--
ALTER TABLE `lube_purchase_items`
  ADD PRIMARY KEY (`id`),
  ADD KEY `purchase_id` (`purchase_id`),
  ADD KEY `product_id` (`product_id`);

--
-- Indexes for table `lube_sales`
--
ALTER TABLE `lube_sales`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `sale_invoice` (`sale_invoice`),
  ADD KEY `customer_id` (`customer_id`);

--
-- Indexes for table `lube_sale_items`
--
ALTER TABLE `lube_sale_items`
  ADD PRIMARY KEY (`id`),
  ADD KEY `sale_id` (`sale_id`),
  ADD KEY `product_id` (`product_id`);

--
-- Indexes for table `manual_entries`
--
ALTER TABLE `manual_entries`
  ADD PRIMARY KEY (`id`);

--
-- Indexes for table `nozzles`
--
ALTER TABLE `nozzles`
  ADD PRIMARY KEY (`id`),
  ADD KEY `tank_id` (`tank_id`);

--
-- Indexes for table `nozzle_readings`
--
ALTER TABLE `nozzle_readings`
  ADD PRIMARY KEY (`id`),
  ADD KEY `shift_id` (`shift_id`),
  ADD KEY `nozzle_id` (`nozzle_id`);

--
-- Indexes for table `purchases`
--
ALTER TABLE `purchases`
  ADD PRIMARY KEY (`id`),
  ADD KEY `fuel_type_id` (`fuel_type_id`),
  ADD KEY `tank_id` (`tank_id`),
  ADD KEY `supplier_id` (`supplier_id`);

--
-- Indexes for table `rate_revisions`
--
ALTER TABLE `rate_revisions`
  ADD PRIMARY KEY (`id`),
  ADD KEY `fuel_type_id` (`fuel_type_id`);

--
-- Indexes for table `sales`
--
ALTER TABLE `sales`
  ADD PRIMARY KEY (`id`);

--
-- Indexes for table `shift_cashbook`
--
ALTER TABLE `shift_cashbook`
  ADD PRIMARY KEY (`id`),
  ADD KEY `shift_id` (`shift_id`);

--
-- Indexes for table `shift_entries`
--
ALTER TABLE `shift_entries`
  ADD PRIMARY KEY (`id`);

--
-- Indexes for table `shift_nozzle_readings`
--
ALTER TABLE `shift_nozzle_readings`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `unique_shift_nozzle` (`shift_id`,`nozzle_number`);

--
-- Indexes for table `shift_opening_balance`
--
ALTER TABLE `shift_opening_balance`
  ADD PRIMARY KEY (`id`),
  ADD KEY `shift_id` (`shift_id`);

--
-- Indexes for table `stock_movements`
--
ALTER TABLE `stock_movements`
  ADD PRIMARY KEY (`id`),
  ADD KEY `product_id` (`product_id`),
  ADD KEY `reference_no` (`reference_no`);

--
-- Indexes for table `suppliers`
--
ALTER TABLE `suppliers`
  ADD PRIMARY KEY (`id`);

--
-- Indexes for table `supplier_payments`
--
ALTER TABLE `supplier_payments`
  ADD PRIMARY KEY (`id`),
  ADD KEY `supplier_id` (`supplier_id`);

--
-- Indexes for table `tanks`
--
ALTER TABLE `tanks`
  ADD PRIMARY KEY (`id`),
  ADD KEY `fuel_type_id` (`fuel_type_id`);

--
-- Indexes for table `tank_calibration`
--
ALTER TABLE `tank_calibration`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `unique_fuel_dip` (`fuel_type_id`,`dip_meter`),
  ADD KEY `fuel_type_id` (`fuel_type_id`);

--
-- Indexes for table `tank_dips`
--
ALTER TABLE `tank_dips`
  ADD PRIMARY KEY (`id`),
  ADD KEY `tank_id` (`tank_id`);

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
-- AUTO_INCREMENT for table `bank_accounts`
--
ALTER TABLE `bank_accounts`
  MODIFY `id` int NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=2;

--
-- AUTO_INCREMENT for table `bank_book`
--
ALTER TABLE `bank_book`
  MODIFY `id` int NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=5;

--
-- AUTO_INCREMENT for table `cashbook_opening_balance`
--
ALTER TABLE `cashbook_opening_balance`
  MODIFY `id` int NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `cash_book`
--
ALTER TABLE `cash_book`
  MODIFY `id` int NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=5;

--
-- AUTO_INCREMENT for table `credit_sales`
--
ALTER TABLE `credit_sales`
  MODIFY `id` int NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=5;

--
-- AUTO_INCREMENT for table `customers`
--
ALTER TABLE `customers`
  MODIFY `id` int NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=2;

--
-- AUTO_INCREMENT for table `customer_payments`
--
ALTER TABLE `customer_payments`
  MODIFY `id` int NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=9;

--
-- AUTO_INCREMENT for table `employees`
--
ALTER TABLE `employees`
  MODIFY `id` int NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=2;

--
-- AUTO_INCREMENT for table `employee_ledger`
--
ALTER TABLE `employee_ledger`
  MODIFY `id` int NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=5;

--
-- AUTO_INCREMENT for table `expenses`
--
ALTER TABLE `expenses`
  MODIFY `id` int NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=3;

--
-- AUTO_INCREMENT for table `fuel_types`
--
ALTER TABLE `fuel_types`
  MODIFY `id` int NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=3;

--
-- AUTO_INCREMENT for table `general_parties`
--
ALTER TABLE `general_parties`
  MODIFY `id` int NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=2;

--
-- AUTO_INCREMENT for table `gp_openings`
--
ALTER TABLE `gp_openings`
  MODIFY `id` int NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=2;

--
-- AUTO_INCREMENT for table `gp_paid`
--
ALTER TABLE `gp_paid`
  MODIFY `id` int NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=2;

--
-- AUTO_INCREMENT for table `gp_payable`
--
ALTER TABLE `gp_payable`
  MODIFY `id` int NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `gp_received`
--
ALTER TABLE `gp_received`
  MODIFY `id` int NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=2;

--
-- AUTO_INCREMENT for table `lube_products`
--
ALTER TABLE `lube_products`
  MODIFY `id` int NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=2;

--
-- AUTO_INCREMENT for table `lube_purchases`
--
ALTER TABLE `lube_purchases`
  MODIFY `id` int NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=3;

--
-- AUTO_INCREMENT for table `lube_purchase_items`
--
ALTER TABLE `lube_purchase_items`
  MODIFY `id` int NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=3;

--
-- AUTO_INCREMENT for table `lube_sales`
--
ALTER TABLE `lube_sales`
  MODIFY `id` int NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=3;

--
-- AUTO_INCREMENT for table `lube_sale_items`
--
ALTER TABLE `lube_sale_items`
  MODIFY `id` int NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=3;

--
-- AUTO_INCREMENT for table `manual_entries`
--
ALTER TABLE `manual_entries`
  MODIFY `id` int NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=3;

--
-- AUTO_INCREMENT for table `nozzles`
--
ALTER TABLE `nozzles`
  MODIFY `id` int NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=5;

--
-- AUTO_INCREMENT for table `nozzle_readings`
--
ALTER TABLE `nozzle_readings`
  MODIFY `id` int NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=13;

--
-- AUTO_INCREMENT for table `purchases`
--
ALTER TABLE `purchases`
  MODIFY `id` int NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=5;

--
-- AUTO_INCREMENT for table `rate_revisions`
--
ALTER TABLE `rate_revisions`
  MODIFY `id` int NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=3;

--
-- AUTO_INCREMENT for table `sales`
--
ALTER TABLE `sales`
  MODIFY `id` int NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `shift_cashbook`
--
ALTER TABLE `shift_cashbook`
  MODIFY `id` int NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=27;

--
-- AUTO_INCREMENT for table `shift_entries`
--
ALTER TABLE `shift_entries`
  MODIFY `id` int NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=5;

--
-- AUTO_INCREMENT for table `shift_nozzle_readings`
--
ALTER TABLE `shift_nozzle_readings`
  MODIFY `id` int NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `shift_opening_balance`
--
ALTER TABLE `shift_opening_balance`
  MODIFY `id` int NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `stock_movements`
--
ALTER TABLE `stock_movements`
  MODIFY `id` int NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=8;

--
-- AUTO_INCREMENT for table `suppliers`
--
ALTER TABLE `suppliers`
  MODIFY `id` int NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=2;

--
-- AUTO_INCREMENT for table `supplier_payments`
--
ALTER TABLE `supplier_payments`
  MODIFY `id` int NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=3;

--
-- AUTO_INCREMENT for table `tanks`
--
ALTER TABLE `tanks`
  MODIFY `id` int NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=7;

--
-- AUTO_INCREMENT for table `tank_calibration`
--
ALTER TABLE `tank_calibration`
  MODIFY `id` int NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=1629;

--
-- AUTO_INCREMENT for table `tank_dips`
--
ALTER TABLE `tank_dips`
  MODIFY `id` int NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=6;

--
-- AUTO_INCREMENT for table `users`
--
ALTER TABLE `users`
  MODIFY `id` int NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=3;

--
-- Constraints for dumped tables
--

--
-- Constraints for table `bank_book`
--
ALTER TABLE `bank_book`
  ADD CONSTRAINT `bank_book_ibfk_1` FOREIGN KEY (`bank_id`) REFERENCES `bank_accounts` (`id`) ON DELETE CASCADE;

--
-- Constraints for table `credit_sales`
--
ALTER TABLE `credit_sales`
  ADD CONSTRAINT `credit_sales_ibfk_1` FOREIGN KEY (`customer_id`) REFERENCES `customers` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `credit_sales_ibfk_2` FOREIGN KEY (`shift_id`) REFERENCES `shift_entries` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `credit_sales_ibfk_3` FOREIGN KEY (`fuel_type_id`) REFERENCES `fuel_types` (`id`) ON DELETE SET NULL;

--
-- Constraints for table `customer_payments`
--
ALTER TABLE `customer_payments`
  ADD CONSTRAINT `customer_payments_ibfk_1` FOREIGN KEY (`customer_id`) REFERENCES `customers` (`id`) ON DELETE CASCADE;

--
-- Constraints for table `employee_ledger`
--
ALTER TABLE `employee_ledger`
  ADD CONSTRAINT `employee_ledger_ibfk_1` FOREIGN KEY (`employee_id`) REFERENCES `employees` (`id`) ON DELETE CASCADE;

--
-- Constraints for table `nozzles`
--
ALTER TABLE `nozzles`
  ADD CONSTRAINT `nozzles_ibfk_1` FOREIGN KEY (`tank_id`) REFERENCES `tanks` (`id`) ON DELETE CASCADE;

--
-- Constraints for table `nozzle_readings`
--
ALTER TABLE `nozzle_readings`
  ADD CONSTRAINT `nozzle_readings_ibfk_1` FOREIGN KEY (`shift_id`) REFERENCES `shift_entries` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `nozzle_readings_ibfk_2` FOREIGN KEY (`nozzle_id`) REFERENCES `nozzles` (`id`) ON DELETE CASCADE;

--
-- Constraints for table `purchases`
--
ALTER TABLE `purchases`
  ADD CONSTRAINT `purchases_ibfk_1` FOREIGN KEY (`fuel_type_id`) REFERENCES `fuel_types` (`id`),
  ADD CONSTRAINT `purchases_ibfk_2` FOREIGN KEY (`tank_id`) REFERENCES `tanks` (`id`),
  ADD CONSTRAINT `purchases_ibfk_3` FOREIGN KEY (`supplier_id`) REFERENCES `suppliers` (`id`) ON DELETE SET NULL;

--
-- Constraints for table `rate_revisions`
--
ALTER TABLE `rate_revisions`
  ADD CONSTRAINT `rate_revisions_ibfk_1` FOREIGN KEY (`fuel_type_id`) REFERENCES `fuel_types` (`id`) ON DELETE CASCADE;

--
-- Constraints for table `shift_cashbook`
--
ALTER TABLE `shift_cashbook`
  ADD CONSTRAINT `shift_cashbook_ibfk_1` FOREIGN KEY (`shift_id`) REFERENCES `shift_entries` (`id`) ON DELETE CASCADE;

--
-- Constraints for table `shift_nozzle_readings`
--
ALTER TABLE `shift_nozzle_readings`
  ADD CONSTRAINT `shift_nozzle_readings_ibfk_1` FOREIGN KEY (`shift_id`) REFERENCES `shift_entries` (`id`) ON DELETE CASCADE;

--
-- Constraints for table `supplier_payments`
--
ALTER TABLE `supplier_payments`
  ADD CONSTRAINT `supplier_payments_ibfk_1` FOREIGN KEY (`supplier_id`) REFERENCES `suppliers` (`id`) ON DELETE CASCADE;

--
-- Constraints for table `tanks`
--
ALTER TABLE `tanks`
  ADD CONSTRAINT `tanks_ibfk_1` FOREIGN KEY (`fuel_type_id`) REFERENCES `fuel_types` (`id`) ON DELETE CASCADE;

--
-- Constraints for table `tank_calibration`
--
ALTER TABLE `tank_calibration`
  ADD CONSTRAINT `fk_calibration_fuel_type` FOREIGN KEY (`fuel_type_id`) REFERENCES `fuel_types` (`id`) ON DELETE CASCADE;

--
-- Constraints for table `tank_dips`
--
ALTER TABLE `tank_dips`
  ADD CONSTRAINT `tank_dips_ibfk_1` FOREIGN KEY (`tank_id`) REFERENCES `tanks` (`id`) ON DELETE CASCADE;
COMMIT;

/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;
