<?php

namespace App\Models;

use App\Config\Database;

class LocationMedia
{
    public static function getByLocation(int $locationId): array
    {
        $pdo = Database::getConnection();
        $stmt = $pdo->prepare("SELECT * FROM location_media WHERE location_id = :loc_id ORDER BY id ASC");
        $stmt->execute([':loc_id' => $locationId]);
        return $stmt->fetchAll();
    }

    public static function countVideosByLocation(int $locationId): int
    {
        $pdo = Database::getConnection();
        $stmt = $pdo->prepare("SELECT COUNT(*) AS c FROM location_media WHERE location_id = :loc_id AND media_type = 'Video'");
        $stmt->execute([':loc_id' => $locationId]);
        return (int)($stmt->fetch()['c'] ?? 0);
    }

    public static function create(array $data): int
    {
        $pdo = Database::getConnection();
        $stmt = $pdo->prepare("
            INSERT INTO location_media (location_id, media_type, media_url, file_path, caption, uploaded_by)
            VALUES (:location_id, :media_type, :media_url, :file_path, :caption, :uploaded_by)
        ");
        $stmt->execute([
            ':location_id' => $data['location_id'],
            ':media_type' => $data['media_type'],
            ':media_url' => $data['media_url'],
            ':file_path' => $data['file_path'] ?? null,
            ':caption' => !empty($data['caption']) ? mb_strimwidth(trim((string)$data['caption']), 0, 200, '') : null,
            ':uploaded_by' => isset($data['uploaded_by']) ? (int)$data['uploaded_by'] : null,
        ]);
        return (int)$pdo->lastInsertId();
    }

    public static function find(int $id): ?array
    {
        $pdo = Database::getConnection();
        $stmt = $pdo->prepare("SELECT * FROM location_media WHERE id = :id LIMIT 1");
        $stmt->execute([':id' => $id]);
        $row = $stmt->fetch();
        return $row ?: null;
    }

    public static function updateCaption(int $id, ?string $caption): bool
    {
        $pdo = Database::getConnection();
        $stmt = $pdo->prepare("UPDATE location_media SET caption = :caption WHERE id = :id");
        return $stmt->execute([
            ':caption' => ($caption !== null && trim($caption) !== '') ? mb_strimwidth(trim($caption), 0, 200, '') : null,
            ':id' => $id,
        ]);
    }

    private static function unlinkMediaFile(?string $filePath, ?string $mediaType): void
    {
        if (empty($filePath)) {
            return;
        }
        $subDir = $mediaType === 'Video' ? '/public/uploads/videos/' : '/public/uploads/';
        $fullPath = dirname(__DIR__, 2) . $subDir . $filePath;
        if (file_exists($fullPath)) {
            @unlink($fullPath);
        }
    }

    public static function delete(int $id): bool
    {
        $pdo = Database::getConnection();
        $stmt = $pdo->prepare("SELECT file_path, media_type FROM location_media WHERE id = :id");
        $stmt->execute([':id' => $id]);
        $row = $stmt->fetch();
        if ($row) {
            self::unlinkMediaFile($row['file_path'] ?? null, $row['media_type'] ?? null);
        }

        $stmtDel = $pdo->prepare("DELETE FROM location_media WHERE id = :id");
        return $stmtDel->execute([':id' => $id]);
    }

    public static function deleteByLocation(int $locationId): bool
    {
        $pdo = Database::getConnection();
        $stmt = $pdo->prepare("SELECT file_path, media_type FROM location_media WHERE location_id = :loc_id AND file_path IS NOT NULL");
        $stmt->execute([':loc_id' => $locationId]);
        foreach ($stmt->fetchAll() as $f) {
            self::unlinkMediaFile($f['file_path'] ?? null, $f['media_type'] ?? null);
        }

        $stmtDel = $pdo->prepare("DELETE FROM location_media WHERE location_id = :loc_id");
        return $stmtDel->execute([':loc_id' => $locationId]);
    }
}
