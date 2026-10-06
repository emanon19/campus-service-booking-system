<?php

declare(strict_types=1);

/**
 * Application base layout.
 *
 * Expected variables:
 * - $title
 * - $content
 * - $baseUrl
 * - $csrfToken
 * - $styles
 * - $scripts
 */

$title = $title ?? 'Campus Service Booking System';
$content = $content ?? '';
$baseUrl = $baseUrl ?? '';
$csrfToken = $csrfToken ?? null;
$styles = $styles ?? [];
$scripts = $scripts ?? [];
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">

    <meta
        name="viewport"
        content="width=device-width, initial-scale=1.0"
    >

    <meta
        name="description"
        content="Campus Service Booking System"
    >

    <?php if (!empty($csrfToken)): ?>
        <meta
            name="csrf-token"
            content="<?= htmlspecialchars($csrfToken, ENT_QUOTES, 'UTF-8') ?>"
        >
    <?php endif; ?>

    <title><?= htmlspecialchars($title, ENT_QUOTES, 'UTF-8') ?></title>

    <!-- Bootstrap 5.3 -->
    <link
        rel="stylesheet"
        href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.8/dist/css/bootstrap.min.css"
    >

    <!-- Application styles -->
    <link
        rel="stylesheet"
        href="<?= htmlspecialchars($baseUrl, ENT_QUOTES, 'UTF-8') ?>/assets/css/app.css"
    >

    <link
        rel="stylesheet"
        href="<?= htmlspecialchars($baseUrl, ENT_QUOTES, 'UTF-8') ?>/assets/css/components.css"
    >

    <?php foreach ($styles as $style): ?>
        <link
            rel="stylesheet"
            href="<?= htmlspecialchars(
                $baseUrl . '/' . ltrim($style, '/'),
                ENT_QUOTES,
                'UTF-8'
            ) ?>"
        >
    <?php endforeach; ?>
</head>

<body>

<header class="app-header">
    <nav
        class="navbar navbar-expand-lg bg-white border-bottom"
        aria-label="Main navigation"
    >
        <div class="container-fluid app-content">

            <a
                class="navbar-brand fw-semibold"
                href="<?= htmlspecialchars($baseUrl, ENT_QUOTES, 'UTF-8') ?>/"
            >
                Campus Booking
            </a>

            <button
                class="navbar-toggler"
                type="button"
                data-bs-toggle="collapse"
                data-bs-target="#mainNavigation"
                aria-controls="mainNavigation"
                aria-expanded="false"
                aria-label="Toggle navigation"
            >
                <span class="navbar-toggler-icon"></span>
            </button>

            <div
                class="collapse navbar-collapse"
                id="mainNavigation"
            >
                <ul class="navbar-nav ms-auto">
                    <li class="nav-item">
                        <a
                            class="nav-link"
                            href="<?= htmlspecialchars($baseUrl, ENT_QUOTES, 'UTF-8') ?>/"
                        >
                            Home
                        </a>
                    </li>
                </ul>
            </div>

        </div>
    </nav>
</header>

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

<!-- Third-party JavaScript -->

<script
    src="<?= htmlspecialchars($baseUrl, ENT_QUOTES, 'UTF-8') ?>/assets/js/vendor/jquery-4.0.0.min.js"
></script>

<script
    src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.8/dist/js/bootstrap.bundle.min.js"
></script>

<!-- Application core -->

<script
    src="<?= htmlspecialchars($baseUrl, ENT_QUOTES, 'UTF-8') ?>/assets/js/core/jquery.js"
></script>

<script
    src="<?= htmlspecialchars($baseUrl, ENT_QUOTES, 'UTF-8') ?>/assets/js/core/csrf.js"
></script>

<script
    src="<?= htmlspecialchars($baseUrl, ENT_QUOTES, 'UTF-8') ?>/assets/js/core/ajax.js"
></script>

<script
    src="<?= htmlspecialchars($baseUrl, ENT_QUOTES, 'UTF-8') ?>/assets/js/core/response.js"
></script>

<!-- Reusable components -->

<script
    src="<?= htmlspecialchars($baseUrl, ENT_QUOTES, 'UTF-8') ?>/assets/js/components/alert.js"
></script>

<script
    src="<?= htmlspecialchars($baseUrl, ENT_QUOTES, 'UTF-8') ?>/assets/js/components/loading.js"
></script>

<script
    src="<?= htmlspecialchars($baseUrl, ENT_QUOTES, 'UTF-8') ?>/assets/js/components/form.js"
></script>

<script
    src="<?= htmlspecialchars($baseUrl, ENT_QUOTES, 'UTF-8') ?>/assets/js/components/modal.js"
></script>

<script
    src="<?= htmlspecialchars($baseUrl, ENT_QUOTES, 'UTF-8') ?>/assets/js/components/table.js"
></script>

<script
    src="<?= htmlspecialchars($baseUrl, ENT_QUOTES, 'UTF-8') ?>/assets/js/components/pagination.js"
></script>

<?php foreach ($scripts as $script): ?>
    <script
        src="<?= htmlspecialchars(
            $baseUrl . '/' . ltrim($script, '/'),
            ENT_QUOTES,
            'UTF-8'
        ) ?>"
    ></script>
<?php endforeach; ?>

<!-- Application bootstrap -->

<script
    src="<?= htmlspecialchars($baseUrl, ENT_QUOTES, 'UTF-8') ?>/assets/js/app.js"
></script>

</body>
</html>