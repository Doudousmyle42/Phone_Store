<?php
/**
 * En-tête épuré du tunnel de commande : logo + aide WhatsApp, pas de navigation.
 */
declare(strict_types=1);
?>
<header class="entete entete--tunnel">
  <div class="conteneur">
    <div class="entete__barre">
      <a class="logo" href="<?= e(url('/')) ?>" aria-label="Phone Store, accueil">
        <svg class="logo__picto" aria-hidden="true"><use href="#logo-caddie"/></svg>
        <span class="logo__textes" aria-hidden="true"><span class="logo__nom">Phone Store</span><span class="logo__slogan">Qualité à prix fous</span></span>
      </a>
      <a class="entete__aide" href="<?= e(wa_link('Bonjour Phone Store, j\'ai besoin d\'aide pour ma commande.')) ?>">
        <svg class="icone" aria-hidden="true"><use href="#i-bulle"/></svg>Besoin d'aide ?
      </a>
    </div>
  </div>
</header>
