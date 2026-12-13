<?php
/**
 * Fiche produit.
 * @var array $product
 * @var string $categoryLabel
 * @var array $specs
 * @var array $similar
 * @var int $maxQuantity
 * @var int $feeAkandaOwendo
 */
use App\Support\Catalog;

$price = (int) $product['price'];
$inStock = (int) $product['stock'] > 0;
$onSale = $product['old_price'] !== null && (int) $product['old_price'] > $price;
$images = $product['images'] ?? [];
$waOrder = wa_link('Bonjour Phone Store, je veux commander : ' . $product['name'] . ' (' . money($price) . '). Il est disponible ?');
$waBack = wa_link('Bonjour Phone Store, préviens-moi quand ce produit revient : ' . $product['name'] . '.');
?>
<div class="conteneur">
  <nav class="fil" aria-label="Fil d'Ariane">
    <ol>
      <li><a href="<?= e(url('/')) ?>">Accueil</a></li>
      <li><a href="<?= e(url('/' . $product['category'])) ?>"><?= e($categoryLabel) ?></a></li>
      <li aria-current="page"><?= e($product['name']) ?></li>
    </ol>
  </nav>

  <div class="fiche">
    <!-- Galerie -->
    <section class="galerie" aria-label="Photos du produit">
      <div class="galerie__principale">
        <ul class="galerie__piste">
          <?php if ($images): ?>
            <?php foreach ($images as $i => $img): ?>
              <li><div class="galerie__vue"><img src="<?= e(product_image_url($img['filename'])) ?>" alt="<?= e($product['name']) ?>, photo <?= $i + 1 ?>" width="800" height="800"<?= $i === 0 ? '' : ' loading="lazy"' ?>></div></li>
            <?php endforeach; ?>
          <?php else: ?>
            <li><div class="galerie__vue"><img src="<?= e(product_image_url(null)) ?>" alt="<?= e($product['name']) ?>" width="800" height="800"></div></li>
          <?php endif; ?>
        </ul>
      </div>
      <?php if (count($images) > 1): ?>
        <ul class="galerie__vignettes" aria-label="Miniatures">
          <?php foreach ($images as $i => $img): ?>
            <li><button type="button" data-galerie="<?= $i ?>"<?= $i === 0 ? ' aria-current="true"' : '' ?> aria-label="Photo <?= $i + 1 ?>"><img src="<?= e(product_image_url($img['filename'])) ?>" alt="" width="80" height="80" loading="lazy"></button></li>
          <?php endforeach; ?>
        </ul>
      <?php endif; ?>
    </section>

    <!-- Bloc d'achat -->
    <section class="achat" aria-labelledby="nom-produit">
      <div class="achat__badges">
        <?php if (!empty($product['badge']) && isset(Catalog::BADGES[$product['badge']])): ?>
          <span class="badge badge--<?= e($product['badge']) ?>"><?= e(Catalog::BADGES[$product['badge']]) ?></span>
        <?php endif; ?>
        <?php if ($inStock): ?>
          <span class="badge badge--stock">En stock</span>
        <?php else: ?>
          <span class="badge badge--epuise">Épuisé</span>
        <?php endif; ?>
      </div>
      <h1 class="achat__nom" id="nom-produit"><?= e($product['name']) ?></h1>
      <?php if (trim((string) $product['short_description']) !== ''): ?>
        <p class="achat__accroche"><?= e($product['short_description']) ?></p>
      <?php endif; ?>

      <div class="achat__prix">
        <p class="prix prix--grand<?= $onSale ? ' prix--promo' : '' ?><?= $inStock ? '' : ' prix--epuise' ?>"><?= e(money($price)) ?></p>
        <?php if ($onSale): ?>
          <p class="prix-ancien"><span class="sr-only">Ancien prix : </span><?= e(money((int) $product['old_price'])) ?></p>
        <?php endif; ?>
      </div>

      <ul class="faits">
        <li><svg class="icone" aria-hidden="true"><use href="#i-boite"/></svg><span>État : <strong>Neuf</strong></span></li>
        <li><svg class="icone" aria-hidden="true"><use href="#i-bouclier"/></svg><span>Garantie : <?= e(setting('warranty')) ?></span></li>
        <?php if ($inStock): ?>
          <li><svg class="icone" aria-hidden="true"><use href="#i-lieu"/></svg><span class="faits__stock"><?= (int) $product['stock'] <= 3 ? 'Plus que ' . (int) $product['stock'] . ' en boutique' : 'Disponible en boutique, Libreville' ?></span></li>
        <?php endif; ?>
      </ul>

      <?php if (!empty($product['is_demo'])): ?>
        <p class="mention">Produit fictif de démonstration.</p>
      <?php endif; ?>

      <?php if ($inStock): ?>
        <form class="achat__actions" id="actions-achat" method="post" action="<?= e(url('/panier/ajouter')) ?>">
          <?= csrf_field() ?>
          <input type="hidden" name="product_id" value="<?= (int) $product['id'] ?>">
          <div class="option">
            <label class="option__libelle" for="quantite">Quantité</label>
            <select class="champ" id="quantite" name="quantity">
              <?php for ($n = 1; $n <= $maxQuantity; $n++): ?>
                <option value="<?= $n ?>"><?= $n ?></option>
              <?php endfor; ?>
            </select>
          </div>
          <button class="btn btn--principal" type="submit"><svg class="icone" aria-hidden="true"><use href="#i-caddie"/></svg>Ajouter au panier</button>
          <a class="btn btn--whatsapp" href="<?= e($waOrder) ?>"><svg class="icone" aria-hidden="true"><use href="#i-bulle"/></svg>Commander sur WhatsApp</a>
        </form>
      <?php else: ?>
        <div class="rupture" id="prevenir">
          <p class="rupture__titre">Victime de son succès.</p>
          <p>On te prévient au retour ?</p>
          <a class="btn btn--whatsapp btn--bloc" href="<?= e($waBack) ?>"><svg class="icone" aria-hidden="true"><use href="#i-bulle"/></svg>Me prévenir sur WhatsApp</a>
        </div>
      <?php endif; ?>

      <ul class="reassurance">
        <li><svg class="icone" aria-hidden="true"><use href="#i-portefeuille"/></svg><span><strong>Paiement</strong>Airtel Money, Moov Money ou à la livraison. Pas de paiement par carte.</span></li>
        <li><svg class="icone" aria-hidden="true"><use href="#i-camion"/></svg><span><strong>Livraison</strong>Libreville : <?= e(setting('fee_libreville_note')) ?>. Akanda et Owendo : <?= e(money($feeAkandaOwendo)) ?>.</span></li>
        <li><svg class="icone" aria-hidden="true"><use href="#i-lieu"/></svg><span><strong>Retrait ou réservation en boutique</strong><?= e(setting('address')) ?> · <?= e(setting('hours_week')) ?> · <?= e(setting('hours_sunday')) ?></span></li>
      </ul>
    </section>
  </div>
