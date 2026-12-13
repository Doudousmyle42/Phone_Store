<?php
declare(strict_types=1);

namespace App\Controllers\Admin;

use App\Repositories\ProductRepository;
use App\Services\ImageUploader;
use App\Services\UploadException;
use App\Support\Catalog;

/** Gestion des produits : liste, stock, formulaire, photos. */
final class ProductsController
{
    private const MAX_PHOTOS = 8;

    public function index(array $params): void
    {
        $q = query_param('q', 80);
        $category = query_param('categorie', 30);
        $category = isset(Catalog::CATEGORIES[$category]) ? $category : '';

        $filters = ['include_inactive' => true];
        if ($q !== '') {
            $filters['q'] = $q;
        }
        if ($category !== '') {
            $filters['categorie'] = $category;
        }

        $repo = new ProductRepository();
        view('admin/produits', [
            'title' => 'Produits — Gestion Phone Store',
            'activeTab' => 'produits',
            'products' => $repo->search($filters),
            'q' => $q,
            'category' => $category,
            'totalAll' => $repo->countAll(),
        ], 'admin');
    }

    public function create(array $params): void
    {
        $this->renderForm(null, [
            'name' => '', 'brand' => 'autre', 'category' => 'telephones', 'price' => '', 'old_price' => '',
            'stock' => '1', 'badge' => '', 'short_description' => '', 'description' => '', 'specs' => '',
            'is_active' => true,
        ], []);
    }

    public function store(array $params): void
    {
        [$data, $errors] = $this->validate();
        if ($errors) {
            http_response_code(422);
            $this->renderForm(null, $this->formValues(), $errors);
            return;
        }

        $repo = new ProductRepository();
        $id = $repo->create($data);
        $this->savePhotos($repo, $id);

        flash('succes', 'Produit enregistré.');
        redirect('/admin/produits/' . $id);
    }

    public function edit(array $params): void
    {
        $product = $this->findOr404($params);
        $this->renderForm($product, [
            'name' => (string) $product['name'],
            'brand' => (string) $product['brand'],
            'category' => (string) $product['category'],
            'price' => (string) $product['price'],
            'old_price' => $product['old_price'] !== null ? (string) $product['old_price'] : '',
            'stock' => (string) $product['stock'],
            'badge' => (string) ($product['badge'] ?? ''),
            'short_description' => (string) $product['short_description'],
            'description' => (string) ($product['description'] ?? ''),
            'specs' => (string) ($product['specs'] ?? ''),
            'is_active' => (bool) $product['is_active'],
        ], []);
    }

    public function update(array $params): void
    {
        $product = $this->findOr404($params);
        [$data, $errors] = $this->validate();
        if ($errors) {
            http_response_code(422);
            $this->renderForm($product, $this->formValues(), $errors);
            return;
        }

        $repo = new ProductRepository();
        $repo->update((int) $product['id'], $data);
        $this->savePhotos($repo, (int) $product['id']);

        flash('succes', 'Modifications enregistrées.');
        redirect('/admin/produits/' . (int) $product['id']);
    }

    /** Stock : delta -1/+1, valeur absolue 'stock', ou interrupteur « en vente ». */
    public function stock(array $params): void
    {
        $product = $this->findOr404($params);
        $id = (int) $product['id'];
        $repo = new ProductRepository();

        if (isset($_POST['toggle_active'])) {
            $repo->update($id, [
                'name' => $product['name'],
                'brand' => $product['brand'],
                'category' => $product['category'],
                'price' => (int) $product['price'],
                'old_price' => $product['old_price'] !== null ? (int) $product['old_price'] : null,
                'stock' => (int) $product['stock'],
                'badge' => $product['badge'] ?: null,
                'short_description' => (string) $product['short_description'],
                'description' => (string) ($product['description'] ?? ''),
                'specs' => (string) ($product['specs'] ?? ''),
                'is_active' => input('is_active', 1) === '1',
            ]);
        } elseif (isset($_POST['delta'])) {
            $delta = input('delta', 3);
            if ($delta === '1' || $delta === '-1') {
                $repo->adjustStock($id, (int) $delta);
            } else {
                flash('erreur', 'Variation de stock invalide.');
            }
        } elseif (isset($_POST['stock'])) {
            $value = input('stock', 6);
            if (ctype_digit($value)) {
                $repo->adjustStock($id, (int) $value - (int) $product['stock']);
            } else {
                flash('erreur', 'Le stock doit être un nombre entier positif ou nul.');
            }
        }

        redirect($this->listUrl());
    }

