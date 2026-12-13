<?php
declare(strict_types=1);

namespace App\Controllers;

use App\Core\Settings;

/** Pages d'information : réparations, boutique, mentions légales, confidentialité. */
final class PageController
{
    public function repairs(array $params): void
    {
        $this->page('public/reparations', 'Réparations', 'reparations',
            'Réparation de téléphones à Libreville. Envoie le modèle et la panne sur WhatsApp, on te fait un devis.', [
                'waDevis' => wa_link('Bonjour, je voudrais un devis de réparation. Modèle : … Panne : …'),
            ]);
    }

    public function shop(array $params): void
    {
        $this->page('public/boutique', 'La boutique', 'boutique',
            'Adresse, horaires, livraison, retrait, paiement et garantie de la boutique à Libreville.', [
                'feeAkandaOwendo' => Settings::int('fee_akanda_owendo'),
            ]);
    }

    public function legal(array $params): void
    {
        $this->page('public/mentions-legales', 'Mentions légales', '',
            'Mentions légales du site : éditeur, hébergeur, marques citées.');
    }

    public function privacy(array $params): void
    {
        $this->page('public/confidentialite', 'Confidentialité', '',
            'Données collectées lors d\'une commande, durée de conservation et cookies.', [
                'waContact' => wa_link('Bonjour Phone Store, j\'ai une question sur mes données personnelles.'),
            ]);
    }

    /** Rendu commun : titre, méta, feuille de style des pages. */
    private function page(string $template, string $titre, string $nav, string $description, array $extra = []): void
    {
        view($template, [
            'title'           => $titre . ' — ' . setting('shop_name', 'Phone Store'),
            'metaDescription' => $description,
            'pageCss'         => ['pages.css'],
            'activeNav'       => $nav,
        ] + $extra, 'public');
    }
}
