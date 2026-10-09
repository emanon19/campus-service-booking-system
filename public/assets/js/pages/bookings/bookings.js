
'use strict';

/**
 * Booking form, availability selection, and AJAX submission.
 */
(function (window, document) {
    window.App = window.App || {};
    window.App.Pages = window.App.Pages || {};
    window.App.Pages.Bookings = window.App.Pages.Bookings || {};

    const state = {
        bookingDate: '',
        resourceId: null,
        resources: [],
        timeSlotId: null,
        timeSlots: [],
        unavailableTimeSlotIds: new Set(),
        resourceLoading: false,
        timeSlotLoading: false,
        availabilityLoading: false,
        submitting: false,
        availabilityStatus: null,
        availabilityRequestId: 0,
        resourceRequestId: 0,
        timeSlotRequestId: 0,
        submissionRequestId: 0
    };

    const elements = {};

    /**
     * Cache booking form elements.
     */
    function cacheElements() {
        elements.page = document.getElementById('bookingsPage');
        elements.form = document.getElementById('booking-form');
        elements.resource = document.getElementById('booking-resource');
        elements.date = document.getElementById('booking-date');
        elements.purpose = document.getElementById('booking-purpose');
        elements.timeSlotId = document.getElementById('booking-time-slot-id');
        elements.timeSlots = document.getElementById('booking-time-slots');
        elements.timeSlotFeedback = document.getElementById('booking-time-slot-feedback');
        elements.availabilityFeedback = document.getElementById('booking-availability-feedback');
        elements.pageFeedback = document.getElementById('bookings-feedback');
        elements.submit = document.getElementById('submit-booking');
    }

    /**
     * Escape untrusted text before inserting it into HTML.
     *
     * @param {string|number|null} value Text to escape.
     * @returns {string} Escaped text.
     */
    function escapeHtml(value) {
        return String(value ?? '')
            .replace(/&/g, '&amp;')
            .replace(/</g, '&lt;')
            .replace(/>/g, '&gt;')
            .replace(/"/g, '&quot;')
            .replace(/'/g, '&#039;');
    }

    /**
     * Validate a date in YYYY-MM-DD format.
     *
     * @param {string} value Date value.
     * @returns {boolean} Whether the date is valid.
     */
    function isValidDate(value) {
        if (
            typeof value !== 'string' ||
            !/^\d{4}-\d{2}-\d{2}$/.test(value)
        ) {
            return false;
        }

        const [year, month, day] = value.split('-').map(Number);
        const date = new Date(Date.UTC(year, month - 1, day));

        return date.getUTCFullYear() === year &&
            date.getUTCMonth() === month - 1 &&
            date.getUTCDate() === day;
    }

    /**
     * Normalize a positive integer ID.
     *
     * @param {number|string} value ID value.
     * @returns {number|null} Normalized ID or null.
     */
    function normalizeId(value) {
        if (value === null || value === undefined || value === '') {
            return null;
        }

        const id = Number(value);

        return Number.isInteger(id) && id > 0 ? id : null;
    }

    /**
     * Normalize the API response envelope.
     *
     * @param {Object} response API response.
     * @returns {Object} Normalized response.
     */
    function normalizeResponse(response) {
        const responseHelper =
            window.App.Core && window.App.Core.Response;

        if (
            responseHelper &&
            typeof responseHelper.normalize === 'function'
        ) {
            return responseHelper.normalize(response);
        }

        return response || {};
    }

    /**
     * Extract data from an API response.
     *
     * @param {Object} response API response.
     * @returns {*} Response data.
     */
    function getResponseData(response) {
        const normalized = normalizeResponse(response);
        const responseHelper =
            window.App.Core && window.App.Core.Response;

        if (
            responseHelper &&
            typeof responseHelper.getData === 'function'
        ) {
            return responseHelper.getData(normalized);
        }

        return normalized.data ?? normalized;
    }

    /**
     * Extract the API error code.
     *
     * @param {*} response API response or jqXHR.
     * @returns {string|null} Error code.
     */
    function getErrorCode(response) {
        const data = response && response.responseJSON
            ? response.responseJSON
            : response;

        return typeof data?.error?.code === 'string'
            ? data.error.code
            : (typeof data?.code === 'string' ? data.code : null);
    }

    /**
     * Extract a useful API error message.
     *
     * @param {*} response API response or jqXHR.
     * @param {string} fallback Fallback message.
     * @returns {string} Error message.
     */
    function getErrorMessage(response, fallback) {
        const responseHelper =
            window.App.Core && window.App.Core.Response;

        if (
            responseHelper &&
            typeof responseHelper.getErrorMessage === 'function'
        ) {
            const message = responseHelper.getErrorMessage(response);

            if (message) {
                return message;
            }
        }

        const data = response && response.responseJSON
            ? response.responseJSON
            : response;

        if (typeof data?.error?.message === 'string') {
            return data.error.message;
        }

        if (typeof data?.message === 'string') {
            return data.message;
        }

        return fallback;
    }

    /**
     * Show feedback on the booking page.
     *
     * @param {string} message Feedback message.
     * @param {string} type Bootstrap alert type.
     */
    function showPageFeedback(message, type) {
        if (!elements.pageFeedback) {
            return;
        }

        elements.pageFeedback.className = 'alert alert-' + type;
        elements.pageFeedback.textContent = message;
    }

    /**
     * Hide page feedback.
     */
    function hidePageFeedback() {
        if (!elements.pageFeedback) {
            return;
        }

        elements.pageFeedback.textContent = '';
        elements.pageFeedback.className = 'alert d-none';
    }

    /**
     * Show availability feedback.
     *
     * @param {string} message Feedback message.
     * @param {string} type Bootstrap alert type.
     */
    function showAvailabilityFeedback(message, type) {
        if (!elements.availabilityFeedback) {
            return;
        }

        elements.availabilityFeedback.className =
            'alert alert-' + type + ' mt-3 mb-0';
        elements.availabilityFeedback.textContent = message;
    }

    /**
     * Hide availability feedback.
     */
    function hideAvailabilityFeedback() {
        if (!elements.availabilityFeedback) {
            return;
        }

        elements.availabilityFeedback.textContent = '';
        elements.availabilityFeedback.className =
            'alert d-none mt-3 mb-0';
    }

    /**
     * Determine whether an API record is active.
     *
     * @param {Object} record API record.
     * @returns {boolean} Whether the record is active.
     */
    function isActive(record) {
        if (!record || typeof record !== 'object') {
            return false;
        }

        if (record.is_active !== undefined) {
            return record.is_active === true ||
                record.is_active === 1 ||
                record.is_active === '1';
        }

        if (record.status !== undefined) {
            return ['active', 'available'].includes(
                String(record.status).toLowerCase()
            );
        }

        return true;
    }

    /**
     * Extract an array from supported API response shapes.
     *
     * @param {*} responseData API data payload.
     * @returns {Array<Object>} Extracted records.
     */
    function getRecordList(responseData) {
        if (Array.isArray(responseData)) {
            return responseData;
        }

        if (responseData && Array.isArray(responseData.items)) {
            return responseData.items;
        }

        if (responseData && Array.isArray(responseData.data)) {
            return responseData.data;
        }

        return [];
    }

    /**
     * Render the resource dropdown.
     *
     * @param {Array<Object>} resources Active resources.
     */
    function renderResources(resources) {
        if (!elements.resource) {
            return;
        }

        const options = resources.map(function (resource) {
            const id = normalizeId(resource.id);
            const name = resource.name || resource.resource_name;

            if (!id || !name) {
                return '';
            }

            const location = resource.location_name
                ? ' — ' + resource.location_name
                : '';

            return '<option value="' + id + '">' +
                escapeHtml(name + location) +
                '</option>';
        }).filter(Boolean);

        elements.resource.innerHTML =
            '<option value="">Select a resource</option>' +
            options.join('');

        if (resources.length === 0) {
            elements.resource.options[0].textContent =
                'No active resources available';
        }

        elements.resource.disabled =
            state.resourceLoading || resources.length === 0;
    }

    /**
     * Load active resources for the booking form.
     *
     * @returns {jqXHR|null} Resource request.
     */
    function loadResources() {
        const api = window.App.Pages.Resources &&
            window.App.Pages.Resources.Resources;

        if (!api || typeof api.list !== 'function') {
            renderResources([]);
            showPageFeedback('Resource service is unavailable.', 'danger');
            return null;
        }

        const requestId = ++state.resourceRequestId;

        state.resourceLoading = true;
        state.resources = [];

        if (elements.resource) {
            elements.resource.disabled = true;
            elements.resource.innerHTML =
                '<option value="">Loading resources...</option>';
        }

        updateSubmitState();

        let request;

        try {
            request = api.list({});
        } catch (error) {
            state.resourceLoading = false;
            renderResources([]);
            showPageFeedback(
                'Unable to load resources. Please refresh the page.',
                'danger'
            );
            updateSubmitState();
            return null;
        }

        request.done(function (response) {
            if (requestId !== state.resourceRequestId) {
                return;
            }

            const records = getRecordList(getResponseData(response));

            state.resources = records.filter(function (resource) {
                return normalizeId(resource.id) !== null &&
                    isActive(resource);
            });

            state.resourceLoading = false;
            renderResources(state.resources);
            updateSubmitState();
        });

        request.fail(function (xhr) {
            if (requestId !== state.resourceRequestId) {
                return;
            }

            state.resourceLoading = false;
            state.resources = [];
            renderResources([]);

            showPageFeedback(
                getErrorMessage(
                    xhr,
                    'Unable to load resources. Please try again.'
                ),
                'danger'
            );

            updateSubmitState();
        });

        return request;
    }

    /**
     * Render time-slot loading or feedback text.
     *
     * @param {string} message Message to display.
     */
    function renderTimeSlotMessage(message) {
        if (!elements.timeSlots) {
            return;
        }

        const paragraph = document.createElement('p');
        paragraph.className = 'text-muted mb-0';
        paragraph.textContent = message;
        elements.timeSlots.replaceChildren(paragraph);
    }

    /**
     * Render time-slot buttons and disable known unavailable slots.
     *
     * @param {Array<Object>} timeSlots Time slots for the selected date.
     */
    function renderTimeSlots(timeSlots) {
        if (!elements.timeSlots) {
            return;
        }

        if (timeSlots.length === 0) {
            renderTimeSlotMessage(
                'No active time slots are available for this date.'
            );
            return;
        }

        const fragment = document.createDocumentFragment();

        timeSlots.forEach(function (timeSlot) {
            const id = normalizeId(timeSlot.id);

            if (!id) {
                return;
            }

            const start = String(timeSlot.start_time || '');
            const end = String(timeSlot.end_time || '');
            const isSelected = id === state.timeSlotId;
            const selected = document.createElement('button');

            selected.type = 'button';
            selected.className =
                'btn btn-outline-primary booking-time-slot' +
                (isSelected ? ' active' : '');
            selected.dataset.bookingTimeSlotId = String(id);
            selected.setAttribute(
                'aria-pressed',
                isSelected ? 'true' : 'false'
            );
            selected.textContent = start + ' - ' + end;

            if (state.unavailableTimeSlotIds.has(id)) {
                selected.disabled = true;
            }

            fragment.appendChild(selected);
        });

        elements.timeSlots.replaceChildren(fragment);
    }

    /**
     * Reset selected time-slot state.
     */
    function resetTimeSlot() {
        state.timeSlotId = null;

        if (elements.timeSlotId) {
            elements.timeSlotId.value = '';
        }

        if (elements.timeSlotFeedback) {
            elements.timeSlotFeedback.classList.remove('d-block');
        }

        resetAvailability();
        updateSubmitState();
    }

    /**
     * Reset availability state and invalidate pending responses.
     */
    function resetAvailability() {
        state.availabilityRequestId += 1;
        state.availabilityLoading = false;
        state.availabilityStatus = null;

        hideAvailabilityFeedback();
        updateSubmitState();
    }

    /**
     * Load active time slots for the selected date.
     *
     * @returns {jqXHR|null} Time-slot request.
     */
    function loadTimeSlots() {
        const api = window.App.Pages.TimeSlots &&
            window.App.Pages.TimeSlots.Api;
        const date = elements.date ? elements.date.value : '';

        state.bookingDate = date;
        state.timeSlotRequestId += 1;
        const requestId = state.timeSlotRequestId;

        state.unavailableTimeSlotIds.clear();
        resetTimeSlot();
        state.timeSlots = [];

        if (!isValidDate(date)) {
            renderTimeSlotMessage('Select a valid booking date.');
            updateSubmitState();
            return null;
        }

        if (!api || typeof api.list !== 'function') {
            renderTimeSlotMessage('Time-slot service is unavailable.');
            updateSubmitState();
            return null;
        }

        state.timeSlotLoading = true;
        renderTimeSlotMessage('Loading available time slots...');
        updateSubmitState();

        let request;

        try {
            request = api.list({
                slot_date: date,
                is_active: 1
            });
        } catch (error) {
            state.timeSlotLoading = false;
            renderTimeSlotMessage(
                'Unable to load time slots. Please try again.'
            );
            updateSubmitState();
            return null;
        }

        request.done(function (response) {
            if (requestId !== state.timeSlotRequestId) {
                return;
            }

            const records = getRecordList(getResponseData(response));

            state.timeSlots = records.filter(function (slot) {
                if (
                    !slot ||
                    normalizeId(slot.id) === null ||
                    !isActive(slot)
                ) {
                    return false;
                }

                return !slot.slot_date ||
                    String(slot.slot_date).slice(0, 10) === date;
            });

            state.timeSlotLoading = false;
            renderTimeSlots(state.timeSlots);
            updateSubmitState();
        });

        request.fail(function () {
            if (requestId !== state.timeSlotRequestId) {
                return;
            }

            state.timeSlotLoading = false;
            state.timeSlots = [];

            renderTimeSlotMessage(
                'Unable to load time slots. Please try again.'
            );

            updateSubmitState();
        });

        return request;
    }

    /**
     * Get the selected resource ID from the booking form.
     *
     * @returns {number|null} Resource ID.
     */
    function getResourceInput() {
        return elements.resource
            ? normalizeId(elements.resource.value)
            : null;
    }

    /**
     * Check whether the current selection is available.
     *
     * @returns {jqXHR|null} Availability request.
     */
    function checkAvailability() {
        const resourceId = getResourceInput();
        const timeSlotId = state.timeSlotId;
        const bookingDate = state.bookingDate;

        resetAvailability();

        if (
            !resourceId ||
            !timeSlotId ||
            !isValidDate(bookingDate)
        ) {
            updateSubmitState();
            return null;
        }

        if (
            !window.App.Pages.Bookings.Availability ||
            typeof window.App.Pages.Bookings.Availability.check !== 'function'
        ) {
            state.availabilityStatus = 'ERROR';
            showAvailabilityFeedback(
                'Availability service is unavailable.',
                'danger'
            );
            updateSubmitState();
            return null;
        }

        const requestId = ++state.availabilityRequestId;

        state.availabilityLoading = true;
        showAvailabilityFeedback(
            'Checking resource availability...',
            'info'
        );
        updateSubmitState();

        let request;

        try {
            request = window.App.Pages.Bookings.Availability.check(
                resourceId,
                timeSlotId,
                bookingDate
            );
        } catch (error) {
            state.availabilityLoading = false;
            state.availabilityStatus = 'ERROR';

            showAvailabilityFeedback(
                'Unable to check resource availability.',
                'danger'
            );

            updateSubmitState();
            return null;
        }

        request.done(function (response) {
            if (requestId !== state.availabilityRequestId) {
                return;
            }

            const data = getResponseData(response) || {};
            state.availabilityLoading = false;

            state.availabilityStatus = data.available === true
                ? 'AVAILABLE'
                : (data.status || 'UNAVAILABLE');

            if (state.availabilityStatus === 'AVAILABLE') {
                state.unavailableTimeSlotIds.delete(timeSlotId);

                showAvailabilityFeedback(
                    'Resource is available for the selected date and time.',
                    'success'
                );
            } else {
                const statusMessages = {
                    BOOKED: 'This resource is already booked for the selected time slot.',
                    BOOKING_CONFLICT: 'This resource is already booked for the selected time slot.',
                    RESOURCE_INACTIVE: 'This resource is inactive or unavailable.',
                    TIME_SLOT_INACTIVE: 'This time slot is inactive or unavailable.',
                    POLICY_BLOCKED: 'Booking is restricted by the current booking policy.'
                };

                const unavailableStatuses = [
                    'BOOKED',
                    'BOOKING_CONFLICT',
                    'RESOURCE_INACTIVE',
                    'TIME_SLOT_INACTIVE',
                    'UNAVAILABLE'
                ];

                if (unavailableStatuses.includes(state.availabilityStatus)) {
                    state.unavailableTimeSlotIds.add(timeSlotId);
                }

                const message = statusMessages[state.availabilityStatus] ||
                    'This resource is not available for the selected date and time.';

                state.timeSlotId = null;

                if (elements.timeSlotId) {
                    elements.timeSlotId.value = '';
                }

                renderTimeSlots(state.timeSlots);
                showAvailabilityFeedback(message, 'warning');
            }

            updateSubmitState();
        });

        request.fail(function (xhr) {
            if (requestId !== state.availabilityRequestId) {
                return;
            }

            state.availabilityLoading = false;

            const code = getErrorCode(xhr);
            const knownErrors = {
                BOOKING_CONFLICT: {
                    status: 'BOOKED',
                    message: 'This resource is already booked for the selected time slot.',
                    unavailable: true
                },
                RESOURCE_INACTIVE: {
                    status: 'RESOURCE_INACTIVE',
                    message: 'This resource is inactive or unavailable.',
                    unavailable: true
                },
                TIME_SLOT_INACTIVE: {
                    status: 'TIME_SLOT_INACTIVE',
                    message: 'This time slot is inactive or unavailable.',
                    unavailable: true
                },
                POLICY_VIOLATION: {
                    status: 'POLICY_BLOCKED',
                    message: 'Booking is restricted by the current booking policy.',
                    unavailable: false
                }
            };

            const knownError = knownErrors[code];

            state.availabilityStatus = knownError
                ? knownError.status
                : 'ERROR';

            if (knownError) {
                if (knownError.unavailable) {
                    state.unavailableTimeSlotIds.add(timeSlotId);
                }

                state.timeSlotId = null;

                if (elements.timeSlotId) {
                    elements.timeSlotId.value = '';
                }

                renderTimeSlots(state.timeSlots);
                showAvailabilityFeedback(knownError.message, 'warning');
            } else {
                showAvailabilityFeedback(
                    getErrorMessage(
                        xhr,
                        'Unable to check resource availability.'
                    ),
                    'danger'
                );
            }

            updateSubmitState();
        });

        return request;
    }

    /**
     * Validate the booking form.
     *
     * @param {boolean} showFeedback Whether to show validation feedback.
     * @returns {boolean} Whether the form is valid.
     */
    function validateForm(showFeedback) {
        const resourceId = getResourceInput();
        const date = elements.date ? elements.date.value : '';
        const purpose = elements.purpose
            ? elements.purpose.value.trim()
            : '';

        const resourceValid = resourceId !== null &&
            state.resources.some(function (resource) {
                return normalizeId(resource.id) === resourceId;
            });

        const dateValid = isValidDate(date) &&
            (!elements.date.min || date >= elements.date.min);

        const purposeValid = purpose.length > 0 &&
            purpose.length <= 1000;

        const timeSlotValid = state.timeSlotId !== null &&
            !state.unavailableTimeSlotIds.has(state.timeSlotId) &&
            state.timeSlots.some(function (slot) {
                return normalizeId(slot.id) === state.timeSlotId;
            });

        if (elements.resource) {
            elements.resource.classList.toggle(
                'is-invalid',
                showFeedback && !resourceValid
            );
        }

        if (elements.date) {
            elements.date.classList.toggle(
                'is-invalid',
                showFeedback && !dateValid
            );
        }

        if (elements.purpose) {
            elements.purpose.classList.toggle(
                'is-invalid',
                showFeedback && !purposeValid
            );
        }

        if (elements.timeSlotFeedback) {
            elements.timeSlotFeedback.classList.toggle(
                'd-block',
                showFeedback && !timeSlotValid
            );
        }

        return resourceValid &&
            dateValid &&
            purposeValid &&
            timeSlotValid;
    }

    /**
     * Update hidden fields and submit-button state.
     */
    function updateSubmitState() {
        if (elements.timeSlotId) {
            elements.timeSlotId.value =
                state.timeSlotId === null
                    ? ''
                    : String(state.timeSlotId);
        }

        if (!elements.submit) {
            return;
        }

        const valid = validateForm(false);

        elements.submit.disabled =
            !valid ||
            state.resourceLoading ||
            state.timeSlotLoading ||
            state.availabilityLoading ||
            state.submitting ||
            state.availabilityStatus !== 'AVAILABLE';

        elements.submit.setAttribute(
            'aria-busy',
            state.submitting ? 'true' : 'false'
        );

        if (elements.submit.dataset.defaultText === undefined) {
            elements.submit.dataset.defaultText =
                elements.submit.textContent.trim();
        }

        elements.submit.textContent = state.submitting
            ? 'Submitting...'
            : elements.submit.dataset.defaultText;
    }

    /**
     * Get the booking creation endpoint.
     *
     * @returns {string} Booking API URL.
     */
    function getBookingApiUrl() {
        if (elements.page?.dataset.bookingsApiUrl) {
            return elements.page.dataset.bookingsApiUrl;
        }

        const appBaseUrl = '/ins3064/finalterm/campus-booking/public';

        return appBaseUrl + '/api/bookings';
    }

    /**
     * Handle a booking conflict returned during submission.
     *
     * @param {number} timeSlotId Conflicting time-slot ID.
     */
    function handleSubmissionConflict(timeSlotId) {
        state.unavailableTimeSlotIds.add(timeSlotId);
        state.timeSlotId = null;
        state.availabilityStatus = 'BOOKED';

        if (elements.timeSlotId) {
            elements.timeSlotId.value = '';
        }

        renderTimeSlots(state.timeSlots);

        showAvailabilityFeedback(
            'This resource is already booked for the selected time slot. Please choose another time.',
            'warning'
        );
    }

    /**
     * Submit a booking using the booking API.
     *
     * @returns {jqXHR|null} Booking request.
     */
    function submitBooking() {
        const ajax = window.App.Core && window.App.Core.Ajax;

        if (!ajax || typeof ajax.post !== 'function') {
            showPageFeedback(
                'Booking service is unavailable. Please refresh the page.',
                'danger'
            );
            return null;
        }

        const resourceId = getResourceInput();
        const timeSlotId = state.timeSlotId;

        const payload = {
            resource_id: resourceId,
            time_slot_id: timeSlotId,
            booking_date: elements.date.value,
            purpose: elements.purpose.value.trim()
        };

        state.submitting = true;
        const requestId = ++state.submissionRequestId;

        hidePageFeedback();
        updateSubmitState();

        let request;

        try {
            request = ajax.post(getBookingApiUrl(), payload);
        } catch (error) {
            state.submitting = false;
            showPageFeedback(
                'Unable to submit the booking. Please try again.',
                'danger'
            );
            updateSubmitState();
            return null;
        }

        request.done(function (response) {
            if (requestId !== state.submissionRequestId) {
                return;
            }

            const data = getResponseData(response);

            state.submitting = false;
            state.timeSlotId = null;
            state.availabilityStatus = null;

            if (elements.purpose) {
                elements.purpose.value = '';
                elements.purpose.classList.remove('is-invalid');
            }

            if (elements.timeSlotId) {
                elements.timeSlotId.value = '';
            }

            if (elements.timeSlotFeedback) {
                elements.timeSlotFeedback.classList.remove('d-block');
            }

            showPageFeedback(
                response?.message ||
                    data?.message ||
                    'Booking submitted successfully.',
                'success'
            );

            resetAvailability();
            loadTimeSlots();
            updateSubmitState();
        });

        request.fail(function (xhr) {
            if (requestId !== state.submissionRequestId) {
                return;
            }

            state.submitting = false;

            const code = getErrorCode(xhr);

            if (code === 'BOOKING_CONFLICT') {
                handleSubmissionConflict(timeSlotId);
                showPageFeedback(
                    'The selected time slot was just booked. Please choose another time.',
                    'warning'
                );
            } else if (
                code === 'POLICY_VIOLATION' ||
                code === 'BOOKING_POLICY_VIOLATION'
            ) {
                state.availabilityStatus = 'POLICY_BLOCKED';
                showAvailabilityFeedback(
                    getErrorMessage(
                        xhr,
                        'Booking is restricted by the current booking policy.'
                    ),
                    'warning'
                );
                showPageFeedback(
                    getErrorMessage(
                        xhr,
                        'This booking is not permitted by the current booking policy.'
                    ),
                    'warning'
                );
            } else if (
                code === 'RESOURCE_INACTIVE' ||
                code === 'INVALID_RESOURCE'
            ) {
                state.availabilityStatus = 'RESOURCE_INACTIVE';
                showPageFeedback(
                    getErrorMessage(
                        xhr,
                        'The selected resource is no longer available.'
                    ),
                    'warning'
                );
                checkAvailability();
            } else if (
                code === 'TIME_SLOT_INACTIVE' ||
                code === 'INVALID_TIME_SLOT'
            ) {
                state.availabilityStatus = 'TIME_SLOT_INACTIVE';
                showPageFeedback(
                    getErrorMessage(
                        xhr,
                        'The selected time slot is no longer available.'
                    ),
                    'warning'
                );
                checkAvailability();
            } else {
                showPageFeedback(
                    getErrorMessage(
                        xhr,
                        'Unable to submit the booking. Please try again.'
                    ),
                    'danger'
                );
            }

            updateSubmitState();
        });

        request.always(function () {
            if (requestId !== state.submissionRequestId) {
                return;
            }

            state.submitting = false;
            updateSubmitState();
        });

        return request;
    }

    /**
     * Handle date changes.
     */
    function handleDateChange() {
        state.bookingDate = elements.date.value;
        loadTimeSlots();
    }

    /**
     * Handle resource changes.
     */
    function handleResourceChange() {
        state.resourceId = getResourceInput();
        state.unavailableTimeSlotIds.clear();
        resetAvailability();

        if (state.timeSlotId !== null) {
            checkAvailability();
        }

        updateSubmitState();
    }

    /**
     * Handle time-slot selection.
     *
     * @param {number|string} id Time-slot ID.
     */
    function handleTimeSlotSelection(id) {
        const selectedId = normalizeId(id);

        if (
            selectedId === null ||
            state.unavailableTimeSlotIds.has(selectedId) ||
            !state.timeSlots.some(function (slot) {
                return normalizeId(slot.id) === selectedId;
            })
        ) {
            return;
        }

        state.timeSlotId = selectedId;

        if (elements.timeSlotFeedback) {
            elements.timeSlotFeedback.classList.remove('d-block');
        }

        renderTimeSlots(state.timeSlots);
        updateSubmitState();
        checkAvailability();
    }

    /**
     * Validate and submit the booking form.
     *
     * @param {SubmitEvent} event Form submit event.
     */
    function handleSubmit(event) {
        event.preventDefault();

        if (state.submitting) {
            return;
        }

        hidePageFeedback();

        if (!validateForm(true)) {
            showPageFeedback(
                'Please complete all required fields correctly.',
                'warning'
            );
            updateSubmitState();
            return;
        }

        if (
            state.availabilityLoading ||
            state.availabilityStatus !== 'AVAILABLE'
        ) {
            showPageFeedback(
                'Please wait until resource availability is confirmed.',
                'warning'
            );
            updateSubmitState();
            return;
        }

        submitBooking();
    }

    /**
     * Bind booking form events.
     */
    function bindEvents() {
        if (elements.date) {
            elements.date.addEventListener('change', handleDateChange);
        }

        if (elements.resource) {
            elements.resource.addEventListener(
                'change',
                handleResourceChange
            );
        }

        if (elements.purpose) {
            elements.purpose.addEventListener('input', updateSubmitState);
        }

        if (elements.timeSlots) {
            elements.timeSlots.addEventListener('click', function (event) {
                const button = event.target.closest(
                    '[data-booking-time-slot-id]'
                );

                if (!button || button.disabled) {
                    return;
                }

                handleTimeSlotSelection(
                    button.dataset.bookingTimeSlotId
                );
            });
        }

        if (elements.form) {
            elements.form.addEventListener('submit', handleSubmit);
        }
    }

    /**
     * Initialize the booking form.
     */
    function init() {
        if (!document.getElementById('bookingsPage')) {
            return;
        }

        cacheElements();

        if (!elements.form || !elements.date || !elements.resource) {
            return;
        }

        state.bookingDate = elements.date.value;
        state.resourceId = getResourceInput();

        bindEvents();
        updateSubmitState();
        loadResources();
        loadTimeSlots();
    }

    window.App.Pages.Bookings.Page = {
        init: init,
        loadResources: loadResources,
        loadTimeSlots: loadTimeSlots,
        checkAvailability: checkAvailability,
        validateForm: validateForm,
        submitBooking: submitBooking,
        getBookingDate: function () {
            return state.bookingDate;
        },
        getTimeSlotId: function () {
            return state.timeSlotId;
        },
        setTimeSlotId: function (id) {
            handleTimeSlotSelection(id);
        },
        isValidDate: isValidDate
    };

    if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', init);
    } else {
        init();
    }
})(window, document);