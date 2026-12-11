<?php

declare(strict_types=1);

$databaseDirectory = __DIR__;
$databaseFile = $databaseDirectory . '/saxia.sqlite';
$schemaFile = $databaseDirectory . '/schema.sql';
$seedFile = $databaseDirectory . '/seed.sql';

function hasLegacyCustomerEmailUniqueIndex(PDO $pdo): bool
{
    $indexes = $pdo->query("PRAGMA index_list('customers')")->fetchAll(PDO::FETCH_ASSOC);
    foreach ($indexes as $index) {
        if ((int) $index['unique'] !== 1 || (int) ($index['partial'] ?? 0) === 1) {
            continue;
        }

        $indexName = str_replace('"', '""', (string) $index['name']);
        $columns = $pdo->query('PRAGMA index_info("' . $indexName . '")')->fetchAll(PDO::FETCH_COLUMN, 2);
        if ($columns === ['email']) {
            return true;
        }
    }

    return false;
}

function migrateCustomerEmailUniqueness(PDO $pdo): void
{
    if (!hasLegacyCustomerEmailUniqueIndex($pdo)) {
        return;
    }

    $pdo->exec('PRAGMA foreign_keys = OFF');
    try {
        $pdo->beginTransaction();
        $pdo->exec(
            'CREATE TABLE customers_new (
                id INTEGER PRIMARY KEY AUTOINCREMENT,
                first_name TEXT NOT NULL,
                last_name TEXT NOT NULL,
                email TEXT,
                phone TEXT,
                address TEXT,
                is_active INTEGER NOT NULL DEFAULT 1 CHECK (is_active IN (0, 1)),
                created_at TEXT NOT NULL DEFAULT CURRENT_TIMESTAMP,
                updated_at TEXT NOT NULL DEFAULT CURRENT_TIMESTAMP,
                deleted_at TEXT
            )'
        );
        $pdo->exec(
            'INSERT INTO customers_new (
                id, first_name, last_name, email, phone, address,
                is_active, created_at, updated_at, deleted_at
            )
            SELECT id, first_name, last_name, email, phone, address,
                   is_active, created_at, updated_at, deleted_at
            FROM customers'
        );
        $pdo->exec('DROP TABLE customers');
        $pdo->exec('ALTER TABLE customers_new RENAME TO customers');
        $pdo->exec('CREATE INDEX IF NOT EXISTS idx_customers_name ON customers(last_name, first_name)');
        $pdo->exec(
            'CREATE UNIQUE INDEX IF NOT EXISTS idx_customers_email_active
             ON customers(email)
             WHERE email IS NOT NULL AND deleted_at IS NULL'
        );
        $pdo->commit();
    } catch (Throwable $exception) {
        if ($pdo->inTransaction()) {
            $pdo->rollBack();
        }
        throw $exception;
    } finally {
        $pdo->exec('PRAGMA foreign_keys = ON');
    }
}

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
    migrateCustomerEmailUniqueness($pdo);
    $pdo->exec(
        'CREATE UNIQUE INDEX IF NOT EXISTS idx_customers_email_active
         ON customers(email)
         WHERE email IS NOT NULL AND deleted_at IS NULL'
    );
    $userColumns = $pdo->query('PRAGMA table_info(users)')->fetchAll(PDO::FETCH_COLUMN, 1);
    if (!in_array('email_verified_at', $userColumns, true)) {
        $pdo->exec('ALTER TABLE users ADD COLUMN email_verified_at TEXT');
        $pdo->exec('UPDATE users SET email_verified_at = CURRENT_TIMESTAMP');
    }
    $productColumns = $pdo->query('PRAGMA table_info(products)')->fetchAll(PDO::FETCH_COLUMN, 1);
    if (!in_array('image_path', $productColumns, true)) {
        $pdo->exec('ALTER TABLE products ADD COLUMN image_path TEXT');
    }
    $pdo->exec(
        'INSERT INTO order_status_history (
            order_id, from_status, to_status, from_payment_status, to_payment_status, changed_by, created_at
         )
         SELECT o.id, NULL, o.status, NULL, o.payment_status, o.created_by, o.created_at
         FROM orders o
         WHERE NOT EXISTS (
            SELECT 1 FROM order_status_history h WHERE h.order_id = o.id
         )'
    );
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
