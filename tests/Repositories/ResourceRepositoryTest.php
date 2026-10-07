<?php

declare(strict_types=1);

require_once dirname(__DIR__) . '/bootstrap.php';

use App\Database\Database;
use App\Models\Resource;
use App\Repositories\ResourceRepository;
use App\Support\SearchCriteria;

$failures = [];

function assertTrue(
    bool $condition,
    string $message
): void {
    if (!$condition) {
        throw new RuntimeException($message);
    }
}

/**
 * Assert that two values are identical.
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
        throw new RuntimeException(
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
 * Create a database fixture resource type.
 *
 * @param PDO $db Database connection.
 * @return int Created resource type ID.
 */
function createResourceType(PDO $db): int
{
    $statement = $db->query(
        "
            INSERT INTO resource_types (
                name,
                description,
                requires_approval,
                is_active
            )
            VALUES (
                'Repository Test Type',
                'Repository test resource type.',
                FALSE,
                TRUE
            )
            RETURNING id
        "
    );

    $id = $statement->fetchColumn();

    if ($id === false) {
        throw new RuntimeException(
            'Failed to create resource type fixture.'
        );
    }

    return (int) $id;
}

/**
 * Create a database fixture location.
 *
 * @param PDO $db Database connection.
 * @return int Created location ID.
 */
function createLocation(PDO $db): int
{
    $statement = $db->query(
        "
            INSERT INTO locations (
                name,
                building,
                floor,
                room_number,
                description,
                is_active
            )
            VALUES (
                'Repository Test Location',
                'Test Building',
                '1',
                '101',
                'Repository test location.',
                TRUE
            )
            RETURNING id
        "
    );

    $id = $statement->fetchColumn();

    if ($id === false) {
        throw new RuntimeException(
            'Failed to create location fixture.'
        );
    }

    return (int) $id;
}

/**
 * Remove repository test fixtures.
 *
 * @param PDO $db Database connection.
 * @param int $resourceTypeId Resource type fixture ID.
 * @param int $locationId Location fixture ID.
 * @param int $resourceId Resource fixture ID.
 */
function cleanupFixtures(
    PDO $db,
    int $resourceTypeId,
    int $locationId,
    int $resourceId
): void {
    if ($resourceId > 0) {
        $statement = $db->prepare(
            'DELETE FROM resources WHERE id = :id'
        );

        $statement->execute([
            'id' => $resourceId,
        ]);
    }

    if ($locationId > 0) {
        $statement = $db->prepare(
            'DELETE FROM locations WHERE id = :id'
        );

        $statement->execute([
            'id' => $locationId,
        ]);
    }

    if ($resourceTypeId > 0) {
        $statement = $db->prepare(
            'DELETE FROM resource_types WHERE id = :id'
        );

        $statement->execute([
            'id' => $resourceTypeId,
        ]);
    }
}

