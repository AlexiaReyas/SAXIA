<?php

declare(strict_types=1);

require_once __DIR__ . '/Database.php';
require_once __DIR__ . '/IdempotencyGuard.php';

final class CustomerRepository
{
    private PDO $pdo;

    public function __construct(?PDO $pdo = null)
    {
        $this->pdo = $pdo ?? Database::connection();
    }

    public function count(string $search = ''): int
    {
        $where = 'deleted_at IS NULL';
        $parameters = [];

        if ($search !== '') {
            $where .= ' AND (first_name LIKE :search OR last_name LIKE :search OR email LIKE :search OR phone LIKE :search)';
            $parameters['search'] = '%' . $search . '%';
        }

        $statement = $this->pdo->prepare("SELECT COUNT(*) FROM customers WHERE {$where}");
        $statement->execute($parameters);
        return (int) $statement->fetchColumn();
    }

    public function paginate(string $search, string $sort, string $direction, int $page, int $perPage): array
    {
        $allowedSorts = [
            'name' => 'last_name',
            'email' => 'email',
            'phone' => 'phone',
            'created' => 'created_at',
        ];
        $column = $allowedSorts[$sort] ?? $allowedSorts['name'];
        $direction = strtolower($direction) === 'desc' ? 'DESC' : 'ASC';
        $orderBy = $sort === 'name'
            ? "last_name {$direction}, first_name {$direction}"
            : "{$column} {$direction}";
        $offset = ($page - 1) * $perPage;
        $parameters = [];
        $where = 'deleted_at IS NULL';

        if ($search !== '') {
            $where .= ' AND (first_name LIKE :search OR last_name LIKE :search OR email LIKE :search OR phone LIKE :search)';
            $parameters['search'] = '%' . $search . '%';
        }

        $statement = $this->pdo->prepare(
            "SELECT * FROM customers WHERE {$where} ORDER BY {$orderBy}, id ASC LIMIT :limit OFFSET :offset"
        );
        foreach ($parameters as $name => $value) {
            $statement->bindValue($name, $value);
        }
        $statement->bindValue('limit', $perPage, PDO::PARAM_INT);
        $statement->bindValue('offset', $offset, PDO::PARAM_INT);
        $statement->execute();

        return $statement->fetchAll();
    }

    public function find(int $id): ?array
    {
        $statement = $this->pdo->prepare(
            'SELECT * FROM customers WHERE id = :id AND deleted_at IS NULL'
        );
        $statement->execute(['id' => $id]);
        $customer = $statement->fetch();
        return $customer === false ? null : $customer;
    }

    public function findWithOrders(int $id): ?array
    {
        $statement = $this->pdo->prepare(
            'SELECT c.id, c.first_name, c.last_name, c.email, c.phone, c.address,
                    c.is_active, c.created_at, c.updated_at, c.deleted_at,
                    o.id AS order_id, o.status AS order_status,
                    o.payment_status AS order_payment_status,
                    o.total_ariary AS order_total_ariary, o.created_at AS order_created_at
             FROM customers c
             LEFT JOIN orders o ON o.customer_id = c.id AND o.deleted_at IS NULL
             WHERE c.id = :id AND c.deleted_at IS NULL
             ORDER BY o.created_at DESC, o.id DESC'
        );
        $statement->execute(['id' => $id]);
        $rows = $statement->fetchAll();
        if ($rows === []) {
            return null;
        }

        $customer = array_intersect_key($rows[0], array_flip([
            'id', 'first_name', 'last_name', 'email', 'phone', 'address',
            'is_active', 'created_at', 'updated_at', 'deleted_at',
        ]));
        $orders = [];
        foreach ($rows as $row) {
            if ($row['order_id'] !== null) {
                $orders[] = [
                    'id' => (int) $row['order_id'],
                    'status' => $row['order_status'],
                    'payment_status' => $row['order_payment_status'],
                    'total_ariary' => (int) $row['order_total_ariary'],
                    'created_at' => $row['order_created_at'],
                ];
            }
        }

        return ['customer' => $customer, 'orders' => $orders];
    }

