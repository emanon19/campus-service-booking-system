<?php

declare(strict_types=1);

$projectRoot = dirname(__DIR__, 2);
$envFile = $projectRoot . '/.env';

if (is_file($envFile)) {
    foreach (file($envFile, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES) ?: [] as $line) {
        $line = trim($line);

        if ($line === '' || str_starts_with($line, '#') || !str_contains($line, '=')) {
            continue;
        }

        [$name, $value] = explode('=', $line, 2);

        $name = trim($name);
        $value = trim($value);

        if (
            $name === ''
            || getenv($name) !== false
            || !preg_match('/^AUDIT_(USER|ADMIN)_(EMAIL|PASSWORD)$/', $name)
        ) {
            continue;
        }

        if (
            strlen($value) >= 2
            && (($value[0] === '"' && str_ends_with($value, '"'))
                || ($value[0] === "'" && str_ends_with($value, "'")))
        ) {
            $value = substr($value, 1, -1);
        }

        putenv($name . '=' . $value);
        $_ENV[$name] = $value;
    }
}

/**
 * Phase 18.8 — Audit API integration tests.
 *
 * Run from the project root:
 *   php tests/API/AuditApiTest.php
 *
 * Configure credentials in Windows CMD before running:
 *   set AUDIT_USER_EMAIL=user@example.com
 *   set AUDIT_USER_PASSWORD=your_password
 *   set AUDIT_ADMIN_EMAIL=admin@example.com
 *   set AUDIT_ADMIN_PASSWORD=your_password
 *
 * Optional:
 *   set AUDIT_API_BASE_URL=http://localhost/ins3064/finalterm/campus-booking/public
 *   set AUDIT_LOGIN_PAGE_URL=http://localhost/ins3064/finalterm/campus-booking/public/login
 */

$apiBaseUrl = rtrim(
    getenv('AUDIT_API_BASE_URL')
        ?: 'http://localhost/ins3064/finalterm/campus-booking/public',
    '/'
);

$loginPageUrl = getenv('AUDIT_LOGIN_PAGE_URL')
    ?: $apiBaseUrl . '/login';

$auditUrl = $apiBaseUrl . '/api/admin/audit-logs';
$loginUrl = $apiBaseUrl . '/api/auth/login';

$userEmail = getenv('AUDIT_USER_EMAIL') ?: '';
$userPassword = getenv('AUDIT_USER_PASSWORD') ?: '';
$adminEmail = getenv('AUDIT_ADMIN_EMAIL') ?: '';
$adminPassword = getenv('AUDIT_ADMIN_PASSWORD') ?: '';

$passed = 0;
$failed = 0;
$skipped = 0;

/**
 * Send an HTTP request and capture its response headers.
 *
 * @param array<string, mixed>|null $payload
 * @param string|null $cookie
 * @param array<string, string> $extraHeaders
 * @return array{
 *     status:int,
 *     body:string,
 *     json:array<string,mixed>|null,
 *     headers:array<int,string>
 * }
 */
function sendRequest(
    string $url,
    string $method = 'GET',
    ?array $payload = null,
    ?string $cookie = null,
    array $extraHeaders = []
): array {
    $headers = ['Accept: application/json'];

    if ($payload !== null) {
        $headers[] = 'Content-Type: application/json';
    }

    if ($cookie !== null && $cookie !== '') {
        $headers[] = 'Cookie: ' . $cookie;
    }

    foreach ($extraHeaders as $name => $value) {
        $headers[] = $name . ': ' . $value;
    }

    $options = [
        'http' => [
            'method' => strtoupper($method),
            'header' => implode("\r\n", $headers),
            'ignore_errors' => true,
            'timeout' => 15,
        ],
    ];

    if ($payload !== null) {
        $options['http']['content'] = json_encode(
            $payload,
            JSON_THROW_ON_ERROR
        );
    }

    $context = stream_context_create($options);
    $body = @file_get_contents($url, false, $context);

    if ($body === false) {
        throw new RuntimeException(
            "Unable to connect to {$url}. Check that Apache is running."
        );
    }

    /** @var array<int, string> $responseHeaders */
    $responseHeaders = $http_response_header ?? [];

    $status = 0;

    foreach ($responseHeaders as $header) {
        if (preg_match('/^HTTP\/\S+\s+(\d{3})/', $header, $matches)) {
            $status = (int) $matches[1];
        }
    }

    $decoded = json_decode($body, true);

    return [
        'status' => $status,
        'body' => $body,
        'json' => is_array($decoded) ? $decoded : null,
        'headers' => $responseHeaders,
    ];
}

