<?php

declare(strict_types=1);

namespace App\Core;

use App\Exceptions\AppException;
use Throwable;

final class ExceptionHandler
{
    public function handle(
        Throwable $exception,
        ?Request $request = null
    ): Response {
        $statusCode = $this->resolveStatusCode(
            $exception
        );

        $message = $this->resolveMessage(
            $exception
        );

        $errorCode = $this->resolveErrorCode(
            $exception
        );

        $details = $this->resolveDetails(
            $exception
        );

        if ($this->expectsJson($request)) {
            return Response::error(
                $errorCode,
                $message,
                $details,
                $statusCode
            );
        }

        return $this->renderHtmlError(
            $message,
            $statusCode
        );
    }

    public function register(): void
    {
        set_exception_handler(
            function (Throwable $exception): void {
                $request = new Request();

                $response = $this->handle(
                    $exception,
                    $request
                );

                $response->send();
            }
        );
    }

    private function resolveStatusCode(
        Throwable $exception
    ): int {
        if ($exception instanceof AppException) {
            return $exception->statusCode();
        }

        $code = $exception->getCode();

        if (
            is_int($code)
            && $code >= 400
            && $code <= 599
        ) {
            return $code;
        }

        return 500;
    }

    private function resolveMessage(
        Throwable $exception
    ): string {
        if ($exception instanceof AppException) {
            return $exception->getMessage();
        }

        $debug = $this->isDebug();

        if ($debug && $exception->getMessage() !== '') {
            return $exception->getMessage();
        }

        return 'An unexpected server error occurred.';
    }

    private function resolveErrorCode(
        Throwable $exception
    ): string {
        if ($exception instanceof AppException) {
            return $exception->errorCode();
        }

        return 'INTERNAL_SERVER_ERROR';
    }

    private function resolveDetails(
        Throwable $exception
    ): array {
        if ($exception instanceof AppException) {
            return $exception->errors();
        }

        return [];
    }

    private function expectsJson(
        ?Request $request
    ): bool {
        if ($request === null) {
            return false;
        }

        if ($request->isJson()) {
            return true;
        }

        $accept = $request->header(
            'Accept'
        );

        if ($accept === null) {
            return false;
        }

        return str_contains(
            strtolower($accept),
            'application/json'
        );
    }

    private function renderHtmlError(
        string $message,
        int $statusCode
    ): Response {
        $safeMessage = htmlspecialchars(
            $message,
            ENT_QUOTES | ENT_SUBSTITUTE,
            'UTF-8'
        );

        $title = htmlspecialchars(
            $this->statusTitle($statusCode),
            ENT_QUOTES | ENT_SUBSTITUTE,
            'UTF-8'
        );

        $html = <<<HTML
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta
        name="viewport"
        content="width=device-width, initial-scale=1.0"
    >
    <title>{$statusCode} - {$title}</title>
</head>
<body>
    <main>
        <h1>{$statusCode}</h1>
        <h2>{$title}</h2>
        <p>{$safeMessage}</p>
    </main>
</body>
</html>
HTML;

        return Response::make(
            $html,
            $statusCode,
            [
                'Content-Type' => 'text/html; charset=UTF-8',
            ]
        );
    }

    private function statusTitle(
        int $statusCode
    ): string {
        return match ($statusCode) {
            400 => 'Bad Request',
            401 => 'Unauthorized',
            403 => 'Forbidden',
            404 => 'Not Found',
            405 => 'Method Not Allowed',
            409 => 'Conflict',
            422 => 'Unprocessable Entity',
            500 => 'Internal Server Error',
            503 => 'Service Unavailable',
            default => 'Error',
        };
    }

    private function isDebug(): bool
    {
        return filter_var(
            $_ENV['APP_DEBUG'] ?? false,
            FILTER_VALIDATE_BOOL
        );
    }
}