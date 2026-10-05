# 10 — API & AJAX Contract

## 1. Purpose

This document defines the API and AJAX contract for the Campus Service Booking System.

It establishes:

* API conventions
* HTTP methods
* URL conventions
* Authentication behavior
* CSRF behavior
* Request formats
* Response formats
* Error formats
* Pagination
* Filtering
* Sorting
* CRUD conventions
* Workflow/action endpoints
* Booking endpoints
* Approval endpoints
* Notification endpoints
* Report endpoints
* Export endpoints
* AJAX helper behavior
* Frontend/API responsibilities

The purpose is to ensure that frontend and backend implementation can proceed independently without repeatedly changing endpoint contracts.

---

# 2. API Architecture

The system exposes a REST-style HTTP API.

Baseline:

```text
Browser
   ↓
jQuery AJAX
   ↓
AJAX Helper
   ↓
HTTP API
   ↓
Router
   ↓
Middleware
   ↓
Controller
   ↓
Validator
   ↓
Service
   ↓
Policy
   ↓
Repository
   ↓
PostgreSQL
```

The API is an application interface.

The frontend must not access the database directly.

---

# 3. API Base Path

All application APIs use:

```text
/api
```

Examples:

```text
/api/auth/me
/api/resources
/api/bookings
/api/notifications
/api/reports/bookings
```

The exact deployment prefix may be configurable, but the application-level API structure remains unchanged.

---

# 4. API Versioning

The baseline project does not require a version prefix.

Use:

```text
/api/...
```

rather than:

```text
/api/v1/...
```

Versioning may be introduced later if the API becomes externally consumed.

Because this is primarily an internal university application, unnecessary versioning is avoided.

---

# 5. Supported HTTP Methods

The API supports:

```text
GET
POST
PUT
PATCH
DELETE
```

Guideline:

| Method | Purpose                     |
| ------ | --------------------------- |
| GET    | Retrieve                    |
| POST   | Create or execute an action |
| PUT    | Replace/update              |
| PATCH  | Partial update              |
| DELETE | Delete/deactivate           |

---

# 6. Resource Naming

Resource paths use plural nouns.

Correct:

```text
/api/users
/api/resources
/api/resource-types
/api/locations
/api/time-slots
/api/bookings
/api/notifications
```

Avoid:

```text
/api/getUsers
/api/createResource
/api/deleteBooking
```

Business actions may use explicit action endpoints where appropriate.

---

# 7. Resource Identifiers

Resources are identified using numeric database IDs unless another identifier is explicitly specified.

Example:

```text
GET /api/resources/42
```

IDs must be validated as positive integers.

Client-provided IDs are never sufficient for authorization.

---

# 8. Content Type

JSON APIs use:

```http
Content-Type: application/json
```

Successful JSON responses should use:

```http
Content-Type: application/json; charset=UTF-8
```

Request bodies for JSON endpoints must be valid JSON.

---

# 9. Accept Header

Clients should send:

```http
Accept: application/json
```

for API requests.

The server should return the appropriate representation based on the endpoint contract.

---

# 10. JSON Response Envelope

Successful API responses use a consistent envelope.

Baseline:

```json
{
    "success": true,
    "data": {}
}
```

For collections:

```json
{
    "success": true,
    "data": []
}
```

For operations that need a message:

```json
{
    "success": true,
    "data": {},
    "message": "Operation completed successfully."
}
```

---

# 11. Success Response Rules

A successful response must:

* Set an appropriate HTTP status.
* Include `"success": true`.
* Include `"data"`.
* Use a predictable structure.
* Avoid exposing internal database implementation details.

---

# 12. Common Success Status Codes

Baseline:

```text
200 OK
```

Used for successful retrieval/update/action operations.

```text
201 Created
```

Used when a new resource is created.

```text
204 No Content
```

May be used for successful operations where no response body is required.

The implementation should prefer consistent JSON responses unless a `204` response provides a clear benefit.

---

# 13. Error Response Envelope

Errors use:

```json
{
    "success": false,
    "error": {
        "code": "ERROR_CODE",
        "message": "Human-readable message.",
        "details": {}
    }
}
```

The exact details structure depends on the error type.

---

# 14. Error Codes

Baseline error codes:

```text
VALIDATION_ERROR
AUTHENTICATION_REQUIRED
INVALID_CREDENTIALS
FORBIDDEN
NOT_FOUND
CONFLICT
BUSINESS_RULE_VIOLATION
CSRF_INVALID
METHOD_NOT_ALLOWED
RATE_LIMITED
INTERNAL_ERROR
```

Feature-specific codes may be introduced where useful.

Examples:

```text
BOOKING_CONFLICT
BOOKING_NOT_CANCELLABLE
APPROVAL_ALREADY_DECIDED
APPROVAL_NOT_ALLOWED
RESOURCE_UNAVAILABLE
PEAK_HOUR_LIMIT_EXCEEDED
```

