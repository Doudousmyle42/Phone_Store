<?php
/**
 * La boutique.
 * @var int $feeAkandaOwendo
 */
$mapsUrl = trim(setting('maps_url'));
?>
<div class="conteneur page">
  <h1 class="titre-page">La boutique</h1>
  <div class="texte">
    <p>Une vraie boutique à Libreville. Passe nous voir, ou on te livre.</p>
  </div>

  <h2 class="titre-section">Adresse et horaires</h2>
  <div class="boutique__infos">
    <div><svg class="icone" aria-hidden="true"><use href="#i-lieu"/></svg><span><?= e(setting('address')) ?></span></div>
    <div><svg class="icone" aria-hidden="true"><use href="#i-horloge"/></svg><span><?= e(setting('hours_week')) ?><br><?= e(setting('hours_sunday')) ?></span></div>
  </div>
  <?php if ($mapsUrl !== '' && preg_match('#^https?://#i', $mapsUrl)): ?>
    <a class="btn btn--contour" href="<?= e($mapsUrl) ?>" rel="noopener" target="_blank"><svg class="icone" aria-hidden="true"><use href="#i-lieu"/></svg>Voir sur la carte</a>
  <?php endif; ?>

  <h2 class="titre-section">Livraison</h2>
  <dl class="caract">
    <dt>Libreville</dt><dd><?= e(setting('fee_libreville_note')) ?></dd>
    <dt>Akanda et Owendo</dt><dd><?= e(money($feeAkandaOwendo)) ?></dd>
    <dt>Délai</dt><dd><?= e(setting('delivery_delay')) ?></dd>
  </dl>

  <h2 class="titre-section">Retrait et réservation</h2>
  <div class="texte">
    <p>Tu peux retirer ta commande en boutique, sans frais.</p>
    <p>Tu veux d'abord essayer ? Réserve ton produit, on te le garde : <?= e(setting('reservation_delay')) ?></p>
  </div>

  <h2 class="titre-section">Paiement</h2>
  <ul class="paiements">
    <li>Airtel Money</li>
    <li>Moov Money</li>
    <li>Paiement à la livraison</li>
  </ul>
  <div class="texte">
    <p>Airtel Money et Moov Money : tu envoies le montant manuellement, puis tu nous donnes la référence. On vérifie avant de préparer ta commande.</p>
    <p>Pas de paiement par carte.</p>
  </div>

  <h2 class="titre-section">Garantie</h2>
  <div class="texte">
    <p><?= e(setting('warranty')) ?></p>
    <p>On vend uniquement du neuf.</p>
  </div>

  <a class="btn btn--whatsapp" href="<?= e(wa_link('Bonjour Phone Store !')) ?>"><svg class="icone" aria-hidden="true"><use href="#i-bulle"/></svg>Écrire sur WhatsApp</a>
</div>
