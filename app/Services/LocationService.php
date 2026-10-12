<?php

declare(strict_types=1);

namespace App\Services;

use App\Core\Result;
use App\Exceptions\BusinessRuleException;
use App\Exceptions\NotFoundException;
use App\Models\Location;
use App\Policies\LocationPolicy;
use App\Policies\PolicyEngine;
use App\Repositories\LocationRepositoryInterface;
use App\Security\RoleNames;
use App\Support\SearchCriteria;
use App\Validators\LocationValidator;

final class LocationService implements ServiceInterface
{
    public function __construct(
        private readonly LocationRepositoryInterface $repository,
        private readonly LocationValidator $validator,
        private readonly LocationPolicy $policy,
        private readonly PolicyEngine $policyEngine,
        private readonly AuthorizationService $authorizationService
    ) {
    }

    /**
     * Execute a location use case.
     *
     * @param array<string, mixed> $input
     */
    public function execute(array $input = []): Result
    {
        $action = $input['action'] ?? null;

        if (!is_string($action) || $action === '') {
            return Result::failure(
                'Location action is required.',
                'INVALID_ACTION'
            );
        }

        return match ($action) {
            'view' => $this->view($input),
            'list' => $this->list($input),
            'create' => $this->create($input),
            'update' => $this->update($input),
            'activate' => $this->activate($input),
            'deactivate' => $this->deactivate($input),
            default => Result::failure(
                'Unsupported location action.',
                'INVALID_ACTION'
            ),
        };
    }

    /**
     * Get a location by ID.
     *
     * @param array<string, mixed> $input
     */
    public function view(array $input): Result
    {
        $userId = $this->requireUserId($input);
        $id = $this->requireId($input);

        $location = $this->repository->findById($id);

        if ($location === null) {
            throw new NotFoundException(
                'Location not found.',
                'LOCATION_NOT_FOUND'
            );
        }

        $this->policyEngine->enforce(
            $this->policy,
            [
                'user_id' => $userId,
                'action' => 'view',
                'resource_type' => 'location',
                'resource_id' => $id,
                'resource' => $location,
            ]
        );

        return Result::success(
            $location->toArray(),
            'Location retrieved successfully.'
        );
    }

    /**
     * Search locations.
     *
     * @param array<string, mixed> $input
     */
    public function list(array $input): Result
    {
        $userId = $this->requireUserId($input);
        $isAdmin = $this->isAdmin($userId);

        $this->policyEngine->enforce(
            $this->policy,
            [
                'user_id' => $userId,
                'action' => 'list',
                'resource_type' => 'location',
            ]
        );

        $filters = [];

        if ($isAdmin) {
            if (array_key_exists('is_active', $input)) {
                $isActive = $this->normalizeBooleanFilter(
                    $input['is_active']
                );

                if ($isActive === null) {
                    return Result::failure(
                        'The is_active filter must be a boolean.',
                        'INVALID_FILTER'
                    );
                }

                $filters['is_active'] = $isActive;
            }
        } else {
            $filters['is_active'] = true;
        }

        foreach (
            [
                'building',
                'floor',
                'room_number',
            ] as $field
        ) {
            if (array_key_exists($field, $input)) {
                $value = $this->normalizeFilterValue(
                    $input[$field]
                );

                if ($value === null) {
                    return Result::failure(
                        "The {$field} filter must be a non-empty string.",
                        'INVALID_FILTER'
                    );
                }

                $filters[$field] = $value;
            }
        }

        $limit = $this->normalizeLimit(
            $input['limit'] ?? null
        );

        $page = $this->normalizePage(
            $input['page'] ?? null
        );

        $offset = $this->normalizeOffset(
            $input['offset'] ?? null
        );

        if ($page !== null && $limit !== null) {
            $offset = ($page - 1) * $limit;
        } elseif ($limit !== null && $offset !== null) {
            $page = (int) floor($offset / $limit) + 1;
        }

        $criteria = new SearchCriteria(
            filters: $filters,
            sort: $this->normalizeSort(
                $input['sort'] ?? []
            ),
            limit: $limit,
            offset: $offset,
            search: $this->normalizeSearch(
                $input['search'] ?? null
            )
        );

        $result = $this->repository->search($criteria);

        $total = $result['total'];

        $currentPage = $page ?? 1;

        $totalPages = $limit !== null && $limit > 0
            ? (int) ceil($total / $limit)
            : 1;

        return Result::success(
            array_map(
                static fn (
                    Location $location
                ): array => $location->toArray(),
                $result['items']
            ),
            'Locations retrieved successfully.',
            [
                'total' => $total,
                'page' => $currentPage,
                'per_page' => $limit,
                'total_pages' => $totalPages,
                'limit' => $result['limit'],
                'offset' => $result['offset'],
            ]
        );
    }

