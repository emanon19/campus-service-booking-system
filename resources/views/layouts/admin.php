<!doctype html>

<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="<?= htmlspecialchars($csrfToken ?? '', ENT_QUOTES, 'UTF-8') ?>">
    <title><?= htmlspecialchars($title ?? 'Administration', ENT_QUOTES, 'UTF-8') ?></title>
    <link
        href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css"
        rel="stylesheet"
    >
    <link
        href="<?= htmlspecialchars(rtrim($baseUrl ?? '', '/') . '/assets/css/app.css', ENT_QUOTES, 'UTF-8') ?>"
        rel="stylesheet"
    >
</head>
<body>
    <nav class="navbar navbar-expand-lg navbar-dark bg-dark">
        <div class="container-fluid">
            <a class="navbar-brand" href="<?= htmlspecialchars(rtrim($baseUrl ?? '', '/') . '/dashboard', ENT_QUOTES, 'UTF-8') ?>">
                Campus Booking
            </a>

        <button
            class="navbar-toggler"
            type="button"
            data-bs-toggle="collapse"
            data-bs-target="#adminNavigation"
            aria-controls="adminNavigation"
            aria-expanded="false"
            aria-label="Toggle navigation"
        >
            <span class="navbar-toggler-icon"></span>
        </button>

        <div class="collapse navbar-collapse" id="adminNavigation">
            <ul class="navbar-nav me-auto">
                <li class="nav-item">
                    <a class="nav-link" href="<?= htmlspecialchars(rtrim($baseUrl ?? '', '/') . '/admin/users', ENT_QUOTES, 'UTF-8') ?>">Users</a>
                </li>
                <li class="nav-item">
                    <a class="nav-link" href="<?= htmlspecialchars(rtrim($baseUrl ?? '', '/') . '/admin/roles', ENT_QUOTES, 'UTF-8') ?>">Roles</a>
                </li>
                <li class="nav-item">
                    <a class="nav-link" href="<?= htmlspecialchars(rtrim($baseUrl ?? '', '/') . '/admin/policies', ENT_QUOTES, 'UTF-8') ?>">Policies</a>
                </li>
                <li class="nav-item">
                    <a class="nav-link" href="<?= htmlspecialchars(rtrim($baseUrl ?? '', '/') . '/admin/audit-logs', ENT_QUOTES, 'UTF-8') ?>">Audit Logs</a>
                </li>
                <li class="nav-item">
                    <a class="nav-link" href="<?= htmlspecialchars(rtrim($baseUrl ?? '', '/') . '/time-slots', ENT_QUOTES, 'UTF-8') ?>">Time Slots</a>
                </li>
            </ul>

            <a
                class="btn btn-outline-light btn-sm"
                href="<?= htmlspecialchars(rtrim($baseUrl ?? '', '/') . '/dashboard', ENT_QUOTES, 'UTF-8') ?>"
            >Dashboard</a>
        </div>
    </div>
</nav>

<main class="container-fluid py-3">
    <?= $content ?? '' ?>
</main>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>

<?php foreach (($scripts ?? []) as $script): ?>
    <script src="<?= htmlspecialchars(rtrim($baseUrl ?? '', '/') . '/' . ltrim($script, '/'), ENT_QUOTES, 'UTF-8') ?>"></script>
<?php endforeach; ?>

</body>
</html>
