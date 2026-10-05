# 13 — Dependency Graph

## 1. Purpose

This document defines the dependency order of the Campus Service Booking System.

The purpose is to ensure that:

* shared infrastructure is implemented before components that depend on it
* contracts are defined before implementations
* low-level components do not depend on high-level components
* business workflows do not depend on controllers or UI
* cross-cutting concerns are available before business features require them
* circular dependencies are avoided
* implementation can proceed incrementally
* later phases do not require unnecessary architectural rewrites

This document is the implementation dependency authority for the project.

---

# 2. Dependency Direction

The primary dependency direction is:

```text
Presentation
    ↓
Application
    ↓
Domain
    ↓
Infrastructure
```

With the following practical request flow:

```text
HTTP Request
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
Database
```

Supporting components:

```text
Service
 ├── Transaction Manager
 ├── Policy
 └── Event Dispatcher

Repository
 └── Search Criteria

Event Dispatcher
 └── Observers
      ├── Notification Service
      ├── Mailer Service
      └── Audit Service
```

---

# 3. High-Level Dependency Graph

The complete system can be represented conceptually as:

```text
                         ┌─────────────────────┐
                         │     PostgreSQL      │
                         └──────────▲──────────┘
                                    │
                         ┌──────────┴──────────┐
                         │    Repositories     │
                         └──────────▲──────────┘
                                    │
                 ┌──────────────────┴──────────────────┐
                 │                                     │
          ┌──────┴──────┐                       ┌──────┴──────┐
          │   Services  │                       │   Policies  │
          └──────▲──────┘                       └──────▲──────┘
                 │                                     │
                 └──────────────────┬──────────────────┘
                                    │
                            ┌───────┴────────┐
                            │  Application   │
                            │   Workflows    │
                            └───────▲────────┘
                                    │
                         ┌──────────┴──────────┐
                         │     Controllers     │
                         └──────────▲──────────┘
                                    │
                         ┌──────────┴──────────┐
                         │     Middleware      │
                         └──────────▲──────────┘
                                    │
                         ┌──────────┴──────────┐
                         │        Router       │
                         └──────────▲──────────┘
                                    │
                         ┌──────────┴──────────┐
                         │     HTTP / AJAX     │
                         └─────────────────────┘
```

---

# 4. Infrastructure Dependency Layer

The lowest-level application components must have minimal dependencies.

Recommended dependency order:

```text
PHP
 ↓
Composer
 ↓
Environment Configuration
 ↓
Autoloader
 ↓
Configuration
 ↓
Database
 ↓
Request / Response
 ↓
Session
 ↓
CSRF
 ↓
Router
```

These components form the foundation for the rest of the application.

---

# 5. Composer and Autoloading

The first implementation dependency is:

```text
Composer
    ↓
PSR-4 Autoloader
```

All application classes should be loaded through Composer/autoloading.

Application code should not rely on:

```text
require_once
include_once
```

for ordinary class dependencies.

---

# 6. Environment Configuration

Configuration is required by infrastructure components.

Dependency:

```text
.env
 ↓
Environment Loader
 ↓
Configuration
```

Configuration may provide:

```text
APP_ENV
APP_DEBUG
APP_URL
DB_HOST
DB_PORT
DB_NAME
DB_USER
DB_PASSWORD
MAIL_HOST
MAIL_PORT
MAIL_USERNAME
MAIL_PASSWORD
MAIL_FROM
```

Secrets must remain outside version-controlled source code.

---

# 7. Database Dependency

The database layer depends on configuration.

```text
Environment
    ↓
Database Configuration
    ↓
Database Singleton
    ↓
PDO PostgreSQL Connection
```

Repositories depend on the database abstraction.

No repository should establish its own independent database connection.

---

# 8. Database Singleton

The database connection is a shared infrastructure service.

Dependency:

```text
Database Configuration
        ↓
Database
        ↓
PDO
```

Repositories receive or access the shared database abstraction according to the dependency-injection strategy defined during implementation.

The Singleton responsibility is limited to managing the shared database connection.

It must not become a global container for unrelated services.

---

# 9. Request and Response

The HTTP abstraction depends on the PHP runtime and application configuration but should not depend on business modules.

```text
PHP
 ↓
Request
Response
```

Request handles:

* HTTP method
* URI
* query parameters
* request body
* headers
* session-related request information

Response handles:

* status code
* headers
* JSON responses
* redirects
* HTML responses where appropriate

---

# 10. Session

Session management depends on the HTTP/application infrastructure.

```text
Configuration
    ↓
Session
    ↓
Authentication
```

Session must not depend on:

```text
BookingService
ResourceService
NotificationService
```

It is infrastructure.

---

# 11. CSRF

CSRF protection depends on session/security infrastructure.

```text
Session
    ↓
CSRF Manager
    ↓
CSRF Middleware
```

