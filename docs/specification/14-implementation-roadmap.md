# Campus Service Booking System

## Implementation Roadmap

**Document:** `14-implementation-roadmap.md`
**Status:** Specification Baseline
**Version:** 1.0
**Architecture:** MVC + Repository + Service + Validator + Policy + RBAC + Observer/Event
**Database:** PostgreSQL
**Backend:** Pure PHP
**Frontend:** HTML/CSS/JavaScript/jQuery/AJAX/Bootstrap

---

## 1. Purpose

This document defines the implementation order for the Campus Service Booking System.

The roadmap exists to ensure that:

* shared dependencies are implemented before features that use them;
* architectural contracts are established before concrete implementations;
* database constraints are established before business workflows;
* authentication and authorization exist before protected features;
* business rules are centralized rather than duplicated;
* booking and approval workflows are implemented only after availability and policy infrastructure;
* event-driven side effects are introduced only after their event infrastructure exists;
* reports and exports reuse the same business definitions;
* final UI polish happens after the complete functional system exists;
* testing and security hardening are performed before submission.

This roadmap is intentionally dependency-driven rather than feature-list-driven.

---

# 2. Implementation Principles

## 2.1 Specification Before Implementation

Every significant feature follows:

```text
Specification
    ↓
Contract
    ↓
Dependencies
    ↓
Database changes
    ↓
Repository
    ↓
Validator
    ↓
Policy
    ↓
Service
    ↓
Events / Observers
    ↓
Controller / API
    ↓
AJAX
    ↓
UI
    ↓
Tests
    ↓
Verification
```

No major feature should skip its specification or contract.

---

## 2.2 Dependency Before Consumer

A component must exist before another component depends on it.

Examples:

```text
Database
    ↓
Repository
    ↓
Service
```

```text
Validator
    ↓
Controller
```

```text
Policy
    ↓
Booking Service
```

```text
Event Dispatcher
    ↓
Booking Events
    ↓
Notification / Email / Audit Observers
```

---

## 2.3 Thin Controllers

Controllers must not contain substantial business logic.

Controllers are responsible for:

* receiving the request;
* invoking validation;
* calling the appropriate service;
* mapping the result to an HTTP response;
* handling presentation/API concerns.

Controllers must not become:

* SQL containers;
* policy engines;
* transaction managers;
* notification managers;
* email managers.

---

## 2.4 Business Logic Belongs in Services and Policies

Use:

```text
Service
```

for workflows and orchestration.

Use:

```text
Policy
```

for reusable business rules and authorization decisions.

Use:

```text
Validator
```

for input validation.

Use:

```text
Repository
```

for persistence.

---

## 2.5 Database Remains the Final Integrity Layer

Application logic must prevent invalid operations, but the database must also protect critical invariants.

Examples:

* foreign keys;
* unique constraints;
* partial unique booking-conflict index;
* check constraints;
* not-null constraints where appropriate.

Application-level checks alone are insufficient for concurrency-sensitive operations.

---

## 2.6 Events Are Post-Commit

Business transactions must succeed before side-effect events are dispatched.

Baseline:

```text
Business Operation
    ↓
Transaction
    ↓
Database Commit
    ↓
Event Dispatch
    ↓
Observers
```

Not:

```text
Business Operation
    ↓
Event
    ↓
Database Commit
```

Notification, email, and audit failures must not normally roll back a successfully committed booking or approval.

---

# 3. Phase Overview

The implementation consists of 26 phases.

| Phase | Name                                     | Primary Result                                    |
| ----- | ---------------------------------------- | ------------------------------------------------- |
| 1     | Full Specification & Architecture Freeze | Complete technical specification                  |
| 2     | Project Skeleton & Core Infrastructure   | Working application foundation                    |
| 3     | Database Implementation                  | PostgreSQL schema and seed data                   |
| 4     | Shared Application Components            | Validators, policies, events, criteria, contracts |
| 5     | Responsive UI & AJAX Foundation          | Shared frontend infrastructure                    |
| 6     | Authentication                           | Login/session/authentication                      |
| 7     | RBAC & Authorization                     | Secure role-based access                          |
| 8     | Resource Types                           | Resource-type management                          |
| 9     | Locations                                | Location management                               |
| 10    | Resources                                | Resource management and search                    |
| 11    | Time Slots                               | Time-slot management                              |
| 12    | Policy Engine                            | Central business-rule evaluation                  |
| 13    | Availability                             | Availability calculation                          |
| 14    | Booking                                  | Complete booking workflow                         |
| 15    | Booking Events & Observer                | Event-driven booking side effects                 |
| 16    | Approval                                 | Supervisor/admin approval workflow                |
| 17    | Notifications                            | In-app notification system                        |
| 18    | Audit Logging                            | Audit trail                                       |
| 19    | Email                                    | Transactional email                               |
| 20    | Dashboards                               | Role-specific dashboards                          |
| 21    | Admin Management                         | System administration                             |
| 22    | Reports                                  | Operational reporting                             |
| 23    | Export                                   | Excel/PDF exports                                 |
| 24    | Final UI / Visual Polish                 | Final user experience                             |
| 25    | Testing & Hardening                      | Security, reliability, quality                    |
| 26    | Final Integration & Submission           | Submission-ready system                           |

