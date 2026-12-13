<?php
declare(strict_types=1);

namespace App\Controllers;

use App\Repositories\ProductRepository;
use App\Services\Cart;

/** Panier : affichage, ajout, modification de quantité, retrait. */
final class CartController
{
    public function show(array $params): void
    {
        $cart = Cart::details();
        $hasUnavailable = false;
        foreach ($cart['lines'] as $line) {
            if (!$line['available']) {
                $hasUnavailable = true;
                break;
            }
        }
        view('checkout/panier', [
            'title'          => 'Ton panier — ' . setting('shop_name', 'Phone Store'),
            'metaDescription' => '',
            'pageCss'        => ['tunnel.css'],
            'pageJs'         => ['checkout.js'],
            'noindex'        => true,
            'cart'           => $cart,
            'hasUnavailable' => $hasUnavailable,
        ], 'tunnel');
    }

    public function add(array $params): void
    {
        $productId = $this->intParam('product_id', 1, PHP_INT_MAX);
        $quantity = $this->intParam('quantity', 1, Cart::MAX_QUANTITY);
        if ($productId === null || $quantity === null) {
            flash('erreur', 'Ajout impossible : quantité ou produit invalide.');
            redirect('/panier');
        }

        $product = (new ProductRepository())->findById($productId);
        if ($product === null || (int) $product['is_active'] !== 1) {
            flash('erreur', 'Ce produit n\'existe plus.');
            redirect('/panier');
        }
        $stock = (int) $product['stock'];
        if ($stock <= 0) {
            flash('erreur', 'Ce produit est épuisé pour le moment.');
            redirect('/panier');
        }

        // Plafond effectif : stock disponible, et 10 par article au maximum.
        $cap = min($stock, Cart::MAX_QUANTITY);
        $already = Cart::items()[$productId] ?? 0;
        if ($already + $quantity > $cap) {
            Cart::set($productId, $cap);
            flash('info', $stock < Cart::MAX_QUANTITY
                ? 'Il n\'en reste que ' . $stock . ' en stock : on a ajusté la quantité.'
                : 'Tu peux commander ' . Cart::MAX_QUANTITY . ' exemplaires maximum par article : on a ajusté la quantité.');
            redirect('/panier');
        }
        Cart::add($productId, $quantity);
        flash('succes', 'Ajouté au panier');
        redirect('/panier');
    }

    public function update(array $params): void
    {
        $productId = $this->intParam('product_id', 1, PHP_INT_MAX);
        $quantity = $this->intParam('quantity', 0, Cart::MAX_QUANTITY);
        if ($productId === null || $quantity === null) {
            flash('erreur', 'Quantité invalide.');
            redirect('/panier');
        }
        if (!isset(Cart::items()[$productId])) {
            redirect('/panier');
        }
        if ($quantity > 0) {
            $product = (new ProductRepository())->findById($productId);
            $stock = $product !== null ? (int) $product['stock'] : 0;
            $cap = min($stock, Cart::MAX_QUANTITY);
            if ($stock > 0 && $quantity > $cap) {
                $quantity = $cap;
                flash('info', $stock < Cart::MAX_QUANTITY
                    ? 'Il n\'en reste que ' . $stock . ' en stock : on a ajusté la quantité.'
                    : 'Tu peux commander ' . Cart::MAX_QUANTITY . ' exemplaires maximum par article : on a ajusté la quantité.');
            }
        }
        Cart::set($productId, $quantity);
        redirect('/panier');
    }

    public function remove(array $params): void
    {
        $productId = $this->intParam('product_id', 1, PHP_INT_MAX);
        if ($productId !== null) {
            Cart::remove($productId);
            flash('info', 'Article retiré du panier.');
        }
        redirect('/panier');
    }

    /** Entier POST borné, ou null si absent / invalide. */
    private function intParam(string $key, int $min, int $max): ?int
    {
        $value = filter_var($_POST[$key] ?? null, FILTER_VALIDATE_INT, ['options' => ['min_range' => $min, 'max_range' => $max]]);
        return $value === false ? null : $value;
    }
}
