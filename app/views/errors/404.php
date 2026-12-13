<?php
/** Page introuvable. */
?>
<div class="conteneur page">
  <div class="encart-erreur">
    <svg class="icone" aria-hidden="true"><use href="#i-recherche"/></svg>
    <h1 class="encart-erreur__titre">Ce produit est parti trop vite.</h1>
    <p>Cette page n'existe pas ou plus. Regarde le catalogue, ou demande-nous.</p>
    <div class="encart-erreur__actions">
      <a class="btn btn--principal btn--compact" href="<?= e(url('/catalogue')) ?>">Voir le catalogue</a>
      <a class="btn btn--whatsapp btn--compact" href="<?= e(wa_link('Bonjour Phone Store, je cherche un produit.')) ?>"><svg class="icone" aria-hidden="true"><use href="#i-bulle"/></svg>Demande-nous</a>
    </div>
  </div>
</div>
