'use strict';

(function () {
var page = document.getElementById('rolesPage');

if (!page) {
    return;
}

var baseUrl = page.dataset.baseUrl || '';
var body = document.getElementById('roleTableBody');
var loading = document.getElementById('roleLoading');
var container = document.getElementById('roleTableContainer');
var empty = document.getElementById('roleEmpty');
var alert = document.getElementById('roleAlert');
var search = document.getElementById('roleSearch');
var refresh = document.getElementById('roleRefresh');
var allRoles = [];

function showAlert(message) {
    alert.textContent = '';

    if (!message) {
        return;
    }

    var element = document.createElement('div');
    element.className = 'alert alert-danger';
    element.setAttribute('role', 'alert');
    element.textContent = message;
    alert.appendChild(element);
}

function createCell(value) {
    var cell = document.createElement('td');
    cell.textContent = value === null || value === undefined || value === ''
        ? '—'
        : String(value);
    return cell;
}

function render() {
    var query = search.value.trim().toLowerCase();

    var roles = allRoles.filter(function (role) {
        return [
            role.name || role.role_name || '',
            role.description || ''
        ].join(' ').toLowerCase().includes(query);
    });

    body.textContent = '';

    roles.forEach(function (role) {
        var row = document.createElement('tr');
        row.appendChild(createCell(role.id));
        row.appendChild(createCell(role.name || role.role_name));
        row.appendChild(createCell(role.description));
        body.appendChild(row);
    });

    container.classList.toggle('d-none', roles.length === 0);
    empty.classList.toggle('d-none', roles.length !== 0);
}

function load() {
    loading.classList.remove('d-none');
    container.classList.add('d-none');
    empty.classList.add('d-none');

    fetch(baseUrl + '/api/roles', {
        method: 'GET',
        credentials: 'same-origin',
        headers: { Accept: 'application/json' }
    })
        .then(function (response) {
            return response.text().then(function (text) {
                var result;

                try {
                    result = text ? JSON.parse(text) : {};
                } catch (error) {
                    throw new Error('The server returned an invalid response.');
                }

                if (!response.ok || result.success === false) {
                    throw new Error(
                        result.error && result.error.message
                            ? result.error.message
                            : result.message || 'Unable to load roles.'
                    );
                }

                return result;
            });
        })
        .then(function (response) {
            var data = response.data;

            allRoles = Array.isArray(data)
                ? data
                : data && Array.isArray(data.items)
                    ? data.items
                    : data && Array.isArray(data.roles)
                        ? data.roles
                        : [];

            showAlert('');
            render();
        })
        .catch(function (error) {
            showAlert(error.message);
        })
        .finally(function () {
            loading.classList.add('d-none');
        });
}

search.addEventListener('input', render);
refresh.addEventListener('click', load);

load();

})();
