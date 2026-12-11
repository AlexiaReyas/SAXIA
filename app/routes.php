<?php

declare(strict_types=1);

require_once __DIR__ . '/controllers/AuthController.php';
require_once __DIR__ . '/controllers/EmailVerificationController.php';
require_once __DIR__ . '/controllers/PreferencesController.php';
require_once __DIR__ . '/controllers/TrashController.php';
require_once __DIR__ . '/controllers/CustomerController.php';
require_once __DIR__ . '/controllers/CatalogController.php';
require_once __DIR__ . '/controllers/OrderController.php';
require_once __DIR__ . '/controllers/DashboardController.php';
require_once __DIR__ . '/controllers/ProfileController.php';
require_once __DIR__ . '/controllers/PasswordResetController.php';
require_once __DIR__ . '/controllers/AuditController.php';
require_once __DIR__ . '/helpers.php';

function csrf_token(): string
{
    if (!isset($_SESSION['csrf_token'])) {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf_token'];
}

function new_request_key(): string
{
    return bin2hex(random_bytes(32));
}

function verify_csrf(): bool
{
    $submitted = (string) ($_POST['csrf_token'] ?? '');
    return $submitted !== '' &&
        isset($_SESSION['csrf_token']) &&
        hash_equals($_SESSION['csrf_token'], $submitted);
}

function is_valid_iso_date(string $value): bool
{
    if ($value === '') {
        return true;
    }

    $date = DateTimeImmutable::createFromFormat('!Y-m-d', $value);
    $errors = DateTimeImmutable::getLastErrors();
    return $date !== false && $date->format('Y-m-d') === $value &&
        ($errors === false || ($errors['warning_count'] === 0 && $errors['error_count'] === 0));
}

function aria_error_attributes(mixed $error, string $errorId): string
{
    if (!is_string($error) || $error === '') {
        return '';
    }

    return 'aria-describedby="' . htmlspecialchars($errorId, ENT_QUOTES, 'UTF-8') . '" aria-invalid="true"';
}

function require_role(array $roles): void
{
    $role = $_SESSION['role'] ?? null;

    if (!is_string($role) || !in_array($role, $roles, true)) {
        forbidden();
    }
}

function forbidden(string $message = 'Votre rôle ne permet pas cette action.'): never
{
    Flight::halt(403, Flight::view()->fetch('errors/403', ['message' => $message]));
}

Flight::map('notFound', function () {
    http_response_code(404);
    Flight::response()->status(404);
    Flight::render('errors/404');
});

Flight::map('error', function (Throwable $exception) {
    error_log((string) $exception);
    http_response_code(500);
    Flight::response()->status(500);
    Flight::render('errors/500');
});

Flight::set('flight.views.path', __DIR__ . '/views');
define('APP_VIEW_PATH', __DIR__ . '/views');

Flight::route('GET /', function () {
    CatalogController::home();
});

Flight::route('GET /register', [AuthController::class, 'registerForm']);
Flight::route('POST /register', [AuthController::class, 'register']);
Flight::route('GET /login', [AuthController::class, 'loginForm']);
Flight::route('POST /login', [AuthController::class, 'login']);
Flight::route('POST /logout', [AuthController::class, 'logout']);
Flight::route('GET /verify-email', [EmailVerificationController::class, 'show']);
Flight::route('POST /verify-email', [EmailVerificationController::class, 'verify']);
Flight::route('GET /verify-email/resend', [EmailVerificationController::class, 'resendForm']);
Flight::route('POST /verify-email/resend', [EmailVerificationController::class, 'resend']);
Flight::route('GET /preferences', [PreferencesController::class, 'show']);
Flight::route('POST /preferences', [PreferencesController::class, 'update']);
Flight::route('GET /forgot-password', [PasswordResetController::class, 'requestForm']);
Flight::route('POST /forgot-password', [PasswordResetController::class, 'request']);
Flight::route('GET /reset-password', [PasswordResetController::class, 'resetForm']);
Flight::route('POST /reset-password', [PasswordResetController::class, 'reset']);

Flight::route('GET /customers', [CustomerController::class, 'index']);
Flight::route('GET /customers/create', [CustomerController::class, 'createForm']);
Flight::route('POST /customers', [CustomerController::class, 'create']);
Flight::route('GET /customers/@id', [CustomerController::class, 'show']);
Flight::route('GET /customers/@id/edit', [CustomerController::class, 'editForm']);
Flight::route('POST /customers/@id', [CustomerController::class, 'update']);
Flight::route('POST /customers/@id/delete', [CustomerController::class, 'delete']);

Flight::route('GET /catalog', [CatalogController::class, 'publicIndex']);
Flight::route('GET /catalog/@id', [CatalogController::class, 'publicShow']);

Flight::route('GET /categories', [CatalogController::class, 'categories']);
Flight::route('GET /categories/create', [CatalogController::class, 'categoryForm']);
Flight::route('POST /categories', [CatalogController::class, 'saveCategory']);
Flight::route('GET /categories/@id/edit', [CatalogController::class, 'categoryForm']);
Flight::route('POST /categories/@id', [CatalogController::class, 'saveCategory']);
Flight::route('POST /categories/@id/delete', [CatalogController::class, 'deleteCategory']);

Flight::route('GET /products', [CatalogController::class, 'products']);
Flight::route('GET /products/create', [CatalogController::class, 'productForm']);
Flight::route('POST /products', [CatalogController::class, 'saveProduct']);
Flight::route('GET /products/@id/edit', [CatalogController::class, 'productForm']);
Flight::route('POST /products/@id', [CatalogController::class, 'saveProduct']);
Flight::route('POST /products/@id/delete', [CatalogController::class, 'deleteProduct']);

Flight::route('GET /orders', [OrderController::class, 'index']);
Flight::route('GET /orders/create', [OrderController::class, 'createForm']);
Flight::route('POST /orders', [OrderController::class, 'create']);
Flight::route('GET /orders/new', [OrderController::class, 'customerCreateForm']);
Flight::route('POST /orders/new', [OrderController::class, 'customerCreate']);
Flight::route('GET /cart', [OrderController::class, 'cart']);
Flight::route('POST /cart/items', [OrderController::class, 'addToCart']);
Flight::route('POST /cart/update', [OrderController::class, 'updateCart']);
Flight::route('POST /cart/checkout', [OrderController::class, 'checkout']);
Flight::route('GET /orders/@id', [OrderController::class, 'show']);
Flight::route('POST /orders/@id/status', [OrderController::class, 'updateStatus']);
Flight::route('POST /orders/@id/simulate-payment', [OrderController::class, 'simulatePayment']);

Flight::route('GET /dashboard', [DashboardController::class, 'index']);
Flight::route('GET /profile', [ProfileController::class, 'show']);
Flight::route('POST /profile', [ProfileController::class, 'update']);
Flight::route('POST /profile/password', [ProfileController::class, 'changePassword']);
Flight::route('GET /admin/audit', [AuditController::class, 'index']);
Flight::route('GET /admin/trash', [TrashController::class, 'index']);
Flight::route('POST /admin/trash/@type/@id/restore', [TrashController::class, 'restore']);
Flight::route('POST /admin/trash/@type/@id/delete', [TrashController::class, 'permanentlyDelete']);

Flight::route('GET /admin', function () {
    require_role(['admin']);
    Flight::json(['message' => 'Zone administrateur']);
});
