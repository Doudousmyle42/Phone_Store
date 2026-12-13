<?php
declare(strict_types=1);

namespace App\Services;

use App\Core\Db;

/**
 * Limitation des tentatives de connexion sur 15 min :
 * 5 échecs par couple (IP, identifiant), 20 par IP seule, 50 par identifiant seul.
 * Le seuil par couple évite qu'un tiers verrouille la gérante depuis une autre IP.
 */
final class LoginThrottle
{
    private const MAX_PAIR = 5;
    private const MAX_IP = 20;
    private const MAX_USER = 50;
    private const WINDOW = 900;      // 15 minutes
    private const RETENTION = 86400; // 24 h

    public static function tooManyAttempts(string $ip, string $username): bool
    {
        $since = time() - self::WINDOW;
        $u = self::normalize($username);

        return self::count('ip = :ip AND username = :u', [':ip' => $ip, ':u' => $u], $since) >= self::MAX_PAIR
            || self::count('ip = :ip', [':ip' => $ip], $since) >= self::MAX_IP
            || self::count('username = :u', [':u' => $u], $since) >= self::MAX_USER;
    }

    /** @param array<string,string> $params */
    private static function count(string $where, array $params, int $since): int
    {
        $stmt = Db::pdo()->prepare('SELECT COUNT(*) FROM login_attempts WHERE ' . $where . ' AND attempted_at >= :since');
        $stmt->execute($params + [':since' => $since]);
        return (int) $stmt->fetchColumn();
    }

    public static function hit(string $ip, string $username): void
    {
        $pdo = Db::pdo();
        // Purge des anciennes tentatives (> 24 h)
        $purge = $pdo->prepare('DELETE FROM login_attempts WHERE attempted_at < :limit');
        $purge->execute([':limit' => time() - self::RETENTION]);

        $insert = $pdo->prepare('INSERT INTO login_attempts (ip, username, attempted_at) VALUES (:ip, :u, :t)');
        $insert->execute([':ip' => $ip, ':u' => self::normalize($username), ':t' => time()]);
    }

    /** Efface les tentatives du couple (IP, identifiant) après une connexion réussie. */
    public static function clear(string $ip, string $username): void
    {
        $stmt = Db::pdo()->prepare('DELETE FROM login_attempts WHERE ip = :ip AND username = :u');
        $stmt->execute([':ip' => $ip, ':u' => self::normalize($username)]);
    }

    /** Minuscules, espaces retirés, 60 caractères max (colonne VARCHAR(60)). */
    private static function normalize(string $username): string
    {
        return mb_substr(mb_strtolower(trim($username)), 0, 60);
    }
}
