<?php
declare(strict_types=1);

namespace App\Core;

/**
 * Routeur minimal. Gestionnaire = [Classe::class, 'methode'] ; la méthode reçoit array $params.
 * Options : 'auth' => true (admin connecté requis), 'defaults' => [...] (paramètres fixes).
 * Tout POST est contrôlé par CSRF avant d'atteindre le contrôleur.
 */
final class Router
{
    /** @var array<int,array{method:string,regex:string,handler:array,opts:array}> */
    private array $routes = [];

    public function get(string $path, array $handler, array $opts = []): void
    {
        $this->add('GET', $path, $handler, $opts);
    }

    public function post(string $path, array $handler, array $opts = []): void
    {
        $this->add('POST', $path, $handler, $opts);
    }

    private function add(string $method, string $path, array $handler, array $opts): void
    {
        $regex = '#^' . preg_replace('#\{([a-z_]+)\}#', '(?P<$1>[A-Za-z0-9_\-]+)', $path) . '$#';
        $this->routes[] = ['method' => $method, 'regex' => $regex, 'handler' => $handler, 'opts' => $opts];
    }

    public function dispatch(string $method, string $uri): void
    {
        $method = $method === 'HEAD' ? 'GET' : $method;
        $path = self::normalize($uri);
        $allowed = false;

        foreach ($this->routes as $route) {
            if (!preg_match($route['regex'], $path, $m)) {
                continue;
            }
            if ($route['method'] !== $method) {
                $allowed = true;
                continue;
            }
            $token = $_POST[Csrf::FIELD] ?? null;
            if ($method === 'POST' && !Csrf::isValid(is_string($token) ? $token : null)) {
                throw new HttpException(419, 'Jeton de sécurité invalide ou expiré.');
            }
            if (!empty($route['opts']['auth'])) {
                Auth::require();
            }
            $params = array_filter($m, 'is_string', ARRAY_FILTER_USE_KEY) + ($route['opts']['defaults'] ?? []);
            [$class, $action] = $route['handler'];
            (new $class())->{$action}($params);
            return;
        }
        throw new HttpException($allowed ? 405 : 404);
    }

    /** Retire base_url, la query string et le slash final. */
    public static function normalize(string $uri): string
    {
        $path = (string) parse_url($uri, PHP_URL_PATH);
        $base = rtrim((string) Config::get('app.base_url', ''), '/');
        if ($base !== '' && str_starts_with($path, $base)) {
            $path = substr($path, strlen($base));
        }
        $path = '/' . trim(rawurldecode($path), '/');
        return $path;
    }
}
