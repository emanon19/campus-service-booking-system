<?php

declare(strict_types=1);

use App\Core\Application;
use App\Core\Result;
use App\Database\Database;
use App\Policies\PolicyEngine;
use App\Policies\ResourceTypePolicy;
use App\Repositories\PermissionRepository;
use App\Repositories\ResourceTypeRepository;
use App\Repositories\RoleRepository;
use App\Services\AuthorizationService;
use App\Services\ResourceTypeService;
use App\Validators\ResourceTypeValidator;

require dirname(__DIR__, 2) . '/vendor/autoload.php';

$app = Application::getInstance();
$app->boot();

$roleRepository = new RoleRepository();
$permissionRepository = new PermissionRepository();

$authorizationService = new AuthorizationService(
    $roleRepository,
    $permissionRepository
);

$repository = new ResourceTypeRepository();
$validator = new ResourceTypeValidator();
$policy = new ResourceTypePolicy(
    $authorizationService
);
$policyEngine = new PolicyEngine();

$service = new ResourceTypeService(
    $repository,
    $validator,
    $policy,
    $policyEngine,
    $authorizationService
);

$db = Database::getInstance()->getConnection();

$testName =
    'Integration Test Resource Type ' .
    bin2hex(random_bytes(4));

$adminUserId = resolveAdminUserId($db);

if ($adminUserId === null) {
    throw new RuntimeException(
        'No active admin user is available for integration tests.'
    );
}

$createdId = null;

try {
    testList(
        $service,
        $adminUserId
    );

    testCreate(
        $service,
        $adminUserId,
        $testName,
        $createdId
    );

    testView(
        $service,
        $adminUserId,
        $createdId,
        $testName
    );

    testSearch(
        $service,
        $adminUserId,
        $createdId,
        $testName
    );

    testUpdate(
        $service,
        $adminUserId,
        $createdId
    );

    testDeactivate(
        $service,
        $adminUserId,
        $createdId
    );

    testActivate(
        $service,
        $adminUserId,
        $createdId
    );

    echo "PASS: Resource Type integration tests\n";
} finally {
    if ($createdId !== null) {
        cleanup(
            $db,
            $createdId
        );
    }
}

/**
 * Resolve an active administrator user.
 *
 * @param PDO $db Database connection.
 * @return int|null Administrator user ID.
 */
function resolveAdminUserId(PDO $db): ?int
{
    $statement = $db->prepare(
        <<<'SQL'
        SELECT u.id
        FROM users u
        INNER JOIN user_roles ur
            ON ur.user_id = u.id
        INNER JOIN roles r
            ON r.id = ur.role_id
        WHERE u.is_active = TRUE
          AND r.name = :role
        ORDER BY u.id
        LIMIT 1
        SQL
    );

    $statement->execute([
        'role' => 'admin',
    ]);

    $id = $statement->fetchColumn();

    if ($id === false) {
        return null;
    }

    return (int) $id;
}

/**
 * Test resource type listing.
 *
 * @param ResourceTypeService $service Resource type service.
 * @param int $adminUserId Administrator user ID.
 */
function testList(
    ResourceTypeService $service,
    int $adminUserId
): void {
    $result = $service->execute([
        'action' => 'list',
        'user_id' => $adminUserId,
        'limit' => 10,
        'offset' => 0,
    ]);

    assertSuccess(
        $result,
        'List resource types'
    );

    $items = $result->data();
    $meta = $result->meta();

    assertTrue(
        is_array($items),
        'List result data must be an array.'
    );

    assertTrue(
        is_array($meta),
        'List result meta must be an array.'
    );

    assertTrue(
        array_key_exists('total', $meta),
        'List result meta must contain total.'
    );

    assertTrue(
        array_key_exists('limit', $meta),
        'List result meta must contain limit.'
    );

    assertTrue(
        array_key_exists('offset', $meta),
        'List result meta must contain offset.'
    );
}

/**
 * Test resource type creation.
 *
 * @param ResourceTypeService $service Resource type service.
 * @param int $adminUserId Administrator user ID.
 * @param string $name Test resource type name.
 * @param int|null $createdId Created resource type ID.
 */
function testCreate(
    ResourceTypeService $service,
    int $adminUserId,
    string $name,
    ?int &$createdId
): void {
    $result = $service->execute([
        'action' => 'create',
        'user_id' => $adminUserId,
        'name' => $name,
        'description' => 'Integration test resource type.',
        'requires_approval' => true,
        'is_active' => true,
    ]);

    assertSuccess(
        $result,
        'Create resource type'
    );

    $resourceType = $result->data();

    assertTrue(
        is_array($resourceType),
        'Create result must contain resource type data.'
    );

    assertTrue(
        isset($resourceType['id']),
        'Created resource type must contain an ID.'
    );

    assertSame(
        $name,
        $resourceType['name'],
        'Created resource type name is incorrect.'
    );

    assertSame(
        true,
        $resourceType['requires_approval'],
        'Created approval setting is incorrect.'
    );

    $createdId = (int) $resourceType['id'];
}

/**
 * Test resource type retrieval.
 *
 * @param ResourceTypeService $service Resource type service.
 * @param int $adminUserId Administrator user ID.
 * @param int|null $createdId Created resource type ID.
 * @param string $expectedName Expected resource type name.
 */
