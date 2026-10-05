<?php

declare(strict_types=1);

namespace App\Support;

use InvalidArgumentException;

final class Pagination
{
    private int $page;
    private int $perPage;
    private int $total;

    public function __construct(
        int $page = 1,
        int $perPage = 20,
        int $total = 0
    ) {
        if ($page < 1) {
            throw new InvalidArgumentException(
                'Pagination page must be greater than or equal to 1.'
            );
        }

        if ($perPage < 1) {
            throw new InvalidArgumentException(
                'Pagination per-page value must be greater than zero.'
            );
        }

        if ($total < 0) {
            throw new InvalidArgumentException(
                'Pagination total cannot be negative.'
            );
        }

        $this->page = $page;
        $this->perPage = $perPage;
        $this->total = $total;
    }

    /**
     * Get the current page number.
     */
    public function page(): int
    {
        return $this->page;
    }

    /**
     * Get the number of records requested per page.
     */
    public function perPage(): int
    {
        return $this->perPage;
    }

    /**
     * Get the total number of records.
     */
    public function total(): int
    {
        return $this->total;
    }

    /**
     * Calculate the SQL OFFSET.
     */
    public function offset(): int
    {
        return ($this->page - 1) * $this->perPage;
    }

    /**
     * Calculate the total number of pages.
     */
    public function totalPages(): int
    {
        if ($this->total === 0) {
            return 0;
        }

        return (int) ceil($this->total / $this->perPage);
    }

    /**
     * Determine whether another page exists.
     */
    public function hasNextPage(): bool
    {
        return $this->page < $this->totalPages();
    }

    /**
     * Determine whether a previous page exists.
     */
    public function hasPreviousPage(): bool
    {
        return $this->page > 1 && $this->totalPages() > 0;
    }

    /**
     * Get the next page number.
     */
    public function nextPage(): ?int
    {
        return $this->hasNextPage()
            ? $this->page + 1
            : null;
    }

    /**
     * Get the previous page number.
     */
    public function previousPage(): ?int
    {
        return $this->hasPreviousPage()
            ? $this->page - 1
            : null;
    }

    /**
     * Determine whether the current page contains records.
     */
    public function hasResults(): bool
    {
        return $this->total > 0
            && $this->page <= $this->totalPages();
    }

    /**
     * Get the first record number displayed on the current page.
     *
     * Returns null when there are no results.
     */
    public function from(): ?int
    {
        if (!$this->hasResults()) {
            return null;
        }

        return $this->offset() + 1;
    }

    /**
     * Get the last record number displayed on the current page.
     *
     * Returns null when there are no results.
     */
    public function to(): ?int
    {
        if (!$this->hasResults()) {
            return null;
        }

        return min(
            $this->offset() + $this->perPage,
            $this->total
        );
    }

    /**
     * Create a new Pagination instance with a different total.
     */
    public function withTotal(int $total): self
    {
        return new self(
            $this->page,
            $this->perPage,
            $total
        );
    }

    /**
     * Convert pagination information into an array.
     *
     * @return array{
     *     page: int,
     *     per_page: int,
     *     total: int,
     *     total_pages: int,
     *     offset: int,
     *     has_next_page: bool,
     *     has_previous_page: bool,
     *     next_page: ?int,
     *     previous_page: ?int,
     *     from: ?int,
     *     to: ?int
     * }
     */
    public function toArray(): array
    {
        return [
            'page' => $this->page,
            'per_page' => $this->perPage,
            'total' => $this->total,
            'total_pages' => $this->totalPages(),
            'offset' => $this->offset(),
            'has_next_page' => $this->hasNextPage(),
            'has_previous_page' => $this->hasPreviousPage(),
            'next_page' => $this->nextPage(),
            'previous_page' => $this->previousPage(),
            'from' => $this->from(),
            'to' => $this->to(),
        ];
    }
}