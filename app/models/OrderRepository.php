<?php

declare(strict_types=1);

require_once __DIR__ . '/Database.php';
require_once __DIR__ . '/AuditLogger.php';

final class OrderRepository
{
    private PDO $pdo;

    public function __construct(?PDO $pdo = null)
    {
        $this->pdo = $pdo ?? Database::connection();
    }

    public function customers(): array
    {
        return $this->pdo->query(
            'SELECT id, first_name, last_name FROM customers WHERE deleted_at IS NULL AND is_active = 1 ORDER BY last_name'
        )->fetchAll();
    }

    public function products(): array
    {
        return $this->pdo->query(
            'SELECT id, name, price_ariary, stock FROM products WHERE deleted_at IS NULL AND is_active = 1 ORDER BY name'
        )->fetchAll();
    }

    public function findProduct(int $id): ?array
    {
        $statement = $this->pdo->prepare(
            'SELECT p.id, p.name, p.price_ariary, p.stock, p.image_path, c.name AS category_name
             FROM products p JOIN categories c ON c.id = p.category_id
             WHERE p.id = :id AND p.is_active = 1 AND p.deleted_at IS NULL
               AND c.is_active = 1 AND c.deleted_at IS NULL'
        );
        $statement->execute(['id' => $id]);
        $product = $statement->fetch();
        return $product === false ? null : $product;
    }

    public function cartItems(array $cart): array
    {
        if ($cart === []) {
            return [];
        }

        $placeholders = [];
        $parameters = [];
        foreach (array_keys($cart) as $index => $productId) {
            $placeholder = ':product_' . $index;
            $placeholders[] = $placeholder;
            $parameters[$placeholder] = (int) $productId;
        }
        $statement = $this->pdo->prepare(
            'SELECT p.id, p.name, p.description, p.image_path, p.price_ariary, p.stock,
                    c.name AS category_name
             FROM products p JOIN categories c ON c.id = p.category_id
             WHERE p.id IN (' . implode(', ', $placeholders) . ')
               AND p.is_active = 1 AND p.deleted_at IS NULL
               AND p.stock > 0 AND c.is_active = 1 AND c.deleted_at IS NULL
             ORDER BY p.name'
        );
        foreach ($parameters as $name => $value) {
            $statement->bindValue($name, $value, PDO::PARAM_INT);
        }
        $statement->execute();
        $items = $statement->fetchAll();
        foreach ($items as &$item) {
            $item['quantity'] = (int) ($cart[(string) $item['id']] ?? 0);
        }
        unset($item);
        return $items;
    }

    public function count(
        string $search,
        string $status,
        ?int $customerId = null,
        ?string $dateFrom = null,
        ?string $dateTo = null,
        ?int $categoryId = null,
        bool $lateOnly = false
    ): int
    {
        [$where, $parameters] = $this->orderFilters(
            $search,
            $status,
            $customerId,
            $dateFrom,
            $dateTo,
            $categoryId,
            $lateOnly
        );
        $statement = $this->pdo->prepare(
            'SELECT COUNT(*) FROM orders o JOIN customers c ON c.id = o.customer_id
             WHERE ' . $where
        );
        $statement->execute($parameters);
        return (int) $statement->fetchColumn();
    }

    public function periodMetrics(string $dateFrom, string $dateTo): array
    {
        [$where, $parameters] = $this->orderFilters('', '', null, $dateFrom, $dateTo, null);
        $statement = $this->pdo->prepare(
            'SELECT COUNT(*) AS order_count,
                    COALESCE(SUM(CASE
                        WHEN o.status != \'annule\' AND o.payment_status = \'paye\' THEN o.total_ariary
                        ELSE 0
                    END), 0) AS revenue
             FROM orders o JOIN customers c ON c.id = o.customer_id WHERE ' . $where
        );
        $statement->execute($parameters);
        $metrics = $statement->fetch();
        return [
            'order_count' => (int) $metrics['order_count'],
            'revenue' => (int) $metrics['revenue'],
        ];
    }

