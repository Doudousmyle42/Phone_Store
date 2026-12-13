<?php
declare(strict_types=1);

namespace App\Support;

/** Référentiels du catalogue (clés stockées en base, libellés affichés). */
final class Catalog
{
    public const CATEGORIES = [
        'telephones'  => 'Téléphones',
        'tablettes'   => 'Tablettes',
        'tv'          => 'TV',
        'accessoires' => 'Accessoires',
    ];

    /** Noms de marques en texte seulement : aucun logo (charte). */
    public const BRANDS = [
        'tecno'   => 'Tecno',
        'samsung' => 'Samsung',
        'huawei'  => 'Huawei',
        'iphone'  => 'iPhone',
        'pixel'   => 'Pixel',
        'redmi'   => 'Redmi',
        'autre'   => 'Autre',
    ];

    /** Un seul badge commercial par produit. */
    public const BADGES = [
        'nouveau'  => 'Nouveau',
        'promo'    => 'Promo',
        'prix-fou' => 'Prix fou',
    ];

    public const SORTS = [
        'recent'    => 'Nouveautés',
        'prix-asc'  => 'Prix croissant',
        'prix-desc' => 'Prix décroissant',
    ];

    public static function categoryLabel(string $key): string
    {
        return self::CATEGORIES[$key] ?? $key;
    }

    public static function brandLabel(string $key): string
    {
        return self::BRANDS[$key] ?? $key;
    }
}
