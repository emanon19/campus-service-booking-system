<?php

declare(strict_types=1);

require dirname(__DIR__, 2) . '/vendor/autoload.php';

use App\Support\SearchCriteria;
use App\Support\SearchCriteriaBuilder;
use InvalidArgumentException;

/*
|--------------------------------------------------------------------------
| Builder configuration
|--------------------------------------------------------------------------
*/

$builder = new SearchCriteriaBuilder(
    allowedSortColumns: [
        'name' => '"name"',
        'created_at' => '"created_at"',
    ],
    searchColumns: [
        '"name"',
        '"description"',
    ]
);

/*
|--------------------------------------------------------------------------
| Test 1: Equality filters
|--------------------------------------------------------------------------
*/

$filters = $builder->buildFilters(
    [
        'status' => 'active',
        'resource_type_id' => 2,
    ],
    [
        'status' => '"status"',
        'resource_type_id' => '"resource_type_id"',
    ]
);

if (
    $filters['sql']
    !== 'WHERE "status" = :filter_status AND "resource_type_id" = :filter_resource_type_id'
) {
    echo "FAIL: filter SQL is incorrect.\n";
    exit(1);
}

if (
    $filters['parameters']
    !== [
        'filter_status' => 'active',
        'filter_resource_type_id' => 2,
    ]
) {
    echo "FAIL: filter parameters are incorrect.\n";
    exit(1);
}

echo "PASS: equality filters are built correctly.\n";

/*
|--------------------------------------------------------------------------
| Test 2: Empty filters
|--------------------------------------------------------------------------
*/

$filters = $builder->buildFilters(
    [],
    [
        'status' => '"status"',
    ]
);

if ($filters['sql'] !== '') {
    echo "FAIL: empty filters should produce empty SQL.\n";
    exit(1);
}

if ($filters['parameters'] !== []) {
    echo "FAIL: empty filters should produce no parameters.\n";
    exit(1);
}

echo "PASS: empty filters are handled correctly.\n";

/*
|--------------------------------------------------------------------------
| Test 3: Unknown filter is rejected
|--------------------------------------------------------------------------
*/

$rejected = false;

try {
    $builder->buildFilters(
        [
            'password' => 'secret',
        ],
        [
            'status' => '"status"',
        ]
    );
} catch (InvalidArgumentException) {
    $rejected = true;
}

if (!$rejected) {
    echo "FAIL: unknown filter should be rejected.\n";
    exit(1);
}

echo "PASS: unknown filter is rejected.\n";

/*
|--------------------------------------------------------------------------
| Test 4: Search
|--------------------------------------------------------------------------
*/

$search = $builder->buildSearch('study room');

if (
    $search['sql']
    !== '("name" ILIKE :search_0 OR "description" ILIKE :search_1)'
) {
    echo "FAIL: search SQL is incorrect.\n";
    exit(1);
}

if (
    $search['parameters']
    !== [
        'search_0' => '%study room%',
        'search_1' => '%study room%',
    ]
) {
    echo "FAIL: search parameters are incorrect.\n";
    exit(1);
}

echo "PASS: free-text search is built correctly.\n";

/*
|--------------------------------------------------------------------------
| Test 5: Empty search
|--------------------------------------------------------------------------
*/

$search = $builder->buildSearch('   ');

if ($search['sql'] !== '') {
    echo "FAIL: blank search should produce empty SQL.\n";
    exit(1);
}

if ($search['parameters'] !== []) {
    echo "FAIL: blank search should produce no parameters.\n";
    exit(1);
}

echo "PASS: blank search is handled correctly.\n";

/*
|--------------------------------------------------------------------------
| Test 6: Sorting
|--------------------------------------------------------------------------
*/

$criteria = new SearchCriteria(
    sort: [
        'name' => 'ASC',
        'created_at' => 'DESC',
    ]
);

$sort = $builder->buildSort($criteria);

if (
    $sort
    !== 'ORDER BY "name" ASC, "created_at" DESC'
) {
    echo "FAIL: sort SQL is incorrect.\n";
    exit(1);
}

echo "PASS: sorting is built correctly.\n";

/*
|--------------------------------------------------------------------------
| Test 7: Unknown sort column is rejected
|--------------------------------------------------------------------------
*/

$criteria = new SearchCriteria(
    sort: [
        'password' => 'ASC',
    ]
);

$rejected = false;

try {
    $builder->buildSort($criteria);
} catch (InvalidArgumentException) {
    $rejected = true;
}

if (!$rejected) {
    echo "FAIL: unknown sort column should be rejected.\n";
    exit(1);
}

echo "PASS: unknown sort column is rejected.\n";

/*
|--------------------------------------------------------------------------
| Test 8: Invalid sort direction is rejected by SearchCriteria
|--------------------------------------------------------------------------
*/

$rejected = false;

try {
    new SearchCriteria(
        sort: [
            'name' => 'DROP',
        ]
    );
} catch (InvalidArgumentException) {
    $rejected = true;
}

if (!$rejected) {
    echo "FAIL: invalid sort direction should be rejected.\n";
    exit(1);
}

echo "PASS: invalid sort direction is rejected.\n";

/*
|--------------------------------------------------------------------------
| Test 9: Pagination
|--------------------------------------------------------------------------
*/

$criteria = new SearchCriteria(
    limit: 20,
    offset: 40
);

$pagination = $builder->buildPagination($criteria);

if ($pagination !== 'LIMIT 20 OFFSET 40') {
    echo "FAIL: pagination SQL is incorrect.\n";
    exit(1);
}

echo "PASS: pagination SQL is built correctly.\n";

/*
|--------------------------------------------------------------------------
| Test 10: Limit only
|--------------------------------------------------------------------------
*/

$criteria = new SearchCriteria(
    limit: 10
);

$pagination = $builder->buildPagination($criteria);

if ($pagination !== 'LIMIT 10') {
    echo "FAIL: limit-only pagination is incorrect.\n";
    exit(1);
}

echo "PASS: limit-only pagination works.\n";

/*
|--------------------------------------------------------------------------
| Test 11: Search + filters + sorting + pagination
|--------------------------------------------------------------------------
*/

$criteria = new SearchCriteria(
    filters: [
        'status' => 'active',
    ],
    sort: [
        'name' => 'ASC',
    ],
    limit: 20,
    offset: 40,
    search: 'room'
);

$filters = $builder->buildFilters(
    $criteria->filters(),
    [
        'status' => '"status"',
    ]
);

$search = $builder->buildSearch($criteria->search());

$sort = $builder->buildSort($criteria);

$pagination = $builder->buildPagination($criteria);

if ($filters['sql'] !== 'WHERE "status" = :filter_status') {
    echo "FAIL: combined criteria filter is incorrect.\n";
    exit(1);
}

if ($search['sql'] !== '("name" ILIKE :search_0 OR "description" ILIKE :search_1)') {
    echo "FAIL: combined criteria search is incorrect.\n";
    exit(1);
}

if ($sort !== 'ORDER BY "name" ASC') {
    echo "FAIL: combined criteria sort is incorrect.\n";
    exit(1);
}

if ($pagination !== 'LIMIT 20 OFFSET 40') {
    echo "FAIL: combined criteria pagination is incorrect.\n";
    exit(1);
}

echo "PASS: combined search criteria works correctly.\n";

echo "\nAll search criteria builder tests passed.\n";