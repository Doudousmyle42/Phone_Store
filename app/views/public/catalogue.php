<?php
/**
 * Catalogue.
 * @var string $titre
 * @var array $products
 * @var string $categorie
 * @var string $marque
 * @var string $q
 * @var string $tri
 * @var array $actifs
 * @var string $allUrl
 * @var array $categoryUrls
 * @var string $formAction
 * @var string $resetUrl
 * @var string $waVide
 */
use App\Support\Catalog;

$icons = ['telephones' => 'i-telephone', 'tablettes' => 'i-tablette', 'tv' => 'i-tv', 'accessoires' => 'i-casque'];
$nb = count($products);
$nbFiltres = count($actifs);
?>
<div class="conteneur catalogue" id="catalogue">
  <nav class="fil" aria-label="Fil d'Ariane">
    <ol>
      <li><a href="<?= e(url('/')) ?>">Accueil</a></li>
      <?php if ($categorie !== ''): ?>
        <li><a href="<?= e(url('/catalogue')) ?>">Catalogue</a></li>
      <?php endif; ?>
      <li aria-current="page"><?= e($titre) ?></li>
    </ol>
  </nav>
  <h1 class="titre-page"><?= e($titre) ?><span class="titre-page__nb"><?= $nb ?> produit<?= $nb > 1 ? 's' : '' ?><?= $q !== '' ? ' pour « ' . e($q) . ' »' : '' ?></span></h1>

  <ul class="puces" aria-label="Catégories">
    <li><a class="puce" href="<?= e(url('/catalogue')) ?>"<?= $categorie === '' ? ' aria-current="page"' : '' ?>>Tout</a></li>
    <?php foreach (Catalog::CATEGORIES as $key => $label): ?>
      <li>
        <a class="puce" href="<?= e($categoryUrls[$key]) ?>"<?= $categorie === $key ? ' aria-current="page"' : '' ?>>
          <svg class="icone" aria-hidden="true"><use href="#<?= e($icons[$key] ?? 'i-casque') ?>"/></svg><?= e($label) ?>
        </a>
      </li>
    <?php endforeach; ?>
  </ul>

  <div class="outils">
    <a class="btn btn-filtres btn--compact" href="#filtres"><svg class="icone" aria-hidden="true"><use href="#i-filtre"/></svg>Filtrer<?php if ($nbFiltres > 0): ?> <span class="btn-filtres__nb" aria-label="<?= $nbFiltres ?> filtre<?= $nbFiltres > 1 ? 's' : '' ?> actif<?= $nbFiltres > 1 ? 's' : '' ?>"><?= $nbFiltres ?></span><?php endif; ?></a>
    <div class="tri">
      <label class="sr-only" for="tri">Trier par</label>
      <select id="tri" name="tri" form="form-filtres" data-auto-submit>
        <?php foreach (Catalog::SORTS as $key => $label): ?>
          <option value="<?= e($key) ?>"<?= $tri === $key ? ' selected' : '' ?>><?= e($label) ?></option>
        <?php endforeach; ?>
      </select>
      <svg class="icone" aria-hidden="true"><use href="#i-fleche"/></svg>
    </div>
  </div>

  <?php if ($actifs): ?>
    <ul class="filtres-actifs" aria-label="Filtres actifs">
      <?php foreach ($actifs as $f): ?>
        <li><a class="filtre-actif" href="<?= e($f['url']) ?>" aria-label="Retirer le filtre : <?= e($f['label']) ?>"><?= e($f['label']) ?> <svg class="icone" aria-hidden="true"><use href="#i-fermer"/></svg></a></li>
      <?php endforeach; ?>
      <li><a class="lien-reinit" href="<?= e($resetUrl) ?>">Tout effacer</a></li>
    </ul>
  <?php endif; ?>

  <div class="resultats">
    <aside class="filtres" id="filtres" aria-labelledby="titre-filtres">
      <div class="filtres__haut">
        <h2 class="filtres__titre" id="titre-filtres">Filtres</h2>
        <a class="icone-btn" href="#catalogue" aria-label="Fermer les filtres"><svg class="icone" aria-hidden="true"><use href="#i-fermer"/></svg></a>
      </div>
      <form class="filtres__corps" id="form-filtres" method="get" action="<?= e($formAction) ?>">
        <?php if ($q !== ''): ?>
          <input type="hidden" name="q" value="<?= e($q) ?>">
        <?php endif; ?>
        <fieldset class="groupe">
          <legend>Marque</legend>
          <label class="choix"><input type="radio" name="marque" value=""<?= $marque === '' ? ' checked' : '' ?>>Toutes</label>
          <?php foreach (Catalog::BRANDS as $key => $label): ?>
            <label class="choix"><input type="radio" name="marque" value="<?= e($key) ?>"<?= $marque === $key ? ' checked' : '' ?>><?= e($label) ?></label>
          <?php endforeach; ?>
          <p class="note-filtre">Uniquement du neuf sur le site.</p>
        </fieldset>
        <button class="btn btn--principal btn--compact btn--bloc" type="submit">Appliquer</button>
      </form>
      <div class="filtres__bas">
        <a class="btn btn--contour btn--compact" href="<?= e($resetUrl) ?>">Effacer</a>
        <button class="btn btn--principal btn--compact" type="submit" form="form-filtres">Voir <?= $nb ?> produit<?= $nb > 1 ? 's' : '' ?></button>
      </div>
    </aside>

    <section aria-labelledby="titre-liste">
      <h2 class="sr-only" id="titre-liste">Résultats</h2>
      <?php if ($products): ?>
        <ul class="grille-produits">
          <?php foreach ($products as $p): ?>
            <li><?= partial('product-card', ['product' => $p]) ?></li>
          <?php endforeach; ?>
        </ul>
      <?php else: ?>
        <div class="encart-erreur">
          <svg class="icone" aria-hidden="true"><use href="#i-recherche"/></svg>
          <p class="encart-erreur__titre"><?= $q !== '' ? 'Rien trouvé pour « ' . e($q) . ' »' : 'Rien à afficher ici' ?></p>
          <p>Tu ne trouves pas ? Demande-nous. On l'a peut-être en boutique.</p>
          <div class="encart-erreur__actions">
            <?php if ($actifs): ?>
              <a class="lien-reinit" href="<?= e($resetUrl) ?>">Effacer les filtres</a>
            <?php endif; ?>
            <a class="btn btn--whatsapp btn--compact" href="<?= e($waVide) ?>"><svg class="icone" aria-hidden="true"><use href="#i-bulle"/></svg>Demande-nous</a>
          </div>
        </div>
      <?php endif; ?>
    </section>
  </div>
</div>
