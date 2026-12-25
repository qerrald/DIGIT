-- =============================================================================
-- Sistem DIGIT — TK Telkom Mojokerto (6 Data Store Architecture: D1-D6)
-- Database Export: digit_tk_6ds
-- Compatible with: MySQL 5.7+/8.x & MariaDB 10.2+ (phpMyAdmin / CLI)
-- Generated at: 2026-12-25 23:52:44 WIB
-- =============================================================================

SET SQL_MODE = "NO_AUTO_VALUE_ON_ZERO";
SET time_zone = "+07:00";
SET NAMES utf8mb4;
SET FOREIGN_KEY_CHECKS = 0;

-- --------------------------------------------------------
-- Table structure for table `migrations`
-- --------------------------------------------------------
DROP TABLE IF EXISTS `migrations`;
CREATE TABLE `migrations` (
  `id` int(10) unsigned NOT NULL AUTO_INCREMENT,
  `migration` varchar(255) NOT NULL,
  `batch` int(11) NOT NULL,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB AUTO_INCREMENT=3 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Dumping data for table `migrations`
INSERT INTO `migrations` (`id`, `migration`, `batch`) VALUES (1, '2026_12_01_000001_create_digit_core_tables', 1);
INSERT INTO `migrations` (`id`, `migration`, `batch`) VALUES (2, '2026_12_01_000002_create_digit_academic_tables', 1);

-- --------------------------------------------------------
-- Table structure for table `users`
-- --------------------------------------------------------
DROP TABLE IF EXISTS `users`;
CREATE TABLE `users` (
  `user_id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `role_id` tinyint(3) unsigned NOT NULL,
  `role_name` varchar(50) NOT NULL DEFAULT 'Orang Tua',
  `full_name` varchar(120) NOT NULL,
  `username` varchar(60) NOT NULL,
  `email` varchar(120) NOT NULL,
  `password_hash` varchar(255) NOT NULL,
  `status` enum('pending','active','inactive','rejected') NOT NULL DEFAULT 'pending',
  `must_change_password` tinyint(1) NOT NULL DEFAULT 0,
  `teacher_class` varchar(30) NOT NULL DEFAULT '',
  `nip` varchar(50) DEFAULT NULL,
  `position` varchar(100) DEFAULT NULL,
  `failed_attempts` tinyint(3) unsigned NOT NULL DEFAULT 0,
  `locked_until` timestamp NULL DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`user_id`),
  UNIQUE KEY `users_username_unique` (`username`),
  UNIQUE KEY `users_email_unique` (`email`),
  KEY `users_role_id_status_index` (`role_id`,`status`)
) ENGINE=InnoDB AUTO_INCREMENT=6 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Dumping data for table `users`
INSERT INTO `users` (`user_id`, `role_id`, `role_name`, `full_name`, `username`, `email`, `password_hash`, `status`, `must_change_password`, `teacher_class`, `nip`, `position`, `failed_attempts`, `locked_until`, `created_at`, `updated_at`) VALUES (1, 1, 'Admin', 'Budi Santoso', 'budi.santoso', 'budi.santoso@tk-telkom.local', '$2y$12$YAJGWhlT33hJlhkw45NEf.P8K4oibDlMbSxlQueR2xYU27wsBU4Ru', 'active', 0, '', '198504122010011001', 'Administrator TK', 0, NULL, '2026-12-10 21:13:31', '2026-12-10 21:13:31');
INSERT INTO `users` (`user_id`, `role_id`, `role_name`, `full_name`, `username`, `email`, `password_hash`, `status`, `must_change_password`, `teacher_class`, `nip`, `position`, `failed_attempts`, `locked_until`, `created_at`, `updated_at`) VALUES (2, 2, 'Guru', 'Bu Rina Wulandari', 'rina.wulandari', 'rina.wulandari@tk-telkom.local', '$2y$12$9Hh7XGf2lNKJXwF8i51S8OGPErK4GvKwwx71DKNBcxryuNjf2qa1K', 'active', 0, '', NULL, NULL, 0, NULL, '2026-12-10 21:13:31', '2026-12-10 21:13:31');
INSERT INTO `users` (`user_id`, `role_id`, `role_name`, `full_name`, `username`, `email`, `password_hash`, `status`, `must_change_password`, `teacher_class`, `nip`, `position`, `failed_attempts`, `locked_until`, `created_at`, `updated_at`) VALUES (3, 3, 'Orang Tua', 'Ibu Sari Dewi', 'sari.dewi', 'sari.dewi@tk-telkom.local', '$2y$12$bJmT7iT7JlMlWKv7/lQbZui7iMV5FMpVkZPqolM.JvzNBVi.61JQu', 'active', 0, '', NULL, NULL, 0, NULL, '2026-12-10 21:13:31', '2026-12-10 21:13:31');
INSERT INTO `users` (`user_id`, `role_id`, `role_name`, `full_name`, `username`, `email`, `password_hash`, `status`, `must_change_password`, `teacher_class`, `nip`, `position`, `failed_attempts`, `locked_until`, `created_at`, `updated_at`) VALUES (4, 4, 'Kepala Sekolah', 'Ibu Hj. Maria Kusuma', 'maria.kusuma', 'maria.kusuma@tk-telkom.local', '$2y$12$mo8SMGLd79zmAoc0aVzbn.C9xTHHyBy8V3wa4Dik6f1lHC9DkurLK', 'active', 0, '', NULL, NULL, 0, NULL, '2026-12-10 21:13:31', '2026-12-10 21:13:31');
INSERT INTO `users` (`user_id`, `role_id`, `role_name`, `full_name`, `username`, `email`, `password_hash`, `status`, `must_change_password`, `teacher_class`, `nip`, `position`, `failed_attempts`, `locked_until`, `created_at`, `updated_at`) VALUES (5, 2, 'Guru', 'Pak Dani Setiawan', 'dani.setiawan', 'dani.setiawan@tk-telkom.local', '$2y$12$9hFy8ZQXMvywRq2qolr2TeLC1pDxGR1eFDWn1QOUpB8KZQ7eQUNb2', 'pending', 0, '', NULL, NULL, 0, NULL, '2026-12-10 21:13:31', '2026-12-10 21:13:31');

-- --------------------------------------------------------
-- Table structure for table `students`
-- --------------------------------------------------------
DROP TABLE IF EXISTS `students`;
CREATE TABLE `students` (
  `student_id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `student_number` varchar(30) NOT NULL,
  `full_name` varchar(120) NOT NULL,
  `birth_date` date NOT NULL,
  `gender` enum('male','female') NOT NULL,
  `class_name` varchar(30) NOT NULL,
  `status` enum('active','inactive') NOT NULL DEFAULT 'active',
  `photo_url` varchar(255) NOT NULL DEFAULT '',
  `guardians` json DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`student_id`),
  UNIQUE KEY `students_student_number_unique` (`student_number`),
  KEY `students_class_name_status_index` (`class_name`,`status`)
) ENGINE=InnoDB AUTO_INCREMENT=4 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Dumping data for table `students`
INSERT INTO `students` (`student_id`, `student_number`, `full_name`, `birth_date`, `gender`, `class_name`, `status`, `photo_url`, `guardians`, `created_at`, `updated_at`) VALUES (1, '1001', 'Aisyah Putri', '2020-03-14', 'female', 'TK A', 'active', '', '[{\"user_id\":3,\"relationship\":\"mother\"}]', '2026-12-10 21:13:31', '2026-12-10 21:13:31');
INSERT INTO `students` (`student_id`, `student_number`, `full_name`, `birth_date`, `gender`, `class_name`, `status`, `photo_url`, `guardians`, `created_at`, `updated_at`) VALUES (2, '1002', 'Bima Pratama', '2020-07-02', 'male', 'TK A', 'active', '', '[]', '2026-12-10 21:13:31', '2026-12-10 21:13:31');
INSERT INTO `students` (`student_id`, `student_number`, `full_name`, `birth_date`, `gender`, `class_name`, `status`, `photo_url`, `guardians`, `created_at`, `updated_at`) VALUES (3, '1003', 'Citra Lestari', '2019-11-21', 'female', 'TK B', 'active', '', '[]', '2026-12-10 21:13:31', '2026-12-10 21:13:31');

