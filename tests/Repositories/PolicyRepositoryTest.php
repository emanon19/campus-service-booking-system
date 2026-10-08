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

assert($created->getId() !== null);
assert($created->getPolicyKey() === $policyKey);
assert($created->getPolicyValue() === '2');
assert($created->getDescription() === 'Repository test policy.');
assert($created->isActive() === true);

$id = $created->getId();

assert($id !== null);

$foundById = $repository->findById($id);

assert($foundById !== null);
assert($foundById->getPolicyKey() === $policyKey);

$foundByKey = $repository->findByKey($policyKey);

assert($foundByKey !== null);
assert($foundByKey->getId() === $id);

$active = $repository->findActiveByKey($policyKey);

assert($active !== null);
assert($active->getId() === $id);

$filtered = $repository->findAll(
    (new SearchCriteria())->withFilters([
        'policy_key' => $policyKey,
    ])
);

assert(count($filtered) === 1);
assert($filtered[0]->getId() === $id);

$created->setPolicyValue('3');
$created->setDescription('Updated repository test policy.');
$updated = $repository->update($created);

assert($updated->getPolicyValue() === '3');
assert($updated->getDescription() === 'Updated repository test policy.');

$created->setActive(false);
$repository->update($created);

assert($repository->findActiveByKey($policyKey) === null);

assert($repository->exists($id) === true);
assert($repository->delete($id) === true);
assert($repository->exists($id) === false);
assert($repository->findById($id) === null);

echo "PASS: Policy repository tests\n";