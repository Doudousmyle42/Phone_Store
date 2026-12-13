<?php
/** Liste des commandes. Variables : $orders, $status (?string), $counts, $total, $page, $hasMore. */
use App\Support\Checkout;
use App\Support\OrderStatus;
?>
<div class="contenu">
  <h1 class="titre">Commandes</h1>

  <ul class="onglets" aria-label="Filtrer par statut">
    <li><a href="<?= e(url('/admin/commandes')) ?>"<?= $status === null ? ' aria-current="page"' : '' ?>>Toutes <b><?= e((string) $total) ?></b></a></li>
    <?php foreach (OrderStatus::LABELS as $key => $label): ?>
      <li><a href="<?= e(url('/admin/commandes', ['statut' => $key])) ?>"<?= $status === $key ? ' aria-current="page"' : '' ?>><?= e($label) ?> <b><?= e((string) ($counts[$key] ?? 0)) ?></b></a></li>
    <?php endforeach; ?>
  </ul>

  <?php if (!$orders): ?>
    <p class="carte doux">Aucune commande<?= $status !== null ? ' avec ce statut' : '' ?> pour le moment.</p>
  <?php else: ?>
    <ul class="liste">
      <?php foreach ($orders as $o): ?>
        <li><a class="commande" href="<?= e(url('/admin/commandes/' . (int) $o['id'])) ?>">
          <span class="commande__num"><?= e($o['number']) ?></span>
          <span class="commande__total"><?= e(money((int) $o['total'])) ?></span>
          <span class="commande__meta"><?= e($o['customer_name']) ?></span>
          <span class="commande__meta"><?= e(date_fr($o['created_at'])) ?></span>
          <span><span class="statut statut--<?= e($o['status']) ?>"><?= e(OrderStatus::label((string) $o['status'])) ?></span></span>
          <span class="commande__meta"><?= e(Checkout::PAYMENT_METHODS[$o['payment_method']] ?? $o['payment_method']) ?></span>
        </a></li>
      <?php endforeach; ?>
    </ul>
  <?php endif; ?>

  <?php if ($page > 1 || $hasMore): ?>
    <nav class="pagination" aria-label="Pages de commandes">
      <?php if ($page > 1): ?>
        <a class="btn btn--contour btn--compact" href="<?= e(url('/admin/commandes', ['statut' => $status, 'page' => $page - 1])) ?>">Précédentes</a>
      <?php endif; ?>
      <?php if ($hasMore): ?>
        <a class="btn btn--contour btn--compact espace" href="<?= e(url('/admin/commandes', ['statut' => $status, 'page' => $page + 1])) ?>">Suivantes</a>
      <?php endif; ?>
    </nav>
  <?php endif; ?>
</div>
