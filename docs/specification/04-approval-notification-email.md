# Approval, Notification & Email Specification

**Document:** `04-approval-notification-email.md`
**Phase:** Phase 1 — Full Specification & Architecture Freeze
**Status:** Baseline Specification
**Related Documents:**

* `01-functional-requirements.md`
* `02-users-roles-rbac.md`
* `03-resources-time-slots-booking.md`
* `06-database-specification.md`
* `08-application-architecture.md`
* `09-component-contracts.md`
* `10-api-ajax-contract.md`
* `12-error-response-conventions.md`
* `13-dependency-graph.md`

---

# 1. Purpose

This document defines the requirements for:

* Booking approval
* Approval authorization
* Approval states
* Approval workflow
* Approval records
* Rejection reasons
* Supervisor actions
* Admin approval actions
* In-app notifications
* Notification lifecycle
* Email notifications
* Email templates
* Event-driven side effects
* Post-commit processing
* Failure handling
* Notification/email security
* Audit integration

The purpose is to ensure that approval, notification, and email behavior remains separate from the core booking persistence logic while still being reliably triggered by successful business events.

---

# 2. Domain Overview

The approval/notification/email system is built around booking state changes.

```text
                         Booking
                            │
                            ▼
                    Approval Required?
                       /          \
                     No            Yes
                     │              │
                     ▼              ▼
                 Confirmed       Pending
                                    │
                              ┌─────┴─────┐
                              ▼           ▼
                           Approved     Rejected
                              │
                              ▼
                          Confirmed/
                          Active
```

Successful state changes may produce events:

```text
Booking Created
      │
      ├── Notification
      ├── Email
      └── Audit

Booking Approved
      │
      ├── Notification
      ├── Email
      └── Audit

Booking Rejected
      │
      ├── Notification
      ├── Email
      └── Audit

Booking Cancelled
      │
      ├── Notification
      ├── Email
      └── Audit
```

---

# 3. Design Principles

The implementation must follow these principles:

1. Approval is a business workflow, not generic CRUD.
2. Only authorized users may approve/reject bookings.
3. Approval state must be consistent with booking state.
4. Approval operations must be transactional.
5. Notifications must be generated from successful business events.
6. Email must be treated as a side effect.
7. Email failure must not roll back a successful booking/approval transaction.
8. Event dispatch must occur after successful database commit.
9. Notification ownership must be enforced.
10. Users must not be able to forge notification recipients.
11. Email templates must not contain sensitive information unnecessarily.
12. Controllers must remain thin.
13. Approval rules belong in Policies/Services.
14. Notification and email logic must not be embedded directly into booking controllers.

---

# 4. Approval Concept

An approval is a decision made by an authorized actor regarding a booking that requires approval.

An approval record should represent:

* The booking
* The approving actor
* The decision
* The decision time
* Optional rejection reason
* Approval metadata required for auditing

---

# 5. Approval Requirements

Each approval record should contain, at minimum:

| Field            | Requirement                             |
| ---------------- | --------------------------------------- |
| ID               | Unique identifier                       |
| Booking ID       | Required                                |
| Approver user ID | Required when decision is made          |
| Status/decision  | Required                                |
| Rejection reason | Required for rejection where applicable |
| Created at       | Required                                |
| Updated at       | Required                                |
| Decided at       | Required after decision                 |

The final database schema is defined in:

`06-database-specification.md`

---

# 6. Approval States

The approval workflow should use:

```text
pending
approved
rejected
```

These states describe the approval decision independently from the broader booking lifecycle.

Example:

```text
Booking:
pending

Approval:
pending
```

After approval:

```text
Booking:
approved

Approval:
approved
```

After rejection:

```text
Booking:
rejected

Approval:
rejected
```

---

# 7. Approval vs Booking Status

Approval status and booking status are related but should not be treated as the same field.

Conceptually:

```text
Booking
 └── lifecycle status

Approval
 └── approval decision
```

This separation allows the system to distinguish:

```text
booking state
```

from:

```text
why/under what decision the booking reached that state
```

---

# 8. When Approval Is Required

Approval is required when the booking policy determines:

```text
approval_required = true
```

Approval must not be determined solely by frontend behavior.

The decision must be made server-side.

Possible factors include:

* Resource
* Resource type
* Policy
* User role
* Booking category
* Other configurable business rules

---

# 9. Approval Requirement Example

Example:

