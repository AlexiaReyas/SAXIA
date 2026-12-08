<?php

declare(strict_types=1);

require_once dirname(__DIR__) . '/models/Database.php';

final class DashboardController
{
    public static function index(): void
    {
        require_role(['vendeuse', 'admin']);
        $pdo = Database::connection();
        $stats = [
            'customers' => (int) $pdo->query('SELECT COUNT(*) FROM customers WHERE deleted_at IS NULL')->fetchColumn(),
            'products' => (int) $pdo->query('SELECT COUNT(*) FROM products WHERE deleted_at IS NULL AND is_active = 1')->fetchColumn(),
            'low_stock' => (int) $pdo->query('SELECT COUNT(*) FROM products WHERE deleted_at IS NULL AND is_active = 1 AND stock <= 5')->fetchColumn(),
            'pending_orders' => (int) $pdo->query("SELECT COUNT(*) FROM orders WHERE deleted_at IS NULL AND status = 'en_attente'")->fetchColumn(),
            'revenue' => (int) $pdo->query("SELECT COALESCE(SUM(total_ariary), 0) FROM orders WHERE deleted_at IS NULL AND status != 'annule' AND payment_status = 'paye'")->fetchColumn(),
        ];
        $sales = $pdo->query(
            "SELECT strftime('%Y-%m', created_at) AS month, SUM(total_ariary) AS total
             FROM orders WHERE deleted_at IS NULL AND status != 'annule'
               AND created_at >= date('now', '-5 months', 'start of month')
             GROUP BY strftime('%Y-%m', created_at) ORDER BY month"
        )->fetchAll();
        $salesByMonth = [];
        foreach ($sales as $row) {
            $salesByMonth[$row['month']] = (int) $row['total'];
        }
        $months = [];
        $monthStart = new DateTimeImmutable('first day of this month');
        for ($offset = 5; $offset >= 0; $offset--) {
            $month = $monthStart->modify('-' . $offset . ' months');
            $key = $month->format('Y-m');
            $months[] = ['label' => $month->format('m/Y'), 'value' => $salesByMonth[$key] ?? 0];
        }
        Flight::render('dashboard/index', ['stats' => $stats, 'months' => $months]);
    }
}
