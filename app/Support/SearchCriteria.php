<?php

declare(strict_types=1);

namespace App\Support;

use InvalidArgumentException;

final class SearchCriteria
{
    /**
     * @param array<string, mixed> $filters
     * @param array<string, string> $sort
     */
    public function __construct(
        private readonly array $filters = [],
        private readonly array $sort = [],
        private readonly ?int $limit = null,
        private readonly ?int $offset = null,
        private readonly ?string $search = null
    ) {
        $this->validatePagination();
        $this->validateSort();
    }

    /**
     * @return array<string, mixed>
     */
    public function filters(): array
    {
        return $this->filters;
    }

    /**
     * Get one filter value.
     */
    public function filter(string $key, mixed $default = null): mixed
    {
        return $this->filters[$key] ?? $default;
    }

    /**
     * Check whether a filter exists.
     */
    public function hasFilter(string $key): bool
    {
        return array_key_exists($key, $this->filters);
    }

    /**
     * @return array<string, string>
     */
    public function sort(): array
    {
        return $this->sort;
    }

    /**
     * Get one sort direction.
     */
    public function sortBy(string $key, ?string $default = null): ?string
    {
        return $this->sort[$key] ?? $default;
    }

    /**
     * Check whether a sort definition exists.
     */
    public function hasSort(string $key): bool
    {
        return array_key_exists($key, $this->sort);
    }

    /**
     * Get the free-text search term.
     */
    public function search(): ?string
    {
        return $this->search;
    }

    /**
     * Check whether a non-empty search term exists.
     */
    public function hasSearch(): bool
    {
        return $this->search !== null
            && trim($this->search) !== '';
    }

    /**
     * Get maximum number of records.
     */
    public function limit(): ?int
    {
        return $this->limit;
    }

    /**
     * Get record offset.
     */
    public function offset(): ?int
    {
        return $this->offset;
    }

    /**
     * Check whether pagination information exists.
     */
    public function hasPagination(): bool
    {
        return $this->limit !== null
            || $this->offset !== null;
    }

    /**
     * Create a new criteria object with additional filters.
     *
     * @param array<string, mixed> $filters
     */
    public function withFilters(array $filters): self
    {
        return new self(
            array_merge($this->filters, $filters),
            $this->sort,
            $this->limit,
            $this->offset,
            $this->search
        );
    }

    /**
     * Create a new criteria object with a search term.
     */
    public function withSearch(?string $search): self
    {
        return new self(
            $this->filters,
            $this->sort,
            $this->limit,
            $this->offset,
            $search
        );
    }

    /**
     * Create a new criteria object with sorting.
     *
     * @param array<string, string> $sort
     */
    public function withSort(array $sort): self
    {
        return new self(
            $this->filters,
            $sort,
            $this->limit,
            $this->offset,
            $this->search
        );
    }

    /**
     * Create a new criteria object with pagination.
     */
    public function withPagination(
        ?int $limit,
        ?int $offset = null
    ): self {
        return new self(
            $this->filters,
            $this->sort,
            $limit,
            $offset,
            $this->search
        );
    }

    /**
     * Return the complete criteria as an array.
     *
     * @return array{
     *     filters: array<string, mixed>,
     *     sort: array<string, string>,
     *     search: ?string,
     *     limit: ?int,
     *     offset: ?int
     * }
     */
    public function toArray(): array
    {
        return [
            'filters' => $this->filters,
            'sort' => $this->sort,
            'search' => $this->search,
            'limit' => $this->limit,
            'offset' => $this->offset,
        ];
    }

    /**
     * Validate pagination values.
     */
    private function validatePagination(): void
    {
        if ($this->limit !== null && $this->limit < 1) {
            throw new InvalidArgumentException(
                'Search criteria limit must be greater than zero.'
            );
        }

        if ($this->offset !== null && $this->offset < 0) {
            throw new InvalidArgumentException(
                'Search criteria offset cannot be negative.'
            );
        }
    }

    /**
     * Validate sort directions.
     *
     * Column names themselves are intentionally not validated here.
     * Repositories must whitelist allowed sortable columns.
     */
    private function validateSort(): void
    {
        foreach ($this->sort as $column => $direction) {
            if (!is_string($column) || trim($column) === '') {
                throw new InvalidArgumentException(
                    'Search criteria sort column cannot be empty.'
                );
            }

            if (!is_string($direction)) {
                throw new InvalidArgumentException(
                    'Search criteria sort direction must be a string.'
                );
            }

            $normalizedDirection = strtoupper(trim($direction));

            if (!in_array($normalizedDirection, ['ASC', 'DESC'], true)) {
                throw new InvalidArgumentException(
                    sprintf(
                        'Invalid sort direction for "%s".',
                        $column
                    )
                );
            }
        }
    }
}