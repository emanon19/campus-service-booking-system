<?php

declare(strict_types=1);

$projectRoot = dirname(__DIR__, 2);

require_once $projectRoot . '/vendor/autoload.php';

use App\Support\ExportArtifact;
use App\Support\ExportStorage;
use InvalidArgumentException;
use RuntimeException;

function assertExportStorage(bool $condition, string $message): void
{
    if (!$condition) {
        throw new RuntimeException('FAIL: ' . $message);
    }
}

function assertExportStorageThrows(
    string $expectedClass,
    callable $callback,
    string $message
): void {
    try {
        $callback();
    } catch (Throwable $exception) {
        if ($exception instanceof $expectedClass) {
            echo "PASS: {$message}\n";
            return;
        }

        throw new RuntimeException(
            "FAIL: {$message}. Expected {$expectedClass}, got "
            . $exception::class
            . '.',
            0,
            $exception
        );
    }

    throw new RuntimeException("FAIL: {$message}. No exception was thrown.");
}

$testDirectory = sys_get_temp_dir()
    . DIRECTORY_SEPARATOR
    . 'campus-booking-export-test-'
    . bin2hex(random_bytes(8));

$storage = null;
$createdFiles = [];

try {
    $storage = new ExportStorage($testDirectory);

    assertExportStorage(
        is_dir($storage->directory()),
        'Export storage directory is created.'
    );
    echo "PASS: Export storage directory is created.\n";

    $path = $storage->createTemporaryPath('xlsx');
    $createdFiles[] = $path;

    assertExportStorage(
        is_file($path) && str_ends_with($path, '.xlsx'),
        'Temporary export path is reserved with the requested extension.'
    );
    echo "PASS: Temporary export path is reserved with the requested extension.\n";

    file_put_contents($path, 'sample-export-content');

    $artifact = $storage->createArtifact(
        $path,
        'bookings.xlsx',
        'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet'
    );

    assertExportStorage(
        $artifact instanceof ExportArtifact,
        'Export artifact is created.'
    );
    echo "PASS: Export artifact is created.\n";

    assertExportStorage(
        $artifact->filename() === 'bookings.xlsx',
        'Artifact filename is preserved.'
    );
    echo "PASS: Artifact filename is preserved.\n";

    assertExportStorage(
        $artifact->path() === realpath($path),
        'Artifact path is canonicalized.'
    );
    echo "PASS: Artifact path is canonicalized.\n";

    assertExportStorage(
        $artifact->contentType()
            === 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
        'Artifact content type is preserved.'
    );
    echo "PASS: Artifact content type is preserved.\n";

    assertExportStorage(
        $artifact->sizeBytes() === strlen('sample-export-content'),
        'Artifact size is calculated correctly.'
    );
    echo "PASS: Artifact size is calculated correctly.\n";

    assertExportStorageThrows(
        InvalidArgumentException::class,
        static fn () => new ExportArtifact(
            '../bookings.xlsx',
            $path,
            'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet'
        ),
        'Path traversal in artifact filename is rejected.'
    );

    assertExportStorageThrows(
        InvalidArgumentException::class,
        static fn () => $storage->createTemporaryPath('../xlsx'),
        'Invalid export extension is rejected.'
    );

    $outsidePath = tempnam(sys_get_temp_dir(), 'outside_export_');

    if ($outsidePath === false) {
        throw new RuntimeException('Unable to create outside test fixture.');
    }

    try {
        assertExportStorageThrows(
            InvalidArgumentException::class,
            static fn () => $storage->createArtifact(
                $outsidePath,
                'outside.xlsx',
                'application/octet-stream'
            ),
            'Files outside export storage are rejected.'
        );

        assertExportStorageThrows(
            InvalidArgumentException::class,
            static fn () => $storage->remove($outsidePath),
            'Removing files outside export storage is rejected.'
        );
    } finally {
        if (is_file($outsidePath)) {
            unlink($outsidePath);
        }
    }

    $storage->remove($path);
    $createdFiles = array_values(
        array_filter($createdFiles, static fn (string $file): bool => $file !== $path)
    );

    assertExportStorage(
        !file_exists($path),
        'Stored export file is removed.'
    );
    echo "PASS: Stored export file is removed.\n";

    assertExportStorageThrows(
        InvalidArgumentException::class,
        static fn () => $storage->createArtifact(
            $path,
            'missing.xlsx',
            'application/octet-stream'
        ),
        'Missing export files are rejected.'
    );

    echo "\nAll ExportStorage tests passed.\n";
} finally {
    foreach ($createdFiles as $file) {
        if (is_file($file)) {
            unlink($file);
        }
    }

    if (is_dir($testDirectory)) {
        $remainingFiles = scandir($testDirectory);

        if ($remainingFiles !== false) {
            foreach ($remainingFiles as $file) {
                if ($file !== '.' && $file !== '..') {
                    $fullPath = $testDirectory . DIRECTORY_SEPARATOR . $file;

                    if (is_file($fullPath)) {
                        unlink($fullPath);
                    }
                }
            }
        }

        rmdir($testDirectory);
    }
}