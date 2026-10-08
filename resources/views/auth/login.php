<?php

declare(strict_types=1);

use App\Core\Csrf;

/** @var string $title */
/** @var string $baseUrl */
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
        name="csrf-token"
        content="<?= htmlspecialchars(
            Csrf::token(),
            ENT_QUOTES,
            'UTF-8'
        ) ?>"
    >

    <title>
        <?= htmlspecialchars(
            $title,
            ENT_QUOTES,
            'UTF-8'
        ) ?>
        - Campus Booking
    </title>

    <link
        rel="stylesheet"
        href="<?= htmlspecialchars(
            $baseUrl,
            ENT_QUOTES,
            'UTF-8'
        ) ?>/assets/css/app.css"
    >
</head>

<body>
    <main class="container py-5">
        <div class="row justify-content-center">
            <div class="col-12 col-md-6 col-lg-4">
                <div class="card shadow-sm">
                    <div class="card-body p-4">
                        <div class="text-center mb-4">
                            <h1 class="h3 mb-2">
                                Campus Booking
                            </h1>

                            <p class="text-muted mb-0">
                                Sign in to your account
                            </p>
                        </div>

                        <form
                            id="login-form"
                            method="post"
                            action="<?= htmlspecialchars(
                                $baseUrl,
                                ENT_QUOTES,
                                'UTF-8'
                            ) ?>/api/auth/login"
                            novalidate
                        >
                            <div class="mb-3">
                                <label
                                    for="email"
                                    class="form-label"
                                >
                                    Email
                                </label>

                                <input
                                    type="email"
                                    id="email"
                                    name="email"
                                    class="form-control"
                                    autocomplete="email"
                                    required
                                >

                                <div
                                    id="email-error"
                                    class="invalid-feedback"
                                ></div>
                            </div>

                            <div class="mb-3">
                                <label
                                    for="password"
                                    class="form-label"
                                >
                                    Password
                                </label>

                                <input
                                    type="password"
                                    id="password"
                                    name="password"
                                    class="form-control"
                                    autocomplete="current-password"
                                    required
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
                            ></div>

                            <button
                                type="submit"
                                id="login-submit"
                                class="btn btn-primary w-100"
                            >
                                Sign in
                            </button>
                        </form>
                    </div>
                </div>
            </div>
        </div>
    </main>

    <script
        src="<?= htmlspecialchars(
            $baseUrl,
            ENT_QUOTES,
            'UTF-8'
        ) ?>/assets/js/vendor/jquery-4.0.0.min.js"
    ></script>

    <script
        src="<?= htmlspecialchars(
            $baseUrl,
            ENT_QUOTES,
            'UTF-8'
        ) ?>/assets/js/app.js"
    ></script>

    <script
        src="<?= htmlspecialchars(
            $baseUrl,
            ENT_QUOTES,
            'UTF-8'
        ) ?>/assets/js/core/csrf.js"
    ></script>

    <script
        src="<?= htmlspecialchars(
            $baseUrl,
            ENT_QUOTES,
            'UTF-8'
        ) ?>/assets/js/core/ajax.js"
    ></script>

    <script
        src="<?= htmlspecialchars(
            $baseUrl,
            ENT_QUOTES,
            'UTF-8'
        ) ?>/assets/js/core/response.js"
    ></script>

    <script
        src="<?= htmlspecialchars(
            $baseUrl,
            ENT_QUOTES,
            'UTF-8'
        ) ?>/assets/js/pages/auth/login.js"
    ></script>

    <script>
        window.App = window.App || {};
        window.App.Config = window.App.Config || {};

        window.App.Config.baseUrl =
            <?= json_encode($baseUrl, JSON_THROW_ON_ERROR) ?>;
    </script>
</body>
</html>