CSRF must be available before state-changing AJAX/API operations are implemented.

---

# 12. Router

The router depends on:

```text
Request
Response
Middleware infrastructure
Controller contracts
```

Conceptually:

```text
Request
   ↓
Router
   ↓
Middleware
   ↓
Controller
```

The router should not depend on individual repositories or database queries.

---

# 13. Middleware Dependency

Middleware sits between routing and controllers.

```text
Router
 ↓
Middleware
 ↓
Controller
```

Typical middleware:

```text
AuthMiddleware
CsrfMiddleware
RoleMiddleware
```

Middleware may depend on:

```text
Session
RBAC / Authorization service
CSRF manager
Request
Response
```

Middleware must not directly implement booking business rules.

---

# 14. Core Contract Dependency

Before concrete implementations, shared interfaces/contracts must exist.

```text
Component Contracts
       ↓
Concrete Implementations
```

Important contracts include:

```text
Repository
Service
Validator
Policy
Authorization
Event
Observer
EventDispatcher
TransactionManager
SearchCriteria
Mailer
Exporter
ReportService
```

The contracts define dependency direction and reduce future refactoring.

---

# 15. Repository Dependency

Repository dependencies:

```text
Repository Contract
      ↓
Concrete Repository
      ↓
Database
```

Optional:

```text
SearchCriteria
      ↓
Repository
```

Repositories may depend on:

* Database
* Search Criteria
* entity/data mapping structures

Repositories must not depend on:

* Controllers
* HTTP Response
* AJAX
* HTML
* UI
* browser state

---

# 16. Search Criteria Dependency

Search Criteria is a shared read/query abstraction.

```text
Request parameters
      ↓
SearchCriteria
      ↓
Repository
```

Search Criteria should support:

```text
filters
search
sort
direction
page
per_page
```

It should normalize and validate query parameters before repositories construct SQL.

---

# 17. Validator Dependency

Validators operate on untrusted input.

```text
Request
   ↓
Validator
   ↓
ValidationResult
```

Validators may depend on:

* validation rules
* shared validation utilities
* normalized input structures

Validators should not depend on:

```text
Controller
HTML
AJAX
Response
```

Validators should not mutate business state.

---

# 18. Policy Dependency

Policies evaluate business and authorization rules.

```text
Service
   ↓
Policy
```

Policies may require:

```text
Repository read operations
Current user context
Policy configuration
Resource information
Booking information
```

However, policies should not perform business mutations.

For example:

```text
BookingPolicy
    ↓
Can booking proceed?
```

not:

```text
BookingPolicy
    ↓
INSERT booking
```

---

# 19. RBAC Dependency

RBAC is required by protected application operations.

Conceptually:

```text
Users
 ↓
Roles
 ↓
Authorization
 ↓
Middleware / Policy
```

RBAC depends on:

```text
UserRepository
RoleRepository
Session/Auth context
```

It is then consumed by:

```text
AuthMiddleware
RoleMiddleware
Policies
Services where necessary
```

---

# 20. Authentication Dependency

Authentication depends on:

```text
UserRepository
Password verification
Session
Validator
```

Flow:

```text
Login Request
     ↓
Login Validator
     ↓
Auth Service
     ↓
User Repository
     ↓
Database
```

After successful authentication:

```text
AuthService
   ↓
Session
```

Authentication must exist before protected application modules.

---

# 21. Authorization Dependency

Authorization depends on:

```text
Authentication
RBAC
Policies
```

Conceptually:

```text
Authentication
      ↓
Current User
      ↓
Roles
      ↓
Authorization
      ↓
Policy
```

Authorization must be available before resource administration, booking, approval, reports, and other protected workflows.

---

# 22. Master Data Dependency Graph

The resource domain has the following dependency order:

```text
Resource Types
      ↓
Locations
      ↓
Resources
      ↓
Time Slots
```

More precisely:

```text
resource_types
      ↓
resources
      ↑
locations
```

and:

```text
time_slots
```

is independently required by bookings.

---

# 23. Resource Type Dependency

Resource Types are foundational master data.

Dependencies:

```text
Database
Repository Contract
Service Contract
Validator
RBAC
```

Resource Types do not depend on:

```text
Resources
Bookings
Approvals
Notifications
Reports
```

They can therefore be implemented early.

---

# 24. Location Dependency

Locations are also master data.

Dependencies:

```text
Database
Repository Contract
Service Contract
Validator
RBAC
```

Resources depend on Locations.

```text
Location
   ↓
Resource
```

---

# 25. Resource Dependency

Resources depend on:

```text
Resource Type
Location
```

and shared infrastructure:

```text
Repository
Service
Validator
Policy
RBAC
SearchCriteria
```

Conceptually:

```text
Resource Type
      ↓
   Resource
      ↑
   Location
```

Resources must exist before availability and booking features.

---

