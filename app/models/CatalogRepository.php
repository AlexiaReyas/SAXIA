<?php

declare(strict_types=1);

require_once __DIR__ . '/Database.php';

final class CatalogRepository
{
    private PDO $pdo;

    public function __construct(?PDO $pdo = null)
    {
        $this->pdo = $pdo ?? Database::connection();
    }

    public function categories(string $search, int $limit = 10, int $offset = 0): array
    {
        $statement = $this->pdo->prepare(
            'SELECT c.*, COUNT(p.id) AS product_count
             FROM categories c LEFT JOIN products p ON p.category_id = c.id AND p.deleted_at IS NULL
             WHERE c.deleted_at IS NULL AND (:search = "" OR c.name LIKE :term OR c.description LIKE :term)
             GROUP BY c.id ORDER BY c.name LIMIT :limit OFFSET :offset'
        );
        $statement->bindValue('search', $search);
        $statement->bindValue('term', '%' . $search . '%');
        $statement->bindValue('limit', $limit, PDO::PARAM_INT);
        $statement->bindValue('offset', $offset, PDO::PARAM_INT);
        $statement->execute();
        return $statement->fetchAll();
    }

    public function countCategories(string $search): int
    {
        $statement = $this->pdo->prepare(
            'SELECT COUNT(*) FROM categories
             WHERE deleted_at IS NULL AND (:search = "" OR name LIKE :term OR description LIKE :term)'
        );
        $statement->execute(['search' => $search, 'term' => '%' . $search . '%']);
        return (int) $statement->fetchColumn();
    }

    public function category(int $id): ?array
    {
        $statement = $this->pdo->prepare('SELECT * FROM categories WHERE id = :id AND deleted_at IS NULL');
        $statement->execute(['id' => $id]);
        $row = $statement->fetch();
        return $row === false ? null : $row;
    }

    public function saveCategory(?int $id, string $name, string $description): int
    {
        if ($id === null) {
            $statement = $this->pdo->prepare(
                'INSERT INTO categories (name, description) VALUES (:name, :description)'
            );
            $statement->execute(['name' => $name, 'description' => $description ?: null]);
            return (int) $this->pdo->lastInsertId();
        }
        $statement = $this->pdo->prepare(
            'UPDATE categories SET name = :name, description = :description, updated_at = CURRENT_TIMESTAMP
             WHERE id = :id AND deleted_at IS NULL'
        );
        $statement->execute(['id' => $id, 'name' => $name, 'description' => $description ?: null]);
        return $statement->rowCount();
    }

    public function deactivateCategory(int $id): bool
    {
        $this->pdo->beginTransaction();
        try {
            $statement = $this->pdo->prepare(
                'UPDATE categories SET is_active = 0, deleted_at = CURRENT_TIMESTAMP, updated_at = CURRENT_TIMESTAMP
                 WHERE id = :id AND deleted_at IS NULL'
            );
            $statement->execute(['id' => $id]);
            if ($statement->rowCount() === 0) {
                $this->pdo->rollBack();
                return false;
            }
            $products = $this->pdo->prepare(
                'UPDATE products SET is_active = 0, deleted_at = CURRENT_TIMESTAMP, updated_at = CURRENT_TIMESTAMP
                 WHERE category_id = :id AND deleted_at IS NULL'
            );
            $products->execute(['id' => $id]);
            $this->pdo->commit();
            return true;
        } catch (Throwable $exception) {
            if ($this->pdo->inTransaction()) {
                $this->pdo->rollBack();
            }
            throw $exception;
        }
    }

    public function permanentlyDeleteCategory(int $id): string
    {
        $statement = $this->pdo->prepare(
            'DELETE FROM categories
             WHERE id = :id AND deleted_at IS NOT NULL
               AND NOT EXISTS (SELECT 1 FROM products WHERE category_id = categories.id)'
        );
        $statement->execute(['id' => $id]);
        if ($statement->rowCount() > 0) {
            return 'deleted';
        }

        $exists = $this->pdo->prepare('SELECT deleted_at FROM categories WHERE id = :id');
        $exists->execute(['id' => $id]);
        $deletedAt = $exists->fetchColumn();
        return $deletedAt === false ? 'not_found' : ($deletedAt === null ? 'not_trashed' : 'in_use');
    }

