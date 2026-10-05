# 08 — Application Architecture

## 1. Purpose

This document defines the application architecture for the Campus Service Booking System.

The architecture is designed for:

* Pure PHP
* PostgreSQL
* MVC
* Repository / DAO
* Service layer
* Validator
* Policy
* RBAC
* Observer / Event
* Transaction helper
* Search Criteria
* REST-style API
* jQuery / AJAX
* Bootstrap responsive UI

The primary goal is to create a maintainable application where each component has a clear responsibility and where future features can be added without requiring major architectural rewrites.

---

# 2. Architectural Goals

The system architecture must provide:

1. Clear separation of concerns.
2. Predictable dependency direction.
3. Thin controllers.
4. Testable business logic.
5. Centralized validation.
6. Centralized authorization.
7. Centralized business policies.
8. Centralized database access.
9. Safe transaction handling.
10. Event-driven side effects.
11. Reusable AJAX infrastructure.
12. Consistent API responses.
13. Consistent error handling.
14. Easy feature expansion.
15. Low coupling between modules.
16. Strong protection against security vulnerabilities.
17. Clear ownership of business rules.

---

# 3. Technology Stack

## 3.1 Backend

```text
PHP
Pure PHP
PDO
PostgreSQL
```

No full-stack PHP framework is required.

The application must implement its own lightweight architectural infrastructure.

---

# 4. Frontend Stack

The frontend uses:

```text
HTML
CSS
JavaScript
jQuery
AJAX
Bootstrap
```

Bootstrap provides the responsive foundation.

Custom CSS provides the final visual design.

The final UI should follow a clean, modern, Claude-inspired visual language while remaining appropriate for a university campus system.

---

# 5. High-Level Architecture

The application follows this primary architecture:

```text
┌─────────────────────────────────────────────┐
│                  Browser                    │
│                                             │
│ HTML / Bootstrap / CSS / jQuery / AJAX      │
└──────────────────────┬──────────────────────┘
                       │
                       │ HTTP
                       ▼
┌─────────────────────────────────────────────┐
│                   Router                    │
└──────────────────────┬──────────────────────┘
                       │
                       ▼
┌─────────────────────────────────────────────┐
│                 Middleware                  │
│                                             │
│ Auth / CSRF / RBAC / Request Processing     │
└──────────────────────┬──────────────────────┘
                       │
                       ▼
┌─────────────────────────────────────────────┐
│                 Controller                  │
│                                             │
│ HTTP input/output only                      │
└──────────────────────┬──────────────────────┘
                       │
                       ▼
┌─────────────────────────────────────────────┐
│                 Validator                   │
│                                             │
│ Input validation                            │
└──────────────────────┬──────────────────────┘
                       │
                       ▼
┌─────────────────────────────────────────────┐
│                  Service                    │
│                                             │
│ Application / business workflow             │
└───────────┬─────────────────┬───────────────┘
            │                 │
            ▼                 ▼
      ┌───────────┐     ┌──────────────┐
      │  Policy   │     │ Transaction  │
      └───────────┘     └──────────────┘
            │
            ▼
┌─────────────────────────────────────────────┐
│                Repository                   │
│                                             │
│ PostgreSQL persistence                      │
└──────────────────────┬──────────────────────┘
                       │
                       ▼
┌─────────────────────────────────────────────┐
│                PostgreSQL                   │
└─────────────────────────────────────────────┘

Supporting architecture:

Service
   ↓
Event Dispatcher
   ↓
Observers
   ├── Notification
   ├── Email
   └── Audit

Repository
   ← Search Criteria
```

---

# 6. Dependency Direction

Dependencies should generally point inward toward lower-level infrastructure.

Baseline:

```text
HTTP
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
Database
```

Supporting dependencies:

```text
Service → Transaction
Service → Event Dispatcher
Repository ← Search Criteria
Controller → Response
Frontend → API
```

The application must avoid uncontrolled bidirectional dependencies.

---

# 7. Layer Responsibilities

The application is divided into the following major layers:

```text
Presentation
HTTP
Middleware
Controller
Validation
Application / Service
Policy / Authorization
Persistence / Repository
Infrastructure
Database
```

---

# 8. Presentation Layer

The presentation layer consists primarily of:

```text
Views
HTML
Bootstrap
CSS
JavaScript
jQuery
AJAX
```

Responsibilities:

* Display information
* Collect user input
* Submit HTTP/AJAX requests
* Render API responses
* Display loading/error/empty states
* Perform basic client-side validation

The frontend must not be the authoritative source of business rules.

---

