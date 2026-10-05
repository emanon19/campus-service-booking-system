# 09 — Component Contracts

## 1. Purpose

This document defines the contracts between major application components of the Campus Service Booking System.

The purpose is to establish stable interfaces before implementation begins.

A component contract defines:

* Responsibility
* Inputs
* Outputs
* Dependencies
* Allowed operations
* Error behavior
* Dependency direction
* Security expectations

The implementation may change internally as long as it continues to satisfy these contracts.

---

# 2. Contract Principles

All components must follow these principles:

1. One component should have a clear primary responsibility.
2. Components should depend on abstractions/contracts where practical.
3. Controllers must not contain business logic.
4. Repositories must not contain business workflows.
5. Validators must not perform authorization.
6. Policies must not perform database persistence.
7. Services coordinate business workflows.
8. Events must represent completed business operations.
9. Observers must not control the primary business transaction.
10. External input must never be trusted.
11. Authorization must be enforced server-side.
12. Components must return predictable structures.
13. Exceptions must be meaningful and consistent.
14. Components must not bypass lower-level architectural rules.

---

# 3. Contract Notation

This document uses the following notation:

```text
Input
Output
Throws
Depends on
Side effects
```

Conceptual PHP signatures are used where useful.

The exact PHP syntax may be refined during implementation.

---

# 4. Component Categories

The system contains the following major component categories:

```text
HTTP
 ├── Router
 ├── Request
 └── Response

Security
 ├── Session
 ├── Authentication
 ├── RBAC
 └── CSRF

Application
 ├── Controller
 ├── Service
 ├── Validator
 └── Policy

Persistence
 ├── Repository
 ├── Database
 └── Transaction Manager

Query
 └── Search Criteria

Events
 ├── Event
 ├── Event Dispatcher
 └── Observer

Reporting
 ├── Report Service
 ├── Report Repository
 └── Exporter

Infrastructure
 ├── Mailer
 ├── Logger
 └── Configuration
```

---

# 5. Request Contract

## Responsibility

Represent the current HTTP request.

## Inputs

* HTTP method
* URI
* Query parameters
* Request body
* Headers
* Uploaded files where applicable

## Outputs

The Request component provides normalized access to request information.

Conceptual interface:

```php
interface RequestInterface
{
    public function method(): string;

    public function path(): string;

    public function query(string $key, mixed $default = null): mixed;

    public function input(string $key, mixed $default = null): mixed;

    public function all(): array;

    public function header(string $name, mixed $default = null): mixed;

    public function isAjax(): bool;
}
```

## Must not

* Query the database
* Perform authorization
* Validate business rules
* Modify application state

---

# 6. Response Contract

## Responsibility

Create HTTP responses.

Conceptual interface:

```php
interface ResponseInterface
{
    public function json(
        array $data,
        int $status = 200
    ): mixed;

    public function html(
        string $content,
        int $status = 200
    ): mixed;

    public function redirect(
        string $url,
        int $status = 302
    ): mixed;

    public function file(
        string $path,
        string $downloadName,
        string $contentType
    ): mixed;
}
```

## Requirements

Responses must:

* Set correct HTTP status
* Set appropriate content type
* Encode JSON safely
* Avoid leaking internal exceptions

---

# 7. Router Contract

## Responsibility

Map HTTP requests to application handlers.

Conceptual interface:

```php
interface RouterInterface
{
    public function get(
        string $path,
        callable|array $handler
    ): void;

    public function post(
        string $path,
        callable|array $handler
    ): void;

    public function put(
        string $path,
        callable|array $handler
    ): void;

    public function patch(
        string $path,
        callable|array $handler
    ): void;

    public function delete(
        string $path,
        callable|array $handler
    ): void;

    public function dispatch(
        RequestInterface $request
    ): mixed;
}
```

## Responsibilities

* Route matching
* HTTP method matching
* Route parameters
* Middleware association

## Must not

* Execute SQL
* Contain business rules

---

# 8. Session Contract

## Responsibility

Provide secure session storage.

Conceptual interface:

```php
interface SessionInterface
{
    public function start(): void;

    public function get(
        string $key,
        mixed $default = null
    ): mixed;

    public function set(
        string $key,
        mixed $value
    ): void;

    public function has(string $key): bool;

    public function remove(string $key): void;

    public function regenerate(): void;

    public function destroy(): void;
}
```

Authentication state should be stored through the Session component rather than arbitrary global variables.

---

# 9. CSRF Contract

## Responsibility

Generate and validate CSRF tokens.

Conceptual interface:

```php
interface CsrfManagerInterface
{
    public function token(): string;

    public function validate(string $token): bool;
}
```

## Requirements

* Tokens must be unpredictable.
* Tokens must be associated with the current session.
* State-changing requests must be protected.
* Failed validation must stop the request.

---

# 10. Authentication Contract

## Responsibility

Determine and manage authenticated users.

Conceptual interface:

```php
interface AuthServiceInterface
{
    public function login(
        string $identifier,
        string $password
    ): AuthResult;

    public function logout(): void;

    public function check(): bool;

    public function user(): ?User;

    public function id(): ?int;
}
```

## Login behavior

The service must:

1. Locate the user.
2. Verify account status.
3. Verify password.
4. Regenerate the session when authentication succeeds.
5. Store authentication state.
6. Return authenticated-user information.

## Must not

Return password hashes to controllers or frontend clients.

---

# 11. RBAC Contract

## Responsibility

Determine role-based access.

Conceptual interface:

```php
interface AuthorizationServiceInterface
{
    public function hasRole(
        User $user,
        string $role
    ): bool;

    public function hasAnyRole(
        User $user,
        array $roles
    ): bool;

    public function authorize(
        User $user,
        string $ability,
        mixed $subject = null
    ): void;
}
```

Authorization failure must produce a standardized authorization exception/result.

---

# 12. Validator Contract

## Responsibility

Validate external input.

Conceptual interface:

```php
interface ValidatorInterface
{
    public function validate(
        array $input
    ): ValidationResult;
}
```

A validator must never assume the frontend already validated the input.

---

# 13. Validation Result Contract

A validation result should contain:

```text
valid
errors
validated data
```

Conceptual:

```php
interface ValidationResultInterface
{
    public function isValid(): bool;

    public function errors(): array;

    public function data(): array;
}
```

Example:

```php
[
    'booking_date' => [
        'The booking date is required.'
    ]
]
```

---

# 14. Validator Rules

Validators may check:

* Required values
* Data types
* String lengths
* Formats
* Numeric ranges
* Allowed values
* Date formats
* Basic cross-field consistency

Validators must not determine:

```text
whether the user is allowed to book
whether approval is required
whether a resource belongs to the user
whether a supervisor may approve
```

Those decisions belong to authorization/policy layers.

---

# 15. Policy Contract

## Responsibility

Evaluate business authorization and rules.

Conceptual interface:

```php
interface PolicyInterface
{
    public function allows(
        string $ability,
        User $user,
        mixed $subject = null,
        array $context = []
    ): bool;
}
```

A policy may also expose a decision method:

```php
interface DecisionPolicyInterface extends PolicyInterface
{
    public function decide(
        string $ability,
        User $user,
        mixed $subject = null,
        array $context = []
    ): PolicyDecision;
}
```

---

# 16. Policy Decision

A policy decision should be explicit.

Possible baseline states:

```text
allowed
denied
approval_required
```

Conceptual structure:

```php
final class PolicyDecision
{
    public function allowed(): bool;

    public function requiresApproval(): bool;

    public function reason(): ?string;

    public function code(): ?string;
}
```

The implementation may use a richer enum/object while preserving these semantics.

---

# 17. Booking Policy Contract

The BookingPolicy evaluates booking-specific rules.

It may consider:

```text
User
Resource
Time slot
Booking date
Existing bookings
Policy rules
User booking history
```

Potential decisions:

```text
allowed
denied
approval_required
```

Examples of rules:

* Resource availability
* Peak-hour limit
* User eligibility
* Resource-specific restrictions
* Approval requirement

