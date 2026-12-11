<?php

declare(strict_types=1);

require_once dirname(__DIR__) . '/models/OrderRepository.php';
require_once dirname(__DIR__) . '/models/CatalogRepository.php';

final class OrderController
{
    private const STATUSES = ['en_attente', 'confirme', 'prepare', 'livre', 'annule'];
    private const PAYMENT_STATUSES = ['non_paye', 'partiel', 'paye'];
    private const PAYMENT_OPERATORS = ['mvola', 'orange_money', 'airtel_money'];

    public static function index(): void
    {
        $role = $_SESSION['role'] ?? null;
        if (!in_array($role, ['cliente', 'vendeuse', 'admin'], true)) {
            forbidden();
        }
        $customerId = $role === 'cliente' ? ($_SESSION['customer_id'] ?? null) : null;
        if ($role === 'cliente' && $customerId === null) {
            forbidden('Aucun profil cliente n’est associé à ce compte.');
        }
        $search = $role === 'cliente' ? '' : trim((string) ($_GET['q'] ?? ''));
        $lateOnly = $role !== 'cliente' && (string) ($_GET['late'] ?? '') === '1';
        $status = (string) ($_GET['status'] ?? '');
        $filterErrors = [];
        if ($status !== '' && !in_array($status, self::STATUSES, true)) {
            $filterErrors['status'] = 'Choisissez un statut valide.';
            $status = '';
        }
        $dateFromInput = trim((string) ($_GET['date_from'] ?? ''));
        $dateToInput = trim((string) ($_GET['date_to'] ?? ''));
        $dateFrom = is_valid_iso_date($dateFromInput) ? ($dateFromInput ?: null) : null;
        $dateTo = is_valid_iso_date($dateToInput) ? ($dateToInput ?: null) : null;
        if ($dateFromInput !== '' && $dateFrom === null) {
            $filterErrors['date_from'] = 'Saisissez une date de début valide.';
        }
        if ($dateToInput !== '' && $dateTo === null) {
            $filterErrors['date_to'] = 'Saisissez une date de fin valide.';
        }
        if ($dateFrom !== null && $dateTo !== null && $dateFrom > $dateTo) {
            $filterErrors['date_from'] = 'La date de début doit précéder la date de fin.';
            $filterErrors['date_to'] = 'La date de fin doit suivre la date de début.';
            $dateFrom = null;
            $dateTo = null;
        }

        $categories = (new CatalogRepository())->activeCategories();
        $rawCategoryId = trim((string) ($_GET['category'] ?? ''));
        $validatedCategoryId = $rawCategoryId === '' ? null : filter_var($rawCategoryId, FILTER_VALIDATE_INT);
        $categoryIds = array_map('intval', array_column($categories, 'id'));
        if ($rawCategoryId !== '' && (
            $validatedCategoryId === false ||
            $validatedCategoryId === null ||
            !in_array((int) $validatedCategoryId, $categoryIds, true)
        )) {
            $filterErrors['category'] = 'Choisissez une catégorie valide.';
            $validatedCategoryId = null;
        }
        $categoryId = $validatedCategoryId === null ? null : (int) $validatedCategoryId;

        $sort = (string) ($_GET['sort'] ?? 'date');
        if (!in_array($sort, ['number', 'date', 'customer', 'status', 'payment', 'total'], true)) {
            $sort = 'date';
        }
        $direction = strtolower((string) ($_GET['direction'] ?? 'desc'));
        if (!in_array($direction, ['asc', 'desc'], true)) {
            $direction = 'desc';
        }
        $repository = new OrderRepository();
        $page = max(1, (int) ($_GET['page'] ?? 1));
        $perPage = 10;
        $total = $repository->count(
            $search,
            $status,
            $customerId === null ? null : (int) $customerId,
            $dateFrom,
            $dateTo,
            $categoryId,
            $lateOnly
        );
        $pages = max(1, (int) ceil($total / $perPage));
        $page = min($page, $pages);
        Flight::render('orders/index', [
            'orders' => $repository->paginate(
                $search,
                $status,
                $perPage,
                ($page - 1) * $perPage,
                $customerId === null ? null : (int) $customerId,
                $dateFrom,
                $dateTo,
                $categoryId,
                $sort,
                $direction,
                $lateOnly
            ),
            'search' => $search,
            'status' => $status,
            'lateOnly' => $lateOnly,
            'dateFrom' => $dateFromInput,
            'dateTo' => $dateToInput,
            'categoryId' => $categoryId,
            'categories' => $categories,
            'filterErrors' => $filterErrors,
            'sort' => $sort,
            'direction' => $direction,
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
        $requestedCustomerId = filter_input(INPUT_GET, 'customer_id', FILTER_VALIDATE_INT);
        $selectedCustomerId = $requestedCustomerId !== false && $requestedCustomerId !== null
            ? $requestedCustomerId
            : null;
        Flight::render('orders/form', [
            'customers' => $repository->customers(),
            'products' => $repository->products(),
            'selectedCustomerId' => $selectedCustomerId,
            'submissionToken' => bin2hex(random_bytes(32)),
            'errors' => [],
            'old' => ['customer_id' => $selectedCustomerId, 'product_id' => [], 'quantity' => []],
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
            forbidden('Complétez votre profil avant de passer une commande.');
        }
        Flight::render('orders/customer-form', [
            'products' => (new OrderRepository())->products(),
            'cartCount' => is_array($_SESSION['cart'] ?? null) ? array_sum($_SESSION['cart']) : 0,
            'errors' => [],
            'old' => ['product_id' => [], 'quantity' => []],
        ]);
    }

    public static function customerCreate(): void
    {
        require_role(['cliente']);
        if (empty($_SESSION['customer_id'])) {
            forbidden('Complétez votre profil avant de passer une commande.');
        }
        if (!verify_csrf()) {
            Flight::halt(419, 'Session expirée');
        }
        $productIds = $_POST['product_id'] ?? [];
        $quantities = $_POST['quantity'] ?? [];
        $requestedItems = [];
        $errors = [];
        $old = [
            'product_id' => is_array($productIds) ? array_map(
                static fn ($value): string => is_scalar($value) ? (string) $value : '',
                $productIds
            ) : [],
            'quantity' => is_array($quantities) ? array_map(
                static fn ($value): string => is_scalar($value) ? (string) $value : '',
                $quantities
            ) : [],
        ];
        if (is_array($productIds) && is_array($quantities)) {
            foreach ($productIds as $index => $rawProductId) {
                $rawQuantity = $quantities[$index] ?? '';
                if (($rawProductId === '' || $rawProductId === null) && ($rawQuantity === '' || $rawQuantity === null)) {
                    continue;
                }
                $productId = filter_var($rawProductId, FILTER_VALIDATE_INT);
                $quantity = filter_var($rawQuantity, FILTER_VALIDATE_INT);
                if (!$productId) {
                    $errors['product_id'][$index] = 'Choisissez un sac valide.';
                }
                if (!$quantity || $quantity < 1) {
                    $errors['quantity'][$index] = 'Saisissez une quantité entière supérieure à zéro.';
                }
                if ($productId && $quantity && $quantity >= 1) {
                    $requestedItems[$productId] = ($requestedItems[$productId] ?? 0) + $quantity;
                }
            }
        } else {
            $errors['general'] = 'La liste des articles est invalide.';
        }

        $repository = new OrderRepository();
        $cart = $_SESSION['cart'] ?? [];
        if (!is_array($cart)) {
            $cart = [];
        }
        if (!$requestedItems && !$errors) {
            $errors['general'] = 'Sélectionnez au moins un sac.';
        } elseif (count($requestedItems) > 20) {
            $errors['general'] = 'Sélectionnez au moins un sac (maximum 20 références).';
        } elseif (count(array_unique(array_merge(
            array_map('strval', array_keys($cart)),
            array_map('strval', array_keys($requestedItems))
        ))) > 20) {
            $errors['general'] = 'Le panier ne peut pas contenir plus de 20 références.';
        }

        if (!$errors) {
            foreach ($requestedItems as $productId => $quantity) {
                $product = $repository->findProduct((int) $productId);
                $cartQuantity = (int) ($cart[(string) $productId] ?? 0);
                if ($product === null || $quantity + $cartQuantity > (int) $product['stock']) {
                    $errors['general'] = 'Un sac est indisponible ou la quantité dépasse le stock restant.';
                    break;
                }
                $cart[(string) $productId] = $quantity + $cartQuantity;
            }
        }
        if ($errors) {
            $existingCart = $_SESSION['cart'] ?? [];
            Flight::render('orders/customer-form', [
                'products' => $repository->products(),
                'cartCount' => is_array($existingCart) ? array_sum($existingCart) : 0,
                'errors' => $errors,
                'old' => $old,
            ]);
            return;
        }
        $_SESSION['cart'] = $cart;
        $_SESSION['flash'] = 'Articles ajoutés au panier.';
        Flight::redirect('/cart');
    }

    public static function cart(): void
    {
        require_role(['cliente']);
        $cart = $_SESSION['cart'] ?? [];
        if (!is_array($cart)) {
            unset($_SESSION['cart']);
            $_SESSION['flash_error'] = 'Le panier a été réinitialisé. Ajoutez de nouveau vos articles.';
            Flight::redirect('/catalog');
            return;
        }

        $repository = new OrderRepository();
        $items = $repository->cartItems($cart);
        $availableIds = array_fill_keys(array_map('strval', array_column($items, 'id')), true);
        $removed = false;
        foreach (array_keys($cart) as $productId) {
            if (!isset($availableIds[(string) $productId])) {
                unset($cart[$productId]);
                $removed = true;
            }
        }
        if ($removed) {
            $_SESSION['cart'] = $cart;
            $_SESSION['flash_error'] = 'Un article indisponible a été retiré du panier.';
            Flight::redirect('/cart');
            return;
        }

        $cartErrors = is_array($_SESSION['cart_errors'] ?? null) ? $_SESSION['cart_errors'] : [];
        $oldQuantities = is_array($_SESSION['cart_old_quantities'] ?? null) ? $_SESSION['cart_old_quantities'] : [];
        unset($_SESSION['cart_errors'], $_SESSION['cart_old_quantities']);
        Flight::render('orders/cart', [
            'items' => $items,
            'cartErrors' => $cartErrors,
            'oldQuantities' => $oldQuantities,
        ]);
    }

    public static function addToCart(): void
    {
        require_role(['cliente']);
        if (!verify_csrf()) {
            Flight::halt(419, 'Session expirée');
        }
        $productId = filter_var($_POST['product_id'] ?? null, FILTER_VALIDATE_INT);
        $quantity = filter_var($_POST['quantity'] ?? 1, FILTER_VALIDATE_INT);
        if (!$productId || !$quantity || $quantity < 1) {
            $_SESSION['flash_error'] = 'Choisissez un sac et une quantité valides.';
            Flight::redirect('/catalog');
            return;
        }

        $repository = new OrderRepository();
        $product = $repository->findProduct((int) $productId);
        if ($product === null) {
            Flight::notFound();
            return;
        }
        $cart = $_SESSION['cart'] ?? [];
        if (!is_array($cart)) {
            $cart = [];
        }
        $currentQuantity = (int) ($cart[(string) $productId] ?? 0);
        if ($quantity + $currentQuantity > (int) $product['stock']) {
            $_SESSION['flash_error'] = 'La quantité demandée dépasse le stock disponible.';
            Flight::redirect('/catalog/' . (int) $productId);
            return;
        }
        if (!array_key_exists((string) $productId, $cart) && count($cart) >= 20) {
            $_SESSION['flash_error'] = 'Le panier ne peut pas contenir plus de 20 références.';
            Flight::redirect('/cart');
            return;
        }
        $cart[(string) $productId] = $currentQuantity + $quantity;
        $_SESSION['cart'] = $cart;
        $_SESSION['flash'] = 'Sac ajouté au panier.';
        Flight::redirect('/cart');
    }

    public static function updateCart(): void
    {
        require_role(['cliente']);
        if (!verify_csrf()) {
            Flight::halt(419, 'Session expirée');
        }
        $productId = filter_var($_POST['product_id'] ?? null, FILTER_VALIDATE_INT);
        $action = (string) ($_POST['action'] ?? '');
        $cart = $_SESSION['cart'] ?? [];
        if (!$productId || !is_array($cart) || !array_key_exists((string) $productId, $cart)) {
            $_SESSION['flash_error'] = 'Cet article n’est plus dans le panier.';
            Flight::redirect('/cart');
            return;
        }
        if ($action === 'remove') {
            unset($cart[(string) $productId]);
            $_SESSION['cart'] = $cart;
            $_SESSION['flash'] = 'Article retiré du panier.';
            Flight::redirect('/cart');
            return;
        }
        if ($action !== 'update') {
            Flight::halt(400, 'Action de panier invalide.');
        }

        $rawQuantity = $_POST['quantity'] ?? null;
        $quantity = filter_var($rawQuantity, FILTER_VALIDATE_INT);
        $product = (new OrderRepository())->findProduct((int) $productId);
        if ($product === null) {
            $_SESSION['flash_error'] = 'Cet article n’est plus disponible.';
            Flight::redirect('/cart');
            return;
        }
        if (!$quantity || $quantity < 1 || $quantity > (int) $product['stock']) {
            $key = (string) $productId;
            $_SESSION['cart_errors'][$key] = 'Saisissez une quantité valide dans la limite du stock.';
            $_SESSION['cart_old_quantities'][$key] = is_scalar($rawQuantity) ? (string) $rawQuantity : '';
            Flight::redirect('/cart');
            return;
        }
        $cart[(string) $productId] = $quantity;
        $_SESSION['cart'] = $cart;
        $_SESSION['flash'] = 'Panier mis à jour.';
        Flight::redirect('/cart');
    }

    public static function checkout(): void
    {
        require_role(['cliente']);
        if (!verify_csrf()) {
            Flight::halt(419, 'Session expirée');
        }
        $submissionToken = self::validSubmissionToken($_POST['submission_token'] ?? null);
        if ($submissionToken === null) {
            Flight::halt(400, 'Jeton de soumission invalide. Rechargez le panier.');
        }
        $completedOrders = $_SESSION['completed_order_tokens'] ?? [];
        if (is_array($completedOrders) && isset($completedOrders[$submissionToken])) {
            Flight::redirect('/orders/' . (int) $completedOrders[$submissionToken]);
            return;
        }
        if (!is_array($completedOrders)) {
            $completedOrders = [];
        }
        $cart = $_SESSION['cart'] ?? [];
        if (!is_array($cart) || $cart === []) {
            $_SESSION['flash_error'] = 'Ajoutez au moins un article avant de valider la commande.';
            Flight::redirect('/cart');
            return;
        }
        $items = [];
        foreach ($cart as $productId => $quantity) {
            $validatedId = filter_var($productId, FILTER_VALIDATE_INT);
            $validatedQuantity = filter_var($quantity, FILTER_VALIDATE_INT);
            if (!$validatedId || !$validatedQuantity || $validatedQuantity < 1) {
                $_SESSION['flash_error'] = 'Le panier contient une quantité invalide.';
                Flight::redirect('/cart');
                return;
            }
            $items[] = ['product_id' => (int) $validatedId, 'quantity' => (int) $validatedQuantity];
        }
        try {
            $orderId = (new OrderRepository())->create(
                (int) $_SESSION['customer_id'],
                (int) $_SESSION['user_id'],
                $items,
                $submissionToken
            );
        } catch (DomainException $exception) {
            $_SESSION['flash_error'] = $exception->getMessage();
            Flight::redirect('/cart');
            return;
        }
        $completedOrders[$submissionToken] = $orderId;
        if (count($completedOrders) > 20) {
            array_shift($completedOrders);
        }
        $_SESSION['completed_order_tokens'] = $completedOrders;
        unset($_SESSION['cart']);
        $_SESSION['flash'] = 'Commande créée. Le stock est réservé; choisissez ensuite le paiement simulé.';
        Flight::redirect('/orders/' . $orderId);
    }

    private static function createForCustomerSelection(): void
    {
        if (!verify_csrf()) {
            Flight::halt(419, 'Session expirée');
        }
        $submissionToken = self::validSubmissionToken($_POST['submission_token'] ?? null);
        if ($submissionToken === null) {
            Flight::halt(400, 'Jeton de soumission invalide. Rechargez le formulaire.');
        }
        $customerId = filter_var($_POST['customer_id'] ?? null, FILTER_VALIDATE_INT);
        if (!$customerId) {
            Flight::render('orders/form', [
                'customers' => (new OrderRepository())->customers(),
                'products' => (new OrderRepository())->products(),
                'errors' => ['customer_id' => 'Sélectionnez une cliente.'],
                'old' => [
                    'customer_id' => is_scalar($_POST['customer_id'] ?? null) ? (string) $_POST['customer_id'] : '',
                    'product_id' => is_array($_POST['product_id'] ?? null) ? array_map(
                        static fn ($value): string => is_scalar($value) ? (string) $value : '',
                        $_POST['product_id']
                    ) : [],
                    'quantity' => is_array($_POST['quantity'] ?? null) ? array_map(
                        static fn ($value): string => is_scalar($value) ? (string) $value : '',
                        $_POST['quantity']
                    ) : [],
                ],
                'submissionToken' => $submissionToken,
            ]);
            return;
        }
        self::createOrder((int) $customerId, $submissionToken);
    }

    private static function createOrder(int $customerId, string $submissionToken): void
    {
        $productIds = $_POST['product_id'] ?? [];
        $quantities = $_POST['quantity'] ?? [];
        $items = [];
        $old = [
            'customer_id' => $_POST['customer_id'] ?? $customerId,
            'product_id' => is_array($productIds) ? array_map(
                static fn ($value): string => is_scalar($value) ? (string) $value : '',
                $productIds
            ) : [],
            'quantity' => is_array($quantities) ? array_map(
                static fn ($value): string => is_scalar($value) ? (string) $value : '',
                $quantities
            ) : [],
        ];
        $errors = [];
        if (is_array($productIds) && is_array($quantities)) {
            foreach ($productIds as $index => $productId) {
                $rawProductId = $productId;
                $rawQuantity = $quantities[$index] ?? null;
                $quantity = filter_var($rawQuantity, FILTER_VALIDATE_INT);
                $productId = filter_var($rawProductId, FILTER_VALIDATE_INT);
                if ($productId && $quantity && $quantity > 0) {
                    $items[] = ['product_id' => $productId, 'quantity' => $quantity];
                } elseif ($rawProductId !== '' || $rawQuantity !== '') {
                    if (!$productId) {
                        $errors['product_id'][$index] = 'Choisissez un sac valide.';
                    }
                    if (!$quantity || $quantity < 1) {
                        $errors['quantity'][$index] = 'Saisissez une quantité entière supérieure à zéro.';
                    }
                }
            }
        } else {
            $errors['general'] = 'La liste des articles est invalide.';
        }
        if (!$items && !$errors) {
            $errors['general'] = 'Sélectionnez au moins un produit avec une quantité valide.';
        } elseif (count($items) > 20) {
            $errors['general'] = 'Une commande ne peut pas dépasser 20 lignes.';
        }
        if ($errors) {
            if (($_SESSION['role'] ?? '') === 'cliente') {
                Flight::render('orders/customer-form', [
                    'products' => (new OrderRepository())->products(),
                    'errors' => $errors,
                    'old' => $old,
                    'submissionToken' => $submissionToken,
                ]);
            } else {
                Flight::render('orders/form', [
                    'customers' => (new OrderRepository())->customers(),
                    'products' => (new OrderRepository())->products(),
                    'errors' => $errors,
                    'old' => $old,
                    'submissionToken' => $submissionToken,
                ]);
            }
            return;
        }
        try {
            $orderId = (new OrderRepository())->create(
                (int) $customerId,
                (int) $_SESSION['user_id'],
                $items,
                $submissionToken
            );
        } catch (DomainException $exception) {
            $errors = ['general' => $exception->getMessage()];
            if (($_SESSION['role'] ?? '') === 'cliente') {
                Flight::render('orders/customer-form', [
                    'products' => (new OrderRepository())->products(),
                    'errors' => $errors,
                    'old' => $old,
                    'submissionToken' => $submissionToken,
                ]);
            } else {
                Flight::render('orders/form', [
                    'customers' => (new OrderRepository())->customers(),
                    'products' => (new OrderRepository())->products(),
                    'errors' => $errors,
                    'old' => $old,
                    'submissionToken' => $submissionToken,
                ]);
            }
            return;
        }
        $_SESSION['flash'] = 'Commande créée, stock mis à jour.';
        Flight::redirect('/orders/' . $orderId);
    }

    private static function validSubmissionToken(mixed $value): ?string
    {
        return is_string($value) && preg_match('/\A[a-f0-9]{64}\z/', $value) === 1
            ? $value
            : null;
    }

    public static function show(string $id): void
    {
        $role = $_SESSION['role'] ?? null;
        if (!in_array($role, ['cliente', 'vendeuse', 'admin'], true)) {
            forbidden();
        }
        $customerId = $role === 'cliente' ? ($_SESSION['customer_id'] ?? null) : null;
        if ($role === 'cliente' && $customerId === null) {
            forbidden('Aucun profil cliente n’est associé à ce compte.');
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
            'statusHistory' => $repository->statusHistory((int) $id),
            'statuses' => self::STATUSES,
            'paymentStatuses' => self::PAYMENT_STATUSES,
            'canManage' => in_array($role, ['vendeuse', 'admin'], true),
            'canSimulatePayment' => $role === 'cliente' &&
                $order['payment_status'] !== 'paye' && $order['status'] !== 'annule',
        ]);
    }

    public static function simulatePayment(string $id): void
    {
        require_role(['cliente']);
        if (!verify_csrf()) {
            Flight::halt(419, 'Session expirée');
        }
        $operator = (string) ($_POST['operator'] ?? '');
        if (!in_array($operator, self::PAYMENT_OPERATORS, true)) {
            $_SESSION['flash_error'] = 'Choisissez un opérateur Mobile Money valide.';
            Flight::redirect('/orders/' . (int) $id);
            return;
        }
        try {
            $updated = (new OrderRepository())->simulatePayment(
                (int) $id,
                (int) $_SESSION['customer_id'],
                $operator
            );
        } catch (DomainException $exception) {
            $_SESSION['flash_error'] = $exception->getMessage();
            Flight::redirect('/orders/' . (int) $id);
            return;
        }
        if (!$updated) {
            Flight::notFound();
            return;
        }
        $_SESSION['flash'] = 'Paiement simulé pour la démonstration; aucun transfert réel n’a été effectué.';
        Flight::redirect('/orders/' . (int) $id);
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
            $updated = (new OrderRepository())->updateStatus(
                (int) $id,
                $status,
                $paymentStatus,
                (int) $_SESSION['user_id']
            );
        } catch (DomainException $exception) {
            $_SESSION['flash_error'] = $exception->getMessage();
            Flight::redirect('/orders/' . (int) $id);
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
