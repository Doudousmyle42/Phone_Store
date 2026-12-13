<?php
declare(strict_types=1);

namespace App\Services;

use App\Core\Db;
use App\Repositories\OrderRepository;
use App\Support\Checkout;
use App\Support\OrderStatus;
use PDO;

/** Validation et enregistrement des commandes (prix et stock vérifiés côté serveur). */
final class OrderService
{
    /**
     * Normalise un numéro gabonais au format local 0XXXXXXXX (source unique : App\Support\Phone).
     * Retourne '' si le format n'est pas accepté.
     */
    public static function normalizePhone(string $raw): string
    {
        return \App\Support\Phone::normalize($raw) ?? '';
    }

    /** @return array<string,string> champ => message d'erreur */
    public function validate(array $data): array
    {
        $errors = [];
        $get = static fn (string $k): string => is_string($data[$k] ?? null) ? trim($data[$k]) : '';

        $name = $get('customer_name');
        if ($name === '') {
            $errors['customer_name'] = 'Il manque ton nom.';
        } elseif (mb_strlen($name) > 120) {
            $errors['customer_name'] = 'Ton nom est trop long (120 caractères maximum).';
        }

        $phone = $get('customer_phone');
        if ($phone === '') {
            $errors['customer_phone'] = 'Il manque ton numéro de téléphone.';
        } elseif (self::normalizePhone($phone) === '') {
            $errors['customer_phone'] = 'Ce numéro ne semble pas valide. Ex. 074 00 00 00 ou +241 74 00 00 00.';
        }

        $email = $get('customer_email');
        if ($email !== '' && (mb_strlen($email) > 160 || !filter_var($email, FILTER_VALIDATE_EMAIL))) {
            $errors['customer_email'] = 'Cette adresse email ne semble pas valide.';
        }

        $mode = $get('delivery_mode');
        if (!Checkout::isValidDelivery($mode)) {
            $errors['delivery_mode'] = 'Choisis comment tu reçois ta commande.';
        } elseif (Checkout::needsAddress($mode)) {
            $address = $get('delivery_address');
            if ($address === '') {
                $errors['delivery_address'] = 'Indique ton quartier et un point de repère pour la livraison.';
            } elseif (mb_strlen($address) > 500) {
                $errors['delivery_address'] = 'Ton adresse est trop longue (500 caractères maximum).';
            }
        }

        if (!Checkout::isValidPayment($get('payment_method'))) {
            $errors['payment_method'] = 'Choisis ton mode de paiement.';
        }

        $reference = $get('payment_reference');
        if ($reference !== '' && !preg_match('/^[A-Za-z0-9.\-]{1,60}$/', $reference)) {
            $errors['payment_reference'] = 'La référence ne doit contenir que des lettres, des chiffres, des points et des tirets (60 caractères maximum).';
        }

        if (mb_strlen($get('customer_note')) > 500) {
            $errors['customer_note'] = 'Ta note est trop longue (500 caractères maximum).';
        }

        return $errors;
    }

    /**
     * Enregistre la commande et décrémente le stock dans une seule transaction.
     *
     * @param array<int,int> $cartItems product_id => quantité
     * @throws OrderException
     */
    public function place(array $data, array $cartItems): array
    {
        $errors = $this->validate($data);
        if ($errors !== []) {
            throw new OrderException((string) reset($errors));
        }
        $items = [];
        foreach ($cartItems as $id => $qty) {
            if ((int) $id > 0 && (int) $qty > 0) {
                $items[(int) $id] = min((int) $qty, Cart::MAX_QUANTITY);
            }
        }
        if ($items === []) {
            throw new OrderException('Ton panier est vide.');
        }

        $mode = trim((string) $data['delivery_mode']);
        $method = trim((string) $data['payment_method']);
        $reference = trim((string) ($data['payment_reference'] ?? ''));
        $address = Checkout::needsAddress($mode) ? trim((string) ($data['delivery_address'] ?? '')) : '';
        $email = trim((string) ($data['customer_email'] ?? ''));
        $note = trim((string) ($data['customer_note'] ?? ''));
        $withReference = $reference !== '' && in_array($method, ['airtel', 'moov'], true);
        $token = bin2hex(random_bytes(16));

        $orderId = (int) Db::transaction(function (PDO $pdo) use ($items, $data, $mode, $method, $reference, $address, $email, $note, $withReference, $token): int {
            $select = $pdo->prepare('SELECT id, name, price, stock, is_active FROM products WHERE id = :id');
            $decrement = $pdo->prepare('UPDATE products SET stock = stock - :q, updated_at = :now WHERE id = :id AND stock >= :q2 AND is_active = 1');

            $lines = [];
            $subtotal = 0;
            foreach ($items as $id => $qty) {
                $select->execute([':id' => $id]);
                $product = $select->fetch();
                $select->closeCursor();
                $label = $product ? (string) $product['name'] : 'demandé';
                if (!$product || (int) $product['is_active'] !== 1) {
                    throw new OrderException(sprintf('Le produit %s n\'est plus disponible en quantité suffisante.', $label));
                }
                $decrement->execute([':q' => $qty, ':now' => now(), ':id' => $id, ':q2' => $qty]);
                if ($decrement->rowCount() === 0) {
                    throw new OrderException(sprintf('Le produit %s n\'est plus disponible en quantité suffisante.', $label));
                }
                $unit = (int) $product['price'];
                $lines[] = ['id' => $id, 'name' => (string) $product['name'], 'unit' => $unit, 'qty' => $qty, 'total' => $unit * $qty];
                $subtotal += $unit * $qty;
            }

            $fee = Checkout::deliveryFee($mode);
            $now = now();
            $insert = $pdo->prepare(
                'INSERT INTO orders (number, public_token, customer_name, customer_phone, customer_email, delivery_mode, delivery_address,
                    delivery_fee, subtotal, total, payment_method, payment_reference, status, customer_note, created_at, updated_at)
                 VALUES (:number, :token, :name, :phone, :email, :mode, :address, :fee, :subtotal, :total, :method, :reference, :status, :note, :created, :updated)'
            );

            $orderId = 0;
            for ($attempt = 0; $attempt < 5; $attempt++) {
                try {
                    $insert->execute([
                        ':number'    => $this->nextNumber($pdo),
                        ':token'     => $token,
                        ':name'      => trim((string) $data['customer_name']),
                        ':phone'     => self::normalizePhone((string) $data['customer_phone']),
                        ':email'     => $email !== '' ? $email : null,
                        ':mode'      => $mode,
                        ':address'   => $address !== '' ? $address : null,
                        ':fee'       => $fee,
                        ':subtotal'  => $subtotal,
                        ':total'     => $subtotal + $fee,
                        ':method'    => $method,
                        ':reference' => $withReference ? $reference : null,
                        ':status'    => $withReference ? OrderStatus::A_VERIFIER : OrderStatus::NOUVELLE,
                        ':note'      => $note !== '' ? $note : null,
                        ':created'   => $now,
                        ':updated'   => $now,
                    ]);
                    $orderId = (int) $pdo->lastInsertId();
                    break;
                } catch (\PDOException $e) {
                    // Collision d'unicité sur le numéro : on recalcule et on réessaie.
                    if ($attempt === 4 || ($e->getCode() !== '23000' && !str_contains($e->getMessage(), 'UNIQUE'))) {
                        throw $e;
                    }
                }
            }

            $insertItem = $pdo->prepare(
                'INSERT INTO order_items (order_id, product_id, product_name, unit_price, quantity, line_total)
                 VALUES (:order, :product, :name, :unit, :qty, :total)'
            );
            foreach ($lines as $line) {
                $insertItem->execute([
                    ':order'   => $orderId,
                    ':product' => $line['id'],
                    ':name'    => $line['name'],
                    ':unit'    => $line['unit'],
                    ':qty'     => $line['qty'],
                    ':total'   => $line['total'],
                ]);
            }
            return $orderId;
        });

