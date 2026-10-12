<?php

declare(strict_types=1);

namespace App\Support;

use InvalidArgumentException;
use RuntimeException;

final class ExportArtifact
{
    private readonly string $filename;
    private readonly string $path;
    private readonly string $contentType;

    public function __construct(
        string $filename,
        string $path,
        string $contentType
    ) {
        if (
            $filename === ''
            || basename($filename) !== $filename
            || str_contains($filename, "\r")
            || str_contains($filename, "\n")
        ) {
            throw new InvalidArgumentException('Invalid export filename.');
        }

        if (trim($path) === '') {
            throw new InvalidArgumentException('Export path cannot be empty.');
        }

        if (
            trim($contentType) === ''
            || str_contains($contentType, "\r")
            || str_contains($contentType, "\n")
        ) {
            throw new InvalidArgumentException('Invalid export content type.');
        }

        $realPath = realpath($path);

        if ($realPath === false || !is_file($realPath) || !is_readable($realPath)) {
            throw new RuntimeException('Export file does not exist or is not readable.');
        }

        $this->filename = $filename;
        $this->path = $realPath;
        $this->contentType = $contentType;
    }

    public function filename(): string
    {
        return $this->filename;
    }

    public function path(): string
    {
        return $this->path;
    }

    public function contentType(): string
    {
        return $this->contentType;
    }

    public function sizeBytes(): int
    {
        clearstatcache(true, $this->path);

        $size = filesize($this->path);

        if ($size === false) {
            throw new RuntimeException('Unable to determine export file size.');
        }

        return $size;
    }
}