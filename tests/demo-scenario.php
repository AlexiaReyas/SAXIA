<?php

declare(strict_types=1);

ob_start();
session_start();

final class ScenarioHalt extends RuntimeException
{
    public function __construct(public int $status, string $message)
    {
        parent::__construct($message);
    }
}

final class ScenarioFlightView
{
    public function fetch(string $view, array $data = []): string
    {
        return $view;
    }
}

final class Flight
{
    public static ?array $lastRender = null;
    public static ?string $redirectUrl = null;

    public static function map(...$arguments): void {}
    public static function set(...$arguments): void {}
    public static function route(...$arguments): void {}

    public static function render(string $view, array $data = []): void
    {
        self::$lastRender = ['view' => $view, 'data' => $data];
    }

    public static function redirect(string $url): void
    {
        self::$redirectUrl = $url;
    }

    public static function view(): ScenarioFlightView
    {
        return new ScenarioFlightView();
    }

    public static function halt(int $status, string $message = ''): never
    {
        throw new ScenarioHalt($status, $message);
    }

    public static function notFound(): never
    {
        throw new ScenarioHalt(404, 'Not found');
    }
}

require_once dirname(__DIR__) . '/app/models/Database.php';

function scenarioAssert(bool $condition, string $message): void
{
    if (!$condition) {
        throw new RuntimeException($message);
    }
}

function scenarioStep(string $label, callable $check): void
{
    global $scenarioFailures;
    try {
        $check();
        echo 'PASS: ' . $label . PHP_EOL;
    } catch (Throwable $exception) {
        $scenarioFailures++;
        echo 'FAIL: ' . $label . ' — ' . $exception->getMessage() . PHP_EOL;
    }
}

$scenarioFailures = 0;
$root = dirname(__DIR__);
$pdo = new PDO('sqlite::memory:');
Database::setConnection($pdo);
$pdo->exec(file_get_contents($root . '/database/schema.sql'));
$pdo->exec(file_get_contents($root . '/database/seed.sql'));
require_once $root . '/app/routes.php';

$_SESSION = ['csrf_token' => 'demo-scenario-csrf'];
$csrfToken = $_SESSION['csrf_token'];
$registeredUserId = 0;
$registeredCustomerId = 0;
$orderId = 0;
$testPassword = 'ScenarioPassword!2026';
$newPassword = 'ScenarioUpdated!2026';
$testEmail = 'scenario-' . bin2hex(random_bytes(5)) . '@example.test';
$registrationRequestKey = bin2hex(random_bytes(32));
$customerRequestKey = bin2hex(random_bytes(32));
$orderRequestKey = bin2hex(random_bytes(32));

scenarioStep('Recréation du schéma et du seed fictif', static function () use ($pdo): void {
    $tables = $pdo->query(
        "SELECT name FROM sqlite_master WHERE type = 'table' AND name NOT LIKE 'sqlite_%'"
    )->fetchAll(PDO::FETCH_COLUMN);
    $productNames = $pdo->query('SELECT name FROM products ORDER BY name')->fetchAll(PDO::FETCH_COLUMN);
    $expectedNames = ['Saxia Étoile', 'Saxia Nuit', 'Saxia Rose', 'Saxia Voyage'];
    sort($productNames, SORT_STRING);
    sort($expectedNames, SORT_STRING);
    $requiredTables = [
        'customers', 'users', 'categories', 'products', 'orders', 'order_lines',
        'password_reset_tokens', 'email_verification_tokens', 'user_preferences',
        'order_status_history', 'idempotency_requests', 'audit_logs',
    ];
    scenarioAssert(
        array_diff($requiredTables, $tables) === [],
        'Le schéma ne contient pas toutes les tables nécessaires au scénario.'
    );
    scenarioAssert(
        $productNames === $expectedNames,
        'Le seed ne contient pas exactement les sacs fictifs attendus.'
    );
});

