<?php
declare(strict_types=1);

use App\Core\Config;

test('e() échappe < > " \' &', function () {
    assert_same('&lt;a href=&quot;x&quot;&gt;&amp; l&apos;ami', e('<a href="x">& l\'ami'));
    assert_same('', e(null));
});

test('money(50000)', function () {
    assert_same("50\u{00A0}000\u{00A0}FCFA", money(50000));
    assert_same("0\u{00A0}FCFA", money(0));
});

test('url() sans et avec base_url', function () {
    Config::set('app.base_url', '');
    assert_same('/catalogue', url('/catalogue'));
    assert_same('/catalogue?q=a+b', url('/catalogue', ['q' => 'a b', 'vide' => '', 'nul' => null]));
    Config::set('app.base_url', '/boutique/');
    assert_same('/boutique/catalogue', url('catalogue'));
    Config::set('app.base_url', '');
});

test('wa_link encode le message', function () {
    fresh_db();
    $l = wa_link('Salut ça va & toi ?');
    assert_true(str_starts_with($l, 'https://wa.me/24174399839?text='));
    assert_true(str_contains($l, rawurlencode('Salut ça va & toi ?')));
    assert_same('https://wa.me/24174399839', wa_link());
});

test('product_image_url rejette un nom dangereux', function () {
    assert_true(str_contains(product_image_url('../x.php'), 'placeholder-produit.svg'));
    assert_true(str_contains(product_image_url(null), 'placeholder-produit.svg'));
    assert_true(str_contains(product_image_url('A.WEBP'), 'placeholder-produit.svg'));
    assert_same('/uploads/products/abc123.webp', product_image_url('abc123.webp'));
});

test('input() trim et tronque ; query_param ignore les tableaux', function () {
    $_POST = ['a' => '  bonjour  ', 'b' => ['x']];
    assert_same('bonj', input('a', 4));
    assert_same('', input('b'));
    $_GET = ['q' => ['x']];
    assert_same('', query_param('q'));
    $_POST = [];
    $_GET = [];
});