# 26. Time Slot Dependency

Time Slots are required by booking.

```text
Time Slot
    ↓
Booking
```

Time Slots may include:

```text
name
start_time
end_time
is_peak
is_active
```

They do not depend on bookings.

---

# 27. Policy Dependency

Policies depend on:

```text
Policy
Policy Rule
```

and shared infrastructure.

```text
policies
    ↓
policy_rules
```

The Policy Engine is then consumed by booking and approval workflows.

---

# 28. Policy Engine Dependency

The Policy Engine should be implemented before booking.

Dependency:

```text
Policy Repository
Policy Rule Repository
Current User Context
Resource data
Booking data
      ↓
Policy Engine
```

The Policy Engine must be capable of determining:

```text
Can this user perform the operation?
Does the booking violate a policy?
Does the resource require approval?
Does the user exceed a booking limit?
```

---

# 29. Availability Dependency

Availability depends on:

```text
Resources
Time Slots
Bookings
Repository
SearchCriteria
Transaction support
```

Conceptually:

```text
Resource
Time Slot
Booking
   ↓
Availability Service
```

Availability must exist before the booking UI is finalized.

---

# 30. Booking Dependency

Booking is one of the central application domains.

It depends on:

```text
Authentication
RBAC
Resources
Time Slots
Availability
Validator
Policy Engine
Booking Repository
Transaction Manager
```

Conceptually:

```text
User
 ↓
Resource
 ↓
Time Slot
 ↓
Availability
 ↓
Policy
 ↓
Booking
```

Booking must not depend on:

```text
HTML
jQuery
Bootstrap
Email templates
```

---

# 31. Booking Transaction Dependency

Booking creation requires:

```text
BookingService
      ↓
TransactionManager
      ↓
Database
```

The transaction must protect:

```text
availability check
conflict detection
booking creation
approval record creation when required
```

This must be implemented before booking is considered complete.

---

# 32. Approval Dependency

Approval depends on booking.

```text
Booking
   ↓
Approval
```

Approval additionally requires:

```text
Authentication
RBAC
Approval Policy
Validator
TransactionManager
Approval Repository
Booking Repository
```

Therefore:

```text
Booking
   ↓
Approval
```

Approval should not be implemented before the booking domain is stable enough to support its workflow.

---

# 33. Booking Events Dependency

Events depend on the event contracts and completed business workflows.

```text
Event Contract
      ↓
Event Dispatcher
      ↓
Booking Events
```

Booking events depend on:

```text
BookingService
TransactionManager
EventDispatcher
```

Events must be dispatched only after the primary transaction commits.

---

# 34. Notification Dependency

Notifications depend on:

```text
Booking Events
Approval Events
Notification Repository
Notification Service
Event Dispatcher
Observer
```

Conceptually:

```text
Booking
   ↓
Commit
   ↓
Booking Event
   ↓
Notification Observer
   ↓
Notification Service
   ↓
Notification Repository
```

Notifications must not become a dependency required to successfully create a booking.

---

# 35. Email Dependency

Email depends on:

```text
Event System
Mailer Contract
Mailer Implementation
Email Templates
Configuration
```

Conceptually:

```text
Booking/Approval Event
        ↓
Email Observer
        ↓
Mailer Service
        ↓
SMTP / Mail Provider
```

Email must remain a post-commit side effect.

---

# 36. Audit Dependency

Audit logging depends on:

```text
Event System
Audit Repository
Audit Service
```

Conceptually:

```text
Business Event
     ↓
Audit Observer
     ↓
Audit Service
     ↓
Audit Repository
```

Audit logging must not introduce a circular dependency into booking or approval.

---

# 37. Event Dependency Rule

Events and observers follow this direction:

```text
Business Service
      ↓
Event
      ↓
Event Dispatcher
      ↓
Observer
      ↓
Side-effect Service
```

Never:

```text
Notification
   ↓
BookingService
```

or:

```text
Mailer
   ↓
BookingService
```

Side-effect components must not call the original business workflow to repeat it.

---

# 38. Dashboard Dependency

Dashboards depend on completed domain data.

```text
Bookings
Resources
Approvals
Notifications
Users
      ↓
Dashboard Services
      ↓
Dashboard APIs
      ↓
Dashboard UI
```

Dashboard components are read-oriented.

They should not become dependencies of core booking operations.

---

# 39. Reporting Dependency

Reports depend on:

```text
Database
Repositories / Query Components
SearchCriteria
RBAC
ReportService
```

Conceptually:

```text
Domain Data
    ↓
Report Query
    ↓
ReportService
    ↓
Report API
    ↓
Report UI
```

Reports must not modify business data.

---

# 40. Export Dependency

Exports depend on reports.

```text
ReportService
      ↓
ReportResult
      ↓
Exporter
   ├── Excel
   └── PDF
```

The exporters must not independently reproduce report business logic.

