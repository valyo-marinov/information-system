-- phpMyAdmin SQL Dump
-- version 5.2.3
-- https://www.phpmyadmin.net/
--
-- Host: 127.0.0.1:3306
-- Generation Time: Nov 30, 2026 at 02:09 AM
-- Server version: 9.7.4
-- PHP Version: 8.5.13

SET SQL_MODE = "NO_AUTO_VALUE_ON_ZERO";
START TRANSACTION;
SET time_zone = "+00:00";


/*!40101 SET @OLD_CHARACTER_SET_CLIENT=@@CHARACTER_SET_CLIENT */;
/*!40101 SET @OLD_CHARACTER_SET_RESULTS=@@CHARACTER_SET_RESULTS */;
/*!40101 SET @OLD_COLLATION_CONNECTION=@@COLLATION_CONNECTION */;
/*!40101 SET NAMES utf8mb4 */;

--
-- Database: `school_hrms`
--

-- --------------------------------------------------------

--
-- Table structure for table `attendance_records`
--

DROP TABLE IF EXISTS `attendance_records`;
CREATE TABLE IF NOT EXISTS `attendance_records` (
  `id` int NOT NULL AUTO_INCREMENT,
  `employee_id` int NOT NULL,
  `date` date NOT NULL,
  `check_in` time DEFAULT NULL,
  `check_out` time DEFAULT NULL,
  `status` enum('OFFICE','REMOTE','ABSENT','LATE') COLLATE utf8mb4_unicode_ci DEFAULT 'OFFICE',
  `created_at` timestamp NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` timestamp NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `idx_att_employee` (`employee_id`)
) ENGINE=InnoDB AUTO_INCREMENT=6 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `attendance_records`
--

INSERT INTO `attendance_records` (`id`, `employee_id`, `date`, `check_in`, `check_out`, `status`, `created_at`, `updated_at`) VALUES
(1, 1, '2026-10-19', '07:45:00', '16:00:00', 'OFFICE', '2026-11-23 20:53:13', '2026-11-23 20:53:13'),
(2, 2, '2026-10-19', '08:00:00', '14:30:00', 'OFFICE', '2026-11-23 20:53:13', '2026-11-23 20:53:13'),
(3, 3, '2026-10-19', '07:50:00', '15:15:00', 'OFFICE', '2026-11-23 20:53:13', '2026-11-23 20:53:13'),
(4, 4, '2026-10-19', '08:00:00', '17:00:00', 'OFFICE', '2026-11-23 20:53:13', '2026-11-23 20:53:13'),
(5, 1, '2026-11-20', '08:00:00', '16:30:00', 'REMOTE', '2026-11-23 20:53:13', '2026-11-23 20:53:13');

-- --------------------------------------------------------

--
-- Table structure for table `audit_logs`
--

DROP TABLE IF EXISTS `audit_logs`;
CREATE TABLE IF NOT EXISTS `audit_logs` (
  `id` int NOT NULL AUTO_INCREMENT,
  `user_id` int DEFAULT NULL,
  `action` varchar(100) COLLATE utf8mb4_unicode_ci NOT NULL,
  `details` text COLLATE utf8mb4_unicode_ci,
  `ip_address` varchar(45) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB AUTO_INCREMENT=2 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `audit_logs`
--

INSERT INTO `audit_logs` (`id`, `user_id`, `action`, `details`, `ip_address`, `created_at`) VALUES
(1, 1, 'LOGIN', 'Вход в училищната система', '127.0.0.1', '2026-11-23 20:53:13');

-- --------------------------------------------------------

--
-- Table structure for table `cache`
--

DROP TABLE IF EXISTS `cache`;
CREATE TABLE IF NOT EXISTS `cache` (
  `key` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `value` mediumtext COLLATE utf8mb4_unicode_ci NOT NULL,
  `expiration` int NOT NULL,
  PRIMARY KEY (`key`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `cache_locks`
--

DROP TABLE IF EXISTS `cache_locks`;
CREATE TABLE IF NOT EXISTS `cache_locks` (
  `key` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `owner` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `expiration` int NOT NULL,
  PRIMARY KEY (`key`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `departments`
--

DROP TABLE IF EXISTS `departments`;
CREATE TABLE IF NOT EXISTS `departments` (
  `id` int NOT NULL AUTO_INCREMENT,
  `name` varchar(100) COLLATE utf8mb4_unicode_ci NOT NULL,
  `code` varchar(20) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `manager_id` int DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` timestamp NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uk_departments_code` (`code`),
  KEY `fk_departments_manager` (`manager_id`)
) ENGINE=InnoDB AUTO_INCREMENT=8 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `departments`
--

INSERT INTO `departments` (`id`, `name`, `code`, `manager_id`, `created_at`, `updated_at`) VALUES
(1, '8А клас (Системно програмиране)', '8A', 2, '2026-11-23 20:53:12', '2026-11-23 20:53:12'),
(2, '10Б клас (Киберсигурност)', '10B', 3, '2026-11-23 20:53:12', '2026-11-23 20:53:12'),
(3, '11В клас (Приложна информатика)', '11V', 1, '2026-11-23 20:53:12', '2026-11-23 20:53:12'),
(4, 'Учителска колегия', 'TEACHERS', 4, '2026-11-23 20:53:12', '2026-11-23 20:53:12'),
(5, 'Ръководство и Администрация (ЗАС)', 'ADMIN_DEPT', 5, '2026-11-25 20:06:18', '2026-11-25 20:06:18'),
(6, 'Непедагогически и помощен персонал', 'NON_TEACHING', 6, '2026-11-25 20:06:18', '2026-11-25 20:06:18'),
(7, 'Здравен кабинет и Педагогическа подкрепа', 'SUPPORT_TEAM', 11, '2026-11-25 20:06:42', '2026-11-25 20:06:42');

-- --------------------------------------------------------

--
-- Table structure for table `employees`
--

DROP TABLE IF EXISTS `employees`;
CREATE TABLE IF NOT EXISTS `employees` (
  `id` int NOT NULL AUTO_INCREMENT,
  `first_name` varchar(50) COLLATE utf8mb4_unicode_ci NOT NULL,
  `surname` varchar(50) COLLATE utf8mb4_unicode_ci NOT NULL,
  `last_name` varchar(50) COLLATE utf8mb4_unicode_ci NOT NULL,
  `egn_encrypted` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `hire_date` date NOT NULL,
  `contact` varchar(120) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `salary` decimal(10,2) DEFAULT NULL,
  `remaining_leave_days` int NOT NULL DEFAULT '20',
  `is_active` tinyint(1) NOT NULL DEFAULT '1',
  `termination_date` date DEFAULT NULL,
  `department_id` int DEFAULT NULL,
  `position_id` int DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` timestamp NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `idx_employees_department` (`department_id`),
  KEY `idx_employees_position` (`position_id`)
) ENGINE=InnoDB AUTO_INCREMENT=13 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `employees`
--

