# 07 — Entity Relationship Diagram (ERD)

## 1. Purpose

This document defines the Entity Relationship Diagram (ERD) for the Campus Service Booking System.

The ERD represents:

* Core database entities
* Primary keys
* Foreign keys
* One-to-one relationships
* One-to-many relationships
* Many-to-many relationships
* Relationship ownership
* Cardinality
* Referential integrity
* Historical-data considerations

The ERD must remain synchronized with:

```text
06-database-specification.md
08-application-architecture.md
09-component-contracts.md
```

The actual PostgreSQL schema is authoritative during implementation.

---

# 2. ERD Design Principles

The ERD follows these principles:

1. Core business entities are modeled as separate relational entities.
2. Many-to-many relationships use explicit junction tables.
3. Foreign keys are used for relational integrity.
4. Historical business records are preserved.
5. Master data is separated from transactional data.
6. Workflow state is stored explicitly.
7. Notifications and audit logs are separate from core business entities.
8. Policies are separated from resources and bookings.
9. Database relationships must not contain unnecessary duplication.
10. Application business rules remain in the Service/Policy layers.

---

# 3. Entity Overview

The baseline schema contains the following entities:

```text id="jtk3mp"
1.  users
2.  roles
3.  user_roles
4.  resource_types
5.  locations
6.  resources
7.  time_slots
8.  policies
9.  policy_rules
10. bookings
11. booking_approvals
12. notifications
13. audit_logs
14. system_settings
```

Target schema size remains approximately 15 tables, with additional tables permitted only when a concrete requirement justifies them.

---

# 4. High-Level ERD

The primary relationship structure is:

```text id="z8nqsa"
┌──────────────┐
│    users     │
└──────┬───────┘
       │
       ├───────────────┐
       │               │
       │               ▼
       │        ┌──────────────┐
       │        │  user_roles  │
       │        └──────┬───────┘
       │               │
       │               ▼
       │        ┌──────────────┐
       │        │    roles     │
       │        └──────────────┘
       │
       ├──────────────────────────────┐
       │                              │
       ▼                              ▼
┌──────────────┐              ┌────────────────────┐
│   bookings   │              │   notifications    │
└──────┬───────┘              └────────────────────┘
       │
       ├─────────────────────┐
       │                     │
       ▼                     ▼
┌──────────────┐      ┌────────────────────┐
│  approvals   │      │     resources      │
└──────────────┘      └─────────┬──────────┘
                                │
                 ┌──────────────┴──────────────┐
                 ▼                             ▼
        ┌────────────────┐            ┌────────────────┐
        │ resource_types │            │   locations    │
        └────────────────┘            └────────────────┘

bookings ──────────────── time_slots

policies ──────────────── policy_rules

users ─────────────────── audit_logs

system_settings
```

---

# 5. Mermaid ERD

The following Mermaid diagram represents the baseline relational structure.

