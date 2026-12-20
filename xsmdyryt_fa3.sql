-- phpMyAdmin SQL Dump
-- version 5.2.3
-- https://www.phpmyadmin.net/
--
-- Host: localhost:3306
-- Generation Time: Dec 20, 2026 at 07:33 PM
-- Server version: 8.0.46-cll-lve
-- PHP Version: 8.4.29

SET SQL_MODE = "NO_AUTO_VALUE_ON_ZERO";
START TRANSACTION;
SET time_zone = "+00:00";


/*!40101 SET @OLD_CHARACTER_SET_CLIENT=@@CHARACTER_SET_CLIENT */;
/*!40101 SET @OLD_CHARACTER_SET_RESULTS=@@CHARACTER_SET_RESULTS */;
/*!40101 SET @OLD_COLLATION_CONNECTION=@@COLLATION_CONNECTION */;
/*!40101 SET NAMES utf8mb4 */;

--
-- Database: `xsmdyryt_fa3`
--

-- --------------------------------------------------------

--
-- Table structure for table `access_controls`
--

CREATE TABLE `access_controls` (
  `id` int NOT NULL,
  `user_id` int NOT NULL,
  `page` varchar(255) COLLATE utf8mb4_persian_ci NOT NULL,
  `allowed` tinyint(1) DEFAULT '1'
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_persian_ci;

-- --------------------------------------------------------

--
-- Table structure for table `admins`
--

CREATE TABLE `admins` (
  `id` int NOT NULL,
  `user_id` int NOT NULL,
  `full_name` varchar(255) COLLATE utf8mb4_persian_ci NOT NULL,
  `permissions` text COLLATE utf8mb4_persian_ci,
  `created_at` datetime DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_persian_ci;

-- --------------------------------------------------------

--
-- Table structure for table `assignments`
--

CREATE TABLE `assignments` (
  `id` int NOT NULL,
  `title` varchar(255) COLLATE utf8mb4_persian_ci NOT NULL,
  `description` text COLLATE utf8mb4_persian_ci,
  `teacher_id` int DEFAULT NULL,
  `subject_id` int DEFAULT NULL,
  `deadline` datetime DEFAULT NULL,
  `total_marks` decimal(5,2) DEFAULT NULL,
  `status` enum('active','inactive') COLLATE utf8mb4_persian_ci DEFAULT 'active',
  `created_at` datetime DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_persian_ci;

-- --------------------------------------------------------

--
-- Table structure for table `assignment_progress`
--

CREATE TABLE `assignment_progress` (
  `id` int NOT NULL,
  `assignment_id` int DEFAULT NULL,
  `student_id` int DEFAULT NULL,
  `progress_percentage` decimal(5,2) DEFAULT '0.00',
  `progress_notes` text COLLATE utf8mb4_persian_ci,
  `submitted_at` datetime DEFAULT NULL,
  `status` enum('not_started','in_progress','completed','submitted') COLLATE utf8mb4_persian_ci DEFAULT 'not_started',
  `created_at` datetime DEFAULT CURRENT_TIMESTAMP,
  `updated_at` datetime DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_persian_ci;

-- --------------------------------------------------------

--
-- Table structure for table `assignment_progress_history`
--

CREATE TABLE `assignment_progress_history` (
  `id` int NOT NULL,
  `progress_id` int DEFAULT NULL,
  `progress_percentage` decimal(5,2) DEFAULT NULL,
  `progress_notes` text COLLATE utf8mb4_persian_ci,
  `submitted_at` datetime DEFAULT NULL,
  `created_at` datetime DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_persian_ci;

-- --------------------------------------------------------

--
-- Table structure for table `backup_logs`
--

CREATE TABLE `backup_logs` (
  `id` int NOT NULL,
  `file_name` varchar(500) COLLATE utf8mb4_persian_ci NOT NULL,
  `size_mb` decimal(10,2) DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT CURRENT_TIMESTAMP,
  `status` enum('success','failed') COLLATE utf8mb4_persian_ci DEFAULT 'success'
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_persian_ci;

-- --------------------------------------------------------

--
-- Table structure for table `captcha_log`
--

CREATE TABLE `captcha_log` (
  `id` int NOT NULL,
  `captcha_code` varchar(10) COLLATE utf8mb4_persian_ci NOT NULL,
  `ip_address` varchar(45) COLLATE utf8mb4_persian_ci DEFAULT NULL,
  `used_at` timestamp NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_persian_ci;

-- --------------------------------------------------------

--
-- Table structure for table `coefficients`
--

CREATE TABLE `coefficients` (
  `id` int NOT NULL,
  `exam_id` int NOT NULL,
  `lesson_id` int NOT NULL,
  `coefficient` decimal(3,2) DEFAULT '1.00',
  `created_at` datetime DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_persian_ci;

-- --------------------------------------------------------

--
-- Table structure for table `edit_requests`
--

CREATE TABLE `edit_requests` (
  `id` int NOT NULL,
  `student_id` int NOT NULL,
  `exam_id` int NOT NULL,
  `reason` text COLLATE utf8mb4_persian_ci NOT NULL,
  `requested_changes` json DEFAULT NULL,
  `status` enum('pending','approved','rejected') COLLATE utf8mb4_persian_ci DEFAULT 'pending',
  `admin_notes` text COLLATE utf8mb4_persian_ci,
  `resolved_by` int DEFAULT NULL,
  `resolved_at` datetime DEFAULT NULL,
  `requested_at` datetime DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_persian_ci;

-- --------------------------------------------------------

--
-- Table structure for table `exams`
--

CREATE TABLE `exams` (
  `id` int NOT NULL,
  `name` varchar(100) COLLATE utf8mb4_persian_ci NOT NULL,
  `jalali_date` varchar(10) COLLATE utf8mb4_persian_ci NOT NULL,
  `status` enum('active','inactive','pending') COLLATE utf8mb4_persian_ci DEFAULT 'pending',
  `show_rank` tinyint(1) DEFAULT '1',
  `show_traz` tinyint(1) DEFAULT '1',
  `created_at` timestamp NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_persian_ci;

-- --------------------------------------------------------

--
-- Table structure for table `exam_files`
--

CREATE TABLE `exam_files` (
  `id` int NOT NULL,
  `exam_id` int NOT NULL,
  `file_path` varchar(500) COLLATE utf8mb4_persian_ci NOT NULL,
  `original_name` varchar(255) COLLATE utf8mb4_persian_ci NOT NULL,
  `uploaded_at` timestamp NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_persian_ci;

-- --------------------------------------------------------

--
-- Table structure for table `exam_lessons`
--

CREATE TABLE `exam_lessons` (
  `id` int NOT NULL,
  `exam_id` int NOT NULL,
  `lesson_id` int NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_persian_ci;

-- --------------------------------------------------------

--
-- Table structure for table `exam_results_overview`
--

CREATE TABLE `exam_results_overview` (
  `id` int NOT NULL,
  `user_id` int NOT NULL,
  `exam_id` int NOT NULL,
  `overall_percent` decimal(5,2) DEFAULT '0.00',
  `overall_traz` decimal(8,2) DEFAULT '0.00',
  `overall_rank` int DEFAULT '0',
  `overall_z_score` decimal(8,2) DEFAULT '0.00',
  `created_at` timestamp NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_persian_ci;

-- --------------------------------------------------------

--
-- Table structure for table `job_queue`
--

CREATE TABLE `job_queue` (
  `id` int NOT NULL,
  `job_id` varchar(255) COLLATE utf8mb4_persian_ci NOT NULL,
  `data` json DEFAULT NULL,
  `status` enum('pending','processing','completed','failed') COLLATE utf8mb4_persian_ci DEFAULT 'pending',
  `created_at` timestamp NULL DEFAULT CURRENT_TIMESTAMP,
  `started_at` timestamp NULL DEFAULT NULL,
  `completed_at` timestamp NULL DEFAULT NULL,
  `error` text COLLATE utf8mb4_persian_ci
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_persian_ci;

-- --------------------------------------------------------

--
-- Table structure for table `lessons`
--

CREATE TABLE `lessons` (
  `id` int NOT NULL,
  `name` varchar(100) COLLATE utf8mb4_persian_ci NOT NULL,
  `coefficient` decimal(3,2) DEFAULT '1.00',
  `total_questions` int DEFAULT '50',
  `created_at` timestamp NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_persian_ci;

--
-- Dumping data for table `lessons`
--

INSERT INTO `lessons` (`id`, `name`, `coefficient`, `total_questions`, `created_at`) VALUES
(1, 'ریاضی', 1.00, 50, '2025-11-21 18:13:19'),
(2, 'علوم', 1.00, 50, '2025-11-21 18:13:19'),
(3, 'ادبیات', 1.00, 50, '2025-11-21 18:13:19'),
(4, 'مطالعات اجتماعی', 1.00, 50, '2025-11-21 18:13:19'),
(5, 'عربی', 1.00, 50, '2025-11-21 18:13:19'),
(6, 'دینی', 1.00, 50, '2025-11-21 18:13:20'),
(7, 'زبان انگلیسی', 1.00, 50, '2025-11-21 18:13:20'),
(8, 'هوش و استعداد', 1.00, 50, '2025-11-21 18:13:20'),
(9, 'ریاضی', 1.00, 50, '2025-11-21 18:33:40'),
(10, 'علوم', 1.00, 50, '2025-11-21 18:33:40'),
(11, 'ادبیات', 1.00, 50, '2025-11-21 18:33:40'),
(12, 'مطالعات اجتماعی', 1.00, 50, '2025-11-21 18:33:40'),
(13, 'عربی', 1.00, 50, '2025-11-21 18:33:40'),
(14, 'دینی', 1.00, 50, '2025-11-21 18:33:40'),
(15, 'زبان انگلیسی', 1.00, 50, '2025-11-21 18:33:40'),
(16, 'هوش و استعداد', 1.00, 50, '2025-11-21 18:33:40'),
(17, 'ریاضی', 1.00, 50, '2025-11-21 18:33:54'),
(18, 'علوم', 1.00, 50, '2025-11-21 18:33:54'),
(19, 'ادبیات', 1.00, 50, '2025-11-21 18:33:54'),
(20, 'مطالعات اجتماعی', 1.00, 50, '2025-11-21 18:33:54'),
(21, 'عربی', 1.00, 50, '2025-11-21 18:33:54'),
(22, 'دینی', 1.00, 50, '2025-11-21 18:33:54'),
(23, 'زبان انگلیسی', 1.00, 50, '2025-11-21 18:33:54'),
(24, 'هوش و استعداد', 1.00, 50, '2025-11-21 18:33:54'),
(25, 'ریاضی', 1.00, 50, '2025-11-21 18:36:44'),
(26, 'علوم', 1.00, 50, '2025-11-21 18:36:44'),
(27, 'ادبیات', 1.00, 50, '2025-11-21 18:36:44'),
(28, 'مطالعات اجتماعی', 1.00, 50, '2025-11-21 18:36:44'),
(29, 'عربی', 1.00, 50, '2025-11-21 18:36:44'),
(30, 'دینی', 1.00, 50, '2025-11-21 18:36:44'),
(31, 'زبان انگلیسی', 1.00, 50, '2025-11-21 18:36:44'),
(32, 'هوش و استعداد', 1.00, 50, '2025-11-21 18:36:44');

-- --------------------------------------------------------

--
-- Table structure for table `login_attempts`
--

CREATE TABLE `login_attempts` (
  `id` int NOT NULL,
  `identifier` varchar(255) COLLATE utf8mb4_persian_ci NOT NULL,
  `ip_address` varchar(45) COLLATE utf8mb4_persian_ci DEFAULT NULL,
  `attempt_time` timestamp NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_persian_ci;

-- --------------------------------------------------------

--
-- Table structure for table `logs`
--

CREATE TABLE `logs` (
  `id` int NOT NULL,
  `user_id` int DEFAULT NULL,
  `operation` varchar(255) COLLATE utf8mb4_persian_ci NOT NULL,
  `details` text COLLATE utf8mb4_persian_ci,
  `ip_address` varchar(45) COLLATE utf8mb4_persian_ci DEFAULT NULL,
  `logged_at` timestamp NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_persian_ci;

--
-- Dumping data for table `logs`
--

INSERT INTO `logs` (`id`, `user_id`, `operation`, `details`, `ip_address`, `logged_at`) VALUES
(1, 2, 'Admin Login', 'Successful login from 5.123.3.239', '5.123.3.239', '2025-11-18 21:53:34'),
(2, 2, 'Admin Logout', 'Logged out from 5.123.3.239', '5.123.3.239', '2025-11-18 21:57:09'),
(3, 2, 'Admin Login', 'Successful login from 5.123.3.239', '5.123.3.239', '2025-11-18 21:58:31'),
(4, 2, 'Added Exam', 'Name: ازمون خیلی سبز 25 مهر 1404, Date: 1404/08/20', '5.123.3.239', '2025-11-18 22:11:53'),
(5, 2, 'Added Exam', 'Name: ازمون خیلی سبز 25 مهر 1404, Date: 1404/08/20', '5.123.3.239', '2025-11-18 22:14:13'),
(6, 2, 'Deleted Exam', 'ID: 1', '5.123.3.239', '2025-11-18 22:14:17'),
(7, 2, 'Deleted Exam', 'ID: 2', '5.123.3.239', '2025-11-18 22:14:19'),
(8, 2, 'Admin Login', 'Successful login from 5.123.3.239', '5.123.3.239', '2025-11-18 23:08:43');

-- --------------------------------------------------------

--
-- Table structure for table `messages`
--

CREATE TABLE `messages` (
  `id` int NOT NULL,
  `sender_id` int NOT NULL,
  `receiver_id` int NOT NULL,
  `subject` varchar(255) COLLATE utf8mb4_persian_ci NOT NULL,
  `message` text COLLATE utf8mb4_persian_ci NOT NULL,
  `is_read` tinyint(1) DEFAULT '0',
  `sent_at` timestamp NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_persian_ci;

-- --------------------------------------------------------

--
-- Table structure for table `restore_logs`
--

CREATE TABLE `restore_logs` (
  `id` int NOT NULL,
  `source_file` varchar(500) COLLATE utf8mb4_persian_ci NOT NULL,
  `status` enum('success','failed','partial') COLLATE utf8mb4_persian_ci DEFAULT 'success',
  `details` text COLLATE utf8mb4_persian_ci,
  `restored_at` timestamp NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_persian_ci;

-- --------------------------------------------------------

--
-- Table structure for table `scores`
--

CREATE TABLE `scores` (
  `id` int NOT NULL,
  `user_id` int NOT NULL,
  `exam_id` int NOT NULL,
  `lesson_id` int NOT NULL,
  `correct` int DEFAULT '0',
  `wrong` int DEFAULT '0',
  `unanswered` int DEFAULT '0',
  `percent` decimal(5,2) DEFAULT '0.00',
  `z_score` decimal(8,2) DEFAULT '0.00',
  `traz` decimal(8,2) DEFAULT '0.00',
  `approved` tinyint(1) DEFAULT '0',
  `entered_at` timestamp NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_persian_ci;

-- --------------------------------------------------------

--
-- Table structure for table `students`
--

CREATE TABLE `students` (
  `id` int NOT NULL,
  `user_id` int NOT NULL,
  `full_name` varchar(255) COLLATE utf8mb4_persian_ci NOT NULL,
  `national_code` varchar(10) COLLATE utf8mb4_persian_ci DEFAULT NULL,
  `grade` varchar(20) COLLATE utf8mb4_persian_ci DEFAULT NULL,
  `phone` varchar(15) COLLATE utf8mb4_persian_ci DEFAULT NULL,
  `address` text COLLATE utf8mb4_persian_ci,
  `parent_phone` varchar(15) COLLATE utf8mb4_persian_ci DEFAULT NULL,
  `created_at` datetime DEFAULT CURRENT_TIMESTAMP,
  `updated_at` datetime DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_persian_ci;

-- --------------------------------------------------------

--
-- Table structure for table `student_answers`
--

CREATE TABLE `student_answers` (
  `id` int NOT NULL,
  `student_id` int NOT NULL,
  `exam_id` int NOT NULL,
  `lesson_id` int NOT NULL,
  `correct_answers` int DEFAULT '0',
  `wrong_answers` int DEFAULT '0',
  `blank_answers` int DEFAULT '0',
  `entry_status` enum('pending','approved','rejected','edit_requested') COLLATE utf8mb4_persian_ci DEFAULT 'pending',
  `entered_at` datetime DEFAULT CURRENT_TIMESTAMP,
  `updated_at` datetime DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_persian_ci;

-- --------------------------------------------------------

--
-- Table structure for table `student_permissions`
--

CREATE TABLE `student_permissions` (
  `id` int NOT NULL,
  `student_id` int NOT NULL,
  `page_name` varchar(100) COLLATE utf8mb4_persian_ci NOT NULL,
  `can_access` tinyint(1) DEFAULT '1',
  `created_at` datetime DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_persian_ci;

-- --------------------------------------------------------

--
-- Table structure for table `system_cache`
--

CREATE TABLE `system_cache` (
  `id` int NOT NULL,
  `cache_key` varchar(255) COLLATE utf8mb4_persian_ci NOT NULL,
  `cache_value` longtext COLLATE utf8mb4_persian_ci,
  `expires_at` datetime DEFAULT NULL,
  `created_at` datetime DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_persian_ci;

-- --------------------------------------------------------

--
-- Table structure for table `system_settings`
--

CREATE TABLE `system_settings` (
  `id` int NOT NULL,
  `setting_key` varchar(100) COLLATE utf8mb4_persian_ci NOT NULL,
  `setting_value` text COLLATE utf8mb4_persian_ci,
  `description` text COLLATE utf8mb4_persian_ci,
  `created_at` datetime DEFAULT CURRENT_TIMESTAMP,
  `updated_at` datetime DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_persian_ci;

--
-- Dumping data for table `system_settings`
--

INSERT INTO `system_settings` (`id`, `setting_key`, `setting_value`, `description`, `created_at`, `updated_at`) VALUES
(1, 'site_name', 'دبیرستان فرهنگ جیرفت', 'نام سایت', '2025-11-21 21:43:20', '2025-11-21 21:43:20'),
(2, 'site_description', 'سیستم تصحیح آزمون آنلاین', 'توضیحات سایت', '2025-11-21 21:43:20', '2025-11-21 21:43:20'),
(3, 'admin_email', 'admin@farhang.jiroft.edu.ir', 'ایمیل مدیریت', '2025-11-21 21:43:20', '2025-11-21 21:43:20'),
(4, 'timezone', 'Asia/Tehran', 'منطقه زمانی', '2025-11-21 21:43:20', '2025-11-21 21:43:20'),
(5, 'date_format', 'persian', 'فرمت تاریخ', '2025-11-21 21:43:20', '2025-11-21 21:43:20'),
(6, 'default_exam_type', 'practice', 'نوع آزمون پیش‌فرض', '2025-11-21 21:43:20', '2025-11-21 21:43:20'),
(7, 'auto_approve_answers', '0', 'تایید خودکار پاسخ‌ها', '2025-11-21 21:43:20', '2025-11-21 21:43:20'),
(8, 'allow_answer_edit', '1', 'اجازه ویرایش پاسخ', '2025-11-21 21:43:20', '2025-11-21 21:43:20'),
(9, 'max_blank_percentage', '30', 'حداکثر درصد نزده مجاز', '2025-11-21 21:43:20', '2025-11-21 21:43:20'),
(10, 'penalty_per_wrong', '0.25', 'جریمه هر پاسخ غلط', '2025-11-21 21:43:20', '2025-11-21 21:43:20'),
(11, 'session_timeout', '120', 'مدت زمان سشن (دقیقه)', '2025-11-21 21:43:20', '2025-11-21 21:43:20'),
(12, 'max_login_attempts', '5', 'حداکثر تلاش ورود', '2025-11-21 21:43:20', '2025-11-21 21:43:20'),
(13, 'password_min_length', '8', 'حداقل طول رمز عبور', '2025-11-21 21:43:20', '2025-11-21 21:43:20'),
(14, 'enable_captcha', '1', 'فعال‌سازی کپچا', '2025-11-21 21:43:20', '2025-11-21 21:43:20'),
(15, 'log_retention_days', '90', 'مدت نگهداری لاگ (روز)', '2025-11-21 21:43:20', '2025-11-21 21:43:20'),
(16, 'auto_backup', '1', 'پشتیبان‌گیری خودکار', '2025-11-21 21:43:20', '2025-11-21 21:43:20'),
(17, 'backup_frequency', 'weekly', 'دفعات پشتیبان‌گیری', '2025-11-21 21:43:20', '2025-11-21 21:43:20'),
(18, 'max_backup_files', '30', 'حداکثر تعداد پشتیبان‌ها', '2025-11-21 21:43:20', '2025-11-21 21:43:20'),
(19, 'backup_retention_days', '365', 'مدت نگهداری پشتیبان (روز)', '2025-11-21 21:43:20', '2025-11-21 21:43:20'),
(20, 'enable_caching', '1', 'فعال‌سازی کش', '2025-11-21 21:43:20', '2025-11-21 21:43:20'),
(21, 'cache_ttl', '3600', 'مدت اعتبار کش (ثانیه)', '2025-11-21 21:43:20', '2025-11-21 21:43:20'),
(22, 'max_upload_size', '10', 'حداکثر حجم آپلود (MB)', '2025-11-21 21:43:20', '2025-11-21 21:43:20'),
(23, 'allowed_file_types', 'pdf,doc,docx,jpg,png', 'انواع فایل مجاز', '2025-11-21 21:43:20', '2025-11-21 21:43:20'),
(24, 'maintenance_mode', '0', 'حالت تعمیرات', '2025-11-21 21:43:20', '2025-11-21 21:43:20'),
(49, 'pdf_export_enabled', '1', 'فعال بودن خروجی PDF', '2025-11-21 22:03:40', '2025-11-21 22:03:40'),
(50, 'excel_export_enabled', '1', 'فعال بودن خروجی Excel', '2025-11-21 22:03:40', '2025-11-21 22:03:40'),
(51, 'default_pdf_font', 'B Nazanin', 'فونت پیش‌فرض PDF', '2025-11-21 22:03:40', '2025-11-21 22:03:40'),
(52, 'pdf_quality', 'high', 'کیفیت خروجی PDF', '2025-11-21 22:03:40', '2025-11-21 22:03:40');

-- --------------------------------------------------------

--
-- Table structure for table `users`
--

CREATE TABLE `users` (
  `id` int NOT NULL,
  `username` varchar(100) COLLATE utf8mb4_persian_ci NOT NULL,
  `password` varchar(255) COLLATE utf8mb4_persian_ci NOT NULL,
  `email` varchar(255) COLLATE utf8mb4_persian_ci DEFAULT NULL,
  `role` enum('admin','student') COLLATE utf8mb4_persian_ci NOT NULL,
  `status` enum('active','inactive') COLLATE utf8mb4_persian_ci DEFAULT 'active',
  `created_at` datetime DEFAULT CURRENT_TIMESTAMP,
  `last_login` datetime DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_persian_ci;

--
-- Dumping data for table `users`
--

INSERT INTO `users` (`id`, `username`, `password`, `email`, `role`, `status`, `created_at`, `last_login`) VALUES
(4, 'admin', '$2y$10$nEYDHmSeo207OfrkwGP6C.xBzKeWTUw.AS6v5QcZl17vwyLbNOCdO', 'admin@farhang.ir', 'admin', 'active', '2025-11-21 23:03:36', '2025-11-21 23:03:56'),
(5, 'student1', '$2y$10$Vivr4Taz5XKGVzKhM94eBO3KkbLF3S2JDqS7rtiUqfrvFqKwZvf0K', 'student@farhang.ir', 'student', 'active', '2025-11-21 23:03:36', NULL);

--
-- Indexes for dumped tables
--

--
-- Indexes for table `access_controls`
--
ALTER TABLE `access_controls`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `unique_user_page` (`user_id`,`page`),
  ADD KEY `idx_user_id` (`user_id`);

--
-- Indexes for table `admins`
--
ALTER TABLE `admins`
  ADD PRIMARY KEY (`id`),
  ADD KEY `user_id` (`user_id`);

--
-- Indexes for table `assignments`
--
ALTER TABLE `assignments`
  ADD PRIMARY KEY (`id`),
  ADD KEY `teacher_id` (`teacher_id`),
  ADD KEY `subject_id` (`subject_id`);

--
-- Indexes for table `assignment_progress`
--
ALTER TABLE `assignment_progress`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `unique_assignment_student` (`assignment_id`,`student_id`),
  ADD KEY `student_id` (`student_id`);

--
-- Indexes for table `assignment_progress_history`
--
ALTER TABLE `assignment_progress_history`
  ADD PRIMARY KEY (`id`),
  ADD KEY `progress_id` (`progress_id`);

--
-- Indexes for table `backup_logs`
--
ALTER TABLE `backup_logs`
  ADD PRIMARY KEY (`id`);

--
-- Indexes for table `captcha_log`
--
ALTER TABLE `captcha_log`
  ADD PRIMARY KEY (`id`),
  ADD KEY `idx_captcha_code` (`captcha_code`),
  ADD KEY `idx_ip_address` (`ip_address`);

--
-- Indexes for table `coefficients`
--
ALTER TABLE `coefficients`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `unique_exam_lesson` (`exam_id`,`lesson_id`),
  ADD KEY `lesson_id` (`lesson_id`);

--
-- Indexes for table `edit_requests`
--
ALTER TABLE `edit_requests`
  ADD PRIMARY KEY (`id`),
  ADD KEY `student_id` (`student_id`),
  ADD KEY `exam_id` (`exam_id`),
  ADD KEY `resolved_by` (`resolved_by`),
  ADD KEY `idx_status` (`status`);

--
-- Indexes for table `exams`
--
ALTER TABLE `exams`
  ADD PRIMARY KEY (`id`),
  ADD KEY `idx_status` (`status`),
  ADD KEY `idx_date` (`jalali_date`);

--
-- Indexes for table `exam_files`
--
ALTER TABLE `exam_files`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `unique_exam_file` (`exam_id`),
  ADD KEY `idx_exam_id` (`exam_id`);

--
-- Indexes for table `exam_lessons`
--
ALTER TABLE `exam_lessons`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `unique_exam_lesson` (`exam_id`,`lesson_id`),
  ADD KEY `idx_exam_id` (`exam_id`),
  ADD KEY `idx_lesson_id` (`lesson_id`);

--
-- Indexes for table `exam_results_overview`
--
ALTER TABLE `exam_results_overview`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `unique_user_exam_overview` (`user_id`,`exam_id`),
  ADD KEY `idx_user_id` (`user_id`),
  ADD KEY `idx_exam_id` (`exam_id`);

--
-- Indexes for table `job_queue`
--
ALTER TABLE `job_queue`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `job_id` (`job_id`);

--
-- Indexes for table `lessons`
--
ALTER TABLE `lessons`
  ADD PRIMARY KEY (`id`);

--
-- Indexes for table `login_attempts`
--
ALTER TABLE `login_attempts`
  ADD PRIMARY KEY (`id`),
  ADD KEY `idx_identifier` (`identifier`),
  ADD KEY `idx_ip_address` (`ip_address`),
  ADD KEY `idx_attempt_time` (`attempt_time`);

--
-- Indexes for table `logs`
--
ALTER TABLE `logs`
  ADD PRIMARY KEY (`id`),
  ADD KEY `idx_user_id` (`user_id`),
  ADD KEY `idx_operation` (`operation`),
  ADD KEY `idx_logged_at` (`logged_at`);

--
-- Indexes for table `messages`
--
ALTER TABLE `messages`
  ADD PRIMARY KEY (`id`),
  ADD KEY `sender_id` (`sender_id`),
  ADD KEY `idx_receiver_id` (`receiver_id`),
  ADD KEY `idx_is_read` (`is_read`),
  ADD KEY `idx_sent_at` (`sent_at`);

--
-- Indexes for table `restore_logs`
--
ALTER TABLE `restore_logs`
  ADD PRIMARY KEY (`id`);

--
-- Indexes for table `scores`
--
ALTER TABLE `scores`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `unique_user_exam_lesson` (`user_id`,`exam_id`,`lesson_id`),
  ADD KEY `lesson_id` (`lesson_id`),
  ADD KEY `idx_user_id` (`user_id`),
  ADD KEY `idx_exam_id` (`exam_id`),
  ADD KEY `idx_approved` (`approved`),
  ADD KEY `idx_user_exam` (`user_id`,`exam_id`);

--
-- Indexes for table `students`
--
ALTER TABLE `students`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `national_code` (`national_code`),
  ADD KEY `user_id` (`user_id`),
  ADD KEY `idx_full_name` (`full_name`),
  ADD KEY `idx_grade` (`grade`);

--
-- Indexes for table `student_answers`
--
ALTER TABLE `student_answers`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `unique_student_exam_lesson` (`student_id`,`exam_id`,`lesson_id`),
  ADD KEY `exam_id` (`exam_id`),
  ADD KEY `lesson_id` (`lesson_id`),
  ADD KEY `idx_entry_status` (`entry_status`),
  ADD KEY `idx_entered_at` (`entered_at`);

--
-- Indexes for table `student_permissions`
--
ALTER TABLE `student_permissions`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `unique_student_page` (`student_id`,`page_name`);

--
-- Indexes for table `system_cache`
--
ALTER TABLE `system_cache`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `cache_key` (`cache_key`),
  ADD KEY `idx_cache_key` (`cache_key`),
  ADD KEY `idx_expires_at` (`expires_at`);

--
-- Indexes for table `system_settings`
--
ALTER TABLE `system_settings`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `setting_key` (`setting_key`),
  ADD KEY `idx_setting_key` (`setting_key`);

--
-- Indexes for table `users`
--
ALTER TABLE `users`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `username` (`username`),
  ADD KEY `idx_username` (`username`),
  ADD KEY `idx_role` (`role`);

--
-- AUTO_INCREMENT for dumped tables
--

--
-- AUTO_INCREMENT for table `access_controls`
--
ALTER TABLE `access_controls`
  MODIFY `id` int NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `admins`
--
ALTER TABLE `admins`
  MODIFY `id` int NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=2;

--
-- AUTO_INCREMENT for table `assignments`
--
ALTER TABLE `assignments`
  MODIFY `id` int NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `assignment_progress`
--
ALTER TABLE `assignment_progress`
  MODIFY `id` int NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `assignment_progress_history`
--
ALTER TABLE `assignment_progress_history`
  MODIFY `id` int NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `backup_logs`
--
ALTER TABLE `backup_logs`
  MODIFY `id` int NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `captcha_log`
--
ALTER TABLE `captcha_log`
  MODIFY `id` int NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `coefficients`
--
ALTER TABLE `coefficients`
  MODIFY `id` int NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `edit_requests`
--
ALTER TABLE `edit_requests`
  MODIFY `id` int NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `exams`
--
ALTER TABLE `exams`
  MODIFY `id` int NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=3;

--
-- AUTO_INCREMENT for table `exam_files`
--
ALTER TABLE `exam_files`
  MODIFY `id` int NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `exam_lessons`
--
ALTER TABLE `exam_lessons`
  MODIFY `id` int NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `exam_results_overview`
--
ALTER TABLE `exam_results_overview`
  MODIFY `id` int NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `job_queue`
--
ALTER TABLE `job_queue`
  MODIFY `id` int NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `lessons`
--
ALTER TABLE `lessons`
  MODIFY `id` int NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=33;

--
-- AUTO_INCREMENT for table `login_attempts`
--
ALTER TABLE `login_attempts`
  MODIFY `id` int NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `logs`
--
ALTER TABLE `logs`
  MODIFY `id` int NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=9;

--
-- AUTO_INCREMENT for table `messages`
--
ALTER TABLE `messages`
  MODIFY `id` int NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `restore_logs`
--
ALTER TABLE `restore_logs`
  MODIFY `id` int NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `scores`
--
ALTER TABLE `scores`
  MODIFY `id` int NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `students`
--
ALTER TABLE `students`
  MODIFY `id` int NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `student_answers`
--
ALTER TABLE `student_answers`
  MODIFY `id` int NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `student_permissions`
--
ALTER TABLE `student_permissions`
  MODIFY `id` int NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `system_cache`
--
ALTER TABLE `system_cache`
  MODIFY `id` int NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `system_settings`
--
ALTER TABLE `system_settings`
  MODIFY `id` int NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=109;

--
-- AUTO_INCREMENT for table `users`
--
ALTER TABLE `users`
  MODIFY `id` int NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=6;

--
-- Constraints for dumped tables
--

--
-- Constraints for table `access_controls`
--
ALTER TABLE `access_controls`
  ADD CONSTRAINT `access_controls_ibfk_1` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE;

--
-- Constraints for table `admins`
--
ALTER TABLE `admins`
  ADD CONSTRAINT `admins_ibfk_1` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE;

--
-- Constraints for table `assignments`
--
ALTER TABLE `assignments`
  ADD CONSTRAINT `assignments_ibfk_1` FOREIGN KEY (`teacher_id`) REFERENCES `admins` (`id`),
  ADD CONSTRAINT `assignments_ibfk_2` FOREIGN KEY (`subject_id`) REFERENCES `lessons` (`id`);

--
-- Constraints for table `assignment_progress`
--
ALTER TABLE `assignment_progress`
  ADD CONSTRAINT `assignment_progress_ibfk_1` FOREIGN KEY (`assignment_id`) REFERENCES `assignments` (`id`),
  ADD CONSTRAINT `assignment_progress_ibfk_2` FOREIGN KEY (`student_id`) REFERENCES `students` (`id`);

--
-- Constraints for table `assignment_progress_history`
--
ALTER TABLE `assignment_progress_history`
  ADD CONSTRAINT `assignment_progress_history_ibfk_1` FOREIGN KEY (`progress_id`) REFERENCES `assignment_progress` (`id`);

--
-- Constraints for table `coefficients`
--
ALTER TABLE `coefficients`
  ADD CONSTRAINT `coefficients_ibfk_1` FOREIGN KEY (`exam_id`) REFERENCES `exams` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `coefficients_ibfk_2` FOREIGN KEY (`lesson_id`) REFERENCES `lessons` (`id`) ON DELETE CASCADE;

--
-- Constraints for table `edit_requests`
--
ALTER TABLE `edit_requests`
  ADD CONSTRAINT `edit_requests_ibfk_1` FOREIGN KEY (`student_id`) REFERENCES `students` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `edit_requests_ibfk_2` FOREIGN KEY (`exam_id`) REFERENCES `exams` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `edit_requests_ibfk_3` FOREIGN KEY (`resolved_by`) REFERENCES `admins` (`id`) ON DELETE SET NULL;

--
-- Constraints for table `exam_files`
--
ALTER TABLE `exam_files`
  ADD CONSTRAINT `exam_files_ibfk_1` FOREIGN KEY (`exam_id`) REFERENCES `exams` (`id`) ON DELETE CASCADE;

--
-- Constraints for table `exam_lessons`
--
ALTER TABLE `exam_lessons`
  ADD CONSTRAINT `exam_lessons_ibfk_1` FOREIGN KEY (`exam_id`) REFERENCES `exams` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `exam_lessons_ibfk_2` FOREIGN KEY (`lesson_id`) REFERENCES `lessons` (`id`) ON DELETE CASCADE;

--
-- Constraints for table `exam_results_overview`
--
ALTER TABLE `exam_results_overview`
  ADD CONSTRAINT `exam_results_overview_ibfk_1` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `exam_results_overview_ibfk_2` FOREIGN KEY (`exam_id`) REFERENCES `exams` (`id`) ON DELETE CASCADE;

--
-- Constraints for table `messages`
--
ALTER TABLE `messages`
  ADD CONSTRAINT `messages_ibfk_1` FOREIGN KEY (`sender_id`) REFERENCES `users` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `messages_ibfk_2` FOREIGN KEY (`receiver_id`) REFERENCES `users` (`id`) ON DELETE CASCADE;

--
-- Constraints for table `scores`
--
ALTER TABLE `scores`
  ADD CONSTRAINT `scores_ibfk_1` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `scores_ibfk_2` FOREIGN KEY (`exam_id`) REFERENCES `exams` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `scores_ibfk_3` FOREIGN KEY (`lesson_id`) REFERENCES `lessons` (`id`) ON DELETE CASCADE;

--
-- Constraints for table `students`
--
ALTER TABLE `students`
  ADD CONSTRAINT `students_ibfk_1` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE;

--
-- Constraints for table `student_answers`
--
ALTER TABLE `student_answers`
  ADD CONSTRAINT `student_answers_ibfk_1` FOREIGN KEY (`student_id`) REFERENCES `students` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `student_answers_ibfk_2` FOREIGN KEY (`exam_id`) REFERENCES `exams` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `student_answers_ibfk_3` FOREIGN KEY (`lesson_id`) REFERENCES `lessons` (`id`) ON DELETE CASCADE;

--
-- Constraints for table `student_permissions`
--
ALTER TABLE `student_permissions`
  ADD CONSTRAINT `student_permissions_ibfk_1` FOREIGN KEY (`student_id`) REFERENCES `students` (`id`) ON DELETE CASCADE;
COMMIT;

/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;