# 9. Client-Side Validation

Client-side validation improves user experience.

Examples:

```text
Required fields
Email format
Maximum length
Date format
```

However:

```text
Client validation ≠ security validation
```

Every request must be validated again on the server.

---

# 10. Router

The Router maps HTTP requests to controllers/actions.

Example:

```text id="x8v3ld"
GET  /login
POST /login

GET  /dashboard

GET  /api/auth/me

GET  /api/resources
POST /api/resources
PUT  /api/resources/{id}
DELETE /api/resources/{id}

POST /api/bookings
POST /api/bookings/{id}/cancel
```

The Router should not contain business logic.

---

# 11. Middleware

Middleware handles cross-cutting HTTP concerns.

Baseline middleware includes:

```text id="4v8zqk"
AuthMiddleware
CsrfMiddleware
RoleMiddleware
```

Possible future middleware:

```text id="kwj5ks"
RateLimitMiddleware
RequestIdMiddleware
```

---

# 12. Authentication Middleware

Authentication middleware determines whether the request has a valid authenticated session.

It should:

1. Inspect the session.
2. Validate the authenticated user.
3. Reject unauthenticated protected requests.
4. Make authenticated user information available to the request context.

It must not implement feature-specific business rules.

---

# 13. CSRF Middleware

CSRF protection applies to state-changing requests.

Baseline protected methods:

```text id="5x14sm"
POST
PUT
PATCH
DELETE
```

GET requests must not modify business state.

The CSRF token must be:

* Generated securely
* Stored in session
* Validated server-side
* Available to AJAX requests through the shared AJAX helper

---

# 14. RBAC Middleware

RBAC middleware protects routes requiring specific roles.

Example:

```text id="by0xni"
Admin Route
    ↓
RoleMiddleware
    ↓
admin required
```

However, role middleware is not sufficient for every authorization decision.

Object-level and business-specific authorization belongs in Policies.

---

# 15. Controller Layer

Controllers are responsible for HTTP orchestration.

A controller may:

1. Receive request.
2. Read request parameters.
3. Invoke Validator.
4. Invoke Service.
5. Convert result to Response.
6. Return HTML or JSON.

A controller must not:

* Contain SQL
* Contain complex business rules
* Perform database transactions directly
* Send email directly
* Create notifications directly
* Calculate complex policies
* Contain authorization logic that belongs in Policy/RBAC

---

# 16. Thin Controller Principle

Preferred:

```text id="bxq43p"
Controller
    ↓
Validator
    ↓
Service
    ↓
Response
```

Avoid:

```text id="d2o7d8"
Controller
    ↓
SQL
    ↓
Policy logic
    ↓
Booking calculations
    ↓
Email
    ↓
Notification
```

The second structure creates tightly coupled and difficult-to-test controllers.

---

# 17. Validator Layer

Validators are responsible for validating external input.

Examples:

```text id="v3e0px"
LoginValidator
BookingValidator
ResourceValidator
ApprovalValidator
ReportValidator
UserValidator
```

Validators handle:

* Required fields
* Type validation
* Format validation
* Length validation
* Range validation
* Cross-field input consistency

Validators should not perform business authorization.

---

# 18. Validation vs Policy

The distinction is important.

### Validator

Answers:

> Is this input structurally valid?

Example:

```text
date = valid date
capacity = positive integer
email = valid format
```

### Policy

Answers:

> Is this operation allowed under the business rules?

Example:

```text
Does this user exceed the peak-hour limit?
Does this booking require approval?
Can this supervisor approve this booking?
Can this user cancel this booking?
```

---

# 19. Service Layer

The Service layer contains application workflows and business orchestration.

Examples:

```text id="q5o1xw"
AuthService
ResourceService
BookingService
BookingApprovalService
NotificationService
ReportService
UserService
```

A Service may coordinate:

```text
Validator result
Policy
Repository
Transaction
Event Dispatcher
```

The Service is the main location for multi-step business operations.

---

# 20. Service Responsibilities

A Service may:

* Start transactions
* Call repositories
* Evaluate policies
* Coordinate multiple repositories
* Enforce workflow transitions
* Dispatch events after commit
* Return application-level results

A Service should not:

* Generate HTML
* Read raw `$_POST`
* Directly manipulate HTTP headers
* Render templates
* Contain SQL

---

# 21. Repository Layer

Repositories encapsulate database access.

Examples:

```text id="4h1ax7"
UserRepository
RoleRepository
ResourceRepository
ResourceTypeRepository
LocationRepository
TimeSlotRepository
PolicyRepository
PolicyRuleRepository
BookingRepository
BookingApprovalRepository
NotificationRepository
AuditLogRepository
SystemSettingRepository
```