scenarioStep('Inscription et hachage du mot de passe', static function () use (
    &$registeredUserId,
    &$registeredCustomerId,
    $testEmail,
    $testPassword,
    $registrationRequestKey,
    $csrfToken,
    $pdo
): void {
    $_POST = [
        'csrf_token' => $csrfToken,
        'request_key' => $registrationRequestKey,
        'email' => $testEmail,
        'first_name' => 'Scenario',
        'last_name' => 'Client',
        'password' => $testPassword,
    ];
    Flight::$lastRender = null;
    Flight::$redirectUrl = null;
    AuthController::register();

    $query = $pdo->prepare('SELECT id, password_hash, customer_id FROM users WHERE email = :email');
    $query->execute(['email' => $testEmail]);
    $user = $query->fetch();
    scenarioAssert(is_array($user), 'Le compte inscrit est introuvable.');
    scenarioAssert(password_verify($testPassword, $user['password_hash']), 'Le mot de passe n’est pas haché correctement.');
    scenarioAssert(Flight::$redirectUrl === '/login', 'L’inscription ne redirige pas vers la connexion.');
    $registeredUserId = (int) $user['id'];
    $registeredCustomerId = (int) $user['customer_id'];
    $verificationToken = EmailVerificationService::issue($registeredUserId);
    scenarioAssert(
        EmailVerificationService::verify($verificationToken) === $registeredUserId,
        'Le jeton d’inscription n’a pas confirmé l’adresse.'
    );
    scenarioAssert(
        EmailVerificationService::verify($verificationToken) === null,
        'Le jeton de confirmation a pu être réutilisé.'
    );
    $userCount = (int) $pdo->query('SELECT COUNT(*) FROM users')->fetchColumn();
    AuthController::register();
    scenarioAssert(
        (int) $pdo->query('SELECT COUNT(*) FROM users')->fetchColumn() === $userCount,
        'La répétition de l’inscription a créé un second compte.'
    );
});

scenarioStep('Refus serveur du formulaire cliente invalide', static function () use ($csrfToken, $pdo): void {
    $_SESSION['role'] = 'vendeuse';
    $_SESSION['user_id'] = 2;
    $before = (int) $pdo->query('SELECT COUNT(*) FROM customers')->fetchColumn();
    $_POST = [
        'csrf_token' => $csrfToken,
        'request_key' => bin2hex(random_bytes(32)),
        'first_name' => 'Formulaire',
        'last_name' => 'Invalide',
        'email' => 'lanto@demo.test',
        'phone' => '',
        'address' => '',
    ];
    Flight::$lastRender = null;
    CustomerController::create();
    scenarioAssert(
        isset(Flight::$lastRender['data']['errors']['email']),
        'Le doublon d’e-mail n’a pas produit d’erreur côté serveur.'
    );
    scenarioAssert(
        (int) $pdo->query('SELECT COUNT(*) FROM customers')->fetchColumn() === $before,
        'Le formulaire invalide a quand même créé une cliente.'
    );
});

scenarioStep('Nouvelle tentative cliente sans création en double', static function () use (
    $csrfToken,
    $customerRequestKey,
    $pdo
): void {
    $_SESSION['role'] = 'vendeuse';
    $_SESSION['user_id'] = 2;
    $_POST = [
        'csrf_token' => $csrfToken,
        'request_key' => $customerRequestKey,
        'first_name' => 'Cliente',
        'last_name' => 'Idempotente',
        'email' => 'customer-' . bin2hex(random_bytes(5)) . '@example.test',
        'phone' => '',
        'address' => '',
    ];
    CustomerController::create();
    $firstRedirect = Flight::$redirectUrl;
    $customerCount = (int) $pdo->query('SELECT COUNT(*) FROM customers')->fetchColumn();
    CustomerController::create();
    scenarioAssert(Flight::$redirectUrl === $firstRedirect, 'La nouvelle tentative n’a pas repris la même cliente.');
    scenarioAssert(
        (int) $pdo->query('SELECT COUNT(*) FROM customers')->fetchColumn() === $customerCount,
        'La nouvelle tentative a créé une cliente en double.'
    );
});

scenarioStep('Création d’une commande avec deux lignes', static function () use (
    &$orderId,
    $registeredCustomerId,
    $orderRequestKey,
    $csrfToken,
    $pdo
): void {
    $_SESSION['role'] = 'vendeuse';
    $_SESSION['user_id'] = 2;
    $_POST = [
        'csrf_token' => $csrfToken,
        'request_key' => $orderRequestKey,
        'customer_id' => (string) $registeredCustomerId,
        'product_id' => ['1', '2', ''],
        'quantity' => ['1', '1', ''],
    ];
    Flight::$redirectUrl = null;
    OrderController::create();
    scenarioAssert(
        preg_match('~\A/orders/(\d+)\z~', (string) Flight::$redirectUrl, $matches) === 1,
        'La création n’a pas redirigé vers la fiche commande.'
    );
    $orderId = (int) $matches[1];
    $order = $pdo->query('SELECT total_ariary FROM orders WHERE id = ' . $orderId)->fetch();
    $lineCount = (int) $pdo->query(
        'SELECT COUNT(*) FROM order_lines WHERE order_id = ' . $orderId
    )->fetchColumn();
    scenarioAssert((int) $order['total_ariary'] === 137000, 'Le total ne correspond pas aux deux prix copiés.');
    scenarioAssert($lineCount === 2, 'La commande ne contient pas exactement deux lignes.');
    $stockBeforeRetry = (int) $pdo->query('SELECT stock FROM products WHERE id = 1')->fetchColumn();
    $orderCountBeforeRetry = (int) $pdo->query('SELECT COUNT(*) FROM orders')->fetchColumn();
    OrderController::create();
    scenarioAssert(
        Flight::$redirectUrl === '/orders/' . $orderId,
        'La nouvelle tentative n’a pas repris la même commande.'
    );
    scenarioAssert(
        (int) $pdo->query('SELECT stock FROM products WHERE id = 1')->fetchColumn() === $stockBeforeRetry,
        'La nouvelle tentative a réservé le stock une seconde fois.'
    );
    scenarioAssert(
        (int) $pdo->query('SELECT COUNT(*) FROM orders')->fetchColumn() === $orderCountBeforeRetry,
        'La nouvelle tentative a créé une seconde commande.'
    );
    $pdo->prepare('UPDATE orders SET created_at = :created_at WHERE id = :id')
        ->execute(['created_at' => date('Y-m-d') . ' 12:00:00', 'id' => $orderId]);
});

