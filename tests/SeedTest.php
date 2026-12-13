<?php
declare(strict_types=1);

use App\Support\Catalog;

function load_seed(): void
{
    $f = BASE_PATH . '/database/seed.php';
    if (!is_file($f)) {
        skip('database/seed.php absent');
    }
    if (!function_exists('seed_demo_products')) {
        require_once $f;
    }
    if (!function_exists('seed_demo_products')) {
        skip('seed_demo_products() absente');
    }
}

test('seed_demo_products : ≥ 12 produits démo, slugs uniques, 4 catégories', function () {
    $pdo = fresh_db();
    load_seed();
    seed_demo_products($pdo);
    $rows = $pdo->query('SELECT slug, category, is_demo FROM products')->fetchAll();
    assert_true(count($rows) >= 12, 'nb produits: ' . count($rows));
    foreach ($rows as $r) {
        assert_same(1, (int) $r['is_demo'], 'is_demo ' . $r['slug']);
    }
    $slugs = array_column($rows, 'slug');
    assert_same(count($slugs), count(array_unique($slugs)));
    $cats = array_unique(array_column($rows, 'category'));
    sort($cats);
    $attendu = array_keys(Catalog::CATEGORIES);
    sort($attendu);
    assert_same($attendu, $cats);
});
