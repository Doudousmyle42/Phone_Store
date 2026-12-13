<?php
declare(strict_types=1);

namespace App\Controllers;

use App\Core\Settings;
use App\Repositories\ProductRepository;
use App\Support\Catalog;

/** Page d'accueil : hero, rayons, promos, nouveautés, mode d'emploi, boutique. */
final class HomeController
{
    /** Icône du sprite par catégorie. */
    private const ICONS = [
        'telephones'  => 'i-telephone',
        'tablettes'   => 'i-tablette',
        'tv'          => 'i-tv',
        'accessoires' => 'i-casque',
    ];

    public function index(array $params): void
    {
        $repo = new ProductRepository();
        $promos = $repo->promos(8);
        $latest = $repo->latest(8);

        // Nombre de produits actifs par rayon.
        $counts = array_fill_keys(array_keys(Catalog::CATEGORIES), 0);
        foreach ($repo->search([]) as $row) {
            if (isset($counts[$row['category']])) {
                $counts[$row['category']]++;
            }
        }

        $rayons = [];
        foreach (Catalog::CATEGORIES as $key => $label) {
            $rayons[] = [
                'key'   => $key,
                'label' => $label,
                'icon'  => self::ICONS[$key] ?? 'i-casque',
                'count' => $counts[$key],
            ];
        }

        // Produit mis en avant : un « prix fou » de préférence, sinon la première promo.
        $hero = null;
        foreach ($promos as $p) {
            if ($p['badge'] === 'prix-fou' && $p['stock'] > 0) {
                $hero = $p;
                break;
            }
        }
        $hero ??= $promos[0] ?? null;

        view('public/home', [
            'title'           => setting('shop_name', 'Phone Store') . ' — ' . setting('slogan', 'Qualité à prix fous') . ' · Libreville',
            'metaDescription' => 'Téléphones, tablettes, TV et accessoires neufs à Libreville. Paiement Airtel Money ou Moov Money, livraison ou retrait en boutique.',
            'pageCss'         => ['home.css'],
            'activeNav'       => 'accueil',
            'hero'            => $hero,
            'rayons'          => $rayons,
            'promos'          => $promos,
            'latest'          => $latest,
            'feeAkandaOwendo' => Settings::int('fee_akanda_owendo'),
        ], 'public');
    }
}