    public function restoreCategory(int $id): bool
    {
        $statement = $this->pdo->prepare(
            'UPDATE categories
             SET deleted_at = NULL, is_active = 1, updated_at = CURRENT_TIMESTAMP
             WHERE id = :id AND deleted_at IS NOT NULL'
        );
        $statement->execute(['id' => $id]);
        return $statement->rowCount() === 1;
    }

    public function activeCategories(): array
    {
        return $this->pdo->query(
            'SELECT id, name FROM categories WHERE is_active = 1 AND deleted_at IS NULL ORDER BY name'
        )->fetchAll();
    }

    public function publicProducts(string $search, ?int $categoryId, int $limit, int $offset): array
    {
        $statement = $this->pdo->prepare(
            'SELECT p.id, p.name, p.description, p.image_path, p.price_ariary, p.stock, c.name AS category_name
             FROM products p JOIN categories c ON c.id = p.category_id
             WHERE p.is_active = 1 AND p.deleted_at IS NULL AND p.stock > 0
               AND c.is_active = 1 AND c.deleted_at IS NULL
               AND (:search = "" OR p.name LIKE :term OR p.description LIKE :term)
               AND (:category_id IS NULL OR p.category_id = :category_id)
             ORDER BY p.name LIMIT :limit OFFSET :offset'
        );
        $statement->bindValue('search', $search);
        $statement->bindValue('term', '%' . $search . '%');
        $statement->bindValue('category_id', $categoryId, $categoryId === null ? PDO::PARAM_NULL : PDO::PARAM_INT);
        $statement->bindValue('limit', $limit, PDO::PARAM_INT);
        $statement->bindValue('offset', $offset, PDO::PARAM_INT);
        $statement->execute();
        return $statement->fetchAll();
    }

    public function countPublicProducts(string $search, ?int $categoryId): int
    {
        $statement = $this->pdo->prepare(
            'SELECT COUNT(*) FROM products p JOIN categories c ON c.id = p.category_id
             WHERE p.is_active = 1 AND p.deleted_at IS NULL AND p.stock > 0
               AND c.is_active = 1 AND c.deleted_at IS NULL
               AND (:search = "" OR p.name LIKE :term OR p.description LIKE :term)
               AND (:category_id IS NULL OR p.category_id = :category_id)'
        );
        $statement->execute([
            'search' => $search,
            'term' => '%' . $search . '%',
            'category_id' => $categoryId,
        ]);
        return (int) $statement->fetchColumn();
    }

    public function publicProduct(int $id): ?array
    {
        $statement = $this->pdo->prepare(
            'SELECT p.id, p.name, p.description, p.image_path, p.price_ariary, p.stock, c.name AS category_name
             FROM products p JOIN categories c ON c.id = p.category_id
             WHERE p.id = :id AND p.is_active = 1 AND p.deleted_at IS NULL AND p.stock > 0
               AND c.is_active = 1 AND c.deleted_at IS NULL'
        );
        $statement->execute(['id' => $id]);
        $product = $statement->fetch();
        return $product === false ? null : $product;
    }

    public function products(
        string $search,
        ?int $categoryId,
        string $stockFilter,
        string $sort,
        string $direction,
        int $limit,
        int $offset
    ): array
    {
        $allowedSorts = [
            'name' => 'p.name',
            'category' => 'c.name',
            'price' => 'p.price_ariary',
            'stock' => 'p.stock',
        ];
        $orderBy = $allowedSorts[$sort] ?? $allowedSorts['name'];
        $direction = strtolower($direction) === 'desc' ? 'DESC' : 'ASC';
        $sql = 'SELECT p.*, c.name AS category_name FROM products p
                JOIN categories c ON c.id = p.category_id
                WHERE p.deleted_at IS NULL AND c.deleted_at IS NULL
                  AND (:search = "" OR p.name LIKE :term OR p.description LIKE :term)
                  AND (:category_id IS NULL OR p.category_id = :category_id)
                  AND (:stock_filter = "" OR (:stock_filter = "low" AND p.stock <= 5) OR (:stock_filter = "available" AND p.stock > 0) OR (:stock_filter = "empty" AND p.stock = 0))
                ORDER BY ' . $orderBy . ' ' . $direction . ', p.id ASC LIMIT :limit OFFSET :offset';
        $statement = $this->pdo->prepare($sql);
        $statement->bindValue('search', $search);
        $statement->bindValue('term', '%' . $search . '%');
        $statement->bindValue('category_id', $categoryId, $categoryId === null ? PDO::PARAM_NULL : PDO::PARAM_INT);
        $statement->bindValue('stock_filter', $stockFilter);
        $statement->bindValue('limit', $limit, PDO::PARAM_INT);
        $statement->bindValue('offset', $offset, PDO::PARAM_INT);
        $statement->execute();
        return $statement->fetchAll();
    }

