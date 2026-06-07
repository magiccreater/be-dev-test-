<?php

declare(strict_types=1);

namespace CatchDesign\CustomerDirectory;

use InvalidArgumentException;
use PDO;

final class CustomerRepository
{
    private const SEARCH_FIELDS = ['first_name', 'last_name', 'email', 'company', 'city', 'title'];
    private const EXACT_FILTERS = ['city', 'company', 'gender'];

    public function __construct(private readonly PDO $pdo)
    {
    }

    /**
     * @param array<string, mixed> $query
     * @return array{data: array<int, array<string, mixed>>, meta: array<string, mixed>, links: array<string, int|null>}
     */
    public function list(array $query): array
    {
        $page = $this->positiveInt($query['page'] ?? null, 1, 'page');
        $limit = $this->positiveInt($query['limit'] ?? null, 20, 'limit');

        if ($limit > 100) {
            throw new InvalidArgumentException('limit must be between 1 and 100');
        }

        [$whereSql, $values] = $this->buildFilters($query);
        $countStatement = $this->pdo->prepare("SELECT COUNT(*) FROM customers {$whereSql}");
        $countStatement->execute($values);
        $total = (int) $countStatement->fetchColumn();

        $offset = ($page - 1) * $limit;
        $statement = $this->pdo->prepare(
            <<<SQL
            SELECT id, first_name, last_name, email, gender, ip_address,
                   company, city, title, website
            FROM customers
            {$whereSql}
            ORDER BY last_name COLLATE NOCASE, first_name COLLATE NOCASE, id
            LIMIT :limit OFFSET :offset
            SQL
        );

        foreach ($values as $name => $value) {
            $statement->bindValue($name, $value);
        }

        $statement->bindValue(':limit', $limit, PDO::PARAM_INT);
        $statement->bindValue(':offset', $offset, PDO::PARAM_INT);
        $statement->execute();

        $totalPages = $total > 0 ? (int) ceil($total / $limit) : 0;

        return [
            'data' => $statement->fetchAll(),
            'meta' => [
                'page' => $page,
                'limit' => $limit,
                'total' => $total,
                'total_pages' => $totalPages,
                'has_next' => $page < $totalPages,
                'has_previous' => $page > 1 && $totalPages > 0,
            ],
            'links' => [
                'next' => $page < $totalPages ? $page + 1 : null,
                'previous' => $page > 1 && $totalPages > 0 ? $page - 1 : null,
            ],
        ];
    }

    /**
     * @param array<string, mixed> $query
     * @return array{0: string, 1: array<string, string>}
     */
    private function buildFilters(array $query): array
    {
        $clauses = [];
        $values = [];

        $search = $this->stringValue($query['search'] ?? null);
        if ($search !== '') {
            $clauses[] = '(' . implode(' OR ', array_map(
                static fn (string $field): string => "{$field} LIKE :search",
                self::SEARCH_FIELDS
            )) . ')';
            $values[':search'] = '%' . $search . '%';
        }

        foreach (self::EXACT_FILTERS as $field) {
            $value = $this->stringValue($query[$field] ?? null);
            if ($value !== '') {
                $placeholder = ':' . $field;
                $clauses[] = "{$field} = {$placeholder}";
                $values[$placeholder] = $value;
            }
        }

        return [
            $clauses === [] ? '' : 'WHERE ' . implode(' AND ', $clauses),
            $values,
        ];
    }

    private function positiveInt(mixed $value, int $default, string $field): int
    {
        if ($value === null || $value === '') {
            return $default;
        }

        $parsed = filter_var($value, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
        if ($parsed === false) {
            throw new InvalidArgumentException("{$field} must be a positive integer");
        }

        return $parsed;
    }

    private function stringValue(mixed $value): string
    {
        if (is_array($value)) {
            $value = reset($value);
        }

        return trim((string) ($value ?? ''));
    }
}
