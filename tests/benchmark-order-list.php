<?php

declare(strict_types=1);

require_once dirname(__DIR__) . '/app/models/OrderRepository.php';

$pdo = new PDO('sqlite::memory:');
$pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
$pdo->setAttribute(PDO::ATTR_DEFAULT_FETCH_MODE, PDO::FETCH_ASSOC);
$pdo->exec('PRAGMA foreign_keys = ON');
$pdo->exec(file_get_contents(dirname(__DIR__) . '/database/schema.sql'));

$customer = $pdo->prepare(
    'INSERT INTO customers (first_name, last_name) VALUES (:first_name, :last_name)'
);
$customer->execute(['first_name' => 'Cliente', 'last_name' => 'Synthétique']);
$customerId = (int) $pdo->lastInsertId();

$pdo->beginTransaction();
$insertOrder = $pdo->prepare(
    'INSERT INTO orders (customer_id, status, created_at)
     VALUES (:customer_id, :status, :created_at)'
);
for ($index = 0; $index < 10000; $index++) {
    $month = ($index % 12) + 1;
    $day = (($index % 28) + 1);
    $insertOrder->execute([
        'customer_id' => $customerId,
        'status' => $index % 3 === 0 ? 'en_attente' : 'confirme',
        'created_at' => sprintf('2026-%02d-%02d 12:00:00', $month, $day),
    ]);
}
$pdo->commit();

$repository = new OrderRepository($pdo);
$runQueries = static function () use ($repository): array {
    $count = $repository->count('', 'en_attente', null, '2026-01-01', '2026-12-31');
    $orders = $repository->paginate(
        '',
        'en_attente',
        10,
        0,
        null,
        '2026-01-01',
        '2026-12-31',
        null,
        'date',
        'desc'
    );
    return [$count, count($orders)];
};

$expected = [3334, 10];
if ($runQueries() !== $expected) {
    throw new RuntimeException('Le jeu de benchmark ne retourne pas les résultats attendus.');
}

$durations = [];
for ($run = 0; $run < 5; $run++) {
    $startedAt = hrtime(true);
    $runQueries();
    $durations[] = (hrtime(true) - $startedAt) / 1_000_000;
}
sort($durations);

echo 'Commandes synthétiques : 10 000; lignes filtrées : ' . $expected[0]
    . '; taille de page : ' . $expected[1]
    . '; temps médian de COUNT + page : ' . number_format($durations[2], 2, '.', '')
    . ' ms (5 mesures, SQLite en mémoire).' . PHP_EOL;
