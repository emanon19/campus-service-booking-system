<?php

declare(strict_types=1);

namespace App\Services;
use App\Repositories\RoleRepository;
use App\Security\RoleNames;
use RuntimeException;

use App\Core\Result;
use App\Events\Event;
use App\Events\EventDispatcher;
use App\Events\UserCreated;
use App\Events\UserUpdated;
use App\Exceptions\ConflictException;
use App\Policies\PolicyEngine;
use App\Policies\UserPolicy;
use App\Repositories\UserRepositoryInterface;
use App\Security\PasswordHasher;
use App\Support\Transaction;
use App\Validators\UserValidator;
use InvalidArgumentException;

final class UserService implements ServiceInterface
{
    public function __construct(
        private readonly UserRepositoryInterface $userRepository,
        private readonly UserValidator $validator,
        private readonly PolicyEngine $policyEngine,
        private readonly UserPolicy $userPolicy,
        private readonly Transaction $transaction,
        private readonly PasswordHasher $passwordHasher,
        private readonly RoleRepository $roleRepository,
        private readonly ?EventDispatcher $eventDispatcher = null
    ) {
    }

    /**
     * Execute a user-management use case.
     *
     * @param array<string, mixed> $input
     */
    public function execute(array $input = []): Result
    {
        $action = $input['action'] ?? null;

        if (!is_string($action) || trim($action) === '') {
            throw new InvalidArgumentException('User service action is required.');
        }

        return match (strtolower(trim($action))) {
            'create' => $this->createUser($input),
            'update' => $this->updateUser($input),
            'get' => $this->getUser($input),
            'list', 'search' => $this->listUsers($input),
            'activate' => $this->setUserActive($input, true),
            'deactivate' => $this->setUserActive($input, false),
            default => throw new InvalidArgumentException(
                sprintf('Unsupported user service action: %s', $action)
            ),
        };
    }

    /**
     * Create a user, assign the default role, and audit the mutation atomically.
     *
     * @param array<string, mixed> $input
     */
    public function createUser(array $input): Result
    {
        $actorId = $this->requireUserId($input['user_id'] ?? null);

        $data = [
            'username' => $input['username'] ?? null,
            'email' => $input['email'] ?? null,
            'full_name' => $input['full_name'] ?? null,
            'phone' => $input['phone'] ?? null,
            'password' => $input['password'] ?? null,
        ];

        if (array_key_exists('is_active', $input)) {
            $data['is_active'] = $input['is_active'];
        }

        $this->validator->validateCreate($data);

        $this->policyEngine->enforce($this->userPolicy, [
            'user_id' => $actorId,
            'action' => 'create',
            'resource_type' => 'user',
        ]);

        $username = trim((string) $data['username']);
        $email = strtolower(trim((string) $data['email']));

        if ($this->userRepository->usernameExists($username)) {
            return Result::failure('Username is already in use.', 'USERNAME_ALREADY_EXISTS');
        }

        if ($this->userRepository->emailExists($email)) {
            return Result::failure('Email address is already in use.', 'EMAIL_ALREADY_EXISTS');
        }

        $defaultRole = $this->roleRepository->findByName(RoleNames::USER);

        if ($defaultRole === null) {
            throw new RuntimeException(
                'Cannot create user: the default USER role is missing.'
            );
        }

        $userData = [
            'username' => $username,
            'email' => $email,
            'full_name' => trim((string) $data['full_name']),
            'phone' => $this->normalizePhone($data['phone'] ?? null),
            'password_hash' => $this->passwordHasher->hash((string) $data['password']),
            'is_active' => $data['is_active'] ?? true,
        ];

        return $this->transaction->run(function () use (
            $actorId,
            $userData,
            $defaultRole
        ): Result {
            try {
                $created = $this->userRepository->create($userData);
            } catch (ConflictException) {
                return Result::failure(
                    'Username or email address is already in use.',
                    'USER_ALREADY_EXISTS'
                );
            }

            $userId = (int) ($created['id'] ?? 0);

            if ($userId <= 0) {
                throw new RuntimeException(
                    'Cannot assign the default role: the created user ID is missing.'
                );
            }

            $this->roleRepository->assignToUser(
                $userId,
                $defaultRole->getId()
            );

            $this->dispatchWithinTransaction(new UserCreated($created, $actorId));

            return Result::success($created, 'User created successfully.');
        });
    }

    /**
     * Update editable user profile fields and audit the change.
     *
     * @param array<string, mixed> $input
     */
    public function updateUser(array $input): Result
    {
        $actorId = $this->requireUserId($input['user_id'] ?? null);
        $targetId = $this->requireUserId($input['target_user_id'] ?? $input['id'] ?? null);

        $data = [];

        foreach (['username', 'email', 'full_name', 'phone'] as $field) {
            if (array_key_exists($field, $input)) {
                $data[$field] = $input[$field];
            }
        }

        if ($data === []) {
            throw new InvalidArgumentException('At least one editable user field is required.');
        }

        $this->validator->validateUpdate($data);

        return $this->transaction->run(function () use ($actorId, $targetId, $data): Result {
            $before = $this->userRepository->findPublicById($targetId);

            if ($before === null) {
                return Result::failure('User not found.', 'USER_NOT_FOUND');
            }

            $this->policyEngine->enforce($this->userPolicy, [
                'user_id' => $actorId,
                'action' => 'update',
                'resource_type' => 'user',
                'resource_id' => $targetId,
                'resource' => $before,
            ]);

            $update = $data;

            if (array_key_exists('username', $update)) {
                $update['username'] = trim((string) $update['username']);

                if ($this->userRepository->usernameExists($update['username'], $targetId)) {
                    return Result::failure('Username is already in use.', 'USERNAME_ALREADY_EXISTS');
                }
            }

            if (array_key_exists('email', $update)) {
                $update['email'] = strtolower(trim((string) $update['email']));

                if ($this->userRepository->emailExists($update['email'], $targetId)) {
                    return Result::failure('Email address is already in use.', 'EMAIL_ALREADY_EXISTS');
                }
            }

            if (array_key_exists('full_name', $update)) {
                $update['full_name'] = trim((string) $update['full_name']);
            }

            if (array_key_exists('phone', $update)) {
                $update['phone'] = $this->normalizePhone($update['phone']);
            }

            try {
                $after = $this->userRepository->update($targetId, $update);
            } catch (ConflictException) {
                return Result::failure(
                    'Username or email address is already in use.',
                    'USER_ALREADY_EXISTS'
                );
            }

            if ($after === null) {
                return Result::failure('User not found.', 'USER_NOT_FOUND');
            }

            $this->dispatchWithinTransaction(
                new UserUpdated($before, $after, $actorId)
            );

            return Result::success($after, 'User updated successfully.');
        });
    }

