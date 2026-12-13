<?php
declare(strict_types=1);

namespace App\Controllers;

use App\Repositories\OrderRepository;
use App\Services\Cart;
use App\Services\OrderException;
use App\Services\OrderService;
use App\Services\RateLimiter;
use App\Support\Checkout;
use App\Support\OrderStatus;

/** Tunnel de commande : formulaire, enregistrement, page « commande reçue ». */
final class CheckoutController
{
    public function form(array $params): void
    {
        if ($this->cartForCheckout() === null) {
            return;
        }
        $this->render([], $this->defaults(), null);
    }

    public function submit(array $params): void
    {
        $cart = $this->cartForCheckout();
        if ($cart === null) {
            return;
        }

        // Champ piège (honeypot) : un robot le remplit. On fait semblant d'avoir réussi, sans rien enregistrer
        // (pas de commande, pas de stock touché, panier conservé) pour ne pas l'aider à s'adapter.
        if (input('site_web', 200) !== '') {
            flash('info', 'Merci, ta demande a bien été prise en compte.');
            redirect('/panier');
        }

        $old = [
            'customer_name'    => input('customer_name', 120),
            'customer_phone'   => input('customer_phone', 30),
            'customer_email'   => input('customer_email', 160),
            'delivery_mode'    => input('delivery_mode', 40),
            // quartier (200) + « — » (3) + repères (297) = 500 caractères maximum : limite de l'adresse.
            'delivery_quartier' => input('delivery_quartier', 200),
            'delivery_reperes' => input('delivery_reperes', 297),
            'payment_method'   => input('payment_method', 20),
            'customer_note'    => input('customer_note', 500),
            'consent'          => input('consent', 5),
        ];
        $data = $old;
        $data['delivery_address'] = $this->joinAddress($old['delivery_quartier'], $old['delivery_reperes']);
        if (Checkout::needsAddress($old['delivery_mode']) && $old['delivery_quartier'] === '') {
            $data['delivery_address'] = '';
        }

        $service = new OrderService();
        $errors = $service->validate($data);
        if ($old['consent'] !== '1') {
            $errors['consent'] = 'Coche la case pour que l\'on puisse traiter ta commande.';
        }
        if ($errors !== []) {
            $this->render($errors, $old, null);
            return;
        }

        // Limitation : 5 commandes par heure et par IP.
        $ip = client_ip();
        if (RateLimiter::tooMany('commande', $ip, 5, 3600)) {
            http_response_code(429);
            $this->render([], $old, 'Tu as passé plusieurs commandes récemment. Contacte-nous sur WhatsApp pour en ajouter une.');
            return;
        }

        // Articles issus du panier validé (Cart::details : produits actifs, quantité plafonnée au stock et à MAX_QUANTITY).
        $items = [];
        foreach ($cart['lines'] as $line) {
            $items[(int) $line['product']['id']] = (int) $line['quantity'];
        }

        try {
            $order = $service->place($data, $items);
        } catch (OrderException $e) {
            $this->render([], $old, $e->getMessage());
            return;
        }

        RateLimiter::hit('commande', $ip);
        Cart::clear();
        // Mémorise la commande qui vient d'être passée : sa page s'affiche en « confirmation »
        // dans cette session, et en « suivi » pour toute autre visite (lien /suivi, autre appareil).
        $_SESSION['commande_confirmee'] = (string) $order['public_token'];
        redirect('/commande/recue/' . $order['public_token']);
    }

