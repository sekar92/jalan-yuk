-- ============================================================
-- Database Schema for "Jalan Yuk!" v2.0.0
-- (Uses active database selected by connection / .env)
-- ============================================================

-- 1. Tabel users
CREATE TABLE IF NOT EXISTS `users` (
    `id` INT AUTO_INCREMENT PRIMARY KEY,
    `username` VARCHAR(50) NOT NULL UNIQUE,
    `email` VARCHAR(100) NOT NULL UNIQUE,
    `password_hash` VARCHAR(255) NOT NULL,
    `role` ENUM('Admin', 'Moderator', 'Contributor') DEFAULT 'Contributor',
    `full_name` VARCHAR(120) NULL,
    `bio` TEXT NULL,
    `avatar_path` VARCHAR(255) NULL,
    `social_instagram` VARCHAR(255) NULL,
    `social_tiktok` VARCHAR(255) NULL,
    `social_youtube` VARCHAR(255) NULL,
    `social_twitter` VARCHAR(255) NULL,
    `social_website` VARCHAR(255) NULL,
    `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 2. Tabel categories
CREATE TABLE IF NOT EXISTS `categories` (
    `id` INT AUTO_INCREMENT PRIMARY KEY,
    `name` VARCHAR(100) NOT NULL,
    `slug` VARCHAR(100) NOT NULL UNIQUE,
    `description` TEXT,
    `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 3. Tabel locations
CREATE TABLE IF NOT EXISTS `locations` (
    `id` INT AUTO_INCREMENT PRIMARY KEY,
    `user_id` INT NOT NULL,
    `category_id` INT NOT NULL,
    `title` VARCHAR(255) NOT NULL,
    `description` TEXT,
    `personal_notes` TEXT,
    `maps_url` VARCHAR(500) NOT NULL,
    `latitude` DECIMAL(10, 8),
    `longitude` DECIMAL(11, 8),
    `google_rating` DECIMAL(2, 1) NULL,
    `google_reviews_count` INT NULL,
    `thumbnail_url` VARCHAR(500) NULL,
    `header_image_url` VARCHAR(500) NULL,
    `approval_status` ENUM('Pending', 'Published', 'Rejected') DEFAULT 'Pending',
    `operational_status` ENUM('active', 'temporarily_closed', 'permanently_closed', 'needs_verification') NOT NULL DEFAULT 'active',
    `is_editor_pick` TINYINT(1) NOT NULL DEFAULT 0,
    `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    `updated_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (`user_id`) REFERENCES `users`(`id`) ON DELETE CASCADE,
    FOREIGN KEY (`category_id`) REFERENCES `categories`(`id`) ON DELETE RESTRICT,
    INDEX `idx_operational_status` (`operational_status`),
    INDEX `idx_approval_operational` (`approval_status`, `operational_status`),
    FULLTEXT KEY `ft_location_search` (`title`, `description`, `personal_notes`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 3b. Tabel user_location_statuses (Status Personal & Rekomendasi per User)
CREATE TABLE IF NOT EXISTS `user_location_statuses` (
    `id` INT AUTO_INCREMENT PRIMARY KEY,
    `user_id` INT NOT NULL,
    `location_id` INT NOT NULL,
    `visit_status` ENUM('wishlist', 'visited') NULL DEFAULT NULL,
    `is_favorite` TINYINT(1) NOT NULL DEFAULT 0,
    `is_recommended` TINYINT(1) NOT NULL DEFAULT 0,
    `visited_at` DATE NULL DEFAULT NULL,
    `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    `updated_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    UNIQUE KEY `uq_user_location` (`user_id`, `location_id`),
    INDEX `idx_location_recommended` (`location_id`, `is_recommended`),
    INDEX `idx_user_visit_status` (`user_id`, `visit_status`),
    INDEX `idx_user_favorite` (`user_id`, `is_favorite`),
    CONSTRAINT `fk_uls_user` FOREIGN KEY (`user_id`) REFERENCES `users`(`id`) ON DELETE CASCADE,
    CONSTRAINT `fk_uls_location` FOREIGN KEY (`location_id`) REFERENCES `locations`(`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 4. Tabel location_media
CREATE TABLE IF NOT EXISTS `location_media` (
    `id` INT AUTO_INCREMENT PRIMARY KEY,
    `location_id` INT NOT NULL,
    `media_type` ENUM('Image', 'Video', 'TikTok', 'Instagram', 'YouTube', 'OtherLink') NOT NULL,
    `media_url` VARCHAR(500) NOT NULL,
    `file_path` VARCHAR(255),
    `caption` VARCHAR(200) NULL DEFAULT NULL,
    `uploaded_by` INT NULL DEFAULT NULL,
    `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (`location_id`) REFERENCES `locations`(`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 4b. Tabel media_reports (Laporan Foto Hak Cipta / Konten Tidak Pantas)
CREATE TABLE IF NOT EXISTS `media_reports` (
    `id` INT AUTO_INCREMENT PRIMARY KEY,
    `media_id` INT NOT NULL,
    `location_id` INT NOT NULL,
    `reporter_id` INT NULL,
    `reason` ENUM('copyright', 'irrelevant', 'inappropriate', 'other') NOT NULL DEFAULT 'copyright',
    `notes` TEXT NULL,
    `status` ENUM('pending', 'resolved', 'dismissed') NOT NULL DEFAULT 'pending',
    `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    INDEX `idx_media_report_status` (`status`, `created_at`),
    FOREIGN KEY (`media_id`) REFERENCES `location_media`(`id`) ON DELETE CASCADE,
    FOREIGN KEY (`location_id`) REFERENCES `locations`(`id`) ON DELETE CASCADE,
    FOREIGN KEY (`reporter_id`) REFERENCES `users`(`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 5. Tabel location_reviews (Skor Bintang & Komentar Pengguna)
CREATE TABLE IF NOT EXISTS `location_reviews` (
    `id` INT AUTO_INCREMENT PRIMARY KEY,
    `location_id` INT NOT NULL,
    `user_id` INT NOT NULL,
    `rating` TINYINT NOT NULL,
    `comment` TEXT NOT NULL,
    `is_pinned` TINYINT(1) NOT NULL DEFAULT 0,
    `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    `updated_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    UNIQUE KEY `uniq_review_user_loc` (`location_id`, `user_id`),
    INDEX `idx_review_loc_pinned` (`location_id`, `is_pinned`),
    FOREIGN KEY (`location_id`) REFERENCES `locations`(`id`) ON DELETE CASCADE,
    FOREIGN KEY (`user_id`) REFERENCES `users`(`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 5b. Tabel location_review_replies (Threaded Comments / Reply Ulasan)
CREATE TABLE IF NOT EXISTS `location_review_replies` (
    `id` INT AUTO_INCREMENT PRIMARY KEY,
    `review_id` INT NOT NULL,
    `parent_reply_id` INT NULL DEFAULT NULL,
    `user_id` INT NOT NULL,
    `comment` TEXT NOT NULL,
    `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    INDEX `idx_reply_review` (`review_id`, `created_at`),
    INDEX `idx_reply_parent` (`parent_reply_id`),
    FOREIGN KEY (`review_id`) REFERENCES `location_reviews`(`id`) ON DELETE CASCADE,
    FOREIGN KEY (`parent_reply_id`) REFERENCES `location_review_replies`(`id`) ON DELETE CASCADE,
    FOREIGN KEY (`user_id`) REFERENCES `users`(`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 5c. Tabel notifications (Feeds Notifikasi Ulasan, Reply, Mention & Like)
CREATE TABLE IF NOT EXISTS `notifications` (
    `id` INT AUTO_INCREMENT PRIMARY KEY,
    `user_id` INT NOT NULL,
    `actor_id` INT NULL,
    `type` ENUM('review', 'reply', 'mention', 'like') NOT NULL,
    `location_id` INT NULL,
    `review_id` INT NULL,
    `reply_id` INT NULL,
    `message` VARCHAR(255) NOT NULL,
    `is_read` TINYINT(1) NOT NULL DEFAULT 0,
    `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    INDEX `idx_notif_user_read` (`user_id`, `is_read`, `created_at`),
    FOREIGN KEY (`user_id`) REFERENCES `users`(`id`) ON DELETE CASCADE,
    FOREIGN KEY (`actor_id`) REFERENCES `users`(`id`) ON DELETE SET NULL,
    FOREIGN KEY (`location_id`) REFERENCES `locations`(`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 6. Tabel location_likes (Love / Suka per Tempat)
CREATE TABLE IF NOT EXISTS `location_likes` (
    `id` INT AUTO_INCREMENT PRIMARY KEY,
    `location_id` INT NOT NULL,
    `user_id` INT NOT NULL,
    `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    UNIQUE KEY `uniq_like_user_loc` (`location_id`, `user_id`),
    FOREIGN KEY (`location_id`) REFERENCES `locations`(`id`) ON DELETE CASCADE,
    FOREIGN KEY (`user_id`) REFERENCES `users`(`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 7. Tabel remember_tokens (Ingat Saya)
CREATE TABLE IF NOT EXISTS `remember_tokens` (
    `id` INT AUTO_INCREMENT PRIMARY KEY,
    `user_id` INT NOT NULL,
    `selector` VARCHAR(32) NOT NULL UNIQUE,
    `validator_hash` VARCHAR(64) NOT NULL,
    `expires_at` DATETIME NOT NULL,
    `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (`user_id`) REFERENCES `users`(`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 8. Tabel password_resets (Lupa Password via Email)
CREATE TABLE IF NOT EXISTS `password_resets` (
    `id` INT AUTO_INCREMENT PRIMARY KEY,
    `email` VARCHAR(100) NOT NULL,
    `token_hash` VARCHAR(64) NOT NULL,
    `expires_at` DATETIME NOT NULL,
    `used_at` DATETIME NULL,
    `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    INDEX `idx_reset_email` (`email`),
    INDEX `idx_reset_token` (`token_hash`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 9. Tabel activity_logs (Log Sistem untuk Super Admin)
CREATE TABLE IF NOT EXISTS `activity_logs` (
    `id` INT AUTO_INCREMENT PRIMARY KEY,
    `user_id` INT NULL,
    `username` VARCHAR(80) NULL,
    `action` VARCHAR(80) NOT NULL,
    `target_type` VARCHAR(50) NULL,
    `target_id` INT NULL,
    `description` TEXT NULL,
    `ip_address` VARCHAR(45) NULL,
    `user_agent` VARCHAR(255) NULL,
    `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    INDEX `idx_log_action` (`action`),
    INDEX `idx_log_created` (`created_at`),
    FOREIGN KEY (`user_id`) REFERENCES `users`(`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 10. Tabel site_settings (Pengaturan Logo, Email SMTP, Identitas Situs)
CREATE TABLE IF NOT EXISTS `site_settings` (
    `setting_key` VARCHAR(100) PRIMARY KEY,
    `setting_value` TEXT NULL,
    `updated_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 11. Tabel featured_banners (Banner Hero Tempat Terpilih / Dipromosikan)
CREATE TABLE IF NOT EXISTS `featured_banners` (
    `id` INT AUTO_INCREMENT PRIMARY KEY,
    `location_id` INT NOT NULL,
    `badge_text` VARCHAR(80) DEFAULT 'Tempat Pilihan',
    `headline` VARCHAR(200) NULL,
    `subheadline` TEXT NULL,
    `custom_image_path` VARCHAR(255) NULL,
    `sort_order` INT DEFAULT 0,
    `is_active` TINYINT(1) DEFAULT 1,
    `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (`location_id`) REFERENCES `locations`(`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
