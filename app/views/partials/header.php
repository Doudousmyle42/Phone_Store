<?php
/**
 * En-tête boutique : bandeau réassurance, logo, navigation, recherche, panier, menu mobile.
 * Variables : $activeNav (accueil|catalogue|telephones|tablettes|tv|accessoires|reparations|boutique|suivi|'').
 */
declare(strict_types=1);

$activeNav = (string) ($activeNav ?? '');
$cartCount = class_exists(\App\Services\Cart::class) ? (int) \App\Services\Cart::count() : 0;

/** Entrées de navigation : clé, libellé, URL, icône du menu mobile. */
$navItems = [
    ['accueil', 'Accueil', url('/'), 'i-maison'],
    ['catalogue', 'Catalogue', url('/catalogue'), 'i-promo'],
    ['telephones', 'Téléphones', url('/telephones'), 'i-telephone'],
    ['tablettes', 'Tablettes', url('/tablettes'), 'i-tablette'],
    ['tv', 'TV', url('/tv'), 'i-tv'],
    ['accessoires', 'Accessoires', url('/accessoires'), 'i-casque'],
    ['reparations', 'Réparations', url('/reparations'), 'i-outil'],
    ['boutique', 'La boutique', url('/boutique'), 'i-lieu'],
];
$panierLabel = $cartCount > 0 ? 'Panier, ' . $cartCount . ($cartCount > 1 ? ' articles' : ' article') : 'Panier, vide';
?>
<div class="bandeau sur-sombre">
  <ul class="bandeau__liste" aria-label="Nos engagements">
    <li class="bandeau__item"><svg class="icone" aria-hidden="true"><use href="#i-camion"/></svg>Livraison Libreville</li>
    <li class="bandeau__item"><svg class="icone" aria-hidden="true"><use href="#i-portefeuille"/></svg>Airtel / Moov Money</li>
    <li class="bandeau__item"><svg class="icone" aria-hidden="true"><use href="#i-bouclier"/></svg>Garantie 1 mois</li>
  </ul>
</div>

<header class="entete">
  <div class="conteneur">
    <div class="entete__barre">
      <a class="icone-btn btn-menu" href="#menu" data-panneau="menu" aria-controls="menu" aria-label="Ouvrir le menu"><svg class="icone" aria-hidden="true"><use href="#i-menu"/></svg></a>
      <a class="logo" href="<?= e(url('/')) ?>" aria-label="Phone Store, qualité à prix fous, accueil">
        <svg class="logo__picto" aria-hidden="true"><use href="#logo-caddie"/></svg>
        <span class="logo__textes" aria-hidden="true"><span class="logo__nom">Phone Store</span><span class="logo__slogan">Qualité à prix fous</span></span>
      </a>
      <nav class="nav-principale" aria-label="Navigation principale">
        <ul>
          <?php foreach ($navItems as [$cle, $libelle, $lien]): ?>
            <li><a href="<?= e($lien) ?>"<?= $activeNav === $cle ? ' aria-current="page"' : '' ?>><?= e($libelle) ?></a></li>
          <?php endforeach; ?>
        </ul>
      </nav>
      <form class="recherche recherche--desktop" role="search" method="get" action="<?= e(url('/catalogue')) ?>">
        <label class="sr-only" for="recherche-d">Rechercher un produit</label>
        <svg class="icone" aria-hidden="true"><use href="#i-recherche"/></svg>
        <input class="recherche__champ" id="recherche-d" type="search" name="q" maxlength="100" placeholder="Téléphone, TV, chargeur…" value="<?= e(query_param('q')) ?>">
      </form>
      <a class="icone-btn" href="<?= e(url('/panier')) ?>" aria-label="<?= e($panierLabel) ?>">
        <svg class="icone" aria-hidden="true"><use href="#i-caddie"/></svg>
        <span class="pastille<?= $cartCount > 0 ? '' : ' pastille--vide' ?>" aria-hidden="true"><?= e($cartCount) ?></span>
      </a>
    </div>
    <form class="recherche recherche--mobile" role="search" method="get" action="<?= e(url('/catalogue')) ?>">
      <label class="sr-only" for="recherche-m">Rechercher un produit</label>
      <svg class="icone" aria-hidden="true"><use href="#i-recherche"/></svg>
      <input class="recherche__champ" id="recherche-m" type="search" name="q" maxlength="100" placeholder="Téléphone, TV, chargeur…" value="<?= e(query_param('q')) ?>">
    </form>
  </div>
</header>

<!-- Menu mobile plein écran : repli :target sans JavaScript -->
<div class="menu" id="menu" role="dialog" aria-modal="true" aria-label="Menu">
  <div class="menu__haut">
    <span class="menu__titre">Menu</span>
    <a class="icone-btn" href="#" data-panneau-fermer="menu" aria-label="Fermer le menu"><svg class="icone" aria-hidden="true"><use href="#i-fermer"/></svg></a>
  </div>
  <ul class="menu__liste">
    <?php foreach ($navItems as [$cle, $libelle, $lien, $icone]): ?>
      <li><a href="<?= e($lien) ?>"<?= $activeNav === $cle ? ' aria-current="page"' : '' ?>><svg class="icone" aria-hidden="true"><use href="#<?= e($icone) ?>"/></svg><?= e($libelle) ?></a></li>
    <?php endforeach; ?>
      <li><a href="<?= e(url('/suivi')) ?>"<?= $activeNav === 'suivi' ? ' aria-current="page"' : '' ?>><svg class="icone" aria-hidden="true"><use href="#i-boite"/></svg>Suivre ma commande</a></li>
  </ul>
  <div class="menu__bas">
    <p>Une question ? On répond tout de suite.</p>
    <a class="btn btn--whatsapp btn--bloc" href="<?= e(wa_link('Bonjour Phone Store, j\'ai une question.')) ?>"><svg class="icone" aria-hidden="true"><use href="#i-bulle"/></svg>Écrire sur WhatsApp</a>
  </div>
</div>