---

# 4. Phase 1 — Full Specification & Architecture Freeze

## Objective

Complete the design before implementation begins.

## Deliverables

```text
docs/specification/
├── 01-functional-requirements.md
├── 02-users-roles-rbac.md
├── 03-resources-time-slots-booking.md
├── 04-approval-notification-email.md
├── 05-reports-exports.md
├── 06-database-specification.md
├── 07-erd.md
├── 08-application-architecture.md
├── 09-component-contracts.md
├── 10-api-ajax-contract.md
├── 11-routes-pages-ui.md
├── 12-error-response-conventions.md
├── 13-dependency-graph.md
└── 14-implementation-roadmap.md
```

## Completion Criteria

* Functional requirements frozen.
* Database model frozen.
* ERD frozen.
* Architecture frozen.
* Component contracts frozen.
* API conventions frozen.
* Route/page map frozen.
* Error conventions frozen.
* Dependency graph frozen.
* Implementation order frozen.

## Rule

No production implementation begins until Phase 1 is sufficiently complete.

---

# 5. Phase 2 — Project Skeleton & Core Infrastructure

## Objective

Create the minimum application infrastructure required by all later phases.

## Tasks

### 2.1 Project structure

Create:

```text
app/
├── Controllers/
├── Core/
├── Models/
├── Repositories/
├── Services/
├── Validators/
├── Policies/
├── Events/
├── Observers/
├── Middleware/
├── DTOs/
├── Criteria/
├── Exceptions/
└── Support/

config/
database/
public/
resources/
routes/
storage/
tests/
docs/
```

The exact final structure may follow the architecture specification.

### 2.2 Composer

Configure:

* Composer;
* PSR-4 autoloading;
* required packages.

### 2.3 Environment configuration

Implement:

* `.env`;
* `.env.example`;
* environment configuration loader;
* development/production configuration boundaries.

Secrets must not be committed.

### 2.4 Application bootstrap

Implement:

* application bootstrap;
* dependency initialization;
* routing initialization;
* error handling initialization.

### 2.5 Database Singleton

Implement:

* PDO PostgreSQL connection;
* singleton connection management;
* safe PDO configuration;
* exception mode;
* prepared statements.

### 2.6 Core HTTP components

Implement:

* Request;
* Response;
* Session;
* Router;
* URL helper;
* configuration helper.

### 2.7 Security foundation

Implement:

* CSRF helper;
* secure session configuration;
* safe output conventions;
* centralized error handling.

### 2.8 Base classes/interfaces

Create initial:

* Base Controller;
* Base Repository;
* application exceptions;
* response helpers.

### 2.9 Transaction helper

Implement the transaction abstraction that later services will use.

### 2.10 Health check

Create a simple health endpoint/page verifying:

```text
Application
    ↓
PHP
    ↓
Database
```

## Completion Criteria

The application starts successfully and can connect to PostgreSQL without implementing business features.

---

# 6. Phase 3 — Database Implementation

## Objective

Turn the database specification into a working PostgreSQL schema.

## Tasks

### 3.1 Schema creation

Create the baseline tables:

1. `users`
2. `roles`
3. `user_roles`
4. `resource_types`
5. `locations`
6. `resources`
7. `time_slots`
8. `policies`
9. `policy_rules`
10. `bookings`
11. `booking_approvals`
12. `notifications`
13. `audit_logs`
14. `system_settings`

The specification currently defines 14 core tables.

Do not create an artificial fifteenth table solely to satisfy a numeric target.

### 3.2 Constraints

Implement:

* primary keys;
* foreign keys;
* unique constraints;
* check constraints;
* nullability rules;
* status constraints.

### 3.3 Booking conflict constraint

Implement the database-level protection for:

```text
resource_id
+
booking_date
+
time_slot_id
```

for active booking states.

### 3.4 Indexes

Implement indexes for:

* foreign keys;
* status;
* dates;
* booking lookup;
* notification lookup;
* reports;
* approval lookup.

### 3.5 Seed data

Create seed data for:

* roles;
* demonstration users;
* resource types;
* locations;
* resources;
* time slots;
* policies;
* policy rules;
* system settings.

### 3.6 Reset/install support

Create a reproducible database setup/reset mechanism.

## Completion Criteria

A fresh PostgreSQL database can be created and seeded successfully.

---

# 7. Phase 4 — Shared Application Components

## Objective

Implement the reusable components required by all domain features.

## Tasks

### 4.1 Validator

Implement:

* Validator contract;
* validation result;
* validation errors;
* common validation rules.

### 4.2 Policy

Implement:

* Policy contract;
* policy result;
* common authorization/business-rule structures.

