<?php

declare(strict_types=1);

require_once __DIR__ . '/../../vendor/autoload.php';

use App\Exceptions\ValidationException;
use App\Validators\PolicyValidator;

$validator = new PolicyValidator();

$validator->validate([
    'policy_key' => 'peak_hours_start',
    'policy_value' => '08:00',
    'description' => 'Peak booking hours start time.',
    'is_active' => true,
]);

echo "PASS: Valid policy data is accepted." . PHP_EOL;

try {
    $validator->validate([
        'policy_value' => '08:00',
    ]);

    throw new RuntimeException(
        'Expected validation exception for missing policy key.'
    );
} catch (ValidationException) {
    echo "PASS: Policy key is required." . PHP_EOL;
}

try {
    $validator->validate([
        'policy_key' => str_repeat('a', 101),
        'policy_value' => '08:00',
    ]);

    throw new RuntimeException(
        'Expected validation exception for policy key length.'
    );
} catch (ValidationException) {
    echo "PASS: Policy key length is validated." . PHP_EOL;
}

try {
    $validator->validate([
        'policy_key' => 'peak_hours_start',
        'policy_value' => str_repeat('a', 256),
    ]);

    throw new RuntimeException(
        'Expected validation exception for policy value length.'
    );
} catch (ValidationException) {
    echo "PASS: Policy value length is validated." . PHP_EOL;
}

try {
    $validator->validate([
        'policy_key' => 'peak_hours_start',
        'policy_value' => '08:00',
        'is_active' => 'true',
    ]);

    throw new RuntimeException(
        'Expected validation exception for non-boolean is_active.'
    );
} catch (ValidationException) {
    echo "PASS: Policy active status is validated." . PHP_EOL;
}

try {
    $validator->validate([
        'policy_key' => 'peak_hours_start',
        'policy_value' => '08:00',
        'description' => 123,
    ]);

    throw new RuntimeException(
        'Expected validation exception for non-string description.'
    );
} catch (ValidationException) {
    echo "PASS: Policy description type is validated." . PHP_EOL;
}

echo "PASS: Policy validator tests." . PHP_EOL;