</div>

<!-- Description et caractéristiques -->
<?php if (trim((string) $product['description']) !== '' || $specs): ?>
<section class="details" aria-label="Détails du produit">
  <div class="conteneur details__grille">
    <?php if (trim((string) $product['description']) !== ''): ?>
      <div>
        <h2 class="titre-section">Description</h2>
        <div class="texte"><p><?= nl2br(e($product['description'])) ?></p></div>
      </div>
    <?php endif; ?>
    <?php if ($specs): ?>
      <div>
        <h2 class="titre-section">Caractéristiques</h2>
        <dl class="caract">
          <?php foreach ($specs as [$key, $value]): ?>
            <dt><?= e($key) ?></dt><dd><?= e($value) ?></dd>
          <?php endforeach; ?>
        </dl>
      </div>
    <?php endif; ?>
  </div>
</section>
<?php endif; ?>

<!-- Produits similaires -->
<?php if ($similar): ?>
<section class="similaires" aria-labelledby="titre-similaires">
  <div class="conteneur">
    <h2 class="titre-section" id="titre-similaires">Tu aimeras aussi</h2>
    <ul class="rangee">
      <?php foreach ($similar as $p): ?>
        <li><?= partial('product-card', ['product' => $p]) ?></li>
      <?php endforeach; ?>
    </ul>
  </div>
</section>
<?php endif; ?>
