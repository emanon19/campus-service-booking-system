# Resources, Time Slots & Booking Specification

**Document:** `03-resources-time-slots-booking.md`
**Phase:** Phase 1 — Full Specification & Architecture Freeze
**Status:** Baseline Specification
**Related Documents:**

* `01-functional-requirements.md`
* `02-users-roles-rbac.md`
* `04-approval-notification-email.md`
* `06-database-specification.md`
* `07-erd.md`
* `08-application-architecture.md`
* `09-component-contracts.md`
* `10-api-ajax-contract.md`
* `12-error-response-conventions.md`

---

# 1. Purpose

This document defines the functional and business requirements for:

* Resource types
* Locations
* Resources
* Time slots
* Resource availability
* Booking
* Booking lifecycle
* Booking validation
* Booking policies
* Booking conflicts
* Peak-hour restrictions
* Booking limits
* Cancellation
* Booking ownership
* Booking status
* Booking transactions
* Booking concurrency

This document establishes the baseline behavior that later implementation phases must follow.

---

# 2. Domain Overview

The booking domain is organized around the following entities:

```text
Resource Type
      │
      ▼
  Resource
      │
      ├──────────► Location
      │
      ▼
 Availability
      ▲
      │
  Time Slot
      │
      ▼
   Booking
      │
      ├──────────► User
      │
      └──────────► Approval
```

The core relationship is:

```text
User
  ↓
selects Resource
  ↓
selects Date
  ↓
selects Time Slot
  ↓
passes Availability + Policy checks
  ↓
creates Booking
```

---

# 3. Resource Types

A resource type categorizes bookable campus resources.

Examples include:

* Study Room
* Laboratory
* Court
* Meeting Room
* Media Room
* Other campus-defined resource categories

Resource types are master data.

---

# 4. Resource Type Requirements

Each resource type should have, at minimum:

| Field       | Requirement           |
| ----------- | --------------------- |
| ID          | Unique identifier     |
| Name        | Unique display name   |
| Description | Optional description  |
| Status      | Active/inactive       |
| Created at  | Creation timestamp    |
| Updated at  | Last update timestamp |

The final database schema is defined in:

`06-database-specification.md`

---

# 5. Resource Type Rules

Resource types must:

* Have unique names.
* Be independently manageable by authorized administrators.
* Support active/inactive status.
* Be referenced by resources.
* Not be deleted if doing so would violate historical data integrity.

Deactivation is preferred over destructive deletion when historical records depend on the type.

---

# 6. Locations

A location represents the physical location of a resource.

Examples:

```text
Building A
Building B
Library
Sports Complex
Engineering Building
```

A location may contain multiple resources.

Relationship:

```text
Location
   │
   ├── Resource 1
   ├── Resource 2
   └── Resource 3
```

---

# 7. Location Requirements

Each location should support:

* Unique identifier
* Name
* Description/address information as appropriate
* Status
* Created timestamp
* Updated timestamp

The exact fields are defined by the database specification.

---

# 8. Resource

A resource is an actual bookable campus facility.

Examples:

```text
Study Room A101
Computer Lab B203
Basketball Court 01
Meeting Room C302
Media Room D105
```

Each resource belongs to:

* One resource type
* One location

A resource may be independently enabled or disabled.

---

# 9. Resource Requirements

A resource should contain, at minimum:

| Field            | Requirement                |
| ---------------- | -------------------------- |
| ID               | Unique identifier          |
| Resource type ID | Required                   |
| Location ID      | Required                   |
| Name             | Required                   |
| Code             | Optional/unique identifier |
| Description      | Optional                   |
| Capacity         | Optional                   |
| Status           | Active/inactive            |
| Created at       | Required                   |
| Updated at       | Required                   |

Additional fields may be added if required by the final domain model.

---

# 10. Resource Status

Recommended statuses:

```text
active
inactive
```

An active resource may be booked if all other requirements are satisfied.

An inactive resource:

* Must not accept new bookings.
* Should not appear as normally bookable.
* May remain visible in historical booking records.
* Must not cause historical booking records to become invalid.

---

# 11. Resource Management

Administrators may:

* Create resources.
* View resources.
* Search resources.
* Filter resources.
* Update resources.
* Activate/deactivate resources.

Resource management is master-data CRUD.

However, resource deletion must be restricted by historical-data constraints.

---

# 12. Resource Availability

A resource is bookable only when:

1. The resource is active.
2. The requested date is valid.
3. The requested time slot is active.
4. The time slot is applicable to the resource.
5. No conflicting active booking exists.
6. Other applicable policies allow the booking.

Therefore:

```text
Active Resource
      +
Valid Time Slot
      +
No Conflict
      +
Policy Allows
      =
Bookable
```

---

# 13. Time Slots

A time slot represents a predefined booking period.