### 4.3 RBAC foundation

Implement:

* authorization contract;
* permission/role checking abstraction.

### 4.4 Events

Implement:

* Event contract;
* Observer contract;
* EventDispatcher;
* observer registration.

### 4.5 Search Criteria

Implement:

* filtering;
* searching;
* pagination;
* sorting;
* allow-listed fields.

### 4.6 Standard service errors

Implement:

* domain/business exceptions;
* validation exceptions;
* authorization exceptions;
* not-found exceptions;
* conflict exceptions.

### 4.7 Response conventions

Implement the API response helpers defined in the API specification.

## Completion Criteria

All shared contracts can be instantiated and tested independently.

---

# 8. Phase 5 — Responsive UI & AJAX Foundation

## Objective

Create the shared frontend infrastructure before implementing feature pages.

## Tasks

### 5.1 Bootstrap

Integrate Bootstrap for:

* grid;
* responsive containers;
* forms;
* tables;
* modal;
* alerts;
* navigation;
* cards.

### 5.2 Shared layout

Implement:

* main layout;
* navbar;
* sidebar;
* footer;
* responsive navigation.

### 5.3 UI primitives

Implement reusable styles/components for:

* buttons;
* forms;
* tables;
* badges;
* alerts;
* loading;
* empty states;
* error states;
* confirmation dialogs.

### 5.4 jQuery

Configure jQuery as the common AJAX/client utility layer.

### 5.5 AJAX helper

Implement:

* GET;
* POST;
* PUT/PATCH;
* DELETE;
* JSON handling;
* CSRF handling;
* loading state;
* error handling;
* validation-error rendering.

### 5.6 Basic API test page

Create a simple page for testing API requests during development.

## Completion Criteria

Any later CRUD feature can reuse the same AJAX and UI infrastructure.

---

# 9. Phase 6 — Authentication

## Objective

Implement secure user authentication.

## Tasks

### 6.1 User model

Implement the user domain representation.

### 6.2 UserRepository

Implement:

* find by ID;
* find by email;
* authentication lookup;
* status lookup.

### 6.3 AuthService

Implement:

* login;
* password verification;
* session creation;
* logout;
* current-user retrieval.

### 6.4 Login validation

Implement login input validation.

### 6.5 AuthController

Implement:

* login page;
* login endpoint;
* logout endpoint;
* current-user endpoint.

### 6.6 `/api/auth/me`

Return:

```json
{
  "success": true,
  "data": {
    "user": {},
    "roles": [],
    "csrf_token": "..."
  }
}
```

### 6.7 Tests

Test:

* valid login;
* invalid credentials;
* inactive account;
* logout;
* session handling;
* `/me`.

## Completion Criteria

Users can securely authenticate and terminate their sessions.

---

# 10. Phase 7 — RBAC & Authorization

## Objective

Secure every protected operation using centralized authorization.

## Tasks

### 7.1 Role retrieval

Implement user-role retrieval.

### 7.2 AuthMiddleware

Require authentication where appropriate.

### 7.3 RoleMiddleware

Implement role-based access checks.

### 7.4 Authorization policies

Implement authorization for:

* user;
* supervisor;
* admin;
* resource ownership;
* booking ownership;
* approval authority.

### 7.5 IDOR protection

Ensure object IDs supplied by clients cannot bypass authorization.

### 7.6 Standard unauthorized responses

Implement:

```text
401 Unauthorized
403 Forbidden
```

according to the API contract.

### 7.7 Tests

Test:

* anonymous access;
* user access;
* supervisor access;
* admin access;
* unauthorized resource access;
* unauthorized booking access;
* unauthorized approval access.

## Completion Criteria

All protected routes have explicit authentication and authorization behavior.

---

# 11. Phase 8 — Resource Types

## Objective

Implement resource-type master data.

## Tasks

```text
ResourceType
ResourceTypeRepository
ResourceTypeValidator
ResourceTypePolicy
ResourceTypeService
ResourceTypeController
API routes
AJAX UI
Tests
```

Implement:

* list;
* create;
* update;
* deactivate/delete according to policy;
* search/filter.

## Completion Criteria

Authorized administrators can manage resource types safely.

---

# 12. Phase 9 — Locations

## Objective

Implement location master data.

## Tasks

Implement:

* model;
* repository;
* validator;
* policy;
* service;
* controller/API;
* AJAX;
* responsive UI;
* tests.

Support:

* building;
* floor;
* room code;
* description;
* active/inactive status.

## Completion Criteria

Locations can be managed and used by resources.

---

# 13. Phase 10 — Resources

## Objective

Implement bookable campus resources.

## Tasks

### 13.1 Resource domain

Implement:

* resource model;
* repository;
* validator;
* policy;
* service.

### 13.2 Resource relationships

Connect resources to:

* resource types;
* locations.

### 13.3 Resource lifecycle

Support:

* active;
* inactive;
* maintenance.

### 13.4 Search Criteria

