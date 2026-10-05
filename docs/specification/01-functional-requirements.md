# Campus Service Booking System

## Functional Requirements Specification

**Document:** `01-functional-requirements.md`
**Version:** 1.0
**Status:** Specification
**Project:** Campus Service Booking System

---

# 1. Purpose

The Campus Service Booking System is a web-based application for managing the reservation and usage of campus resources.

The system allows users to:

* Discover available campus resources.
* View resource information and availability.
* Create bookings.
* Track booking status.
* Cancel eligible bookings.
* Receive notifications.

The system allows supervisors to:

* Review bookings that require approval.
* Approve or reject eligible bookings.
* Monitor relevant bookings.

The system allows administrators to:

* Manage users and roles.
* Manage resources and resource categories.
* Manage locations and time slots.
* Manage booking and approval workflows.
* Configure applicable policies.
* Monitor system activity.
* Generate reports.
* Export data.
* Manage system-level configuration.

---

# 2. Project Scope

## 2.1 In Scope

The system includes:

1. Authentication
2. Role-based access control
3. User management
4. Resource type management
5. Location management
6. Resource management
7. Time-slot management
8. Resource availability
9. Booking management
10. Booking policies
11. Peak-hour restrictions
12. Booking limits
13. Supervisor approval
14. Administrator approval
15. Booking cancellation
16. Notifications
17. Email notifications
18. Audit logging
19. Dashboards
20. Reports
21. Excel export
22. PDF export
23. Responsive web interface
24. AJAX-based interactions
25. REST-style application API

---

## 2.2 Out of Scope

The initial system does not require:

* Native Android application
* Native iOS application
* Online payment
* Payment gateway
* Complex external identity-provider integration
* Real-time WebSocket communication
* Microservice architecture
* Mobile application backend
* Public third-party API
* Advanced AI-based recommendation systems

These features may be considered future extensions but are not part of the initial implementation.

---

# 3. User Roles

The system has three primary roles:

| Role         | Description                                                                      |
| ------------ | -------------------------------------------------------------------------------- |
| `user`       | Normal campus user who can use available resources and manage their own bookings |
| `supervisor` | Authorized user who can review and decide applicable booking approval requests   |
| `admin`      | System administrator with system-wide management and approval capabilities       |

A user may have one or more roles depending on the final RBAC design.

---

# 4. Authentication Requirements

## FR-AUTH-001 — Login

The system shall allow registered users to authenticate using their credentials.

## FR-AUTH-002 — Invalid Login

The system shall reject invalid credentials without revealing sensitive authentication information.

## FR-AUTH-003 — Session

The system shall maintain an authenticated session after successful login.

## FR-AUTH-004 — Logout

Authenticated users shall be able to log out.

## FR-AUTH-005 — Current User

The system shall provide a way for the frontend to retrieve the currently authenticated user's information.

The returned information may include:

* User identity
* Assigned roles
* Relevant permissions
* CSRF token where required

## FR-AUTH-006 — Unauthenticated Access

Protected resources shall reject unauthenticated requests.

## FR-AUTH-007 — Session Security

Authentication sessions shall be protected against common session-related security issues.

---

# 5. User Management Requirements

## FR-USER-001 — View Users

Administrators shall be able to view registered users.

## FR-USER-002 — Create User

Administrators shall be able to create users where applicable.

## FR-USER-003 — Update User

Administrators shall be able to update user information.

## FR-USER-004 — Activate/Deactivate User

Administrators shall be able to activate or deactivate user accounts.

A deactivated user shall not be able to perform normal authenticated operations.

## FR-USER-005 — Assign Roles

Administrators shall be able to assign supported roles to users.

## FR-USER-006 — View Own Profile

Authenticated users shall be able to view their own basic profile information.

## FR-USER-007 — Ownership Protection

Normal users shall not be able to modify another user's account through manipulated request parameters.

---

# 6. Role-Based Access Control Requirements

## FR-RBAC-001 — Role Enforcement

The system shall enforce permissions based on authenticated user roles.

## FR-RBAC-002 — User Permissions