```text
User
  ↓
Requests laboratory
  ↓
Booking Policy
  ↓
Approval required
  ↓
Create pending booking
  ↓
Create pending approval
```

If the same policy determines no approval is required:

```text
User
  ↓
Requests study room
  ↓
Booking Policy
  ↓
Approval not required
  ↓
Create confirmed booking
```

---

# 10. Approval Record Creation

When an approval-required booking is successfully created, the system must create the corresponding approval record as part of the same transaction.

Conceptually:

```text
BEGIN

Create booking
    ↓
Create pending approval

COMMIT
```

If approval creation fails:

```text
ROLLBACK
```

The system must not leave a pending booking with no required approval record.

---

# 11. Approval Transaction

Approval creation must be atomic with the initial booking creation when approval is required.

Example:

```text
BEGIN
    validate booking
    evaluate policy
    create booking
    create approval
COMMIT
```

After commit:

```text
BookingCreated event
```

may trigger notification/email/audit side effects.

---

# 12. Approval Authorization

Only authorized users may approve or reject a booking.

Baseline authorization:

| Actor      | Approval                     |
| ---------- | ---------------------------- |
| User       | No                           |
| Supervisor | Yes, within authorized scope |
| Admin      | Yes                          |

Authorization must be checked server-side.

---

# 13. Supervisor Approval Scope

A supervisor does not automatically have unrestricted authority over all bookings.

The approval policy should determine whether the supervisor is authorized for the target booking.

Potential future scope:

* Specific resources
* Resource types
* Locations
* Booking categories
* Assigned responsibilities

The initial implementation may use a simpler global supervisor scope if required by the project.

---

# 14. Admin Approval

Administrators may approve or reject bookings within the administrative authorization scope.

Admin approval is still subject to:

* Booking state validity
* Approval state validity
* Transaction integrity
* Audit requirements

---

# 15. Self-Approval Prevention

A user should not approve their own booking.

Baseline rule:

```text
booking.user_id != approval.approver_user_id
```

This applies even if the user has a role that could otherwise approve bookings, unless an explicit future business rule overrides it.

---

# 16. Approval State Transition

Allowed approval transitions:

```text
pending
   ├── approved
   └── rejected
```

Once an approval reaches:

```text
approved
```

or:

```text
rejected
```

it should not normally be changed through the ordinary approval endpoint.

Invalid transitions include:

```text
approved → rejected
approved → pending
rejected → approved
rejected → pending
```

---

# 17. Approval Operation

Approving a booking should follow:

```text
POST /api/approvals/{id}/approve
```

Conceptually:

```text
Request
  ↓
Authentication
  ↓
RBAC
  ↓
Approval Policy
  ↓
Load approval
  ↓
Lock relevant records
  ↓
Validate pending state
  ↓
Validate booking state
  ↓
Validate approval scope
  ↓
Update approval
  ↓
Update booking
  ↓
COMMIT
  ↓
Dispatch approval event
```

The final route is defined in:

`10-api-ajax-contract.md`

---

# 18. Rejection Operation

Rejecting a booking should follow:

```text
POST /api/approvals/{id}/reject
```

The rejection request may include a reason.

Conceptually:

```text
Request
  ↓
Authentication
  ↓
RBAC
  ↓
Approval Policy
  ↓
Load approval
  ↓
Lock relevant records
  ↓
Validate state
  ↓
Validate rejection reason
  ↓
Update approval
  ↓
Update booking
  ↓
COMMIT
  ↓
Dispatch rejection event
```

---

# 19. Rejection Reason

A rejection should normally contain a reason.

Examples:

```text
Resource unavailable for the requested activity.
The requested use does not meet laboratory requirements.
Please select another time slot.
```

The reason should have:

* Maximum length
* Validation
* Safe output escaping

The exact maximum length is defined in the database specification.

---

# 20. Approval Concurrency

Approval operations must be protected against concurrent actions.

Example:

```text
Supervisor A → approve
Supervisor B → reject
```

Both must not successfully modify the same pending approval.

The service should lock or otherwise protect the relevant approval/booking records within a transaction.

---

# 21. Approval Transaction Boundary

Approval and booking state changes must occur within the same transaction.

Example:

```text
BEGIN
    lock booking
    lock approval

    verify approval = pending
    verify booking = pending

    update approval = approved
    update booking = approved

COMMIT
```

If any update fails:

```text
ROLLBACK
```

The system must not produce:

```text
approval = approved
booking = pending
```

