# 12 — Error & Response Conventions

## 1. Purpose

This document defines the application's standard conventions for:

* HTTP responses
* API success responses
* API error responses
* validation errors
* authentication errors
* authorization errors
* business-rule errors
* database errors
* transaction failures
* concurrency conflicts
* exceptions
* logging
* frontend error handling
* user-facing error messages
* internal error messages
* security-related error disclosure

The objective is to ensure that every layer of the application handles errors consistently.

---

# 2. Core Principles

The application follows these principles:

1. **Controllers do not contain error-handling business logic.**
2. **Services own business workflow errors.**
3. **Repositories report persistence failures without deciding business behavior.**
4. **Validators report input validation failures.**
5. **Policies report authorization/business-rule decisions.**
6. **Middleware handles request-level security failures.**
7. **The API always returns a predictable response structure.**
8. **Internal implementation details are never exposed to clients.**
9. **Database exceptions must not be displayed directly to users.**
10. **Transactions must rollback when the primary business operation fails.**
11. **Post-commit side-effect failures must not rollback the completed business transaction.**
12. **HTTP status codes must represent the general category of failure correctly.**
13. **Frontend code must handle errors using the standardized API contract.**
14. **Logs contain enough technical information for debugging without exposing secrets.**

---

# 3. Response Architecture

The application uses two primary response categories:

```text id="4d8i1f"
Success Response
Error Response
```

The standard API envelope is:

```text id="q9h2sv"
{
    "success": true,
    "data": {}
}
```

or:

```text id="17mlg2"
{
    "success": false,
    "error": {
        "code": "...",
        "message": "...",
        "details": {}
    }
}
```

The response format must remain consistent across all API controllers.

---

# 4. Success Response

## 4.1 Standard Success

```json id="a6q0x3"
{
    "success": true,
    "data": {
        "id": 123,
        "name": "Study Room A"
    }
}
```

The `data` property contains the actual response payload.

---

# 5. Collection Response

Collection endpoints should return a consistent structure.

Example:

```json id="u2c8z6"
{
    "success": true,
    "data": {
        "items": [
            {
                "id": 1,
                "name": "Study Room A"
            },
            {
                "id": 2,
                "name": "Study Room B"
            }
        ],
        "pagination": {
            "page": 1,
            "per_page": 20,
            "total": 42,
            "total_pages": 3
        }
    }
}
```

The exact pagination structure must remain consistent across:

* resources
* bookings
* approvals
* notifications
* audit logs
* reports
* administrative lists

---

# 6. Empty Collection

An empty result is a successful response.

Example:

```json id="2k8l3w"
{
    "success": true,
    "data": {
        "items": [],
        "pagination": {
            "page": 1,
            "per_page": 20,
            "total": 0,
            "total_pages": 0
        }
    }
}
```

It must not return:

```text id="r24n5c"
404
```

merely because no records exist.

---

# 7. Create Response

Successful creation should normally use:

```text id="3e0d76"
HTTP 201 Created
```

Example:

```json id="9t6k2p"
{
    "success": true,
    "data": {
        "id": 123,
        "name": "Study Room A"
    }
}
```

The response may optionally include:

```text id="dr9h6f"
message
```

when a user-facing confirmation is useful.

---

# 8. Update Response

Successful update normally uses:

```text id="9uy8xk"
HTTP 200 OK
```

Example:

```json id="6vpxa0"
{
    "success": true,
    "data": {
        "id": 123,
        "name": "Updated Study Room"
    }
}
```

---

# 9. Action Response

Workflow actions such as:

```text id="ajx5b5"
Cancel booking
Approve booking
Reject booking
Mark notification as read
```

normally use:

```text id="21m7a4"
HTTP 200 OK
```

Example:

```json id="j3h8de"
{
    "success": true,
    "data": {
        "booking": {
            "id": 123,
            "status": "cancelled"
        }
    }
}
```

---

# 10. Delete Response

When an operation permanently removes an allowed record, the API may return:

```text id="8h4z4h"
HTTP 204 No Content
```

If the project requires a JSON response for frontend consistency, it may instead use:

```text id="j3d9ef"
HTTP 200 OK
```

with:

```json id="b5y8ae"
{
    "success": true,
    "data": null
}
```

The implementation should choose one convention and apply it consistently.

For this project, **JSON `200 OK` is preferred for AJAX consistency unless a true no-content response is specifically useful.**

---

# 11. Standard Error Response

All API errors use:

```json id="44ozuk"
{
    "success": false,
    "error": {
        "code": "ERROR_CODE",
        "message": "Human-readable message.",
        "details": {}
    }
}
```

Required fields:

```text id="4zq3h6"
success
error.code
error.message
```

`details` is optional but should be included when structured information is useful.

---

# 12. Error Code Naming

Error codes use:

```text id="w6xxrq"
UPPER_SNAKE_CASE
```

Examples:

```text id="4a8vfl"
VALIDATION_ERROR
AUTHENTICATION_REQUIRED
INVALID_CREDENTIALS
FORBIDDEN
RESOURCE_NOT_FOUND
BOOKING_CONFLICT
BOOKING_NOT_CANCELLABLE
APPROVAL_NOT_PENDING
SELF_APPROVAL_FORBIDDEN
POLICY_VIOLATION
CSRF_TOKEN_INVALID
METHOD_NOT_ALLOWED
INTERNAL_SERVER_ERROR
```

Error codes are stable machine-readable identifiers.

Frontend JavaScript must not depend on human-readable error messages for logic when a code is available.

---

# 13. HTTP Status Code Mapping

The baseline mapping is:

| HTTP Status | Meaning                                               |
| ----------- | ----------------------------------------------------- |
| 200         | Successful operation                                  |
| 201         | Resource successfully created                         |
| 204         | Successful operation with no response body, if used   |
| 400         | Malformed or invalid HTTP request                     |
| 401         | Authentication required/failed                        |
| 403         | Authenticated but not authorized                      |
| 404         | Resource or route not found                           |
| 405         | HTTP method not allowed                               |
| 409         | Business/resource conflict                            |
| 419         | Optional CSRF/session-specific convention if required |
| 422         | Validation failure                                    |
| 429         | Rate limit exceeded, if implemented                   |
| 500         | Unexpected server error                               |
| 503         | Service temporarily unavailable, if applicable        |

The project should avoid inventing unnecessary status codes.

---

# 14. 400 Bad Request

Use `400` when the request itself is malformed or cannot be interpreted correctly.

Examples:

* malformed JSON
* invalid request structure
* unsupported request format
* missing required protocol-level information

Example:

```json id="3u1h2b"
{
    "success": false,
    "error": {
        "code": "MALFORMED_REQUEST",
        "message": "The request could not be processed.",
        "details": {}
    }
}
```

Do not use `400` for ordinary field validation.

Use `422` for semantic validation failures.

---

# 15. 401 Unauthorized

Use `401` when authentication is required but the request does not have a valid authenticated session.

Examples:

```text id="h2j78g"
No active session
Expired session
Invalid authentication state
```

Example:

```json id="7c9l0v"
{
    "success": false,
    "error": {
        "code": "AUTHENTICATION_REQUIRED",
        "message": "Please log in to continue.",
        "details": {}
    }
}
```

The response must not reveal unnecessary authentication details.

---

# 16. Invalid Credentials

Login failure should normally use:

```text id="n9d3sm"
HTTP 401
```

Example:

```json id="9x0q3v"
{
    "success": false,
    "error": {
        "code": "INVALID_CREDENTIALS",
        "message": "Invalid email or password.",
        "details": {}
    }
}
```

The system must not reveal whether:

```text id="c5f3v4"
the email exists
the account is inactive
the password was wrong
```

when such distinctions could assist account enumeration.

---

# 17. 403 Forbidden

Use `403` when the user is authenticated but lacks permission.

Example:

```json id="7h6y5x"
{
    "success": false,
    "error": {
        "code": "FORBIDDEN",
        "message": "You do not have permission to perform this action.",
        "details": {}
    }
}
```

Examples:

* normal user attempts admin operation
* unauthorized supervisor approval
* user accesses another user's notification
* user attempts to access another user's booking
* unauthorized report access

---

# 18. 404 Not Found

Use `404` when the requested route or resource does not exist.

Example:

```json id="5f7q1a"
{
    "success": false,
    "error": {
        "code": "RESOURCE_NOT_FOUND",
        "message": "The requested resource was not found.",
        "details": {}
    }
}
```

The API should avoid exposing sensitive information through overly detailed not-found messages.

---

# 19. IDOR Protection

Object IDs supplied by the client must never automatically imply access.

For example:

```text id="4z0v6s"
/api/bookings/123
```

must verify that the authenticated user may access booking `123`.

If the user has no permission, the application must not expose booking data.

Depending on the security design, the application may return:

```text id="2x6j1s"
403 Forbidden
```

or a carefully chosen `404` to avoid revealing the existence of the resource.

The policy must be consistent across the application.

---

# 20. 405 Method Not Allowed

Use `405` when the route exists but the HTTP method is unsupported.

Example:

```json id="y8f2x7"
{
    "success": false,
    "error": {
        "code": "METHOD_NOT_ALLOWED",
        "message": "The requested HTTP method is not supported.",
        "details": {}
    }
}
```

The router should handle this centrally where practical.

---

# 21. 409 Conflict

Use `409` when the request is valid but conflicts with current application state.

This is particularly important for booking operations.

Examples:

```text id="qg8h5t"
Booking time slot already taken
Duplicate active booking
Concurrent booking conflict
Approval already processed
Booking already cancelled
Resource state changed
```

Example:

```json id="2e6s0d"
{
    "success": false,
    "error": {
        "code": "BOOKING_CONFLICT",
        "message": "The selected time slot is no longer available.",
        "details": {
            "resource_id": 10,
            "booking_date": "2026-10-05",
            "time_slot_id": 3
        }
    }
}
```

