<?php
declare(strict_types=1);

// Loaded only when the order form is submitted (see public/index.php).

require_once __DIR__ . '/common.php';

/** Create or return the local SQLite database connection and orders table. */
function db(): PDO
{
    static $pdo = null;
    if ($pdo instanceof PDO) {
        return $pdo;
    }

    $pdo = new PDO('sqlite:' . storage_dir() . '/bakery.sqlite', null, null, [
        PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
        PDO::ATTR_EMULATE_PREPARES   => false,
    ]);
    $pdo->exec('PRAGMA busy_timeout = 5000');
    $pdo->exec(
        'CREATE TABLE IF NOT EXISTS orders (
            id          INTEGER PRIMARY KEY AUTOINCREMENT,
            name        TEXT NOT NULL,
            email       TEXT NOT NULL,
            phone       TEXT,
            items       TEXT NOT NULL,
            pickup_date TEXT NOT NULL,
            notes       TEXT,
            status      TEXT NOT NULL DEFAULT \'pending\',
            created_at  TEXT NOT NULL DEFAULT CURRENT_TIMESTAMP
        )'
    );

    return $pdo;
}
