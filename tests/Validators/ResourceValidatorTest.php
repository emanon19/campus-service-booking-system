<?php

declare(strict_types=1);

require_once dirname(__DIR__) . '/bootstrap.php';

use App\Exceptions\ValidationException;
use App\Validators\ResourceValidator;

/**
 * @var list<string> $failures
 */
$failures = [];

/**
 * Assert that resource validation succeeds.
 *
 * @param ResourceValidator $validator Resource validator.
 * @param array<string, mixed> $data Resource input.
 * @param string $message Test description.
 * @param list<string> $failures Failed test messages.
 */
function assertResourceValidationPasses(
    ResourceValidator $validator,
    array $data,
    string $message,
    array &$failures
): void {
    try {
        $validator->validate($data);
        echo "PASS: {$message}\n";
    } catch (ValidationException $exception) {
        $failure = "{$message} — unexpected validation failure: "
            . $exception->getMessage();

        $failures[] = $failure;
        echo "FAIL: {$failure}\n";
    } catch (Throwable $exception) {
        $failure = "{$message} — unexpected exception: "
            . $exception->getMessage();

        $failures[] = $failure;
        echo "FAIL: {$failure}\n";
    }
}

/**
 * Assert that resource validation fails.
 *
 * @param ResourceValidator $validator Resource validator.
 * @param array<string, mixed> $data Resource input.
 * @param string $message Test description.
 * @param list<string> $failures Failed test messages.
 */
function assertResourceValidationFails(
    ResourceValidator $validator,
    array $data,
    string $message,
    array &$failures
): void {
    try {
        $validator->validate($data);

        $failure = "{$message} — expected validation to fail.";
        $failures[] = $failure;

        echo "FAIL: {$failure}\n";
    } catch (ValidationException) {
        echo "PASS: {$message}\n";
    } catch (Throwable $exception) {
        $failure = "{$message} — unexpected exception: "
            . $exception->getMessage();

        $failures[] = $failure;
        echo "FAIL: {$failure}\n";
    }
}

$validator = new ResourceValidator();

$validResource = [
    'resource_type_id' => 1,
    'location_id' => 1,
    'name' => 'Study Room A',
    'code' => 'ROOM-A',
    'description' => 'Study room for students.',
    'capacity' => 10,
    'status' => 'available',
    'is_active' => true,
];

assertResourceValidationPasses(
    $validator,
    $validResource,
    'Valid resource passes validation',
    $failures
);

assertResourceValidationPasses(
    $validator,
    array_merge($validResource, [
        'id' => 1,
    ]),
    'Valid resource with ID passes validation',
    $failures
);

assertResourceValidationPasses(
    $validator,
    array_merge($validResource, [
        'description' => null,
        'capacity' => null,
    ]),
    'Nullable resource fields may be null',
    $failures
);

assertResourceValidationPasses(
    $validator,
    array_merge($validResource, [
        'status' => 'maintenance',
    ]),
    'Maintenance status is valid',
    $failures
);

assertResourceValidationPasses(
    $validator,
    array_merge($validResource, [
        'status' => 'inactive',
    ]),
    'Inactive status is valid',
    $failures
);

assertResourceValidationPasses(
    $validator,
    array_merge($validResource, [
        'capacity' => 1,
    ]),
    'Positive capacity is valid',
    $failures
);

assertResourceValidationPasses(
    $validator,
    [
        'resource_type_id' => 1,
        'location_id' => 1,
        'name' => 'Study Room A',
        'code' => 'ROOM-A',
        'capacity' => 10,
        'status' => 'available',
    ],
    'Missing active flag uses the default value',
    $failures
);

assertResourceValidationFails(
    $validator,
    [
        'location_id' => 1,
        'name' => 'Study Room A',
        'code' => 'ROOM-A',
        'capacity' => 10,
        'status' => 'available',
        'is_active' => true,
    ],
    'Missing resource type ID is rejected',
    $failures
);

assertResourceValidationFails(
    $validator,
    [
        'resource_type_id' => 1,
        'name' => 'Study Room A',
        'code' => 'ROOM-A',
        'capacity' => 10,
        'status' => 'available',
        'is_active' => true,
    ],
    'Missing location ID is rejected',
    $failures
);

assertResourceValidationFails(
    $validator,
    [
        'resource_type_id' => 1,
        'location_id' => 1,
        'code' => 'ROOM-A',
        'capacity' => 10,
        'status' => 'available',
        'is_active' => true,
    ],
    'Missing resource name is rejected',
    $failures
);

assertResourceValidationFails(
    $validator,
    [
        'resource_type_id' => 1,
        'location_id' => 1,
        'name' => 'Study Room A',
        'capacity' => 10,
        'status' => 'available',
        'is_active' => true,
    ],
    'Missing resource code is rejected',
    $failures
);

assertResourceValidationFails(
    $validator,
    [
        'resource_type_id' => 1,
        'location_id' => 1,
        'name' => 'Study Room A',
        'code' => 'ROOM-A',
        'capacity' => 10,
        'is_active' => true,
    ],
    'Missing resource status is rejected',
    $failures
);

assertResourceValidationFails(
    $validator,
    array_merge($validResource, [
        'name' => '',
    ]),
    'Empty resource name is rejected',
    $failures
);

assertResourceValidationFails(
    $validator,
    array_merge($validResource, [
        'code' => '',
    ]),
    'Empty resource code is rejected',
    $failures
);

assertResourceValidationFails(
    $validator,
    array_merge($validResource, [
        'status' => '',
    ]),
    'Empty resource status is rejected',
    $failures
);

assertResourceValidationFails(
    $validator,
    array_merge($validResource, [
        'capacity' => 0,
    ]),
    'Zero capacity is rejected',
    $failures
);

assertResourceValidationFails(
    $validator,
    array_merge($validResource, [
        'capacity' => -1,
    ]),
    'Negative capacity is rejected',
    $failures
);

assertResourceValidationFails(
    $validator,
    array_merge($validResource, [
        'capacity' => 'abc',
    ]),
    'Non-numeric capacity is rejected',
    $failures
);

assertResourceValidationFails(
    $validator,
    array_merge($validResource, [
        'status' => 'unknown',
    ]),
    'Invalid resource status is rejected',
    $failures
);

assertResourceValidationFails(
    $validator,
    array_merge($validResource, [
        'is_active' => 'invalid',
    ]),
    'Invalid active flag value is rejected',
    $failures
);

assertResourceValidationFails(
    $validator,
    array_merge($validResource, [
        'name' => str_repeat('A', 151),
    ]),
    'Resource name exceeding 150 characters is rejected',
    $failures
);

assertResourceValidationFails(
    $validator,
    array_merge($validResource, [
        'code' => str_repeat('A', 51),
    ]),
    'Resource code exceeding 50 characters is rejected',
    $failures
);

echo "\n";

if ($failures === []) {
    echo "ALL TESTS PASSED.\n";
    exit(0);
}

echo "TEST FAILURES: " . count($failures) . "\n";

foreach ($failures as $index => $failure) {
    echo ($index + 1) . ". {$failure}\n";
}

exit(1);