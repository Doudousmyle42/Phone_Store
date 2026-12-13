<?php
declare(strict_types=1);

namespace App\Core;

/** Jeton CSRF synchronisé par session. Champ de formulaire : _csrf. */
final class Csrf
{
    public const FIELD = '_csrf';

    public static function token(): string
    {
        if (empty($_SESSION['_csrf']) || !is_string($_SESSION['_csrf'])) {
            $_SESSION['_csrf'] = bin2hex(random_bytes(32));
        }
        return $_SESSION['_csrf'];
    }

    public static function isValid(?string $submitted): bool
    {
        return is_string($submitted)
            && !empty($_SESSION['_csrf'])
            && hash_equals((string) $_SESSION['_csrf'], $submitted);
    }

    /** Régénère le jeton (après connexion/déconnexion). */
    public static function rotate(): void
    {
        $_SESSION['_csrf'] = bin2hex(random_bytes(32));
    }
}