    public function salesByPeriod(string $dateFrom, string $dateTo, string $grain): array
    {
        $bucketExpressions = [
            'day' => 'date(o.created_at)',
            'week' => "date(o.created_at, '-' || ((CAST(strftime('%w', o.created_at) AS INTEGER) + 6) % 7) || ' days')",
            'month' => "strftime('%Y-%m', o.created_at)",
        ];
        $bucketExpression = $bucketExpressions[$grain] ?? $bucketExpressions['month'];
        [$where, $parameters] = $this->orderFilters('', '', null, $dateFrom, $dateTo, null);
        $statement = $this->pdo->prepare(
            'SELECT ' . $bucketExpression . ' AS bucket,
                    COALESCE(SUM(o.total_ariary), 0) AS revenue
             FROM orders o JOIN customers c ON c.id = o.customer_id
             WHERE ' . $where . " AND o.status != 'annule' AND o.payment_status = 'paye'
             GROUP BY bucket ORDER BY bucket"
        );
        $statement->execute($parameters);
        $sales = [];
        foreach ($statement->fetchAll() as $row) {
            $sales[$row['bucket']] = (int) $row['revenue'];
        }
        return $sales;
    }

    public function paginate(
        string $search,
        string $status,
        int $limit,
        int $offset,
        ?int $customerId = null,
        ?string $dateFrom = null,
        ?string $dateTo = null,
        ?int $categoryId = null,
        string $sort = 'date',
        string $direction = 'desc',
        bool $lateOnly = false
    ): array {
        [$where, $parameters] = $this->orderFilters(
            $search,
            $status,
            $customerId,
            $dateFrom,
            $dateTo,
            $categoryId,
            $lateOnly
        );
        $allowedSorts = [
            'number' => 'o.id',
            'date' => 'o.created_at',
            'customer' => 'c.last_name',
            'status' => 'o.status',
            'payment' => 'o.payment_status',
            'total' => 'o.total_ariary',
        ];
        $orderBy = $allowedSorts[$sort] ?? $allowedSorts['date'];
        $direction = strtolower($direction) === 'asc' ? 'ASC' : 'DESC';
        $statement = $this->pdo->prepare(
            'SELECT o.*, c.first_name, c.last_name FROM orders o
             JOIN customers c ON c.id = o.customer_id
             WHERE ' . $where . '
             ORDER BY ' . $orderBy . ' ' . $direction . ', o.id DESC
             LIMIT :limit OFFSET :offset'
        );
        foreach ($parameters as $name => $value) {
            $statement->bindValue($name, $value, is_int($value) ? PDO::PARAM_INT : PDO::PARAM_STR);
        }
        $statement->bindValue('limit', $limit, PDO::PARAM_INT);
        $statement->bindValue('offset', $offset, PDO::PARAM_INT);
        $statement->execute();
        return $statement->fetchAll();
    }

    private function orderFilters(
        string $search,
        string $status,
        ?int $customerId,
        ?string $dateFrom,
        ?string $dateTo,
        ?int $categoryId,
        bool $lateOnly = false
    ): array {
        $where = ['o.deleted_at IS NULL'];
        $parameters = [];

        if ($search !== '') {
            $where[] = '(c.first_name LIKE :term OR c.last_name LIKE :term OR CAST(o.id AS TEXT) LIKE :term)';
            $parameters['term'] = '%' . $search . '%';
        }
        if ($status !== '') {
            $where[] = 'o.status = :status';
            $parameters['status'] = $status;
        }
        if ($customerId !== null) {
            $where[] = 'o.customer_id = :customer_id';
            $parameters['customer_id'] = $customerId;
        }
        if ($dateFrom !== null) {
            $where[] = 'o.created_at >= :date_from';
            $parameters['date_from'] = $dateFrom;
        }
        if ($dateTo !== null) {
            $where[] = "o.created_at < date(:date_to, '+1 day')";
            $parameters['date_to'] = $dateTo;
        }
        if ($categoryId !== null) {
            $where[] = 'EXISTS (
                SELECT 1 FROM order_lines ol
                JOIN products p ON p.id = ol.product_id
                WHERE ol.order_id = o.id AND p.category_id = :category_id
            )';
            $parameters['category_id'] = $categoryId;
        }
        if ($lateOnly) {
            $where[] = "o.status IN ('en_attente', 'confirme', 'prepare')
                AND o.created_at <= datetime('now', '-7 days')";
        }

