<?php
/**
 * Configuration Phone Store — MODÈLE.
 * Copier en config/config.php puis adapter. config/config.php ne doit jamais être publié.
 * Les valeurs marquées [À CONFIRMER : …] sont inconnues et doivent être validées par la gérante.
 */
declare(strict_types=1);

return [
    'app' => [
        'env'      => 'production',          // 'local' ou 'production'
        'debug'    => false,                 // true uniquement en local
        'base_url' => '',                    // '' si le domaine pointe sur public/ ; sinon ex. '/boutique'
        'timezone' => 'Africa/Libreville',
        'host'     => '',                    // domaine canonique, ex. 'www.phonestore.ga' [À CONFIRMER : domaine]
        'force_https' => true,               // redirection et cookies Secure (OVH : activer SSL Let's Encrypt)
    ],

    // Base de données : 'sqlite' (dev local) ou 'mysql' (OVH)
    'db' => [
        'driver'   => 'mysql',
        'sqlite_path' => __DIR__ . '/../storage/database.sqlite',
        'host'     => 'VOTRE_SERVEUR.mysql.db', // fourni par OVH (Web Cloud > Hébergements > Bases de données)
        'port'     => 3306,
        'database' => 'NOM_DE_LA_BASE',
        'username' => 'UTILISATEUR',
        'password' => 'MOT_DE_PASSE_A_REMPLACER',
    ],

    // Valeurs par défaut des réglages boutique (modifiables ensuite dans /admin/reglages)
    'shop' => [
        'shop_name'         => 'Phone Store',
        'slogan'            => 'Qualité à prix fous',
        'whatsapp_display'  => '074 39 98 39',
        // Format wa.me : indicatif 241 sans le 0 initial. [À CONFIRMER : tester https://wa.me/24174399839]
        'whatsapp_intl'     => '24174399839',
        'phone_display'     => '074 39 98 39',
        'airtel_number'     => '[À CONFIRMER : numéro Airtel Money]',
        'airtel_holder'     => '[À CONFIRMER : nom du titulaire Airtel Money]',
        'moov_number'       => '[À CONFIRMER : numéro Moov Money]',
        'moov_holder'       => '[À CONFIRMER : nom du titulaire Moov Money]',
        // [À CONFIRMER : tarif Libreville par quartier, entre 2 000 et 2 500 F]
        'fee_libreville'    => '2500',
        'fee_libreville_note' => '2 000 à 2 500 FCFA selon le quartier [À CONFIRMER : grille par quartier]',
        'fee_akanda_owendo' => '3000',
        'address'           => 'Nouvelles Galeries, derrière la prison, Libreville [À CONFIRMER : adresse exacte]',
        'maps_url'          => '',
        'hours_week'        => 'Lundi au samedi : 9 h 30 – 19 h 30',
        'hours_sunday'      => 'Dimanche : 10 h – 18 h 30',
        'delivery_delay'    => '[À CONFIRMER : délai de livraison]',
        'reservation_delay' => '[À CONFIRMER : durée de réservation]',
        'warranty'          => 'Garantie 1 mois : retour uniquement en cas de défaut d\'usine.',
        'tiktok_url'        => 'https://www.tiktok.com/@phonestoredaliana',
        'legal_owner'       => '[À CONFIRMER : raison sociale / RCCM]',
    ],
];