Examples:

```text
08:00 - 09:00
09:00 - 10:00
10:00 - 11:00
13:00 - 14:00
14:00 - 15:00
```

Time slots are master data.

The system should avoid allowing arbitrary user-defined start/end times unless explicitly required later.

---

# 14. Time Slot Requirements

A time slot should support:

| Field          | Requirement       |
| -------------- | ----------------- |
| ID             | Unique identifier |
| Name/label     | Display name      |
| Start time     | Required          |
| End time       | Required          |
| Peak-hour flag | Required          |
| Status         | Active/inactive   |
| Created at     | Required          |
| Updated at     | Required          |

The exact schema is defined in `06-database-specification.md`.

---

# 15. Time Slot Rules

A time slot must satisfy:

```text
start_time < end_time
```

Invalid examples:

```text
10:00 - 09:00
10:00 - 10:00
```

must be rejected.

The system must not allow overlapping time-slot definitions if the application's booking model assumes discrete non-overlapping slots.

---

# 16. Peak-Hour Classification

A time slot may be marked as:

```text
peak
off-peak
```

This classification is used by booking policies.

Example:

```text
08:00 - 09:00 → off-peak
09:00 - 10:00 → peak
10:00 - 11:00 → peak
```

The exact peak-hour schedule must remain configurable rather than being hard-coded into controllers.

---

# 17. Time Slot Activation

Inactive time slots:

* Cannot be selected for new bookings.
* Should not be presented as normally bookable.
* May remain referenced by historical bookings.

Changing a time slot to inactive must not silently modify existing bookings.

---

# 18. Date Handling

Bookings consist of:

```text
Resource
+
Booking Date
+
Time Slot
+
User
```

The booking date represents the calendar date on which the resource is reserved.

The system must use one clearly defined application timezone.

For this project, the baseline timezone should be:

```text
Asia/Ho_Chi_Minh
```

All date/time behavior should be consistent with this timezone unless explicitly specified otherwise.

---

# 19. Booking

A booking represents a user's reservation of a resource for a specific date and time slot.

Conceptually:

```text
Booking
 ├── User
 ├── Resource
 ├── Booking Date
 ├── Time Slot
 ├── Status
 ├── Created At
 └── Updated At
```

---

# 20. Booking Requirements

A booking must contain, at minimum:

| Field        | Requirement              |
| ------------ | ------------------------ |
| ID           | Unique identifier        |
| User ID      | Booking owner            |
| Resource ID  | Booked resource          |
| Time slot ID | Booked time slot         |
| Booking date | Calendar date            |
| Status       | Booking lifecycle status |
| Reason/Note  | Optional                 |
| Created at   | Required                 |
| Updated at   | Required                 |

Approval-specific data belongs to the approval model.

---

# 21. Booking Ownership

Every booking has exactly one owner.

For normal users:

```text
authenticated user
        ↓
booking.user_id
```

The booking owner must be derived from authenticated server-side identity.

The client must not be trusted to assign ownership.

---

# 22. Booking Creation

The normal booking creation flow is:

```text
User selects resource
        ↓
User selects date
        ↓
User selects time slot
        ↓
Frontend requests availability
        ↓
User submits booking
        ↓
Server validates request
        ↓
Server checks authorization
        ↓
Server checks resource
        ↓
Server checks time slot
        ↓
Server checks availability
        ↓
Server evaluates policies
        ↓
Server determines approval requirement
        ↓
Transaction
        ↓
Create booking
        ↓
Commit
        ↓
Dispatch post-commit events
```

The exact approval flow is defined in:

`04-approval-notification-email.md`

---

# 23. Booking Lifecycle

The baseline booking states are:

```text
pending
confirmed
approved
rejected
cancelled
```

The exact set may be normalized if the final database design determines that `pending` and `approved` can be represented differently, but the business semantics must remain clear.

---

# 24. Booking State Semantics

## 24.1 Pending

The booking has been created but requires approval before it becomes confirmed.

Example:

```text
User creates booking
      ↓
Approval required
      ↓
pending
```

---

## 24.2 Confirmed

The booking is valid and does not require further approval.

Example:

```text
User creates booking
      ↓
No approval required
      ↓
confirmed
```

---

## 24.3 Approved

An approval-required booking has been approved by an authorized supervisor/admin.

Example:

```text
pending
   ↓
approved
```

The system may internally treat `approved` as an active/confirmed booking while preserving the explicit status for audit and UI clarity.

The final implementation must choose one consistent representation.

---

## 24.4 Rejected

An approval-required booking has been rejected.

A rejected booking cannot be used to reserve the resource.

---

## 24.5 Cancelled

A previously active booking has been cancelled by an authorized actor.

A cancelled booking cannot continue to block availability.

---

# 25. State Transition Rules

