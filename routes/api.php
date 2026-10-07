<?php

declare(strict_types=1);

use App\Controllers\AuthController;
use App\Controllers\LocationController;
use App\Controllers\ResourceTypeController;
use App\Core\Router;
use App\Middleware\AuthMiddleware;

/**
 * Register API routes.
 *
 * @param Router $router Application router.
 * @param AuthController $authController Authentication controller.
 * @param ResourceTypeController $resourceTypeController Resource type controller.
 * @param LocationController $locationController Location controller.
 * @param AuthMiddleware $authMiddleware Authentication middleware.
 */
return static function (
    Router $router,
    AuthController $authController,
    ResourceTypeController $resourceTypeController,
    LocationController $locationController,
    AuthMiddleware $authMiddleware
): void {
    $router->post(
        '/api/auth/login',
        [$authController, 'login']
    );

    $router->post(
        '/api/auth/logout',
        [$authController, 'logout']
    );

    $router->get(
        '/api/auth/me',
        [$authController, 'me']
    );

    $router->get(
        '/api/resource-types',
        [$resourceTypeController, 'index'],
        [$authMiddleware]
    );

    $router->get(
        '/api/resource-types/{id}',
        [$resourceTypeController, 'show'],
        [$authMiddleware]
    );

    $router->post(
        '/api/resource-types',
        [$resourceTypeController, 'store'],
        [$authMiddleware]
    );

    $router->put(
        '/api/resource-types/{id}',
        [$resourceTypeController, 'update'],
        [$authMiddleware]
    );

    $router->patch(
        '/api/resource-types/{id}/activate',
        [$resourceTypeController, 'activate'],
        [$authMiddleware]
    );

    $router->patch(
        '/api/resource-types/{id}/deactivate',
        [$resourceTypeController, 'deactivate'],
        [$authMiddleware]
    );

    $router->get(
        '/api/locations',
        [$locationController, 'index'],
        [$authMiddleware]
    );

    $router->get(
        '/api/locations/{id}',
        [$locationController, 'show'],
        [$authMiddleware]
    );

    $router->post(
        '/api/locations',
        [$locationController, 'store'],
        [$authMiddleware]
    );

    $router->put(
        '/api/locations/{id}',
        [$locationController, 'update'],
        [$authMiddleware]
    );

    $router->patch(
        '/api/locations/{id}/activate',
        [$locationController, 'activate'],
        [$authMiddleware]
    );

    $router->patch(
        '/api/locations/{id}/deactivate',
        [$locationController, 'deactivate'],
        [$authMiddleware]
    );
};