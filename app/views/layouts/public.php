<?php
/**
 * Layout public de la boutique.
 * Variables : $content (HTML déjà échappé), $title, $metaDescription, $pageCss, $pageJs, $bodyClass, $noindex, $activeNav.
 */
declare(strict_types=1);

$title = (string) ($title ?? 'Phone Store');
$metaDescription = (string) ($metaDescription ?? 'Téléphones, tablettes, TV et accessoires à Libreville. Qualité à prix fous.');
$pageCss = (array) ($pageCss ?? []);
$pageJs = (array) ($pageJs ?? []);
$bodyClass = (string) ($bodyClass ?? '');
$noindex = (bool) ($noindex ?? false);
$activeNav = (string) ($activeNav ?? '');
?>
<!DOCTYPE html>
<html lang="fr">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
  <title><?= e($title) ?> · Phone Store</title>
  <meta name="description" content="<?= e($metaDescription) ?>">
<?php if ($noindex): ?>
  <meta name="robots" content="noindex, nofollow">
<?php endif; ?>
  <link rel="icon" type="image/svg+xml" href="<?= e(asset('img/favicon.svg')) ?>">
  <link rel="preconnect" href="https://fonts.googleapis.com">
  <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
  <link href="https://fonts.googleapis.com/css2?family=Oswald:wght@500;600;700&family=Montserrat:wght@400;500;600&display=swap" rel="stylesheet">
  <link rel="stylesheet" href="<?= e(asset('css/base.css')) ?>">
  <link rel="stylesheet" href="<?= e(asset('css/components.css')) ?>">
<?php foreach ($pageCss as $css): ?>
  <link rel="stylesheet" href="<?= e(asset('css/' . $css)) ?>">
<?php endforeach; ?>
</head>
<body<?= $bodyClass !== '' ? ' class="' . e($bodyClass) . '"' : '' ?>>
  <?= partial('sprite') ?>
  <a class="lien-evitement" href="#contenu">Aller au contenu</a>
  <?= partial('header', ['activeNav' => $activeNav]) ?>
  <?= partial('flashes') ?>
  <main id="contenu">
<?= $content ?>
  </main>
  <?= partial('footer') ?>
  <?= partial('wa-flottant') ?>
  <script src="<?= e(asset('js/app.js')) ?>" defer></script>
<?php foreach ($pageJs as $js): ?>
  <script src="<?= e(asset('js/' . $js)) ?>" defer></script>
<?php endforeach; ?>
</body>
</html>