or:

```text
approval = pending
booking = approved
```

through a partially completed operation.

---

# 22. Rejection Transaction Boundary

Rejection follows the same atomic model:

```text
BEGIN
    lock booking
    lock approval

    verify state
    update approval = rejected
    update booking = rejected

COMMIT
```

Only after commit should rejection notifications/emails be triggered.

---

# 23. Availability During Approval

A pending approval booking should reserve its requested resource/time slot under the baseline design.

Therefore:

```text
pending approval booking
        ↓
slot unavailable to competing bookings
```

This prevents multiple users from simultaneously waiting for approval for the same resource/time.

If the project later changes this behavior, it must be explicitly changed in the booking specification and database conflict rules.

---

# 24. Approval Cancellation

If a pending approval booking is cancelled by an authorized actor, the related approval must no longer remain actionable.

Baseline behavior:

```text
Booking:
cancelled

Approval:
cancelled/closed
```

The exact approval status representation may use a separate `cancelled` status or preserve `pending` with the booking's cancelled state making it non-actionable.

The final database design must choose one consistent representation.

The important invariant is:

> A cancelled booking cannot later be approved or rejected through the normal approval workflow.

---

# 25. Approval Invariants

The system must preserve these invariants:

### Invariant 1

A booking requiring approval must have an associated approval record.

### Invariant 2

A pending approval corresponds to a booking that is awaiting approval.

### Invariant 3

An approved approval corresponds to an approved/active booking.

### Invariant 4

A rejected approval corresponds to a rejected booking.

### Invariant 5

A cancelled booking cannot be newly approved.

### Invariant 6

A user cannot approve their own booking.

### Invariant 7

Only authorized actors can make approval decisions.

---

# 26. Notification System

The application provides an in-app notification system.

Notifications inform users about important events.

Examples:

* Booking created
* Booking approved
* Booking rejected
* Booking cancelled
* Other important system events

---

# 27. Notification Model

Each notification should contain, at minimum:

| Field      | Requirement                        |
| ---------- | ---------------------------------- |
| ID         | Unique identifier                  |
| User ID    | Recipient                          |
| Type       | Machine-readable notification type |
| Title      | Short display title                |
| Message    | Notification body                  |
| Is read    | Read/unread state                  |
| Created at | Creation timestamp                 |

The database specification defines the final schema.

---

# 28. Notification Ownership

Every notification belongs to exactly one recipient.

```text
notification.user_id
        ↓
recipient
```

A normal user may access only their own notifications.

The server must not trust a client-supplied recipient ID when creating user notifications.

---

# 29. Notification Types

The baseline notification types should include:

```text
booking_created
booking_approved
booking_rejected
booking_cancelled
```

Additional types may be introduced later.

Notification types should be stable machine-readable identifiers.

---

# 30. Notification Titles

Titles should be short and human-readable.

Examples:

```text
Booking Submitted
Booking Approved
Booking Rejected
Booking Cancelled
```

The exact copy may be refined during UI/content implementation.

---

# 31. Notification Messages

Notification messages should contain enough information for the user to understand the event.

Example:

```text
Your booking for Study Room A101 on 15 October from 09:00–10:00 has been approved.
```

Messages should not expose unnecessary private information.

---

# 32. Notification Creation

Notifications should normally be generated by event observers.

Example:

```text
BookingApproved
      ↓
BookingNotificationObserver
      ↓
NotificationService
      ↓
NotificationRepository
```

The booking/approval service should not directly contain UI notification formatting logic.

---

# 33. Notification Timing

Notifications should be generated after the corresponding business transaction commits successfully.

Example:

```text
BEGIN
    approve booking
COMMIT
    ↓
BookingApproved event
    ↓
Create notification
```

This prevents notifications for operations that ultimately rolled back.

---

# 34. Notification Failure

A notification failure must not normally roll back the already successful booking transaction.

Example:

```text
Booking approved
     ↓
COMMIT successful
     ↓
Notification creation fails
```

The booking must remain approved.

The failure should be handled/logged according to the application's error/event strategy.

---

# 35. Notification Read State

Each notification has a read/unread state.

Baseline:

```text
is_read = false
```

when created.

After the user reads it:

```text
is_read = true
```

---

# 36. Mark Notification as Read

A user may mark their own notification as read.

Conceptually:

```text
POST /api/notifications/{id}/read
```

The server must verify:

```text
notification.user_id == currentUser.id
```

