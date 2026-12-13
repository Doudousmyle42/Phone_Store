<?php
/**
 * Contrôleur frontal : toutes les requêtes non statiques arrivent ici (voir .htaccess).
 */
declare(strict_types=1);

// Serveur PHP intégré (dev) : laisser servir les fichiers statiques existants.
if (PHP_SAPI === 'cli-server') {
    $file = __DIR__ . parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH);
    if ($file !== __DIR__ . '/' && is_file($file) && !str_ends_with($file, '.php')) {
        return false;
    }
}

require dirname(__DIR__) . '/app/bootstrap.php';

use App\Core\HttpException;
use App\Core\Http;
use App\Core\Router;
use App\Core\View;

Http::boot();

$router = new Router();
(require APP_PATH . '/routes.php')($router);

try {
    ob_start();
    $router->dispatch($_SERVER['REQUEST_METHOD'] ?? 'GET', $_SERVER['REQUEST_URI'] ?? '/');
    ob_end_flush();
} catch (HttpException $e) {
    ob_end_clean();
    render_error($e->status, $e->getMessage());
} catch (Throwable $e) {
    while (ob_get_level() > 0) {
        ob_end_clean();
    }
    log_error(get_class($e) . ': ' . $e->getMessage() . ' @ ' . $e->getFile() . ':' . $e->getLine());
    render_error(500, config('app.debug') ? $e->getMessage() : '');
}

/** Affiche la page d'erreur errors/{code} (ou errors/erreur en repli). */
function render_error(int $status, string $message): void
{
    http_response_code($status);
    if ($status === 405) {
        header('Allow: GET, POST');
    }
    $template = View::exists('errors/' . $status) ? 'errors/' . $status : 'errors/erreur';
    try {
        echo View::render($template, ['status' => $status, 'message' => $message, 'title' => $status === 404 ? 'Page introuvable' : 'Erreur ' . $status, 'noindex' => true, 'pageCss' => ['pages.css'], 'activeNav' => '']);
    } catch (Throwable $inner) {
        log_error('Rendu erreur impossible : ' . $inner->getMessage());
        echo 'Erreur ' . $status;
    }
}
