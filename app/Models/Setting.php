<?php
namespace App\Models;

use App\Config\Database;
use PDO;

class Setting
{
    private static array $cache = [];

    public static function get(string $key, ?string $default = null): ?string
    {
        if (isset(self::$cache[$key])) {
            return self::$cache[$key];
        }

        $pdo = Database::getConnection();
        $stmt = $pdo->prepare("SELECT `value` FROM queue_settings WHERE `key` = ?");
        $stmt->execute([$key]);
        $val = $stmt->fetchColumn();

        if ($val !== false) {
            self::$cache[$key] = $val;
            return $val;
        }

        return $default;
    }

    public static function set(string $key, string $value, ?string $description = null): void
    {
        $pdo = Database::getConnection();
        $stmtCheck = $pdo->prepare("SELECT COUNT(*) FROM queue_settings WHERE `key` = ?");
        $stmtCheck->execute([$key]);

        if ((int) $stmtCheck->fetchColumn() > 0) {
            $stmt = $pdo->prepare("
                UPDATE queue_settings
                SET `value` = ?, `description` = COALESCE(?, `description`), `updated_at` = CURRENT_TIMESTAMP
                WHERE `key` = ?
            ");
            $stmt->execute([$value, $description, $key]);
        } else {
            $stmt = $pdo->prepare("
                INSERT INTO queue_settings (`key`, `value`, `description`, `updated_at`)
                VALUES (?, ?, ?, CURRENT_TIMESTAMP)
            ");
            $stmt->execute([$key, $value, $description]);
        }

        self::$cache[$key] = $value;
    }

    public static function getAll(): array
    {
        $pdo = Database::getConnection();
        $stmt = $pdo->query("SELECT * FROM queue_settings ORDER BY `key` ASC");
        $rows = $stmt->fetchAll();
        $result = [];
        foreach ($rows as $row) {
            $result[$row['key']] = $row['value'];
            self::$cache[$row['key']] = $row['value'];
        }
        return $result;
    }
}

