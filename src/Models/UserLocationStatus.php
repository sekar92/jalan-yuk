<?php

namespace App\Models;

use App\Config\Database;

class UserLocationStatus
{
    public static function findForUser(int $userId, int $locationId): ?array
    {
        $pdo = Database::getConnection();
        $stmt = $pdo->prepare("
            SELECT * FROM user_location_statuses
            WHERE user_id = :uid AND location_id = :lid
            LIMIT 1
        ");
        $stmt->execute([':uid' => $userId, ':lid' => $locationId]);
        $row = $stmt->fetch();
        return $row ?: null;
    }

    /**
     * Atomically upserts personal status for (user_id, location_id) while enforcing:
     * - is_recommended = 1 requires visit_status = 'visited'
     * - removing 'visited' (changing to 'wishlist' or null) resets is_recommended = 0
     */
    public static function upsert(
        int $userId,
        int $locationId,
        ?string $visitStatus,
        int $isFavorite,
        int $isRecommended,
        ?string $visitedAt = null
    ): array {
        if ($visitStatus !== null && !in_array($visitStatus, ['wishlist', 'visited'], true)) {
            $visitStatus = null;
        }

        $isFavorite = $isFavorite ? 1 : 0;
        $isRecommended = $isRecommended ? 1 : 0;

        if ($isRecommended === 1 && $visitStatus !== 'visited') {
            $visitStatus = 'visited';
        }
        if ($visitStatus !== 'visited') {
            $isRecommended = 0;
            $visitedAt = null;
        } elseif ($visitedAt === null) {
            $visitedAt = date('Y-m-d');
        }

        $pdo = Database::getConnection();
        if (Database::isMySQL()) {
            $stmt = $pdo->prepare("
                INSERT INTO user_location_statuses (user_id, location_id, visit_status, is_favorite, is_recommended, visited_at)
                VALUES (:uid, :lid, :vs, :fav, :rec, :vat)
                ON DUPLICATE KEY UPDATE
                    visit_status = VALUES(visit_status),
                    is_favorite = VALUES(is_favorite),
                    is_recommended = VALUES(is_recommended),
                    visited_at = COALESCE(visited_at, VALUES(visited_at))
            ");
        } else {
            $stmt = $pdo->prepare("
                INSERT INTO user_location_statuses (user_id, location_id, visit_status, is_favorite, is_recommended, visited_at)
                VALUES (:uid, :lid, :vs, :fav, :rec, :vat)
                ON CONFLICT(user_id, location_id) DO UPDATE SET
                    visit_status = excluded.visit_status,
                    is_favorite = excluded.is_favorite,
                    is_recommended = excluded.is_recommended,
                    visited_at = COALESCE(user_location_statuses.visited_at, excluded.visited_at),
                    updated_at = CURRENT_TIMESTAMP
            ");
        }

        $stmt->execute([
            ':uid' => $userId,
            ':lid' => $locationId,
            ':vs'  => $visitStatus,
            ':fav' => $isFavorite,
            ':rec' => $isRecommended,
            ':vat' => $visitedAt,
        ]);

        return [
            'visit_status' => $visitStatus,
            'is_favorite' => $isFavorite,
            'is_recommended' => $isRecommended,
            'visited_at' => $visitedAt,
            'recommendation_count' => self::countRecommended($locationId),
        ];
    }

    /**
     * Applies a single toggle/action ('wishlist', 'visited', 'favorite', 'recommend').
     */
    public static function applyAction(int $userId, int $locationId, string $action): array
    {
        $current = self::findForUser($userId, $locationId);
        $visitStatus = $current['visit_status'] ?? null;
        $isFavorite = (int)($current['is_favorite'] ?? 0);
        $isRecommended = (int)($current['is_recommended'] ?? 0);
        $visitedAt = $current['visited_at'] ?? null;

        switch ($action) {
            case 'wishlist':
                $visitStatus = ($visitStatus === 'wishlist') ? null : 'wishlist';
                if ($visitStatus !== 'visited') {
                    $isRecommended = 0;
                    $visitedAt = null;
                }
                break;

            case 'visited':
                if ($visitStatus === 'visited') {
                    $visitStatus = null;
                    $isRecommended = 0;
                    $visitedAt = null;
                } else {
                    $visitStatus = 'visited';
                    $visitedAt = $visitedAt ?: date('Y-m-d');
                }
                break;

            case 'favorite':
                $isFavorite = $isFavorite === 1 ? 0 : 1;
                break;

            case 'recommend':
                if ($isRecommended === 1) {
                    $isRecommended = 0;
                } else {
                    $isRecommended = 1;
                    $visitStatus = 'visited';
                    $visitedAt = $visitedAt ?: date('Y-m-d');
                }
                break;
        }

        return self::upsert($userId, $locationId, $visitStatus, $isFavorite, $isRecommended, $visitedAt);
    }

    public static function countRecommended(int $locationId): int
    {
        $pdo = Database::getConnection();
        $stmt = $pdo->prepare("SELECT COUNT(*) FROM user_location_statuses WHERE location_id = :lid AND is_recommended = 1");
        $stmt->execute([':lid' => $locationId]);
        return (int)$stmt->fetchColumn();
    }
}
