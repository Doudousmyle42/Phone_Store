<?php
declare(strict_types=1);

namespace App\Repositories;

use App\Core\Db;
use App\Support\Catalog;
use PDO;

/**
 * Accès aux produits et à leurs images. SQL portable SQLite / MySQL, requêtes préparées uniquement.
 * Les lignes retournées contiennent les colonnes de products + 'image' (1er fichier par position).
 * Les fiches (findBySlug, findById) ajoutent 'images' (liste [id, filename, position]).
 */
final class ProductRepository
{
    /** Caractère d'échappement des LIKE (portable : « \ » pose problème en MySQL). */
    private const LIKE_ESCAPE = '!';

    /** Tris autorisés : clé publique => clause ORDER BY (liste blanche, jamais d'entrée utilisateur). */
    private const ORDERS = [
        'recent'    => 'p.created_at DESC, p.id DESC',
        'prix-asc'  => 'p.price ASC, p.id ASC',
        'prix-desc' => 'p.price DESC, p.id ASC',
    ];

    /** Sous-requête corrélée : nom du premier fichier image (position puis id). */
    private const IMAGE_COLUMN = '(SELECT pi.filename FROM product_images pi WHERE pi.product_id = p.id ORDER BY pi.position ASC, pi.id ASC LIMIT 1) AS image';

    private PDO $pdo;

    public function __construct()
    {
        $this->pdo = Db::pdo();
    }

    /**
     * Recherche dans le catalogue.
     * Clés : categorie, marque, q, tri, include_inactive (bool), stock ('epuise').
     *
     * @return list<array<string,mixed>>
     */
    public function search(array $f): array
    {
        $where = [];
        $params = [];

        if (empty($f['include_inactive'])) {
            $where[] = 'p.is_active = 1';
        }
        if (!empty($f['categorie']) && is_string($f['categorie'])) {
            $where[] = 'p.category = :categorie';
            $params[':categorie'] = $f['categorie'];
        }
        if (!empty($f['marque']) && is_string($f['marque'])) {
            $where[] = 'p.brand = :marque';
            $params[':marque'] = $f['marque'];
        }
        if (isset($f['stock']) && $f['stock'] === 'epuise') {
            $where[] = 'p.stock = 0';
        }
        if (isset($f['q']) && is_string($f['q']) && trim($f['q']) !== '') {
            $like = '%' . $this->escapeLike(trim($f['q'])) . '%';
            $esc = self::LIKE_ESCAPE;
            $where[] = "(p.name LIKE :q1 ESCAPE '$esc' OR p.short_description LIKE :q2 ESCAPE '$esc' OR p.description LIKE :q3 ESCAPE '$esc')";
            $params[':q1'] = $like;
            $params[':q2'] = $like;
            $params[':q3'] = $like;
        }

        $tri = (isset($f['tri']) && is_string($f['tri']) && isset(self::ORDERS[$f['tri']])) ? $f['tri'] : 'recent';

        $sql = 'SELECT p.*, ' . self::IMAGE_COLUMN . ' FROM products p'
            . ($where ? ' WHERE ' . implode(' AND ', $where) : '')
            . ' ORDER BY ' . self::ORDERS[$tri];

        $stmt = $this->pdo->prepare($sql);
        $stmt->execute($params);
        return array_map([$this, 'hydrate'], $stmt->fetchAll(PDO::FETCH_ASSOC));
    }

    /** Produit actif par slug, avec images. */
    public function findBySlug(string $slug): ?array
    {
        $stmt = $this->pdo->prepare('SELECT p.*, ' . self::IMAGE_COLUMN . ' FROM products p WHERE p.slug = :slug AND p.is_active = 1');
        $stmt->execute([':slug' => $slug]);
        $row = $stmt->fetch(PDO::FETCH_ASSOC);
        return $row ? $this->withImages($this->hydrate($row)) : null;
    }

    /** Produit (actif ou non) par identifiant, avec images. */
    public function findById(int $id): ?array
    {
        $stmt = $this->pdo->prepare('SELECT p.*, ' . self::IMAGE_COLUMN . ' FROM products p WHERE p.id = :id');
        $stmt->execute([':id' => $id]);
        $row = $stmt->fetch(PDO::FETCH_ASSOC);
        return $row ? $this->withImages($this->hydrate($row)) : null;
    }

