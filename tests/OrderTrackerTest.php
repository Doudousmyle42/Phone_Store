<?php
declare(strict_types=1);

use App\Controllers\CheckoutController;
use App\Controllers\TrackingController;
use App\Repositories\OrderRepository;
use App\Services\OrderService;
use App\Services\OrderTracker;
use App\Support\Checkout;
use App\Support\OrderStatus;

/** Commande enregistrée (téléphone 074399839 par défaut) ; retourne la ligne complète. */
function tracked_order(PDO $pdo, array $data = []): array
{
    $pid = insert_product($pdo);
    $order = (new OrderService())->place(order_data($data), [$pid => 1]);
    return (new OrderRepository())->findByToken((string) $order['public_token']);
}

/** Exécute une action de contrôleur et retourne le HTML produit. */
function capture_action(callable $action): string
{
    ob_start();
    try {
        $action();
    } finally {
        $html = (string) ob_get_clean();
    }
    return $html;
}

/** Soumet le formulaire de suivi (POST simulé) et retourne le HTML. */
function post_suivi(array $post, string $ip = '10.0.0.1'): string
{
    $_POST = $post;
    $_SERVER['REMOTE_ADDR'] = $ip;
    $_SERVER['REQUEST_METHOD'] = 'POST';
    try {
        return capture_action(fn () => (new TrackingController())->submit([]));
    } finally {
        $_POST = [];
        $_SERVER['REQUEST_METHOD'] = 'GET';
    }
}

test('suivi : normalisation du n° de commande', function () {
    assert_same('PS-2026-0001', OrderTracker::normalizeNumber('PS-2026-0001'));
    assert_same('PS-2026-0001', OrderTracker::normalizeNumber('  ps-2026-0001 '));
    assert_same('PS-2026-0001', OrderTracker::normalizeNumber('ps 2026 0001'));
    assert_same('PS-2026-0001', OrderTracker::normalizeNumber('PS20260001'));
    assert_same('PS-2026-12345', OrderTracker::normalizeNumber('PS-2026-12345'));
    assert_same(null, OrderTracker::normalizeNumber(''));
    assert_same(null, OrderTracker::normalizeNumber('PS-2026-01'));
    assert_same(null, OrderTracker::normalizeNumber('XX-2026-0001'));
    assert_same(null, OrderTracker::normalizeNumber("PS-2026-0001' OR 1=1"));
});

test('suivi : normalisation du téléphone (+241, 241, 00241, 0, sans préfixe)', function () {
    foreach (['074399839', '074 39 98 39', '+241 74 39 98 39', '24174399839', '0024174399839', '74399839', '+241074399839'] as $saisie) {
        assert_same('074399839', OrderTracker::normalizePhone($saisie), $saisie);
    }
    assert_same(null, OrderTracker::normalizePhone(''));
    assert_same(null, OrderTracker::normalizePhone('12'));
    assert_same(null, OrderTracker::normalizePhone('+33 6 12 34 56 78'));
});

test('suivi : comparaison des téléphones', function () {
    assert_true(OrderTracker::phonesMatch('074399839', '+241 74 39 98 39'));
    assert_true(!OrderTracker::phonesMatch('074399839', '074399838'));
    assert_true(!OrderTracker::phonesMatch('074399839', ''));
    assert_true(!OrderTracker::phonesMatch('', ''));
});

test('suivi : correspondance n° + téléphone => jeton public', function () {
    $pdo = fresh_db();
    $order = tracked_order($pdo);
    $tracker = new OrderTracker();
    $numero = strtolower(str_replace('-', ' ', (string) $order['number']));
    assert_same($order['public_token'], $tracker->find($numero, '+241 74 39 98 39'));
    assert_same($order['public_token'], $tracker->find((string) $order['number'], '74399839'));
});

test('suivi : aucune correspondance => null dans tous les cas', function () {
    $pdo = fresh_db();
    $order = tracked_order($pdo);
    $tracker = new OrderTracker();
    assert_same(null, $tracker->find((string) $order['number'], '074000000'), 'mauvais téléphone');
    assert_same(null, $tracker->find('PS-1999-9999', '074399839'), 'n° inexistant');
    assert_same(null, $tracker->find('n importe quoi', '074399839'), 'n° invalide');
    assert_same(null, $tracker->find((string) $order['number'], ''), 'téléphone vide');
});

test('suivi : jeton public de 32 caractères hexadécimaux, unique', function () {
    $pdo = fresh_db();
    $a = tracked_order($pdo);
    $b = tracked_order($pdo);
    assert_same(1, preg_match('/^[a-f0-9]{32}$/', (string) $a['public_token']));
    assert_true($a['public_token'] !== $b['public_token']);
});

test('suivi : message générique identique (n° inexistant / mauvais téléphone / piège)', function () {
    $pdo = fresh_db();
    $order = tracked_order($pdo);
    $message = e(OrderTracker::NOT_FOUND);
    $cas = [
        ['order_number' => 'PS-1999-9999', 'phone' => '074399839'],
        ['order_number' => (string) $order['number'], 'phone' => '074000000'],
        ['order_number' => (string) $order['number'], 'phone' => '074399839', 'site_web' => 'http://spam'],
    ];
    foreach ($cas as $i => $post) {
        $html = post_suivi($post, '10.0.1.' . $i);
        assert_true(str_contains($html, $message), 'message générique absent, cas ' . $i);
        assert_true(!str_contains($html, (string) $order['public_token']), 'jeton divulgué, cas ' . $i);
    }
});

test('suivi : champ piège => aucun essai compté ni recherche', function () {
    $pdo = fresh_db();
    post_suivi(['order_number' => 'PS-2026-0001', 'phone' => '074399839', 'site_web' => 'x'], '10.0.2.1');
    assert_same(0, count_rows($pdo, 'rate_limits'));
});

