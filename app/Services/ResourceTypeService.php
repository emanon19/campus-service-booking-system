<?php

declare(strict_types=1);

namespace App\Services;

use App\Core\Result;
use App\Exceptions\BusinessRuleException;
use App\Exceptions\NotFoundException;
use App\Models\ResourceType;
use App\Policies\PolicyEngine;
use App\Policies\ResourceTypePolicy;
use App\Repositories\ResourceTypeRepositoryInterface;
use App\Security\RoleNames;
use App\Support\SearchCriteria;
use App\Validators\ResourceTypeValidator;

final class ResourceTypeService implements ServiceInterface
{
    public function __construct(
        private readonly ResourceTypeRepositoryInterface $repository,
        private readonly ResourceTypeValidator $validator,
        private readonly ResourceTypePolicy $policy,
        private readonly PolicyEngine $policyEngine,
        private readonly AuthorizationService $authorizationService
    ) {
    }

    /**
     * Execute a resource type use case.
     *
     * @param array<string, mixed> $input
     */
    public function execute(array $input = []): Result
    {
        $action = $input['action'] ?? null;

        if (!is_string($action) || $action === '') {
            return Result::failure(
                'Resource type action is required.',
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
                'Unsupported resource type action.',
                'INVALID_ACTION'
            ),
        };
    }

    /**
     * Get a resource type by ID.
     *
     * @param array<string, mixed> $input
     */
    public function view(array $input): Result
    {
        $userId = $this->requireUserId($input);
        $id = $this->requireId($input);

        $resourceType = $this->repository->findById($id);

        if ($resourceType === null) {
            throw new NotFoundException(
                'Resource type not found.',
                'RESOURCE_TYPE_NOT_FOUND'
            );
        }

        $this->policyEngine->enforce(
            $this->policy,
            [
                'user_id' => $userId,
                'action' => 'view',
                'resource_type' => 'resource_type',
                'resource_id' => $id,
                'resource' => $resourceType,
            ]
        );

        return Result::success(
            $resourceType->toArray(),
            'Resource type retrieved successfully.'
        );
    }

