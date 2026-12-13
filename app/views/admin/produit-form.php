<?php
/** Formulaire produit (création / modification). Variables : $product (?array), $values, $errors. */
use App\Support\Catalog;

$isEdit = $product !== null;
$action = $isEdit ? url('/admin/produits/' . (int) $product['id']) : url('/admin/produits');
$err = static function (string $field) use ($errors): string {
    return isset($errors[$field])
        ? '<p class="champ__erreur" id="err-' . e($field) . '"><svg class="icone" aria-hidden="true"><use href="#a-info"/></svg>' . e($errors[$field]) . '</p>'
        : '';
};
$invalid = static fn (string $field): string => isset($errors[$field]) ? ' aria-invalid="true" aria-describedby="err-' . e($field) . '"' : '';
$photos = $isEdit ? ($product['images'] ?? []) : [];
?>
<div class="contenu">
  <a class="retour" href="<?= e(url('/admin/produits')) ?>"><svg class="icone" aria-hidden="true"><use href="#a-retour"/></svg>Produits</a>
  <h1 class="titre"><?= $isEdit ? 'Modifier le produit' : 'Nouveau produit' ?></h1>

  <?php if ($errors): ?>
    <div class="resume-erreurs" role="alert">
      <h2>Corrige ces points pour enregistrer :</h2>
      <ul><?php foreach ($errors as $field => $message): ?><li><?= e($message) ?></li><?php endforeach; ?></ul>
    </div>
  <?php endif; ?>

  <?php if ($photos): ?>
    <div class="carte">
      <h2 class="titre-bloc">Photos enregistrées</h2>
      <p class="doux">La première sert de vignette.</p>
      <ul class="photos photos--liste">
        <?php foreach ($photos as $img): ?>
          <li class="photo photo--existante">
            <img src="<?= e(product_image_url($img['filename'])) ?>" alt="Photo du produit" loading="lazy">
            <form method="post" action="<?= e(url('/admin/produits/' . (int) $product['id'] . '/photos/' . (int) $img['id'] . '/supprimer')) ?>" data-confirm="Supprimer cette photo ?">
              <?= csrf_field() ?>
              <button class="btn btn--neutre btn--compact" type="submit">Supprimer</button>
            </form>
          </li>
        <?php endforeach; ?>
      </ul>
    </div>
  <?php endif; ?>
</div>

