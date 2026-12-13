<?php
declare(strict_types=1);

namespace App\Core;

/** Démarrage web : HTTPS, en-têtes de sécurité, session sécurisée. */
final class Http
{
    public static function boot(): void
    {
        $https = self::isHttps();
        if (Config::get('app.force_https') && !$https && PHP_SAPI !== 'cli-server') {
            // Hôte canonique de la config (évite de faire confiance à l'en-tête Host)
            $host = (string) Config::get('app.host', '');
            if ($host === '') {
                $host = preg_replace('/[^A-Za-z0-9.\-:]/', '', (string) ($_SERVER['HTTP_HOST'] ?? ''));
            }
            header('Location: https://' . $host . ($_SERVER['REQUEST_URI'] ?? '/'), true, 301);
            exit;
        }
        self::sendSecurityHeaders($https);
        self::startSession($https || (bool) Config::get('app.force_https'));
    }

    public static function isHttps(): bool
    {
        return (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off')
            || (($_SERVER['HTTP_X_FORWARDED_PROTO'] ?? '') === 'https')
            || ((int) ($_SERVER['SERVER_PORT'] ?? 0) === 443);
    }

    private static function sendSecurityHeaders(bool $https): void
    {
        header_remove('X-Powered-By');
        header('X-Content-Type-Options: nosniff');
        header('X-Frame-Options: DENY');
        header('Referrer-Policy: strict-origin-when-cross-origin');
        header('Permissions-Policy: camera=(), microphone=(), geolocation=(), payment=()');
        header('Cross-Origin-Opener-Policy: same-origin');
        // Aucun script ni style inline autorisé : tout passe par /assets.
        header("Content-Security-Policy: default-src 'self'; script-src 'self'; "
            . "style-src 'self' https://fonts.googleapis.com; font-src 'self' https://fonts.gstatic.com; "
            . "img-src 'self' data: blob:; connect-src 'self'; frame-ancestors 'none'; base-uri 'self'; "
            . "form-action 'self' https://wa.me; object-src 'none'");
        if ($https) {
            header('Strict-Transport-Security: max-age=31536000; includeSubDomains');
        }
    }

    private static function startSession(bool $https): void
    {
        if (session_status() === PHP_SESSION_ACTIVE) {
            return;
        }
        ini_set('session.use_strict_mode', '1');
        ini_set('session.use_only_cookies', '1');
        ini_set('session.gc_maxlifetime', '7200');
        // OVH peut avoir gc_probability = 0 : on force la purge des sessions expirées.
        ini_set('session.gc_probability', '1');
        ini_set('session.gc_divisor', '100');
        $sessionDir = STORAGE_PATH . '/sessions';
        if (is_dir($sessionDir) && is_writable($sessionDir)) {
            session_save_path($sessionDir);
        }
        session_name('psid');
        session_set_cookie_params([
            'lifetime' => 0,
            'path'     => '/',
            'secure'   => $https,
            'httponly' => true,
            'samesite' => 'Lax',
        ]);
        session_start();
    }
}