        $order = (new OrderRepository())->findById($orderId);
        if ($order === null) {
            throw new OrderException('La commande n\'a pas pu être enregistrée. Réessaie dans un instant.');
        }
        return $order;
    }

    /**
     * Prochain numéro PS-AAAA-NNNN via un compteur atomique dans settings (clé « order_seq_AAAA »,
     * valeur = dernier numéro attribué). Doit être appelé dans la transaction de place().
     *
     * - Clé absente : on l'initialise avec (max numéro existant de l'année) + 1 par INSERT ;
     *   si une autre transaction l'a créée entre-temps (erreur d'unicité), on relit et on réessaie.
     * - Clé présente : UPDATE à verrou optimiste (WHERE setting_value = ancienne valeur), rowCount() === 1
     *   requis. Sous MySQL (REPEATABLE READ), la relecture se fait par SELECT ... FOR UPDATE, qui lit la
     *   dernière version validée (pas l'instantané) et verrouille la ligne : pas de lecture périmée.
     * Les clés order_seq_* sont chargées par Settings::all() mais ignorées par Settings::keys() (inoffensif).
     */
    private function nextNumber(PDO $pdo): string
    {
        $year = date('Y');
        $prefix = 'PS-' . $year . '-';
        $key = 'order_seq_' . $year;
        $lock = Db::driver() === 'mysql' ? ' FOR UPDATE' : '';
        $read = $pdo->prepare('SELECT setting_value FROM settings WHERE setting_key = :k' . $lock);

        for ($attempt = 0; $attempt < 5; $attempt++) {
            $read->execute([':k' => $key]);
            $current = $read->fetchColumn();
            $read->closeCursor();

            if ($current === false) {
                $max = $pdo->prepare('SELECT number FROM orders WHERE number LIKE :p ORDER BY LENGTH(number) DESC, number DESC LIMIT 1');
                $max->execute([':p' => $prefix . '%']);
                $last = $max->fetchColumn();
                $seq = $last ? ((int) substr((string) $last, strlen($prefix))) + 1 : 1;
                try {
                    $pdo->prepare('INSERT INTO settings (setting_key, setting_value) VALUES (:k, :v)')
                        ->execute([':k' => $key, ':v' => (string) $seq]);
                    return $prefix . str_pad((string) $seq, 4, '0', STR_PAD_LEFT);
                } catch (\PDOException $e) {
                    // Clé créée entre-temps par une autre transaction : on relit.
                    if ($e->getCode() !== '23000' && !str_contains($e->getMessage(), 'UNIQUE')) {
                        throw $e;
                    }
                    continue;
                }
            }

            $seq = ((int) $current) + 1;
            $update = $pdo->prepare('UPDATE settings SET setting_value = :new WHERE setting_key = :k AND setting_value = :old');
            $update->execute([':new' => (string) $seq, ':k' => $key, ':old' => (string) $current]);
            if ($update->rowCount() === 1) {
                return $prefix . str_pad((string) $seq, 4, '0', STR_PAD_LEFT);
            }
        }
        throw new OrderException('La commande n\'a pas pu être enregistrée. Réessaie dans un instant.');
    }
}
