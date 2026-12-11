<?php

declare(strict_types=1);

require_once dirname(__DIR__) . '/app/models/Database.php';
require_once dirname(__DIR__) . '/app/models/OrderRepository.php';

$pdo = new PDO('sqlite::memory:');
$pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
$pdo->setAttribute(PDO::ATTR_DEFAULT_FETCH_MODE, PDO::FETCH_ASSOC);
$pdo->exec('PRAGMA foreign_keys = ON');
$pdo->exec(file_get_contents(dirname(__DIR__) . '/database/schema.sql'));
Database::setConnection($pdo);

$pdo->exec(
    "INSERT INTO users (email, password_hash, role)
     VALUES ('seller@example.test', 'test-hash', 'admin')"
);
$userId = (int) $pdo->lastInsertId();
$pdo->exec("INSERT INTO customers (first_name, last_name) VALUES ('Test', 'Customer')");
$customerId = (int) $pdo->lastInsertId();
$pdo->exec("INSERT INTO categories (name) VALUES ('Test category')");
$categoryId = (int) $pdo->lastInsertId();
$product = $pdo->prepare(
    'INSERT INTO products (category_id, name, price_ariary, stock)
     VALUES (:category_id, :name, 1000, 3)'
);
$product->execute(['category_id' => $categoryId, 'name' => 'Test product']);
$productId = (int) $pdo->lastInsertId();

$_SESSION['user_id'] = $userId;
$_SESSION['role'] = 'admin';
$repository = new OrderRepository($pdo);
$token = bin2hex(random_bytes(32));
$items = [['product_id' => $productId, 'quantity' => 1]];
$orderId = $repository->create($customerId, $userId, $items, $token);
$retriedOrderId = $repository->create($customerId, $userId, $items, $token);

if ($retriedOrderId !== $orderId ||
    (int) $pdo->query('SELECT COUNT(*) FROM orders')->fetchColumn() !== 1 ||
    (int) $pdo->query('SELECT stock FROM products WHERE id = ' . $productId)->fetchColumn() !== 2) {
    throw new RuntimeException('La réémission du formulaire a créé un doublon ou décrémenté le stock deux fois.');
}

$repository->updateStatus($orderId, 'confirme', 'non_paye', $userId);
$history = $repository->statusHistory($orderId);
if (array_column($history, 'status') !== ['en_attente', 'confirme']) {
    throw new RuntimeException('L’historique des statuts ne reflète pas les changements attendus.');
}

echo "PASS: nouvel essai idempotent et historique de statut conservé." . PHP_EOL;
