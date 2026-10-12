<section
    id="usersPage"
    class="container-fluid py-4"
    data-base-url="<?= htmlspecialchars($baseUrl ?? '', ENT_QUOTES, 'UTF-8') ?>"
    data-csrf-token="<?= htmlspecialchars($csrfToken ?? '', ENT_QUOTES, 'UTF-8') ?>"
>
    <div class="d-flex flex-wrap justify-content-between align-items-center gap-3 mb-4">
        <div>
            <h1 class="h3 mb-1">User Management</h1>
            <p class="text-body-secondary mb-0">
                Create accounts, view assigned roles, and manage user activation.
            </p>
        </div>

        <div class="d-flex gap-2">
            <button
                type="button"
                class="btn btn-primary"
                id="userCreateToggle"
                aria-expanded="false"
                aria-controls="userCreatePanel"
            >
                <span aria-hidden="true">+</span> Create User
            </button>

            <button type="button" class="btn btn-outline-secondary" id="userRefresh">
                Refresh
            </button>
        </div>
    </div>

    <div id="userAlert" class="mb-3" role="status" aria-live="polite"></div>

    <div id="userCreatePanel" class="card mb-4 d-none">
        <div class="card-header bg-body">
            <h2 class="h5 mb-0">Create User Account</h2>
        </div>

        <div class="card-body">
            <form id="userCreateForm">
                <div class="row g-3">
                    <div class="col-md-6">
                        <label for="userCreateFullName" class="form-label">
                            Full name <span class="text-danger">*</span>
                        </label>
                        <input
                            id="userCreateFullName"
                            name="full_name"
                            type="text"
                            class="form-control"
                            maxlength="255"
                            autocomplete="name"
                            required
                        >
                    </div>

                    <div class="col-md-6">
                        <label for="userCreateUsername" class="form-label">
                            Username <span class="text-danger">*</span>
                        </label>
                        <input
                            id="userCreateUsername"
                            name="username"
                            type="text"
                            class="form-control"
                            minlength="3"
                            maxlength="255"
                            pattern="[a-zA-Z0-9_.-]+"
                            autocomplete="username"
                            required
                        >
                        <div class="form-text">
                            At least 3 characters; letters, numbers, dots, underscores, and hyphens.
                        </div>
                    </div>

                    <div class="col-md-6">
                        <label for="userCreateEmail" class="form-label">
                            Email address <span class="text-danger">*</span>
                        </label>
                        <input
                            id="userCreateEmail"
                            name="email"
                            type="email"
                            class="form-control"
                            maxlength="254"
                            autocomplete="email"
                            required
                        >
                    </div>

                    <div class="col-md-6">
                        <label for="userCreatePhone" class="form-label">Phone</label>
                        <input
                            id="userCreatePhone"
                            name="phone"
                            type="tel"
                            class="form-control"
                            maxlength="30"
                            autocomplete="tel"
                        >
                    </div>

                    <div class="col-md-6">
                        <label for="userCreatePassword" class="form-label">
                            Initial password <span class="text-danger">*</span>
                        </label>
                        <input
                            id="userCreatePassword"
                            name="password"
                            type="password"
                            class="form-control"
                            minlength="8"
                            autocomplete="new-password"
                            required
                        >
                        <div class="form-text">Must contain at least 8 characters.</div>
                    </div>

                    <div class="col-md-6 d-flex align-items-center">
                        <div class="form-check mt-md-3">
                            <input
                                id="userCreateActive"
                                name="is_active"
                                type="checkbox"
                                class="form-check-input"
                                checked
                            >
                            <label for="userCreateActive" class="form-check-label">
                                Activate account immediately
                            </label>
                        </div>
                    </div>
                </div>

                <div class="d-flex flex-wrap justify-content-end gap-2 mt-4">
                    <button
                        type="button"
                        class="btn btn-outline-secondary"
                        id="userCreateCancel"
                    >
                        Cancel
                    </button>
                    <button type="submit" class="btn btn-primary" id="userCreateSubmit">
                        Create User
                    </button>
                </div>
            </form>
        </div>
    </div>

    <div class="card">
        <div class="card-body">
            <div class="row g-3 mb-3">
                <div class="col-md-6">
                    <label for="userSearch" class="form-label">Search</label>
                    <input
                        id="userSearch"
                        class="form-control"
                        type="search"
                        placeholder="Search by name, email, or role"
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