Baseline allowed transitions:

```text
pending
   ├── approved
   ├── rejected
   └── cancelled

confirmed
   └── cancelled

approved
   └── cancelled
```

Invalid transitions must be rejected.

Examples:

```text
rejected → approved
cancelled → approved
cancelled → confirmed
rejected → confirmed
```

must not be allowed through ordinary operations.

---

# 26. Booking Status as a State Machine

Booking status must be treated as a controlled state machine rather than an unrestricted editable field.

Controllers must not allow requests such as:

```json
{
  "status": "approved"
}
```

to arbitrarily change a booking state.

State transitions must happen through the appropriate business workflow:

```text
BookingService
ApprovalService
CancellationService
```

or their finalized equivalents.

---

# 27. Booking CRUD vs Workflow

Bookings must not be treated as generic unrestricted CRUD.

Administrators may view bookings, and authorized workflows may modify them, but normal users should not have arbitrary:

```text
UPDATE booking SET status = ...
```

capabilities.

Business actions should be explicit:

```text
Create Booking
Cancel Booking
Approve Booking
Reject Booking
```

This protects state integrity.

---

# 28. Required Booking Validation

Before a booking is created, the server must validate:

### Input validity

* Resource ID exists and is valid.
* Time slot ID exists and is valid.
* Booking date is valid.
* Optional note/reason meets constraints.

### Resource validity

* Resource exists.
* Resource is active.

### Time-slot validity

* Time slot exists.
* Time slot is active.
* Time slot is valid for the requested booking date/resource.

### User validity

* User is authenticated.
* User account is active.

### Business validity

* No conflict exists.
* Booking policy permits the booking.
* Required approval rules can be satisfied.

---

# 29. Booking Date Validation

The application must define whether users can book:

* Same day
* Future dates
* Past dates

Baseline rule:

```text
Past dates cannot be newly booked.
```

The final implementation may support same-day booking depending on configured rules.

The server must enforce date validity regardless of frontend restrictions.

---

# 30. Availability

Availability answers:

> Can this resource be booked for this date and time slot?

Availability must be calculated server-side.

Conceptually:

```text
Resource
+
Date
+
Time Slot
      ↓
Existing active/conflicting booking?
      ↓
Yes → unavailable
No  → potentially available
```

Availability alone does not guarantee successful booking because the final booking operation must re-check availability transactionally.

---

# 31. Availability States

The UI should be able to distinguish at least:

```text
available
unavailable
```

Where useful, the backend may provide a reason:

```text
already_booked
resource_inactive
time_slot_inactive
policy_restriction
past_date
approval_or_other_restriction
```

The final API response schema is defined in `10-api-ajax-contract.md`.

---

# 32. Conflict Definition

A booking conflict exists when another active booking reserves the same resource for the same date and overlapping time period.

For the predefined time-slot model:

```text
same resource
+
same booking date
+
same time slot
+
active booking
=
conflict
```

---

# 33. Active Booking States

Only states that represent an active reservation should block availability.

Baseline:

```text
pending
confirmed
approved
```

should block conflicting bookings.

These should not block availability:

```text
rejected
cancelled
```

If the final approval design determines that pending bookings do not reserve inventory, that behavior must be explicitly changed in `04-approval-notification-email.md` and the database/business rules.

Baseline assumption:

> A pending approval booking temporarily reserves the requested slot to prevent multiple users from simultaneously waiting for approval for the same resource/time.

---

# 34. Double-Booking Prevention

The system must prevent two active bookings from occupying the same resource/date/time slot.

This must be enforced:

1. At the application level.
2. At the database level where practical.
3. Inside a transaction for the final booking operation.

The UI availability check alone is insufficient.

---

# 35. Race Condition Example

Two users may perform:

```text
User A → check availability → available
User B → check availability → available
```

at almost the same time.

Without concurrency protection:

```text
A → insert
B → insert
```

could create a double booking.

Therefore the authoritative flow must be:

```text
BEGIN
  lock/check relevant booking state
  verify availability
  apply policy
  create booking
COMMIT
```

and must have a database-level protection strategy where possible.

---

# 36. Database-Level Conflict Protection

The final database specification must determine the strongest practical database constraint for preventing duplicate active bookings.

The design should consider PostgreSQL capabilities such as:

* Unique constraints
* Partial unique indexes
* Exclusion constraints
* Transaction locking

For discrete time slots, a partial unique index may be sufficient depending on the final status model.

The exact implementation must be documented in:

`06-database-specification.md`

---

# 37. Transaction Boundary

Booking creation must be transactional.

The transaction must cover the authoritative state-changing portion of the operation.

Conceptually:

```text
BEGIN
    verify resource
    verify time slot
    verify availability
    evaluate booking policy
    determine approval state
    create booking
COMMIT
```

