-- ==========================================================
-- MIGRASI 002: Refactor 3 Lapis Status & Rekomendasi Komunitas
-- CATATAN: Lakukan backup database (.sql) sebelum menjalankan ini!
-- ==========================================================

START TRANSACTION;

-- 1. Tambah kolom Status Operasional & Lencana Kurator di tabel locations
ALTER TABLE `locations`
    ADD COLUMN `operational_status` ENUM('active', 'temporarily_closed', 'permanently_closed', 'needs_verification')
        NOT NULL DEFAULT 'active' AFTER `approval_status`,
    ADD COLUMN `is_editor_pick` TINYINT(1)
        NOT NULL DEFAULT 0 AFTER `operational_status`;

-- Tambah index untuk optimasi filter pencarian
ALTER TABLE `locations`
    ADD INDEX `idx_operational_status` (`operational_status`),
    ADD INDEX `idx_approval_operational` (`approval_status`, `operational_status`);

-- 2. Buat tabel baru untuk Status Personal & Rekomendasi per User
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

-- 3. Migrasi data lama dari locations.visit_status ke user_location_statuses
-- Pemetaan data lama milik pembuat lokasi (locations.user_id):
--   'Wishlist' -> visit_status = 'wishlist'
--   'Visited'  -> visit_status = 'visited'
--   'Favorite' -> visit_status = 'visited', is_favorite = 1, is_recommended = 1
INSERT INTO `user_location_statuses` (`user_id`, `location_id`, `visit_status`, `is_favorite`, `is_recommended`, `visited_at`)
SELECT
    `user_id`,
    `id` AS `location_id`,
    CASE
        WHEN `visit_status` = 'Wishlist' THEN 'wishlist'
        WHEN `visit_status` IN ('Visited', 'Favorite') THEN 'visited'
        ELSE NULL
    END AS `visit_status`,
    CASE WHEN `visit_status` = 'Favorite' THEN 1 ELSE 0 END AS `is_favorite`,
    CASE WHEN `visit_status` = 'Favorite' THEN 1 ELSE 0 END AS `is_recommended`,
    CASE WHEN `visit_status` IN ('Visited', 'Favorite') THEN DATE(`created_at`) ELSE NULL END AS `visited_at`
FROM `locations`
WHERE `visit_status` IS NOT NULL
ON DUPLICATE KEY UPDATE
    `visit_status` = VALUES(`visit_status`),
    `is_favorite` = VALUES(`is_favorite`),
    `is_recommended` = VALUES(`is_recommended`);

-- 4. Hapus kolom visit_status lama dari tabel locations
ALTER TABLE `locations`
    DROP COLUMN `visit_status`;

COMMIT;
