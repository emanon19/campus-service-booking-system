<?php

declare(strict_types=1);

namespace App\Support;

final class ApiResponse
{
    /**
     * Build a successful API response payload.
     *
     * @param mixed $data Response data.
     * @return array<string, mixed> API response payload.
     */
    public static function success(mixed $data = null): array
    {
        return [
            'success' => true,
            'data' => $data,
        ];
    }

    /**
     * Build an error API response payload.
     *
     * @param string $code Application error code.
     * @param string $message Human-readable error message.
     * @param array<string, mixed> $details Additional error details.
     * @return array<string, mixed> API response payload.
     */
    public static function error(
        string $code,
        string $message,
        array $details = []
    ): array {
        return [
            'success' => false,
            'error' => [
                'code' => $code,
                'message' => $message,
                'details' => $details,
            ],
        ];
    }
}