    public function destroy(array $params): void
    {
        $product = $this->findOr404($params);
        $files = (new ProductRepository())->delete((int) $product['id']);
        $uploader = new ImageUploader();
        foreach ($files as $file) {
            $uploader->delete((string) $file);
        }
        flash('succes', 'Produit supprimé.');
        redirect('/admin/produits');
    }

    public function deletePhoto(array $params): void
    {
        $product = $this->findOr404($params);
        $file = (new ProductRepository())->deleteImage((int) $product['id'], (int) ($params['image'] ?? 0));
        if ($file !== null) {
            (new ImageUploader())->delete($file);
            flash('succes', 'Photo supprimée.');
        }
        redirect('/admin/produits/' . (int) $product['id']);
    }

    // ---- Interne ----

    private function findOr404(array $params): array
    {
        $product = (new ProductRepository())->findById((int) ($params['id'] ?? 0));
        if ($product === null) {
            abort(404);
        }
        return $product;
    }

    private function renderForm(?array $product, array $values, array $errors): void
    {
        view('admin/produit-form', [
            'title' => ($product ? 'Modifier le produit' : 'Nouveau produit') . ' — Gestion Phone Store',
            'activeTab' => 'produits',
            'product' => $product,
            'values' => $values,
            'errors' => $errors,
        ], 'admin');
    }

    /** Valeurs saisies, pour réafficher le formulaire en cas d'erreur. */
    private function formValues(): array
    {
        return [
            'name' => input('name', 120),
            'brand' => input('brand', 30),
            'category' => input('category', 30),
            'price' => input('price', 15),
            'old_price' => input('old_price', 15),
            'stock' => input('stock', 6),
            'badge' => input('badge', 20),
            'short_description' => input('short_description', 400),
            'description' => input('description', 5000),
            'specs' => input('specs', 3000),
            'is_active' => isset($_POST['is_active']),
        ];
    }

    /** Enlève espaces classiques, insécables et fins d'un montant saisi (« 50 000 »). */
    private function cleanNumber(string $value): string
    {
        return preg_replace('/[\s\x{00A0}\x{202F}]+/u', '', $value) ?? '';
    }

