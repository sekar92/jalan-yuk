<?php

namespace App\Models;

use App\Config\Database;

class LocationLike
{
    public static function countByLocation(int $locationId): int
    {
        $pdo = Database::getConnection();
        $stmt = $pdo->prepare("SELECT COUNT(*) AS c FROM location_likes WHERE location_id = :loc_id");
        $stmt->execute([':loc_id' => $locationId]);
        return (int)($stmt->fetch()['c'] ?? 0);
    }

    public static function isLikedByUser(int $locationId, ?int $userId): bool
    {
        if ($userId === null) {
            return false;
        }
        $pdo = Database::getConnection();
        $stmt = $pdo->prepare("SELECT id FROM location_likes WHERE location_id = :loc_id AND user_id = :uid LIMIT 1");
        $stmt->execute([':loc_id' => $locationId, ':uid' => $userId]);
        return (bool)$stmt->fetch();
    }

    public static function toggle(int $locationId, int $userId): array
    {
        $pdo = Database::getConnection();
        $stmt = $pdo->prepare("SELECT id FROM location_likes WHERE location_id = :loc_id AND user_id = :uid LIMIT 1");
        $stmt->execute([':loc_id' => $locationId, ':uid' => $userId]);
        $existing = $stmt->fetch();

        if ($existing) {
            $del = $pdo->prepare("DELETE FROM location_likes WHERE id = :id");
            $del->execute([':id' => $existing['id']]);
            $liked = false;
        } else {
            $ins = $pdo->prepare("INSERT INTO location_likes (location_id, user_id) VALUES (:loc_id, :uid)");
            $ins->execute([':loc_id' => $locationId, ':uid' => $userId]);
            $liked = true;
        }

        return [
            'liked' => $liked,
            'count' => self::countByLocation($locationId),
        ];
    }
}