INSERT INTO `employees` (`id`, `first_name`, `surname`, `last_name`, `egn_encrypted`, `hire_date`, `contact`, `salary`, `remaining_leave_days`, `is_active`, `termination_date`, `department_id`, `position_id`, `created_at`, `updated_at`) VALUES
(1, 'Николай', 'Йорданов', 'Стоянов', 'ENC_EGN_8001011234', '2018-09-15', '0888 112 233 / n_stoyanov@school.bg', 2650.00, 40, 1, NULL, 4, 1, '2026-11-23 20:53:12', '2026-11-23 20:53:12'),
(2, 'Калоян', 'Станислав', 'Станев', 'ENC_EGN_8505124321', '2020-09-15', '0887 445 566 / k_stanev@school.bg', 2750.00, 39, 1, NULL, 1, 3, '2026-11-23 20:53:12', '2026-11-30 00:02:34'),
(3, 'Боян', 'Стефанов', 'Илиев', 'ENC_EGN_7808209988', '2015-09-15', '0889 778 899 / b_iliev@school.bg', 2900.00, 48, 1, NULL, 2, 3, '2026-11-23 20:53:12', '2026-11-23 20:53:12'),
(4, 'Мария', 'Калоянова', 'Георгиева', 'ENC_EGN_8211051122', '2012-09-15', '0888 001 122 / director@school.bg', 4200.00, 2, 1, NULL, 4, 4, '2026-11-23 20:53:12', '2026-11-30 00:02:28'),
(5, 'Елена', 'Димитрова', 'Петрова', 'ENC_EGN_7904145566', '2016-09-01', '0888 223 344 / zam_director@school.bg', 3400.00, 48, 1, NULL, 5, 5, '2026-11-25 20:06:18', '2026-11-25 20:06:18'),
(6, 'Светлана', 'Георгиева', 'Колева', 'ENC_EGN_8109223344', '2017-03-10', '0887 556 677 / zas@school.bg', 2250.00, 26, 1, NULL, 5, 6, '2026-11-25 20:06:18', '2026-11-25 20:06:18'),
(7, 'Румяна', 'Иванова', 'Тодорова', 'ENC_EGN_7502187788', '2014-11-01', '0889 334 455 / accounting@school.bg', 2500.00, 26, 1, NULL, 5, 7, '2026-11-25 20:06:18', '2026-11-25 20:06:18'),
(8, 'Петър', 'Христов', 'Николов', 'ENC_EGN_6912039900', '2019-05-15', '0886 778 800 / p_nikolov@school.bg', 1550.00, 20, 1, NULL, 6, 9, '2026-11-25 20:06:18', '2026-11-25 20:06:18'),
(9, 'Гинка', 'Стоянова', 'Василева', 'ENC_EGN_7207112211', '2021-01-12', '0885 990 011 / g_vasileva@school.bg', 1250.00, 20, 1, NULL, 6, 10, '2026-11-25 20:06:18', '2026-11-25 20:06:18'),
(10, 'Д-р Пламен', 'Веселинов', 'Димитров', 'ENC_EGN_7608154433', '2018-02-01', '0888 661 122 / doctor@school.bg', 2550.00, 26, 1, NULL, 7, 11, '2026-11-25 20:06:42', '2026-11-25 20:06:42'),
(11, 'Десислава', 'Атанасова', 'Маркова', 'ENC_EGN_8603278899', '2019-09-15', '0887 772 233 / psychologist@school.bg', 2600.00, 48, 1, NULL, 7, 12, '2026-11-25 20:06:42', '2026-11-25 20:06:42'),
(12, 'Виктория', 'Николаева', 'Христова', 'ENC_EGN_8911196655', '2021-09-15', '0889 883 344 / logoped@school.bg', 2500.00, 48, 1, NULL, 7, 13, '2026-11-25 20:06:42', '2026-11-25 20:06:42');

