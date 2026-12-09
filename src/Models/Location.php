<?php

namespace App\Models;

use App\Config\Database;
use App\Helpers\Auth;
use PDO;

class Location
{
    public const OPERATIONAL_STATUSES = [
        'active' => 'Aktif / Buka',
        'temporarily_closed' => 'Tutup Sementara',
        'permanently_closed' => 'Tutup Permanen',
        'needs_verification' => 'Perlu Verifikasi Tutup',
    ];

    private static function buildBaseSelect(): string
    {
        return "
            SELECT 
                l.*,
                c.name AS category_name,
                c.slug AS category_slug,
                u.username AS author_name,
                u.full_name AS author_full_name,
                u.avatar_path AS author_avatar,
                u.role AS author_role,
                uls.visit_status AS my_visit_status,
                COALESCE(uls.is_favorite, 0) AS my_is_favorite,
                COALESCE(uls.is_recommended, 0) AS my_is_recommended,
                uls.visited_at AS my_visited_at,
                COALESCE(rec.total_recommendations, 0) AS recommendation_count,
                (SELECT media_url FROM location_media WHERE location_id = l.id AND media_type = 'Image' ORDER BY id DESC LIMIT 1) AS media_thumbnail_url,
                (SELECT file_path FROM location_media WHERE location_id = l.id AND media_type = 'Image' ORDER BY id DESC LIMIT 1) AS thumbnail_path,
                (SELECT COUNT(*) FROM location_media WHERE location_id = l.id) AS media_count,
                (SELECT COUNT(*) FROM location_likes WHERE location_id = l.id) AS like_count,
                (SELECT COALESCE(ROUND(AVG(rating), 1), 0) FROM location_reviews WHERE location_id = l.id) AS avg_rating,
                (SELECT COUNT(*) FROM location_reviews WHERE location_id = l.id) AS review_count
            FROM locations l
            JOIN categories c ON l.category_id = c.id
            JOIN users u ON l.user_id = u.id
            LEFT JOIN user_location_statuses uls ON uls.location_id = l.id AND uls.user_id = :viewer_uid
            LEFT JOIN (
                SELECT location_id, COUNT(*) AS total_recommendations
                FROM user_location_statuses
                WHERE is_recommended = 1
                GROUP BY location_id
            ) rec ON rec.location_id = l.id
        ";
    }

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

