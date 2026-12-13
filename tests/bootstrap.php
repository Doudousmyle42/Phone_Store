<?php
declare(strict_types=1);

$GLOBALS['__config_file'] = __DIR__ . '/config.test.php';
require dirname(__DIR__) . '/app/bootstrap.php';

use App\Core\Db;
use App\Core\Settings;

/** Nouvelle base SQLite en mémoire avec le schéma ; session vidée. */
function fresh_db(): PDO
{
    $pdo = new PDO('sqlite::memory:', null, null, [
        PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
    ]);
    $pdo->exec('PRAGMA foreign_keys = ON');
    $pdo->exec((string) file_get_contents(BASE_PATH . '/database/schema.sqlite.sql'));
    Db::setPdo($pdo);
    Settings::flush();
    $_SESSION = [];
    return $pdo;
}

/** Insère un produit directement en SQL ; retourne son id. */
function insert_product(PDO $pdo, array $o = []): int
{
    static $n = 0;
    $n++;
    $d = $o + [
        'slug' => 'produit-' . $n, 'name' => 'Produit ' . $n, 'brand' => 'tecno', 'category' => 'telephones',
        'price' => 50000, 'old_price' => null, 'stock' => 5, 'badge' => null,
        'short_description' => 'Court', 'description' => 'Long', 'specs' => null,
        'is_active' => 1, 'is_demo' => 0,
    ];
    $pdo->prepare('INSERT INTO products (slug,name,brand,category,price,old_price,stock,badge,short_description,description,specs,is_active,is_demo,created_at,updated_at)
        VALUES (:slug,:name,:brand,:category,:price,:old_price,:stock,:badge,:short_description,:description,:specs,:is_active,:is_demo,:c,:c)')
        ->execute([
            ':slug' => $d['slug'], ':name' => $d['name'], ':brand' => $d['brand'], ':category' => $d['category'],
            ':price' => $d['price'], ':old_price' => $d['old_price'], ':stock' => $d['stock'], ':badge' => $d['badge'],
            ':short_description' => $d['short_description'], ':description' => $d['description'], ':specs' => $d['specs'],
            ':is_active' => $d['is_active'], ':is_demo' => $d['is_demo'], ':c' => date('Y-m-d H:i:s'),
        ]);
    return (int) $pdo->lastInsertId();
}

function product_stock(PDO $pdo, int $id): int
{
    return (int) $pdo->query('SELECT stock FROM products WHERE id = ' . $id)->fetchColumn();
}

function count_rows(PDO $pdo, string $table): int
{
    return (int) $pdo->query('SELECT COUNT(*) FROM ' . $table)->fetchColumn();
}

/** Données de commande valides par défaut. */
function order_data(array $o = []): array
{
    return $o + [
        'customer_name' => 'Awa Test', 'customer_phone' => '074399839', 'customer_email' => '',
        'delivery_mode' => 'retrait', 'delivery_address' => '', 'payment_method' => 'especes',
        'payment_reference' => '', 'customer_note' => '',
    ];
}
