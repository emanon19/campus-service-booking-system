<?php

declare(strict_types=1);

/** @var string $title */
/** @var string $baseUrl */
/** @var string|null $content */
/** @var array<int, string> $styles */
/** @var array<int, string> $scripts */

$baseUrl = rtrim((string) ($baseUrl ?? ''), '/');
$title = (string) ($title ?? 'Sign in');
$content = (string) ($content ?? '');
$styles = is_array($styles ?? null) ? $styles : [];
$scripts = is_array($scripts ?? null) ? $scripts : [];

$escape = static fn (string $value): string => htmlspecialchars(
    $value,
    ENT_QUOTES,
    'UTF-8'
);
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="theme-color" content="#faf7f2">

    <title><?= $escape($title) ?> · Campus Booking</title>

    <link
        href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.8/dist/css/bootstrap.min.css"
        rel="stylesheet"
    >

    <link
        rel="stylesheet"
        href="<?= $escape($baseUrl) ?>/assets/css/app.css"
    >

    <link
        rel="stylesheet"
        href="<?= $escape($baseUrl) ?>/assets/css/components.css"
    >

    <link
        rel="stylesheet"
        href="<?= $escape($baseUrl) ?>/assets/css/theme.css"
    >

    <?php foreach ($styles as $style): ?>
        <link
            rel="stylesheet"
            href="<?= $escape($baseUrl . '/' . ltrim($style, '/')) ?>"
        >
    <?php endforeach; ?>
</head>

<body>
    <?= $content ?>

    <script>
        window.App = window.App || {};
        window.App.Config = window.App.Config || {};
        window.App.Config.baseUrl =
            <?= json_encode($baseUrl, JSON_THROW_ON_ERROR) ?>;
    </script>

    <script
        src="<?= $escape($baseUrl) ?>/assets/js/vendor/jquery-4.0.0.min.js"
    ></script>

    <script
        src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.8/dist/js/bootstrap.bundle.min.js"
    ></script>

    <script src="<?= $escape($baseUrl) ?>/assets/js/app.js"></script>

    <script src="<?= $escape($baseUrl) ?>/assets/js/core/csrf.js"></script>

    <script src="<?= $escape($baseUrl) ?>/assets/js/core/ajax.js"></script>

    <script src="<?= $escape($baseUrl) ?>/assets/js/core/response.js"></script>

    <?php foreach ($scripts as $script): ?>
        <script
            src="<?= $escape($baseUrl . '/' . ltrim($script, '/')) ?>"
        ></script>
    <?php endforeach; ?>
</body>
</html>