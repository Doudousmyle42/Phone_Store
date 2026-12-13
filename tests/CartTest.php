<?php
declare(strict_types=1);

use App\Services\Cart;

function cart(): void
{
    require_class(Cart::class);
    require_class(\App\Repositories\ProductRepository::class);
}

test('add / set / remove / count', function () {
    cart();
    fresh_db();
    Cart::add(1);
    Cart::add(1, 2);
    Cart::add(2);
    assert_same([1 => 3, 2 => 1], Cart::items());
    assert_same(4, Cart::count());
    Cart::set(1, 5);
    assert_same(6, Cart::count());
    Cart::set(1, 0);
    assert_same([2 => 1], Cart::items());
    Cart::remove(2);
    assert_same(0, Cart::count());
    Cart::add(3);
    Cart::clear();
    assert_same([], Cart::items());
});

test('plafond 10 par ligne', function () {
    cart();
    fresh_db();
    Cart::add(1, 8);
    Cart::add(1, 8);
    assert_same(10, Cart::items()[1]);
    Cart::set(1, 99);
    assert_same(10, Cart::items()[1]);
});

test('quantités invalides', function () {
    cart();
    fresh_db();
    Cart::add(1, 0);
    Cart::add(1, -3);
    assert_same(0, Cart::count());
    Cart::set(1, -2);
    assert_same(0, Cart::count());
});

test('count = 0 sans session', function () {
    cart();
    fresh_db();
    unset($_SESSION);
    assert_same(0, Cart::count());
    $_SESSION = [];
});

test('details : retire inactif/supprimé, plafonne au stock, totaux', function () {
    cart();
    $pdo = fresh_db();
    $a = insert_product($pdo, ['price' => 10000, 'stock' => 2]);
    $b = insert_product($pdo, ['price' => 5000, 'stock' => 9]);
    $c = insert_product($pdo, ['is_active' => 0]);
    Cart::add($a, 5);
    Cart::add($b, 2);
    Cart::add($c, 1);
    Cart::add(9999, 1);
    $d = Cart::details();
    assert_same(2, count($d['lines']));
    $byId = [];
    foreach ($d['lines'] as $l) {
        $byId[(int) $l['product']['id']] = $l;
    }
    assert_same(2, $byId[$a]['quantity']);
    assert_same(20000, $byId[$a]['line_total']);
    assert_same(10000, $byId[$b]['line_total']);
    assert_same(30000, $d['subtotal']);
    assert_same(4, $d['count']);
});

test('plafond effectif = min(stock, MAX_QUANTITY) dans details', function () {
    cart();
    $pdo = fresh_db();
    $a = insert_product($pdo, ['stock' => 50]);
    $_SESSION['cart'][$a] = 99;
    $d = Cart::details();
    assert_same(Cart::MAX_QUANTITY, $d['lines'][0]['quantity']);
    assert_same($a, (int) $d['lines'][0]['product']['id']);
});
