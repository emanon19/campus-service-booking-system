'use strict';

/**
 * Campus Service Booking System
 *
 * AJAX response handling.
 *
 * Follows the backend Response contract from Phase 4.
 */

(function (window, $) {
    if (!$) {
        throw new Error(
            'Campus Booking response handler requires jQuery to be loaded.'
        );
    }

    window.App = window.App || {};
    window.App.Core = window.App.Core || {};

    const TYPES = Object.freeze({
        SUCCESS: 'success',
        VALIDATION: 'validation',
        AUTHENTICATION: 'authentication',
        AUTHORIZATION: 'authorization',
        NOT_FOUND: 'not_found',
        CONFLICT: 'conflict',
        SERVER: 'server',
        NETWORK: 'network',
        UNKNOWN: 'unknown'
    });

    const STATUS_CODES = Object.freeze({
        UNAUTHORIZED: 401,
        FORBIDDEN: 403,
        NOT_FOUND: 404,
        CONFLICT: 409,
        UNPROCESSABLE_ENTITY: 422,
        SERVER_ERROR: 500,
        SERVICE_UNAVAILABLE: 503
    });

    const ERROR_CODES = Object.freeze({
        VALIDATION_ERROR: 'VALIDATION_ERROR',

        AUTHENTICATION_REQUIRED:
            'AUTHENTICATION_REQUIRED',
        INVALID_CREDENTIALS:
            'INVALID_CREDENTIALS',
        ACCOUNT_INACTIVE:
            'ACCOUNT_INACTIVE',
        SESSION_EXPIRED:
            'SESSION_EXPIRED',

        FORBIDDEN: 'FORBIDDEN',
        INSUFFICIENT_ROLE:
            'INSUFFICIENT_ROLE',
        RESOURCE_ACCESS_DENIED:
            'RESOURCE_ACCESS_DENIED',
        APPROVAL_NOT_AUTHORIZED:
            'APPROVAL_NOT_AUTHORIZED',
        SELF_APPROVAL_FORBIDDEN:
            'SELF_APPROVAL_FORBIDDEN',

        RESOURCE_NOT_FOUND:
            'RESOURCE_NOT_FOUND',
        BOOKING_NOT_FOUND:
            'BOOKING_NOT_FOUND',
        APPROVAL_NOT_FOUND:
            'APPROVAL_NOT_FOUND',

        CONFLICT: 'CONFLICT',
        BOOKING_CONFLICT:
            'BOOKING_CONFLICT',
        BOOKING_NOT_CANCELLABLE:
            'BOOKING_NOT_CANCELLABLE',
        BOOKING_ALREADY_CANCELLED:
            'BOOKING_ALREADY_CANCELLED',
        APPROVAL_NOT_PENDING:
            'APPROVAL_NOT_PENDING',
        APPROVAL_CONFLICT:
            'APPROVAL_CONFLICT',
        BOOKING_NOT_APPROVABLE:
            'BOOKING_NOT_APPROVABLE',
        RESOURCE_NOT_BOOKABLE:
            'RESOURCE_NOT_BOOKABLE',
        RESOURCE_INACTIVE:
            'RESOURCE_INACTIVE',
        POLICY_VIOLATION:
            'POLICY_VIOLATION',
        BOOKING_POLICY_VIOLATION:
            'BOOKING_POLICY_VIOLATION',
        PEAK_HOUR_LIMIT_EXCEEDED:
            'PEAK_HOUR_LIMIT_EXCEEDED',

        INTERNAL_SERVER_ERROR:
            'INTERNAL_SERVER_ERROR',
        DATABASE_ERROR:
            'DATABASE_ERROR',
        TRANSACTION_ERROR:
            'TRANSACTION_ERROR',
        SERVICE_UNAVAILABLE:
            'SERVICE_UNAVAILABLE'
    });

    const ERROR_MESSAGES = Object.freeze({
        [TYPES.AUTHENTICATION]:
            'Authentication is required.',

        [TYPES.AUTHORIZATION]:
            'You are not authorized to perform this action.',

        [TYPES.NOT_FOUND]:
            'The requested resource was not found.',

        [TYPES.CONFLICT]:
            'The request conflicts with the current state.',

        [TYPES.VALIDATION]:
            'Please check the submitted information.',

        [TYPES.SERVER]:
            'An unexpected server error occurred.',

        [TYPES.NETWORK]:
            'Unable to communicate with the server.',

        [TYPES.UNKNOWN]:
            'An unexpected error occurred.'
    });

    function isObject(value) {
        return (
            value !== null &&
            typeof value === 'object' &&
            !Array.isArray(value)
        );
    }

    function isContractResponse(payload) {
        if (!isObject(payload)) {
            return false;
        }

        return typeof payload.success === 'boolean';
    }

    function classifyError(status, errorCode) {
        const code = String(
            errorCode || ''
        ).toUpperCase();

        if (
            status === STATUS_CODES.UNAUTHORIZED ||
            [
                ERROR_CODES.AUTHENTICATION_REQUIRED,
                ERROR_CODES.INVALID_CREDENTIALS,
                ERROR_CODES.ACCOUNT_INACTIVE,
                ERROR_CODES.SESSION_EXPIRED
            ].includes(code)
        ) {
            return TYPES.AUTHENTICATION;
        }

        if (
            status === STATUS_CODES.FORBIDDEN ||
            [
                ERROR_CODES.FORBIDDEN,
                ERROR_CODES.INSUFFICIENT_ROLE,
                ERROR_CODES.RESOURCE_ACCESS_DENIED,
                ERROR_CODES.APPROVAL_NOT_AUTHORIZED,
                ERROR_CODES.SELF_APPROVAL_FORBIDDEN
            ].includes(code)
        ) {
            return TYPES.AUTHORIZATION;
        }

        if (
            status === STATUS_CODES.NOT_FOUND ||
            [
                ERROR_CODES.RESOURCE_NOT_FOUND,
                ERROR_CODES.BOOKING_NOT_FOUND,
                ERROR_CODES.APPROVAL_NOT_FOUND
            ].includes(code)
        ) {
            return TYPES.NOT_FOUND;
        }

        if (
            status === STATUS_CODES.CONFLICT ||
            [
                ERROR_CODES.CONFLICT,
                ERROR_CODES.BOOKING_CONFLICT,
                ERROR_CODES.BOOKING_NOT_CANCELLABLE,
                ERROR_CODES.BOOKING_ALREADY_CANCELLED,
                ERROR_CODES.APPROVAL_NOT_PENDING,
                ERROR_CODES.APPROVAL_CONFLICT,
                ERROR_CODES.BOOKING_NOT_APPROVABLE,
                ERROR_CODES.RESOURCE_NOT_BOOKABLE,
                ERROR_CODES.RESOURCE_INACTIVE,
                ERROR_CODES.POLICY_VIOLATION,
                ERROR_CODES.BOOKING_POLICY_VIOLATION,
                ERROR_CODES.PEAK_HOUR_LIMIT_EXCEEDED
            ].includes(code)
        ) {
            return TYPES.CONFLICT;
        }

        if (
            status === STATUS_CODES.UNPROCESSABLE_ENTITY ||
            code === ERROR_CODES.VALIDATION_ERROR ||
            code === 'INVALID_DATE' ||
            code === 'INVALID_DATE_RANGE' ||
            code === 'CSRF_TOKEN_INVALID'
        ) {
            return TYPES.VALIDATION;
        }

        if (
            status >= STATUS_CODES.SERVER_ERROR ||
            [
                ERROR_CODES.INTERNAL_SERVER_ERROR,
                ERROR_CODES.DATABASE_ERROR,
                ERROR_CODES.TRANSACTION_ERROR,
                ERROR_CODES.SERVICE_UNAVAILABLE
            ].includes(code)
        ) {
            return TYPES.SERVER;
        }

        return TYPES.UNKNOWN;
    }

    function normalizeSuccess(
        payload,
        status
    ) {
        return {
            type: TYPES.SUCCESS,
            success: true,
            status,
            data: payload.data ?? null,
            error: null,
            raw: payload
        };
    }

    function normalizeError(
        payload,
        status
    ) {
        const error = isObject(payload.error)
            ? payload.error
            : {};

        const type = classifyError(
            status,
            error.code
        );

        return {
            type,
            success: false,
            status,
            data: null,
            error: {
                code:
                    error.code ||
                    'UNKNOWN_ERROR',

                message:
                    error.message ||
                    ERROR_MESSAGES[type],

                details:
                    isObject(error.details)
                        ? error.details
                        : {}
            },
            raw: payload
        };
    }

    function normalize(
        payload,
        status = 200
    ) {
        if (!isContractResponse(payload)) {
            return {
                type: TYPES.UNKNOWN,
                success: false,
                status,
                data: null,
                error: {
                    code: 'INVALID_RESPONSE',
                    message:
                        'The server returned an invalid response.',
                    details: {}
                },
                raw: payload
            };
        }

        if (payload.success === true) {
            return normalizeSuccess(
                payload,
                status
            );
        }

        return normalizeError(
            payload,
            status
        );
    }

    function normalizeNetworkError(
        xhr,
        textStatus,
        errorThrown
    ) {
        const status = xhr?.status || 0;

        return {
            type: TYPES.NETWORK,
            success: false,
            status,
            data: null,
            error: {
                code: 'NETWORK_ERROR',
                message:
                    ERROR_MESSAGES[TYPES.NETWORK],
                details: {
                    textStatus:
                        textStatus || 'error',
                    errorThrown:
                        errorThrown || null
                }
            },
            raw: null
        };
    }

    function handle(
        jqXHR,
        handlers = {}
    ) {
        if (
            !jqXHR ||
            typeof jqXHR.done !== 'function'
        ) {
            throw new TypeError(
                'App.Core.Response.handle requires a jQuery jqXHR object.'
            );
        }

        const {
            success,
            validation,
            authentication,
            authorization,
            notFound,
            conflict,
            server,
            network,
            error,
            complete
        } = handlers;

        jqXHR.done(function (
            payload,
            textStatus,
            xhr
        ) {
            const response = normalize(
                payload,
                xhr?.status ||
                    jqXHR.status ||
                    200
            );

            if (
                response.success &&
                typeof success === 'function'
            ) {
                success(response);
            }
        });

        jqXHR.fail(function (
            xhr,
            textStatus,
            errorThrown
        ) {
            let response;

            if (
                xhr &&
                xhr.responseJSON &&
                isContractResponse(
                    xhr.responseJSON
                )
            ) {
                response = normalize(
                    xhr.responseJSON,
                    xhr.status || 0
                );
            } else {
                response =
                    normalizeNetworkError(
                        xhr,
                        textStatus,
                        errorThrown
                    );
            }

            switch (response.type) {
                case TYPES.VALIDATION:
                    if (
                        typeof validation ===
                        'function'
                    ) {
                        validation(response);
                    }
                    break;

                case TYPES.AUTHENTICATION:
                    if (
                        typeof authentication ===
                        'function'
                    ) {
                        authentication(response);
                    }
                    break;

                case TYPES.AUTHORIZATION:
                    if (
                        typeof authorization ===
                        'function'
                    ) {
                        authorization(response);
                    }
                    break;

                case TYPES.NOT_FOUND:
                    if (
                        typeof notFound ===
                        'function'
                    ) {
                        notFound(response);
                    }
                    break;

                case TYPES.CONFLICT:
                    if (
                        typeof conflict ===
                        'function'
                    ) {
                        conflict(response);
                    }
                    break;

                case TYPES.SERVER:
                    if (
                        typeof server ===
                        'function'
                    ) {
                        server(response);
                    }
                    break;

                case TYPES.NETWORK:
                    if (
                        typeof network ===
                        'function'
                    ) {
                        network(response);
                    }
                    break;

                default:
                    if (
                        typeof error ===
                        'function'
                    ) {
                        error(response);
                    }
                    break;
            }
        });

        jqXHR.always(function () {
            if (
                typeof complete ===
                'function'
            ) {
                complete();
            }
        });

        return jqXHR;
    }

    function onSuccess(
        response,
        callback
    ) {
        if (
            response?.success === true &&
            typeof callback === 'function'
        ) {
            callback(response);
        }
    }

    function onError(
        response,
        callback
    ) {
        if (
            response?.success === false &&
            typeof callback === 'function'
        ) {
            callback(response);
        }
    }

    function isSuccess(response) {
        return response?.success === true;
    }

    function isError(response) {
        return response?.success === false;
    }

    function getData(response) {
        return response?.data ?? null;
    }

    function getError(response) {
        return response?.error ?? null;
    }

    function getErrorCode(response) {
        return response?.error?.code ?? null;
    }

    function getErrorMessage(response) {
        return (
            response?.error?.message ??
            ERROR_MESSAGES[
                response?.type
            ] ??
            ERROR_MESSAGES[TYPES.UNKNOWN]
        );
    }

    function getErrorDetails(response) {
        return response?.error?.details ?? {};
    }

    function getValidationErrors(response) {
        if (
            response?.type !==
            TYPES.VALIDATION
        ) {
            return {};
        }

        const details =
            getErrorDetails(response);

        if (!isObject(details)) {
            return {};
        }

        const errors = {};

        Object.entries(details).forEach(
            function ([key, value]) {
                /*
                 * Response::buildErrorDetails()
                 * may append these metadata keys.
                 * They are not form-field errors.
                 */
                if (
                    key === 'data' ||
                    key === 'meta'
                ) {
                    return;
                }

                if (
                    typeof value === 'string' ||
                    Array.isArray(value)
                ) {
                    errors[key] = value;
                }
            }
        );

        return errors;
    }

    function getType(response) {
        return (
            response?.type ??
            TYPES.UNKNOWN
        );
    }

    function getStatus(response) {
        return response?.status ?? 0;
    }

    function hasValidationErrors(response) {
        return (
            response?.type ===
            TYPES.VALIDATION &&
            Object.keys(
                getValidationErrors(response)
            ).length > 0
        );
    }

    window.App.Core.Response = {
        TYPES,
        STATUS_CODES,

        normalize,
        normalizeNetworkError,

        handle,

        onSuccess,
        onError,

        isSuccess,
        isError,

        getData,
        getError,
        getErrorCode,
        getErrorMessage,
        getErrorDetails,
        getValidationErrors,
        getType,
        getStatus,

        hasValidationErrors
    };

})(window, window.jQuery);