Implement resource:

* search;
* filtering;
* pagination;
* sorting.

### 13.5 Availability entry point

Expose resource availability functionality for later Phase 13 integration.

### 13.6 API/AJAX/UI

Implement full management UI.

## Completion Criteria

Administrators can manage resources and users can retrieve bookable resources.

---

# 14. Phase 11 — Time Slots

## Objective

Implement reusable booking time slots.

## Tasks

Implement:

* model;
* repository;
* validator;
* service;
* policy;
* API;
* AJAX;
* UI.

Support:

* name;
* start time;
* end time;
* peak/off-peak;
* active/inactive.

Validate:

```text
start_time < end_time
```

## Completion Criteria

The system can manage and retrieve valid booking time slots.

---

# 15. Phase 12 — Policy Engine

## Objective

Centralize business rules before booking implementation.

## Tasks

### 15.1 Policy domain

Implement:

* Policy;
* PolicyRule;
* repositories;
* services.

### 15.2 Policy evaluation

Create a consistent evaluation contract.

Example conceptual result:

```text
allowed
reason
rule
metadata
```

### 15.3 Booking policies

Implement:

* peak-hour limits;
* role-based rules;
* approval requirements;
* resource restrictions;
* booking limits.

### 15.4 PolicyEngine

Create the central orchestration layer.

### 15.5 Configuration

Load configurable policy values from the database.

## Completion Criteria

Booking rules can be evaluated without placing business logic inside controllers or repositories.

---

# 16. Phase 13 — Availability

## Objective

Provide authoritative resource availability before booking.

## Tasks

### 16.1 Availability specification

Define:

* date;
* resource;
* time slots;
* active bookings;
* pending bookings;
* unavailable states.

### 16.2 Availability repository/query

Implement efficient availability retrieval.

### 16.3 Availability service

Return available/unavailable slots with useful reasons.

### 16.4 API

Implement:

```http
GET /api/resources/{id}/availability?date=YYYY-MM-DD
```

### 16.5 UI

Display:

* available slots;
* unavailable slots;
* disabled booking choices;
* conflict explanations.

### 16.6 Tests

Test:

* confirmed bookings;
* pending bookings;
* cancelled bookings;
* inactive resources;
* inactive slots;
* date boundaries.

## Completion Criteria

Users can reliably see which slots are available before creating a booking.

---

# 17. Phase 14 — Booking

## Objective

Implement the core booking workflow.

## Tasks

### 17.1 Booking domain

Implement:

* Booking model;
* BookingRepository;
* BookingValidator;
* BookingPolicy integration;
* BookingService.

### 17.2 Create booking

Flow:

```text
Request
 ↓
Authentication
 ↓
Validation
 ↓
Policy evaluation
 ↓
Transaction
 ↓
Lock/check availability
 ↓
Create booking
 ↓
Create approval if required
 ↓
Commit
 ↓
Dispatch event
```

### 17.3 Booking states

Baseline:

```text
pending
confirmed
rejected
cancelled
```

### 17.4 Approval requirement

If approval is not required:

```text
booking → confirmed
```

If approval is required:

```text
booking → pending
approval → pending
```

### 17.5 Cancellation

Implement:

```text
POST /api/bookings/{id}/cancel
```

Validate:

* ownership;
* authorization;
* current state;
* cancellation rules.

### 17.6 Conflict handling

Handle both:

* application-level availability checks;
* database-level race protection.

Return:

```text
409 Conflict
```

for confirmed booking conflicts.

### 17.7 My bookings

Implement:

* list;
* detail;
* status;
* cancellation.

### 17.8 Tests

Test:

* valid booking;
* invalid resource;
* invalid slot;
* policy rejection;
* approval-required booking;
* double booking;
* cancellation;
* unauthorized cancellation;
* concurrent booking attempts.

## Completion Criteria

The complete core booking workflow works correctly under normal and concurrent conditions.

---

# 18. Phase 15 — Booking Events & Observer

## Objective

Introduce event-driven side effects without contaminating booking services.

## Tasks

### 18.1 Events

Implement:

```text
BookingCreated
BookingApproved
BookingRejected
BookingCancelled
```

### 18.2 Event payloads

Events must contain enough trusted information for observers.

### 18.3 Dispatcher integration

Dispatch only after successful transaction commit.

### 18.4 BookingObserver

Implement observer registration and event handling.

### 18.5 Failure isolation

Observer failure must not undo the committed booking.

### 18.6 Tests

Test:

* event emitted after commit;
* no event after rollback;
* observer invocation;
* observer failure isolation.

## Completion Criteria

Booking side effects can be implemented independently from the booking workflow.

---

# 19. Phase 16 — Approval

## Objective

Implement supervisor/admin approval workflows.

## Tasks

### 19.1 Approval domain

Implement:

* BookingApproval model;
* repository;
* validator;
* policy;
* service.

### 19.2 Pending approval list

Implement supervisor/admin retrieval.

