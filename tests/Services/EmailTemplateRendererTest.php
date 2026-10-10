<?php

declare(strict_types=1);

use App\Services\EmailTemplateRenderer;
use RuntimeException;

require_once dirname(__DIR__) . '/bootstrap.php';

function expectEmailTemplate(bool $condition, string $message): void
{
    if (!$condition) {
        throw new RuntimeException($message);
    }
}

$directory = sys_get_temp_dir()
    . DIRECTORY_SEPARATOR
    . 'email-template-test-' . bin2hex(random_bytes(6));

$templateDirectory = $directory . '/booking';
$templatePath = $templateDirectory . '/created.html.php';

if (!mkdir($templateDirectory, 0777, true) && !is_dir($templateDirectory)) {
    throw new RuntimeException('Could not create temporary template directory.');
}

$templateSource = <<<'PHP'
Hello <?= htmlspecialchars($name, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?>
PHP;

try {
    if (file_put_contents($templatePath, $templateSource) === false) {
        throw new RuntimeException('Could not create temporary email template.');
    }

    $renderer = new EmailTemplateRenderer($directory);

    $html = $renderer->render(
        'booking/created.html.php',
        ['name' => 'Student <One>'],
    );

    expectEmailTemplate(
        trim($html) === 'Hello Student &lt;One&gt;',
        'Template variables must render with HTML escaping.'
    );

    $invalidTemplateRejected = false;

    try {
        $renderer->render('../outside.html.php');
    } catch (InvalidArgumentException) {
        $invalidTemplateRejected = true;
    }

    expectEmailTemplate(
        $invalidTemplateRejected,
        'Template path traversal must be rejected.'
    );

    echo "PASS: Email template rendering and HTML escaping.\n";
    echo "PASS: Invalid template paths are rejected.\n";
} finally {
    if (is_file($templatePath)) {
        unlink($templatePath);
    }

    if (is_dir($templateDirectory)) {
        rmdir($templateDirectory);
    }

    if (is_dir($directory)) {
        rmdir($directory);
    }
}