test('suivi : limitation à 10 essais / 15 min par IP', function () {
    $pdo = fresh_db();
    $order = tracked_order($pdo);
    for ($i = 0; $i < OrderTracker::MAX_ATTEMPTS; $i++) {
        post_suivi(['order_number' => 'PS-1999-' . str_pad((string) $i, 4, '0', STR_PAD_LEFT), 'phone' => '074000000'], '10.0.3.1');
    }
    // Même avec les bonnes informations, l'IP est bloquée.
    $html = post_suivi(['order_number' => (string) $order['number'], 'phone' => '074399839'], '10.0.3.1');
    assert_true(str_contains($html, e(OrderTracker::TOO_MANY)), 'message de limitation absent');
    assert_true(OrderTracker::isLimited('10.0.3.1', null));
    assert_true(!OrderTracker::isLimited('10.0.3.2', null), 'autre IP non bloquée');
});

test('suivi : limitation à 10 essais / 15 min par n° de commande (IP variables)', function () {
    $pdo = fresh_db();
    $order = tracked_order($pdo);
    $numero = (string) $order['number'];
    for ($i = 0; $i < OrderTracker::MAX_ATTEMPTS; $i++) {
        post_suivi(['order_number' => $numero, 'phone' => '07400000' . $i], '10.0.4.' . $i);
    }
    assert_true(OrderTracker::isLimited('10.0.4.99', $numero));
    $html = post_suivi(['order_number' => strtolower($numero), 'phone' => '074399839'], '10.0.4.99');
    assert_true(str_contains($html, e(OrderTracker::TOO_MANY)), 'n° non bloqué malgré la casse');
    assert_true(!OrderTracker::isLimited('10.0.4.99', 'PS-2026-9999'), 'autre n° non bloqué');
});

test('suivi : formulaire avec CSRF, champ piège et noindex', function () {
    fresh_db();
    $html = capture_action(fn () => (new TrackingController())->form([]));
    assert_true(str_contains($html, 'name="_csrf"'), 'csrf');
    assert_true(str_contains($html, 'name="site_web"'), 'piège');
    assert_true(str_contains($html, 'noindex'), 'noindex');
    assert_true(str_contains($html, 'Suivre ma commande'), 'titre');
});

test('frise : états selon le statut, annulée à part', function () {
    $steps = OrderStatus::timeline(OrderStatus::PAYEE);
    assert_same(5, count($steps));
    assert_same(['fait', 'fait', 'actuel', 'a-venir', 'a-venir'], array_column($steps, 'state'));
    assert_same([], OrderStatus::timeline(OrderStatus::ANNULEE));
    assert_same([], OrderStatus::timeline('inconnu'));
    assert_true(OrderStatus::awaitsPayment(OrderStatus::NOUVELLE));
    assert_true(OrderStatus::awaitsPayment(OrderStatus::A_VERIFIER));
    assert_true(!OrderStatus::awaitsPayment(OrderStatus::PAYEE));
    assert_true(!OrderStatus::awaitsPayment(OrderStatus::ANNULEE));
});

test('message WhatsApp : contient le n° de commande', function () {
    $pdo = fresh_db();
    $order = tracked_order($pdo, ['payment_method' => 'airtel']);
    $message = Checkout::whatsappMessage($order);
    assert_true(str_contains($message, (string) $order['number']));
    assert_true(str_contains($message, 'Référence : à venir'));
});

test('page reçue : frise, astuce suivi, référence seulement si paiement non validé', function () {
    $pdo = fresh_db();
    $order = tracked_order($pdo, ['payment_method' => 'airtel']);
    $token = (string) $order['public_token'];
    $render = fn (): string => capture_action(fn () => (new CheckoutController())->received(['token' => $token]));

    // Visite de suivi (autre session) : titre « Suivi », ni étapes du tunnel ni astuce.
    unset($_SESSION['commande_confirmee']);
    $html = $render();
    assert_true(str_contains($html, 'Suivi de ta commande'), 'titre suivi');
    assert_true(!str_contains($html, "C'est noté"), 'pas de confirmation en suivi');
    assert_true(!str_contains($html, 'class="etapes"'), 'pas d\'étapes du tunnel en suivi');
    assert_true(!str_contains($html, 'tu pourras suivre ta commande sur'), 'pas d\'astuce en suivi');

    // Juste après la commande (même session) : confirmation + astuce.
    $_SESSION['commande_confirmee'] = $token;
    $html = $render();
    assert_true(str_contains($html, "C'est noté"), 'confirmation');
    assert_true(str_contains($html, 'class="frise"'), 'frise');
    assert_true(str_contains($html, 'tu pourras suivre ta commande sur'), 'phrase suivi');
    assert_true(str_contains($html, 'name="payment_reference"'), 'formulaire de référence attendu');
    assert_true(str_contains($html, 'noindex'), 'noindex');
    assert_true(str_contains($html, rawurlencode((string) $order['number'])), 'n° dans le lien WhatsApp');

    (new OrderRepository())->updateStatus((int) $order['id'], OrderStatus::PAYEE);
    $html = $render();
    assert_true(!str_contains($html, 'name="payment_reference"'), 'formulaire masqué après paiement validé');
    assert_true(str_contains($html, 'aria-current="step">Payée'), 'étape actuelle');

    (new OrderRepository())->updateStatus((int) $order['id'], OrderStatus::ANNULEE);
    $html = $render();
    assert_true(str_contains($html, 'Commande annulée'), 'annulée');
    assert_true(!str_contains($html, 'class="frise"'), 'pas de frise si annulée');
});