```mermaid
erDiagram

    USERS {
        BIGINT id PK
        VARCHAR student_code UK
        VARCHAR full_name
        VARCHAR email UK
        VARCHAR password_hash
        BOOLEAN is_active
        TIMESTAMPTZ created_at
        TIMESTAMPTZ updated_at
    }

    ROLES {
        BIGINT id PK
        VARCHAR name UK
        VARCHAR display_name
        TIMESTAMPTZ created_at
    }

    USER_ROLES {
        BIGINT user_id PK, FK
        BIGINT role_id PK, FK
        TIMESTAMPTZ created_at
    }

    RESOURCE_TYPES {
        BIGINT id PK
        VARCHAR name UK
        TEXT description
        BOOLEAN is_active
        TIMESTAMPTZ created_at
        TIMESTAMPTZ updated_at
    }

    LOCATIONS {
        BIGINT id PK
        VARCHAR name
        VARCHAR building
        VARCHAR floor
        VARCHAR room_code
        TEXT description
        BOOLEAN is_active
        TIMESTAMPTZ created_at
        TIMESTAMPTZ updated_at
    }

    RESOURCES {
        BIGINT id PK
        BIGINT resource_type_id FK
        BIGINT location_id FK
        VARCHAR name
        VARCHAR code UK
        TEXT description
        INTEGER capacity
        VARCHAR status
        BOOLEAN requires_approval
        TIMESTAMPTZ created_at
        TIMESTAMPTZ updated_at
    }

    TIME_SLOTS {
        BIGINT id PK
        VARCHAR name
        TIME start_time
        TIME end_time
        BOOLEAN is_peak
        BOOLEAN is_active
        TIMESTAMPTZ created_at
        TIMESTAMPTZ updated_at
    }

    POLICIES {
        BIGINT id PK
        VARCHAR name
        VARCHAR code UK
        TEXT description
        BOOLEAN is_active
        TIMESTAMPTZ created_at
        TIMESTAMPTZ updated_at
    }

    POLICY_RULES {
        BIGINT id PK
        BIGINT policy_id FK
        VARCHAR rule_key
        TEXT rule_value
        TEXT description
        BOOLEAN is_active
        TIMESTAMPTZ created_at
        TIMESTAMPTZ updated_at
    }

    BOOKINGS {
        BIGINT id PK
        BIGINT user_id FK
        BIGINT resource_id FK
        BIGINT time_slot_id FK
        DATE booking_date
        VARCHAR status
        VARCHAR purpose
        TEXT notes
        TIMESTAMPTZ created_at
        TIMESTAMPTZ updated_at
        TIMESTAMPTZ cancelled_at
    }

    BOOKING_APPROVALS {
        BIGINT id PK
        BIGINT booking_id FK
        BIGINT approver_id FK
        VARCHAR status
        TEXT rejection_reason
        TIMESTAMPTZ created_at
        TIMESTAMPTZ decided_at
        TIMESTAMPTZ updated_at
    }

    NOTIFICATIONS {
        BIGINT id PK
        BIGINT user_id FK
        VARCHAR type
        VARCHAR title
        TEXT message
        BOOLEAN is_read
        TIMESTAMPTZ created_at
    }

    AUDIT_LOGS {
        BIGINT id PK
        BIGINT user_id FK
        VARCHAR action
        VARCHAR entity_type
        BIGINT entity_id
        JSONB details
        TIMESTAMPTZ created_at
    }

    SYSTEM_SETTINGS {
        BIGINT id PK
        VARCHAR setting_key UK
        TEXT setting_value
        TEXT description
        BOOLEAN is_active
        TIMESTAMPTZ created_at
        TIMESTAMPTZ updated_at
    }

    USERS ||--o{ USER_ROLES : "has"
    ROLES ||--o{ USER_ROLES : "assigned through"

    RESOURCE_TYPES ||--o{ RESOURCES : "categorizes"
    LOCATIONS ||--o{ RESOURCES : "contains"

    USERS ||--o{ BOOKINGS : "creates"
    RESOURCES ||--o{ BOOKINGS : "is booked"
    TIME_SLOTS ||--o{ BOOKINGS : "uses"

    POLICIES ||--o{ POLICY_RULES : "contains"

    BOOKINGS ||--o| BOOKING_APPROVALS : "may require"
    USERS ||--o{ BOOKING_APPROVALS : "decides"

    USERS ||--o{ NOTIFICATIONS : "receives"
    USERS ||--o{ AUDIT_LOGS : "performs"
```

---

# 6. Entity Classification

The entities can be grouped into four categories.

## 6.1 Identity and Authorization

```text
users
roles
user_roles
```

## 6.2 Resource Configuration

```text
resource_types
locations
resources
time_slots
```

## 6.3 Business Rules and Transactions

```text
policies
policy_rules
bookings
booking_approvals
```

## 6.4 Supporting System Data

```text
notifications
audit_logs
system_settings
```

---

# 7. Users → Roles

Relationship:

```text id="l3b7as"
users
    1
    │
    │
    N
user_roles
    N
    │
    │
    1
roles
```

This is a many-to-many relationship.

A user may have multiple roles.

A role may be assigned to multiple users.

The `user_roles` table resolves the many-to-many relationship.

---

# 8. user_roles

`user_roles` is a junction table.

Its primary key is:

```text id="j3x6bs"
(user_id, role_id)
```

Therefore, the same role cannot be assigned to the same user more than once.

Relationship:

```text id="k0js4x"
users.id
    ↓
user_roles.user_id

roles.id
    ↓
user_roles.role_id
```

---

# 9. Users → Bookings

Relationship:

```text id="9h0pmb"
users 1 ───── N bookings
```

Meaning:

* One user may create many bookings.
* Every booking has exactly one owner.

Foreign key:

```text id="w8t6op"
bookings.user_id → users.id
```

This relationship is fundamental to booking ownership and IDOR protection.

---

# 10. Resource Types → Resources

Relationship:

```text id="1d6gg8"
resource_types 1 ───── N resources
```

Meaning:

* One resource type can contain many resources.
* Every resource belongs to one resource type.

Foreign key:

