<?php
/** Connexion de la gérante. Variables : $username, $error (optionnel). */
?>
<form class="connexion" method="post" action="<?= e(url('/admin/connexion')) ?>" novalidate>
  <?= csrf_field() ?>
  <div class="connexion__logo" aria-hidden="true">
    <svg><use href="#a-logo-clair"/></svg>
    <span class="connexion__nom">Phone Store</span>
    <span class="connexion__sous">Espace gérante</span>
  </div>
  <h1 class="sr-only">Connexion à l'espace gérante Phone Store</h1>

  <?php if (!empty($error)): ?>
    <p class="champ__erreur" role="alert"><svg class="icone" aria-hidden="true"><use href="#a-info"/></svg><?= e($error) ?></p>
  <?php endif; ?>

  <div class="champ champ--premier">
    <label for="id">Identifiant</label>
    <input id="id" name="username" type="text" autocomplete="username" autocapitalize="none" autocorrect="off" spellcheck="false" maxlength="100" required value="<?= e($username ?? '') ?>">
  </div>
  <div class="champ mdp">
    <label for="mdp">Mot de passe</label>
    <input id="mdp" name="password" type="password" autocomplete="current-password" maxlength="200" required>
    <button type="button" data-afficher-mdp="#mdp" aria-pressed="false">Afficher</button>
  </div>
  <button class="btn btn--principal btn--bloc" type="submit">Se connecter</button>
  <p class="doux">Mot de passe oublié : contacte Doudou, il gère le site.</p>
</form>
