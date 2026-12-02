<?php

namespace App\Models;

use App\Config\Database;

class User
{
    public static function all(): array
    {
        $pdo = Database::getConnection();
        $stmt = $pdo->query("SELECT id, username, email, role, full_name, avatar_path, created_at FROM users ORDER BY id ASC");
        return $stmt->fetchAll();
    }

    public static function find(int $id): ?array
    {
        $pdo = Database::getConnection();
        $stmt = $pdo->prepare("
            SELECT id, username, email, role, full_name, bio, avatar_path,
                   social_instagram, social_tiktok, social_youtube, social_twitter, social_website, created_at
            FROM users WHERE id = :id
        ");
        $stmt->execute([':id' => $id]);
        $user = $stmt->fetch();
        return $user ?: null;
    }

    public static function findByUsername(string $username): ?array
    {
        $pdo = Database::getConnection();
        $stmt = $pdo->prepare("
            SELECT id, username, email, role, full_name, bio, avatar_path,
                   social_instagram, social_tiktok, social_youtube, social_twitter, social_website, created_at
            FROM users WHERE username = :username LIMIT 1
        ");
        $stmt->execute([':username' => $username]);
        $user = $stmt->fetch();
        return $user ?: null;
    }

    public static function getCuratorStats(int $userId): array
    {
        $pdo = Database::getConnection();
        $stmt = $pdo->prepare("
            SELECT
                (SELECT COUNT(*) FROM locations WHERE user_id = :u1 AND approval_status = 'Published') AS curated_count,
                (SELECT COUNT(*) FROM location_likes lk JOIN locations l ON lk.location_id = l.id WHERE l.user_id = :u2 AND l.approval_status = 'Published') AS total_likes,
                (SELECT COUNT(*) FROM location_reviews r JOIN locations l ON r.location_id = l.id WHERE l.user_id = :u3 AND l.approval_status = 'Published') AS total_reviews,
                (SELECT COALESCE(ROUND(AVG(r.rating), 1), 0) FROM location_reviews r JOIN locations l ON r.location_id = l.id WHERE l.user_id = :u4 AND l.approval_status = 'Published') AS avg_rating
        ");
        $stmt->execute([':u1' => $userId, ':u2' => $userId, ':u3' => $userId, ':u4' => $userId]);
        $row = $stmt->fetch();
        return [
            'curated_count' => (int)($row['curated_count'] ?? 0),
            'total_likes'   => (int)($row['total_likes'] ?? 0),
            'total_reviews' => (int)($row['total_reviews'] ?? 0),
            'avg_rating'    => (float)($row['avg_rating'] ?? 0),
        ];
    }

    public static function create(array $data): int
    {
        $pdo = Database::getConnection();
        $stmt = $pdo->prepare("
            INSERT INTO users (username, email, password_hash, role) 
            VALUES (:username, :email, :password_hash, :role)
        ");
        $stmt->execute([
            ':username' => $data['username'],
            ':email' => $data['email'],
            ':password_hash' => password_hash($data['password'], PASSWORD_BCRYPT),
            ':role' => $data['role'] ?? 'Contributor',
        ]);
        return (int)$pdo->lastInsertId();
    }

    public static function update(int $id, array $data): bool
    {
        $pdo = Database::getConnection();
        $fields = [];
        $params = [':id' => $id];

        $allowedTextFields = [
            'username', 'email', 'role', 'full_name', 'bio', 'avatar_path',
            'social_instagram', 'social_tiktok', 'social_youtube', 'social_twitter', 'social_website'
        ];

        foreach ($allowedTextFields as $col) {
            if (array_key_exists($col, $data)) {
                $fields[] = "{$col} = :{$col}";
                $params[":{$col}"] = $data[$col];
            }
        }

        if (!empty($data['password'])) {
            $fields[] = "password_hash = :password_hash";
            $params[':password_hash'] = password_hash($data['password'], PASSWORD_BCRYPT);
        }

        if (empty($fields)) {
            return false;
        }

        $sql = "UPDATE users SET " . implode(', ', $fields) . " WHERE id = :id";
        $stmt = $pdo->prepare($sql);
        return $stmt->execute($params);
    }

    public static function delete(int $id): bool
    {
        $pdo = Database::getConnection();
        $stmt = $pdo->prepare("DELETE FROM users WHERE id = :id");
        return $stmt->execute([':id' => $id]);
    }
}
