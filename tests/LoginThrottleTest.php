<?php
declare(strict_types=1);

use App\Services\LoginThrottle;

function thr(): void
{
    require_class(LoginThrottle::class);
}

test('5 échecs => bloqué, 4 => pas encore', function () {
    thr();
    fresh_db();
    for ($i = 0; $i < 4; $i++) {
        LoginThrottle::hit('1.1.1.1', 'admin');
    }
    assert_true(!LoginThrottle::tooManyAttempts('1.1.1.1', 'admin'));
    LoginThrottle::hit('1.1.1.1', 'admin');
    assert_true(LoginThrottle::tooManyAttempts('1.1.1.1', 'admin'));
});

test('clear débloque', function () {
    thr();
    fresh_db();
    for ($i = 0; $i < 5; $i++) {
        LoginThrottle::hit('1.1.1.1', 'admin');
    }
    LoginThrottle::clear('1.1.1.1', 'admin');
    assert_true(!LoginThrottle::tooManyAttempts('1.1.1.1', 'admin'));
});

test('autre IP et autre identifiant non bloqués', function () {
    thr();
    fresh_db();
    for ($i = 0; $i < 5; $i++) {
        LoginThrottle::hit('1.1.1.1', 'admin');
    }
    assert_true(!LoginThrottle::tooManyAttempts('2.2.2.2', 'autre'));
});

test('blocage par IP seule (20) ou par identifiant seul (50)', function () {
    thr();
    fresh_db();
    for ($i = 0; $i < 19; $i++) {
        LoginThrottle::hit('3.3.3.3', 'u' . $i);
    }
    assert_true(!LoginThrottle::tooManyAttempts('3.3.3.3', 'nouveau'), '19 : pas bloqué');
    LoginThrottle::hit('3.3.3.3', 'u19');
    assert_true(LoginThrottle::tooManyAttempts('3.3.3.3', 'nouveau'), 'par IP');

    for ($i = 0; $i < 49; $i++) {
        LoginThrottle::hit('10.0.' . intdiv($i, 250) . '.' . $i, 'cible');
    }
    assert_true(!LoginThrottle::tooManyAttempts('8.8.8.8', 'cible'), '49 : pas bloqué');
    LoginThrottle::hit('10.1.0.1', 'cible');
    assert_true(LoginThrottle::tooManyAttempts('8.8.8.8', 'cible'), 'par identifiant');
});

test('couple bloqué à 5, autre IP même identifiant non bloquée', function () {
    thr();
    fresh_db();
    for ($i = 0; $i < 5; $i++) {
        LoginThrottle::hit('5.5.5.5', 'gerante');
    }
    assert_true(LoginThrottle::tooManyAttempts('5.5.5.5', 'gerante'), 'couple');
    assert_true(!LoginThrottle::tooManyAttempts('6.6.6.6', 'gerante'), 'autre IP');
});

test('identifiant en majuscules = même compteur', function () {
    thr();
    fresh_db();
    for ($i = 0; $i < 3; $i++) {
        LoginThrottle::hit('7.7.7.7', 'Gerante');
    }
    for ($i = 0; $i < 2; $i++) {
        LoginThrottle::hit('7.7.7.7', 'GERANTE');
    }
    assert_true(LoginThrottle::tooManyAttempts('7.7.7.7', 'gerante'));
});

test('identifiant de 100 caractères accepté sans erreur', function () {
    thr();
    fresh_db();
    $long = str_repeat('é', 100);
    LoginThrottle::hit('7.7.7.7', $long);
    assert_true(!LoginThrottle::tooManyAttempts('7.7.7.7', $long));
    LoginThrottle::clear('7.7.7.7', $long);
});

test('échecs anciens (> 15 min) ignorés', function () {
    thr();
    $pdo = fresh_db();
    $old = time() - 3600;
    for ($i = 0; $i < 6; $i++) {
        $pdo->exec("INSERT INTO login_attempts (ip, username, attempted_at) VALUES ('4.4.4.4', 'vieux', $old)");
    }
    assert_true(!LoginThrottle::tooManyAttempts('4.4.4.4', 'vieux'));
});
