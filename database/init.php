<?php

declare(strict_types=1);

$databaseDirectory = __DIR__;
$databaseFile = $databaseDirectory . '/saxia.sqlite';
$schemaFile = $databaseDirectory . '/schema.sql';
$seedFile = $databaseDirectory . '/seed.sql';

foreach ([$schemaFile, $seedFile] as $file) {
    if (!is_readable($file)) {
        fwrite(STDERR, "Fichier SQL introuvable : {$file}" . PHP_EOL);
        exit(1);
    }
}

try {
    $isNewDatabase = !file_exists($databaseFile);
    $pdo = new PDO('sqlite:' . $databaseFile);
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
    $pdo->exec(file_get_contents($schemaFile));
    $productColumns = $pdo->query('PRAGMA table_info(products)')->fetchAll(PDO::FETCH_COLUMN, 1);
    if (!in_array('image_path', $productColumns, true)) {
        $pdo->exec('ALTER TABLE products ADD COLUMN image_path TEXT');
    }
    if ($isNewDatabase) {
        $pdo->exec(file_get_contents($seedFile));
    }

    echo ($isNewDatabase ? 'Base SQLite créée : ' : 'Base SQLite mise à jour sans perte de données : ') . $databaseFile . PHP_EOL;
    echo 'Tables vérifiées : ' . $pdo->query(
        "SELECT COUNT(*) FROM sqlite_master WHERE type = 'table' AND name NOT LIKE 'sqlite_%'"
    )->fetchColumn() . PHP_EOL;
} catch (PDOException $exception) {
    fwrite(STDERR, 'Erreur SQLite : ' . $exception->getMessage() . PHP_EOL);
    exit(1);
}
