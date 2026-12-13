<?php
/** Mentions légales. */
?>
<div class="conteneur page">
  <h1 class="titre-page">Mentions légales</h1>

  <h2 class="titre-section">Éditeur du site</h2>
  <div class="texte">
    <p><?= e(setting('shop_name', 'Phone Store')) ?>, <?= e(setting('address')) ?></p>
    <p>Raison sociale et immatriculation : <?= e(setting('legal_owner')) ?></p>
    <p>Contact : WhatsApp <?= e(setting('whatsapp_display')) ?></p>
  </div>

  <h2 class="titre-section">Hébergeur</h2>
  <div class="texte">
    <p>OVH SAS, 2 rue Kellermann, 59100 Roubaix, France.</p>
  </div>

  <h2 class="titre-section">Marques citées</h2>
  <div class="texte">
    <p>Les noms de marques cités sur ce site appartiennent à leurs propriétaires. Ils sont cités à titre informatif, pour décrire les produits en vente.</p>
  </div>

  <h2 class="titre-section">Photos et contenus</h2>
  <div class="texte">
    <p>Les textes et les photos du site sont la propriété de <?= e(setting('shop_name', 'Phone Store')) ?>, sauf mention contraire. Tu ne peux pas les réutiliser sans accord.</p>
  </div>
</div>