The frontend should refresh availability after a booking conflict.

---

# 22. Booking State Errors

Booking workflow violations should have dedicated error codes where useful.

Examples:

```text id="j4v9d2"
BOOKING_NOT_FOUND
BOOKING_NOT_CANCELLABLE
BOOKING_ALREADY_CANCELLED
BOOKING_ALREADY_REJECTED
BOOKING_CONFLICT
BOOKING_POLICY_VIOLATION
```

Example:

```json id="d7u1n3"
{
    "success": false,
    "error": {
        "code": "BOOKING_NOT_CANCELLABLE",
        "message": "This booking cannot be cancelled.",
        "details": {}
    }
}
```

The frontend can use the code to update the UI appropriately.

---

# 23. Approval Errors

Approval workflow errors should use explicit codes.

Examples:

```text id="1z4r0q"
APPROVAL_NOT_FOUND
APPROVAL_NOT_PENDING
SELF_APPROVAL_FORBIDDEN
APPROVAL_NOT_AUTHORIZED
BOOKING_NOT_APPROVABLE
APPROVAL_CONFLICT
```

Example:

```json id="5v0f2n"
{
    "success": false,
    "error": {
        "code": "APPROVAL_NOT_PENDING",
        "message": "This approval request has already been decided.",
        "details": {}
    }
}
```

---

# 24. Policy Errors

Business policy violations should not be treated as server failures.

Examples:

```text id="z2q4w6"
PEAK_HOUR_LIMIT_EXCEEDED
BOOKING_POLICY_VIOLATION
RESOURCE_REQUIRES_APPROVAL
ROLE_BOOKING_RESTRICTED
RESOURCE_NOT_BOOKABLE
```

Where appropriate, policy evaluation may return structured details.

Example:

```json id="8k2s4q"
{
    "success": false,
    "error": {
        "code": "PEAK_HOUR_LIMIT_EXCEEDED",
        "message": "You have reached the maximum number of peak-hour bookings allowed for this period.",
        "details": {
            "limit": 2,
            "current_count": 2
        }
    }
}
```

The details must not expose internal implementation information.

---

# 25. 422 Validation Error

Use `422` when input is structurally valid but fails application validation.

Example:

```json id="w3k9p5"
{
    "success": false,
    "error": {
        "code": "VALIDATION_ERROR",
        "message": "Please correct the highlighted fields.",
        "details": {
            "fields": {
                "purpose": [
                    "Purpose is required."
                ],
                "booking_date": [
                    "Booking date must be today or later."
                ]
            }
        }
    }
}
```

Field errors must be represented by input field name.

---

# 26. Validation Error Structure

The standard structure is:

```text id="a8h5s0"
error.details.fields
```

Example:

```json id="2r0k6q"
{
    "fields": {
        "email": [
            "Email is required.",
            "Email format is invalid."
        ],
        "password": [
            "Password must be at least 8 characters."
        ]
    }
}
```

Multiple messages may exist for one field.

---

# 27. Validation Rules

Validation must occur server-side.

Typical validation checks include:

```text id="e5p1n2"
Required fields
Type
Length
Format
Range
Allowed values
Date validity
Relationship existence
Business-specific input constraints
```

Validation must not trust HTML attributes such as:

```text id="g0n8cx"
required
maxlength
pattern
min
max
```

These are UX aids only.

---

# 28. Authentication vs Authorization

The distinction must remain clear.

```text id="3j0h2c"
Authentication
= Who are you?

Authorization
= Are you allowed to do this?
```

Therefore:

```text id="7n1j3h"
401 = not authenticated
403 = authenticated but forbidden
```

---

# 29. CSRF Errors

Invalid or missing CSRF tokens must be rejected.

Example:

```json id="5v7s1m"
{
    "success": false,
    "error": {
        "code": "CSRF_TOKEN_INVALID",
        "message": "The security token is invalid or has expired.",
        "details": {}
    }
}
```

The implementation may use:

```text
419
```

for CSRF-specific handling, or:

```text
403
```

if the project uses standard authorization semantics.

The chosen implementation must be consistent.

For this project, **403 is preferred unless a dedicated 419 convention provides a clear implementation benefit.**

---

# 30. Database Errors

Database exceptions must never be returned directly to users.

Never expose:

```text id="4s7g9d"
SQL statements
table names
column names
database usernames
database hosts
PDO exception messages
stack traces
```

Bad:

```text id="0q2m7w"
SQLSTATE[23505]: duplicate key value violates unique constraint ...
```

Good:

```json id="r6x1z4"
{
    "success": false,
    "error": {
        "code": "DATABASE_ERROR",
        "message": "The operation could not be completed.",
        "details": {}
    }
}
```

The technical exception is logged internally.

---

# 31. Database Constraint Errors

Some database constraint violations may represent expected business conflicts.

Example:

```text id="p0j4s2"
Partial unique booking constraint
```

The application may translate a known constraint violation into:

```text
409 BOOKING_CONFLICT
```

rather than:

```text
500 DATABASE_ERROR
```

This translation must be deliberate and limited to recognized constraints.

Unknown database failures remain internal server errors.

---

# 32. Transaction Failures

Business operations that use transactions must follow:

```text id="3t4r7s"
BEGIN
  operation
  operation
  operation
COMMIT
```

If a primary operation fails:

```text id="h8w2k1"
ROLLBACK
```

Then return the appropriate error.

Example:

```text id="x6d9v0"
Booking creation fails
        ↓
ROLLBACK
        ↓
Return 4xx if expected business failure
or
Return 500 if unexpected failure
```

The user must never receive a success response when the transaction was rolled back.

---

# 33. Transaction Error Classification

Expected transactional business failures:

```text id="v8c3p0"
409 conflict
422 validation
403 authorization
```

Unexpected transactional failures:

```text id="a4m6n8"
500 internal server error
```

The service layer determines the appropriate application exception.

---

# 34. Post-Commit Event Errors

The booking/approval transaction and its side effects have different failure boundaries.

Required flow:

```text id="v6r8y1"
BEGIN
   business operation
COMMIT
   ↓
Dispatch event
   ↓
Notification
Email
Audit
```

If notification or email fails:

```text id="q4p8n1"
booking remains successful
```

The primary transaction must not be rolled back after commit.

---

# 35. Notification Failure

Example:

```text id="m3d6p8"
Booking successfully created
        ↓
COMMIT
        ↓
Notification observer fails
```

The API should still return booking success.

The failure must be logged.

Example internal log:

```text id="x9w4q2"
Event: BookingCreated
Observer: NotificationObserver
Result: Failure
```

The user should not receive a misleading:

```text
"Booking failed"
```

when the booking actually succeeded.

---

# 36. Email Failure

Email failure follows the same principle.

```text id="y7s2k4"
Booking committed
        ↓
Email sending fails
        ↓
Booking remains successful
```

The user may optionally receive:

```text
Booking confirmed successfully.
```

without exposing SMTP/provider details.

The technical failure is logged.

---

# 37. Observer Failure Isolation

Observers should fail independently where practical.

Example:

```text id="m4s8x2"
BookingCreated
      ↓
EventDispatcher
      ├── NotificationObserver → success
      ├── EmailObserver        → failure
      └── AuditObserver        → success
```

Email failure must not prevent:

```text
NotificationObserver
AuditObserver
```

from executing.

The EventDispatcher must define a consistent failure-isolation strategy.

---

# 38. Internal Exceptions

The application should use typed application exceptions where useful.

Conceptual categories:

```text id="n2v7c4"
ApplicationException
ValidationException
AuthenticationException
AuthorizationException
NotFoundException
ConflictException
PolicyViolationException
DatabaseException
TransactionException
```

The exact class hierarchy is finalized during implementation.

Exceptions should communicate meaning between layers.

---

# 39. Exception Translation

Lower-level exceptions should be translated at appropriate boundaries.

Example:

```text id="z8f2m5"
PDOException
    ↓
Repository / infrastructure boundary
    ↓
DatabaseException
    ↓
Service / application boundary
    ↓
Appropriate API error
```

The raw PDO exception must not leak into the controller response.

---

# 40. Controller Error Handling

Controllers should not contain large `try/catch` blocks for every individual business condition.

Preferred structure:

```text id="c5s7n1"
Controller
    ↓
Service
    ↓
throws known application exception
    ↓
central error handler
    ↓
Response
```

The controller may catch a narrowly defined exception when a specific response mapping genuinely belongs there, but centralized handling is preferred.

---

# 41. Global Error Handler

A centralized application error handler should handle:

```text id="w1x6c3"
Expected application exceptions
Unexpected exceptions
PHP errors converted to exceptions where configured
JSON API responses
HTML page errors
```

For API requests:

```text id="r5v2n8"
Return JSON
```

For page requests:

```text id="d4j7k0"
Render appropriate error page
```

The handler must determine the response type without duplicating business logic.

---

# 42. Unexpected Errors

Unexpected errors return:

```text id="q2z9x6"
HTTP 500
```

Example:

```json id="e7c1m4"
{
    "success": false,
    "error": {
        "code": "INTERNAL_SERVER_ERROR",
        "message": "An unexpected error occurred. Please try again later.",
        "details": {}
    }
}
```

Never expose:

```text id="p3s8w2"
stack trace
file path
line number
SQL
class names
environment variables
credentials
```

to normal users.

---

# 43. Development vs Production Error Disclosure

## Development

Developers may enable detailed logging and debugging tools.

However, even during development, API contracts should remain predictable where possible.

## Production

Production must:

* disable detailed error display
* hide stack traces
* hide filesystem paths
* hide database errors
* hide environment variables
* hide credentials
* return generic internal-error messages

---

# 44. Logging Levels

The application should conceptually support:

```text id="k5x8r2"
DEBUG
INFO
WARNING
ERROR
CRITICAL
```

