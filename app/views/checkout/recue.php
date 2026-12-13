<?php
/** @var array $order */
/** @var bool $mobile */
/** @var string $reference */
/** @var string $operator */
/** @var string $payNumber */
/** @var string $payHolder */
/** @var string $waLink */
/** @var string $status */
/** @var list<array{key:string,label:string,state:string}> $timeline */
/** @var bool $awaitsPayment */
use App\Support\Checkout;
use App\Support\OrderStatus;

$total = (int) $order['total'];
$deliveryLabel = Checkout::DELIVERY_MODES[$order['delivery_mode']] ?? $order['delivery_mode'];
?>
<div class="conteneur">
  <?= partial('flashes') ?>
<?php if ($justPlaced): ?>
  <ol class="etapes" aria-label="Étapes de la commande">
    <li class="fait">1. Panier</li>
    <li class="fait">2. Coordonnées</li>
    <li aria-current="step">3. Confirmation</li>
  </ol>
<?php endif; ?>
  <div class="confirmation__tete espace-haut">
<?php if ($justPlaced): ?>
    <span class="confirmation__coche"><svg class="icone" aria-hidden="true"><use href="#i-coche"/></svg></span>
    <h1 class="titre-page" id="t-recue">C'est noté !</h1>
    <p>Merci pour ta confiance. Ta commande est enregistrée.</p>
<?php else: ?>
    <h1 class="titre-page" id="t-recue">Suivi de ta commande</h1>
    <p>Voici où en est ta commande.</p>
<?php endif; ?>
    <div class="numero">
      <span>N° de commande</span>
      <span class="numero__valeur"><?= e($order['number']) ?></span>
      <button class="btn-copier" type="button" data-copier="<?= e($order['number']) ?>" hidden><svg class="icone" aria-hidden="true"><use href="#i-copier"/></svg>Copier</button>
    </div>
<?php if ($justPlaced): ?>
    <p class="astuce-suivi">Garde ton n° de commande : tu pourras suivre ta commande sur <a href="<?= e(url('/suivi')) ?>">/suivi</a> avec ton téléphone.</p>
<?php endif; ?>
  </div>

  <section class="bloc espace-haut" aria-labelledby="t-statut">
    <h2 class="titre-bloc" id="t-statut">Où en est ta commande ?</h2>
<?php if ($status === OrderStatus::ANNULEE): ?>
    <p class="statut-suivi__annulee"><strong>Commande annulée.</strong> Une question ? Écris-nous sur WhatsApp.</p>
<?php else: ?>
    <ol class="frise" aria-label="Avancement de la commande">
<?php foreach ($timeline as $step): ?>
      <li<?= $step['state'] === 'fait' ? ' class="fait"' : '' ?><?= $step['state'] === 'actuel' ? ' aria-current="step"' : '' ?>><?= e($step['label']) ?><?= $step['state'] === 'fait' ? '<span class="sr-only"> (fait)</span>' : '' ?></li>
<?php endforeach; ?>
    </ol>
<?php endif; ?>
    <div class="statut-suivi__meta">
      <span>Statut actuel : <strong><?= e(OrderStatus::label($status)) ?></strong></span>
      <span>Commande du <?= e(date_fr((string) $order['created_at'])) ?></span>
      <span>Remise : <?= e($deliveryLabel) ?></span>
    </div>
  </section>

  <div class="confirmation__colonnes">
<?php if ($mobile): ?>
    <div class="bloc instructions">
      <span class="instructions__operateur"><?= e($operator) ?></span>
      <h2 class="titre-bloc">Paie en 4 étapes</h2>
      <ol>
        <li><div>Ouvre ton application <?= e($operator) ?>.</div></li>
        <li><div>Envoie exactement :
          <span class="a-copier"><strong><?= e(money($total)) ?></strong><button class="btn-copier" type="button" data-copier="<?= $total ?>" hidden><svg class="icone" aria-hidden="true"><use href="#i-copier"/></svg>Copier</button></span>
          au numéro :
          <span class="a-copier"><strong><?= e($payNumber) ?></strong><button class="btn-copier" type="button" data-copier="<?= e($payNumber) ?>" hidden><svg class="icone" aria-hidden="true"><use href="#i-copier"/></svg>Copier</button></span>
          <span class="doux">Titulaire du compte : <?= e($payHolder) ?></span></div></li>
        <li><div>En motif, écris ton n° de commande :
          <span class="a-copier"><strong><?= e($order['number']) ?></strong><button class="btn-copier" type="button" data-copier="<?= e($order['number']) ?>" hidden><svg class="icone" aria-hidden="true"><use href="#i-copier"/></svg>Copier</button></span></div></li>
        <li><div>Tu reçois un SMS avec une référence de transaction. Colle-la ci-dessous.</div></li>
      </ol>
