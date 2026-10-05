<?php

declare(strict_types=1);

require dirname(__DIR__, 2) . '/vendor/autoload.php';

use App\Support\SearchCriteria;

/*
|--------------------------------------------------------------------------
| Test 1: Empty criteria
|--------------------------------------------------------------------------
*/

$criteria = new SearchCriteria();

if ($criteria->filters() !== []) {
    echo "FAIL: default filters should be empty.\n";
    exit(1);
}

if ($criteria->sort() !== []) {
    echo "FAIL: default sort should be empty.\n";
    exit(1);
}

if ($criteria->search() !== null) {
    echo "FAIL: default search should be null.\n";
    exit(1);
}

if ($criteria->limit() !== null) {
    echo "FAIL: default limit should be null.\n";
    exit(1);
}

if ($criteria->offset() !== null) {
    echo "FAIL: default offset should be null.\n";
    exit(1);
}

echo "PASS: default criteria is correct.\n";

/*
|--------------------------------------------------------------------------
| Test 2: Filters
|--------------------------------------------------------------------------
*/

$criteria = new SearchCriteria(
    filters: [
        'status' => 'active',
        'resource_type_id' => 2,
    ]
);

if ($criteria->filter('status') !== 'active') {
    echo "FAIL: status filter was not returned correctly.\n";
    exit(1);
}

if ($criteria->filter('resource_type_id') !== 2) {
    echo "FAIL: resource type filter was not returned correctly.\n";
    exit(1);
}

if ($criteria->filter('missing', 'default') !== 'default') {
    echo "FAIL: missing filter default was not returned correctly.\n";
    exit(1);
}

if (!$criteria->hasFilter('status')) {
    echo "FAIL: existing filter was not detected.\n";
    exit(1);
}

if ($criteria->hasFilter('missing')) {
    echo "FAIL: missing filter was incorrectly detected.\n";
    exit(1);
}

echo "PASS: filters work correctly.\n";

/*
|--------------------------------------------------------------------------
| Test 3: Search
|--------------------------------------------------------------------------
*/

$criteria = $criteria->withSearch('study room');

if ($criteria->search() !== 'study room') {
    echo "FAIL: search term was not stored correctly.\n";
    exit(1);
}

if (!$criteria->hasSearch()) {
    echo "FAIL: non-empty search was not detected.\n";
    exit(1);
}

echo "PASS: search term works correctly.\n";

/*
|--------------------------------------------------------------------------
| Test 4: Sorting
|--------------------------------------------------------------------------
*/

$criteria = $criteria->withSort([
    'created_at' => 'DESC',
    'name' => 'ASC',
]);

if ($criteria->sortBy('created_at') !== 'DESC') {
    echo "FAIL: created_at sort was not returned correctly.\n";
    exit(1);
}

if ($criteria->sortBy('name') !== 'ASC') {
    echo "FAIL: name sort was not returned correctly.\n";
    exit(1);
}

if (!$criteria->hasSort('created_at')) {
    echo "FAIL: existing sort was not detected.\n";
    exit(1);
}

if ($criteria->hasSort('missing')) {
    echo "FAIL: missing sort was incorrectly detected.\n";
    exit(1);
}

echo "PASS: sorting works correctly.\n";

/*
|--------------------------------------------------------------------------
| Test 5: Pagination
|--------------------------------------------------------------------------
*/

$criteria = $criteria->withPagination(20, 40);

if ($criteria->limit() !== 20) {
    echo "FAIL: limit was not stored correctly.\n";
    exit(1);
}

if ($criteria->offset() !== 40) {
    echo "FAIL: offset was not stored correctly.\n";
    exit(1);
}

if (!$criteria->hasPagination()) {
    echo "FAIL: pagination was not detected.\n";
    exit(1);
}

echo "PASS: pagination works correctly.\n";

/*
|--------------------------------------------------------------------------
| Test 6: Immutability
|--------------------------------------------------------------------------
*/

$original = new SearchCriteria(
    filters: [
        'status' => 'active',
    ],
    sort: [
        'name' => 'ASC',
    ],
    limit: 10,
    offset: 0,
    search: 'room'
);

$modified = $original
    ->withFilters([
        'status' => 'inactive',
    ])
    ->withSearch('laboratory')
    ->withSort([
        'name' => 'DESC',
    ])
    ->withPagination(50, 100);

if ($original->filter('status') !== 'active') {
    echo "FAIL: original criteria was mutated.\n";
    exit(1);
}

if ($original->search() !== 'room') {
    echo "FAIL: original search was mutated.\n";
    exit(1);
}

if ($original->sortBy('name') !== 'ASC') {
    echo "FAIL: original sort was mutated.\n";
    exit(1);
}

if ($original->limit() !== 10 || $original->offset() !== 0) {
    echo "FAIL: original pagination was mutated.\n";
    exit(1);
}

if ($modified->filter('status') !== 'inactive') {
    echo "FAIL: modified filter was not applied.\n";
    exit(1);
}

if ($modified->search() !== 'laboratory') {
    echo "FAIL: modified search was not applied.\n";
    exit(1);
}

if ($modified->sortBy('name') !== 'DESC') {
    echo "FAIL: modified sort was not applied.\n";
    exit(1);
}

if ($modified->limit() !== 50 || $modified->offset() !== 100) {
    echo "FAIL: modified pagination was not applied.\n";
    exit(1);
}

echo "PASS: criteria is immutable through with* methods.\n";

/*
|--------------------------------------------------------------------------
| Test 7: toArray()
|--------------------------------------------------------------------------
*/

$array = $modified->toArray();

$expected = [
    'filters' => [
        'status' => 'inactive',
    ],
    'sort' => [
        'name' => 'DESC',
    ],
    'search' => 'laboratory',
    'limit' => 50,
    'offset' => 100,
];

if ($array !== $expected) {
    echo "FAIL: toArray() returned unexpected data.\n";
    exit(1);
}

echo "PASS: toArray() works correctly.\n";

/*
|--------------------------------------------------------------------------
| Test 8: Invalid limit
|--------------------------------------------------------------------------
*/

$invalidLimitRejected = false;

try {
    new SearchCriteria(limit: 0);
} catch (InvalidArgumentException) {
    $invalidLimitRejected = true;
}

if (!$invalidLimitRejected) {
    echo "FAIL: zero limit should be rejected.\n";
    exit(1);
}

echo "PASS: invalid limit is rejected.\n";

/*
|--------------------------------------------------------------------------
| Test 9: Invalid offset
|--------------------------------------------------------------------------
*/

$invalidOffsetRejected = false;

try {
    new SearchCriteria(offset: -1);
} catch (InvalidArgumentException) {
    $invalidOffsetRejected = true;
}

if (!$invalidOffsetRejected) {
    echo "FAIL: negative offset should be rejected.\n";
    exit(1);
}

echo "PASS: invalid offset is rejected.\n";

/*
|--------------------------------------------------------------------------
| Test 10: Blank search
|--------------------------------------------------------------------------
*/

$criteria = new SearchCriteria(search: '   ');

if ($criteria->hasSearch()) {
    echo "FAIL: whitespace-only search should not be considered active.\n";
    exit(1);
}

echo "PASS: blank search is handled correctly.\n";

echo "\nAll search criteria tests passed.\n";