-- phpMyAdmin SQL Dump
-- version 5.2.1
-- https://www.phpmyadmin.net/
--
-- Host: 127.0.0.1
-- Generation Time: Nov 14, 2025 at 05:30 AM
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
-- Database: `company_db`
--

-- --------------------------------------------------------

--
-- Table structure for table `attendance`
--

CREATE TABLE `attendance` (
  `id` int(11) NOT NULL,
  `name` varchar(255) NOT NULL,
  `date` date NOT NULL,
  `check_in_time` time DEFAULT NULL,
  `check_out_time` time DEFAULT NULL,
  `status` enum('Present','Late','Absent','Present (Overtime)') DEFAULT 'Absent',
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `attendance`
--

INSERT INTO `attendance` (`id`, `name`, `date`, `check_in_time`, `check_out_time`, `status`, `created_at`) VALUES
(3, 'Juan Dela Cruz', '2025-11-13', '08:44:36', '20:47:54', 'Present (Overtime)', '2025-11-13 00:44:37'),
(4, 'Juan Dela Cruz', '2025-11-14', '11:07:32', NULL, 'Late', '2025-11-14 03:07:33');

-- --------------------------------------------------------

--
-- Table structure for table `employees`
--

CREATE TABLE `employees` (
  `employee_id` varchar(50) NOT NULL,
  `full_name` varchar(100) NOT NULL,
  `position` varchar(100) NOT NULL,
  `email` varchar(100) NOT NULL,
  `phone` varchar(20) DEFAULT NULL,
  `status` varchar(20) NOT NULL DEFAULT '''active'''
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `employees`
--

INSERT INTO `employees` (`employee_id`, `full_name`, `position`, `email`, `phone`, `status`) VALUES
('emp001', 'andrew', 'hr', 'andrew@gmail.com', '', 'Active'),
('EMP002', 'loidyy', 'None', 'ronarjhonedquila0@gmail.com', '099999999999', 'Active'),
('EMP005', 'Ron Edquila', 'Coater', 'ron@gmail.com', '09876543211', 'Active'),
('EMP011', 'Juan Dela Cruz', 'Software Developer', 'jelacruz@gmail.com', '09917364812', 'Active'),
('EMP012', 'richard', 'Software Developer', 'jdlcruz@gmail.com', '09917364812', 'Active');

-- --------------------------------------------------------

--
-- Table structure for table `leave_requests`
--

CREATE TABLE `leave_requests` (
  `leave_id` int(11) NOT NULL,
  `employee_id` varchar(50) NOT NULL,
  `name` varchar(100) NOT NULL,
  `leave_type` varchar(50) NOT NULL,
  `start_date` date NOT NULL,
  `end_date` date NOT NULL,
  `reason` text NOT NULL,
  `status` enum('pending','approved','rejected') DEFAULT 'pending',
  `approved_by` varchar(100) DEFAULT NULL,
  `approved_date` datetime DEFAULT NULL,
  `date_filed` datetime DEFAULT current_timestamp(),
  `hr_approval_status` enum('pending','approved','rejected') DEFAULT 'pending',
  `hr_approved_by` varchar(100) DEFAULT NULL,
  `hr_approved_date` datetime DEFAULT NULL,
  `admin_approval_status` enum('pending','approved','rejected') DEFAULT 'pending',
  `admin_approved_by` varchar(50) DEFAULT NULL,
  `admin_approved_date` datetime DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `leave_requests`
--

INSERT INTO `leave_requests` (`leave_id`, `employee_id`, `name`, `leave_type`, `start_date`, `end_date`, `reason`, `status`, `approved_by`, `approved_date`, `date_filed`, `hr_approval_status`, `hr_approved_by`, `hr_approved_date`, `admin_approval_status`, `admin_approved_by`, `admin_approved_date`) VALUES
(1, 'EMP002', '', 'Sick', '2026-05-04', '2026-06-06', 'im very sick cant come', '', 'HR', '2025-11-08 11:28:34', '2025-11-08 10:04:24', 'pending', NULL, NULL, 'pending', NULL, NULL),
(2, 'EMP002', '', 'Personal', '2025-05-04', '2025-05-05', 'bebetime', '', NULL, NULL, '2025-11-08 13:25:23', 'approved', 'HR', '2025-11-08 14:04:43', 'pending', NULL, NULL),
(3, 'EMP011', '', 'Sick', '2025-11-15', '2025-11-23', 'sickkk', 'approved', 'HR', '2025-11-11 14:09:51', '2025-11-11 14:09:32', 'approved', 'HR', '2025-11-11 14:09:51', 'pending', NULL, NULL),
(4, 'EMP011', '', 'Vacation', '2025-11-11', '2025-11-13', 'rest', '', 'HR', '2025-11-11 14:23:09', '2025-11-11 14:14:05', 'approved', 'HR', '2025-11-11 14:23:09', 'pending', NULL, NULL),
(5, 'EMP011', '', 'Personal', '2025-11-12', '2025-11-15', 'personal\r\n', 'approved', 'HR', '2025-11-11 14:14:40', '2025-11-11 14:14:26', 'approved', 'HR', '2025-11-11 14:14:40', 'pending', NULL, NULL),
(6, 'EMP012', '', 'Personal', '2025-11-15', '2025-11-21', 'isjfgsrf', 'approved', 'Admin', '2025-11-14 11:04:23', '2025-11-11 14:24:10', 'approved', 'HR', '2025-11-11 14:24:36', 'approved', 'Admin', '2025-11-14 11:04:23'),
(7, 'emp001', '', 'Other', '2025-11-20', '2025-11-23', 'Party', 'approved', 'Admin', '2025-11-11 14:57:13', '2025-11-11 14:32:36', 'approved', 'HR', '2025-11-11 14:32:46', 'approved', 'Admin', '2025-11-11 14:57:13'),
(8, 'emp001', '', 'Vacation', '2025-11-26', '2025-11-27', 'me time', 'approved', 'Admin', '2025-11-11 15:02:14', '2025-11-11 15:01:31', 'approved', 'HR', '2025-11-11 15:01:42', 'approved', 'Admin', '2025-11-11 15:02:14'),
(9, 'emp001', '', 'Vacation', '2025-11-19', '2025-11-20', 'drrg', 'rejected', 'Rejected by Admin', '2025-11-11 15:36:29', '2025-11-11 15:36:04', 'approved', 'HR', '2025-11-11 15:36:13', 'rejected', 'Admin', '2025-11-11 15:36:29'),
(10, 'emp001', '', 'Personal', '2025-11-19', '2025-11-22', 'ryryh', 'rejected', 'Rejected by HR', '2025-11-11 15:38:23', '2025-11-11 15:38:12', 'rejected', 'HR', '2025-11-11 15:38:23', 'pending', NULL, NULL),
(11, 'EMP011', '', 'Sick', '2025-11-13', '2025-11-15', 'sick', 'approved', 'Admin', '2025-11-13 21:02:14', '2025-11-13 21:01:46', 'approved', 'HR', '2025-11-13 21:01:57', 'approved', 'Admin', '2025-11-13 21:02:14');

-- --------------------------------------------------------

--
-- Table structure for table `payslips`
--

CREATE TABLE `payslips` (
  `payslip_id` int(11) NOT NULL,
  `employee_id` varchar(50) NOT NULL,
  `pay_period_start` date NOT NULL,
  `pay_period_end` date NOT NULL,
  `basic_salary` decimal(10,2) NOT NULL,
  `allowances` decimal(10,2) DEFAULT 0.00,
  `deductions` decimal(10,2) DEFAULT 0.00,
  `net_salary` decimal(10,2) NOT NULL,
  `date_generated` datetime DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Indexes for dumped tables
--

--
-- Indexes for table `attendance`
--
ALTER TABLE `attendance`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `unique_employee_date` (`name`,`date`);

--
-- Indexes for table `employees`
--
ALTER TABLE `employees`
  ADD PRIMARY KEY (`employee_id`),
  ADD UNIQUE KEY `email` (`email`);

--
-- Indexes for table `leave_requests`
--
ALTER TABLE `leave_requests`
  ADD PRIMARY KEY (`leave_id`),
  ADD KEY `employee_id` (`employee_id`);

--
-- Indexes for table `payslips`
--
ALTER TABLE `payslips`
  ADD PRIMARY KEY (`payslip_id`),
  ADD KEY `employee_id` (`employee_id`);

--
-- AUTO_INCREMENT for dumped tables
--

--
-- AUTO_INCREMENT for table `attendance`
--
ALTER TABLE `attendance`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=5;

--
-- AUTO_INCREMENT for table `leave_requests`
--
ALTER TABLE `leave_requests`
  MODIFY `leave_id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=12;

--
-- AUTO_INCREMENT for table `payslips`
--
ALTER TABLE `payslips`
  MODIFY `payslip_id` int(11) NOT NULL AUTO_INCREMENT;

--
-- Constraints for dumped tables
--

--
-- Constraints for table `leave_requests`
--
ALTER TABLE `leave_requests`
  ADD CONSTRAINT `leave_requests_ibfk_1` FOREIGN KEY (`employee_id`) REFERENCES `employees` (`employee_id`) ON DELETE CASCADE ON UPDATE CASCADE;

--
-- Constraints for table `payslips`
--
ALTER TABLE `payslips`
  ADD CONSTRAINT `payslips_ibfk_1` FOREIGN KEY (`employee_id`) REFERENCES `employees` (`employee_id`) ON DELETE CASCADE ON UPDATE CASCADE;
COMMIT;

/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;
