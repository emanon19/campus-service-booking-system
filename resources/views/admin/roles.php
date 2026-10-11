<section
    id="rolesPage"
    class="container-fluid py-4"
    data-base-url="<?= htmlspecialchars($baseUrl ?? '', ENT_QUOTES, 'UTF-8') ?>"
>
    <div class="d-flex flex-wrap justify-content-between align-items-center gap-3 mb-4">
        <div>
            <h1 class="h3 mb-1">Role Management</h1>
            <p class="text-body-secondary mb-0">Review roles currently available in the system.</p>
        </div>
        <button type="button" class="btn btn-outline-secondary" id="roleRefresh">
            Refresh
        </button>
    </div>

<div id="roleAlert" class="mb-3" role="status" aria-live="polite"></div>

<div class="card">
    <div class="card-body">
        <div class="mb-3">
            <label for="roleSearch" class="form-label">Search roles</label>
            <input
                id="roleSearch"
                class="form-control"
                type="search"
                placeholder="Filter by role name"
            >
        </div>

        <div id="roleLoading" class="py-4 text-center d-none" role="status">
            Loading roles…
        </div>

        <div id="roleTableContainer" class="table-responsive">
            <table class="table table-hover align-middle">
                <thead>
                    <tr>
                        <th scope="col">ID</th>
                        <th scope="col">Role</th>
                        <th scope="col">Description</th>
                    </tr>
                </thead>
                <tbody id="roleTableBody"></tbody>
            </table>
        </div>

        <p id="roleEmpty" class="text-body-secondary text-center py-4 d-none">
            No roles found.
        </p>
    </div>
</div>

</section>