/**
 * Extract a session cookie from response headers.
 *
 * @param array<int, string> $headers
 */
function extractSessionCookie(array $headers): ?string
{
    foreach ($headers as $header) {
        if (
            stripos($header, 'Set-Cookie:') === 0
            && preg_match(
                '/^Set-Cookie:\s*([^=;\s]+)=([^;]*)/i',
                $header,
                $matches
            )
        ) {
            return $matches[1] . '=' . $matches[2];
        }
    }

    return null;
}

/**
 * Extract the CSRF token from the login page HTML.
 */
function extractCsrfToken(string $html): ?string
{
    $patterns = [
        '/<meta\b(?=[^>]*\bname\s*=\s*(["\'])csrf-token\1)[^>]*>/i',
        '/<input\b(?=[^>]*\bname\s*=\s*(["\'])_token\1)[^>]*>/i',
    ];

    foreach ($patterns as $index => $pattern) {
        if (!preg_match($pattern, $html, $tagMatch)) {
            continue;
        }

        $attribute = $index === 0 ? 'content' : 'value';

        if (preg_match(
            '/\b' . $attribute . '\s*=\s*(["\'])(.*?)\1/is',
            $tagMatch[0],
            $valueMatch
        )) {
            $token = html_entity_decode(
                $valueMatch[2],
                ENT_QUOTES | ENT_HTML5,
                'UTF-8'
            );

            return $token !== '' ? $token : null;
        }
    }

    return null;
}

/**
 * Log in using the application's CSRF-protected login flow.
 */
function loginAndGetCookie(
    string $email,
    string $password,
    string $accountType
): ?string {
    global $loginUrl, $loginPageUrl;

    if ($email === '' || $password === '') {
        return null;
    }

    // Load the login page to initialize the session and retrieve its CSRF token.
    $pageResponse = sendRequest($loginPageUrl);

    if ($pageResponse['status'] < 200 || $pageResponse['status'] >= 300) {
        throw new RuntimeException(
            sprintf(
                '%s login page failed with HTTP %d. URL: %s. Response: %s',
                $accountType,
                $pageResponse['status'],
                $loginPageUrl,
                substr($pageResponse['body'], 0, 500)
            )
        );
    }

    $csrfToken = extractCsrfToken($pageResponse['body']);

    if ($csrfToken === null) {
        throw new RuntimeException(
            "{$accountType} login page did not expose a CSRF meta tag "
            . 'or hidden _token input.'
        );
    }

    $sessionCookie = extractSessionCookie($pageResponse['headers']);

    if ($sessionCookie === null) {
        throw new RuntimeException(
            "{$accountType} login page did not return a session cookie."
        );
    }

    $response = sendRequest(
        $loginUrl,
        'POST',
        [
            'email' => $email,
            'password' => $password,
        ],
        $sessionCookie,
        [
            'X-CSRF-TOKEN' => $csrfToken,
        ]
    );

    if ($response['status'] < 200 || $response['status'] >= 300) {
        throw new RuntimeException(
            sprintf(
                '%s login failed with HTTP %d. Response: %s',
                $accountType,
                $response['status'],
                $response['body']
            )
        );
    }

    // Authentication may regenerate the session ID.
    return extractSessionCookie($response['headers']) ?? $sessionCookie;
}

