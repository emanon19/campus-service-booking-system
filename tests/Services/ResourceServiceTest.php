<?php

declare(strict_types=1);

require_once dirname(__DIR__) . '/bootstrap.php';

use App\Models\Resource;
use App\Policies\PolicyEngine;
use App\Policies\ResourcePolicy;
use App\Repositories\PermissionRepository;
use App\Repositories\ResourceRepositoryInterface;
use App\Repositories\RoleRepository;
use App\Services\AuthorizationService;
use App\Services\ResourceService;
use App\Validators\ResourceValidator;

$failures = [];

/**
 * Assert a condition is true.
 *
 * @param bool $condition Assertion condition.
 * @param string $message Failure message.
 */
function assertTrue(
    bool $condition,
    string $message
): void {
    if (!$condition) {
        throw new \RuntimeException($message);
    }
}

/**
 * Assert two values are identical.
 *
 * @param mixed $expected Expected value.
 * @param mixed $actual Actual value.
 * @param string $message Failure message.
 */
function assertSameValue(
    mixed $expected,
    mixed $actual,
    string $message
): void {
    if ($expected !== $actual) {
        throw new \RuntimeException(
            sprintf(
                '%s Expected: %s, Actual: %s',
                $message,
                var_export($expected, true),
                var_export($actual, true)
            )
        );
    }
}

/**
 * Assert an exception is thrown.
 *
 * @param callable(): mixed $callback Callback to execute.
 * @param string $exceptionClass Expected exception class.
 * @param string $message Failure message.
 */
function assertThrows(
    callable $callback,
    string $exceptionClass,
    string $message
): void {
    try {
        $callback();
    } catch (\Throwable $exception) {
        assertTrue(
            $exception instanceof $exceptionClass,
            sprintf(
                '%s Expected %s, got %s.',
                $message,
                $exceptionClass,
                get_class($exception)
            )
        );

        return;
    }

    throw new \RuntimeException(
        $message . ' Expected an exception.'
    );
}

/**
 * Create a resource fixture.
 *
 * @param int $id Resource ID.
 * @param int $resourceTypeId Resource type ID.
 * @param int $locationId Location ID.
 * @param string $name Resource name.
 * @param string $code Resource code.
 * @param bool $isActive Active state.
 * @return Resource Resource fixture.
 */
function makeResource(
    int $id = 1,
    int $resourceTypeId = 10,
    int $locationId = 20,
    string $name = 'Test Resource',
    string $code = 'TEST-RESOURCE',
    bool $isActive = true
): Resource {
    return new Resource(
        $id,
        $resourceTypeId,
        $locationId,
        $name,
        $code,
        'Test resource.',
        20,
        'available',
        $isActive
    );
}

/**
 * Create a fake resource repository.
 *
 * @param Resource|null $resource Resource returned by findById().
 * @param Resource|null $createdResource Resource returned by create().
 * @param Resource|null $updatedResource Resource returned by update().
 * @param bool $deleteResult Delete operation result.
 * @return array{
 *     repository: ResourceRepositoryInterface,
 *     state: array<string, mixed>
 * }
 */
