<?php

declare(strict_types=1);

require_once dirname(__DIR__) . '/models/Database.php';
require_once dirname(__DIR__) . '/models/OrderRepository.php';

final class DashboardController
{
    public static function index(): void
    {
        require_role(['vendeuse', 'admin']);
        $period = (string) ($_GET['period'] ?? '6m');
        if (!in_array($period, ['7d', '30d', '6m', 'custom'], true)) {
            Flight::halt(400, 'Choisissez une période valide.');
        }

        $today = new DateTimeImmutable('today');
        if ($period === 'custom') {
            $dateFrom = trim((string) ($_GET['date_from'] ?? ''));
            $dateTo = trim((string) ($_GET['date_to'] ?? ''));
            if ($dateFrom === '' || $dateTo === '' ||
                !is_valid_iso_date($dateFrom) || !is_valid_iso_date($dateTo) || $dateFrom > $dateTo) {
                Flight::halt(400, 'La période personnalisée doit contenir deux dates valides, dans le bon ordre.');
            }
            $start = DateTimeImmutable::createFromFormat('!Y-m-d', $dateFrom);
            $end = DateTimeImmutable::createFromFormat('!Y-m-d', $dateTo);
            $days = (int) $start->diff($end)->days;
            $grain = $days <= 13 ? 'day' : ($days <= 179 ? 'week' : 'month');
        } else {
            $daysBack = ['7d' => 6, '30d' => 29];
            $start = $period === '6m'
                ? $today->modify('-6 months')
                : $today->modify('-' . $daysBack[$period] . ' days');
            $end = $today;
            $dateFrom = $start->format('Y-m-d');
            $dateTo = $end->format('Y-m-d');
            $grain = ['7d' => 'day', '30d' => 'week', '6m' => 'month'][$period];
        }

        $dateFrom = $start->format('Y-m-d');
        $dateTo = $end->format('Y-m-d');
        $pdo = Database::connection();
        $stats = [
            'customers' => (int) $pdo->query('SELECT COUNT(*) FROM customers WHERE deleted_at IS NULL')->fetchColumn(),
            'products' => (int) $pdo->query('SELECT COUNT(*) FROM products WHERE deleted_at IS NULL AND is_active = 1')->fetchColumn(),
            'low_stock' => (int) $pdo->query('SELECT COUNT(*) FROM products WHERE deleted_at IS NULL AND is_active = 1 AND stock <= 5')->fetchColumn(),
            'pending_orders' => (int) $pdo->query("SELECT COUNT(*) FROM orders WHERE deleted_at IS NULL AND status = 'en_attente'")->fetchColumn(),
            'late_orders' => (int) $pdo->query(
                "SELECT COUNT(*) FROM orders
                 WHERE deleted_at IS NULL AND status IN ('en_attente', 'confirme', 'prepare')
                   AND created_at <= datetime('now', '-7 days')"
            )->fetchColumn(),
            'today_orders' => (new OrderRepository())->count('', '', null, $today->format('Y-m-d'), $today->format('Y-m-d')),
        ];
        $orders = new OrderRepository();
        $metrics = $orders->periodMetrics($dateFrom, $dateTo);
        $stats['period_orders'] = $metrics['order_count'];
        $stats['revenue'] = $metrics['revenue'];

        $salesByBucket = $orders->salesByPeriod($dateFrom, $dateTo, $grain);
        $sales = [];
        $cursor = match ($grain) {
            'day' => $start,
            'week' => $start->modify('monday this week'),
            default => $start->modify('first day of this month'),
        };
        while ($cursor <= $end) {
            $key = match ($grain) {
                'day', 'week' => $cursor->format('Y-m-d'),
                default => $cursor->format('Y-m'),
            };
            $label = match ($grain) {
                'day' => $cursor->format('d/m'),
                'week' => 'S' . $cursor->format('d/m'),
                default => $cursor->format('m/Y'),
            };
            $sales[] = ['label' => $label, 'value' => $salesByBucket[$key] ?? 0];
            $cursor = match ($grain) {
                'day' => $cursor->modify('+1 day'),
                'week' => $cursor->modify('+1 week'),
                default => $cursor->modify('+1 month'),
            };
        }
        $chartWidth = max(600, 40 + count($sales) * 48);
        $periodLabels = [
            '7d' => '7 derniers jours',
            '30d' => '30 derniers jours',
            '6m' => '6 derniers mois',
            'custom' => 'Période personnalisée',
        ];
        Flight::render('dashboard/index', [
            'stats' => $stats,
            'sales' => $sales,
            'chartWidth' => $chartWidth,
            'period' => $period,
            'periodLabel' => $periodLabels[$period],
            'dateFrom' => $dateFrom,
            'dateTo' => $dateTo,
        ]);
    }
}
