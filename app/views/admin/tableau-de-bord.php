<?php
/** Tableau de bord. Variables : $username, $today, $toVerify, $newOrders, $outOfStock, $recent. */
use App\Support\OrderStatus;

$todo = $toVerify + $newOrders + $outOfStock;
?>
<div class="contenu">
  <h1 class="titre">Bonjour <?= e($username) ?> !</h1>
  <p class="doux sous-titre"><?= e(date_fr(now())) ?> · <?= $todo > 0 ? e((string) $todo) . ($todo > 1 ? ' choses à faire' : ' chose à faire') : 'Rien d\'urgent' ?></p>

  <div class="chiffres">
    <a class="chiffre" href="<?= e(url('/admin/commandes')) ?>"><span class="chiffre__valeur"><?= e((string) $today) ?></span><span class="chiffre__libelle"><?= $today > 1 ? 'Commandes du jour' : 'Commande du jour' ?></span></a>
    <a class="chiffre<?= $toVerify > 0 ? ' chiffre--alerte' : '' ?>" href="<?= e(url('/admin/commandes', ['statut' => OrderStatus::A_VERIFIER])) ?>"><span class="chiffre__valeur"><?= e((string) $toVerify) ?></span><span class="chiffre__libelle"><?= $toVerify > 1 ? 'Paiements à vérifier' : 'Paiement à vérifier' ?></span></a>
    <a class="chiffre" href="<?= e(url('/admin/commandes', ['statut' => OrderStatus::NOUVELLE])) ?>"><span class="chiffre__valeur"><?= e((string) $newOrders) ?></span><span class="chiffre__libelle"><?= $newOrders > 1 ? 'Nouvelles commandes' : 'Nouvelle commande' ?></span></a>
  </div>
  <a class="chiffre chiffre--ligne" href="<?= e(url('/admin/produits')) ?>"><span class="chiffre__valeur"><?= e((string) $outOfStock) ?></span><span class="chiffre__libelle"><?= $outOfStock > 1 ? 'Produits épuisés' : 'Produit épuisé' ?></span></a>

  <div class="action-rapide">
    <a class="btn btn--principal btn--compact" href="<?= e(url('/admin/produits/nouveau')) ?>"><svg class="icone" aria-hidden="true"><use href="#a-plus"/></svg>Produit</a>
    <a class="btn btn--contour btn--compact" href="<?= e(url('/admin/produits')) ?>">Stock</a>
  </div>

  <div class="carte">
    <h2 class="titre-bloc">Dernières commandes</h2>
    <?php if (!$recent): ?>
      <p class="doux">Aucune commande pour le moment.</p>
    <?php else: ?>
      <ul class="liste">
        <?php foreach ($recent as $o): ?>
          <li><a class="commande commande--simple" href="<?= e(url('/admin/commandes/' . (int) $o['id'])) ?>">
            <span class="commande__num"><?= e($o['number']) ?></span>
            <span class="commande__total"><?= e(money((int) $o['total'])) ?></span>
            <span><span class="statut statut--<?= e($o['status']) ?>"><?= e(OrderStatus::label((string) $o['status'])) ?></span></span>
            <span class="commande__meta"><?= e(date_fr($o['created_at'])) ?></span>
          </a></li>
        <?php endforeach; ?>
      </ul>
    <?php endif; ?>
  </div>
</div>
