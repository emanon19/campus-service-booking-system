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

    protected function success(
        mixed $data = null,
        string $message = 'Request completed successfully.',
        int $statusCode = 200
    ): Response {
        return Response::success(
            $data,
            $message,
            $statusCode
        );
    }

    protected function error(
        string $message,
        int $statusCode = 400,
        array $errors = [],
        mixed $data = null
    ): Response {
        return Response::error(
            $message,
            $statusCode,
            $errors,
            $data
        );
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