This ensures:

```text
Report UI
    =
Report API
    =
Exported data definitions
```

---

# 41. Admin Dependency

Admin management depends on:

```text
Authentication
RBAC
User Management
Resource Management
Booking Management
Approval Management
Audit
```

Therefore the full admin interface should be implemented after the core domain workflows exist.

---

# 42. UI Dependency

The frontend depends on the backend contracts.

```text
API Contract
     ↓
AJAX Helper
     ↓
Page JavaScript
     ↓
HTML
     ↓
Bootstrap/CSS
```

The UI must not bypass the API/business layer.

---

# 43. AJAX Helper Dependency

The shared AJAX helper depends on:

```text
jQuery
CSRF contract
API response contract
```

Conceptually:

```text
jQuery
   ↓
AJAX Helper
   ↓
API
```

Individual pages should use the shared AJAX helper rather than duplicating:

```text
headers
CSRF handling
JSON parsing
error normalization
401 handling
```

---

# 44. UI Page Dependency

Each page follows:

```text
Page
 ↓
Page JavaScript
 ↓
AJAX Helper
 ↓
API
```

Example:

```text
resources/index.php
       ↓
resources.js
       ↓
ajax.js
       ↓
GET /api/resources
```

The page should not directly execute SQL or invoke PHP repositories.

---

# 45. Dependency Graph — Authentication

```text
Database
   ↓
Users
   ↓
UserRepository
   ↓
AuthService
   ↓
Session
   ↓
AuthMiddleware
   ↓
Protected Controllers
```

RBAC is then added:

```text
Users
Roles
UserRoles
   ↓
RBAC
   ↓
Auth/Role Middleware
```

---

# 46. Dependency Graph — Resource Management

```text
Resource Types
       ↓
Locations
       ↓
Resources
       ↓
SearchCriteria
       ↓
Resource Availability
       ↓
Booking
```

Resource management also depends on:

```text
Authentication
RBAC
Validator
Policy
Repository
Service
```

---

# 47. Dependency Graph — Booking

The complete booking dependency graph is:

```text
Users
Roles
Resources
Time Slots
Policies
Policy Rules
       ↓
Repositories
       ↓
Validators
       ↓
Policies
       ↓
Availability
       ↓
Transaction Manager
       ↓
Booking Service
       ↓
Booking Controller/API
       ↓
AJAX
       ↓
Booking UI
```

Post-commit:

```text
Booking Service
      ↓
COMMIT
      ↓
Booking Event
      ↓
Event Dispatcher
 ┌────┼─────────────┐
 ↓    ↓             ↓
Notify Email       Audit
```

---

# 48. Dependency Graph — Approval

```text
Booking
   ↓
Approval Repository
   ↓
Approval Policy
   ↓
Approval Validator
   ↓
Approval Service
   ↓
Transaction Manager
   ↓
Approval API
   ↓
Approval UI
```

Post-commit:

```text
Approval Service
      ↓
COMMIT
      ↓
Approval Event
      ↓
Observers
```

---

# 49. Dependency Graph — Notifications

```text
Booking/Approval Events
        ↓
Event Dispatcher
        ↓
Notification Observer
        ↓
Notification Service
        ↓
Notification Repository
        ↓
Database
```

Frontend:

```text
Notification API
      ↓
AJAX Helper
      ↓
Notification UI
```

---

# 50. Dependency Graph — Email

```text
Booking/Approval Events
        ↓
Event Dispatcher
        ↓
Email Observer
        ↓
Mailer Service
        ↓
PHPMailer / SMTP
```

Email must not be required for the booking transaction to succeed.

---

# 51. Dependency Graph — Audit

```text
Business Events
      ↓
Event Dispatcher
      ↓
Audit Observer
      ↓
Audit Service
      ↓
Audit Repository
      ↓
audit_logs
```

---

# 52. Dependency Graph — Reports

```text
Bookings
Resources
Users
Approvals
Time Slots
      ↓
Report Queries
      ↓
Search Criteria
      ↓
ReportService
      ↓
Report API
      ↓
Report UI
```

Exports:

```text
ReportService
      ↓
ReportResult
      ↓
Excel/PDF Exporter
```

---

# 53. Dependency Graph — Full System

The complete conceptual dependency graph is:

```text
                           ┌────────────────┐
                           │   PostgreSQL   │
                           └───────▲────────┘
                                   │
                         ┌─────────┴─────────┐
                         │   Repositories    │
                         └─────────▲─────────┘
                                   │
       ┌───────────────────────────┼───────────────────────────┐
       │                           │                           │
       │                     SearchCriteria              Audit/Reports
       │
 ┌─────┴─────┐
 │  Services │
 └─────▲─────┘
       │
 ┌─────┴──────────────────────────────────────────┐
 │                                                │
 │              Business Policies                 │
 │                                                │
 └─────▲──────────────────────────────────────────┘
       │
 ┌─────┴──────────────────────────────────────────┐
 │ Booking │ Approval │ Availability │ Resources │
 └─────▲──────────────────────────────────────────┘
       │
 ┌─────┴──────────────┐
 │ Validators / RBAC  │
 └─────▲──────────────┘
       │
 ┌─────┴──────────────┐
 │ Middleware / Auth  │
 └─────▲──────────────┘
       │
 ┌─────┴──────────────┐
 │ Controllers / API  │
 └─────▲──────────────┘
       │
 ┌─────┴──────────────┐
 │ AJAX / Page JS     │
 └─────▲──────────────┘
       │
 ┌─────┴──────────────┐
 │ Bootstrap / HTML   │
 └────────────────────┘


Post-commit side effects:

Booking/Approval
      ↓
Event Dispatcher
 ┌────┼───────────┐
 ↓    ↓           ↓
Notify Email     Audit
```

---

# 54. Implementation Dependency Levels

The implementation should follow these dependency levels.

## Level 0 — External Foundation

```text
PHP
PostgreSQL
Composer
jQuery
Bootstrap
```

---

## Level 1 — Core Infrastructure

```text
Environment
Configuration
Autoloader
Database
Request
Response
Session
CSRF
Router
Error Handler
```

---

## Level 2 — Shared Contracts

```text
Repository
Service
Validator
Policy
Authorization
Event
Observer
EventDispatcher
TransactionManager
SearchCriteria
Mailer
Exporter
```

---

## Level 3 — Shared Infrastructure Components

```text
BaseRepository
BaseService where justified
Validation framework
Authorization/RBAC
Policy framework
Event dispatcher
Transaction helper
Response helper
AJAX helper
Pagination
```

---

## Level 4 — Identity

```text
Users
Roles
User Roles
Authentication
Authorization
```

---

## Level 5 — Master Data

```text
Resource Types
Locations
Resources
Time Slots
```

---

## Level 6 — Business Rules

```text
Policies
Policy Rules
Policy Engine
```

---

## Level 7 — Availability

```text
Availability Repository/Query
Availability Service
Availability API
Availability UI
```

---

## Level 8 — Booking

```text
Booking
Booking Validator
Booking Policy
Booking Service
Booking API
Booking UI
```

---

## Level 9 — Approval

```text
Approval
Approval Policy
Approval Service
Approval API
Approval UI
```

---

## Level 10 — Events

```text
Booking Events
Approval Events
Event Dispatcher integration
```

---

## Level 11 — Side Effects

```text
Notifications
Email
Audit Logging
```

---

## Level 12 — Dashboards

```text
User Dashboard
Supervisor Dashboard
Admin Dashboard
```

---

## Level 13 — Administration

```text
User Management
Role Management
Resource Management
Booking Management
Approval Management
```

---

## Level 14 — Reports

```text
Booking Reports
Resource Utilization
User Activity
Approval Reports
Peak-Hour Reports
```

---

## Level 15 — Exports

```text
Excel
PDF
Report Export APIs
```

---

## Level 16 — Final UI

```text
Visual System
Responsive Polish
Accessibility
Interaction Polish
```

---

## Level 17 — Testing and Hardening

```text
Functional Tests
Security Tests
Concurrency Tests
Integration Tests
Regression Tests
```

---

# 55. Phase-to-Dependency Mapping

The project phases map to dependencies as follows:

| Phase | Main Dependency Outcome                 |
| ----- | --------------------------------------- |
| 1     | Specifications and contracts frozen     |
| 2     | Core infrastructure available           |
| 3     | Database schema available               |
| 4     | Shared application components available |
| 5     | Bootstrap/AJAX/UI foundation available  |
| 6     | Authentication available                |
| 7     | RBAC/authorization available            |
| 8     | Resource Types available                |
| 9     | Locations available                     |
| 10    | Resources available                     |
| 11    | Time Slots available                    |
| 12    | Policy Engine available                 |
| 13    | Availability available                  |
| 14    | Booking available                       |
| 15    | Booking events available                |
| 16    | Approval available                      |
| 17    | Notifications available                 |
| 18    | Audit available                         |
| 19    | Email available                         |
| 20    | Dashboards available                    |
| 21    | Administration available                |
| 22    | Reports available                       |
| 23    | Exports available                       |
| 24    | Final UI polish                         |
| 25    | Testing/hardening                       |
| 26    | Final integration/submission            |

---

# 56. Why the Phase Order Is Important

The phase order deliberately prevents several common architectural problems.

## Problem: Booking before Policy

Bad:

```text
Booking
   ↓
Later add Policy
   ↓
Rewrite BookingService
```

Correct:

```text
Policy Engine
   ↓
BookingService
```

---

## Problem: Booking before Transaction Helper

Bad:

```text
BookingService
   ↓
Ad-hoc transactions
   ↓
Later introduce TransactionManager
   ↓
Rewrite service
```

Correct:

```text
TransactionManager
   ↓
BookingService
```

---

## Problem: Notifications before Events

Bad:

```text
BookingService
   ↓
NotificationService
```

This creates tight coupling.

Correct:

```text
BookingService
   ↓
Event
   ↓
Observer
   ↓
NotificationService
```

---

## Problem: Reports before Report Architecture

Bad:

```text
Dashboard SQL
Reports SQL
Export SQL
```

with duplicated logic.

Correct:

```text
ReportService
   ├── Dashboard/read queries where appropriate
   ├── Report API
   └── Exporters
```

---

# 57. Circular Dependency Rules

The following dependency cycles are prohibited.

## Controller ↔ Service

Forbidden:

```text
Controller → Service → Controller
```

Correct:

```text
Controller → Service
```

---

## Service ↔ Repository

Forbidden:

```text
Service → Repository → Service
```

Correct:

```text
Service → Repository
```

Repositories must not call business services.

---

## Policy ↔ Service

Avoid:

```text
Service → Policy → Service
```

Policies may need read-only context or repositories, but must not call the workflow service that invokes them.

---

## Event ↔ Business Service

Forbidden:

```text
BookingService
   ↓
BookingEvent
   ↓
BookingService
```

Events should not recursively invoke the originating workflow.

---

## Notification ↔ Booking

Forbidden:

```text
BookingService → NotificationService → BookingService
```

Correct:

```text
BookingService
   ↓
BookingCreated
   ↓
NotificationObserver
   ↓
NotificationService
```

---

# 58. Dependency Injection Rules

Concrete dependencies should be injected where practical.

Example:

```php id="r7m2x5"
public function __construct(
    BookingRepository $bookingRepository,
    ResourceRepository $resourceRepository,
    BookingValidator $validator,
    BookingPolicy $policy,
    TransactionManager $transactionManager,
    EventDispatcher $eventDispatcher
) {
    ...
}
```

This makes dependencies explicit.

Avoid hidden dependencies such as:

```text id="p8v4k1"
global variables
static service containers everywhere
new Repository() scattered throughout services
```

The Singleton pattern is reserved primarily for the database connection as required by the project architecture.

---

# 59. Constructor Dependency Rule

A class should explicitly declare the services it requires.

For example:

```text id="a5k9n3"
BookingService
    ├── BookingRepository
    ├── ResourceRepository
    ├── TimeSlotRepository
    ├── AvailabilityService
    ├── PolicyEngine
    ├── BookingValidator
    ├── TransactionManager
    └── EventDispatcher
```

This dependency list becomes part of the implementation contract.

If a service requires too many unrelated dependencies, its responsibility should be reviewed rather than hiding dependencies.

---

# 60. Dependency Ownership

Each layer owns a specific responsibility.

| Component           | Owns                             |
| ------------------- | -------------------------------- |
| Router              | Route matching                   |
| Middleware          | Request-level preconditions      |
| Controller          | HTTP orchestration               |
| Validator           | Input validation                 |
| Service             | Business workflow                |
| Policy              | Business/authorization decisions |
| Repository          | Persistence                      |
| Database            | Data integrity                   |
| Transaction Manager | Transaction lifecycle            |
| Event Dispatcher    | Event delivery                   |
| Observer            | Side effects                     |
| AJAX Helper         | Frontend transport               |
| Report Service      | Reporting definitions            |
| Exporter            | File generation                  |

No component should silently absorb another component's responsibility.

---

# 61. Database as Final Integrity Layer

Application-level validation and policy checks are necessary but are not the only protection.

The database must enforce critical invariants where practical.

For booking:

```text id="x2m7q4"
Application:
    AvailabilityService
    PolicyEngine
    BookingService

Database:
    Unique active booking constraint
```

This creates defense in depth.

---

# 62. Dependency Between Application and Database Rules

The architecture therefore becomes:

```text
Request
   ↓
Validation
   ↓
Policy
   ↓
Availability
   ↓
Transaction
   ↓
Database constraints
```

Application checks provide user-friendly errors.

Database constraints protect against race conditions and unexpected concurrent writes.

---

# 63. UI Development Dependency Rule

The UI may be developed progressively.

Early:

```text
Bootstrap
Basic HTML
Basic AJAX
```

Later:

```text
Final visual system
Animations
Responsive polish
Accessibility refinement
```

Business logic must never be delayed because final visual design is unfinished.

---

# 64. Test Dependency Rule

Tests should be implemented alongside the component they verify.

For example:

```text
Validator
   ↓
Validator tests

Policy
   ↓
Policy tests

Repository
   ↓
Repository tests

Service
   ↓
Service tests

API
   ↓
API tests
```

Do not postpone every test until the final phase.