    /** @return array{0:array,1:array<string,string>} */
    private function validate(): array
    {
        $v = $this->formValues();
        $errors = [];

        if ($v['name'] === '' || mb_strlen($v['name']) < 2) {
            $errors['name'] = 'Donne un nom au produit (2 lettres minimum).';
        }
        if (!isset(Catalog::BRANDS[$v['brand']])) {
            $errors['brand'] = 'Choisis une marque dans la liste.';
        }
        if (!isset(Catalog::CATEGORIES[$v['category']])) {
            $errors['category'] = 'Choisis une catégorie dans la liste.';
        }

        $priceRaw = $this->cleanNumber($v['price']);
        $price = 0;
        if ($priceRaw === '' || !ctype_digit($priceRaw) || (int) $priceRaw <= 0) {
            $errors['price'] = 'Indique un prix en FCFA (nombre entier, supérieur à 0).';
        } else {
            $price = (int) $priceRaw;
        }

        $oldPrice = null;
        $oldRaw = $this->cleanNumber($v['old_price']);
        if ($oldRaw !== '') {
            if (!ctype_digit($oldRaw)) {
                $errors['old_price'] = 'L\'ancien prix doit être un nombre entier.';
            } elseif (!isset($errors['price']) && (int) $oldRaw <= $price) {
                $errors['old_price'] = 'L\'ancien prix doit être plus élevé que le prix actuel.';
            } else {
                $oldPrice = (int) $oldRaw;
            }
        }

        $stockRaw = $this->cleanNumber($v['stock']);
        $stock = 0;
        if ($stockRaw === '' || !ctype_digit($stockRaw)) {
            $errors['stock'] = 'Le stock est un nombre entier (0 ou plus).';
        } else {
            $stock = (int) $stockRaw;
        }

        $badge = null;
        if ($v['badge'] !== '') {
            if (!isset(Catalog::BADGES[$v['badge']])) {
                $errors['badge'] = 'Badge inconnu.';
            } else {
                $badge = $v['badge'];
            }
        }

        if (mb_strlen($v['short_description']) > 255) {
            $errors['short_description'] = 'La description courte fait 255 caractères au maximum.';
        }

        // Caractéristiques : une par ligne « Clé : valeur » ; lignes vides ignorées.
        $specLines = [];
        foreach (preg_split('/\R/u', $v['specs']) ?: [] as $line) {
            $line = trim($line);
            if ($line === '') {
                continue;
            }
            if (!str_contains($line, ':')) {
                $errors['specs'] = 'Écris chaque caractéristique sous la forme « Clé : valeur », une par ligne.';
                break;
            }
            $specLines[] = $line;
        }

        $data = [
            'name' => $v['name'],
            'brand' => $v['brand'],
            'category' => $v['category'],
            'price' => $price,
            'old_price' => $oldPrice,
            'stock' => $stock,
            'badge' => $badge,
            'short_description' => $v['short_description'],
            'description' => $v['description'],
            'specs' => implode("\n", $specLines),
            'is_active' => $v['is_active'],
        ];
        return [$data, $errors];
    }

    /** Enregistre les photos envoyées ; une erreur d'envoi n'annule pas le produit. */
    private function savePhotos(ProductRepository $repo, int $productId): void
    {
        $files = $this->normalizeFiles($_FILES['photos'] ?? null);
        if (!$files) {
            return;
        }

        $uploader = new ImageUploader();
        $errors = [];
        $saved = 0;
        foreach (array_slice($files, 0, self::MAX_PHOTOS) as $file) {
            try {
                $repo->addImage($productId, $uploader->store($file));
                $saved++;
            } catch (UploadException $e) {
                $errors[] = $e->getMessage();
            }
        }
        if (count($files) > self::MAX_PHOTOS) {
            $errors[] = 'Maximum ' . self::MAX_PHOTOS . ' photos à la fois.';
        }
        if ($errors) {
            flash('erreur', 'Le produit est enregistré, mais : ' . implode(' ', array_unique($errors)));
        }
    }

    /** @return list<array> Fichiers réellement envoyés (champ multiple converti en liste). */
    private function normalizeFiles(mixed $raw): array
    {
        if (!is_array($raw) || !isset($raw['name'], $raw['error'], $raw['tmp_name'])) {
            return [];
        }
        if (!is_array($raw['name'])) {
            $raw = array_map(static fn ($v) => [$v], $raw);
        }
        $files = [];
        foreach (array_keys($raw['name']) as $i) {
            if ((int) $raw['error'][$i] === UPLOAD_ERR_NO_FILE) {
                continue;
            }
            $files[] = [
                'name' => $raw['name'][$i],
                'tmp_name' => $raw['tmp_name'][$i],
                'error' => $raw['error'][$i],
                'size' => $raw['size'][$i] ?? 0,
            ];
        }
        return $files;
    }

    /** Retour à la liste en gardant recherche et catégorie. */
    private function listUrl(): string
    {
        $category = input('categorie', 30);
        $query = array_filter([
            'q' => input('q', 80),
            'categorie' => isset(Catalog::CATEGORIES[$category]) ? $category : '',
        ], static fn ($v) => $v !== '');
        // redirect() applique déjà url() : on renvoie un chemin interne.
        return '/admin/produits' . ($query ? '?' . http_build_query($query) : '');
    }
}
