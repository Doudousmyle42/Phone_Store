<?php
declare(strict_types=1);

use App\Repositories\OrderRepository;
use App\Services\OrderException;
use App\Services\OrderService;

function svc(): OrderService
{
    require_class(OrderService::class);
    require_class(OrderRepository::class);
    return new OrderService();
}

function orders(): OrderRepository
{
    require_class(OrderRepository::class);
    return new OrderRepository();
}

test('validate : cas valides', function () {
    $s = svc();
    fresh_db();
    assert_same([], $s->validate(order_data()));
    assert_same([], $s->validate(order_data(['customer_phone' => '+24174399839'])));
    assert_same([], $s->validate(order_data(['delivery_mode' => 'livraison-libreville', 'delivery_address' => 'Louis, près du marché'])));
});

test('validate : téléphone invalide', function () {
    $s = svc();
    fresh_db();
    assert_true(isset($s->validate(order_data(['customer_phone' => '12345']))['customer_phone']));
    assert_true(isset($s->validate(order_data(['customer_phone' => '']))['customer_phone']));
    assert_true(isset($s->validate(order_data(['customer_phone' => 'abcdefghi']))['customer_phone']));
});

test('validate : adresse obligatoire en livraison seulement', function () {
    $s = svc();
    fresh_db();
    assert_true(isset($s->validate(order_data(['delivery_mode' => 'livraison-akanda-owendo', 'delivery_address' => '']))['delivery_address']));
    assert_true(!isset($s->validate(order_data(['delivery_mode' => 'retrait']))['delivery_address']));
});

test('validate : nom, mode, paiement, référence, note', function () {
    $s = svc();
    fresh_db();
    assert_true(isset($s->validate(order_data(['customer_name' => '']))['customer_name']));
    assert_true(isset($s->validate(order_data(['delivery_mode' => 'drone']))['delivery_mode']));
    assert_true(isset($s->validate(order_data(['payment_method' => 'bitcoin']))['payment_method']));
    assert_true(isset($s->validate(order_data(['payment_reference' => 'a b;<x>']))['payment_reference']));
    assert_true(isset($s->validate(order_data(['payment_reference' => str_repeat('A', 61)]))['payment_reference']));
    assert_true(isset($s->validate(order_data(['customer_note' => str_repeat('x', 501)]))['customer_note']));
});

test('place : décrémente le stock, prix serveur, frais Akanda 3000', function () {
    $s = svc();
    $pdo = fresh_db();
    $p = insert_product($pdo, ['price' => 20000, 'stock' => 5]);
    $o = $s->place(order_data([
        'delivery_mode' => 'livraison-akanda-owendo', 'delivery_address' => 'Akanda',
        'price' => '1', 'unit_price' => '1', 'total' => '1',
    ]), [$p => 2]);
    assert_same(3, product_stock($pdo, $p));
    assert_same(40000, (int) $o['subtotal']);
    assert_same(3000, (int) $o['delivery_fee']);
    assert_same(43000, (int) $o['total']);
    assert_same('nouvelle', $o['status']);
    assert_same(32, strlen($o['public_token']));
    assert_same(1, count($o['items']));
    assert_same(20000, (int) $o['items'][0]['unit_price']);
});

test('place : numéros PS-année-0001 puis 0002', function () {
    $s = svc();
    $pdo = fresh_db();
    $p = insert_product($pdo, ['stock' => 10]);
    $a = $s->place(order_data(), [$p => 1]);
    $b = $s->place(order_data(), [$p => 1]);
    $y = date('Y');
    assert_same("PS-$y-0001", $a['number']);
    assert_same("PS-$y-0002", $b['number']);
    assert_true($a['public_token'] !== $b['public_token']);
});

test('place : stock insuffisant => OrderException, aucune écriture', function () {
    $s = svc();
    $pdo = fresh_db();
    $ok = insert_product($pdo, ['stock' => 5]);
    $ko = insert_product($pdo, ['stock' => 1]);
    assert_throws(OrderException::class, fn () => $s->place(order_data(), [$ok => 2, $ko => 3]));
    assert_same(5, product_stock($pdo, $ok));
    assert_same(1, product_stock($pdo, $ko));
    assert_same(0, count_rows($pdo, 'orders'));
    assert_same(0, count_rows($pdo, 'order_items'));
});

