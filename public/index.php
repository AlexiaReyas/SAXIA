<?php

declare(strict_types=1);

require_once __DIR__ . '/../vendor/autoload.php';

$cookieParameters = session_get_cookie_params();
session_set_cookie_params([
    'lifetime' => 0,
    'path' => $cookieParameters['path'] ?: '/',
    'domain' => $cookieParameters['domain'],
    'secure' => !empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off',
    'httponly' => true,
    'samesite' => 'Lax',
]);
session_start();
$now = time();
$authenticated = isset($_SESSION['role']);
$idleExpired = $authenticated && isset($_SESSION['last_activity_at']) &&
    $now - (int) $_SESSION['last_activity_at'] > 1800;
$absoluteExpired = $authenticated && isset($_SESSION['authenticated_at']) &&
    $now - (int) $_SESSION['authenticated_at'] > 28800;
if ($idleExpired || $absoluteExpired) {
    $_SESSION = [];
    session_regenerate_id(true);
    $_SESSION['flash_error'] = 'Votre session a expiré. Reconnectez-vous.';
}
if (isset($_SESSION['role'])) {
    $_SESSION['authenticated_at'] = (int) ($_SESSION['authenticated_at'] ?? $now);
    $_SESSION['last_activity_at'] = $now;
}

require_once __DIR__ . '/../app/routes.php';

Flight::start();
