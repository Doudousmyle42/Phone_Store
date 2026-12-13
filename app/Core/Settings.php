<?php
declare(strict_types=1);

namespace App\Core;

/**
 * Réglages boutique : valeurs en base (table settings) avec repli sur config 'shop'.
 * Clés connues = clés de config('shop').
 */
final class Settings
{
    private static ?array $cache = null;

    public static function get(string $key, string $default = ''): string
    {
        $all = self::all();
        return array_key_exists($key, $all) ? (string) $all[$key] : $default;
    }

    public static function int(string $key, int $default = 0): int
    {
        $value = self::get($key, (string) $default);
        return ctype_digit($value) ? (int) $value : $default;
    }

    /** @return array<string,string> */
    public static function all(): array
    {
        if (self::$cache !== null) {
            return self::$cache;
        }
        $values = array_map('strval', (array) Config::get('shop', []));
        try {
            $rows = Db::pdo()->query('SELECT setting_key, setting_value FROM settings')->fetchAll();
            foreach ($rows as $row) {
                $values[$row['setting_key']] = (string) $row['setting_value'];
            }
        } catch (\PDOException) {
            // Base non installée : on garde les valeurs de config.
        }
        return self::$cache = $values;
    }

    /** Liste des clés modifiables (celles déclarées dans config 'shop'). */
    public static function keys(): array
    {
        return array_keys((array) Config::get('shop', []));
    }

    /** Enregistre des réglages (clés inconnues ignorées). */
    public static function save(array $values): void
    {
        $allowed = array_flip(self::keys());
        $pdo = Db::pdo();
        $delete = $pdo->prepare('DELETE FROM settings WHERE setting_key = :k');
        $insert = $pdo->prepare('INSERT INTO settings (setting_key, setting_value) VALUES (:k, :v)');
        Db::transaction(static function () use ($values, $allowed, $delete, $insert): void {
            foreach ($values as $key => $value) {
                if (!isset($allowed[$key])) {
                    continue;
                }
                $delete->execute([':k' => $key]);
                $insert->execute([':k' => $key, ':v' => (string) $value]);
            }
        });
        self::$cache = null;
    }

    public static function flush(): void
    {
        self::$cache = null;
    }
}
