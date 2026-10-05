<?php

declare(strict_types=1);

namespace App\Database;

use PDO;
use PDOException;
use RuntimeException;

final class Database
{
    private static ?self $instance = null;

    private ?PDO $connection = null;

    private function __construct()
    {
    }

    private function __clone()
    {
    }

    public function __wakeup(): void
    {
        throw new RuntimeException(
            'Cannot unserialize Database singleton.'
        );
    }

    public static function getInstance(): self
    {
        if (self::$instance === null) {
            self::$instance = new self();
        }

        return self::$instance;
    }

    public function getConnection(): PDO
    {
        if ($this->connection === null) {
            $this->connect();
        }

        return $this->connection;
    }

    private function connect(): void
    {
        $config = require dirname(__DIR__, 2) . '/config/database.php';

        $driver = $config['driver'] ?? 'pgsql';
        $host = $config['host'] ?? '127.0.0.1';
        $port = $config['port'] ?? 5432;
        $database = $config['database'] ?? '';
        $username = $config['username'] ?? '';
        $password = $config['password'] ?? '';
        $charset = $config['charset'] ?? 'utf8';
        $options = $config['options'] ?? [];

        if ($driver !== 'pgsql') {
            throw new RuntimeException(
                sprintf(
                    'Unsupported database driver: %s',
                    $driver
                )
            );
        }

        if ($database === '') {
            throw new RuntimeException(
                'Database name is not configured.'
            );
        }

        if ($username === '') {
            throw new RuntimeException(
                'Database username is not configured.'
            );
        }

        $dsn = sprintf(
            'pgsql:host=%s;port=%d;dbname=%s;options=\'--client_encoding=%s\'',
            $host,
            $port,
            $database,
            $charset
        );

        try {
            $this->connection = new PDO(
                $dsn,
                $username,
                $password,
                $options
            );
        } catch (PDOException $exception) {
            throw new RuntimeException(
                'Unable to connect to the PostgreSQL database.',
                0,
                $exception
            );
        }
    }

    public function disconnect(): void
    {
        $this->connection = null;
    }

    public function isConnected(): bool
    {
        return $this->connection !== null;
    }
}