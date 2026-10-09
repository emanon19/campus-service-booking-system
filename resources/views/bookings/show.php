
<?php

declare(strict_types=1);

$baseUrl = rtrim((string) ($baseUrl ?? ''), '/');
$bookingId = filter_var(
    $bookingId ?? ($_GET['id'] ?? null),
    FILTER_VALIDATE_INT,
    ['options' => ['min_range' => 1]]
);

$escape = static fn (mixed $value): string => htmlspecialchars(
    (string) $value,
    ENT_QUOTES | ENT_SUBSTITUTE,
    'UTF-8'
);
?>

<section
    id="bookingDetailPage"
    class="container py-4"
    data-base-url="<?= $escape($baseUrl) ?>"
    data-api-url="<?= $escape($baseUrl . '/api/bookings') ?>"
    data-booking-id="<?= $escape($bookingId ?: '') ?>"
>
    <div class="d-flex flex-wrap align-items-center justify-content-between gap-3 mb-4">
        <div>
            <h1 class="h3 mb-1">Booking details</h1>
            <p class="text-muted mb-0" id="booking-detail-subtitle">
                View booking, resource, time, and approval information.
            </p>
        </div>
        <a class="btn btn-outline-secondary" href="<?= $escape($baseUrl . '/bookings') ?>">
            Back to my bookings
        </a>
    </div>

    <div id="booking-detail-feedback" class="alert" role="status" hidden></div>

    <div id="booking-detail-loading" class="text-center py-5">
        <div class="spinner-border" role="status">
            <span class="visually-hidden">Loading...</span>
        </div>
        <p class="text-muted mt-3 mb-0">Loading booking details...</p>
    </div>

    <div id="booking-detail-content" hidden>
        <div class="card mb-4">
            <div class="card-header">
                <h2 class="h5 mb-0">Booking information</h2>
            </div>
            <div class="card-body">
                <dl class="row mb-0" id="booking-detail-information"></dl>
            </div>
        </div>

        <div class="card mb-4">
            <div class="card-header">
                <h2 class="h5 mb-0">Resource information</h2>
            </div>
            <div class="card-body">
                <dl class="row mb-0" id="booking-detail-resource"></dl>
            </div>
        </div>

        <div class="card mb-4">
            <div class="card-header">
                <h2 class="h5 mb-0">Time information</h2>
            </div>
            <div class="card-body">
                <dl class="row mb-0" id="booking-detail-time"></dl>
            </div>
        </div>

        <div class="card mb-4">
            <div class="card-header">
                <h2 class="h5 mb-0">Approval information</h2>
            </div>
            <div class="card-body">
                <dl class="row mb-0" id="booking-detail-approval"></dl>
                <div id="booking-detail-approval-history" class="mt-3"></div>
            </div>
        </div>

        <div class="card mb-4">
            <div class="card-header">
                <h2 class="h5 mb-0">Available actions</h2>
            </div>
            <div class="card-body">
                <div id="booking-detail-actions" class="d-flex flex-wrap gap-2"></div>
                <p class="small text-muted mt-3 mb-0" id="booking-detail-action-note"></p>
            </div>
        </div>
    </div>
</section>