unless an explicitly authorized administrative workflow exists.

---

# 37. Mark All as Read

The application may provide:

```text
POST /api/notifications/read-all
```

This operation must affect only notifications belonging to the authenticated user.

---

# 38. Unread Count

The system should provide an efficient way to retrieve the current user's unread notification count.

Example:

```text
GET /api/notifications/unread-count
```

The result may be used by the frontend for:

```text
Notification badge: 3
```

---

# 39. Notification List

A user should be able to retrieve their notifications.

Potential endpoint:

```text
GET /api/notifications
```

The list should support:

* Pagination
* Read/unread filtering
* Newest-first ordering

The exact API contract is defined separately.

---

# 40. Notification IDOR Protection

The following attack must fail:

```text
User A
   ↓
GET /api/notifications/123
```

where notification `123` belongs to User B.

The server must reject the request or hide the object's existence according to the application's standardized security response.

---

# 41. Notification Retention

Notifications should remain stored for a reasonable period.

The baseline project does not require automatic notification deletion.

If cleanup is later implemented, it must not interfere with:

* Audit records
* Booking history
* Email history where required

---

# 42. Email Notification System

Email is an optional external side effect of important system events.

Email should be used for events such as:

* Booking submitted
* Booking approved
* Booking rejected
* Booking cancelled

The exact email event list may be configured.

---

# 43. Email Architecture

Email should be separated from booking/approval business logic.

Recommended architecture:

```text
Booking Service
      ↓
Transaction
      ↓
COMMIT
      ↓
Event Dispatcher
      ↓
Email Observer
      ↓
Mailer Service
      ↓
SMTP / Mail Provider
```

The Booking Service must not directly contain SMTP implementation details.

---

# 44. Mailer Service

The application should provide a dedicated mail abstraction.

Conceptually:

```text
MailerService
```

Responsibilities:

* Send email.
* Accept recipient.
* Accept subject.
* Accept rendered body/template.
* Handle provider/transport errors.

It should hide the details of PHPMailer/SMTP configuration from business services.

---

# 45. Email Configuration

Email configuration must be stored outside source code.

Examples:

```text
MAIL_HOST
MAIL_PORT
MAIL_USERNAME
MAIL_PASSWORD
MAIL_ENCRYPTION
MAIL_FROM_ADDRESS
MAIL_FROM_NAME
```

Secrets must be stored in environment configuration and must not be committed to the repository.

---

# 46. Email Library

The implementation may use a maintained PHP mail library such as PHPMailer.

The application should not implement its own SMTP protocol.

The final dependency is established during the infrastructure/email implementation phase.

---

# 47. Email Templates

Email content should be template-based rather than assembled throughout services.

Recommended structure:

```text
Booking Event
     ↓
Email Observer
     ↓
Email Template
     ↓
Mailer Service
```

Templates should be reusable and consistent.

---

# 48. Email Types

Baseline templates:

```text
booking-created
booking-approved
booking-rejected
booking-cancelled
```

Possible future templates:

```text
approval-required
booking-reminder
account-created
password-reset
```

Future templates should be added without modifying the core booking service.

---

# 49. Booking Created Email

When a booking is successfully created, the system may send an email to the booking owner.

For an approval-required booking, the email should communicate that the booking is awaiting approval.

Example concept:

```text
Your booking has been submitted and is awaiting approval.
```

For a booking that does not require approval:

```text
Your booking has been confirmed.
```

---

# 50. Approval Required Email

When a booking requires approval, an email may be sent to the relevant supervisor(s), depending on the configured approval model.

The email should contain enough information to identify:

* Booking
* Resource
* Date
* Time
* Requesting user
* Relevant action

It should not expose unnecessary sensitive information.

---

# 51. Booking Approved Email

When a booking is approved, the booking owner should receive an email.

The email should communicate:

* Booking was approved.
* Resource
* Date
* Time slot
* Relevant booking details.

---

# 52. Booking Rejected Email

When a booking is rejected, the booking owner should receive an email.

The email should communicate:

* Booking was rejected.
* Resource
* Date
* Time slot.
* Rejection reason where appropriate.

The rejection reason must be safely encoded in the email output.

---

# 53. Booking Cancelled Email

When a booking is cancelled, the relevant user should receive an email where email notification is enabled.

The email should communicate:

* Booking was cancelled.
* Resource
* Date
* Time slot.
* Relevant cancellation information.

