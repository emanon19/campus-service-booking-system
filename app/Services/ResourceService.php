<?php

declare(strict_types=1);

namespace App\Services;

use App\Core\Result;
use App\Events\EventDispatcher;
use App\Events\ResourceActivated;
use App\Events\ResourceCreated;
use App\Events\ResourceDeactivated;
use App\Events\ResourceUpdated;
use App\Models\Resource;
use App\Policies\PolicyEngine;
use App\Policies\ResourcePolicy;
use App\Repositories\ResourceRepositoryInterface;
use App\Support\SearchCriteria;
use App\Validators\ResourceValidator;
use InvalidArgumentException;

use App\Events\Event;
use App\Events\ResourceDeleted;
use App\Support\Transaction;

final class ResourceService implements ServiceInterface
{
    public function __construct(
        private readonly ResourceRepositoryInterface $repository,
        private readonly ResourceValidator $validator,
        private readonly ResourcePolicy $policy,
        private readonly PolicyEngine $policyEngine,
        private readonly Transaction $transaction,
        private readonly ?EventDispatcher $eventDispatcher = null        
    ) {
    }

    /**
     * Execute a resource use case.
     *
     * @param array<string, mixed> $input Service input.
     * @return Result Operation result.
     */
    public function execute(array $input = []): Result
    {
        $action = $input['action'] ?? null;
        $userId = $input['user_id'] ?? null;

        if (!is_string($action) || $action === '') {
            throw new InvalidArgumentException(
                'Resource action is required.'
            );
        }

        if (
            !is_int($userId)
            && !(
                is_string($userId)
                && ctype_digit($userId)
            )
        ) {
            throw new InvalidArgumentException(
                'Resource operation requires a valid user_id.'
            );
        }

        return match ($action) {
            'list' => $this->list((int) $userId, $input),
            'view' => $this->view((int) $userId, $input),
            'create' => $this->transaction->run(
                fn (): Result => $this->create((int) $userId, $input)
            ),
            'update' => $this->transaction->run(
                fn (): Result => $this->update((int) $userId, $input)
            ),
            'delete' => $this->transaction->run(
                fn (): Result => $this->delete((int) $userId, $input)
            ),
            'deactivate' => $this->transaction->run(
                fn (): Result => $this->deactivate((int) $userId, $input)
            ),
            'activate' => $this->transaction->run(
                fn (): Result => $this->activate((int) $userId, $input)
            ),
            default => throw new InvalidArgumentException(
                sprintf(
                    'Unsupported resource action: %s.',
                    $action
                )
            ),
        };
    }

    /**
     * List resources.
     *
     * @param int $userId Authenticated user ID.
     * @param array<string, mixed> $input Service input.
     * @return Result Operation result.
     */
    private function list(int $userId, array $input): Result
    {
        $this->authorize(
            $userId,
            'view',
            null,
            null,
            $this->authorizationAttributes($input)
        );

        $criteria = new SearchCriteria(
            $this->listFilters($input),
            $this->listSort($input),
            $this->listLimit($input),
            $this->listOffset($input),
            $this->listSearch($input)
        );

        $result = $this->repository->search($criteria);

        return Result::success(
            array_map(
                static fn (Resource $resource): array =>
                    $resource->toArray(),
                $result['items']
            ),
            'Resources retrieved successfully.',
            [
                'total' => $result['total'],
                'limit' => $result['limit'],
                'offset' => $result['offset'],
            ]
        );
    }

    /**
     * Build resource list filters.
     *
     * @param array<string, mixed> $input Service input.
     * @return array<string, mixed> Resource filters.
     */
    private function listFilters(array $input): array
    {
        $filters = [];

        foreach (
            [
                'resource_type_id',
                'location_id',
                'status',
                'is_active',
            ] as $field
        ) {
            if (array_key_exists($field, $input)) {
                $filters[$field] = $input[$field];
            }
        }

        return $filters;
    }

    /**
     * Build resource list sorting.
     *
     * @param array<string, mixed> $input Service input.
     * @return array<string, string> Resource sorting.
     */
    private function listSort(array $input): array
    {
        $sortBy = $input['sort_by'] ?? null;
        $sortDirection = $input['sort_direction'] ?? null;

        if ($sortBy === null && $sortDirection === null) {
            return [];
        }

        if (!is_string($sortBy) || trim($sortBy) === '') {
            throw new InvalidArgumentException(
                'Resource sort field must be a non-empty string.'
            );
        }

        if (
            !is_string($sortDirection)
            || trim($sortDirection) === ''
        ) {
            throw new InvalidArgumentException(
                'Resource sort direction must be a non-empty string.'
            );
        }

        return [
            $sortBy => strtoupper(trim($sortDirection)),
        ];
    }

