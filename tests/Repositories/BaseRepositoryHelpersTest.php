<?php

declare(strict_types=1);

use App\Repositories\BaseRepository;

$root = dirname(__DIR__, 2);

require_once $root . '/vendor/autoload.php';

$envFile = $root . '/.env';

if (!is_file($envFile)) {
    throw new RuntimeException(
        'Test requires a .env file.'
    );
}

$lines = file(
    $envFile,
    FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES
);

if ($lines === false) {
    throw new RuntimeException(
        'Unable to read .env file.'
    );
}

foreach ($lines as $line) {
    $line = trim($line);

    if ($line === '' || str_starts_with($line, '#')) {
        continue;
    }

    if (!str_contains($line, '=')) {
        continue;
    }

    [$key, $value] = explode('=', $line, 2);

    $key = trim($key);
    $value = trim($value);

    if (
        strlen($value) >= 2
        && (
            ($value[0] === '"' && $value[-1] === '"')
            || ($value[0] === "'" && $value[-1] === "'")
        )
    ) {
        $value = substr($value, 1, -1);
    }

    $_ENV[$key] = $value;
    $_SERVER[$key] = $value;
}

final class BaseRepositoryHelpersTest
{
    private TestHelperRepository $repository;

    public function setUp(): void
    {
        $this->repository = new TestHelperRepository();

        $db = $this->repository->connectionForTest();

        $db->exec(
            <<<'SQL'
            CREATE TEMP TABLE repository_helper_test (
                id SERIAL PRIMARY KEY,
                name VARCHAR(100) NOT NULL,
                status VARCHAR(30) NOT NULL
            )
            SQL
        );

        $this->repository->insertRecordForTest([
            'name' => 'First Record',
            'status' => 'active',
        ]);

        $this->repository->insertRecordForTest([
            'name' => 'Second Record',
            'status' => 'inactive',
        ]);
    }

    public function tearDown(): void
    {
        $this->repository
            ->connectionForTest()
            ->exec(
                'DROP TABLE IF EXISTS repository_helper_test'
            );
    }

    public function testFetchAllReturnsRows(): void
    {
        $rows = $this->repository->getAllRecords();

        $this->assertSame(2, count($rows));

        $this->assertSame(
            'First Record',
            $rows[0]['name']
        );

        $this->assertSame(
            'Second Record',
            $rows[1]['name']
        );
    }

    public function testFetchOneReturnsFirstMatchingRow(): void
    {
        $row = $this->repository->getActiveRecord();

        $this->assertNotNull($row);

        $this->assertSame(
            'First Record',
            $row['name']
        );
    }

    public function testFetchOneReturnsNullWhenNothingMatches(): void
    {
        $row = $this->repository->getMissingRecord();

        $this->assertSame(null, $row);
    }

    public function testFetchColumnReturnsValue(): void
    {
        $count = $this->repository->getRecordCount();

        $this->assertSame(2, (int) $count);
    }

    public function testFetchColumnReturnsNullWhenNothingMatches(): void
    {
        $value = $this->repository->getMissingName();

        $this->assertSame(null, $value);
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

final class TestHelperRepository extends BaseRepository
{
    protected string $table = 'repository_helper_test';

    /**
     * Expose the protected insert helper for repository testing.
     *
     * @param array<string, mixed> $data
     * @return int|string
     */
    public function insertRecordForTest(
        array $data
    ): int|string {
        return $this->insertRecord($data);
    }

    public function getAllRecords(): array
    {
        return $this->fetchAll(
            'SELECT * FROM "repository_helper_test" ORDER BY "id"'
        );
    }

    public function getActiveRecord(): ?array
    {
        return $this->fetchOne(
            <<<'SQL'
            SELECT *
            FROM "repository_helper_test"
            WHERE "status" = :status
            ORDER BY "id"
            LIMIT 1
            SQL,
            [
                'status' => 'active',
            ]
        );
    }

    public function getMissingRecord(): ?array
    {
        return $this->fetchOne(
            <<<'SQL'
            SELECT *
            FROM "repository_helper_test"
            WHERE "status" = :status
            LIMIT 1
            SQL,
            [
                'status' => 'missing',
            ]
        );
    }

    public function getRecordCount(): mixed
    {
        return $this->fetchColumn(
            'SELECT COUNT(*) FROM "repository_helper_test"'
        );
    }

    public function getMissingName(): mixed
    {
        return $this->fetchColumn(
            <<<'SQL'
            SELECT "name"
            FROM "repository_helper_test"
            WHERE "status" = :status
            LIMIT 1
            SQL,
            [
                'status' => 'missing',
            ]
        );
    }

    public function connectionForTest(): PDO
    {
        return $this->db;
    }
}

$test = new BaseRepositoryHelpersTest();

$methods = [
    'testFetchAllReturnsRows',
    'testFetchOneReturnsFirstMatchingRow',
    'testFetchOneReturnsNullWhenNothingMatches',
    'testFetchColumnReturnsValue',
    'testFetchColumnReturnsNullWhenNothingMatches',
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
echo "BaseRepository helper tests passed: {$passed}/"
    . count($methods)
    . PHP_EOL;