---

# 18. Approval Policy Contract

The ApprovalPolicy determines whether a user can approve/reject a booking.

It must consider:

```text
Authenticated user
Booking
Booking owner
Supervisor/admin role
Approval state
Scope rules
```

Required invariant:

```text
booking owner != approver
```

---

# 19. Resource Policy Contract

ResourcePolicy determines whether a user can perform operations such as:

```text
view
create
update
delete
deactivate
```

For admin operations, RBAC and policy checks may both apply.

---

# 20. User Policy Contract

UserPolicy controls operations involving users.

Examples:

```text
view user
create user
update user
deactivate user
assign role
```

Users must not modify other users merely by supplying another user ID.

---

# 21. Report Policy Contract

ReportPolicy controls access to report data.

Examples:

```text
user → own activity
supervisor → authorized operational reports
admin → system-wide reports
```

Authorization must be applied before report data is returned.

---

# 22. Repository Contract

Repositories encapsulate persistence.

Conceptual base interface:

```php
interface RepositoryInterface
{
    public function findById(int $id): mixed;

    public function create(array $data): mixed;

    public function update(
        int $id,
        array $data
    ): mixed;

    public function delete(int $id): bool;
}
```

Not every repository must implement every method.

Business-specific repositories should expose domain-appropriate operations.

---

# 23. Repository Search Contract

Search-capable repositories should expose:

```php
interface SearchableRepositoryInterface
{
    public function search(
        SearchCriteria $criteria
    ): PaginatedResult;
}
```

Repositories are responsible for translating criteria into safe SQL.

---

# 24. Repository Rules

Repositories must:

* Use prepared statements.
* Use parameter binding.
* Return predictable structures.
* Keep SQL inside the persistence layer.
* Respect active/inactive state where appropriate.
* Support transaction participation.

Repositories must not:

* Authorize users
* Send emails
* Create HTTP responses
* Dispatch business events
* Render views

---

# 25. Database Contract

The Database component owns the PDO connection.

Conceptual interface:

```php
interface DatabaseInterface
{
    public function connection(): PDO;
}
```

The connection must be configured with:

```text
PDO::ATTR_ERRMODE
PDO::ATTR_DEFAULT_FETCH_MODE
PDO::ATTR_EMULATE_PREPARES
```

Appropriate secure values must be used.

---

# 26. Transaction Contract

Conceptual interface:

```php
interface TransactionManagerInterface
{
    public function begin(): void;

    public function commit(): void;

    public function rollback(): void;

    public function transaction(
        callable $callback
    ): mixed;
}
```

The transaction helper must guarantee rollback when the callback fails.

---

# 27. Transaction Rules

Transactions must be used for operations where atomicity matters.

Required examples:

```text
Booking + Approval creation
Approval decision
Booking cancellation
Other multi-record state transitions
```

A repository must not independently commit a transaction owned by a Service.

---

# 28. Search Criteria Contract

Conceptual base structure:

```php
final class SearchCriteria
{
    public function filters(): array;

    public function page(): int;

    public function perPage(): int;

    public function sort(): ?string;

    public function direction(): string;
}
```

Requirements:

* Page must be positive.
* Per-page must have a configured upper bound.
* Sort fields must come from an allow-list.
* Direction must be `asc` or `desc`.

---

# 29. Pagination Contract

Paginated results should provide:

```text
items
page
per_page
total
total_pages
```

Conceptual:

```php
final class PaginatedResult
{
    public function items(): array;

    public function page(): int;

    public function perPage(): int;

    public function total(): int;

    public function totalPages(): int;
}
```

---

# 30. Service Contract

Services coordinate application workflows.

A Service may depend on:

```text
Repository
Validator result
Policy
Transaction Manager
Event Dispatcher
Other Services
```

Services should expose meaningful operations.

Example:

```php
interface BookingServiceInterface
{
    public function create(
        User $user,
        array $input
    ): BookingResult;

    public function cancel(
        User $user,
        int $bookingId
    ): BookingResult;
}
```

---

# 31. Service Rules

Services must:

1. Receive already-normalized input where possible.
2. Coordinate business operations.
3. Enforce workflow transitions.
4. Call policies.
5. Use transactions where required.
6. Dispatch events after successful commit.
7. Return application-level results.

Services must not:

* Read `$_POST` directly
* Render HTML
* Build SQL
* Trust client authorization
* Send emails directly

---

# 32. Booking Service Contract

Baseline operations:

```php
interface BookingServiceInterface
{
    public function create(
        User $user,
        BookingData $data
    ): BookingResult;

    public function get(
        User $user,
        int $bookingId
    ): Booking;

    public function cancel(
        User $user,
        int $bookingId
    ): BookingResult;

    public function listMine(
        User $user,
        SearchCriteria $criteria
    ): PaginatedResult;
}
```

The exact method set may expand during implementation.

---

# 33. Booking Service Create Contract

Input:

```text
Authenticated user
Resource ID
Time slot ID
Booking date
Purpose
Notes
```

Process:

```text
Validate
 ↓
Authorize
 ↓
Load resource
 ↓
Load time slot
 ↓
Check availability
 ↓
Evaluate policy
 ↓
Determine approval
 ↓
Transaction
 ↓
Create booking
 ↓
Create approval if required
 ↓
Commit
 ↓
Dispatch event
```

Output:

```text
BookingResult
```

---

# 34. Booking Result Contract

A booking operation result should provide enough information for the controller/UI.

Conceptual:

```php
final class BookingResult
{
    public function booking(): Booking;

    public function status(): string;

    public function approvalRequired(): bool;

    public function message(): ?string;
}
```

The result must not expose internal implementation details.

---

# 35. Approval Service Contract

Conceptual:

```php
interface BookingApprovalServiceInterface
{
    public function approve(
        User $approver,
        int $approvalId
    ): ApprovalResult;

    public function reject(
        User $approver,
        int $approvalId,
        string $reason
    ): ApprovalResult;

    public function listPending(
        User $approver,
        SearchCriteria $criteria
    ): PaginatedResult;
}
```

---

# 36. Approval Service Rules

Approval Service must:

1. Authenticate the approver.
2. Enforce RBAC.
3. Enforce ApprovalPolicy.
4. Lock relevant records.
5. Validate approval state.
6. Prevent self-approval.
7. Update approval and booking atomically.
8. Commit.
9. Dispatch the correct event.

---

# 37. Notification Service Contract

Conceptual:

```php
interface NotificationServiceInterface
{
    public function create(
        int $userId,
        string $type,
        string $title,
        string $message
    ): Notification;

    public function listForUser(
        User $user,
        SearchCriteria $criteria
    ): PaginatedResult;

    public function markAsRead(
        User $user,
        int $notificationId
    ): void;

    public function markAllAsRead(
        User $user
    ): void;

    public function unreadCount(
        User $user
    ): int;
}
```

Users may only access their own notifications unless an explicitly authorized administrative operation exists.

---

# 38. Notification Observer Contract

The NotificationObserver listens for business events.

Conceptual:

```php
interface ObserverInterface
{
    public function handle(EventInterface $event): void;
}
```

Example:

```text
BookingApproved
      ↓
NotificationObserver
      ↓
NotificationService
```

Observer failures must not roll back the already-committed booking transaction.

---

# 39. Email Service Contract

Conceptual:

```php
interface MailerInterface
{
    public function send(
        EmailMessage $message
    ): MailResult;
}
```

`EmailMessage` should contain trusted server-generated information:

```text
recipient
subject
body
optional template metadata
```

Recipients must not be taken blindly from client input.

---

# 40. Email Observer Contract

EmailObserver listens to relevant events.

Example:

```text
BookingRejected
      ↓
EmailObserver
      ↓
MailerService
      ↓
SMTP
```

Email failure must be logged but must not invalidate the original business operation.

---

# 41. Event Contract

All domain/application events implement:

```php
interface EventInterface
{
    public function name(): string;

    public function occurredAt(): DateTimeImmutable;

    public function payload(): array;
}
```

