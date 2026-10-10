<?php

declare(strict_types=1);

$baseUrl = rtrim((string) ($baseUrl ?? ''), '/');
$apiUrl = (string) ($apiUrl ?? ($baseUrl . '/api/approvals'));
$pageUrl = (string) ($pageUrl ?? ($baseUrl . '/approvals'));
?>

<section
    id="approvals-page"
    class="container py-4"
    data-api-url="<?= htmlspecialchars($apiUrl, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?>"
    data-page-url="<?= htmlspecialchars($pageUrl, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?>"
>
    <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-4">
        <div>
            <h1 class="h3 mb-1">Booking approvals</h1>
            <p class="text-body-secondary mb-0">
                Review pending bookings and record your decision.
            </p>
        </div>

        <button
            type="button"
            id="approvals-refresh"
            class="btn btn-outline-secondary"
        >
            Refresh
        </button>
    </div>

    <div
        id="approvals-alert"
        class="alert"
        role="alert"
        aria-live="polite"
        hidden
    ></div>

    <div
        id="approvals-loading"
        class="text-body-secondary py-3"
        role="status"
    >
        Loading pending approvals…
    </div>

    <div
        id="approvals-empty"
        class="alert alert-light border"
        hidden
    >
        There are no pending approvals.
    </div>

    <div
        id="approvals-table"
        class="table-responsive"
        hidden
    >
        <table class="table table-hover align-middle">
            <thead>
                <tr>
                    <th scope="col">Booking</th>
                    <th scope="col">Requester</th>
                    <th scope="col">Resource</th>
                    <th scope="col">Date and time</th>
                    <th scope="col">Purpose</th>
                    <th scope="col">Actions</th>
                </tr>
            </thead>
            <tbody id="approvals-table-body"></tbody>
        </table>
    </div>
</section>