function makeRepository(
    ?Resource $resource = null,
    ?Resource $createdResource = null,
    ?Resource $updatedResource = null,
    bool $deleteResult = true
): array {
    $state = [
        'findByIdCalls' => 0,
        'createCalls' => 0,
        'updateCalls' => 0,
        'deleteCalls' => 0,
        'lastCreated' => null,
        'lastUpdated' => null,
        'lastDeletedId' => null,
    ];

    $repository = new class(
        $resource,
        $createdResource,
        $updatedResource,
        $deleteResult,
        $state
    ) implements ResourceRepositoryInterface {
        /**
         * @param Resource|null $resource Resource returned by findById().
         * @param Resource|null $createdResource Resource returned by create().
         * @param Resource|null $updatedResource Resource returned by update().
         * @param bool $deleteResult Delete operation result.
         * @param array<string, mixed> $state Mutable test state.
         */
        public function __construct(
            private ?Resource $resource,
            private ?Resource $createdResource,
            private ?Resource $updatedResource,
            private bool $deleteResult,
            private array &$state
        ) {
        }

        public function findById(int $id): ?Resource
        {
            $this->state['findByIdCalls']++;

            if ($this->resource === null) {
                return null;
            }

            return $this->resource->getId() === $id
                ? $this->resource
                : null;
        }

        public function findByCode(string $code): ?Resource
        {
            if (
                $this->resource !== null
                && $this->resource->getCode() === $code
            ) {
                return $this->resource;
            }

            return null;
        }

        public function existsByResourceTypeId(
            int $resourceTypeId
        ): bool {
            return $this->resource !== null
                && $this->resource->getResourceTypeId() === $resourceTypeId;
        }

        public function existsByLocationId(
            int $locationId
        ): bool {
            return $this->resource !== null
                && $this->resource->getLocationId() === $locationId;
        }

        public function search(
            \App\Support\SearchCriteria $criteria
        ): array {
            return [
                'items' => [],
                'total' => 0,
                'limit' => $criteria->limit(),
                'offset' => $criteria->offset(),
            ];
        }

        public function create(Resource $resource): Resource
        {
            $this->state['createCalls']++;
            $this->state['lastCreated'] = $resource;

            return $this->createdResource ?? $resource;
        }

        public function update(Resource $resource): Resource
        {
            $this->state['updateCalls']++;
            $this->state['lastUpdated'] = $resource;

            return $this->updatedResource ?? $resource;
        }

        public function delete(int $id): bool
        {
            $this->state['deleteCalls']++;
            $this->state['lastDeletedId'] = $id;

            return $this->deleteResult;
        }

        public function exists(int $id): bool
        {
            return $this->resource !== null
                && $this->resource->getId() === $id;
        }

        public function findActive(): array
        {
            return $this->resource !== null
                && $this->resource->isActive()
                ? [$this->resource]
                : [];
        }
    };

    return [
        'repository' => $repository,
        'state' => &$state,
    ];
}

/**
 * Create the production resource service.
 *
 * @param ResourceRepositoryInterface $repository Resource repository.
 * @return ResourceService Resource service.
 */
function makeService(
    ResourceRepositoryInterface $repository
): ResourceService {
    $authorizationService = new AuthorizationService(
        new RoleRepository(),
        new PermissionRepository()
    );

    return new ResourceService(
        $repository,
        new ResourceValidator(),
        new ResourcePolicy($authorizationService),
        new PolicyEngine()
    );
}

/**
 * Run one service test.
 *
 * @param string $name Test name.
 * @param callable(): void $test Test callback.
 * @return void
 */
function runTest(
    string $name,
    callable $test
): void {
    global $failures;

    try {
        $test();

        echo "PASS: {$name}\n";
    } catch (\Throwable $exception) {
        $failures[] = [
            'name' => $name,
            'message' => $exception->getMessage(),
        ];

        echo "FAIL: {$name} — {$exception->getMessage()}\n";
    }
}

runTest(
    'ResourceService rejects missing action',
    static function (): void {
        $fixture = makeRepository();
        $service = makeService($fixture['repository']);

        assertThrows(
            static fn () => $service->execute([
                'user_id' => 1,
            ]),
            \InvalidArgumentException::class,
            'Missing action should be rejected.'
        );
    }
);

runTest(
    'ResourceService rejects invalid user ID',
    static function (): void {
        $fixture = makeRepository();
        $service = makeService($fixture['repository']);

        assertThrows(
            static fn () => $service->execute([
                'action' => 'view',
                'user_id' => 'invalid',
                'id' => 1,
            ]),
            \InvalidArgumentException::class,
            'Invalid user ID should be rejected.'
        );
    }
);

runTest(
    'ResourceService rejects unsupported action',
    static function (): void {
        $fixture = makeRepository();
        $service = makeService($fixture['repository']);

        assertThrows(
            static fn () => $service->execute([
                'action' => 'unsupported',
                'user_id' => 1,
            ]),
            \InvalidArgumentException::class,
            'Unsupported action should be rejected.'
        );
    }
);