Responsibilities:

* SQL queries
* Prepared statements
* Parameter binding
* Row mapping
* Persistence
* Retrieval
* Query composition

Repositories must not contain HTTP or UI logic.

---

# 22. Repository Contract

Repositories should expose meaningful domain-oriented methods.

Preferred:

```text id="p6p6fz"
findById()
findByEmail()
findActive()
search(criteria)
create()
update()
delete()
```

Avoid exposing generic SQL execution throughout the application.

For complex reporting, dedicated query repositories may be used.

---

# 23. Base Repository

A shared BaseRepository may provide:

* PDO access
* Query execution helpers
* Fetch helpers
* Common mapping utilities
* Pagination helpers

However, BaseRepository must remain lightweight.

It must not become a giant abstraction containing every repository behavior.

---

# 24. Database Singleton

The database connection should use a single shared PDO instance per request/process context.

Conceptually:

```text id="xxc19r"
Database
    ↓
PDO
```

The Database component is responsible for:

* Creating the PDO connection
* Configuring PDO
* Error mode
* Fetch mode
* Connection attributes

Repositories receive or access the shared connection through the approved infrastructure.

---

# 25. Singleton Principle

The Singleton pattern is permitted specifically for infrastructure such as the database connection.

It should not be used indiscriminately.

Avoid:

```text id="z7c8n1"
Singleton UserService
Singleton BookingService
Singleton Repository
Singleton Validator
```

Prefer dependency injection for application components.

---

# 26. Dependency Injection

Application services should receive their dependencies explicitly.

Example:

```text id="txg2w1"
BookingService(
    BookingRepository,
    ResourceRepository,
    TimeSlotRepository,
    PolicyEngine,
    TransactionManager,
    EventDispatcher
)
```

This improves:

* Testability
* Maintainability
* Dependency visibility
* Replacement of components

---

# 27. Dependency Container

Because the project uses Pure PHP, a lightweight application container may be implemented.

The container may construct:

* Database
* Repositories
* Services
* Validators
* Policies
* Event Dispatcher

The container must not hide dependencies so aggressively that the architecture becomes difficult to understand.

---

# 28. Policy Layer

Policies contain business authorization and domain rules.

Examples:

```text id="1i5twu"
BookingPolicy
ResourcePolicy
ApprovalPolicy
UserPolicy
ReportPolicy
```

Policies answer questions such as:

```text
Can this user perform this action?
Does this booking comply with the rules?
Does this booking require approval?
```

---

# 29. Policy Engine

Dynamic booking rules should be evaluated through a PolicyEngine.

Example:

```text id="ydz8w5"
BookingService
      ↓
PolicyEngine
      ↓
BookingPolicy
      ↓
Policy rules
      ↓
Decision
```

Possible results:

```text id="c6ecg6"
allowed
denied
approval_required
```

The exact result contract will be defined in:

```text id="jv8n0m"
09-component-contracts.md
```

---

# 30. RBAC vs Policy

RBAC answers:

> Does this role have access to this capability?

Policy answers:

> Given this user, resource, booking, and context, is this specific operation allowed?

Example:

```text id="x2wq8z"
RoleMiddleware
    ↓
supervisor
    ↓
allowed to access approval area

ApprovalPolicy
    ↓
Is this particular booking within this supervisor's authority?
```

Both layers are required.

---

# 31. Search Criteria

Search Criteria objects encapsulate filtering and sorting requirements.

Examples:

```text id="j7u0t6"
ResourceCriteria
BookingCriteria
UserCriteria
ReportCriteria
NotificationCriteria
```

They may contain:

* Search term
* Status
* Date range
* Resource ID
* User ID
* Page
* Per-page
* Sort
* Direction

Repositories consume these criteria.

---

# 32. Search Criteria Responsibilities

Search Criteria should:

* Represent filters
* Normalize values
* Enforce basic parameter structure
* Carry pagination
* Carry approved sort information

They should not:

* Execute SQL
* Determine user authorization
* Modify database state

---

# 33. Transaction Helper

A TransactionManager/TransactionHelper centralizes transaction handling.

Conceptual API:

```text id="n2i6q7"
begin()
commit()
rollback()
transaction(callback)
```

Preferred usage:

```text id="a2h2cw"
transaction(function () {
    create booking
    create approval
});
```

The helper must ensure rollback occurs when an exception is raised.

---

# 34. Transaction Boundary Rule

