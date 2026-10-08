<?php

declare(strict_types=1);

use App\Models\Policy;
use App\Repositories\PolicyRepository;
use App\Support\SearchCriteria;

require_once dirname(__DIR__) . '/bootstrap.php';

$repository = new PolicyRepository();

$policyKey = 'test_policy_' . bin2hex(random_bytes(8));

$policy = new Policy(
    null,
    $policyKey,
    '2',
    'Repository test policy.',
    true
);

$created = $repository->create($policy);

if ($created->getId() === null) {
    throw new RuntimeException('Created policy must have an ID.');
}

if ($created->getPolicyKey() !== $policyKey) {
    throw new RuntimeException('Created policy key is incorrect.');
}

if ($created->getPolicyValue() !== '2') {
    throw new RuntimeException('Created policy value is incorrect.');
}

if ($created->getDescription() !== 'Repository test policy.') {
    throw new RuntimeException('Created policy description is incorrect.');
}

if (!$created->isActive()) {
    throw new RuntimeException('Created policy must be active.');
}

echo "PASS: Policy repository creates policies." . PHP_EOL;

$id = $created->getId();

$foundById = $repository->findById($id);

if ($foundById === null || $foundById->getId() !== $id) {
    throw new RuntimeException('Policy repository cannot find policy by ID.');
}

echo "PASS: Policy repository finds policies by ID." . PHP_EOL;

$foundByKey = $repository->findByKey($policyKey);

if ($foundByKey === null || $foundByKey->getId() !== $id) {
    throw new RuntimeException('Policy repository cannot find policy by key.');
}

echo "PASS: Policy repository finds policies by key." . PHP_EOL;

$active = $repository->findActiveByKey($policyKey);

if ($active === null || $active->getId() !== $id) {
    throw new RuntimeException(
        'Policy repository cannot find active policy by key.'
    );
}

echo "PASS: Policy repository finds active policies." . PHP_EOL;

$filtered = $repository->findAll(
    (new SearchCriteria())->withFilters([
        'policy_key' => $policyKey,
    ])
);

if (count($filtered) !== 1 || $filtered[0]->getId() !== $id) {
    throw new RuntimeException(
        'Policy repository policy-key filtering is incorrect.'
    );
}

echo "PASS: Policy repository filters by policy key." . PHP_EOL;

$created->setPolicyValue('3');
$created->setDescription('Updated repository test policy.');

$updated = $repository->update($created);

if ($updated->getPolicyValue() !== '3') {
    throw new RuntimeException('Policy repository did not update policy value.');
}

if ($updated->getDescription() !== 'Updated repository test policy.') {
    throw new RuntimeException(
        'Policy repository did not update policy description.'
    );
}

echo "PASS: Policy repository updates policies." . PHP_EOL;

$created->setActive(false);
$deactivated = $repository->update($created);

if ($deactivated->isActive()) {
    throw new RuntimeException(
        'Policy repository did not deactivate policy.'
    );
}

if ($repository->findActiveByKey($policyKey) !== null) {
    throw new RuntimeException(
        'Inactive policy must not be returned by findActiveByKey().'
    );
}

echo "PASS: Policy repository handles inactive policies." . PHP_EOL;

if (!$repository->exists($id)) {
    throw new RuntimeException(
        'Policy repository exists() must return true for an existing policy.'
    );
}

if (!$repository->delete($id)) {
    throw new RuntimeException(
        'Policy repository failed to delete policy.'
    );
}

if ($repository->exists($id)) {
    throw new RuntimeException(
        'Deleted policy must not exist.'
    );
}

if ($repository->findById($id) !== null) {
    throw new RuntimeException(
        'Deleted policy must not be returned by findById().'
    );
}

echo "PASS: Policy repository deletes policies." . PHP_EOL;

echo "PASS: Policy repository tests." . PHP_EOL;