    /**
     * Get the resource list search term.
     *
     * @param array<string, mixed> $input Service input.
     * @return string|null Search term.
     */
    private function listSearch(array $input): ?string
    {
        if (!array_key_exists('search', $input)) {
            return null;
        }

        if (!is_string($input['search'])) {
            throw new InvalidArgumentException(
                'Resource search must be a string.'
            );
        }

        $search = trim($input['search']);

        return $search !== '' ? $search : null;
    }

    /**
     * Get the resource list limit.
     *
     * @param array<string, mixed> $input Service input.
     * @return int|null Pagination limit.
     */
    private function listLimit(array $input): ?int
    {
        return $this->optionalPositiveInt(
            $input['limit'] ?? null,
            'Resource list limit'
        );
    }

    /**
     * Get the resource list offset.
     *
     * @param array<string, mixed> $input Service input.
     * @return int|null Pagination offset.
     */
    private function listOffset(array $input): ?int
    {
        return $this->optionalNonNegativeInt(
            $input['offset'] ?? null,
            'Resource list offset'
        );
    }

    /**
     * Convert an optional value to a positive integer.
     *
     * @param mixed $value Input value.
     * @param string $field Field name.
     * @return int|null Normalized value.
     */
    private function optionalPositiveInt(
        mixed $value,
        string $field
    ): ?int {
        if ($value === null || $value === '') {
            return null;
        }

        if (
            !is_int($value)
            && !(
                is_string($value)
                && ctype_digit($value)
            )
        ) {
            throw new InvalidArgumentException(
                sprintf('%s must be a positive integer.', $field)
            );
        }

        $value = (int) $value;

        if ($value <= 0) {
            throw new InvalidArgumentException(
                sprintf('%s must be a positive integer.', $field)
            );
        }

        return $value;
    }

    /**
     * Convert an optional value to a non-negative integer.
     *
     * @param mixed $value Input value.
     * @param string $field Field name.
     * @return int|null Normalized value.
     */
    private function optionalNonNegativeInt(
        mixed $value,
        string $field
    ): ?int {
        if ($value === null || $value === '') {
            return null;
        }

        if (
            !is_int($value)
            && !(
                is_string($value)
                && ctype_digit($value)
            )
        ) {
            throw new InvalidArgumentException(
                sprintf('%s must be a non-negative integer.', $field)
            );
        }

        $value = (int) $value;

        if ($value < 0) {
            throw new InvalidArgumentException(
                sprintf('%s must be a non-negative integer.', $field)
            );
        }

        return $value;
    }

    /**
     * Retrieve a resource.
     *
     * @param int $userId Authenticated user ID.
     * @param array<string, mixed> $input Service input.
     * @return Result Operation result.
     */
    private function view(int $userId, array $input): Result
    {
        $id = $this->requireId($input);
        $resource = $this->repository->findById($id);

        if ($resource === null) {
            return Result::failure(
                'Resource not found.',
                'RESOURCE_NOT_FOUND'
            );
        }

        $this->authorize(
            $userId,
            'view',
            $resource,
            $id,
            $this->authorizationAttributes($input)
        );

        return Result::success(
            $resource->toArray(),
            'Resource retrieved successfully.'
        );
    }

    /**
     * Create a resource.
     *
     * @param int $userId Authenticated user ID.
     * @param array<string, mixed> $input Service input.
     * @return Result Operation result.
     */
    private function create(int $userId, array $input): Result
    {
        $data = $this->resourceData($input);

        $this->validator->validate($data);

        $this->authorize(
            $userId,
            'create',
            null,
            null,
            $this->authorizationAttributes($input)
        );

        $resource = new Resource(
            null,
            (int) $data['resource_type_id'],
            (int) $data['location_id'],
            trim((string) $data['name']),
            trim((string) $data['code']),
            $data['description'] !== null
                ? trim((string) $data['description'])
                : null,
            $data['capacity'] !== null
                ? (int) $data['capacity']
                : null,
            (string) $data['status'],
            (bool) $data['is_active']
        );

        $created = $this->repository->create($resource);

        $this->dispatchWithinTransaction(
            new ResourceCreated($created, $userId)
        );

        return Result::success(
            $created->toArray(),
            'Resource created successfully.'
        );
    }

