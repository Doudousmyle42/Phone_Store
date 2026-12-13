<?php
declare(strict_types=1);

use App\Core\HttpException;
use App\Core\Router;

final class FakeCtl
{
    public static array $calls = [];
    public function show(array $p): void { self::$calls[] = ['show', $p]; }
    public function save(array $p): void { self::$calls[] = ['save', $p]; }
}

function make_router(): Router
{
    $r = new Router();
    $r->get('/produit/{slug}', [FakeCtl::class, 'show']);
    $r->get('/catalogue', [FakeCtl::class, 'show'], ['defaults' => ['categorie' => 'tv']]);
    $r->post('/panier', [FakeCtl::class, 'save']);
    return $r;
}

test('Router::normalize', function () {
    assert_same('/', Router::normalize('/'));
    assert_same('/catalogue', Router::normalize('/catalogue/?q=1'));
    assert_same('/a b', Router::normalize('/a%20b'));
    \App\Core\Config::set('app.base_url', '/boutique');
    assert_same('/catalogue', Router::normalize('/boutique/catalogue'));
    \App\Core\Config::set('app.base_url', '');
});

test('route {slug} reçoit le paramètre', function () {
    FakeCtl::$calls = [];
    make_router()->dispatch('GET', '/produit/iphone-13');
    assert_same(['show', ['slug' => 'iphone-13']], FakeCtl::$calls[0]);
});

test('defaults de route fusionnés', function () {
    FakeCtl::$calls = [];
    make_router()->dispatch('GET', '/catalogue');
    assert_same(['categorie' => 'tv'], FakeCtl::$calls[0][1]);
});

test('404 route inconnue', function () {
    $e = assert_throws(HttpException::class, fn () => make_router()->dispatch('GET', '/nulle-part'));
    assert_same(404, $e->status);
});

test('405 mauvaise méthode', function () {
    $e = assert_throws(HttpException::class, fn () => make_router()->dispatch('GET', '/panier'));
    assert_same(405, $e->status);
});

test('POST sans _csrf => 419', function () {
    $_SESSION = ['_csrf' => 'abc'];
    $_POST = [];
    $e = assert_throws(HttpException::class, fn () => make_router()->dispatch('POST', '/panier'));
    assert_same(419, $e->status);
    $_POST = ['_csrf' => 'faux'];
    $e = assert_throws(HttpException::class, fn () => make_router()->dispatch('POST', '/panier'));
    assert_same(419, $e->status);
});

test('POST avec bon _csrf passe', function () {
    FakeCtl::$calls = [];
    $_SESSION = ['_csrf' => 'abc'];
    $_POST = ['_csrf' => 'abc'];
    make_router()->dispatch('POST', '/panier');
    assert_same('save', FakeCtl::$calls[0][0]);
    $_POST = [];
});
