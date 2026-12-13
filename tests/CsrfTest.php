<?php
declare(strict_types=1);

use App\Core\Csrf;

test('token stable dans la session, 64 hex', function () {
    $_SESSION = [];
    $t = Csrf::token();
    assert_true(preg_match('/^[a-f0-9]{64}$/', $t) === 1);
    assert_same($t, Csrf::token());
});

test('isValid accepte le bon jeton, refuse le reste', function () {
    $_SESSION = [];
    $t = Csrf::token();
    assert_true(Csrf::isValid($t));
    assert_true(!Csrf::isValid('autre'));
    assert_true(!Csrf::isValid(null));
    assert_true(!Csrf::isValid(''));
    $_SESSION = [];
    assert_true(!Csrf::isValid($t), 'session vide');
});

test('rotate change le jeton', function () {
    $_SESSION = [];
    $t = Csrf::token();
    Csrf::rotate();
    assert_true($t !== Csrf::token());
});

test('csrf_field contient _csrf', function () {
    $_SESSION = [];
    $f = csrf_field();
    assert_true(str_contains($f, 'name="_csrf"') && str_contains($f, Csrf::token()));
});
