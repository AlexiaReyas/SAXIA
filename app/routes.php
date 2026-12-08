<?php

declare(strict_types=1);

require_once __DIR__ . '/controllers/AuthController.php';
require_once __DIR__ . '/controllers/CustomerController.php';

function csrf_token(): string
{
    if (!isset($_SESSION['csrf_token'])) {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf_token'];
}

function verify_csrf(): bool
{
    $submitted = (string) ($_POST['csrf_token'] ?? '');
    return $submitted !== '' &&
        isset($_SESSION['csrf_token']) &&
        hash_equals($_SESSION['csrf_token'], $submitted);
}

function require_role(array $roles): void
{
    $role = $_SESSION['role'] ?? null;

    if (!is_string($role) || !in_array($role, $roles, true)) {
        Flight::halt(403, 'Accès interdit');
    }
}

Flight::map('notFound', function () {
    Flight::response()->status(404);
    Flight::render('errors/404');
});

Flight::map('error', function (Throwable $exception) {
    Flight::response()->status(500);
    Flight::render('errors/500');
});

Flight::set('flight.views.path', __DIR__ . '/views');

Flight::route('GET /', function () {
    Flight::render('hello', ['title' => 'Saxia']);
});

Flight::route('GET /register', [AuthController::class, 'registerForm']);
Flight::route('POST /register', [AuthController::class, 'register']);
Flight::route('GET /login', [AuthController::class, 'loginForm']);
Flight::route('POST /login', [AuthController::class, 'login']);
Flight::route('POST /logout', [AuthController::class, 'logout']);

Flight::route('GET /customers', [CustomerController::class, 'index']);
Flight::route('GET /customers/create', [CustomerController::class, 'createForm']);
Flight::route('POST /customers', [CustomerController::class, 'create']);
Flight::route('GET /customers/@id', [CustomerController::class, 'show']);
Flight::route('GET /customers/@id/edit', [CustomerController::class, 'editForm']);
Flight::route('POST /customers/@id', [CustomerController::class, 'update']);
Flight::route('POST /customers/@id/delete', [CustomerController::class, 'delete']);

Flight::route('GET /admin', function () {
    require_role(['admin']);
    Flight::json(['message' => 'Zone administrateur']);
});
