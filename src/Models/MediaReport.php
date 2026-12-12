<?php

namespace App\Models;

use App\Config\Database;

class MediaReport
{
    public const REASONS = [
        'copyright'     => 'Pelanggaran Hak Cipta',
        'irrelevant'    => 'Foto Tidak Relevan / Lokasi Salah',
        'inappropriate' => 'Konten Tidak Pantas / Spam',
        'other'         => 'Alasan Lainnya',
    ];

    public static function create(int $mediaId, int $locationId, int $reporterId, string $reason, ?string $notes = null): int
    {
        if (!array_key_exists($reason, self::REASONS)) {
            $reason = 'other';
        }
        $pdo = Database::getConnection();
        $stmt = $pdo->prepare("
            INSERT INTO media_reports (media_id, location_id, reporter_id, reason, notes, status)
            VALUES (:media_id, :location_id, :reporter_id, :reason, :notes, 'pending')
        ");
        $stmt->execute([
            ':media_id' => $mediaId,
            ':location_id' => $locationId,
            ':reporter_id' => $reporterId,
            ':reason' => $reason,
            ':notes' => $notes ? mb_strimwidth(trim($notes), 0, 500, '...') : null,
        ]);
        return (int)$pdo->lastInsertId();
    }

    public static function find(int $id): ?array
    {
        $pdo = Database::getConnection();
        $stmt = $pdo->prepare("SELECT * FROM media_reports WHERE id = :id LIMIT 1");
        $stmt->execute([':id' => $id]);
        $row = $stmt->fetch();
        return $row ?: null;
    }

    public static function listPending(): array
    {
        $pdo = Database::getConnection();
        $stmt = $pdo->query("
            SELECT mr.*,
                   lm.media_type, lm.media_url, lm.file_path, lm.caption,
                   l.title AS location_title,
                   u.username AS reporter_username
            FROM media_reports mr
            JOIN location_media lm ON mr.media_id = lm.id
            JOIN locations l ON mr.location_id = l.id
            LEFT JOIN users u ON mr.reporter_id = u.id
            WHERE mr.status = 'pending'
            ORDER BY mr.created_at DESC, mr.id DESC
        ");
        return $stmt->fetchAll();
    }

    public static function countPending(): int
    {
        try {
            $pdo = Database::getConnection();
            return (int)$pdo->query("SELECT COUNT(*) FROM media_reports WHERE status = 'pending'")->fetchColumn();
        } catch (\Throwable $e) {
            return 0;
        }
    }

    public static function updateStatus(int $id, string $status): bool
    {
        if (!in_array($status, ['pending', 'resolved', 'dismissed'], true)) {
            return false;
        }
        $pdo = Database::getConnection();
        $stmt = $pdo->prepare("UPDATE media_reports SET status = :status WHERE id = :id");
        return $stmt->execute([':status' => $status, ':id' => $id]);
    }
}
