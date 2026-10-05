<?php

declare(strict_types=1);

namespace App\Core;

use App\Database\Database;
use App\Support\Config;
use PDO;
use Throwable;

final class HealthCheck
{
    /**
     * Run all infrastructure health checks.
     */
    public function check(): array
    {
        $checks = [
            'application' => $this->checkApplication(),
            'configuration' => $this->checkConfiguration(),
            'database' => $this->checkDatabase(),
        ];

        $healthy = true;

        foreach ($checks as $check) {
            if (($check['status'] ?? 'error') !== 'ok') {
                $healthy = false;
                break;
            }
        }

        return [
            'healthy' => $healthy,
            'checks' => $checks,
        ];
    }

    /**
     * Check application bootstrap.
     */
    private function checkApplication(): array
    {
        try {
            $appName = Config::string(
                'app.name',
                ''
            );

            if ($appName === '') {
                return [
                    'status' => 'error',
                    'message' => 'Application name is not configured.',
                ];
            }

            return [
                'status' => 'ok',
                'message' => 'Application bootstrap is healthy.',
            ];
        } catch (Throwable $exception) {
            return [
                'status' => 'error',
                'message' => $this->errorMessage($exception),
            ];
        }
    }

    /**
     * Check configuration loading.
     */
    private function checkConfiguration(): array
    {
        try {
            $appUrl = Config::string(
                'app.url',
                ''
            );

            $databaseDriver = Config::string(
                'database.driver',
                ''
            );

            if ($appUrl === '') {
                return [
                    'status' => 'error',
                    'message' => 'Application URL is not configured.',
                ];
            }

            if ($databaseDriver === '') {
                return [
                    'status' => 'error',
                    'message' => 'Database driver is not configured.',
                ];
            }

            return [
                'status' => 'ok',
                'message' => 'Configuration is loaded correctly.',
            ];
        } catch (Throwable $exception) {
            return [
                'status' => 'error',
                'message' => $this->errorMessage($exception),
            ];
        }
    }

    /**
     * Check database connectivity.
     */
    private function checkDatabase(): array
    {
        try {
            $connection = Database::getInstance()
                ->getConnection();

            $statement = $connection->query(
                'SELECT 1'
            );

            $result = $statement->fetchColumn();

            if ((int) $result !== 1) {
                return [
                    'status' => 'error',
                    'message' => 'Database health query failed.',
                ];
            }

            return [
                'status' => 'ok',
                'message' => 'Database connection is healthy.',
            ];
        } catch (Throwable $exception) {
            return [
                'status' => 'error',
                'message' => $this->errorMessage($exception),
            ];
        }
    }

    /**
     * Keep production error responses generic.
     */
    private function errorMessage(Throwable $exception): string
    {
        if (
            Config::boolean(
                'app.debug',
                false
            )
        ) {
            return $exception->getMessage();
        }

        return 'Health check failed.';
    }
}