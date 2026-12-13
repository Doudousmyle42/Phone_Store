<?php
declare(strict_types=1);

namespace App\Support;

/** Statuts de commande (back-office). Classes CSS : .statut--{clé}. */
final class OrderStatus
{
    public const NOUVELLE  = 'nouvelle';
    public const A_VERIFIER = 'a-verifier';
    public const PAYEE     = 'payee';
    public const PRETE     = 'prete';
    public const LIVREE    = 'livree';
    public const ANNULEE   = 'annulee';

    public const LABELS = [
        self::NOUVELLE   => 'Nouvelle',
        self::A_VERIFIER => 'Paiement à vérifier',
        self::PAYEE      => 'Payée',
        self::PRETE      => 'Prête',
        self::LIVREE     => 'Livrée',
        self::ANNULEE    => 'Annulée',
    ];

    public static function label(string $status): string
    {
        return self::LABELS[$status] ?? $status;
    }

    public static function isValid(string $status): bool
    {
        return isset(self::LABELS[$status]);
    }
}