        return [implode(' AND ', $where), $parameters];
    }

    public function find(int $id, ?int $customerId = null): ?array
    {
        $statement = $this->pdo->prepare(
            'SELECT o.*, c.first_name, c.last_name FROM orders o
             JOIN customers c ON c.id = o.customer_id
             WHERE o.id = :id AND o.deleted_at IS NULL
               AND (:customer_id IS NULL OR o.customer_id = :customer_id)'
        );
        $statement->execute(['id' => $id, 'customer_id' => $customerId]);
        $order = $statement->fetch();
        return $order === false ? null : $order;
    }

    public function lines(int $orderId): array
    {
        $statement = $this->pdo->prepare(
            'SELECT ol.*, p.name AS product_name FROM order_lines ol
             JOIN products p ON p.id = ol.product_id WHERE ol.order_id = :order_id'
        );
        $statement->execute(['order_id' => $orderId]);
        return $statement->fetchAll();
    }

    public function create(int $customerId, int $createdBy, array $items, ?string $submissionToken = null): int
    {
        if ($submissionToken !== null && !preg_match('/\A[a-f0-9]{64}\z/', $submissionToken)) {
            throw new InvalidArgumentException('Jeton de soumission invalide.');
        }
        $this->pdo->beginTransaction();
        try {
            if ($submissionToken !== null) {
                $tokenHash = hash('sha256', $submissionToken);
                $existing = $this->pdo->prepare(
                    'SELECT actor_user_id, order_id FROM order_submission_keys WHERE token_hash = :token_hash'
                );
                $existing->execute(['token_hash' => $tokenHash]);
                $previous = $existing->fetch();
                if ($previous !== false) {
                    if ((int) $previous['actor_user_id'] !== $createdBy) {
                        throw new DomainException('Ce formulaire a déjà été utilisé par un autre compte.');
                    }
                    $this->pdo->commit();
                    return (int) $previous['order_id'];
                }
            }

            $customer = $this->pdo->prepare(
                'SELECT id FROM customers WHERE id = :id AND is_active = 1 AND deleted_at IS NULL'
            );
            $customer->execute(['id' => $customerId]);
            if ($customer->fetchColumn() === false) {
                throw new DomainException('Cliente introuvable.');
            }

            $insertOrder = $this->pdo->prepare(
                'INSERT INTO orders (customer_id, created_by) VALUES (:customer_id, :created_by)'
            );
            $insertOrder->execute(['customer_id' => $customerId, 'created_by' => $createdBy]);
            $orderId = (int) $this->pdo->lastInsertId();
            $initialStatus = $this->pdo->prepare(
                'INSERT INTO order_status_history (order_id, status, changed_by)
                 VALUES (:order_id, :status, :changed_by)'
            );
            $initialStatus->execute([
                'order_id' => $orderId,
                'status' => 'en_attente',
                'changed_by' => $createdBy,
            ]);
            $total = 0;

            $findProduct = $this->pdo->prepare(
                'SELECT id, price_ariary, stock FROM products
                 WHERE id = :id AND is_active = 1 AND deleted_at IS NULL'
            );
            $decreaseStock = $this->pdo->prepare(
                'UPDATE products SET stock = stock - :quantity, updated_at = CURRENT_TIMESTAMP
                 WHERE id = :id AND stock >= :quantity'
            );
            $insertLine = $this->pdo->prepare(
                'INSERT INTO order_lines (order_id, product_id, quantity, unit_price_ariary)
                 VALUES (:order_id, :product_id, :quantity, :unit_price_ariary)'
            );

            foreach ($items as $item) {
                $findProduct->execute(['id' => $item['product_id']]);
                $product = $findProduct->fetch();
                if ($product === false || $product['stock'] < $item['quantity']) {
                    throw new DomainException('Un produit est indisponible ou le stock est insuffisant.');
                }
                $decreaseStock->execute(['quantity' => $item['quantity'], 'id' => $item['product_id']]);
                if ($decreaseStock->rowCount() !== 1) {
                    throw new DomainException('Le stock a changé. Vérifiez la commande.');
                }
                $insertLine->execute([
                    'order_id' => $orderId,
                    'product_id' => $item['product_id'],
                    'quantity' => $item['quantity'],
                    'unit_price_ariary' => $product['price_ariary'],
                ]);
                $total += $product['price_ariary'] * $item['quantity'];
            }

            $updateTotal = $this->pdo->prepare('UPDATE orders SET total_ariary = :total WHERE id = :id');
            $updateTotal->execute(['total' => $total, 'id' => $orderId]);
            if ($submissionToken !== null) {
                $saveToken = $this->pdo->prepare(
                    'INSERT INTO order_submission_keys (token_hash, actor_user_id, order_id)
                     VALUES (:token_hash, :actor_user_id, :order_id)'
                );
                $saveToken->execute([
                    'token_hash' => hash('sha256', $submissionToken),
                    'actor_user_id' => $createdBy,
                    'order_id' => $orderId,
                ]);
            }
            AuditLogger::record('order.created', 'order', $orderId, ['line_count' => count($items)]);
            $this->pdo->commit();
            return $orderId;
        } catch (Throwable $exception) {
            if ($this->pdo->inTransaction()) {
                $this->pdo->rollBack();
            }
            throw $exception;
        }
    }

    public function updateStatus(int $id, string $status, string $paymentStatus, ?int $changedBy = null): bool
    {
        $this->pdo->beginTransaction();
        try {
            $find = $this->pdo->prepare(
                'SELECT status, payment_status FROM orders WHERE id = :id AND deleted_at IS NULL'
            );
            $find->execute(['id' => $id]);
            $order = $find->fetch();
            if ($order === false) {
                $this->pdo->rollBack();
                return false;
            }
            $oldStatus = $order['status'];
            if (in_array($oldStatus, ['annule', 'livre'], true) && $status !== $oldStatus) {
                throw new DomainException('Une commande livrée ou annulée ne peut plus changer de statut.');
            }
            if (in_array($status, ['prepare', 'livre'], true) &&
                ($order['payment_status'] !== 'paye' || $paymentStatus !== 'paye')) {
                throw new DomainException('Confirmez d’abord le paiement, puis passez la commande en préparation ou en livraison.');
            }

            if ($status === 'annule' && $oldStatus !== 'annule') {
                $restore = $this->pdo->prepare(
                    'UPDATE products SET stock = stock + (
                         SELECT COALESCE(SUM(quantity), 0) FROM order_lines WHERE order_id = :order_id AND product_id = products.id
                     ), updated_at = CURRENT_TIMESTAMP
                     WHERE id IN (SELECT product_id FROM order_lines WHERE order_id = :order_id)'
                );
                $restore->execute(['order_id' => $id]);
            }

            $update = $this->pdo->prepare(
                'UPDATE orders SET status = :status, payment_status = :payment_status,
                    updated_at = CURRENT_TIMESTAMP WHERE id = :id'
            );
            $update->execute(['id' => $id, 'status' => $status, 'payment_status' => $paymentStatus]);
            if ($oldStatus !== $status) {
                $history = $this->pdo->prepare(
                    'INSERT INTO order_status_history (order_id, status, changed_by)
                     VALUES (:order_id, :status, :changed_by)'
                );
                $history->execute([
                    'order_id' => $id,
                    'status' => $status,
                    'changed_by' => $changedBy,
                ]);
            }
            AuditLogger::record('order.status_updated', 'order', $id, [
                'from' => $oldStatus,
                'to' => $status,
                'payment_status' => $paymentStatus,
            ]);
            $this->pdo->commit();
            return true;
        } catch (Throwable $exception) {
            if ($this->pdo->inTransaction()) {
                $this->pdo->rollBack();
            }

            public function statusHistory(int $orderId): array
            {
                $statement = $this->pdo->prepare(
                    'SELECT h.status, h.changed_at, u.role AS changed_by_role
                     FROM order_status_history h
                     LEFT JOIN users u ON u.id = h.changed_by
                     WHERE h.order_id = :order_id
                     ORDER BY h.changed_at ASC, h.id ASC'
                );
                $statement->execute(['order_id' => $orderId]);
                return $statement->fetchAll();
            }
            throw $exception;
        }
    }

    public function simulatePayment(int $id, int $customerId, string $operator): bool
    {
            $this->pdo->beginTransaction();
            try {
                $find = $this->pdo->prepare(
                    'SELECT status, payment_status FROM orders
                     WHERE id = :id AND customer_id = :customer_id AND deleted_at IS NULL'
                );
                $find->execute(['id' => $id, 'customer_id' => $customerId]);
                $order = $find->fetch();
                if ($order === false) {
                    $this->pdo->rollBack();
                    return false;
                }
                if ($order['status'] === 'annule' || $order['status'] === 'livre') {
                    throw new DomainException('Cette commande ne peut plus recevoir de paiement.');
                }
                if ($order['payment_status'] === 'paye') {
                    throw new DomainException('Le paiement de cette commande est déjà confirmé.');
                }

                $update = $this->pdo->prepare(
                    "UPDATE orders SET payment_status = 'paye', updated_at = CURRENT_TIMESTAMP
                     WHERE id = :id AND customer_id = :customer_id AND payment_status != 'paye'"
                );
                $update->execute(['id' => $id, 'customer_id' => $customerId]);
                if ($update->rowCount() !== 1) {
                    throw new DomainException('Le statut de paiement a changé. Rechargez la commande.');
                }
                AuditLogger::record('order.payment_simulated', 'order', $id, ['operator' => $operator]);
                $this->pdo->commit();
                return true;
        } catch (Throwable $exception) {
            if ($this->pdo->inTransaction()) {
                $this->pdo->rollBack();
            }
            throw $exception;
        }
    }
}