Transactions belong around business operations, not arbitrary repository methods.

Example:

```text id="j7exad"
BookingService
    ↓
BEGIN
    ↓
multiple repositories
    ↓
COMMIT
```

Repositories should participate in the transaction rather than independently committing.

---

# 35. Booking Transaction

Booking creation must use a transaction when multiple records or concurrency-sensitive checks are involved.

Example:

```text id="cx3p6w"
BEGIN

lock/check relevant state

validate availability

evaluate policy

create booking

if approval required:
    create approval

COMMIT

dispatch event
```

---

# 36. Event / Observer Architecture

The application uses an Event Dispatcher for post-commit side effects.

Example:

```text id="9s2q2c"
BookingService
      ↓
COMMIT
      ↓
BookingCreated
      ↓
EventDispatcher
      ├── NotificationObserver
      ├── EmailObserver
      └── AuditObserver
```

This separates business transactions from secondary effects.

---

# 37. Event Timing

Events representing successful business operations must be dispatched after commit.

Required:

```text id="u0f0vf"
Database COMMIT
      ↓
Event Dispatch
```

Avoid:

```text id="7l8b3d"
Event Dispatch
      ↓
Database COMMIT
```

The latter may send notifications for operations that later fail.

---

# 38. Observer Failure Isolation

Notification/email/audit observers should be isolated from the core transaction.

Example:

```text id="t2kq3v"
Booking committed
      ↓
Notification succeeds
      ↓
Email fails
      ↓
Booking remains committed
```

The system should log observer failures appropriately.

---

# 39. Event Types

Baseline events:

```text id="8apm4j"
BookingCreated
BookingApproved
BookingRejected
BookingCancelled
```

Additional events may include:

```text id="8k0xcs"
ResourceCreated
ResourceUpdated
ResourceDeleted
UserCreated
UserUpdated
RoleAssigned
```

Events should contain sufficient trusted information for observers.

---

# 40. Notification Architecture

Notifications are created through event observers.

Example:

```text id="0u8w3w"
BookingApproved
      ↓
NotificationObserver
      ↓
NotificationService
      ↓
NotificationRepository
      ↓
notifications
```

The BookingService must not directly contain notification creation logic.

---

# 41. Email Architecture

Email follows the same pattern:

```text id="7g0jtw"
BookingApproved
      ↓
EmailObserver
      ↓
MailerService
      ↓
SMTP / Mail Provider
```

Email templates must remain separate from booking business logic.

---

# 42. Audit Architecture

Audit logging follows:

```text id="p5yrn6"
Event
 ↓
AuditObserver
 ↓
AuditLogService
 ↓
AuditLogRepository
 ↓
audit_logs
```

This allows auditing to be expanded without modifying every business Service.

---

# 43. Response Layer

A shared Response component should standardize HTTP responses.

It may provide:

```text id="t8q5np"
json()
html()
redirect()
file()
error()
```

API responses should follow the conventions defined in:

```text id="xj9x7v"
12-error-response-conventions.md
```

---

# 44. API Architecture

The API is REST-style.

Typical mapping:

```text id="r8v6a4"
GET     → retrieve
POST    → create/action
PUT     → replace/update
PATCH   → partial update
DELETE  → delete
```

Business workflow actions may use action endpoints when appropriate.

Example:

```text id="afq7ks"
POST /api/bookings/{id}/cancel
POST /api/approvals/{id}/approve
POST /api/approvals/{id}/reject
```

---

# 45. AJAX Architecture

Frontend AJAX requests use a shared helper.

Conceptually:

```text id="u4j9ki"
$.ajax(...)
      ↓
ajaxHelper
      ↓
CSRF handling
      ↓
JSON response handling
      ↓
success/error callback
```

The helper should centralize:

* CSRF header/data
* JSON parsing
* Common error handling
* Loading state
* Authentication failures
* Validation errors

---

# 46. View Architecture

Views should remain presentation-focused.

A view may:

* Display server-provided data
* Render forms
* Render tables
* Include Bootstrap components
* Include frontend scripts

A view should not:

* Execute SQL
* Instantiate repositories
* Decide authorization
* Perform complex business calculations

---

# 47. API vs Page Controllers

The application may use separate controllers for page rendering and API endpoints.

Example:

```text id="kn8q7w"
ResourceController
    → HTML pages

ResourceApiController
    → JSON API
```

Alternatively, a single controller may expose both when the implementation remains clean.

The separation should be based on clarity rather than duplication.

---

# 48. Authentication Architecture

Authentication flow:

```text id="8y8t9k"
Login Page
    ↓
POST /api/auth/login
    ↓
AuthController
    ↓
LoginValidator
    ↓
AuthService
    ↓
UserRepository
    ↓
Password Verification
    ↓
Session
    ↓
Response
```

Current authenticated user:

```text id="6fdp1r"
GET /api/auth/me
```

The response should include sufficient authenticated-user information for the frontend, including roles and CSRF token where specified.

---

# 49. Authorization Architecture

Protected request:

```text id="i0w6po"
Request
 ↓
Session Authentication
 ↓
AuthMiddleware
 ↓
RoleMiddleware
 ↓
Controller
 ↓
Service
 ↓
Policy
 ↓
Repository
```

Not every endpoint requires every layer explicitly.

However, authorization must occur before sensitive data or actions are exposed.

---

# 50. Booking Architecture

Booking flow:

```text id="4iq2la"
AJAX
 ↓
Booking API
 ↓
Auth
 ↓
CSRF
 ↓
Validator
 ↓
BookingService
 ↓
ResourceRepository
 ↓
TimeSlotRepository
 ↓
Availability
 ↓
PolicyEngine
 ↓
Transaction
 ↓
BookingRepository
 ↓
ApprovalRepository if required
 ↓
COMMIT
 ↓
EventDispatcher
 ↓
Notification / Email / Audit
 ↓
Response
```

This is the canonical booking workflow.

---

# 51. Approval Architecture

Approval flow:

```text id="v5yrh6"
Supervisor/Admin
 ↓
Approval API
 ↓
Auth/RBAC
 ↓
ApprovalValidator
 ↓
ApprovalService
 ↓
ApprovalPolicy
 ↓
Transaction
 ↓
Lock Booking
 ↓
Lock Approval
 ↓
Validate State
 ↓
Update Approval
 ↓
Update Booking
 ↓
COMMIT
 ↓
Event
 ↓
Notification / Email / Audit
```

---

# 52. Reporting Architecture

Reporting flow:

```text id="7m3h7m"
Report Request
 ↓
Auth/RBAC
 ↓
ReportValidator
 ↓
ReportPolicy
 ↓
ReportService
 ↓
ReportCriteria
 ↓
ReportRepository
 ↓
PostgreSQL
 ↓
ReportResult
 ↓
JSON / HTML
```

Export:

```text id="8u6pwm"
ReportResult
 ↓
ExcelExporter / PdfExporter
 ↓
FileResponse
```

---

# 53. Admin Architecture

Admin operations follow the same architecture.

Example:

```text id="c7d2c1"
Admin UI
 ↓
AJAX
 ↓
API
 ↓
Auth
 ↓
RBAC
 ↓
Validator
 ↓
Service
 ↓
Policy
 ↓
Repository
 ↓
Database
```

Admin privileges must not bypass validation or service-layer rules.

---

# 54. Module Boundaries

The application should be organized by domain/module where practical.

Recommended conceptual modules:

```text id="5w1jdu"
Auth
Users
Roles
Resources
Resource Types
Locations
Time Slots
Policies
Bookings
Approvals
Notifications
Audit
Reports
Exports
```

Shared infrastructure belongs under Core/Infrastructure rather than inside one domain.

---

# 55. Recommended Project Structure

The baseline project structure is:

```text id="ym8t2s"
project/
│
├── app/
│   ├── Controllers/
│   │   ├── AuthController.php
│   │   ├── BookingController.php
│   │   ├── BookingApprovalController.php
│   │   ├── ResourceController.php
│   │   ├── ReportController.php
│   │   └── ...
│   │
│   ├── Services/
│   │   ├── AuthService.php
│   │   ├── BookingService.php
│   │   ├── BookingApprovalService.php
│   │   ├── NotificationService.php
│   │   ├── ReportService.php
│   │   └── ...
│   │
│   ├── Repositories/
│   │   ├── UserRepository.php
│   │   ├── BookingRepository.php
│   │   ├── ResourceRepository.php
│   │   └── ...
│   │
│   ├── Validators/
│   │   ├── LoginValidator.php
│   │   ├── BookingValidator.php
│   │   ├── ResourceValidator.php
│   │   └── ...
│   │
│   ├── Policies/
│   │   ├── BookingPolicy.php
│   │   ├── ApprovalPolicy.php
│   │   ├── ResourcePolicy.php
│   │   └── ...
│   │
│   ├── Events/
│   │   ├── BookingCreated.php
│   │   ├── BookingApproved.php
│   │   └── ...
│   │
│   ├── Observers/
│   │   ├── NotificationObserver.php
│   │   ├── EmailObserver.php
│   │   └── AuditObserver.php
│   │
│   ├── Models/
│   │   └── ...
│   │
│   └── DTOs/
│       └── ...
│
├── core/
│   ├── Database/
│   ├── Http/
│   ├── Routing/
│   ├── Session/
│   ├── Security/
│   ├── Validation/
│   ├── Authorization/
│   ├── Events/
│   ├── Transactions/
│   ├── Search/
│   └── Support/
│
├── config/
│
├── database/
│   ├── migrations/
│   ├── seeds/
│   └── sql/
│
├── public/
│   ├── index.php
│   ├── assets/
│   │   ├── css/
│   │   ├── js/
│   │   └── images/
│   └── ...
│
├── resources/
│   ├── views/
│   ├── emails/
│   └── ...
│
├── routes/
│   ├── web.php
│   └── api.php
│
├── storage/
│   ├── logs/
│   └── exports/
│
├── tests/
│
├── docs/
│
├── vendor/
│
├── .env
├── .env.example
├── composer.json
└── README.md
```

