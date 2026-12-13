<?php
declare(strict_types=1);

namespace App\Core;

/** Session administrateur (identification seule ; la vérification du mot de passe est dans AuthController). */
final class Auth
{
    private const IDLE_TIMEOUT = 7200; // 2 h d'inactivité

    public static function login(int $adminId, string $username): void
    {
        session_regenerate_id(true);
        $_SESSION['admin'] = ['id' => $adminId, 'username' => $username, 'last' => time()];
        Csrf::rotate();
    }

    public static function logout(): void
    {
        $_SESSION = [];
        if (ini_get('session.use_cookies')) {
            $p = session_get_cookie_params();
            setcookie(session_name(), '', [
                'expires' => time() - 42000, 'path' => $p['path'], 'secure' => $p['secure'],
                'httponly' => true, 'samesite' => $p['samesite'] ?: 'Lax',
            ]);
        }
        session_destroy();
    }

    public static function check(): bool
    {
        $admin = $_SESSION['admin'] ?? null;
        if (!is_array($admin) || empty($admin['id'])) {
            return false;
        }
        if (time() - (int) ($admin['last'] ?? 0) > self::IDLE_TIMEOUT) {
            unset($_SESSION['admin']);
            return false;
        }
        $_SESSION['admin']['last'] = time();
        return true;
    }

    /** @return array{id:int,username:string}|null */
    public static function user(): ?array
    {
        return self::check() ? ['id' => (int) $_SESSION['admin']['id'], 'username' => (string) $_SESSION['admin']['username']] : null;
    }

    /** Redirige vers la connexion si non authentifié. */
    public static function require(): void
    {
        if (!self::check()) {
            flash('info', 'Connecte-toi pour accéder à l\'administration.');
            redirect('/admin/connexion');
        }
    }
}
