<?php

namespace App\Models;

use App\Config\Database;

class FeaturedBanner
{
    public static function all(): array
    {
        $pdo = Database::getConnection();
        $stmt = $pdo->query("
            SELECT
                b.*,
                l.title AS location_title,
                l.description AS location_description,
                l.approval_status,
                l.operational_status,
                l.is_editor_pick,
                l.google_rating,
                l.thumbnail_url AS location_thumbnail_url,
                c.name AS category_name,
                c.slug AS category_slug,
                (SELECT file_path FROM location_media WHERE location_id = l.id AND media_type = 'Image' ORDER BY id DESC LIMIT 1) AS location_image_path,
                (SELECT COUNT(*) FROM location_likes WHERE location_id = l.id) AS like_count,
                (SELECT COALESCE(ROUND(AVG(rating), 1), 0) FROM location_reviews WHERE location_id = l.id) AS avg_rating
            FROM featured_banners b
            JOIN locations l ON b.location_id = l.id
            JOIN categories c ON l.category_id = c.id
            ORDER BY b.sort_order ASC, b.id DESC
        ");
        return $stmt->fetchAll();
    }

    public static function allActive(): array
    {
        $pdo = Database::getConnection();
        $stmt = $pdo->query("
            SELECT
                b.*,
                l.title AS location_title,
                l.description AS location_description,
                l.operational_status,
                l.is_editor_pick,
                l.google_rating,
                l.thumbnail_url AS location_thumbnail_url,
                c.name AS category_name,
                c.slug AS category_slug,
                (SELECT file_path FROM location_media WHERE location_id = l.id AND media_type = 'Image' ORDER BY id DESC LIMIT 1) AS location_image_path,
                (SELECT COUNT(*) FROM location_likes WHERE location_id = l.id) AS like_count,
                (SELECT COALESCE(ROUND(AVG(rating), 1), 0) FROM location_reviews WHERE location_id = l.id) AS avg_rating
            FROM featured_banners b
            JOIN locations l ON b.location_id = l.id
            JOIN categories c ON l.category_id = c.id
            WHERE b.is_active = 1 AND l.approval_status = 'Published'
            ORDER BY b.sort_order ASC, b.id DESC
        ");
        return $stmt->fetchAll();
    }

    public static function resolveBannerImage(array $banner): ?string
    {
        if (!empty($banner['custom_image_path'])) {
            return '/uploads/banners/' . $banner['custom_image_path'];
        }
        if (!empty($banner['location_image_path'])) {
            return '/uploads/' . $banner['location_image_path'];
        }
        if (!empty($banner['location_thumbnail_url'])) {
            return $banner['location_thumbnail_url'];
        }
        return null;
    }

    public static function create(array $data): int
    {
        $pdo = Database::getConnection();
        $stmt = $pdo->prepare("
            INSERT INTO featured_banners (location_id, badge_text, headline, subheadline, custom_image_path, sort_order, is_active)
            VALUES (:location_id, :badge_text, :headline, :subheadline, :custom_image_path, :sort_order, :is_active)
        ");
        $stmt->execute([
            ':location_id' => (int)$data['location_id'],
            ':badge_text' => $data['badge_text'] ?: 'Tempat Pilihan',
            ':headline' => $data['headline'] ?: null,
            ':subheadline' => $data['subheadline'] ?: null,
            ':custom_image_path' => $data['custom_image_path'] ?: null,
            ':sort_order' => (int)($data['sort_order'] ?? 0),
            ':is_active' => !empty($data['is_active']) ? 1 : 0,
        ]);
        return (int)$pdo->lastInsertId();
    }

    public static function toggleActive(int $id): bool
    {
        $pdo = Database::getConnection();
        $stmt = $pdo->prepare("UPDATE featured_banners SET is_active = CASE WHEN is_active = 1 THEN 0 ELSE 1 END WHERE id = :id");
        return $stmt->execute([':id' => $id]);
    }

    public static function delete(int $id): bool
    {
        $pdo = Database::getConnection();
        $stmt = $pdo->prepare("SELECT custom_image_path FROM featured_banners WHERE id = :id");
        $stmt->execute([':id' => $id]);
        $row = $stmt->fetch();
        if ($row && !empty($row['custom_image_path'])) {
            $full = dirname(__DIR__, 2) . '/public/uploads/banners/' . $row['custom_image_path'];
            if (file_exists($full)) {
                @unlink($full);
            }
        }
        $del = $pdo->prepare("DELETE FROM featured_banners WHERE id = :id");
        return $del->execute([':id' => $id]);
    }
}