    /**
     * @param array<int,mixed> $ids
     * @return array<int,array<string,mixed>> indexé par id
     */
    public function findManyByIds(array $ids): array
    {
        $ids = array_values(array_unique(array_filter(array_map('intval', $ids), static fn (int $i) => $i > 0)));
        if ($ids === []) {
            return [];
        }
        $marks = implode(',', array_fill(0, count($ids), '?'));
        $stmt = $this->pdo->prepare('SELECT p.*, ' . self::IMAGE_COLUMN . " FROM products p WHERE p.id IN ($marks)");
        $stmt->execute($ids);
        $out = [];
        foreach ($stmt->fetchAll(PDO::FETCH_ASSOC) as $row) {
            $row = $this->hydrate($row);
            $out[$row['id']] = $row;
        }
        return $out;
    }

    /** Dernières nouveautés actives. */
    public function latest(int $limit = 8): array
    {
        $limit = max(1, $limit);
        $sql = 'SELECT p.*, ' . self::IMAGE_COLUMN . ' FROM products p WHERE p.is_active = 1'
            . ' ORDER BY ' . self::ORDERS['recent'] . ' LIMIT ' . $limit;
        return array_map([$this, 'hydrate'], $this->pdo->query($sql)->fetchAll(PDO::FETCH_ASSOC));
    }

    /** Produits actifs en promo ou « prix fou ». */
    public function promos(int $limit = 8): array
    {
        $limit = max(1, $limit);
        $sql = 'SELECT p.*, ' . self::IMAGE_COLUMN . " FROM products p WHERE p.is_active = 1 AND p.badge IN ('promo', 'prix-fou')"
            . ' ORDER BY ' . self::ORDERS['recent'] . ' LIMIT ' . $limit;
        return array_map([$this, 'hydrate'], $this->pdo->query($sql)->fetchAll(PDO::FETCH_ASSOC));
    }

    /** Produits de la même catégorie (en stock d'abord). */
    public function similar(array $product, int $limit = 4): array
    {
        $limit = max(1, $limit);
        $sql = 'SELECT p.*, ' . self::IMAGE_COLUMN . ' FROM products p'
            . ' WHERE p.is_active = 1 AND p.category = :cat AND p.id <> :id'
            . ' ORDER BY CASE WHEN p.stock > 0 THEN 0 ELSE 1 END, p.created_at DESC, p.id DESC LIMIT ' . $limit;
        $stmt = $this->pdo->prepare($sql);
        $stmt->bindValue(':cat', (string) ($product['category'] ?? ''));
        $stmt->bindValue(':id', (int) ($product['id'] ?? 0), PDO::PARAM_INT);
        $stmt->execute();
        return array_map([$this, 'hydrate'], $stmt->fetchAll(PDO::FETCH_ASSOC));
    }

    /** Crée un produit et retourne son id. */
    public function create(array $data): int
    {
        $name = trim((string) ($data['name'] ?? ''));
        $now = now();
        $stmt = $this->pdo->prepare(
            'INSERT INTO products (slug, name, brand, category, price, old_price, stock, badge, short_description, description, specs, is_active, is_demo, created_at, updated_at)'
            . ' VALUES (:slug, :name, :brand, :category, :price, :old_price, :stock, :badge, :short_description, :description, :specs, :is_active, :is_demo, :created_at, :updated_at)'
        );
        $stmt->execute($this->bind($data, ['slug' => $this->uniqueSlug($name), 'name' => $name]) + [
            ':is_demo' => !empty($data['is_demo']) ? 1 : 0,
            ':created_at' => $now,
            ':updated_at' => $now,
        ]);
        return (int) $this->pdo->lastInsertId();
    }

    /** Met à jour un produit ; le slug est régénéré si le nom change. */
    public function update(int $id, array $data): void
    {
        $current = $this->findById($id);
        if ($current === null) {
            return;
        }
        $data = $data + $current;
        $name = trim((string) $data['name']);
        $slug = $name !== (string) $current['name'] ? $this->uniqueSlug($name, $id) : (string) $current['slug'];

        $stmt = $this->pdo->prepare(
            'UPDATE products SET slug = :slug, name = :name, brand = :brand, category = :category, price = :price, old_price = :old_price,'
            . ' stock = :stock, badge = :badge, short_description = :short_description, description = :description, specs = :specs,'
            . ' is_active = :is_active, updated_at = :updated_at WHERE id = :id'
        );
        $stmt->execute($this->bind($data, ['slug' => $slug, 'name' => $name]) + [
            ':updated_at' => now(),
            ':id' => $id,
        ]);
    }