---

# 15. HTTP Status Mapping

| Situation                        |     Status |
| -------------------------------- | ---------: |
| Successful retrieval             |        200 |
| Successful creation              |        201 |
| Successful update                |        200 |
| Successful action                |        200 |
| Successful deletion with no body |        204 |
| Invalid input                    |        422 |
| Unauthenticated                  |        401 |
| Unauthorized                     |        403 |
| Resource not found               |        404 |
| Method not allowed               |        405 |
| Business/data conflict           |        409 |
| CSRF failure                     | 419 or 403 |
| Rate limited                     |        429 |
| Unexpected server error          |        500 |

The final implementation must choose one consistent CSRF status convention.

---

# 16. Validation Error Response

Validation failures use:

```http
422 Unprocessable Content
```

Example:

```json
{
    "success": false,
    "error": {
        "code": "VALIDATION_ERROR",
        "message": "The request contains invalid data.",
        "details": {
            "fields": {
                "email": [
                    "A valid email address is required."
                ],
                "password": [
                    "The password is required."
                ]
            }
        }
    }
}
```

The frontend should be able to associate errors with individual fields.

---

# 17. Authentication Error

When authentication is required:

```http
401 Unauthorized
```

Example:

```json
{
    "success": false,
    "error": {
        "code": "AUTHENTICATION_REQUIRED",
        "message": "Authentication is required.",
        "details": {}
    }
}
```

The frontend AJAX helper should recognize this response and handle session expiration consistently.

---

# 18. Authorization Error

When the user is authenticated but lacks permission:

```http
403 Forbidden
```

Example:

```json
{
    "success": false,
    "error": {
        "code": "FORBIDDEN",
        "message": "You are not authorized to perform this action.",
        "details": {}
    }
}
```

The API must not reveal sensitive authorization information.

---

# 19. Not Found Error

Example:

```json
{
    "success": false,
    "error": {
        "code": "NOT_FOUND",
        "message": "The requested resource was not found.",
        "details": {}
    }
}
```

Use:

```http
404 Not Found
```

Do not expose SQL or internal database errors.

---

# 20. Conflict Error

Used for state or data conflicts.

Example:

```json
{
    "success": false,
    "error": {
        "code": "BOOKING_CONFLICT",
        "message": "The selected time slot is no longer available.",
        "details": {}
    }
}
```

Use:

```http
409 Conflict
```

Typical cases:

* Double booking
* Duplicate unique value
* Invalid workflow transition
* Approval already decided
* Resource state conflict

---

# 21. Internal Error

Unexpected errors should return:

```http
500 Internal Server Error
```

Example:

```json
{
    "success": false,
    "error": {
        "code": "INTERNAL_ERROR",
        "message": "An unexpected error occurred.",
        "details": {}
    }
}
```

Production responses must not expose:

* Stack traces
* SQL
* File paths
* Database credentials
* Internal exception messages
* Sensitive configuration

---

# 22. Pagination Contract

Collection endpoints support pagination.

Query parameters:

```text
page
per_page
```

Example:

```text
GET /api/resources?page=2&per_page=20
```

---

# 23. Pagination Defaults

Baseline:

```text
page = 1
per_page = configured default
```

A reasonable initial default may be:

```text
per_page = 20
```

Maximum:

```text
per_page = configured limit
```

The exact limits are application configuration rather than hard-coded throughout controllers.

---

# 24. Paginated Response

Example:

```json
{
    "success": true,
    "data": [
        {
            "id": 1,
            "name": "Study Room A"
        }
    ],
    "pagination": {
        "page": 1,
        "per_page": 20,
        "total": 42,
        "total_pages": 3
    }
}
```

Pagination metadata is required for paginated collection endpoints.

---

# 25. Filtering

Filtering uses query parameters.

Examples:

```text
GET /api/resources?status=active
GET /api/bookings?status=confirmed
GET /api/bookings?date_from=2026-10-01&date_to=2026-10-31
```

Filters must be converted into Search Criteria objects.

---

# 26. Sorting

Sorting uses:

```text
sort
direction
```

Example:

```text
GET /api/resources?sort=name&direction=asc
```

Only allow-listed fields may be used.

The API must reject or safely normalize arbitrary SQL-like sort values.

Unsafe:

```text
?sort=name;DROP TABLE users
```

---

# 27. Search

Search may use:

```text
search
```

Example:

```text
GET /api/resources?search=library
```

Search behavior must be defined per endpoint.

The server must use parameterized SQL.

---

# 28. Date Filters

Date filters use ISO-style calendar dates:

```text
YYYY-MM-DD
```

Example:

```text
date_from=2026-10-01
date_to=2026-10-31
```

Baseline semantics:

```text
date_from <= date <= date_to
```

The API must reject malformed dates.

---