### 19.3 Approve

```http
POST /api/approvals/{id}/approve
```

### 19.4 Reject

```http
POST /api/approvals/{id}/reject
```

Require a rejection reason where specified.

### 19.5 Authorization

Enforce:

* authenticated approver;
* authorized role;
* scope;
* no self-approval.

### 19.6 Concurrency

Lock the relevant approval/booking records and re-check state before mutation.

### 19.7 State transitions

Only:

```text
pending → approved
pending → rejected
```

### 19.8 Tests

Test:

* valid approval;
* valid rejection;
* unauthorized supervisor;
* user attempting approval;
* self-approval;
* duplicate approval;
* concurrent decisions;
* cancelled booking;
* rejection reason validation.

## Completion Criteria

Approval is a secure and concurrency-safe workflow.

---

# 20. Phase 17 — Notifications

## Objective

Implement in-app notifications driven by events.

## Tasks

### 20.1 Notification repository

Implement:

* create;
* list;
* unread count;
* mark read;
* mark all read.

### 20.2 Notification service

Implement recipient authorization.

### 20.3 Notification observer

React to:

```text
BookingCreated
BookingApproved
BookingRejected
BookingCancelled
```

### 20.4 API

Implement:

```http
GET /api/notifications
POST /api/notifications/{id}/read
POST /api/notifications/read-all
GET /api/notifications/unread-count
```

### 20.5 UI

Implement:

* notification list;
* unread indicator;
* mark read;
* mark all read.

### 20.6 Tests

Test:

* ownership;
* IDOR;
* unread state;
* event creation;
* observer failure isolation.

## Completion Criteria

Users receive and manage relevant in-app notifications.

---

# 21. Phase 18 — Audit Logging

## Objective

Provide a reliable audit trail for important system actions.

## Tasks

Implement:

* AuditLogRepository;
* AuditService;
* AuditObserver;
* audit event integration.

Record important actions such as:

* authentication events where appropriate;
* booking creation;
* booking cancellation;
* approval;
* rejection;
* resource management;
* user/role changes;
* administrative actions.

Do not store:

* passwords;
* secrets;
* unnecessary sensitive data.

## Completion Criteria

Important state-changing operations produce searchable audit records.

---

# 22. Phase 19 — Email

## Objective

Add transactional email without coupling email delivery to core business transactions.

## Tasks

### 22.1 Mail configuration

Configure environment-based SMTP/mail settings.

### 22.2 MailerService

Integrate PHPMailer or equivalent supported mail library.

### 22.3 Templates

Implement:

```text
booking-created
booking-approved
booking-rejected
booking-cancelled
```

### 22.4 EmailObserver

React to relevant events.

### 22.5 Recipient resolution

Recipients must come from trusted server-side user data.

### 22.6 Failure handling

Email failures must:

* be logged;
* not undo committed business operations;
* not expose SMTP credentials;
* not expose internal errors to users.

## Completion Criteria

Transactional emails can be generated and sent without affecting booking correctness.

---

# 23. Phase 20 — Dashboards

## Objective

Create role-specific dashboards using existing services and query infrastructure.

## Tasks

### 23.1 User dashboard

Display:

* upcoming bookings;
* recent bookings;
* pending approvals where relevant;
* unread notifications;
* useful booking statistics.

### 23.2 Supervisor dashboard

Display:

* pending approvals;
* booking activity;
* resource usage;
* operational summaries.

### 23.3 Admin dashboard

Display:

* total users;
* resources;
* bookings;
* approvals;
* utilization;
* system activity.

### 23.4 API

Implement:

```text
/api/dashboard/user
/api/dashboard/supervisor
/api/dashboard/admin
```

### 23.5 UI

Implement responsive cards/tables/charts where appropriate.

## Completion Criteria

Each role has a useful dashboard based on authorized data.

---

# 24. Phase 21 — Admin Management

## Objective

Complete administrative functionality.

## Tasks

Implement authorized management for:

* users;
* roles;
* role assignments;
* account activation;
* resource types;
* locations;
* resources;
* time slots;
* policies;
* system settings;
* bookings where administrative intervention is permitted;
* approvals;
* notifications where administrative management is required.

## Important Rule

Admin access does not automatically bypass every business rule.

Administrative actions must still follow explicit authorization and policy definitions.

## Completion Criteria

Administrators can operate the system without direct database manipulation.

---

# 25. Phase 22 — Reports

## Objective

Implement read-only operational reporting.

## Reports

### 25.1 Booking report

### 25.2 Resource utilization report

### 25.3 User activity report

### 25.4 Approval report

### 25.5 Peak-hour report

## Tasks

Implement:

* report criteria;
* report repositories/query services;
* ReportService;
* summary calculations;
* pagination;
* sorting;
* filtering;
* API;
* AJAX UI.

## Important Rule

Reports must reuse the same business definitions as dashboards.

Do not implement separate contradictory calculation logic.

## Completion Criteria

