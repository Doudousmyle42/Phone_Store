<?php
declare(strict_types=1);

namespace App\Services;

use App\Repositories\OrderRepository;
use App\Support\Phone;

/**
 * Suivi de commande sans compte : n° de commande + téléphone utilisé à la commande.
 * Ne révèle jamais si un n° existe : un seul message d'échec, même temps de traitement.
 */
final class OrderTracker
{
    public const NOT_FOUND = 'Aucune commande ne correspond à ces informations.';
    public const TOO_MANY = 'Trop d\'essais. Réessaie dans 15 minutes ou contacte-nous sur WhatsApp.';

    /** 10 essais par fenêtre de 15 minutes, par IP et par n° de commande. */
    public const MAX_ATTEMPTS = 10;
    public const WINDOW = 900;

    private const BUCKET_IP = 'suivi';
    private const BUCKET_NUMBER = 'suivi-numero';

    public function __construct(private readonly OrderRepository $orders = new OrderRepository())
    {
    }

    /** « ps 2026 0001 », « PS-2026-0001 », « ps20260001 » => « PS-2026-0001 » ; sinon null. */
    public static function normalizeNumber(string $raw): ?string
    {
        $compact = strtoupper(preg_replace('/[\s\-_.\/]+/u', '', $raw) ?? '');
        if (!preg_match('/^PS(\d{4})(\d{4,6})$/', $compact, $m)) {
            return null;
        }
        return 'PS-' . $m[1] . '-' . $m[2];
    }

    /** Numéro local 0XXXXXXXX : préfixes +241 / 00241 / 241 / 0 tolérés, ou 8 chiffres sans préfixe. */
    public static function normalizePhone(string $raw): ?string
    {
        $digits = preg_replace('/\D+/', '', $raw) ?? '';
        if (strlen($digits) === 8 && !str_starts_with($digits, '0')) {
            $digits = '0' . $digits;
        }
        return Phone::normalize($digits);
    }

    /** Comparaison en temps constant des deux numéros normalisés. */
    public static function phonesMatch(string $stored, string $given): bool
    {
        $a = self::normalizePhone($stored);
        $b = self::normalizePhone($given);
        if ($a === null || $b === null) {
            return false;
        }
        return hash_equals($a, $b);
    }

    /** Vrai si l'IP ou le n° de commande a épuisé ses essais. */
    public static function isLimited(string $ip, ?string $number): bool
    {
        if (RateLimiter::tooMany(self::BUCKET_IP, $ip, self::MAX_ATTEMPTS, self::WINDOW)) {
            return true;
        }
        return $number !== null && RateLimiter::tooMany(self::BUCKET_NUMBER, $number, self::MAX_ATTEMPTS, self::WINDOW);
    }

    /** Compte un essai pour l'IP et, si le n° est valide, pour ce n°. */
    public static function recordAttempt(string $ip, ?string $number): void
    {
        RateLimiter::hit(self::BUCKET_IP, $ip);
        if ($number !== null) {
            RateLimiter::hit(self::BUCKET_NUMBER, $number);
        }
    }

    /** Jeton public de la commande si n° et téléphone correspondent, sinon null. */
    public function find(string $rawNumber, string $rawPhone): ?string
    {
        $number = self::normalizeNumber($rawNumber);
        $phone = self::normalizePhone($rawPhone);
        $order = $number !== null ? $this->orders->findByNumber($number) : null;

        // Comparaison faite même sans commande (valeur factice) pour ne pas trahir l'existence du n° par le temps de réponse.
        $stored = $order !== null ? (string) $order['customer_phone'] : '000000000';
        $match = self::phonesMatch($stored, $phone ?? '');

        return ($order !== null && $phone !== null && $match) ? (string) $order['public_token'] : null;
    }
}