# 29. Date and Time Handling

Database timestamps use timezone-aware PostgreSQL values.

API timestamps should use a consistent machine-readable representation.

Recommended:

```text
ISO 8601
```

Example:

```text
2026-10-05T08:30:00+07:00
```

Booking dates remain calendar dates:

```text
2026-10-05
```

Time slots remain time-of-day values.

---

# 30. Request Body Convention

Create/update requests use JSON.

Example:

```json
{
    "name": "Study Room A",
    "capacity": 8,
    "location_id": 2
}
```

Controllers should pass normalized request data to Validators.

---

# 31. Client Input Trust

Everything received from the browser is untrusted.

This includes:

```text
IDs
roles
status values
user IDs
resource IDs
approval IDs
email addresses
permissions
```

A client must never be allowed to choose privileged values merely by including them in JSON.

Example:

```json
{
    "role": "admin"
}
```

must not automatically grant admin privileges.

---

# 32. Authentication API

Baseline endpoints:

```text
POST /api/auth/login
POST /api/auth/logout
GET  /api/auth/me
```

---

# 33. Login API

```text
POST /api/auth/login
```

Request:

```json
{
    "identifier": "user@example.com",
    "password": "password"
}
```

The exact accepted identifier may be email, student code, or both depending on the authentication specification.

Success:

```http
200 OK
```

Example:

```json
{
    "success": true,
    "data": {
        "user": {
            "id": 1,
            "full_name": "Example User",
            "email": "user@example.com"
        },
        "roles": [
            "user"
        ]
    },
    "message": "Login successful."
}
```

Password hashes must never be returned.

---

# 34. Logout API

```text
POST /api/auth/logout
```

The server must:

1. Validate authentication/session state as appropriate.
2. Invalidate authentication state.
3. Regenerate/destroy session as appropriate.
4. Return a standardized success response.

Example:

```json
{
    "success": true,
    "data": null,
    "message": "Logout successful."
}
```

---

# 35. Current User API

```text
GET /api/auth/me
```

The response must provide the authenticated frontend with:

* User information
* Roles
* CSRF token where required by the frontend

Example:

```json
{
    "success": true,
    "data": {
        "user": {
            "id": 1,
            "full_name": "Example User",
            "email": "user@example.com"
        },
        "roles": [
            "user"
        ],
        "csrf_token": "..."
    }
}
```

Sensitive account information must not be included.

---

# 36. User API

Baseline:

```text
GET    /api/users
GET    /api/users/{id}
POST   /api/users
PUT    /api/users/{id}
DELETE /api/users/{id}
```

Administrative authorization is required for management operations.

User-facing operations should not automatically expose administrative fields.

---

# 37. Role API

Baseline:

```text
GET /api/roles
GET /api/roles/{id}
```

Role assignment is an administrative operation.

Example conceptual action:

```text
POST /api/users/{id}/roles
DELETE /api/users/{id}/roles/{roleId}
```

Exact route details may be refined during route specification.

---

# 38. Resource Type API

Baseline:

```text
GET    /api/resource-types
GET    /api/resource-types/{id}
POST   /api/resource-types
PUT    /api/resource-types/{id}
DELETE /api/resource-types/{id}
```

Management operations require appropriate authorization.

Deletion should normally map to deactivation when historical data depends on the record.

---

# 39. Location API

Baseline:

```text
GET    /api/locations
GET    /api/locations/{id}
POST   /api/locations
PUT    /api/locations/{id}
DELETE /api/locations/{id}
```

---

# 40. Resource API

Baseline:

```text
GET    /api/resources
GET    /api/resources/{id}
POST   /api/resources
PUT    /api/resources/{id}
DELETE /api/resources/{id}
```

Supported filters may include:

```text
search
resource_type_id
location_id
status
capacity
```

---

# 41. Resource Availability API

Availability is a distinct operation.

Conceptual:

```text
GET /api/resources/{id}/availability?date=2026-10-05
```

Response:

```json
{
    "success": true,
    "data": {
        "resource_id": 12,
        "date": "2026-10-05",
        "slots": [
            {
                "time_slot_id": 1,
                "available": true
            },
            {
                "time_slot_id": 2,
                "available": false
            }
        ]
    }
}
```

The frontend may use this to disable unavailable slots.

The booking endpoint remains authoritative.

---

# 42. Time Slot API

Baseline:

```text
GET    /api/time-slots
GET    /api/time-slots/{id}
POST   /api/time-slots
PUT    /api/time-slots/{id}
DELETE /api/time-slots/{id}
```

Possible filters:

```text
is_peak
is_active
```

---

# 43. Policy API

Policies are primarily administrative configuration.

Baseline read/manage endpoints may include:

```text
GET    /api/policies
GET    /api/policies/{id}
POST   /api/policies
PUT    /api/policies/{id}
DELETE /api/policies/{id}
```

