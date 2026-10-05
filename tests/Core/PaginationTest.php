<?php

declare(strict_types=1);

require dirname(__DIR__, 2) . '/vendor/autoload.php';

use App\Support\Pagination;

/*
|--------------------------------------------------------------------------
| Test 1: Default pagination
|--------------------------------------------------------------------------
*/

$pagination = new Pagination();

if ($pagination->page() !== 1) {
    echo "FAIL: default page should be 1.\n";
    exit(1);
}

if ($pagination->perPage() !== 20) {
    echo "FAIL: default per-page should be 20.\n";
    exit(1);
}

if ($pagination->total() !== 0) {
    echo "FAIL: default total should be zero.\n";
    exit(1);
}

if ($pagination->offset() !== 0) {
    echo "FAIL: default offset should be zero.\n";
    exit(1);
}

if ($pagination->totalPages() !== 0) {
    echo "FAIL: empty pagination should have zero pages.\n";
    exit(1);
}

echo "PASS: default pagination works.\n";

/*
|--------------------------------------------------------------------------
| Test 2: Offset calculation
|--------------------------------------------------------------------------
*/

$pagination = new Pagination(
    page: 1,
    perPage: 20,
    total: 100
);

if ($pagination->offset() !== 0) {
    echo "FAIL: page 1 offset should be zero.\n";
    exit(1);
}

$pagination = new Pagination(
    page: 2,
    perPage: 20,
    total: 100
);

if ($pagination->offset() !== 20) {
    echo "FAIL: page 2 offset should be 20.\n";
    exit(1);
}

$pagination = new Pagination(
    page: 5,
    perPage: 20,
    total: 100
);

if ($pagination->offset() !== 80) {
    echo "FAIL: page 5 offset should be 80.\n";
    exit(1);
}

echo "PASS: offset calculation works.\n";

/*
|--------------------------------------------------------------------------
| Test 3: Total pages
|--------------------------------------------------------------------------
*/

$pagination = new Pagination(
    page: 1,
    perPage: 20,
    total: 100
);

if ($pagination->totalPages() !== 5) {
    echo "FAIL: 100 records at 20 per page should produce 5 pages.\n";
    exit(1);
}

$pagination = new Pagination(
    page: 1,
    perPage: 20,
    total: 101
);

if ($pagination->totalPages() !== 6) {
    echo "FAIL: 101 records at 20 per page should produce 6 pages.\n";
    exit(1);
}

echo "PASS: total page calculation works.\n";

/*
|--------------------------------------------------------------------------
| Test 4: Navigation
|--------------------------------------------------------------------------
*/

$pagination = new Pagination(
    page: 3,
    perPage: 20,
    total: 100
);

if (!$pagination->hasNextPage()) {
    echo "FAIL: page 3 should have a next page.\n";
    exit(1);
}

if (!$pagination->hasPreviousPage()) {
    echo "FAIL: page 3 should have a previous page.\n";
    exit(1);
}

if ($pagination->nextPage() !== 4) {
    echo "FAIL: next page should be 4.\n";
    exit(1);
}

if ($pagination->previousPage() !== 2) {
    echo "FAIL: previous page should be 2.\n";
    exit(1);
}

echo "PASS: page navigation works.\n";

/*
|--------------------------------------------------------------------------
| Test 5: First page
|--------------------------------------------------------------------------
*/

$pagination = new Pagination(
    page: 1,
    perPage: 20,
    total: 95
);

if ($pagination->hasPreviousPage()) {
    echo "FAIL: first page should not have previous page.\n";
    exit(1);
}

if ($pagination->previousPage() !== null) {
    echo "FAIL: previous page of first page should be null.\n";
    exit(1);
}

if ($pagination->from() !== 1) {
    echo "FAIL: first page should start at record 1.\n";
    exit(1);
}

if ($pagination->to() !== 20) {
    echo "FAIL: first page should end at record 20.\n";
    exit(1);
}

echo "PASS: first page boundaries work.\n";

/*
|--------------------------------------------------------------------------
| Test 6: Last partial page
|--------------------------------------------------------------------------
*/

$pagination = new Pagination(
    page: 5,
    perPage: 20,
    total: 95
);

if ($pagination->hasNextPage()) {
    echo "FAIL: last page should not have next page.\n";
    exit(1);
}

if ($pagination->nextPage() !== null) {
    echo "FAIL: next page of last page should be null.\n";
    exit(1);
}

