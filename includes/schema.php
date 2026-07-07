<?php

function portal_schema_table_exists(mysqli $conn, string $table): bool
{
    $table = preg_replace('/[^a-zA-Z0-9_]/', '', $table);
    if ($table === '') {
        return false;
    }

    $escaped = $conn->real_escape_string($table);
    $result = $conn->query("SHOW TABLES LIKE '{$escaped}'");
    return $result instanceof mysqli_result && $result->num_rows > 0;
}

function portal_schema_column_exists(mysqli $conn, string $table, string $column): bool
{
    $table = preg_replace('/[^a-zA-Z0-9_]/', '', $table);
    $column = preg_replace('/[^a-zA-Z0-9_]/', '', $column);
    if ($table === '' || $column === '') {
        return false;
    }

    $escaped = $conn->real_escape_string($column);
    $result = $conn->query("SHOW COLUMNS FROM `{$table}` LIKE '{$escaped}'");
    return $result instanceof mysqli_result && $result->num_rows > 0;
}

function portal_schema_index_exists(mysqli $conn, string $table, string $indexName): bool
{
    $table = preg_replace('/[^a-zA-Z0-9_]/', '', $table);
    $indexName = preg_replace('/[^a-zA-Z0-9_]/', '', $indexName);
    if ($table === '' || $indexName === '') {
        return false;
    }

    $escaped = $conn->real_escape_string($indexName);
    $result = $conn->query("SHOW INDEX FROM `{$table}` WHERE Key_name = '{$escaped}'");
    return $result instanceof mysqli_result && $result->num_rows > 0;
}

function portal_schema_foreign_key_exists(mysqli $conn, string $table, string $constraintName): bool
{
    $table = preg_replace('/[^a-zA-Z0-9_]/', '', $table);
    $constraintName = preg_replace('/[^a-zA-Z0-9_]/', '', $constraintName);
    if ($table === '' || $constraintName === '') {
        return false;
    }

    $sql = "
        SELECT 1
        FROM information_schema.TABLE_CONSTRAINTS
        WHERE CONSTRAINT_SCHEMA = DATABASE()
          AND TABLE_NAME = ?
          AND CONSTRAINT_NAME = ?
          AND CONSTRAINT_TYPE = 'FOREIGN KEY'
        LIMIT 1
    ";
    $stmt = $conn->prepare($sql);
    if (!$stmt) {
        return false;
    }

    $stmt->bind_param('ss', $table, $constraintName);
    $stmt->execute();
    $result = $stmt->get_result();
    $exists = $result instanceof mysqli_result && $result->num_rows > 0;
    $stmt->close();

    return $exists;
}

function portal_schema_add_column(mysqli $conn, string $table, string $column, string $definition): void
{
    if (!portal_schema_table_exists($conn, $table) || portal_schema_column_exists($conn, $table, $column)) {
        return;
    }

    $conn->query("ALTER TABLE `{$table}` ADD COLUMN `{$column}` {$definition}");
}

function portal_schema_add_index(mysqli $conn, string $table, string $indexName, string $definition): void
{
    if (!portal_schema_table_exists($conn, $table) || portal_schema_index_exists($conn, $table, $indexName)) {
        return;
    }

    $conn->query("ALTER TABLE `{$table}` ADD {$definition}");
}

function portal_schema_add_foreign_key(mysqli $conn, string $table, string $constraintName, string $definition): void
{
    if (!portal_schema_table_exists($conn, $table) || portal_schema_foreign_key_exists($conn, $table, $constraintName)) {
        return;
    }

    $conn->query("ALTER TABLE `{$table}` ADD CONSTRAINT `{$constraintName}` {$definition}");
}

