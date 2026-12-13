<?php
/** Réglages boutique. Variables : $groups, $values, $errors, $required. */
$inputTypes = ['text' => 'text', 'tel' => 'tel', 'url' => 'url', 'int' => 'text', 'digits' => 'text'];
?>
<form class="contenu" method="post" action="<?= e(url('/admin/reglages')) ?>" novalidate>
  <?= csrf_field() ?>
  <h1 class="titre">Réglages</h1>

  <?php if ($errors): ?>
    <div class="resume-erreurs" role="alert">
      <h2>Corrige ces points pour enregistrer :</h2>
      <ul><?php foreach ($errors as $key => $message): ?><li><a href="#r-<?= e($key) ?>"><?= e($message) ?></a></li><?php endforeach; ?></ul>
    </div>
  <?php endif; ?>

  <?php foreach ($groups as $groupTitle => $fields): ?>
    <div class="carte carte--pile">
      <h2 class="titre-bloc"><?= e($groupTitle) ?></h2>
      <?php foreach ($fields as $key => [$label, $type, $max, $help]): ?>
        <?php
          $value = (string) ($values[$key] ?? '');
          $pending = str_contains($value, '[À CONFIRMER');
          $hasError = isset($errors[$key]);
          $describedBy = trim(($help !== '' ? 'aide-' . $key : '') . ($hasError ? ' err-' . $key : ''));
        ?>
        <div class="champ champ--premier<?= $type === 'int' ? ' champ--prix' : '' ?>">
          <label for="r-<?= e($key) ?>"><?= e($label) ?><?= (in_array($key, $required, true) || $type === 'int') ? '' : ' <span class="doux">(facultatif)</span>' ?></label>
          <?php if ($type === 'area'): ?>
            <textarea id="r-<?= e($key) ?>" name="<?= e($key) ?>" rows="3" maxlength="<?= (int) $max ?>"<?= $pending ? ' class="a-confirmer"' : '' ?><?= $describedBy !== '' ? ' aria-describedby="' . e($describedBy) . '"' : '' ?><?= $hasError ? ' aria-invalid="true"' : '' ?>><?= e($value) ?></textarea>
          <?php else: ?>
            <input id="r-<?= e($key) ?>" name="<?= e($key) ?>" type="<?= e($inputTypes[$type] ?? 'text') ?>"<?= in_array($type, ['int', 'digits'], true) ? ' inputmode="numeric"' : '' ?><?= $type === 'url' ? ' inputmode="url"' : '' ?> maxlength="<?= (int) $max ?>" value="<?= e($value) ?>"<?= $pending ? ' class="a-confirmer"' : '' ?><?= $describedBy !== '' ? ' aria-describedby="' . e($describedBy) . '"' : '' ?><?= $hasError ? ' aria-invalid="true"' : '' ?>>
            <?php if ($type === 'int'): ?><span class="suffixe" aria-hidden="true">FCFA</span><?php endif; ?>
          <?php endif; ?>
          <?php if ($help !== ''): ?><span class="champ__aide" id="aide-<?= e($key) ?>"><?= e($help) ?></span><?php endif; ?>
          <?php if ($pending): ?><span class="champ__aide a-confirmer-note">À confirmer : remplace ce texte par la vraie information.</span><?php endif; ?>
          <?php if ($hasError): ?><p class="champ__erreur" id="err-<?= e($key) ?>"><svg class="icone" aria-hidden="true"><use href="#a-info"/></svg><?= e($errors[$key]) ?></p><?php endif; ?>
        </div>
      <?php endforeach; ?>
    </div>
  <?php endforeach; ?>

  <button class="btn btn--principal btn--bloc" type="submit">Enregistrer les réglages</button>
</form>
