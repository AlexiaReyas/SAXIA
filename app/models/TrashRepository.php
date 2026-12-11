<?php

declare(strict_types=1);

require_once __DIR__ . '/CustomerRepository.php';
require_once __DIR__ . '/CatalogRepository.php';
require_once __DIR__ . '/AuditLogger.php';

final class TrashRepository
{
    private PDO $pdo;

    public function __construct(?PDO $pdo = null)
    {
        $this->pdo = $pdo ?? Database::connection();
    }

    public function items(): array
    {
        $customers = $this->pdo->query(
            "SELECT 'customer' AS type, id, first_name || ' ' || last_name AS label, deleted_at
             FROM customers WHERE deleted_at IS NOT NULL"
        )->fetchAll();
        $products = $this->pdo->query(
            "SELECT 'product' AS type, id, name AS label, deleted_at
             FROM products WHERE deleted_at IS NOT NULL"
        )->fetchAll();
        $categories = $this->pdo->query(
            "SELECT 'category' AS type, id, name AS label, deleted_at
             FROM categories WHERE deleted_at IS NOT NULL"
        )->fetchAll();
        $items = array_merge($customers, $products, $categories);
        usort($items, static function (array $left, array $right): int {
            return [$right['deleted_at'], $right['id']] <=> [$left['deleted_at'], $left['id']];
        });
        return $items;
    }

    public function item(string $type, int $id): ?array
    {
        $queries = [
            'customer' => 'SELECT id, deleted_at FROM customers WHERE id = :id AND deleted_at IS NOT NULL',
            'product' => 'SELECT id, deleted_at, image_path FROM products WHERE id = :id AND deleted_at IS NOT NULL',
            'category' => 'SELECT id, deleted_at FROM categories WHERE id = :id AND deleted_at IS NOT NULL',
        ];
        if (!isset($queries[$type])) {
            return null;
        }

        $statement = $this->pdo->prepare($queries[$type]);
        $statement->execute(['id' => $id]);
        $item = $statement->fetch();
        return $item === false ? null : $item;
    }

    public function restore(string $type, int $id): string
    {
        $repository = match ($type) {
            'customer' => new CustomerRepository($this->pdo),
            'product', 'category' => new CatalogRepository($this->pdo),
            default => null,
        };
        if ($repository === null) {
            return 'not_found';
        }

        $result = match ($type) {
            'customer' => $repository->restore($id) ? 'restored' : 'not_found',
            'product' => $repository->restoreProduct($id),
            'category' => $repository->restoreCategory($id) ? 'restored' : 'not_found',
        };
        if ($result === 'restored') {
            AuditLogger::record($type . '.restored', $type, $id);
        }
        return $result;
    }

    public function permanentlyDelete(string $type, int $id): string
    {
        $result = match ($type) {
            'customer' => (new CustomerRepository($this->pdo))->permanentlyDelete($id),
            'product' => (new CatalogRepository($this->pdo))->permanentlyDeleteProduct($id),
            'category' => (new CatalogRepository($this->pdo))->permanentlyDeleteCategory($id),
            default => 'not_found',
        };
        if ($result === 'deleted') {
            AuditLogger::record($type . '.permanently_deleted', $type, $id);
        }
        return $result;
    }
}
