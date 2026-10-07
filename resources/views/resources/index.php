<?php

declare(strict_types=1);
?>

<div
    class="container-fluid py-4"
    id="resourcesPage"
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

    <div class="card shadow-sm mb-4">
        <div class="card-header">
            <h2 class="h5 mb-0">Search & Filters</h2>
        </div>

        <div class="card-body">
            <form
                id="resource-search-form"
                novalidate
            >
                <div class="row g-3">
                    <div class="col-12 col-lg-4">
                        <label
                            for="resource-search"
                            class="form-label"
                        >
                            Search
                        </label>

                        <input
                            type="search"
                            id="resource-search"
                            name="search"
                            class="form-control"
                            placeholder="Search by name or code"
                            autocomplete="off"
                        >
                    </div>

                    <div class="col-12 col-md-6 col-lg-2">
                        <label
                            for="resource-type-filter"
                            class="form-label"
                        >
                            Resource Type
                        </label>

                        <select
                            id="resource-type-filter"
                            name="resource_type_id"
                            class="form-select"
                        >
                            <option value="">
                                All types
                            </option>

                            <?php foreach (
                                $resourceTypes ?? []
                                as $resourceType
                            ): ?>
                                <?php
                                $typeId = is_object($resourceType)
                                    && method_exists(
                                        $resourceType,
                                        'getId'
                                    )
                                    ? $resourceType->getId()
                                    : ($resourceType['id'] ?? null);

                                $typeName = is_object($resourceType)
                                    && method_exists(
                                        $resourceType,
                                        'getName'
                                    )
                                    ? $resourceType->getName()
                                    : ($resourceType['name'] ?? '');
                                ?>

                                <?php if ($typeId !== null): ?>
                                    <option
                                        value="<?= htmlspecialchars(
                                            (string) $typeId,
                                            ENT_QUOTES,
                                            'UTF-8'
                                        ) ?>"
                                    >
                                        <?= htmlspecialchars(
                                            (string) $typeName,
                                            ENT_QUOTES,
                                            'UTF-8'
                                        ) ?>
                                    </option>
                                <?php endif; ?>
                            <?php endforeach; ?>
                        </select>
                    </div>

                    <div class="col-12 col-md-6 col-lg-2">
                        <label
                            for="resource-location-filter"
                            class="form-label"
                        >
                            Location
                        </label>

                        <select
                            id="resource-location-filter"
                            name="location_id"
                            class="form-select"
                        >
                            <option value="">
                                All locations
                            </option>

                            <?php foreach (
                                $locations ?? []
                                as $location
                            ): ?>
                                <?php
                                $locationId = is_object($location)
                                    && method_exists(
                                        $location,
                                        'getId'
                                    )
                                    ? $location->getId()
                                    : ($location['id'] ?? null);

                                $locationName = is_object($location)
                                    && method_exists(
                                        $location,
                                        'getName'
                                    )
                                    ? $location->getName()
                                    : ($location['name'] ?? '');
                                ?>

                                <?php if ($locationId !== null): ?>
                                    <option
                                        value="<?= htmlspecialchars(
                                            (string) $locationId,
                                            ENT_QUOTES,
                                            'UTF-8'
                                        ) ?>"
                                    >
                                        <?= htmlspecialchars(
                                            (string) $locationName,
                                            ENT_QUOTES,
                                            'UTF-8'
                                        ) ?>
                                    </option>
                                <?php endif; ?>
                            <?php endforeach; ?>
                        </select>
                    </div>

                    <div class="col-12 col-md-6 col-lg-2">
                        <label
                            for="resource-status-filter"
                            class="form-label"
                        >
                            Status
                        </label>

                        <select
                            id="resource-status-filter"
                            name="status"
                            class="form-select"
                        >
                            <option value="">
                                All statuses
                            </option>
                            <option value="available">
                                Available
                            </option>
                            <option value="maintenance">
                                Maintenance
                            </option>
                            <option value="inactive">
                                Inactive
                            </option>
                        </select>
                    </div>

                    <div class="col-12 col-md-6 col-lg-2">
                        <label
                            for="resource-active-filter"
                            class="form-label"
                        >
                            Active
                        </label>

                        <select
                            id="resource-active-filter"
                            name="is_active"
                            class="form-select"
                        >
                            <option value="">
                                All
                            </option>
                            <option value="true">
                                Active only
                            </option>
                            <option value="false">
                                Inactive only
                            </option>
                        </select>
                    </div>
                </div>

                <div class="d-flex flex-wrap gap-2 mt-3">
                    <button
                        type="submit"
                        class="btn btn-primary"
                        id="resource-search-button"
                    >
                        Search
                    </button>

                    <button
                        type="button"
                        class="btn btn-outline-secondary"
                        id="resource-search-reset"
                    >
                        Reset Filters
                    </button>
                </div>
            </form>
        </div>
    </div>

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
                            <th scope="col">Availability</th>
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
                                colspan="9"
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