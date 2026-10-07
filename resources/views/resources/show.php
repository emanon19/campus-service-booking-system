<?php

declare(strict_types=1);

/**
 * @var mixed $resource
 * @var string|null $listUrl
 * @var string|null $editUrl
 */

$resourceData = [];

if (is_object($resource) && method_exists($resource, 'toArray')) {
    $resourceData = $resource->toArray();
} elseif (is_array($resource)) {
    $resourceData = $resource;
}

$resourceId = $resourceData['id'] ?? null;
$resourceTypeId = $resourceData['resource_type_id'] ?? null;
$locationId = $resourceData['location_id'] ?? null;
$name = $resourceData['name'] ?? '';
$code = $resourceData['code'] ?? '';
$description = $resourceData['description'] ?? null;
$capacity = $resourceData['capacity'] ?? null;
$status = $resourceData['status'] ?? '';
$isActive = (bool) ($resourceData['is_active'] ?? false);
$createdAt = $resourceData['created_at'] ?? null;
$updatedAt = $resourceData['updated_at'] ?? null;

$escape = static function (mixed $value): string {
    return htmlspecialchars(
        (string) $value,
        ENT_QUOTES,
        'UTF-8'
    );
};

$statusLabel = match ($status) {
    'available' => 'Available',
    'maintenance' => 'Maintenance',
    'inactive' => 'Inactive',
    default => ucfirst((string) $status),
};

$statusClass = match ($status) {
    'available' => 'text-bg-success',
    'maintenance' => 'text-bg-warning',
    'inactive' => 'text-bg-secondary',
    default => 'text-bg-secondary',
};
?>

<div
    class="container-fluid py-4"
    id="resource-detail"
    data-resource-id="<?= $escape($resourceId) ?>"
>
    <div
        class="d-flex flex-column flex-md-row justify-content-between align-items-md-center gap-3 mb-4"
    >
        <div>
            <div class="mb-2">
                <a
                    href="<?= $escape($listUrl ?? '#') ?>"
                    class="text-decoration-none"
                >
                    &larr; Back to Resources
                </a>
            </div>

            <h1 class="h3 mb-1">
                <?= $escape($name) ?>
            </h1>

            <p class="text-muted mb-0">
                Resource details and current status.
            </p>
        </div>

        <div class="d-flex flex-wrap gap-2">
            <?php if ($editUrl !== null): ?>
                <a
                    href="<?= $escape($editUrl) ?>"
                    class="btn btn-primary"
                    data-resource-action="edit"
                >
                    Edit Resource
                </a>
            <?php endif; ?>

            <a
                href="<?= $escape($listUrl ?? '#') ?>"
                class="btn btn-outline-secondary"
            >
                Back
            </a>
        </div>
    </div>

    <div
        id="resource-detail-alert"
        class="mb-3"
        role="alert"
        aria-live="polite"
    ></div>

    <div class="row g-4">
        <div class="col-12 col-xl-8">
            <div class="card shadow-sm h-100">
                <div class="card-header">
                    <h2 class="h5 mb-0">Resource Information</h2>
                </div>

                <div class="card-body">
                    <dl class="row mb-0">
                        <dt class="col-sm-4 mb-2">Code</dt>
                        <dd class="col-sm-8 mb-3">
                            <?= $escape($code) ?>
                        </dd>

                        <dt class="col-sm-4 mb-2">Name</dt>
                        <dd class="col-sm-8 mb-3">
                            <?= $escape($name) ?>
                        </dd>

                        <dt class="col-sm-4 mb-2">Resource Type</dt>
                        <dd class="col-sm-8 mb-3">
                            <?= $resourceTypeId !== null
                                ? $escape($resourceTypeId)
                                : '—' ?>
                        </dd>

                        <dt class="col-sm-4 mb-2">Location</dt>
                        <dd class="col-sm-8 mb-3">
                            <?= $locationId !== null
                                ? $escape($locationId)
                                : '—' ?>
                        </dd>

                        <dt class="col-sm-4 mb-2">Capacity</dt>
                        <dd class="col-sm-8 mb-3">
                            <?= $capacity !== null
                                ? $escape($capacity)
                                : '—' ?>
                        </dd>

                        <dt class="col-sm-4 mb-2">Description</dt>
                        <dd class="col-sm-8 mb-0">
                            <?php if (
                                $description !== null &&
                                trim((string) $description) !== ''
                            ): ?>
                                <?= nl2br($escape($description)) ?>
                            <?php else: ?>
                                <span class="text-muted">
                                    No description provided.
                                </span>
                            <?php endif; ?>
                        </dd>
                    </dl>
                </div>
            </div>
        </div>

        <div class="col-12 col-xl-4">
            <div class="card shadow-sm mb-4">
                <div class="card-header">
                    <h2 class="h5 mb-0">Status</h2>
                </div>

                <div class="card-body">
                    <div class="mb-3">
                        <span class="badge <?= $escape($statusClass) ?>">
                            <?= $escape($statusLabel) ?>
                        </span>
                    </div>

                    <div>
                        <strong>Active:</strong>
                        <?php if ($isActive): ?>
                            <span class="text-success">Yes</span>
                        <?php else: ?>
                            <span class="text-muted">No</span>
                        <?php endif; ?>
                    </div>
                </div>
            </div>

            <div class="card shadow-sm">
                <div class="card-header">
                    <h2 class="h5 mb-0">Record Information</h2>
                </div>

                <div class="card-body">
                    <dl class="row mb-0">
                        <dt class="col-5">ID</dt>
                        <dd class="col-7">
                            <?= $resourceId !== null
                                ? $escape($resourceId)
                                : '—' ?>
                        </dd>

                        <dt class="col-5">Created</dt>
                        <dd class="col-7">
                            <?= $createdAt !== null
                                ? $escape($createdAt)
                                : '—' ?>
                        </dd>

                        <dt class="col-5">Updated</dt>
                        <dd class="col-7 mb-0">
                            <?= $updatedAt !== null
                                ? $escape($updatedAt)
                                : '—' ?>
                        </dd>
                    </dl>
                </div>
            </div>
        </div>
    </div>
</div>