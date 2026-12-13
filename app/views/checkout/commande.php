<?php
/** @var array $cart */
/** @var array $errors */
/** @var array $old */
/** @var ?string $formError */
/** @var int $fee */
use App\Support\Checkout;

$v = static fn (string $k): string => (string) ($old[$k] ?? '');
$err = static fn (string $k): string => (string) ($errors[$k] ?? '');
$invalid = static fn (string $k): string => isset($errors[$k]) ? ' aria-invalid="true"' : '';
$describe = static function (string $k, bool $aide = false) use ($errors): string {
    $ids = trim(($aide ? $k . '-aide ' : '') . (isset($errors[$k]) ? $k . '-erreur' : ''));
    return $ids !== '' ? ' aria-describedby="' . $ids . '"' : '';
};
$mode = Checkout::isValidDelivery($v('delivery_mode')) ? $v('delivery_mode') : (string) array_key_first(Checkout::DELIVERY_MODES);
$method = Checkout::isValidPayment($v('payment_method')) ? $v('payment_method') : (string) array_key_first(Checkout::PAYMENT_METHODS);
$count = count($errors) + ($formError !== null ? 1 : 0);
$details = [
    'livraison-libreville'    => 'Livraison à domicile. ' . setting('fee_libreville_note') . ' · Délai : ' . setting('delivery_delay'),
    'livraison-akanda-owendo' => 'Livraison à domicile. Délai : ' . setting('delivery_delay'),
    'retrait'                 => 'Après validation de ta commande. ' . setting('address') . ' · ' . setting('hours_week') . ' · ' . setting('hours_sunday'),
    'reservation'             => 'On te met le produit de côté. Tu viens le voir et tu paies sur place. Durée : ' . setting('reservation_delay'),
];
$paymentDetails = [
    'airtel'  => 'Tu pourras payer après l\'envoi : on t\'affiche le numéro et le montant.',
    'moov'    => 'Tu pourras payer après l\'envoi : on t\'affiche le numéro et le montant.',
    'especes' => 'Tu paies à la livraison ou en boutique.',
];
?>
<div class="conteneur">
  <?= partial('flashes') ?>
  <h1 class="titre-page" id="t-coord">Ta commande</h1>
  <ol class="etapes" aria-label="Étapes de la commande">
    <li class="fait">1. Panier</li>
    <li aria-current="step">2. Coordonnées</li>
    <li>3. Confirmation</li>
  </ol>
  <div class="disposition">
    <form class="bloc" method="post" action="<?= e(url('/commande')) ?>" novalidate>
      <?= csrf_field() ?>
      <div class="champ-piege" aria-hidden="true">
        <label for="site_web">Ne pas remplir ce champ</label>
        <input id="site_web" name="site_web" type="text" tabindex="-1" autocomplete="off" value="">
      </div>
<?php if ($count > 0): ?>
      <div class="resume-erreurs" role="alert" tabindex="-1">
        <h2><?= $count > 1 ? e($count) . ' informations à corriger' : '1 information à corriger' ?></h2>
        <ul>
<?php if ($formError !== null): ?>
          <li><?= e($formError) ?></li>
<?php endif; ?>
<?php foreach ($errors as $field => $message): ?>
          <li><a href="#<?= e($field) ?>"><?= e($message) ?></a></li>
<?php endforeach; ?>
        </ul>
      </div>
<?php endif; ?>

      <h2 class="titre-bloc">1. Tes coordonnées</h2>
      <div class="champ">
        <label for="customer_name">Nom et prénom</label>
        <input id="customer_name" name="customer_name" type="text" autocomplete="name" maxlength="120" value="<?= e($v('customer_name')) ?>"<?= $invalid('customer_name') ?><?= $describe('customer_name') ?>>
        <?php if ($err('customer_name') !== ''): ?><span class="champ__erreur" id="customer_name-erreur"><svg class="icone" aria-hidden="true"><use href="#i-alerte"/></svg><?= e($err('customer_name')) ?></span><?php endif; ?>
      </div>
      <div class="champ">
        <label for="customer_phone">Téléphone (WhatsApp de préférence)</label>
        <span class="champ__aide" id="customer_phone-aide">Ex. 074 00 00 00. On t'appelle pour la livraison.</span>
        <input id="customer_phone" name="customer_phone" type="tel" inputmode="tel" autocomplete="tel" maxlength="30" value="<?= e($v('customer_phone')) ?>"<?= $invalid('customer_phone') ?><?= $describe('customer_phone', true) ?>>
        <?php if ($err('customer_phone') !== ''): ?><span class="champ__erreur" id="customer_phone-erreur"><svg class="icone" aria-hidden="true"><use href="#i-alerte"/></svg><?= e($err('customer_phone')) ?></span><?php endif; ?>
      </div>
      <div class="champ">
        <label for="customer_email">Email <span class="doux">(facultatif)</span></label>
        <input id="customer_email" name="customer_email" type="email" autocomplete="email" maxlength="160" value="<?= e($v('customer_email')) ?>"<?= $invalid('customer_email') ?><?= $describe('customer_email') ?>>
        <?php if ($err('customer_email') !== ''): ?><span class="champ__erreur" id="customer_email-erreur"><svg class="icone" aria-hidden="true"><use href="#i-alerte"/></svg><?= e($err('customer_email')) ?></span><?php endif; ?>
      </div>

      <h2 class="titre-bloc espace-haut">2. Comment tu reçois ta commande</h2>
      <fieldset class="groupe" id="delivery_mode">
        <legend>Mode de remise</legend>
        <div class="cartes-choix">
