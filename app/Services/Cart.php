<?php
declare(strict_types=1);

namespace App\Services;

use App\Repositories\ProductRepository;

/**
 * Panier stocké en session : $_SESSION['cart'] = [product_id => quantité].
 * Les prix ne sont jamais stockés : ils sont relus en base à chaque affichage.
 */
final class Cart
{
    public const MAX_QUANTITY = 10;

    public static function add(int $productId, int $qty = 1): void
    {
        if ($productId <= 0 || $qty <= 0) {
            return;
        }
        $items = self::items();
        self::store($productId, ($items[$productId] ?? 0) + $qty);
    }

    /** Fixe la quantité d'une ligne (0 = retirer). */
    public static function set(int $productId, int $qty): void
    {
        if ($productId <= 0) {
            return;
        }
        if ($qty <= 0) {
            self::remove($productId);
            return;
        }
        self::store($productId, $qty);
    }

    public static function remove(int $productId): void
    {
        unset($_SESSION['cart'][$productId]);
    }

    public static function clear(): void
    {
        unset($_SESSION['cart']);
    }

    /** @return array<int,int> product_id => quantité */
    public static function items(): array
    {
        $raw = $_SESSION['cart'] ?? [];
        if (!is_array($raw)) {
            return [];
        }
        $items = [];
        foreach ($raw as $id => $qty) {
            $id = (int) $id;
            $qty = (int) $qty;
            if ($id > 0 && $qty > 0) {
                $items[$id] = min($qty, self::MAX_QUANTITY);
            }
        }
        return $items;
    }

    /** Somme des quantités ; 0 sans session active. */
    public static function count(): int
    {
        return array_sum(self::items());
    }

    /**
     * Lignes détaillées avec les données produit à jour.
     * Produits inactifs ou supprimés retirés ; quantité plafonnée au stock.
     *
     * @return array{lines: list<array{product: array, quantity: int, line_total: int, available: bool}>, subtotal: int, count: int}
     */
    public static function details(): array
    {
        $items = self::items();
        $lines = [];
        $subtotal = 0;
        $count = 0;
        if ($items !== []) {
            $products = (new ProductRepository())->findManyByIds(array_keys($items));
            foreach ($items as $id => $qty) {
                $product = $products[$id] ?? null;
                if ($product === null || (int) $product['is_active'] !== 1) {
                    self::remove($id);
                    continue;
                }
                $stock = (int) $product['stock'];
                $available = $stock > 0;
                $quantity = $available ? min($qty, $stock, self::MAX_QUANTITY) : 0;
                $lineTotal = $quantity * (int) $product['price'];
                $subtotal += $lineTotal;
                $count += $quantity;
                $lines[] = [
                    'product'    => $product,
                    'quantity'   => $quantity,
                    'line_total' => $lineTotal,
                    'available'  => $available,
                ];
            }
        }
        return ['lines' => $lines, 'subtotal' => $subtotal, 'count' => $count];
    }

    private static function store(int $productId, int $qty): void
    {
        $_SESSION['cart'][$productId] = max(1, min($qty, self::MAX_QUANTITY));
    }
}
