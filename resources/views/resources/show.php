<?php

declare(strict_types=1);
?>

<div
    class="container-fluid py-4"
    id="resourceShowPage"
    data-resource-id="<?= htmlspecialchars(
        (string) ($resourceId ?? ''),
        ENT_QUOTES,
        'UTF-8'
    ) ?>"
    data-api-url="<?= htmlspecialchars(
        $baseUrl . '/api/resources',
        ENT_QUOTES,
        'UTF-8'
    ) ?>"
    data-page-url="<?= htmlspecialchars(
        $baseUrl . '/resources',
        ENT_QUOTES,
        'UTF-8'
    ) ?>"
>
    <div
        class="d-flex flex-column flex-md-row justify-content-between align-items-md-center gap-3 mb-4"
    >
        <div>
            <div class="mb-2">
                <a
                    href="<?= htmlspecialchars(
                        $baseUrl . '/resources',
                        ENT_QUOTES,
                        'UTF-8'
                    ) ?>"
                    class="text-decoration-none"
                >
                    &larr; Back to Resources
                </a>
            </div>

            <h1 class="h3 mb-1">
                Resource Details
            </h1>

            <p class="text-muted mb-0">
                Resource details and current status.
            </p>
        </div>

        <div class="d-flex flex-wrap gap-2">
            <button
                type="button"
                class="btn btn-success"
                data-resource-action="activate"
                id="resource-activate-button"
                hidden
            >
                Activate
            </button>

            <button
                type="button"
                class="btn btn-warning"
                data-resource-action="deactivate"
                id="resource-deactivate-button"
            >
                Deactivate
            </button>

            <button
                type="button"
                class="btn btn-danger"
                data-resource-action="delete"
                id="resource-delete-button"
            >
                Delete
            </button>
        </div>
    </div>

    <div
        id="resource-show-alert"
        class="mb-3"
        role="alert"
        aria-live="polite"
    ></div>

    <div class="row g-4">
        <div class="col-12 col-xl-8">
            <div class="card shadow-sm h-100">
                <div class="card-header">
                    <h2 class="h5 mb-0">
                        Resource Information
                    </h2>
                </div>

                <div class="card-body">
                    <dl class="row mb-0">
                        <dt class="col-sm-4 mb-2">
                            Code
                        </dt>

                        <dd class="col-sm-8 mb-3">
                            <span
                                id="resource-code"
                                data-resource-loading
                            >
                                Loading...
                            </span>
                        </dd>

                        <dt class="col-sm-4 mb-2">
                            Name
                        </dt>

                        <dd class="col-sm-8 mb-3">
                            <span
                                id="resource-name"
                                data-resource-loading
                            >
                                Loading...
                            </span>
                        </dd>

                        <dt class="col-sm-4 mb-2">
                            Resource Type
                        </dt>

                        <dd class="col-sm-8 mb-3">
                            <span
                                id="resource-type"
                                data-resource-loading
                            >
                                Loading...
                            </span>
                        </dd>

                        <dt class="col-sm-4 mb-2">
                            Location
                        </dt>

                        <dd class="col-sm-8 mb-3">
                            <span
                                id="resource-location"
                                data-resource-loading
                            >
                                Loading...
                            </span>
                        </dd>

                        <dt class="col-sm-4 mb-2">
                            Capacity
                        </dt>

                        <dd class="col-sm-8 mb-3">
                            <span
                                id="resource-capacity"
                                data-resource-loading
                            >
                                Loading...
                            </span>
                        </dd>

                        <dt class="col-sm-4 mb-2">
                            Description
                        </dt>

                        <dd class="col-sm-8 mb-0">
                            <span
                                id="resource-description"
                                data-resource-loading
                            >
                                Loading...
                            </span>
                        </dd>
                    </dl>
                </div>
            </div>
        </div>

        <div class="col-12 col-xl-4">
            <div class="card shadow-sm mb-4">
                <div class="card-header">
                    <h2 class="h5 mb-0">
                        Status
                    </h2>
                </div>

                <div class="card-body">
                    <dl class="row mb-0">
                        <dt class="col-5">
                            Status
                        </dt>

                        <dd class="col-7">
                            <span
                                id="resource-status"
                                data-resource-loading
                            >
                                Loading...
                            </span>
                        </dd>

                        <dt class="col-5">
                            Active
                        </dt>

                        <dd class="col-7 mb-0">
                            <span
                                id="resource-active"
                                data-resource-loading
                            >
                                Loading...
                            </span>
                        </dd>
                    </dl>
                </div>
            </div>

            <div class="card shadow-sm">
                <div class="card-header">
                    <h2 class="h5 mb-0">
                        Record Information
                    </h2>
                </div>

                <div class="card-body">
                    <dl class="row mb-0">
                        <dt class="col-5">
                            ID
                        </dt>

                        <dd class="col-7">
                            <span
                                id="resource-id"
                                data-resource-loading
                            >
                                Loading...
                            </span>
                        </dd>

                        <dt class="col-5">
                            Created
                        </dt>

                        <dd class="col-7">
                            <span
                                id="resource-created-at"
                                data-resource-loading
                            >
                                Loading...
                            </span>
                        </dd>

                        <dt class="col-5">
                            Updated
                        </dt>

                        <dd class="col-7 mb-0">
                            <span
                                id="resource-updated-at"
                                data-resource-loading
                            >
                                Loading...
                            </span>
                        </dd>
                    </dl>
                </div>
            </div>
        </div>
    </div>
</div>