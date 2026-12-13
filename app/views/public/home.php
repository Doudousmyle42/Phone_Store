<?php
/**
 * Accueil.
 * @var array|null $hero
 * @var array $rayons
 * @var array $promos
 * @var array $latest
 * @var int $feeAkandaOwendo
 */
?>
<!-- Hero -->
<section class="hero sur-sombre" aria-labelledby="titre-hero">
  <div class="conteneur hero__grille">
    <div>
      <?php if ($hero !== null && $hero['badge'] === 'prix-fou'): ?>
        <span class="badge badge--prix-fou">Prix fou</span>
      <?php elseif ($hero !== null && $hero['badge'] === 'promo'): ?>
        <span class="badge badge--promo">Promo</span>
      <?php endif; ?>
      <h1 class="hero__titre" id="titre-hero"><?= e(setting('slogan', 'Qualité à prix fous')) ?></h1>
      <?php if ($hero !== null): ?>
        <p class="hero__produit"><?= e($hero['name']) ?></p>
        <p class="hero__prix"><?= e(money((int) $hero['price'])) ?></p>
        <div class="hero__actions">
          <a class="btn btn--clair" href="<?= e(url('/produit/' . $hero['slug'])) ?>">Voir le produit</a>
          <a class="hero__lien" href="<?= e(wa_link('Bonjour Phone Store, je veux commander : ' . $hero['name'] . ' (' . money((int) $hero['price']) . '). Il est disponible ?')) ?>">ou commander sur WhatsApp</a>
        </div>
      <?php else: ?>
        <p class="hero__produit">Téléphones, tablettes, TV et accessoires. Que du neuf.</p>
        <div class="hero__actions">
          <a class="btn btn--clair" href="<?= e(url('/catalogue')) ?>">Voir le catalogue</a>
          <a class="hero__lien" href="<?= e(wa_link('Bonjour Phone Store !')) ?>">ou écrire sur WhatsApp</a>
        </div>
      <?php endif; ?>
    </div>
    <div class="hero__visuel">
      <?php if ($hero !== null): ?>
        <img src="<?= e(product_image_url($hero['image'])) ?>" alt="<?= e($hero['name']) ?>" width="480" height="480" loading="eager">
      <?php else: ?>
        <svg class="icone" aria-hidden="true"><use href="#i-telephone"/></svg>
      <?php endif; ?>
    </div>
  </div>
</section>

<!-- Rayons -->
<section class="section" aria-labelledby="titre-categories">
  <div class="conteneur">
    <div class="section__tete"><h2 class="titre-section" id="titre-categories">Nos rayons</h2></div>
    <ul class="categories">
      <?php foreach ($rayons as $r): ?>
        <li>
          <a class="categorie" href="<?= e(url('/' . $r['key'])) ?>">
            <svg class="icone" aria-hidden="true"><use href="#<?= e($r['icon']) ?>"/></svg>
            <?= e($r['label']) ?>
            <span class="categorie__nb"><?= (int) $r['count'] ?> produit<?= $r['count'] > 1 ? 's' : '' ?></span>
          </a>
        </li>
      <?php endforeach; ?>
    </ul>
  </div>
</section>

<!-- Promos -->
<?php if ($promos): ?>
<section class="section section--grise" aria-labelledby="titre-promos">
  <div class="conteneur">
    <div class="section__tete">
      <h2 class="titre-section" id="titre-promos">Les prix fous du moment</h2>
      <a class="lien-fleche" href="<?= e(url('/catalogue')) ?>">Tout voir<svg class="icone" aria-hidden="true"><use href="#i-fleche"/></svg></a>
    </div>
    <ul class="grille-produits grille-produits--defilement">
      <?php foreach ($promos as $p): ?>
        <li><?= partial('product-card', ['product' => $p]) ?></li>
      <?php endforeach; ?>
    </ul>
  </div>
</section>
<?php endif; ?>