scenarioStep('Nouvel essai du panier et du paiement sans doublon', static function () use (
    $registeredUserId,
    $registeredCustomerId,
    $csrfToken,
    $pdo
): void {
    $_SESSION['role'] = 'cliente';
    $_SESSION['user_id'] = $registeredUserId;
    $_SESSION['customer_id'] = $registeredCustomerId;
    $_SESSION['cart'] = [];
    $cartRequestKey = bin2hex(random_bytes(32));
    $_POST = [
        'csrf_token' => $csrfToken,
        'request_key' => $cartRequestKey,
        'product_id' => '3',
        'quantity' => '1',
    ];
    OrderController::addToCart();
    OrderController::addToCart();
    scenarioAssert(
        (int) ($_SESSION['cart']['3'] ?? 0) === 1,
        'La répétition de l’ajout au panier a augmenté la quantité.'
    );

    $checkoutRequestKey = bin2hex(random_bytes(32));
    $_POST = ['csrf_token' => $csrfToken, 'request_key' => $checkoutRequestKey];
    OrderController::checkout();
    $firstOrderRedirect = Flight::$redirectUrl;
    preg_match('~\A/orders/(\d+)\z~', (string) $firstOrderRedirect, $matches);
    $createdOrderId = (int) ($matches[1] ?? 0);
    $orderCount = (int) $pdo->query('SELECT COUNT(*) FROM orders')->fetchColumn();
    $stock = (int) $pdo->query('SELECT stock FROM products WHERE id = 3')->fetchColumn();
    OrderController::checkout();
    scenarioAssert($createdOrderId > 0, 'La validation du panier n’a pas créé de commande.');
    scenarioAssert(
        Flight::$redirectUrl === $firstOrderRedirect,
        'La nouvelle tentative de validation n’a pas repris la même commande.'
    );
    scenarioAssert(
        (int) $pdo->query('SELECT COUNT(*) FROM orders')->fetchColumn() === $orderCount,
        'La nouvelle tentative de validation a créé une commande en double.'
    );
    scenarioAssert(
        (int) $pdo->query('SELECT stock FROM products WHERE id = 3')->fetchColumn() === $stock,
        'La nouvelle tentative de validation a réservé le stock une seconde fois.'
    );
});

scenarioStep('Filtrage et tri de la liste des commandes', static function () use (
    $registeredCustomerId,
    $orderId,
    $pdo
): void {
    $_SESSION['role'] = 'vendeuse';
    $_GET = [
        'q' => 'Scenario',
        'status' => 'en_attente',
        'sort' => 'total',
        'direction' => 'desc',
    ];
    Flight::$lastRender = null;
    OrderController::index();
    $filtered = Flight::$lastRender['data']['orders'] ?? [];
    $filteredOrderIds = array_map('intval', array_column($filtered, 'id'));
    scenarioAssert(count($filtered) === 2, 'Le filtre ne retourne pas les commandes créées pour le scénario.');
    scenarioAssert(
        in_array($orderId, $filteredOrderIds, true),
        'Le filtre ne retourne pas la commande de deux lignes du scénario.'
    );

    $sorted = (new OrderRepository($pdo))->paginate('', '', 20, 0, null, null, null, null, 'total', 'desc');
    $totals = array_map('intval', array_column($sorted, 'total_ariary'));
    $descending = $totals === array_values($totals);
    for ($index = 1; $index < count($totals); $index++) {
        $descending = $descending && $totals[$index - 1] >= $totals[$index];
    }
    scenarioAssert($descending, 'La liste triée par total n’est pas en ordre décroissant.');
    scenarioAssert($registeredCustomerId > 0, 'Le profil cliente n’a pas été conservé.');
});