---

# 54. Email Recipient Rules

Recipients must be derived from trusted server-side data.

For example:

```text
Booking
   ↓
Booking owner
   ↓
User email
```

The client must never directly determine arbitrary email recipients for system notifications.

---

# 55. Supervisor Email Recipients

If an approval request is emailed to supervisors, the recipient list must be derived from authorized supervisor records.

The application must not trust:

```json
{
  "recipient": "attacker@example.com"
}
```

from a normal client request.

---

# 56. Email Failure Handling

Email is a side effect.

If:

```text
Booking transaction = successful
Email = failed
```

the booking must remain successful.

The application should:

1. Preserve the successful database transaction.
2. Catch/log the email failure.
3. Avoid exposing SMTP credentials or internal stack traces.
4. Return the original business result to the user.

---

# 57. Email Retry

The baseline project does not require a full asynchronous queue system.

However, the architecture should allow future retry mechanisms.

Possible future model:

```text
Event
  ↓
Email job
  ↓
Queue
  ↓
Retry
```

For the current project, synchronous post-commit sending is acceptable if implemented carefully.

---

# 58. Event-Driven Design

The following events should be considered application-domain events:

```text
BookingCreated
BookingApproved
BookingRejected
BookingCancelled
```

Observers may subscribe to these events.

---

# 59. Event Dispatcher

The application should provide a central event dispatcher.

Conceptually:

```text
EventDispatcher
       │
       ├── NotificationObserver
       ├── EmailObserver
       └── AuditObserver
```

The dispatcher must not contain business-specific notification/email logic.

---

# 60. Observer Responsibilities

### BookingNotificationObserver

Creates in-app notifications.

### EmailObserver

Sends appropriate emails.

### AuditObserver

Creates audit records.

Each observer should have one clear responsibility.

---

# 61. Event Payload

Events should carry enough information for observers to perform their work without requiring the controller to provide presentation-specific information.

Possible event data:

```text
BookingCreatedEvent
    booking ID
    user ID
    resource ID
    date
    time slot
    status
```

The exact event contracts are defined in:

`09-component-contracts.md`

---

# 62. Event Source of Truth

Events must be generated by successful domain/application operations.

Example:

```text
BookingService
    ↓
successful transaction
    ↓
BookingCreated
```

The controller must not manually dispatch:

```text
BookingCreated
```

before knowing that the database transaction succeeded.

---

# 63. Post-Commit Event Rule

The baseline event rule is:

```text
Database Commit
      ↓
Event Dispatch
```

not:

```text
Event Dispatch
      ↓
Database Commit
```

This is mandatory for booking and approval events.

---

# 64. Observer Failure Isolation

One observer should not silently invalidate another successful business operation.

Example:

```text
Booking approved
      ↓
COMMIT
      ↓
Notification observer succeeds
      ↓
Email observer fails
      ↓
Audit observer succeeds
```

The booking must remain approved.

The failure should be logged/handled independently.

---

# 65. Observer Ordering

Observers should not rely on an unsafe arbitrary execution order.

If ordering becomes important, it must be explicitly defined.

Baseline assumption:

```text
Notification
Email
Audit
```

are independent side effects.

None should require another observer to succeed first.

---

# 66. Notification vs Email

In-app notification and email are separate channels.

```text
Event
 ├── In-app notification
 └── Email
```

Failure of one channel must not imply failure of the other.

Example:

```text
Email unavailable
        ↓
In-app notification can still exist
```

---

# 67. User Notification Preferences

The baseline project does not require a complex notification preference system.

Email behavior may be enabled by default for defined important events.

A future extension may support:

```text
email notifications on/off
notification type preferences
```

without changing the event model.

---

# 68. Email Privacy

Emails should not expose unnecessary personal or administrative information.

For example, a booking email should not include:

* Password
* Session information
* CSRF token
* Internal database identifiers unless useful
* Internal audit data
* Security credentials

---

# 69. Email HTML Safety

Email templates must safely encode dynamic content.

Potentially user-generated values include:

* Booking note
* Resource description
* Rejection reason
* User name

These must be escaped appropriately for HTML email output.

---

# 70. Email Subject Rules

Subjects should be concise and descriptive.

Examples:

```text
Booking Submitted
Booking Approved
Booking Rejected
Booking Cancelled
```

Subjects should not include sensitive information.

---

# 71. Notification Message Safety

Notification messages must be generated from trusted application data.