Authorized users can generate accurate filtered reports.

---

# 26. Phase 23 — Export

## Objective

Export report data without duplicating report logic.

## Tasks

### 26.1 Export contract

Implement a common exporter abstraction.

### 26.2 Excel

Implement XLSX export.

### 26.3 PDF

Implement PDF export.

### 26.4 Export API

Support:

```text
?format=xlsx
?format=pdf
```

### 26.5 Export limits

Implement:

* maximum export size;
* safe memory usage;
* authorized filters;
* safe filenames.

### 26.6 Security

Protect against:

* formula injection;
* path traversal;
* unauthorized data export;
* sensitive data leakage.

## Completion Criteria

Reports can be exported using the same data definitions as the report UI.

---

# 27. Phase 24 — Final UI / Visual Polish

## Objective

Only after the functional system is stable, apply the final visual design.

## Tasks

### 27.1 Design system

Freeze:

* color palette;
* typography;
* spacing;
* border radius;
* shadows;
* icon usage.

### 27.2 Visual direction

Use a clean, modern, lightweight interface inspired by Claude-style simplicity.

The exact final palette is selected during implementation rather than hard-coded in early infrastructure.

### 27.3 Dashboard polish

Improve:

* cards;
* metrics;
* tables;
* navigation;
* responsive layouts.

### 27.4 Booking UX

Improve:

* resource browsing;
* availability;
* booking form;
* confirmation;
* conflict messages.

### 27.5 Approval UX

Improve:

* pending list;
* approval/rejection modal;
* rejection reason;
* status indicators.

### 27.6 Admin UX

Improve:

* CRUD tables;
* filters;
* forms;
* modals;
* responsive behavior.

### 27.7 Accessibility

Review:

* keyboard navigation;
* labels;
* focus states;
* contrast;
* semantic HTML;
* responsive behavior.

## Completion Criteria

The entire application has a consistent visual language and responsive behavior.

---

# 28. Phase 25 — Testing & Hardening

## Objective

Perform the final engineering quality pass.

This phase is mandatory even if individual features were already tested.

## 28.1 Unit/component testing

Test:

* validators;
* policies;
* criteria;
* response helpers;
* services;
* repositories where practical.

## 28.2 Authentication testing

Test:

* login;
* logout;
* session;
* inactive accounts;
* session expiration behavior.

## 28.3 RBAC testing

Test every role against protected operations.

## 28.4 API testing

Test:

* success responses;
* validation errors;
* authentication errors;
* authorization errors;
* conflicts;
* not found;
* method errors;
* malformed requests.

## 28.5 AJAX testing

Test:

* successful requests;
* validation display;
* authorization failures;
* conflict refresh;
* network failures;
* duplicate submission prevention.

## 28.6 Booking testing

Stress:

* double booking;
* concurrent requests;
* cancellation;
* approval;
* policy limits;
* peak-hour rules.

## 28.7 Approval testing

Test:

* duplicate decisions;
* concurrent decisions;
* self-approval;
* unauthorized decisions;
* cancelled bookings.

## 28.8 Event testing

Verify:

```text
commit → event
rollback → no event
observer failure → business transaction remains committed
```

## 28.9 Notification testing

Test:

* recipient isolation;
* IDOR;
* unread/read state;
* event integration.

## 28.10 Email testing

Test:

* templates;
* recipient resolution;
* failure handling;
* secret protection.

## 28.11 Export testing

Test:

* filters;
* permissions;
* XLSX;
* PDF;
* empty results;
* large result limits.

---

# 29. Security Hardening Checklist

The final audit must explicitly verify:

## Authentication

* password hashing;
* session security;
* session fixation protection;
* logout;
* inactive accounts.

## Authorization

* RBAC;
* policy checks;
* object ownership;
* IDOR;
* privilege escalation.

## Input

* server-side validation;
* parameterized SQL;
* allow-listed sorting;
* safe filtering.

## Output

* XSS protection;
* escaped HTML;
* safe notification content;
* safe rejection reasons.

## CSRF

Verify every state-changing browser request is protected.

## Database

Verify:

* prepared statements;
* correct constraints;
* safe credentials;
* least-privileged database account.

## API

Verify:

* no trusted user ID from client;
* no client-controlled status;
* no client-controlled approver ID;
* no client-controlled recipient email;
* safe error responses.

## Secrets

Ensure:

* `.env` is ignored;
* secrets are absent from source;
* logs contain no credentials;
* exported files do not leak secrets.

---

# 30. Phase 26 — Final Integration & Submission

## Objective

Prepare the project as a reproducible university submission.

## 30.1 Fresh installation

Perform a completely fresh setup:

```text
Clone/copy project
    ↓
Install dependencies
    ↓
Configure .env
    ↓
Create database
    ↓
Run schema
    ↓
Run seed
    ↓
Start application
```

No hidden manual database modifications are allowed.

## 30.2 Reset test

Verify the database can be reset and recreated.

