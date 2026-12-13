<?php
/**
 * Layout du back-office /admin (mobile d'abord).
 * Variables : $title, $content, $activeTab ('accueil'|'commandes'|'produits'|'reglages'), $hideBar (bool, écran de connexion).
 */
$title = $title ?? 'Gestion — Phone Store';
$activeTab = $activeTab ?? '';
$loggedIn = \App\Core\Auth::check();
$user = $loggedIn ? \App\Core\Auth::user() : null;

$tabs = [
    'accueil'   => ['/admin', 'Accueil', 'a-accueil'],
    'commandes' => ['/admin/commandes', 'Commandes', 'a-recu'],
    'produits'  => ['/admin/produits', 'Produits', 'a-boite'],
    'reglages'  => ['/admin/reglages', 'Réglages', 'a-reglages'],
];
?>
<!DOCTYPE html>
<html lang="fr">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
  <title><?= e($title) ?></title>
  <meta name="robots" content="noindex,nofollow">
  <link rel="preconnect" href="https://fonts.googleapis.com">
  <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
  <link href="https://fonts.googleapis.com/css2?family=Oswald:wght@500;600;700&family=Montserrat:wght@400;500;600&display=swap" rel="stylesheet">
  <link rel="stylesheet" href="<?= e(asset('css/base.css')) ?>">
  <link rel="stylesheet" href="<?= e(asset('css/admin.css')) ?>">