Dynamic values must be escaped at the presentation layer.

The system must avoid storing executable HTML in notification messages unless HTML notifications are explicitly supported.

Baseline assumption:

> Notification messages are plain text.

---

# 72. Approval UI

The supervisor approval interface should provide:

* Pending approvals list
* Search/filter
* Booking details
* Approve action
* Reject action
* Rejection reason field
* Loading state
* Success/error feedback

---

# 73. Approval UI Authorization

The UI should only display approval controls to authorized users.

However, hiding the controls is not sufficient.

The backend must independently enforce approval authorization.

---

# 74. Approval AJAX

Approval actions should use AJAX where appropriate.

Example:

```text
POST /api/approvals/{id}/approve
POST /api/approvals/{id}/reject
```

After success, the UI should update:

* Approval status
* Booking status
* Pending count
* Notification state where relevant

without requiring a full page reload where practical.

---

# 75. Approval Double-Submission Protection

The frontend should prevent accidental repeated submissions.

Example:

```text
Approve
   ↓
Disable button
   ↓
Request
   ↓
Success/error
   ↓
Re-enable/update UI
```

However, frontend protection is only a UX measure.

The backend must independently reject duplicate approval attempts.

---

# 76. Notification UI

The application should provide:

* Notification icon/menu
* Unread count
* Notification list
* Read/unread visual state
* Mark as read
* Mark all as read
* Link to relevant booking where appropriate

---

# 77. Notification Navigation

A notification may contain a link/action target, but the target must still enforce authorization.

Example:

```text
Notification
    ↓
"My booking was approved"
    ↓
Booking detail
```

The booking detail endpoint must independently verify access.

---

# 78. Approval History

The system should preserve the approval decision as historical information.

The record should identify:

* Booking
* Approver
* Decision
* Decision time
* Rejection reason if applicable

This supports:

* Auditability
* Reports
* Administrative review

---

# 79. Approval and Audit

Approval decisions are security/business-sensitive events.

At minimum, the system should be able to audit:

```text
approval_created
booking_approved
booking_rejected
```

The exact audit schema is defined elsewhere.

---

# 80. Notification and Audit Independence

Notifications are not audit logs.

A notification may be deleted or marked read without changing the historical audit trail.

Therefore:

```text
Notification ≠ Audit Log
```

They serve different purposes.

---

# 81. Email and Audit Independence

Email delivery is not the authoritative record of a business decision.

The database state and audit record remain authoritative.

For example:

```text
Booking = approved
Email = failed
```

still means the booking is approved.

---

# 82. Approval Data Integrity

The database should enforce:

* Valid booking foreign key.
* Valid approver foreign key.
* Valid approval status.
* Appropriate uniqueness where needed.
* Referential integrity.

The application should enforce:

* Authorization.
* State transition rules.
* Self-approval prevention.
* Rejection reason requirements.

---

# 83. Approval Idempotency

Approval actions should behave safely when repeated.

Example:

```text
First request:
pending → approved

Second request:
approved → ?
```

The second request must not create another approval or produce another successful state transition.

It should return a standardized business/state error.

---

# 84. Rejection Idempotency

Likewise:

```text
pending → rejected
```

followed by another rejection attempt must not create a second valid rejection transition.

---

# 85. Notification Idempotency

The event system should avoid creating duplicate notifications when the same business event is accidentally dispatched twice.

The final implementation may use:

* Event IDs
* Unique event/notification keys
* State checks

if necessary.

The exact mechanism is an implementation decision, but duplicate side effects should be considered.

---

# 86. Email Idempotency

The system should also consider duplicate email delivery if events are retried.

The baseline project does not require a distributed idempotency system, but the event architecture should avoid obvious duplicate sends.

---

# 87. Failure Scenarios

## Scenario A — Booking transaction fails

```text
Booking transaction
      ↓
ROLLBACK
      ↓
No booking event
      ↓
No notification
      ↓
No email
```

---

## Scenario B — Booking succeeds, notification fails

```text
Booking
      ↓
COMMIT
      ↓
Notification fails
      ↓
Booking remains successful
```

---

## Scenario C — Booking succeeds, email fails

```text
Booking
      ↓
COMMIT
      ↓
Email fails
      ↓
Booking remains successful
```

---

## Scenario D — Approval transaction fails

```text
Approval transaction
      ↓
ROLLBACK
      ↓
Booking state unchanged
      ↓
No approval event
```