Policy-rule management may use:

```text
GET    /api/policies/{id}/rules
POST   /api/policies/{id}/rules
PUT    /api/policies/{id}/rules/{ruleId}
DELETE /api/policies/{id}/rules/{ruleId}
```

All policy management requires appropriate administrative authorization.

---

# 44. Booking API

Baseline:

```text
GET  /api/bookings
GET  /api/bookings/{id}
POST /api/bookings
POST /api/bookings/{id}/cancel
```

The general user endpoint should not provide unrestricted update/delete operations.

Booking is a workflow rather than generic CRUD.

---

# 45. Create Booking API

```text
POST /api/bookings
```

Request:

```json
{
    "resource_id": 12,
    "time_slot_id": 3,
    "booking_date": "2026-10-10",
    "purpose": "Group study",
    "notes": "Need projector"
}
```

The server determines:

* Current user
* Resource
* Time slot
* Availability
* Policy result
* Approval requirement
* Initial booking status

The client must not submit the authoritative:

```text
user_id
status
approval_status
approval_required
```

as trusted values.

---

# 46. Booking Creation Response

No approval required:

```json
{
    "success": true,
    "data": {
        "booking": {},
        "approval_required": false
    },
    "message": "Booking confirmed successfully."
}
```

Approval required:

```json
{
    "success": true,
    "data": {
        "booking": {},
        "approval_required": true
    },
    "message": "Booking submitted for approval."
}
```

The exact booking object fields are defined by the response DTO/resource serializer.

---

# 47. Booking Conflict Response

If the slot becomes unavailable before the transaction commits:

```http
409 Conflict
```

Example:

```json
{
    "success": false,
    "error": {
        "code": "BOOKING_CONFLICT",
        "message": "The selected time slot is no longer available.",
        "details": {}
    }
}
```

The frontend must refresh availability rather than assuming the original availability result remains valid.

---

# 48. Booking List API

```text
GET /api/bookings
```

Normal users should receive their own bookings by default.

Administrative/supervisory access may use additional filters according to policy.

Possible filters:

```text
status
resource_id
resource_type_id
location_id
date_from
date_to
user_id
```

A client cannot bypass ownership restrictions by adding:

```text
user_id=another_user
```

unless the requester is authorized.

---

# 49. Booking Detail API

```text
GET /api/bookings/{id}
```

Authorization must verify whether the authenticated user may view the booking.

Potentially:

```text
user → own booking
supervisor → authorized booking
admin → system booking
```

---

# 50. Booking Cancellation API

```text
POST /api/bookings/{id}/cancel
```

The service determines whether cancellation is permitted.

Possible rules:

* Booking exists.
* User owns it or has administrative authority.
* Booking is not already cancelled.
* Booking is not otherwise in a terminal state.
* Any time-based cancellation policy is satisfied.

The client must not directly set:

```text
status = cancelled
```

---

# 51. Approval API

Baseline:

```text
GET  /api/approvals
GET  /api/approvals/{id}
POST /api/approvals/{id}/approve
POST /api/approvals/{id}/reject
```

Approval actions require:

* Authentication
* RBAC
* ApprovalPolicy
* State validation
* Transaction
* Concurrency protection

---

# 52. Approval List API

```text
GET /api/approvals
```

Default supervisor behavior:

```text
pending approvals within authorized scope
```

Admin may have broader access.

The API must not expose approval records that the requester is not authorized to see.

---

# 53. Approve API

```text
POST /api/approvals/{id}/approve
```

Request body:

```json
{}
```

No client-provided approver ID is required.

The authenticated user is the approver.

The server must:

1. Authenticate.
2. Authorize.
3. Lock relevant records.
4. Verify pending state.
5. Prevent self-approval.
6. Update approval.
7. Update booking.
8. Commit.
9. Dispatch `BookingApproved`.

---

# 54. Reject API

```text
POST /api/approvals/{id}/reject
```

Request:

```json
{
    "reason": "The resource is reserved for an academic event."
}
```

The rejection reason is required unless the finalized business specification explicitly permits otherwise.

The server must validate its length and content.

---

# 55. Approval Conflict

If an approval has already been decided:

```http
409 Conflict
```

Example:

```json
{
    "success": false,
    "error": {
        "code": "APPROVAL_ALREADY_DECIDED",
        "message": "This approval request has already been decided.",
        "details": {}
    }
}
```

---

# 56. Notification API

Baseline:

```text
GET  /api/notifications
POST /api/notifications/{id}/read
POST /api/notifications/read-all
GET  /api/notifications/unread-count
```

Notifications belong to users.

---

# 57. Notification List API

```text
GET /api/notifications
```

Possible filters:

```text
is_read
type
```

Example:

```text
GET /api/notifications?is_read=false
```

Only the authenticated user's notifications may be returned.

---

# 58. Mark Notification Read

