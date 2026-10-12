<?php

declare(strict_types=1);

namespace App\Services;

interface ReportExporterInterface
{
    public function format(): string;

    public function contentType(): string;

    /**
     * Export report data to the specified destination.
     *
     * @param array<string, mixed> $report
     * @param string $destinationPath
     */
    public function export(array $report, string $destinationPath): void;
}