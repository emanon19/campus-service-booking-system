<?php

declare(strict_types=1);

require dirname(__DIR__, 2) . '/vendor/autoload.php';

use App\Exceptions\ValidationException;
use App\Support\ReportSearchCriteria;
use App\Support\SearchCriteria;

function assertReportCriteria(bool $condition, string $message): void
{
    if (!$condition) {
        throw new RuntimeException('FAIL: ' . $message);
    }

    echo "PASS: {$message}\n";
}

function assertReportCriteriaInvalid(
    array $parameters,
    string $expectedField,
    ?array $allowedSortColumns = null,
    ?array $allowedStatuses = null
): void {
    try {
        new ReportSearchCriteria(
            $parameters,
            $allowedSortColumns,
            $allowedStatuses
        );
    } catch (ValidationException) {
        echo "PASS: invalid {$expectedField} is rejected.\n";

        return;
    }

    throw new RuntimeException("FAIL: invalid {$expectedField} was accepted.");
}

$criteria = new ReportSearchCriteria();

assertReportCriteria($criteria->page() === 1, 'default page is 1');
assertReportCriteria($criteria->limit() === 20, 'default limit is 20');
assertReportCriteria($criteria->offset() === 0, 'default offset is 0');
assertReportCriteria($criteria->sortBy() === null, 'default sort column is null');
assertReportCriteria($criteria->sortDirection() === 'desc', 'default sort direction is desc');
assertReportCriteria($criteria->includeInactive() === false, 'inactive resources are excluded by default');

$criteria = new ReportSearchCriteria([
    'start_date' => '2026-01-01',
    'end_date' => '2026-01-31',
    'status' => 'approved',
    'resource_id' => '5',
    'resource_type_id' => '2',
    'location_id' => '3',
    'user_id' => '7',
    'supervisor_id' => '9',
    'include_inactive' => 'true',
    'page' => '3',
    'limit' => '25',
    'sort_by' => 'created_at',
    'sort_direction' => 'ASC',
], ['created_at', 'slot_date'], ['pending', 'approved']);

assertReportCriteria($criteria->startDate() === '2026-01-01', 'start date is preserved');
assertReportCriteria($criteria->endDate() === '2026-01-31', 'end date is preserved');
assertReportCriteria($criteria->status() === 'approved', 'status is preserved');
assertReportCriteria($criteria->filters()['resource_id'] === 5, 'resource ID is normalized to integer');
assertReportCriteria($criteria->filters()['resource_type_id'] === 2, 'resource type ID is normalized');
assertReportCriteria($criteria->filters()['location_id'] === 3, 'location ID is normalized');
assertReportCriteria($criteria->filters()['user_id'] === 7, 'user ID is normalized');
assertReportCriteria($criteria->filters()['supervisor_id'] === 9, 'supervisor ID is normalized');
assertReportCriteria($criteria->includeInactive(), 'boolean query parameter is normalized');
assertReportCriteria($criteria->page() === 3, 'page parameter is normalized');
assertReportCriteria($criteria->limit() === 25, 'limit parameter is normalized');
assertReportCriteria($criteria->offset() === 50, 'offset is calculated correctly');
assertReportCriteria($criteria->sortBy() === 'created_at', 'sort column is preserved');
assertReportCriteria($criteria->sortDirection() === 'asc', 'sort direction is normalized');

$searchCriteria = $criteria->toSearchCriteria();

assertReportCriteria($searchCriteria instanceof SearchCriteria, 'criteria converts to shared SearchCriteria');
assertReportCriteria(!$searchCriteria->hasFilter('start_date'), 'date filters are not passed as equality filters');
assertReportCriteria(!$searchCriteria->hasFilter('end_date'), 'end date is not passed as an equality filter');
assertReportCriteria($searchCriteria->filter('resource_id') === 5, 'non-null filters are retained');
assertReportCriteria($searchCriteria->filter('include_inactive') === true, 'include_inactive is retained');
assertReportCriteria($searchCriteria->limit() === 25, 'shared criteria receives limit');
assertReportCriteria($searchCriteria->offset() === 50, 'shared criteria receives offset');
assertReportCriteria($searchCriteria->sortBy('created_at') === 'asc', 'shared criteria receives sorting');

$emptyCriteria = new ReportSearchCriteria();
$emptySearchCriteria = $emptyCriteria->toSearchCriteria();

assertReportCriteria(!$emptySearchCriteria->hasFilter('resource_id'), 'unset optional IDs are omitted');
assertReportCriteria(!$emptySearchCriteria->hasFilter('status'), 'unset status is omitted');
assertReportCriteria($emptySearchCriteria->filter('include_inactive') === false, 'false include_inactive is retained');

assertReportCriteriaInvalid(
    ['start_date' => '2026-02-30'],
    'start_date'
);

assertReportCriteriaInvalid(
    ['start_date' => '2026-02-01', 'end_date' => '2026-01-31'],
    'end_date'
);

assertReportCriteriaInvalid(
    ['start_date' => '01-02-2026'],
    'start_date'
);

assertReportCriteriaInvalid(
    ['resource_id' => '0'],
    'resource_id'
);

assertReportCriteriaInvalid(
    ['user_id' => '-2'],
    'user_id'
);

assertReportCriteriaInvalid(
    ['page' => '0'],
    'page'
);

assertReportCriteriaInvalid(
    ['page' => 'abc'],
    'page'
);

assertReportCriteriaInvalid(
    ['limit' => '101'],
    'limit'
);

assertReportCriteriaInvalid(
    ['limit' => '0'],
    'limit'
);

assertReportCriteriaInvalid(
    ['sort_by' => 'password'],
    'sort_by',
    ['created_at', 'slot_date']
);

assertReportCriteriaInvalid(
    ['sort_direction' => 'DROP'],
    'sort_direction'
);

assertReportCriteriaInvalid(
    ['status' => 'cancelled'],
    'status',
    null,
    ['pending', 'approved', 'rejected']
);

assertReportCriteriaInvalid(
    ['unknown_filter' => 'value'],
    'unknown_filter'
);

$nullDefaults = new ReportSearchCriteria([
    'page' => null,
    'limit' => null,
]);

assertReportCriteria($nullDefaults->page() === 1, 'null page falls back to default');
assertReportCriteria($nullDefaults->limit() === 20, 'null limit falls back to default');

echo "\nAll report search criteria tests passed.\n";