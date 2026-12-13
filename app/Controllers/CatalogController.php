<?php
declare(strict_types=1);

namespace App\Controllers;

use App\Repositories\ProductRepository;
use App\Support\Catalog;

/** Catalogue : filtres en formulaire GET (fonctionne sans JavaScript). */
final class CatalogController
{
    public function index(array $params): void
    {
        // Valeurs lues puis validées contre les listes blanches ; une valeur invalide est ignorée.
        $categorie = (string) ($params['categorie'] ?? query_param('categorie'));
        $categorie = isset(Catalog::CATEGORIES[$categorie]) ? $categorie : '';

        $marque = query_param('marque');
        $marque = isset(Catalog::BRANDS[$marque]) ? $marque : '';

        $q = query_param('q', 80);

        $tri = query_param('tri');
        $tri = isset(Catalog::SORTS[$tri]) ? $tri : 'recent';

        $products = (new ProductRepository())->search([
            'categorie' => $categorie,
            'marque'    => $marque,
            'q'         => $q,
            'tri'       => $tri,
        ]);

        // Construit l'URL de la page pour un état de filtres donné.
        $link = static function (string $cat, string $brand, string $query, string $sort): string {
            $path = $cat !== '' ? '/' . $cat : '/catalogue';
            return url($path, [
                'marque' => $brand,
                'q'      => $query,
                'tri'    => $sort !== 'recent' ? $sort : '',
            ]);
        };

        // Filtres actifs avec leur lien de retrait.
        $actifs = [];
        if ($categorie !== '') {
            $actifs[] = ['label' => Catalog::categoryLabel($categorie), 'url' => $link('', $marque, $q, $tri)];
        }
        if ($marque !== '') {
            $actifs[] = ['label' => Catalog::brandLabel($marque), 'url' => $link($categorie, '', $q, $tri)];
        }
        if ($q !== '') {
            $actifs[] = ['label' => '« ' . $q . ' »', 'url' => $link($categorie, $marque, '', $tri)];
        }

        $categoryUrls = [];
        foreach (array_keys(Catalog::CATEGORIES) as $key) {
            $categoryUrls[$key] = $link($key, $marque, $q, $tri);
        }

        if ($categorie !== '') {
            $titre = Catalog::categoryLabel($categorie);
        } elseif ($q !== '') {
            $titre = 'Résultats de recherche';
        } else {
            $titre = 'Catalogue';
        }

        // Message WhatsApp quand rien n'est trouvé.
        $cherche = $q !== '' ? $q : ($categorie !== '' ? Catalog::categoryLabel($categorie) : 'un produit');
        $waVide = wa_link('Bonjour Phone Store, je cherche : ' . $cherche . '. Vous l\'avez en boutique ?');

        view('public/catalogue', [
            'title'           => $titre . ' — ' . setting('shop_name', 'Phone Store') . ' Libreville',
            'metaDescription' => 'Tous les produits neufs ' . setting('shop_name', 'Phone Store') . ' à Libreville, prix en FCFA. Téléphones, tablettes, TV et accessoires.',
            'pageCss'         => ['catalogue.css'],
            'pageJs'          => [],
            'activeNav'       => 'catalogue',
            'titre'           => $titre,
            'products'        => $products,
            'categorie'       => $categorie,
            'marque'          => $marque,
            'q'               => $q,
            'tri'             => $tri,
            'actifs'          => $actifs,
            'allUrl'          => $link('', $marque, $q, $tri),
            'categoryUrls'    => $categoryUrls,
            'formAction'      => url($categorie !== '' ? '/' . $categorie : '/catalogue'),
            'resetUrl'        => url('/catalogue'),
            'waVide'          => $waVide,
        ], 'public');
    }
}