Phase 25 is the final comprehensive hardening pass, not the first time the application is tested.

---

# 65. Dependency Graph for a Typical Feature

Every new feature should follow this pattern:

```text
1. Specification
       ↓
2. Contract
       ↓
3. Database changes if required
       ↓
4. Repository
       ↓
5. Validator
       ↓
6. Policy
       ↓
7. Service
       ↓
8. Event/Observer if required
       ↓
9. API Controller
       ↓
10. AJAX
       ↓
11. UI
       ↓
12. Tests
```

Not every feature requires every layer, but the dependency order must be respected.

---

# 66. Dependency Graph for CRUD Master Data

For simple master-data CRUD:

```text
Database
   ↓
Repository
   ↓
Validator
   ↓
Policy/RBAC
   ↓
Service
   ↓
Controller/API
   ↓
AJAX
   ↓
UI
```

Example:

```text
Resource Type CRUD
```

does not require:

```text
Booking
Approval
Notification
Email
```

---

# 67. Dependency Graph for Business Workflow

For booking:

```text
Database
   ↓
Repository
   ↓
Validator
   ↓
Policy
   ↓
Availability
   ↓
Transaction
   ↓
BookingService
   ↓
Event
   ↓
Controller/API
   ↓
AJAX
   ↓
UI
```

This is more complex than simple CRUD because booking is a business workflow.

---

# 68. Dependency Graph for Side Effects

Side effects always come after the core transaction:

```text
Core Workflow
      ↓
Transaction
      ↓
COMMIT
      ↓
Event
      ↓
Observer
      ↓
Side Effect
```

Never:

```text
Side Effect
      ↓
Core Transaction
```

when the side effect is not required for business correctness.

---

# 69. Dependency Graph for Reports and Exports

```text
Database
    ↓
Report Query
    ↓
ReportService
    ↓
ReportResult
 ┌──┴────────────┐
 ↓               ↓
Report API      Exporter
 ↓               ↓
UI              XLSX/PDF
```

This ensures report definitions are not duplicated.

---

# 70. Dependency Graph for Final Integration

Near the end:

```text
All Core Domains
       ↓
All APIs
       ↓
All UI Pages
       ↓
Dashboards
       ↓
Reports
       ↓
Exports
       ↓
Final UI
       ↓
Security Hardening
       ↓
Fresh Installation Test
       ↓
Submission
```

---

# 71. Forbidden Shortcuts

The following shortcuts are prohibited unless explicitly justified:

### Controller directly querying PDO

```text
Controller → PDO
```

Forbidden.

### Controller implementing business policy

```text
Controller → if peak hours / booking limit / approval rules
```

Forbidden.

### Repository returning HTTP responses

```text
Repository → Response::json()
```

Forbidden.

### UI deciding authorization

```text
if (user.role === 'admin') {
    // only show button
}
```

This may be used for presentation, but it is never the actual security boundary.

Server-side authorization remains mandatory.

### Notification inside transaction

Do not make external email delivery a requirement for successful booking commit.

### Export duplicating report SQL

Exporters should reuse report definitions/data.

---

# 72. Dependency Review Checklist

Before implementing a new component, ask:

```text
[ ] What does this component depend on?
[ ] Are those dependencies already implemented?
[ ] Is the dependency contract frozen?
[ ] Does this create a circular dependency?
[ ] Does this component belong to the correct layer?
[ ] Can it be tested independently?
[ ] Does it introduce business logic into the wrong layer?
[ ] Does it require a transaction?
[ ] Does it generate events?
[ ] Does it need authorization?
[ ] Does it need validation?
[ ] Does it need SearchCriteria?
[ ] Does it expose HTTP concerns to the domain?
```

---

# 73. Implementation Rule

A task should not be implemented merely because it appears earlier in a feature list.

It should be implemented when its prerequisites are complete.

For example:

```text
Booking UI
```

must wait for:

```text
Booking API
Booking Service
Booking Repository
Availability
Policy Engine
Time Slots
Resources
Authentication
RBAC
```

This prevents temporary implementations that later need to be rewritten.

---

# 74. Phase Dependency Graph

The final phase dependency graph is:

```text
Phase 1
Specification
   ↓
Phase 2
Core Infrastructure
   ↓
Phase 3
Database
   ↓
Phase 4
Shared Components
   ↓
Phase 5
UI/AJAX Foundation
   ↓
Phase 6
Authentication
   ↓
Phase 7
RBAC
   ↓
Phase 8
Resource Types
   ↓
Phase 9
Locations
   ↓
Phase 10
Resources
   ↓
Phase 11
Time Slots
   ↓
Phase 12
Policy Engine
   ↓
Phase 13
Availability
   ↓
Phase 14
Booking
   ↓
Phase 15
Events
   ↓
Phase 16
Approval
   ↓
Phase 17
Notifications
   ↓
Phase 18
Audit
   ↓
Phase 19
Email
   ↓
Phase 20
Dashboards
   ↓
Phase 21
Administration
   ↓
Phase 22
Reports
   ↓
Phase 23
Exports
   ↓
Phase 24
Final UI
   ↓
Phase 25
Testing / Hardening
   ↓
Phase 26
Final Integration / Submission
```

