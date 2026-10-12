<?php

declare(strict_types=1);

namespace App\Core;

use App\Support\ApiResponse;
use App\Support\ExportArtifact;
use RuntimeException;

final class Response
{
    private mixed $content;

    private int $statusCode;

    private array $headers;

    private ?string $downloadPath = null;

    private bool $deleteDownloadAfterSend = false;

    public function __construct(
        mixed $content = '',
        int $statusCode = 200,
        array $headers = []
    ) {
        $this->content = $content;
        $this->statusCode = $statusCode;
        $this->headers = $headers;
    }

    public static function make(
        mixed $content = '',
        int $statusCode = 200,
        array $headers = []
    ): self {
        return new self($content, $statusCode, $headers);
    }

    /**
     * Create a JSON response using the standard API contract.
     *
     * @param mixed $data Response data.
     * @param int $statusCode HTTP status code.
     * @param array<string, string> $headers Additional response headers.
     */
    public static function json(
        mixed $data = null,
        int $statusCode = 200,
        array $headers = []
    ): self {
        if ($statusCode >= 200 && $statusCode < 300) {
            $payload = [
                'success' => true,
                'data' => self::serializeData($data),
            ];
        } else {
            $payload = ApiResponse::error(
                'HTTP_ERROR',
                'The request could not be completed.',
                [
                    'data' => self::serializeData($data),
                    'status' => $statusCode,
                ]
            );
        }

        return new self(
            self::encode($payload),
            $statusCode,
            self::jsonHeaders($headers)
        );
    }

    /**
     * Create a successful JSON API response.
     *
     * @param mixed $data Response data.
     * @param int $statusCode HTTP status code.
     * @param array<string, string> $headers Additional response headers.
     */
    public static function success(
        mixed $data = null,
        int $statusCode = 200,
        array $headers = []
    ): self {
        return new self(
            self::encode(
                ApiResponse::success(
                    self::serializeData($data)
                )
            ),
            $statusCode,
            self::jsonHeaders($headers)
        );
    }

    /**
     * Create an error JSON API response.
     *
     * @param string $code Application error code.
     * @param string $message Human-readable error message.
     * @param array<string, mixed> $details Additional error details.
     * @param int $statusCode HTTP status code.
     * @param array<string, string> $headers Additional response headers.
     */
    public static function error(
        string $code,
        string $message,
        array $details = [],
        int $statusCode = 400,
        array $headers = []
    ): self {
        return new self(
            self::encode(
                ApiResponse::error(
                    $code,
                    $message,
                    self::serializeData($details)
                )
            ),
            $statusCode,
            self::jsonHeaders($headers)
        );
    }

    /**
     * Create a response from an application result.
     *
     * @param Result $result Application result.
     * @param int $statusCode HTTP status code for successful results.
     * @param array<string, string> $headers Additional response headers.
     */
    public static function fromResult(
        Result $result,
        int $statusCode = 200,
        array $headers = []
    ): self {
        if ($result->isSuccess()) {
            $payload = [
                'success' => true,
                'data' => self::serializeData($result->data()),
                'meta' => self::serializeData($result->meta()),
            ];

            return new self(
                self::encode($payload),
                $statusCode,
                self::jsonHeaders($headers)
            );
        }

        return self::error(
            $result->errorCode() ?? 'APPLICATION_ERROR',
            $result->message(),
            self::buildErrorDetails($result),
            self::resolveErrorStatusCode($result->errorCode()),
            $headers
        );
    }

    /**
     * Create a file-download response.
     *
     * The file is streamed rather than loaded into memory. By default,
     * the temporary file is deleted after delivery or a delivery failure.
     *
     * @param ExportArtifact $artifact Validated export artifact.
     * @param bool $deleteAfterSend Whether to delete the file after sending.
     */
    public static function download(
        ExportArtifact $artifact,
        bool $deleteAfterSend = true
    ): self {
        $path = $artifact->path();

        if (!is_file($path) || !is_readable($path)) {
            if ($deleteAfterSend && is_file($path)) {
                @unlink($path);
            }

            throw new RuntimeException(
                'The export file is unavailable.'
            );
        }

        $response = new self(
            '',
            200,
            [
                'Content-Type' => $artifact->contentType(),
                'Content-Disposition' => self::attachmentDisposition(
                    $artifact->filename()
                ),
                'Content-Length' => (string) $artifact->sizeBytes(),
                'Cache-Control' => 'private, no-store, no-cache, must-revalidate',
                'Pragma' => 'no-cache',
                'X-Content-Type-Options' => 'nosniff',
            ]
        );

        $response->downloadPath = $path;
        $response->deleteDownloadAfterSend = $deleteAfterSend;

        return $response;
    }

    public static function noContent(): self
    {
        return new self('', 204);
    }

    public static function redirect(
        string $url,
        int $statusCode = 302
    ): self {
        return new self('', $statusCode, ['Location' => $url]);
    }

    public function content(): mixed
    {
        return $this->content;
    }

    public function statusCode(): int
    {
        return $this->statusCode;
    }

    public function headers(): array
    {
        return $this->headers;
    }

    public function header(string $name, string $value): self
    {
        $this->headers[$name] = $value;

        return $this;
    }

    public function withHeaders(array $headers): self
    {
        $this->headers = array_merge($this->headers, $headers);

        return $this;
    }

    public function withStatus(int $statusCode): self
    {
        $this->statusCode = $statusCode;

        return $this;
    }

    public function send(): void
    {
        if ($this->statusCode === 204) {
            $this->sendHeaders();

            return;
        }

        if ($this->downloadPath !== null) {
            $this->sendDownload();

            return;
        }

        $this->sendHeaders();

        echo (string) $this->content;
    }