The exact directory names may be adjusted during Phase 2, but the architectural responsibilities must remain intact.

---

# 56. Public Entry Point

The web server should expose only the public directory.

Primary entry point:

```text id="n4j3xd"
public/index.php
```

The application bootstrap should then:

```text id="1n5w8w"
load environment
↓
initialize autoloader
↓
initialize application
↓
register routes
↓
dispatch request
```

Application source files should not be directly web-accessible.

---

# 57. Configuration Architecture

Configuration is divided into:

### Environment Configuration

Sensitive or environment-specific values:

```text id="cck9e7"
DATABASE_HOST
DATABASE_PORT
DATABASE_NAME
DATABASE_USER
DATABASE_PASSWORD
APP_KEY
MAIL_HOST
MAIL_USERNAME
MAIL_PASSWORD
```

### Application Configuration

Non-secret configuration:

```text id="1q0o2u"
pagination limits
upload/export limits
application name
timezone
```

Secrets must not be committed to source control.

---

# 58. Error Handling Architecture

Errors should be handled centrally.

Conceptual flow:

```text id="wd9js2"
Exception
 ↓
Application Error Handler
 ↓
Log internal details
 ↓
Generate safe response
```

Development environments may show additional debugging information.

Production-style behavior must avoid exposing:

* Stack traces
* SQL
* Credentials
* Internal paths

---

# 59. Exception Categories

The application may distinguish:

```text id="gk1w69"
ValidationException
AuthenticationException
AuthorizationException
NotFoundException
ConflictException
BusinessRuleException
DatabaseException
```

The exact exception hierarchy will be defined in the component contract specification.

---

# 60. Logging

Application logging should capture useful diagnostic information without exposing secrets.

Potential categories:

```text id="m7p3h4"
application
database
authentication
authorization
booking
approval
email
export
```

Logs must not contain:

* Passwords
* Password hashes
* Session IDs
* CSRF tokens
* SMTP credentials
* Access tokens

---

# 61. Security Architecture

Security is layered.

```text id="yq5u1b"
Browser
 ↓
CSRF
 ↓
Authentication
 ↓
RBAC
 ↓
Policy
 ↓
Validator
 ↓
Prepared SQL
 ↓
Database constraints
```

Important protections:

* Password hashing
* Session security
* CSRF
* SQL injection protection
* XSS prevention
* IDOR prevention
* Authorization
* Input validation
* Output escaping
* Secure headers where appropriate
* Error disclosure prevention
* Least privilege

---

# 62. IDOR Protection

Object identifiers received from the client must never automatically imply access.

Unsafe:

```text id="y5t4a8"
GET /api/bookings/123
```

and assuming the requester owns booking 123.

Correct:

```text id="g5v5mz"
Authenticate
    ↓
Load booking
    ↓
Policy / ownership check
    ↓
Allow or deny
```

This applies to:

* Bookings
* Notifications
* Resources
* Approvals
* Users
* Reports
* Exports

---

# 63. Output Escaping

User-controlled values must be escaped before being rendered into HTML.

Examples:

```text id="1n3k75"
notification.message
booking.notes
booking.purpose
resource.description
rejection_reason
```

JSON responses must use correct JSON encoding.

---

# 64. Database Security

Application code must use PDO prepared statements.

Repositories must not concatenate raw user input into SQL.

The database account should follow least privilege.

---

# 65. File Export Security

Export files must:

* Be generated server-side
* Use safe filenames
* Enforce authorization
* Enforce export limits
* Avoid arbitrary filesystem paths
* Prevent unauthorized file access