scenarioStep('Historique visible après changement de statut', static function () use ($orderId): void {
    $_SESSION['role'] = 'vendeuse';
    $_SESSION['user_id'] = 2;
    scenarioAssert(
        (new OrderRepository())->updateStatus($orderId, 'confirme', 'non_paye', 2),
        'Le statut n’a pas été modifié.'
    );
    $history = (new OrderRepository())->statusHistory($orderId);
    scenarioAssert(count($history) === 2, 'L’historique ne contient pas la création et le changement.');
    scenarioAssert($history[0]['to_status'] === 'confirme', 'Le nouveau statut n’est pas affiché en premier.');
});

scenarioStep('Refus d’une action réservée à l’admin', static function () use (
    $registeredCustomerId,
    $csrfToken
): void {
    $_SESSION['role'] = 'cliente';
    $_SESSION['user_id'] = 3;
    $_POST = ['csrf_token' => $csrfToken];
    try {
        CustomerController::delete((string) $registeredCustomerId);
    } catch (ScenarioHalt $halt) {
        scenarioAssert($halt->status === 403, 'Le serveur n’a pas répondu 403 à l’action interdite.');
        return;
    }
    throw new RuntimeException('Une cliente a pu appeler la suppression réservée à l’admin.');
});

scenarioStep('Confirmation et suppression définitive sans dépendance', static function () use (
    $csrfToken,
    $pdo,
    $root
): void {
    $repository = new CustomerRepository($pdo);
    $customerId = $repository->create([
        'first_name' => 'Suppression',
        'last_name' => 'Test',
        'email' => '',
        'phone' => '',
        'address' => '',
    ]);
    $view = file_get_contents($root . '/app/views/customers/show.php');
    scenarioAssert(
        is_string($view) && str_contains($view, 'onsubmit="return confirm('),
        'La fiche cliente ne demande pas de confirmation explicite.'
    );
    $_SESSION['role'] = 'admin';
    $_SESSION['user_id'] = 1;
    $_POST = ['csrf_token' => $csrfToken];
    CustomerController::delete((string) $customerId);
    scenarioAssert($repository->find($customerId) === null, 'La cliente sans dépendance n’a pas été supprimée.');
    scenarioAssert(Flight::$redirectUrl === '/customers', 'La suppression réussie ne redirige pas vers la liste.');
});

scenarioStep('Tableau de bord avec indicateurs et graphique', static function () use ($orderId): void {
    $_SESSION['role'] = 'vendeuse';
    $_SESSION['user_id'] = 2;
    $today = date('Y-m-d');
    $_GET = ['period' => 'custom', 'date_from' => $today, 'date_to' => $today];
    Flight::$lastRender = null;
    DashboardController::index();
    $data = Flight::$lastRender['data'] ?? [];
    scenarioAssert(Flight::$lastRender['view'] === 'dashboard/index', 'La page du tableau de bord n’a pas été rendue.');
    scenarioAssert((int) $data['stats']['period_orders'] >= 1, 'La période ne compte pas la commande créée.');
    scenarioAssert(isset($data['stats']['today_orders']) && is_array($data['sales']), 'Les indicateurs ou le graphique sont absents.');
    scenarioAssert($orderId > 0, 'Aucune commande de scénario n’a été créée.');
});

scenarioStep('Changement du mot de passe avec vérification de l’ancien', static function () use (
    $registeredUserId,
    $registeredCustomerId,
    $testPassword,
    $newPassword,
    $csrfToken,
    $pdo
): void {
    $_SESSION['role'] = 'cliente';
    $_SESSION['user_id'] = $registeredUserId;
    $_SESSION['customer_id'] = $registeredCustomerId;
    $_POST = [
        'csrf_token' => $csrfToken,
        'current_password' => $testPassword,
        'new_password' => $newPassword,
        'confirm_password' => $newPassword,
    ];
    ProfileController::changePassword();
    $statement = $pdo->prepare('SELECT password_hash FROM users WHERE id = :id');
    $statement->execute(['id' => $registeredUserId]);
    $hash = $statement->fetchColumn();
    scenarioAssert(is_string($hash) && password_verify($newPassword, $hash), 'Le nouveau mot de passe n’est pas actif.');
    scenarioAssert(!password_verify($testPassword, $hash), 'L’ancien mot de passe est resté actif.');
});

echo 'Résultat : ' . ($scenarioFailures === 0 ? 'toutes les étapes ont réussi.' : $scenarioFailures . ' échec(s).') . PHP_EOL;
$exitCode = $scenarioFailures === 0 ? 0 : 1;
$_SESSION = [];
session_destroy();
ob_end_flush();
exit($exitCode);
