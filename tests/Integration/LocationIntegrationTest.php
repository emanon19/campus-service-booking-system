<?php

declare(strict_types=1);

use App\Core\Application;
use App\Core\Result;
use App\Database\Database;
use App\Policies\LocationPolicy;
use App\Policies\PolicyEngine;
use App\Repositories\LocationRepository;
use App\Repositories\PermissionRepository;
use App\Repositories\RoleRepository;
use App\Services\AuthorizationService;
use App\Services\LocationService;
use App\Validators\LocationValidator;

require dirname(__DIR__, 2) . '/vendor/autoload.php';

$app = Application::getInstance();
$app->boot();

$roleRepository = new RoleRepository();
$permissionRepository = new PermissionRepository();

$authorizationService = new AuthorizationService(
    $roleRepository,
    $permissionRepository
);

$repository = new LocationRepository();
$validator = new LocationValidator();
$policy = new LocationPolicy(
    $authorizationService
);
$policyEngine = new PolicyEngine();

$service = new LocationService(
    $repository,
    $validator,
    $policy,
    $policyEngine,
    $authorizationService
);

$db = Database::getInstance()->getConnection();

$testName =
    'Integration Test Location ' .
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

    echo "PASS: Location integration tests\n";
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
 * Test location listing.
 *
 * @param LocationService $service Location service.
 * @param int $adminUserId Administrator user ID.
 */
function testList(
    LocationService $service,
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
        'List locations'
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
 * Test location creation.
 *
 * @param LocationService $service Location service.
 * @param int $adminUserId Administrator user ID.
 * @param string $name Test location name.
 * @param int|null $createdId Created location ID.
 */
function testCreate(
    LocationService $service,
    int $adminUserId,
    string $name,
    ?int &$createdId
): void {
    $result = $service->execute([
        'action' => 'create',
        'user_id' => $adminUserId,
        'name' => $name,
        'building' => 'Integration Building',
        'floor' => '1',
        'room_number' => '101',
        'description' => 'Integration test location.',
        'is_active' => true,
    ]);

    assertSuccess(
        $result,
        'Create location'
    );

    $location = $result->data();

    assertTrue(
        is_array($location),
        'Create result must contain location data.'
    );

    assertTrue(
        isset($location['id']),
        'Created location must contain an ID.'
    );

    assertSame(
        $name,
        $location['name'],
        'Created location name is incorrect.'
    );

    assertSame(
        'Integration Building',
        $location['building'],
        'Created building is incorrect.'
    );

    assertSame(
        '1',
        $location['floor'],
        'Created floor is incorrect.'
    );

    assertSame(
        '101',
        $location['room_number'],
        'Created room number is incorrect.'
    );

    assertSame(
        true,
        $location['is_active'],
        'Created location must be active.'
    );

    $createdId = (int) $location['id'];
}

/**
 * Test location retrieval.
 *
 * @param LocationService $service Location service.
 * @param int $adminUserId Administrator user ID.
 * @param int|null $createdId Created location ID.
 * @param string $expectedName Expected location name.
 */
function testView(
    LocationService $service,
    int $adminUserId,
    ?int $createdId,
    string $expectedName
): void {
    assertTrue(
        $createdId !== null,
        'Created location ID is required for view test.'
    );

    $result = $service->execute([
        'action' => 'view',
        'user_id' => $adminUserId,
        'id' => $createdId,
    ]);

    assertSuccess(
        $result,
        'View location'
    );

    $location = $result->data();

    assertSame(
        $createdId,
        (int) $location['id'],
        'Viewed location ID is incorrect.'
    );

    assertSame(
        $expectedName,
        $location['name'],
        'Viewed location name is incorrect.'
    );
}

/**
 * Test location search.
 *
 * @param LocationService $service Location service.
 * @param int $adminUserId Administrator user ID.
 * @param int|null $createdId Created location ID.
 * @param string $name Test location name.
 */
function testSearch(
    LocationService $service,
    int $adminUserId,
    ?int $createdId,
    string $name
): void {
    assertTrue(
        $createdId !== null,
        'Created location ID is required for search test.'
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
        'Search locations'
    );

    $items = $result->data();

    assertTrue(
        is_array($items),
        'Search result data must be an array.'
    );

    assertTrue(
        count($items) >= 1,
        'Search must return the created location.'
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
        'Search result does not contain the created location.'
    );
}

/**
 * Test location update.
 *
 * @param LocationService $service Location service.
 * @param int $adminUserId Administrator user ID.
 * @param int|null $createdId Created location ID.
 */
function testUpdate(
    LocationService $service,
    int $adminUserId,
    ?int $createdId
): void {
    assertTrue(
        $createdId !== null,
        'Created location ID is required for update test.'
    );

    $result = $service->execute([
        'action' => 'update',
        'user_id' => $adminUserId,
        'id' => $createdId,
        'name' => 'Updated Integration Location',
        'building' => 'Updated Building',
        'floor' => '2',
        'room_number' => '202',
        'description' => 'Updated integration test description.',
        'is_active' => true,
    ]);

    assertSuccess(
        $result,
        'Update location'
    );

    $location = $result->data();

    assertSame(
        'Updated Integration Location',
        $location['name'],
        'Updated location name is incorrect.'
    );

    assertSame(
        'Updated Building',
        $location['building'],
        'Updated building is incorrect.'
    );

    assertSame(
        '2',
        $location['floor'],
        'Updated floor is incorrect.'
    );

    assertSame(
        '202',
        $location['room_number'],
        'Updated room number is incorrect.'
    );
}

/**
 * Test location deactivation.
 *
 * @param LocationService $service Location service.
 * @param int $adminUserId Administrator user ID.
 * @param int|null $createdId Created location ID.
 */
function testDeactivate(
    LocationService $service,
    int $adminUserId,
    ?int $createdId
): void {
    assertTrue(
        $createdId !== null,
        'Created location ID is required for deactivate test.'
    );

    $result = $service->execute([
        'action' => 'deactivate',
        'user_id' => $adminUserId,
        'id' => $createdId,
    ]);

    assertSuccess(
        $result,
        'Deactivate location'
    );

    assertSame(
        false,
        $result->data()['is_active'],
        'Location must be inactive after deactivation.'
    );
}

/**
 * Test location activation.
 *
 * @param LocationService $service Location service.
 * @param int $adminUserId Administrator user ID.
 * @param int|null $createdId Created location ID.
 */
function testActivate(
    LocationService $service,
    int $adminUserId,
    ?int $createdId
): void {
    assertTrue(
        $createdId !== null,
        'Created location ID is required for activate test.'
    );

    $result = $service->execute([
        'action' => 'activate',
        'user_id' => $adminUserId,
        'id' => $createdId,
    ]);

    assertSuccess(
        $result,
        'Activate location'
    );

    assertSame(
        true,
        $result->data()['is_active'],
        'Location must be active after activation.'
    );
}

/**
 * Remove the integration test location.
 *
 * @param PDO $db Database connection.
 * @param int $id Location ID.
 */
function cleanup(
    PDO $db,
    int $id
): void {
    $statement = $db->prepare(
        'DELETE FROM locations WHERE id = :id'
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