-- --------------------------------------------------------

--
-- Table structure for table `employee_department_history`
--

DROP TABLE IF EXISTS `employee_department_history`;
CREATE TABLE IF NOT EXISTS `employee_department_history` (
  `id` int NOT NULL AUTO_INCREMENT,
  `employee_id` int NOT NULL,
  `department_id` int NOT NULL,
  `start_date` date NOT NULL,
  `end_date` date DEFAULT NULL,
  `reason` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` timestamp NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `idx_edh_employee` (`employee_id`),
  KEY `idx_edh_department` (`department_id`)
) ENGINE=InnoDB AUTO_INCREMENT=13 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `employee_department_history`
--

INSERT INTO `employee_department_history` (`id`, `employee_id`, `department_id`, `start_date`, `end_date`, `reason`, `created_at`, `updated_at`) VALUES
(1, 1, 4, '2018-09-15', NULL, 'Първоначално назначаване', '2026-11-23 20:53:12', '2026-11-23 20:53:12'),
(2, 2, 1, '2020-09-15', NULL, 'Назначаване като класен ръководител на 8А', '2026-11-23 20:53:12', '2026-11-23 20:53:12'),
(3, 3, 2, '2015-09-15', NULL, 'Назначаване като класен ръководител на 10Б', '2026-11-23 20:53:12', '2026-11-23 20:53:12'),
(4, 4, 4, '2012-09-15', NULL, 'Назначаване на длъжност Директор', '2026-11-23 20:53:12', '2026-11-23 20:53:12'),
(5, 5, 5, '2016-09-01', NULL, 'Назначаване на длъжност Зам.-директор', '2026-11-25 20:06:19', '2026-11-25 20:06:19'),
(6, 6, 5, '2017-03-10', NULL, 'Назначаване на длъжност ЗАС', '2026-11-25 20:06:19', '2026-11-25 20:06:19'),
(7, 7, 5, '2014-11-01', NULL, 'Назначаване в счетоводен отдел', '2026-11-25 20:06:19', '2026-11-25 20:06:19'),
(8, 8, 6, '2019-05-15', NULL, 'Назначаване в непедагогически персонал', '2026-11-25 20:06:19', '2026-11-25 20:06:19'),
(9, 9, 6, '2021-01-12', NULL, 'Назначаване в непедагогически персонал', '2026-11-25 20:06:19', '2026-11-25 20:06:19'),
(10, 10, 7, '2018-02-01', NULL, 'Назначаване в училищен здравен кабинет', '2026-11-25 20:06:42', '2026-11-25 20:06:42'),
(11, 11, 7, '2019-09-15', NULL, 'Назначаване на длъжност Училищен психолог', '2026-11-25 20:06:42', '2026-11-25 20:06:42'),
(12, 12, 7, '2021-09-15', NULL, 'Назначаване на длъжност Логопед', '2026-11-25 20:06:42', '2026-11-25 20:06:42');

-- --------------------------------------------------------

--
-- Table structure for table `employee_trainings`
--

DROP TABLE IF EXISTS `employee_trainings`;
CREATE TABLE IF NOT EXISTS `employee_trainings` (
  `id` int NOT NULL AUTO_INCREMENT,
  `employee_id` int NOT NULL,
  `training_id` int NOT NULL,
  `status` enum('REGISTERED','COMPLETED','CANCELLED') COLLATE utf8mb4_unicode_ci DEFAULT 'REGISTERED',
  `completion_date` date DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` timestamp NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `idx_et_employee` (`employee_id`),
  KEY `idx_et_training` (`training_id`)
) ENGINE=InnoDB AUTO_INCREMENT=3 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `employee_trainings`
--