Not every PHP warning needs to become a user-facing error.

---

# 45. Logging Rules

Logs should contain enough information to diagnose failures.

Useful fields:

```text id="v2n6j8"
timestamp
severity
request ID / correlation ID if implemented
user ID when available
route
HTTP method
error code
exception type
technical message
context
```

Sensitive values must not be logged.

---

# 46. Sensitive Data Never Logged

Never log:

```text id="x1b7q9"
Passwords
Password hashes
Session IDs
CSRF tokens
API secrets
SMTP passwords
Database passwords
Full authentication headers
Credit-card information
Other secrets
```

If request data is logged for debugging, sensitive fields must be redacted.

---

# 47. Request Correlation ID

A request/correlation identifier is recommended.

Example:

```text id="m7x4q1"
X-Request-ID: 01J...
```

If implemented, it should appear in:

* server logs
* error logs
* optionally error responses

Example:

```json id="z5s1n8"
{
    "success": false,
    "error": {
        "code": "INTERNAL_SERVER_ERROR",
        "message": "An unexpected error occurred.",
        "details": {
            "request_id": "01J..."
        }
    }
}
```

The request ID must not contain sensitive information.

If the project does not implement request IDs, this feature is optional and should not delay core functionality.

---

# 48. User-Facing Message Rules

Messages should be:

* clear
* concise
* actionable where possible
* non-technical
* safe to display

Good:

```text id="d7k3m2"
The selected time slot is no longer available.
```

Bad:

```text id="h5q9s1"
PDOException: SQLSTATE[23505] ...
```

Good:

```text id="q4v8n2"
You do not have permission to approve this booking.
```

Bad:

```text id="x6j1p9"
RoleMiddleware::handle() denied because role_id 2 was missing.
```

---

# 49. Frontend Error Handling Contract

The shared AJAX helper should normalize errors into a predictable JavaScript structure.

Conceptually:

```text id="5x2n8q"
{
    status: 422,
    code: "VALIDATION_ERROR",
    message: "Please correct the highlighted fields.",
    details: {
        fields: {}
    }
}
```

Page-specific JavaScript should then determine how to display the error.

The AJAX helper should not contain business-specific messages such as:

```text id="k4w6r1"
"Booking is not allowed during peak hours."
```

That belongs to the API response.

---

# 50. Frontend Handling by Status

Baseline behavior:

| Status | Frontend Behavior                       |
| ------ | --------------------------------------- |
| 400    | Show request error                      |
| 401    | Notify/redirect to login                |
| 403    | Show permission error                   |
| 404    | Show not-found state                    |
| 409    | Show conflict and refresh relevant data |
| 422    | Display field validation errors         |
| 429    | Show retry/rate-limit message           |
| 500    | Show generic server error               |
| 503    | Show temporary-unavailable message      |

---

# 51. Network Errors

A network failure is different from an API error.

Example:

```text id="m9r4w2"
Browser
   ↓
AJAX request
   X
Network failure
```

The frontend should display:

```text id="v6k1s3"
Unable to connect to the server. Please check your connection and try again.
```

It must not assume that the operation definitely failed.

This is particularly important for:

```text id="a3x7n9"
booking
approval
cancellation
```

because the server may have completed the operation even if the response was lost.

The UI should refresh authoritative server state before retrying consequential operations.

---

# 52. Duplicate Submission Protection

The frontend should disable submit buttons while a request is pending.

Example:

```text id="j7p2c5"
[Approve]
```

becomes:

```text id="n4x8m1"
[Approving...]
```

However, this is not sufficient protection.

The backend must also prevent:

```text id="k8s3v0"
duplicate approval
duplicate cancellation
duplicate booking
```

through state validation, constraints, transactions, or idempotency mechanisms where appropriate.

---

# 53. Concurrency Errors

Concurrent operations should produce controlled responses.

Example:

```text id="z2c6m9"
User A selects slot
User B selects same slot
User A books
User B books
```

The database constraint/transaction logic ensures only one succeeds.

The losing request should receive:

```text id="u8x1p4"
409 BOOKING_CONFLICT
```

rather than:

```text
500
```

when the conflict is a recognized expected condition.

---

# 54. Booking Error Flow

The standard booking error flow is:

```text id="r1w5j8"
Request
  ↓
Authentication
  ↓
Authorization
  ↓
Validation
  ↓
Resource lookup
  ↓
Availability
  ↓
Policy
  ↓
Transaction
  ↓
Database
```

At each stage:

```text id="e9q3s6"
Expected failure
    ↓
Known application exception
    ↓
Central error handler
    ↓
Standard API response
```

---

# 55. Approval Error Flow

```text id="n6v2c8"
Request
  ↓
Authentication
  ↓
RBAC
  ↓
Approval lookup
  ↓
Ownership/scope authorization
  ↓
State validation
  ↓
Transaction
  ↓
Update approval + booking
```

Expected failures include:

```text id="w4s7m2"
401
403
404
409
```

depending on the specific condition.

---