function portal_apply_schema(mysqli $conn): void
{
    static $hasRun = false;
    if ($hasRun) {
        return;
    }
    $hasRun = true;

    $conn->query("
        CREATE TABLE IF NOT EXISTS `users` (
            `id` INT AUTO_INCREMENT PRIMARY KEY,
            `name` VARCHAR(100) NOT NULL,
            `reg_no` VARCHAR(30) NOT NULL UNIQUE,
            `email` VARCHAR(100) NOT NULL UNIQUE,
            `password` VARCHAR(255) NOT NULL,
            `role` ENUM('admin', 'user') NOT NULL DEFAULT 'user',
            `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
    ");

    $conn->query("
        CREATE TABLE IF NOT EXISTS `activities` (
            `id` INT AUTO_INCREMENT PRIMARY KEY,
            `title` VARCHAR(255) NOT NULL,
            `description` TEXT NOT NULL,
            `status` ENUM('upcoming', 'ongoing', 'completed') NOT NULL DEFAULT 'upcoming',
            `event_date` DATE NULL,
            `event_time` TIME NULL,
            `location` VARCHAR(255) NULL,
            `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
    ");

    $conn->query("
        CREATE TABLE IF NOT EXISTS `announcements` (
            `id` INT AUTO_INCREMENT PRIMARY KEY,
            `title` VARCHAR(255) NOT NULL,
            `content` TEXT NOT NULL,
            `image` VARCHAR(255) NULL,
            `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
    ");

    $conn->query("
        CREATE TABLE IF NOT EXISTS `resources` (
            `id` INT AUTO_INCREMENT PRIMARY KEY,
            `title` VARCHAR(255) NOT NULL,
            `file` VARCHAR(255) NOT NULL,
            `uploaded_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
    ");

    $conn->query("
        CREATE TABLE IF NOT EXISTS `notifications` (
            `id` INT AUTO_INCREMENT PRIMARY KEY,
            `message` TEXT NOT NULL,
            `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
    ");

    $conn->query("
        CREATE TABLE IF NOT EXISTS `prayer` (
            `id` INT AUTO_INCREMENT PRIMARY KEY,
            `fajr` VARCHAR(20),
            `dhuhr` VARCHAR(20),
            `asr` VARCHAR(20),
            `maghrib` VARCHAR(20),
            `isha` VARCHAR(20)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
    ");

    $conn->query("
        CREATE TABLE IF NOT EXISTS `lectures` (
            `id` INT AUTO_INCREMENT PRIMARY KEY,
            `title` VARCHAR(255) NOT NULL,
            `content` TEXT NOT NULL,
            `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
    ");

    portal_schema_add_column($conn, 'users', 'department', "VARCHAR(120) NULL AFTER `email`");
    portal_schema_add_column($conn, 'users', 'level', "VARCHAR(30) NULL AFTER `department`");
    portal_schema_add_column($conn, 'users', 'bio', "TEXT NULL AFTER `level`");
    portal_schema_add_column($conn, 'users', 'skills', "TEXT NULL AFTER `bio`");
    portal_schema_add_column($conn, 'users', 'social_links', "TEXT NULL AFTER `skills`");
    portal_schema_add_column($conn, 'users', 'profile_image', "VARCHAR(255) NULL AFTER `social_links`");
    portal_schema_add_column($conn, 'users', 'last_login_at', "DATETIME NULL AFTER `profile_image`");

    portal_schema_add_column($conn, 'activities', 'category', "VARCHAR(120) NULL AFTER `title`");
    portal_schema_add_column($conn, 'activities', 'department', "VARCHAR(120) NULL AFTER `category`");
    portal_schema_add_column($conn, 'activities', 'capacity', "INT NULL AFTER `location`");
    portal_schema_add_column($conn, 'activities', 'allow_registration', "TINYINT(1) NOT NULL DEFAULT 1 AFTER `capacity`");
    portal_schema_add_column($conn, 'activities', 'qr_token', "VARCHAR(64) NULL AFTER `allow_registration`");
    portal_schema_add_column($conn, 'activities', 'image', "VARCHAR(255) NULL AFTER `qr_token`");

    portal_schema_add_column($conn, 'announcements', 'category', "VARCHAR(120) NULL AFTER `title`");
    portal_schema_add_column($conn, 'announcements', 'media_file', "VARCHAR(255) NULL AFTER `image`");
    portal_schema_add_column($conn, 'announcements', 'media_type', "ENUM('image','video') NULL AFTER `media_file`");
    portal_schema_add_column($conn, 'announcements', 'posted_by', "INT NULL AFTER `media_type`");

    portal_schema_add_column($conn, 'resources', 'category', "VARCHAR(120) NULL AFTER `title`");
    portal_schema_add_column($conn, 'resources', 'description', "TEXT NULL AFTER `category`");
    portal_schema_add_column($conn, 'resources', 'department', "VARCHAR(120) NULL AFTER `description`");
    portal_schema_add_column($conn, 'resources', 'file_size', "BIGINT NULL AFTER `file`");
    portal_schema_add_column($conn, 'resources', 'mime_type', "VARCHAR(150) NULL AFTER `file_size`");
    portal_schema_add_column($conn, 'resources', 'download_count', "INT NOT NULL DEFAULT 0 AFTER `mime_type`");
    portal_schema_add_column($conn, 'resources', 'uploaded_by', "INT NULL AFTER `download_count`");

    portal_schema_add_column($conn, 'notifications', 'title', "VARCHAR(255) NULL AFTER `id`");
    portal_schema_add_column($conn, 'notifications', 'type', "VARCHAR(50) NOT NULL DEFAULT 'general' AFTER `message`");
    portal_schema_add_column($conn, 'notifications', 'link', "VARCHAR(255) NULL AFTER `type`");
    portal_schema_add_column($conn, 'notifications', 'created_by', "INT NULL AFTER `link`");

    $conn->query("
        CREATE TABLE IF NOT EXISTS `user_notifications` (
            `id` INT AUTO_INCREMENT PRIMARY KEY,
            `user_id` INT NOT NULL,
            `notification_id` INT NOT NULL,
            `is_read` TINYINT(1) NOT NULL DEFAULT 0,
            `read_at` DATETIME NULL,
            `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
            UNIQUE KEY `uniq_user_notification` (`user_id`, `notification_id`),
            KEY `idx_user_notifications_user_read` (`user_id`, `is_read`),
            KEY `idx_user_notifications_notification` (`notification_id`)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
    ");

    $conn->query("
        CREATE TABLE IF NOT EXISTS `activity_registrations` (
            `id` INT AUTO_INCREMENT PRIMARY KEY,
            `activity_id` INT NOT NULL,
            `user_id` INT NOT NULL,
            `status` ENUM('pending', 'approved', 'cancelled') NOT NULL DEFAULT 'pending',
            `registered_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
            `approved_at` DATETIME NULL,
            `approved_by` INT NULL,
            `cancelled_at` DATETIME NULL,
            `notes` TEXT NULL,
            UNIQUE KEY `uniq_activity_user_registration` (`activity_id`, `user_id`),
            KEY `idx_registrations_activity_status` (`activity_id`, `status`),
            KEY `idx_registrations_user_status` (`user_id`, `status`)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
    ");

    $conn->query("
        CREATE TABLE IF NOT EXISTS `activity_attendance` (
            `id` INT AUTO_INCREMENT PRIMARY KEY,
            `activity_id` INT NOT NULL,
            `user_id` INT NOT NULL,
            `registration_id` INT NULL,
            `source` VARCHAR(50) NOT NULL DEFAULT 'qr',
            `marked_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
            `marked_by` INT NULL,
            UNIQUE KEY `uniq_attendance_activity_user` (`activity_id`, `user_id`),
            KEY `idx_attendance_activity_marked` (`activity_id`, `marked_at`),
            KEY `idx_attendance_user_marked` (`user_id`, `marked_at`)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
    ");

    $conn->query("
        CREATE TABLE IF NOT EXISTS `resource_downloads` (
            `id` INT AUTO_INCREMENT PRIMARY KEY,
            `resource_id` INT NOT NULL,
            `user_id` INT NULL,
            `downloaded_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
            KEY `idx_resource_downloads_resource` (`resource_id`, `downloaded_at`),
            KEY `idx_resource_downloads_user` (`user_id`, `downloaded_at`)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
    ");

    $conn->query("
        CREATE TABLE IF NOT EXISTS `audit_logs` (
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
            KEY `idx_audit_logs_target` (`target_type`, `target_id`)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
    ");

    portal_schema_add_index($conn, 'users', 'idx_users_role', "INDEX `idx_users_role` (`role`)");
    portal_schema_add_index($conn, 'users', 'idx_users_department', "INDEX `idx_users_department` (`department`)");
    portal_schema_add_index($conn, 'users', 'idx_users_level', "INDEX `idx_users_level` (`level`)");
    portal_schema_add_index($conn, 'users', 'idx_users_created_at', "INDEX `idx_users_created_at` (`created_at`)");

    portal_schema_add_index($conn, 'activities', 'idx_activities_status', "INDEX `idx_activities_status` (`status`)");
    portal_schema_add_index($conn, 'activities', 'idx_activities_event_date', "INDEX `idx_activities_event_date` (`event_date`)");
    portal_schema_add_index($conn, 'activities', 'idx_activities_category', "INDEX `idx_activities_category` (`category`)");
    portal_schema_add_index($conn, 'activities', 'idx_activities_department', "INDEX `idx_activities_department` (`department`)");
    portal_schema_add_index($conn, 'activities', 'uniq_activities_qr_token', "UNIQUE INDEX `uniq_activities_qr_token` (`qr_token`)");

    portal_schema_add_index($conn, 'announcements', 'idx_announcements_category', "INDEX `idx_announcements_category` (`category`)");
    portal_schema_add_index($conn, 'announcements', 'idx_announcements_created_at', "INDEX `idx_announcements_created_at` (`created_at`)");

    portal_schema_add_index($conn, 'resources', 'idx_resources_category', "INDEX `idx_resources_category` (`category`)");
    portal_schema_add_index($conn, 'resources', 'idx_resources_department', "INDEX `idx_resources_department` (`department`)");
    portal_schema_add_index($conn, 'resources', 'idx_resources_uploaded_at', "INDEX `idx_resources_uploaded_at` (`uploaded_at`)");
    portal_schema_add_index($conn, 'resources', 'idx_resources_download_count', "INDEX `idx_resources_download_count` (`download_count`)");

    portal_schema_add_foreign_key($conn, 'announcements', 'fk_announcements_posted_by', "FOREIGN KEY (`posted_by`) REFERENCES `users` (`id`) ON DELETE SET NULL");
    portal_schema_add_foreign_key($conn, 'resources', 'fk_resources_uploaded_by', "FOREIGN KEY (`uploaded_by`) REFERENCES `users` (`id`) ON DELETE SET NULL");
    portal_schema_add_foreign_key($conn, 'notifications', 'fk_notifications_created_by', "FOREIGN KEY (`created_by`) REFERENCES `users` (`id`) ON DELETE SET NULL");
    portal_schema_add_foreign_key($conn, 'user_notifications', 'fk_user_notifications_user', "FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE");
    portal_schema_add_foreign_key($conn, 'user_notifications', 'fk_user_notifications_notification', "FOREIGN KEY (`notification_id`) REFERENCES `notifications` (`id`) ON DELETE CASCADE");
    portal_schema_add_foreign_key($conn, 'activity_registrations', 'fk_registrations_activity', "FOREIGN KEY (`activity_id`) REFERENCES `activities` (`id`) ON DELETE CASCADE");
    portal_schema_add_foreign_key($conn, 'activity_registrations', 'fk_registrations_user', "FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE");
    portal_schema_add_foreign_key($conn, 'activity_registrations', 'fk_registrations_approved_by', "FOREIGN KEY (`approved_by`) REFERENCES `users` (`id`) ON DELETE SET NULL");
    portal_schema_add_foreign_key($conn, 'activity_attendance', 'fk_attendance_activity', "FOREIGN KEY (`activity_id`) REFERENCES `activities` (`id`) ON DELETE CASCADE");
    portal_schema_add_foreign_key($conn, 'activity_attendance', 'fk_attendance_user', "FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE");
    portal_schema_add_foreign_key($conn, 'activity_attendance', 'fk_attendance_registration', "FOREIGN KEY (`registration_id`) REFERENCES `activity_registrations` (`id`) ON DELETE SET NULL");
    portal_schema_add_foreign_key($conn, 'activity_attendance', 'fk_attendance_marked_by', "FOREIGN KEY (`marked_by`) REFERENCES `users` (`id`) ON DELETE SET NULL");
    portal_schema_add_foreign_key($conn, 'resource_downloads', 'fk_resource_downloads_resource', "FOREIGN KEY (`resource_id`) REFERENCES `resources` (`id`) ON DELETE CASCADE");
    portal_schema_add_foreign_key($conn, 'resource_downloads', 'fk_resource_downloads_user', "FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE SET NULL");
    portal_schema_add_foreign_key($conn, 'audit_logs', 'fk_audit_logs_user', "FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE SET NULL");

    $conn->query("UPDATE `notifications` SET `title` = COALESCE(NULLIF(`title`, ''), 'Portal Update') WHERE `title` IS NULL OR `title` = ''");
    $conn->query("UPDATE `activities` SET `qr_token` = SHA2(CONCAT(`id`, '-', COALESCE(`title`, ''), '-', UUID()), 256) WHERE `qr_token` IS NULL OR `qr_token` = ''");
}
