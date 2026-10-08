<?php

declare(strict_types=1);

namespace App\Services;

use App\Core\Result;
use App\Exceptions\ConflictException;
use App\Exceptions\NotFoundException;
use App\Models\Policy;
use App\Repositories\PolicyRepository;
use App\Support\SearchCriteria;
use App\Validators\PolicyValidator;

final class PolicyService implements ServiceInterface
{
    public function __construct(
        private readonly PolicyRepository $policyRepository,
        private readonly PolicyValidator $validator
    ) {
    }

    /**
     * Execute a policy service operation.
     *
     * @param array<string, mixed> $input Service operation input.
     * @return Result Service operation result.
     */
    public function execute(array $input = []): Result
    {
        $operation = $input['operation'] ?? null;

        if (!is_string($operation) || $operation === '') {
            throw new \InvalidArgumentException(
                'Policy operation is required.'
            );
        }

        $result = match ($operation) {
            'list' => $this->list(
                $input['criteria'] ?? null
            ),
            'find' => $this->find(
                (int) ($input['id'] ?? 0)
            ),
            'find_by_key' => $this->findByKey(
                (string) ($input['policy_key'] ?? '')
            ),
            'create' => $this->create(
                (array) ($input['data'] ?? [])
            ),
            'update' => $this->update(
                (int) ($input['id'] ?? 0),
                (array) ($input['data'] ?? [])
            ),
            'delete' => $this->delete(
                (int) ($input['id'] ?? 0)
            ),
            'activate' => $this->activate(
                (int) ($input['id'] ?? 0)
            ),
            'deactivate' => $this->deactivate(
                (int) ($input['id'] ?? 0)
            ),
            default => throw new \InvalidArgumentException(
                "Unsupported policy operation: {$operation}."
            ),
        };

        return Result::success($result);
    }

    /**
     * List policies.
     *
     * @param SearchCriteria|null $criteria Search criteria.
     * @return array<int, Policy>
     */
    public function list(
        ?SearchCriteria $criteria = null
    ): array {
        return $this->policyRepository->findAll($criteria);
    }

    /**
     * Find a policy by ID.
     *
     * @param int $id Policy ID.
     * @return Policy
     */
    public function find(int $id): Policy
    {
        return $this->findOrFail($id);
    }

    /**
     * Find a policy by its unique key.
     *
     * @param string $policyKey Policy key.
     * @return Policy
     */
    public function findByKey(string $policyKey): Policy
    {
        $policyKey = trim($policyKey);

        if ($policyKey === '') {
            throw new NotFoundException(
                'Policy not found.',
                'POLICY_NOT_FOUND'
            );
        }

        $policy = $this->policyRepository->findByKey($policyKey);

        if ($policy === null) {
            throw new NotFoundException(
                'Policy not found.',
                'POLICY_NOT_FOUND'
            );
        }

        return $policy;
    }

    /**
     * Create a policy.
     *
     * @param array<string, mixed> $data Policy input.
     * @return Policy
     */
    public function create(array $data): Policy
    {
        $this->validator->validate($data);

        $policyKey = trim((string) $data['policy_key']);

        if ($this->policyRepository->findByKey($policyKey) !== null) {
            throw new ConflictException(
                'A policy with this key already exists.',
                'POLICY_KEY_EXISTS'
            );
        }

        $data['policy_key'] = $policyKey;

        return $this->policyRepository->create(
            Policy::fromArray($data)
        );
    }

    /**
     * Update a policy.
     *
     * @param int $id Policy ID.
     * @param array<string, mixed> $data Policy input.
     * @return Policy
     */
    public function update(
        int $id,
        array $data
    ): Policy {
        $policy = $this->findOrFail($id);

        $this->validator->validate($data);

        $policyKey = trim((string) $data['policy_key']);

        $existing = $this->policyRepository->findByKey($policyKey);

        if (
            $existing !== null
            && $existing->getId() !== $id
        ) {
            throw new ConflictException(
                'A policy with this key already exists.',
                'POLICY_KEY_EXISTS'
            );
        }

        $policy->setPolicyKey($policyKey);
        $policy->setPolicyValue(
            (string) $data['policy_value']
        );
        $policy->setDescription(
            isset($data['description'])
                ? (string) $data['description']
                : null
        );
        $policy->setActive(
            (bool) ($data['is_active'] ?? true)
        );

        return $this->policyRepository->update($policy);
    }

    /**
     * Delete a policy.
     *
     * @param int $id Policy ID.
     */
    public function delete(int $id): void
    {
        $this->findOrFail($id);

        if (!$this->policyRepository->delete($id)) {
            throw new ConflictException(
                'The policy could not be deleted.',
                'POLICY_DELETE_FAILED'
            );
        }
    }

    /**
     * Activate a policy.
     *
     * @param int $id Policy ID.
     * @return Policy
     */
    public function activate(int $id): Policy
    {
        return $this->changeActiveStatus($id, true);
    }

    /**
     * Deactivate a policy.
     *
     * @param int $id Policy ID.
     * @return Policy
     */
    public function deactivate(int $id): Policy
    {
        return $this->changeActiveStatus($id, false);
    }

    /**
     * Find a policy or throw when it does not exist.
     *
     * @param int $id Policy ID.
     * @return Policy
     */
    private function findOrFail(int $id): Policy
    {
        if ($id <= 0) {
            throw new NotFoundException(
                'Policy not found.',
                'POLICY_NOT_FOUND'
            );
        }

        $policy = $this->policyRepository->findById($id);

        if ($policy === null) {
            throw new NotFoundException(
                'Policy not found.',
                'POLICY_NOT_FOUND'
            );
        }

        return $policy;
    }

    /**
     * Change the active status of a policy.
     *
     * @param int $id Policy ID.
     * @param bool $active Desired active status.
     * @return Policy
     */
    private function changeActiveStatus(
        int $id,
        bool $active
    ): Policy {
        $policy = $this->findOrFail($id);

        if ($policy->isActive() === $active) {
            return $policy;
        }

        $policy->setActive($active);

        return $this->policyRepository->update($policy);
    }
}