<form method="post" action="<?= e($action) ?>" enctype="multipart/form-data" novalidate>
  <?= csrf_field() ?>
  <div class="contenu">
    <div class="champ champ--premier">
      <span class="champ__libelle" id="lib-photos">Ajouter des photos <span class="doux">(JPG, PNG ou WebP, 5 Mo maximum chacune)</span></span>
      <div class="photos" role="group" aria-labelledby="lib-photos" data-apercu>
        <label class="photo-ajout"><svg class="icone" aria-hidden="true"><use href="#a-camera"/></svg>Choisir des photos<input type="file" name="photos[]" accept="image/jpeg,image/png,image/webp" multiple data-apercu-input></label>
      </div>
      <span class="champ__aide">Fond blanc, produit centré. Les photos sont réduites automatiquement.</span>
    </div>

    <div class="champ champ--premier">
      <label for="p-nom">Nom du produit</label>
      <input id="p-nom" name="name" type="text" maxlength="120" required value="<?= e($values['name']) ?>"<?= $invalid('name') ?>>
      <?= $err('name') ?>
    </div>

    <div class="deux">
      <div class="champ champ--premier">
        <label for="p-cat">Catégorie</label>
        <select id="p-cat" name="category"<?= $invalid('category') ?>>
          <?php foreach (Catalog::CATEGORIES as $key => $label): ?>
            <option value="<?= e($key) ?>"<?= $values['category'] === $key ? ' selected' : '' ?>><?= e($label) ?></option>
          <?php endforeach; ?>
        </select>
        <?= $err('category') ?>
      </div>
      <div class="champ champ--premier">
        <label for="p-marque">Marque</label>
        <select id="p-marque" name="brand"<?= $invalid('brand') ?>>
          <?php foreach (Catalog::BRANDS as $key => $label): ?>
            <option value="<?= e($key) ?>"<?= $values['brand'] === $key ? ' selected' : '' ?>><?= e($label) ?></option>
          <?php endforeach; ?>
        </select>
        <?= $err('brand') ?>
      </div>
    </div>

    <div class="deux">
      <div class="champ champ--premier champ--prix">
        <label for="p-prix">Prix</label>
        <input id="p-prix" name="price" type="text" inputmode="numeric" placeholder="50 000" required value="<?= e($values['price']) ?>"<?= $invalid('price') ?>>
        <span class="suffixe" aria-hidden="true">FCFA</span>
        <?= $err('price') ?>
      </div>
      <div class="champ champ--premier">
        <label for="p-stock">Stock</label>
        <input id="p-stock" name="stock" type="number" inputmode="numeric" min="0" step="1" required value="<?= e($values['stock']) ?>"<?= $invalid('stock') ?>>
        <?= $err('stock') ?>
      </div>
    </div>
    <p class="champ__aide">État : neuf uniquement (pas de reconditionné ni d'occasion sur le site).</p>

    <label class="interrupteur"><input type="checkbox" role="switch" name="is_active" value="1"<?= $values['is_active'] ? ' checked' : '' ?>>En vente sur le site</label>

    <div class="champ champ--premier">
      <label for="p-desc-courte">Description courte <span class="doux">(255 caractères maximum)</span></label>
      <textarea id="p-desc-courte" name="short_description" rows="3" maxlength="255"<?= $invalid('short_description') ?>><?= e($values['short_description']) ?></textarea>
      <?= $err('short_description') ?>
    </div>

    <details class="plus"<?= ($values['old_price'] !== '' || $values['badge'] !== '' || $values['description'] !== '' || $values['specs'] !== '' || isset($errors['old_price']) || isset($errors['badge']) || isset($errors['specs'])) ? ' open' : '' ?>>
      <summary>Plus d'options <svg class="icone" aria-hidden="true"><use href="#a-info"/></svg></summary>
      <div class="plus__corps">
        <div class="champ champ--premier champ--prix">
          <label for="p-ancien">Ancien prix (promo)</label>
          <input id="p-ancien" name="old_price" type="text" inputmode="numeric" value="<?= e($values['old_price']) ?>" aria-describedby="aide-ancien<?= isset($errors['old_price']) ? ' err-old_price' : '' ?>"<?= isset($errors['old_price']) ? ' aria-invalid="true"' : '' ?>>
          <span class="suffixe" aria-hidden="true">FCFA</span>
          <span class="champ__aide" id="aide-ancien">Seulement si tu as vraiment vendu à ce prix avant. Doit être plus élevé que le prix.</span>
          <?= $err('old_price') ?>
        </div>
        <div class="champ champ--premier">
          <label for="p-badge">Badge</label>
          <select id="p-badge" name="badge"<?= $invalid('badge') ?>>
            <option value="">Aucun</option>
            <?php foreach (Catalog::BADGES as $key => $label): ?>
              <option value="<?= e($key) ?>"<?= $values['badge'] === $key ? ' selected' : '' ?>><?= e($label) ?></option>
            <?php endforeach; ?>
          </select>
          <?= $err('badge') ?>
        </div>
        <div class="champ champ--premier">
          <label for="p-description">Description</label>
          <textarea id="p-description" name="description" rows="5" maxlength="5000"><?= e($values['description']) ?></textarea>
        </div>
        <div class="champ champ--premier">
          <label for="p-specs">Caractéristiques</label>
          <textarea id="p-specs" name="specs" rows="5" maxlength="3000" aria-describedby="aide-specs<?= isset($errors['specs']) ? ' err-specs' : '' ?>"<?= isset($errors['specs']) ? ' aria-invalid="true"' : '' ?>><?= e($values['specs']) ?></textarea>
          <span class="champ__aide" id="aide-specs">Une par ligne, sous la forme « Clé : valeur ». Ex. Mémoire : 128 Go</span>
          <?= $err('specs') ?>
        </div>
      </div>
    </details>
  </div>
  <div class="barre-enregistrer">
    <a class="btn btn--neutre btn--compact" href="<?= e(url('/admin/produits')) ?>">Annuler</a>
    <button class="btn btn--principal btn--compact" type="submit">Enregistrer</button>
  </div>
</form>

<?php if ($isEdit): ?>
  <div class="contenu">
    <form class="carte carte--pile" method="post" action="<?= e(url('/admin/produits/' . (int) $product['id'] . '/supprimer')) ?>" data-confirm="Supprimer ce produit et ses photos ? Cette action est définitive.">
      <?= csrf_field() ?>
      <h2 class="titre-bloc">Supprimer ce produit</h2>
      <p class="doux">Les commandes déjà passées restent visibles. Pour le cacher sans le perdre, coupe « En vente sur le site ».</p>
      <button class="btn btn--neutre btn--bloc" type="submit">Supprimer le produit</button>
    </form>
  </div>
<?php endif; ?>