```text
POST /api/notifications/{id}/read
```

The server must verify ownership.

An attacker must not be able to mark another user's notification as read merely by changing the ID.

---

# 59. Mark All Notifications Read

```text
POST /api/notifications/read-all
```

The operation applies only to the authenticated user's notifications.

---

# 60. Unread Count

```text
GET /api/notifications/unread-count
```

Example:

```json
{
    "success": true,
    "data": {
        "count": 4
    }
}
```

This endpoint may be periodically called by the frontend.

---

# 61. Audit API

Audit logs are sensitive administrative information.

Possible endpoints:

```text
GET /api/audit-logs
GET /api/audit-logs/{id}
```

Access is restricted to authorized roles.

Users must not normally access system-wide audit logs.

---

# 62. Dashboard API

Dashboard endpoints may expose aggregated read-only data.

Possible structure:

```text
GET /api/dashboard/user
GET /api/dashboard/supervisor
GET /api/dashboard/admin
```

The exact metrics are defined in the dashboard phase.

Dashboard data must use the same business definitions as reports.

---

# 63. Report API

Baseline:

```text
GET /api/reports/bookings
GET /api/reports/resources/utilization
GET /api/reports/users/activity
GET /api/reports/approvals
GET /api/reports/peak-hours
```

Reports are read-only.

---

# 64. Report Query Parameters

Reports may accept:

```text
date_from
date_to
resource_id
resource_type_id
location_id
user_id
booking_status
approval_status
page
per_page
sort
direction
```

Not every report supports every parameter.

Unsupported parameters should either be ignored safely or rejected consistently according to the final validation strategy.

---

# 65. Booking Report

```text
GET /api/reports/bookings
```

Possible output:

```json
{
    "success": true,
    "data": {
        "summary": {
            "total": 120,
            "confirmed": 90,
            "pending": 15,
            "cancelled": 10,
            "rejected": 5
        },
        "items": []
    },
    "pagination": {
        "page": 1,
        "per_page": 20,
        "total": 120,
        "total_pages": 6
    }
}
```

---

# 66. Resource Utilization Report

```text
GET /api/reports/resources/utilization
```

May provide:

```text
resource
booking count
used slots
available slots
utilization percentage
```

The exact utilization formula must remain consistent across dashboard, report, and export.

---

# 67. User Activity Report

```text
GET /api/reports/users/activity
```

Access should be restricted appropriately.

Potential data:

```text
user
booking count
confirmed count
cancelled count
rejected count
activity period
```

---

# 68. Approval Report

```text
GET /api/reports/approvals
```

Possible summary:

```text
pending
approved
rejected
average decision time
```

---

# 69. Peak-Hour Report

```text
GET /api/reports/peak-hours
```

May include:

```text
peak slot
booking count
utilization
resource
date range
```

---

# 70. Export API

Export endpoints follow the report structure.

Conceptual:

```text
GET /api/reports/bookings/export?format=xlsx
GET /api/reports/bookings/export?format=pdf
```

Equivalent endpoints may be provided for other reports.

---

# 71. Export Rules

Exports must:

* Reuse report filtering semantics.
* Respect report authorization.
* Respect maximum row limits.
* Use safe filenames.
* Return correct content type.
* Never expose arbitrary server files.
* Never trust a client-provided filesystem path.

---

# 72. Export Content Types

Excel:

```text
application/vnd.openxmlformats-officedocument.spreadsheetml.sheet
```

PDF:

```text
application/pdf
```

The exact implementation library is defined in the export phase.

---

# 73. Export Authorization

Export permission is not automatically implied by viewing permission.

The policy may distinguish:

```text
view report
export report
```

This is particularly important for sensitive administrative reports.

---

# 74. AJAX Architecture

All frontend AJAX requests should use a shared helper.

Conceptually:

```javascript
Ajax.request({
    url: '/api/resources',
    method: 'GET',
    data: {...}
});
```

The exact helper API is an implementation detail, but its responsibilities are frozen below.

---

# 75. AJAX Helper Responsibilities

The shared AJAX helper should handle:

1. Base API URL.
2. CSRF token.
3. JSON headers.
4. JSON serialization.
5. JSON parsing.
6. Loading state.
7. Success handling.
8. Validation errors.
9. Authentication errors.
10. Authorization errors.
11. Conflict errors.
12. Generic server errors.
13. Optional redirect/reload behavior.

---

# 76. AJAX Helper Must Not

The AJAX helper must not contain feature-specific business logic.

Avoid:

```javascript
if (booking) {
    ...
}
```

inside the generic helper.

The helper handles transport concerns.

Feature-specific UI logic belongs to the relevant page/module.

---

# 77. CSRF with AJAX

State-changing AJAX requests must include the current CSRF token.

Possible implementation:

```http
X-CSRF-TOKEN: <token>
```

The exact transport mechanism is an implementation detail.

