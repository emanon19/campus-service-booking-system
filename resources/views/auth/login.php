<?php

declare(strict_types=1);

use App\Core\Csrf;

/** @var string $title */
/** @var string $baseUrl */

$baseUrl = rtrim((string) ($baseUrl ?? ''), '/');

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
    <meta name="csrf-token" content="<?= $escape(Csrf::token()) ?>">
    <meta name="theme-color" content="#faf7f2">

    <title><?= $escape((string) ($title ?? 'Sign in')) ?> · Campus Booking</title>

    <link
        href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.8/dist/css/bootstrap.min.css"
        rel="stylesheet"
    >
    <link rel="stylesheet" href="<?= $escape($baseUrl) ?>/assets/css/app.css">
    <link rel="stylesheet" href="<?= $escape($baseUrl) ?>/assets/css/components.css">
    <link rel="stylesheet" href="<?= $escape($baseUrl) ?>/assets/css/theme.css">
    <link rel="stylesheet" href="<?= $escape($baseUrl) ?>/assets/css/auth.css">
</head>

<body class="auth-page">
    <main class="auth-layout">
        <aside class="auth-visual" aria-label="Campus Booking introduction">
            <div class="auth-visual-overlay"></div>

            <a
                class="auth-brand auth-brand--visual"
                href="<?= $escape($baseUrl) ?>/"
                aria-label="Campus Booking home"
            >
                <span class="auth-brand-mark" aria-hidden="true">C</span>
                <span>Campus Booking</span>
            </a>

            <div class="auth-visual-copy">
                <span class="auth-visual-kicker">YOUR CAMPUS. YOUR SPACE.</span>

                <h1>Make space<br>for what matters.</h1>

                <p>
                    Find the right place to study, collaborate,
                    practise and bring ideas to life.
                </p>
            </div>

            <p class="auth-visual-footer">
                Campus Service Booking System
            </p>
        </aside>

        <section class="auth-panel" aria-labelledby="login-title">
            <div class="auth-form-shell">
                <a
                    class="auth-mobile-brand"
                    href="<?= $escape($baseUrl) ?>/"
                    aria-label="Campus Booking home"
                >
                    <span class="auth-brand-mark" aria-hidden="true">C</span>
                    <span>Campus Booking</span>
                </a>

                <div class="auth-card-heading">
                    <p class="auth-eyebrow">WELCOME BACK</p>

                    <h2 class="auth-title" id="login-title">
                        Sign in to your account
                    </h2>

                    <p class="auth-subtitle">
                        Book campus spaces and keep track of your reservations.
                    </p>
                </div>

                <form
                    id="login-form"
                    class="auth-form"
                    method="post"
                    action="<?= $escape($baseUrl) ?>/api/auth/login"
                    novalidate
                >
                    <div class="app-form-group">
                        <label for="email" class="form-label">
                            Email address
                        </label>

                        <input
                            type="email"
                            id="email"
                            name="email"
                            class="form-control"
                            placeholder="you@university.edu"
                            autocomplete="username"
                            autocapitalize="none"
                            spellcheck="false"
                            required
                            aria-describedby="email-error"
                        >

                        <div id="email-error" class="invalid-feedback"></div>
                    </div>

                    <div class="app-form-group">
                        <label for="password" class="form-label">
                            Password
                        </label>

                        <input
                            type="password"
                            id="password"
                            name="password"
                            class="form-control"
                            placeholder="Enter your password"
                            autocomplete="current-password"
                            required
                            aria-describedby="password-error"
                        >

                        <div id="password-error" class="invalid-feedback"></div>
                    </div>

                    <div
                        id="login-error"
                        class="alert alert-danger d-none"
                        role="alert"
                        aria-live="polite"
                    ></div>

                    <button
                        type="submit"
                        id="login-submit"
                        class="btn btn-primary auth-submit"
                    >
                        Sign in
                        <span aria-hidden="true">→</span>
                    </button>
                </form>

                <p class="auth-panel-footer">
                    By signing in, you can manage your campus reservations
                    in one place.
                </p>
            </div>
        </section>
    </main>

    <script>
        window.App = window.App || {};
        window.App.Config = window.App.Config || {};
        window.App.Config.baseUrl =
            <?= json_encode($baseUrl, JSON_THROW_ON_ERROR) ?>;
    </script>

    <script src="<?= $escape($baseUrl) ?>/assets/js/vendor/jquery-4.0.0.min.js"></script>
    <script src="<?= $escape($baseUrl) ?>/assets/js/app.js"></script>
    <script src="<?= $escape($baseUrl) ?>/assets/js/core/csrf.js"></script>
    <script src="<?= $escape($baseUrl) ?>/assets/js/core/ajax.js"></script>
    <script src="<?= $escape($baseUrl) ?>/assets/js/core/response.js"></script>
    <script src="<?= $escape($baseUrl) ?>/assets/js/pages/auth/login.js"></script>
</body>
</html>