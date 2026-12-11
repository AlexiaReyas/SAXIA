<?php

declare(strict_types=1);

require_once __DIR__ . '/Database.php';

final class TrashRepository
{
    private PDO $pdo;

    public function __construct(?PDO $pdo = null)
    {
        $this->pdo = $pdo ?? Database::connection();
    }

    public function items(): array
    {
        return $this->pdo->query(
            "SELECT 'customer' AS type, id, first_name || ' ' || last_name AS label, deleted_at
             FROM customers WHERE deleted_at IS NOT NULL
             UNION ALL
             SELECT 'product', id, name, deleted_at
             FROM products WHERE deleted_at IS NOT NULL
             UNION ALL
             SELECT 'category', id, name, deleted_at
             FROM categories WHERE deleted_at IS NOT NULL
             ORDER BY deleted_at DESC, type, id DESC"
        )->fetchAll();
    }

    public function restore(string $type, int $id): bool
    {
        $tables = [
            'customer' => ['customers', 'is_active = 1'],
            'product' => ['products', 'is_active = 1'],
            'category' => ['categories', 'is_active = 1'],
        ];
        if (!isset($tables[$type])) {
            return false;
        }

        [$table, $extraSet] = $tables[$type];
        $extraWhere = $type === 'product'
            ? ' AND EXISTS (SELECT 1 FROM categories WHERE categories.id = products.category_id AND categories.deleted_at IS NULL)'
            : '';
        $statement = $this->pdo->prepare(
            "UPDATE {$table} SET deleted_at = NULL, {$extraSet}, updated_at = CURRENT_TIMESTAMP
             WHERE id = :id AND deleted_at IS NOT NULL{$extraWhere}"
        );
        $statement->execute(['id' => $id]);
        return $statement->rowCount() > 0;
    }

    public function permanentlyDelete(string $type, int $id): string
    {
        $queries = [
            'customer' => 'DELETE FROM customers WHERE id = :id AND deleted_at IS NOT NULL
                AND NOT EXISTS (SELECT 1 FROM orders WHERE customer_id = customers.id)
                AND NOT EXISTS (SELECT 1 FROM users WHERE customer_id = customers.id)',
            'product' => 'DELETE FROM products WHERE id = :id AND deleted_at IS NOT NULL
                AND NOT EXISTS (SELECT 1 FROM order_lines WHERE product_id = products.id)',
            'category' => 'DELETE FROM categories WHERE id = :id AND deleted_at IS NOT NULL
                AND NOT EXISTS (SELECT 1 FROM products WHERE category_id = categories.id)',
        ];
        if (!isset($queries[$type])) {
            return 'not_found';
        }

        $statement = $this->pdo->prepare($queries[$type]);
        $statement->execute(['id' => $id]);
        if ($statement->rowCount() > 0) {
            return 'deleted';
        }

        $tables = ['customer' => 'customers', 'product' => 'products', 'category' => 'categories'];
        $check = $this->pdo->prepare(
            'SELECT 1 FROM ' . $tables[$type] . ' WHERE id = :id AND deleted_at IS NOT NULL'
        );
        $check->execute(['id' => $id]);
        return $check->fetchColumn() === false ? 'not_found' : 'in_use';
    }

    public function productImagePath(int $id): ?string
    {
        $statement = $this->pdo->prepare(
            'SELECT image_path FROM products WHERE id = :id AND deleted_at IS NOT NULL'
        );
        $statement->execute(['id' => $id]);
        $path = $statement->fetchColumn();
        return is_string($path) && $path !== '' ? $path : null;
    }
}