The `storage/exports` directory should not expose arbitrary files directly through the web server.

---

# 66. Dependency Management

Composer is used for external PHP libraries.

Potential dependencies include:

```text id="8n5ly6"
PHPMailer
PhpSpreadsheet
TCPDF / Dompdf / equivalent PDF library
```

The final library selection is an implementation decision.

External dependencies must be justified and documented.

---

# 67. No Framework Requirement

The architecture intentionally does not depend on:

```text
Laravel
Symfony
CodeIgniter
```

The project demonstrates understanding of architectural concepts by implementing the required infrastructure directly.

---

# 68. Design Pattern Summary

The project uses the following patterns:

| Pattern              | Purpose                                     |
| -------------------- | ------------------------------------------- |
| MVC                  | Separate HTTP/presentation responsibilities |
| Repository / DAO     | Isolate persistence                         |
| Service              | Coordinate business workflows               |
| Validator            | Validate external input                     |
| Policy               | Business authorization/rules                |
| RBAC                 | Role-based access                           |
| Singleton            | Shared database connection                  |
| Observer             | React to business events                    |
| Event Dispatcher     | Decouple side effects                       |
| Transaction Manager  | Safe multi-step operations                  |
| Search Criteria      | Structured filtering                        |
| Dependency Injection | Explicit dependencies                       |
| DTO / Result Object  | Structured data transfer                    |
| Front Controller     | Single public entry point                   |

---

# 69. Pattern Usage Rules

Patterns must solve real architectural problems.

Avoid adding patterns merely for the sake of having more patterns.

For example:

### Repository

Required because database access must be separated from business logic.

### Service

Required because workflows involve multiple operations.

### Policy

Required because authorization and business rules are dynamic.

### Observer

Required because notification/email/audit are side effects.

### Search Criteria

Required because multiple modules need reusable filtering/pagination.

### Singleton

Restricted mainly to infrastructure such as the database connection.

---

# 70. Anti-Patterns to Avoid

The following are prohibited unless explicitly justified:

### Fat Controller

```text id="w8x1a5"
Controller contains business logic + SQL
```

### God Service

One giant Service controlling the entire application.

### God Repository

One repository containing every SQL query.

### Global State

Uncontrolled global variables.

### Static Everything

Making every class static prevents dependency injection and testing.

### Business Logic in Views

Views must not decide booking policy.

### Business Logic in JavaScript

Frontend code must not be authoritative.

### SQL in Views

Never.

### SQL in Controllers

Never.

### Email in BookingRepository

Never.

### Notification Creation in Controller

Never.

### Database Triggers for Application Events

Avoid in baseline architecture.

---

# 71. Feature Implementation Template

Every major feature should follow this structure:

```text id="3j3jif"
1. Specification
2. Contract
3. Model / DTO if required
4. Repository
5. Validator
6. Policy
7. Service
8. Controller
9. Route
10. API
11. View
12. AJAX
13. Event / Observer if required
14. Tests
```

Not every feature requires every component.

---

# 72. Master Data CRUD Template

For entities such as Resource Types:

```text id="n8c5hy"
AJAX
 ↓
API Controller
 ↓
Validator
 ↓
Service
 ↓
Policy
 ↓
Repository
 ↓
Database
```

Typical operations:

```text
list
get
create
update
delete/deactivate
```

---

# 73. Business Workflow Template

For bookings:

```text id="nyj3x5"
Request
 ↓
Authentication
 ↓
Validation
 ↓
Authorization
 ↓
Policy
 ↓
Transaction
 ↓
Repositories
 ↓
Commit
 ↓
Events
 ↓
Response
```

Business workflows should not be treated as unrestricted CRUD.

---

# 74. Request Lifecycle

The canonical HTTP lifecycle is:

```text id="u3a4d9"
1. Browser sends request
2. Front Controller receives request
3. Bootstrap initializes application
4. Router matches route
5. Middleware executes
6. Controller receives request
7. Validator validates input
8. Service executes workflow
9. Policy checks business authorization
10. Repository accesses database
11. Transaction commits if required
12. Event Dispatcher processes post-commit events
13. Service returns result
14. Controller builds Response
15. Browser receives response
```

---

# 75. API Request Lifecycle

For an AJAX API request:

```text id="f5a3ra"
jQuery
 ↓
AJAX Helper
 ↓
HTTP
 ↓
Router
 ↓
Middleware
 ↓
API Controller
 ↓
Validator
 ↓
Service
 ↓
Policy
 ↓
Repository
 ↓
Response
 ↓
JSON
 ↓
AJAX Helper
 ↓
UI update
```