    public static function allPublished(array $filters = [], ?int $viewerUserId = null): array
    {
        $pdo = Database::getConnection();
        $isMySQL = Database::isMySQL();
        $viewerUid = $viewerUserId ?? (Auth::id() ?? 0);

        $sql = self::buildBaseSelect() . " WHERE l.approval_status = 'Published'";
        $params = [':viewer_uid' => (int)$viewerUid];

        if (!empty($filters['category_id'])) {
            $sql .= " AND l.category_id = :category_id";
            $params[':category_id'] = (int)$filters['category_id'];
        }

        if (!empty($filters['operational_status']) && array_key_exists($filters['operational_status'], self::OPERATIONAL_STATUSES)) {
            $sql .= " AND l.operational_status = :operational_status";
            $params[':operational_status'] = $filters['operational_status'];
        } elseif (empty($filters['show_closed'])) {
            $sql .= " AND l.operational_status != 'permanently_closed'";
        }

        if (!empty($filters['editor_pick'])) {
            $sql .= " AND l.is_editor_pick = 1";
        }

        if (!empty($filters['my_status']) && $viewerUid > 0) {
            if ($filters['my_status'] === 'wishlist') {
                $sql .= " AND uls.visit_status = 'wishlist'";
            } elseif ($filters['my_status'] === 'visited') {
                $sql .= " AND uls.visit_status = 'visited'";
            } elseif ($filters['my_status'] === 'favorite') {
                $sql .= " AND uls.is_favorite = 1";
            } elseif ($filters['my_status'] === 'recommended') {
                $sql .= " AND uls.is_recommended = 1";
            }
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

        $sort = $filters['sort'] ?? 'default';
        if ($sort === 'recommended') {
            $sql .= " ORDER BY (l.operational_status = 'permanently_closed') ASC, recommendation_count DESC, l.is_editor_pick DESC, l.created_at DESC";
        } elseif ($sort === 'latest') {
            $sql .= " ORDER BY (l.operational_status = 'permanently_closed') ASC, l.created_at DESC";
        } else {
            $sql .= " ORDER BY (l.operational_status = 'permanently_closed') ASC, l.is_editor_pick DESC, recommendation_count DESC, l.created_at DESC";
        }

        $stmt = $pdo->prepare($sql);
        $stmt->execute($params);
        return $stmt->fetchAll();
    }

    /**
     * Category leaderboard sorted by likes, recommendations & star rating.
     */
    public static function getRankedByCategory(int $categoryId, string $sort = 'popular', ?int $viewerUserId = null): array
    {
        $pdo = Database::getConnection();
        $viewerUid = $viewerUserId ?? (Auth::id() ?? 0);

        $orderClause = match ($sort) {
            'rating' => "ORDER BY (l.operational_status = 'permanently_closed') ASC, avg_rating DESC, review_count DESC, recommendation_count DESC, like_count DESC, l.created_at DESC",
            'likes'  => "ORDER BY (l.operational_status = 'permanently_closed') ASC, like_count DESC, recommendation_count DESC, avg_rating DESC, review_count DESC, l.created_at DESC",
            'latest' => "ORDER BY (l.operational_status = 'permanently_closed') ASC, l.created_at DESC",
            default  => "ORDER BY (l.operational_status = 'permanently_closed') ASC, l.is_editor_pick DESC, (like_count * 2 + recommendation_count * 3 + avg_rating * 3 + review_count) DESC, like_count DESC, avg_rating DESC, l.created_at DESC",
        };

        $sql = self::buildBaseSelect() . " WHERE l.approval_status = 'Published' AND l.category_id = :cat_id " . $orderClause;
        $stmt = $pdo->prepare($sql);
        $stmt->execute([':cat_id' => $categoryId, ':viewer_uid' => (int)$viewerUid]);
        return $stmt->fetchAll();
    }

    public static function findWithDetails(int $id, ?int $viewerUserId = null): ?array
    {
        $pdo = Database::getConnection();
        $viewerUid = $viewerUserId ?? (Auth::id() ?? 0);
        $stmt = $pdo->prepare(self::buildBaseSelect() . " WHERE l.id = :id");
        $stmt->execute([':id' => $id, ':viewer_uid' => (int)$viewerUid]);
        $location = $stmt->fetch();

        if (!$location) {
            return null;
        }

        $stmtMedia = $pdo->prepare("SELECT * FROM location_media WHERE location_id = :loc_id ORDER BY id ASC");
        $stmtMedia->execute([':loc_id' => $id]);
        $location['media'] = $stmtMedia->fetchAll();

        return $location;
    }

    public static function getByUser(int $userId, ?int $viewerUserId = null): array
    {
        $pdo = Database::getConnection();
        $viewerUid = $viewerUserId ?? $userId;
        $stmt = $pdo->prepare(self::buildBaseSelect() . " WHERE l.user_id = :user_id ORDER BY l.created_at DESC");
        $stmt->execute([':user_id' => $userId, ':viewer_uid' => (int)$viewerUid]);
        return $stmt->fetchAll();
    }

    /**
     * Published locations curated by a user, ordered by popularity (likes + rating + recommendations).
     */
    public static function getPublishedByUser(int $userId, ?int $viewerUserId = null): array
    {
        $pdo = Database::getConnection();
        $viewerUid = $viewerUserId ?? (Auth::id() ?? 0);
        $stmt = $pdo->prepare(
            self::buildBaseSelect() . " WHERE l.user_id = :user_id AND l.approval_status = 'Published'
            ORDER BY (like_count * 2 + recommendation_count * 3 + avg_rating * 3 + review_count) DESC, like_count DESC, avg_rating DESC, l.created_at DESC"
        );
        $stmt->execute([':user_id' => $userId, ':viewer_uid' => (int)$viewerUid]);
        return $stmt->fetchAll();
    }

    /**
     * Published locations marked by a user in user_location_statuses (including places added by other users).
     */
    public static function getSavedByUser(int $targetUserId, string $type = 'all', ?int $viewerUserId = null): array
    {
        $pdo = Database::getConnection();
        $viewerUid = $viewerUserId ?? (Auth::id() ?? 0);

        $whereExtra = match ($type) {
            'wishlist' => "AND t_uls.visit_status = 'wishlist'",
            'visited'  => "AND t_uls.visit_status = 'visited'",
            'favorite' => "AND t_uls.is_favorite = 1",
            default    => "AND (t_uls.visit_status IS NOT NULL OR t_uls.is_favorite = 1 OR t_uls.is_recommended = 1)",
        };

        $sql = "
            SELECT
                l.*,
                c.name AS category_name,
                c.slug AS category_slug,
                u.username AS author_name,
                u.full_name AS author_full_name,
                u.avatar_path AS author_avatar,
                u.role AS author_role,
                uls.visit_status AS my_visit_status,
                COALESCE(uls.is_favorite, 0) AS my_is_favorite,
                COALESCE(uls.is_recommended, 0) AS my_is_recommended,
                uls.visited_at AS my_visited_at,
                COALESCE(rec.total_recommendations, 0) AS recommendation_count,
                (SELECT media_url FROM location_media WHERE location_id = l.id AND media_type = 'Image' ORDER BY id DESC LIMIT 1) AS media_thumbnail_url,
                (SELECT file_path FROM location_media WHERE location_id = l.id AND media_type = 'Image' ORDER BY id DESC LIMIT 1) AS thumbnail_path,
                (SELECT COUNT(*) FROM location_media WHERE location_id = l.id) AS media_count,
                (SELECT COUNT(*) FROM location_likes WHERE location_id = l.id) AS like_count,
                (SELECT COALESCE(ROUND(AVG(rating), 1), 0) FROM location_reviews WHERE location_id = l.id) AS avg_rating,
                (SELECT COUNT(*) FROM location_reviews WHERE location_id = l.id) AS review_count,
                t_uls.visit_status AS target_visit_status,
                t_uls.is_favorite AS target_is_favorite,
                t_uls.is_recommended AS target_is_recommended,
                t_uls.updated_at AS status_updated_at
            FROM user_location_statuses t_uls
            JOIN locations l ON l.id = t_uls.location_id
            JOIN categories c ON l.category_id = c.id
            JOIN users u ON l.user_id = u.id
            LEFT JOIN user_location_statuses uls ON uls.location_id = l.id AND uls.user_id = :viewer_uid
            LEFT JOIN (
                SELECT location_id, COUNT(*) AS total_recommendations
                FROM user_location_statuses
                WHERE is_recommended = 1
                GROUP BY location_id
            ) rec ON rec.location_id = l.id
            WHERE t_uls.user_id = :target_uid
              AND l.approval_status = 'Published'
              {$whereExtra}
            ORDER BY t_uls.updated_at DESC, l.created_at DESC
        ";

        $stmt = $pdo->prepare($sql);
        $stmt->execute([
            ':target_uid' => $targetUserId,
            ':viewer_uid' => (int)$viewerUid,
        ]);
        return $stmt->fetchAll();
    }

    public static function getPendingList(?int $viewerUserId = null): array
    {
        $pdo = Database::getConnection();
        $viewerUid = $viewerUserId ?? (Auth::id() ?? 0);
        $stmt = $pdo->prepare(self::buildBaseSelect() . " WHERE l.approval_status = 'Pending' ORDER BY l.created_at ASC");
        $stmt->execute([':viewer_uid' => (int)$viewerUid]);
        return $stmt->fetchAll();
    }

    public static function getNeedsVerificationList(?int $viewerUserId = null): array
    {
        $pdo = Database::getConnection();
        $viewerUid = $viewerUserId ?? (Auth::id() ?? 0);
        $stmt = $pdo->prepare(self::buildBaseSelect() . " WHERE l.operational_status = 'needs_verification' ORDER BY l.updated_at DESC");
        $stmt->execute([':viewer_uid' => (int)$viewerUid]);
        return $stmt->fetchAll();
    }

    public static function allForModeration(?int $viewerUserId = null): array
    {
        $pdo = Database::getConnection();
        $viewerUid = $viewerUserId ?? (Auth::id() ?? 0);
        $stmt = $pdo->prepare(
            self::buildBaseSelect() . " ORDER BY 
                CASE l.operational_status WHEN 'needs_verification' THEN 0 ELSE 1 END,
                CASE l.approval_status 
                    WHEN 'Pending' THEN 1 
                    WHEN 'Rejected' THEN 2 
                    WHEN 'Published' THEN 3 
                END,
                l.created_at DESC"
        );
        $stmt->execute([':viewer_uid' => (int)$viewerUid]);
        return $stmt->fetchAll();
    }

    public static function create(array $data): int
    {
        $pdo = Database::getConnection();
        $stmt = $pdo->prepare("
            INSERT INTO locations (
                user_id, category_id, title, description, personal_notes,
                maps_url, latitude, longitude, google_rating, google_reviews_count,
                thumbnail_url, approval_status, operational_status, is_editor_pick
            ) VALUES (
                :user_id, :category_id, :title, :description, :personal_notes,
                :maps_url, :latitude, :longitude, :google_rating, :google_reviews_count,
                :thumbnail_url, :approval_status, :operational_status, :is_editor_pick
            )
        ");
        $opStatus = $data['operational_status'] ?? 'active';
        if (!array_key_exists($opStatus, self::OPERATIONAL_STATUSES)) {
            $opStatus = 'active';
        }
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
            ':approval_status' => $data['approval_status'] ?? 'Pending',
            ':operational_status' => $opStatus,
            ':is_editor_pick' => !empty($data['is_editor_pick']) ? 1 : 0,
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
        if (isset($data['operational_status']) && array_key_exists($data['operational_status'], self::OPERATIONAL_STATUSES)) {
            $fields[] = 'operational_status = :operational_status';
            $params[':operational_status'] = $data['operational_status'];
        }
        if (array_key_exists('is_editor_pick', $data)) {
            $fields[] = 'is_editor_pick = :is_editor_pick';
            $params[':is_editor_pick'] = !empty($data['is_editor_pick']) ? 1 : 0;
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

    public static function updateOperationalStatus(int $id, string $status): bool
    {
        if (!array_key_exists($status, self::OPERATIONAL_STATUSES)) {
            return false;
        }
        $pdo = Database::getConnection();
        $stmt = $pdo->prepare("UPDATE locations SET operational_status = :status WHERE id = :id");
        return $stmt->execute([':status' => $status, ':id' => $id]);
    }

    public static function updateEditorPick(int $id, bool $isEditorPick): bool
    {
        $pdo = Database::getConnection();
        $stmt = $pdo->prepare("UPDATE locations SET is_editor_pick = :pick WHERE id = :id");
        return $stmt->execute([':pick' => $isEditorPick ? 1 : 0, ':id' => $id]);
    }

    public static function delete(int $id): bool
    {
        $pdo = Database::getConnection();
        $stmt = $pdo->prepare("DELETE FROM locations WHERE id = :id");
        return $stmt->execute([':id' => $id]);
    }
}
