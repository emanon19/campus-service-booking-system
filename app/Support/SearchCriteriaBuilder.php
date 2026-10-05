<?php

declare(strict_types=1);

namespace App\Support;

use InvalidArgumentException;

final class SearchCriteriaBuilder
{
    /**
     * @var array<string, string>
     */
    private array $allowedSortColumns = [];

    /**
     * @var array<string, string>
     */
    private array $searchColumns = [];

    /**
     * @param array<string, string> $allowedSortColumns
     * @param array<int, string> $searchColumns
     */
    public function __construct(
        array $allowedSortColumns = [],
        array $searchColumns = []
    ) {
        $this->allowedSortColumns = $allowedSortColumns;

        foreach ($searchColumns as $column) {
            if (!is_string($column) || trim($column) === '') {
                throw new InvalidArgumentException(
                    'Search column names cannot be empty.'
                );
            }
        }

        $this->searchColumns = array_values($searchColumns);
    }

    /**
     * Build WHERE conditions from equality filters.
     *
     * @param array<string, mixed> $filters
     * @param array<string, string> $columnMap
     * @return array{
     *     sql: string,
     *     parameters: array<string, mixed>
     * }
     */
    public function buildFilters(
        array $filters,
        array $columnMap
    ): array {
        $conditions = [];
        $parameters = [];

        foreach ($filters as $key => $value) {
            if (!array_key_exists($key, $columnMap)) {
                throw new InvalidArgumentException(
                    sprintf(
                        'Filter "%s" is not allowed.',
                        $key
                    )
                );
            }

            $parameter = 'filter_' . $key;

            $conditions[] = sprintf(
                '%s = :%s',
                $columnMap[$key],
                $parameter
            );

            $parameters[$parameter] = $value;
        }

        return [
            'sql' => $conditions !== []
                ? 'WHERE ' . implode(' AND ', $conditions)
                : '',
            'parameters' => $parameters,
        ];
    }

    /**
     * Build a free-text search condition.
     *
     * @return array{
     *     sql: string,
     *     parameters: array<string, mixed>
     * }
     */
    public function buildSearch(
        ?string $search,
        ?array $searchColumns = null
    ): array {
        if ($search === null || trim($search) === '') {
            return [
                'sql' => '',
                'parameters' => [],
            ];
        }

        $columns = $searchColumns ?? $this->searchColumns;

        if ($columns === []) {
            return [
                'sql' => '',
                'parameters' => [],
            ];
        }

        $conditions = [];

        foreach ($columns as $index => $column) {
            $parameter = 'search_' . $index;

            $conditions[] = sprintf(
                '%s ILIKE :%s',
                $column,
                $parameter
            );
        }

        $parameterCount = count($conditions);

        $parameters = [];

        for ($index = 0; $index < $parameterCount; $index++) {
            $parameters['search_' . $index] = '%' . trim($search) . '%';
        }

        return [
            'sql' => '(' . implode(' OR ', $conditions) . ')',
            'parameters' => $parameters,
        ];
    }

    /**
     * Build ORDER BY clause.
     */
    public function buildSort(SearchCriteria $criteria): string
    {
        if ($criteria->sort() === []) {
            return '';
        }

        $parts = [];

        foreach ($criteria->sort() as $column => $direction) {
            if (!array_key_exists($column, $this->allowedSortColumns)) {
                throw new InvalidArgumentException(
                    sprintf(
                        'Sort column "%s" is not allowed.',
                        $column
                    )
                );
            }

            $parts[] = sprintf(
                '%s %s',
                $this->allowedSortColumns[$column],
                strtoupper($direction)
            );
        }

        return 'ORDER BY ' . implode(', ', $parts);
    }

    /**
     * Build LIMIT/OFFSET clause.
     */
    public function buildPagination(SearchCriteria $criteria): string
    {
        $parts = [];

        if ($criteria->limit() !== null) {
            $parts[] = 'LIMIT ' . $criteria->limit();
        }

        if ($criteria->offset() !== null) {
            $parts[] = 'OFFSET ' . $criteria->offset();
        }

        return implode(' ', $parts);
    }
}