The important contract is:

```text
GET → no state mutation
POST/PUT/PATCH/DELETE → CSRF protected
```

---

# 78. CSRF Token Lifecycle

The token may be obtained from:

```text
GET /api/auth/me
```

or an equivalent server-rendered bootstrap value.

The frontend stores the token in an appropriate in-memory/page-level location.

The token must not be logged.

---

# 79. AJAX Authentication Failure

If the API returns:

```http
401
```

the AJAX helper should:

1. Stop the current operation.
2. Notify the page/application.
3. Redirect to login or trigger the application authentication flow.

The exact redirect behavior may depend on whether the request originated from a public or authenticated page.

---

# 80. AJAX Authorization Failure

For:

```http
403
```

the helper should expose the error to the page-level handler.

The page may show:

```text
You do not have permission to perform this action.
```

The helper must not automatically reload the entire page unless explicitly configured.

---

# 81. AJAX Validation Failure

For:

```http
422
```

the helper should expose:

```text
error.message
error.details.fields
```

The page-specific form handler may display field-level messages.

---

# 82. AJAX Conflict Handling

For:

```http
409
```

the page should show a business conflict message.

For booking conflicts, the UI should generally refresh availability.

Example:

```text
Booking conflict
      ↓
Show message
      ↓
Refresh availability
      ↓
Ask user to choose another slot
```

---

# 83. AJAX Loading State

The shared helper should support loading indicators.

Examples:

```text
button disabled
spinner displayed
table loading state
modal loading state
```

The implementation must prevent accidental duplicate submissions where appropriate.

---

# 84. Double Submission Protection

The frontend should prevent obvious duplicate submissions.

Example:

```text
User clicks "Book"
      ↓
Disable button
      ↓
Send request
      ↓
Receive response
      ↓
Re-enable button
```

This is only a UX improvement.

The backend must still protect against duplicate/concurrent requests.

---

# 85. AJAX Timeout

AJAX requests should have a reasonable timeout.

Timeouts must be handled as transport failures rather than assumed business failures.

The UI should allow the user to retry safely.

---

# 86. Network Failure

For network failure:

```text
No HTTP response
```

the helper should expose a standardized client-side error.

Example:

```text
Unable to connect to the server. Please try again.
```

The frontend must not assume that a failed network request means the database transaction did not commit.

For state-changing operations, the UI may need to refresh server state before retrying.

---

# 87. API Idempotency

GET requests should be safe and repeatable.

State-changing actions such as:

```text
booking creation
approval
rejection
cancellation
```

must be protected by server-side state validation and database constraints.

A future idempotency-key mechanism may be introduced if required, but it is not mandatory for the baseline implementation.

---

# 88. Booking Retry Rule

If the client times out while creating a booking, it must not blindly create another booking.

The client should:

1. Refresh current state where practical.
2. Check whether the booking was created.
3. Retry only when appropriate.

The backend remains authoritative.

---

# 89. API Ownership Rules

Normal user:

```text
Own profile-related data
Own bookings
Own notifications
Own allowed reports
```

Supervisor:

```text
Normal user capabilities
+
Authorized approvals
+
Authorized operational data
```

Admin:

```text
System-wide management
+
System-wide authorized reports
+
Audit access
```

The exact permission matrix is defined by the RBAC specification.

---

# 90. IDOR Protection

Every endpoint receiving an object ID must perform authorization.

Examples:

```text
/api/bookings/{id}
/api/notifications/{id}
/api/approvals/{id}
/api/users/{id}
/api/resources/{id}
```

The server must not trust the ID merely because it is syntactically valid.

---

# 91. API Security Rules

Every protected endpoint must consider:

```text
Authentication
Authorization
CSRF
Input validation
Output escaping/encoding
IDOR protection
Rate limiting where appropriate
```

State-changing operations additionally require concurrency-safe business logic.

---

# 92. API and Database Separation

API response objects must not be direct dumps of database rows by default.

For example, a user response should not accidentally expose:

```text
password_hash
internal tokens
sensitive audit information
```

Use response mapping/DTOs where appropriate.

---

# 93. API and Business Logic Separation

The API layer must not determine business outcomes.

For example, the frontend should not decide:

```text
status = confirmed
approval_required = false
```

The server determines these values.

---

# 94. API Error Logging

The server should log unexpected internal errors.

The API response should contain only safe information.

Example internal log:

```text
BookingService failed
Exception: ...
Trace: ...
```

Client response:

```json
{
    "success": false,
    "error": {
        "code": "INTERNAL_ERROR",
        "message": "An unexpected error occurred."
    }
}
```

---

# 95. API Rate Limiting

Rate limiting is not required for every endpoint in the baseline implementation.

If introduced, priority endpoints include:

```text
login
password-related operations
email-triggering operations
high-cost reports
exports
```

The exact implementation may be added later without changing the core API contract.