```text id="7zz1k3"
resources.resource_type_id
    → resource_types.id
```

Examples:

```text
Study Room
    ├── Room A
    ├── Room B
    └── Room C
```

---

# 11. Locations → Resources

Relationship:

```text id="v3b7ad"
locations 1 ───── N resources
```

Meaning:

* One location may contain multiple resources.
* Each resource belongs to one location.

Foreign key:

```text id="r8s3x0"
resources.location_id
    → locations.id
```

This avoids duplicating building/location information in every booking.

---

# 12. Resources → Bookings

Relationship:

```text id="f5ndj8"
resources 1 ───── N bookings
```

Meaning:

* A resource may have many bookings over time.
* Each booking refers to one resource.

Foreign key:

```text id="7h2jxp"
bookings.resource_id
    → resources.id
```

The relationship does not mean simultaneous bookings are allowed.

The booking uniqueness and availability rules prevent overlapping active bookings for the same resource/time slot.

---

# 13. Time Slots → Bookings

Relationship:

```text id="9tgn2c"
time_slots 1 ───── N bookings
```

Meaning:

* One reusable time slot can be used by many bookings on different dates/resources.
* Every booking uses one time slot.

Foreign key:

```text id="6f2e83"
bookings.time_slot_id
    → time_slots.id
```

Example:

```text
Time Slot:
09:00–10:00

        ↓

Room A — 2026-10-01
Room B — 2026-10-01
Room A — 2026-10-02
```

The resource/date/time-slot combination determines booking conflict.

---

# 14. Booking Uniqueness Relationship

The central booking conflict key is:

```text id="1fdbyn"
resource_id
+
booking_date
+
time_slot_id
```

Conceptually:

```text
Resource
    +
Date
    +
Time Slot
    ↓
One active booking maximum
```

The database should implement a partial unique index for active statuses:

```text id="6p6xjv"
(resource_id, booking_date, time_slot_id)
WHERE status IN ('pending', 'confirmed')
```

This protects against active double booking.

---

# 15. Policies → Policy Rules

Relationship:

```text id="8rvlzq"
policies 1 ───── N policy_rules
```

One policy may contain multiple configurable rules.

Example:

```text
Policy:
Peak Hour Booking Limit

    ↓

Rule:
max_bookings_per_week = 2
```

Foreign key:

```text id="l3q9qk"
policy_rules.policy_id
    → policies.id
```

---

# 16. Bookings → Booking Approvals

Relationship:

```text id="db2zmi"
bookings 1 ───── 0..1 booking_approvals
```

This is an optional one-to-one relationship.

A booking may not require approval.

Therefore:

```text
Booking
    ↓
No approval required
```

or:

```text
Booking
    ↓
One approval record
```

Baseline constraint:

```text id="y3z8vn"
UNIQUE(booking_id)
```

This prevents multiple approval records for one booking under the single-stage approval model.

---

# 17. Approval Requirement

The ERD intentionally does not create a direct:

```text
booking → policy
```

foreign key.

The reason is that approval requirements are evaluated by the Policy layer.

The final decision may depend on:

* Resource
* Resource type
* User
* Role
* Policy configuration
* Other business rules

Therefore:

```text id="0sk0mz"
Booking
   ↓
PolicyEngine
   ↓
Approval required?
   ├── No → confirmed
   └── Yes → pending + approval record
```

This keeps dynamic business logic out of the relational structure.

---

# 18. Users → Booking Approvals

Relationship:

```text id="8o6s0a"
users 1 ───── N booking_approvals
```

The relationship uses:

```text id="u6k2g4"
booking_approvals.approver_id
    → users.id
```

A user may approve multiple bookings.

However, authorization rules determine whether that user is allowed to approve a particular booking.

The FK alone does not grant approval authority.

---

# 19. Self-Approval Rule

The database contains:

```text id="0c5f9p"
bookings.user_id
booking_approvals.approver_id
```

The business rule is:

```text id="k8b9la"
booking owner != approver
```

This should primarily be enforced by the Service/Policy layer.

The system must not rely on the database FK structure alone to enforce this rule.

---

# 20. Users → Notifications

Relationship:

```text id="4pn5rs"
users 1 ───── N notifications
```

One user may receive many notifications.

Every notification belongs to exactly one user.

Foreign key:

```text id="8gy4ut"
notifications.user_id
    → users.id
```

This relationship supports:

* User notification inbox
* Unread count
* Read/unread state
* Notification history

---

# 21. Users → Audit Logs

Relationship:

```text id="s5zv1e"
users 1 ───── N audit_logs
```

A user may perform many auditable actions.

An audit record may optionally have no user if it represents a system-generated action.

Therefore:

```text id="5sv9hj"
audit_logs.user_id
```

may be nullable.

---

# 22. Audit Logs → Business Entities

`audit_logs` contains:

```text id="y7sh12"
entity_type
entity_id
```

This provides a flexible reference to the affected entity.

Example:

```text
entity_type = "booking"
entity_id   = 123
```

This is intentionally not implemented as a normal foreign key because audit logs may reference multiple entity types.

The application must validate these values when creating audit records.

This is the one controlled polymorphic-reference pattern in the baseline design.

---

# 23. System Settings

`system_settings` is intentionally independent from the core transactional relationships.

It provides configuration such as:

```text
max_export_rows
peak_booking_limit
```

It should not contain foreign keys to business entities unless a future requirement explicitly requires scoped configuration.

---

# 24. Relationship Cardinality Summary

| Relationship               | Cardinality | FK                              |
| -------------------------- | ----------- | ------------------------------- |
| Users → User Roles         | 1:N         | `user_roles.user_id`            |
| Roles → User Roles         | 1:N         | `user_roles.role_id`            |
| Users ↔ Roles              | N:M         | Through `user_roles`            |
| Resource Types → Resources | 1:N         | `resources.resource_type_id`    |
| Locations → Resources      | 1:N         | `resources.location_id`         |
| Users → Bookings           | 1:N         | `bookings.user_id`              |
| Resources → Bookings       | 1:N         | `bookings.resource_id`          |
| Time Slots → Bookings      | 1:N         | `bookings.time_slot_id`         |
| Policies → Policy Rules    | 1:N         | `policy_rules.policy_id`        |
| Bookings → Approvals       | 1:0..1      | `booking_approvals.booking_id`  |
| Users → Approvals          | 1:N         | `booking_approvals.approver_id` |
| Users → Notifications      | 1:N         | `notifications.user_id`         |
| Users → Audit Logs         | 1:N         | `audit_logs.user_id`            |

---

# 25. Master Data vs Transactional Data

The ERD separates master/configuration data from transactional data.

## Master / Configuration

```text id="zkgz44"
resource_types
locations
resources
time_slots
policies
policy_rules
system_settings
roles
```

## Transactional

```text id="2etb7x"
bookings
booking_approvals
notifications
audit_logs
```

## Identity

```text id="k85d83"
users
user_roles
```

This separation improves maintainability and reporting.

---

# 26. Historical Data Flow

The main historical relationship is:

```text id="y6g5t3"
User
  ↓
Booking
  ↓
Resource
  ↓
Resource Type
  ↓
Location

Booking
  ↓
Approval
  ↓
Approver
```

This allows administrators to understand historical bookings even after resources or users are deactivated.

Therefore, physical deletion of referenced master records should normally be avoided.

---

# 27. Delete Behavior

## 27.1 User

Prefer deactivation:

```text
users.is_active = false
```

rather than physical deletion.

Historical bookings and audit records remain intact.

## 27.2 Resource

Prefer:

```text
resources.status = inactive
```

or:

```text
resources.status = maintenance
```

rather than deleting a resource with booking history.

## 27.3 Resource Type

Prefer deactivation if resources reference it.

## 27.4 Location

Prefer deactivation if resources reference it.

## 27.5 Time Slot

Avoid deleting time slots referenced by historical bookings.

## 27.6 Booking

Normal workflows should not physically delete bookings.

Use:

```text
cancelled
```

when a reservation is cancelled.

## 27.7 Approval

Approval records should remain for historical accountability.

## 27.8 Notification

Notifications may be deleted according to a future retention policy.

## 27.9 Audit Log

Audit logs should normally be retained.

---

# 28. Referential Integrity

Every normal foreign key must reference an existing parent record.

Examples:

```text id="6cxg5s"
bookings.user_id
    → existing users.id
```

```text id="6r2fdb"
bookings.resource_id
    → existing resources.id
```

```text id="a8dfcs"
resources.location_id
    → existing locations.id
```

PostgreSQL foreign keys must be used rather than relying exclusively on application checks.

---

# 29. Cascade Policy

Cascade behavior must be conservative for historical business entities.

Recommended:

```text id="j0e1gt"
users → user_roles
    ON DELETE CASCADE
```

Potentially:

```text id="6w1w47"
policies → policy_rules
    ON DELETE CASCADE
```

where deleting a policy is explicitly allowed.

