<?php

declare(strict_types=1);

use App\Controllers\AuthController;
use App\Controllers\ResourceTypeController;
use App\Controllers\ViewController;
use App\Core\Application;
use App\Core\ExceptionHandler;
use App\Core\HealthCheck;
use App\Core\Request;
use App\Core\Response;
use App\Core\Router;
use App\Middleware\AuthMiddleware;
use App\Policies\PolicyEngine;
use App\Policies\ResourceTypePolicy;
use App\Repositories\PermissionRepository;
use App\Repositories\ResourceTypeRepository;
use App\Repositories\RoleRepository;
use App\Repositories\UserRepository;
use App\Security\PasswordHasher;
use App\Services\AuthService;
use App\Services\AuthorizationService;
use App\Services\ResourceTypeService;
use App\Validators\AuthValidator;
use App\Validators\ResourceTypeValidator;

require dirname(__DIR__) . '/vendor/autoload.php';

$app = Application::getInstance();
$app->boot();

$exceptionHandler = new ExceptionHandler();
$exceptionHandler->register();

$request = new Request();
$router = new Router();

$viewController = new ViewController();

$roleRepository = new RoleRepository();
$permissionRepository = new PermissionRepository();

$authorizationService = new AuthorizationService(
    $roleRepository,
    $permissionRepository
);

$userRepository = new UserRepository();
$passwordHasher = new PasswordHasher();

$authService = new AuthService(
    $userRepository,
    $passwordHasher
);

$authValidator = new AuthValidator();

$authController = new AuthController(
    $request,
    $authService,
    $authValidator
);

$authMiddleware = new AuthMiddleware(
    $authService
);

$resourceTypeRepository = new ResourceTypeRepository();
$resourceTypeValidator = new ResourceTypeValidator();

$resourceTypePolicy = new ResourceTypePolicy(
    $authorizationService
);

$policyEngine = new PolicyEngine();

$resourceTypeService = new ResourceTypeService(
    $resourceTypeRepository,
    $resourceTypeValidator,
    $resourceTypePolicy,
    $policyEngine,
    $authorizationService
);

$resourceTypeController = new ResourceTypeController(
    $request,
    $resourceTypeService
);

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
    }
);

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

$response = $router->dispatch($request);
$response->send();
