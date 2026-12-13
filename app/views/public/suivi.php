<?php
/** @var array{order_number:string,phone:string} $old */
/** @var string|null $formError */
?>
<div class="conteneur suivi">
  <h1 class="titre-page espace-haut">Suivre ma commande</h1>
  <p>Entre ton n° de commande et le numéro de téléphone donné à la commande.</p>

  <form class="bloc espace-haut" method="post" action="<?= e(url('/suivi')) ?>" novalidate>
    <?= csrf_field() ?>
    <div class="champ-piege" aria-hidden="true">
      <label for="site_web">Ne pas remplir ce champ</label>
      <input id="site_web" name="site_web" type="text" tabindex="-1" autocomplete="off" value="">
    </div>
<?php if ($formError !== null): ?>
    <div class="resume-erreurs" role="alert" tabindex="-1">
      <h2><?= e($formError) ?></h2>
      <p>Vérifie le n° (ex. PS-2026-0001) et le téléphone, ou écris-nous sur WhatsApp.</p>
    </div>
<?php endif; ?>
    <div class="champ">
      <label for="order_number">N° de commande</label>
      <span class="champ__aide" id="order_number-aide">Ex. PS-2026-0001. Il figure sur ta page de confirmation.</span>
      <input id="order_number" name="order_number" type="text" autocomplete="off" autocapitalize="characters" spellcheck="false" maxlength="30" required aria-describedby="order_number-aide" value="<?= e($old['order_number']) ?>">
    </div>
    <div class="champ">
      <label for="phone">Téléphone utilisé à la commande</label>
      <span class="champ__aide" id="phone-aide">Ex. 074 00 00 00 ou +241 74 00 00 00.</span>
      <input id="phone" name="phone" type="tel" inputmode="tel" autocomplete="tel" maxlength="30" required aria-describedby="phone-aide" value="<?= e($old['phone']) ?>">
    </div>
    <button class="btn btn--principal btn--bloc espace-haut" type="submit">Voir ma commande</button>
  </form>

  <p class="doux espace-haut">Tu as perdu ton n° de commande ? <a href="<?= e(wa_link('Bonjour Phone Store, je voudrais suivre ma commande.')) ?>">Écris-nous sur WhatsApp</a>.</p>
</div>