Events should contain trusted server-side information.

---

# 42. Booking Created Event

Conceptual payload:

```text
booking_id
user_id
resource_id
booking_date
time_slot_id
status
approval_required
```

The event represents a successfully created booking.

It must not be dispatched if the booking transaction fails.

---

# 43. Booking Approved Event

Conceptual payload:

```text
booking_id
approval_id
user_id
approver_id
resource_id
booking_date
time_slot_id
```

The event represents a successfully approved booking.

---

# 44. Booking Rejected Event

Conceptual payload:

```text
booking_id
approval_id
user_id
approver_id
rejection_reason
```

The rejection reason must be treated as untrusted user-generated content when rendered.

---

# 45. Booking Cancelled Event

Conceptual payload:

```text
booking_id
user_id
resource_id
booking_date
time_slot_id
```

The event represents a successfully cancelled booking.

---

# 46. Event Dispatcher Contract

Conceptual interface:

```php
interface EventDispatcherInterface
{
    public function dispatch(
        EventInterface $event
    ): void;

    public function subscribe(
        string $eventName,
        ObserverInterface $observer
    ): void;
}
```

The dispatcher is responsible for invoking registered observers.

---

# 47. Event Dispatcher Rules

The dispatcher must:

* Use explicit event-to-observer registration.
* Pass trusted event data.
* Isolate observer failures where required.
* Log observer failures.
* Avoid changing the already-completed business transaction.

The dispatcher must not directly contain notification/email business logic.

---

# 48. Report Service Contract

Conceptual:

```php
interface ReportServiceInterface
{
    public function bookingReport(
        ReportCriteria $criteria,
        User $user
    ): ReportResult;

    public function resourceUtilizationReport(
        ReportCriteria $criteria,
        User $user
    ): ReportResult;

    public function userActivityReport(
        ReportCriteria $criteria,
        User $user
    ): ReportResult;

    public function approvalReport(
        ReportCriteria $criteria,
        User $user
    ): ReportResult;

    public function peakHourReport(
        ReportCriteria $criteria,
        User $user
    ): ReportResult;
}
```

---

# 49. Report Result Contract

A ReportResult should contain:

```text
report name
filters
summary
columns
items
pagination where applicable
generated_at
```

Conceptual:

```php
final class ReportResult
{
    public function report(): string;

    public function filters(): array;

    public function summary(): array;

    public function columns(): array;

    public function items(): array;

    public function generatedAt(): DateTimeImmutable;
}
```

---

# 50. Exporter Contract

Exporters convert report results into downloadable files.

Conceptual:

```php
interface ExporterInterface
{
    public function export(
        ReportResult $report
    ): ExportResult;
}
```

Implementations:

```text
ExcelExporter
PdfExporter
```

Exporters must not implement independent business queries.

---

# 51. Export Result Contract

Conceptual:

```php
final class ExportResult
{
    public function path(): string;

    public function filename(): string;

    public function contentType(): string;
}
```

The Response layer converts this into a secure file response.

---

# 52. Audit Service Contract

Conceptual:

```php
interface AuditLogServiceInterface
{
    public function record(
        ?int $userId,
        string $action,
        string $entityType,
        ?int $entityId,
        array $details = []
    ): void;
}
```

Audit details must not contain secrets.

---

# 53. Audit Observer Contract

AuditObserver listens to relevant events.

Example:

```text
BookingApproved
      ↓
AuditObserver
      ↓
AuditLogService
```

Audit failures should be logged separately and must not invalidate a successful primary business transaction.

---

# 54. Model Contract

Models represent domain data.

A model may contain:

```text
identity
state
domain attributes
simple state helpers
```

Models should not:

* Query the database
* Render HTML
* Access HTTP
* Send email

For simple applications, DTOs and models may overlap where appropriate.

---

# 55. DTO Contract

DTOs provide structured data between application layers.

Examples:

```text
BookingData
ApprovalData
UserData
ReportCriteria
```

DTOs are useful when an operation contains multiple related input values.

DTOs should not contain persistence logic.

---

# 56. Controller Contract