    private function sendDownload(): void
    {
        $path = $this->downloadPath;

        if ($path === null) {
            throw new RuntimeException(
                'The export file is unavailable.'
            );
        }

        $handle = @fopen($path, 'rb');

        if ($handle === false) {
            $this->cleanupDownload();

            throw new RuntimeException(
                'The export file could not be opened.'
            );
        }

        try {
            $this->sendHeaders();

            if (fpassthru($handle) === false) {
                throw new RuntimeException(
                    'The export file could not be delivered.'
                );
            }
        } finally {
            fclose($handle);
            $this->cleanupDownload();
        }
    }

    private function sendHeaders(): void
    {
        if (headers_sent()) {
            return;
        }

        http_response_code($this->statusCode);

        foreach ($this->headers as $name => $value) {
            header($name . ': ' . $value, true);
        }
    }

    private function cleanupDownload(): void
    {
        if (
            $this->deleteDownloadAfterSend
            && $this->downloadPath !== null
            && is_file($this->downloadPath)
        ) {
            @unlink($this->downloadPath);
        }
    }

    private static function attachmentDisposition(
        string $filename
    ): string {
        $fallback = preg_replace(
            '/[^A-Za-z0-9._-]/',
            '_',
            $filename
        );

        if (!is_string($fallback) || $fallback === '') {
            $fallback = 'download';
        }

        return sprintf(
            'attachment; filename="%s"; filename*=UTF-8\'\'%s',
            $fallback,
            rawurlencode($filename)
        );
    }

    /**
     * Serialize response data recursively.
     *
     * @param mixed $data Response data.
     * @return mixed JSON-serializable data.
     */
    private static function serializeData(mixed $data): mixed
    {
        if (is_array($data)) {
            $serialized = [];

            foreach ($data as $key => $value) {
                $serialized[$key] = self::serializeData($value);
            }

            return $serialized;
        }

        if ($data instanceof \JsonSerializable) {
            return self::serializeData($data->jsonSerialize());
        }

        if (is_object($data) && method_exists($data, 'toArray')) {
            return self::serializeData($data->toArray());
        }

        return $data;
    }

    /**
     * Encode an API payload as JSON.
     *
     * @param array<string, mixed> $payload API response payload.
     */
    private static function encode(array $payload): string
    {
        return json_encode(
            self::serializeData($payload),
            JSON_UNESCAPED_UNICODE
            | JSON_UNESCAPED_SLASHES
            | JSON_THROW_ON_ERROR
        );
    }

    /**
     * Build JSON response headers.
     *
     * @param array<string, string> $headers Additional headers.
     * @return array<string, string>
     */
    private static function jsonHeaders(array $headers): array
    {
        return array_merge(
            ['Content-Type' => 'application/json; charset=UTF-8'],
            $headers
        );
    }

    /**
     * Build error details from an application result.
     *
     * @param Result $result Application result.
     * @return array<string, mixed>
     */
    private static function buildErrorDetails(Result $result): array
    {
        $details = $result->errors();

        if ($result->data() !== null) {
            $details['data'] = $result->data();
        }

        if ($result->meta() !== []) {
            $details['meta'] = $result->meta();
        }

        return $details;
    }

    /**
     * Resolve an HTTP status code from an application error code.
     *
     * @param string|null $errorCode Application error code.
     */
    private static function resolveErrorStatusCode(
        ?string $errorCode
    ): int {
        return match ($errorCode) {
            'MALFORMED_REQUEST',
            'INVALID_PARAMETER' => 400,

            'AUTHENTICATION_REQUIRED',
            'INVALID_CREDENTIALS',
            'ACCOUNT_INACTIVE',
            'SESSION_EXPIRED' => 401,

            'FORBIDDEN',
            'INSUFFICIENT_ROLE',
            'RESOURCE_ACCESS_DENIED',
            'APPROVAL_NOT_AUTHORIZED',
            'SELF_APPROVAL_FORBIDDEN' => 403,

            'RESOURCE_NOT_FOUND',
            'BOOKING_NOT_FOUND',
            'APPROVAL_NOT_FOUND',
            'NOTIFICATION_NOT_FOUND',
            'USER_NOT_FOUND',
            'ROLE_NOT_FOUND' => 404,

            'METHOD_NOT_ALLOWED' => 405,

            'CONFLICT',
            'BOOKING_CONFLICT',
            'BOOKING_NOT_CANCELLABLE',
            'BOOKING_ALREADY_CANCELLED',
            'APPROVAL_NOT_PENDING',
            'APPROVAL_CONFLICT',
            'BOOKING_NOT_APPROVABLE',
            'RESOURCE_NOT_BOOKABLE',
            'RESOURCE_INACTIVE',
            'POLICY_VIOLATION',
            'BOOKING_POLICY_VIOLATION',
            'PEAK_HOUR_LIMIT_EXCEEDED',
            'NOTIFICATION_ALREADY_READ',
            'USERNAME_ALREADY_EXISTS',
            'EMAIL_ALREADY_EXISTS',
            'USER_ALREADY_EXISTS' => 409,

            'VALIDATION_ERROR',
            'INVALID_DATE',
            'INVALID_DATE_RANGE',
            'CSRF_TOKEN_INVALID' => 422,

            'SERVICE_UNAVAILABLE' => 503,

            'DATABASE_ERROR',
            'TRANSACTION_ERROR',
            'INTERNAL_SERVER_ERROR' => 500,

            default => 400,
        };
    }
}