runTest(
    'ResourceService rejects invalid resource ID',
    static function (): void {
        $fixture = makeRepository();
        $service = makeService($fixture['repository']);

        assertThrows(
            static fn () => $service->execute([
                'action' => 'view',
                'user_id' => 1,
                'id' => 0,
            ]),
            \InvalidArgumentException::class,
            'Invalid resource ID should be rejected.'
        );
    }
);

runTest(
    'ResourceService view returns not found result',
    static function (): void {
        $fixture = makeRepository();
        $service = makeService($fixture['repository']);

        $result = $service->execute([
            'action' => 'view',
            'user_id' => 1,
            'id' => 999,
        ]);

        assertTrue(
            !$result->isSuccess(),
            'View of a missing resource should fail.'
        );

        assertSameValue(
            1,
            $fixture['state']['findByIdCalls'],
            'View should query the repository once.'
        );
    }
);

runTest(
    'ResourceService create validates invalid input',
    static function (): void {
        $fixture = makeRepository();
        $service = makeService($fixture['repository']);

        assertThrows(
            static fn () => $service->execute([
                'action' => 'create',
                'user_id' => 1,
                'resource_type_id' => null,
                'location_id' => null,
                'name' => '',
                'code' => '',
                'status' => 'invalid',
                'is_active' => true,
            ]),
            \App\Exceptions\ValidationException::class,
            'Invalid create data should fail validation.'
        );

        assertSameValue(
            0,
            $fixture['state']['createCalls'],
            'Invalid create data must not reach the repository.'
        );
    }
);

runTest(
    'ResourceService create succeeds for authorized user',
    static function (): void {
        $created = makeResource(
            id: 100,
            name: 'Created Resource',
            code: 'CREATED-001'
        );

        $fixture = makeRepository(
            createdResource: $created
        );

        $service = makeService($fixture['repository']);

        $result = $service->execute([
            'action' => 'create',
            'user_id' => 1,
            'resource_type_id' => 10,
            'location_id' => 20,
            'name' => 'Created Resource',
            'code' => 'CREATED-001',
            'description' => 'Created resource.',
            'capacity' => 20,
            'status' => 'available',
            'is_active' => true,
        ]);

        assertTrue(
            $result->isSuccess(),
            'Authorized create should succeed.'
        );

        assertSameValue(
            1,
            $fixture['state']['createCalls'],
            'Create should reach the repository once.'
        );

        assertTrue(
            $fixture['state']['lastCreated'] instanceof Resource,
            'Create should pass a Resource entity to the repository.'
        );

        assertSameValue(
            'Created Resource',
            $fixture['state']['lastCreated']->getName(),
            'Create should trim and preserve the resource name.'
        );
    }
);

runTest(
    'ResourceService update returns not found result',
    static function (): void {
        $fixture = makeRepository();
        $service = makeService($fixture['repository']);

        $result = $service->execute([
            'action' => 'update',
            'user_id' => 1,
            'id' => 999,
            'name' => 'Updated Resource',
        ]);

        assertTrue(
            !$result->isSuccess(),
            'Update of a missing resource should fail.'
        );

        assertSameValue(
            1,
            $fixture['state']['findByIdCalls'],
            'Update should query the repository once.'
        );

        assertSameValue(
            0,
            $fixture['state']['updateCalls'],
            'Missing resource must not be updated.'
        );
    }
);

