<section
    id="usersPage"
    class="container-fluid py-4"
    data-base-url="<?= htmlspecialchars($baseUrl ?? '', ENT_QUOTES, 'UTF-8') ?>"
    data-csrf-token="<?= htmlspecialchars($csrfToken ?? '', ENT_QUOTES, 'UTF-8') ?>"
>
    <div class="d-flex flex-wrap justify-content-between align-items-center gap-3 mb-4">
        <div>
            <h1 class="h3 mb-1">User Management</h1>
            <p class="text-body-secondary mb-0">View accounts and manage user activation.</p>
        </div>
        <button type="button" class="btn btn-outline-secondary" id="userRefresh">
            Refresh
        </button>
    </div>

<div id="userAlert" class="mb-3" role="status" aria-live="polite"></div>

<div class="card">
    <div class="card-body">
        <div class="row g-3 mb-3">
            <div class="col-md-6">
                <label for="userSearch" class="form-label">Search</label>
                <input
                    id="userSearch"
                    class="form-control"
                    type="search"
                    placeholder="Search by name or email"
                >
            </div>
            <div class="col-md-3">
                <label for="userStatus" class="form-label">Status</label>
                <select id="userStatus" class="form-select">
                    <option value="">All users</option>
                    <option value="true">Active</option>
                    <option value="false">Inactive</option>
                </select>
            </div>
        </div>

        <div id="userLoading" class="py-4 text-center d-none" role="status">
            Loading users…
        </div>

        <div id="userTableContainer" class="table-responsive">
            <table class="table table-hover align-middle">
                <thead>
                    <tr>
                        <th scope="col">Name</th>
                        <th scope="col">Email</th>
                        <th scope="col">Roles</th>
                        <th scope="col">Status</th>
                        <th scope="col" class="text-end">Actions</th>
                    </tr>
                </thead>
                <tbody id="userTableBody"></tbody>
            </table>
        </div>

        <p id="userEmpty" class="text-body-secondary text-center py-4 d-none">
            No users match your filters.
        </p>
    </div>
</div>

</section>
