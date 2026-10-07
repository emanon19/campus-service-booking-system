<?php

declare(strict_types=1);
?>

<div class="container-fluid py-4">
    <div class="d-flex flex-column flex-md-row justify-content-between align-items-md-center gap-3 mb-4">
        <div>
            <h1 class="h3 mb-1">Resources</h1>
            <p class="text-muted mb-0">
                Manage campus resources available for booking.
            </p>
        </div>

        <a
            href="<?= htmlspecialchars(
                $createUrl ?? '#',
                ENT_QUOTES,
                'UTF-8'
            ) ?>"
            class="btn btn-primary"
            data-resource-action="create"
        >
            Add Resource
        </a>
    </div>

    <div
        id="resource-list-alert"
        class="mb-3"
        role="alert"
        aria-live="polite"
    ></div>

    <div class="card shadow-sm">
        <div class="card-body p-0">
            <div class="table-responsive">
                <table
                    class="table table-hover align-middle mb-0"
                    id="resource-table"
                >
                    <thead>
                        <tr>
                            <th scope="col">Code</th>
                            <th scope="col">Name</th>
                            <th scope="col">Type</th>
                            <th scope="col">Location</th>
                            <th scope="col">Capacity</th>
                            <th scope="col">Status</th>
                            <th scope="col">Active</th>
                            <th
                                scope="col"
                                class="text-end"
                            >
                                Actions
                            </th>
                        </tr>
                    </thead>

                    <tbody id="resource-table-body">
                        <tr data-resource-state="loading">
                            <td
                                colspan="8"
                                class="text-center py-5 text-muted"
                            >
                                Loading resources...
                            </td>
                        </tr>
                    </tbody>
                </table>
            </div>
        </div>
    </div>

    <div
        id="resource-pagination"
        class="mt-3"
        aria-label="Resource pagination"
    ></div>
</div>