<?php

declare(strict_types=1);

namespace App\Core;

final class Request
{
    private array $query;

    private array $body;

    private array $server;

    private array $files;

    private ?array $jsonBody = null;

    private bool $jsonParsed = false;

    public function __construct(
        ?array $query = null,
        ?array $body = null,
        ?array $server = null,
        ?array $files = null
    ) {
        $this->query = $query ?? $_GET;
        $this->body = $body ?? $_POST;
        $this->server = $server ?? $_SERVER;
        $this->files = $files ?? $_FILES;
    }

    public function method(): string
    {
        return strtoupper(
            $this->server['REQUEST_METHOD'] ?? 'GET'
        );
    }

    public function uri(): string
    {
        $uri = $this->server['REQUEST_URI'] ?? '/';

        $path = parse_url($uri, PHP_URL_PATH);

        return is_string($path) && $path !== ''
            ? $path
            : '/';
    }

    public function fullUri(): string
    {
        return $this->server['REQUEST_URI'] ?? '/';
    }

    public function path(): string
    {
        return $this->uri();
    }

    public function query(?string $key = null, mixed $default = null): mixed
    {
        if ($key === null) {
            return $this->query;
        }

        return $this->query[$key] ?? $default;
    }

    public function body(?string $key = null, mixed $default = null): mixed
    {
        if ($key === null) {
            return $this->body;
        }

        return $this->body[$key] ?? $default;
    }

    public function input(?string $key = null, mixed $default = null): mixed
    {
        if ($this->isJson()) {
            $data = $this->json();

            if ($key === null) {
                return $data;
            }

            return $data[$key] ?? $default;
        }

        return $this->body($key, $default);
    }

    public function all(): array
    {
        $input = $this->input();

        return is_array($input) ? $input : [];
    }

    public function has(string $key): bool
    {
        $input = $this->all();

        return array_key_exists($key, $input);
    }

    public function only(array $keys): array
    {
        $input = $this->all();
        $result = [];

        foreach ($keys as $key) {
            if (array_key_exists($key, $input)) {
                $result[$key] = $input[$key];
            }
        }

        return $result;
    }

    public function except(array $keys): array
    {
        $input = $this->all();

        foreach ($keys as $key) {
            unset($input[$key]);
        }

        return $input;
    }

    public function header(
        string $name,
        ?string $default = null
    ): ?string {
        $normalizedName = strtoupper(
            str_replace('-', '_', $name)
        );

        $serverKey = 'HTTP_' . $normalizedName;

        if (isset($this->server[$serverKey])) {
            return (string) $this->server[$serverKey];
        }

        if ($normalizedName === 'CONTENT_TYPE') {
            return isset($this->server['CONTENT_TYPE'])
                ? (string) $this->server['CONTENT_TYPE']
                : $default;
        }

        if ($normalizedName === 'CONTENT_LENGTH') {
            return isset($this->server['CONTENT_LENGTH'])
                ? (string) $this->server['CONTENT_LENGTH']
                : $default;
        }

        return $default;
    }

    public function headers(): array
    {
        $headers = [];

        foreach ($this->server as $key => $value) {
            if (str_starts_with($key, 'HTTP_')) {
                $name = str_replace(
                    '_',
                    '-',
                    substr($key, 5)
                );

                $headers[$name] = $value;
            }
        }

        if (isset($this->server['CONTENT_TYPE'])) {
            $headers['Content-Type'] = $this->server['CONTENT_TYPE'];
        }

        if (isset($this->server['CONTENT_LENGTH'])) {
            $headers['Content-Length'] = $this->server['CONTENT_LENGTH'];
        }

        return $headers;
    }

    public function contentType(): ?string
    {
        $contentType = $this->header('Content-Type');

        if ($contentType === null) {
            return null;
        }

        return trim(
            explode(';', $contentType, 2)[0]
        );
    }

    public function isJson(): bool
    {
        return $this->contentType() === 'application/json';
    }

    public function json(): array
    {
        if ($this->jsonParsed) {
            return $this->jsonBody ?? [];
        }

        $this->jsonParsed = true;

        $rawBody = file_get_contents('php://input');

        if ($rawBody === false || trim($rawBody) === '') {
            $this->jsonBody = [];

            return [];
        }

        $decoded = json_decode(
            $rawBody,
            true,
            512,
            JSON_THROW_ON_ERROR
        );

        if (!is_array($decoded)) {
            $this->jsonBody = [];

            return [];
        }

        $this->jsonBody = $decoded;

        return $this->jsonBody;
    }

    public function rawBody(): string
    {
        $body = file_get_contents('php://input');

        return $body === false ? '' : $body;
    }

    public function files(?string $key = null, mixed $default = null): mixed
    {
        if ($key === null) {
            return $this->files;
        }

        return $this->files[$key] ?? $default;
    }

    public function ip(): ?string
    {
        return $this->server['REMOTE_ADDR'] ?? null;
    }

    public function userAgent(): ?string
    {
        return $this->server['HTTP_USER_AGENT'] ?? null;
    }

    public function isAjax(): bool
    {
        return strtolower(
            (string) $this->header('X-Requested-With')
        ) === 'xmlhttprequest';
    }

    public function isMethod(string $method): bool
    {
        return $this->method() === strtoupper($method);
    }

    public function isGet(): bool
    {
        return $this->isMethod('GET');
    }

    public function isPost(): bool
    {
        return $this->isMethod('POST');
    }

    public function isPut(): bool
    {
        return $this->isMethod('PUT');
    }

    public function isPatch(): bool
    {
        return $this->isMethod('PATCH');
    }

    public function isDelete(): bool
    {
        return $this->isMethod('DELETE');
    }

    public function basePath(): string
    {
        $scriptName = $this->server['SCRIPT_NAME'] ?? '';

        if ($scriptName === '') {
            return '';
        }

        $scriptPath = str_replace(
            '\\',
            '/',
            $scriptName
        );

        $basePath = dirname($scriptPath);

        if ($basePath === '/' || $basePath === '.') {
            return '';
        }

        return rtrim($basePath, '/');
    }

    public function routePath(): string
    {
        $path = $this->path();
        $basePath = $this->basePath();

        if ($basePath === '') {
            return '/' . ltrim($path, '/');
        }

        if (
            $path === $basePath
            || str_starts_with(
                $path,
                $basePath . '/'
            )
        ) {
            $path = substr(
                $path,
                strlen($basePath)
            );
        }

        if ($path === '' || $path === false) {
            return '/';
        }

        return '/' . ltrim($path, '/');
    }
}