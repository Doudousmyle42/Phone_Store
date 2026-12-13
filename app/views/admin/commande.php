<?php
/** Détail d'une commande. Variables : $order, $phoneTel, $phoneWa. */
use App\Support\Checkout;
use App\Support\OrderStatus;

$o = $order;
$isMobileMoney = in_array($o['payment_method'], ['airtel', 'moov'], true);
$operator = $o['payment_method'] === 'moov' ? 'Moov Money' : 'Airtel Money';
$locked = $o['status'] === OrderStatus::ANNULEE;
?>
<div class="contenu">
  <a class="retour" href="<?= e(url('/admin/commandes')) ?>"><svg class="icone" aria-hidden="true"><use href="#a-retour"/></svg>Commandes</a>
  <h1 class="titre"><?= e($o['number']) ?></h1>
  <p><span class="statut statut--<?= e($o['status']) ?>"><?= e(OrderStatus::label((string) $o['status'])) ?></span> <span class="doux">· reçue le <?= e(date_fr($o['created_at'])) ?></span></p>

  <div class="carte">
    <h2 class="titre-bloc">Client</h2>
    <p class="client">
      <strong><?= e($o['customer_name']) ?></strong><br>
      <?= e($o['customer_phone']) ?>
      <?php if (!empty($o['customer_email'])): ?><br><?= e($o['customer_email']) ?><?php endif; ?>
    </p>
    <dl class="infos">
      <dt>Remise</dt><dd><?= e(Checkout::DELIVERY_MODES[$o['delivery_mode']] ?? $o['delivery_mode']) ?></dd>
      <?php if (!empty($o['delivery_address'])): ?><dt>Adresse</dt><dd><?= nl2br(e($o['delivery_address'])) ?></dd><?php endif; ?>
    </dl>
    <?php if ($phoneTel !== ''): ?>
      <div class="contact">
        <a class="btn btn--secondaire btn--compact" href="<?= e($phoneTel) ?>"><svg class="icone" aria-hidden="true"><use href="#a-appel"/></svg>Appeler</a>
        <a class="btn btn--whatsapp btn--compact" href="<?= e($phoneWa) ?>" rel="noopener" target="_blank"><svg class="icone" aria-hidden="true"><use href="#a-bulle"/></svg>WhatsApp</a>
      </div>
    <?php endif; ?>
    <?php if (!empty($o['customer_note'])): ?>
      <p class="note-client"><span class="doux">Note du client</span><br><?= nl2br(e($o['customer_note'])) ?></p>
    <?php endif; ?>
  </div>

  <div class="carte">
    <h2 class="titre-bloc">Articles</h2>
    <ul class="articles">
      <?php foreach ($o['items'] as $item): ?>
        <li><span><?= e($item['product_name']) ?> × <?= e((string) $item['quantity']) ?></span><span><?= e(money((int) $item['line_total'])) ?></span></li>
      <?php endforeach; ?>
      <li><span>Sous-total</span><span><?= e(money((int) $o['subtotal'])) ?></span></li>
      <li><span>Livraison</span><span><?= e(money((int) $o['delivery_fee'])) ?></span></li>
      <li><strong>Total</strong><strong><?= e(money((int) $o['total'])) ?></strong></li>
    </ul>
  </div>

  <div class="carte">
    <h2 class="titre-bloc">Paiement</h2>
    <dl class="infos">
      <dt>Mode</dt><dd><?= e(Checkout::PAYMENT_METHODS[$o['payment_method']] ?? $o['payment_method']) ?></dd>
      <?php if ($isMobileMoney): ?>
        <dt>Référence client</dt>
        <dd><?php if (!empty($o['payment_reference'])): ?><span class="reference-client"><?= e($o['payment_reference']) ?></span><?php else: ?><span class="doux">Pas encore saisie</span><?php endif; ?></dd>
      <?php endif; ?>
    </dl>
    <?php if ($isMobileMoney): ?>
      <p class="rappel"><svg class="icone" aria-hidden="true"><use href="#a-info"/></svg>Vérifie la réception du montant dans l'application Airtel Money / Moov Money avant de valider. Une capture d'écran ne suffit pas.</p>
    <?php endif; ?>
  </div>

  <form class="carte carte--pile" method="post" action="<?= e(url('/admin/commandes/' . (int) $o['id'] . '/statut')) ?>" data-confirm="Annuler remet le stock en vente. Continuer ?" data-confirm-if="status=<?= e(OrderStatus::ANNULEE) ?>">
    <?= csrf_field() ?>
    <h2 class="titre-bloc">Changer le statut</h2>
    <?php if ($locked): ?>
      <p class="doux">Une commande annulée ne peut plus changer de statut.</p>
    <?php endif; ?>
    <div class="champ champ--premier">
      <label for="statut">Statut</label>
      <select id="statut" name="status"<?= $locked ? ' disabled' : '' ?>>
        <?php foreach (OrderStatus::LABELS as $key => $label): ?>
          <option value="<?= e($key) ?>"<?= $o['status'] === $key ? ' selected' : '' ?>><?= e($label) ?></option>
        <?php endforeach; ?>
      </select>
    </div>
    <div class="champ champ--premier">
      <label for="note-admin">Note interne <span class="doux">(visible de toi seule)</span></label>
      <textarea id="note-admin" name="admin_note" rows="3" maxlength="500"<?= $locked ? ' disabled' : '' ?>><?= e($o['admin_note'] ?? '') ?></textarea>
    </div>
    <?php if (!$locked): ?>
      <button class="btn btn--principal btn--bloc" type="submit">Enregistrer</button>
      <p class="doux">« Annulée » demande une confirmation. Le stock est remis en vente automatiquement.</p>
    <?php endif; ?>
  </form>
</div>