if ($pagination->from() !== 81) {
    echo "FAIL: last page should start at record 81.\n";
    exit(1);
}

if ($pagination->to() !== 95) {
    echo "FAIL: last page should end at record 95.\n";
    exit(1);
}

echo "PASS: last partial page boundaries work.\n";

/*
|--------------------------------------------------------------------------
| Test 7: Page beyond available results
|--------------------------------------------------------------------------
*/

$pagination = new Pagination(
    page: 6,
    perPage: 20,
    total: 95
);

if ($pagination->hasResults()) {
    echo "FAIL: page 6 should not contain results.\n";
    exit(1);
}

if ($pagination->from() !== null) {
    echo "FAIL: invalid page from() should be null.\n";
    exit(1);
}

if ($pagination->to() !== null) {
    echo "FAIL: invalid page to() should be null.\n";
    exit(1);
}

if ($pagination->hasNextPage()) {
    echo "FAIL: page 6 should not have next page.\n";
    exit(1);
}

echo "PASS: out-of-range page is handled correctly.\n";

/*
|--------------------------------------------------------------------------
| Test 8: Empty result
|--------------------------------------------------------------------------
*/

$pagination = new Pagination(
    page: 1,
    perPage: 20,
    total: 0
);

if ($pagination->hasResults()) {
    echo "FAIL: empty pagination should have no results.\n";
    exit(1);
}

if ($pagination->from() !== null) {
    echo "FAIL: empty pagination from() should be null.\n";
    exit(1);
}

if ($pagination->to() !== null) {
    echo "FAIL: empty pagination to() should be null.\n";
    exit(1);
}

echo "PASS: empty pagination works.\n";

/*
|--------------------------------------------------------------------------
| Test 9: withTotal()
|--------------------------------------------------------------------------
*/

$pagination = new Pagination(
    page: 2,
    perPage: 20
);

$updated = $pagination->withTotal(45);

if ($pagination->total() !== 0) {
    echo "FAIL: original pagination was mutated.\n";
    exit(1);
}

if ($updated->total() !== 45) {
    echo "FAIL: withTotal() did not update total.\n";
    exit(1);
}

if ($updated->page() !== 2) {
    echo "FAIL: withTotal() changed page.\n";
    exit(1);
}

if ($updated->perPage() !== 20) {
    echo "FAIL: withTotal() changed per-page.\n";
    exit(1);
}

echo "PASS: withTotal() preserves pagination state.\n";

/*
|--------------------------------------------------------------------------
| Test 10: toArray()
|--------------------------------------------------------------------------
*/

$pagination = new Pagination(
    page: 2,
    perPage: 20,
    total: 45
);

$expected = [
    'page' => 2,
    'per_page' => 20,
    'total' => 45,
    'total_pages' => 3,
    'offset' => 20,
    'has_next_page' => true,
    'has_previous_page' => true,
    'next_page' => 3,
    'previous_page' => 1,
    'from' => 21,
    'to' => 40,
];

if ($pagination->toArray() !== $expected) {
    echo "FAIL: toArray() returned unexpected data.\n";
    exit(1);
}

echo "PASS: toArray() works correctly.\n";

/*
|--------------------------------------------------------------------------
| Test 11: Invalid page
|--------------------------------------------------------------------------
*/

$rejected = false;

try {
    new Pagination(page: 0);
} catch (InvalidArgumentException) {
    $rejected = true;
}

if (!$rejected) {
    echo "FAIL: page zero should be rejected.\n";
    exit(1);
}

echo "PASS: invalid page is rejected.\n";

/*
|--------------------------------------------------------------------------
| Test 12: Invalid per-page
|--------------------------------------------------------------------------
*/

$rejected = false;

try {
    new Pagination(perPage: 0);
} catch (InvalidArgumentException) {
    $rejected = true;
}

if (!$rejected) {
    echo "FAIL: zero per-page should be rejected.\n";
    exit(1);
}

echo "PASS: invalid per-page is rejected.\n";

/*
|--------------------------------------------------------------------------
| Test 13: Invalid total
|--------------------------------------------------------------------------
*/

$rejected = false;

try {
    new Pagination(total: -1);
} catch (InvalidArgumentException) {
    $rejected = true;
}

if (!$rejected) {
    echo "FAIL: negative total should be rejected.\n";
    exit(1);
}

echo "PASS: invalid total is rejected.\n";

echo "\nAll pagination tests passed.\n";