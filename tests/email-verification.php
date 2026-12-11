<?php

declare(strict_types=1);

require_once dirname(__DIR__) . '/app/models/Database.php';
require_once dirname(__DIR__) . '/app/models/EmailVerificationService.php';

$pdo = new PDO('sqlite::memory:');
Database::setConnection($pdo);
$root = dirname(__DIR__);
$pdo->exec(file_get_contents($root . '/database/schema.sql'));
$pdo->exec(file_get_contents($root . '/database/seed.sql'));

$insert = $pdo->prepare(
    "INSERT INTO users (email, password_hash, role)
     VALUES (:email, :password_hash, 'cliente')"
);
$insert->execute([
    'email' => 'unverified@example.test',
    'password_hash' => password_hash('temporary-test-password', PASSWORD_DEFAULT),
]);
$userId = (int) $pdo->lastInsertId();

$token = EmailVerificationService::issue($userId);
$storedHash = $pdo->query(
    'SELECT token_hash FROM email_verification_tokens WHERE user_id = ' . $userId
)->fetchColumn();
if (!is_string($storedHash) || hash_equals($token, $storedHash) ||
    !hash_equals(hash('sha256', $token), $storedHash)) {
    throw new RuntimeException('Le jeton de confirmation doit être stocké sous forme hachée.');
}
if (!EmailVerificationService::isValid($token)) {
    throw new RuntimeException('Le jeton de confirmation devrait être valide avant usage.');
}
if (EmailVerificationService::verify($token) !== $userId) {
    throw new RuntimeException('Le jeton valide n’a pas confirmé le compte.');
}
if (EmailVerificationService::verify($token) !== null) {
    throw new RuntimeException('Le jeton de confirmation a été accepté une seconde fois.');
}

$expiredToken = EmailVerificationService::issue($userId);
$pdo->exec(
    "UPDATE email_verification_tokens SET expires_at = datetime('now', '-1 second')
     WHERE user_id = {$userId}"
);
if (EmailVerificationService::verify($expiredToken) !== null) {
    throw new RuntimeException('Un jeton expiré ne doit pas confirmer une adresse.');
}

echo "PASS: confirmation d’adresse avec jeton haché, expirant et à usage unique." . PHP_EOL;