-- --------------------------------------------------------
-- Table structure for table `development`
-- --------------------------------------------------------
DROP TABLE IF EXISTS `development`;
CREATE TABLE `development` (
  `development_id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `student_id` bigint(20) unsigned NOT NULL,
  `created_by` bigint(20) unsigned NOT NULL,
  `verified_by` bigint(20) unsigned DEFAULT NULL,
  `record_date` date NOT NULL,
  `development_aspect` varchar(40) NOT NULL,
  `assessment` text NOT NULL,
  `verification_status` enum('pending','approved','revision') NOT NULL DEFAULT 'pending',
  `revision_note` text DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`development_id`),
  KEY `development_created_by_foreign` (`created_by`),
  KEY `development_verified_by_foreign` (`verified_by`),
  KEY `development_student_id_verification_status_index` (`student_id`,`verification_status`),
  KEY `development_record_date_index` (`record_date`),
  CONSTRAINT `development_created_by_foreign` FOREIGN KEY (`created_by`) REFERENCES `users` (`user_id`),
  CONSTRAINT `development_student_id_foreign` FOREIGN KEY (`student_id`) REFERENCES `students` (`student_id`),
  CONSTRAINT `development_verified_by_foreign` FOREIGN KEY (`verified_by`) REFERENCES `users` (`user_id`) ON DELETE SET NULL
) ENGINE=InnoDB AUTO_INCREMENT=4 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Dumping data for table `development`
INSERT INTO `development` (`development_id`, `student_id`, `created_by`, `verified_by`, `record_date`, `development_aspect`, `assessment`, `verification_status`, `revision_note`, `created_at`, `updated_at`) VALUES (1, 1, 2, 4, '2026-10-20', 'Bahasa', 'Mulai mengenal huruf vokal dan dapat menyebutkan nama benda di sekitar.', 'approved', '', '2026-12-10 21:13:31', '2026-12-10 21:13:31');
INSERT INTO `development` (`development_id`, `student_id`, `created_by`, `verified_by`, `record_date`, `development_aspect`, `assessment`, `verification_status`, `revision_note`, `created_at`, `updated_at`) VALUES (2, 1, 2, NULL, '2026-10-27', 'Motorik Halus', 'Dapat menggunting mengikuti garis lurus dengan rapi.', 'pending', '', '2026-12-10 21:13:31', '2026-12-10 21:13:31');
INSERT INTO `development` (`development_id`, `student_id`, `created_by`, `verified_by`, `record_date`, `development_aspect`, `assessment`, `verification_status`, `revision_note`, `created_at`, `updated_at`) VALUES (3, 2, 2, 4, '2026-10-22', 'Sosial-Emosional', 'Mau berbagi mainan dengan teman.', 'approved', '', '2026-12-10 21:13:31', '2026-12-10 21:13:31');

-- --------------------------------------------------------
-- Table structure for table `attendance`
-- --------------------------------------------------------
DROP TABLE IF EXISTS `attendance`;
CREATE TABLE `attendance` (
  `attendance_id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `student_id` bigint(20) unsigned NOT NULL,
  `recorded_by` bigint(20) unsigned NOT NULL,
  `attendance_date` date NOT NULL,
  `attendance_status` enum('present','excused','sick','absent') NOT NULL,
  `notes` varchar(255) NOT NULL DEFAULT '',
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`attendance_id`),
  UNIQUE KEY `attendance_student_id_attendance_date_unique` (`student_id`,`attendance_date`),
  KEY `attendance_recorded_by_foreign` (`recorded_by`),
  KEY `attendance_attendance_date_index` (`attendance_date`),
  CONSTRAINT `attendance_recorded_by_foreign` FOREIGN KEY (`recorded_by`) REFERENCES `users` (`user_id`),
  CONSTRAINT `attendance_student_id_foreign` FOREIGN KEY (`student_id`) REFERENCES `students` (`student_id`)
) ENGINE=InnoDB AUTO_INCREMENT=4 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Dumping data for table `attendance`
INSERT INTO `attendance` (`attendance_id`, `student_id`, `recorded_by`, `attendance_date`, `attendance_status`, `notes`, `created_at`, `updated_at`) VALUES (1, 1, 2, '2026-10-26', 'present', '', '2026-12-10 21:13:31', '2026-12-10 21:13:31');
INSERT INTO `attendance` (`attendance_id`, `student_id`, `recorded_by`, `attendance_date`, `attendance_status`, `notes`, `created_at`, `updated_at`) VALUES (2, 1, 2, '2026-10-27', 'sick', 'Demam', '2026-12-10 21:13:31', '2026-12-10 21:13:31');
INSERT INTO `attendance` (`attendance_id`, `student_id`, `recorded_by`, `attendance_date`, `attendance_status`, `notes`, `created_at`, `updated_at`) VALUES (3, 2, 2, '2026-10-26', 'present', '', '2026-12-10 21:13:31', '2026-12-10 21:13:31');

