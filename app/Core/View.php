<?php

declare(strict_types=1);

namespace App\Core;

use RuntimeException;

final class View
{
    private string $viewsPath;

    public function __construct(
        ?string $viewsPath = null
    ) {
        $this->viewsPath = $viewsPath
            ?? dirname(__DIR__, 2) . '/resources/views';
    }

    /**
     * Render a view file into a string.
     *
     * @param string $view
     * @param array<string, mixed> $data
     */
    public function render(
        string $view,
        array $data = []
    ): string {
        $viewFile = $this->resolveViewPath($view);

        if (!is_file($viewFile)) {
            throw new RuntimeException(
                sprintf(
                    'View [%s] was not found.',
                    $view
                )
            );
        }

        extract(
            $data,
            EXTR_SKIP
        );

        ob_start();

        try {
            require $viewFile;

            return (string) ob_get_clean();
        } catch (\Throwable $exception) {
            ob_end_clean();

            throw $exception;
        }
    }

    /**
     * Render a view inside the application layout.
     *
     * @param string $view
     * @param array<string, mixed> $data
     * @param string $layout
     */
    public function renderLayout(
        string $view,
        array $data = [],
        string $layout = 'layouts/app'
    ): string {
        $content = $this->render(
            $view,
            $data
        );

        $layoutData = array_merge(
            $data,
            [
                'content' => $content,
            ]
        );

        return $this->render(
            $layout,
            $layoutData
        );
    }

    /**
     * Resolve a logical view name to a PHP file.
     *
     * @param string $view
     */
    private function resolveViewPath(
        string $view
    ): string {
        $normalizedView = trim(
            str_replace(
                ['\\', '.'],
                '/',
                $view
            ),
            '/'
        );

        if ($normalizedView === '') {
            throw new RuntimeException(
                'View name cannot be empty.'
            );
        }

        return $this->viewsPath
            . '/'
            . $normalizedView
            . '.php';
    }
}