'use strict';

(function () {
    var page = document.getElementById('usersPage');

    if (!page) {
        return;
    }

    var baseUrl = (page.dataset.baseUrl || '').replace(/\/$/, '');
    var csrfToken = page.dataset.csrfToken || '';

    var body = document.getElementById('userTableBody');
    var loading = document.getElementById('userLoading');
    var container = document.getElementById('userTableContainer');
    var empty = document.getElementById('userEmpty');
    var alert = document.getElementById('userAlert');
    var search = document.getElementById('userSearch');
    var status = document.getElementById('userStatus');
    var refresh = document.getElementById('userRefresh');

    var createToggle = document.getElementById('userCreateToggle');
    var createPanel = document.getElementById('userCreatePanel');
    var createForm = document.getElementById('userCreateForm');
    var createCancel = document.getElementById('userCreateCancel');
    var createSubmit = document.getElementById('userCreateSubmit');

    var allUsers = [];

    function showAlert(message, type) {
        alert.textContent = '';

        if (!message) {
            return;
        }

        var element = document.createElement('div');
        element.className = 'alert alert-' + type + ' mb-0';
        element.setAttribute('role', 'alert');
        element.textContent = message;
        alert.appendChild(element);
    }

    function request(url, options) {
        options = options || {};
        options.credentials = 'same-origin';
        options.headers = Object.assign(
            { Accept: 'application/json' },
            options.headers || {}
        );

        if (options.method && options.method !== 'GET') {
            options.headers['Content-Type'] = 'application/json';
            options.headers['X-CSRF-Token'] = csrfToken;
        }

        return fetch(baseUrl + url, options).then(function (response) {
            return response.text().then(function (text) {
                var result = {};

                try {
                    result = text ? JSON.parse(text) : {};
                } catch (error) {
                    throw new Error('The server returned an invalid response.');
                }

                if (!response.ok || result.success === false) {
                    var message = result.error && result.error.message
                        ? result.error.message
                        : result.message || 'The request failed.';

                    if (
                        result.error &&
                        result.error.details &&
                        typeof result.error.details === 'object'
                    ) {
                        var details = Object.values(result.error.details)
                            .filter(function (value) {
                                return typeof value === 'string';
                            });

                        if (details.length > 0) {
                            message += ' ' + details.join(' ');
                        }
                    }

                    throw new Error(message);
                }

                return result;
            });
        });
    }

    function isActive(user) {
        var value = user.is_active;

        return value === true ||
            value === 1 ||
            value === '1' ||
            value === 't' ||
            value === 'true';
    }

    function createCell(value, className) {
        var cell = document.createElement('td');

        cell.textContent = value === null || value === undefined || value === ''
            ? '—'
            : String(value);

        if (className) {
            cell.className = className;
        }

        return cell;
    }

    function getName(user) {
        var name = [
            user.name,
            [user.first_name, user.last_name].filter(Boolean).join(' ')
        ].find(function (value) {
            return typeof value === 'string' && value.trim() !== '';
        });

        return name || user.full_name || '—';
    }

    function getRoles(user) {
        var roles = Array.isArray(user.roles) ? user.roles : [];

        return roles.map(function (role) {
            return typeof role === 'string'
                ? role
                : role.name || role.role_name || '';
        }).filter(Boolean).join(', ') || '—';
    }

    function createActionButton(label, action, id, className) {
        var button = document.createElement('button');

        button.type = 'button';
        button.className = 'btn btn-sm ' + className;
        button.dataset.action = action;
        button.dataset.id = String(id);
        button.textContent = label;

        return button;
    }

    function render() {
        var query = search.value.trim().toLowerCase();
        var selectedStatus = status.value;

        var users = allUsers.filter(function (user) {
            var searchable = [
                getName(user),
                user.email || '',
                getRoles(user)
            ].join(' ').toLowerCase();

            if (query && !searchable.includes(query)) {
                return false;
            }

            if (
                selectedStatus !== '' &&
                String(isActive(user)) !== selectedStatus
            ) {
                return false;
            }

            return true;
        });

        body.textContent = '';

        users.forEach(function (user) {
            var row = document.createElement('tr');
            var active = isActive(user);

            row.appendChild(createCell(getName(user)));
            row.appendChild(createCell(user.email));
            row.appendChild(createCell(getRoles(user)));

            var statusCell = document.createElement('td');
            var badge = document.createElement('span');

            badge.className = 'badge ' + (
                active ? 'text-bg-success' : 'text-bg-secondary'
            );
            badge.textContent = active ? 'Active' : 'Inactive';

            statusCell.appendChild(badge);
            row.appendChild(statusCell);

            var actions = document.createElement('td');
            actions.className = 'text-end';

            if (user.id !== undefined && user.id !== null) {
                actions.appendChild(
                    createActionButton(
                        active ? 'Deactivate' : 'Activate',
                        active ? 'deactivate' : 'activate',
                        user.id,
                        active ? 'btn-outline-danger' : 'btn-outline-success'
                    )
                );
            }

            row.appendChild(actions);
            body.appendChild(row);
        });

        container.classList.toggle('d-none', users.length === 0);
        empty.classList.toggle('d-none', users.length !== 0);
    }

    function load(preserveAlert) {
        loading.classList.remove('d-none');
        container.classList.add('d-none');
        empty.classList.add('d-none');
        refresh.disabled = true;

        return request('/api/users')
            .then(function (response) {
                var data = response.data;

                allUsers = Array.isArray(data)
                    ? data
                    : data && Array.isArray(data.items)
                        ? data.items
                        : data && Array.isArray(data.users)
                            ? data.users
                            : [];

                if (!preserveAlert) {
                    showAlert('', 'info');
                }

                render();
            })
            .catch(function (error) {
                showAlert(error.message, 'danger');
            })
            .finally(function () {
                loading.classList.add('d-none');
                refresh.disabled = false;
            });
    }

    function setCreatePanelVisible(visible) {
        createPanel.classList.toggle('d-none', !visible);
        createToggle.setAttribute('aria-expanded', String(visible));
        createToggle.textContent = visible ? 'Close Form' : '+ Create User';

        if (visible) {
            document.getElementById('userCreateFullName').focus();
        }
    }

    createToggle.addEventListener('click', function () {
        var visible = createPanel.classList.contains('d-none');

        setCreatePanelVisible(visible);

        if (visible) {
            showAlert('', 'info');
        }
    });

    createCancel.addEventListener('click', function () {
        createForm.reset();
        setCreatePanelVisible(false);
        showAlert('', 'info');
    });

    createForm.addEventListener('submit', function (event) {
        event.preventDefault();

        if (!createForm.reportValidity()) {
            return;
        }

        var formData = new FormData(createForm);

        var payload = {
            username: String(formData.get('username') || '').trim(),
            email: String(formData.get('email') || '').trim(),
            full_name: String(formData.get('full_name') || '').trim(),
            phone: String(formData.get('phone') || '').trim() || null,
            password: String(formData.get('password') || ''),
            is_active: document.getElementById('userCreateActive').checked
        };

        createSubmit.disabled = true;
        createSubmit.textContent = 'Creating…';
        showAlert('', 'info');

        request('/api/users', {
            method: 'POST',
            body: JSON.stringify(payload)
        })
            .then(function () {
                createForm.reset();
                setCreatePanelVisible(false);
                showAlert('User created successfully.', 'success');

                return load(true);
            })
            .catch(function (error) {
                showAlert(error.message, 'danger');
            })
            .finally(function () {
                createSubmit.disabled = false;
                createSubmit.textContent = 'Create User';
            });
    });

    body.addEventListener('click', function (event) {
        var button = event.target.closest('button[data-action][data-id]');

        if (!button) {
            return;
        }

        var id = button.dataset.id;
        var action = button.dataset.action;

        if (!/^\d+$/.test(id) || Number(id) < 1) {
            showAlert('Invalid user ID.', 'danger');
            return;
        }

        var verb = action === 'activate' ? 'activate' : 'deactivate';

        if (!window.confirm('Are you sure you want to ' + verb + ' this user?')) {
            return;
        }

        button.disabled = true;

        request('/api/users/' + encodeURIComponent(id) + '/' + verb, {
            method: 'PATCH',
            body: '{}'
        })
            .then(function () {
                showAlert('User status updated.', 'success');
                return load(true);
            })
            .catch(function (error) {
                showAlert(error.message, 'danger');
                button.disabled = false;
            });
    });

    search.addEventListener('input', render);
    status.addEventListener('change', render);
    refresh.addEventListener('click', function () {
        load(false);
    });

    load(false);
})();