<?php if (!$awaitsPayment && $status !== OrderStatus::ANNULEE): ?>
      <div class="reference">
        <p><strong>Paiement validé.</strong> Merci !</p>
      </div>
<?php elseif ($reference === '' && $awaitsPayment): ?>
      <form class="reference" method="post" action="<?= e(url('/commande/recue/' . $order['public_token'] . '/reference')) ?>">
        <?= csrf_field() ?>
        <div class="champ">
          <label for="payment_reference">Référence de la transaction</label>
          <input id="payment_reference" name="payment_reference" type="text" autocomplete="off" minlength="4" maxlength="60" pattern="[A-Za-z0-9.\-]{4,60}" placeholder="Ex. référence reçue par SMS" required>
        </div>
        <button class="btn btn--principal btn--bloc" type="submit">Envoyer la référence</button>
        <p class="doux">On vérifie la réception dans notre application avant l'envoi. Tu reçois la confirmation sur WhatsApp.</p>
      </form>
<?php elseif ($reference !== ''): ?>
      <div class="reference">
        <p>Référence reçue : <strong><?= e($reference) ?></strong></p>
        <p class="doux">On vérifie ton paiement. Tu reçois la confirmation sur WhatsApp.</p>
      </div>
<?php endif; ?>
    </div>
<?php else: ?>
    <div class="bloc instructions">
      <span class="instructions__operateur">À la livraison ou en boutique</span>
      <h2 class="titre-bloc">Prépare ce montant</h2>
      <p class="prix montant"><?= e(money($total)) ?></p>
      <p>Tu paies à la livraison ou en boutique.</p>
      <ol>
        <li><div>On t'appelle au <strong><?= e($order['customer_phone']) ?></strong> pour confirmer.</div></li>
        <li><div>Tu récupères ta commande : <?= e($deliveryLabel) ?>.</div></li>
        <li><div>Tu vérifies le produit, puis tu paies.</div></li>
      </ol>
    </div>
<?php endif; ?>

    <div class="pile">
      <div class="bloc">
        <h2 class="titre-bloc">Envoie-la aussi sur WhatsApp</h2>
        <p class="doux">Le message est déjà écrit. Tu n'as qu'à appuyer sur Envoyer.</p>
        <a class="btn btn--whatsapp btn--bloc espace-haut" href="<?= e($waLink) ?>"><svg class="icone" aria-hidden="true"><use href="#i-bulle"/></svg>Envoyer sur WhatsApp</a>
      </div>
      <div class="bloc">
        <details class="recap-replie">
          <summary>Détail de la commande <svg class="icone" aria-hidden="true"><use href="#i-fleche-bas"/></svg></summary>
          <ul class="recap__articles">
<?php foreach ($order['items'] as $item): ?>
            <li><span><?= e($item['product_name']) ?> × <?= (int) $item['quantity'] ?></span><span><?= e(money((int) $item['line_total'])) ?></span></li>
<?php endforeach; ?>
<?php if ((int) $order['delivery_fee'] > 0): ?>
            <li><span>Livraison</span><span><?= e(money((int) $order['delivery_fee'])) ?></span></li>
<?php endif; ?>
            <li><strong>Total</strong><strong><?= e(money($total)) ?></strong></li>
          </ul>
          <p class="doux"><?= e($deliveryLabel) ?><?= !empty($order['delivery_address']) ? ' · ' . e($order['delivery_address']) : '' ?></p>
        </details>
      </div>
      <a class="btn btn--contour btn--bloc" href="<?= e(url('/')) ?>">Retour à la boutique</a>
    </div>
  </div>
</div>