---

# 96. API Endpoint Summary

## Authentication

```text
POST /api/auth/login
POST /api/auth/logout
GET  /api/auth/me
```

## Users

```text
GET    /api/users
GET    /api/users/{id}
POST   /api/users
PUT    /api/users/{id}
DELETE /api/users/{id}
```

## Roles

```text
GET /api/roles
GET /api/roles/{id}
```

## User Roles

```text
POST   /api/users/{id}/roles
DELETE /api/users/{id}/roles/{roleId}
```

## Resource Types

```text
GET    /api/resource-types
GET    /api/resource-types/{id}
POST   /api/resource-types
PUT    /api/resource-types/{id}
DELETE /api/resource-types/{id}
```

## Locations

```text
GET    /api/locations
GET    /api/locations/{id}
POST   /api/locations
PUT    /api/locations/{id}
DELETE /api/locations/{id}
```

## Resources

```text
GET    /api/resources
GET    /api/resources/{id}
POST   /api/resources
PUT    /api/resources/{id}
DELETE /api/resources/{id}
GET    /api/resources/{id}/availability
```

## Time Slots

```text
GET    /api/time-slots
GET    /api/time-slots/{id}
POST   /api/time-slots
PUT    /api/time-slots/{id}
DELETE /api/time-slots/{id}
```

## Policies

```text
GET    /api/policies
GET    /api/policies/{id}
POST   /api/policies
PUT    /api/policies/{id}
DELETE /api/policies/{id}

GET    /api/policies/{id}/rules
POST   /api/policies/{id}/rules
PUT    /api/policies/{id}/rules/{ruleId}
DELETE /api/policies/{id}/rules/{ruleId}
```

## Bookings

```text
GET  /api/bookings
GET  /api/bookings/{id}
POST /api/bookings
POST /api/bookings/{id}/cancel
```

## Approvals

```text
GET  /api/approvals
GET  /api/approvals/{id}
POST /api/approvals/{id}/approve
POST /api/approvals/{id}/reject
```

## Notifications

```text
GET  /api/notifications
POST /api/notifications/{id}/read
POST /api/notifications/read-all
GET  /api/notifications/unread-count
```

## Audit

```text
GET /api/audit-logs
GET /api/audit-logs/{id}
```

## Dashboard

```text
GET /api/dashboard/user
GET /api/dashboard/supervisor
GET /api/dashboard/admin
```

## Reports

```text
GET /api/reports/bookings
GET /api/reports/resources/utilization
GET /api/reports/users/activity
GET /api/reports/approvals
GET /api/reports/peak-hours
```

## Exports

```text
GET /api/reports/bookings/export
GET /api/reports/resources/utilization/export
GET /api/reports/users/activity/export
GET /api/reports/approvals/export
GET /api/reports/peak-hours/export
```

---

# 97. Endpoint Naming Rules

Use:

```text
/api/resources
/api/resources/{id}
/api/resources/{id}/availability
```

For workflow actions:

```text
/api/bookings/{id}/cancel
/api/approvals/{id}/approve
/api/approvals/{id}/reject
```

Avoid unnecessarily verb-heavy endpoints:

```text
/api/createBooking
/api/getBookings
/api/approveBooking
```

---

# 98. API Route Ownership

Each endpoint must map to one clear application responsibility.

Example:

```text
/api/bookings
        ↓
BookingController

/api/approvals
        ↓
BookingApprovalController

/api/notifications
        ↓
NotificationController
```

The exact controller split may be adjusted if it remains consistent with the architecture.

---

# 99. Frontend Module Contract

Each AJAX-driven page/module should have:

```text
HTML structure
AJAX operations
UI state handlers
Validation display
Success handling
Error handling
Loading handling
```

Example:

```text
resources.js
    ↓
Resource API
    ↓
ResourceService
```

Frontend modules should not know SQL or PHP implementation details.

---

# 100. AJAX Module Pattern

Recommended conceptual structure:

```javascript
const ResourcePage = {
    init() {
        this.bindEvents();
        this.load();
    },

    bindEvents() {
        // UI events
    },

    load() {
        // AJAX call
    },

    render(data) {
        // UI rendering
    },

    showErrors(error) {
        // UI error handling
    }
};
```

This is a frontend organization guideline, not a strict framework requirement.

---

# 101. Shared AJAX Helper Pattern

Conceptually:

```javascript
Ajax.request({
    url: '/api/resources',
    method: 'GET',
    data: {
        page: 1
    },

    success(response) {
        // feature-specific handling
    },

    error(error) {
        // feature-specific handling
    }
});
```

The helper should centralize transport behavior.

---

# 102. AJAX Response Handling

Feature modules should receive normalized responses.

Success:

```text
response.success === true
```

Failure:

```text
response.success === false
```

The frontend must not depend on arbitrary PHP exception messages.

---