-- --------------------------------------------------------
-- Table structure for table `activity_portfolios`
-- --------------------------------------------------------
DROP TABLE IF EXISTS `activity_portfolios`;
CREATE TABLE `activity_portfolios` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `record_type` enum('activity','portfolio') NOT NULL,
  `activity_id` bigint(20) unsigned DEFAULT NULL,
  `student_id` bigint(20) unsigned DEFAULT NULL,
  `class_name` varchar(30) DEFAULT NULL,
  `created_by` bigint(20) unsigned NOT NULL,
  `verified_by` bigint(20) unsigned DEFAULT NULL,
  `title` varchar(150) NOT NULL,
  `activity_date` date DEFAULT NULL,
  `description` text DEFAULT NULL,
  `file_path` varchar(255) DEFAULT NULL,
  `file_name` varchar(180) DEFAULT NULL,
  `file_type` varchar(60) DEFAULT NULL,
  `file_size` int(10) unsigned DEFAULT NULL,
  `uploaded_at` timestamp NULL DEFAULT NULL,
  `verification_status` enum('pending','approved','revision') DEFAULT NULL,
  `revision_note` text DEFAULT NULL,
  `comments` json DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `activity_portfolios_student_id_foreign` (`student_id`),
  KEY `activity_portfolios_created_by_foreign` (`created_by`),
  KEY `activity_portfolios_verified_by_foreign` (`verified_by`),
  KEY `activity_portfolios_record_type_activity_date_index` (`record_type`,`activity_date`),
  KEY `ap_type_status_uploaded_idx` (`record_type`,`verification_status`,`uploaded_at`),
  KEY `activity_portfolios_record_type_class_name_index` (`record_type`,`class_name`),
  KEY `activity_portfolios_record_type_student_id_index` (`record_type`,`student_id`),
  KEY `activity_portfolios_activity_id_index` (`activity_id`),
  CONSTRAINT `activity_portfolios_activity_id_foreign` FOREIGN KEY (`activity_id`) REFERENCES `activity_portfolios` (`id`),
  CONSTRAINT `activity_portfolios_created_by_foreign` FOREIGN KEY (`created_by`) REFERENCES `users` (`user_id`),
  CONSTRAINT `activity_portfolios_student_id_foreign` FOREIGN KEY (`student_id`) REFERENCES `students` (`student_id`),
  CONSTRAINT `activity_portfolios_verified_by_foreign` FOREIGN KEY (`verified_by`) REFERENCES `users` (`user_id`) ON DELETE SET NULL
) ENGINE=InnoDB AUTO_INCREMENT=3 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Dumping data for table `activity_portfolios`
INSERT INTO `activity_portfolios` (`id`, `record_type`, `activity_id`, `student_id`, `class_name`, `created_by`, `verified_by`, `title`, `activity_date`, `description`, `file_path`, `file_name`, `file_type`, `file_size`, `uploaded_at`, `verification_status`, `revision_note`, `comments`, `created_at`, `updated_at`) VALUES (1, 'activity', NULL, NULL, 'TK A', 2, NULL, 'Mewarnai bersama', '2026-10-21', 'Kegiatan mewarnai gambar hewan untuk melatih motorik halus.', NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, '2026-12-10 21:13:31', '2026-12-10 21:13:31');
INSERT INTO `activity_portfolios` (`id`, `record_type`, `activity_id`, `student_id`, `class_name`, `created_by`, `verified_by`, `title`, `activity_date`, `description`, `file_path`, `file_name`, `file_type`, `file_size`, `uploaded_at`, `verification_status`, `revision_note`, `comments`, `created_at`, `updated_at`) VALUES (2, 'activity', NULL, NULL, 'TK A', 2, NULL, 'Hari Kartini', '2026-10-28', 'Peringatan Hari Kartini dengan pakaian adat.', NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, '2026-12-10 21:13:31', '2026-12-10 21:13:31');