For transactional relationships:

```text id="4t5nh0"
users → bookings
resources → bookings
time_slots → bookings
bookings → booking_approvals
```

should normally use restrictive behavior rather than cascading deletion.

This prevents accidental destruction of historical records.

---

# 30. Booking Lifecycle in the ERD

The ERD supports the following lifecycle:

```text id="t7sjap"
User
 ↓
Booking
 ↓
Policy Evaluation
 ↓
┌──────────────────────┐
│ Approval Required?   │
└──────────────────────┘
       │
   ┌───┴────┐
   │        │
  No       Yes
   │        │
   ▼        ▼
confirmed  pending
            │
            ▼
      booking_approvals
          │       │
          ▼       ▼
       approved  rejected
          │
          ▼
      confirmed
```

Cancellation:

```text id="6bxh2k"
confirmed
    ↓
cancelled
```

A cancelled booking must not later become approved.

---

# 31. Booking Availability in the ERD

Availability depends on:

```text id="h3wd0n"
resources
+
time_slots
+
booking_date
+
active bookings
```

Conceptually:

```text
Resource
    │
    └── Booking
          │
          ├── booking_date
          └── time_slot
```

The database unique index and Service-level transaction logic work together to prevent active conflicts.

---

# 32. Notification Event Relationship

Notifications are not directly foreign-keyed to booking events.

Instead:

```text id="n2z6v0"
Booking Service
      ↓
Commit
      ↓
Booking Event
      ↓
Notification Observer
      ↓
notifications
```

This prevents notification logic from becoming tightly coupled to the booking table.

---

# 33. Audit Event Relationship

Audit logs follow the same event-driven model:

```text id="7y1a4b"
Business Service
      ↓
Commit
      ↓
Event
      ↓
Audit Observer
      ↓
audit_logs
```

This allows multiple business events to be audited consistently.

---

# 34. ERD and Application Architecture

The ERD maps naturally to the application layers.

```text id="5n4rj1"
Controller
    ↓
Service
    ↓
Repository
    ↓
Entity / Row Mapping
    ↓
PostgreSQL
```

Example:

```text id="5o9a6p"
BookingController
      ↓
BookingService
      ↓
BookingRepository
      ↓
bookings
```

Approval:

```text id="c0q6br"
BookingApprovalController
      ↓
BookingApprovalService
      ↓
BookingApprovalRepository
      ↓
booking_approvals
```

Reporting:

```text id="q6ly4u"
ReportController
      ↓
ReportService
      ↓
ReportRepository
      ↓
Multiple related tables
```

---

# 35. ERD and Repository Boundaries

Each major entity should have a clear persistence boundary.

Examples:

```text id="p6p8u0"
UserRepository
RoleRepository
ResourceTypeRepository
LocationRepository
ResourceRepository
TimeSlotRepository
PolicyRepository
PolicyRuleRepository
BookingRepository
BookingApprovalRepository
NotificationRepository
AuditLogRepository
SystemSettingRepository
```

Reporting may additionally use:

```text id="y1y5q5"
BookingReportRepository
ResourceReportRepository
ApprovalReportRepository
UserActivityReportRepository
```

The exact repository interfaces will be frozen in:

```text id="v9h4r6"
09-component-contracts.md
```

---

# 36. ERD and RBAC

The ERD stores role membership through:

```text id="z5g9ms"
users
    ↓
user_roles
    ↓
roles
```

Authorization is then performed by:

```text id="x8xq8k"
RBAC Middleware
+
Policies
```

The ERD does not attempt to model every permission as a database relationship.

This keeps the baseline schema simple.

---

# 37. ERD and Policy Engine

Policies are represented as:

```text id="j0n0yw"
policies
    ↓
policy_rules
```

Resources and users are not directly connected to individual policy rules in the baseline schema.

The Policy Engine evaluates relevant context:

```text id="8o3s87"
User
Resource
Resource Type
Time Slot
Booking Date
Existing Bookings
Policy Configuration
```

and returns a decision.

This prevents the ERD from becoming overly complex for dynamic rules.

---

# 38. ERD and Reporting

The ERD supports report joins such as:

```text id="3m6f7x"
bookings
    ↓
users
    ↓
resources
    ├── resource_types
    └── locations
    ↓
time_slots
```

Approval reporting:

```text id="k5z9a8"
booking_approvals
    ↓
bookings
    ↓
users
resources
time_slots
```

Resource utilization:

```text id="h6i3r5"
resources
    ↓
bookings
    ↓
time_slots
```

