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

scenarioStep('Recréation du schéma et du seed fictif', static function () use ($pdo): void {
    $tableCount = (int) $pdo->query(
        "SELECT COUNT(*) FROM sqlite_master WHERE type = 'table' AND name NOT LIKE 'sqlite_%'"
    )->fetchColumn();
    $productNames = $pdo->query('SELECT name FROM products ORDER BY name')->fetchAll(PDO::FETCH_COLUMN);
    $expectedNames = ['Saxia Étoile', 'Saxia Nuit', 'Saxia Rose', 'Saxia Voyage'];
    sort($productNames, SORT_STRING);
    sort($expectedNames, SORT_STRING);
    scenarioAssert($tableCount === 12, 'Le schéma ne contient pas les douze tables attendues.');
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
    $csrfToken,
    $pdo
): void {
    foreach (['SMTP_HOST', 'SMTP_PORT', 'SMTP_USERNAME', 'SMTP_PASSWORD', 'MAIL_FROM_EMAIL'] as $name) {
        putenv($name);
    }
    $_POST = [
        'csrf_token' => $csrfToken,
        'email' => $testEmail,
        'first_name' => 'Scenario',
        'last_name' => 'Client',
        'password' => $testPassword,
    ];
    Flight::$lastRender = null;
    Flight::$redirectUrl = null;
    AuthController::register();

    $query = $pdo->prepare('SELECT id, password_hash, customer_id, email_verified_at FROM users WHERE email = :email');
    $query->execute(['email' => $testEmail]);
    $user = $query->fetch();
    scenarioAssert(is_array($user), 'Le compte inscrit est introuvable.');
    scenarioAssert(password_verify($testPassword, $user['password_hash']), 'Le mot de passe n’est pas haché correctement.');
    scenarioAssert($user['email_verified_at'] === null, 'Le compte devrait attendre la vérification de son adresse.');
    scenarioAssert(Flight::$redirectUrl === '/login', 'L’inscription ne redirige pas vers la connexion.');
    $registeredUserId = (int) $user['id'];
    $registeredCustomerId = (int) $user['customer_id'];
});

scenarioStep('Vérification de l’adresse avec un jeton à usage unique', static function () use (
    &$registeredUserId,
    $csrfToken,
    $pdo
): void {
    $token = bin2hex(random_bytes(32));
    $pdo->prepare('DELETE FROM email_verification_tokens WHERE user_id = :user_id')
        ->execute(['user_id' => $registeredUserId]);
    $insert = $pdo->prepare(
        "INSERT INTO email_verification_tokens (user_id, token_hash, expires_at)
         VALUES (:user_id, :token_hash, datetime('now', '+1 hour'))"
    );
    $insert->execute([
        'user_id' => $registeredUserId,
        'token_hash' => hash('sha256', $token),
    ]);
    $_POST = ['csrf_token' => $csrfToken, 'token' => $token];
    AuthController::verifyEmail();
    $verifiedAt = $pdo->query(
        'SELECT email_verified_at FROM users WHERE id = ' . (int) $registeredUserId
    )->fetchColumn();
    $usedAt = $pdo->query(
        'SELECT used_at FROM email_verification_tokens WHERE user_id = ' . (int) $registeredUserId
    )->fetchColumn();
    scenarioAssert(is_string($verifiedAt) && $verifiedAt !== '', 'L’adresse n’a pas été vérifiée.');
    scenarioAssert(is_string($usedAt) && $usedAt !== '', 'Le jeton n’a pas été consommé.');
});

scenarioStep('Refus serveur du formulaire cliente invalide', static function () use ($csrfToken, $pdo): void {
    $_SESSION['role'] = 'vendeuse';
    $_SESSION['user_id'] = 2;
    $before = (int) $pdo->query('SELECT COUNT(*) FROM customers')->fetchColumn();
    $_POST = [
        'csrf_token' => $csrfToken,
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

scenarioStep('Création d’une commande avec deux lignes', static function () use (
    &$orderId,
    $registeredCustomerId,
    $csrfToken,
    $pdo
): void {
    $_SESSION['role'] = 'vendeuse';
    $_SESSION['user_id'] = 2;
    $_POST = [
        'csrf_token' => $csrfToken,
        'submission_token' => bin2hex(random_bytes(32)),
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
    $pdo->prepare('UPDATE orders SET created_at = :created_at WHERE id = :id')
        ->execute(['created_at' => date('Y-m-d') . ' 12:00:00', 'id' => $orderId]);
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
    scenarioAssert(count($filtered) === 1, 'Le filtre ne retourne pas la commande du scénario uniquement.');
    scenarioAssert((int) $filtered[0]['id'] === $orderId, 'Le filtre a retourné une autre commande.');

    $sorted = (new OrderRepository($pdo))->paginate('', '', 20, 0, null, null, null, null, 'total', 'desc');
    $totals = array_map('intval', array_column($sorted, 'total_ariary'));
    $descending = $totals === array_values($totals);
    for ($index = 1; $index < count($totals); $index++) {
        $descending = $descending && $totals[$index - 1] >= $totals[$index];
    }
    scenarioAssert($descending, 'La liste triée par total n’est pas en ordre décroissant.');
    scenarioAssert($registeredCustomerId > 0, 'Le profil cliente n’a pas été conservé.');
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

scenarioStep('Accès admin requis pour la corbeille', static function (): void {
    $_SESSION['role'] = 'cliente';
    try {
        TrashController::index();
    } catch (ScenarioHalt $halt) {
        scenarioAssert($halt->status === 403, 'La corbeille n’a pas refusé l’accès au rôle cliente.');
        return;
    }
    throw new RuntimeException('Une cliente a pu consulter la corbeille.');
});

scenarioStep('Mise à la corbeille, restauration et suppression définitive', static function () use (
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
    scenarioAssert(Flight::$redirectUrl === '/admin/trash', 'La cliente n’a pas été envoyée vers la corbeille.');
    scenarioAssert(
        $pdo->query('SELECT deleted_at FROM customers WHERE id = ' . $customerId)->fetchColumn() !== false,
        'La cliente n’a pas été conservée avec deleted_at.'
    );
    TrashController::restore('customer', (string) $customerId);
    scenarioAssert($repository->find($customerId) !== null, 'La cliente n’a pas été restaurée.');
    CustomerController::delete((string) $customerId);
    TrashController::permanentlyDelete('customer', (string) $customerId);
    scenarioAssert(
        $pdo->query('SELECT 1 FROM customers WHERE id = ' . $customerId)->fetchColumn() === false,
        'La suppression définitive n’a pas effacé la cliente sans dépendance.'
    );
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
