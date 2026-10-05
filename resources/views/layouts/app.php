<?php

declare(strict_types=1);

/**
 * Application base layout.
 *
 * Expected variables:
 * - $title
 * - $content
 * - $baseUrl
 */

$title = $title ?? 'Campus Service Booking System';
$content = $content ?? '';
$baseUrl = $baseUrl ?? '';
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
</head>

<body>

<?= $content ?>

<!-- jQuery -->
<script
    src="https://code.jquery.com/jquery-3.7.1.min.js"
></script>

<!-- Bootstrap JavaScript Bundle -->
<script
    src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.8/dist/js/bootstrap.bundle.min.js"
></script>

<!-- Application JavaScript -->
<script
    src="<?= htmlspecialchars($baseUrl, ENT_QUOTES, 'UTF-8') ?>/assets/js/app.js"
></script>

</body>
</html>