try {
    $db = Database::getInstance()->getConnection();

    $resourceTypeId = 0;
    $locationId = 0;
    $resourceId = 0;

    try {
        $resourceTypeId = createResourceType($db);
        $locationId = createLocation($db);

        $repository = new ResourceRepository();

        /*
         * create()
         */
        $resource = new Resource(
            null,
            $resourceTypeId,
            $locationId,
            'Repository Test Resource',
            'TEST-RESOURCE-001',
            'Repository test resource.',
            20,
            'available',
            true
        );

        $created = $repository->create($resource);

        $resourceId = $created->getId() ?? 0;

        assertTrue(
            $resourceId > 0,
            'create() should return a persisted resource ID.'
        );

        assertSameValue(
            $resourceTypeId,
            $created->getResourceTypeId(),
            'create() should preserve resource type ID.'
        );

        assertSameValue(
            $locationId,
            $created->getLocationId(),
            'create() should preserve location ID.'
        );

        assertSameValue(
            'Repository Test Resource',
            $created->getName(),
            'create() should preserve resource name.'
        );

        assertSameValue(
            'TEST-RESOURCE-001',
            $created->getCode(),
            'create() should preserve resource code.'
        );

        assertSameValue(
            true,
            $created->isActive(),
            'create() should preserve active status.'
        );

        /*
         * findById()
         */
        $found = $repository->findById($resourceId);

        assertTrue(
            $found !== null,
            'findById() should return the created resource.'
        );

        assertSameValue(
            $resourceId,
            $found->getId(),
            'findById() should return the requested resource.'
        );

        /*
         * findByCode()
         */
        $foundByCode = $repository->findByCode(
            'TEST-RESOURCE-001'
        );

        assertTrue(
            $foundByCode !== null,
            'findByCode() should return the created resource.'
        );

        assertSameValue(
            $resourceId,
            $foundByCode->getId(),
            'findByCode() should return the correct resource.'
        );

        /*
         * exists()
         */
        assertTrue(
            $repository->exists($resourceId),
            'exists() should return true for an existing resource.'
        );

        assertTrue(
            !$repository->exists(999999999),
            'exists() should return false for a missing resource.'
        );

        /*
         * existsByResourceTypeId()
         */
        assertTrue(
            $repository->existsByResourceTypeId($resourceTypeId),
            'existsByResourceTypeId() should return true when resources exist.'
        );

        assertTrue(
            !$repository->existsByResourceTypeId(999999999),
            'existsByResourceTypeId() should return false when no resource exists.'
        );

        /*
         * existsByLocationId()
         */
        assertTrue(
            $repository->existsByLocationId($locationId),
            'existsByLocationId() should return true when resources exist.'
        );

        assertTrue(
            !$repository->existsByLocationId(999999999),
            'existsByLocationId() should return false when no resource exists.'
        );

        /*
         * findActive()
         */
        $activeResources = $repository->findActive();

        assertTrue(
            is_array($activeResources),
            'findActive() should return an array.'
        );

        $activeResourceIds = array_map(
            static fn (Resource $item): ?int => $item->getId(),
            $activeResources
        );

        assertTrue(
            in_array($resourceId, $activeResourceIds, true),
            'findActive() should include the active resource.'
        );

        /*
         * search() - no filters
         */
        $searchResult = $repository->search(
            new SearchCriteria()
        );

        assertTrue(
            isset($searchResult['items']),
            'search() should return items.'
        );

        assertTrue(
            isset($searchResult['total']),
            'search() should return total.'
        );

        assertTrue(
            is_array($searchResult['items']),
            'search() items should be an array.'
        );

        assertTrue(
            $searchResult['total'] >= 1,
            'search() should find the created resource.'
        );

        /*
         * search() - filter by resource type
         */
        $filteredByType = $repository->search(
            new SearchCriteria(
                filters: [
                    'resource_type_id' => $resourceTypeId,
                ]
            )
        );

        assertTrue(
            $filteredByType['total'] >= 1,
            'search() should filter by resource type ID.'
        );

        foreach ($filteredByType['items'] as $item) {
            assertSameValue(
                $resourceTypeId,
                $item->getResourceTypeId(),
                'Resource type filter should return only matching resources.'
            );
        }

        /*
         * search() - filter by location
         */
        $filteredByLocation = $repository->search(
            new SearchCriteria(
                filters: [
                    'location_id' => $locationId,
                ]
            )
        );

        assertTrue(
            $filteredByLocation['total'] >= 1,
            'search() should filter by location ID.'
        );

        foreach ($filteredByLocation['items'] as $item) {
            assertSameValue(
                $locationId,
                $item->getLocationId(),
                'Location filter should return only matching resources.'
            );
        }

        /*
         * search() - filter by status
         */
        $filteredByStatus = $repository->search(
            new SearchCriteria(
                filters: [
                    'status' => 'available',
                ]
            )
        );

        assertTrue(
            $filteredByStatus['total'] >= 1,
            'search() should filter by status.'
        );

        foreach ($filteredByStatus['items'] as $item) {
            assertSameValue(
                'available',
                $item->getStatus(),
                'Status filter should return only matching resources.'
            );
        }

        /*
         * search() - filter by active state
         */
        $filteredByActive = $repository->search(
            new SearchCriteria(
                filters: [
                    'is_active' => true,
                ]
            )
        );

        assertTrue(
            $filteredByActive['total'] >= 1,
            'search() should filter by active state.'
        );

        foreach ($filteredByActive['items'] as $item) {
            assertSameValue(
                true,
                $item->isActive(),
                'Active filter should return only active resources.'
            );
        }

        /*
         * search() - text search
         */
        $searched = $repository->search(
            new SearchCriteria(
                search: 'TEST-RESOURCE-001'
            )
        );

        assertTrue(
            $searched['total'] >= 1,
            'search() should find the resource by code.'
        );

        /*
         * search() - sorting
         */
        $sorted = $repository->search(
            new SearchCriteria(
                sort: [
                    'name' => 'asc',
                ]
            )
        );

        assertTrue(
            is_array($sorted['items']),
            'search() should support sorting.'
        );

        /*
         * search() - pagination
         */
        $paginated = $repository->search(
            new SearchCriteria(
                limit: 1,
                offset: 0
            )
        );

        assertSameValue(
            1,
            count($paginated['items']),
            'search() should respect the limit.'
        );

        assertSameValue(
            1,
            $paginated['limit'],
            'search() should return the requested limit.'
        );

        assertSameValue(
            0,
            $paginated['offset'],
            'search() should return the requested offset.'
        );

        /*
         * update()
         */
        $updatedResource = new Resource(
            $resourceId,
            $resourceTypeId,
            $locationId,
            'Updated Repository Test Resource',
            'TEST-RESOURCE-UPDATED',
            'Updated repository test resource.',
            30,
            'maintenance',
            true
        );

        $updated = $repository->update($updatedResource);

        assertSameValue(
            $resourceId,
            $updated->getId(),
            'update() should preserve the resource ID.'
        );

        assertSameValue(
            'Updated Repository Test Resource',
            $updated->getName(),
            'update() should update the resource name.'
        );

        assertSameValue(
            'TEST-RESOURCE-UPDATED',
            $updated->getCode(),
            'update() should update the resource code.'
        );

        assertSameValue(
            30,
            $updated->getCapacity(),
            'update() should update capacity.'
        );

        assertSameValue(
            'maintenance',
            $updated->getStatus(),
            'update() should update status.'
        );

        /*
         * findByCode() after update
         */
        $updatedByCode = $repository->findByCode(
            'TEST-RESOURCE-UPDATED'
        );

        assertTrue(
            $updatedByCode !== null,
            'findByCode() should find the updated resource.'
        );

        assertSameValue(
            $resourceId,
            $updatedByCode->getId(),
            'findByCode() should return the updated resource.'
        );

        /*
         * delete()
         */
        assertTrue(
            $repository->delete($resourceId),
            'delete() should return true when a resource is deleted.'
        );

        assertTrue(
            !$repository->exists($resourceId),
            'delete() should remove the resource.'
        );

        $resourceId = 0;

        echo "PASS: ResourceRepository repository operations\n";
    } finally {
        cleanupFixtures(
            $db,
            $resourceTypeId,
            $locationId,
            $resourceId
        );
    }
} catch (\Throwable $exception) {
    $failures[] = [
        'name' => 'Repository test setup/execution',
        'message' => $exception->getMessage(),
    ];
}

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