<?php foreach (Checkout::DELIVERY_MODES as $key => $label): $frais = Checkout::deliveryFee($key); ?>
          <label class="choix"><input type="radio" name="delivery_mode" value="<?= e($key) ?>" data-frais="<?= $frais ?>" data-adresse="<?= Checkout::needsAddress($key) ? '1' : '0' ?>"<?= $mode === $key ? ' checked' : '' ?>><span><span class="choix__titre"><?= e($label) ?></span><span class="choix__detail"><?= e($details[$key] ?? '') ?></span></span><span class="choix__prix"><?= $frais > 0 ? e(money($frais)) : 'Gratuit' ?></span></label>
<?php endforeach; ?>
        </div>
        <?php if ($err('delivery_mode') !== ''): ?><span class="champ__erreur" id="delivery_mode-erreur"><svg class="icone" aria-hidden="true"><use href="#i-alerte"/></svg><?= e($err('delivery_mode')) ?></span><?php endif; ?>
      </fieldset>

      <div id="bloc-adresse"<?= Checkout::needsAddress($mode) ? '' : ' hidden' ?>>
        <div class="champ">
          <label for="delivery_address">Quartier</label>
          <input id="delivery_address" name="delivery_quartier" type="text" autocomplete="address-level3" maxlength="200" value="<?= e($v('delivery_quartier')) ?>"<?= $invalid('delivery_address') ?><?= $describe('delivery_address') ?>>
          <?php if ($err('delivery_address') !== ''): ?><span class="champ__erreur" id="delivery_address-erreur"><svg class="icone" aria-hidden="true"><use href="#i-alerte"/></svg><?= e($err('delivery_address')) ?></span><?php endif; ?>
        </div>
        <div class="champ">
          <label for="delivery_reperes">Points de repère <span class="doux">(facultatif)</span></label>
          <textarea id="delivery_reperes" name="delivery_reperes" maxlength="297" placeholder="Ex. après la pharmacie, portail bleu"><?= e($v('delivery_reperes')) ?></textarea>
        </div>
      </div>

      <h2 class="titre-bloc espace-haut">3. Comment tu paies</h2>
      <fieldset class="groupe" id="payment_method">
        <legend>Mode de paiement</legend>
        <div class="cartes-choix">
<?php foreach (Checkout::PAYMENT_METHODS as $key => $label): ?>
          <label class="choix"><input type="radio" name="payment_method" value="<?= e($key) ?>"<?= $method === $key ? ' checked' : '' ?>><span><span class="choix__titre"><?= e($label) ?></span><span class="choix__detail"><?= e($paymentDetails[$key] ?? '') ?></span></span><span></span></label>
<?php endforeach; ?>
        </div>
        <?php if ($err('payment_method') !== ''): ?><span class="champ__erreur" id="payment_method-erreur"><svg class="icone" aria-hidden="true"><use href="#i-alerte"/></svg><?= e($err('payment_method')) ?></span><?php endif; ?>
      </fieldset>

      <div class="champ">
        <label for="customer_note">Une précision ? <span class="doux">(facultatif)</span></label>
        <textarea id="customer_note" name="customer_note" maxlength="500"<?= $invalid('customer_note') ?><?= $describe('customer_note') ?>><?= e($v('customer_note')) ?></textarea>
        <?php if ($err('customer_note') !== ''): ?><span class="champ__erreur" id="customer_note-erreur"><svg class="icone" aria-hidden="true"><use href="#i-alerte"/></svg><?= e($err('customer_note')) ?></span><?php endif; ?>
      </div>

      <label class="consentement"><input id="consent" type="checkbox" name="consent" value="1"<?= $v('consent') === '1' ? ' checked' : '' ?><?= $invalid('consent') ?><?= $describe('consent') ?>><span>J'accepte que Phone Store utilise ces informations pour traiter ma commande. <a href="<?= e(url('/confidentialite')) ?>">Confidentialité</a></span></label>
      <?php if ($err('consent') !== ''): ?><span class="champ__erreur" id="consent-erreur"><svg class="icone" aria-hidden="true"><use href="#i-alerte"/></svg><?= e($err('consent')) ?></span><?php endif; ?>

      <button class="btn btn--principal btn--bloc espace-haut" type="submit">Envoyer ma commande</button>
      <p class="doux centre">La commande est enregistrée, puis tu peux l'envoyer aussi sur WhatsApp.</p>
    </form>

    <aside class="bloc recap" aria-labelledby="t-recap2" data-sous-total="<?= (int) $cart['subtotal'] ?>">
      <h2 class="titre-bloc" id="t-recap2">Ta commande</h2>
      <ul class="recap__articles">
<?php foreach ($cart['lines'] as $line): ?>
        <li><span><?= e($line['product']['name']) ?> × <?= (int) $line['quantity'] ?></span><span><?= e(money($line['line_total'])) ?></span></li>
<?php endforeach; ?>
      </ul>
      <dl>
        <dt>Sous-total</dt><dd><?= e(money($cart['subtotal'])) ?></dd>
        <dt>Livraison</dt><dd id="recap-frais"><?= $fee > 0 ? e(money($fee)) : 'Gratuit' ?></dd>
        <dt class="recap__total">Total</dt><dd class="recap__total" id="recap-total" aria-live="polite"><?= e(money($cart['subtotal'] + $fee)) ?></dd>
      </dl>
      <a class="lien-btn" href="<?= e(url('/panier')) ?>">Modifier le panier</a>
    </aside>
  </div>
</div>