## 30.3 Demo accounts

Prepare clearly documented:

* User;
* Supervisor;
* Admin.

Never include real passwords or production secrets in documentation.

## 30.4 Documentation

Finalize:

```text
README.md
docs/
├── specification/
├── architecture/
├── database/
├── api/
└── testing/
```

Exact documentation structure may be adjusted during implementation.

## 30.5 ERD

Provide the final ERD matching the actual database.

## 30.6 API documentation

Document:

* endpoint;
* method;
* authentication;
* parameters;
* request body;
* response;
* errors.

## 30.7 Architecture documentation

Document:

* MVC;
* Repository;
* Service;
* Validator;
* Policy;
* RBAC;
* Observer/Event;
* Transaction;
* Search Criteria;
* AJAX.

## 30.8 Feature checklist

Verify every requirement from:

```text
01-functional-requirements.md
```

against the actual implementation.

## 30.9 Rubric checklist

Map implemented functionality to the university grading requirements.

## 30.10 Final demo workflow

Verify complete end-to-end flows.

### User flow

```text
Login
 ↓
Browse resources
 ↓
Check availability
 ↓
Create booking
 ↓
Receive confirmation/pending state
 ↓
View booking
 ↓
Receive notification
 ↓
Cancel if allowed
```

### Approval flow

```text
User creates approval-required booking
 ↓
Booking pending
 ↓
Supervisor sees pending approval
 ↓
Supervisor approves/rejects
 ↓
Booking state updated
 ↓
User receives notification
 ↓
User receives email
```

### Admin flow

```text
Admin login
 ↓
Manage users
 ↓
Manage resource types
 ↓
Manage locations
 ↓
Manage resources
 ↓
Manage time slots
 ↓
Review reports
 ↓
Export reports
 ↓
Review audit logs
```

## 30.11 Final bug pass

Fix:

* broken routes;
* UI inconsistencies;
* validation bugs;
* authorization bugs;
* SQL errors;
* JavaScript errors;
* responsive issues;
* export errors;
* email errors;
* documentation mismatches.

## Completion Criteria

The project can be installed, demonstrated, tested, and submitted from a clean environment.

---

# 31. Recommended Task Execution Order

Within each phase, use this order whenever applicable:

```text
1. Read specification
2. Confirm dependencies
3. Define contract
4. Define data structures
5. Implement repository
6. Implement validator
7. Implement policy
8. Implement service
9. Implement event/observer integration
10. Implement controller/API
11. Implement AJAX
12. Implement UI
13. Write tests
14. Run tests
15. Compare implementation against specification
16. Mark task complete
```

Not every task requires every step, but the dependency order should not be reversed without a clear reason.

---

# 32. Task Completion Protocol

Every implementation task should end with:

### A. Files changed

List every created/modified file.

### B. Responsibility

Explain what each changed file does.

### C. Contract verification

Verify the implementation matches its specification.

### D. Dependency verification

Confirm that no forbidden dependency was introduced.

### E. Security verification

Check relevant security requirements.

### F. Test result

Record:

```text
PASS
FAIL
BLOCKED
```

### G. Remaining work

Explicitly identify anything deferred.

---

# 33. Definition of Done

A task is **Done** only when:

* implementation exists;
* required dependencies exist;
* code follows the architecture;
* validation exists where needed;
* authorization exists where needed;
* database constraints exist where needed;
* API behavior follows the API contract;
* errors follow the error convention;
* AJAX behavior is implemented where applicable;
* UI is usable where applicable;
* tests pass;
* no known critical security issue remains;
* documentation is updated if the contract changed.

"Code written" alone does not mean "task completed."

---

# 34. Feature Completion Template

For each major feature, use:

```text
Feature
├── Specification
├── Contract
├── Database
├── Model
├── Repository
├── Validator
├── Policy
├── Service
├── Event
├── Observer
├── Controller
├── API
├── AJAX
├── UI
├── Tests
└── Verification
```

Only include components that the feature actually requires.

---

# 35. Critical Path

The primary implementation critical path is:

```text
Phase 1
  ↓
Phase 2
  ↓
Phase 3
  ↓
Phase 4
  ↓
Phase 5
  ↓
Phase 6
  ↓
Phase 7
  ↓
Phase 8–11
  ↓
Phase 12
  ↓
Phase 13
  ↓
Phase 14
  ↓
Phase 15
  ↓
Phase 16
  ↓
Phase 17–19
  ↓
Phase 20–23
  ↓
Phase 24
  ↓
Phase 25
  ↓
Phase 26
```

The most important dependency chain is:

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

This chain should not be bypassed.

---

# 36. Parallel Work Opportunities

Some work can be developed in parallel once its dependencies are satisfied.

Examples:

```text
Resource Types ─┐
Locations ──────┼──→ Resources
Time Slots ─────┘
```

After the shared event infrastructure exists:

```text
Booking Events
      ↓
 ┌────┼─────────────┐
 ↓    ↓             ↓
Notification       Email      Audit
Observer           Observer   Observer
```