If any required operation fails:

```text
ROLLBACK
```

No partial booking must remain.

---

# 38. Transaction and Side Effects

External side effects should not be performed inside the database transaction unless specifically required.

Examples:

* Email
* Notifications
* External services

Preferred flow:

```text
BEGIN
   create/update booking
COMMIT
   ↓
Dispatch event
   ↓
Notification
Email
Audit
```

This prevents an email failure from rolling back a successful booking.

---

# 39. Booking Policy

Booking rules must be centralized in a policy/engine rather than scattered through controllers.

Possible rules include:

* Resource active.
* Time slot active.
* No conflict.
* Maximum bookings per period.
* Peak-hour limits.
* Resource-specific restrictions.
* Role-specific restrictions.
* Approval requirement.
* Cancellation rules.

---

# 40. Peak-Hour Booking Limit

The system must support configurable peak-hour booking limits.

Example baseline requirement:

```text
Maximum 2 peak-hour bookings per user per week.
```

The number `2` must not be hard-coded into a controller.

The policy configuration should make it possible to change the rule later.

---

# 41. Peak-Hour Counting

When evaluating a peak-hour booking limit, the system must count bookings according to clearly defined criteria.

Baseline:

* Same user.
* Same configured week.
* Booking has an active/consuming status.
* Booking uses a peak-hour time slot.

Rejected/cancelled bookings should not normally consume the limit.

The final policy document must define the exact treatment of pending bookings if needed.

---

# 42. Booking Limit Evaluation

A booking request should be rejected if the new booking would exceed the configured limit.

Example:

```text
Existing peak bookings this week = 2
Configured maximum = 2
New peak booking = rejected
```

Example:

```text
Existing peak bookings this week = 1
Configured maximum = 2
New peak booking = allowed
```

---

# 43. Policy Evaluation Result

Policy evaluation should produce a structured result rather than only a boolean where practical.

Conceptually:

```text
allowed
reason
rule
metadata
```

Example:

```json
{
  "allowed": false,
  "reason": "peak_hour_limit_exceeded",
  "rule": "weekly_peak_booking_limit"
}
```

This allows the UI to show meaningful error messages without duplicating business logic.

---

# 44. Approval Requirement

Whether a booking requires approval must be determined by business rules.

It should not be hard-coded solely as:

```text
if resource_type == "lab"
```

Instead, the system should support configurable or policy-driven approval requirements.

Example:

```text
Resource
    ↓
Policy evaluation
    ↓
approval_required = true/false
```

The detailed approval workflow is specified separately.

---

# 45. Resource-Specific Restrictions

Some resources may require special conditions.

Examples:

* Laboratory requires supervisor approval.
* Certain rooms may have capacity limits.
* Certain resources may only be available during defined hours.
* Certain resources may be restricted to specific roles.

These restrictions should be represented by policies/configuration rather than duplicated conditionals across controllers.

---

# 46. Capacity

If a resource has a capacity value, the system may display it to users.

Baseline booking behavior:

```text
Resource capacity
    ↓
informational constraint
```

If the project later requires group-size validation, the booking request may include attendee count and policy validation.

If attendee count is not implemented, capacity should not be treated as an implicit booking constraint.

---

# 47. Booking Notes

A booking may optionally contain a user-provided note/reason.

Examples:

```text
Study group
Project meeting
Laboratory practice
Club activity
```

The note must be validated for:

* Maximum length
* Allowed content
* XSS-safe output

The database must store the raw logical value; escaping is performed at output boundaries.

---

# 48. Booking Cancellation

Users may cancel their own eligible bookings.

Cancellation must:

1. Verify authentication.
2. Verify ownership or elevated authorization.
3. Verify cancellation is permitted for the booking state.
4. Update booking status.
5. Commit transaction.
6. Dispatch cancellation event after commit.

---

# 49. Cancellation Rules

A booking may normally be cancelled when it is:

```text
pending
confirmed
approved
```

A booking that is already:

```text
rejected
cancelled
```

cannot be cancelled again.

Additional cancellation deadlines may be added as a policy.

---

# 50. Cancellation Ownership

Normal users may cancel only their own bookings.

Supervisors/admins may receive broader cancellation permissions if explicitly defined.

The server must verify ownership from database state.

---

# 51. Booking Modification

The baseline system should prefer:

```text
Cancel existing booking
+
Create new booking
```

rather than unrestricted editing of:

* Resource
* Date
* Time slot

This avoids complicated conflict and policy edge cases.

If booking modification is later required, it must be implemented as an explicit workflow with complete revalidation.

---

# 52. Booking Search

The system should support searching/filtering bookings.

Potential criteria:

* User
* Resource
* Resource type
* Location
* Date
* Date range
* Time slot
* Status
* Approval state

Normal users should only receive results within their authorized scope.

