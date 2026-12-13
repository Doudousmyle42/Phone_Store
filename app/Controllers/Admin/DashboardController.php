<?php
declare(strict_types=1);

namespace App\Controllers\Admin;

use App\Core\Auth;
use App\Repositories\OrderRepository;
use App\Repositories\ProductRepository;
use App\Support\OrderStatus;

/** Tableau de bord : chiffres du jour, dernières commandes, raccourcis. */
final class DashboardController
{
    public function index(array $params): void
    {
        $orders = new OrderRepository();
        $byStatus = $orders->countByStatus();

        view('admin/tableau-de-bord', [
            'title' => 'Accueil — Gestion Phone Store',
            'activeTab' => 'accueil',
            'username' => Auth::user()['username'] ?? '',
            'today' => $orders->countToday(),
            'toVerify' => (int) ($byStatus[OrderStatus::A_VERIFIER] ?? 0),
            'newOrders' => (int) ($byStatus[OrderStatus::NOUVELLE] ?? 0),
            'outOfStock' => (new ProductRepository())->countOutOfStock(),
            'recent' => $orders->recent(5),
        ], 'admin');
    }
}
