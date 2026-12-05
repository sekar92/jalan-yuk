<?php

namespace App\Models;

use App\Config\Database;
use App\Helpers\Auth;

class ActivityLog
{
    public static function record(
        string $action,
        ?string $targetType = null,
        ?int $targetId = null,
        ?string $description = null,
        ?int $userId = null,
        ?string $username = null
    ): void {
        try {
            $pdo = Database::getConnection();

            if ($userId === null && Auth::check()) {
                $u = Auth::user();
                $userId = $u ? (int)$u['id'] : null;
                $username = $username ?? ($u['username'] ?? null);
            }

            $ip = $_SERVER['HTTP_X_FORWARDED_FOR'] ?? $_SERVER['REMOTE_ADDR'] ?? null;
            if ($ip && str_contains($ip, ',')) {
                $ip = trim(explode(',', $ip)[0]);
            }
            $ua = isset($_SERVER['HTTP_USER_AGENT']) ? substr((string)$_SERVER['HTTP_USER_AGENT'], 0, 250) : null;

            $stmt = $pdo->prepare("
                INSERT INTO activity_logs (user_id, username, action, target_type, target_id, description, ip_address, user_agent)
                VALUES (:user_id, :username, :action, :target_type, :target_id, :description, :ip_address, :user_agent)
            ");
            $stmt->execute([
                ':user_id' => $userId,
                ':username' => $username,
                ':action' => $action,
                ':target_type' => $targetType,
                ':target_id' => $targetId,
                ':description' => $description,
                ':ip_address' => $ip ? substr($ip, 0, 45) : null,
                ':user_agent' => $ua,
            ]);
        } catch (\Throwable $e) {
            error_log('[ActivityLog Error] ' . $e->getMessage());
        }
    }

    public static function list(array $filters = [], int $limit = 100, int $offset = 0): array
    {
        $pdo = Database::getConnection();
        $sql = "SELECT * FROM activity_logs WHERE 1=1";
        $params = [];

        if (!empty($filters['action'])) {
            $sql .= " AND action = :action";
            $params[':action'] = $filters['action'];
        }
        if (!empty($filters['search'])) {
            $sql .= " AND (username LIKE :q1 OR description LIKE :q2 OR ip_address LIKE :q3)";
            $like = '%' . $filters['search'] . '%';
            $params[':q1'] = $like;
            $params[':q2'] = $like;
            $params[':q3'] = $like;
        }

        $limit = max(1, min(500, $limit));
        $offset = max(0, $offset);
        $sql .= " ORDER BY id DESC LIMIT {$limit} OFFSET {$offset}";

        $stmt = $pdo->prepare($sql);
        $stmt->execute($params);
        return $stmt->fetchAll();
    }

    public static function countAll(array $filters = []): int
    {
        $pdo = Database::getConnection();
        $sql = "SELECT COUNT(*) FROM activity_logs WHERE 1=1";
        $params = [];

        if (!empty($filters['action'])) {
            $sql .= " AND action = :action";
            $params[':action'] = $filters['action'];
        }
        if (!empty($filters['search'])) {
            $sql .= " AND (username LIKE :q1 OR description LIKE :q2 OR ip_address LIKE :q3)";
            $like = '%' . $filters['search'] . '%';
            $params[':q1'] = $like;
            $params[':q2'] = $like;
            $params[':q3'] = $like;
        }

        $stmt = $pdo->prepare($sql);
        $stmt->execute($params);
        return (int)$stmt->fetchColumn();
    }

    public static function deleteMany(array $ids): int
    {
        $cleanIds = array_values(array_unique(array_filter(array_map('intval', $ids), static fn($id) => $id > 0)));
        if (empty($cleanIds)) {
            return 0;
        }
        $pdo = Database::getConnection();
        $placeholders = implode(',', array_fill(0, count($cleanIds), '?'));
        $stmt = $pdo->prepare("DELETE FROM activity_logs WHERE id IN ({$placeholders})");
        $stmt->execute($cleanIds);
        return $stmt->rowCount();
    }

    public static function distinctActions(): array
    {
        $pdo = Database::getConnection();
        $stmt = $pdo->query("SELECT DISTINCT action FROM activity_logs ORDER BY action ASC");
        return array_column($stmt->fetchAll(), 'action');
    }
}
