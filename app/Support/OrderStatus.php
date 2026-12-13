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

    /** Étapes de la frise client, dans l'ordre (« annulée » est affichée à part). */
    public const TIMELINE = [
        self::NOUVELLE   => 'Commande reçue',
        self::A_VERIFIER => 'Paiement à vérifier',
        self::PAYEE      => 'Payée',
        self::PRETE      => 'Prête',
        self::LIVREE     => 'Livrée / remise',
    ];

    /**
     * Frise client : chaque étape avec son état « fait », « actuel » ou « a-venir ».
     * Commande annulée ou statut inconnu : liste vide.
     *
     * @return list<array{key:string,label:string,state:string}>
     */
    public static function timeline(string $status): array
    {
        $keys = array_keys(self::TIMELINE);
        $position = array_search($status, $keys, true);
        if ($position === false) {
            return [];
        }
        $steps = [];
        foreach ($keys as $i => $key) {
            $state = $i < $position ? 'fait' : ($i === $position ? 'actuel' : 'a-venir');
            $steps[] = ['key' => $key, 'label' => self::TIMELINE[$key], 'state' => $state];
        }
        return $steps;
    }

    /** Le client peut encore saisir sa référence Mobile Money (paiement pas encore validé). */
    public static function awaitsPayment(string $status): bool
    {
        return $status === self::NOUVELLE || $status === self::A_VERIFIER;
    }
}
