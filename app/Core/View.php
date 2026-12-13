<?php
declare(strict_types=1);

namespace App\Core;

/**
 * Rendu de gabarits PHP : app/views/{template}.php inséré dans app/views/layouts/{layout}.php.
 * Le layout reçoit $content (HTML déjà échappé par le gabarit) + toutes les variables passées.
 * Variables de layout conventionnelles : $title, $metaDescription, $pageCss (string[] fichiers de assets/css),
 * $pageJs (string[] fichiers de assets/js), $bodyClass, $noindex (bool).
 */
final class View
{
    public static function render(string $template, array $data = [], ?string $layout = 'public'): string
    {
        $content = self::capture(self::path($template), $data);
        if ($layout === null) {
            return $content;
        }
        return self::capture(APP_PATH . '/views/layouts/' . self::safe($layout) . '.php', $data + ['content' => $content]);
    }

    public static function partial(string $name, array $data = []): string
    {
        return self::capture(APP_PATH . '/views/partials/' . self::safe($name) . '.php', $data);
    }

    public static function exists(string $template): bool
    {
        return is_file(self::path($template));
    }

    private static function path(string $template): string
    {
        return APP_PATH . '/views/' . self::safe($template) . '.php';
    }

    private static function safe(string $name): string
    {
        if (!preg_match('#^[a-z0-9_\-/]+$#', $name) || str_contains($name, '..')) {
            throw new \InvalidArgumentException('Nom de gabarit invalide : ' . $name);
        }
        return $name;
    }

    private static function capture(string $__file, array $__data): string
    {
        if (!is_file($__file)) {
            throw new \RuntimeException('Gabarit introuvable : ' . basename($__file));
        }
        extract($__data, EXTR_SKIP);
        ob_start();
        try {
            include $__file;
            return (string) ob_get_clean();
        } catch (\Throwable $e) {
            ob_end_clean();
            throw $e;
        }
    }
}