Conceptual controller structure:

```php
final class BookingController
{
    public function create(
        RequestInterface $request
    ): ResponseInterface;
}
```

Controller workflow:

```text
Request
 ↓
Input extraction
 ↓
Validator
 ↓
Service
 ↓
Response
```

Controllers should remain thin.

---

# 57. API Controller Contract

API controllers must return JSON responses.

Example:

```text
POST /api/bookings
        ↓
BookingApiController
        ↓
BookingService
        ↓
Response::json(...)
```

API controllers must not return raw database rows without applying the appropriate response/data contract.

---

# 58. View Controller Contract

Page controllers may prepare data for HTML views.

Example:

```text
GET /bookings
    ↓
BookingPageController
    ↓
BookingService
    ↓
View
```

The view receives prepared data.

---

# 59. Authentication Controller Contract

AuthController handles:

```text
login
logout
current user
```

Conceptual operations:

```php
public function login(RequestInterface $request);

public function logout(RequestInterface $request);

public function me(RequestInterface $request);
```

The controller delegates credential verification to AuthService.

---

# 60. Resource Service Contract

Conceptual:

```php
interface ResourceServiceInterface
{
    public function list(
        SearchCriteria $criteria
    ): PaginatedResult;

    public function get(
        int $resourceId
    ): Resource;

    public function create(
        User $actor,
        ResourceData $data
    ): Resource;

    public function update(
        User $actor,
        int $resourceId,
        ResourceData $data
    ): Resource;

    public function deactivate(
        User $actor,
        int $resourceId
    ): void;
}
```

Deletion should normally be replaced by deactivation where historical records depend on the resource.

---

# 61. Time Slot Service Contract

Conceptual operations:

```text
list
get
create
update
deactivate
```

Time slots must validate:

```text
start_time < end_time
```

Peak/off-peak state is controlled server-side.

---

# 62. Resource Type Service Contract

Conceptual operations:

```text
list
get
create
update
deactivate
```

Resource Type changes must not corrupt historical booking records.

---

# 63. Location Service Contract

Conceptual operations:

```text
list
get
create
update
deactivate
```

A location with historical resources/bookings should normally be deactivated instead of physically deleted.

---

# 64. User Service Contract

Conceptual operations:

```text
list
get
create
update
deactivate
assignRole
removeRole
```

Sensitive fields such as password hashes must never be exposed through generic user results.

---

# 65. Role Service Contract

Roles are controlled system entities.

Baseline operations:

```text
list
get
```

Administrative role assignment should normally be performed through UserService/RBAC management rather than arbitrary role CRUD.

---

# 66. Policy Engine Contract

The PolicyEngine is responsible for coordinating applicable policies.

Conceptual:

```php
interface PolicyEngineInterface
{
    public function evaluate(
        string $operation,
        User $user,
        mixed $subject,
        array $context = []
    ): PolicyDecision;
}
```

Example:

```text
evaluate(
    'booking.create',
    user,
    resource,
    booking context
)
```

---

# 67. Availability Service Contract

Availability is a dedicated application concern.

Conceptual:

```php
interface AvailabilityServiceInterface
{
    public function check(
        int $resourceId,
        string $date,
        int $timeSlotId
    ): AvailabilityResult;

    public function getAvailableSlots(
        int $resourceId,
        string $date
    ): array;
}
```

Availability checks must be authoritative on the server.

---

# 68. Availability Result

Conceptual:

```php
final class AvailabilityResult
{
    public function available(): bool;

    public function reason(): ?string;

    public function conflictingBookingId(): ?int;
}
```

Conflict information must only be exposed when the requester is authorized to see it.

---

# 69. Authentication Context

A request may have an authenticated user context.

Conceptually:

```php
final class AuthContext
{
    public function user(): ?User;

    public function check(): bool;

    public function roles(): array;
}
```

Controllers and services should use the approved authentication abstraction rather than directly reading session internals.

---

# 70. Error Contract

Application exceptions should map to standardized error responses.

Conceptual:

