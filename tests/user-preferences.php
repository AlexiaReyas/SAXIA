<?php

declare(strict_types=1);

require_once dirname(__DIR__) . '/app/models/UserPreferenceRepository.php';

$pdo = new PDO('sqlite::memory:');
$pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
$pdo->setAttribute(PDO::ATTR_DEFAULT_FETCH_MODE, PDO::FETCH_ASSOC);
$pdo->exec('PRAGMA foreign_keys = ON');
$pdo->exec(file_get_contents(dirname(__DIR__) . '/database/schema.sql'));
$pdo->exec(
    "INSERT INTO users (email, password_hash, role)
     VALUES ('preferences@example.test', 'test-hash', 'cliente')"
);
$userId = (int) $pdo->lastInsertId();
$preferences = new UserPreferenceRepository($pdo);

$default = $preferences->forUser($userId);
if ($default['language'] !== 'fr' || (int) $default['notifications_enabled'] !== 1) {
    throw new RuntimeException('Les préférences par défaut sont incorrectes.');
}

$preferences->save($userId, 'en', false);
$saved = $preferences->forUser($userId);
if ($saved['language'] !== 'en' || (int) $saved['notifications_enabled'] !== 0) {
    throw new RuntimeException('Les préférences sauvegardées ne sont pas persistées.');
}

echo "PASS: préférences par utilisateur persistées côté base de données." . PHP_EOL;