Normal users shall have access only to functions permitted for normal users.

## FR-RBAC-003 — Supervisor Permissions

Supervisors shall have access to functions required for authorized approval operations.

## FR-RBAC-004 — Administrator Permissions

Administrators shall have system-wide management permissions defined by the permission matrix.

## FR-RBAC-005 — Server-Side Authorization

Authorization shall be enforced on the server.

Frontend controls shall not be considered sufficient authorization.

## FR-RBAC-006 — Resource-Level Authorization

Certain actions may require additional authorization beyond a user's role.

Example:

```text
Supervisor
    +
Authorized approval scope
    +
Pending booking
    =
Approval permitted
```

---

# 7. Resource Type Requirements

Resource types categorize bookable resources.

Examples include:

* Study room
* Laboratory
* Court
* Meeting room
* Media room

The final list of resource types shall be configurable.

## FR-RT-001 — View Resource Types

Authorized users shall be able to view resource types.

## FR-RT-002 — Create Resource Type

Administrators shall be able to create resource types.

## FR-RT-003 — Update Resource Type

Administrators shall be able to update resource types.

## FR-RT-004 — Delete/Deactivate Resource Type

Administrators shall be able to remove or deactivate resource types where permitted by data dependencies.

## FR-RT-005 — Resource Type Association

A resource shall belong to an applicable resource type.

---

# 8. Location Requirements

Locations identify where resources physically exist.

Examples:

* Building
* Floor
* Campus area
* Room location

## FR-LOC-001 — View Locations

Authorized users shall be able to view locations.

## FR-LOC-002 — Create Location

Administrators shall be able to create locations.

## FR-LOC-003 — Update Location

Administrators shall be able to update locations.

## FR-LOC-004 — Delete/Deactivate Location

Administrators shall be able to delete or deactivate locations where permitted.

## FR-LOC-005 — Resource Association

Resources shall be associated with a valid location where required.

---

# 9. Resource Requirements

Resources represent actual bookable campus facilities.

Examples:

```text
Study Room A101
Computer Lab B202
Basketball Court 1
Meeting Room C301
```

## FR-RES-001 — View Resources

Authenticated users shall be able to view available resources.

## FR-RES-002 — Resource Details

Users shall be able to view relevant information about a resource.

Resource information may include:

* Name
* Resource type
* Location
* Capacity
* Description
* Availability
* Status
* Booking requirements

## FR-RES-003 — Create Resource

Administrators shall be able to create resources.

## FR-RES-004 — Update Resource

Administrators shall be able to update resources.

## FR-RES-005 — Activate/Deactivate Resource

Administrators shall be able to activate or deactivate resources.

## FR-RES-006 — Resource Status

Inactive resources shall not be available for new bookings.

## FR-RES-007 — Search Resources

Users shall be able to search resources.

## FR-RES-008 — Filter Resources

Users shall be able to filter resources by applicable attributes.

Potential filters include:

* Resource type
* Location
* Capacity
* Availability
* Status

## FR-RES-009 — Resource Authorization

Only authorized users shall be able to modify resource information.

---

# 10. Time Slot Requirements

The system shall provide defined time periods during which resources may be booked.

## FR-TIME-001 — View Time Slots

Users shall be able to view applicable time slots.

## FR-TIME-002 — Create Time Slot

Administrators shall be able to create time slots.

## FR-TIME-003 — Update Time Slot

Administrators shall be able to update time slots.

## FR-TIME-004 — Activate/Deactivate Time Slot

Administrators shall be able to activate or deactivate time slots.

## FR-TIME-005 — Time Classification

Time slots shall support classification required by booking policies, such as:

* Peak
* Off-peak

The final representation shall be defined by the database and policy specification.

---

# 11. Availability Requirements

Availability determines whether a resource can be booked for a specific date and time.

## FR-AVL-001 — Check Availability

The system shall allow users to check whether a resource is available for a selected date and time slot.

## FR-AVL-002 — Existing Booking Detection

The system shall consider existing active bookings when determining availability.

## FR-AVL-003 — Inactive Resource

