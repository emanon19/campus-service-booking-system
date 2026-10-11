<?php

declare(strict_types=1);

use App\Controllers\ReportController;
use App\Database\Database;
use App\Policies\ReportPolicy;
use App\Repositories\PermissionRepository;
use App\Repositories\ReportRepository;
use App\Repositories\RoleRepository;
use App\Services\AuthorizationService;
use App\Services\ReportService;

require_once dirname(__DIR__) . '/bootstrap.php';

$pdo = Database::getInstance()->getConnection();

$authorizationService = new AuthorizationService(
    new RoleRepository(),
    new PermissionRepository()
);

$controller = new ReportController(
    new App\Core\Request(),
    new ReportService(new ReportRepository()),
    new ReportPolicy($authorizationService)
);

$passed = 0;
$failed = 0;

/**
 * Run a test and report its result.
 *
 * @param string $name Test description.
 * @param callable(): void $test Test callback.
 */
function runReportControllerTest(
    string $name,
    callable $test
): void {
    global $passed, $failed;

    try {
        $test();
        $passed++;
        echo "PASS: {$name}" . PHP_EOL;
    } catch (Throwable $exception) {
        $failed++;
        echo "FAIL: {$name} — {$exception->getMessage()}" . PHP_EOL;
    }
}

/**
 * Assert a condition.
 *
 * @param bool $condition Condition to evaluate.
 * @param string $message Failure message.
 */
function assertReportControllerTrue(
    bool $condition,
    string $message
): void {
    if (!$condition) {
        throw new RuntimeException($message);
    }
}

/**
 * Find a seeded user ID.
 *
 * @param PDO $pdo Database connection.
 * @param string $username Username.
 * @return int User ID.
 */
function getReportControllerUserId(
    PDO $pdo,
    string $username
): int {
    $statement = $pdo->prepare(
        'SELECT id FROM users WHERE username = :username LIMIT 1'
    );
    $statement->execute(['username' => $username]);

    $id = $statement->fetchColumn();

    if ($id === false) {
        throw new RuntimeException(
            sprintf('Required test user "%s" was not found.', $username)
        );
    }

    return (int) $id;
}

/**
 * Create a controller with a fixed authenticated user ID.
 *
 * @param int $userId Authenticated user ID.
 * @return ReportController Controller under test.
 */
function makeReportControllerForUser(int $userId): ReportController
{
    $authorizationService = new AuthorizationService(
        new RoleRepository(),
        new PermissionRepository()
    );

    return new ReportController(
        new App\Core\Request(),
        new ReportService(new ReportRepository()),
        new ReportPolicy($authorizationService),
        static fn (): int => $userId
    );
}

/**
 * Create a request with the specified query parameters.
 *
 * @param array<string, mixed> $query Query parameters.
 * @return App\Core\Request Request instance.
 */
function makeReportControllerRequest(array $query): App\Core\Request
{
    return new App\Core\Request(
        query: $query,
        body: [],
        server: [
            'REQUEST_METHOD' => 'GET',
            'REQUEST_URI' => '/api/reports',
            'SCRIPT_NAME' => '/index.php',
        ],
        files: []
    );
}

/**
 * Decode the JSON response body.
 *
 * @param App\Core\Response $response API response.
 * @return array<string, mixed> Decoded response payload.
 */
function decodeReportControllerResponse(
    App\Core\Response $response
): array {
    $decoded = json_decode(
        (string) $response->content(),
        true,
        512,
        JSON_THROW_ON_ERROR
    );

    if (!is_array($decoded)) {
        throw new RuntimeException('Response body must be a JSON object.');
    }

    return $decoded;
}

$userId = getReportControllerUserId($pdo, 'user1');
$adminId = getReportControllerUserId($pdo, 'admin');

runReportControllerTest(
    'Missing report type returns 422',
    static function (): void {
        $controller = makeReportControllerForUser(1);
        $response = $controller->index(
            makeReportControllerRequest([])
        );

        assertReportControllerTrue(
            $response->statusCode() === 422,
            'Expected HTTP 422 for a missing report type.'
        );

        $payload = decodeReportControllerResponse($response);

        assertReportControllerTrue(
            ($payload['success'] ?? null) === false,
            'Expected an unsuccessful response.'
        );

        assertReportControllerTrue(
            ($payload['error']['code'] ?? null) === 'INVALID_REPORT_TYPE',
            'Expected INVALID_REPORT_TYPE.'
        );
    }
);

runReportControllerTest(
    'Unsupported report type returns 422',
    static function (): void {
        $controller = makeReportControllerForUser(1);
        $response = $controller->index(
            makeReportControllerRequest(['type' => 'unknown'])
        );

        assertReportControllerTrue(
            $response->statusCode() === 422,
            'Expected HTTP 422 for an unsupported report type.'
        );
    }
);

runReportControllerTest(
    'User without reports.view receives 403',
    static function () use ($userId): void {
        $controller = makeReportControllerForUser($userId);
        $response = $controller->index(
            makeReportControllerRequest(['type' => 'bookings'])
        );

        assertReportControllerTrue(
            $response->statusCode() === 403,
            'Expected HTTP 403 for a user without reports.view.'
        );

        $payload = decodeReportControllerResponse($response);

        assertReportControllerTrue(
            ($payload['error']['code'] ?? null) === 'FORBIDDEN',
            'Expected FORBIDDEN error code.'
        );
    }
);

runReportControllerTest(
    'Admin can request the bookings report',
    static function () use ($adminId): void {
        $controller = makeReportControllerForUser($adminId);
        $response = $controller->index(
            makeReportControllerRequest([
                'type' => 'bookings',
                'page' => '1',
                'limit' => '10',
            ])
        );

        assertReportControllerTrue(
            $response->statusCode() === 200,
            sprintf(
                'Expected HTTP 200, received %d: %s',
                $response->statusCode(),
                (string) $response->content()
            )
        );

        $payload = decodeReportControllerResponse($response);

        assertReportControllerTrue(
            ($payload['success'] ?? null) === true,
            'Expected a successful report response.'
        );

        $data = $payload['data'] ?? null;

        assertReportControllerTrue(
            is_array($data)
                && isset($data['summary'], $data['items'], $data['pagination']),
            'Expected summary, items, and pagination in report data.'
        );
    }
);

echo PHP_EOL;
echo sprintf(
    'Result: %d passed, %d failed.',
    $passed,
    $failed
) . PHP_EOL;

exit($failed === 0 ? 0 : 1);