<!-- Nouveautés -->
<?php if ($latest): ?>
<section class="section" aria-labelledby="titre-nouveautes">
  <div class="conteneur">
    <div class="section__tete">
      <h2 class="titre-section" id="titre-nouveautes">Nouveautés</h2>
      <a class="lien-fleche" href="<?= e(url('/catalogue')) ?>">Tout voir<svg class="icone" aria-hidden="true"><use href="#i-fleche"/></svg></a>
    </div>
    <ul class="grille-produits">
      <?php foreach ($latest as $p): ?>
        <li><?= partial('product-card', ['product' => $p]) ?></li>
      <?php endforeach; ?>
    </ul>
  </div>
</section>
<?php endif; ?>

<!-- Comment commander -->
<section class="section section--grise" id="comment" aria-labelledby="titre-comment">
  <div class="conteneur">
    <div class="section__tete"><h2 class="titre-section" id="titre-comment">Commander, c'est simple</h2></div>
    <ol class="etapes">
      <li class="etape"><div><h3 class="etape__titre">Choisis ton produit</h3><p>Ajoute-le au panier. Le prix affiché est le prix payé.</p></div></li>
      <li class="etape"><div><h3 class="etape__titre">Envoie ta commande</h3><p>Ton nom, ton numéro, et ton choix : livraison ou retrait en boutique. Tu peux aussi réserver pour passer l'essayer.</p></div></li>
      <li class="etape"><div><h3 class="etape__titre">Paie et récupère</h3><p>Airtel Money, Moov Money ou à la livraison. Livraison à Libreville : <?= e(setting('fee_libreville_note')) ?>. Akanda et Owendo : <?= e(money($feeAkandaOwendo)) ?>.</p></div></li>
    </ol>
    <ul class="paiements" aria-label="Paiement et modes de remise">
      <li>Airtel Money</li>
      <li>Moov Money</li>
      <li>Paiement à la livraison</li>
      <li>Retrait en boutique</li>
    </ul>
  </div>
</section>

<!-- Vu sur TikTok -->
<section class="section" aria-labelledby="titre-tiktok">
  <div class="conteneur">
    <div class="section__tete">
      <h2 class="titre-section" id="titre-tiktok">Vu sur TikTok</h2>
      <?php $tiktok = setting('tiktok_url'); if (preg_match('#^https://#i', $tiktok)): ?>
      <a class="lien-fleche" href="<?= e($tiktok) ?>" rel="noopener" target="_blank">Voir nos vidéos<svg class="icone" aria-hidden="true"><use href="#i-fleche"/></svg></a>
      <?php endif; ?>
    </div>
    <p>Unboxings, minutes info et lives : retrouve la boutique en vidéo.</p>
  </div>
</section>

<!-- La boutique -->
<section class="section section--grise" id="boutique" aria-labelledby="titre-boutique">
  <div class="conteneur boutique">
    <div>
      <h2 class="titre-section" id="titre-boutique">Une vraie boutique, une vraie personne</h2>
      <p>Ce que tu vois en vidéo est en rayon. Passe nous voir, ou on te livre.</p>
      <p><?= e(setting('warranty')) ?></p>
      <div class="boutique__infos">
        <div><svg class="icone" aria-hidden="true"><use href="#i-lieu"/></svg><span><?= e(setting('address')) ?></span></div>
        <div><svg class="icone" aria-hidden="true"><use href="#i-horloge"/></svg><span><?= e(setting('hours_week')) ?> · <?= e(setting('hours_sunday')) ?></span></div>
      </div>
      <a class="btn btn--whatsapp" href="<?= e(wa_link('Bonjour Phone Store !')) ?>"><svg class="icone" aria-hidden="true"><use href="#i-bulle"/></svg>Écrire sur WhatsApp</a>
      <a class="btn btn--contour" href="<?= e(url('/boutique')) ?>">Infos pratiques</a>
    </div>
  </div>
</section>

<!-- Réparations -->
<section class="section" id="reparations" aria-labelledby="titre-reparations">
  <div class="conteneur">
    <div class="section__tete"><h2 class="titre-section" id="titre-reparations">Réparations</h2></div>
    <p>Ton téléphone a un souci ? On le répare en boutique.</p>
    <a class="btn btn--contour" href="<?= e(url('/reparations')) ?>"><svg class="icone" aria-hidden="true"><use href="#i-outil"/></svg>Demander un devis</a>
  </div>
</section>
