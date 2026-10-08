<?php

declare(strict_types=1);

use App\Controllers\AuthController;
use App\Controllers\LocationController;
use App\Controllers\ResourceController;
use App\Controllers\ResourceTypeController;
use App\Controllers\ViewController;
use App\Core\Application;
use App\Core\ExceptionHandler;
use App\Core\HealthCheck;
use App\Core\Request;
use App\Core\Response;
use App\Core\Router;
use App\Middleware\AuthMiddleware;
use App\Middleware\CsrfMiddleware;
use App\Policies\LocationPolicy;
use App\Policies\PolicyEngine;
use App\Policies\ResourcePolicy;
use App\Policies\ResourceTypePolicy;
use App\Repositories\LocationRepository;
use App\Repositories\PermissionRepository;
use App\Repositories\ResourceRepository;
use App\Repositories\ResourceTypeRepository;
use App\Repositories\RoleRepository;
use App\Repositories\UserRepository;
use App\Security\PasswordHasher;
use App\Services\AuthService;
use App\Services\AuthorizationService;
use App\Services\LocationService;
use App\Services\ResourceService;
use App\Services\ResourceTypeService;
use App\Validators\AuthValidator;
use App\Validators\LocationValidator;
use App\Validators\ResourceValidator;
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

$csrfMiddleware = new CsrfMiddleware();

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

$locationRepository = new LocationRepository();
$locationValidator = new LocationValidator();

$locationPolicy = new LocationPolicy(
    $authorizationService
);

$locationService = new LocationService(
    $locationRepository,
    $locationValidator,
    $locationPolicy,
    $policyEngine,
    $authorizationService
);

$locationController = new LocationController(
    $request,
    $locationService
);

$resourceRepository = new ResourceRepository();
$resourceValidator = new ResourceValidator();

$resourcePolicy = new ResourcePolicy(
    $authorizationService
);

$resourceService = new ResourceService(
    $resourceRepository,
    $resourceValidator,
    $resourcePolicy,
    $policyEngine
);

$resourceController = new ResourceController(
    $request,
    $resourceService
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

$registerApiRoutes = require dirname(__DIR__) . '/routes/api.php';

$registerApiRoutes(
    $router,
    $authController,
    $resourceTypeController,
    $locationController,
    $resourceController,
    $authMiddleware,
    $csrfMiddleware
);

$response = $router->dispatch($request);
$response->send();