</head>
<body class="admin<?= $loggedIn ? ' admin--connecte' : '' ?>">
  <?php if (is_file(APP_PATH . '/views/partials/sprite.php')) { echo partial('sprite'); } ?>
  <svg class="sprite" width="0" height="0" aria-hidden="true" focusable="false">
    <symbol id="a-logo-sombre" viewBox="0 0 48 40">
      <g fill="none" stroke-linecap="round" stroke-linejoin="round">
        <rect x="17" y="3" width="10" height="17" rx="2" transform="rotate(-10 22 11.5)" stroke-width="2" class="lg-s-a"/>
        <rect x="27" y="4" width="10" height="17" rx="2" transform="rotate(8 32 12.5)" stroke-width="2" class="lg-s-b"/>
        <g stroke-width="3" class="lg-s-trait">
          <path d="M12 14l4 13h22l3-13M41 14l2-7h3M16 27l-2 4h26"/>
          <circle cx="18" cy="35" r="2.5"/><circle cx="36" cy="35" r="2.5"/>
          <path d="M2 15h7M4 20h7M6 25h7" stroke-width="2.5"/>
        </g>
      </g>
    </symbol>
    <symbol id="a-logo-clair" viewBox="0 0 48 40">
      <g fill="none" stroke-linecap="round" stroke-linejoin="round">
        <rect x="17" y="3" width="10" height="17" rx="2" transform="rotate(-10 22 11.5)" stroke-width="2" class="lg-c-a"/>
        <rect x="27" y="4" width="10" height="17" rx="2" transform="rotate(8 32 12.5)" stroke-width="2" class="lg-c-b"/>
        <g stroke-width="3" class="lg-c-trait">
          <path d="M12 14l4 13h22l3-13M41 14l2-7h3M16 27l-2 4h26"/>
          <circle cx="18" cy="35" r="2.5"/><circle cx="36" cy="35" r="2.5"/>
          <path d="M2 15h7M4 20h7M6 25h7" stroke-width="2.5"/>
        </g>
      </g>
    </symbol>
    <symbol id="a-accueil" viewBox="0 0 24 24"><path d="M3 11l9-7 9 7v9a1 1 0 0 1-1 1h-5v-6H9v6H4a1 1 0 0 1-1-1z"/></symbol>
    <symbol id="a-recu" viewBox="0 0 24 24"><path d="M6 3h12v18l-3-2-3 2-3-2-3 2z"/><path d="M9 8h6M9 12h6"/></symbol>
    <symbol id="a-boite" viewBox="0 0 24 24"><path d="M3 7l9-4 9 4v10l-9 4-9-4z"/><path d="M3 7l9 4 9-4M12 11v10"/></symbol>
    <symbol id="a-reglages" viewBox="0 0 24 24"><circle cx="12" cy="12" r="3"/><path d="M19 12a7 7 0 0 0-.1-1.2l2-1.6-2-3.4-2.4 1a7 7 0 0 0-2-1.2L14 3h-4l-.5 2.6a7 7 0 0 0-2 1.2l-2.4-1-2 3.4 2 1.6a7 7 0 0 0 0 2.4l-2 1.6 2 3.4 2.4-1a7 7 0 0 0 2 1.2L10 21h4l.5-2.6a7 7 0 0 0 2-1.2l2.4 1 2-3.4-2-1.6c.1-.4.1-.8.1-1.2z"/></symbol>
    <symbol id="a-retour" viewBox="0 0 24 24"><path d="M15 6l-6 6 6 6"/></symbol>
    <symbol id="a-plus" viewBox="0 0 24 24"><path d="M12 5v14M5 12h14"/></symbol>
    <symbol id="a-recherche" viewBox="0 0 24 24"><circle cx="11" cy="11" r="7"/><path d="M20 20l-4-4"/></symbol>
    <symbol id="a-appel" viewBox="0 0 24 24"><path d="M5 4h4l2 5-2.5 1.5a11 11 0 0 0 5 5L15 13l5 2v4a2 2 0 0 1-2 2A16 16 0 0 1 3 6a2 2 0 0 1 2-2z"/></symbol>
    <symbol id="a-bulle" viewBox="0 0 24 24"><path d="M21 12a8 8 0 0 1-11.6 7.1L4 20l1.1-4.4A8 8 0 1 1 21 12z"/></symbol>
    <symbol id="a-camera" viewBox="0 0 24 24"><path d="M4 8h3l2-3h6l2 3h3v11H4z"/><circle cx="12" cy="13" r="3.5"/></symbol>
    <symbol id="a-info" viewBox="0 0 24 24"><circle cx="12" cy="12" r="9"/><path d="M12 11v5M12 8h.01"/></symbol>
    <symbol id="a-sortie" viewBox="0 0 24 24"><path d="M15 4h4v16h-4M10 8l-4 4 4 4M6 12h10"/></symbol>
    <symbol id="a-image" viewBox="0 0 24 24"><rect x="3" y="4" width="18" height="16" rx="2"/><circle cx="9" cy="10" r="2"/><path d="M21 16l-5-5-8 9"/></symbol>
  </svg>

  <header class="barre sur-sombre">
    <span class="logo-admin">
      <svg aria-hidden="true"><use href="#a-logo-sombre"/></svg>
      <span><span class="logo-admin__nom">Phone Store</span><span class="logo-admin__sous">Gestion</span></span>
    </span>
    <?php if ($user): ?>
      <span class="barre__info"><?= e($user['username']) ?></span>
      <form method="post" action="<?= e(url('/admin/deconnexion')) ?>" class="barre__sortie">
        <?= csrf_field() ?>
        <button class="icone-btn" type="submit" aria-label="Se déconnecter"><svg class="icone" aria-hidden="true"><use href="#a-sortie"/></svg></button>
      </form>
    <?php endif; ?>
  </header>

  <main class="principal" id="contenu">
    <div class="flashes-admin"><?= partial('flashes') ?></div>
    <?= $content ?>
  </main>

  <?php if ($loggedIn): ?>
  <nav aria-label="Navigation de la gestion">
    <ul class="onglets-bas">
      <?php foreach ($tabs as $key => [$path, $label, $icon]): ?>
        <li><a href="<?= e(url($path)) ?>"<?= $activeTab === $key ? ' aria-current="page"' : '' ?>><svg class="icone" aria-hidden="true"><use href="#<?= e($icon) ?>"/></svg><?= e($label) ?></a></li>
      <?php endforeach; ?>
    </ul>
  </nav>
  <?php endif; ?>

  <script src="<?= e(asset('js/admin.js')) ?>" defer></script>
</body>
</html>
