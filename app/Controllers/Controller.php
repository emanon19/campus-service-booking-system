<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Core\Request;
use App\Core\Response;

abstract class Controller
{
    protected Request $request;

    public function __construct(
        Request $request
    ) {
        $this->request = $request;
    }

    protected function request(): Request
    {
        return $this->request;
    }

    protected function response(
        mixed $content = '',
        int $statusCode = 200,
        array $headers = []
    ): Response {
        return Response::make(
            $content,
            $statusCode,
            $headers
        );
    }

    protected function json(
        mixed $data = null,
        int $statusCode = 200
    ): Response {
        return Response::json(
            $data,
            $statusCode
        );
    }

    /**
     * Create a successful API response.
     *
     * @param mixed $data Response data.
     * @param string $message Unused compatibility parameter.
     * @param int $statusCode HTTP status code.
     * @return Response JSON response.
     */
    protected function success(
        mixed $data = null,
        string $message = 'Request completed successfully.',
        int $statusCode = 200
    ): Response {
        return Response::success(
            $data,
            $statusCode
        );
    }

    /**
     * Create an error API response.
     *
     * @param string $message Human-readable error message.
     * @param int $statusCode HTTP status code.
     * @param array<string, mixed> $errors Validation or application errors.
     * @param mixed $data Optional response data.
     * @return Response JSON error response.
     */
    protected function error(
        string $message,
        int $statusCode = 400,
        array $errors = [],
        mixed $data = null
    ): Response {
        return Response::error(
            $this->resolveErrorCode($statusCode),
            $message,
            $errors,
            $statusCode
        );
    }

    /**
     * Resolve the default API error code from an HTTP status.
     *
     * @param int $statusCode HTTP status code.
     * @return string API error code.
     */
    private function resolveErrorCode(int $statusCode): string
    {
        return match ($statusCode) {
            401 => 'UNAUTHENTICATED',
            403 => 'FORBIDDEN',
            404 => 'NOT_FOUND',
            409 => 'CONFLICT',
            422 => 'VALIDATION_ERROR',
            429 => 'TOO_MANY_REQUESTS',
            default => 'REQUEST_ERROR',
        };
    }

    protected function redirect(
        string $url,
        int $statusCode = 302
    ): Response {
        return Response::redirect(
            $url,
            $statusCode
        );
    }

    protected function noContent(): Response
    {
        return Response::noContent();
    }
}