---

## Scenario E — Approval succeeds, email fails

```text
Approval
      ↓
COMMIT
      ↓
Email fails
      ↓
Booking remains approved
```

---

# 88. Security Requirements

The approval/notification/email system must protect against:

* Unauthorized approval
* Self-approval
* Unauthorized rejection
* Approval IDOR
* Notification IDOR
* Recipient spoofing
* Email address manipulation
* XSS in notification content
* XSS in rejection reasons
* CSRF on state-changing actions
* Privilege escalation
* Duplicate approval
* Concurrent approval race conditions

---

# 89. API Security

Every protected endpoint must enforce:

```text
Authentication
    ↓
RBAC
    ↓
Ownership/scope
    ↓
Policy
    ↓
Operation
```

Examples:

```text
GET /api/notifications
POST /api/notifications/{id}/read
GET /api/approvals
POST /api/approvals/{id}/approve
POST /api/approvals/{id}/reject
```

must not rely on UI restrictions.

---

# 90. Validation Requirements

Approval requests must validate:

### Approve

No additional user input may be required beyond the approval identifier unless the design later adds an approval comment.

### Reject

Validate:

* Approval identifier
* Rejection reason
* Maximum length
* Required/non-empty value

Notification-related inputs must also be validated if any user-controlled values are accepted.

---

# 91. Authorization Requirements

### Approval list

Only authorized supervisors/admins may access it.

### Approval detail

Only actors with authorization for the associated booking may access it.

### Approve

Only authorized actors may execute it.

### Reject

Only authorized actors may execute it.

### Notifications

Only the notification owner may access/update them.

---

# 92. Error Cases

The system should distinguish errors such as:

```text
approval_not_found
approval_not_pending
approval_unauthorized
self_approval_not_allowed
booking_not_found
booking_not_pending
booking_already_cancelled
rejection_reason_required
rejection_reason_too_long
notification_not_found
notification_unauthorized
notification_already_read
email_delivery_failed
```

The final standardized error codes belong to:

`12-error-response-conventions.md`

---

# 93. Testing Requirements

## Approval Tests

Test:

* Approval-required booking creates approval.
* Non-approval booking does not create unnecessary approval.
* Authorized supervisor can approve.
* Unauthorized user cannot approve.
* Authorized supervisor can reject.
* Unauthorized user cannot reject.
* User cannot approve own booking.
* Approval state transitions are valid.
* Invalid transitions fail.
* Duplicate approval attempts fail safely.
* Concurrent approval attempts produce one successful decision.
* Rejection requires a valid reason.

---

## Notification Tests

Test:

* Notification created for correct recipient.
* Notification has correct type.
* Notification starts unread.
* User can read own notification.
* User cannot read another user's notification.
* User can mark own notification as read.
* User cannot modify another user's notification.
* Unread count is correct.
* Mark-all-read affects only current user.

---

## Email Tests

Test:

* Correct recipient.
* Correct subject.
* Correct template.
* Booking-created email.
* Booking-approved email.
* Booking-rejected email.
* Booking-cancelled email.
* Dynamic values safely rendered.
* Email failure does not roll back booking.
* Email failure does not roll back approval.
* SMTP credentials are not exposed.

---

## Event Tests

Test:

* Events are dispatched after commit.
* Events are not dispatched after rollback.
* Notification observer receives correct event.
* Email observer receives correct event.
* Audit observer receives correct event.
* Observer failure does not invalidate successful business state.

---

# 94. Acceptance Criteria

This specification is considered implemented when:

* Approval is created automatically for approval-required bookings.
* Approval creation is atomic with booking creation.
* Only authorized supervisors/admins can approve or reject.
* Users cannot approve their own bookings.
* Approval state transitions are controlled.
* Approval operations are transactional.
* Concurrent approval attempts are handled safely.
* Rejection reasons are validated and stored.
* Cancelled bookings cannot later be approved.
* In-app notifications are generated from successful events.
* Notifications belong to exactly one recipient.
* Users can only access their own notifications.
* Unread/read state works correctly.
* Unread counts work correctly.
* Email notifications are generated from successful events.
* Email recipients are derived server-side.
* Email templates are separate from business services.
* Email failures do not roll back successful business operations.
* Notification failures do not roll back successful business operations.
* Events are dispatched only after commit.
* Approval, notification, email, and audit responsibilities remain separated.
* All relevant API/AJAX endpoints enforce server-side authorization.