INSERT INTO `employee_trainings` (`id`, `employee_id`, `training_id`, `status`, `completion_date`, `created_at`, `updated_at`) VALUES
(1, 1, 1, 'REGISTERED', NULL, '2026-11-23 20:53:13', '2026-11-23 20:53:13'),
(2, 3, 2, 'COMPLETED', '2026-05-10', '2026-11-23 20:53:13', '2026-11-23 20:53:13');

-- --------------------------------------------------------

--
-- Table structure for table `leave_balances`
--

DROP TABLE IF EXISTS `leave_balances`;
CREATE TABLE IF NOT EXISTS `leave_balances` (
  `id` int NOT NULL AUTO_INCREMENT,
  `employee_id` int NOT NULL,
  `leave_type_id` int NOT NULL,
  `year` int NOT NULL,
  `remaining_days` int NOT NULL,
  `created_at` timestamp NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` timestamp NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `idx_lb_employee` (`employee_id`),
  KEY `idx_lb_leave_type` (`leave_type_id`)
) ENGINE=InnoDB AUTO_INCREMENT=13 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `leave_balances`
--

INSERT INTO `leave_balances` (`id`, `employee_id`, `leave_type_id`, `year`, `remaining_days`, `created_at`, `updated_at`) VALUES
(1, 1, 1, 2026, 40, '2026-11-23 20:53:13', '2026-11-23 20:53:13'),
(2, 2, 1, 2026, 45, '2026-11-23 20:53:13', '2026-11-23 20:53:13'),
(3, 3, 1, 2026, 48, '2026-11-23 20:53:13', '2026-11-23 20:53:13'),
(4, 4, 1, 2026, 35, '2026-11-23 20:53:13', '2026-11-23 20:53:13'),
(5, 5, 1, 2026, 48, '2026-11-25 20:06:19', '2026-11-25 20:06:19'),
(6, 6, 1, 2026, 26, '2026-11-25 20:06:19', '2026-11-25 20:06:19'),
(7, 7, 1, 2026, 26, '2026-11-25 20:06:19', '2026-11-25 20:06:19'),
(8, 8, 1, 2026, 20, '2026-11-25 20:06:19', '2026-11-25 20:06:19'),
(9, 9, 1, 2026, 20, '2026-11-25 20:06:19', '2026-11-25 20:06:19'),
(10, 10, 1, 2026, 26, '2026-11-25 20:06:42', '2026-11-25 20:06:42'),
(11, 11, 1, 2026, 48, '2026-11-25 20:06:42', '2026-11-25 20:06:42'),
(12, 12, 1, 2026, 48, '2026-11-25 20:06:42', '2026-11-25 20:06:42');

-- --------------------------------------------------------

--
-- Table structure for table `leave_requests`
--

DROP TABLE IF EXISTS `leave_requests`;
CREATE TABLE IF NOT EXISTS `leave_requests` (
  `id` int NOT NULL AUTO_INCREMENT,
  `employee_id` int NOT NULL,
  `leave_type_id` int NOT NULL,
  `start_date` date NOT NULL,
  `end_date` date NOT NULL,
  `status` enum('PENDING','APPROVED','REJECTED') COLLATE utf8mb4_unicode_ci DEFAULT 'PENDING',
  `reason` text COLLATE utf8mb4_unicode_ci,
  `created_at` timestamp NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` timestamp NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `idx_lr_employee` (`employee_id`),
  KEY `idx_lr_leave_type` (`leave_type_id`)
) ENGINE=InnoDB AUTO_INCREMENT=16 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `leave_requests`
--