runTest(
    'ResourceService update succeeds for authorized user',
    static function (): void {
        $resource = makeResource();

        $updated = makeResource(
            id: 1,
            name: 'Updated Resource',
            code: 'UPDATED-001'
        );

        $fixture = makeRepository(
            resource: $resource,
            updatedResource: $updated
        );

        $service = makeService($fixture['repository']);

        $result = $service->execute([
            'action' => 'update',
            'user_id' => 1,
            'id' => 1,
            'name' => 'Updated Resource',
            'code' => 'UPDATED-001',
        ]);

        assertTrue(
            $result->isSuccess(),
            'Authorized update should succeed.'
        );

        assertSameValue(
            1,
            $fixture['state']['updateCalls'],
            'Update should reach the repository once.'
        );

        assertSameValue(
            'Updated Resource',
            $fixture['state']['lastUpdated']->getName(),
            'Update should apply the supplied name.'
        );

        assertSameValue(
            'UPDATED-001',
            $fixture['state']['lastUpdated']->getCode(),
            'Update should apply the supplied code.'
        );
    }
);

runTest(
    'ResourceService delete returns not found result',
    static function (): void {
        $fixture = makeRepository();
        $service = makeService($fixture['repository']);

        $result = $service->execute([
            'action' => 'delete',
            'user_id' => 1,
            'id' => 999,
        ]);

        assertTrue(
            !$result->isSuccess(),
            'Delete of a missing resource should fail.'
        );

        assertSameValue(
            0,
            $fixture['state']['deleteCalls'],
            'Missing resource must not be deleted.'
        );
    }
);

runTest(
    'ResourceService delete succeeds for authorized user',
    static function (): void {
        $resource = makeResource();

        $fixture = makeRepository(
            resource: $resource,
            deleteResult: true
        );

        $service = makeService($fixture['repository']);

        $result = $service->execute([
            'action' => 'delete',
            'user_id' => 1,
            'id' => 1,
        ]);

        assertTrue(
            $result->isSuccess(),
            'Authorized delete should succeed.'
        );

        assertSameValue(
            1,
            $fixture['state']['deleteCalls'],
            'Delete should reach the repository once.'
        );

        assertSameValue(
            1,
            $fixture['state']['lastDeletedId'],
            'Delete should use the requested resource ID.'
        );
    }
);

runTest(
    'ResourceService delete returns failure when repository delete fails',
    static function (): void {
        $resource = makeResource();

        $fixture = makeRepository(
            resource: $resource,
            deleteResult: false
        );

        $service = makeService($fixture['repository']);

        $result = $service->execute([
            'action' => 'delete',
            'user_id' => 1,
            'id' => 1,
        ]);

        assertTrue(
            !$result->isSuccess(),
            'Failed repository deletion should return failure.'
        );

        assertSameValue(
            1,
            $fixture['state']['deleteCalls'],
            'Delete should still reach the repository.'
        );
    }
);

runTest(
    'ResourceService deactivate returns not found result',
    static function (): void {
        $fixture = makeRepository();
        $service = makeService($fixture['repository']);

        $result = $service->execute([
            'action' => 'deactivate',
            'user_id' => 1,
            'id' => 999,
        ]);

        assertTrue(
            !$result->isSuccess(),
            'Deactivate of a missing resource should fail.'
        );

        assertSameValue(
            0,
            $fixture['state']['updateCalls'],
            'Missing resource must not be updated.'
        );
    }
);

runTest(
    'ResourceService deactivate succeeds for authorized user',
    static function (): void {
        $resource = makeResource(
            isActive: true
        );

        $updated = makeResource(
            id: 1,
            isActive: false
        );

        $fixture = makeRepository(
            resource: $resource,
            updatedResource: $updated
        );

        $service = makeService($fixture['repository']);

        $result = $service->execute([
            'action' => 'deactivate',
            'user_id' => 1,
            'id' => 1,
        ]);

        assertTrue(
            $result->isSuccess(),
            'Authorized deactivate should succeed.'
        );

        assertSameValue(
            1,
            $fixture['state']['updateCalls'],
            'Deactivate should reach the repository once.'
        );

        assertTrue(
            $fixture['state']['lastUpdated'] instanceof Resource,
            'Deactivate should pass a Resource entity to the repository.'
        );

        assertSameValue(
            false,
            $fixture['state']['lastUpdated']->isActive(),
            'Deactivate should set is_active to false.'
        );
    }
);

