<?php
/**
 * Fonctions globales communes (vues et contrôleurs).
 */
declare(strict_types=1);

use App\Core\Config;
use App\Core\Csrf;
use App\Core\Settings;
use App\Core\View;

/** Échappement HTML systématique de toute donnée affichée. */
function e(mixed $value): string
{
    return htmlspecialchars((string) ($value ?? ''), ENT_QUOTES | ENT_SUBSTITUTE | ENT_HTML5, 'UTF-8');
}

function config(string $key, mixed $default = null): mixed
{
    return Config::get($key, $default);
}

function setting(string $key, string $default = ''): string
{
    return Settings::get($key, $default);
}

/** URL interne (tient compte de base_url). */
function url(string $path = '/', array $query = []): string
{
    $base = rtrim((string) Config::get('app.base_url', ''), '/');
    $url = $base . '/' . ltrim($path, '/');
    $query = array_filter($query, static fn ($v) => $v !== null && $v !== '');
    return $query ? $url . '?' . http_build_query($query) : $url;
}

/** URL d'un fichier de public/assets avec version (cache busting). */
function asset(string $path): string
{
    $path = ltrim($path, '/');
    $file = PUBLIC_PATH . '/assets/' . $path;
    $version = is_file($file) ? (string) filemtime($file) : '0';
    return url('/assets/' . $path) . '?v=' . $version;
}

/** URL d'une photo produit ou du visuel de remplacement. */
function product_image_url(?string $filename): string
{
    if ($filename === null || $filename === '' || !preg_match('/^[a-z0-9\-]+\.(webp|jpg|jpeg|png)$/', $filename)) {
        return asset('img/placeholder-produit.svg');
    }
    return url('/uploads/products/' . $filename);
}

/** Montant FCFA : 50000 -> « 50 000 FCFA » (espaces insécables). */
function money(int $amount): string
{
    return number_format($amount, 0, ',', "\u{00A0}") . "\u{00A0}FCFA";
}

/** Lien WhatsApp pré-rempli vers le numéro de la boutique. */
function wa_link(string $message = ''): string
{
    $number = preg_replace('/\D+/', '', Settings::get('whatsapp_intl', '24174399839'));
    return 'https://wa.me/' . $number . ($message !== '' ? '?text=' . rawurlencode($message) : '');
}

function csrf_token(): string
{
    return Csrf::token();
}

function csrf_field(): string
{
    return '<input type="hidden" name="' . Csrf::FIELD . '" value="' . e(Csrf::token()) . '">';
}

function redirect(string $path, int $status = 303): never
{
    $target = preg_match('#^https?://#', $path) ? $path : url($path);
    header('Location: ' . $target, true, $status);
    exit;
}

/** Message flash (type : succes | erreur | info). */
function flash(string $type, string $message): void
{
    $_SESSION['_flash'][] = ['type' => $type, 'message' => $message];
}

/** @return array<int,array{type:string,message:string}> */
function flashes(): array
{
    $messages = $_SESSION['_flash'] ?? [];
    unset($_SESSION['_flash']);
    return is_array($messages) ? $messages : [];
}

/** Affiche un gabarit dans un layout. */
function view(string $template, array $data = [], ?string $layout = 'public'): void
{
    echo View::render($template, $data, $layout);
}

function partial(string $name, array $data = []): string
{
    return View::partial($name, $data);
}

function abort(int $status, string $message = ''): never
{
    throw new App\Core\HttpException($status, $message);
}

function is_post(): bool
{
    return ($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'POST';
}

/** Valeur POST nettoyée (chaîne, trim, longueur max). */
function input(string $key, int $maxLength = 1000): string
{
    $value = $_POST[$key] ?? '';
    if (!is_string($value)) {
        return '';
    }
    return mb_substr(trim($value), 0, $maxLength);
}

/** Valeur GET nettoyée. */
function query_param(string $key, int $maxLength = 100): string
{
    $value = $_GET[$key] ?? '';
    return is_string($value) ? mb_substr(trim($value), 0, $maxLength) : '';
}

function now(): string
{
    return date('Y-m-d H:i:s');
}

function client_ip(): string
{
    $ip = (string) ($_SERVER['REMOTE_ADDR'] ?? '0.0.0.0');
    return filter_var($ip, FILTER_VALIDATE_IP) ? $ip : '0.0.0.0';
}

/** Date lisible « 13/12/2026 à 15:40 ». */
function date_fr(?string $datetime): string
{
    if (!$datetime) {
        return '';
    }
    $ts = strtotime($datetime);
    return $ts ? date('d/m/Y \à H:i', $ts) : '';
}

/** Journalise une erreur dans storage/logs/app.log. */
function log_error(string $message): void
{
    @file_put_contents(STORAGE_PATH . '/logs/app.log', '[' . date('c') . '] ' . $message . PHP_EOL, FILE_APPEND | LOCK_EX);
}
