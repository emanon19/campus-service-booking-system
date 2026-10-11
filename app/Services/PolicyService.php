<?php

declare(strict_types=1);

namespace App\Services;

use App\Core\Result;
use App\Events\Event;
use App\Events\EventDispatcher;
use App\Events\PolicyActivated;
use App\Events\PolicyCreated;
use App\Events\PolicyDeactivated;
use App\Events\PolicyDeleted;
use App\Events\PolicyUpdated;
use App\Exceptions\ConflictException;
use App\Exceptions\NotFoundException;
use App\Models\Policy;
use App\Policies\AdminPolicy;
use App\Policies\PolicyEngine;
use App\Repositories\PolicyRepository;
use App\Support\SearchCriteria;
use App\Support\Transaction;
use App\Validators\PolicyValidator;

final class PolicyService implements ServiceInterface
{
    private ?Transaction $transaction;

    public function __construct(
        private readonly PolicyRepository $policyRepository,
        private readonly PolicyValidator $validator,
        private readonly PolicyEngine $policyEngine,
        private readonly AdminPolicy $policy,
        ?Transaction $transaction = null,
        private readonly ?EventDispatcher $eventDispatcher = null
    ) {
        $this->transaction = $transaction;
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

        $userId = $input['user_id'] ?? null;

        if (
            !is_int($userId)
            && !(
                is_string($userId)
                && ctype_digit($userId)
            )
        ) {
            throw new \InvalidArgumentException(
                'Authenticated user ID is required.'
            );
        }

        $userId = (int) $userId;

        $result = match ($operation) {
            'list' => $this->list(
                $userId,
                $input['criteria'] ?? null
            ),
            'find' => $this->find(
                $userId,
                (int) ($input['id'] ?? 0)
            ),
            'find_by_key' => $this->findByKey(
                $userId,
                (string) ($input['policy_key'] ?? '')
            ),
            'create' => $this->create(
                $userId,
                (array) ($input['data'] ?? [])
            ),
            'update' => $this->update(
                $userId,
                (int) ($input['id'] ?? 0),
                (array) ($input['data'] ?? [])
            ),
            'delete' => $this->delete(
                $userId,
                (int) ($input['id'] ?? 0)
            ),
            'activate' => $this->activate(
                $userId,
                (int) ($input['id'] ?? 0)
            ),
            'deactivate' => $this->deactivate(
                $userId,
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
     * @param int $userId Authenticated user ID.
     * @param SearchCriteria|null $criteria Search criteria.
     * @return array<int, Policy>
     */
    public function list(
        int $userId,
        ?SearchCriteria $criteria = null
    ): array {
        $this->authorize($userId, 'view');

        return $this->policyRepository->findAll($criteria);
    }

    /**
     * Find a policy by ID.
     *
     * @param int $userId Authenticated user ID.
     * @param int $id Policy ID.
     * @return Policy
     */
    public function find(
        int $userId,
        int $id
    ): Policy {
        $this->authorize($userId, 'view');

        return $this->findOrFail($id);
    }

    /**
     * Find a policy by its unique key.
     *
     * @param int $userId Authenticated user ID.
     * @param string $policyKey Policy key.
     * @return Policy
     */
    public function findByKey(
        int $userId,
        string $policyKey
    ): Policy {
        $this->authorize($userId, 'view');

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
     * Create a policy and audit the mutation atomically.
     *
     * @param int $userId Authenticated user ID.
     * @param array<string, mixed> $data Policy input.
     * @return Policy
     */
    public function create(
        int $userId,
        array $data
    ): Policy {
        $this->authorize(
            $userId,
            'update_system_settings'
        );

        return $this->transaction()->run(function () use (
            $userId,
            $data
        ): Policy {
            $this->validator->validate($data);

            $policyKey = trim((string) $data['policy_key']);

            if (
                $this->policyRepository->findByKey($policyKey) !== null
            ) {
                throw new ConflictException(
                    'A policy with this key already exists.',
                    'POLICY_KEY_EXISTS'
                );
            }

            $data['policy_key'] = $policyKey;

            $created = $this->policyRepository->create(
                Policy::fromArray($data)
            );

            $this->dispatchWithinTransaction(
                new PolicyCreated($created, $userId)
            );

            return $created;
        });
    }

    /**
     * Update a policy and audit the before/after snapshots atomically.
     *
     * @param int $userId Authenticated user ID.
     * @param int $id Policy ID.
     * @param array<string, mixed> $data Policy input.
     * @return Policy
     */
    public function update(
        int $userId,
        int $id,
        array $data
    ): Policy {
        $this->authorize(
            $userId,
            'update_system_settings'
        );

        return $this->transaction()->run(function () use (
            $userId,
            $id,
            $data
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

            $before = Policy::fromArray($policy->toArray());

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

            $updated = $this->policyRepository->update($policy);

            $this->dispatchWithinTransaction(
                new PolicyUpdated($before, $updated, $userId)
            );

            return $updated;
        });
    }

    /**
     * Delete a policy and audit its former state atomically.
     *
     * @param int $userId Authenticated user ID.
     * @param int $id Policy ID.
     */
    public function delete(
        int $userId,
        int $id
    ): void {
        $this->authorize(
            $userId,
            'update_system_settings'
        );

        $this->transaction()->run(function () use (
            $userId,
            $id
        ): void {
            $policy = $this->findOrFail($id);

            if (!$this->policyRepository->delete($id)) {
                throw new ConflictException(
                    'The policy could not be deleted.',
                    'POLICY_DELETE_FAILED'
                );
            }

            $this->dispatchWithinTransaction(
                new PolicyDeleted($policy, $userId)
            );
        });
    }

    /**
     * Activate a policy.
     *
     * @param int $userId Authenticated user ID.
     * @param int $id Policy ID.
     * @return Policy
     */
    public function activate(
        int $userId,
        int $id
    ): Policy {
        return $this->changeActiveStatus(
            $userId,
            $id,
            true
        );
    }

    /**
     * Deactivate a policy.
     *
     * @param int $userId Authenticated user ID.
     * @param int $id Policy ID.
     * @return Policy
     */
    public function deactivate(
        int $userId,
        int $id
    ): Policy {
        return $this->changeActiveStatus(
            $userId,
            $id,
            false
        );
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
     * Change the active status of a policy and audit the transition.
     *
     * @param int $userId Authenticated user ID.
     * @param int $id Policy ID.
     * @param bool $active Desired active status.
     * @return Policy
     */
    private function changeActiveStatus(
        int $userId,
        int $id,
        bool $active
    ): Policy {
        $this->authorize(
            $userId,
            'update_system_settings'
        );

        return $this->transaction()->run(function () use (
            $userId,
            $id,
            $active
        ): Policy {
            $policy = $this->findOrFail($id);

            if ($policy->isActive() === $active) {
                return $policy;
            }

            $before = Policy::fromArray($policy->toArray());

            $policy->setActive($active);

            $updated = $this->policyRepository->update($policy);

            $event = $active
                ? new PolicyActivated($before, $updated, $userId)
                : new PolicyDeactivated($before, $updated, $userId);

            $this->dispatchWithinTransaction($event);

            return $updated;
        });
    }

    /**
     * Dispatch critical observers before commit and non-critical observers
     * after commit.
     */
    private function dispatchWithinTransaction(Event $event): void
    {
        if ($this->eventDispatcher === null) {
            return;
        }

        $this->eventDispatcher->dispatchCritical($event);

        $this->transaction()->afterCommit(function () use ($event): void {
            $this->eventDispatcher?->dispatchNonCritical($event);
        });
    }

    private function transaction(): Transaction
    {
        return $this->transaction ??= new Transaction();
    }

    /**
     * Authorize a policy configuration operation.
     *
     * @param int $userId Authenticated user ID.
     * @param string $action Authorization action.
     */
    private function authorize(
        int $userId,
        string $action
    ): void {
        $this->policyEngine->enforce(
            $this->policy,
            [
                'user_id' => $userId,
                'action' => $action,
                'resource_type' => 'policy',
            ]
        );
    }
}