<?php

declare(strict_types=1);

require_once dirname(__DIR__) . '/app/models/CustomerRepository.php';
require_once dirname(__DIR__) . '/app/models/CatalogRepository.php';
require_once dirname(__DIR__) . '/app/models/TrashRepository.php';

function expectTrash(bool $condition, string $message): void
{
    if (!$condition) {
        throw new RuntimeException($message);
    }
}

$pdo = new PDO('sqlite::memory:');
$pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
$pdo->setAttribute(PDO::ATTR_DEFAULT_FETCH_MODE, PDO::FETCH_ASSOC);
$pdo->exec('PRAGMA foreign_keys = ON');
$pdo->exec(file_get_contents(dirname(__DIR__) . '/database/schema.sql'));

$customers = new CustomerRepository($pdo);
$catalog = new CatalogRepository($pdo);
$trash = new TrashRepository($pdo);
$customerId = $customers->create([
    'first_name' => 'Corbeille',
    'last_name' => 'Test',
    'email' => '',
    'phone' => '',
    'address' => '',
]);
expectTrash($customers->softDelete($customerId), 'La cliente devrait être mise à la corbeille.');
expectTrash($trash->restore('customer', $customerId), 'La cliente devrait pouvoir être restaurée.');
expectTrash($customers->find($customerId) !== null, 'La cliente restaurée devrait réapparaître.');

$linkedCustomerId = $customers->create([
    'first_name' => 'Liée',
    'last_name' => 'Test',
    'email' => '',
    'phone' => '',
    'address' => '',
]);
$linkedUser = $pdo->prepare(
    "INSERT INTO users (email, password_hash, role, customer_id)
     VALUES ('linked-customer@example.test', 'test-hash', 'cliente', :customer_id)"
);
$linkedUser->execute(['customer_id' => $linkedCustomerId]);
expectTrash(!$customers->softDelete($linkedCustomerId), 'Une cliente liée à un compte ne doit pas être masquée.');

$categoryId = $catalog->saveCategory(null, 'Catégorie corbeille', '');
$productId = $catalog->saveProduct(null, [
    'category_id' => $categoryId,
    'name' => 'Sac corbeille',
    'description' => '',
    'image_path' => null,
    'price_ariary' => 1000,
    'stock' => 2,
]);
expectTrash($catalog->deactivateCategory($categoryId), 'La catégorie devrait être mise à la corbeille.');
expectTrash(!$trash->restore('product', $productId), 'Un sac ne se restaure pas avant sa catégorie.');
expectTrash($trash->restore('category', $categoryId), 'La catégorie devrait pouvoir être restaurée.');
expectTrash($catalog->product($productId) === null, 'La catégorie restaurée ne restaure pas automatiquement ses sacs.');
expectTrash($trash->restore('product', $productId), 'Le sac devrait ensuite pouvoir être restauré seul.');
expectTrash($catalog->product($productId) !== null, 'Le sac restauré devrait réapparaître.');
expectTrash($trash->permanentlyDelete('category', $categoryId) === 'not_found', 'La catégorie active ne doit pas être vidée depuis la corbeille.');

echo "PASS: restauration individuelle et suppression définitive contrôlée." . PHP_EOL;
