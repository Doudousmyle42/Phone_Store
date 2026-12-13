<?php
/**
 * Table des routes. Chaque contrôleur expose des méthodes publiques recevant array $params.
 */
declare(strict_types=1);

use App\Controllers\Admin\AuthController;
use App\Controllers\Admin\DashboardController;
use App\Controllers\Admin\OrdersController;
use App\Controllers\Admin\ProductsController;
use App\Controllers\Admin\SettingsController;
use App\Controllers\CartController;
use App\Controllers\CatalogController;
use App\Controllers\CheckoutController;
use App\Controllers\HomeController;
use App\Controllers\PageController;
use App\Controllers\ProductController;
use App\Controllers\TrackingController;
use App\Core\Router;

return static function (Router $r): void {
    // --- Public ---
    $r->get('/', [HomeController::class, 'index']);
    $r->get('/catalogue', [CatalogController::class, 'index']);
    foreach (array_keys(App\Support\Catalog::CATEGORIES) as $categorie) {
        $r->get('/' . $categorie, [CatalogController::class, 'index'], ['defaults' => ['categorie' => $categorie]]);
    }
    $r->get('/produit/{slug}', [ProductController::class, 'show']);

    $r->get('/panier', [CartController::class, 'show']);
    $r->post('/panier/ajouter', [CartController::class, 'add']);
    $r->post('/panier/modifier', [CartController::class, 'update']);
    $r->post('/panier/retirer', [CartController::class, 'remove']);

    $r->get('/commande', [CheckoutController::class, 'form']);
    $r->post('/commande', [CheckoutController::class, 'submit']);
    $r->get('/commande/recue/{token}', [CheckoutController::class, 'received']);
    $r->post('/commande/recue/{token}/reference', [CheckoutController::class, 'reference']);
    $r->get('/suivi', [TrackingController::class, 'form']);
    $r->post('/suivi', [TrackingController::class, 'submit']);

    $r->get('/reparations', [PageController::class, 'repairs']);
    $r->get('/boutique', [PageController::class, 'shop']);
    $r->get('/mentions-legales', [PageController::class, 'legal']);
    $r->get('/confidentialite', [PageController::class, 'privacy']);

    // --- Administration ---
    $r->get('/admin/connexion', [AuthController::class, 'form']);
    $r->post('/admin/connexion', [AuthController::class, 'login']);
    $r->post('/admin/deconnexion', [AuthController::class, 'logout'], ['auth' => true]);

    $r->get('/admin', [DashboardController::class, 'index'], ['auth' => true]);
    $r->get('/admin/commandes', [OrdersController::class, 'index'], ['auth' => true]);
    $r->get('/admin/commandes/{id}', [OrdersController::class, 'show'], ['auth' => true]);
    $r->post('/admin/commandes/{id}/statut', [OrdersController::class, 'updateStatus'], ['auth' => true]);

    $r->get('/admin/produits', [ProductsController::class, 'index'], ['auth' => true]);
    $r->get('/admin/produits/nouveau', [ProductsController::class, 'create'], ['auth' => true]);
    $r->post('/admin/produits', [ProductsController::class, 'store'], ['auth' => true]);
    $r->get('/admin/produits/{id}', [ProductsController::class, 'edit'], ['auth' => true]);
    $r->post('/admin/produits/{id}', [ProductsController::class, 'update'], ['auth' => true]);
    $r->post('/admin/produits/{id}/stock', [ProductsController::class, 'stock'], ['auth' => true]);
    $r->post('/admin/produits/{id}/supprimer', [ProductsController::class, 'destroy'], ['auth' => true]);
    $r->post('/admin/produits/{id}/photos/{image}/supprimer', [ProductsController::class, 'deletePhoto'], ['auth' => true]);

    $r->get('/admin/reglages', [SettingsController::class, 'edit'], ['auth' => true]);
    $r->post('/admin/reglages', [SettingsController::class, 'update'], ['auth' => true]);
};