Some implementation work inside a phase may be parallelized when dependencies permit, but the phase order represents the safest default sequence.

---

# 75. Parallelizable Work

The following work may be performed in parallel when their shared prerequisites are complete.

## After Phase 7

These can be developed independently:

```text
Resource Types
Locations
Time Slots
```

because they have no direct dependency on each other.

## After Resources/Time Slots

Some availability read APIs and UI components can be developed in parallel with policy implementation, provided their contracts are already frozen.

## After Booking Events

Notification, audit, and email observers can be developed independently:

```text
Notification Observer
Email Observer
Audit Observer
```

## Reports

Individual report query implementations can be developed in parallel:

```text
Booking Report
Utilization Report
Approval Report
User Activity Report
Peak-Hour Report
```

provided they share the same ReportService and SearchCriteria contracts.

---

# 76. Critical Path

The critical business path is:

```text
Infrastructure
    ↓
Database
    ↓
Contracts
    ↓
Authentication
    ↓
RBAC
    ↓
Resources
    ↓
Time Slots
    ↓
Policy Engine
    ↓
Availability
    ↓
Booking
    ↓
Approval
```

This is the most important dependency chain in the project.

---

# 77. Secondary Path

The main side-effect path is:

```text
Booking / Approval
       ↓
Events
       ↓
Notifications
       ↓
Audit
       ↓
Email
```

These are deliberately separated from the critical transaction path.

---

# 78. Read/Reporting Path

The reporting path is:

```text
Core Domain Data
       ↓
Report Queries
       ↓
ReportService
       ↓
Dashboard / Report API
       ↓
UI
       ↓
Exporter
```

It should not affect booking correctness.

---

# 79. Dependency Freeze

The dependency graph is considered frozen after Phase 1.

Changing a dependency later is allowed only when:

1. a real architectural problem is discovered
2. the current design cannot safely support a required feature
3. security or data-integrity requirements require the change
4. the change is documented
5. affected contracts are reviewed
6. dependent tasks are identified before implementation continues

Small implementation details may change without changing the dependency architecture.

---

# 80. Final Dependency Principles

The following principles are mandatory:

1. **Depend on abstractions/contracts where practical.**
2. **Keep dependency direction toward lower-level infrastructure.**
3. **Controllers depend on application services, not repositories directly for business workflows.**
4. **Services depend on repositories, policies, validators, and infrastructure services.**
5. **Repositories depend on database infrastructure.**
6. **Policies evaluate rules but do not perform mutations.**
7. **Validators validate but do not authorize.**
8. **Middleware handles request-level concerns.**
9. **Events decouple post-commit side effects.**
10. **Observers must not become core transaction dependencies.**
11. **Reports are read-only.**
12. **Exports reuse report definitions.**
13. **AJAX is a transport layer, not a business layer.**
14. **UI visibility is not authorization.**
15. **Database constraints remain the final integrity defense.**
16. **Transactions protect multi-step business operations.**
17. **Post-commit side effects cannot invalidate a successful primary transaction.**
18. **Circular dependencies are prohibited.**
19. **Dependencies must be explicit wherever practical.**
20. **New features must follow the established dependency order.**

---

# 81. Completion Criteria

This document is complete when:

* dependency direction is defined
* layer boundaries are defined
* infrastructure order is defined
* shared contract dependencies are defined
* authentication dependencies are defined
* RBAC dependencies are defined
* master-data dependencies are defined
* policy dependencies are defined
* availability dependencies are defined
* booking dependencies are defined
* approval dependencies are defined
* event dependencies are defined
* notification dependencies are defined
* email dependencies are defined
* audit dependencies are defined
* dashboard dependencies are defined
* report dependencies are defined
* export dependencies are defined
* UI dependencies are defined
* circular dependency rules are defined
* parallelizable work is identified
* critical path is identified
* phase dependency order is frozen
* implementation rules are defined

---

# 82. Relationship to Other Specifications

This document depends on the contracts and architecture defined by:

```text
01-functional-requirements.md
02-users-roles-rbac.md
03-resources-time-slots-booking.md
04-approval-notification-email.md
05-reports-exports.md
06-database-specification.md
07-erd.md
08-application-architecture.md
09-component-contracts.md
10-api-ajax-contract.md
11-routes-pages-ui.md
12-error-response-conventions.md
```

It is used by:

```text
14-implementation-roadmap.md
```

and all subsequent implementation phases.

The dependency graph must be consulted before starting any implementation task.
