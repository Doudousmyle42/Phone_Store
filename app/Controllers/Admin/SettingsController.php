<?php
declare(strict_types=1);

namespace App\Controllers\Admin;

use App\Core\Settings;

/** Réglages de la boutique (numéros, frais, horaires, textes). */
final class SettingsController
{
    /**
     * Groupes de champs : clé de réglage => [libellé, type, longueur max, aide].
     * Types : text, tel, url, int, digits, area.
     */
    private const GROUPS = [
        'Boutique' => [
            'shop_name'        => ['Nom de la boutique', 'text', 80, ''],
            'slogan'           => ['Slogan', 'text', 120, ''],
            'legal_owner'      => ['Raison sociale / RCCM', 'text', 200, ''],
            'address'          => ['Adresse de la boutique', 'area', 300, ''],
            'maps_url'         => ['Lien Google Maps', 'url', 300, 'Lien https ou laisse vide.'],
            'hours_week'       => ['Horaires en semaine', 'text', 120, ''],
            'hours_sunday'     => ['Horaires du dimanche', 'text', 120, ''],
            'tiktok_url'       => ['Lien TikTok', 'url', 300, 'Lien https ou laisse vide.'],
        ],
        'Contact' => [
            'whatsapp_display' => ['Numéro WhatsApp affiché', 'tel', 30, 'Ex. 074 39 98 39'],
            'whatsapp_intl'    => ['Numéro WhatsApp au format international', 'digits', 20, 'Chiffres seulement, indicatif 241 sans le 0. Ex. 24174399839'],
            'phone_display'    => ['Numéro de téléphone affiché', 'tel', 30, ''],
        ],
        'Paiement' => [
            'airtel_number'    => ['Numéro Airtel Money affiché aux clients', 'tel', 60, ''],
            'airtel_holder'    => ['Titulaire Airtel Money', 'text', 120, ''],
            'moov_number'      => ['Numéro Moov Money affiché aux clients', 'tel', 60, ''],
            'moov_holder'      => ['Titulaire Moov Money', 'text', 120, ''],
        ],
        'Livraison et garantie' => [
            'fee_libreville'      => ['Frais de livraison Libreville', 'int', 7, 'En FCFA.'],
            'fee_libreville_note' => ['Note sur le tarif Libreville', 'area', 300, 'Affichée aux clients.'],
            'fee_akanda_owendo'   => ['Frais de livraison Akanda / Owendo', 'int', 7, 'En FCFA.'],
            'delivery_delay'      => ['Délai de livraison', 'text', 200, ''],
            'reservation_delay'   => ['Durée de réservation', 'text', 200, ''],
            'warranty'            => ['Garantie', 'area', 300, ''],
        ],
    ];

    private const REQUIRED = ['shop_name', 'whatsapp_display', 'whatsapp_intl'];

    public function edit(array $params): void
    {
        $this->render($this->currentValues(), []);
    }

    public function update(array $params): void
    {
        $values = [];
        $errors = [];

        foreach (self::GROUPS as $fields) {
            foreach ($fields as $key => [$label, $type, $max]) {
                $raw = input($key, $max);
                if ($type === 'digits') {
                    $raw = preg_replace('/\D+/', '', $raw) ?? '';
                } elseif ($type === 'int') {
                    $raw = preg_replace('/[\s\x{00A0}\x{202F}]+/u', '', $raw) ?? '';
                }

                if ($raw === '' && in_array($key, self::REQUIRED, true)) {
                    $errors[$key] = 'Ce champ est obligatoire.';
                } elseif ($type === 'int' && !ctype_digit($raw)) {
                    $errors[$key] = 'Indique un montant entier en FCFA (0 ou plus).';
                } elseif ($type === 'digits' && ($raw === '' || strlen($raw) < 8 || strlen($raw) > 15)) {
                    $errors[$key] = 'Entre 8 et 15 chiffres, sans espace ni « + ».';
                } elseif ($type === 'url' && $raw !== '' && !$this->isHttpsUrl($raw)) {
                    $errors[$key] = 'Le lien doit commencer par https://';
                }
                $values[$key] = $raw;
            }
        }

        if ($errors) {
            http_response_code(422);
            $this->render($values, $errors);
            return;
        }

        Settings::save($values);
        flash('succes', 'Réglages enregistrés.');
        redirect('/admin/reglages');
    }

    private function isHttpsUrl(string $value): bool
    {
        if (!filter_var($value, FILTER_VALIDATE_URL)) {
            return false;
        }
        return strtolower((string) parse_url($value, PHP_URL_SCHEME)) === 'https'
            && (string) parse_url($value, PHP_URL_HOST) !== '';
    }

    /** @return array<string,string> */
    private function currentValues(): array
    {
        $values = [];
        foreach (self::GROUPS as $fields) {
            foreach (array_keys($fields) as $key) {
                $values[$key] = Settings::get($key);
            }
        }
        return $values;
    }

    private function render(array $values, array $errors): void
    {
        view('admin/reglages', [
            'title' => 'Réglages — Gestion Phone Store',
            'activeTab' => 'reglages',
            'groups' => self::GROUPS,
            'values' => $values,
            'errors' => $errors,
            'required' => self::REQUIRED,
        ], 'admin');
    }
}
