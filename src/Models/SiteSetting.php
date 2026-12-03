<?php

namespace App\Models;

use App\Config\Database;

class SiteSetting
{
    private static ?array $cache = null;

    public static function all(): array
    {
        if (self::$cache !== null) {
            return self::$cache;
        }

        try {
            $pdo = Database::getConnection();
            $stmt = $pdo->query("SELECT setting_key, setting_value FROM site_settings");
            $result = [];
            foreach ($stmt->fetchAll() as $row) {
                $result[$row['setting_key']] = $row['setting_value'];
            }
            self::$cache = $result;
            return $result;
        } catch (\Throwable $e) {
            return [];
        }
    }

    public static function get(string $key, ?string $default = null): ?string
    {
        $all = self::all();
        if (array_key_exists($key, $all) && $all[$key] !== null && $all[$key] !== '') {
            return $all[$key];
        }
        return $default;
    }

    public static function set(string $key, ?string $value): void
    {
        $pdo = Database::getConnection();
        $stmt = $pdo->prepare("SELECT setting_key FROM site_settings WHERE setting_key = :k LIMIT 1");
        $stmt->execute([':k' => $key]);
        if ($stmt->fetch()) {
            $upd = $pdo->prepare("UPDATE site_settings SET setting_value = :v, updated_at = CURRENT_TIMESTAMP WHERE setting_key = :k");
            $upd->execute([':v' => $value, ':k' => $key]);
        } else {
            $ins = $pdo->prepare("INSERT INTO site_settings (setting_key, setting_value) VALUES (:k, :v)");
            $ins->execute([':k' => $key, ':v' => $value]);
        }
        self::$cache = null;
    }

    public static function setMany(array $pairs): void
    {
        foreach ($pairs as $k => $v) {
            self::set((string)$k, $v !== null ? (string)$v : null);
        }
    }
}