Admins may receive broader search capabilities.

---

# 53. Booking List — Normal User

The normal user booking list should primarily show the user's own bookings.

Suggested information:

* Resource
* Location
* Date
* Time slot
* Status
* Created time
* Actions

Possible actions:

* View
* Cancel when eligible

---

# 54. Booking List — Supervisor

Supervisor booking views should support the supervisor's authorized scope.

Potential information:

* Booking owner
* Resource
* Location
* Date
* Time slot
* Status
* Approval status
* Created time
* Approval actions

---

# 55. Booking List — Admin

Administrators may have system-wide booking visibility.

Potential filters:

```text
User
Resource
Resource type
Location
Date range
Status
Approval status
```

---

# 56. Booking Detail

A booking detail view should show information appropriate to the current user's authorization.

Possible information:

* Booking ID
* Owner
* Resource
* Resource type
* Location
* Booking date
* Time slot
* Status
* Note
* Created at
* Updated at
* Approval information where authorized

Sensitive administrative information must not be exposed to normal users.

---

# 57. Resource Availability UI

The frontend should make unavailable slots visually distinguishable.

Example:

```text
08:00–09:00    Available
09:00–10:00    Booked
10:00–11:00    Available
11:00–12:00    Unavailable
```

The UI must not be the authoritative source of availability.

---

# 58. Availability Refresh

Availability may become stale after the page loads.

Therefore, when submitting a booking, the backend must re-check availability.

Recommended flow:

```text
Page load
   ↓
GET availability
   ↓
User selects slot
   ↓
User submits
   ↓
Server re-checks availability
```

A stale frontend state must never allow a double booking.

---

# 59. Resource Filtering

Resource discovery should support filtering by appropriate fields.

Examples:

* Resource type
* Location
* Active status
* Capacity
* Name/code

Search/filtering should use the Search Criteria abstraction defined by the architecture.

---

# 60. Resource Detail

A resource detail page/API should provide information such as:

* Name
* Resource type
* Location
* Description
* Capacity
* Status
* Availability

The detail endpoint must apply authorization rules where necessary.

---

# 61. Resource CRUD

Administrative resource CRUD should follow:

```text
Controller
    ↓
Validator
    ↓
Service
    ↓
Policy
    ↓
Repository
```

Deletion must respect historical booking data.

---

# 62. Time Slot CRUD

Administrative time-slot management should support:

* Create
* View
* Update
* Activate/deactivate
* Search/filter

Deleting time slots that are referenced by historical bookings should be avoided or explicitly protected.

---

# 63. Resource/Time-Slot Relationship

A time slot represents a generic booking period.

Resource availability determines whether that slot is actually bookable for a particular resource/date.

The system should not duplicate identical time-slot records for every resource unless the final requirements specifically require resource-specific schedules.

---

# 64. Resource Operating Schedule

The baseline system assumes that active time slots define the normal bookable schedule.

Future versions may support:

* Resource-specific schedules
* Holidays
* Maintenance periods
* Temporary closures

These should be implemented as explicit availability constraints rather than modifying historical bookings.

---

# 65. Maintenance / Temporary Unavailability

If a resource becomes temporarily unavailable, the system should prefer an explicit availability mechanism in future extensions.

The baseline implementation may use resource `inactive` status for broad disabling.

Existing bookings should not automatically be deleted when a resource becomes inactive.

Any cancellation caused by maintenance should use an explicit administrative workflow.

---

# 66. Historical Integrity

Historical bookings must remain understandable even if:

* Resource name changes.
* Resource type changes.
* Location changes.
* Resource becomes inactive.
* Time slot becomes inactive.
* User becomes inactive.

Foreign-key relationships and deletion rules must preserve historical integrity.

---

# 67. Booking Data Immutability

Certain booking fields should be treated as immutable after creation:

```text
booking ID
original owner
creation timestamp
```

Other fields should only change through explicit workflows.

Examples:

```text
status → state transition
approval → approval workflow
cancellation → cancellation workflow
```

---

# 68. Booking Ownership and Admin Actions

Administrators may have broader visibility and management capabilities, but administrative access must still be explicit.

An admin accessing another user's booking is an authorized administrative operation, not a violation of ownership.

The application should distinguish:

```text
ordinary ownership access
```

from:

```text
elevated administrative scope
```

---

# 69. Booking API

The API should conceptually support operations such as:

```text
GET    /api/resources
GET    /api/resources/{id}
GET    /api/resources/{id}/availability
GET    /api/time-slots

GET    /api/bookings
GET    /api/bookings/{id}
POST   /api/bookings
POST   /api/bookings/{id}/cancel
```

The exact routes and HTTP semantics are frozen in:

`10-api-ajax-contract.md`

---

# 70. Booking AJAX

