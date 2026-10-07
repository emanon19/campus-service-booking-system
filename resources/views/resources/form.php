<?php

declare(strict_types=1);

$resource = $resource ?? null;
$isEdit = $resource !== null;

$resourceId = $resourceId ?? (
    is_object($resource) && method_exists($resource, 'getId')
        ? $resource->getId()
        : null
);

$value = static function (
    string $key,
    mixed $default = ''
) use ($resource): mixed {
    if (is_array($resource)) {
        return $resource[$key] ?? $default;
    }

    if (!is_object($resource)) {
        return $default;
    }

    $method = 'get' . str_replace(
        ' ',
        '',
        ucwords(str_replace('_', ' ', $key))
    );

    if (method_exists($resource, $method)) {
        return $resource->{$method}();
    }

    if ($key === 'is_active' && method_exists($resource, 'isActive')) {
        return $resource->isActive();
    }

    return $default;
};

$resourceTypeId = $value('resource_type_id');
$locationId = $value('location_id');
$name = $value('name');
$code = $value('code');
$description = $value('description');
$capacity = $value('capacity');
$status = $value('status', 'available');
$isActive = (bool) $value('is_active', true);

$resourceTypes = $resourceTypes ?? [];
$locations = $locations ?? [];

$formTitle = $isEdit
    ? 'Edit Resource'
    : 'Add Resource';

$formDescription = $isEdit
    ? 'Update the resource information and availability status.'
    : 'Create a new campus resource available for booking.';
?>

