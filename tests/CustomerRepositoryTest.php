<?php

declare(strict_types=1);

use CatchDesign\CustomerDirectory\CustomerRepository;
use CatchDesign\CustomerDirectory\Database;

require __DIR__ . '/../src/bootstrap.php';

$pdo = Database::connect(':memory:');
Database::createSchema($pdo);

$pdo->exec(
    <<<'SQL'
    INSERT INTO customers (
        id, first_name, last_name, email, gender, ip_address,
        company, city, title, website
    )
    VALUES
    (1, 'Ada', 'Lovelace', 'ada@example.com', 'Female', '10.0.0.1', 'Analytical', 'London', 'Engineer', 'https://example.com/a'),
    (2, 'Grace', 'Hopper', 'grace@example.com', 'Female', '10.0.0.2', 'Compiler Co', 'New York', 'Admiral', 'https://example.com/g'),
    (3, 'Alan', 'Turing', 'alan@example.com', 'Male', '10.0.0.3', 'Bletchley', 'London', 'Cryptanalyst', 'https://example.com/t')
    SQL
);

$repository = new CustomerRepository($pdo);

$page = $repository->list(['page' => '1', 'limit' => '2']);
assertSame(3, $page['meta']['total'], 'total count');
assertSame(2, $page['meta']['total_pages'], 'page count');
assertSame(true, $page['meta']['has_next'], 'has next');
assertSame(2, count($page['data']), 'page size');

$filtered = $repository->list(['search' => 'engineer', 'city' => 'London']);
assertSame(1, $filtered['meta']['total'], 'filtered total');
assertSame('ada@example.com', $filtered['data'][0]['email'], 'filtered row');

assertThrows(static fn () => $repository->list(['limit' => '101']), InvalidArgumentException::class, 'rejects large limit');

echo "All PHP repository tests passed." . PHP_EOL;

function assertSame(mixed $expected, mixed $actual, string $message): void
{
    if ($expected !== $actual) {
        throw new RuntimeException("{$message}: expected " . var_export($expected, true) . ', got ' . var_export($actual, true));
    }
}

/**
 * @param callable(): void $callback
 */
function assertThrows(callable $callback, string $className, string $message): void
{
    try {
        $callback();
    } catch (Throwable $exception) {
        if ($exception instanceof $className) {
            return;
        }

        throw new RuntimeException("{$message}: expected {$className}, got " . $exception::class);
    }

    throw new RuntimeException("{$message}: no exception was thrown");
}