    /**
     * Create a location.
     *
     * @param array<string, mixed> $input
     */
    public function create(array $input): Result
    {
        $userId = $this->requireUserId($input);

        $this->policyEngine->enforce(
            $this->policy,
            [
                'user_id' => $userId,
                'action' => 'create',
                'resource_type' => 'location',
            ]
        );

        $data = $this->locationData($input);

        $this->validator->validate($data);

        $name = trim((string) $data['name']);

        if ($this->repository->existsByName($name)) {
            throw new BusinessRuleException(
                'A location with this name already exists.',
                'LOCATION_NAME_EXISTS'
            );
        }

        $location = new Location(
            id: null,
            name: $name,
            building: $this->normalizeNullableString(
                $data['building']
            ),
            floor: $this->normalizeNullableString(
                $data['floor']
            ),
            roomNumber: $this->normalizeNullableString(
                $data['room_number']
            ),
            description: $this->normalizeNullableString(
                $data['description']
            ),
            isActive: $data['is_active']
        );

        $created = $this->repository->create($location);

        return Result::success(
            $created->toArray(),
            'Location created successfully.'
        );
    }

    /**
     * Update a location.
     *
     * @param array<string, mixed> $input
     */
    public function update(array $input): Result
    {
        $userId = $this->requireUserId($input);
        $id = $this->requireId($input);

        $location = $this->repository->findById($id);

        if ($location === null) {
            throw new NotFoundException(
                'Location not found.',
                'LOCATION_NOT_FOUND'
            );
        }

        $this->policyEngine->enforce(
            $this->policy,
            [
                'user_id' => $userId,
                'action' => 'update',
                'resource_type' => 'location',
                'resource_id' => $id,
                'resource' => $location,
            ]
        );

        $data = $this->updateData(
            $input,
            $location
        );

        $data['id'] = $id;

        $this->validator->validate($data);

        $name = trim((string) $data['name']);

        if ($this->repository->existsByName($name, $id)) {
            throw new BusinessRuleException(
                'A location with this name already exists.',
                'LOCATION_NAME_EXISTS'
            );
        }

        $location->setName($name);

        $location->setBuilding(
            $this->normalizeNullableString(
                $data['building']
            )
        );

        $location->setFloor(
            $this->normalizeNullableString(
                $data['floor']
            )
        );

        $location->setRoomNumber(
            $this->normalizeNullableString(
                $data['room_number']
            )
        );

        $location->setDescription(
            $this->normalizeNullableString(
                $data['description']
            )
        );

        $location->setActive(
            $data['is_active']
        );

        $updated = $this->repository->save($location);

        return Result::success(
            $updated->toArray(),
            'Location updated successfully.'
        );
    }

    /**
     * Activate a location.
     *
     * @param array<string, mixed> $input
     */
    public function activate(array $input): Result
    {
        return $this->setActiveState($input, true);
    }

    /**
     * Deactivate a location.
     *
     * @param array<string, mixed> $input
     */
    public function deactivate(array $input): Result
    {
        return $this->setActiveState($input, false);
    }

    /**
     * Change the active state of a location.
     *
     * @param array<string, mixed> $input
     * @param bool $isActive
     */
    private function setActiveState(
        array $input,
        bool $isActive
    ): Result {
        $userId = $this->requireUserId($input);
        $id = $this->requireId($input);

        $location = $this->repository->findById($id);

        if ($location === null) {
            throw new NotFoundException(
                'Location not found.',
                'LOCATION_NOT_FOUND'
            );
        }

        $this->policyEngine->enforce(
            $this->policy,
            [
                'user_id' => $userId,
                'action' => $isActive
                    ? 'activate'
                    : 'deactivate',
                'resource_type' => 'location',
                'resource_id' => $id,
                'resource' => $location,
            ]
        );

        if ($location->isActive() === $isActive) {
            return Result::success(
                $location->toArray(),
                $isActive
                    ? 'Location is already active.'
                    : 'Location is already inactive.'
            );
        }

        $updated = $isActive
            ? $this->repository->activate($id)
            : $this->repository->deactivate($id);

        if (!$updated) {
            throw new BusinessRuleException(
                'Location state could not be changed.',
                'LOCATION_STATE_CHANGE_FAILED'
            );
        }

        $location = $this->repository->findById($id);

        if ($location === null) {
            throw new NotFoundException(
                'Location not found after state change.',
                'LOCATION_NOT_FOUND'
            );
        }

        return Result::success(
            $location->toArray(),
            $isActive
                ? 'Location activated successfully.'
                : 'Location deactivated successfully.'
        );
    }

    /**
     * Extract mutable location fields from input.
     *
     * @param array<string, mixed> $input
     * @return array<string, mixed>
     */
    private function locationData(array $input): array
    {
        return [
            'name' => $input['name'] ?? null,
            'building' => $input['building'] ?? null,
            'floor' => $input['floor'] ?? null,
            'room_number' => $input['room_number'] ?? null,
            'description' => $input['description'] ?? null,
            'is_active' => $input['is_active'] ?? true,
        ];
    }

