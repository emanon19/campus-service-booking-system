<?php

declare(strict_types=1);

use App\Models\Policy;

require_once dirname(__DIR__) . '/bootstrap.php';

$policy = new Policy(
    1,
    'max_peak_bookings_per_user',
    '2',
    'Maximum peak-hour bookings allowed per user.',
    true,
    '2026-10-07 10:00:00+07',
    '2026-10-07 10:00:00+07'
);

assert($policy->getId() === 1);
assert($policy->getPolicyKey() === 'max_peak_bookings_per_user');
assert($policy->getPolicyValue() === '2');
assert($policy->getDescription() === 'Maximum peak-hour bookings allowed per user.');
assert($policy->isActive() === true);
assert($policy->getCreatedAt() === '2026-10-07 10:00:00+07');
assert($policy->getUpdatedAt() === '2026-10-07 10:00:00+07');

$policy->setPolicyKey('peak_hours_start');
$policy->setPolicyValue('08:00');
$policy->setDescription(null);
$policy->setActive(false);

assert($policy->getPolicyKey() === 'peak_hours_start');
assert($policy->getPolicyValue() === '08:00');
assert($policy->getDescription() === null);
assert($policy->isActive() === false);

$array = $policy->toArray();

assert($array['id'] === 1);
assert($array['policy_key'] === 'peak_hours_start');
assert($array['policy_value'] === '08:00');
assert($array['description'] === null);
assert($array['is_active'] === false);

$fromArray = Policy::fromArray([
    'id' => '2',
    'policy_key' => 'max_peak_bookings_per_user',
    'policy_value' => '3',
    'description' => 'Updated limit.',
    'is_active' => '1',
    'created_at' => '2026-10-07 11:00:00+07',
    'updated_at' => '2026-10-07 11:30:00+07',
]);

assert($fromArray->getId() === 2);
assert($fromArray->getPolicyKey() === 'max_peak_bookings_per_user');
assert($fromArray->getPolicyValue() === '3');
assert($fromArray->getDescription() === 'Updated limit.');
assert($fromArray->isActive() === true);

echo "PASS: Policy model tests\n";