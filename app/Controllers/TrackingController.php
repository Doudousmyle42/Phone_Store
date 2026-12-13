<?php
declare(strict_types=1);

namespace App\Controllers;

use App\Services\OrderTracker;

/** Suivi de commande sans compte : n° de commande + téléphone => page de la commande. */
final class TrackingController
{
    public function form(array $params): void
    {
        $this->render(['order_number' => '', 'phone' => ''], null);
    }

    public function submit(array $params): void
    {
        $old = [
            'order_number' => input('order_number', 30),
            'phone'        => input('phone', 30),
        ];

        // Champ piège : un robot le remplit. Même réponse qu'un échec, aucune recherche en base.
        if (input('site_web', 200) !== '') {
            $this->render($old, OrderTracker::NOT_FOUND);
            return;
        }

        if ($old['order_number'] === '' || $old['phone'] === '') {
            $this->render($old, 'Indique ton n° de commande et ton numéro de téléphone.');
            return;
        }

        $ip = client_ip();
        $number = OrderTracker::normalizeNumber($old['order_number']);
        if (OrderTracker::isLimited($ip, $number)) {
            http_response_code(429);
            $this->render($old, OrderTracker::TOO_MANY);
            return;
        }
        OrderTracker::recordAttempt($ip, $number);

        $token = (new OrderTracker())->find($old['order_number'], $old['phone']);
        if ($token === null) {
            $this->render($old, OrderTracker::NOT_FOUND);
            return;
        }
        redirect('/commande/recue/' . $token);
    }

    private function render(array $old, ?string $formError): void
    {
        header('Referrer-Policy: no-referrer');
        view('public/suivi', [
            'title'           => 'Suivre ma commande',
            'metaDescription' => 'Suis ta commande Phone Store avec ton n° de commande et ton téléphone.',
            'pageCss'         => ['tunnel.css'],
            'noindex'         => true,
            'activeNav'       => 'suivi',
            'old'             => $old,
            'formError'       => $formError,
        ]);
    }
}
