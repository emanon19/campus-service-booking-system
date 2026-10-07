<?php

declare(strict_types=1);

namespace App\Services;

use App\Core\Result;
use App\Models\Resource;
use App\Policies\AuthorizationContext;
use App\Policies\PolicyEngine;
use App\Policies\ResourcePolicy;
use App\Repositories\ResourceRepositoryInterface;
use App\Validators\ResourceValidator;
use InvalidArgumentException;

final class ResourceService implements ServiceInterface
{
    public function __construct(
        private readonly ResourceRepositoryInterface $repository,
        private readonly ResourceValidator $validator,
        private readonly ResourcePolicy $policy,
        private readonly PolicyEngine $policyEngine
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
            'view' => $this->view((int) $userId, $input),
            'create' => $this->create((int) $userId, $input),
            'update' => $this->update((int) $userId, $input),
            'delete' => $this->delete((int) $userId, $input),
            'deactivate' => $this->deactivate((int) $userId, $input),
            default => throw new InvalidArgumentException(
                sprintf(
                    'Unsupported resource action: %s.',
                    $action
                )
            ),
        };
    }

    /**
     * Retrieve a resource.
     *
     * @param int $userId Authenticated user ID.
     * @param array<string, mixed> $input Service input.
     * @return Result Operation result.
     */
    private function view(
        int $userId,
        array $input
    ): Result {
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
    private function create(
        int $userId,
        array $input
    ): Result {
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
    private function update(
        int $userId,
        array $input
    ): Result {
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
        $resource->setStatus(
            (string) $data['status']
        );
        $resource->setActive(
            (bool) $data['is_active']
        );

        $updated = $this->repository->update($resource);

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
    private function delete(
        int $userId,
        array $input
    ): Result {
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

        if (!$this->repository->delete($id)) {
            return Result::failure(
                'Resource could not be deleted.',
                'RESOURCE_DELETE_FAILED'
            );
        }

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
    private function deactivate(
        int $userId,
        array $input
    ): Result {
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

        $resource->setActive(false);

        $updated = $this->repository->update($resource);

        return Result::success(
            $updated->toArray(),
            'Resource deactivated successfully.'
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
    private function resourceData(
        array $input
    ): array {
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
            'description' => array_key_exists(
                'description',
                $input
            )
                ? $input['description']
                : $resource->getDescription(),
            'capacity' => array_key_exists(
                'capacity',
                $input
            )
                ? $input['capacity']
                : $resource->getCapacity(),
            'status' => $input['status']
                ?? $resource->getStatus(),
            'is_active' => array_key_exists(
                'is_active',
                $input
            )
                ? $input['is_active']
                : $resource->isActive(),
        ];
    }

    /**
     * Extract authorization attributes.
     *
     * @param array<string, mixed> $input Service input.
     * @return array<string, mixed> Authorization attributes.
     */
    private function authorizationAttributes(
        array $input
    ): array {
        $attributes = $input['attributes'] ?? [];

        return is_array($attributes)
            ? $attributes
            : [];
    }

    /**
     * Require a valid resource ID.
     *
     * @param array<string, mixed> $input Service input.
     * @return int Resource ID.
     */
    private function requireId(
        array $input
    ): int {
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
}