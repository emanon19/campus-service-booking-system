<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Core\Request;
use App\Core\Response;
use App\Core\View;

final class ViewController
{
    private View $view;

    public function __construct(
        ?View $view = null
    ) {
        $this->view = $view ?? new View();
    }

    public function home(
        Request $request
    ): Response {
        return Response::make(
            $this->view->renderLayout(
                'pages/home',
                [
                    'title' => 'Campus Service Booking System',
                    'baseUrl' => $this->resolveBaseUrl(
                        $request
                    ),
                    'csrfToken' => null,
                ]
            ),
            200,
            [
                'Content-Type' =>
                    'text/html; charset=UTF-8',
            ]
        );
    }

    private function resolveBaseUrl(
        Request $request
    ): string {
        $scriptName =
            $_SERVER['SCRIPT_NAME'] ?? '';

        $baseUrl = str_replace(
            '/index.php',
            '',
            $scriptName
        );

        return rtrim(
            $baseUrl,
            '/'
        );
    }
}