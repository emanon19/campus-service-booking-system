<?php

declare(strict_types=1);

namespace App\Support;

use App\Validators\ReportSearchCriteriaValidator;

final class ReportSearchCriteria
{
    private const DEFAULT_PAGE = 1;
    private const DEFAULT_LIMIT = 20;
    private const MAX_LIMIT = 100;

    private readonly array $filters;
    private readonly int $page;
    private readonly int $limit;
    private readonly ?string $sortBy;
    private readonly string $sortDirection;

    /**
     * @param array<string, mixed> $parameters
     * @param array<int, string>|null $allowedSortColumns
     * @param array<int, string>|null $allowedStatuses
     */
    public function __construct(
        array $parameters = [],
        ?array $allowedSortColumns = null,
        ?array $allowedStatuses = null
    ) {
        (new ReportSearchCriteriaValidator(
            $allowedSortColumns,
            $allowedStatuses
        ))->validate($parameters);

        $this->filters = $this->normalizeFilters($parameters);
        $this->page = $this->integerParameter(
            $parameters['page'] ?? self::DEFAULT_PAGE,
            self::DEFAULT_PAGE
        );
        $this->limit = $this->integerParameter(
            $parameters['limit'] ?? self::DEFAULT_LIMIT,
            self::DEFAULT_LIMIT
        );
        $this->sortBy = $this->nullableString($parameters['sort_by'] ?? null);
        $this->sortDirection = strtolower(
            (string) ($parameters['sort_direction'] ?? 'desc')
        );
    }

    /**
     * @return array<string, mixed>
     */
    public function filters(): array
    {
        return $this->filters;
    }

    public function startDate(): ?string
    {
        return $this->filters['start_date'] ?? null;
    }

    public function endDate(): ?string
    {
        return $this->filters['end_date'] ?? null;
    }

    public function status(): ?string
    {
        return $this->filters['status'] ?? null;
    }

    public function page(): int
    {
        return $this->page;
    }

    public function limit(): int
    {
        return $this->limit;
    }

    public function offset(): int
    {
        return ($this->page - 1) * $this->limit;
    }

    public function sortBy(): ?string
    {
        return $this->sortBy;
    }

    public function sortDirection(): string
    {
        return $this->sortDirection;
    }

    public function includeInactive(): bool
    {
        return $this->filters['include_inactive'];
    }

    public function toSearchCriteria(): SearchCriteria
    {
        $filters = array_filter(
            $this->filters,
            static fn (mixed $value, string $key): bool =>
                $value !== null || $key === 'include_inactive',
            ARRAY_FILTER_USE_BOTH
        );

        unset($filters['start_date'], $filters['end_date']);

        $sort = $this->sortBy === null
            ? []
            : [$this->sortBy => $this->sortDirection];

        return new SearchCriteria(
            filters: $filters,
            sort: $sort,
            limit: $this->limit,
            offset: $this->offset()
        );
    }

    /**
     * @return array{
     *     start_date: ?string,
     *     end_date: ?string,
     *     status: ?string,
     *     resource_id: ?int,
     *     resource_type_id: ?int,
     *     location_id: ?int,
     *     user_id: ?int,
     *     supervisor_id: ?int,
     *     include_inactive: bool
     * }
     */
    private function normalizeFilters(array $parameters): array
    {
        return [
            'start_date' => $this->nullableString($parameters['start_date'] ?? null),
            'end_date' => $this->nullableString($parameters['end_date'] ?? null),
            'status' => $this->nullableString($parameters['status'] ?? null),
            'resource_id' => $this->nullableInteger($parameters['resource_id'] ?? null),
            'resource_type_id' => $this->nullableInteger($parameters['resource_type_id'] ?? null),
            'location_id' => $this->nullableInteger($parameters['location_id'] ?? null),
            'user_id' => $this->nullableInteger($parameters['user_id'] ?? null),
            'supervisor_id' => $this->nullableInteger($parameters['supervisor_id'] ?? null),
            'include_inactive' => $this->booleanParameter(
                $parameters['include_inactive'] ?? false
            ),
        ];
    }

    private function nullableString(mixed $value): ?string
    {
        if ($value === null || $value === '') {
            return null;
        }

        return (string) $value;
    }

    private function nullableInteger(mixed $value): ?int
    {
        if ($value === null || $value === '') {
            return null;
        }

        return (int) $value;
    }

    private function integerParameter(mixed $value, int $default): int
    {
        if ($value === null || $value === '') {
            return $default;
        }

        return (int) $value;
    }

    private function booleanParameter(mixed $value): bool
    {
        return in_array($value, [true, 1, '1', 'true'], true);
    }
}