    /**
     * Extract update data while preserving omitted fields.
     *
     * @param array<string, mixed> $input
     * @param Location $location
     * @return array<string, mixed>
     */
    private function updateData(
        array $input,
        Location $location
    ): array {
        return [
            'name' => array_key_exists(
                'name',
                $input
            )
                ? $input['name']
                : $location->getName(),

            'building' => array_key_exists(
                'building',
                $input
            )
                ? $input['building']
                : $location->getBuilding(),

            'floor' => array_key_exists(
                'floor',
                $input
            )
                ? $input['floor']
                : $location->getFloor(),

            'room_number' => array_key_exists(
                'room_number',
                $input
            )
                ? $input['room_number']
                : $location->getRoomNumber(),

            'description' => array_key_exists(
                'description',
                $input
            )
                ? $input['description']
                : $location->getDescription(),

            'is_active' => array_key_exists(
                'is_active',
                $input
            )
                ? $input['is_active']
                : $location->isActive(),
        ];
    }

    /**
     * Normalize a boolean filter received through HTTP input.
     *
     * @param mixed $value
     * @return bool|null
     */
    private function normalizeBooleanFilter(
        mixed $value
    ): ?bool {
        if (is_bool($value)) {
            return $value;
        }

        if (!is_string($value)) {
            return null;
        }

        return match (strtolower(trim($value))) {
            'true', '1' => true,
            'false', '0' => false,
            default => null,
        };
    }

    /**
     * Normalize a string filter.
     *
     * @param mixed $value
     * @return string|null
     */
    private function normalizeFilterValue(
        mixed $value
    ): ?string {
        if (!is_string($value)) {
            return null;
        }

        $value = trim($value);

        return $value === '' ? null : $value;
    }

    /**
     * Require an authenticated user ID.
     *
     * @param array<string, mixed> $input
     */
    private function requireUserId(array $input): int
    {
        $userId = $input['user_id'] ?? null;

        if (
            !is_int($userId)
            && !(
                is_string($userId)
                && ctype_digit($userId)
            )
        ) {
            throw new BusinessRuleException(
                'Authenticated user ID is required.',
                'AUTHENTICATED_USER_REQUIRED'
            );
        }

        $userId = (int) $userId;

        if ($userId <= 0) {
            throw new BusinessRuleException(
                'Authenticated user ID is invalid.',
                'INVALID_USER_ID'
            );
        }

        return $userId;
    }

    /**
     * Require a location ID.
     *
     * @param array<string, mixed> $input
     */
    private function requireId(array $input): int
    {
        $id = $input['id'] ?? null;

        if (
            !is_int($id)
            && !(
                is_string($id)
                && ctype_digit($id)
            )
        ) {
            throw new BusinessRuleException(
                'Location ID is required.',
                'LOCATION_ID_REQUIRED'
            );
        }

        $id = (int) $id;

        if ($id <= 0) {
            throw new BusinessRuleException(
                'Location ID is invalid.',
                'INVALID_LOCATION_ID'
            );
        }

        return $id;
    }

    /**
     * Normalize an optional nullable string.
     *
     * @param mixed $value
     */
    private function normalizeNullableString(
        mixed $value
    ): ?string {
        if ($value === null) {
            return null;
        }

        $value = trim((string) $value);

        return $value === '' ? null : $value;
    }

    /**
     * Normalize a search value.
     *
     * @param mixed $search
     */
    private function normalizeSearch(
        mixed $search
    ): ?string {
        if ($search === null) {
            return null;
        }

        $search = trim((string) $search);

        return $search === '' ? null : $search;
    }

    /**
     * Normalize the search limit.
     *
     * @param mixed $limit
     */
    private function normalizeLimit(
        mixed $limit
    ): ?int {
        if ($limit === null || $limit === '') {
            return null;
        }

        $limit = (int) $limit;

        return $limit > 0 ? $limit : null;
    }

    /**
     * Normalize the search page.
     *
     * @param mixed $page
     */
    private function normalizePage(
        mixed $page
    ): ?int {
        if ($page === null || $page === '') {
            return null;
        }

        $page = (int) $page;

        return $page > 0 ? $page : null;
    }

    /**
     * Normalize the search offset.
     *
     * @param mixed $offset
     */
    private function normalizeOffset(
        mixed $offset
    ): ?int {
        if ($offset === null || $offset === '') {
            return null;
        }

        $offset = (int) $offset;

        return $offset >= 0 ? $offset : null;
    }

    /**
     * Normalize search sorting.
     *
     * @param mixed $sort
     * @return array<string, string>
     */
    private function normalizeSort(
        mixed $sort
    ): array {
        if (!is_array($sort)) {
            return [];
        }

        $normalized = [];

        foreach ($sort as $column => $direction) {
            if (
                !is_string($column)
                || !is_string($direction)
            ) {
                continue;
            }

            $normalized[$column] = strtoupper($direction);
        }

        return $normalized;
    }

    /**
     * Determine whether the user has the administrator role.
     *
     * @param int $userId
     */
    private function isAdmin(int $userId): bool
    {
        return $this->authorizationService->hasRole(
            $userId,
            RoleNames::ADMIN
        );
    }
}