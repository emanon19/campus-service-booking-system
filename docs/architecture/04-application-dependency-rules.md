# Application Dependency Rules

## 1. Purpose

This document defines the dependency and responsibility rules for the Campus Service Booking System.

These rules are frozen before feature implementation begins.

The purpose is to prevent business logic, persistence logic, HTTP logic, validation, authorization, and frontend concerns from becoming tightly coupled.

---

## 2. Application Architecture

The application follows:

    HTTP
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

Supporting components:

    Service
      ├── Transaction Helper
      ├── Event Dispatcher
      └── Search Criteria

Events:

    Service
      ↓
    Event Dispatcher
      ↓
    Observers

Frontend:

    View
      ↓
    jQuery
      ↓
    AJAX Helper
      ↓
    REST API

---

## 3. Router

### Responsibility

The Router is responsible for:

- Matching HTTP method and URI.
- Selecting middleware.
- Selecting the controller action.
- Passing route parameters.

### Must not

The Router must not:

- Query the database.
- Perform business validation.
- Perform business authorization.
- Execute business logic.
- Create or modify domain records.

---

## 4. Middleware

### Responsibility

Middleware handles request-level concerns such as:

- Authentication.
- CSRF protection.
- Role/access checks where appropriate.
- Request preprocessing.

### Must not

Middleware must not:

- Implement booking business rules.
- Create bookings.
- Approve bookings.
- Send notifications.
- Send email.
- Contain feature-specific business workflows.

---

## 5. Controller

### Responsibility

Controllers are responsible for:

- Receiving HTTP input.
- Calling Validators.
- Calling Services.
- Converting application results to HTTP Responses.
- Rendering Views where appropriate.

### Must not

Controllers must not:

- Contain business rules.
- Execute SQL.
- Access PDO directly.
- Directly manipulate database records.
- Manage business transactions.
- Dispatch business events.
- Send email.
- Generate database queries.

Preferred flow:

    Controller
      ↓
    Validator
      ↓
    Service

---

## 6. Validator

### Responsibility

Validators perform input/data validation.

Examples:

- Required fields.
- Data types.
- String length.
- Numeric ranges.
- Email format.
- Date format.
- Allowed values.
- Basic input consistency.

### Must not

Validators must not:

- Enforce business policies.
- Create/update/delete records.
- Start transactions.
- Dispatch events.
- Send notifications.
- Send email.

Example:

Validator:

    timeSlotId must be a positive integer.

Policy:

    User cannot exceed the peak-hour booking limit.

---

## 7. Service

### Responsibility

Services are responsible for application/business orchestration.

Services may:

- Coordinate multiple repositories.
- Invoke policies.
- Manage transactions.
- Dispatch events.
- Execute application workflows.
- Return application results.

### Must not

Services must not:

- Generate HTML.
- Parse raw HTTP input.
- Directly manipulate $_GET or $_POST.
- Write SQL.
- Return HTTP Responses.

---

## 8. Policy

### Responsibility

Policies implement business rules and business-specific authorization decisions.

Examples:

- Whether a user may book a resource.
- Whether a booking violates a booking limit.
- Whether peak-hour rules are satisfied.
- Whether approval is required.
- Whether a supervisor may approve a booking.

### Must not

Policies must not:

- Generate HTML.
- Return HTTP Responses.
- Handle AJAX.
- Send email.
- Own business transactions.
- Perform unrelated side effects.

Policies should normally be side-effect free.

---

## 9. RBAC

RBAC answers:

    What role or permission does this user have?

Current primary roles:

- User
- Supervisor
- Admin

RBAC and Policy are separate concerns.

RBAC:

    Does the user have the required role/permission?

Policy:

    Is this particular business action allowed?

---

## 10. Repository

### Responsibility

Repositories are responsible for persistence.

Repositories handle:

- SQL.
- PDO.
- CRUD persistence.
- Database-specific queries.
- Filtering.
- Pagination queries.
- Mapping database data to application data.

### Must not

Repositories must not:

- Enforce business policies.
- Decide whether a booking is allowed.
- Send email.
- Dispatch business events.
- Access HTTP input.
- Access session state for business decisions.
- Return HTTP responses.

Preferred flow:

    Service
      ↓
    Repository
      ↓
    PostgreSQL

---

## 11. Transaction Helper

Transactions belong to the application/service layer.

A Service defines the transactional business operation.

Repositories participate in the current transaction but do not independently own the transaction boundary unless explicitly specified by the architecture.

