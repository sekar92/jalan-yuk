-- ==========================================================
-- MIGRASI 004: Caption Foto, Kredit Pengunggah & Laporan Foto
-- ==========================================================

START TRANSACTION;

-- 1. Tambah kolom caption & uploaded_by di location_media
ALTER TABLE `location_media`
    ADD COLUMN `caption` VARCHAR(200) NULL DEFAULT NULL AFTER `file_path`,
    ADD COLUMN `uploaded_by` INT NULL DEFAULT NULL AFTER `caption`;

-- 2. Tabel media_reports (Laporan Foto Hak Cipta / Konten Tidak Pantas)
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
    CONSTRAINT `fk_mr_media` FOREIGN KEY (`media_id`) REFERENCES `location_media`(`id`) ON DELETE CASCADE,
    CONSTRAINT `fk_mr_location` FOREIGN KEY (`location_id`) REFERENCES `locations`(`id`) ON DELETE CASCADE,
    CONSTRAINT `fk_mr_reporter` FOREIGN KEY (`reporter_id`) REFERENCES `users`(`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

COMMIT;
