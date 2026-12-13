<?php
declare(strict_types=1);

namespace App\Controllers\Admin;

use App\Repositories\OrderRepository;
use App\Services\OrderException;
use App\Support\OrderStatus;
use App\Support\Phone;

/** Liste, détail et changement de statut des commandes. */
final class OrdersController
{
    private const PER_PAGE = 50;

    public function index(array $params): void
    {
        $repo = new OrderRepository();
        $status = query_param('statut', 20);
        $status = OrderStatus::isValid($status) ? $status : null;

        $page = max(1, (int) query_param('page', 6));
        $orders = $repo->paginate($status, self::PER_PAGE + 1, ($page - 1) * self::PER_PAGE);
        $hasMore = count($orders) > self::PER_PAGE;
        $orders = array_slice($orders, 0, self::PER_PAGE);

        $counts = $repo->countByStatus();

        view('admin/commandes', [
            'title' => 'Commandes — Gestion Phone Store',
            'activeTab' => 'commandes',
            'orders' => $orders,
            'status' => $status,
            'counts' => $counts,
            'total' => array_sum(array_map('intval', $counts)),
            'page' => $page,
            'hasMore' => $hasMore,
        ], 'admin');
    }

    public function show(array $params): void
    {
        $order = (new OrderRepository())->findById((int) ($params['id'] ?? 0));
        if ($order === null) {
            abort(404);
        }

        view('admin/commande', [
            'title' => 'Commande ' . $order['number'] . ' — Gestion Phone Store',
            'activeTab' => 'commandes',
            'order' => $order,
            'phoneTel' => $this->telLink((string) $order['customer_phone']),
            'phoneWa' => $this->waLink((string) $order['customer_phone']),
        ], 'admin');
    }

    public function updateStatus(array $params): void
    {
        $id = (int) ($params['id'] ?? 0);
        $repo = new OrderRepository();
        if ($repo->findById($id) === null) {
            abort(404);
        }

        $status = input('status', 20);
        $note = input('admin_note', 500);
        if (!OrderStatus::isValid($status)) {
            flash('erreur', 'Choisis un statut valide.');
            redirect('/admin/commandes/' . $id);
        }

        try {
            $repo->updateStatus($id, $status, $note); // '' efface la note (le dépôt la convertit en NULL)
            flash('succes', 'Statut mis à jour : ' . OrderStatus::label($status) . '.');
        } catch (OrderException $e) {
            flash('erreur', $e->getMessage());
        }
        redirect('/admin/commandes/' . $id);
    }

    private function telLink(string $phone): string
    {
        $n = Phone::waNumber($phone);
        return $n === null ? '' : 'tel:+' . $n;
    }

    private function waLink(string $phone): string
    {
        $n = Phone::waNumber($phone);
        return $n === null ? '' : 'https://wa.me/' . $n;
    }
}