INSERT INTO `leave_requests` (`id`, `employee_id`, `leave_type_id`, `start_date`, `end_date`, `status`, `reason`, `created_at`, `updated_at`) VALUES
(1, 1, 4, '2026-11-10', '2026-11-12', 'APPROVED', 'Обучение за интерактивни дъски', '2026-11-23 20:53:13', '2026-11-23 20:53:13'),
(2, 2, 2, '2026-10-25', '2026-10-28', 'APPROVED', 'Болничен лист', '2026-11-23 20:53:13', '2026-11-30 00:02:15'),
(3, 4, 4, '2026-11-02', '2026-11-04', 'APPROVED', NULL, '2026-11-23 20:58:20', '2026-11-30 00:02:28'),
(4, 4, 1, '2026-11-05', '2026-12-05', 'REJECTED', NULL, '2026-11-23 20:59:24', '2026-11-23 21:01:53'),
(5, 4, 1, '2026-12-01', '2026-12-09', 'REJECTED', NULL, '2026-11-23 21:00:15', '2026-11-23 21:01:11'),
(6, 4, 1, '2026-12-14', '2026-12-17', 'APPROVED', NULL, '2026-11-23 21:03:10', '2026-11-23 21:03:22'),
(7, 1, 1, '2026-10-29', '2026-10-31', 'PENDING', NULL, '2026-11-23 21:12:15', '2026-11-23 21:12:15'),
(8, 1, 1, '2026-12-21', '2026-12-24', 'PENDING', NULL, '2026-11-25 22:14:41', '2026-11-25 22:14:41'),
(9, 1, 1, '2026-12-28', '2026-12-31', 'PENDING', NULL, '2026-11-25 22:14:56', '2026-11-25 22:14:56'),
(10, 1, 1, '2026-11-13', '2026-11-13', 'PENDING', NULL, '2026-11-25 22:17:33', '2026-11-25 22:17:33'),
(11, 1, 2, '2026-11-18', '2026-11-19', 'PENDING', NULL, '2026-11-25 22:17:58', '2026-11-25 22:17:58'),
(12, 10, 1, '2026-11-02', '2026-11-04', 'PENDING', 'не мога детето болно', '2026-11-26 19:30:39', '2026-11-26 19:30:39'),
(13, 10, 1, '2026-11-05', '2026-11-05', 'PENDING', NULL, '2026-11-26 19:30:48', '2026-11-26 19:30:48'),
(14, 10, 1, '2026-11-06', '2026-11-06', 'PENDING', NULL, '2026-11-26 19:30:59', '2026-11-26 19:30:59'),
(15, 4, 1, '2026-11-16', '2026-11-16', 'PENDING', NULL, '2026-11-30 00:03:01', '2026-11-30 00:03:01');

-- --------------------------------------------------------

--
-- Table structure for table `leave_types`
--

DROP TABLE IF EXISTS `leave_types`;
CREATE TABLE IF NOT EXISTS `leave_types` (
  `id` int NOT NULL AUTO_INCREMENT,
  `name` varchar(100) COLLATE utf8mb4_unicode_ci NOT NULL,
  `default_days_per_year` int DEFAULT '20',
  `is_paid` tinyint(1) DEFAULT '1',
  `created_at` timestamp NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` timestamp NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB AUTO_INCREMENT=5 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `leave_types`
--

INSERT INTO `leave_types` (`id`, `name`, `default_days_per_year`, `is_paid`, `created_at`, `updated_at`) VALUES
(1, 'Платен годишен отпуск (Ваканция)', 48, 1, '2026-11-23 20:53:13', '2026-11-23 20:53:13'),
(2, 'Болничен', 30, 1, '2026-11-23 20:53:13', '2026-11-23 20:53:13'),
(3, 'Неплатен отпуск', 30, 0, '2026-11-23 20:53:13', '2026-11-23 20:53:13'),
(4, 'Квалификационен курс / Конференция', 10, 1, '2026-11-23 20:53:13', '2026-11-23 20:53:13');

-- --------------------------------------------------------

--
-- Table structure for table `performance_reviews`
--

DROP TABLE IF EXISTS `performance_reviews`;
CREATE TABLE IF NOT EXISTS `performance_reviews` (
  `id` int NOT NULL AUTO_INCREMENT,
  `employee_id` int NOT NULL,
  `reviewer_id` int NOT NULL,
  `review_date` date NOT NULL,
  `rating` int DEFAULT NULL,
  `feedback` text COLLATE utf8mb4_unicode_ci,
  `created_at` timestamp NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` timestamp NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `idx_pr_employee` (`employee_id`),
  KEY `idx_pr_reviewer` (`reviewer_id`)
) ;

