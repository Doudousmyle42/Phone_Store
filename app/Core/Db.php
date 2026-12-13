<?php
declare(strict_types=1);

namespace App\Core;

use PDO;

/** Connexion PDO unique (MySQL en production, SQLite en local). */
final class Db
{
    private static ?PDO $pdo = null;

    public static function pdo(): PDO
    {
        if (self::$pdo === null) {
            self::$pdo = self::connect();
        }
        return self::$pdo;
    }

    /** Permet aux tests d'injecter une connexion (ex. SQLite en mémoire). */
    public static function setPdo(?PDO $pdo): void
    {
        self::$pdo = $pdo;
    }

    public static function driver(): string
    {
        return self::pdo()->getAttribute(PDO::ATTR_DRIVER_NAME);
    }

    /** Exécute un bloc dans une transaction ; rollback et relance en cas d'exception. */
    public static function transaction(callable $fn): mixed
    {
        $pdo = self::pdo();
        $pdo->beginTransaction();
        try {
            $result = $fn($pdo);
            $pdo->commit();
            return $result;
        } catch (\Throwable $e) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }
            throw $e;
        }
    }

    private static function connect(): PDO
    {
        $options = [
            PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            PDO::ATTR_EMULATE_PREPARES   => false,
        ];
        $driver = (string) Config::get('db.driver', 'sqlite');

        if ($driver === 'sqlite') {
            $path = (string) Config::get('db.sqlite_path', STORAGE_PATH . '/database.sqlite');
            $pdo = new PDO('sqlite:' . $path, null, null, $options);
            $pdo->exec('PRAGMA foreign_keys = ON');
            $pdo->exec('PRAGMA busy_timeout = 5000');
            return $pdo;
        }

        if ($driver === 'mysql') {
            $dsn = sprintf(
                'mysql:host=%s;port=%d;dbname=%s;charset=utf8mb4',
                (string) Config::get('db.host'),
                (int) Config::get('db.port', 3306),
                (string) Config::get('db.database')
            );
            return new PDO($dsn, (string) Config::get('db.username'), (string) Config::get('db.password'), $options);
        }

        throw new \RuntimeException('Driver de base inconnu : ' . $driver);
    }
}