Reports can also be developed in parallel:

```text
Booking Report
Resource Utilization
User Activity
Approval Report
Peak-Hour Report
```

provided they share the same ReportService and criteria contracts.

---

# 37. Refactoring Prevention Rules

The project is intentionally being rebuilt from scratch to reduce accumulated architectural inconsistencies.

During implementation:

### Rule 1

Do not create a shortcut that violates an existing contract merely to finish a feature faster.

### Rule 2

Do not put SQL inside controllers or services.

### Rule 3

Do not put business rules inside repositories.

### Rule 4

Do not duplicate business rules between frontend and backend.

### Rule 5

Do not implement authorization only in the UI.

### Rule 6

Do not create feature-specific AJAX implementations when the shared AJAX helper already covers the requirement.

### Rule 7

Do not create direct database access outside repositories/infrastructure.

### Rule 8

Do not dispatch side-effect events before a successful transaction commit.

### Rule 9

Do not allow reports or exports to create their own conflicting business definitions.

### Rule 10

Do not add dependencies merely because a library or pattern is available.

---

# 38. Change-Control Rule

Phase 1 freezes the architectural baseline.

If implementation reveals a genuine design problem, the change must follow:

```text
Identify problem
    ↓
Explain why current specification is insufficient
    ↓
Evaluate affected dependencies
    ↓
Update relevant specification
    ↓
Update contracts
    ↓
Update dependency graph if necessary
    ↓
Implement change
```

Do not silently change architecture inside an implementation task.

---

# 39. Final Architecture Target

The completed system should conceptually follow:

```text
                    Browser
                       │
                       ▼
                Router / HTTP
                       │
                       ▼
                  Middleware
                       │
                       ▼
                   Controller
                       │
              ┌────────┴────────┐
              ▼                 ▼
          Validator          Response
              │
              ▼
            Service
          ┌───┼────┬─────────────┐
          │   │    │             │
          ▼   ▼    ▼             ▼
       Policy  TX  Event      Repository
                    │             │
                    ▼             ▼
                Observers     PostgreSQL
                ┌──┼──┐
                ▼  ▼  ▼
          Notification
             Email
             Audit
```

Frontend:

```text
HTML
 │
Bootstrap
 │
jQuery
 │
AJAX Helper
 │
REST-style API
 │
Backend
```

---

# 40. Final Phase Exit Criteria

The project is considered implementation-complete only when:

* all required functional features are implemented;
* all core architectural components are used consistently;
* database schema matches the final ERD;
* authentication works;
* RBAC works;
* booking works;
* availability works;
* policy evaluation works;
* approval works;
* notifications work;
* email works;
* audit logging works;
* dashboards work;
* reports work;
* Excel/PDF export works;
* responsive UI works;
* API/AJAX contracts are satisfied;
* security review passes;
* concurrency/double-booking tests pass;
* fresh installation succeeds;
* seed/reset works;
* documentation matches implementation;
* university rubric requirements are satisfied.

---

# 41. Final Implementation Strategy

The project should be implemented as a sequence of **small, independently verifiable tasks**, not as one large coding operation.

The development loop is:

```text
Specification
    ↓
One Task
    ↓
Implementation
    ↓
Test
    ↓
Verification
    ↓
Next Task
```

The old repository is **not** the implementation foundation.

The new system is a **greenfield implementation** based on the frozen specifications in this directory.

The old implementation may be consulted only when useful for:

* recovering an idea;
* comparing previous behavior;
* identifying a previously encountered bug;
* checking an existing UI concept.

It must not dictate the new architecture.

The new implementation follows the specification first and the old code second.

---

# 42. Phase Completion Sequence

The intended final sequence is:

```text
PHASE 1
Specification & Architecture
        ↓
PHASE 2
Core Infrastructure
        ↓
PHASE 3
Database
        ↓
PHASE 4
Shared Components
        ↓
PHASE 5
UI/AJAX Foundation
        ↓
PHASE 6
Authentication
        ↓
PHASE 7
RBAC
        ↓
PHASE 8
Resource Types
        ↓
PHASE 9
Locations
        ↓
PHASE 10
Resources
        ↓
PHASE 11
Time Slots
        ↓
PHASE 12
Policy Engine
        ↓
PHASE 13
Availability
        ↓
PHASE 14
Booking
        ↓
PHASE 15
Events
        ↓
PHASE 16
Approval
        ↓
PHASE 17
Notifications
        ↓
PHASE 18
Audit
        ↓
PHASE 19
Email
        ↓
PHASE 20
Dashboards
        ↓
PHASE 21
Admin
        ↓
PHASE 22
Reports
        ↓
PHASE 23
Exports
        ↓
PHASE 24
Final UI
        ↓
PHASE 25
Testing & Hardening
        ↓
PHASE 26
Integration & Submission
```

This sequence is the baseline implementation roadmap for the Campus Service Booking System.
