-- ==========================================================
-- MIGRASI 003: Pinned Reviews, Threaded Replies, @Mentions & Feeds Notifications
-- ==========================================================

START TRANSACTION;

-- 1. Tambah kolom is_pinned di tabel location_reviews
ALTER TABLE `location_reviews`
    ADD COLUMN `is_pinned` TINYINT(1) NOT NULL DEFAULT 0 AFTER `comment`,
    ADD INDEX `idx_review_loc_pinned` (`location_id`, `is_pinned`);

-- 2. Tabel balasan ulasan (threaded replies)
CREATE TABLE IF NOT EXISTS `location_review_replies` (
    `id` INT AUTO_INCREMENT PRIMARY KEY,
    `review_id` INT NOT NULL,
    `parent_reply_id` INT NULL DEFAULT NULL,
    `user_id` INT NOT NULL,
    `comment` TEXT NOT NULL,
    `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    INDEX `idx_reply_review` (`review_id`, `created_at`),
    INDEX `idx_reply_parent` (`parent_reply_id`),
    CONSTRAINT `fk_reply_review` FOREIGN KEY (`review_id`) REFERENCES `location_reviews`(`id`) ON DELETE CASCADE,
    CONSTRAINT `fk_reply_parent` FOREIGN KEY (`parent_reply_id`) REFERENCES `location_review_replies`(`id`) ON DELETE CASCADE,
    CONSTRAINT `fk_reply_user` FOREIGN KEY (`user_id`) REFERENCES `users`(`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 3. Tabel notifikasi untuk halaman Feeds pengguna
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
    CONSTRAINT `fk_notif_user` FOREIGN KEY (`user_id`) REFERENCES `users`(`id`) ON DELETE CASCADE,
    CONSTRAINT `fk_notif_actor` FOREIGN KEY (`actor_id`) REFERENCES `users`(`id`) ON DELETE SET NULL,
    CONSTRAINT `fk_notif_location` FOREIGN KEY (`location_id`) REFERENCES `locations`(`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

COMMIT;
