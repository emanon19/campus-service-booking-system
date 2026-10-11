<?php

declare(strict_types=1);

namespace App\Middleware;

use App\Core\Request;
use App\Core\Response;
use App\Core\Session;
use App\Services\AuthorizationService;

final class AdminMiddleware implements Middleware
{
    public function __construct(
        private readonly AuthorizationService $authorizationService
    ) {
    }

    /**
     * Allow only authenticated administrators to access admin pages.
     *
     * @param Request $request Incoming request.
     * @param callable $next Next middleware or route handler.
     */
    public function handle(Request $request, callable $next): mixed
    {
        $userId = (int) Session::get('auth.user_id');

        if (
            $userId < 1 ||
            !$this->authorizationService->hasRole($userId, 'admin')
        ) {
            return Response::make(
                '<!doctype html><html lang="en"><head><meta charset="utf-8"><title>Forbidden</title></head><body><main><h1>403 Forbidden</h1><p>You do not have permission to access this page.</p><p><a href="/">Return home</a></p></main></body></html>',
                403,
                ['Content-Type' => 'text/html; charset=UTF-8']
            );
        }

        return $next($request);
    }
}