The frontend should use jQuery/AJAX for interactive booking operations.

Examples:

```text
Load resources
Load availability
Create booking
Cancel booking
Refresh booking list
```

The AJAX layer must use the common AJAX helper defined by the application architecture.

---

# 71. Booking Response

Successful booking creation should return enough information for the frontend to update the UI without requiring unnecessary full-page reloads.

Potential response information:

```text
booking
status
message
approval_required
```

The exact response structure belongs in `10-api-ajax-contract.md`.

---

# 72. Error Cases

The booking system should distinguish errors such as:

```text
resource_not_found
resource_inactive
time_slot_not_found
time_slot_inactive
invalid_date
past_date
booking_conflict
booking_limit_exceeded
approval_required
booking_not_owned
booking_not_cancellable
authorization_denied
validation_failed
```

The final standardized error codes belong in:

`12-error-response-conventions.md`

---

# 73. Booking Conflict Error

When a conflict occurs, the server should return a stable machine-readable error code.

Example:

```json
{
  "success": false,
  "error": {
    "code": "BOOKING_CONFLICT",
    "message": "The selected resource is no longer available for this time slot."
  }
}
```

The frontend can then display an appropriate message and refresh availability.

---

# 74. Concurrent Booking Failure

If a race condition causes the database to reject one booking, the application must:

1. Roll back the failed transaction.
2. Convert the database failure into a safe application error.
3. Return a conflict response.
4. Avoid exposing raw PostgreSQL errors.
5. Allow the frontend to refresh availability.

---

# 75. Booking Transaction Failure

If any required database operation fails:

```text
ROLLBACK
```

The system must not leave:

* Partial bookings
* Partial approval state
* Corrupted booking data

in the database.

---

# 76. Event Boundary

Booking events should be emitted only after the booking transaction commits successfully.

Preferred:

```text
BEGIN
  create booking
COMMIT
  ↓
BookingCreated event
  ↓
Observers
```

Not:

```text
BEGIN
  create booking
  dispatch email
  dispatch notification
  ...
  ROLLBACK
```

The latter could create side effects for a booking that does not actually exist.

---

# 77. Notification Boundary

Booking creation may eventually trigger:

* In-app notification
* Email
* Audit event

These responsibilities belong to the event/observer architecture.

They are not part of the core booking persistence transaction.

Detailed behavior is defined in:

`04-approval-notification-email.md`

---

# 78. Audit Boundary

The system should record important booking state changes.

Examples:

```text
booking_created
booking_cancelled
booking_approved
booking_rejected
```

Audit events should be generated from successful business operations.

---

# 79. Booking Policy Decision Flow

The final booking decision should conceptually follow:

```text
Request
  ↓
Validate input
  ↓
Authenticate user
  ↓
Authorize action
  ↓
Load resource
  ↓
Verify resource active
  ↓
Load time slot
  ↓
Verify time slot active
  ↓
Validate date
  ↓
Check availability
  ↓
Evaluate booking policies
  ↓
Determine approval requirement
  ↓
Create booking
  ↓
Commit
  ↓
Dispatch event
```

---

# 80. Responsibilities by Component

## Controller

Responsible for:

* HTTP input
* Calling application services
* Returning HTTP responses

Must not contain large booking business rules.

---

## Validator

Responsible for:

* Required fields
* Data types
* Formats
* Lengths
* Basic structural validation

---

## Policy

Responsible for:

* Booking business rules
* Authorization-specific business decisions
* Booking limits
* Peak-hour rules
* State/action validation

---

## Service

Responsible for:

* Booking workflow
* Orchestration
* Transactions
* Repository interaction
* Policy invocation
* Event dispatch after successful commit

---

## Repository

Responsible for:

* PostgreSQL queries
* Booking persistence
* Availability queries
* Search/filter queries

---

## Event/Observer

Responsible for:

* Notifications
* Email
* Audit
* Other post-commit side effects

---

# 81. Dependency Direction

The preferred dependency direction is:

```text
Controller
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
Service → Validator
Service → Transaction
Service → Event Dispatcher
Repository → Search Criteria
Middleware → Authentication/RBAC
```

Repositories must not call Controllers.

Controllers must not directly perform booking SQL.

---

# 82. Master Data vs Business Workflow

The system must distinguish between master-data CRUD and business workflows.

### Master data

Examples:

* Resource types
* Locations
* Resources
* Time slots

These can support ordinary CRUD.

### Business workflows

Examples:

* Booking
* Cancellation
* Approval
* Rejection

These must use explicit operations and state transitions.

This distinction is important for both security and maintainability.

---

# 83. Search Criteria

Resource and booking searches should use a reusable Search Criteria abstraction.

Potential criteria:

```text
resource type
location
status
name
date
date range
time slot
user
booking status
```