    /** Slug unique : accents translittérés, minuscules, tirets, suffixe -2, -3… si déjà pris. */
    public function uniqueSlug(string $name, ?int $exceptId = null): string
    {
        $base = $this->slugify($name);
        $slug = $base;
        $n = 2;
        while ($this->slugTaken($slug, $exceptId)) {
            $slug = $base . '-' . $n;
            $n++;
        }
        return $slug;
    }

    /**
     * Supprime le produit et ses images en base.
     *
     * @return list<string> noms de fichiers à supprimer du disque
     */
    public function delete(int $id): array
    {
        $stmt = $this->pdo->prepare('SELECT filename FROM product_images WHERE product_id = :id');
        $stmt->execute([':id' => $id]);
        $files = array_map('strval', $stmt->fetchAll(PDO::FETCH_COLUMN));

        $this->pdo->prepare('DELETE FROM product_images WHERE product_id = :id')->execute([':id' => $id]);
        $this->pdo->prepare('DELETE FROM products WHERE id = :id')->execute([':id' => $id]);
        return $files;
    }

    /** Ajoute $delta au stock (jamais sous 0) et retourne le nouveau stock. */
    public function adjustStock(int $id, int $delta): int
    {
        // Pas de « stock + delta » négatif : la colonne est UNSIGNED en MySQL (dépassement => erreur).
        if ($delta < 0) {
            $stmt = $this->pdo->prepare(
                'UPDATE products SET stock = CASE WHEN stock <= :n THEN 0 ELSE stock - :n2 END, updated_at = :u WHERE id = :id'
            );
            $stmt->bindValue(':n', -$delta, PDO::PARAM_INT);
            $stmt->bindValue(':n2', -$delta, PDO::PARAM_INT);
        } else {
            $stmt = $this->pdo->prepare('UPDATE products SET stock = stock + :n, updated_at = :u WHERE id = :id');
            $stmt->bindValue(':n', $delta, PDO::PARAM_INT);
        }
        $stmt->bindValue(':u', now());
        $stmt->bindValue(':id', $id, PDO::PARAM_INT);
        $stmt->execute();

        $read = $this->pdo->prepare('SELECT stock FROM products WHERE id = :id');
        $read->execute([':id' => $id]);
        $stock = $read->fetchColumn();
        return $stock === false ? 0 : (int) $stock;
    }

    /** Ajoute une image en dernière position ; retourne son id. */
    public function addImage(int $productId, string $filename): int
    {
        $stmt = $this->pdo->prepare('SELECT MAX(position) FROM product_images WHERE product_id = :id');
        $stmt->execute([':id' => $productId]);
        $max = $stmt->fetchColumn();
        $position = ($max === null || $max === false) ? 0 : ((int) $max) + 1;

        $insert = $this->pdo->prepare('INSERT INTO product_images (product_id, filename, position, created_at) VALUES (:p, :f, :pos, :c)');
        $insert->execute([':p' => $productId, ':f' => $filename, ':pos' => $position, ':c' => now()]);
        return (int) $this->pdo->lastInsertId();
    }

    /** Supprime une image du produit ; retourne le nom de fichier à effacer du disque, ou null. */
    public function deleteImage(int $productId, int $imageId): ?string
    {
        $stmt = $this->pdo->prepare('SELECT filename FROM product_images WHERE id = :i AND product_id = :p');
        $stmt->execute([':i' => $imageId, ':p' => $productId]);
        $filename = $stmt->fetchColumn();
        if ($filename === false) {
            return null;
        }
        $this->pdo->prepare('DELETE FROM product_images WHERE id = :i AND product_id = :p')->execute([':i' => $imageId, ':p' => $productId]);
        return (string) $filename;
    }

    public function countAll(): int
    {
        return (int) $this->pdo->query('SELECT COUNT(*) FROM products')->fetchColumn();
    }

    /** Produits actifs dont le stock est à 0. */
    public function countOutOfStock(): int
    {
        return (int) $this->pdo->query('SELECT COUNT(*) FROM products WHERE is_active = 1 AND stock = 0')->fetchColumn();
    }

