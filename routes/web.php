<?php

declare(strict_types=1);

use App\Controllers\ViewController;
use App\Controllers\DashboardController;
use App\Core\HealthCheck;
use App\Core\Request;
use App\Core\Response;
use App\Core\Router;
use App\Middleware\AuthMiddleware;
use App\Middleware\CsrfMiddleware;


/**
 * Register application web routes.
 *
 * @param Router $router Application router.
 * @param ViewController $viewController Web view controller.
 * @param DashboardController $dashboardController Dashboard controller.
 * @param AuthMiddleware $authMiddleware Authentication middleware.
 * @param CsrfMiddleware $csrfMiddleware CSRF middleware.
 */
return static function (
    Router $router,
    ViewController $viewController,
    DashboardController $dashboardController,
    AuthMiddleware $authMiddleware,
    CsrfMiddleware $csrfMiddleware
): void {
    $router->get(
        '/',
        function (Request $request) use ($viewController): Response {
            return $viewController->home($request);
        }
    );

    $router->get(
        '/login',
        function (Request $request) use ($viewController): Response {
            return $viewController->login($request);
        },
        [$csrfMiddleware]
    );

    $router->get(
        '/health',
        function (Request $request): Response {
            $healthCheck = new HealthCheck();
            $result = $healthCheck->check();
            $statusCode = $result['healthy'] ? 200 : 503;

            return Response::success(
                $result['checks'],
                $statusCode
            );
        }
    );

    

    $router->get(
        '/resource-types',
        function (Request $request) use ($viewController): Response {
            return $viewController->resourceTypes($request);
        },
        [$authMiddleware]
    );

    $router->get(
        '/locations',
        function (Request $request) use ($viewController): Response {
            return $viewController->locations($request);
        },
        [$authMiddleware]
    );

    $router->get(
        '/resources',
        function (Request $request) use ($viewController): Response {
            return $viewController->resources($request);
        },
        [$authMiddleware]
    );

    $router->get(
        '/resources/create',
        function (Request $request) use ($viewController): Response {
            return $viewController->createResource($request);
        },
        [$authMiddleware]
    );

    $router->get(
        '/bookings',
        function (Request $request) use ($viewController): Response {
            return $viewController->bookings($request);
        },
        [$authMiddleware]
    );

    $router->get(
        '/approvals',
        function (Request $request) use ($viewController): Response {
            return $viewController->approvals($request);
        },
        [$authMiddleware]
    );

    $router->get(
        '/notifications',
        function (Request $request) use ($viewController): Response {
            return $viewController->notifications($request);
        },
        [$authMiddleware]
    );

    $router->get(
        '/resources/{id}',
        function (
            Request $request,
            string $id
        ) use ($viewController): Response {
            return $viewController->showResource(
                $request,
                $id
            );
        },
        [$authMiddleware]
    );

    $router->get(
        '/time-slots',
        function (Request $request) use ($viewController): Response {
            return $viewController->timeSlots($request);
        },
        [$authMiddleware]
    );

    $router->get(
        '/admin/policies',
        function (Request $request) use ($viewController): Response {
            return $viewController->policies($request);
        },
        [$authMiddleware]
    );

    $router->get(
        '/admin/audit-logs',
        function (Request $request) use ($viewController): Response {
            return $viewController->auditLogs($request);
        },
        [$authMiddleware]
    );

    $router->get(
        '/dashboard',
        [$dashboardController, 'page'],
        [$authMiddleware]
    );
};