    public function received(array $params): void
    {
        $order = (new OrderRepository())->findByToken((string) ($params['token'] ?? ''));
        if ($order === null) {
            abort(404);
        }

        $method = (string) $order['payment_method'];
        $mobile = in_array($method, ['airtel', 'moov'], true);
        $reference = (string) ($order['payment_reference'] ?? '');
        $status = (string) $order['status'];

        // Page à jeton privé : pas d'indexation, pas de fuite du jeton par le Referer, pas de cache partagé.
        header('Referrer-Policy: no-referrer');
        header('X-Robots-Tag: noindex, nofollow');
        header('Cache-Control: no-store, private');

        $justPlaced = hash_equals((string) ($_SESSION['commande_confirmee'] ?? ''), (string) $order['public_token']);

        view('checkout/recue', [
            'title'           => ($justPlaced ? 'Commande reçue' : 'Suivi de la commande ' . $order['number']) . ' — ' . setting('shop_name', 'Phone Store'),
            'justPlaced'      => $justPlaced,
            'metaDescription' => '',
            'pageCss'         => ['tunnel.css'],
            'pageJs'          => ['checkout.js'],
            'noindex'         => true,
            'order'           => $order,
            'mobile'          => $mobile,
            'reference'       => $reference,
            'status'          => $status,
            'timeline'        => OrderStatus::timeline($status),
            'awaitsPayment'   => OrderStatus::awaitsPayment($status),
            'operator'        => Checkout::PAYMENT_METHODS[$method] ?? $method,
            'payNumber'       => $mobile ? setting($method . '_number') : '',
            'payHolder'       => $mobile ? setting($method . '_holder') : '',
            'waLink'          => wa_link(Checkout::whatsappMessage($order)),
        ], 'tunnel');
    }

    public function reference(array $params): void
    {
        $token = (string) ($params['token'] ?? '');
        $repo = new OrderRepository();
        $order = $repo->findByToken($token);
        if ($order === null) {
            abort(404);
        }
        $back = '/commande/recue/' . $token;

        if (trim((string) ($order['payment_reference'] ?? '')) !== '') {
            flash('info', 'On a déjà ta référence. On vérifie ton paiement.');
            redirect($back);
        }
        if (!OrderStatus::awaitsPayment((string) $order['status'])) {
            flash('info', 'Cette commande n\'attend plus de référence de paiement.');
            redirect($back);
        }
        if (RateLimiter::tooMany('reference', client_ip(), 10, 3600)) {
            flash('erreur', 'Trop de tentatives. Réessaie dans un moment ou contacte-nous sur WhatsApp.');
            redirect($back);
        }
        RateLimiter::hit('reference', client_ip());
        $reference = input('payment_reference', 60);
        if (!preg_match('/^[A-Za-z0-9.\-]{4,60}$/', $reference)) {
            flash('erreur', 'La référence doit faire entre 4 et 60 caractères : lettres, chiffres, points ou tirets.');
            redirect($back);
        }
        if ($repo->setPaymentReference($token, $reference)) {
            flash('succes', 'Merci ! On vérifie ton paiement et on te confirme sur WhatsApp.');
        } else {
            flash('erreur', 'Impossible d\'enregistrer la référence pour cette commande.');
        }
        redirect($back);
    }

    /** Panier prêt à commander ; sinon redirige et retourne null (redirect termine le script). */
    private function cartForCheckout(): ?array
    {
        $cart = Cart::details();
        if ($cart['lines'] === []) {
            redirect('/panier');
        }
        foreach ($cart['lines'] as $line) {
            if (!$line['available']) {
                flash('erreur', 'Retire du panier les produits épuisés avant de commander.');
                redirect('/panier');
            }
        }
        return $cart;
    }

    private function defaults(): array
    {
        return [
            'customer_name' => '', 'customer_phone' => '', 'customer_email' => '',
            'delivery_mode' => (string) array_key_first(Checkout::DELIVERY_MODES),
            'delivery_quartier' => '', 'delivery_reperes' => '',
            'payment_method' => (string) array_key_first(Checkout::PAYMENT_METHODS),
            'customer_note' => '', 'consent' => '',
        ];
    }

    private function joinAddress(string $quartier, string $reperes): string
    {
        return $reperes !== '' ? $quartier . ' — ' . $reperes : $quartier;
    }

    private function render(array $errors, array $old, ?string $formError): void
    {
        $mode = Checkout::isValidDelivery((string) ($old['delivery_mode'] ?? '')) ? $old['delivery_mode'] : array_key_first(Checkout::DELIVERY_MODES);
        view('checkout/commande', [
            'title'           => 'Tes coordonnées — ' . setting('shop_name', 'Phone Store'),
            'metaDescription' => '',
            'pageCss'         => ['tunnel.css'],
            'pageJs'          => ['checkout.js'],
            'noindex'         => true,
            'cart'            => Cart::details(),
            'errors'          => $errors,
            'old'             => $old,
            'formError'       => $formError,
            'fee'             => Checkout::deliveryFee((string) $mode),
        ], 'tunnel');
    }
}
