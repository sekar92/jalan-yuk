<?php

namespace App\Config;

use PDO;
use PDOException;

class Database
{
    private static ?PDO $instance = null;
    private static string $driver = 'mysql';

    public static function loadEnv(string $path = __DIR__ . '/../../.env'): void
    {
        if (!file_exists($path)) {
            return;
        }

        $lines = file($path, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES);
        foreach ($lines as $line) {
            $line = trim($line);
            if ($line === '' || str_starts_with($line, '#')) {
                continue;
            }
            if (str_contains($line, '=')) {
                [$key, $value] = explode('=', $line, 2);
                $key = trim($key);
                $value = trim($value);
                // Strip surrounding quotes
                if ((str_starts_with($value, '"') && str_ends_with($value, '"')) ||
                    (str_starts_with($value, "'") && str_ends_with($value, "'"))) {
                    $value = substr($value, 1, -1);
                }
                if (!isset($_ENV[$key])) {
                    $_ENV[$key] = $value;
                    putenv("$key=$value");
                }
            }
        }
    }

    public static function getConnection(): PDO
    {
        if (self::$instance !== null) {
            return self::$instance;
        }

        self::loadEnv();

        $connection = $_ENV['DB_CONNECTION'] ?? 'mysql';
        $fallback = filter_var($_ENV['AUTO_FALLBACK_SQLITE'] ?? true, FILTER_VALIDATE_BOOLEAN);

        if ($connection === 'mysql') {
            try {
                $host = $_ENV['DB_HOST'] ?? '127.0.0.1';
                $port = $_ENV['DB_PORT'] ?? '3306';
                $dbname = $_ENV['DB_DATABASE'] ?? 'jalan_yuk';
                $user = $_ENV['DB_USERNAME'] ?? 'root';
                $pass = $_ENV['DB_PASSWORD'] ?? '';

                $dsn = "mysql:host={$host};port={$port};dbname={$dbname};charset=utf8mb4";
                $pdo = new PDO($dsn, $user, $pass, [
                    PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
                    PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
                    PDO::ATTR_EMULATE_PREPARES => false,
                ]);

                self::$driver = 'mysql';
                self::$instance = $pdo;

                // Auto-apply incremental schema migrations if core tables are missing
                $hasUls = (bool)$pdo->query("SHOW TABLES LIKE 'user_location_statuses'")->fetchColumn();
                $hasNotif = (bool)$pdo->query("SHOW TABLES LIKE 'notifications'")->fetchColumn();
                $hasMediaReports = (bool)$pdo->query("SHOW TABLES LIKE 'media_reports'")->fetchColumn();
                if (!$hasUls || !$hasNotif || !$hasMediaReports) {
                    self::ensureUpgrades($pdo, 'mysql');
                }

                return self::$instance;
            } catch (PDOException $e) {
                if (!$fallback) {
                    throw $e;
                }
                // Fallback to SQLite
            }
        }

        // SQLite connection
        $sqliteRel = $_ENV['SQLITE_PATH'] ?? 'database/jalan_yuk.sqlite';
        $sqlitePath = dirname(__DIR__, 2) . '/' . ltrim($sqliteRel, '/');
        $dir = dirname($sqlitePath);
        if (!is_dir($dir)) {
            mkdir($dir, 0777, true);
        }

        $dsn = "sqlite:" . $sqlitePath;
        $pdo = new PDO($dsn, null, null, [
            PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            PDO::ATTR_EMULATE_PREPARES => false,
        ]);
        $pdo->exec("PRAGMA foreign_keys = ON;");

        self::$driver = 'sqlite';
        self::$instance = $pdo;

        // Auto-initialize schema for sqlite if empty, and apply v2.0 upgrades
        self::ensureSchema($pdo, 'sqlite');
        self::ensureUpgrades($pdo, 'sqlite');

        return self::$instance;
    }

