<?php
declare(strict_types=1);

use App\Repositories\ProductRepository;

function repo(): ProductRepository
{
    require_class(ProductRepository::class);
    return new ProductRepository();
}

function names(array $rows): array
{
    $n = array_column($rows, 'name');
    sort($n);
    return $n;
}

test('search : filtres catégorie et marque', function () {
    $pdo = fresh_db();
    $r = repo();
    insert_product($pdo, ['name' => 'A', 'category' => 'telephones', 'brand' => 'tecno']);
    insert_product($pdo, ['name' => 'B', 'category' => 'tv', 'brand' => 'samsung']);
    insert_product($pdo, ['name' => 'C', 'category' => 'telephones', 'brand' => 'samsung']);
    assert_same(['A', 'C'], names($r->search(['categorie' => 'telephones'])));
    assert_same(['B', 'C'], names($r->search(['marque' => 'samsung'])));
    assert_same(['C'], names($r->search(['categorie' => 'telephones', 'marque' => 'samsung'])));
    assert_same(['A', 'B', 'C'], names($r->search([])));
});

test('search q : % et _ traités littéralement', function () {
    $pdo = fresh_db();
    $r = repo();
    insert_product($pdo, ['name' => 'Coque 100% silicone']);
    insert_product($pdo, ['name' => 'Coque 100 autre']);
    insert_product($pdo, ['name' => 'Cable a_b']);
    insert_product($pdo, ['name' => 'Cable axb']);
    assert_same(['Coque 100% silicone'], names($r->search(['q' => '100%'])));
    assert_same(['Cable a_b'], names($r->search(['q' => 'a_b'])));
    assert_same([], $r->search(['q' => '%']) === [] ? [] : array_filter($r->search(['q' => '%']), fn ($p) => !str_contains($p['name'] . $p['short_description'] . $p['description'], '%')));
});

test('search q : recherche dans la description et injection inoffensive', function () {
    $pdo = fresh_db();
    $r = repo();
    insert_product($pdo, ['name' => 'Zed', 'description' => 'écran amoled']);
    assert_same(['Zed'], names($r->search(['q' => 'amoled'])));
    assert_same([], $r->search(['q' => "' OR 1=1 --"]));
});

test('search tri prix', function () {
    $pdo = fresh_db();
    $r = repo();
    insert_product($pdo, ['name' => 'Cher', 'price' => 90000]);
    insert_product($pdo, ['name' => 'Bon', 'price' => 10000]);
    insert_product($pdo, ['name' => 'Moyen', 'price' => 50000]);
    assert_same(['Bon', 'Moyen', 'Cher'], array_column($r->search(['tri' => 'prix-asc']), 'name'));
    assert_same(['Cher', 'Moyen', 'Bon'], array_column($r->search(['tri' => 'prix-desc']), 'name'));
    assert_same(3, count($r->search(['tri' => 'n-importe-quoi; DROP TABLE products'])));
});

test('inactifs exclus sauf include_inactive', function () {
    $pdo = fresh_db();
    $r = repo();
    $a = insert_product($pdo, ['name' => 'Actif']);
    $i = insert_product($pdo, ['name' => 'Inactif', 'is_active' => 0, 'slug' => 'inactif']);
    assert_same(['Actif'], names($r->search([])));
    assert_same(['Actif', 'Inactif'], names($r->search(['include_inactive' => true])));
    assert_same(null, $r->findBySlug('inactif'));
    assert_same('Inactif', $r->findById($i)['name']);
    assert_same(1, $r->countAll() >= 1 ? 1 : 0);
    assert_same([$a], array_keys($r->findManyByIds([$a])));
});

test('findBySlug renvoie image et images', function () {
    $pdo = fresh_db();
    $r = repo();
    $id = insert_product($pdo, ['slug' => 'mon-tel']);
    $p = $r->findBySlug('mon-tel');
    assert_same(null, $p['image']);
    $r->addImage($id, 'abc123.webp');
    $p = $r->findBySlug('mon-tel');
    assert_same('abc123.webp', $p['image']);
    assert_same(1, count($p['images']));
});