```php
interface ApplicationExceptionInterface
{
    public function code(): string;

    public function status(): int;

    public function message(): string;

    public function details(): array;
}
```

Example error codes:

```text
VALIDATION_ERROR
AUTHENTICATION_REQUIRED
FORBIDDEN
NOT_FOUND
CONFLICT
BUSINESS_RULE_VIOLATION
INTERNAL_ERROR
```

---

# 71. Not Found Contract

When a requested entity does not exist:

```text
HTTP 404
```

The API must not expose database-specific errors.

---

# 72. Conflict Contract

Conflicts such as:

```text
double booking
invalid workflow transition
duplicate unique value
```

should normally map to:

```text
HTTP 409
```

The exact error code should identify the conflict.

---

# 73. Validation Error Contract

Invalid input should normally return:

```text
HTTP 422
```

Conceptual JSON:

```json
{
    "success": false,
    "error": {
        "code": "VALIDATION_ERROR",
        "message": "The request contains invalid data.",
        "fields": {
            "booking_date": [
                "The booking date is required."
            ]
        }
    }
}
```

The final response schema is frozen in:

```text
12-error-response-conventions.md
```

---

# 74. Authorization Error Contract

Unauthenticated:

```text
HTTP 401
```

Authenticated but unauthorized:

```text
HTTP 403
```

The system must not reveal sensitive authorization details unnecessarily.

---

# 75. Component Dependency Rules

The following dependencies are allowed:

```text
Controller
    → Validator
    → Service
    → Response

Service
    → Repository
    → Policy
    → Transaction
    → Event Dispatcher
    → Supporting Services

Policy
    → Required read-only domain/query dependencies

Repository
    → Database

Observer
    → Service

Exporter
    → ReportResult
```

---

# 76. Forbidden Dependency Rules

The following should not occur:

```text
View → Repository
View → Database

Controller → SQL
Controller → PDO

Repository → Controller
Repository → View

Validator → Controller
Validator → Email

Policy → Database mutation

Event → HTTP Response

Observer → rollback primary transaction
```

---

# 77. Circular Dependency Prevention

Avoid:

```text
Service A → Service B
Service B → Service A
```

If two services require each other, extract the shared responsibility into:

* A dedicated service
* A domain component
* A policy
* A query component
* A repository

Circular dependencies are considered an architectural defect unless explicitly justified.

---

# 78. Repository-to-Service Rule

Repositories should not call Services.

Correct:

```text
Service
 ↓
Repository
```

Incorrect:

```text
Repository
 ↓
Service
```

Persistence should remain below application logic.

---

# 79. Observer-to-Service Rule

Observers may call specialized Services.

Example:

```text
NotificationObserver
 ↓
NotificationService
 ↓
NotificationRepository
```

The observer should not directly construct SQL.

---

# 80. Service-to-Service Rule

Services may use another Service when the dependency represents a meaningful application responsibility.

However, avoid excessive chains.

Preferred:

```text
BookingService
 ↓
PolicyEngine
```

rather than:

```text
BookingService
 ↓
ResourceService
 ↓
TimeSlotService
 ↓
PolicyService
 ↓
...
```

Repositories may be used directly by a Service when the Service needs coordinated access to multiple aggregates.

---

# 81. Input Trust Boundary

The following are considered untrusted:

```text
HTTP parameters
AJAX payloads
URL IDs
query parameters
form fields
headers
cookies
```

All must be validated and authorized as appropriate.

Trusted data includes:

```text
server-side database records
authenticated server-side user identity
server-generated event payloads
server-generated email recipients
```

Even database-derived content must be safely encoded when rendered.

---

# 82. Data Ownership

Each layer owns a specific concern:

| Layer      | Owns                                 |
| ---------- | ------------------------------------ |
| Browser    | Presentation                         |
| Router     | Route selection                      |
| Middleware | Request-level cross-cutting security |
| Controller | HTTP orchestration                   |
| Validator  | Input structure                      |
| Service    | Business workflow                    |
| Policy     | Business authorization/rules         |
| Repository | Persistence                          |
| Database   | Data integrity                       |
| Event      | Completed-operation notification     |
| Observer   | Side effects                         |
| Exporter   | File representation                  |