An inactive resource shall not be considered available.

## FR-AVL-004 — Invalid Time Slot

Inactive or invalid time slots shall not be bookable.

## FR-AVL-005 — Conflict Prevention

The system shall prevent conflicting active bookings for the same resource and time period.

## FR-AVL-006 — Dynamic Availability

Availability displayed to the user should reflect current booking data when the booking request is submitted.

The final booking operation must perform its own authoritative availability validation.

---

# 12. Booking Requirements

Booking is the primary business workflow of the system.

## FR-BOOK-001 — Create Booking

Authenticated users shall be able to create a booking for an available resource.

A booking shall contain relevant information such as:

* User
* Resource
* Date
* Time slot
* Purpose/reason
* Status

## FR-BOOK-002 — Validate Booking

The system shall validate booking input before creation.

## FR-BOOK-003 — Resource Validation

The selected resource must exist and be eligible for booking.

## FR-BOOK-004 — Time Slot Validation

The selected time slot must exist and be eligible for booking.

## FR-BOOK-005 — Date Validation

The selected booking date must satisfy system rules.

## FR-BOOK-006 — Availability Validation

The selected resource and time slot must be available at the time the booking is created.

## FR-BOOK-007 — Double Booking Prevention

The system shall prevent multiple incompatible bookings for the same resource and time period.

## FR-BOOK-008 — Booking Status

A booking shall have a defined lifecycle/status.

The final status model shall be specified separately.

## FR-BOOK-009 — View Own Bookings

Users shall be able to view their own bookings.

## FR-BOOK-010 — View Booking Details

Authorized users shall be able to view booking details.

## FR-BOOK-011 — Cancel Booking

Users shall be able to cancel their own eligible bookings.

## FR-BOOK-012 — Booking Cancellation Rules

Cancellation shall be subject to applicable policies.

## FR-BOOK-013 — Booking Modification

If booking modification is enabled, the system shall revalidate:

* Resource
* Date
* Time slot
* Availability
* Booking policies
* Approval requirements

A booking modification shall not bypass normal booking rules.

## FR-BOOK-014 — Booking Ownership

Users shall only be able to modify/cancel their own bookings unless a higher-level role has explicit authorization.

---

# 13. Booking Policy Requirements

The system shall support configurable business policies.

Policies shall be evaluated during relevant booking operations.

## FR-POL-001 — Policy Evaluation

The system shall evaluate applicable policies before accepting a booking.

## FR-POL-002 — Peak-Hour Policy

The system shall support restrictions for peak-hour bookings.

## FR-POL-003 — Weekly Peak Booking Limit

The system shall support a maximum number of peak-hour bookings for a user within a defined period.

Example:

```text
Maximum:
2 peak-hour bookings per user per week
```

The exact value shall be configurable rather than hard-coded throughout the application.

## FR-POL-004 — Approval Policy

The system shall determine whether a booking requires approval.

## FR-POL-005 — Resource-Specific Rules

Different resources may have different booking requirements.

## FR-POL-006 — Policy Failure

When a policy prevents a booking, the system shall provide an appropriate user-facing error.

The system shall not create the booking.

---

# 14. Approval Requirements

Some bookings require approval before becoming confirmed.

## FR-APP-001 — Approval Requirement

The system shall determine whether a booking requires approval.

## FR-APP-002 — Pending State

A booking requiring approval shall enter the appropriate pending state.

## FR-APP-003 — Supervisor Approval

Authorized supervisors shall be able to approve applicable bookings.

## FR-APP-004 — Supervisor Rejection

Authorized supervisors shall be able to reject applicable bookings.

## FR-APP-005 — Rejection Reason

The system should support recording a rejection reason.

## FR-APP-006 — Admin Approval

Administrators shall be able to approve applicable bookings.

## FR-APP-007 — Admin Rejection

Administrators shall be able to reject applicable bookings.

## FR-APP-008 — Invalid Approval

A booking that is no longer eligible for approval shall not be approved.

## FR-APP-009 — Invalid Rejection

A booking that is no longer eligible for rejection shall not be rejected.

