-- phpMyAdmin SQL Dump
-- version 5.2.2
-- https://www.phpmyadmin.net/
--
-- Host: 127.0.0.1:3306
-- Generation Time: May 06, 2026 at 03:02 AM
-- Server version: 11.8.6-MariaDB-log
-- PHP Version: 7.2.34

SET SQL_MODE = "NO_AUTO_VALUE_ON_ZERO";
START TRANSACTION;
SET time_zone = "+00:00";


/*!40101 SET @OLD_CHARACTER_SET_CLIENT=@@CHARACTER_SET_CLIENT */;
/*!40101 SET @OLD_CHARACTER_SET_RESULTS=@@CHARACTER_SET_RESULTS */;
/*!40101 SET @OLD_COLLATION_CONNECTION=@@COLLATION_CONNECTION */;
/*!40101 SET NAMES utf8mb4 */;

--
-- Database: `u319747620_company_db`
--

-- --------------------------------------------------------

--
-- Table structure for table `advance_payments`
--

CREATE TABLE `advance_payments` (
  `id` int(11) NOT NULL,
  `employee_name` varchar(255) DEFAULT NULL,
  `start_date` date DEFAULT NULL,
  `end_date` date DEFAULT NULL,
  `amount` decimal(10,2) DEFAULT NULL,
  `status` enum('Pending','Approved','Rejected') DEFAULT 'Pending',
  `requested_at` timestamp NULL DEFAULT current_timestamp(),
  `reason` text DEFAULT NULL,
  `hr_reason` text DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `advance_payments`
--

INSERT INTO `advance_payments` (`id`, `employee_name`, `start_date`, `end_date`, `amount`, `status`, `requested_at`, `reason`, `hr_reason`) VALUES
(41, 'Ronar Jhon Edquila', NULL, NULL, 1000.00, 'Rejected', '2026-04-08 13:50:13', 'dvsdv', 'Expired (past cutoff)'),
(42, 'Ronar Jhon Edquila', NULL, NULL, 1000.00, 'Approved', '2026-04-08 14:10:07', 'esf', NULL);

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
  `hours_worked` decimal(5,2) DEFAULT NULL,
  `daily_salary` decimal(10,2) DEFAULT NULL,
  `status` enum('Present','Late','Absent','Present (Overtime)','Halfday') NOT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `salary` decimal(10,2) DEFAULT 0.00,
  `payroll_ready` tinyint(1) DEFAULT 0,
  `location` varchar(255) DEFAULT NULL,
  `province` varchar(100) DEFAULT NULL,
  `municipality` varchar(100) DEFAULT NULL,
  `barangay` varchar(100) DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `attendance`
--

INSERT INTO `attendance` (`id`, `name`, `date`, `check_in_time`, `check_out_time`, `hours_worked`, `daily_salary`, `status`, `created_at`, `salary`, `payroll_ready`, `location`, `province`, `municipality`, `barangay`) VALUES
(154, 'John Andrew Mendoza', '2026-02-01', '09:30:27', '16:06:58', 6.61, 456.09, 'Late', '2026-02-01 00:28:56', 0.00, 1, NULL, NULL, NULL, NULL),
(160, 'Ella', '2026-02-01', '08:32:43', '14:53:01', 6.34, 437.46, 'Present', '2026-02-01 00:28:56', 0.00, 1, NULL, NULL, NULL, NULL),
(196, 'Jaymart Maala', '2026-03-14', '12:40:25', '21:07:37', 8.45, 574.60, 'Late', '2026-03-14 04:40:24', 0.00, 1, NULL, '', '', ''),
(200, 'Jaymart Maala', '2026-03-17', '09:44:14', '23:09:20', 13.42, 912.56, 'Late', '2026-03-17 13:44:56', 0.00, 1, NULL, 'Bulacan', 'Malolos', ''),
(219, 'Jaymart Maala', '2026-03-19', '12:35:51', '21:50:02', 9.24, 628.32, 'Late', '2026-03-18 04:35:26', 0.00, 1, NULL, 'Bulacan', 'Malolos', ''),
(220, 'Johnrichard Nicolas', '2026-03-19', '12:36:26', '21:23:50', 8.79, 597.72, 'Late', '2026-03-18 04:36:00', 0.00, 1, NULL, 'Bulacan', 'Malolos', ''),
(221, 'Johnrichard Nicolas', '2026-03-20', '09:25:26', NULL, NULL, NULL, 'Late', '2026-03-20 01:25:08', 0.00, 0, NULL, 'Bulacan', 'Malolos', ''),
(224, 'Jaymart Maala', '2026-03-20', '09:27:58', NULL, NULL, NULL, 'Late', '2026-03-20 01:27:34', 0.00, 0, NULL, 'Bulacan', 'Malolos', ''),
(228, 'Johnrichard Nicolas', '2026-03-23', '12:43:25', '17:57:48', 5.24, 419.20, 'Halfday', '2026-03-23 04:43:02', 0.00, 1, NULL, '', '', ''),
(229, 'Jaymart Maala', '2026-03-23', '12:43:31', '17:57:37', 5.24, 419.20, 'Halfday', '2026-03-23 04:43:09', 0.00, 1, NULL, '', '', ''),
(231, 'John Andrew Mendoza', '2026-03-23', NULL, NULL, NULL, NULL, 'Absent', '2026-03-23 11:31:17', 0.00, 0, NULL, NULL, NULL, NULL),
(232, 'Ronar Jhon Edquila', '2026-04-14', '08:45:14', '22:35:47', 13.84, 1107.20, 'Present', '2026-03-23 11:31:17', 0.00, 1, NULL, NULL, NULL, NULL),
(233, 'Justine Jabulin', '2026-03-23', NULL, NULL, NULL, NULL, 'Absent', '2026-03-23 11:31:17', 0.00, 0, NULL, NULL, NULL, NULL),
(246, 'Chael cruz', '2026-03-23', NULL, NULL, NULL, NULL, 'Absent', '2026-03-23 14:47:47', 0.00, 0, NULL, NULL, NULL, NULL),
(247, 'Ella', '2026-03-23', NULL, NULL, NULL, NULL, 'Absent', '2026-03-23 22:02:31', 0.00, 0, NULL, NULL, NULL, NULL),
(248, 'Johnrichard Nicolas', '2026-04-08', '08:13:41', '22:46:42', 14.55, 1164.00, 'Present', '2026-03-24 00:13:20', 0.00, 1, NULL, 'Bulacan', 'Malolos', ''),
(249, 'Ronar Jhon Edquila', '2026-04-08', '08:13:47', '21:38:59', 13.42, 1073.60, 'Present', '2026-03-24 00:13:27', 0.00, 1, NULL, 'Bulacan', 'Malolos', ''),
(250, 'John Andrew Mendoza', '2026-03-24', '08:13:54', NULL, NULL, NULL, 'Present', '2026-03-24 00:13:34', 0.00, 0, NULL, 'Bulacan', 'Malolos', ''),
(251, 'Justine Jabulin', '2026-03-24', NULL, NULL, NULL, NULL, 'Absent', '2026-03-24 11:18:24', 0.00, 0, NULL, NULL, NULL, NULL),
(252, 'John Andrew Mendoza', '2026-04-09', NULL, NULL, NULL, NULL, 'Absent', '2026-04-13 14:40:09', 0.00, 0, NULL, NULL, NULL, NULL),
(253, 'Johnrichard Nicolas', '2026-04-09', NULL, NULL, NULL, NULL, 'Absent', '2026-04-13 14:40:09', 0.00, 0, NULL, NULL, NULL, NULL),
(254, 'Justine Jabulin', '2026-04-09', NULL, NULL, NULL, NULL, 'Absent', '2026-04-13 14:40:09', 0.00, 0, NULL, NULL, NULL, NULL),
(255, 'Ronar Jhon Edquila', '2026-04-09', NULL, NULL, NULL, NULL, 'Absent', '2026-04-13 14:40:09', 0.00, 0, NULL, NULL, NULL, NULL);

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
  `status` varchar(20) NOT NULL DEFAULT '''active''',
  `password` varchar(255) NOT NULL DEFAULT '',
  `must_change_password` tinyint(1) NOT NULL DEFAULT 1
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `employees`
--

INSERT INTO `employees` (`employee_id`, `full_name`, `position`, `email`, `phone`, `status`, `password`, `must_change_password`) VALUES
('ADMIN470', 'drew', 'Admin', 'andrew@gmail.com', '0987 654 6784', 'Active', '$2y$10$xXWpd.xUnp5rqU8IlxNuEuWJzb0qZ0fuu2dLN8oKlp47XEVJvtnY2', 1),
('EMP003', 'Ronskie', 'Helper', 'ronarjhonedquila23@gmail.com', '0987 654 1234', 'Active', '$2y$10$xFh7KyCK8yuxZAHOXb.nJOWEMqdkm5SeK0ggY9AUNoLoLqvg2657e', 1),
('EMP004', 'Justine Jabulin', 'Helper', 'jabs@gmail.com', '0998 765 4321', 'Active', '$2y$10$ivaDykZiYf8e.TVN/7mO5elZDO9mD43f8w.3.W9wVvMvgGHaPd4Kq', 0),
('EMP006', 'Jaymart Maala', 'Helper', 'sirjay@gmail.com', '0905 145 1234', 'Inactive', '$2y$10$Tgzp3A7NY3mz8cWkJoFz1uWzPcEkpZfPNGjtVxr6viw6umxtc6dHe', 0),
('EMP007', 'Chael cruz', 'Helper', 'fhgddy@gmail.com', '09392704917', 'Inactive', '$2y$10$jmXkNgP61YqIJrVtUDLhAuFuHPjDcFMJxHxeQRUmlmj1jtIbRvZt2', 0),
('EMP008', 'Ella', 'Helper', 'ellatanigdecastro@gmail.com', '09763157905', 'Inactive', '$2y$10$OrMe/qBIGRd1.uM0oU6PwOtQEKRaMmGwn0ebaHQmAmPEweRrFkamy', 1),
('EMP009', 'Ronar Jhon Edquila', 'Coater', 'ronarjhonedquila0@gmail.com', '0939-270-4917', 'Active', '$2y$10$bPwiJdf0d84gnr7iUJXBc.RYpTFKrhq0F4lHN0ADNFU1sK9GdQ34i', 1),
('EMP010', 'chardd', 'Helper', 'chardds@gmail.com', '09763157909', 'Active', '$2y$10$klYWozm6GSEhePzZExSQYekdc3axaxBo/TxNNJYeQjEjax8wZ01Kq', 1),
('Finance', 'John Andrew Mendozaa', 'Finance', 'johnandrewmendoza0926@gmail.comm', '0905 123 4615', 'Active', '$2y$10$xFh7KyCK8yuxZAHOXb.nJOWEMqdkm5SeK0ggY9AUNoLoLqvg2657e', 1),
('FINANCE537', 'Ella', 'Finance', 'finance123@gmail.com', '09900885643', 'Active', '$2y$10$ag8k8z7ZGhIlWRiRZpCZvub6QsOXp1dFAZytni/4wyJSBA7ZVGF4G', 1),
('HR', 'Johnrichard Nicolas', 'HR', 'chard@gmail.com', '0905 574 1234', 'Active', '$2y$10$xFh7KyCK8yuxZAHOXb.nJOWEMqdkm5SeK0ggY9AUNoLoLqvg2657e', 1);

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
  `admin_approved_date` datetime DEFAULT NULL,
  `attachment` varchar(255) DEFAULT NULL,
  `hr_reject_reason` text DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `leave_requests`
--

INSERT INTO `leave_requests` (`leave_id`, `employee_id`, `name`, `leave_type`, `start_date`, `end_date`, `reason`, `status`, `approved_by`, `approved_date`, `date_filed`, `hr_approval_status`, `hr_approved_by`, `hr_approved_date`, `admin_approval_status`, `admin_approved_by`, `admin_approved_date`, `attachment`, `hr_reject_reason`) VALUES
(42, 'Finance', '', 'Vacation', '2026-02-02', '2026-02-05', 'Family bonding', 'approved', 'HR', '2026-03-23 14:46:33', '2026-02-02 01:36:01', 'pending', 'HR', '2026-03-23 14:46:33', 'pending', NULL, NULL, '1769996161_Screenshot (1).png', NULL),
(43, 'HR', '', 'Vacation', '2026-02-03', '2026-02-09', 'Outing', 'approved', 'HR', '2026-03-23 14:46:37', '2026-02-02 01:37:56', 'pending', 'HR', '2026-03-23 14:46:37', 'pending', NULL, NULL, '1769996276_Screenshot (5).png', NULL),
(68, 'EMP009', '', 'Sick', '2026-03-17', '2026-03-24', 'FEVER', 'approved', 'HR', '2026-03-24 00:31:20', '2026-03-24 00:29:34', 'pending', 'HR', '2026-03-24 00:31:20', 'pending', NULL, NULL, '1774312174_Screenshot (18).png', NULL),
(69, 'EMP009', '', 'Vacation', '2026-04-25', '2026-04-29', 'urwef', 'approved', 'HR', '2026-04-11 12:06:01', '2026-04-11 12:05:40', 'pending', 'HR', '2026-04-11 12:06:01', 'pending', NULL, NULL, '1775909140_rebirth logo.png', NULL);

-- --------------------------------------------------------

--
-- Table structure for table `payroll`
--

CREATE TABLE `payroll` (
  `id` int(11) NOT NULL,
  `name` varchar(255) DEFAULT NULL,
  `payroll_date` date DEFAULT NULL,
  `status` varchar(50) DEFAULT NULL,
  `amount` decimal(10,2) DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT current_timestamp(),
  `employee_id` int(11) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `payroll`
--

INSERT INTO `payroll` (`id`, `name`, `payroll_date`, `status`, `amount`, `created_at`, `employee_id`) VALUES
(1, 'John Andrew Mendoza', '2026-01-19', 'Present', 500.00, '2026-01-19 05:52:13', 0),
(2, 'John Andrew Mendoza', '2026-01-19', 'Present', 500.00, '2026-01-19 05:52:15', 0),
(3, 'John Andrew Mendoza', '2026-01-19', 'Present', 500.00, '2026-01-19 05:52:19', 0),
(4, 'John Andrew Mendoza', '2026-01-19', 'Present', 500.00, '2026-01-19 05:58:52', 0),
(5, 'John Andrew Mendoza', '2026-01-19', 'Present', 500.00, '2026-01-19 05:58:53', 0),
(6, 'John Andrew Mendoza', '2026-01-19', 'Present', 500.00, '2026-01-19 06:02:44', 0),
(7, 'Jaymart Maala', '2026-01-19', 'Present', 500.00, '2026-01-19 06:02:44', 0),
(8, 'John Andrew Mendoza', '2026-01-19', 'Present', 500.00, '2026-01-19 06:12:18', 0),
(9, 'Jaymart Maala', '2026-01-19', 'Present', 500.00, '2026-01-19 06:12:18', 0);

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

-- --------------------------------------------------------

--
-- Table structure for table `system_settings`
--

CREATE TABLE `system_settings` (
  `id` int(11) NOT NULL,
  `hourly_rate` decimal(10,2) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `system_settings`
--

INSERT INTO `system_settings` (`id`, `hourly_rate`) VALUES
(1, 80.00);

-- --------------------------------------------------------

--
-- Table structure for table `system_users`
--

CREATE TABLE `system_users` (
  `id` int(11) NOT NULL,
  `employee_id` varchar(50) DEFAULT NULL,
  `password` varchar(255) DEFAULT NULL,
  `role` varchar(20) DEFAULT NULL,
  `full_name` varchar(100) DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `system_users`
--

INSERT INTO `system_users` (`id`, `employee_id`, `password`, `role`, `full_name`, `created_at`) VALUES
(1, 'hr123', '$2y$10$Z.e2sH.qXkexErHwQaWxJuKJpzWTudfMm.xnMrTTHtj5vWZfh0.eq', 'hr', 'drew', '2026-04-14 14:31:52'),
(2, 'emp009', '$2y$10$d1GAntH/THUqid2IdHraM.IFt45IviHcVlG5dtcma0GDliiYSvF6S', 'admin', 'drew', '2026-04-14 14:50:46'),
(3, 'admin111', '$2y$10$KHRUgIJq886BB9XdbBTnJ.Ty1hq.c4VAvKUkDH6Eh5ue0y1dStzhq', 'admin', 'opowfewef', '2026-04-14 14:52:20');

--
-- Indexes for dumped tables
--

--
-- Indexes for table `advance_payments`
--
ALTER TABLE `advance_payments`
  ADD PRIMARY KEY (`id`);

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
-- Indexes for table `payroll`
--
ALTER TABLE `payroll`
  ADD PRIMARY KEY (`id`);

--
-- Indexes for table `payslips`
--
ALTER TABLE `payslips`
  ADD PRIMARY KEY (`payslip_id`),
  ADD KEY `employee_id` (`employee_id`);

--
-- Indexes for table `system_settings`
--
ALTER TABLE `system_settings`
  ADD PRIMARY KEY (`id`);

--
-- Indexes for table `system_users`
--
ALTER TABLE `system_users`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `username` (`employee_id`);

--
-- AUTO_INCREMENT for dumped tables
--

--
-- AUTO_INCREMENT for table `advance_payments`
--
ALTER TABLE `advance_payments`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=43;

--
-- AUTO_INCREMENT for table `attendance`
--
ALTER TABLE `attendance`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=256;

--
-- AUTO_INCREMENT for table `leave_requests`
--
ALTER TABLE `leave_requests`
  MODIFY `leave_id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=70;

--
-- AUTO_INCREMENT for table `payroll`
--
ALTER TABLE `payroll`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=10;

--
-- AUTO_INCREMENT for table `payslips`
--
ALTER TABLE `payslips`
  MODIFY `payslip_id` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `system_settings`
--
ALTER TABLE `system_settings`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=2;

--
-- AUTO_INCREMENT for table `system_users`
--
ALTER TABLE `system_users`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=4;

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
