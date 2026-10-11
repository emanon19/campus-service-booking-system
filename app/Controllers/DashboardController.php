<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Core\Csrf;
use App\Core\Request;
use App\Core\Response;
use App\Core\Session;
use App\Core\View;
use App\Services\DashboardService;

final class DashboardController extends Controller
{
    private View $view;

    public function __construct(
        Request $request,
        private readonly DashboardService $service,
        ?View $view = null
    ) {
        parent::__construct($request);
        $this->view = $view ?? new View();
    }

    /**
     * Return the authenticated user's dashboard data.
     *
     * @param Request $request Current HTTP request.
     * @return Response API response.
     */
    public function index(Request $request): Response
    {
        return Response::fromResult(
            $this->service->dashboard(
                $this->authenticatedUserId()
            )
        );
    }

    /**
     * Render the role-specific dashboard page.
     *
     * @param Request $request Current HTTP request.
     * @return Response HTML page response.
     */
    public function page(Request $request): Response
    {
        $result = $this->service->dashboard(
            $this->authenticatedUserId()
        );

        if (!$result->isSuccess()) {
            return Response::fromResult($result);
        }

        $data = $result->data();

        if (!is_array($data)) {
            return Response::make(
                'Unable to load dashboard.',
                500,
                ['Content-Type' => 'text/plain; charset=UTF-8']
            );
        }

        $role = $data['dashboard_role'] ?? 'user';

        if (!in_array($role, ['user', 'supervisor', 'admin'], true)) {
            return Response::make(
                'Unable to load dashboard.',
                500,
                ['Content-Type' => 'text/plain; charset=UTF-8']
            );
        }

        $html = $this->view->renderLayout(
            'dashboard/' . $role,
            [
                'title' => 'Dashboard',
                'baseUrl' => $this->resolveBaseUrl($request),
                'csrfToken' => Csrf::token(),
                'dashboardRole' => $role,
                'dashboardData' => $data,
                'scripts' => [
                    'assets/js/pages/dashboard/dashboard.js',
                ],
            ]
        );

        return Response::make(
            $html,
            200,
            ['Content-Type' => 'text/html; charset=UTF-8']
        );
    }

    /**
     * Get the authenticated user ID from the session.
     *
     * @return int Authenticated user ID, or zero when invalid.
     */
    private function authenticatedUserId(): int
    {
        $userId = Session::get('auth.user_id');

        if (is_int($userId) && $userId > 0) {
            return $userId;
        }

        if (
            is_string($userId)
            && ctype_digit($userId)
            && (int) $userId > 0
        ) {
            return (int) $userId;
        }

        return 0;
    }

    /**
     * Resolve the application base URL.
     *
     * @param Request $request Current HTTP request.
     * @return string Application base URL.
     */
    private function resolveBaseUrl(Request $request): string
    {
        $scriptName = $_SERVER['SCRIPT_NAME'] ?? '';

        return rtrim(
            str_replace('/index.php', '', $scriptName),
            '/'
        );
    }
}