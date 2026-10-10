<?php

declare(strict_types=1);

namespace App\Services;

use InvalidArgumentException;
use RuntimeException;
use Throwable;

final class EmailTemplateRenderer
{
    private string $templateDirectory;

    public function __construct(?string $templateDirectory = null)
    {
        $this->templateDirectory = $templateDirectory
            ?? dirname(__DIR__, 2) . '/resources/views/emails';
    }

    /**
     * Render an HTML or plain-text PHP email template.
     *
     * @param string $template Relative template path, such as booking/created.html.php.
     * @param array<string, mixed> $data Template variables.
     */
    public function render(string $template, array $data = []): string
    {
        if (
            preg_match(
                '~\A[a-zA-Z0-9_-]+(?:/[a-zA-Z0-9_-]+)*\.(?:html|txt)\.php\z~',
                $template,
            ) !== 1
        ) {
            throw new InvalidArgumentException(
                'Invalid email template identifier.'
            );
        }

        $root = realpath($this->templateDirectory);
        $path = realpath(
            $this->templateDirectory . DIRECTORY_SEPARATOR
                . str_replace('/', DIRECTORY_SEPARATOR, $template)
        );

        if (
            $root === false
            || $path === false
            || !is_file($path)
            || !str_starts_with($path, $root . DIRECTORY_SEPARATOR)
        ) {
            throw new RuntimeException(
                sprintf('Email template "%s" was not found.', $template)
            );
        }

        ob_start();

        try {
            extract($data, EXTR_SKIP);
            require $path;

            $output = ob_get_contents();

            if ($output === false) {
                throw new RuntimeException(
                    'Failed to read rendered email template output.'
                );
            }

            return $output;
        } catch (Throwable $exception) {
            throw new RuntimeException(
                sprintf('Failed to render email template "%s".', $template),
                previous: $exception,
            );
        } finally {
            ob_end_clean();
        }
    }
}