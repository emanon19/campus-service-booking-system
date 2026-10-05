<?php

declare(strict_types=1);

use App\Core\Application;
use App\Core\ExceptionHandler;
use App\Core\HealthCheck;
use App\Core\Request;
use App\Core\Response;
use App\Core\Router;

require dirname(__DIR__) . '/vendor/autoload.php';

$app = Application::getInstance();
$app->boot();

$exceptionHandler = new ExceptionHandler();
$exceptionHandler->register();

$request = new Request();

$router = new Router();

$router->get(
    '/health',
    function (Request $request): Response {
        $healthCheck = new HealthCheck();

        $result = $healthCheck->check();

        $statusCode = $result['healthy']
            ? 200
            : 503;

        return Response::success(
            $result['checks'],
            $result['healthy']
                ? 'Application is healthy.'
                : 'Application health check failed.',
            $statusCode
        );
    }
);

$response = $router->dispatch($request);

$response->send();