## FR-APP-010 — Approval History

The system shall retain relevant approval information.

Information may include:

* Booking
* Approver
* Decision
* Reason
* Timestamp

---

# 15. Booking Status Requirements

The final status model will be defined in the database specification.

Conceptually, the system needs to distinguish states such as:

```text
Pending
Confirmed
Rejected
Cancelled
```

The system shall prevent invalid state transitions.

Examples of invalid transitions:

```text
Cancelled → Confirmed
Rejected → Confirmed
Rejected → Cancelled
```

The exact state-transition matrix shall be defined before implementation.

---

# 16. Notification Requirements

## FR-NOT-001 — Booking Notification

The system shall notify relevant users when important booking events occur.

## FR-NOT-002 — Approval Notification

The system shall notify relevant users when approval decisions occur.

## FR-NOT-003 — Notification List

Users shall be able to view their notifications.

## FR-NOT-004 — Unread Notifications

The system shall distinguish unread notifications.

## FR-NOT-005 — Mark as Read

Users shall be able to mark notifications as read.

## FR-NOT-006 — Mark All as Read

Users should be able to mark all applicable notifications as read.

## FR-NOT-007 — Unread Count

The interface should display an unread notification count where appropriate.

---

# 17. Email Requirements

## FR-EMAIL-001 — Email Notifications

The system shall support email notifications for important events.

Potential events include:

* Booking created
* Booking pending
* Booking approved
* Booking rejected
* Booking cancelled

## FR-EMAIL-002 — Email Templates

Email content shall be separated from application logic.

## FR-EMAIL-003 — Email Failure

An email delivery failure shall not incorrectly change the state of a successfully completed booking operation.

## FR-EMAIL-004 — Email Configuration

Email credentials and configuration shall not be hard-coded into application source code.

---

# 18. Audit Requirements

## FR-AUDIT-001 — Audit State-Changing Actions

The system shall record important administrative and business actions.

Potential events include:

* Resource creation
* Resource update
* Resource deactivation
* Booking creation
* Booking cancellation
* Booking approval
* Booking rejection
* User role changes
* Administrative operations

## FR-AUDIT-002 — Audit Information

Audit records should contain information sufficient to identify:

* Actor
* Action
* Target
* Time
* Relevant context

## FR-AUDIT-003 — Audit Access

Only authorized roles shall access audit records.

## FR-AUDIT-004 — Audit Integrity

Normal users shall not be able to modify or delete audit records.

---

# 19. Dashboard Requirements

The system shall provide role-appropriate dashboards.

## FR-DASH-001 — User Dashboard

The user dashboard should provide:

* Booking summary
* Upcoming bookings
* Pending bookings
* Notifications
* Quick booking access

## FR-DASH-002 — Supervisor Dashboard

The supervisor dashboard should provide:

* Pending approvals
* Approval summary
* Relevant bookings
* Notifications

## FR-DASH-003 — Admin Dashboard

The administrator dashboard should provide:

* User summary
* Resource summary
* Booking summary
* Approval summary
* Usage information
* System activity where appropriate

---

# 20. Search & Filtering Requirements

## FR-SEARCH-001 — Resource Search

Users shall be able to search resources.

## FR-SEARCH-002 — Resource Filtering

Users shall be able to filter resource results.

## FR-SEARCH-003 — Booking Search

Authorized users shall be able to search/filter bookings.

## FR-SEARCH-004 — Report Filtering

Reports shall support applicable filtering criteria.

## FR-SEARCH-005 — Pagination

Large result sets should support pagination.

## FR-SEARCH-006 — Reusable Criteria

Search/filter functionality should use a consistent search criteria mechanism across applicable repositories.

---

# 21. Reporting Requirements

## FR-REPORT-001 — Booking Report

The system shall provide booking-related reports.

## FR-REPORT-002 — Resource Usage Report

The system shall provide resource utilization information.

## FR-REPORT-003 — Approval Report

The system shall provide approval-related statistics.

## FR-REPORT-004 — User Activity Report

