<?php

declare(strict_types=1);

use App\Controllers\DashboardController;
use App\Controllers\ViewController;
use App\Core\HealthCheck;
use App\Core\Request;
use App\Core\Response;
use App\Core\Router;
use App\Middleware\AdminMiddleware;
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
 * @param AdminMiddleware $adminMiddleware Administrator authorization middleware.
 */
return static function (
    Router $router,
    ViewController $viewController,
    DashboardController $dashboardController,
    AuthMiddleware $authMiddleware,
    CsrfMiddleware $csrfMiddleware,
    AdminMiddleware $adminMiddleware
): void {
    $router->get(
        '/',
        static function (Request $request) use ($viewController): Response {
            return $viewController->home($request);
        }
    );

    $router->get(
        '/login',
        static function (Request $request) use ($viewController): Response {
            return $viewController->login($request);
        },
        [$csrfMiddleware]
    );

    $router->get(
        '/health',
        static function (Request $request): Response {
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
        static function (Request $request) use ($viewController): Response {
            return $viewController->resourceTypes($request);
        },
        [$authMiddleware]
    );

    $router->get(
        '/locations',
        static function (Request $request) use ($viewController): Response {
            return $viewController->locations($request);
        },
        [$authMiddleware]
    );

    $router->get(
        '/resources',
        static function (Request $request) use ($viewController): Response {
            return $viewController->resources($request);
        },
        [$authMiddleware]
    );

    $router->get(
        '/resources/create',
        static function (Request $request) use ($viewController): Response {
            return $viewController->createResource($request);
        },
        [$authMiddleware]
    );

    $router->get(
        '/resources/{id}',
        static function (
            Request $request,
            string $id
        ) use ($viewController): Response {
            return $viewController->showResource($request, $id);
        },
        [$authMiddleware]
    );

    $router->get(
        '/bookings',
        static function (Request $request) use ($viewController): Response {
            return $viewController->bookings($request);
        },
        [$authMiddleware]
    );

    $router->get(
        '/approvals',
        static function (Request $request) use ($viewController): Response {
            return $viewController->approvals($request);
        },
        [$authMiddleware]
    );

    $router->get(
        '/notifications',
        static function (Request $request) use ($viewController): Response {
            return $viewController->notifications($request);
        },
        [$authMiddleware]
    );

    $router->get(
        '/dashboard',
        [$dashboardController, 'page'],
        [$authMiddleware]
    );

    $router->get(
        '/reports',
        static function (Request $request) use ($viewController): Response {
            return $viewController->reports($request);
        },
        [$authMiddleware]
    );

    /*
     * Administrator pages.
     */
    $adminMiddlewareStack = [
        $authMiddleware,
        $adminMiddleware,
    ];

    $router->get(
        '/time-slots',
        static function (Request $request) use ($viewController): Response {
            return $viewController->timeSlots($request);
        },
        $adminMiddlewareStack
    );

    $router->get(
        '/admin/policies',
        static function (Request $request) use ($viewController): Response {
            return $viewController->policies($request);
        },
        $adminMiddlewareStack
    );

    $router->get(
        '/admin/audit-logs',
        static function (Request $request) use ($viewController): Response {
            return $viewController->auditLogs($request);
        },
        $adminMiddlewareStack
    );

    $router->get(
        '/admin/users',
        static function (Request $request) use ($viewController): Response {
            return $viewController->users($request);
        },
        $adminMiddlewareStack
    );

    $router->get(
        '/admin/roles',
        static function (Request $request) use ($viewController): Response {
            return $viewController->roles($request);
        },
        $adminMiddlewareStack
    );
};
