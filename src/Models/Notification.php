<?php

namespace App\Models;

use App\Config\Database;
use App\Helpers\MentionHelper;

class Notification
{
    public static function create(array $data): ?int
    {
        $userId = (int)($data['user_id'] ?? 0);
        $actorId = isset($data['actor_id']) ? (int)$data['actor_id'] : null;

        // Never notify user about their own action
        if ($userId <= 0 || ($actorId !== null && $userId === $actorId)) {
            return null;
        }

        $pdo = Database::getConnection();
        $stmt = $pdo->prepare("
            INSERT INTO notifications (user_id, actor_id, type, location_id, review_id, reply_id, message)
            VALUES (:user_id, :actor_id, :type, :location_id, :review_id, :reply_id, :message)
        ");
        $stmt->execute([
            ':user_id' => $userId,
            ':actor_id' => $actorId,
            ':type' => $data['type'],
            ':location_id' => isset($data['location_id']) ? (int)$data['location_id'] : null,
            ':review_id' => isset($data['review_id']) ? (int)$data['review_id'] : null,
            ':reply_id' => isset($data['reply_id']) ? (int)$data['reply_id'] : null,
            ':message' => mb_strimwidth((string)$data['message'], 0, 250, '...'),
        ]);
        return (int)$pdo->lastInsertId();
    }

    /**
     * Parses @username mentions and creates 'mention' notifications for valid existing users.
     *
     * @return int[] Notified user IDs
     */
    public static function notifyMentions(
        string $text,
        int $actorId,
        string $actorUsername,
        int $locationId,
        string $locationTitle,
        ?int $reviewId = null,
        ?int $replyId = null,
        array $excludeUserIds = []
    ): array {
        $usernames = MentionHelper::extractUsernames($text);
        if (empty($usernames)) {
            return [];
        }

        $notified = [];
        foreach ($usernames as $uname) {
            $target = User::findByUsername($uname);
            if (!$target) {
                continue;
            }
            $targetId = (int)$target['id'];
            if ($targetId === $actorId || in_array($targetId, $excludeUserIds, true) || in_array($targetId, $notified, true)) {
                continue;
            }
            self::create([
                'user_id' => $targetId,
                'actor_id' => $actorId,
                'type' => 'mention',
                'location_id' => $locationId,
                'review_id' => $reviewId,
                'reply_id' => $replyId,
                'message' => "@{$actorUsername} menyebut Anda dalam komentar di \"{$locationTitle}\".",
            ]);
            $notified[] = $targetId;
        }
        return $notified;
    }

    public static function countUnread(int $userId): int
    {
        if ($userId <= 0) {
            return 0;
        }
        try {
            $pdo = Database::getConnection();
            $stmt = $pdo->prepare("SELECT COUNT(*) FROM notifications WHERE user_id = :uid AND is_read = 0");
            $stmt->execute([':uid' => $userId]);
            return (int)$stmt->fetchColumn();
        } catch (\Throwable $e) {
            return 0;
        }
    }

    public static function listForUser(int $userId, int $limit = 60): array
    {
        $pdo = Database::getConnection();
        $limit = max(1, min(200, $limit));
        $stmt = $pdo->prepare("
            SELECT n.*,
                   u.username AS actor_username,
                   u.full_name AS actor_full_name,
                   u.avatar_path AS actor_avatar,
                   l.title AS location_title
            FROM notifications n
            LEFT JOIN users u ON n.actor_id = u.id
            LEFT JOIN locations l ON n.location_id = l.id
            WHERE n.user_id = :uid
            ORDER BY n.is_read ASC, n.id DESC
            LIMIT {$limit}
        ");
        $stmt->execute([':uid' => $userId]);
        return $stmt->fetchAll();
    }

    public static function markRead(int $notificationId, int $userId): bool
    {
        $pdo = Database::getConnection();
        $stmt = $pdo->prepare("UPDATE notifications SET is_read = 1 WHERE id = :id AND user_id = :uid");
        return $stmt->execute([':id' => $notificationId, ':uid' => $userId]);
    }

    public static function markAllRead(int $userId): bool
    {
        $pdo = Database::getConnection();
        $stmt = $pdo->prepare("UPDATE notifications SET is_read = 1 WHERE user_id = :uid AND is_read = 0");
        return $stmt->execute([':uid' => $userId]);
    }
}