The system should provide relevant user activity information to authorized users.

## FR-REPORT-005 — Report Filtering

Reports shall support relevant filtering criteria.

## FR-REPORT-006 — Report Pagination

Large report results should support pagination.

---

# 22. Export Requirements

## FR-EXPORT-001 — Excel Export

Authorized users shall be able to export supported data to Excel.

## FR-EXPORT-002 — PDF Export

Authorized users shall be able to export supported data to PDF.

## FR-EXPORT-003 — Export Filters

Exports should respect the currently selected report/search filters.

## FR-EXPORT-004 — Export Authorization

Only authorized users shall be able to export restricted data.

---

# 23. API Requirements

The system shall expose REST-style endpoints for frontend AJAX operations.

## FR-API-001 — JSON Responses

API endpoints shall return structured JSON responses.

## FR-API-002 — HTTP Methods

The API shall use appropriate HTTP methods, including:

```text
GET
POST
PUT/PATCH
DELETE
```

where applicable.

## FR-API-003 — Consistent Responses

API responses shall follow a consistent response structure.

## FR-API-004 — Validation Errors

Validation failures shall return structured error information.

## FR-API-005 — Authorization Errors

Unauthorized operations shall return an appropriate response.

## FR-API-006 — Authentication Errors

Unauthenticated requests to protected endpoints shall return an appropriate response.

---

# 24. AJAX Requirements

The frontend shall use jQuery/AJAX for dynamic operations where appropriate.

Examples include:

* Login
* Resource CRUD
* Resource search
* Availability checking
* Booking creation
* Booking cancellation
* Approval
* Notifications
* Search/filter
* Mark-as-read operations

The frontend shall not duplicate server-side business rules.

The server remains authoritative.

---

# 25. UI Requirements

## FR-UI-001 — Responsive Design

The application shall support:

* Desktop
* Tablet
* Mobile

## FR-UI-002 — Consistent Interface

Pages shall use a consistent visual system.

## FR-UI-003 — Bootstrap

Bootstrap may be used as the responsive UI foundation.

## FR-UI-004 — Custom Visual Style

The final interface should use a clean, modern visual style inspired by productivity applications such as Claude.

The final visual design will be specified separately.

## FR-UI-005 — Loading State

AJAX operations shall provide appropriate loading feedback.

## FR-UI-006 — Error State

AJAX/API errors shall be presented clearly.

## FR-UI-007 — Empty State

Empty data sets should have meaningful empty-state messages.

## FR-UI-008 — Form Validation

Forms shall provide understandable validation feedback.

---

# 26. Security Requirements

## FR-SEC-001 — SQL Injection

Database operations shall use parameterized queries.

## FR-SEC-002 — XSS

User-controlled data shall be safely escaped when rendered.

## FR-SEC-003 — CSRF

State-changing browser requests shall use CSRF protection where applicable.

## FR-SEC-004 — Authentication

Protected operations shall require authentication.

## FR-SEC-005 — Authorization

Protected operations shall verify authorization server-side.

## FR-SEC-006 — IDOR

Users shall not be able to access unauthorized records by manipulating IDs.

## FR-SEC-007 — Input Validation

All externally supplied input shall be validated.

## FR-SEC-008 — Sensitive Configuration

Secrets shall not be committed into application source code.

## FR-SEC-009 — Error Disclosure

Production errors shall not expose sensitive implementation details.

---

# 27. Data Integrity Requirements

## FR-DATA-001 — Foreign Keys

Relationships between entities shall be protected by appropriate database constraints.

## FR-DATA-002 — Required Values

Required fields shall not accept invalid null/empty values.

## FR-DATA-003 — Unique Values

Fields requiring uniqueness shall be protected appropriately.

## FR-DATA-004 — Referential Integrity

Records shall not create invalid references.

## FR-DATA-005 — Transactional Operations

Operations that modify multiple related records shall use transactions where atomicity is required.

---

# 28. Booking Concurrency Requirements

The system must remain correct when multiple users attempt to book the same resource/time period simultaneously.

The system shall not rely only on a frontend availability check.

