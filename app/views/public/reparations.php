<?php
/**
 * Réparations.
 * @var string $waDevis
 */
?>
<div class="conteneur page">
  <h1 class="titre-page">Réparations</h1>
  <div class="texte">
    <p>Ton téléphone a un souci ? On le répare en boutique.</p>
    <p>Envoie le modèle et la panne sur WhatsApp, on te fait un devis.</p>
  </div>

  <a class="btn btn--whatsapp" href="<?= e($waDevis) ?>"><svg class="icone" aria-hidden="true"><use href="#i-bulle"/></svg>Demander un devis sur WhatsApp</a>

  <h2 class="titre-section">Ce qu'on répare</h2>
  <dl class="caract">
    <dt>Types de réparations</dt><dd>[À CONFIRMER : écran, batterie, connecteur de charge, autres]</dd>
    <dt>Marques prises en charge</dt><dd>[À CONFIRMER]</dd>
    <dt>Délais</dt><dd>[À CONFIRMER : délai indicatif]</dd>
    <dt>Prix</dt><dd>[À CONFIRMER : tarifs indicatifs, devis donné avant la réparation]</dd>
  </dl>

  <h2 class="titre-section">Comment ça se passe</h2>
  <ol class="texte">
    <li>Tu nous écris le modèle et la panne.</li>
    <li>On te répond avec un devis.</li>
    <li>Tu passes à la boutique : <?= e(setting('address')) ?></li>
  </ol>
</div>