runTest(
    'ResourceService activate returns not found result',
    static function (): void {
        $fixture = makeRepository();
        $service = makeService($fixture['repository']);

        $result = $service->execute([
            'action' => 'activate',
            'user_id' => 1,
            'id' => 999,
        ]);

        assertTrue(
            !$result->isSuccess(),
            'Activate of a missing resource should fail.'
        );

        assertSameValue(
            0,
            $fixture['state']['updateCalls'],
            'Missing resource must not be updated.'
        );
    }
);

runTest(
    'ResourceService activate succeeds for authorized user',
    static function (): void {
        $resource = makeResource(
            isActive: false
        );

        $updated = makeResource(
            id: 1,
            isActive: true
        );

        $fixture = makeRepository(
            resource: $resource,
            updatedResource: $updated
        );

        $service = makeService($fixture['repository']);

        $result = $service->execute([
            'action' => 'activate',
            'user_id' => 1,
            'id' => 1,
        ]);

        assertTrue(
            $result->isSuccess(),
            'Authorized activate should succeed.'
        );

        assertSameValue(
            1,
            $fixture['state']['updateCalls'],
            'Activate should reach the repository once.'
        );

        assertTrue(
            $fixture['state']['lastUpdated'] instanceof Resource,
            'Activate should pass a Resource entity to the repository.'
        );

        assertSameValue(
            true,
            $fixture['state']['lastUpdated']->isActive(),
            'Activate should set is_active to true.'
        );
    }
);

runTest(
    'ResourceService activate returns already-active result',
    static function (): void {
        $resource = makeResource(
            isActive: true
        );

        $fixture = makeRepository(
            resource: $resource
        );

        $service = makeService($fixture['repository']);

        $result = $service->execute([
            'action' => 'activate',
            'user_id' => 1,
            'id' => 1,
        ]);

        assertTrue(
            !$result->isSuccess(),
            'Activating an already-active resource should fail.'
        );

        assertSameValue(
            0,
            $fixture['state']['updateCalls'],
            'Already-active resource must not be updated.'
        );
    }
);

runTest(
    'ResourceService deactivate succeeds for authorized user',
    static function (): void {
        $resource = makeResource(
            isActive: true
        );

        $updated = makeResource(
            id: 1,
            isActive: false
        );

        $fixture = makeRepository(
            resource: $resource,
            updatedResource: $updated
        );

        $service = makeService($fixture['repository']);

        $result = $service->execute([
            'action' => 'deactivate',
            'user_id' => 1,
            'id' => 1,
        ]);

        assertTrue(
            $result->isSuccess(),
            'Authorized deactivate should succeed.'
        );

        assertSameValue(
            1,
            $fixture['state']['updateCalls'],
            'Deactivate should reach the repository once.'
        );

        assertTrue(
            $fixture['state']['lastUpdated'] instanceof Resource,
            'Deactivate should pass a Resource entity to the repository.'
        );

        assertSameValue(
            false,
            $fixture['state']['lastUpdated']->isActive(),
            'Deactivate should set is_active to false.'
        );
    }
);

runTest(
    'ResourceService deactivate returns already-inactive result',
    static function (): void {
        $resource = makeResource(
            isActive: false
        );

        $fixture = makeRepository(
            resource: $resource
        );

        $service = makeService($fixture['repository']);

        $result = $service->execute([
            'action' => 'deactivate',
            'user_id' => 1,
            'id' => 1,
        ]);

        assertTrue(
            !$result->isSuccess(),
            'Deactivating an already-inactive resource should fail.'
        );

        assertSameValue(
            0,
            $fixture['state']['updateCalls'],
            'Already-inactive resource must not be updated.'
        );
    }
);


if ($failures === []) {
    echo "\nALL TESTS PASSED\n";
    exit(0);
}

echo "\nTEST FAILURES: " . count($failures) . "\n";

foreach ($failures as $index => $failure) {
    echo sprintf(
        "%d. %s — %s\n",
        $index + 1,
        $failure['name'],
        $failure['message']
    );
}

exit(1);