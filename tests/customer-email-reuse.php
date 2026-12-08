<?php

declare(strict_types=1);

require_once dirname(__DIR__) . '/app/models/CustomerRepository.php';

$pdo = new PDO('sqlite::memory:');
$pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
$pdo->setAttribute(PDO::ATTR_DEFAULT_FETCH_MODE, PDO::FETCH_ASSOC);
$pdo->exec('PRAGMA foreign_keys = ON');
$pdo->exec(file_get_contents(dirname(__DIR__) . '/database/schema.sql'));

$repository = new CustomerRepository($pdo);
$customer = [
    'first_name' => 'Cliente',
    'last_name' => 'Test',
    'email' => 'reusable@example.test',
    'phone' => '',
    'address' => '',
];

$deletedCustomerId = $repository->create($customer);
if (!$repository->softDelete($deletedCustomerId) || $repository->emailExists($customer['email'])) {
    throw new RuntimeException('La cliente supprimée ou son e-mail actif n’a pas été traité correctement.');
}

$activeCustomerId = $repository->create($customer);
$activeEmailExists = $repository->emailExists($customer['email']);
if ($activeCustomerId === $deletedCustomerId || !$activeEmailExists) {
    throw new RuntimeException('L’adresse de la nouvelle cliente devrait être active.');
}

try {
    $repository->create($customer);
    throw new RuntimeException('Deux clientes actives ne doivent pas partager la même adresse e-mail.');
} catch (PDOException $exception) {
    if (!str_contains($exception->getMessage(), 'UNIQUE')) {
        throw $exception;
    }
}

echo "PASS: l’adresse e-mail est réutilisable après suppression logique, mais reste unique parmi les clientes actives."
    . PHP_EOL;
