<?php

declare(strict_types=1);

use App\Core\Response;
use App\Support\ExportArtifact;
use RuntimeException;

$projectRoot = dirname(__DIR__, 2);

require $projectRoot . '/vendor/autoload.php';

function assertResponseDownload(bool $condition, string $message): void
{
    if (!$condition) {
        fwrite(STDERR, "FAIL: {$message}" . PHP_EOL);
        exit(1);
    }

    fwrite(STDOUT, "PASS: {$message}" . PHP_EOL);
}

/**
 * @return array{path: string, artifact: ExportArtifact}
 */
function createResponseDownloadFixture(
    string $contents = 'sample-export-content'
): array {
    $path = tempnam(sys_get_temp_dir(), 'response_download_');

    if ($path === false) {
        throw new RuntimeException('Could not create a temporary test file.');
    }

    if (file_put_contents($path, $contents) === false) {
        @unlink($path);

        throw new RuntimeException('Could not write the temporary test file.');
    }

    return [
        'path' => $path,
        'artifact' => new ExportArtifact(
            'report.xlsx',
            $path,
            'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet'
        ),
    ];
}

$fixture = createResponseDownloadFixture();
$path = $fixture['path'];

try {
    $response = Response::download($fixture['artifact']);

    assertResponseDownload(
        $response->statusCode() === 200,
        'Download response uses HTTP 200'
    );

    $headers = $response->headers();

    assertResponseDownload(
        $headers['Content-Type']
            === 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
        'Download response uses the artifact content type'
    );

    assertResponseDownload(
        str_contains($headers['Content-Disposition'], 'attachment;'),
        'Download response sets attachment disposition'
    );

    assertResponseDownload(
        $headers['Content-Length'] === (string) strlen('sample-export-content'),
        'Download response sets content length'
    );

    assertResponseDownload(
        $headers['X-Content-Type-Options'] === 'nosniff',
        'Download response disables MIME sniffing'
    );

    ob_start();
    $response->send();
    $output = ob_get_clean();

    assertResponseDownload(
        $output === 'sample-export-content',
        'Download streams the file contents'
    );

    assertResponseDownload(
        !file_exists($path),
        'Downloaded temporary file is removed after sending'
    );
} finally {
    if (file_exists($path)) {
        @unlink($path);
    }
}

$fixture = createResponseDownloadFixture('keep-this-file');
$path = $fixture['path'];

try {
    $response = Response::download(
        $fixture['artifact'],
        deleteAfterSend: false
    );

    ob_start();
    $response->send();
    $output = ob_get_clean();

    assertResponseDownload(
        $output === 'keep-this-file',
        'Download works when automatic cleanup is disabled'
    );

    assertResponseDownload(
        file_exists($path),
        'Download preserves the file when automatic cleanup is disabled'
    );
} finally {
    if (file_exists($path)) {
        @unlink($path);
    }
}

$fixture = createResponseDownloadFixture();
$path = $fixture['path'];

try {
    $response = Response::download($fixture['artifact']);
    unlink($path);

    $thrown = false;

    try {
        $response->send();
    } catch (RuntimeException) {
        $thrown = true;
    }

    assertResponseDownload(
        $thrown,
        'Download reports an unavailable file'
    );
} finally {
    if (file_exists($path)) {
        @unlink($path);
    }
}

fwrite(STDOUT, 'All response download tests passed.' . PHP_EOL);