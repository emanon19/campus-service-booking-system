<?php

declare(strict_types=1);

use App\Core\Application;
use App\Core\ExceptionHandler;

require dirname(__DIR__) . '/vendor/autoload.php';

$app = Application::getInstance();

$app->boot();

$exceptionHandler = new ExceptionHandler();

$exceptionHandler->register();

/*
throw new RuntimeException(
    'Test global exception handler.',
    500
);
*/

echo 'Campus Service Booking System';