    public function countProducts(string $search, ?int $categoryId, string $stockFilter): int
    {
        $sql = 'SELECT COUNT(*) FROM products p JOIN categories c ON c.id = p.category_id
                WHERE p.deleted_at IS NULL AND c.deleted_at IS NULL
                  AND (:search = "" OR p.name LIKE :term OR p.description LIKE :term)
                  AND (:category_id IS NULL OR p.category_id = :category_id)
                  AND (:stock_filter = "" OR (:stock_filter = "low" AND p.stock <= 5) OR (:stock_filter = "available" AND p.stock > 0) OR (:stock_filter = "empty" AND p.stock = 0))';
        $statement = $this->pdo->prepare($sql);
        $statement->execute([
            'search' => $search,
            'term' => '%' . $search . '%',
            'category_id' => $categoryId,
            'stock_filter' => $stockFilter,
        ]);
        return (int) $statement->fetchColumn();
    }

    public function product(int $id): ?array
    {
        $statement = $this->pdo->prepare(
            'SELECT p.*, c.name AS category_name FROM products p
             JOIN categories c ON c.id = p.category_id
             WHERE p.id = :id AND p.deleted_at IS NULL AND c.deleted_at IS NULL'
        );
        $statement->execute(['id' => $id]);
        $row = $statement->fetch();
        return $row === false ? null : $row;
    }

    public function saveProduct(?int $id, array $data): int
    {
        if ($id === null) {
            $statement = $this->pdo->prepare(
                'INSERT INTO products (category_id, name, description, image_path, price_ariary, stock)
                 VALUES (:category_id, :name, :description, :image_path, :price_ariary, :stock)'
            );
            $statement->execute($data);
            return (int) $this->pdo->lastInsertId();
        }
        $statement = $this->pdo->prepare(
            'UPDATE products SET category_id = :category_id, name = :name, description = :description,
                 image_path = COALESCE(:image_path, image_path), price_ariary = :price_ariary,
                 stock = :stock, updated_at = CURRENT_TIMESTAMP
             WHERE id = :id AND deleted_at IS NULL'
        );
        $statement->execute($data + ['id' => $id]);
        return $statement->rowCount();
    }

    public function deactivateProduct(int $id): bool
    {
        $statement = $this->pdo->prepare(
            'UPDATE products SET is_active = 0, deleted_at = CURRENT_TIMESTAMP, updated_at = CURRENT_TIMESTAMP
             WHERE id = :id AND deleted_at IS NULL'
        );
        $statement->execute(['id' => $id]);
        return $statement->rowCount() > 0;
    }

    public function permanentlyDeleteProduct(int $id): string
    {
        $statement = $this->pdo->prepare(
            'DELETE FROM products
             WHERE id = :id AND deleted_at IS NOT NULL
               AND NOT EXISTS (SELECT 1 FROM order_lines WHERE product_id = products.id)'
        );
        $statement->execute(['id' => $id]);
        if ($statement->rowCount() > 0) {
            return 'deleted';
        }

        $exists = $this->pdo->prepare('SELECT deleted_at FROM products WHERE id = :id');
        $exists->execute(['id' => $id]);
        $deletedAt = $exists->fetchColumn();
        return $deletedAt === false ? 'not_found' : ($deletedAt === null ? 'not_trashed' : 'in_use');
    }

    public function restoreProduct(int $id): string
    {
        $statement = $this->pdo->prepare(
            'UPDATE products
             SET deleted_at = NULL, is_active = 1, updated_at = CURRENT_TIMESTAMP
             WHERE id = :id AND deleted_at IS NOT NULL
               AND EXISTS (
                    SELECT 1 FROM categories
                    WHERE categories.id = products.category_id
                      AND categories.deleted_at IS NULL AND categories.is_active = 1
               )'
        );
        $statement->execute(['id' => $id]);
        if ($statement->rowCount() === 1) {
            return 'restored';
        }
        $exists = $this->pdo->prepare('SELECT deleted_at FROM products WHERE id = :id');
        $exists->execute(['id' => $id]);
        $deletedAt = $exists->fetchColumn();
        return $deletedAt === false ? 'not_found' : ($deletedAt === null ? 'not_trashed' : 'blocked');
    }
}