# 56. Error Response Security

Error responses must not become an information disclosure mechanism.

Avoid exposing:

```text id="j2k5n8"
Database schema
Internal class names
File paths
Stack traces
Server configuration
Environment variables
Secret keys
Other users' private data
```

Even detailed validation messages must only describe the relevant user input.

---

# 57. Response Headers

The application should use appropriate security and content headers.

At minimum, API JSON responses should use:

```text id="s3x7m1"
Content-Type: application/json
```

The exact security-header configuration may be implemented centrally.

Where applicable:

```text id="g8n2v5"
X-Content-Type-Options
Content-Security-Policy
Referrer-Policy
Frame-related protection
```

The final security-header implementation is part of Phase 25 hardening.

---

# 58. HTML Page Errors

Non-API routes should render appropriate pages.

Example:

```text id="y1r5k8"
GET /unknown-page
        ↓
404 page
```

The page should contain:

```text id="p4s7n2"
404
Page not found
[Back to Dashboard]
```

For forbidden pages:

```text id="k6v3m9"
403
You do not have permission to access this page.
```

---

# 59. Flash Messages

Server-rendered pages may use flash messages for page-level operations.

Supported categories:

```text id="x5n8q1"
success
info
warning
error
```

Example:

```text id="m2r6v9"
Booking cancelled successfully.
```

Flash messages must not replace API error contracts for AJAX operations.

---

# 60. API Response Helper

A centralized response helper should provide methods conceptually equivalent to:

```php id="w7q3n5"
Response::success($data, $status = 200);
Response::created($data);
Response::error($code, $message, $status, $details = []);
```

This prevents individual controllers from constructing inconsistent JSON responses.

The exact class/API is finalized during implementation.

---

# 61. Error Mapping Layer

The application should centrally map known exceptions to HTTP responses.

Conceptually:

```text id="c8v2m6"
Exception
    ↓
Exception Mapper
    ↓
HTTP status
Error code
User message
Details
    ↓
Response
```

Example:

```text id="p4s9x1"
ValidationException
    ↓
422
VALIDATION_ERROR
```

```text id="a7k3n5"
AuthorizationException
    ↓
403
FORBIDDEN
```

```text id="u2m8q6"
ConflictException
    ↓
409
CONFLICT
```

```text id="r5v1j9"
UnexpectedException
    ↓
500
INTERNAL_SERVER_ERROR
```

---

# 62. Repository Error Rules

Repositories:

* execute database operations
* return persistence data
* may throw infrastructure/database exceptions
* must not generate HTTP responses
* must not decide HTTP status codes
* must not return JSON
* must not contain user-facing messages

Incorrect:

```text id="g2w7m4"
Repository → JSON response
```

Correct:

```text id="b8x3n6"
Repository
   ↓
DatabaseException
   ↓
Service/application boundary
   ↓
HTTP response
```

---

# 63. Service Error Rules

Services may:

* detect business conflicts
* enforce workflow transitions
* invoke policies
* throw domain/application exceptions
* manage transaction boundaries

Services must not:

* return HTML
* return JSON
* directly manipulate HTTP status codes
* read raw HTTP request data where avoidable

---

# 64. Validator Error Rules

Validators should return structured validation information or throw a dedicated validation exception.

Example:

```text id="v5k2n8"
BookingValidator
    ↓
ValidationResult
    ↓
fields:
    purpose
    booking_date
    time_slot_id
```

Validators should not:

* modify database state
* authorize users
* decide booking policies
* send HTTP responses

---

# 65. Policy Error Rules

Policies determine whether an operation is allowed.

Examples:

```text id="x4n7s2"
Can user book resource?
Does booking exceed peak-hour limit?
Does resource require approval?
Can supervisor approve booking?
Can user cancel booking?
```

A policy may return a structured decision such as:

```text id="p8m3v6"
allowed = false
code = PEAK_HOUR_LIMIT_EXCEEDED
message = ...
details = ...
```

It should not directly produce HTTP responses.

---

# 66. Middleware Error Rules

Middleware handles request-level conditions such as:

```text id="j6q2r9"
Authentication
CSRF
Role/authorization
```

Middleware may stop request execution and return the standardized error response.

Business workflow decisions remain in services/policies.

---

# 67. Event/Observer Error Rules

Events and observers operate after successful primary transactions.

Observer failures:

* must be logged
* must not corrupt the completed transaction
* should not change a successful primary response into a false failure
* should be isolated from unrelated observers

If retry functionality is introduced later, it should build on the event architecture rather than modify core business workflows.

---

# 68. Report Errors

Report endpoints follow the same response conventions.

Possible errors:

```text id="s4x8m1"
401
403
422
500
```

Example:

```json id="c6n2v9"
{
    "success": false,
    "error": {
        "code": "INVALID_REPORT_FILTER",
        "message": "The selected date range is invalid.",
        "details": {
            "fields": {
                "date_from": [
                    "Date must be earlier than or equal to date_to."
                ]
            }
        }
    }
}
```