test('place : panier vide ou produit inactif => OrderException', function () {
    $s = svc();
    $pdo = fresh_db();
    $off = insert_product($pdo, ['is_active' => 0, 'stock' => 5]);
    assert_throws(OrderException::class, fn () => $s->place(order_data(), []));
    assert_throws(OrderException::class, fn () => $s->place(order_data(), [$off => 1]));
    assert_same(0, count_rows($pdo, 'orders'));
});

test('place : statut a-verifier si référence avec airtel', function () {
    $s = svc();
    $pdo = fresh_db();
    $p = insert_product($pdo, ['stock' => 5]);
    $o = $s->place(order_data(['payment_method' => 'airtel', 'payment_reference' => 'MP123456']), [$p => 1]);
    assert_same('a-verifier', $o['status']);
    $o2 = $s->place(order_data(['payment_method' => 'airtel']), [$p => 1]);
    assert_same('nouvelle', $o2['status']);
    $o3 = $s->place(order_data(['payment_method' => 'especes', 'payment_reference' => 'MP1']), [$p => 1]);
    assert_same('nouvelle', $o3['status']);
});

test('OrderRepository : annulation restitue le stock une seule fois', function () {
    $s = svc();
    $repo = orders();
    $pdo = fresh_db();
    $p = insert_product($pdo, ['stock' => 5]);
    $o = $s->place(order_data(), [$p => 3]);
    assert_same(2, product_stock($pdo, $p));
    $repo->updateStatus((int) $o['id'], 'annulee', 'client absent');
    assert_same(5, product_stock($pdo, $p));
    assert_same('annulee', $repo->findById((int) $o['id'])['status']);
    $repo->updateStatus((int) $o['id'], 'annulee');
    assert_same(5, product_stock($pdo, $p));
});

test('OrderRepository : sortir de annulee interdit', function () {
    $s = svc();
    $repo = orders();
    $pdo = fresh_db();
    $p = insert_product($pdo, ['stock' => 5]);
    $o = $s->place(order_data(), [$p => 1]);
    $repo->updateStatus((int) $o['id'], 'annulee');
    assert_throws(OrderException::class, fn () => $repo->updateStatus((int) $o['id'], 'payee'));
    assert_same('annulee', $repo->findById((int) $o['id'])['status']);
    assert_same(5, product_stock($pdo, $p));
});

test('OrderRepository : setPaymentReference', function () {
    $s = svc();
    $repo = orders();
    $pdo = fresh_db();
    $p = insert_product($pdo, ['stock' => 9]);
    $esp = $s->place(order_data(['payment_method' => 'especes']), [$p => 1]);
    assert_same(false, $repo->setPaymentReference($esp['public_token'], 'REF123'));
    $air = $s->place(order_data(['payment_method' => 'airtel']), [$p => 1]);
    assert_same(true, $repo->setPaymentReference($air['public_token'], 'REF123'));
    $r = $repo->findByToken($air['public_token']);
    assert_same('REF123', $r['payment_reference']);
    assert_same('a-verifier', $r['status']);
    $repo->updateStatus((int) $air['id'], 'payee');
    assert_same(false, $repo->setPaymentReference($air['public_token'], 'AUTRE'));
    assert_same(false, $repo->setPaymentReference('tokeninconnu', 'X'));
});

test('OrderRepository : paginate, recent, countByStatus, countToday', function () {
    $s = svc();
    $repo = orders();
    $pdo = fresh_db();
    $p = insert_product($pdo, ['stock' => 20]);
    $s->place(order_data(), [$p => 1]);
    $b = $s->place(order_data(['payment_method' => 'moov', 'payment_reference' => 'R1']), [$p => 1]);
    assert_same(2, count($repo->paginate()));
    assert_same(1, count($repo->paginate('a-verifier')));
    assert_same(1, count($repo->paginate(null, 1, 0)));
    assert_same(2, count($repo->recent(5)));
    $c = $repo->countByStatus();
    assert_same(1, $c['nouvelle'] ?? 0);
    assert_same(1, $c['a-verifier'] ?? 0);
    assert_same(2, $repo->countToday());
    assert_same(null, $repo->findByToken('inconnu'));
});

