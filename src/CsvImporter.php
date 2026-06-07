<?php

declare(strict_types=1);

namespace CatchDesign\CustomerDirectory;

use RuntimeException;

final class CsvImporter
{
    private const COLUMNS = [
        'id',
        'first_name',
        'last_name',
        'email',
        'gender',
        'ip_address',
        'company',
        'city',
        'title',
        'website',
    ];

    public function import(string $csvPath = Database::CSV_PATH, string $databasePath = Database::DB_PATH): int
    {
        if (!is_readable($csvPath)) {
            throw new RuntimeException("CSV file is not readable: {$csvPath}");
        }

        $pdo = Database::connect($databasePath);
        Database::createSchema($pdo);

        $handle = fopen($csvPath, 'rb');
        if ($handle === false) {
            throw new RuntimeException("Unable to open CSV file: {$csvPath}");
        }

        $headers = fgetcsv($handle);
        if ($headers === false) {
            throw new RuntimeException('CSV file is empty.');
        }

        $headers[0] = preg_replace('/^\xEF\xBB\xBF/', '', (string) $headers[0]);
        $insert = $pdo->prepare(
            <<<'SQL'
            INSERT INTO customers (
                id, first_name, last_name, email, gender, ip_address,
                company, city, title, website
            )
            VALUES (
                :id, :first_name, :last_name, :email, :gender, :ip_address,
                :company, :city, :title, :website
            )
            SQL
        );

        $count = 0;
        $pdo->beginTransaction();
        $pdo->exec('DELETE FROM customers');

        while (($row = fgetcsv($handle)) !== false) {
            $record = array_combine($headers, $row);
            if ($record === false) {
                continue;
            }

            $params = [];
            foreach (self::COLUMNS as $column) {
                $params[':' . $column] = trim((string) ($record[$column] ?? ''));
            }

            $insert->execute($params);
            $count++;
        }

        $pdo->commit();
        fclose($handle);

        return $count;
    }
}
