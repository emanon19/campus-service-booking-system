<?php

declare(strict_types=1);

use App\Core\Response;
use App\Core\Result;
use App\Events\Event;
use App\Events\EventDispatcher;
use App\Observers\Observer;
use App\Policies\Policy;
use App\Policies\PolicyEngine;
use App\Repositories\BaseRepository;
use App\Services\ServiceInterface;
use App\Support\Pagination;
use App\Support\SearchCriteria;
use App\Support\SearchCriteriaBuilder;
use App\Support\Transaction;
use App\Validators\AbstractValidator;

require_once dirname(__DIR__) . '/bootstrap.php';

final class SharedComponentsTest
{
    private TestIntegrationRepository $repository;

    private Transaction $transaction;

    public function setUp(): void
    {
        $this->repository = new TestIntegrationRepository();

        $db = $this->repository->connectionForTest();

        $db->exec(
            <<<'SQL'
            CREATE TEMP TABLE shared_component_test (
                id SERIAL PRIMARY KEY,
                name VARCHAR(100) NOT NULL,
                status VARCHAR(30) NOT NULL
            )
            SQL
        );

        $this->transaction = new Transaction($db);
    }

    public function tearDown(): void
    {
        $db = $this->repository->connectionForTest();

        if ($db->inTransaction()) {
            $db->rollBack();
        }

        $db->exec(
            'DROP TABLE IF EXISTS shared_component_test'
        );
    }

    public function testResultToResponseIntegration(): void
    {
        $result = Result::success(
            [
                'id' => 1,
                'name' => 'Study Room A',
            ],
            'Resource created successfully.'
        );

        $response = Response::fromResult($result);

        $this->assertSame(
            200,
            $response->statusCode()
        );

        $payload = json_decode(
            (string) $response->content(),
            true,
            512,
            JSON_THROW_ON_ERROR
        );

        $this->assertTrue($payload['success']);
        $this->assertSame(
            1,
            $payload['data']['id']
        );
        $this->assertSame(
            'Study Room A',
            $payload['data']['name']
        );
    }

    public function testValidatorPolicyAndServiceIntegration(): void
    {
        $validator = new TestIntegrationValidator();

        $policy = new class implements Policy {
            public function check(array $context): bool
            {
                return ($context['allowed'] ?? false) === true;
            }
        };

        $policyEngine = new PolicyEngine();

        $service = new class (
            $validator,
            $policyEngine,
            $policy
        ) implements ServiceInterface {
            public function __construct(
                private readonly TestIntegrationValidator $validator,
                private readonly PolicyEngine $policyEngine,
                private readonly Policy $policy
            ) {}

            public function execute(array $input = []): Result
            {
                $this->validator->validate($input);

                $this->policyEngine->enforce(
                    $this->policy,
                    $input
                );

                return Result::success(
                    [
                        'name' => $input['name'],
                    ],
                    'Service operation completed.'
                );
            }
        };

        $result = $service->execute([
            'name' => 'Test Resource',
            'allowed' => true,
        ]);

        $this->assertTrue(
            $result->isSuccess()
        );

        $this->assertSame(
            'Test Resource',
            $result->data()['name']
        );
    }

    public function testRepositoryAndTransactionIntegration(): void
    {
        $id = $this->transaction->run(
            function (): int|string {
                return $this->repository->insert([
                    'name' => 'Transactional Resource',
                    'status' => 'active',
                ]);
            }
        );

        $record = $this->repository->find($id);

        $this->assertNotNull($record);

        $this->assertSame(
            'Transactional Resource',
            $record['name']
        );

        $this->assertSame(
            'active',
            $record['status']
        );
    }

    public function testTransactionRollbackAndRepositoryIntegration(): void
    {
        try {
            $this->transaction->run(
                function (): void {
                    $this->repository->insert([
                        'name' => 'Should Roll Back',
                        'status' => 'active',
                    ]);

                    throw new RuntimeException(
                        'Intentional integration-test failure.'
                    );
                }
            );
        } catch (RuntimeException $exception) {
            $this->assertSame(
                'Intentional integration-test failure.',
                $exception->getMessage()
            );
        }

        $this->assertSame(
            0,
            $this->repository->count()
        );
    }