    /**
     * Update a resource.
     *
     * @param int $userId Authenticated user ID.
     * @param array<string, mixed> $input Service input.
     * @return Result Operation result.
     */
    private function update(int $userId, array $input): Result
    {
        $id = $this->requireId($input);
        $resource = $this->repository->findById($id);

        if ($resource === null) {
            return Result::failure(
                'Resource not found.',
                'RESOURCE_NOT_FOUND'
            );
        }

        $this->authorize(
            $userId,
            'update',
            $resource,
            $id,
            $this->authorizationAttributes($input)
        );

        $data = $this->mergeResourceData($resource, $input);
        $this->validator->validate($data);

        $before = clone $resource;

        $resource->setResourceTypeId(
            (int) $data['resource_type_id']
        );
        $resource->setLocationId(
            (int) $data['location_id']
        );
        $resource->setName(
            trim((string) $data['name'])
        );
        $resource->setCode(
            trim((string) $data['code'])
        );
        $resource->setDescription(
            $data['description'] !== null
                ? trim((string) $data['description'])
                : null
        );
        $resource->setCapacity(
            $data['capacity'] !== null
                ? (int) $data['capacity']
                : null
        );
        $resource->setStatus((string) $data['status']);
        $resource->setActive((bool) $data['is_active']);

        $updated = $this->repository->update($resource);

        $this->dispatchWithinTransaction(
            new ResourceUpdated($before, $updated, $userId)
        );

        return Result::success(
            $updated->toArray(),
            'Resource updated successfully.'
        );
    }

    /**
     * Delete a resource.
     *
     * @param int $userId Authenticated user ID.
     * @param array<string, mixed> $input Service input.
     * @return Result Operation result.
     */
    private function delete(int $userId, array $input): Result
    {
        $id = $this->requireId($input);
        $resource = $this->repository->findById($id);

        if ($resource === null) {
            return Result::failure(
                'Resource not found.',
                'RESOURCE_NOT_FOUND'
            );
        }

        $this->authorize(
            $userId,
            'delete',
            $resource,
            $id,
            $this->authorizationAttributes($input)
        );

        if ($this->repository->hasReferences($id)) {
            return Result::failure(
                'Resource cannot be deleted because it is referenced by bookings or supervisor assignments.',
                'RESOURCE_IN_USE'
            );
        }

        if (!$this->repository->delete($id)) {
            return Result::failure(
                'Resource could not be deleted.',
                'RESOURCE_DELETE_FAILED'
            );
        }

        $this->dispatchWithinTransaction(
            new ResourceDeleted($resource, $userId)
        );

        return Result::success(
            null,
            'Resource deleted successfully.'
        );
    }

    /**
     * Deactivate a resource.
     *
     * @param int $userId Authenticated user ID.
     * @param array<string, mixed> $input Service input.
     * @return Result Operation result.
     */
    private function deactivate(int $userId, array $input): Result
    {
        $id = $this->requireId($input);
        $resource = $this->repository->findById($id);

        if ($resource === null) {
            return Result::failure(
                'Resource not found.',
                'RESOURCE_NOT_FOUND'
            );
        }

        $this->authorize(
            $userId,
            'update',
            $resource,
            $id,
            $this->authorizationAttributes($input)
        );

        if (!$resource->isActive()) {
            return Result::failure(
                'Resource is already inactive.',
                'RESOURCE_ALREADY_INACTIVE'
            );
        }

        $before = clone $resource;
        $resource->setActive(false);

        $updated = $this->repository->update($resource);

        $this->dispatchWithinTransaction(
            new ResourceDeactivated($before, $updated, $userId)
        );

        return Result::success(
            $updated->toArray(),
            'Resource deactivated successfully.'
        );
    }