test('uniqueSlug : accents, doublons, exceptId', function () {
    $pdo = fresh_db();
    $r = repo();
    assert_same('telephone-ete', $r->uniqueSlug('Téléphone Été'));
    $id = $r->create(['name' => 'Galaxy A15', 'brand' => 'samsung', 'category' => 'telephones', 'price' => 100000,
        'old_price' => null, 'stock' => 3, 'badge' => null, 'short_description' => 's', 'description' => '', 'specs' => '', 'is_active' => true]);
    $p = $r->findById($id);
    assert_same('galaxy-a15', $p['slug']);
    $s2 = $r->uniqueSlug('Galaxy A15');
    assert_true($s2 !== 'galaxy-a15' && str_starts_with($s2, 'galaxy-a15'), "slug doublon: $s2");
    assert_same('galaxy-a15', $r->uniqueSlug('Galaxy A15', $id));
    $s3 = $r->uniqueSlug('!!!');
    assert_true($s3 !== '' && preg_match('/^[a-z0-9-]+$/', $s3) === 1, "slug vide: $s3");
});

test('create / update', function () {
    $pdo = fresh_db();
    $r = repo();
    $id = $r->create(['name' => 'Tecno Spark', 'brand' => 'tecno', 'category' => 'telephones', 'price' => 80000,
        'old_price' => 90000, 'stock' => 2, 'badge' => 'promo', 'short_description' => 's', 'description' => 'd', 'specs' => '', 'is_active' => true]);
    $r->update($id, ['name' => 'Tecno Spark 2', 'brand' => 'tecno', 'category' => 'telephones', 'price' => 85000,
        'old_price' => null, 'stock' => 4, 'badge' => null, 'short_description' => 's', 'description' => 'd', 'specs' => '', 'is_active' => false]);
    $p = $r->findById($id);
    assert_same('Tecno Spark 2', $p['name']);
    assert_same(85000, (int) $p['price']);
    assert_same(0, (int) $p['is_active']);
    assert_same('tecno-spark-2', $p['slug']);
});

test('adjustStock jamais < 0', function () {
    $pdo = fresh_db();
    $r = repo();
    $id = insert_product($pdo, ['stock' => 3]);
    assert_same(5, $r->adjustStock($id, 2));
    assert_same(0, $r->adjustStock($id, -50));
    assert_same(0, product_stock($pdo, $id));
});

test('adjustStock(-5) sur stock 2 => 0, sans dépassement', function () {
    $pdo = fresh_db();
    $r = repo();
    $id = insert_product($pdo, ['stock' => 2]);
    assert_same(0, $r->adjustStock($id, -5));
    assert_same(0, product_stock($pdo, $id));
    $id2 = insert_product($pdo, ['stock' => 7]);
    assert_same(4, $r->adjustStock($id2, -3));
    assert_same(0, $r->adjustStock($id2, -4));
});

test('delete renvoie les fichiers images', function () {
    $pdo = fresh_db();
    $r = repo();
    $id = insert_product($pdo);
    $r->addImage($id, 'aaa111.webp');
    $r->addImage($id, 'bbb222.jpg');
    $files = $r->delete($id);
    sort($files);
    assert_same(['aaa111.webp', 'bbb222.jpg'], $files);
    assert_same(null, $r->findById($id));
    assert_same(0, count_rows($pdo, 'product_images'));
});

test('deleteImage et compteurs', function () {
    $pdo = fresh_db();
    $r = repo();
    $id = insert_product($pdo, ['stock' => 0]);
    insert_product($pdo, ['stock' => 2]);
    $img = $r->addImage($id, 'zzz999.png');
    assert_same(1, $r->countOutOfStock());
    assert_same(2, $r->countAll());
    assert_same('zzz999.png', $r->deleteImage($id, $img));
    assert_same(null, $r->deleteImage($id, $img));
});
