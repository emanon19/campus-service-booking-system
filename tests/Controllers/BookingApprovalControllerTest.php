<?php

declare(strict_types=1);

require_once __DIR__ . '/../bootstrap.php';

final class BookingApprovalControllerTest
{
    private string $root;

    public function __construct()
    {
        $this->root = dirname(__DIR__, 2);
    }

    public function run(): void
    {
        $this->testUnauthenticatedRequestsReturn401();
        $this->testApprovalActionsUseAuthenticatedIdentity();
        $this->testActionsReturnStandardServiceResponses();
        $this->testApprovalRoutesAreRegistered();
    }

    private function testUnauthenticatedRequestsReturn401(): void
    {
        $controller = $this->source(
            'app/Controllers/BookingApprovalController.php'
        );

        $this->contains(
            $controller,
            'if ($userId <= 0)',
            'Controller must reject requests without an authenticated user.'
        );

        $this->contains(
            $controller,
            "'AUTHENTICATION_REQUIRED'",
            'Authentication errors must use the standard error code.'
        );

        $this->contains(
            $controller,
            '401',
            'Authentication failures must return HTTP 401.'
        );

        $this->pass(__FUNCTION__);
    }

    private function testApprovalActionsUseAuthenticatedIdentity(): void
    {
        $controller = $this->source(
            'app/Controllers/BookingApprovalController.php'
        );

        $this->contains(
            $controller,
            "'user_id' => \$userId",
            'The service must receive the authenticated user ID.'
        );

        $this->contains(
            $controller,
            "'booking_id' => \$id",
            'The service must receive the route booking ID.'
        );

        $this->contains(
            $controller,
            "'comment' => \$input['comment'] ?? null",
            'The service must receive the optional decision comment.'
        );

        $this->contains(
            $controller,
            'return $this->decide(',
            'Approval endpoints must share the decision handler.'
        );

        $this->pass(__FUNCTION__);
    }

    private function testActionsReturnStandardServiceResponses(): void
    {
        $controller = $this->source(
            'app/Controllers/BookingApprovalController.php'
        );

        $this->contains(
            $controller,
            'Response::fromResult(',
            'Service results must use the standard response converter.'
        );

        $this->contains(
            $controller,
            "'approve'",
            'The approval endpoint must invoke the approve action.'
        );

        $this->contains(
            $controller,
            "'reject'",
            'The rejection endpoint must invoke the reject action.'
        );

        $this->pass(__FUNCTION__);
    }

    private function testApprovalRoutesAreRegistered(): void
    {
        $routes = $this->source('routes/api.php');

        $this->contains(
            $routes,
            'BookingApprovalController',
            'Approval API routes must reference the approval controller.'
        );

        $this->contains(
            $routes,
            'approve',
            'The approval endpoint must be registered.'
        );

        $this->contains(
            $routes,
            'reject',
            'The rejection endpoint must be registered.'
        );

        $this->pass(__FUNCTION__);
    }

    private function source(string $relativePath): string
    {
        $path = $this->root . '/' . $relativePath;
        $contents = file_get_contents($path);

        if ($contents === false) {
            throw new RuntimeException(
                "Unable to read test source: {$relativePath}"
            );
        }

        return $contents;
    }

    private function contains(
        string $source,
        string $expected,
        string $message
    ): void {
        if (!str_contains($source, $expected)) {
            throw new RuntimeException($message);
        }
    }

    private function pass(string $testName): void
    {
        echo 'PASS: ' . $testName . "\n";
    }
}

(new BookingApprovalControllerTest())->run();

echo "All booking approval controller contract tests passed.\n";
