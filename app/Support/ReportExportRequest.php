<?php

declare(strict_types=1);

namespace App\Support;

use InvalidArgumentException;

final class ReportExportRequest
{
    public const SUPPORTED_REPORT_TYPES = [
        'bookings',
        'resource_utilization',
        'approvals',
        'peak_hours',
    ];

    public const SUPPORTED_FORMATS = [
        'xlsx',
        'pdf',
    ];

    private readonly ReportSearchCriteria $criteria;

    /**
     * @param string $type Report type to export.
     * @param string $format Requested export format.
     * @param array<string, mixed> $filters Validated report filters.
     */
    public function __construct(
        private readonly string $type,
        private readonly string $format,
        array $filters = []
    ) {
        if (!in_array($this->type, self::SUPPORTED_REPORT_TYPES, true)) {
            throw new InvalidArgumentException(
                'Unsupported report type.'
            );
        }

        if (!in_array($this->format, self::SUPPORTED_FORMATS, true)) {
            throw new InvalidArgumentException(
                'Unsupported export format.'
            );
        }

        $this->criteria = new ReportSearchCriteria($filters);
    }

    /**
     * Build an export request from query parameters.
     *
     * @param array<string, mixed> $query Request query parameters.
     * @return self Validated export request.
     */
    public static function fromQuery(array $query): self
    {
        $type = $query['type'] ?? null;
        $format = $query['format'] ?? null;

        if (!is_string($type) || trim($type) === '') {
            throw new InvalidArgumentException(
                'A valid report type is required.'
            );
        }

        if (!is_string($format) || trim($format) === '') {
            throw new InvalidArgumentException(
                'A valid export format is required.'
            );
        }

        unset(
            $query['type'],
            $query['format'],
            $query['_']
        );

        return new self(
            trim($type),
            strtolower(trim($format)),
            $query
        );
    }

    public function type(): string
    {
        return $this->type;
    }

    public function format(): string
    {
        return $this->format;
    }

    public function criteria(): ReportSearchCriteria
    {
        return $this->criteria;
    }

    public function fileExtension(): string
    {
        return $this->format;
    }

    public function contentType(): string
    {
        return match ($this->format) {
            'xlsx' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
            'pdf' => 'application/pdf',
        };
    }

    public function filename(): string
    {
        return sprintf(
            'report-%s-%s.%s',
            $this->type,
            date('Ymd-His'),
            $this->fileExtension()
        );
    }
}