---

# 95. Dependencies

This document depends on:

```text
01-functional-requirements.md
02-users-roles-rbac.md
03-resources-time-slots-booking.md
```

It is required by:

```text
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

The recommended implementation order is:

```text
Booking domain
      ↓
Policy / approval requirement evaluation
      ↓
Approval model/repository
      ↓
Approval policy
      ↓
Approval service
      ↓
Approval API
      ↓
Approval UI/AJAX
      ↓
Event interface
      ↓
Event dispatcher
      ↓
Booking events
      ↓
Approval events
      ↓
Notification repository/service
      ↓
Notification observer
      ↓
Notification API/UI
      ↓
Mailer service
      ↓
Email templates
      ↓
Email observer
      ↓
Audit observer
```

The event infrastructure should exist before implementing the final notification/email integrations.

---

# 97. Final Architecture

The baseline architecture is:

```text
                    ┌──────────────────┐
                    │ Booking Service  │
                    └────────┬─────────┘
                             │
                             ▼
                       PostgreSQL
                             │
                          COMMIT
                             │
                             ▼
                    ┌──────────────────┐
                    │ Event Dispatcher  │
                    └────────┬─────────┘
                             │
             ┌───────────────┼───────────────┐
             ▼               ▼               ▼
      ┌────────────┐  ┌────────────┐  ┌────────────┐
      │Notification│  │   Email    │  │   Audit    │
      │  Observer  │  │  Observer  │  │  Observer  │
      └─────┬──────┘  └──────┬─────┘  └──────┬─────┘
            │                │               │
            ▼                ▼               ▼
      Notification       Mailer          Audit Service
       Service           Service
            │                │
            ▼                ▼
       PostgreSQL       SMTP/Mail
```

---

# 98. Core Invariants

The following invariants are frozen:

### Approval

```text
approval_required = true
        ↓
booking + approval created atomically
```

### Approval authorization

```text
only authorized actor
        ↓
can approve/reject
```

### Self-approval

```text
booking owner
        ≠
approver
```

### Approval transition

```text
pending → approved
pending → rejected
```

### Booking cancellation

```text
cancelled booking
        ↓
cannot later be approved
```

### Notification ownership

```text
notification.user_id
        =
authorized recipient
```

### Email recipient

```text
recipient
        ↓
derived from trusted server-side user data
```

### Side effects

```text
database COMMIT
        ↓
event
        ↓
notification/email/audit
```

### Failure isolation

```text
notification/email failure
        ≠
booking/approval rollback
```

---

# 99. Baseline Decision Summary

| Decision               | Baseline                               |
| ---------------------- | -------------------------------------- |
| Approval model         | Separate approval entity               |
| Approval states        | pending / approved / rejected          |
| Approval creation      | Atomic with approval-required booking  |
| Approval authorization | Supervisor/Admin                       |
| Self-approval          | Prohibited                             |
| Approval transition    | Pending → Approved/Rejected            |
| Approval concurrency   | Transaction + locking/state validation |
| Rejection reason       | Required                               |
| Pending booking        | Reserves requested slot                |
| Notifications          | In-app                                 |
| Notification ownership | Recipient user                         |
| Notification states    | Read / unread                          |
| Notification creation  | Event observer                         |
| Email                  | Separate side-effect channel           |
| Mailer                 | Dedicated service                      |
| Email templates        | Separate templates                     |
| Email recipients       | Server-derived                         |
| Email failure          | Must not rollback business transaction |
| Notification failure   | Must not rollback business transaction |
| Events                 | Domain/application events              |
| Event dispatch         | After commit                           |
| Observers              | Notification / Email / Audit           |
| Audit                  | Independent from notification/email    |
| API/AJAX               | Same backend business rules            |
| Security               | Auth + RBAC + scope + policy + CSRF    |
| Approval               | Workflow, not generic CRUD             |

---

# 100. Specification Freeze

Any implementation of approval, notification, or email functionality must conform to this document.

If later requirements change:

* Approval states
* Approval scope
* Self-approval rules
* Rejection requirements
* Notification types
* Email events
* Event timing
* Failure handling
* Approval concurrency

the affected specification documents must be updated before implementation changes are made.

The core rule remains:

```text
Business transaction succeeds
        ↓
Commit
        ↓
Event
        ↓
Independent side effects
```

This keeps booking/approval state authoritative while allowing notification, email, and audit functionality to evolve independently.
