<?php
/**
 * Messages flash (succès, erreur, info) : lus une seule fois via flashes().
 */
declare(strict_types=1);

$messages = flashes();
if ($messages === []) {
    return;
}
$types = ['succes' => 'i-coche', 'erreur' => 'i-alerte', 'info' => 'i-info'];
?>
<div class="conteneur flashes">
  <?php foreach ($messages as $message): ?>
    <?php
    $type = isset($types[$message['type'] ?? '']) ? $message['type'] : 'info';
    $role = $type === 'erreur' ? 'alert' : 'status';
    ?>
    <div class="flash flash--<?= e($type) ?>" role="<?= e($role) ?>">
      <svg class="icone" aria-hidden="true"><use href="#<?= e($types[$type]) ?>"/></svg>
      <span><?= e($message['message'] ?? '') ?></span>
    </div>
  <?php endforeach; ?>
</div>
