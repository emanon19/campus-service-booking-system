<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Core\Request;
use App\Core\Response;
use App\Core\Session;
use App\Security\RoleNames;
use App\Services\AuditLogService;
use App\Services\AuthorizationService;
use InvalidArgumentException;

final class AuditLogController extends Controller
{
    public function __construct(
        Request $request,
        private readonly AuditLogService $service,
        private readonly AuthorizationService $authorizationService
    ) {
        parent::__construct($request);
    }

    /**
     * List audit logs for administrators.
     *
     * @param Request $request Current HTTP request.
     * @return Response API response.
     */
    public function index(Request $request): Response
    {
        $userId = $this->authenticatedUserId();

        if (
            $userId <= 0
            || !$this->authorizationService->hasRole(
                $userId,
                RoleNames::ADMIN
            )
        ) {
            return Response::error(
                'FORBIDDEN',
                'Administrator access is required.',
                [],
                403
            );
        }

        try {
            $query = $request->query();

            $page = $this->positiveInteger(
                $query['page'] ?? 1,
                'page'
            );

            $perPage = $this->positiveInteger(
                $query['per_page'] ?? 20,
                'per_page'
            );

            if ($perPage > 100) {
                throw new InvalidArgumentException(
                    'per_page must be between 1 and 100.'
                );
            }

            $filters = [];

            foreach (['action', 'entity_type'] as $field) {
                if (!array_key_exists($field, $query)) {
                    continue;
                }

                if (
                    !is_string($query[$field])
                    || trim($query[$field]) === ''
                ) {
                    throw new InvalidArgumentException(
                        sprintf('%s must be a non-empty string.', $field)
                    );
                }

                $filters[$field] = trim($query[$field]);
            }

            foreach (['entity_id', 'user_id'] as $field) {
                if (!array_key_exists($field, $query)) {
                    continue;
                }

                $filters[$field] = $this->positiveInteger(
                    $query[$field],
                    $field
                );
            }

            $from = $this->optionalDate($query['from'] ?? null, 'from');
            $to = $this->optionalDate($query['to'] ?? null, 'to');

            if ($from !== null && $to !== null && $from > $to) {
                throw new InvalidArgumentException(
                    'from must not be later than to.'
                );
            }

            if ($from !== null) {
                $filters['created_from'] = $from . ' 00:00:00';
            }

            if ($to !== null) {
                $filters['created_to'] = $to . ' 23:59:59.999999';
            }

            return Response::fromResult(
                $this->service->execute([
                    'operation' => 'list',
                    'filters' => $filters,
                    'limit' => $perPage,
                    'offset' => ($page - 1) * $perPage,
                    'page' => $page,
                    'per_page' => $perPage,
                ])
            );
        } catch (InvalidArgumentException $exception) {
            return Response::error(
                'VALIDATION_ERROR',
                $exception->getMessage(),
                [],
                422
            );
        }
    }

    /**
     * Parse a positive integer query parameter.
     *
     * @param mixed $value Query parameter value.
     * @param string $name Parameter name.
     * @return int Validated positive integer.
     */
    private function positiveInteger(
        mixed $value,
        string $name
    ): int {
        if (
            !(is_int($value) || is_string($value))
            || filter_var(
                $value,
                FILTER_VALIDATE_INT,
                ['options' => ['min_range' => 1]]
            ) === false
        ) {
            throw new InvalidArgumentException(
                sprintf('%s must be a positive integer.', $name)
            );
        }

        return (int) $value;
    }

    /**
     * Validate an optional date in YYYY-MM-DD format.
     *
     * @param mixed $value Date value.
     * @param string $name Parameter name.
     * @return string|null Validated date.
     */
    private function optionalDate(
        mixed $value,
        string $name
    ): ?string {
        if ($value === null) {
            return null;
        }

        if (
            !is_string($value)
            || !preg_match('/^\d{4}-\d{2}-\d{2}$/', $value)
        ) {
            throw new InvalidArgumentException(
                sprintf('%s must use YYYY-MM-DD format.', $name)
            );
        }

        $date = \DateTimeImmutable::createFromFormat('!Y-m-d', $value);
        $errors = \DateTimeImmutable::getLastErrors();

        if (
            $date === false
            || (
                $errors !== false
                && (
                    $errors['warning_count'] > 0
                    || $errors['error_count'] > 0
                )
            )
            || $date->format('Y-m-d') !== $value
        ) {
            throw new InvalidArgumentException(
                sprintf('%s must be a valid calendar date.', $name)
            );
        }

        return $value;
    }

    /**
     * Get the authenticated user ID from the session.
     *
     * @return int Authenticated user ID, or zero if invalid.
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
}