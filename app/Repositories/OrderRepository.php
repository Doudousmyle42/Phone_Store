<?php
declare(strict_types=1);

namespace App\Repositories;

use App\Core\Db;
use App\Services\OrderException;
use App\Support\OrderStatus;
use PDO;

/** Accès aux commandes (requêtes préparées uniquement). */
final class OrderRepository
{
    public function findById(int $id): ?array
    {
        $stmt = Db::pdo()->prepare('SELECT * FROM orders WHERE id = :id');
        $stmt->execute([':id' => $id]);
        return $this->withItems($stmt->fetch() ?: null);
    }

    public function findByToken(string $token): ?array
    {
        if (!preg_match('/^[a-f0-9]{32}$/', $token)) {
            return null;
        }
        $stmt = Db::pdo()->prepare('SELECT * FROM orders WHERE public_token = :t');
        $stmt->execute([':t' => $token]);
        return $this->withItems($stmt->fetch() ?: null);
    }

    /** Commande (sans articles) par n° exact « PS-AAAA-NNNN », pour le suivi client. */
    public function findByNumber(string $number): ?array
    {
        if (!preg_match('/^PS-\d{4}-\d{4,6}$/', $number)) {
            return null;
        }
        $stmt = Db::pdo()->prepare('SELECT id, number, public_token, customer_phone FROM orders WHERE number = :n');
        $stmt->execute([':n' => $number]);
        return $stmt->fetch() ?: null;
    }

    /** Commandes les plus récentes d'abord, filtrables par statut. */
    public function paginate(?string $status = null, int $limit = 50, int $offset = 0): array
    {
        $sql = 'SELECT * FROM orders';
        if ($status !== null && $status !== '') {
            $sql .= ' WHERE status = :status';
        }
        $sql .= ' ORDER BY created_at DESC, id DESC LIMIT :limit OFFSET :offset';
        $stmt = Db::pdo()->prepare($sql);
        if ($status !== null && $status !== '') {
            $stmt->bindValue(':status', $status);
        }
        $stmt->bindValue(':limit', max(1, $limit), PDO::PARAM_INT);
        $stmt->bindValue(':offset', max(0, $offset), PDO::PARAM_INT);
        $stmt->execute();
        return $stmt->fetchAll();
    }

    public function recent(int $limit = 5): array
    {
        return $this->paginate(null, $limit, 0);
    }

    /** @return array<string,int> statut => nombre (tous les statuts présents, 0 inclus) */
    public function countByStatus(): array
    {
        $counts = array_fill_keys(array_keys(OrderStatus::LABELS), 0);
        $rows = Db::pdo()->query('SELECT status, COUNT(*) AS n FROM orders GROUP BY status')->fetchAll();
        foreach ($rows as $row) {
            $counts[(string) $row['status']] = (int) $row['n'];
        }
        return $counts;
    }

    public function countToday(): int
    {
        $stmt = Db::pdo()->prepare('SELECT COUNT(*) FROM orders WHERE created_at >= :start');
        $stmt->execute([':start' => date('Y-m-d') . ' 00:00:00']);
        return (int) $stmt->fetchColumn();
    }

    /**
     * Change le statut. Passage à « annulée » : restitue le stock une seule fois.
     * Sortir de « annulée » est interdit.
     *
     * @throws OrderException
     */
    public function updateStatus(int $id, string $status, ?string $adminNote = null): void
    {
        if (!OrderStatus::isValid($status)) {
            throw new OrderException('Statut de commande inconnu.');
        }
        Db::transaction(function (PDO $pdo) use ($id, $status, $adminNote): void {
            $stmt = $pdo->prepare('SELECT status FROM orders WHERE id = :id');
            $stmt->execute([':id' => $id]);
            $current = $stmt->fetchColumn();
            if ($current === false) {
                throw new OrderException('Commande introuvable.');
            }
            $current = (string) $current;
            if ($current === OrderStatus::ANNULEE && $status !== OrderStatus::ANNULEE) {
                throw new OrderException('Une commande annulée ne peut pas être rouverte.');
            }

            if ($status === OrderStatus::ANNULEE) {
                // Annulation atomique : seule la transaction qui fait réellement passer la commande
                // à « annulée » (rowCount() === 1) restitue le stock, même en cas de double clic concurrent.
                $cancel = $pdo->prepare("UPDATE orders SET status = 'annulee', updated_at = :now WHERE id = :id AND status <> 'annulee'");
                $cancel->execute([':now' => now(), ':id' => $id]);
                if ($cancel->rowCount() === 1) {
                    $items = $pdo->prepare('SELECT product_id, quantity FROM order_items WHERE order_id = :id AND product_id IS NOT NULL');
                    $items->execute([':id' => $id]);
                    $restore = $pdo->prepare('UPDATE products SET stock = stock + :q, updated_at = :now WHERE id = :pid');
                    foreach ($items->fetchAll() as $item) {
                        $restore->execute([':q' => (int) $item['quantity'], ':now' => now(), ':pid' => (int) $item['product_id']]);
                    }
                }
            }

            $sql = 'UPDATE orders SET status = :status, updated_at = :now';
            $params = [':status' => $status, ':now' => now(), ':id' => $id];
            if ($adminNote !== null) {
                $sql .= ', admin_note = :note';
                $params[':note'] = $adminNote !== '' ? $adminNote : null;
            }
            $pdo->prepare($sql . ' WHERE id = :id')->execute($params);
        });
    }

    /** Enregistre la référence de transaction Mobile Money et passe la commande en « à vérifier ». */
    public function setPaymentReference(string $token, string $reference): bool
    {
        if (!preg_match('/^[a-f0-9]{32}$/', $token)) {
            return false;
        }
        $stmt = Db::pdo()->prepare(
            "UPDATE orders SET payment_reference = :ref, status = 'a-verifier', updated_at = :now
             WHERE public_token = :t AND payment_method IN ('airtel', 'moov') AND status IN ('nouvelle', 'a-verifier')
               AND (payment_reference IS NULL OR payment_reference = '')"
        );
        $stmt->execute([':ref' => $reference, ':now' => now(), ':t' => $token]);
        return $stmt->rowCount() > 0;
    }

    private function withItems(?array $order): ?array
    {
        if ($order === null) {
            return null;
        }
        $stmt = Db::pdo()->prepare('SELECT * FROM order_items WHERE order_id = :id ORDER BY id');
        $stmt->execute([':id' => (int) $order['id']]);
        $order['items'] = $stmt->fetchAll();
        return $order;
    }
}
