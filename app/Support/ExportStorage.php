<?php

declare(strict_types=1);

namespace App\Support;

use InvalidArgumentException;
use RuntimeException;

final class ExportStorage
{
    private readonly string $directory;

    public function __construct(string $directory)
    {
        if (trim($directory) === '') {
            throw new InvalidArgumentException('Export storage directory cannot be empty.');
        }

        if (!is_dir($directory)) {
            if (!mkdir($directory, 0700, true) && !is_dir($directory)) {
                throw new RuntimeException('Unable to create export storage directory.');
            }
        }

        $realDirectory = realpath($directory);

        if ($realDirectory === false || !is_dir($realDirectory) || !is_writable($realDirectory)) {
            throw new RuntimeException('Export storage directory is not writable.');
        }

        $this->directory = $realDirectory;
    }

    /**
     * Reserve a temporary destination path for an export.
     *
     * @param string $extension File extension without a leading dot.
     */
    public function createTemporaryPath(string $extension): string
    {
        if (!preg_match('/^[a-zA-Z0-9]{1,10}$/', $extension)) {
            throw new InvalidArgumentException('Invalid export file extension.');
        }

        $temporaryPath = tempnam($this->directory, 'export_');

        if ($temporaryPath === false) {
            throw new RuntimeException('Unable to reserve an export file path.');
        }

        $destinationPath = $temporaryPath . '.' . strtolower($extension);

        if (!rename($temporaryPath, $destinationPath)) {
            if (is_file($temporaryPath)) {
                unlink($temporaryPath);
            }

            throw new RuntimeException('Unable to prepare the export destination.');
        }

        return $destinationPath;
    }

    /**
     * Create an artifact from a completed export file.
     *
     * @param string $path
     * @param string $filename
     * @param string $contentType
     */
    public function createArtifact(
        string $path,
        string $filename,
        string $contentType
    ): ExportArtifact {
        $this->assertStoredFile($path);

        return new ExportArtifact($filename, $path, $contentType);
    }

    /**
     * Remove a file belonging to this export storage directory.
     *
     * @param string $path
     */
    public function remove(string $path): void
    {
        $this->assertStoredFile($path);

        if (!unlink($path)) {
            throw new RuntimeException('Unable to remove export file.');
        }
    }

    public function directory(): string
    {
        return $this->directory;
    }

    /**
     * Ensure the file exists directly inside the configured storage directory.
     *
     * @param string $path
     */
    private function assertStoredFile(string $path): void
    {
        $realPath = realpath($path);

        if (
            $realPath === false
            || !is_file($realPath)
            || dirname($realPath) !== $this->directory
        ) {
            throw new InvalidArgumentException(
                'Export file must exist directly inside the configured storage directory.'
            );
        }
    }
}