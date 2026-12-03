<?php

namespace App\Models;

use App\Config\Database;
use PDO;

class Location
{
    private const BASE_SELECT = "
        SELECT 
            l.*,
            c.name AS category_name,
            c.slug AS category_slug,
            u.username AS author_name,
            u.full_name AS author_full_name,
            u.avatar_path AS author_avatar,
            u.role AS author_role,
            (SELECT media_url FROM location_media WHERE location_id = l.id AND media_type = 'Image' ORDER BY id DESC LIMIT 1) AS media_thumbnail_url,
            (SELECT file_path FROM location_media WHERE location_id = l.id AND media_type = 'Image' ORDER BY id DESC LIMIT 1) AS thumbnail_path,
            (SELECT COUNT(*) FROM location_media WHERE location_id = l.id) AS media_count,
            (SELECT COUNT(*) FROM location_likes WHERE location_id = l.id) AS like_count,
            (SELECT COALESCE(ROUND(AVG(rating), 1), 0) FROM location_reviews WHERE location_id = l.id) AS avg_rating,
            (SELECT COUNT(*) FROM location_reviews WHERE location_id = l.id) AS review_count
        FROM locations l
        JOIN categories c ON l.category_id = c.id
        JOIN users u ON l.user_id = u.id
    ";

    public static function resolveThumbnailSrc(array $loc): ?string
    {
        if (!empty($loc['header_image_url'])) {
            return $loc['header_image_url'];
        }
        if (!empty($loc['thumbnail_path'])) {
            return '/uploads/' . $loc['thumbnail_path'];
        }
        if (!empty($loc['media_thumbnail_url'])) {
            return $loc['media_thumbnail_url'];
        }
        if (!empty($loc['thumbnail_url'])) {
            return $loc['thumbnail_url'];
        }
        return null;
    }

    public static function allPublished(array $filters = []): array
    {
        $pdo = Database::getConnection();
        $isMySQL = Database::isMySQL();

        $sql = self::BASE_SELECT . " WHERE l.approval_status = 'Published'";
        $params = [];

        if (!empty($filters['category_id'])) {
            $sql .= " AND l.category_id = :category_id";
            $params[':category_id'] = (int)$filters['category_id'];
        }

        if (!empty($filters['visit_status'])) {
            $sql .= " AND l.visit_status = :visit_status";
            $params[':visit_status'] = $filters['visit_status'];
        }

        if (!empty($filters['search'])) {
            $search = trim($filters['search']);
            if ($isMySQL) {
                $sql .= " AND MATCH(l.title, l.description, l.personal_notes) AGAINST(:search_fts IN BOOLEAN MODE)";
                $tokens = preg_split('/\s+/', $search);
                $ftsQuery = implode(' ', array_map(fn($t) => '+' . $t . '*', $tokens));
                $params[':search_fts'] = $ftsQuery;
            } else {
                $sql .= " AND (l.title LIKE :search_like1 OR l.description LIKE :search_like2 OR l.personal_notes LIKE :search_like3)";
                $like = '%' . $search . '%';
                $params[':search_like1'] = $like;
                $params[':search_like2'] = $like;
                $params[':search_like3'] = $like;
            }
        }

        $sql .= " ORDER BY l.created_at DESC";

        $stmt = $pdo->prepare($sql);
        $stmt->execute($params);
        return $stmt->fetchAll();
    }

    /**
     * Category leaderboard sorted by likes & star rating.
     */
    public static function getRankedByCategory(int $categoryId, string $sort = 'popular'): array
    {
        $pdo = Database::getConnection();

        $orderClause = match ($sort) {
            'rating' => "ORDER BY avg_rating DESC, review_count DESC, like_count DESC, l.created_at DESC",
            'likes'  => "ORDER BY like_count DESC, avg_rating DESC, review_count DESC, l.created_at DESC",
            'latest' => "ORDER BY l.created_at DESC",
            default  => "ORDER BY (like_count * 2 + avg_rating * 3 + review_count) DESC, like_count DESC, avg_rating DESC, l.created_at DESC",
        };

        $sql = self::BASE_SELECT . " WHERE l.approval_status = 'Published' AND l.category_id = :cat_id " . $orderClause;
        $stmt = $pdo->prepare($sql);
        $stmt->execute([':cat_id' => $categoryId]);
        return $stmt->fetchAll();
    }

    public static function findWithDetails(int $id): ?array
    {
        $pdo = Database::getConnection();
        $stmt = $pdo->prepare(self::BASE_SELECT . " WHERE l.id = :id");
        $stmt->execute([':id' => $id]);
        $location = $stmt->fetch();

        if (!$location) {
            return null;
        }

        $stmtMedia = $pdo->prepare("SELECT * FROM location_media WHERE location_id = :loc_id ORDER BY id ASC");
        $stmtMedia->execute([':loc_id' => $id]);
        $location['media'] = $stmtMedia->fetchAll();

        return $location;
    }

    public static function getByUser(int $userId): array
    {
        $pdo = Database::getConnection();
        $stmt = $pdo->prepare(self::BASE_SELECT . " WHERE l.user_id = :user_id ORDER BY l.created_at DESC");
        $stmt->execute([':user_id' => $userId]);
        return $stmt->fetchAll();
    }