    public function testEventDispatcherObserverIntegration(): void
    {
        $dispatcher = new EventDispatcher();

        $observer = new class implements Observer {
            public int $handled = 0;

            public function handle(Event $event): void
            {
                $this->handled++;
            }
        };

        $event = new TestIntegrationEvent([
            'booking_id' => 123,
        ]);

        $dispatcher->listen(
            TestIntegrationEvent::class,
            $observer
        );

        $dispatcher->dispatch($event);

        $this->assertSame(
            1,
            $observer->handled
        );

        $this->assertTrue(
            $dispatcher->hasListeners(
                TestIntegrationEvent::class
            )
        );
    }

    public function testSearchCriteriaAndBuilderIntegration(): void
    {
        $criteria = new SearchCriteria(
            filters: [
                'status' => 'active',
            ],
            sort: [
                'name' => 'ASC',
            ],
            limit: 10,
            offset: 20,
            search: 'room'
        );

        $builder = new SearchCriteriaBuilder(
            allowedSortColumns: [
                'name' => '"name"',
                'created_at' => '"created_at"',
            ],
            searchColumns: [
                '"name"',
            ]
        );

        $filters = $builder->buildFilters(
            $criteria->filters(),
            [
                'status' => '"status"',
            ]
        );

        $search = $builder->buildSearch(
            $criteria->search()
        );

        $sort = $builder->buildSort(
            $criteria
        );

        $pagination = $builder->buildPagination(
            $criteria
        );

        $this->assertSame(
            'WHERE "status" = :filter_status',
            $filters['sql']
        );

        $this->assertSame(
            'active',
            $filters['parameters']['filter_status']
        );

        $this->assertSame(
            '("name" ILIKE :search_0)',
            $search['sql']
        );

        $this->assertSame(
            '%room%',
            $search['parameters']['search_0']
        );

        $this->assertSame(
            'ORDER BY "name" ASC',
            $sort
        );

        $this->assertSame(
            'LIMIT 10 OFFSET 20',
            $pagination
        );
    }

    public function testPaginationIntegration(): void
    {
        $pagination = new Pagination(
            page: 2,
            perPage: 10,
            total: 35
        );

        $this->assertSame(
            10,
            $pagination->offset()
        );

        $this->assertSame(
            4,
            $pagination->totalPages()
        );

        $this->assertTrue(
            $pagination->hasNextPage()
        );

        $this->assertTrue(
            $pagination->hasPreviousPage()
        );

        $this->assertSame(
            11,
            $pagination->from()
        );

        $this->assertSame(
            20,
            $pagination->to()
        );
    }

    private function assertTrue(bool $condition): void
    {
        if (!$condition) {
            throw new RuntimeException(
                'Assertion failed: expected true.'
            );
        }
    }

    private function assertSame(
        mixed $expected,
        mixed $actual
    ): void {
        if ($expected !== $actual) {
            throw new RuntimeException(
                sprintf(
                    'Assertion failed. Expected %s, got %s.',
                    var_export($expected, true),
                    var_export($actual, true)
                )
            );
        }
    }

    private function assertNotNull(mixed $value): void
    {
        if ($value === null) {
            throw new RuntimeException(
                'Assertion failed: value must not be null.'
            );
        }
    }
}

final class TestIntegrationValidator extends AbstractValidator
{
    protected function validateData(array $data): void
    {
        $this->required(
            $data,
            'name',
            'Name is required.'
        );

        $this->string(
            $data,
            'name',
            100
        );
    }
}

final class TestIntegrationEvent implements Event
{
    public function __construct(
        private readonly array $eventPayload
    ) {}

    public function payload(): array
    {
        return $this->eventPayload;
    }
}

final class TestIntegrationRepository extends BaseRepository
{
    protected string $table = 'shared_component_test';

    public function connectionForTest(): PDO
    {
        return $this->db;
    }
}

$test = new SharedComponentsTest();

$methods = [
    'testResultToResponseIntegration',
    'testValidatorPolicyAndServiceIntegration',
    'testRepositoryAndTransactionIntegration',
    'testTransactionRollbackAndRepositoryIntegration',
    'testEventDispatcherObserverIntegration',
    'testSearchCriteriaAndBuilderIntegration',
    'testPaginationIntegration',
];

$passed = 0;

foreach ($methods as $method) {
    $test->setUp();

    try {
        $test->{$method}();

        $passed++;

        echo "[PASS] {$method}" . PHP_EOL;
    } catch (Throwable $exception) {
        echo "[FAIL] {$method}" . PHP_EOL;
        echo $exception->getMessage() . PHP_EOL;

        exit(1);
    } finally {
        $test->tearDown();
    }
}

echo PHP_EOL;

echo 'Shared component integration tests passed: '
    . $passed
    . '/'
    . count($methods)
    . PHP_EOL;