<?php
/** @var array $cart */
/** @var bool $hasUnavailable */
$lines = $cart['lines'];
?>
<div class="conteneur">
  <?= partial('flashes') ?>
  <h1 class="titre-page" id="t-panier">Ton panier</h1>
  <ol class="etapes" aria-label="Étapes de la commande">
    <li aria-current="step">1. Panier</li>
    <li>2. Coordonnées</li>
    <li>3. Confirmation</li>
  </ol>

<?php if ($lines === []): ?>
  <div class="bloc vide">
    <svg class="icone" aria-hidden="true"><use href="#i-caddie"/></svg>
    <p class="titre-bloc">Ton panier est vide.</p>
    <p class="doux">Les prix fous t'attendent.</p>
    <a class="btn btn--contour" href="<?= e(url('/catalogue')) ?>">Voir le catalogue</a>
  </div>
<?php else: ?>
  <p class="doux"><?= e($cart['count']) ?> article<?= $cart['count'] > 1 ? 's' : '' ?></p>
  <div class="disposition">
    <div class="bloc">
      <ul class="lignes">
<?php foreach ($lines as $line):
    $p = $line['product'];
    $id = (int) $p['id'];
    $qty = $line['quantity'];
    $max = min((int) $p['stock'], 10);
?>
        <li class="ligne">
          <div class="ligne__visuel"><img src="<?= e(product_image_url($p['image'] ?? null)) ?>" alt="" width="96" height="96" loading="lazy"></div>
          <div>
            <h2 class="ligne__nom"><a href="<?= e(url('/produit/' . $p['slug'])) ?>"><?= e($p['name']) ?></a></h2>
<?php if ($line['available']): ?>
            <p class="doux"><?= e($p['short_description']) ?></p>
<?php else: ?>
            <p class="stock--epuise">Épuisé pour le moment. Retire-le pour commander.</p>
<?php endif; ?>
          </div>
          <div class="ligne__bas">
            <p class="prix"><?= e(money((int) $p['price'])) ?></p>
            <div class="ligne__outils">
<?php if ($line['available']): ?>
              <form method="post" action="<?= e(url('/panier/modifier')) ?>">
                <?= csrf_field() ?>
                <input type="hidden" name="product_id" value="<?= $id ?>">
                <div class="quantite" role="group" aria-label="Quantité <?= e($p['name']) ?>">
                  <button type="submit" name="quantity" value="<?= $qty - 1 ?>" aria-label="Retirer un">−</button><output aria-live="polite"><?= $qty ?></output><button type="submit" name="quantity" value="<?= min($qty + 1, $max) ?>" aria-label="Ajouter un"<?= $qty >= $max ? ' disabled' : '' ?>>+</button>
                </div>
              </form>
<?php endif; ?>
              <form method="post" action="<?= e(url('/panier/retirer')) ?>">
                <?= csrf_field() ?>
                <input type="hidden" name="product_id" value="<?= $id ?>">
                <button class="lien-btn" type="submit">Retirer<span class="sr-only"> <?= e($p['name']) ?></span></button>
              </form>
            </div>
          </div>
        </li>
<?php endforeach; ?>
      </ul>
    </div>
    <aside class="bloc recap" aria-labelledby="t-recap1">
      <h2 class="titre-bloc" id="t-recap1">Récapitulatif</h2>
      <dl>
        <dt>Sous-total</dt><dd><?= e(money($cart['subtotal'])) ?></dd>
        <dt>Livraison</dt><dd class="doux">Étape suivante</dd>
        <dt class="recap__total">Total</dt><dd class="recap__total"><?= e(money($cart['subtotal'])) ?></dd>
      </dl>
<?php if ($hasUnavailable): ?>
      <p class="doux">Retire les produits épuisés pour passer la commande.</p>
<?php else: ?>
      <a class="btn btn--principal btn--bloc" href="<?= e(url('/commande')) ?>">Passer la commande</a>
<?php endif; ?>
      <p class="recap__note"><svg class="icone" aria-hidden="true"><use href="#i-bouclier"/></svg>Paiement Airtel Money, Moov Money ou à la livraison. Rien n'est débité en ligne.</p>
    </aside>
  </div>
  <p class="espace-haut"><a class="lien-btn" href="<?= e(url('/catalogue')) ?>">Continuer mes achats</a></p>
<?php endif; ?>
</div>