---

# 69. Export Errors

Export failures should use the same API error envelope.

Examples:

```text id="n7r3w5"
EXPORT_FORMAT_NOT_SUPPORTED
REPORT_EXPORT_FAILED
EXPORT_TOO_LARGE
```

The API must not expose filesystem paths or library stack traces.

---

# 70. Error Handling During Export

If an export fails:

```text id="q8m2s4"
No partial/corrupt download should be presented as a successful export.
```

The server should return an appropriate error response before a valid file response is committed.

---

# 71. Error Handling and Transactions

A critical rule is:

```text id="v3x7k1"
Primary business failure
→ rollback
→ error response
```

but:

```text id="j5n8q2"
Post-commit observer failure
→ keep committed business result
→ log failure
→ do not rollback
```

This distinction must be preserved throughout:

* booking
* approval
* cancellation
* notifications
* email
* audit

---

# 72. Error Contract Example — Booking Success

```http
HTTP/1.1 201 Created
Content-Type: application/json
```

```json id="s9w4m2"
{
    "success": true,
    "data": {
        "booking": {
            "id": 123,
            "resource_id": 10,
            "time_slot_id": 3,
            "booking_date": "2026-10-05",
            "status": "confirmed"
        }
    }
}
```

---

# 73. Error Contract Example — Validation

```http
HTTP/1.1 422 Unprocessable Entity
Content-Type: application/json
```

```json id="k4p7x2"
{
    "success": false,
    "error": {
        "code": "VALIDATION_ERROR",
        "message": "Please correct the highlighted fields.",
        "details": {
            "fields": {
                "purpose": [
                    "Purpose is required."
                ]
            }
        }
    }
}
```

---

# 74. Error Contract Example — Conflict

```http
HTTP/1.1 409 Conflict
Content-Type: application/json
```

```json id="w6m3q8"
{
    "success": false,
    "error": {
        "code": "BOOKING_CONFLICT",
        "message": "The selected time slot is no longer available.",
        "details": {}
    }
}
```

---

# 75. Error Contract Example — Forbidden

```http
HTTP/1.1 403 Forbidden
Content-Type: application/json
```

```json id="r8x2n5"
{
    "success": false,
    "error": {
        "code": "FORBIDDEN",
        "message": "You do not have permission to perform this action.",
        "details": {}
    }
}
```

---

# 76. Error Contract Example — Internal Error

```http
HTTP/1.1 500 Internal Server Error
Content-Type: application/json
```

```json id="m1v7q4"
{
    "success": false,
    "error": {
        "code": "INTERNAL_SERVER_ERROR",
        "message": "An unexpected error occurred. Please try again later.",
        "details": {}
    }
}
```

---

# 77. Error Code Baseline

The following codes are recommended as the initial standardized set.

## Authentication

```text id="f8k2n5"
AUTHENTICATION_REQUIRED
INVALID_CREDENTIALS
ACCOUNT_INACTIVE
SESSION_EXPIRED
```

## Authorization

```text id="z4m7q1"
FORBIDDEN
INSUFFICIENT_ROLE
RESOURCE_ACCESS_DENIED
```

## Validation

```text id="c5x8r2"
VALIDATION_ERROR
INVALID_PARAMETER
INVALID_DATE
INVALID_DATE_RANGE
```

## Resource

```text id="n2w6s9"
RESOURCE_NOT_FOUND
RESOURCE_NOT_BOOKABLE
RESOURCE_INACTIVE
```

## Booking

```text id="p7k3v5"
BOOKING_NOT_FOUND
BOOKING_CONFLICT
BOOKING_NOT_CANCELLABLE
BOOKING_ALREADY_CANCELLED
BOOKING_POLICY_VIOLATION
```

## Approval

```text id="q4x8m1"
APPROVAL_NOT_FOUND
APPROVAL_NOT_PENDING
APPROVAL_NOT_AUTHORIZED
SELF_APPROVAL_FORBIDDEN
BOOKING_NOT_APPROVABLE
APPROVAL_CONFLICT
```

## Policy

```text id="r6n2w8"
POLICY_VIOLATION
PEAK_HOUR_LIMIT_EXCEEDED
```

## Security

```text id="s3v7k4"
CSRF_TOKEN_INVALID
```

## Request

```text id="m8q1x5"
MALFORMED_REQUEST
METHOD_NOT_ALLOWED
```

## Infrastructure

```text id="a5r9n2"
DATABASE_ERROR
TRANSACTION_ERROR
INTERNAL_SERVER_ERROR
SERVICE_UNAVAILABLE
```

## Export

```text id="v7k4m1"
EXPORT_FORMAT_NOT_SUPPORTED
REPORT_EXPORT_FAILED
EXPORT_TOO_LARGE
```

The list may expand when implementation introduces a genuinely new error condition, but duplicate or overly specific codes should be avoided.

---

# 78. Error Code Design Rule

Error codes should describe a meaningful application condition, not an implementation detail.

Good:

```text id="x8m3q5"
BOOKING_CONFLICT
```

