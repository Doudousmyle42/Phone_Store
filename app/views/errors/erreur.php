<?php
/**
 * Erreur générique (419, 405, 500…).
 * @var int $status
 * @var string $message
 */
$status = (int) ($status ?? 500);
$message = (string) ($message ?? '');

$titres = [
    419 => 'Ta session a expiré, recharge la page et réessaie.',
    405 => 'Cette action n\'est pas possible ici.',
    500 => 'Un souci technique. On s\'en occupe.',
];
$titre = $titres[$status] ?? 'Un souci technique. On s\'en occupe.';
?>
<div class="conteneur page">
  <div class="encart-erreur">
    <svg class="icone" aria-hidden="true"><use href="#i-recherche"/></svg>
    <h1 class="encart-erreur__titre"><?= e($titre) ?></h1>
    <?php if ($message !== ''): ?>
      <p><?= e($message) ?></p>
    <?php endif; ?>
    <div class="encart-erreur__actions">
      <a class="btn btn--principal btn--compact" href="<?= e(url('/')) ?>">Retour à l'accueil</a>
      <a class="btn btn--whatsapp btn--compact" href="<?= e(wa_link('Bonjour Phone Store, j\'ai un souci sur le site.')) ?>"><svg class="icone" aria-hidden="true"><use href="#i-bulle"/></svg>WhatsApp</a>
    </div>
  </div>
</div>