function testView(
    ResourceTypeService $service,
    int $adminUserId,
    ?int $createdId,
    string $expectedName
): void {
    assertTrue(
        $createdId !== null,
        'Created resource type ID is required for view test.'
    );

    $result = $service->execute([
        'action' => 'view',
        'user_id' => $adminUserId,
        'id' => $createdId,
    ]);

    assertSuccess(
        $result,
        'View resource type'
    );

    $resourceType = $result->data();

    assertSame(
        $createdId,
        (int) $resourceType['id'],
        'Viewed resource type ID is incorrect.'
    );

    assertSame(
        $expectedName,
        $resourceType['name'],
        'Viewed resource type name is incorrect.'
    );
}

/**
 * Test resource type search.
 *
 * @param ResourceTypeService $service Resource type service.
 * @param int $adminUserId Administrator user ID.
 * @param int|null $createdId Created resource type ID.
 * @param string $name Test resource type name.
 */
function testSearch(
    ResourceTypeService $service,
    int $adminUserId,
    ?int $createdId,
    string $name
): void {
    assertTrue(
        $createdId !== null,
        'Created resource type ID is required for search test.'
    );

    $result = $service->execute([
        'action' => 'list',
        'user_id' => $adminUserId,
        'search' => $name,
        'limit' => 10,
        'offset' => 0,
    ]);

    assertSuccess(
        $result,
        'Search resource types'
    );

    $items = $result->data();

    assertTrue(
        is_array($items),
        'Search result data must be an array.'
    );

    assertTrue(
        count($items) >= 1,
        'Search must return the created resource type.'
    );

    $found = false;

    foreach ($items as $item) {
        if (
            is_array($item)
            && (int) ($item['id'] ?? 0) === $createdId
        ) {
            $found = true;
            break;
        }
    }

    assertTrue(
        $found,
        'Search result does not contain the created resource type.'
    );
}

/**
 * Test resource type update.
 *
 * @param ResourceTypeService $service Resource type service.
 * @param int $adminUserId Administrator user ID.
 * @param int|null $createdId Created resource type ID.
 */
function testUpdate(
    ResourceTypeService $service,
    int $adminUserId,
    ?int $createdId
): void {
    assertTrue(
        $createdId !== null,
        'Created resource type ID is required for update test.'
    );

    $result = $service->execute([
        'action' => 'update',
        'user_id' => $adminUserId,
        'id' => $createdId,
        'name' => 'Updated Integration Resource Type',
        'description' => 'Updated integration test description.',
        'requires_approval' => false,
        'is_active' => true,
    ]);

    assertSuccess(
        $result,
        'Update resource type'
    );

    $resourceType = $result->data();

    assertSame(
        'Updated Integration Resource Type',
        $resourceType['name'],
        'Updated resource type name is incorrect.'
    );

    assertSame(
        false,
        $resourceType['requires_approval'],
        'Updated approval setting is incorrect.'
    );
}

/**
 * Test resource type deactivation.
 *
 * @param ResourceTypeService $service Resource type service.
 * @param int $adminUserId Administrator user ID.
 * @param int|null $createdId Created resource type ID.
 */
function testDeactivate(
    ResourceTypeService $service,
    int $adminUserId,
    ?int $createdId
): void {
    assertTrue(
        $createdId !== null,
        'Created resource type ID is required for deactivate test.'
    );

    $result = $service->execute([
        'action' => 'deactivate',
        'user_id' => $adminUserId,
        'id' => $createdId,
    ]);

    assertSuccess(
        $result,
        'Deactivate resource type'
    );

    assertSame(
        false,
        $result->data()['is_active'],
        'Resource type must be inactive after deactivation.'
    );
}

/**
 * Test resource type activation.
 *
 * @param ResourceTypeService $service Resource type service.
 * @param int $adminUserId Administrator user ID.
 * @param int|null $createdId Created resource type ID.
 */
function testActivate(
    ResourceTypeService $service,
    int $adminUserId,
    ?int $createdId
): void {
    assertTrue(
        $createdId !== null,
        'Created resource type ID is required for activate test.'
    );

    $result = $service->execute([
        'action' => 'activate',
        'user_id' => $adminUserId,
        'id' => $createdId,
    ]);

    assertSuccess(
        $result,
        'Activate resource type'
    );

    assertSame(
        true,
        $result->data()['is_active'],
        'Resource type must be active after activation.'
    );
}

/**
 * Remove the integration test resource type.
 *
 * @param PDO $db Database connection.
 * @param int $id Resource type ID.
 */
function cleanup(
    PDO $db,
    int $id
): void {
    $statement = $db->prepare(
        'DELETE FROM resource_types WHERE id = :id'
    );

    $statement->execute([
        'id' => $id,
    ]);
}

/**
 * Assert a successful service result.
 *
 * @param Result $result Service result.
 * @param string $operation Operation being tested.
 */
function assertSuccess(
    Result $result,
    string $operation
): void {
    assertTrue(
        $result->isSuccess(),
        $operation . ' failed: ' . $result->message()
    );
}

/**
 * Assert a condition.
 *
 * @param bool $condition Assertion condition.
 * @param string $message Assertion failure message.
 */
function assertTrue(
    bool $condition,
    string $message
): void {
    if (!$condition) {
        throw new RuntimeException(
            'FAIL: ' . $message
        );
    }
}

/**
 * Assert two values are identical.
 *
 * @param mixed $expected Expected value.
 * @param mixed $actual Actual value.
 * @param string $message Assertion failure message.
 */
function assertSame(
    mixed $expected,
    mixed $actual,
    string $message
): void {
    if ($expected !== $actual) {
        throw new RuntimeException(
            sprintf(
                'FAIL: %s Expected [%s], got [%s].',
                $message,
                var_export($expected, true),
                var_export($actual, true)
            )
        );
    }
}