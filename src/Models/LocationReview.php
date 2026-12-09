<?php

namespace App\Models;

use App\Config\Database;

class LocationReview
{
    public static function getByLocation(int $locationId): array
    {
        $pdo = Database::getConnection();
        $stmt = $pdo->prepare("
            SELECT r.*, u.username, u.full_name, u.avatar_path, u.role
            FROM location_reviews r
            JOIN users u ON r.user_id = u.id
            WHERE r.location_id = :loc_id
            ORDER BY r.is_pinned DESC, r.updated_at DESC, r.id DESC
        ");
        $stmt->execute([':loc_id' => $locationId]);
        return $stmt->fetchAll();
    }

    public static function getUserReview(int $locationId, int $userId): ?array
    {
        $pdo = Database::getConnection();
        $stmt = $pdo->prepare("SELECT * FROM location_reviews WHERE location_id = :loc_id AND user_id = :uid LIMIT 1");
        $stmt->execute([':loc_id' => $locationId, ':uid' => $userId]);
        $row = $stmt->fetch();
        return $row ?: null;
    }

    public static function getSummary(int $locationId): array
    {
        $pdo = Database::getConnection();
        $stmt = $pdo->prepare("
            SELECT COALESCE(ROUND(AVG(rating), 1), 0) AS avg_rating, COUNT(*) AS review_count
            FROM location_reviews
            WHERE location_id = :loc_id
        ");
        $stmt->execute([':loc_id' => $locationId]);
        $row = $stmt->fetch();
        return [
            'avg_rating' => (float)($row['avg_rating'] ?? 0),
            'review_count' => (int)($row['review_count'] ?? 0),
        ];
    }

    public static function upsert(int $locationId, int $userId, int $rating, string $comment): int
    {
        $rating = max(1, min(5, $rating));
        $pdo = Database::getConnection();

        $existing = self::getUserReview($locationId, $userId);
        if ($existing) {
            $stmt = $pdo->prepare("
                UPDATE location_reviews
                SET rating = :rating, comment = :comment, updated_at = CURRENT_TIMESTAMP
                WHERE id = :id
            ");
            $stmt->execute([
                ':rating' => $rating,
                ':comment' => $comment,
                ':id' => $existing['id'],
            ]);
            return (int)$existing['id'];
        }

        $stmt = $pdo->prepare("
            INSERT INTO location_reviews (location_id, user_id, rating, comment)
            VALUES (:loc_id, :uid, :rating, :comment)
        ");
        $stmt->execute([
            ':loc_id' => $locationId,
            ':uid' => $userId,
            ':rating' => $rating,
            ':comment' => $comment,
        ]);
        return (int)$pdo->lastInsertId();
    }

    public static function find(int $reviewId): ?array
    {
        $pdo = Database::getConnection();
        $stmt = $pdo->prepare("SELECT * FROM location_reviews WHERE id = :id LIMIT 1");
        $stmt->execute([':id' => $reviewId]);
        $row = $stmt->fetch();
        return $row ?: null;
    }

    public static function delete(int $reviewId): bool
    {
        $pdo = Database::getConnection();
        $stmt = $pdo->prepare("DELETE FROM location_reviews WHERE id = :id");
        return $stmt->execute([':id' => $reviewId]);
    }

    public static function togglePin(int $reviewId): bool
    {
        $pdo = Database::getConnection();
        $stmt = $pdo->prepare("UPDATE location_reviews SET is_pinned = CASE WHEN is_pinned = 1 THEN 0 ELSE 1 END WHERE id = :id");
        return $stmt->execute([':id' => $reviewId]);
    }

    public static function createReply(int $reviewId, int $userId, string $comment, ?int $parentReplyId = null): int
    {
        $pdo = Database::getConnection();
        $stmt = $pdo->prepare("
            INSERT INTO location_review_replies (review_id, parent_reply_id, user_id, comment)
            VALUES (:review_id, :parent_reply_id, :user_id, :comment)
        ");
        $stmt->execute([
            ':review_id' => $reviewId,
            ':parent_reply_id' => $parentReplyId,
            ':user_id' => $userId,
            ':comment' => $comment,
        ]);
        return (int)$pdo->lastInsertId();
    }

    public static function findReply(int $replyId): ?array
    {
        $pdo = Database::getConnection();
        $stmt = $pdo->prepare("
            SELECT rp.*, r.location_id, r.user_id AS review_author_id, u.username AS author_username
            FROM location_review_replies rp
            JOIN location_reviews r ON rp.review_id = r.id
            JOIN users u ON rp.user_id = u.id
            WHERE rp.id = :id
            LIMIT 1
        ");
        $stmt->execute([':id' => $replyId]);
        $row = $stmt->fetch();
        return $row ?: null;
    }

    public static function deleteReply(int $replyId): bool
    {
        $pdo = Database::getConnection();
        $stmt = $pdo->prepare("DELETE FROM location_review_replies WHERE id = :id");
        return $stmt->execute([':id' => $replyId]);
    }

    /**
     * Returns replies for all reviews on a location, grouped by review_id.
     *
     * @return array<int, array>
     */
    public static function getRepliesGroupedByReview(int $locationId): array
    {
        $pdo = Database::getConnection();
        $stmt = $pdo->prepare("
            SELECT rp.*,
                   u.username, u.full_name, u.avatar_path, u.role,
                   pu.username AS parent_username
            FROM location_review_replies rp
            JOIN location_reviews r ON rp.review_id = r.id
            JOIN users u ON rp.user_id = u.id
            LEFT JOIN location_review_replies prp ON rp.parent_reply_id = prp.id
            LEFT JOIN users pu ON prp.user_id = pu.id
            WHERE r.location_id = :loc_id
            ORDER BY rp.created_at ASC, rp.id ASC
        ");
        $stmt->execute([':loc_id' => $locationId]);

        $grouped = [];
        foreach ($stmt->fetchAll() as $row) {
            $grouped[(int)$row['review_id']][] = $row;
        }
        return $grouped;
    }
}
