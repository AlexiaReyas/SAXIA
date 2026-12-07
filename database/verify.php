<?php

declare(strict_types=1);

try {
    $pdo = new PDO('sqlite:' . __DIR__ . '/saxia.sqlite');
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);

    $counts = [
        'tables' => $pdo->query(
            "SELECT COUNT(*) FROM sqlite_master WHERE type = 'table' AND name NOT LIKE 'sqlite_%'"
        )->fetchColumn(),
        'clients' => $pdo->query('SELECT COUNT(*) FROM customers')->fetchColumn(),
        'produits' => $pdo->query('SELECT COUNT(*) FROM products')->fetchColumn(),
        'commandes' => $pdo->query('SELECT COUNT(*) FROM orders')->fetchColumn(),
    ];

    $hash = $pdo->query(
        "SELECT password_hash FROM users WHERE email = 'vendeuse@saxia.test'"
    )->fetchColumn();

    foreach ($counts as $label => $count) {
        echo ucfirst($label) . '=' . $count . PHP_EOL;
    }

    echo 'MotDePasse=' . (
        is_string($hash) && password_verify('Saxia2026!', $hash)
            ? 'valide'
            : 'invalide'
    ) . PHP_EOL;
} catch (PDOException $exception) {
    fwrite(STDERR, 'Erreur PDO : ' . $exception->getMessage() . PHP_EOL);
    exit(1);
}