Conceptually:

```text
User A ─┐
        ├── Booking operation
User B ─┘
             ↓
      Transaction / locking
             ↓
     One valid state only
```

The final database and transaction specification shall define the exact mechanism.

---

# 29. Error Handling Requirements

The system shall distinguish between:

* Validation errors
* Authentication errors
* Authorization errors
* Not-found errors
* Conflict errors
* Business-policy violations
* Database/system errors

Errors returned to users should be understandable.

Internal technical details should not be exposed unnecessarily.

---

# 30. Maintainability Requirements

The application shall follow these architectural boundaries:

```text
Controller
    ↓
Service
    ↓
Repository
    ↓
PostgreSQL
```

Supporting components:

```text
Validator
Policy
RBAC
AJAX Helper
Observer/Event
Transaction Helper
Search Criteria
```

## Controllers

Controllers shall:

* Receive requests.
* Invoke appropriate application logic.
* Return responses/views.

Controllers should not contain substantial business logic.

## Services

Services shall contain application/business workflows.

## Repositories

Repositories shall contain persistence/data-access logic.

## Validators

Validators shall validate input structure and basic data requirements.

## Policies

Policies shall evaluate business rules and authorization-related conditions.

## Events/Observers

Events and observers shall handle decoupled side effects.

## Transaction Helper

Transactions shall provide a consistent mechanism for atomic database operations.

## Search Criteria

Search criteria shall provide a reusable mechanism for filtering/pagination/query requirements.

---

# 31. CRUD Requirements

The system shall provide CRUD functionality for appropriate master-data entities.

Expected CRUD areas include:

```text
Users
Roles
Resource Types
Locations
Resources
Time Slots
Policies
```

However, business entities such as bookings and approvals shall **not** be treated as unrestricted generic CRUD.

They must follow their respective business workflows.

---

# 32. Business Workflow Principle

The system shall distinguish between:

### Master Data

Examples:

```text
Resource Type
Location
Resource
Time Slot
```

These may use standard CRUD operations.

### Business Workflows

Examples:

```text
Booking
Approval
Cancellation
Policy evaluation
```

These require dedicated application services and business rules.

Therefore:

```text
Generic CRUD
     ≠
Booking workflow
```

---

# 33. Event-Driven Side Effects

Important business operations should emit application events.

Example:

```text
Booking approved
       ↓
BookingApproved event
       ↓
 ┌─────┼─────────┐
 ↓     ↓         ↓
Notify Email    Audit
```

The booking service should not directly contain all notification, email, and audit implementation.

---

# 34. Transaction Requirements

Operations requiring multiple related database changes shall be atomic.

Example:

```text
Booking approval:

BEGIN
    update booking
    update approval
COMMIT
```

If one operation fails:

```text
ROLLBACK
```

Events that trigger external side effects should be dispatched only after the successful transaction unless a specific event architecture requires another mechanism.

---

# 35. Performance Requirements

The system should:

* Avoid unnecessary database queries.
* Use appropriate indexes.
* Paginate large datasets.
* Avoid loading unnecessary records.
* Avoid duplicated queries across layers.
* Use efficient availability checks.
* Avoid blocking unnecessary operations inside transactions.

Premature caching is not required for the initial system.

---

# 36. Compatibility Requirements

The system must run in the intended university development environment.

Primary stack:

```text
PHP
PostgreSQL
Apache/XAMPP-compatible environment
HTML
CSS
JavaScript
jQuery
Bootstrap
```

The application should not require paid infrastructure for local development.

---

# 37. Initial Data Requirements

The system should provide seed data sufficient to demonstrate:

### Users

* Normal user
* Supervisor
* Administrator

### Resources

Multiple resource types.

### Locations

Multiple campus locations.

### Time slots

Peak and non-peak examples.

### Booking scenarios

* Confirmed booking
* Pending approval
* Rejected booking
* Cancelled booking

The exact seed dataset will be defined in the database specification.

---

# 38. Demonstration Requirements

The completed system should be capable of demonstrating the following complete workflows.

## Workflow A — Normal booking