Bad:

```text id="r4v7n1"
PDO_UNIQUE_INDEX_BOOKINGS_RESOURCE_DATE_SLOT
```

Good:

```text id="k2s6w9"
APPROVAL_NOT_PENDING
```

Bad:

```text id="m5q8x3"
BOOKING_APPROVAL_STATUS_VALUE_1
```

---

# 79. Backward Compatibility of Error Codes

Once an API error code is used by frontend code, it should be treated as a contract.

Changing:

```text id="n3v7q2"
BOOKING_CONFLICT
```

to:

```text
SLOT_BUSY
```

without updating the frontend and API documentation is not allowed.

Error codes should therefore be changed deliberately.

---

# 80. Response Consistency Rules

Every API endpoint must:

* return JSON for JSON API requests
* use the standard envelope
* use appropriate HTTP status codes
* use standardized error codes
* avoid raw exception output
* validate input
* enforce authorization
* preserve transaction semantics
* avoid leaking sensitive information

A controller must not invent a completely different response format.

---

# 81. Testing Requirements

Every error convention must be testable.

## Authentication

Test:

```text id="f2x7m4"
Guest → 401
Invalid credentials → 401
Inactive account → appropriate authentication response
```

## Authorization

Test:

```text id="q5n8w1"
User → admin endpoint → 403
Unauthorized booking access → protected response
Unauthorized approval → 403
```

## Validation

Test:

```text id="m3r7x9"
Invalid input → 422
Field errors returned correctly
Multiple field errors supported
```

## Resource

Test:

```text id="k8v2p5"
Unknown resource → 404
Inactive/non-bookable resource → appropriate business error
```

## Booking

Test:

```text id="s4x9n2"
Double booking → 409
Policy violation → appropriate 4xx
Invalid cancellation → appropriate 4xx
```

## Approval

Test:

```text id="j6w3m8"
Already approved → 409
Already rejected → 409
Unauthorized approver → 403
Self-approval → forbidden
```

## Infrastructure

Test:

```text id="p7r2k5"
Unexpected exception → 500
Raw database error not exposed
Stack trace not exposed
```

---

# 82. Acceptance Criteria

This specification is complete when:

* success response format is defined
* error response format is defined
* HTTP status mapping is defined
* error code convention is defined
* validation errors are standardized
* authentication errors are standardized
* authorization errors are standardized
* booking conflicts are standardized
* approval errors are standardized
* policy violations are standardized
* database errors are hidden from clients
* transaction failures are defined
* post-commit observer failures are defined
* logging rules are defined
* sensitive data logging is prohibited
* frontend error behavior is defined
* HTML error behavior is defined
* global exception handling is defined
* response helper responsibilities are defined
* repository/service/validator/policy boundaries are defined
* security/error disclosure requirements are defined
* tests are defined

---

# 83. Frozen Decisions

The following decisions are frozen:

1. API responses use a consistent success/error envelope.
2. `success` is always present in API responses.
3. Errors use `error.code`, `error.message`, and optional `error.details`.
4. Error codes use `UPPER_SNAKE_CASE`.
5. Error codes are machine-readable contracts.
6. Human-readable messages must not be used as the primary frontend logic key.
7. `401` means authentication is required or failed.
8. `403` means authenticated but unauthorized.
9. `404` means route/resource not found where appropriate.
10. `409` represents recognized business/state conflicts.
11. `422` represents semantic validation failures.
12. `500` represents unexpected internal failures.
13. Database errors are never exposed directly.
14. Stack traces are never exposed in production.
15. Sensitive data must not be logged.
16. Validation occurs server-side.
17. Controllers remain thin.
18. Services own business workflow errors.
19. Repositories do not generate HTTP responses.
20. Validators do not generate HTTP responses.
21. Policies do not generate HTTP responses.
22. Middleware may terminate requests with standardized responses.
23. A central error handler maps exceptions to responses.
24. Primary transaction failure causes rollback.
25. Post-commit notification/email/audit failures do not rollback the primary transaction.
26. Known booking conflicts return `409`.
27. Frontend handles `422` as field validation.
28. Frontend handles `409` as a state/business conflict.
29. Frontend handles `401` by restoring authentication state/login flow.
30. Frontend handles `403` as an authorization failure.
31. Frontend must distinguish network failure from an API error.
32. URL/page errors use appropriate HTML error pages.
33. The API contract must remain consistent across modules.

---

# 84. Relationship to Other Specifications

This document depends on:

```text
01-functional-requirements.md
02-users-roles-rbac.md
03-resources-time-slots-booking.md
04-approval-notification-email.md
05-reports-exports.md
08-application-architecture.md
09-component-contracts.md
10-api-ajax-contract.md
11-routes-pages-ui.md
```

It provides the error/response rules required by later implementation phases.

The next specification is:

```text
13-dependency-graph.md
```

which will freeze the implementation dependency order between infrastructure, domain components, services, repositories, policies, events, APIs, pages, and UI modules.
