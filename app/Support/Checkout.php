<?php
declare(strict_types=1);

namespace App\Support;

use App\Core\Settings;

/** Modes de remise et moyens de paiement (tunnel de commande). */
final class Checkout
{
    public const DELIVERY_MODES = [
        'livraison-libreville'    => 'Livraison à Libreville',
        'livraison-akanda-owendo' => 'Livraison Akanda / Owendo',
        'retrait'                 => 'Retrait en boutique',
        'reservation'             => 'Réservation (je passe en boutique)',
    ];

    public const PAYMENT_METHODS = [
        'airtel'  => 'Airtel Money',
        'moov'    => 'Moov Money',
        'especes' => 'Paiement à la livraison ou en boutique',
    ];

    /** Les modes de livraison exigent une adresse (quartier + repères). */
    public static function needsAddress(string $mode): bool
    {
        return str_starts_with($mode, 'livraison-');
    }

    /** Frais de livraison en FCFA selon les réglages. */
    public static function deliveryFee(string $mode): int
    {
        return match ($mode) {
            'livraison-libreville'    => Settings::int('fee_libreville', 2500),
            'livraison-akanda-owendo' => Settings::int('fee_akanda_owendo', 3000),
            default                   => 0,
        };
    }

    public static function isValidDelivery(string $mode): bool
    {
        return isset(self::DELIVERY_MODES[$mode]);
    }

    public static function isValidPayment(string $method): bool
    {
        return isset(self::PAYMENT_METHODS[$method]);
    }
}
