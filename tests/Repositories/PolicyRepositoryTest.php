<?php

declare(strict_types=1);

use App\Models\Policy;
use App\Repositories\PolicyRepository;
use App\Support\SearchCriteria;

require_once dirname(__DIR__) . '/bootstrap.php';

$repository = new PolicyRepository();

$prefix = 'test_policy_' . bin2hex(random_bytes(8));

$policies = [];

try {
    $policies[] = $repository->create(
        new Policy(
            null,
            $prefix . '_alpha',
            '10',
            'Alpha repository search policy.',
            true
        )
    );

    $policies[] = $repository->create(
        new Policy(
            null,
            $prefix . '_beta',
            '20',
            'Beta repository search policy.',
            true
        )
    );

    $policies[] = $repository->create(
        new Policy(
            null,
            $prefix . '_inactive',
            '30',
            'Inactive repository policy.',
            false
        )
    );

    foreach ($policies as $policy) {
        if ($policy->getId() === null) {
            throw new RuntimeException(
                'Created policy must have an ID.'
            );
        }
    }

    echo "PASS: Policy repository creates policies." . PHP_EOL;

    $alpha = $repository->findByKey($prefix . '_alpha');

    if ($alpha === null) {
        throw new RuntimeException(
            'Policy repository cannot find policy by key.'
        );
    }

    echo "PASS: Policy repository finds policies by key." . PHP_EOL;

    $filtered = $repository->findAll(
        (new SearchCriteria())->withFilters([
            'policy_key' => $prefix . '_alpha',
        ])
    );

    if (count($filtered) !== 1) {
        throw new RuntimeException(
            'Policy key filtering is incorrect.'
        );
    }

    echo "PASS: Policy repository filters by policy key." . PHP_EOL;

    $valueFiltered = $repository->findAll(
        (new SearchCriteria())->withFilters([
            'policy_value' => '20',
        ])
    );

    if (count($valueFiltered) !== 1) {
        throw new RuntimeException(
            'Policy value filtering is incorrect.'
        );
    }

    echo "PASS: Policy repository filters by policy value." . PHP_EOL;

    $activeFiltered = $repository->findAll(
        (new SearchCriteria())->withFilters([
            'is_active' => true,
        ])
    );

    if (count($activeFiltered) < 2) {
        throw new RuntimeException(
            'Active policy filtering is incorrect.'
        );
    }

    echo "PASS: Policy repository filters by active status." . PHP_EOL;

    $searchByKey = $repository->findAll(
        (new SearchCriteria())->withSearch(
            $prefix . '_alpha'
        )
    );

    if (count($searchByKey) !== 1) {
        throw new RuntimeException(
            'Policy free-text search by key is incorrect.'
        );
    }

    echo "PASS: Policy repository searches policy keys." . PHP_EOL;

    $searchByValue = $repository->findAll(
        (new SearchCriteria())->withSearch('20')
    );

    if (count($searchByValue) !== 1) {
        throw new RuntimeException(
            'Policy free-text search by value is incorrect.'
        );
    }

    echo "PASS: Policy repository searches policy values." . PHP_EOL;

    $searchByDescription = $repository->findAll(
        (new SearchCriteria())->withSearch('Inactive repository')
    );

    if (count($searchByDescription) !== 1) {
        throw new RuntimeException(
            'Policy free-text search by description is incorrect.'
        );
    }

    echo "PASS: Policy repository searches policy descriptions." . PHP_EOL;

    $sorted = $repository->findAll(
        (new SearchCriteria())
            ->withFilters([
                'policy_key' => $prefix . '_alpha',
            ])
            ->withSort([
                'policy_key' => 'DESC',
            ])
    );

    if (count($sorted) !== 1) {
        throw new RuntimeException(
            'Policy sorting query failed.'
        );
    }

    echo "PASS: Policy repository supports sorting." . PHP_EOL;

    $paginated = $repository->findAll(
        (new SearchCriteria())
            ->withSearch($prefix)
            ->withSort([
                'id' => 'ASC',
            ])
            ->withPagination(2, 0)
    );

    if (count($paginated) !== 2) {
        throw new RuntimeException(
            'Policy pagination limit is incorrect.'
        );
    }

    $paginatedOffset = $repository->findAll(
        (new SearchCriteria())
            ->withSearch($prefix)
            ->withSort([
                'id' => 'ASC',
            ])
            ->withPagination(1, 1)
    );

    if (count($paginatedOffset) !== 1) {
        throw new RuntimeException(
            'Policy pagination offset is incorrect.'
        );
    }

    if (
        $paginated[0]->getId() !== $policies[0]->getId()
        || $paginatedOffset[0]->getId() !== $policies[1]->getId()
    ) {
        throw new RuntimeException(
            'Policy pagination ordering is incorrect.'
        );
    }

    echo "PASS: Policy repository supports pagination." . PHP_EOL;

    $activePolicies = $repository->findActive(
        (new SearchCriteria())->withSearch($prefix)
    );

    if (count($activePolicies) !== 2) {
        throw new RuntimeException(
            'findActive() must return only active policies.'
        );
    }

    echo "PASS: Policy repository finds active policies." . PHP_EOL;

    $created = $policies[0];

    $created->setPolicyValue('11');
    $created->setDescription('Updated repository search policy.');

    $updated = $repository->update($created);

    if (
        $updated->getPolicyValue() !== '11'
        || $updated->getDescription() !== 'Updated repository search policy.'
    ) {
        throw new RuntimeException(
            'Policy repository update failed.'
        );
    }

    echo "PASS: Policy repository updates policies." . PHP_EOL;

    foreach ($policies as $policy) {
        $id = $policy->getId();

        if ($id === null || !$repository->exists($id)) {
            throw new RuntimeException(
                'Policy repository exists() failed.'
            );
        }
    }

    echo "PASS: Policy repository checks policy existence." . PHP_EOL;
} finally {
    foreach ($policies as $policy) {
        $id = $policy->getId();

        if ($id !== null) {
            $repository->delete($id);
        }
    }
}

echo "PASS: Policy repository tests." . PHP_EOL;