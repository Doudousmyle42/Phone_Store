<?php
declare(strict_types=1);

use App\Core\Settings;

test('repli sur la config', function () {
    fresh_db();
    assert_same('Phone Store', Settings::get('shop_name'));
    assert_same(3000, Settings::int('fee_akanda_owendo'));
    assert_same('def', Settings::get('inconnue', 'def'));
});

test('save surcharge en base', function () {
    $pdo = fresh_db();
    Settings::save(['shop_name' => 'Autre', 'fee_libreville' => '2000']);
    assert_same('Autre', Settings::get('shop_name'));
    assert_same(2000, Settings::int('fee_libreville'));
    Settings::save(['shop_name' => 'Encore']);
    assert_same('Encore', Settings::get('shop_name'));
    assert_same(2, count_rows($pdo, 'settings'));
});

test('clé inconnue ignorée', function () {
    $pdo = fresh_db();
    Settings::save(['pirate' => 'x']);
    assert_same('', Settings::get('pirate'));
    assert_same(0, count_rows($pdo, 'settings'));
});

test('int() retombe sur le défaut si non numérique', function () {
    fresh_db();
    Settings::save(['fee_libreville' => 'abc']);
    assert_same(2500, Settings::int('fee_libreville', 2500));
});
