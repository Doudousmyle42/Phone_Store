<?php
/**
 * Layout du tunnel de commande (panier, commande, confirmation) : en-tête épuré, pas de WhatsApp flottant.
 * Variables : $content (HTML déjà échappé), $title, $metaDescription, $pageCss, $pageJs, $bodyClass, $noindex.
 */
declare(strict_types=1);

$title = (string) ($title ?? 'Commande');
$metaDescription = (string) ($metaDescription ?? 'Passe ta commande chez Phone Store, Libreville.');
$pageCss = (array) ($pageCss ?? []);
$pageJs = (array) ($pageJs ?? []);
$bodyClass = (string) ($bodyClass ?? '');
$noindex = (bool) ($noindex ?? false);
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
  <?= partial('header-tunnel') ?>
  <main id="contenu">
<?= $content ?>
  </main>
  <footer class="pied pied--tunnel sur-sombre">
    <div class="conteneur">
      <p><a href="<?= e(url('/')) ?>">Retour à la boutique</a> · <a href="<?= e(url('/suivi')) ?>">Suivre ma commande</a> · <a href="<?= e(url('/mentions-legales')) ?>">Mentions légales</a> · <a href="<?= e(url('/confidentialite')) ?>">Confidentialité</a></p>
    </div>
  </footer>
  <script src="<?= e(asset('js/app.js')) ?>" defer></script>
<?php foreach ($pageJs as $js): ?>
  <script src="<?= e(asset('js/' . $js)) ?>" defer></script>
<?php endforeach; ?>
</body>
</html>