---

# 83. Database as Final Integrity Boundary

Application logic must enforce rules, but important data-integrity rules should also be represented in PostgreSQL when possible.

Examples:

```text
Foreign keys
Unique constraints
Check constraints
Partial unique booking index
Not-null constraints
```

Application validation improves user experience.

Database constraints protect integrity against race conditions and unexpected writes.

---

# 84. Booking Integrity Contract

The following must hold:

```text
Same resource
+
Same date
+
Same time slot
+
pending/confirmed status
=
cannot coexist
```

The application must perform availability checks.

The database must enforce the final uniqueness guarantee.

---

# 85. Approval Integrity Contract

The following must hold:

```text
approval-required booking
    → exactly one approval record

pending
    → approver is null

approved
    → approver exists

rejected
    → approver exists
    → rejection reason exists
```

These rules should be enforced through application logic and appropriate database constraints.

---

# 86. Notification Integrity Contract

A notification must belong to a valid user.

Users may only:

```text
read their own notifications
mark their own notifications as read
```

Administrative access, if introduced later, must be explicit and policy-controlled.

---

# 87. Email Integrity Contract

Email recipients must come from trusted server-side user information.

The client must not be able to submit:

```text
recipient_email = arbitrary@example.com
```

and cause the system to send an application-generated email to that address without authorization.

---

# 88. Audit Integrity Contract

Audit records should contain:

```text
actor
action
entity
entity identifier
relevant safe details
timestamp
```

Audit records must not contain secrets.

---

# 89. Component Contract Stability

Once implementation begins, internal implementation may change without changing public behavior.

For example:

```text
BookingService
```

may change from one repository query strategy to another.

As long as:

```text
input
output
exceptions
business behavior
security behavior
```

remain compatible, dependent components should not need changes.

---

# 90. Contract Change Policy

A contract change requires review of:

```text
1. Specification
2. Dependent components
3. Routes/API
4. Tests
5. Documentation
6. Dependency graph
```

Contracts must not be casually changed during implementation merely to make one component easier to write.

---

# 91. Implementation Rule

When implementing a component:

1. Read its specification.
2. Read this contract.
3. Identify dependencies.
4. Implement the smallest correct responsibility.
5. Write tests.
6. Verify callers against the contract.
7. Do not move responsibilities into another layer merely because implementation is convenient.

---

# 92. Minimum Contract Set

Before feature implementation begins, the following contracts must exist:

```text
Request
Response
Router
Session
CSRF
Authentication
Authorization/RBAC
Validator
ValidationResult
Policy
PolicyDecision
Repository
Database
TransactionManager
SearchCriteria
PaginatedResult
Service
Event
EventDispatcher
Observer
NotificationService
Mailer
ReportService
ReportResult
Exporter
ExportResult
AuditLogService
```

---

# 93. Frozen Architectural Contracts

The following decisions are frozen:

1. Controllers handle HTTP orchestration only.
2. Validators handle external input validation.
3. Services handle application workflows.
4. Policies handle business authorization and dynamic rules.
5. Repositories handle database persistence.
6. Database access uses PDO.
7. Database connection uses controlled shared infrastructure.
8. Transactions are coordinated by Services.
9. Search Criteria handles filtering/pagination input.
10. Events represent successfully completed operations.
11. Events are dispatched after successful commits.
12. Observers handle side effects.
13. Notification and email failures do not roll back successful business transactions.
14. Exporters consume ReportResult.
15. Reports do not modify application state.
16. Client-side validation is never authoritative.
17. Authorization is always enforced server-side.
18. Database constraints remain the final integrity boundary.
19. SQL does not exist in Controllers or Views.
20. Views do not access Repositories directly.
21. Repositories do not call Services.
22. Circular dependencies must be avoided.
23. Dependencies should be explicit through dependency injection.
24. Components must expose predictable contracts.
25. Internal implementations may evolve without breaking established contracts.

This document is the component-level contract baseline for the implementation phases.