/**
 * Assert a condition.
 */
function assertTrue(bool $condition, string $message): void
{
    if (!$condition) {
        throw new RuntimeException($message);
    }
}

/**
 * Run and report one test.
 *
 * @param callable(): void $callback
 */
function runTest(
    string $name,
    callable $callback,
    bool $skip = false
): void {
    global $passed, $failed, $skipped;

    if ($skip) {
        ++$skipped;
        echo "[SKIP] {$name}\n";
        return;
    }

    try {
        $callback();
        ++$passed;
        echo "[PASS] {$name}\n";
    } catch (Throwable $exception) {
        ++$failed;
        echo "[FAIL] {$name}: {$exception->getMessage()}\n";
    }
}

/**
 * Assert the standard successful response envelope.
 *
 * @param array{status:int,body:string,json:array<string,mixed>|null,headers:array<int,string>} $response
 */
function assertSuccessResponse(array $response): void
{
    assertTrue(
        $response['status'] === 200,
        "Expected HTTP 200, got {$response['status']}. Body: {$response['body']}"
    );

    assertTrue(
        $response['json'] !== null,
        'Response is not valid JSON.'
    );

    assertTrue(
        ($response['json']['success'] ?? null) === true,
        'Expected success=true.'
    );

    assertTrue(
        isset($response['json']['data'])
            && is_array($response['json']['data']),
        'Expected a data object.'
    );
}

/**
 * Assert a standard error response.
 *
 * @param array{status:int,body:string,json:array<string,mixed>|null,headers:array<int,string>} $response
 */
function assertErrorResponse(
    array $response,
    int $status,
    string $code
): void {
    assertTrue(
        $response['status'] === $status,
        "Expected HTTP {$status}, got {$response['status']}. Body: {$response['body']}"
    );

    assertTrue(
        $response['json'] !== null,
        'Error response is not valid JSON.'
    );

    assertTrue(
        ($response['json']['success'] ?? null) === false,
        'Expected success=false.'
    );

    assertTrue(
        ($response['json']['error']['code'] ?? null) === $code,
        sprintf(
            'Expected error code %s, got %s.',
            $code,
            (string) ($response['json']['error']['code'] ?? 'missing')
        )
    );
}

echo "Phase 18.8 — Audit API tests\n";
echo "Endpoint: {$auditUrl}\n\n";

$userCookie = null;
$adminCookie = null;

try {
    $userCookie = loginAndGetCookie(
        $userEmail,
        $userPassword,
        'Regular user'
    );

    $adminCookie = loginAndGetCookie(
        $adminEmail,
        $adminPassword,
        'Administrator'
    );
} catch (Throwable $exception) {
    fwrite(STDERR, "[LOGIN ERROR] {$exception->getMessage()}\n\n");
}

// Authentication and authorization.

runTest(
    'Unauthenticated request is rejected',
    static function () use ($auditUrl): void {
        $response = sendRequest($auditUrl);

        assertErrorResponse(
            $response,
            401,
            'AUTHENTICATION_REQUIRED'
        );
    }
);

runTest(
    'Authenticated regular user is forbidden',
    static function () use ($auditUrl, $userCookie): void {
        $response = sendRequest(
            $auditUrl,
            'GET',
            null,
            $userCookie
        );

        assertTrue(
            $response['status'] === 403,
            "Expected HTTP 403, got {$response['status']}. Body: {$response['body']}"
        );

        assertTrue(
            ($response['json']['success'] ?? null) === false,
            'Expected success=false for a forbidden request.'
        );
    },
    $userCookie === null
);

