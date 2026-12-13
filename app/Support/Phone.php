<?php
declare(strict_types=1);

namespace App\Support;

/** Normalisation des numéros de téléphone gabonais. */
final class Phone
{
    /** Numéro local 0XXXXXXXX (9 chiffres) depuis 0XXXXXXXX, +241XXXXXXXX(X) ou 241…, sinon null. */
    public static function normalize(string $raw): ?string
    {
        $digits = preg_replace('/\D+/', '', $raw) ?? '';
        if (str_starts_with($digits, '00241')) {
            $digits = substr($digits, 2);
        }
        if (str_starts_with($digits, '241')) {
            $rest = substr($digits, 3);
            if (strlen($rest) === 8 || strlen($rest) === 9) {
                // 8 chiffres : on ajoute le 0 initial ; 9 chiffres : ils commencent déjà par 0.
                $digits = strlen($rest) === 8 ? '0' . $rest : $rest;
            } else {
                return null;
            }
        }
        return preg_match('/^0\d{8}$/', $digits) === 1 ? $digits : null;
    }

    /** Numéro au format international sans « + » : 241 + 8 chiffres (sans le 0 initial), ou null. */
    public static function waNumber(string $raw): ?string
    {
        $local = self::normalize($raw);
        // [À CONFIRMER : format wa.me des numéros gabonais à 9 chiffres]
        return $local === null ? null : '241' . substr($local, 1);
    }
}
