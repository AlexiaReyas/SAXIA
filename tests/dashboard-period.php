<?php

declare(strict_types=1);

require_once dirname(__DIR__) . '/app/models/OrderRepository.php';

function expectDashboardValue(mixed $expected, mixed $actual, string $label): void
{
    if ($expected !== $actual) {
        throw new RuntimeException($label . ': valeur attendue ' . json_encode($expected) . ', reçue ' . json_encode($actual));
    }
}

$pdo = new PDO('sqlite::memory:');
$pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
$pdo->setAttribute(PDO::ATTR_DEFAULT_FETCH_MODE, PDO::FETCH_ASSOC);
$pdo->exec('PRAGMA foreign_keys = ON');
$pdo->exec(file_get_contents(dirname(__DIR__) . '/database/schema.sql'));
$pdo->exec(file_get_contents(dirname(__DIR__) . '/database/seed.sql'));
$pdo->exec(
    "UPDATE orders SET created_at = CASE id
        WHEN 1 THEN '2026-05-01 12:00:00'
        WHEN 2 THEN '2026-05-31 23:59:59'
        WHEN 3 THEN '2026-06-01 00:00:00'
    END,
    status = CASE id WHEN 2 THEN 'annule' ELSE status END,
    payment_status = CASE id WHEN 2 THEN 'paye' ELSE payment_status END"
);

$repository = new OrderRepository($pdo);
$dateFrom = '2026-05-01';
$dateTo = '2026-05-31';
$metrics = $repository->periodMetrics($dateFrom, $dateTo);
$listedCount = $repository->count('', '', null, $dateFrom, $dateTo);
$listedOrders = $repository->paginate('', '', 10, 0, null, $dateFrom, $dateTo, null, 'date', 'asc');
$listedRevenue = 0;
foreach ($listedOrders as $order) {
    if ($order['status'] !== 'annule' && $order['payment_status'] === 'paye') {
        $listedRevenue += (int) $order['total_ariary'];
    }
}

expectDashboardValue(2, $metrics['order_count'], 'Nombre de commandes de la période');
expectDashboardValue($listedCount, $metrics['order_count'], 'Égalité du compteur et de la liste filtrée');
expectDashboardValue($listedRevenue, $metrics['revenue'], 'Égalité du chiffre d’affaires et de la liste');
expectDashboardValue(137000, $metrics['revenue'], 'Exclusion des commandes annulées et impayées');

$dailySales = $repository->salesByPeriod($dateFrom, $dateTo, 'day');
expectDashboardValue($metrics['revenue'], array_sum($dailySales), 'Égalité du graphique et du chiffre d’affaires');
expectDashboardValue(1, $repository->count('', '', null, $dateTo, $dateTo), 'Commande du dernier jour incluse');

$lateCount = $repository->count('', '', null, null, null, null, true);
$lateOrders = $repository->paginate('', '', 10, 0, null, null, null, null, 'date', 'desc', true);
expectDashboardValue($lateCount, count($lateOrders), 'Compteur de retard égal à la liste filtrée');
foreach ($lateOrders as $lateOrder) {
    expectDashboardValue(true, in_array($lateOrder['status'], ['en_attente', 'confirme', 'prepare'], true), 'Statut non terminal d’une commande en retard');
}

echo "PASS: compteur, chiffre d’affaires et graphique concordent avec la liste filtrée par période." . PHP_EOL;