-- --------------------------------------------------------
-- Table structure for table `student_reports`
-- --------------------------------------------------------
DROP TABLE IF EXISTS `student_reports`;
CREATE TABLE `student_reports` (
  `report_id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `student_id` bigint(20) unsigned NOT NULL,
  `teacher_id` bigint(20) unsigned NOT NULL,
  `verified_by` bigint(20) unsigned DEFAULT NULL,
  `class_name` varchar(30) NOT NULL,
  `semester` varchar(40) NOT NULL,
  `status` enum('draft','pending','approved','revision') NOT NULL DEFAULT 'draft',
  `scores` json NOT NULL,
  `snapshot` json NOT NULL,
  `revision_note` text DEFAULT NULL,
  `submitted_at` timestamp NULL DEFAULT NULL,
  `verified_at` timestamp NULL DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`report_id`),
  UNIQUE KEY `student_reports_student_id_semester_unique` (`student_id`,`semester`),
  KEY `student_reports_teacher_id_foreign` (`teacher_id`),
  KEY `student_reports_verified_by_foreign` (`verified_by`),
  KEY `student_reports_status_class_name_index` (`status`,`class_name`),
  CONSTRAINT `student_reports_student_id_foreign` FOREIGN KEY (`student_id`) REFERENCES `students` (`student_id`),
  CONSTRAINT `student_reports_teacher_id_foreign` FOREIGN KEY (`teacher_id`) REFERENCES `users` (`user_id`),
  CONSTRAINT `student_reports_verified_by_foreign` FOREIGN KEY (`verified_by`) REFERENCES `users` (`user_id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

SET FOREIGN_KEY_CHECKS = 1;
