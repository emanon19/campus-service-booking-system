<?php

declare(strict_types=1);

require_once dirname(__DIR__) . '/bootstrap.php';

$projectRoot = dirname(__DIR__, 2);
$appPath = $projectRoot . '/app';

$layerRules = [
    'Controllers' => [
        'forbidden' => [
            'Database',
        ],
    ],
    'Services' => [
        'forbidden' => [
            'Controllers',
            'Middleware',
        ],
    ],
    'Repositories' => [
        'forbidden' => [
            'Controllers',
            'Middleware',
            'Policies',
            'Services',
            'Validators',
        ],
    ],
    'Middleware' => [
        'forbidden' => [
            'Controllers',
            'Repositories',
        ],
    ],
    'Validators' => [
        'forbidden' => [
            'Controllers',
            'Database',
            'Repositories',
            'Services',
        ],
    ],
    'Policies' => [
        'forbidden' => [
            'Controllers',
            'Middleware',
            'Repositories',
        ],
    ],
];

foreach ($layerRules as $layer => $rules) {
    $layerPath = $appPath . '/' . $layer;

    if (!is_dir($layerPath)) {
        throw new RuntimeException(
            sprintf(
                'FAIL: Layer directory [%s] does not exist.',
                $layer
            )
        );
    }

    $files = glob(
        $layerPath . '/*.php'
    );

    if ($files === false) {
        throw new RuntimeException(
            sprintf(
                'FAIL: Unable to inspect layer [%s].',
                $layer
            )
        );
    }

    foreach ($files as $file) {
        $source = file_get_contents($file);

        if ($source === false) {
            throw new RuntimeException(
                sprintf(
                    'FAIL: Unable to read [%s].',
                    $file
                )
            );
        }

        foreach ($rules['forbidden'] as $forbiddenLayer) {
            $pattern = '/(?:use\s+App\\\\'
                . preg_quote($forbiddenLayer, '/')
                . '\\\\|new\s+\\\\?App\\\\'
                . preg_quote($forbiddenLayer, '/')
                . '\\\\)/';

            if (preg_match($pattern, $source) === 1) {
                throw new RuntimeException(
                    sprintf(
                        'FAIL: [%s] illegally depends on [%s].',
                        str_replace(
                            $appPath . DIRECTORY_SEPARATOR,
                            '',
                            $file
                        ),
                        $forbiddenLayer
                    )
                );
            }
        }
    }
}

$controllerFiles = glob(
    $appPath . '/Controllers/*.php'
);

if ($controllerFiles === false) {
    throw new RuntimeException(
        'FAIL: Unable to inspect Controllers layer.'
    );
}

foreach ($controllerFiles as $file) {
    $source = file_get_contents($file);

    if ($source === false) {
        throw new RuntimeException(
            sprintf(
                'FAIL: Unable to read [%s].',
                $file
            )
        );
    }

    if (
        preg_match(
            '/\$this->\w*(Repository|Repo)\b/',
            $source
        ) === 1
    ) {
        throw new RuntimeException(
            sprintf(
                'FAIL: Controller [%s] appears to access a repository directly.',
                basename($file)
            )
        );
    }
}

echo "PASS: Backend dependency layer rules are valid.\n";