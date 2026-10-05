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
            json_encode(
                $payload,
                JSON_UNESCAPED_UNICODE
                | JSON_UNESCAPED_SLASHES
                | JSON_THROW_ON_ERROR
            ),
            $statusCode,
            array_merge(
                [
                    'Content-Type' => 'application/json; charset=UTF-8',
                ],
                $headers
            )
        );
    }

    public static function success(
        mixed $data = null,
        string $message = 'Request completed successfully.',
        int $statusCode = 200
    ): self {
        return new self(
            json_encode(
                [
                    'success' => true,
                    'message' => $message,
                    'data' => $data,
                ],
                JSON_UNESCAPED_UNICODE
                | JSON_UNESCAPED_SLASHES
                | JSON_THROW_ON_ERROR
            ),
            $statusCode,
            [
                'Content-Type' => 'application/json; charset=UTF-8',
            ]
        );
    }

    public static function error(
        string $message,
        int $statusCode = 400,
        array $errors = [],
        mixed $data = null
    ): self {
        return new self(
            json_encode(
                [
                    'success' => false,
                    'message' => $message,
                    'errors' => $errors,
                    'data' => $data,
                ],
                JSON_UNESCAPED_UNICODE
                | JSON_UNESCAPED_SLASHES
                | JSON_THROW_ON_ERROR
            ),
            $statusCode,
            [
                'Content-Type' => 'application/json; charset=UTF-8',
            ]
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
}