    // --- Interne ---

    /** Échappe % _ et le caractère d'échappement dans un motif LIKE. */
    private function escapeLike(string $value): string
    {
        return str_replace([self::LIKE_ESCAPE, '%', '_'], [self::LIKE_ESCAPE . self::LIKE_ESCAPE, self::LIKE_ESCAPE . '%', self::LIKE_ESCAPE . '_'], $value);
    }

    /** Paramètres communs create/update. */
    private function bind(array $data, array $override): array
    {
        $badge = $data['badge'] ?? null;
        $badge = (is_string($badge) && isset(Catalog::BADGES[$badge])) ? $badge : null;
        $oldPrice = $data['old_price'] ?? null;

        return [
            ':slug' => $override['slug'],
            ':name' => $override['name'],
            ':brand' => (string) ($data['brand'] ?? 'autre'),
            ':category' => (string) ($data['category'] ?? ''),
            ':price' => max(0, (int) ($data['price'] ?? 0)),
            ':old_price' => ($oldPrice === null || $oldPrice === '') ? null : max(0, (int) $oldPrice),
            ':stock' => max(0, (int) ($data['stock'] ?? 0)),
            ':badge' => $badge,
            ':short_description' => (string) ($data['short_description'] ?? ''),
            ':description' => $this->nullable($data['description'] ?? null),
            ':specs' => $this->nullable($data['specs'] ?? null),
            ':is_active' => !empty($data['is_active']) ? 1 : 0,
        ];
    }

    private function nullable(mixed $value): ?string
    {
        $value = $value === null ? '' : trim((string) $value);
        return $value === '' ? null : $value;
    }

    private function slugify(string $name): string
    {
        $map = [
            'à' => 'a', 'á' => 'a', 'â' => 'a', 'ä' => 'a', 'ã' => 'a', 'å' => 'a',
            'ç' => 'c', 'è' => 'e', 'é' => 'e', 'ê' => 'e', 'ë' => 'e',
            'ì' => 'i', 'í' => 'i', 'î' => 'i', 'ï' => 'i', 'ñ' => 'n',
            'ò' => 'o', 'ó' => 'o', 'ô' => 'o', 'ö' => 'o', 'õ' => 'o', 'œ' => 'oe',
            'ù' => 'u', 'ú' => 'u', 'û' => 'u', 'ü' => 'u', 'ý' => 'y', 'ÿ' => 'y', 'æ' => 'ae', 'ß' => 'ss',
        ];
        $slug = strtr(mb_strtolower($name, 'UTF-8'), $map);
        $slug = (string) preg_replace('/[^a-z0-9]+/', '-', $slug);
        $slug = trim(substr($slug, 0, 80), '-');
        return $slug !== '' ? $slug : 'produit';
    }

    private function slugTaken(string $slug, ?int $exceptId): bool
    {
        if ($exceptId === null) {
            $stmt = $this->pdo->prepare('SELECT 1 FROM products WHERE slug = :slug');
            $stmt->execute([':slug' => $slug]);
        } else {
            $stmt = $this->pdo->prepare('SELECT 1 FROM products WHERE slug = :slug AND id <> :id');
            $stmt->execute([':slug' => $slug, ':id' => $exceptId]);
        }
        return $stmt->fetchColumn() !== false;
    }

    /** Types PHP stricts pour les colonnes numériques. */
    private function hydrate(array $row): array
    {
        foreach (['id', 'price', 'stock', 'is_active', 'is_demo'] as $k) {
            if (array_key_exists($k, $row)) {
                $row[$k] = (int) $row[$k];
            }
        }
        if (array_key_exists('old_price', $row)) {
            $row['old_price'] = $row['old_price'] === null ? null : (int) $row['old_price'];
        }
        return $row;
    }

    private function withImages(array $row): array
    {
        $stmt = $this->pdo->prepare('SELECT id, filename, position FROM product_images WHERE product_id = :id ORDER BY position ASC, id ASC');
        $stmt->execute([':id' => $row['id']]);
        $row['images'] = array_map(
            static fn (array $i): array => ['id' => (int) $i['id'], 'filename' => (string) $i['filename'], 'position' => (int) $i['position']],
            $stmt->fetchAll(PDO::FETCH_ASSOC)
        );
        return $row;
    }
}
