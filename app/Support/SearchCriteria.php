<?php

declare(strict_types=1);

namespace App\Support;

final class SearchCriteria
{
    /**
     * @param array<string, mixed> $filters
     * @param array<string, mixed> $sort
     */
    public function __construct(
        private readonly array $filters = [],
        private readonly array $sort = [],
        private readonly ?int $limit = null,
        private readonly ?int $offset = null,
        private readonly ?string $search = null
    ) {
        if ($this->limit !== null && $this->limit < 1) {
            throw new \InvalidArgumentException(
                'Search criteria limit must be greater than zero.'
            );
        }

        if ($this->offset !== null && $this->offset < 0) {
            throw new \InvalidArgumentException(
                'Search criteria offset cannot be negative.'
            );
        }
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
     * @return array<string, mixed>
     */
    public function sort(): array
    {
        return $this->sort;
    }

    /**
     * Get one sort definition.
     */
    public function sortBy(string $key, mixed $default = null): mixed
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
     * @param array<string, mixed> $sort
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
     *     sort: array<string, mixed>,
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
}