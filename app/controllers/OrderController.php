<?php

declare(strict_types=1);

require_once dirname(__DIR__) . '/models/OrderRepository.php';

final class OrderController
{
    private const STATUSES = ['en_attente', 'confirme', 'prepare', 'livre', 'annule'];
    private const PAYMENT_STATUSES = ['non_paye', 'partiel', 'paye'];

    public static function index(): void
    {
        $role = $_SESSION['role'] ?? null;
        if (!in_array($role, ['cliente', 'vendeuse', 'admin'], true)) {
            Flight::halt(403, 'Accès interdit');
        }
        $customerId = $role === 'cliente' ? ($_SESSION['customer_id'] ?? null) : null;
        if ($role === 'cliente' && $customerId === null) {
            Flight::halt(403, 'Aucun profil cliente n’est associé à ce compte.');
        }
        $search = $role === 'cliente' ? '' : trim((string) ($_GET['q'] ?? ''));
        $status = (string) ($_GET['status'] ?? '');
        if ($status !== '' && !in_array($status, self::STATUSES, true)) {
            $status = '';
        }
        $repository = new OrderRepository();
        $page = max(1, (int) ($_GET['page'] ?? 1));
        $perPage = 10;
        $total = $repository->count($search, $status, $customerId === null ? null : (int) $customerId);
        $pages = max(1, (int) ceil($total / $perPage));
        $page = min($page, $pages);
        Flight::render('orders/index', [
            'orders' => $repository->paginate($search, $status, $perPage, ($page - 1) * $perPage, $customerId === null ? null : (int) $customerId),
            'search' => $search,
            'status' => $status,
            'statuses' => self::STATUSES,
            'page' => $page,
            'pages' => $pages,
            'isCustomer' => $role === 'cliente',
        ]);
    }

    public static function createForm(): void
    {
        require_role(['vendeuse', 'admin']);
        $repository = new OrderRepository();
        Flight::render('orders/form', [
            'customers' => $repository->customers(),
            'products' => $repository->products(),
            'errors' => [],
        ]);
    }

    public static function create(): void
    {
        require_role(['vendeuse', 'admin']);
        self::createForCustomerSelection();
    }

    public static function customerCreateForm(): void
    {
        require_role(['cliente']);
        if (empty($_SESSION['customer_id'])) {
            Flight::halt(403, 'Complétez votre profil avant de passer une commande.');
        }
        Flight::render('orders/customer-form', [
            'products' => (new OrderRepository())->products(),
            'errors' => [],
        ]);
    }

    public static function customerCreate(): void
    {
        require_role(['cliente']);
        if (empty($_SESSION['customer_id'])) {
            Flight::halt(403, 'Complétez votre profil avant de passer une commande.');
        }
        if (!verify_csrf()) {
            Flight::halt(419, 'Session expirée');
        }
        self::createOrder((int) $_SESSION['customer_id']);
    }

    private static function createForCustomerSelection(): void
    {
        if (!verify_csrf()) {
            Flight::halt(419, 'Session expirée');
        }
        $customerId = filter_var($_POST['customer_id'] ?? null, FILTER_VALIDATE_INT);
        if (!$customerId) {
            Flight::render('orders/form', [
                'customers' => (new OrderRepository())->customers(),
                'products' => (new OrderRepository())->products(),
                'errors' => ['general' => 'Sélectionnez une cliente.'],
            ]);
            return;
        }
        self::createOrder((int) $customerId);
    }

    private static function createOrder(int $customerId): void
    {
        $productIds = $_POST['product_id'] ?? [];
        $quantities = $_POST['quantity'] ?? [];
        $items = [];
        if (is_array($productIds) && is_array($quantities)) {
            foreach ($productIds as $index => $productId) {
                $quantity = filter_var($quantities[$index] ?? null, FILTER_VALIDATE_INT);
                $productId = filter_var($productId, FILTER_VALIDATE_INT);
                if ($productId && $quantity && $quantity > 0) {
                    $items[] = ['product_id' => $productId, 'quantity' => $quantity];
                }
            }
        }
        if (!$items || count($items) > 20) {
            $errors = ['general' => 'Sélectionnez au moins un produit avec une quantité valide (maximum 20 lignes).'];
            if (($_SESSION['role'] ?? '') === 'cliente') {
                Flight::render('orders/customer-form', [
                    'products' => (new OrderRepository())->products(),
                    'errors' => $errors,
                ]);
            } else {
                Flight::render('orders/form', [
                    'customers' => (new OrderRepository())->customers(),
                    'products' => (new OrderRepository())->products(),
                    'errors' => $errors,
                ]);
            }
            return;
        }
        try {
            $orderId = (new OrderRepository())->create((int) $customerId, (int) $_SESSION['user_id'], $items);
        } catch (DomainException $exception) {
            $errors = ['general' => $exception->getMessage()];
            if (($_SESSION['role'] ?? '') === 'cliente') {
                Flight::render('orders/customer-form', [
                    'products' => (new OrderRepository())->products(),
                    'errors' => $errors,
                ]);
            } else {
                Flight::render('orders/form', [
                    'customers' => (new OrderRepository())->customers(),
                    'products' => (new OrderRepository())->products(),
                    'errors' => $errors,
                ]);
            }
            return;
        }
        $_SESSION['flash'] = 'Commande créée, stock mis à jour.';
        Flight::redirect('/orders/' . $orderId);
    }

    public static function show(string $id): void
    {
        $role = $_SESSION['role'] ?? null;
        if (!in_array($role, ['cliente', 'vendeuse', 'admin'], true)) {
            Flight::halt(403, 'Accès interdit');
        }
        $customerId = $role === 'cliente' ? ($_SESSION['customer_id'] ?? null) : null;
        if ($role === 'cliente' && $customerId === null) {
            Flight::halt(403, 'Aucun profil cliente n’est associé à ce compte.');
        }
        $repository = new OrderRepository();
        $order = $repository->find((int) $id, $customerId === null ? null : (int) $customerId);
        if ($order === null) {
            Flight::notFound();
            return;
        }
        Flight::render('orders/show', [
            'order' => $order,
            'lines' => $repository->lines((int) $id),
            'statuses' => self::STATUSES,
            'paymentStatuses' => self::PAYMENT_STATUSES,
            'canManage' => in_array($role, ['vendeuse', 'admin'], true),
        ]);
    }

    public static function updateStatus(string $id): void
    {
        require_role(['vendeuse', 'admin']);
        if (!verify_csrf()) {
            Flight::halt(419, 'Session expirée');
        }
        $status = (string) ($_POST['status'] ?? '');
        $paymentStatus = (string) ($_POST['payment_status'] ?? '');
        if (!in_array($status, self::STATUSES, true) ||
            !in_array($paymentStatus, self::PAYMENT_STATUSES, true)) {
            Flight::halt(400, 'Statut invalide.');
        }
        try {
            $updated = (new OrderRepository())->updateStatus((int) $id, $status, $paymentStatus);
        } catch (DomainException $exception) {
            Flight::halt(400, $exception->getMessage());
            return;
        }
        if (!$updated) {
            Flight::notFound();
            return;
        }
        $_SESSION['flash'] = 'Statut de la commande mis à jour.';
        Flight::redirect('/orders/' . (int) $id);
    }
}
