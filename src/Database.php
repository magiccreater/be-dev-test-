<?php

declare(strict_types=1);

namespace CatchDesign\CustomerDirectory;

use PDO;

final class Database
{
    public const ROOT_DIR = __DIR__ . '/..';
    public const CSV_PATH = self::ROOT_DIR . '/data/customers.csv';
    public const DB_PATH = self::ROOT_DIR . '/data/customers.sqlite3';

    public static function connect(?string $path = null): PDO
    {
        $databasePath = $path ?? self::DB_PATH;
        $directory = dirname($databasePath);

        if (!is_dir($directory)) {
            mkdir($directory, 0775, true);
        }

        $pdo = new PDO('sqlite:' . $databasePath);
        $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
        $pdo->setAttribute(PDO::ATTR_DEFAULT_FETCH_MODE, PDO::FETCH_ASSOC);

        return $pdo;
    }

    public static function createSchema(PDO $pdo): void
    {
        $pdo->exec(
            <<<'SQL'
            CREATE TABLE IF NOT EXISTS customers (
                id INTEGER PRIMARY KEY,
                first_name TEXT NOT NULL,
                last_name TEXT NOT NULL,
                email TEXT NOT NULL UNIQUE,
                gender TEXT,
                ip_address TEXT,
                company TEXT,
                city TEXT,
                title TEXT,
                website TEXT
            )
            SQL
        );

        $pdo->exec('CREATE INDEX IF NOT EXISTS idx_customers_name ON customers(last_name, first_name)');
        $pdo->exec('CREATE INDEX IF NOT EXISTS idx_customers_city ON customers(city)');
        $pdo->exec('CREATE INDEX IF NOT EXISTS idx_customers_company ON customers(company)');
        $pdo->exec('CREATE INDEX IF NOT EXISTS idx_customers_gender ON customers(gender)');
    }
}