Example:

    Service
      ↓
    Transaction Helper
      ↓
    BEGIN
      ↓
    Repository operations
      ↓
    COMMIT

If an exception occurs:

    BEGIN
      ↓
    operations
      ↓
    exception
      ↓
    ROLLBACK

---

## 12. Event / Observer

Events represent completed application/domain actions.

Examples:

- BookingCreated.
- BookingApproved.
- BookingRejected.
- BookingCancelled.

Preferred flow:

    Service
      ↓
    successful transaction
      ↓
    Event Dispatcher
      ↓
    Observers

Possible observers:

- NotificationObserver.
- AuditObserver.
- EmailObserver.

Observers should not contain the core persistence logic of the originating operation.

---

## 13. Search Criteria

Search Criteria objects represent query requirements.

Example:

    ResourceSearchCriteria

    - keyword
    - resourceTypeId
    - locationId
    - capacity
    - status
    - page
    - perPage
    - sort
    - direction

Flow:

    Service
      ↓
    Search Criteria
      ↓
    Repository
      ↓
    PostgreSQL

Search Criteria must not:

- Execute SQL.
- Access PDO.
- Enforce business policy.
- Render HTML.
- Create HTTP responses.

---

## 14. Response

Response handling is responsible for HTTP-level output.

Responses may contain:

- HTTP status.
- Headers.
- JSON.
- HTML.
- Redirects.

Application flow:

    Service Result
      ↓
    Controller
      ↓
    Response
      ↓
    HTTP

---

## 15. Frontend

Frontend communication follows:

    View
      ↓
    jQuery
      ↓
    AJAX Helper
      ↓
    REST API

The AJAX Helper provides common behavior for:

- HTTP methods.
- URLs.
- Headers.
- CSRF.
- JSON parsing.
- Common error handling.
- Loading state handling.

Feature-specific JavaScript must not duplicate common AJAX infrastructure.

---

## 16. Forbidden Dependencies

The following dependencies are prohibited:

| Component | Must not directly depend on |
|---|---|
| Router | Repository, Service |
| Middleware | Feature business services |
| Controller | PDO, SQL |
| Controller | Direct database access |
| Controller | Business transaction |
| Validator | Service, Event Dispatcher |
| Policy | Controller, HTTP Response |
| Service | HTTP Request, HTML/View |
| Repository | Controller, Service |
| Repository | Session for business decisions |
| Repository | AJAX |
| Repository | Email |
| Observer | Controller |
| View | Repository, PDO |
| Frontend JS | Database internals |

---

## 17. Allowed Dependencies

### Router

May depend on:

- Controllers.
- Middleware.
- Core routing infrastructure.

### Middleware

May depend on:

- Session.
- Authentication infrastructure.
- Authorization infrastructure.
- Request/Response infrastructure.

### Controller

May depend on:

- Request.
- Response.
- Validator.
- Service.
- View.

### Service

May depend on:

- Repository.
- Validator.
- Policy.
- Transaction Helper.
- Event Dispatcher.
- Search Criteria.
- Supporting application services where explicitly required.

### Repository

May depend on:

- Database.
- PDO.
- Search Criteria.
- Persistence-related infrastructure.

### Observer

May depend on:

- Required repository/service/infrastructure for its own side effect.

---

## 18. Standard Write Flow

A typical write operation follows:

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
    Transaction
      ↓
    Repository
      ↓
    PostgreSQL
      ↓
    Commit
      ↓
    Event Dispatcher
      ↓
    Observers
      ↓
    Controller
      ↓
    HTTP Response

Not every operation requires every component.

Simple read operations may use:

    Controller
      ↓
    Service
      ↓
    Repository
      ↓
    PostgreSQL

The architecture must not introduce unnecessary complexity into simple operations.

---

## 19. Dependency Direction Principle

Higher-level application components coordinate lower-level infrastructure.

Lower-level infrastructure must not control higher-level business logic.

Preferred:

    Controller → Service → Repository

Not:

    Repository → Service

Preferred:

    Service → Policy

Not:

    Policy → Controller

Preferred:

    Service → Event Dispatcher → Observer

Not:

    Repository → Event Dispatcher

---

## 20. Core Rule

The most important architectural rule is:

> Each layer must have one clear responsibility and must communicate with other layers through defined contracts rather than reaching through the architecture.

These dependency rules are frozen before feature implementation.

Any future change that violates these rules must be explicitly reviewed before implementation.