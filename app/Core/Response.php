<?php

declare(strict_types=1);

namespace App\Core;

final class Response
{
    private mixed $content;

    private int $statusCode;

    private array $headers;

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
        return new self(
            $content,
            $statusCode,
            $headers
        );
    }

    public static function json(
        mixed $data = null,
        int $statusCode = 200,
        array $headers = []
    ): self {
        $payload = [
            'success' => $statusCode >= 200 && $statusCode < 300,
            'data' => $data,
        ];

        return new self(
            self::encode($payload),
            $statusCode,
            self::jsonHeaders($headers)
        );
    }

    public static function success(
        mixed $data = null,
        int $statusCode = 200,
        array $headers = []
    ): self {
        return new self(
            self::encode([
                'success' => true,
                'data' => $data,
            ]),
            $statusCode,
            self::jsonHeaders($headers)
        );
    }

    public static function error(
        string $code,
        string $message,
        array $details = [],
        int $statusCode = 400,
        array $headers = []
    ): self {
        return new self(
            self::encode([
                'success' => false,
                'error' => [
                    'code' => $code,
                    'message' => $message,
                    'details' => $details,
                ],
            ]),
            $statusCode,
            self::jsonHeaders($headers)
        );
    }

    public static function fromResult(
        Result $result,
        int $statusCode = 200,
        array $headers = []
    ): self {
        if ($result->isSuccess()) {
            return self::success(
                $result->data(),
                $statusCode,
                $headers
            );
        }

        return self::error(
            $result->errorCode() ?? 'APPLICATION_ERROR',
            $result->message(),
            self::buildErrorDetails($result),
            self::resolveErrorStatusCode(
                $result->errorCode()
            ),
            $headers
        );
    }

    public static function noContent(): self
    {
        return new self(
            '',
            204
        );
    }

    public static function redirect(
        string $url,
        int $statusCode = 302
    ): self {
        return new self(
            '',
            $statusCode,
            [
                'Location' => $url,
            ]
        );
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

    public function header(
        string $name,
        string $value
    ): self {
        $this->headers[$name] = $value;

        return $this;
    }

    public function withHeaders(array $headers): self
    {
        $this->headers = array_merge(
            $this->headers,
            $headers
        );

        return $this;
    }

    public function withStatus(int $statusCode): self
    {
        $this->statusCode = $statusCode;

        return $this;
    }

    public function send(): void
    {
        if (!headers_sent()) {
            http_response_code($this->statusCode);

            foreach ($this->headers as $name => $value) {
                header(
                    $name . ': ' . $value,
                    true
                );
            }
        }

        if ($this->statusCode !== 204) {
            echo (string) $this->content;
        }
    }

    private static function encode(
        array $payload
    ): string {
        return json_encode(
            $payload,
            JSON_UNESCAPED_UNICODE
            | JSON_UNESCAPED_SLASHES
            | JSON_THROW_ON_ERROR
        );
    }

    private static function jsonHeaders(
        array $headers
    ): array {
        return array_merge(
            [
                'Content-Type' => 'application/json; charset=UTF-8',
            ],
            $headers
        );
    }

    private static function buildErrorDetails(
        Result $result
    ): array {
        $details = $result->errors();

        if ($result->data() !== null) {
            $details['data'] = $result->data();
        }

        if ($result->meta() !== []) {
            $details['meta'] = $result->meta();
        }

        return $details;
    }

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
            'APPROVAL_NOT_FOUND' => 404,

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
            'PEAK_HOUR_LIMIT_EXCEEDED' => 409,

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