    /**
     * Retrieve a user after policy evaluation.
     *
     * @param array<string, mixed> $input
     */
    public function getUser(array $input): Result
    {
        $actorId = $this->requireUserId($input['user_id'] ?? null);
        $targetId = $this->requireUserId($input['target_user_id'] ?? $input['id'] ?? null);

        $this->policyEngine->enforce($this->userPolicy, [
            'user_id' => $actorId,
            'action' => 'view',
            'resource_type' => 'user',
            'resource_id' => $targetId,
        ]);

        $user = $this->userRepository->findPublicById($targetId);

        if ($user === null) {
            return Result::failure('User not found.', 'USER_NOT_FOUND');
        }

        return Result::success($user, 'User retrieved successfully.');
    }

    /**
     * List users with pagination and optional supported filters.
     *
     * @param array<string, mixed> $input
     */
    public function listUsers(array $input): Result
    {
        $actorId = $this->requireUserId($input['user_id'] ?? null);

        $this->policyEngine->enforce($this->userPolicy, [
            'user_id' => $actorId,
            'action' => 'view',
            'resource_type' => 'user',
        ]);

        $filters = $input['filters'] ?? [];

        if (!is_array($filters)) {
            throw new InvalidArgumentException('User filters must be an array.');
        }

        $allowedFilters = ['search', 'is_active'];
        foreach ($filters as $key => $value) {
            if (!in_array($key, $allowedFilters, true)) {
                throw new InvalidArgumentException(
                    sprintf('Unsupported user filter: %s', (string) $key)
                );
            }

            if ($key === 'search' && !is_string($value)) {
                throw new InvalidArgumentException('User search filter must be a string.');
            }

            if ($key === 'is_active' && !is_bool($value)) {
                throw new InvalidArgumentException('The is_active filter must be a boolean.');
            }
        }

        $page = $this->requirePaginationValue($input['page'] ?? 1, 'Page', 1);
        $perPage = $this->requirePaginationValue($input['per_page'] ?? 20, 'Page size', 1);

        if ($perPage > 100) {
            throw new InvalidArgumentException('Page size cannot exceed 100.');
        }

        return Result::success(
            $this->userRepository->paginate($filters, $page, $perPage),
            'Users retrieved successfully.'
        );
    }

    /**
     * Activate or deactivate a user and audit the status change.
     *
     * @param array<string, mixed> $input
     */
    private function setUserActive(array $input, bool $active): Result
    {
        $actorId = $this->requireUserId($input['user_id'] ?? null);
        $targetId = $this->requireUserId($input['target_user_id'] ?? $input['id'] ?? null);

        return $this->transaction->run(function () use ($actorId, $targetId, $active): Result {
            $before = $this->userRepository->findPublicById($targetId);

            if ($before === null) {
                return Result::failure('User not found.', 'USER_NOT_FOUND');
            }

            $this->policyEngine->enforce($this->userPolicy, [
                'user_id' => $actorId,
                'action' => 'manage_status',
                'resource_type' => 'user',
                'resource_id' => $targetId,
                'resource' => $before,
            ]);

            if ((bool) $before['is_active'] === $active) {
                return Result::success($before, $active
                    ? 'User is already active.'
                    : 'User is already inactive.');
            }

            $after = $this->userRepository->setActive($targetId, $active);

            if ($after === null) {
                return Result::failure('User not found.', 'USER_NOT_FOUND');
            }

            $this->dispatchWithinTransaction(
                new UserUpdated($before, $after, $actorId)
            );

            return Result::success(
                $after,
                $active ? 'User activated successfully.' : 'User deactivated successfully.'
            );
        });
    }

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

    private function requireUserId(mixed $value): int
    {
        if (
            (!is_int($value) && !(is_string($value) && ctype_digit($value)))
            || (int) $value <= 0
        ) {
            throw new InvalidArgumentException('User ID must be a positive integer.');
        }

        return (int) $value;
    }

    private function requirePaginationValue(mixed $value, string $label, int $minimum): int
    {
        if (
            (!is_int($value) && !(is_string($value) && ctype_digit($value)))
            || (int) $value < $minimum
        ) {
            throw new InvalidArgumentException(
                sprintf('%s must be an integer greater than or equal to %d.', $label, $minimum)
            );
        }

        return (int) $value;
    }

    private function normalizePhone(mixed $value): ?string
    {
        if ($value === null) {
            return null;
        }

        if (!is_string($value)) {
            throw new InvalidArgumentException('Phone must be a string or null.');
        }

        $phone = trim($value);

        return $phone === '' ? null : $phone;
    }
}