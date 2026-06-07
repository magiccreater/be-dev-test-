<?php

declare(strict_types=1);

use CatchDesign\CustomerDirectory\CustomerRepository;
use CatchDesign\CustomerDirectory\Database;

require __DIR__ . '/../src/bootstrap.php';

$path = parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH) ?: '/';

if ($path === '/health') {
    respond(['status' => 'ok']);
}

if ($path !== '/api/customers') {
    http_response_code(404);
    respond(['error' => 'Not found']);
}

try {
    $repository = new CustomerRepository(Database::connect());
    respond($repository->list($_GET));
} catch (InvalidArgumentException $exception) {
    http_response_code(400);
    respond(['error' => $exception->getMessage()]);
} catch (Throwable) {
    http_response_code(500);
    respond(['error' => 'Unable to load customers']);
}

/**
 * @param array<string, mixed> $payload
 */
function respond(array $payload): never
{
    header('Content-Type: application/json; charset=utf-8');
    header('Cache-Control: no-store');
    echo json_encode($payload, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE);
    exit;
}
