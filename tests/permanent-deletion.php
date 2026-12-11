<?php

declare(strict_types=1);

require_once dirname(__DIR__) . '/app/models/CustomerRepository.php';
require_once dirname(__DIR__) . '/app/models/CatalogRepository.php';

function expectDeletionResult(string $expected, string $actual, string $label): void
{
    if ($expected !== $actual) {
        throw new RuntimeException($label . ': attendu ' . $expected . ', obtenu ' . $actual);
    }
}

$pdo = new PDO('sqlite::memory:');
$pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
$pdo->setAttribute(PDO::ATTR_DEFAULT_FETCH_MODE, PDO::FETCH_ASSOC);
$pdo->exec('PRAGMA foreign_keys = ON');
$pdo->exec(file_get_contents(dirname(__DIR__) . '/database/schema.sql'));

$customers = new CustomerRepository($pdo);
$catalog = new CatalogRepository($pdo);

$freeCustomerId = $customers->create([
    'first_name' => 'Libre',
    'last_name' => 'Test',
    'email' => '',
    'phone' => '',
    'address' => '',
]);
$customers->softDelete($freeCustomerId);
expectDeletionResult('deleted', $customers->permanentlyDelete($freeCustomerId), 'Suppression cliente sans dépendance');
expectDeletionResult('not_found', $customers->permanentlyDelete($freeCustomerId), 'Cliente inexistante');

$customerWithOrderId = $customers->create([
    'first_name' => 'Commande',
    'last_name' => 'Test',
    'email' => '',
    'phone' => '',
    'address' => '',
]);
$order = $pdo->prepare('INSERT INTO orders (customer_id) VALUES (:customer_id)');
$order->execute(['customer_id' => $customerWithOrderId]);
$customers->softDelete($customerWithOrderId);
expectDeletionResult('in_use', $customers->permanentlyDelete($customerWithOrderId), 'Cliente avec commande');

$customerWithAccountId = $customers->create([
    'first_name' => 'Compte',
    'last_name' => 'Test',
    'email' => '',
    'phone' => '',
    'address' => '',
]);
$user = $pdo->prepare(
    "INSERT INTO users (email, password_hash, role, customer_id)
     VALUES (:email, :password_hash, 'cliente', :customer_id)"
);
$user->execute([
    'email' => 'account@example.test',
    'password_hash' => password_hash('temporary-test-password', PASSWORD_DEFAULT),
    'customer_id' => $customerWithAccountId,
]);
$customers->softDelete($customerWithAccountId);
expectDeletionResult('in_use', $customers->permanentlyDelete($customerWithAccountId), 'Cliente avec compte');

$freeCategoryId = $catalog->saveCategory(null, 'Catégorie libre', '');
$catalog->deactivateCategory($freeCategoryId);
expectDeletionResult('deleted', $catalog->permanentlyDeleteCategory($freeCategoryId), 'Catégorie sans sac');

$usedCategoryId = $catalog->saveCategory(null, 'Catégorie utilisée', '');
$productId = $catalog->saveProduct(null, [
    'category_id' => $usedCategoryId,
    'name' => 'Sac lié',
    'description' => '',
    'image_path' => null,
    'price_ariary' => 1000,
    'stock' => 2,
]);
$catalog->deactivateCategory($usedCategoryId);
expectDeletionResult('in_use', $catalog->permanentlyDeleteCategory($usedCategoryId), 'Catégorie avec sac');

$catalog->restoreCategory($usedCategoryId);
$freeProductId = $catalog->saveProduct(null, [
    'category_id' => $usedCategoryId,
    'name' => 'Sac libre',
    'description' => '',
    'image_path' => null,
    'price_ariary' => 2000,
    'stock' => 1,
]);
$catalog->deactivateProduct($freeProductId);
expectDeletionResult('deleted', $catalog->permanentlyDeleteProduct($freeProductId), 'Sac sans commande');

$orderForLine = $pdo->prepare('INSERT INTO orders (customer_id) VALUES (:customer_id)');
$orderForLine->execute(['customer_id' => $customerWithOrderId]);
$orderLine = $pdo->prepare(
    'INSERT INTO order_lines (order_id, product_id, quantity, unit_price_ariary)
     VALUES (:order_id, :product_id, 1, 1000)'
);
$orderLine->execute([
    'order_id' => (int) $pdo->lastInsertId(),
    'product_id' => $productId,
]);
$catalog->deactivateProduct($productId);
expectDeletionResult('in_use', $catalog->permanentlyDeleteProduct($productId), 'Sac présent dans une commande');

echo "PASS: suppressions définitives autorisées uniquement sans dépendances." . PHP_EOL;
