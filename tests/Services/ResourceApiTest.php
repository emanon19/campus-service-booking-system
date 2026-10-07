<?php

declare(strict_types=1);

require_once dirname(__DIR__) . '/bootstrap.php';

use App\Controllers\ResourceController;
use App\Core\Request;
use App\Core\Response;
use App\Core\Result;
use App\Core\Session;
use App\Models\Resource;
use App\Policies\PolicyEngine;
use App\Policies\ResourcePolicy;
use App\Repositories\PermissionRepository;
use App\Repositories\ResourceRepositoryInterface;
use App\Repositories\RoleRepository;
use App\Services\AuthorizationService;
use App\Services\ResourceService;
use App\Support\SearchCriteria;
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
 * Create a resource fixture.
 *
 * @param int $id Resource ID.
 * @param string $name Resource name.
 * @param string $code Resource code.
 * @param bool $isActive Active state.
 * @return Resource Resource fixture.
 */
function makeResource(
    int $id = 1,
    string $name = 'Test Resource',
    string $code = 'TEST-001',
    bool $isActive = true
): Resource {
    return new Resource(
        $id,
        10,
        20,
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
 * @param Resource|null $resource Resource fixture.
 * @return array{repository: ResourceRepositoryInterface, state: array<string, mixed>}
 */
function makeRepository(
    ?Resource $resource = null
): array {
    $state = [
        'findByIdCalls' => 0,
        'searchCalls' => 0,
        'createCalls' => 0,
        'updateCalls' => 0,
        'deleteCalls' => 0,
    ];

    $repository = new class($resource, $state)
        implements ResourceRepositoryInterface {
        /**
         * @param Resource|null $resource Resource fixture.
         * @param array<string, mixed> $state Test state.
         */
        public function __construct(
            private ?Resource $resource,
            private array &$state
        ) {
        }

        public function findById(int $id): ?Resource
        {
            $this->state['findByIdCalls']++;

            if (
                $this->resource !== null
                && $this->resource->getId() === $id
            ) {
                return $this->resource;
            }

            return null;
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
            SearchCriteria $criteria
        ): array {
            $this->state['searchCalls']++;

            $items = $this->resource !== null
                ? [$this->resource]
                : [];

            return [
                'items' => $items,
                'total' => count($items),
                'limit' => $criteria->limit(),
                'offset' => $criteria->offset(),
            ];
        }

        public function create(Resource $resource): Resource
        {
            $this->state['createCalls']++;

            return $resource;
        }

        public function update(Resource $resource): Resource
        {
            $this->state['updateCalls']++;

            return $resource;
        }

        public function delete(int $id): bool
        {
            $this->state['deleteCalls']++;

            return true;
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
 * Create the production resource controller.
 *
 * @param ResourceRepositoryInterface $repository Resource repository.
 * @return ResourceController Resource controller.
 */
function makeController(
    ResourceRepositoryInterface $repository
): ResourceController {
    $authorizationService = new AuthorizationService(
        new RoleRepository(),
        new PermissionRepository()
    );

    $service = new ResourceService(
        $repository,
        new ResourceValidator(),
        new ResourcePolicy($authorizationService),
        new PolicyEngine()
    );

    return new ResourceController(
        new Request(),
        $service
    );
}

/**
 * Run one integration test.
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
    'Resource API controller can be constructed',
    static function (): void {
        $fixture = makeRepository();
        $controller = makeController($fixture['repository']);

        assertTrue(
            $controller instanceof ResourceController,
            'Resource controller should be constructed.'
        );
    }
);

runTest(
    'Resource API service supports list action',
    static function (): void {
        $fixture = makeRepository(
            makeResource()
        );

        $authorizationService = new AuthorizationService(
            new RoleRepository(),
            new PermissionRepository()
        );

        $service = new ResourceService(
            $fixture['repository'],
            new ResourceValidator(),
            new ResourcePolicy($authorizationService),
            new PolicyEngine()
        );

        $result = $service->execute([
            'action' => 'list',
            'user_id' => 1,
        ]);

        assertTrue(
            $result instanceof Result,
            'List endpoint should return a Result.'
        );

        assertTrue(
            $result->isSuccess(),
            'List endpoint should succeed for an authorized user.'
        );

        assertSameValue(
            1,
            $fixture['state']['searchCalls'],
            'List should call repository search once.'
        );
    }
);

runTest(
    'Resource API service view returns resource data',
    static function (): void {
        $fixture = makeRepository(
            makeResource()
        );

        $authorizationService = new AuthorizationService(
            new RoleRepository(),
            new PermissionRepository()
        );

        $service = new ResourceService(
            $fixture['repository'],
            new ResourceValidator(),
            new ResourcePolicy($authorizationService),
            new PolicyEngine()
        );

        $result = $service->execute([
            'action' => 'view',
            'user_id' => 1,
            'id' => 1,
        ]);

        assertTrue(
            $result->isSuccess(),
            'View endpoint should succeed.'
        );

        assertSameValue(
            1,
            $result->data()['id'],
            'View response should contain the requested resource.'
        );
    }
);

runTest(
    'Resource API service returns not found for missing resource',
    static function (): void {
        $fixture = makeRepository();

        $authorizationService = new AuthorizationService(
            new RoleRepository(),
            new PermissionRepository()
        );

        $service = new ResourceService(
            $fixture['repository'],
            new ResourceValidator(),
            new ResourcePolicy($authorizationService),
            new PolicyEngine()
        );

        $result = $service->execute([
            'action' => 'view',
            'user_id' => 1,
            'id' => 999999,
        ]);

        assertTrue(
            !$result->isSuccess(),
            'Missing resource should return a failed result.'
        );

        assertSameValue(
            1,
            $fixture['state']['findByIdCalls'],
            'View should query the repository.'
        );
    }
);

runTest(
    'Resource API service create returns created resource',
    static function (): void {
        $fixture = makeRepository();

        $authorizationService = new AuthorizationService(
            new RoleRepository(),
            new PermissionRepository()
        );

        $service = new ResourceService(
            $fixture['repository'],
            new ResourceValidator(),
            new ResourcePolicy($authorizationService),
            new PolicyEngine()
        );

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
            'Create endpoint should succeed.'
        );

        assertSameValue(
            1,
            $fixture['state']['createCalls'],
            'Create should call repository create once.'
        );

        assertSameValue(
            'Created Resource',
            $result->data()['name'],
            'Create response should contain the resource name.'
        );
    }
);

runTest(
    'Resource API service update returns updated resource',
    static function (): void {
        $fixture = makeRepository(
            makeResource()
        );

        $authorizationService = new AuthorizationService(
            new RoleRepository(),
            new PermissionRepository()
        );

        $service = new ResourceService(
            $fixture['repository'],
            new ResourceValidator(),
            new ResourcePolicy($authorizationService),
            new PolicyEngine()
        );

        $result = $service->execute([
            'action' => 'update',
            'user_id' => 1,
            'id' => 1,
            'name' => 'Updated Resource',
            'code' => 'UPDATED-001',
        ]);

        assertTrue(
            $result->isSuccess(),
            'Update endpoint should succeed.'
        );

        assertSameValue(
            1,
            $fixture['state']['updateCalls'],
            'Update should call repository update once.'
        );
    }
);

runTest(
    'Resource API service delete returns success',
    static function (): void {
        $fixture = makeRepository(
            makeResource()
        );

        $authorizationService = new AuthorizationService(
            new RoleRepository(),
            new PermissionRepository()
        );

        $service = new ResourceService(
            $fixture['repository'],
            new ResourceValidator(),
            new ResourcePolicy($authorizationService),
            new PolicyEngine()
        );

        $result = $service->execute([
            'action' => 'delete',
            'user_id' => 1,
            'id' => 1,
        ]);

        assertTrue(
            $result->isSuccess(),
            'Delete endpoint should succeed.'
        );

        assertSameValue(
            1,
            $fixture['state']['deleteCalls'],
            'Delete should call repository delete once.'
        );
    }
);

runTest(
    'Resource API service deactivate returns inactive resource',
    static function (): void {
        $fixture = makeRepository(
            makeResource()
        );

        $authorizationService = new AuthorizationService(
            new RoleRepository(),
            new PermissionRepository()
        );

        $service = new ResourceService(
            $fixture['repository'],
            new ResourceValidator(),
            new ResourcePolicy($authorizationService),
            new PolicyEngine()
        );

        $result = $service->execute([
            'action' => 'deactivate',
            'user_id' => 1,
            'id' => 1,
        ]);

        assertTrue(
            $result->isSuccess(),
            'Deactivate endpoint should succeed.'
        );

        assertSameValue(
            1,
            $fixture['state']['updateCalls'],
            'Deactivate should call repository update once.'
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