test('numérotation : compteur atomique PS-année-0001/0002/0003 dans settings', function () {
    $s = svc();
    $pdo = fresh_db();
    $p = insert_product($pdo, ['stock' => 10]);
    $y = date('Y');
    $n = [];
    for ($i = 0; $i < 3; $i++) {
        $n[] = $s->place(order_data(), [$p => 1])['number'];
    }
    assert_same(["PS-$y-0001", "PS-$y-0002", "PS-$y-0003"], $n);
    $seq = $pdo->query("SELECT setting_value FROM settings WHERE setting_key = 'order_seq_$y'")->fetchColumn();
    assert_same('3', (string) $seq);
});

test('numérotation : compteur initialisé depuis le max existant', function () {
    $s = svc();
    $pdo = fresh_db();
    $p = insert_product($pdo, ['stock' => 10]);
    $y = date('Y');
    $a = $s->place(order_data(), [$p => 1]);
    $pdo->exec("DELETE FROM settings WHERE setting_key = 'order_seq_$y'");
    $b = $s->place(order_data(), [$p => 1]);
    assert_same("PS-$y-0001", $a['number']);
    assert_same("PS-$y-0002", $b['number']);
});

test('double annulation : le stock n\'est restitué qu\'une fois', function () {
    $s = svc();
    $repo = orders();
    $pdo = fresh_db();
    $p = insert_product($pdo, ['stock' => 4]);
    $o = $s->place(order_data(), [$p => 4]);
    assert_same(0, product_stock($pdo, $p));
    $repo->updateStatus((int) $o['id'], 'annulee');
    $repo->updateStatus((int) $o['id'], 'annulee', 'doublon');
    assert_same(4, product_stock($pdo, $p));
});

test('setPaymentReference : pas d\'écrasement d\'une référence existante', function () {
    $s = svc();
    $repo = orders();
    $pdo = fresh_db();
    $p = insert_product($pdo, ['stock' => 9]);
    $o = $s->place(order_data(['payment_method' => 'moov', 'payment_reference' => 'PREMIERE']), [$p => 1]);
    assert_same(false, $repo->setPaymentReference($o['public_token'], 'SECONDE'));
    assert_same('PREMIERE', $repo->findByToken($o['public_token'])['payment_reference']);
});

test('RateLimiter : bloque au 6e hit dans la fenêtre', function () {
    require_class(\App\Services\RateLimiter::class);
    $pdo = fresh_db();
    for ($i = 0; $i < 5; $i++) {
        assert_same(false, \App\Services\RateLimiter::tooMany('commande', '1.2.3.4', 5, 3600));
        \App\Services\RateLimiter::hit('commande', '1.2.3.4');
    }
    assert_true(\App\Services\RateLimiter::tooMany('commande', '1.2.3.4', 5, 3600));
    assert_same(false, \App\Services\RateLimiter::tooMany('commande', '5.6.7.8', 5, 3600));
    assert_same(false, \App\Services\RateLimiter::tooMany('reference', '1.2.3.4', 5, 3600));
    // Hits hors fenêtre ignorés, lignes de plus de 24 h purgées au prochain hit.
    $pdo->prepare('INSERT INTO rate_limits (bucket, ip, hit_at) VALUES (:b, :i, :t)')->execute([':b' => 'x', ':i' => '9.9.9.9', ':t' => time() - 90000]);
    assert_same(false, \App\Services\RateLimiter::tooMany('x', '9.9.9.9', 1, 3600));
    \App\Services\RateLimiter::hit('x', '8.8.8.8');
    assert_same(0, (int) $pdo->query("SELECT COUNT(*) FROM rate_limits WHERE ip = '9.9.9.9'")->fetchColumn());
});