--
-- Dumping data for table `performance_reviews`
--

INSERT INTO `performance_reviews` (`id`, `employee_id`, `reviewer_id`, `review_date`, `rating`, `feedback`, `created_at`, `updated_at`) VALUES
(1, 1, 4, '2026-01-15', 5, 'Отлични резултати на учениците на олимпиади.', '2026-11-23 20:53:13', '2026-11-23 20:53:13'),
(2, 2, 4, '2026-01-16', 5, 'Отлично водене на документацията на 8А клас.', '2026-11-23 20:53:13', '2026-11-23 20:53:13');

-- --------------------------------------------------------

--
-- Table structure for table `positions`
--

DROP TABLE IF EXISTS `positions`;
CREATE TABLE IF NOT EXISTS `positions` (
  `id` int NOT NULL AUTO_INCREMENT,
  `title` varchar(100) COLLATE utf8mb4_unicode_ci NOT NULL,
  `min_salary` decimal(10,2) DEFAULT NULL,
  `max_salary` decimal(10,2) DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` timestamp NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB AUTO_INCREMENT=14 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `positions`
--

INSERT INTO `positions` (`id`, `title`, `min_salary`, `max_salary`, `created_at`, `updated_at`) VALUES
(1, 'Учител по Информатика и ИТ', 2000.00, 3000.00, '2026-11-23 20:53:12', '2026-11-23 20:53:12'),
(2, 'Учител по Математика', 2000.00, 3000.00, '2026-11-23 20:53:12', '2026-11-23 20:53:12'),
(3, 'Класен ръководител', 2200.00, 3200.00, '2026-11-23 20:53:12', '2026-11-23 20:53:12'),
(4, 'Директор', 3500.00, 5000.00, '2026-11-23 20:53:12', '2026-11-23 20:53:12'),
(5, 'Заместник-директор по учебната дейност', 3000.00, 4200.00, '2026-11-25 20:06:18', '2026-11-25 20:06:18'),
(6, 'Завеждащ административна служба (ЗАС)', 1900.00, 2600.00, '2026-11-25 20:06:18', '2026-11-25 20:06:18'),
(7, 'Главен счетоводител', 2100.00, 2900.00, '2026-11-25 20:06:18', '2026-11-25 20:06:18'),
(8, 'Технически секретар / Деловодител', 1500.00, 2000.00, '2026-11-25 20:06:18', '2026-11-25 20:06:18'),
(9, 'Домакин и поддръжка', 1300.00, 1800.00, '2026-11-25 20:06:18', '2026-11-25 20:06:18'),
(10, 'Хигиенист', 1100.00, 1500.00, '2026-11-25 20:06:18', '2026-11-25 20:06:18'),
(11, 'Училищен лекар / Медицински специалист', 2100.00, 2900.00, '2026-11-25 20:06:41', '2026-11-25 20:06:41'),
(12, 'Училищен психолог', 2200.00, 3100.00, '2026-11-25 20:06:41', '2026-11-25 20:06:41'),
(13, 'Логопед', 2200.00, 3100.00, '2026-11-25 20:06:41', '2026-11-25 20:06:41');

-- --------------------------------------------------------

--
-- Table structure for table `sessions`
--

DROP TABLE IF EXISTS `sessions`;
CREATE TABLE IF NOT EXISTS `sessions` (
  `id` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `user_id` bigint UNSIGNED DEFAULT NULL,
  `ip_address` varchar(45) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `user_agent` text COLLATE utf8mb4_unicode_ci,
  `payload` longtext COLLATE utf8mb4_unicode_ci NOT NULL,
  `last_activity` int NOT NULL,
  PRIMARY KEY (`id`),
  KEY `idx_sessions_user_id` (`user_id`),
  KEY `idx_sessions_last_activity` (`last_activity`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `sessions`
--

INSERT INTO `sessions` (`id`, `user_id`, `ip_address`, `user_agent`, `payload`, `last_activity`) VALUES
('A3k0bjKoQh3k6oKP0OLxOSQP51rvroliU2VwrMdr', NULL, '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36', 'eyJfdG9rZW4iOiI0c0tiWkJGYkNnOWZ5eHF4Z2xHUUVHa25qd2ZTUVQxSHJKeTZMOXlrIiwiX2ZsYXNoIjp7Im9sZCI6W10sIm5ldyI6W119LCJfcHJldmlvdXMiOnsidXJsIjoiaHR0cDpcL1wvbG9jYWxob3N0XC9pbmZvcm1hdGlvbi1zeXN0ZW1cL3B1YmxpY1wvbG9naW4iLCJyb3V0ZSI6ImxvZ2luIn19', 1795997017);

-- --------------------------------------------------------

--
-- Table structure for table `trainings`
--

DROP TABLE IF EXISTS `trainings`;
CREATE TABLE IF NOT EXISTS `trainings` (
  `id` int NOT NULL AUTO_INCREMENT,
  `title` varchar(150) COLLATE utf8mb4_unicode_ci NOT NULL,
  `provider` varchar(100) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `start_date` date DEFAULT NULL,
  `end_date` date DEFAULT NULL,
  `cost` decimal(10,2) DEFAULT '0.00',
  `created_at` timestamp NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` timestamp NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB AUTO_INCREMENT=3 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `trainings`
--

INSERT INTO `trainings` (`id`, `title`, `provider`, `start_date`, `end_date`, `cost`, `created_at`, `updated_at`) VALUES
(1, 'Дигитални умения в училище', 'РУО / МОН', '2026-11-15', '2026-11-18', 0.00, '2026-11-23 20:53:13', '2026-11-23 20:53:13'),
(2, 'Защита на личните данни (GDPR) за учители', 'МОН', '2026-12-01', '2026-12-03', 0.00, '2026-11-23 20:53:13', '2026-11-23 20:53:13');

-- --------------------------------------------------------

--
-- Table structure for table `users`
--

DROP TABLE IF EXISTS `users`;
CREATE TABLE IF NOT EXISTS `users` (
  `id` bigint UNSIGNED NOT NULL AUTO_INCREMENT,
  `email` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `email_verified_at` timestamp NULL DEFAULT NULL,
  `password` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `remember_token` varchar(100) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uk_users_email` (`email`)
) ENGINE=InnoDB AUTO_INCREMENT=9 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `users`
--

INSERT INTO `users` (`id`, `email`, `email_verified_at`, `password`, `remember_token`, `created_at`, `updated_at`) VALUES
(1, 'director@school.bg', NULL, '$2y$12$j1Xbf7NcBU..N3hd2cIpVOmKCcwbasDLC4s4MDw3H4SDaqLKPWs.6', NULL, '2026-11-23 20:53:13', '2026-11-23 18:57:18'),
(2, 'n_stoyanov@school.bg', NULL, '$2y$12$LQo.zZ636MWE2Ina5xnqlOkrlnJI4wkoYbEmBJVdmP9UeCzxcmgbm', NULL, '2026-11-23 20:53:13', '2026-11-23 19:07:44'),
(3, 'zam_director@school.bg', NULL, '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', NULL, '2026-11-25 20:06:19', '2026-11-25 20:06:19'),
(4, 'zas@school.bg', NULL, '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', NULL, '2026-11-25 20:06:19', '2026-11-25 20:06:19'),
(5, 'p_nikolov@school.bg', NULL, '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', NULL, '2026-11-25 20:06:19', '2026-11-25 20:06:19'),
(6, 'doctor@school.bg', NULL, '$2y$12$zv6gDv40lxgBTAf0dlMVJOGv5OwZ84dX2cU6RVyX6vmKheE12TZuK', NULL, '2026-11-25 20:06:42', '2026-11-26 17:29:01'),
(7, 'psychologist@school.bg', NULL, '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', NULL, '2026-11-25 20:06:42', '2026-11-25 20:06:42'),
(8, 'logoped@school.bg', NULL, '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', NULL, '2026-11-25 20:06:42', '2026-11-25 20:06:42');

-- --------------------------------------------------------

--
-- Table structure for table `user_accounts`
--

DROP TABLE IF EXISTS `user_accounts`;
CREATE TABLE IF NOT EXISTS `user_accounts` (
  `id` int NOT NULL AUTO_INCREMENT,
  `employee_id` int NOT NULL,
  `username` varchar(50) COLLATE utf8mb4_unicode_ci NOT NULL,
  `email` varchar(150) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `password_hash` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `role` enum('ADMIN','MANAGER','EMPLOYEE') COLLATE utf8mb4_unicode_ci DEFAULT 'EMPLOYEE',
  `is_active` tinyint(1) DEFAULT '1',
  `created_at` timestamp NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` timestamp NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uk_user_accounts_username` (`username`),
  KEY `idx_ua_employee` (`employee_id`)
) ENGINE=InnoDB AUTO_INCREMENT=9 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `user_accounts`
--

INSERT INTO `user_accounts` (`id`, `employee_id`, `username`, `email`, `password_hash`, `role`, `is_active`, `created_at`, `updated_at`) VALUES
(1, 4, 'admin', 'director@school.bg', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'ADMIN', 1, '2026-11-23 20:53:13', '2026-11-25 20:51:52'),
(2, 1, 'n_stoyanov', 'n_stoyanov@school.bg', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'EMPLOYEE', 1, '2026-11-23 20:53:13', '2026-11-23 20:53:13'),
(3, 5, 'zam_director', 'zam_director@school.bg', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'MANAGER', 1, '2026-11-25 20:06:19', '2026-11-25 20:06:19'),
(4, 6, 'zas', 'zas@school.bg', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'MANAGER', 1, '2026-11-25 20:06:19', '2026-11-25 20:06:19'),
(5, 8, 'p_nikolov', 'p_nikolov@school.bg', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'EMPLOYEE', 1, '2026-11-25 20:06:19', '2026-11-25 20:06:19'),
(6, 10, 'doctor', 'doctor@school.bg', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'EMPLOYEE', 1, '2026-11-25 20:06:42', '2026-11-25 20:06:42'),
(7, 11, 'psychologist', 'psychologist@school.bg', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'MANAGER', 1, '2026-11-25 20:06:42', '2026-11-25 20:06:42'),
(8, 12, 'logoped', 'logoped@school.bg', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'EMPLOYEE', 1, '2026-11-25 20:06:42', '2026-11-25 20:06:42');

--
-- Constraints for dumped tables
--

--
-- Constraints for table `attendance_records`
--
ALTER TABLE `attendance_records`
  ADD CONSTRAINT `fk_att_employee` FOREIGN KEY (`employee_id`) REFERENCES `employees` (`id`) ON DELETE CASCADE;

--
-- Constraints for table `departments`
--
ALTER TABLE `departments`
  ADD CONSTRAINT `fk_departments_manager` FOREIGN KEY (`manager_id`) REFERENCES `employees` (`id`) ON DELETE SET NULL;

--
-- Constraints for table `employees`
--
ALTER TABLE `employees`
  ADD CONSTRAINT `fk_employees_department` FOREIGN KEY (`department_id`) REFERENCES `departments` (`id`) ON DELETE SET NULL,
  ADD CONSTRAINT `fk_employees_position` FOREIGN KEY (`position_id`) REFERENCES `positions` (`id`) ON DELETE SET NULL;

--
-- Constraints for table `employee_department_history`
--
ALTER TABLE `employee_department_history`
  ADD CONSTRAINT `fk_edh_department` FOREIGN KEY (`department_id`) REFERENCES `departments` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `fk_edh_employee` FOREIGN KEY (`employee_id`) REFERENCES `employees` (`id`) ON DELETE CASCADE;

--
-- Constraints for table `employee_trainings`
--
ALTER TABLE `employee_trainings`
  ADD CONSTRAINT `fk_et_employee` FOREIGN KEY (`employee_id`) REFERENCES `employees` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `fk_et_training` FOREIGN KEY (`training_id`) REFERENCES `trainings` (`id`) ON DELETE CASCADE;

--
-- Constraints for table `leave_balances`
--
ALTER TABLE `leave_balances`
  ADD CONSTRAINT `fk_lb_employee` FOREIGN KEY (`employee_id`) REFERENCES `employees` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `fk_lb_leave_type` FOREIGN KEY (`leave_type_id`) REFERENCES `leave_types` (`id`) ON DELETE CASCADE;

--
-- Constraints for table `leave_requests`
--
ALTER TABLE `leave_requests`
  ADD CONSTRAINT `fk_lr_employee` FOREIGN KEY (`employee_id`) REFERENCES `employees` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `fk_lr_leave_type` FOREIGN KEY (`leave_type_id`) REFERENCES `leave_types` (`id`) ON DELETE CASCADE;

--
-- Constraints for table `performance_reviews`
--
ALTER TABLE `performance_reviews`
  ADD CONSTRAINT `fk_pr_employee` FOREIGN KEY (`employee_id`) REFERENCES `employees` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `fk_pr_reviewer` FOREIGN KEY (`reviewer_id`) REFERENCES `employees` (`id`) ON DELETE CASCADE;

--
-- Constraints for table `user_accounts`
--
ALTER TABLE `user_accounts`
  ADD CONSTRAINT `fk_ua_employee` FOREIGN KEY (`employee_id`) REFERENCES `employees` (`id`) ON DELETE CASCADE;
COMMIT;

/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;