# 103. Form Error Mapping

A validation response may contain:

```json
{
    "success": false,
    "error": {
        "code": "VALIDATION_ERROR",
        "message": "The request contains invalid data.",
        "details": {
            "fields": {
                "name": [
                    "The name is required."
                ],
                "capacity": [
                    "Capacity must be greater than zero."
                ]
            }
        }
    }
}
```

The frontend can map:

```text
fields.name
fields.capacity
```

to corresponding form controls.

---

# 104. Empty Collection Response

An empty collection is still a successful response.

Example:

```json
{
    "success": true,
    "data": [],
    "pagination": {
        "page": 1,
        "per_page": 20,
        "total": 0,
        "total_pages": 0
    }
}
```

The frontend should display an empty state rather than treating this as an error.

---

# 105. Empty Report

An empty report is valid.

Example:

```json
{
    "success": true,
    "data": {
        "summary": {},
        "items": []
    },
    "pagination": {
        "page": 1,
        "per_page": 20,
        "total": 0,
        "total_pages": 0
    }
}
```

---

# 106. API Caching

Authenticated business endpoints should not be cached by browsers/proxies unless explicitly designed for it.

Sensitive responses should use appropriate cache-control headers.

---

# 107. API Security Headers

The application should use appropriate security-related HTTP headers where practical.

At minimum, sensitive authenticated responses should avoid unintended caching.

The exact header set is finalized during the security hardening phase.

---

# 108. API Testing Contract

Every API endpoint should eventually have tests covering:

1. Happy path.
2. Invalid input.
3. Unauthenticated access.
4. Unauthorized access.
5. IDOR attempt where relevant.
6. Missing entity.
7. Conflict/state error where relevant.
8. Database failure handling where practical.
9. Response structure.

---

# 109. CRUD API Testing

For CRUD resources:

```text
LIST
GET
CREATE
UPDATE
DELETE/DEACTIVATE
```

Test:

```text
valid request
invalid request
unauthorized request
missing record
duplicate data
invalid ID
```

---

# 110. Booking API Testing

Booking API tests must additionally cover:

```text
available slot
double booking
peak-hour limit
approval required
approval not required
inactive resource
invalid time slot
past date
unauthorized booking access
cancellation
concurrent booking attempts
```

---

# 111. Approval API Testing

Approval tests must cover:

```text
pending approval
approve
reject
missing rejection reason
already approved
already rejected
cancelled booking
unauthorized supervisor
self-approval
concurrent approval attempts
```

---

# 112. Notification API Testing

Tests must cover:

```text
list own notifications
read own notification
cannot read another user's notification
read all
unread count
empty notifications
```

---

# 113. Report API Testing

Tests must cover:

```text
authorization
date filters
resource filters
user filters
status filters
pagination
sorting
empty report
large result set
data correctness
```

---

# 114. Export API Testing

Tests must cover:

```text
authorization
correct filters
correct report data
Excel output
PDF output
safe filename
large export limits
empty export
unauthorized export
```

---

# 115. Backward Compatibility Rule

Once an API endpoint is implemented and consumed by the frontend, changes should preserve its contract unless explicitly versioned or approved.

Changes requiring review include:

* Renaming fields
* Changing field types
* Changing response structure
* Changing status codes
* Changing endpoint paths
* Changing authorization semantics

---

# 116. API Contract Change Process

If an endpoint must change:

```text
1. Update specification
2. Update API contract
3. Identify frontend consumers
4. Update backend
5. Update frontend
6. Update tests
7. Verify all role flows
```

Do not silently change API behavior to fix one implementation problem.

---

# 117. Frozen API Decisions

The following are frozen:

1. API base path is `/api`.
2. APIs use REST-style conventions.
3. JSON is the standard API representation.
4. Successful responses use `"success": true`.
5. Error responses use `"success": false`.
6. Errors contain a machine-readable code.
7. Validation errors use field-level details where applicable.
8. Pagination uses `page` and `per_page`.
9. Sorting uses an allow-list.
10. Search/filter values are validated server-side.
11. Protected state-changing requests require CSRF protection.
12. Authentication is session-based.
13. Authorization is enforced server-side.
14. Object IDs never imply authorization.
15. Booking is a workflow, not unrestricted CRUD.
16. Approval is a workflow, not unrestricted CRUD.
17. Booking conflict is handled as a server-side concurrency concern.
18. Availability information is advisory; booking transaction is authoritative.
19. Notifications belong to authenticated users.
20. Reports are read-only.
21. Exports reuse report definitions.
22. AJAX uses a shared helper.
23. Feature-specific logic remains outside the generic AJAX helper.
24. Client-side validation is never authoritative.
25. Internal errors must not expose sensitive implementation details.
26. API contracts must remain stable once consumed by frontend modules.

This document is the baseline contract between the frontend, HTTP layer, application services, and backend implementation.
