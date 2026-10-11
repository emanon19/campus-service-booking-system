<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Core\Csrf;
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

    /**
     * Render the home page.
     *
     * @param Request $request Current HTTP request.
     * @return Response Home page response.
     */
    public function home(Request $request): Response
    {
        return Response::make(
            $this->view->renderLayout(
                'home/index',
                [
                    'title' => 'Campus Service Booking System',
                    'baseUrl' => $this->resolveBaseUrl($request),
                    'csrfToken' => null,
                ]
            ),
            200,
            ['Content-Type' => 'text/html; charset=UTF-8']
        );
    }

    /**
     * Render the login page.
     *
     * @param Request $request Current HTTP request.
     * @return Response Login page response.
     */
    public function login(Request $request): Response
    {
        return Response::make(
            $this->view->render(
                'auth/login',
                [
                    'title' => 'Login',
                    'baseUrl' => $this->resolveBaseUrl($request),
                ]
            ),
            200,
            ['Content-Type' => 'text/html; charset=UTF-8']
        );
    }

    /**
     * Render the resource type management page.
     *
     * @param Request $request Current HTTP request.
     * @return Response Resource type page response.
     */
    public function resourceTypes(Request $request): Response
    {
        return Response::make(
            $this->view->renderLayout(
                'resource-types/index',
                [
                    'title' => 'Resource Types',
                    'baseUrl' => $this->resolveBaseUrl($request),
                    'csrfToken' => Csrf::token(),
                    'styles' => [
                        'assets/css/resource-types.css',
                    ],
                    'scripts' => [
                        'assets/js/pages/resource-types/resource-types.js',
                        'assets/js/pages/resource-types/resource-types-page.js',
                    ],
                ]
            ),
            200,
            ['Content-Type' => 'text/html; charset=UTF-8']
        );
    }

    /**
     * Render the resource management page.
     *
     * @param Request $request Current HTTP request.
     * @return Response Resource page response.
     */
    public function resources(Request $request): Response
    {
        $baseUrl = $this->resolveBaseUrl($request);

        return Response::make(
            $this->view->renderLayout(
                'resources/index',
                [
                    'title' => 'Resources',
                    'baseUrl' => $baseUrl,
                    'createUrl' => $baseUrl . '/resources/create',
                    'csrfToken' => Csrf::token(),
                    'scripts' => [
                        'assets/js/pages/resources/resources.js',
                        'assets/js/pages/resources/resources-page.js',
                    ],
                ]
            ),
            200,
            ['Content-Type' => 'text/html; charset=UTF-8']
        );
    }

    /**
     * Render the resource creation page.
     *
     * @param Request $request Current HTTP request.
     * @return Response Resource creation page response.
     */
    public function createResource(Request $request): Response
    {
        $baseUrl = $this->resolveBaseUrl($request);

        return Response::make(
            $this->view->renderLayout(
                'resources/form',
                [
                    'title' => 'Add Resource',
                    'baseUrl' => $baseUrl,
                    'formAction' => $baseUrl . '/api/resources',
                    'resourceId' => null,
                    'csrfToken' => Csrf::token(),
                    'scripts' => [
                        'assets/js/pages/resources/resources.js',
                        'assets/js/pages/resources/resources-form.js',
                    ],
                ]
            ),
            200,
            ['Content-Type' => 'text/html; charset=UTF-8']
        );
    }

    /**
     * Render a resource detail page.
     *
     * @param Request $request Current HTTP request.
     * @param string $id Resource ID.
     * @return Response Resource detail page response.
     */
    public function showResource(
        Request $request,
        string $id
    ): Response {
        $baseUrl = $this->resolveBaseUrl($request);

        return Response::make(
            $this->view->renderLayout(
                'resources/show',
                [
                    'title' => 'Resource',
                    'baseUrl' => $baseUrl,
                    'resourceId' => $id,
                    'csrfToken' => Csrf::token(),
                    'scripts' => [
                        'assets/js/pages/resources/resources-show.js',
                    ],
                ]
            ),
            200,
            ['Content-Type' => 'text/html; charset=UTF-8']
        );
    }

    /**
     * Render the location management page.
     *
     * @param Request $request Current HTTP request.
     * @return Response Location page response.
     */
    public function locations(Request $request): Response
    {
        return Response::make(
            $this->view->renderLayout(
                'locations/index',
                [
                    'title' => 'Locations',
                    'baseUrl' => $this->resolveBaseUrl($request),
                    'csrfToken' => Csrf::token(),
                    'styles' => [
                        'assets/css/locations.css',
                    ],
                    'scripts' => [
                        'assets/js/pages/locations/locations.js',
                        'assets/js/pages/locations/locations-ui.js',
                    ],
                ]
            ),
            200,
            ['Content-Type' => 'text/html; charset=UTF-8']
        );
    }

    /**
     * Render the time slot management page.
     *
     * @param Request $request Current HTTP request.
     * @return Response Time slot page response.
     */
    public function timeSlots(Request $request): Response
    {
        $baseUrl = $this->resolveBaseUrl($request);

        return Response::make(
            $this->view->renderLayout(
                'admin/time-slots',
                [
                    'title' => 'Time Slots',
                    'baseUrl' => $baseUrl,
                    'apiUrl' => $baseUrl . '/api/time-slots',
                    'pageUrl' => $baseUrl . '/time-slots',
                    'csrfToken' => Csrf::token(),
                    'scripts' => [
                        'assets/js/pages/time-slots/time-slots.js',
                        'assets/js/pages/time-slots/time-slots-page.js',
                    ],
                ]
            ),
            200,
            ['Content-Type' => 'text/html; charset=UTF-8']
        );
    }

    /**
     * Render the booking approval queue.
     *
     * @return Response
     */
    public function approvals(Request $request): Response
    {
        $baseUrl = $this->resolveBaseUrl($request);

        return Response::make(
            $this->view->renderLayout(
                'approvals/index',
                [
                    'title' => 'Booking Approvals',
                    'baseUrl' => $baseUrl,
                    'apiUrl' => $baseUrl . '/api/approvals',
                    'pageUrl' => $baseUrl . '/approvals',
                    'csrfToken' => Csrf::token(),
                    'scripts' => [
                        'assets/js/pages/approvals/approvals.js',
                    ],
                ]
            ),
            200,
            ['Content-Type' => 'text/html; charset=UTF-8']
        );
    }

    /**
     * Render the policy management page.
     *
     * @param Request $request Current HTTP request.
     * @return Response Policy management page response.
     */
    public function policies(Request $request): Response
    {
        $baseUrl = $this->resolveBaseUrl($request);

        return Response::make(
            $this->view->renderLayout(
                'admin/policies',
                [
                    'title' => 'Policies',
                    'baseUrl' => $baseUrl,
                    'apiUrl' => $baseUrl . '/api/policies',
                    'pageUrl' => $baseUrl . '/admin/policies',
                    'csrfToken' => Csrf::token(),
                    'scripts' => [
                        'assets/js/pages/admin/policies.js',
                    ],
                ]
            ),
            200,
            ['Content-Type' => 'text/html; charset=UTF-8']
        );
    }

    /**
     * Render the booking page.
     *
     * @param Request $request Current HTTP request.
     * @return Response Booking page response.
     */
    public function bookings(Request $request): Response
    {
        $baseUrl = $this->resolveBaseUrl($request);

        return Response::make(
            $this->view->renderLayout(
                'bookings/index',
                [
                    'title' => 'My Bookings',
                    'baseUrl' => $baseUrl,
                    'apiUrl' => $baseUrl . '/api/bookings',
                    'availabilityApiUrl' => $baseUrl . '/api/availability',
                    'csrfToken' => Csrf::token(),
                    'styles' => [
                        'assets/css/bookings.css',
                    ],
                    'scripts' => [
                        'assets/js/pages/resources/resources.js',
                        'assets/js/pages/time-slots/time-slots.js',
                        'assets/js/pages/bookings/availability.js',
                        'assets/js/pages/bookings/bookings.js',
                        'assets/js/pages/bookings/booking-history.js',
                        'assets/js/pages/bookings/booking-availability.js',
                    ],
                ]
            ),
            200,
            ['Content-Type' => 'text/html; charset=UTF-8']
        );
    }

    
    /**
     * Render the notification page.
     *
     * @param Request $request Current HTTP request.
     * @return Response Notification page response.
     */
    public function notifications(Request $request): Response
    {
        $baseUrl = $this->resolveBaseUrl($request);

        return Response::make(
            $this->view->renderLayout(
                'notifications/index',
                [
                    'title' => 'Notifications',
                    'baseUrl' => $baseUrl,
                    'csrfToken' => Csrf::token(),
                ]
            ),
            200,
            ['Content-Type' => 'text/html; charset=UTF-8']
        );
    }

    /**
     * Render the administrator audit-log page.
     */
    public function auditLogs(Request $request): Response
    {
        $baseUrl = $this->resolveBaseUrl($request);

        $html = $this->view->renderLayout('admin/audit-logs', [
            'title' => 'Audit Logs',
            'baseUrl' => $baseUrl,
            'apiUrl' => $baseUrl . '/api/admin/audit-logs',
            'pageUrl' => $baseUrl . '/admin/audit-logs',
            'csrfToken' => Csrf::token(),
            'scripts' => [
                'assets/js/pages/admin/audit-logs.js',
            ],
        ]);

        return Response::make(
            $html,
            200,
            ['Content-Type' => 'text/html; charset=UTF-8']
        );
    }

    /**
     * Render the reports page.
     *
     * @param Request $request Current HTTP request.
     * @return Response Reports page response.
     */
    public function reports(Request $request): Response
    {
        $baseUrl = $this->resolveBaseUrl($request);

        return Response::make(
            $this->view->renderLayout(
                'reports/index',
                [
                    'title' => 'Reports',
                    'baseUrl' => $baseUrl,
                    'apiUrl' => $baseUrl . '/api/reports',
                    'pageUrl' => $baseUrl . '/reports',
                    'csrfToken' => Csrf::token(),
                    'scripts' => [
                        'assets/js/pages/reports/reports.js',
                    ],
                ]
            ),
            200,
            ['Content-Type' => 'text/html; charset=UTF-8']
        );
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
        $baseUrl = str_replace('/index.php', '', $scriptName);

        return rtrim($baseUrl, '/');
    }

    /**
     * Render administrator user management.
     *
     * @param Request $request Incoming request.
     */
    public function users(Request $request): Response
    {
        return Response::make(
            $this->view->renderLayout('admin/users', [
                'title' => 'User Management',
                'baseUrl' => $this->resolveBaseUrl($request),
                'csrfToken' => Csrf::token(),
                'scripts' => ['assets/js/pages/admin/users.js'],
            ]),
            200,
            ['Content-Type' => 'text/html; charset=UTF-8']
        );
    }

    /**
     * Render administrator role management.
     *
     * @param Request $request Incoming request.
     */
    public function roles(Request $request): Response
    {
        return Response::make(
            $this->view->renderLayout('admin/roles', [
                'title' => 'Role Management',
                'baseUrl' => $this->resolveBaseUrl($request),
                'csrfToken' => Csrf::token(),
                'scripts' => ['assets/js/pages/admin/roles.js'],
            ]),
            200,
            ['Content-Type' => 'text/html; charset=UTF-8']
        );
    }
}