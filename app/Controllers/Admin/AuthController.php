<?php
declare(strict_types=1);

namespace App\Controllers\Admin;

use App\Core\Auth;
use App\Core\Db;
use App\Services\LoginThrottle;

/** Connexion / déconnexion de la gérante. */
final class AuthController
{
    /** Hash constant pour garder un temps de réponse identique si l'identifiant n'existe pas. */
    private const DUMMY_HASH = '$2y$10$kVDhw4lkTAH4DqUiIeiGzO/SVslQDqDzpuiX3zkQQs8Pd/0U57xJW';

    public function form(array $params): void
    {
        if (Auth::check()) {
            redirect('/admin');
        }
        view('admin/connexion', [
            'title' => 'Connexion — Gestion Phone Store',
            'username' => '',
        ], 'admin');
    }

    public function login(array $params): void
    {
        $username = input('username', 60);
        // Identifiant insensible à la casse : tout est comparé en minuscules.
        $lookup = mb_strtolower($username);
        $password = $_POST['password'] ?? '';
        $password = is_string($password) ? mb_substr($password, 0, 200) : '';
        $ip = client_ip();

        if (LoginThrottle::tooManyAttempts($ip, $username)) {
            http_response_code(429);
            view('admin/connexion', [
                'title' => 'Connexion — Gestion Phone Store',
                'username' => $username,
                'error' => 'Trop de tentatives. Réessaie dans 15 minutes.',
            ], 'admin');
            return;
        }

        // Tentative comptée AVANT la vérification : évite la course entre requêtes parallèles.
        LoginThrottle::hit($ip, $lookup);

        $stmt = Db::pdo()->prepare('SELECT id, username, password_hash FROM admin_users WHERE username = :u');
        $stmt->execute([':u' => $lookup]);
        $user = $stmt->fetch();

        $hash = $user ? (string) $user['password_hash'] : self::DUMMY_HASH;
        $valid = password_verify($password, $hash) && $user;

        if (!$valid) {
            http_response_code(401);
            view('admin/connexion', [
                'title' => 'Connexion — Gestion Phone Store',
                'username' => $username,
                'error' => 'Identifiant ou mot de passe incorrect.',
            ], 'admin');
            return;
        }

        if (password_needs_rehash($hash, PASSWORD_DEFAULT)) {
            $up = Db::pdo()->prepare('UPDATE admin_users SET password_hash = :h WHERE id = :id');
            $up->execute([':h' => password_hash($password, PASSWORD_DEFAULT), ':id' => (int) $user['id']]);
        }

        LoginThrottle::clear($ip, $lookup);
        Auth::login((int) $user['id'], (string) $user['username']);
        $last = Db::pdo()->prepare('UPDATE admin_users SET last_login_at = :t WHERE id = :id');
        $last->execute([':t' => now(), ':id' => (int) $user['id']]);

        redirect('/admin');
    }

    public function logout(array $params): void
    {
        Auth::logout();
        redirect('/admin/connexion');
    }
}
