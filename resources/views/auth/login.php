<?php

declare(strict_types=1);

use App\Core\Csrf;

/** @var string $title */
/** @var string $baseUrl */

$baseUrl = rtrim($baseUrl, '/');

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

    <meta
        name="csrf-token"
        content="<?= $escape(Csrf::token()) ?>"
    >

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
        href="<?= $escape($baseUrl) ?>/assets/css/theme.css"
    >
</head>

<body>
    <main class="auth-page">
        <section class="auth-shell" aria-labelledby="login-title">
            <a
                class="auth-brand"
                href="<?= $escape($baseUrl) ?>/"
                aria-label="Campus Booking home"
            >
                <span class="auth-brand-mark" aria-hidden="true">C</span>
                <span>Campus Booking</span>
            </a>

            <div class="auth-card">
                <p class="auth-eyebrow">Welcome back</p>

                <h1 class="auth-title" id="login-title">
                    Sign in to your account
                </h1>

                <p class="auth-subtitle">
                    Book campus spaces and keep track of your reservations.
                </p>

                <form
                    id="login-form"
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

                        <div
                            id="email-error"
                            class="invalid-feedback"
                        ></div>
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

                        <div
                            id="password-error"
                            class="invalid-feedback"
                        ></div>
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
                    </button>
                </form>
            </div>

            <p class="auth-footer">
                Campus Service Booking System
            </p>
        </section>
    </main>

    <script>
        window.App = window.App || {};
        window.App.Config = window.App.Config || {};
        window.App.Config.baseUrl =
            <?= json_encode($baseUrl, JSON_THROW_ON_ERROR) ?>;
    </script>

    <script
        src="<?= $escape($baseUrl) ?>/assets/js/vendor/jquery-4.0.0.min.js"
    ></script>

    <script src="<?= $escape($baseUrl) ?>/assets/js/app.js"></script>

    <script src="<?= $escape($baseUrl) ?>/assets/js/core/csrf.js"></script>

    <script src="<?= $escape($baseUrl) ?>/assets/js/core/ajax.js"></script>

    <script src="<?= $escape($baseUrl) ?>/assets/js/core/response.js"></script>

    <script
        src="<?= $escape($baseUrl) ?>/assets/js/pages/auth/login.js"
    ></script>
</body>
</html>