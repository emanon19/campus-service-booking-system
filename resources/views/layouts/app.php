<?php

declare(strict_types=1);

/**
 * Application base layout.
 *
 * @var string $title
 * @var string $content
 * @var string $baseUrl
 * @var string|null $csrfToken
 * @var array<int, string> $styles
 * @var array<int, string> $scripts
 */

$title = $title ?? 'Campus Service Booking System';
$content = $content ?? '';
$baseUrl = rtrim((string) ($baseUrl ?? ''), '/');
$csrfToken = is_string($csrfToken ?? null) && $csrfToken !== ''
    ? $csrfToken
    : \App\Core\Csrf::token();
$styles = $styles ?? [];
$scripts = $scripts ?? [];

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
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="description" content="Campus Service Booking System">

    <?php if (!empty($csrfToken)): ?>
        <meta name="csrf-token" content="<?= $escape((string) $csrfToken) ?>">
    <?php endif; ?>

    <meta name="app-base-url" content="<?= $escape($baseUrl) ?>">

    <title><?= $escape((string) $title) ?></title>

    <link
        rel="stylesheet"
        href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.8/dist/css/bootstrap.min.css"
    >
    <link rel="stylesheet" href="<?= $escape($baseUrl . '/assets/css/app.css') ?>">
    <link rel="stylesheet" href="<?= $escape($baseUrl . '/assets/css/components.css') ?>">
    <link rel="stylesheet" href="<?= htmlspecialchars($baseUrl, ENT_QUOTES, 'UTF-8') ?>/assets/css/theme.css">
    <link rel="stylesheet" href="<?= $escape($baseUrl . '/assets/css/notifications.css') ?>">

    <?php foreach ($styles as $style): ?>
        <link
            rel="stylesheet"
            href="<?= $escape($baseUrl . '/' . ltrim((string) $style, '/')) ?>"
        >
    <?php endforeach; ?>
</head>
<body>
<?php require __DIR__ . '/../components/navbar.php'; ?>

<main class="app-main">
    <div class="container-fluid app-content py-4">
        <?= $content ?>
    </div>
</main>

<footer class="app-footer border-top bg-white">
    <div class="container-fluid app-content py-3">
        <p class="text-muted small text-center mb-0">
            Campus Service Booking System
        </p>
    </div>
</footer>

<script src="<?= $escape($baseUrl . '/assets/js/vendor/jquery-4.0.0.min.js') ?>"></script>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.8/dist/js/bootstrap.bundle.min.js"></script>
<script src="<?= $escape($baseUrl . '/assets/js/core/jquery.js') ?>"></script>
<script src="<?= $escape($baseUrl . '/assets/js/core/csrf.js') ?>"></script>
<script src="<?= $escape($baseUrl . '/assets/js/core/ajax.js') ?>"></script>
<script src="<?= $escape($baseUrl . '/assets/js/core/response.js') ?>"></script>
<script src="<?= $escape($baseUrl . '/assets/js/components/alert.js') ?>"></script>
<script src="<?= $escape($baseUrl . '/assets/js/components/loading.js') ?>"></script>
<script src="<?= $escape($baseUrl . '/assets/js/components/form.js') ?>"></script>
<script src="<?= $escape($baseUrl . '/assets/js/components/modal.js') ?>"></script>
<script src="<?= $escape($baseUrl . '/assets/js/components/table.js') ?>"></script>
<script src="<?= $escape($baseUrl . '/assets/js/components/pagination.js') ?>"></script>
<script src="<?= $escape($baseUrl . '/assets/js/pages/notifications/notifications.js') ?>"></script>

<?php foreach ($scripts as $script): ?>
    <script src="<?= $escape($baseUrl . '/' . ltrim((string) $script, '/')) ?>"></script>
<?php endforeach; ?>

<script src="<?= $escape($baseUrl . '/assets/js/components/logout.js') ?>"></script>
<script src="<?= $escape($baseUrl . '/assets/js/app.js') ?>"></script>
</body>
</html>