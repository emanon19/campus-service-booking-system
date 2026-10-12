<?php

declare(strict_types=1);

namespace App\Services;

use InvalidArgumentException;

final class ReportExporterFactory
{
    /**
     * @var array<string, ReportExporterInterface>
     */
    private array $exporters = [];

    /**
     * Register supported report exporters.
     *
     * @param iterable<ReportExporterInterface> $exporters
     */
    public function __construct(iterable $exporters)
    {
        foreach ($exporters as $exporter) {
            $format = strtolower(trim($exporter->format()));

            if ($format === '') {
                throw new InvalidArgumentException(
                    'Exporter format cannot be empty.'
                );
            }

            if (isset($this->exporters[$format])) {
                throw new InvalidArgumentException(
                    sprintf('Duplicate report exporter format: %s.', $format)
                );
            }

            $this->exporters[$format] = $exporter;
        }
    }

    /**
     * Retrieve an exporter for the requested format.
     *
     * @param string $format
     */
    public function get(string $format): ReportExporterInterface
    {
        $format = strtolower(trim($format));

        if ($format === '' || !isset($this->exporters[$format])) {
            throw new InvalidArgumentException(
                sprintf('Unsupported report export format: %s.', $format)
            );
        }

        return $this->exporters[$format];
    }

    /**
     * Return the supported export formats.
     *
     * @return list<string>
     */
    public function supportedFormats(): array
    {
        return array_keys($this->exporters);
    }

    /**
     * Determine whether a format is supported.
     *
     * @param string $format
     */
    public function supports(string $format): bool
    {
        return isset($this->exporters[strtolower(trim($format))]);
    }
}