Repositories should not contain dozens of duplicated query methods when criteria-based querying can express the same requirements cleanly.

---

# 84. Pagination

Resource and booking lists should support pagination where appropriate.

Pagination must be:

* Server-side.
* Validated.
* Bounded.
* Compatible with filtering/searching.

The final pagination contract is defined by the application/API specification.

---

# 85. Sorting

List endpoints may support controlled sorting.

Sortable fields must be whitelisted.

The client must not be allowed to inject arbitrary SQL through sort parameters.

Example:

```text
sort=name
```

must map to a known safe column.

---

# 86. Output Safety

Resource and booking information displayed in HTML must be safely escaped.

User-provided fields such as:

```text
booking note
resource description
```

must not create stored XSS vulnerabilities.

---

# 87. Database Integrity

The database must enforce appropriate constraints for:

* Required fields
* Foreign keys
* Unique resource identifiers where required
* Unique resource type names
* Unique location names where required
* Valid status values
* Valid role references
* Valid resource references
* Valid time-slot references

Application validation remains necessary, but database integrity must provide a second line of defense.

---

# 88. Recommended Booking Uniqueness Rule

For the discrete time-slot model, the system should enforce a uniqueness rule equivalent to:

```text
(resource_id, booking_date, time_slot_id)
```

for active booking states.

The exact PostgreSQL implementation should be finalized in:

`06-database-specification.md`

This rule must account for:

```text
cancelled
rejected
```

bookings not blocking future reservations.

---

# 89. Booking Policy Configuration

Business values should not be hard-coded in controllers.

Potential configuration includes:

```text
maximum peak-hour bookings per week
booking window
same-day booking allowed
cancellation deadline
approval requirement
```

The policy configuration mechanism will be defined in the policy specification.

---

# 90. Booking Window

The system should support a configurable booking window.

Examples:

```text
minimum booking date = today
maximum booking date = today + N days
```

If the booking window is not needed for the initial implementation, the minimum rule remains:

```text
Past dates cannot be booked.
```

---

# 91. Booking Ownership Rule

The fundamental ownership rule is:

```text
A normal user can operate only on their own bookings.
```

Exceptions require explicit authorization:

```text
Supervisor → authorized approval scope
Admin      → administrative scope
```

---

# 92. Security Summary

The booking domain must protect against:

* Double booking
* Race conditions
* IDOR
* User ID spoofing
* Unauthorized cancellation
* Unauthorized approval
* Privilege escalation
* SQL injection
* XSS
* CSRF
* Mass assignment
* Invalid state transitions
* Client-side availability manipulation

---

# 93. Testing Requirements

## Resource Tests

Test:

* Create resource.
* Update resource.
* Activate/deactivate resource.
* Invalid resource type.
* Invalid location.
* Duplicate resource identifiers.
* Unauthorized resource management.

## Time Slot Tests

Test:

* Valid time slot.
* Invalid start/end.
* Duplicate/overlapping slots where prohibited.
* Activation/deactivation.
* Historical booking preservation.

## Availability Tests

Test:

* Available slot.
* Existing booking.
* Cancelled booking.
* Rejected booking.
* Inactive resource.
* Inactive time slot.
* Concurrent requests.

## Booking Tests

Test:

* Successful booking.
* Invalid resource.
* Invalid time slot.
* Past date.
* Inactive resource.
* Inactive time slot.
* Conflict.
* Peak-hour limit.
* Approval-required booking.
* Cancellation.
* Unauthorized cancellation.
* Ownership violation.
* Invalid state transition.
* Concurrent booking attempts.
* Transaction rollback.

---

# 94. Acceptance Criteria

The resource/time-slot/booking domain is considered complete when:

* Resource types can be managed by authorized administrators.
* Locations can be managed by authorized administrators.
* Resources can be managed by authorized administrators.
* Time slots can be managed by authorized administrators.
* Active resources can be discovered and filtered.
* Availability can be queried.
* Inactive resources cannot receive new bookings.
* Inactive time slots cannot receive new bookings.
* Users can create valid bookings.
* Booking ownership is derived from authenticated identity.
* Past dates cannot be booked.
* Double booking is prevented.
* Booking policies are evaluated server-side.
* Peak-hour limits are enforced.
* Approval requirements can be determined by policy.
* Booking state transitions are controlled.
* Users can cancel their own eligible bookings.
* Unauthorized users cannot access other users' bookings.
* Concurrent booking attempts cannot create conflicting active bookings.
* Booking creation is transactional.
* Events are dispatched only after successful commit.
* Database constraints protect critical integrity rules.
* API and AJAX flows use the same business rules as normal web requests.

---

# 95. Dependencies

This document depends on:

```text
01-functional-requirements.md
02-users-roles-rbac.md
```

It is required by:

```text
04-approval-notification-email.md
06-database-specification.md
07-erd.md
08-application-architecture.md
09-component-contracts.md
10-api-ajax-contract.md
11-routes-pages-ui.md
12-error-response-conventions.md
13-dependency-graph.md
```

---

# 96. Implementation Dependency Order

The implementation should follow this order:

```text
Resource Types
      ↓
Locations
      ↓
Resources
      ↓
Time Slots
      ↓
Search Criteria
      ↓
Availability
      ↓
Booking Policy
      ↓
Booking Repository
      ↓
Booking Validator
      ↓
Booking Service
      ↓
Booking API
      ↓
Booking UI/AJAX
      ↓
Approval integration
      ↓
Notifications / Email / Audit
```

Shared infrastructure such as:

```text
Authentication
RBAC
Validator
Repository
Service
Policy
Transaction
Search Criteria
AJAX helper
```

must already exist before the booking implementation begins.

---

# 97. Final Domain Model

The baseline domain model is:

```text
                         ┌──────────────┐
                         │     User     │
                         └──────┬───────┘
                                │
                                │ owns
                                ▼
                         ┌──────────────┐
                         │   Booking    │
                         └──────┬───────┘
                                │
                 ┌──────────────┼──────────────┐
                 │              │              │
                 ▼              ▼              ▼
             Resource      Time Slot       Booking Date
                 │
          ┌──────┴──────┐
          ▼             ▼
   Resource Type      Location
```

The booking decision is:

```text
User
 │
 ├── authenticated?
 │
 ├── authorized?
 │
 └── active?
        │
        ▼
     Resource
        │
        ├── active?
        │
        ▼
    Time Slot
        │
        ├── active?
        │
        ▼
   Booking Date
        │
        ├── valid?
        │
        ▼
   Availability
        │
        ├── conflict?
        │
        ▼
    Policy Engine
        │
        ├── allowed?
        │
        └── approval required?
               │
               ▼
            Booking
```

---

# 98. Final Design Principles

### Principle 1 — Availability is server-authoritative

Frontend availability is informational only.

### Principle 2 — Booking is a workflow

It is not unrestricted CRUD.

### Principle 3 — Business rules belong in policies

Do not duplicate booking rules in controllers.

### Principle 4 — Ownership is server-derived

Never trust client-provided user IDs.

### Principle 5 — Double booking must be prevented transactionally

Application checks alone are insufficient.

### Principle 6 — Database integrity is required

Critical uniqueness and relationship rules should be enforced by PostgreSQL where practical.

### Principle 7 — State transitions are explicit

Clients cannot arbitrarily set booking status.

### Principle 8 — Side effects happen after commit

Notifications, email, and audit events should not corrupt the booking transaction.

### Principle 9 — Historical data must remain meaningful

Prefer deactivation over destructive deletion.

### Principle 10 — Configuration beats hard-coding

Peak-hour limits, booking windows, and approval rules should be configurable.

---

# 99. Baseline Decision Summary

The following decisions are frozen for subsequent specifications unless explicitly changed:

| Decision             | Baseline                               |
| -------------------- | -------------------------------------- |
| Database             | PostgreSQL                             |
| Resource model       | Resource Type → Resource               |
| Location             | Separate master-data entity            |
| Time slots           | Predefined                             |
| Booking unit         | Resource + Date + Time Slot            |
| Past bookings        | New bookings for past dates prohibited |
| Ownership            | One user per booking                   |
| User ID source       | Authenticated server-side identity     |
| Availability         | Server-authoritative                   |
| Double booking       | Prohibited                             |
| Concurrency          | Transaction + database protection      |
| Peak-hour            | Configurable classification            |
| Peak limit           | Configurable; baseline example 2/week  |
| Approval             | Policy-driven                          |
| Booking CRUD         | Restricted; explicit workflows         |
| Cancellation         | Explicit workflow                      |
| Side effects         | Post-commit events                     |
| Historical resources | Prefer deactivation                    |
| API                  | REST-style                             |
| Frontend requests    | jQuery/AJAX                            |
| Search               | Search Criteria abstraction            |
| Authorization        | RBAC + ownership/scope + Policy        |
| Validation           | Dedicated Validator                    |
| Business logic       | Service layer                          |
| Persistence          | Repository layer                       |

---

# 100. Specification Freeze

Any implementation of resources, time slots, availability, or booking must conform to this document.

If a later requirement changes:

* Booking states
* Availability semantics
* Conflict rules
* Peak-hour limits
* Approval requirements
* Cancellation rules
* Resource relationships

the affected specification documents must be updated **before** implementation changes are made.

This prevents business logic from gradually diverging between:

* Database
* Backend
* API
* AJAX
* UI
* Tests
* Documentation.

The booking domain is therefore considered **specification-first and contract-driven**.
