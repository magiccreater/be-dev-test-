<?php

declare(strict_types=1);

use CatchDesign\CustomerDirectory\CsvImporter;
use CatchDesign\CustomerDirectory\Database;

require __DIR__ . '/src/bootstrap.php';

$count = (new CsvImporter())->import();

echo "Imported {$count} customers into " . Database::DB_PATH . PHP_EOL;