runTest(
    'Administrator can list audit logs',
    static function () use ($auditUrl, $adminCookie): void {
        $response = sendRequest(
            $auditUrl,
            'GET',
            null,
            $adminCookie
        );

        assertSuccessResponse($response);

        $data = $response['json']['data'];

        assertTrue(
            isset($data['items']) && is_array($data['items']),
            'Expected data.items to be an array.'
        );

        assertTrue(
            isset($data['pagination'])
                && is_array($data['pagination']),
            'Expected data.pagination.'
        );
    },
    $adminCookie === null
);

// Pagination.

runTest(
    'Pagination parameters are accepted',
    static function () use ($auditUrl, $adminCookie): void {
        $response = sendRequest(
            $auditUrl . '?' . http_build_query([
                'page' => 1,
                'per_page' => 10,
            ]),
            'GET',
            null,
            $adminCookie
        );

        assertSuccessResponse($response);

        $pagination = $response['json']['data']['pagination'];

        assertTrue(
            (int) ($pagination['page'] ?? 0) === 1,
            'Expected page=1.'
        );

        assertTrue(
            (int) ($pagination['per_page'] ?? 0) === 10,
            'Expected per_page=10.'
        );

        assertTrue(
            isset($pagination['total'], $pagination['total_pages']),
            'Expected total and total_pages.'
        );
    },
    $adminCookie === null
);

// Filters.

runTest(
    'Action filter is accepted',
    static function () use ($auditUrl, $adminCookie): void {
        $response = sendRequest(
            $auditUrl . '?' . http_build_query([
                'action' => 'booking.created',
            ]),
            'GET',
            null,
            $adminCookie
        );

        assertSuccessResponse($response);
    },
    $adminCookie === null
);

runTest(
    'User and entity type filters are accepted',
    static function () use ($auditUrl, $adminCookie): void {
        $response = sendRequest(
            $auditUrl . '?' . http_build_query([
                'user_id' => 1,
                'entity_type' => 'booking',
            ]),
            'GET',
            null,
            $adminCookie
        );

        assertSuccessResponse($response);
    },
    $adminCookie === null
);

runTest(
    'Valid date range is accepted',
    static function () use ($auditUrl, $adminCookie): void {
        $response = sendRequest(
            $auditUrl . '?' . http_build_query([
                'from' => '2026-10-01',
                'to' => '2026-10-09',
            ]),
            'GET',
            null,
            $adminCookie
        );

        assertSuccessResponse($response);
    },
    $adminCookie === null
);

// Invalid parameters.

runTest(
    'Page zero is rejected',
    static function () use ($auditUrl, $adminCookie): void {
        $response = sendRequest(
            $auditUrl . '?page=0',
            'GET',
            null,
            $adminCookie
        );

        assertErrorResponse($response, 422, 'VALIDATION_ERROR');
    },
    $adminCookie === null
);

runTest(
    'Page size above 100 is rejected',
    static function () use ($auditUrl, $adminCookie): void {
        $response = sendRequest(
            $auditUrl . '?per_page=101',
            'GET',
            null,
            $adminCookie
        );

        assertErrorResponse($response, 422, 'VALIDATION_ERROR');
    },
    $adminCookie === null
);

runTest(
    'Invalid date is rejected',
    static function () use ($auditUrl, $adminCookie): void {
        $response = sendRequest(
            $auditUrl . '?from=invalid-date',
            'GET',
            null,
            $adminCookie
        );

        assertErrorResponse($response, 422, 'VALIDATION_ERROR');
    },
    $adminCookie === null
);

runTest(
    'Reversed date range is rejected',
    static function () use ($auditUrl, $adminCookie): void {
        $response = sendRequest(
            $auditUrl . '?' . http_build_query([
                'from' => '2026-10-09',
                'to' => '2026-10-01',
            ]),
            'GET',
            null,
            $adminCookie
        );

        assertErrorResponse($response, 422, 'VALIDATION_ERROR');
    },
    $adminCookie === null
);

echo "\nResults: {$passed} passed, {$failed} failed, {$skipped} skipped.\n";

exit($failed > 0 || $skipped > 0 ? 1 : 0);