    /**
     * Published locations curated by a user, ordered by popularity (likes + rating).
     */
    public static function getPublishedByUser(int $userId): array
    {
        $pdo = Database::getConnection();
        $stmt = $pdo->prepare(
            self::BASE_SELECT . " WHERE l.user_id = :user_id AND l.approval_status = 'Published'
            ORDER BY (like_count * 2 + avg_rating * 3 + review_count) DESC, like_count DESC, avg_rating DESC, l.created_at DESC"
        );
        $stmt->execute([':user_id' => $userId]);
        return $stmt->fetchAll();
    }

    public static function getPendingList(): array
    {
        $pdo = Database::getConnection();
        $stmt = $pdo->query(self::BASE_SELECT . " WHERE l.approval_status = 'Pending' ORDER BY l.created_at ASC");
        return $stmt->fetchAll();
    }

    public static function allForModeration(): array
    {
        $pdo = Database::getConnection();
        $stmt = $pdo->query(
            self::BASE_SELECT . " ORDER BY 
                CASE l.approval_status 
                    WHEN 'Pending' THEN 1 
                    WHEN 'Rejected' THEN 2 
                    WHEN 'Published' THEN 3 
                END,
                l.created_at DESC"
        );
        return $stmt->fetchAll();
    }

    public static function create(array $data): int
    {
        $pdo = Database::getConnection();
        $stmt = $pdo->prepare("
            INSERT INTO locations (
                user_id, category_id, title, description, personal_notes,
                maps_url, latitude, longitude, google_rating, google_reviews_count,
                thumbnail_url, visit_status, approval_status
            ) VALUES (
                :user_id, :category_id, :title, :description, :personal_notes,
                :maps_url, :latitude, :longitude, :google_rating, :google_reviews_count,
                :thumbnail_url, :visit_status, :approval_status
            )
        ");
        $stmt->execute([
            ':user_id' => $data['user_id'],
            ':category_id' => $data['category_id'],
            ':title' => $data['title'],
            ':description' => $data['description'] ?? null,
            ':personal_notes' => $data['personal_notes'] ?? null,
            ':maps_url' => $data['maps_url'],
            ':latitude' => $data['latitude'] ?? null,
            ':longitude' => $data['longitude'] ?? null,
            ':google_rating' => $data['google_rating'] ?? null,
            ':google_reviews_count' => $data['google_reviews_count'] ?? null,
            ':thumbnail_url' => $data['thumbnail_url'] ?? null,
            ':visit_status' => $data['visit_status'] ?? 'Wishlist',
            ':approval_status' => $data['approval_status'] ?? 'Pending',
        ]);
        return (int)$pdo->lastInsertId();
    }

    public static function update(int $id, array $data): bool
    {
        $pdo = Database::getConnection();
        $fields = [
            'category_id = :category_id',
            'title = :title',
            'description = :description',
            'personal_notes = :personal_notes',
            'maps_url = :maps_url',
            'latitude = :latitude',
            'longitude = :longitude',
            'visit_status = :visit_status'
        ];

        $params = [
            ':id' => $id,
            ':category_id' => $data['category_id'],
            ':title' => $data['title'],
            ':description' => $data['description'] ?? null,
            ':personal_notes' => $data['personal_notes'] ?? null,
            ':maps_url' => $data['maps_url'],
            ':latitude' => $data['latitude'] ?? null,
            ':longitude' => $data['longitude'] ?? null,
            ':visit_status' => $data['visit_status'] ?? 'Wishlist',
        ];

        if (array_key_exists('google_rating', $data)) {
            $fields[] = 'google_rating = :google_rating';
            $params[':google_rating'] = $data['google_rating'];
        }
        if (array_key_exists('google_reviews_count', $data)) {
            $fields[] = 'google_reviews_count = :google_reviews_count';
            $params[':google_reviews_count'] = $data['google_reviews_count'];
        }
        if (array_key_exists('thumbnail_url', $data)) {
            $fields[] = 'thumbnail_url = :thumbnail_url';
            $params[':thumbnail_url'] = $data['thumbnail_url'];
        }
        if (array_key_exists('header_image_url', $data)) {
            $fields[] = 'header_image_url = :header_image_url';
            $params[':header_image_url'] = $data['header_image_url'];
        }
        if (isset($data['approval_status'])) {
            $fields[] = 'approval_status = :approval_status';
            $params[':approval_status'] = $data['approval_status'];
        }

        $sql = "UPDATE locations SET " . implode(', ', $fields) . " WHERE id = :id";
        $stmt = $pdo->prepare($sql);
        return $stmt->execute($params);
    }

    public static function updateApprovalStatus(int $id, string $status): bool
    {
        $pdo = Database::getConnection();
        $stmt = $pdo->prepare("UPDATE locations SET approval_status = :status WHERE id = :id");
        return $stmt->execute([':status' => $status, ':id' => $id]);
    }

    public static function delete(int $id): bool
    {
        $pdo = Database::getConnection();
        $stmt = $pdo->prepare("DELETE FROM locations WHERE id = :id");
        return $stmt->execute([':id' => $id]);
    }
}
