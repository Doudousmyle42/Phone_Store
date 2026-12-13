<?php
/** Liste des produits. Variables : $products, $q, $category, $totalAll. */
use App\Support\Catalog;

$count = count($products);
?>
<div class="contenu">
  <h1 class="titre">Produits <span class="doux"><?= e((string) $totalAll) ?> en tout</span></h1>

  <form class="recherche" method="get" action="<?= e(url('/admin/produits')) ?>" role="search">
    <label class="sr-only" for="rech-prod">Rechercher un produit</label>
    <svg class="icone" aria-hidden="true"><use href="#a-recherche"/></svg>
    <input id="rech-prod" name="q" type="search" placeholder="Rechercher un produit" maxlength="80" value="<?= e($q) ?>">
    <?php if ($category !== ''): ?><input type="hidden" name="categorie" value="<?= e($category) ?>"><?php endif; ?>
  </form>

  <ul class="onglets" aria-label="Catégories">
    <li><a href="<?= e(url('/admin/produits', ['q' => $q])) ?>"<?= $category === '' ? ' aria-current="page"' : '' ?>>Tout</a></li>
    <?php foreach (Catalog::CATEGORIES as $key => $label): ?>
      <li><a href="<?= e(url('/admin/produits', ['q' => $q, 'categorie' => $key])) ?>"<?= $category === $key ? ' aria-current="page"' : '' ?>><?= e($label) ?></a></li>
    <?php endforeach; ?>
  </ul>

  <?php if (!$products): ?>
    <p class="carte doux">Aucun produit ne correspond.</p>
  <?php else: ?>
    <p class="doux" role="status"><?= e((string) $count) ?> produit<?= $count > 1 ? 's' : '' ?> affiché<?= $count > 1 ? 's' : '' ?></p>
    <ul class="liste">
      <?php foreach ($products as $p): ?>
        <?php
          $out = (int) $p['stock'] === 0;
          $active = (bool) $p['is_active'];
          $stockAction = e(url('/admin/produits/' . (int) $p['id'] . '/stock'));
        ?>
        <li class="produit<?= $out ? ' produit--epuise' : '' ?><?= $active ? '' : ' produit--masque' ?>">
          <a class="produit__vignette" href="<?= e(url('/admin/produits/' . (int) $p['id'])) ?>" tabindex="-1" aria-hidden="true"><img src="<?= e(product_image_url($p['image'] ?? null)) ?>" alt="" width="56" height="56" loading="lazy"></a>
          <div>
            <p class="produit__nom"><a href="<?= e(url('/admin/produits/' . (int) $p['id'])) ?>"><?= e($p['name']) ?></a></p>
            <p class="produit__prix"><?= e(money((int) $p['price'])) ?>
              <?php if (!empty($p['badge']) && isset(Catalog::BADGES[$p['badge']])): ?><span class="etiquette etiquette--badge"><?= e(Catalog::BADGES[$p['badge']]) ?></span><?php endif; ?>
              <?php if ($out): ?><span class="etiquette etiquette--epuise">ÉPUISÉ</span><?php endif; ?>
            </p>
            <p class="doux"><?= e(Catalog::categoryLabel((string) $p['category'])) ?> · <?= e(Catalog::brandLabel((string) $p['brand'])) ?></p>
          </div>
          <div class="produit__bas">
            <form class="produit__stock" method="post" action="<?= $stockAction ?>">
              <?= csrf_field() ?>
              <input type="hidden" name="q" value="<?= e($q) ?>">
              <input type="hidden" name="categorie" value="<?= e($category) ?>">
              <span class="stock-libelle" id="s<?= (int) $p['id'] ?>">Stock</span>
              <div class="stock" role="group" aria-labelledby="s<?= (int) $p['id'] ?>">
                <button type="submit" name="delta" value="-1" aria-label="Retirer un en stock : <?= e($p['name']) ?>"<?= $out ? ' disabled' : '' ?>>−</button>
                <output aria-live="polite"><?= e((string) $p['stock']) ?></output>
                <button type="submit" name="delta" value="1" aria-label="Ajouter un en stock : <?= e($p['name']) ?>">+</button>
              </div>
            </form>
            <form method="post" action="<?= $stockAction ?>" data-autosubmit>
              <?= csrf_field() ?>
              <input type="hidden" name="q" value="<?= e($q) ?>">
              <input type="hidden" name="categorie" value="<?= e($category) ?>">
              <input type="hidden" name="toggle_active" value="1">
              <input type="hidden" name="is_active" value="0">
              <label class="interrupteur"><input type="checkbox" role="switch" name="is_active" value="1"<?= $active ? ' checked' : '' ?>><?= $active ? 'En vente' : 'Masqué' ?></label>
              <noscript><button class="btn btn--contour btn--compact" type="submit">Valider</button></noscript>
            </form>
          </div>
        </li>
      <?php endforeach; ?>
    </ul>
  <?php endif; ?>

  <a class="btn btn--principal btn--bloc bouton-ajout" href="<?= e(url('/admin/produits/nouveau')) ?>"><svg class="icone" aria-hidden="true"><use href="#a-plus"/></svg>Nouveau produit</a>
</div>
