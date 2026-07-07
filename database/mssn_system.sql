CREATE DATABASE IF NOT EXISTS `mssn_web` CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE `mssn_web`;

CREATE TABLE `users` (
    `id` INT AUTO_INCREMENT PRIMARY KEY,
    `name` VARCHAR(100) NOT NULL,
    `reg_no` VARCHAR(30) NOT NULL UNIQUE,
    `email` VARCHAR(100) NOT NULL UNIQUE,
    `department` VARCHAR(120) NULL,
    `level` VARCHAR(30) NULL,
    `bio` TEXT NULL,
    `skills` TEXT NULL,
    `social_links` TEXT NULL,
    `profile_image` VARCHAR(255) NULL,
    `last_login_at` DATETIME NULL,
    `password` VARCHAR(255) NOT NULL,
    `role` ENUM('admin', 'user') NOT NULL DEFAULT 'user',
    `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    INDEX `idx_users_role` (`role`),
    INDEX `idx_users_department` (`department`),
    INDEX `idx_users_level` (`level`),
    INDEX `idx_users_created_at` (`created_at`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `prayer` (
    `id` INT AUTO_INCREMENT PRIMARY KEY,
    `fajr` VARCHAR(20),
    `dhuhr` VARCHAR(20),
    `asr` VARCHAR(20),
    `maghrib` VARCHAR(20),
    `isha` VARCHAR(20)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `lectures` (
    `id` INT AUTO_INCREMENT PRIMARY KEY,
    `title` VARCHAR(255) NOT NULL,
    `content` TEXT NOT NULL,
    `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `activities` (
    `id` INT AUTO_INCREMENT PRIMARY KEY,
    `title` VARCHAR(255) NOT NULL,
    `category` VARCHAR(120) NULL,
    `department` VARCHAR(120) NULL,
    `description` TEXT NOT NULL,
    `status` ENUM('upcoming','ongoing','completed') NOT NULL DEFAULT 'upcoming',
    `event_date` DATE NULL,
    `event_time` TIME NULL,
    `location` VARCHAR(255) NULL,
    `capacity` INT NULL,
    `allow_registration` TINYINT(1) NOT NULL DEFAULT 1,
    `qr_token` VARCHAR(64) NULL UNIQUE,
    `image` VARCHAR(255) NULL,
    `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    INDEX `idx_activities_status` (`status`),
    INDEX `idx_activities_event_date` (`event_date`),
    INDEX `idx_activities_category` (`category`),
    INDEX `idx_activities_department` (`department`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `announcements` (
    `id` INT AUTO_INCREMENT PRIMARY KEY,
    `title` VARCHAR(255) NOT NULL,
    `category` VARCHAR(120) NULL,
    `content` TEXT NOT NULL,
    `image` VARCHAR(255) NULL,
    `media_file` VARCHAR(255) NULL,
    `media_type` ENUM('image','video') NULL,
    `posted_by` INT NULL,
    `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    INDEX `idx_announcements_category` (`category`),
    INDEX `idx_announcements_created_at` (`created_at`),
    CONSTRAINT `fk_announcements_posted_by` FOREIGN KEY (`posted_by`) REFERENCES `users` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `resources` (
    `id` INT AUTO_INCREMENT PRIMARY KEY,
    `title` VARCHAR(255) NOT NULL,
    `category` VARCHAR(120) NULL,
    `description` TEXT NULL,
    `department` VARCHAR(120) NULL,
    `file` VARCHAR(255) NOT NULL,
    `file_size` BIGINT NULL,
    `mime_type` VARCHAR(150) NULL,
    `download_count` INT NOT NULL DEFAULT 0,
    `uploaded_by` INT NULL,
    `uploaded_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    INDEX `idx_resources_category` (`category`),
    INDEX `idx_resources_department` (`department`),
    INDEX `idx_resources_uploaded_at` (`uploaded_at`),
    INDEX `idx_resources_download_count` (`download_count`),
    CONSTRAINT `fk_resources_uploaded_by` FOREIGN KEY (`uploaded_by`) REFERENCES `users` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `notifications` (
    `id` INT AUTO_INCREMENT PRIMARY KEY,
    `title` VARCHAR(255) NULL,
    `message` TEXT NOT NULL,
    `type` VARCHAR(50) NOT NULL DEFAULT 'general',
    `link` VARCHAR(255) NULL,
    `created_by` INT NULL,
    `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    CONSTRAINT `fk_notifications_created_by` FOREIGN KEY (`created_by`) REFERENCES `users` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `user_notifications` (
    `id` INT AUTO_INCREMENT PRIMARY KEY,
    `user_id` INT NOT NULL,
    `notification_id` INT NOT NULL,
    `is_read` TINYINT(1) NOT NULL DEFAULT 0,
    `read_at` DATETIME NULL,
    `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    UNIQUE KEY `uniq_user_notification` (`user_id`, `notification_id`),
    KEY `idx_user_notifications_user_read` (`user_id`, `is_read`),
    KEY `idx_user_notifications_notification` (`notification_id`),
    CONSTRAINT `fk_user_notifications_user` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE,
    CONSTRAINT `fk_user_notifications_notification` FOREIGN KEY (`notification_id`) REFERENCES `notifications` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `activity_registrations` (
    `id` INT AUTO_INCREMENT PRIMARY KEY,
    `activity_id` INT NOT NULL,
    `user_id` INT NOT NULL,
    `status` ENUM('pending','approved','cancelled') NOT NULL DEFAULT 'pending',
    `registered_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    `approved_at` DATETIME NULL,
    `approved_by` INT NULL,
    `cancelled_at` DATETIME NULL,
    `notes` TEXT NULL,
    UNIQUE KEY `uniq_activity_user_registration` (`activity_id`, `user_id`),
    KEY `idx_registrations_activity_status` (`activity_id`, `status`),
    KEY `idx_registrations_user_status` (`user_id`, `status`),
    CONSTRAINT `fk_registrations_activity` FOREIGN KEY (`activity_id`) REFERENCES `activities` (`id`) ON DELETE CASCADE,
    CONSTRAINT `fk_registrations_user` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE,
    CONSTRAINT `fk_registrations_approved_by` FOREIGN KEY (`approved_by`) REFERENCES `users` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `activity_attendance` (
    `id` INT AUTO_INCREMENT PRIMARY KEY,
    `activity_id` INT NOT NULL,
    `user_id` INT NOT NULL,
    `registration_id` INT NULL,
    `source` VARCHAR(50) NOT NULL DEFAULT 'qr',
    `marked_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    `marked_by` INT NULL,
    UNIQUE KEY `uniq_attendance_activity_user` (`activity_id`, `user_id`),
    KEY `idx_attendance_activity_marked` (`activity_id`, `marked_at`),
    KEY `idx_attendance_user_marked` (`user_id`, `marked_at`),
    CONSTRAINT `fk_attendance_activity` FOREIGN KEY (`activity_id`) REFERENCES `activities` (`id`) ON DELETE CASCADE,
    CONSTRAINT `fk_attendance_user` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE,
    CONSTRAINT `fk_attendance_registration` FOREIGN KEY (`registration_id`) REFERENCES `activity_registrations` (`id`) ON DELETE SET NULL,
    CONSTRAINT `fk_attendance_marked_by` FOREIGN KEY (`marked_by`) REFERENCES `users` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `resource_downloads` (
    `id` INT AUTO_INCREMENT PRIMARY KEY,
    `resource_id` INT NOT NULL,
    `user_id` INT NULL,
    `downloaded_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    KEY `idx_resource_downloads_resource` (`resource_id`, `downloaded_at`),
    KEY `idx_resource_downloads_user` (`user_id`, `downloaded_at`),
    CONSTRAINT `fk_resource_downloads_resource` FOREIGN KEY (`resource_id`) REFERENCES `resources` (`id`) ON DELETE CASCADE,
    CONSTRAINT `fk_resource_downloads_user` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `audit_logs` (
    `id` INT AUTO_INCREMENT PRIMARY KEY,
    `user_id` INT NULL,
    `user_name` VARCHAR(120) NULL,
    `action` VARCHAR(120) NOT NULL,
    `target_type` VARCHAR(80) NULL,
    `target_id` INT NULL,
    `summary` VARCHAR(255) NULL,
    `metadata` LONGTEXT NULL,
    `ip_address` VARCHAR(45) NULL,
    `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    KEY `idx_audit_logs_user` (`user_id`, `created_at`),
    KEY `idx_audit_logs_action` (`action`, `created_at`),
    KEY `idx_audit_logs_target` (`target_type`, `target_id`),
    CONSTRAINT `fk_audit_logs_user` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

INSERT INTO `users` (`name`, `reg_no`, `email`, `password`, `role`)
VALUES (
    'Admin User',
    'AUK/ADM/00/0001',
    'admin@auk.com',
    '$2y$10$VumsnhVlABHj/IBQ81/00.lzUiVaWyUxX3hP0J2w99gqkoibHvg1S',
    'admin'
)
ON DUPLICATE KEY UPDATE `role` = VALUES(`role`);