---

# 76. Page Request Lifecycle

For an HTML page:

```text id="8s6m2n"
Browser
 ↓
Router
 ↓
Middleware
 ↓
Page Controller
 ↓
Service
 ↓
Repository
 ↓
View
 ↓
HTML Response
```

The view should receive prepared data.

---

# 77. Error Lifecycle

```text id="f7z9py"
Error / Exception
 ↓
Service / Repository / Controller
 ↓
Application Error Handler
 ↓
Log
 ↓
Safe Response
```

For APIs:

```text id="z9t0po"
JSON error
```

For HTML:

```text id="m7u5xe"
Error page / redirect / flash message
```

---

# 78. Transaction + Event Lifecycle

For a booking requiring approval:

```text id="7b7d7f"
HTTP Request
      ↓
BookingService
      ↓
BEGIN
      ↓
Availability
      ↓
Policy
      ↓
Create Booking
      ↓
Create Approval
      ↓
COMMIT
      ↓
BookingCreated Event
      ↓
Observers
   ├── Notification
   ├── Email
   └── Audit
      ↓
HTTP Response
```

If the transaction fails:

```text id="3s6f4u"
ROLLBACK
      ↓
No success event
      ↓
Error Response
```

---

# 79. Concurrency Architecture

Concurrency-sensitive operations must be protected by:

```text id="flz3p4"
Database transaction
+
appropriate row locking
+
availability check
+
database uniqueness constraint
```

This is especially important for:

* Booking creation
* Booking approval
* Booking cancellation

The Service layer coordinates the operation.

---

# 80. Testability

The architecture should allow testing of business logic without requiring a browser.

For example:

```text id="5s4wq3"
BookingService
    ↓
Mock/Fake Repository
    ↓
Test
```

Policies and Validators should also be independently testable.

Dependency injection is therefore preferred over hidden global dependencies.

---

# 81. Unit-Level Test Targets

At minimum, test independently:

```text id="x2ps7v"
Validators
Policies
Services
Search Criteria
Response formatting
Authorization
Repository behavior where practical
```

Integration tests should cover:

```text id="w7g2dd"
Database constraints
Booking concurrency
API endpoints
Authentication
RBAC
Event flow
Exports
```

---

# 82. Maintainability Rules

New features must follow the existing architecture.

A developer adding a new feature should be able to answer:

```text
Where is input validation?
Where is authorization?
Where is business logic?
Where is SQL?
Where is the API?
Where is the UI?
Where are side effects?
Where are tests?
```

If the answer is unclear, the feature architecture is probably too coupled.

---

# 83. Feature Dependency Rule

A feature must not depend on a later architectural layer that has not been implemented.

The implementation order should follow:

```text
Infrastructure
    ↓
Shared Components
    ↓
Authentication
    ↓
Authorization
    ↓
Master Data
    ↓
Policies
    ↓
Availability
    ↓
Booking
    ↓
Approval
    ↓
Events
    ↓
Notifications
    ↓
Email
    ↓
Reports
    ↓
Exports
    ↓
Final UI
```

This aligns with the implementation roadmap.

---

# 84. Architecture Freeze

The following architectural decisions are frozen unless explicitly changed:

1. Pure PHP is used.
2. PostgreSQL is used.
3. MVC is used.
4. Controllers remain thin.
5. Services contain application workflows.
6. Repositories contain persistence logic.
7. Validators handle input validation.
8. Policies handle business authorization and dynamic rules.
9. RBAC handles role-based access.
10. Database access uses PDO.
11. The database connection uses a controlled Singleton/shared connection.
12. Application dependencies should use dependency injection.
13. Transactions are coordinated by the Service layer.
14. Search Criteria represents filtering and pagination.
15. Events are dispatched after successful commits.
16. Observers handle notification, email, and audit side effects.
17. AJAX uses a shared helper.
18. APIs return standardized JSON responses.
19. Bootstrap provides the responsive UI foundation.
20. Final visual polish is separated from core functionality.
21. SQL must not exist in controllers or views.
22. Business rules must not be authoritative in JavaScript.
23. Authorization must be enforced server-side.
24. Complex reporting queries may use dedicated report repositories.
25. Exporters consume report results rather than implementing separate business queries.
26. External dependencies are managed through Composer.
27. The application uses a front controller.
28. The public web root exposes only `public/`.
29. The architecture must remain testable.
30. New features must follow the established dependency direction.

This document is the primary architectural contract for implementation.