```text
Login
 ↓
Find resource
 ↓
Check availability
 ↓
Select time
 ↓
Create booking
 ↓
Policy passes
 ↓
Booking confirmed
 ↓
Notification
```

## Workflow B — Approval booking

```text
Login as User
 ↓
Find resource
 ↓
Create booking
 ↓
Approval required
 ↓
Booking pending
 ↓
Login as Supervisor
 ↓
Review booking
 ↓
Approve
 ↓
Booking confirmed
 ↓
User notification
```

## Workflow C — Rejection

```text
User creates booking
 ↓
Pending
 ↓
Supervisor reviews
 ↓
Reject
 ↓
Rejection reason
 ↓
User notification
```

## Workflow D — Peak-hour restriction

```text
User attempts peak booking
 ↓
Policy evaluation
 ↓
Weekly limit reached
 ↓
Booking rejected
 ↓
Clear policy error
```

## Workflow E — Admin management

```text
Admin login
 ↓
Manage resources
 ↓
Manage users
 ↓
Manage time slots
 ↓
Review bookings
 ↓
Review reports
 ↓
Export data
```

---

# 39. Functional Requirement Priority

Requirements are divided into three priority levels.

## P0 — Mandatory

The system cannot be considered functionally complete without these.

* Authentication
* RBAC
* Resource management
* Availability
* Booking
* Conflict prevention
* Booking policies
* Approval
* Cancellation
* Notifications
* Basic dashboards
* CRUD for required master data
* AJAX/API foundation
* Security requirements

## P1 — Important

Required for the target final version.

* Email
* Audit logging
* Search/filtering
* Reports
* Excel export
* PDF export
* Advanced dashboards

## P2 — Optional Enhancement

Can be implemented if time permits.

* Advanced analytics
* Additional notification channels
* More advanced reporting
* Additional UI enhancements

---

# 40. Functional Completion Criteria

The functional implementation is considered complete when:

* Users can authenticate.
* Roles are enforced.
* Resources can be managed.
* Users can find resources.
* Availability can be checked.
* Users can create valid bookings.
* Double bookings are prevented.
* Booking policies are enforced.
* Peak-hour restrictions work.
* Approval-required bookings enter the correct workflow.
* Supervisors can approve/reject authorized bookings.
* Admins can manage/approve bookings.
* Users can cancel eligible bookings.
* Notifications are generated correctly.
* Important actions are auditable.
* Reports can be generated.
* Supported reports can be exported.
* AJAX interactions work correctly.
* Unauthorized operations are rejected.
* Invalid input is rejected.
* The application works responsively.

---

# 41. Specification Dependencies

This document defines **what the system must do**.

The following documents define **how those requirements will be represented and implemented**:

```text
01-functional-requirements.md
        ↓
02-users-roles-rbac.md
        ↓
03-resources-time-slots-booking.md
        ↓
04-approval-notification-email.md
        ↓
05-reports-exports.md
        ↓
06-database-specification.md
        ↓
07-erd.md
        ↓
08-application-architecture.md
        ↓
09-component-contracts.md
        ↓
10-api-ajax-contract.md
        ↓
11-routes-pages-ui.md
        ↓
12-error-response-conventions.md
        ↓
13-dependency-graph.md
        ↓
14-implementation-roadmap.md
```

---

# 42. Change Control

Once Phase 1 is frozen, changes to functional requirements should be treated as specification changes rather than being silently introduced during implementation.

Any significant change should be checked against:

1. Database design
2. Architecture
3. API contracts
4. Business rules
5. Existing implementation dependencies
6. Testing requirements

The goal is to prevent architectural drift during implementation.

---

# 43. Document Status

**Status:** Draft — Phase 1 specification

This document defines the functional scope of the Campus Service Booking System.

It does not yet freeze:

* Exact database columns
* Exact database tables
* Exact API endpoints
* Exact PHP classes
* Exact function signatures
* Exact folder structure
* Exact UI components

Those are defined by the subsequent Phase 1 specification documents.

**Next document:** `02-users-roles-rbac.md`