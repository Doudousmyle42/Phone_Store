<?php
/**
 * Données de démonstration : produits FICTIFS (is_demo = 1).
 * Utilisable par install.php et par les tests.
 */
declare(strict_types=1);

/** Insère les produits de démo ; retourne le nombre de produits ajoutés. */
function seed_demo_products(PDO $pdo): int
{
    // [nom, marque, catégorie, prix, ancien prix, stock, badge, résumé, description, specs]
    $products = [
        ['Tecno Spark 20 (démo)', 'tecno', 'telephones', 95000, null, 12, 'nouveau',
            'Écran 6,6 pouces et grande batterie.',
            "Un téléphone simple et fiable pour tous les jours.\nBonne autonomie, appareil photo correct.",
            "Écran : 6,6 pouces\nMémoire : 128 Go\nRAM : 8 Go\nBatterie : 5000 mAh"],
        ['Tecno Camon 30 (démo)', 'tecno', 'telephones', 165000, 185000, 6, 'promo',
            'Idéal pour les photos et les vidéos.',
            "Un appareil photo soigné pour garder tes souvenirs.\nCharge rapide incluse.",
            "Écran : 6,7 pouces AMOLED\nMémoire : 256 Go\nRAM : 8 Go\nBatterie : 5000 mAh"],
        ['Tecno Pop 8 (démo)', 'tecno', 'telephones', 55000, null, 20, null,
            'Le petit prix pour démarrer.',
            "Un téléphone d'entrée de gamme, léger et pratique.",
            "Écran : 6,6 pouces\nMémoire : 64 Go\nRAM : 3 Go\nBatterie : 5000 mAh"],
        ['Samsung Galaxy A15 (démo)', 'samsung', 'telephones', 130000, null, 9, null,
            'Écran lumineux, performances solides.',
            "Un milieu de gamme équilibré pour le quotidien.",
            "Écran : 6,5 pouces Super AMOLED\nMémoire : 128 Go\nRAM : 4 Go\nBatterie : 5000 mAh"],
        ['Samsung Galaxy S23 (démo)', 'samsung', 'telephones', 420000, 480000, 3, 'promo',
            'Haut de gamme, photo et vidéo au top.',
            "Un téléphone puissant avec un écran fluide.\nProduit fictif pour la démonstration.",
            "Écran : 6,1 pouces\nMémoire : 256 Go\nRAM : 8 Go\nBatterie : 3900 mAh"],
        ['Huawei Nova Y70 (démo)', 'huawei', 'telephones', 110000, null, 7, null,
            'Grosse batterie et charge rapide.',
            "Un téléphone endurant pour tenir toute la journée.",
            "Écran : 6,75 pouces\nMémoire : 128 Go\nRAM : 4 Go\nBatterie : 6000 mAh"],
        ['iPhone 13 (démo)', 'iphone', 'telephones', 390000, null, 4, null,
            'Fluide, photo de qualité.',
            "Un iPhone fiable et performant.\nProduit fictif pour la démonstration.",
            "Écran : 6,1 pouces OLED\nMémoire : 128 Go\nBatterie : 3240 mAh"],
        ['iPhone 14 Pro (démo)', 'iphone', 'telephones', 650000, null, 0, null,
            'Le haut de gamme, bientôt de retour.',
            "Un modèle premium avec un très bel écran.\nPour l'instant épuisé.",
            "Écran : 6,1 pouces OLED\nMémoire : 256 Go\nBatterie : 3200 mAh"],
        ['Pixel 7a (démo)', 'pixel', 'telephones', 260000, null, 5, 'nouveau',
            'Photos nettes, Android pur.',
            "Un téléphone réputé pour la qualité de ses photos.",
            "Écran : 6,1 pouces OLED\nMémoire : 128 Go\nRAM : 8 Go\nBatterie : 4385 mAh"],
        ['Redmi Note 13 (démo)', 'redmi', 'telephones', 120000, 140000, 15, 'prix-fou',
            'Le meilleur rapport qualité prix.',
            "Un grand écran, une bonne batterie et un prix fou.",
            "Écran : 6,67 pouces AMOLED\nMémoire : 128 Go\nRAM : 6 Go\nBatterie : 5000 mAh"],
        ['Tablette Samsung Galaxy Tab A9 (démo)', 'samsung', 'tablettes', 150000, null, 8, null,
            'Pratique pour regarder et apprendre.',
            "Une tablette légère pour la famille.",
            "Écran : 8,7 pouces\nMémoire : 64 Go\nRAM : 4 Go\nBatterie : 5100 mAh"],
        ['Tablette Redmi Pad (démo)', 'redmi', 'tablettes', 135000, 155000, 0, 'promo',
            'Grand écran à petit prix.',
            "Une tablette confortable pour les séries et les cours.\nPour l'instant épuisée.",
            "Écran : 10,6 pouces\nMémoire : 128 Go\nRAM : 4 Go\nBatterie : 8000 mAh"],
        ['TV 43 pouces Smart (démo)', 'autre', 'tv', 185000, null, 5, 'nouveau',
            'Écran Full HD avec applications.',
            "Une télévision connectée pour le salon.\nPied et télécommande inclus.",
            "Taille : 43 pouces\nRésolution : Full HD\nConnectique : 2 HDMI, 1 USB\nSmart TV : oui"],
        ['TV 55 pouces 4K (démo)', 'autre', 'tv', 320000, 360000, 2, 'promo',
            'Image 4K, grand format.',
            "Une grande télévision 4K pour profiter des films et du sport.",
            "Taille : 55 pouces\nRésolution : 4K\nConnectique : 3 HDMI, 2 USB\nSmart TV : oui"],
        ['Écouteurs sans fil (démo)', 'autre', 'accessoires', 12000, null, 30, null,
            'Légers, avec boîtier de charge.',
            "Des écouteurs Bluetooth pour la musique et les appels.",
            "Connexion : Bluetooth 5.3\nAutonomie : 5 h (20 h avec boîtier)\nCharge : USB-C"],
        ['Chargeur rapide 25 W (démo)', 'autre', 'accessoires', 8000, null, 40, null,
            'Charge rapide, câble USB-C inclus.',
            "Un chargeur compact adapté à la plupart des téléphones.",
            "Puissance : 25 W\nPrise : USB-C\nCâble : 1 m inclus"],
        ['Coque de protection (démo)', 'autre', 'accessoires', 3000, null, 50, null,
            'Protège contre les chocs et les rayures.',
            "Une coque souple, plusieurs modèles de téléphones disponibles.",
            "Matière : silicone souple\nFinition : mate"],
    ];

    $find = $pdo->prepare('SELECT COUNT(*) FROM products WHERE slug = :slug');
    $insert = $pdo->prepare(
        'INSERT INTO products (slug, name, brand, category, price, old_price, stock, badge, short_description, description, specs, is_active, is_demo, created_at, updated_at)
         VALUES (:slug, :name, :brand, :category, :price, :old_price, :stock, :badge, :short, :description, :specs, 1, 1, :created, :updated)'
    );

    $count = 0;
    $base = time();
    foreach ($products as $i => [$name, $brand, $category, $price, $old, $stock, $badge, $short, $desc, $specs]) {
        // Slug : minuscules, tirets ; unicité garantie par suffixe numérique
        // Translittération explicite (iconv TRANSLIT varie selon l'OS : « é » -> « 'e » sous Windows)
        $ascii = strtr(mb_strtolower($name, 'UTF-8'), [
            'à' => 'a', 'â' => 'a', 'ä' => 'a', 'ç' => 'c', 'é' => 'e', 'è' => 'e', 'ê' => 'e', 'ë' => 'e',
            'î' => 'i', 'ï' => 'i', 'ô' => 'o', 'ö' => 'o', 'ù' => 'u', 'û' => 'u', 'ü' => 'u', 'œ' => 'oe',
        ]);
        $slug = trim((string) preg_replace('/[^a-z0-9]+/', '-', $ascii), '-');
        $slug = $slug !== '' ? $slug : 'produit-demo';
        $candidate = $slug;
        $n = 2;
        while (true) {
            $find->execute([':slug' => $candidate]);
            if ((int) $find->fetchColumn() === 0) {
                break;
            }
            $candidate = $slug . '-' . $n++;
        }
        // Dates décalées pour un tri « récent » stable
        $date = date('Y-m-d H:i:s', $base - $i * 60);
        $insert->execute([
            ':slug' => $candidate,
            ':name' => $name,
            ':brand' => $brand,
            ':category' => $category,
            ':price' => $price,
            ':old_price' => $old,
            ':stock' => $stock,
            ':badge' => $badge,
            ':short' => $short,
            ':description' => $desc,
            ':specs' => $specs,
            ':created' => $date,
            ':updated' => $date,
        ]);
        $count++;
    }
    return $count;
}