    /**
     * Search resource types.
     *
     * @param array<string, mixed> $input
     */
    public function list(array $input): Result
    {
        $userId = $this->requireUserId($input);
        $isAdmin = $this->isAdmin($userId);

        $policyContext = [
            'user_id' => $userId,
            'action' => 'view',
            'resource_type' => 'resource_type',
        ];

        if (!$isAdmin) {
            $policyContext['attributes'] = [
                'is_active' => true,
            ];
        }

        $this->policyEngine->enforce(
            $this->policy,
            $policyContext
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

        if (array_key_exists('requires_approval', $input)) {
            $requiresApproval = $this->normalizeBooleanFilter(
                $input['requires_approval']
            );

            if ($requiresApproval === null) {
                return Result::failure(
                    'The requires_approval filter must be a boolean.',
                    'INVALID_FILTER'
                );
            }

            $filters['requires_approval'] = $requiresApproval;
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
                    ResourceType $resourceType
                ): array => $resourceType->toArray(),
                $result['items']
            ),
            'Resource types retrieved successfully.',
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
     * Create a resource type.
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
                'resource_type' => 'resource_type',
            ]
        );

        $data = $this->resourceData($input);

        $this->validator->validate($data);

        $name = trim((string) $data['name']);

        if ($this->repository->existsByName($name)) {
            throw new BusinessRuleException(
                'A resource type with this name already exists.',
                'RESOURCE_TYPE_NAME_EXISTS'
            );
        }

        $resourceType = new ResourceType(
            id: null,
            name: $name,
            description: $this->normalizeDescription(
                $data['description'] ?? null
            ),
            requiresApproval: $data['requires_approval'],
            isActive: $data['is_active']
        );

        $created = $this->repository->create(
            $resourceType
        );

        return Result::success(
            $created->toArray(),
            'Resource type created successfully.'
        );
    }

    /**
     * Update a resource type.
     *
     * @param array<string, mixed> $input
     */
    public function update(array $input): Result
    {
        $userId = $this->requireUserId($input);
        $id = $this->requireId($input);

        $resourceType = $this->repository->findById($id);

        if ($resourceType === null) {
            throw new NotFoundException(
                'Resource type not found.',
                'RESOURCE_TYPE_NOT_FOUND'
            );
        }

        $this->policyEngine->enforce(
            $this->policy,
            [
                'user_id' => $userId,
                'action' => 'update',
                'resource_type' => 'resource_type',
                'resource_id' => $id,
                'resource' => $resourceType,
            ]
        );

        $data = $this->updateData(
            $input,
            $resourceType
        );

        $data['id'] = $id;

        $this->validator->validate($data);

        $name = trim((string) $data['name']);

        if ($this->repository->existsByName($name, $id)) {
            throw new BusinessRuleException(
                'A resource type with this name already exists.',
                'RESOURCE_TYPE_NAME_EXISTS'
            );
        }

        $resourceType->setName($name);

        $resourceType->setDescription(
            $this->normalizeDescription(
                $data['description']
            )
        );

        $resourceType->setRequiresApproval(
            $data['requires_approval']
        );

        $resourceType->setActive(
            $data['is_active']
        );

        $updated = $this->repository->save(
            $resourceType
        );

        return Result::success(
            $updated->toArray(),
            'Resource type updated successfully.'
        );
    }

    /**
     * Activate a resource type.
     *
     * @param array<string, mixed> $input
     */
    public function activate(array $input): Result
    {
        return $this->setActiveState($input, true);
    }

    /**
     * Deactivate a resource type.
     *
     * @param array<string, mixed> $input
     */
    public function deactivate(array $input): Result
    {
        return $this->setActiveState($input, false);
    }

    /**
     * Change the active state of a resource type.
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

        $resourceType = $this->repository->findById($id);

        if ($resourceType === null) {
            throw new NotFoundException(
                'Resource type not found.',
                'RESOURCE_TYPE_NOT_FOUND'
            );
        }

        $this->policyEngine->enforce(
            $this->policy,
            [
                'user_id' => $userId,
                'action' => $isActive
                    ? 'activate'
                    : 'deactivate',
                'resource_type' => 'resource_type',
                'resource_id' => $id,
                'resource' => $resourceType,
            ]
        );

        if ($resourceType->isActive() === $isActive) {
            return Result::success(
                $resourceType->toArray(),
                $isActive
                    ? 'Resource type is already active.'
                    : 'Resource type is already inactive.'
            );
        }

        $updated = $isActive
            ? $this->repository->activate($id)
            : $this->repository->deactivate($id);

        if (!$updated) {
            throw new BusinessRuleException(
                'Resource type state could not be changed.',
                'RESOURCE_TYPE_STATE_CHANGE_FAILED'
            );
        }

        $resourceType = $this->repository->findById($id);

        if ($resourceType === null) {
            throw new NotFoundException(
                'Resource type not found after state change.',
                'RESOURCE_TYPE_NOT_FOUND'
            );
        }

        return Result::success(
            $resourceType->toArray(),
            $isActive
                ? 'Resource type activated successfully.'
                : 'Resource type deactivated successfully.'
        );
    }

    /**
     * Extract mutable resource type fields from input.
     *
     * @param array<string, mixed> $input
     * @return array<string, mixed>
     */
    private function resourceData(array $input): array
    {
        return [
            'name' => $input['name'] ?? null,
            'description' => $input['description'] ?? null,
            'requires_approval' =>
                $input['requires_approval'] ?? false,
            'is_active' =>
                $input['is_active'] ?? true,
        ];
    }

    /**
     * Extract update data while preserving omitted fields.
     *
     * @param array<string, mixed> $input
     * @param ResourceType $resourceType
     * @return array<string, mixed>
     */
    private function updateData(
        array $input,
        ResourceType $resourceType
    ): array {
        return [
            'name' => array_key_exists(
                'name',
                $input
            )
                ? $input['name']
                : $resourceType->getName(),

            'description' => array_key_exists(
                'description',
                $input
            )
                ? $input['description']
                : $resourceType->getDescription(),

            'requires_approval' => array_key_exists(
                'requires_approval',
                $input
            )
                ? $input['requires_approval']
                : $resourceType->requiresApproval(),

            'is_active' => array_key_exists(
                'is_active',
                $input
            )
                ? $input['is_active']
                : $resourceType->isActive(),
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
     * Require a resource type ID.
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
                'Resource type ID is required.',
                'RESOURCE_TYPE_ID_REQUIRED'
            );
        }

        $id = (int) $id;

        if ($id <= 0) {
            throw new BusinessRuleException(
                'Resource type ID is invalid.',
                'INVALID_RESOURCE_TYPE_ID'
            );
        }

        return $id;
    }

    /**
     * Normalize optional description input.
     *
     * @param mixed $description
     */
    private function normalizeDescription(
        mixed $description
    ): ?string {
        if ($description === null) {
            return null;
        }

        $description = trim((string) $description);

        return $description === ''
            ? null
            : $description;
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

        return $search === ''
            ? null
            : $search;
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

            $normalized[$column] =
                strtoupper($direction);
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