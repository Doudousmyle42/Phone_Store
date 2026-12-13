<?php
/**
 * Carte produit. Variable : $product (ligne products + 'image').
 */
declare(strict_types=1);

use App\Support\Catalog;

$product = $product ?? [];
$nom = (string) ($product['name'] ?? '');
$prix = (int) ($product['price'] ?? 0);
$ancienPrix = isset($product['old_price']) && $product['old_price'] !== null ? (int) $product['old_price'] : 0;
$enPromo = $ancienPrix > $prix;
$stock = (int) ($product['stock'] ?? 0);
$epuise = $stock <= 0;
$badge = (string) ($product['badge'] ?? '');
$lienProduit = url('/produit/' . (string) ($product['slug'] ?? ''));
$info = array_filter([
    Catalog::brandLabel((string) ($product['brand'] ?? '')),
    Catalog::categoryLabel((string) ($product['category'] ?? '')),
]);
$messageRetour = 'Bonjour Phone Store, préviens-moi quand « ' . $nom . ' » sera de retour.';
?>
<article class="carte<?= $epuise ? ' carte--epuise' : '' ?>">
  <div class="carte__visuel">
    <?php if (isset(Catalog::BADGES[$badge])): ?>
      <span class="badge badge--<?= e($badge) ?>"><?= e(Catalog::BADGES[$badge]) ?></span>
    <?php endif; ?>
    <img src="<?= e(product_image_url($product['image'] ?? null)) ?>" width="400" height="400" loading="lazy" alt="<?= e($nom) ?>">
  </div>
  <div class="carte__corps">
    <h3 class="carte__nom"><a href="<?= e($lienProduit) ?>"><?= e($nom) ?></a></h3>
    <?php if ($info): ?>
      <p class="carte__info"><?= e(implode(' · ', $info)) ?></p>
    <?php endif; ?>
    <p>
      <span class="prix<?= $enPromo ? ' prix--promo' : '' ?>"><?= e(money($prix)) ?></span>
      <?php if ($enPromo): ?>
        <br><span class="prix-ancien"><span class="sr-only">Ancien prix : </span><?= e(money($ancienPrix)) ?></span>
      <?php endif; ?>
    </p>
    <p class="stock<?= $epuise ? ' stock--epuise' : '' ?>"><?= $epuise ? 'Épuisé' : 'En stock' ?></p>
    <?php if (!empty($product['is_demo'])): ?>
      <p class="mention-demo">Produit fictif de démonstration</p>
    <?php endif; ?>
    <div class="carte__action">
      <?php if (!$epuise): ?>
        <form method="post" action="<?= e(url('/panier/ajouter')) ?>">
          <?= csrf_field() ?>
          <input type="hidden" name="product_id" value="<?= e((int) ($product['id'] ?? 0)) ?>">
          <input type="hidden" name="quantity" value="1">
          <button class="btn btn--principal btn--compact btn--bloc" type="submit" aria-label="Ajouter <?= e($nom) ?> au panier">Ajouter</button>
        </form>
      <?php else: ?>
        <a class="btn btn--contour btn--compact btn--bloc" href="<?= e(wa_link($messageRetour)) ?>">On te prévient au retour ?</a>
      <?php endif; ?>
    </div>
  </div>
</article>