    /**
     * Activate a resource.
     *
     * @param int $userId Authenticated user ID.
     * @param array<string, mixed> $input Service input.
     * @return Result Operation result.
     */
    private function activate(int $userId, array $input): Result
    {
        $id = $this->requireId($input);
        $resource = $this->repository->findById($id);

        if ($resource === null) {
            return Result::failure(
                'Resource not found.',
                'RESOURCE_NOT_FOUND'
            );
        }

        $this->authorize(
            $userId,
            'update',
            $resource,
            $id,
            $this->authorizationAttributes($input)
        );

        if ($resource->isActive()) {
            return Result::failure(
                'Resource is already active.',
                'RESOURCE_ALREADY_ACTIVE'
            );
        }

        $before = clone $resource;
        $resource->setActive(true);

        $updated = $this->repository->update($resource);

        $this->dispatchWithinTransaction(
            new ResourceActivated($before, $updated, $userId)
        );

        return Result::success(
            $updated->toArray(),
            'Resource activated successfully.'
        );
    }

    /**
     * Authorize a resource operation.
     *
     * @param int $userId Authenticated user ID.
     * @param string $action Authorization action.
     * @param Resource|null $resource Target resource.
     * @param int|null $resourceId Target resource ID.
     * @param array<string, mixed> $attributes Authorization attributes.
     */
    private function authorize(
        int $userId,
        string $action,
        ?Resource $resource,
        ?int $resourceId,
        array $attributes
    ): void {
        $this->policyEngine->enforce(
            $this->policy,
            [
                'user_id' => $userId,
                'action' => $action,
                'resource_type' => 'resource',
                'resource_id' => $resourceId,
                'resource' => $resource,
                'attributes' => $attributes,
            ]
        );
    }

    /**
     * Build resource data for creation.
     *
     * @param array<string, mixed> $input Service input.
     * @return array<string, mixed> Resource data.
     */
    private function resourceData(array $input): array
    {
        return [
            'resource_type_id' => $input['resource_type_id'] ?? null,
            'location_id' => $input['location_id'] ?? null,
            'name' => $input['name'] ?? null,
            'code' => $input['code'] ?? null,
            'description' => $input['description'] ?? null,
            'capacity' => $input['capacity'] ?? null,
            'status' => $input['status'] ?? 'available',
            'is_active' => $input['is_active'] ?? true,
        ];
    }

    /**
     * Merge update input with the existing resource.
     *
     * @param Resource $resource Existing resource.
     * @param array<string, mixed> $input Service input.
     * @return array<string, mixed> Merged resource data.
     */
    private function mergeResourceData(
        Resource $resource,
        array $input
    ): array {
        return [
            'id' => $resource->getId(),
            'resource_type_id' => $input['resource_type_id']
                ?? $resource->getResourceTypeId(),
            'location_id' => $input['location_id']
                ?? $resource->getLocationId(),
            'name' => $input['name']
                ?? $resource->getName(),
            'code' => $input['code']
                ?? $resource->getCode(),
            'description' => array_key_exists('description', $input)
                ? $input['description']
                : $resource->getDescription(),
            'capacity' => array_key_exists('capacity', $input)
                ? $input['capacity']
                : $resource->getCapacity(),
            'status' => $input['status']
                ?? $resource->getStatus(),
            'is_active' => array_key_exists('is_active', $input)
                ? $input['is_active']
                : $resource->isActive(),
        ];
    }

    /**
     * Do not trust caller-supplied authorization attributes.
     *
     * Resource scope is verified against resource_supervisors by ResourcePolicy.
     *
     * @param array<string, mixed> $input Service input.
     * @return array<string, mixed> Empty authorization attributes.
     */
    private function authorizationAttributes(array $input): array
    {
        return [];
    }

    /**
     * Require a valid resource ID.
     *
     * @param array<string, mixed> $input Service input.
     * @return int Resource ID.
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
            throw new InvalidArgumentException(
                'Resource ID must be a valid integer.'
            );
        }

        $id = (int) $id;

        if ($id <= 0) {
            throw new InvalidArgumentException(
                'Resource ID must be greater than zero.'
            );
        }

        return $id;
    }

    /**
     * Audit a mutation before commit and dispatch non-critical observers afterward.
     *
     * @param Event $event Event describing the completed mutation.
     */
    private function dispatchWithinTransaction(Event $event): void
    {
        if ($this->eventDispatcher === null) {
            return;
        }

        $this->eventDispatcher->dispatchCritical($event);

        $dispatcher = $this->eventDispatcher;

        $this->transaction->afterCommit(
            static function () use ($dispatcher, $event): void {
                $dispatcher->dispatchNonCritical($event);
            }
        );
    }
}