    public function create(array $data, ?string $requestKey = null, ?string $actorKey = null): int
    {
        $actorKey = $actorKey ?? 'internal';
        if ($requestKey !== null) {
            $this->pdo->beginTransaction();
        }
        try {
            if ($requestKey !== null) {
                $existingId = IdempotencyGuard::claim($this->pdo, $actorKey, 'customer.create', $requestKey);
                if ($existingId !== null) {
                    $this->pdo->rollBack();
                    return $existingId;
                }
            }

            $statement = $this->pdo->prepare(
                'INSERT INTO customers (first_name, last_name, email, phone, address)
                 VALUES (:first_name, :last_name, :email, :phone, :address)'
            );
            $statement->execute([
                'first_name' => $data['first_name'],
                'last_name' => $data['last_name'],
                'email' => $data['email'] ?: null,
                'phone' => $data['phone'] ?: null,
                'address' => $data['address'] ?: null,
            ]);
            $customerId = (int) $this->pdo->lastInsertId();
            if ($requestKey !== null) {
                IdempotencyGuard::complete($this->pdo, $actorKey, 'customer.create', $requestKey, $customerId);
                $this->pdo->commit();
            }
            return $customerId;
        } catch (Throwable $exception) {
            if ($requestKey !== null && $this->pdo->inTransaction()) {
                $this->pdo->rollBack();
            }
            throw $exception;
        }
    }

    public function update(int $id, array $data): bool
    {
        $statement = $this->pdo->prepare(
            'UPDATE customers
             SET first_name = :first_name, last_name = :last_name, email = :email,
                 phone = :phone, address = :address, updated_at = CURRENT_TIMESTAMP
             WHERE id = :id AND deleted_at IS NULL'
        );
        $statement->execute([
            'id' => $id,
            'first_name' => $data['first_name'],
            'last_name' => $data['last_name'],
            'email' => $data['email'] ?: null,
            'phone' => $data['phone'] ?: null,
            'address' => $data['address'] ?: null,
        ]);
        return $statement->rowCount() > 0;
    }

    public function softDelete(int $id): bool
    {
        $statement = $this->pdo->prepare(
            "UPDATE customers
             SET deleted_at = CURRENT_TIMESTAMP, is_active = 0, updated_at = CURRENT_TIMESTAMP
             WHERE id = :id AND deleted_at IS NULL"
        );
        $statement->execute(['id' => $id]);
        return $statement->rowCount() > 0;
    }

    public function permanentlyDelete(int $id): string
    {
        $statement = $this->pdo->prepare(
            'DELETE FROM customers
             WHERE id = :id AND deleted_at IS NOT NULL
               AND NOT EXISTS (SELECT 1 FROM orders WHERE customer_id = customers.id)
               AND NOT EXISTS (SELECT 1 FROM users WHERE customer_id = customers.id)'
        );
        $statement->execute(['id' => $id]);
        if ($statement->rowCount() > 0) {
            return 'deleted';
        }

        $exists = $this->pdo->prepare('SELECT deleted_at FROM customers WHERE id = :id');
        $exists->execute(['id' => $id]);
        $deletedAt = $exists->fetchColumn();
        return $deletedAt === false ? 'not_found' : ($deletedAt === null ? 'not_trashed' : 'in_use');
    }

    public function restore(int $id): bool
    {
        $statement = $this->pdo->prepare(
            'UPDATE customers
             SET deleted_at = NULL, is_active = 1, updated_at = CURRENT_TIMESTAMP
             WHERE id = :id AND deleted_at IS NOT NULL'
        );
        $statement->execute(['id' => $id]);
        return $statement->rowCount() === 1;
    }

    public function emailExists(string $email, ?int $exceptId = null): bool
    {
        $sql = 'SELECT COUNT(*) FROM customers WHERE email = :email AND deleted_at IS NULL';
        $parameters = ['email' => $email];
        if ($exceptId !== null) {
            $sql .= ' AND id != :id';
            $parameters['id'] = $exceptId;
        }
        $statement = $this->pdo->prepare($sql);
        $statement->execute($parameters);
        return (int) $statement->fetchColumn() > 0;
    }
}