<div class="container-fluid py-4">
    <div class="d-flex flex-column flex-md-row justify-content-between align-items-md-center gap-3 mb-4">
        <div>
            <h1 class="h3 mb-1">
                <?= htmlspecialchars(
                    $formTitle,
                    ENT_QUOTES,
                    'UTF-8'
                ) ?>
            </h1>

            <p class="text-muted mb-0">
                <?= htmlspecialchars(
                    $formDescription,
                    ENT_QUOTES,
                    'UTF-8'
                ) ?>
            </p>
        </div>

        <a
            href="<?= htmlspecialchars(
                $listUrl ?? '#',
                ENT_QUOTES,
                'UTF-8'
            ) ?>"
            class="btn btn-outline-secondary"
        >
            Back to Resources
        </a>
    </div>

    <div
        id="resource-form-alert"
        class="mb-3"
        role="alert"
        aria-live="polite"
    ></div>

    <div class="card shadow-sm">
        <div class="card-body">
            <form
                id="resource-form"
                method="post"
                novalidate
                data-resource-form="true"
                data-resource-id="<?= $resourceId !== null
                    ? htmlspecialchars(
                        (string) $resourceId,
                        ENT_QUOTES,
                        'UTF-8'
                    )
                    : '' ?>"
                data-mode="<?= $isEdit ? 'edit' : 'create' ?>"
            >
                <div class="row g-3">
                    <div class="col-md-6">
                        <label
                            for="resource-code"
                            class="form-label"
                        >
                            Code
                            <span class="text-danger">*</span>
                        </label>

                        <input
                            type="text"
                            class="form-control"
                            id="resource-code"
                            name="code"
                            value="<?= htmlspecialchars(
                                (string) $code,
                                ENT_QUOTES,
                                'UTF-8'
                            ) ?>"
                            maxlength="50"
                            required
                            autocomplete="off"
                        >

                        <div
                            class="invalid-feedback"
                            data-error-for="code"
                        ></div>
                    </div>

                    <div class="col-md-6">
                        <label
                            for="resource-name"
                            class="form-label"
                        >
                            Name
                            <span class="text-danger">*</span>
                        </label>

                        <input
                            type="text"
                            class="form-control"
                            id="resource-name"
                            name="name"
                            value="<?= htmlspecialchars(
                                (string) $name,
                                ENT_QUOTES,
                                'UTF-8'
                            ) ?>"
                            maxlength="150"
                            required
                            autocomplete="off"
                        >

                        <div
                            class="invalid-feedback"
                            data-error-for="name"
                        ></div>
                    </div>

                    <div class="col-md-6">
                        <label
                            for="resource-type-id"
                            class="form-label"
                        >
                            Resource Type
                            <span class="text-danger">*</span>
                        </label>

                        <select
                            class="form-select"
                            id="resource-type-id"
                            name="resource_type_id"
                            required
                        >
                            <option value="">
                                Select resource type
                            </option>

                            <?php foreach ($resourceTypes as $resourceType): ?>
                                <?php
                                $typeId = is_array($resourceType)
                                    ? ($resourceType['id'] ?? null)
                                    : (
                                        method_exists(
                                            $resourceType,
                                            'getId'
                                        )
                                            ? $resourceType->getId()
                                            : null
                                    );

                                $typeName = is_array($resourceType)
                                    ? ($resourceType['name'] ?? '')
                                    : (
                                        method_exists(
                                            $resourceType,
                                            'getName'
                                        )
                                            ? $resourceType->getName()
                                            : ''
                                    );
                                ?>

                                <?php if ($typeId !== null): ?>
                                    <option
                                        value="<?= htmlspecialchars(
                                            (string) $typeId,
                                            ENT_QUOTES,
                                            'UTF-8'
                                        ) ?>"
                                        <?= (string) $resourceTypeId === (string) $typeId
                                            ? 'selected'
                                            : '' ?>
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

                        <div
                            class="invalid-feedback"
                            data-error-for="resource_type_id"
                        ></div>
                    </div>

                    <div class="col-md-6">
                        <label
                            for="resource-location-id"
                            class="form-label"
                        >
                            Location
                            <span class="text-danger">*</span>
                        </label>

                        <select
                            class="form-select"
                            id="resource-location-id"
                            name="location_id"
                            required
                        >
                            <option value="">
                                Select location
                            </option>

                            <?php foreach ($locations as $location): ?>
                                <?php
                                $locationValue = is_array($location)
                                    ? ($location['id'] ?? null)
                                    : (
                                        method_exists(
                                            $location,
                                            'getId'
                                        )
                                            ? $location->getId()
                                            : null
                                    );

                                $locationName = is_array($location)
                                    ? ($location['name'] ?? '')
                                    : (
                                        method_exists(
                                            $location,
                                            'getName'
                                        )
                                            ? $location->getName()
                                            : ''
                                    );
                                ?>

                                <?php if ($locationValue !== null): ?>
                                    <option
                                        value="<?= htmlspecialchars(
                                            (string) $locationValue,
                                            ENT_QUOTES,
                                            'UTF-8'
                                        ) ?>"
                                        <?= (string) $locationId === (string) $locationValue
                                            ? 'selected'
                                            : '' ?>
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

                        <div
                            class="invalid-feedback"
                            data-error-for="location_id"
                        ></div>
                    </div>

                    <div class="col-md-6">
                        <label
                            for="resource-capacity"
                            class="form-label"
                        >
                            Capacity
                        </label>

                        <input
                            type="number"
                            class="form-control"
                            id="resource-capacity"
                            name="capacity"
                            value="<?= $capacity !== null
                                ? htmlspecialchars(
                                    (string) $capacity,
                                    ENT_QUOTES,
                                    'UTF-8'
                                )
                                : '' ?>"
                            min="1"
                            step="1"
                        >

                        <div class="form-text">
                            Leave empty if the resource has no fixed capacity.
                        </div>

                        <div
                            class="invalid-feedback"
                            data-error-for="capacity"
                        ></div>
                    </div>

                    <div class="col-md-6">
                        <label
                            for="resource-status"
                            class="form-label"
                        >
                            Status
                            <span class="text-danger">*</span>
                        </label>

                        <select
                            class="form-select"
                            id="resource-status"
                            name="status"
                            required
                        >
                            <option
                                value="available"
                                <?= $status === 'available'
                                    ? 'selected'
                                    : '' ?>
                            >
                                Available
                            </option>

                            <option
                                value="maintenance"
                                <?= $status === 'maintenance'
                                    ? 'selected'
                                    : '' ?>
                            >
                                Maintenance
                            </option>

                            <option
                                value="inactive"
                                <?= $status === 'inactive'
                                    ? 'selected'
                                    : '' ?>
                            >
                                Inactive
                            </option>
                        </select>

                        <div
                            class="invalid-feedback"
                            data-error-for="status"
                        ></div>
                    </div>

                    <div class="col-12">
                        <label
                            for="resource-description"
                            class="form-label"
                        >
                            Description
                        </label>

                        <textarea
                            class="form-control"
                            id="resource-description"
                            name="description"
                            rows="4"
                        ><?= htmlspecialchars(
                            (string) $description,
                            ENT_QUOTES,
                            'UTF-8'
                        ) ?></textarea>

                        <div
                            class="invalid-feedback"
                            data-error-for="description"
                        ></div>
                    </div>

                    <div class="col-12">
                        <div class="form-check">
                            <input
                                type="checkbox"
                                class="form-check-input"
                                id="resource-is-active"
                                name="is_active"
                                value="1"
                                <?= $isActive ? 'checked' : '' ?>
                            >

                            <label
                                class="form-check-label"
                                for="resource-is-active"
                            >
                                Active
                            </label>
                        </div>
                    </div>
                </div>

                <hr class="my-4">

                <div class="d-flex flex-column flex-sm-row justify-content-end gap-2">
                    <a
                        href="<?= htmlspecialchars(
                            $listUrl ?? '#',
                            ENT_QUOTES,
                            'UTF-8'
                        ) ?>"
                        class="btn btn-outline-secondary"
                    >
                        Cancel
                    </a>

                    <button
                        type="submit"
                        class="btn btn-primary"
                        id="resource-submit"
                    >
                        <?= $isEdit
                            ? 'Update Resource'
                            : 'Create Resource' ?>
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>