This supports the reports defined in:

```text id="v2y5s4"
05-reports-exports.md
```

---

# 39. Required Database Constraints Reflected by ERD

The final database must implement at least:

```text id="9r9m2d"
PK constraints
FK constraints
UNIQUE constraints
NOT NULL constraints
CHECK constraints
booking uniqueness protection
```

Important examples:

```text id="8p4g9c"
users.email UNIQUE

roles.name UNIQUE

user_roles(user_id, role_id) PRIMARY KEY

resources.code UNIQUE

policies.code UNIQUE

policy_rules(policy_id, rule_key) UNIQUE

booking_approvals.booking_id UNIQUE

system_settings.setting_key UNIQUE
```

---

# 40. ERD Validation Checklist

Before implementation is considered complete, verify:

* [ ] Every entity has a primary key.
* [ ] Every foreign key points to an existing primary/unique key.
* [ ] Every many-to-many relationship uses a junction table.
* [ ] Booking ownership is represented.
* [ ] Resource ownership/association is represented.
* [ ] Resource type relationship exists.
* [ ] Location relationship exists.
* [ ] Time slot relationship exists.
* [ ] Approval relationship exists.
* [ ] Approver relationship exists.
* [ ] Notification ownership exists.
* [ ] Audit actor relationship exists.
* [ ] Policy/rule relationship exists.
* [ ] System settings remain independent.
* [ ] Historical relationships are preserved.
* [ ] Cascade behavior is safe.
* [ ] Double-booking protection is represented.
* [ ] The ERD matches the database specification.
* [ ] The ERD matches the implemented SQL schema.

---

# 41. Final Relationship Map

The complete baseline relationship graph is:

```text id="a2s6p3"
                         ┌──────────────┐
                         │    roles     │
                         └──────┬───────┘
                                │
                                │ 1:N
                                ▼
┌──────────────┐         ┌──────────────┐
│    users     │────────▶│  user_roles  │
└──────┬───────┘         └──────────────┘
       │
       │ 1:N
       ├──────────────────────────────┐
       │                              │
       ▼                              ▼
┌──────────────┐              ┌────────────────┐
│   bookings   │              │ notifications  │
└──────┬───────┘              └────────────────┘
       │
       │ 0:1
       ▼
┌────────────────────┐
│ booking_approvals  │
└─────────┬──────────┘
          │
          │ N:1
          ▼
       ┌───────┐
       │ users │
       └───────┘


┌─────────────────┐
│ resource_types  │
└────────┬────────┘
         │ 1:N
         ▼
┌─────────────────┐       ┌──────────────┐
│    resources    │──────▶│  locations   │
└────────┬────────┘  N:1  └──────────────┘
         │
         │ 1:N
         ▼
┌─────────────────┐
│    bookings     │
└────────┬────────┘
         │
         │ N:1
         ▼
┌─────────────────┐
│   time_slots    │
└─────────────────┘


┌──────────────┐
│   policies   │
└──────┬───────┘
       │ 1:N
       ▼
┌─────────────────┐
│  policy_rules   │
└─────────────────┘


┌──────────────┐
│    users     │
└──────┬───────┘
       │ 1:N
       ▼
┌──────────────┐
│  audit_logs  │
└──────────────┘


┌──────────────────┐
│ system_settings  │
└──────────────────┘
```

---

# 42. Specification Freeze

The following ERD decisions are frozen unless explicitly changed:

1. Users and roles use a many-to-many relationship through `user_roles`.
2. Users own bookings.
3. Resource types contain resources.
4. Locations contain resources.
5. Resources are referenced by bookings.
6. Time slots are referenced by bookings.
7. Policies contain policy rules.
8. Bookings may have zero or one approval record under the baseline single-stage approval model.
9. Users may act as approvers.
10. Notifications belong to users.
11. Audit logs may reference users as actors.
12. Audit logs use a controlled `entity_type/entity_id` reference because they can represent multiple entity types.
13. System settings remain independent configuration data.
14. Active booking uniqueness is based on resource + date + time slot.
15. Historical business data should normally be preserved rather than physically deleted.
16. Dynamic business rules are evaluated by the Policy layer rather than encoded as complex ERD relationships.
17. RBAC is persisted through roles and user-role assignments but enforced by application authorization layers.
18. Notifications and audit records are created through post-commit event processing.
19. The ERD must remain synchronized with the actual PostgreSQL schema.
20. Any future schema change must update both the database specification and ERD.

This ERD is the structural database contract for the Campus Service Booking System.