    public static function getDriver(): string
    {
        if (self::$instance === null) {
            self::getConnection();
        }
        return self::$driver;
    }

    public static function isMySQL(): bool
    {
        return self::getDriver() === 'mysql';
    }

    public static function ensureSchema(PDO $pdo, string $driver): void
    {
        // Check if users table exists
        $tableExists = false;
        try {
            if ($driver === 'sqlite') {
                $stmt = $pdo->query("SELECT name FROM sqlite_master WHERE type='table' AND name='users'");
                $tableExists = (bool)$stmt->fetch();
            } else {
                $stmt = $pdo->query("SHOW TABLES LIKE 'users'");
                $tableExists = (bool)$stmt->fetch();
            }
        } catch (PDOException $e) {
            $tableExists = false;
        }

        if ($tableExists) {
            return;
        }

        if ($driver === 'sqlite') {
            $pdo->exec("
                CREATE TABLE IF NOT EXISTS users (
                    id INTEGER PRIMARY KEY AUTOINCREMENT,
                    username VARCHAR(50) NOT NULL UNIQUE,
                    email VARCHAR(100) NOT NULL UNIQUE,
                    password_hash VARCHAR(255) NOT NULL,
                    role VARCHAR(20) DEFAULT 'Contributor' CHECK(role IN ('Admin', 'Moderator', 'Contributor')),
                    created_at DATETIME DEFAULT CURRENT_TIMESTAMP
                );

                CREATE TABLE IF NOT EXISTS categories (
                    id INTEGER PRIMARY KEY AUTOINCREMENT,
                    name VARCHAR(100) NOT NULL,
                    slug VARCHAR(100) NOT NULL UNIQUE,
                    description TEXT,
                    created_at DATETIME DEFAULT CURRENT_TIMESTAMP
                );

                CREATE TABLE IF NOT EXISTS locations (
                    id INTEGER PRIMARY KEY AUTOINCREMENT,
                    user_id INTEGER NOT NULL,
                    category_id INTEGER NOT NULL,
                    title VARCHAR(255) NOT NULL,
                    description TEXT,
                    personal_notes TEXT,
                    maps_url VARCHAR(500) NOT NULL,
                    latitude REAL,
                    longitude REAL,
                    approval_status VARCHAR(20) DEFAULT 'Pending' CHECK(approval_status IN ('Pending', 'Published', 'Rejected')),
                    operational_status VARCHAR(30) NOT NULL DEFAULT 'active' CHECK(operational_status IN ('active', 'temporarily_closed', 'permanently_closed', 'needs_verification')),
                    is_editor_pick INTEGER NOT NULL DEFAULT 0,
                    created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
                    updated_at DATETIME DEFAULT CURRENT_TIMESTAMP,
                    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
                    FOREIGN KEY (category_id) REFERENCES categories(id) ON DELETE RESTRICT
                );

                CREATE TABLE IF NOT EXISTS location_media (
                    id INTEGER PRIMARY KEY AUTOINCREMENT,
                    location_id INTEGER NOT NULL,
                    media_type VARCHAR(20) NOT NULL CHECK(media_type IN ('Image', 'Video', 'TikTok', 'Instagram', 'YouTube', 'OtherLink')),
                    media_url VARCHAR(500) NOT NULL,
                    file_path VARCHAR(255),
                    created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
                    FOREIGN KEY (location_id) REFERENCES locations(id) ON DELETE CASCADE
                );
            ");

            // Seed default data
            $passHash = password_hash('password123', PASSWORD_BCRYPT);
            $pdo->exec("
                INSERT INTO users (id, username, email, password_hash, role) VALUES
                (1, 'admin', 'admin@jalanyuk.test', '{$passHash}', 'Admin'),
                (2, 'moderator', 'mod@jalanyuk.test', '{$passHash}', 'Moderator'),
                (3, 'contributor', 'user@jalanyuk.test', '{$passHash}', 'Contributor');

                INSERT INTO categories (id, name, slug, description) VALUES
                (1, 'Kulineran', 'kulineran', 'Spot makan enak, jajanan legendaris, dan kuliner viral'),
                (2, 'Hidden Gem', 'hidden-gem', 'Tempat tenang, estetik, dan belum banyak diketahui orang'),
                (3, 'Servis Motor', 'servis-motor', 'Bengkel motor terpercaya, spesialis matic, dan tune up'),
                (4, 'Tempat Nongkrong & Kafe', 'tempat-nongkrong-kafe', 'Coffee shop dengan suasana nyaman untuk WFC atau santai'),
                (5, 'Wisata Alam', 'wisata-alam', 'Pemandangan alam terbuka, pantai, perbukitan, dan taman kota');

                INSERT INTO locations (id, user_id, category_id, title, description, personal_notes, maps_url, latitude, longitude, approval_status, operational_status, is_editor_pick) VALUES
                (1, 1, 1, 'Gultik Blok M Pak Agus Gasendra', 'Gulai Tikungan legendaris di kawasan Blok M. Kuah santan gurih dengan daging empuk dan taburan bawang goreng.', 'Datang sebelum jam 8 malam biar dagingnya masih lengkap. Minta kuah dipisah kalau dibungkus!', 'https://maps.google.com/?q=-6.244199,106.797967', -6.244199, 106.797967, 'Published', 'active', 1),
                (2, 2, 4, 'Kopi Toko Djawa Braga', 'Kafe bernuansa vintage di Jalan Braga Bandung dengan sajian Kopi Awan andalan dan pastry hangat.', 'Spot duduk di lantai 2 dekat jendela paling enak buat foto street photography Braga.', 'https://maps.google.com/?q=-6.917464,107.609810', -6.917464, 107.609810, 'Published', 'active', 0),
                (3, 3, 2, 'Tebing Breksi Sleman', 'Taman wisata tebing kapur dengan ukiran artistik dan pemandangan sunset kota Yogyakarta dari ketinggian.', 'Sewa payung atau pakai topi kalau siang hari. Waktu terbaik datang jam 16:30 menjelang terbenam matahari.', 'https://maps.google.com/?q=-7.781682,110.504620', -7.781682, 110.504620, 'Published', 'active', 0),
                (4, 1, 3, 'Bengkel Spesialis Vespa Matic Scooterland', 'Bengkel servis rutin, tune up CVT, dan spare parts vespa matic dengan mekanik berpengalaman.', 'Bisa booking dulu lewat WA biar tidak antre lama di weekend.', 'https://maps.google.com/?q=-6.265531,106.822604', -6.265531, 106.822604, 'Published', 'active', 0),
                (5, 3, 5, 'Pantai Melasti Ungasan', 'Pantai berpasir putih bersih di balik tebing kapur megah di kawasan Bali Selatan.', 'Akses jalan aspal sudah sangat mulus. Ada spot sunset point di tebing atas.', 'https://maps.google.com/?q=-8.847522,115.158580', -8.847522, 115.158580, 'Published', 'active', 1),
                (6, 3, 1, 'Bakmi GM Melawai', 'Bakmi legendaris dengan pangsit goreng renyah dan saus asam manis khas.', 'Pesan Bakmi Spesial GM dan Pangsit Goreng 1 porsi isi 10.', 'https://maps.google.com/?q=-6.243500,106.798100', -6.243500, 106.798100, 'Pending', 'active', 0);

                INSERT INTO location_media (id, location_id, media_type, media_url) VALUES
                (1, 1, 'YouTube', 'https://www.youtube.com/watch?v=dQw4w9WgXcQ'),
                (2, 2, 'Instagram', 'https://www.instagram.com/p/C3XYZ123/'),
                (3, 3, 'TikTok', 'https://www.tiktok.com/@explorejogja/video/7123456789'),
                (4, 5, 'YouTube', 'https://www.youtube.com/watch?v=aqz-KE-bpKQ');
            ");
        }
    }

    /**
     * Idempotent v2.0 schema upgrade for both MySQL and SQLite databases.
     * Safely adds new columns and tables without affecting existing production data.
     */
    public static function ensureUpgrades(PDO $pdo, string $driver): void
    {
        $userCols = [
            'full_name'        => $driver === 'mysql' ? 'VARCHAR(120) NULL' : 'VARCHAR(120)',
            'bio'              => 'TEXT NULL',
            'avatar_path'      => $driver === 'mysql' ? 'VARCHAR(255) NULL' : 'VARCHAR(255)',
            'social_instagram' => $driver === 'mysql' ? 'VARCHAR(255) NULL' : 'VARCHAR(255)',
            'social_tiktok'    => $driver === 'mysql' ? 'VARCHAR(255) NULL' : 'VARCHAR(255)',
            'social_youtube'   => $driver === 'mysql' ? 'VARCHAR(255) NULL' : 'VARCHAR(255)',
            'social_twitter'   => $driver === 'mysql' ? 'VARCHAR(255) NULL' : 'VARCHAR(255)',
            'social_website'   => $driver === 'mysql' ? 'VARCHAR(255) NULL' : 'VARCHAR(255)',
        ];

        $locationCols = [
            'google_rating'        => $driver === 'mysql' ? 'DECIMAL(2,1) NULL' : 'REAL',
            'google_reviews_count' => $driver === 'mysql' ? 'INT NULL' : 'INTEGER',
            'thumbnail_url'        => $driver === 'mysql' ? 'VARCHAR(500) NULL' : 'VARCHAR(500)',
            'header_image_url'     => $driver === 'mysql' ? 'VARCHAR(500) NULL' : 'VARCHAR(500)',
            'operational_status'   => $driver === 'mysql'
                ? "ENUM('active', 'temporarily_closed', 'permanently_closed', 'needs_verification') NOT NULL DEFAULT 'active'"
                : "VARCHAR(30) NOT NULL DEFAULT 'active'",
            'is_editor_pick'       => $driver === 'mysql' ? 'TINYINT(1) NOT NULL DEFAULT 0' : 'INTEGER NOT NULL DEFAULT 0',
        ];

        self::addMissingColumns($pdo, $driver, 'users', $userCols);
        self::addMissingColumns($pdo, $driver, 'locations', $locationCols);

        if ($driver === 'sqlite') {
            $pdo->exec("
                CREATE TABLE IF NOT EXISTS location_reviews (
                    id INTEGER PRIMARY KEY AUTOINCREMENT,
                    location_id INTEGER NOT NULL,
                    user_id INTEGER NOT NULL,
                    rating INTEGER NOT NULL CHECK(rating BETWEEN 1 AND 5),
                    comment TEXT NOT NULL,
                    created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
                    updated_at DATETIME DEFAULT CURRENT_TIMESTAMP,
                    UNIQUE(location_id, user_id),
                    FOREIGN KEY (location_id) REFERENCES locations(id) ON DELETE CASCADE,
                    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
                );

                CREATE TABLE IF NOT EXISTS location_likes (
                    id INTEGER PRIMARY KEY AUTOINCREMENT,
                    location_id INTEGER NOT NULL,
                    user_id INTEGER NOT NULL,
                    created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
                    UNIQUE(location_id, user_id),
                    FOREIGN KEY (location_id) REFERENCES locations(id) ON DELETE CASCADE,
                    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
                );

                CREATE TABLE IF NOT EXISTS remember_tokens (
                    id INTEGER PRIMARY KEY AUTOINCREMENT,
                    user_id INTEGER NOT NULL,
                    selector VARCHAR(32) NOT NULL UNIQUE,
                    validator_hash VARCHAR(64) NOT NULL,
                    expires_at DATETIME NOT NULL,
                    created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
                    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
                );

                CREATE TABLE IF NOT EXISTS password_resets (
                    id INTEGER PRIMARY KEY AUTOINCREMENT,
                    email VARCHAR(100) NOT NULL,
                    token_hash VARCHAR(64) NOT NULL,
                    expires_at DATETIME NOT NULL,
                    used_at DATETIME NULL,
                    created_at DATETIME DEFAULT CURRENT_TIMESTAMP
                );

                CREATE TABLE IF NOT EXISTS activity_logs (
                    id INTEGER PRIMARY KEY AUTOINCREMENT,
                    user_id INTEGER NULL,
                    username VARCHAR(80) NULL,
                    action VARCHAR(80) NOT NULL,
                    target_type VARCHAR(50) NULL,
                    target_id INTEGER NULL,
                    description TEXT NULL,
                    ip_address VARCHAR(45) NULL,
                    user_agent VARCHAR(255) NULL,
                    created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
                    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE SET NULL
                );

                CREATE TABLE IF NOT EXISTS site_settings (
                    setting_key VARCHAR(100) PRIMARY KEY,
                    setting_value TEXT NULL,
                    updated_at DATETIME DEFAULT CURRENT_TIMESTAMP
                );

                CREATE TABLE IF NOT EXISTS featured_banners (
                    id INTEGER PRIMARY KEY AUTOINCREMENT,
                    location_id INTEGER NOT NULL,
                    badge_text VARCHAR(80) DEFAULT 'Tempat Pilihan',
                    headline VARCHAR(200) NULL,
                    subheadline TEXT NULL,
                    custom_image_path VARCHAR(255) NULL,
                    sort_order INTEGER DEFAULT 0,
                    is_active INTEGER DEFAULT 1,
                    created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
                    FOREIGN KEY (location_id) REFERENCES locations(id) ON DELETE CASCADE
                );

                CREATE TABLE IF NOT EXISTS user_location_statuses (
                    id INTEGER PRIMARY KEY AUTOINCREMENT,
                    user_id INTEGER NOT NULL,
                    location_id INTEGER NOT NULL,
                    visit_status VARCHAR(20) NULL DEFAULT NULL CHECK(visit_status IS NULL OR visit_status IN ('wishlist', 'visited')),
                    is_favorite INTEGER NOT NULL DEFAULT 0,
                    is_recommended INTEGER NOT NULL DEFAULT 0,
                    visited_at DATE NULL DEFAULT NULL,
                    created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
                    updated_at DATETIME DEFAULT CURRENT_TIMESTAMP,
                    UNIQUE(user_id, location_id),
                    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
                    FOREIGN KEY (location_id) REFERENCES locations(id) ON DELETE CASCADE
                );
                CREATE INDEX IF NOT EXISTS idx_uls_location_rec ON user_location_statuses(location_id, is_recommended);
                CREATE INDEX IF NOT EXISTS idx_uls_user_visit ON user_location_statuses(user_id, visit_status);
                CREATE INDEX IF NOT EXISTS idx_uls_user_fav ON user_location_statuses(user_id, is_favorite);

                CREATE TABLE IF NOT EXISTS location_review_replies (
                    id INTEGER PRIMARY KEY AUTOINCREMENT,
                    review_id INTEGER NOT NULL,
                    parent_reply_id INTEGER NULL DEFAULT NULL,
                    user_id INTEGER NOT NULL,
                    comment TEXT NOT NULL,
                    created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
                    FOREIGN KEY (review_id) REFERENCES location_reviews(id) ON DELETE CASCADE,
                    FOREIGN KEY (parent_reply_id) REFERENCES location_review_replies(id) ON DELETE CASCADE,
                    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
                );
                CREATE INDEX IF NOT EXISTS idx_reply_review ON location_review_replies(review_id, created_at);

                CREATE TABLE IF NOT EXISTS notifications (
                    id INTEGER PRIMARY KEY AUTOINCREMENT,
                    user_id INTEGER NOT NULL,
                    actor_id INTEGER NULL,
                    type VARCHAR(20) NOT NULL CHECK(type IN ('review', 'reply', 'mention', 'like')),
                    location_id INTEGER NULL,
                    review_id INTEGER NULL,
                    reply_id INTEGER NULL,
                    message VARCHAR(255) NOT NULL,
                    is_read INTEGER NOT NULL DEFAULT 0,
                    created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
                    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
                    FOREIGN KEY (actor_id) REFERENCES users(id) ON DELETE SET NULL,
                    FOREIGN KEY (location_id) REFERENCES locations(id) ON DELETE CASCADE
                );
                CREATE INDEX IF NOT EXISTS idx_notif_user_read ON notifications(user_id, is_read, created_at);

                CREATE TABLE IF NOT EXISTS media_reports (
                    id INTEGER PRIMARY KEY AUTOINCREMENT,
                    media_id INTEGER NOT NULL,
                    location_id INTEGER NOT NULL,
                    reporter_id INTEGER NULL,
                    reason VARCHAR(30) NOT NULL DEFAULT 'copyright' CHECK(reason IN ('copyright', 'irrelevant', 'inappropriate', 'other')),
                    notes TEXT NULL,
                    status VARCHAR(20) NOT NULL DEFAULT 'pending' CHECK(status IN ('pending', 'resolved', 'dismissed')),
                    created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
                    FOREIGN KEY (media_id) REFERENCES location_media(id) ON DELETE CASCADE,
                    FOREIGN KEY (location_id) REFERENCES locations(id) ON DELETE CASCADE,
                    FOREIGN KEY (reporter_id) REFERENCES users(id) ON DELETE SET NULL
                );
                CREATE INDEX IF NOT EXISTS idx_media_report_status ON media_reports(status, created_at);
            ");

            // Upgrade SQLite location_media CHECK constraint to allow 'Video' if created with older schema
            $lmSql = (string)$pdo->query("SELECT sql FROM sqlite_master WHERE type='table' AND name='location_media'")->fetchColumn();
            if ($lmSql !== '' && !str_contains($lmSql, "'Video'")) {
                $pdo->exec("PRAGMA foreign_keys = OFF;");
                $pdo->exec("
                    CREATE TABLE location_media_new (
                        id INTEGER PRIMARY KEY AUTOINCREMENT,
                        location_id INTEGER NOT NULL,
                        media_type VARCHAR(20) NOT NULL CHECK(media_type IN ('Image', 'Video', 'TikTok', 'Instagram', 'YouTube', 'OtherLink')),
                        media_url VARCHAR(500) NOT NULL,
                        file_path VARCHAR(255),
                        created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
                        FOREIGN KEY (location_id) REFERENCES locations(id) ON DELETE CASCADE
                    );
                    INSERT INTO location_media_new (id, location_id, media_type, media_url, file_path, created_at)
                    SELECT id, location_id, media_type, media_url, file_path, created_at FROM location_media;
                    DROP TABLE location_media;
                    ALTER TABLE location_media_new RENAME TO location_media;
                ");
                $pdo->exec("PRAGMA foreign_keys = ON;");
            }
        } else {
            $pdo->exec("
                CREATE TABLE IF NOT EXISTS `location_reviews` (
                    `id` INT AUTO_INCREMENT PRIMARY KEY,
                    `location_id` INT NOT NULL,
                    `user_id` INT NOT NULL,
                    `rating` TINYINT NOT NULL,
                    `comment` TEXT NOT NULL,
                    `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
                    `updated_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
                    UNIQUE KEY `uniq_review_user_loc` (`location_id`, `user_id`),
                    FOREIGN KEY (`location_id`) REFERENCES `locations`(`id`) ON DELETE CASCADE,
                    FOREIGN KEY (`user_id`) REFERENCES `users`(`id`) ON DELETE CASCADE
                ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

                CREATE TABLE IF NOT EXISTS `location_likes` (
                    `id` INT AUTO_INCREMENT PRIMARY KEY,
                    `location_id` INT NOT NULL,
                    `user_id` INT NOT NULL,
                    `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
                    UNIQUE KEY `uniq_like_user_loc` (`location_id`, `user_id`),
                    FOREIGN KEY (`location_id`) REFERENCES `locations`(`id`) ON DELETE CASCADE,
                    FOREIGN KEY (`user_id`) REFERENCES `users`(`id`) ON DELETE CASCADE
                ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

                CREATE TABLE IF NOT EXISTS `remember_tokens` (
                    `id` INT AUTO_INCREMENT PRIMARY KEY,
                    `user_id` INT NOT NULL,
                    `selector` VARCHAR(32) NOT NULL UNIQUE,
                    `validator_hash` VARCHAR(64) NOT NULL,
                    `expires_at` DATETIME NOT NULL,
                    `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
                    FOREIGN KEY (`user_id`) REFERENCES `users`(`id`) ON DELETE CASCADE
                ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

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

                CREATE TABLE IF NOT EXISTS `site_settings` (
                    `setting_key` VARCHAR(100) PRIMARY KEY,
                    `setting_value` TEXT NULL,
                    `updated_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
                ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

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
            ");

            // Ensure MySQL ENUM includes 'Video'
            try {
                $pdo->exec("ALTER TABLE `location_media` MODIFY COLUMN `media_type` ENUM('Image', 'Video', 'TikTok', 'Instagram', 'YouTube', 'OtherLink') NOT NULL");
            } catch (PDOException $e) {
                // Ignore if already modified
            }

            $pdo->exec("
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
            ");
        }

        self::addMissingColumns($pdo, $driver, 'location_reviews', [
            'is_pinned' => $driver === 'mysql' ? 'TINYINT(1) NOT NULL DEFAULT 0' : 'INTEGER NOT NULL DEFAULT 0',
        ]);
        self::addMissingColumns($pdo, $driver, 'location_media', [
            'caption'     => $driver === 'mysql' ? 'VARCHAR(200) NULL DEFAULT NULL' : 'VARCHAR(200)',
            'uploaded_by' => $driver === 'mysql' ? 'INT NULL DEFAULT NULL' : 'INTEGER',
        ]);

        // Migrate legacy locations.visit_status -> user_location_statuses and drop old column safely
        self::migrateLegacyVisitStatus($pdo, $driver);
    }

    private static function migrateLegacyVisitStatus(PDO $pdo, string $driver): void
    {
        $hasVisitStatus = false;
        if ($driver === 'sqlite') {
            foreach ($pdo->query("PRAGMA table_info(locations)")->fetchAll() as $col) {
                if (strtolower($col['name']) === 'visit_status') {
                    $hasVisitStatus = true;
                    break;
                }
            }
        } else {
            foreach ($pdo->query("SHOW COLUMNS FROM `locations`")->fetchAll() as $col) {
                if (strtolower($col['Field']) === 'visit_status') {
                    $hasVisitStatus = true;
                    break;
                }
            }
        }

        if (!$hasVisitStatus) {
            return;
        }

        if ($driver === 'sqlite') {
            $pdo->exec("
                INSERT INTO user_location_statuses (user_id, location_id, visit_status, is_favorite, is_recommended, visited_at)
                SELECT
                    user_id,
                    id AS location_id,
                    CASE
                        WHEN visit_status = 'Wishlist' THEN 'wishlist'
                        WHEN visit_status IN ('Visited', 'Favorite') THEN 'visited'
                        ELSE NULL
                    END AS visit_status,
                    CASE WHEN visit_status = 'Favorite' THEN 1 ELSE 0 END AS is_favorite,
                    CASE WHEN visit_status = 'Favorite' THEN 1 ELSE 0 END AS is_recommended,
                    CASE WHEN visit_status IN ('Visited', 'Favorite') THEN DATE(created_at) ELSE NULL END AS visited_at
                FROM locations
                WHERE visit_status IS NOT NULL
                ON CONFLICT(user_id, location_id) DO UPDATE SET
                    visit_status = excluded.visit_status,
                    is_favorite = excluded.is_favorite,
                    is_recommended = excluded.is_recommended;
            ");

            // Rebuild locations table without visit_status (safe across all SQLite versions with CHECK constraints)
            $pdo->exec("PRAGMA foreign_keys = OFF;");
            $pdo->exec("
                CREATE TABLE locations_new (
                    id INTEGER PRIMARY KEY AUTOINCREMENT,
                    user_id INTEGER NOT NULL,
                    category_id INTEGER NOT NULL,
                    title VARCHAR(255) NOT NULL,
                    description TEXT,
                    personal_notes TEXT,
                    maps_url VARCHAR(500) NOT NULL,
                    latitude REAL,
                    longitude REAL,
                    google_rating REAL,
                    google_reviews_count INTEGER,
                    thumbnail_url VARCHAR(500),
                    header_image_url VARCHAR(500),
                    approval_status VARCHAR(20) DEFAULT 'Pending' CHECK(approval_status IN ('Pending', 'Published', 'Rejected')),
                    operational_status VARCHAR(30) NOT NULL DEFAULT 'active' CHECK(operational_status IN ('active', 'temporarily_closed', 'permanently_closed', 'needs_verification')),
                    is_editor_pick INTEGER NOT NULL DEFAULT 0,
                    created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
                    updated_at DATETIME DEFAULT CURRENT_TIMESTAMP,
                    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
                    FOREIGN KEY (category_id) REFERENCES categories(id) ON DELETE RESTRICT
                );
                INSERT INTO locations_new (
                    id, user_id, category_id, title, description, personal_notes,
                    maps_url, latitude, longitude, google_rating, google_reviews_count,
                    thumbnail_url, header_image_url, approval_status, operational_status,
                    is_editor_pick, created_at, updated_at
                )
                SELECT
                    id, user_id, category_id, title, description, personal_notes,
                    maps_url, latitude, longitude, google_rating, google_reviews_count,
                    thumbnail_url, header_image_url, approval_status,
                    COALESCE(operational_status, 'active'),
                    COALESCE(is_editor_pick, 0),
                    created_at, updated_at
                FROM locations;
                DROP TABLE locations;
                ALTER TABLE locations_new RENAME TO locations;
                CREATE INDEX IF NOT EXISTS idx_locations_operational ON locations(operational_status);
                CREATE INDEX IF NOT EXISTS idx_locations_approval_op ON locations(approval_status, operational_status);
            ");
            $pdo->exec("PRAGMA foreign_keys = ON;");
        } else {
            $pdo->exec("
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
            ");
            $pdo->exec("ALTER TABLE `locations` DROP COLUMN `visit_status`;");
            try {
                $pdo->exec("ALTER TABLE `locations` ADD INDEX `idx_operational_status` (`operational_status`), ADD INDEX `idx_approval_operational` (`approval_status`, `operational_status`);");
            } catch (PDOException $e) {
                // Ignore if indexes already exist
            }
        }
    }

    private static function addMissingColumns(PDO $pdo, string $driver, string $table, array $columns): void
    {
        $existing = [];
        if ($driver === 'sqlite') {
            $stmt = $pdo->query("PRAGMA table_info({$table})");
            foreach ($stmt->fetchAll() as $col) {
                $existing[] = strtolower($col['name']);
            }
        } else {
            $stmt = $pdo->query("SHOW COLUMNS FROM `{$table}`");
            foreach ($stmt->fetchAll() as $col) {
                $existing[] = strtolower($col['Field']);
            }
        }

        foreach ($columns as $name => $definition) {
            if (!in_array(strtolower($name), $existing, true)) {
                $pdo->exec("ALTER TABLE `{$table}` ADD COLUMN `{$name}` {$definition}");
            }
        }
    }
}
