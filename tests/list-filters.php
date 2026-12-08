<?php

declare(strict_types=1);

require_once dirname(__DIR__) . '/app/models/CustomerRepository.php';
require_once dirname(__DIR__) . '/app/models/CatalogRepository.php';
require_once dirname(__DIR__) . '/app/models/OrderRepository.php';

function expectSameValue(mixed $expected, mixed $actual, string $label): void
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
        WHEN 2 THEN '2026-06-30 23:59:59'
        WHEN 3 THEN '2026-07-01 00:00:00'
    END"
);

$customers = new CustomerRepository($pdo);
$catalog = new CatalogRepository($pdo);
$orders = new OrderRepository($pdo);

$customerNames = array_map(
    static fn (array $customer): string => $customer['last_name'],
    $customers->paginate('', 'name', 'asc', 1, 10)
);
expectSameValue(['Rabe', 'Rakoto', 'Razan'], $customerNames, 'Tri des clientes');

$productsByPrice = $catalog->products('', null, '', 'price', 'desc', 10, 0);
expectSameValue([4, 3, 2, 1], array_map('intval', array_column($productsByPrice, 'id')), 'Tri des sacs par prix');
$mainCategoryProducts = $catalog->products('', 1, 'available', 'price', 'asc', 10, 0);
expectSameValue([1, 2], array_map('intval', array_column($mainCategoryProducts, 'id')), 'Filtres catégorie et stock des sacs');

$filteredOrderCount = $orders->count('', 'en_attente', null, '2026-06-01', '2026-06-30', 2);
expectSameValue(1, $filteredOrderCount, 'Filtres statut, date inclusive et catégorie');
$filteredOrders = $orders->paginate(
    '',
    'en_attente',
    10,
    0,
    null,
    '2026-06-01',
    '2026-06-30',
    2,
    'total',
    'asc'
);
expectSameValue([2], array_map('intval', array_column($filteredOrders, 'id')), 'Pagination des commandes filtrées');
expectSameValue(1, $orders->count('Noro', 'en_attente'), 'Recherche cliente et numéro de commande');
expectSameValue(2, $orders->count('', '', 1), 'Isolation des commandes par cliente');

$ordersByTotal = $orders->paginate('', '', 10, 0, null, null, null, null, 'total', 'asc');
expectSameValue([2, 3, 1], array_map('intval', array_column($ordersByTotal, 'id')), 'Tri des commandes par total');
$safeFallback = $orders->paginate('', '', 10, 0, null, null, null, null, 'total; DROP TABLE orders', 'asc');
expectSameValue(3, count($safeFallback), 'Rejet d’une colonne de tri arbitraire');

echo "PASS: tris clientes/sacs/commandes, filtres combinés et liste blanche du tri." . PHP_EOL;
