<?php
declare(strict_types=1);

namespace App\Controllers;

use App\Core\Settings;
use App\Repositories\ProductRepository;
use App\Support\Catalog;

/** Fiche produit. */
final class ProductController
{
    public function show(array $params): void
    {
        $repo = new ProductRepository();
        $product = $repo->findBySlug((string) ($params['slug'] ?? ''));
        if ($product === null) {
            abort(404);
        }

        $description = trim((string) ($product['short_description'] ?? ''));
        if ($description === '') {
            $description = $product['name'] . ' à ' . money((int) $product['price']) . ' chez ' . setting('shop_name', 'Phone Store') . ', Libreville.';
        }

        view('public/produit', [
            'title'           => $product['name'] . ' — ' . money((int) $product['price']) . ' · ' . setting('shop_name', 'Phone Store'),
            'metaDescription' => mb_substr($description, 0, 160),
            'pageCss'         => ['produit.css'],
            'activeNav'       => 'catalogue',
            'product'         => $product,
            'categoryLabel'   => Catalog::categoryLabel((string) $product['category']),
            'specs'           => self::parseSpecs((string) ($product['specs'] ?? '')),
            'similar'         => $repo->similar($product, 4),
            'maxQuantity'     => max(1, min(10, (int) $product['stock'])),
            'feeAkandaOwendo' => Settings::int('fee_akanda_owendo'),
        ], 'public');
    }

    /**
     * Transforme le texte « clé: valeur » (une ligne par caractéristique) en paires.
     *
     * @return list<array{0:string,1:string}>
     */
    private static function parseSpecs(string $specs): array
    {
        $rows = [];
        foreach (preg_split('/\R/u', $specs) ?: [] as $line) {
            $line = trim($line);
            if ($line === '') {
                continue;
            }
            $pos = strpos($line, ':');
            if ($pos === false) {
                $rows[] = ['Détail', $line];
                continue;
            }
            $key = trim(substr($line, 0, $pos));
            $value = trim(substr($line, $pos + 1));
            if ($key !== '' && $value !== '') {
                $rows[] = [$key, $value];
            }
        }
        return $rows;
    }
}
