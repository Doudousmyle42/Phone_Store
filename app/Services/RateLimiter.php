<?php
declare(strict_types=1);

namespace App\Services;

use App\Core\Db;

/**
 * Limiteur générique par seau (bucket) et IP, sur la table rate_limits (bucket, ip, hit_at).
 * Fenêtre glissante : on compte les hits enregistrés depuis (maintenant - fenêtre).
 * SQL portable SQLite / MySQL. Les lignes de plus de 24 h sont purgées à chaque hit().
 */
final class RateLimiter
{
    /** Durée de conservation des lignes (secondes). */
    private const RETENTION = 86400;

    /** Vrai si l'IP a déjà atteint $max hits dans le seau pendant les $windowSeconds dernières secondes. */
    public static function tooMany(string $bucket, string $ip, int $max, int $windowSeconds): bool
    {
        $stmt = Db::pdo()->prepare('SELECT COUNT(*) FROM rate_limits WHERE bucket = :b AND ip = :ip AND hit_at >= :since');
        $stmt->execute([':b' => $bucket, ':ip' => $ip, ':since' => time() - $windowSeconds]);
        return (int) $stmt->fetchColumn() >= $max;
    }

    /** Enregistre un hit et purge les lignes de plus de 24 h. */
    public static function hit(string $bucket, string $ip): void
    {
        $pdo = Db::pdo();
        $pdo->prepare('DELETE FROM rate_limits WHERE hit_at < :limit')->execute([':limit' => time() - self::RETENTION]);
        $pdo->prepare('INSERT INTO rate_limits (bucket, ip, hit_at) VALUES (:b, :ip, :t)')
            ->execute([':b' => $bucket, ':ip' => $ip, ':t' => time()]);
    }
}
