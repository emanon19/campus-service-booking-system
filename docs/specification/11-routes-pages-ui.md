# 11 — Routes, Pages & UI Specification

## 1. Purpose

This document defines the application's:

* HTTP route structure
* API route structure
* page/view structure
* navigation structure
* role-based page access
* page responsibilities
* shared UI components
* AJAX interaction expectations
* responsive UI requirements
* loading, empty, error, and success states
* frontend/backend responsibility boundaries

This specification is intended to freeze the route and page structure before implementation.

---

# 2. UI Architecture

The application uses a server-rendered HTML page structure enhanced with JavaScript/jQuery and AJAX.

The high-level flow is:

```text
Browser
   │
   ├── Page Request
   │      ↓
   │   Router
   │      ↓
   │   Middleware
   │      ↓
   │   Controller
   │      ↓
   │   View
   │
   └── AJAX Request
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
       Repository
          ↓
       PostgreSQL
```

The frontend must not contain authoritative business rules.

Client-side JavaScript is responsible for:

* UI interaction
* form handling
* AJAX requests
* displaying validation errors
* loading states
* updating tables/cards
* opening and closing modals
* filtering and pagination
* displaying notifications
* basic client-side validation for UX

The backend remains authoritative for:

* authentication
* authorization
* RBAC
* validation
* booking policies
* availability
* conflicts
* approval requirements
* booking state transitions
* data integrity
* security

---

# 3. Route Categories

Routes are divided into four categories:

```text
1. Public routes
2. Authenticated page routes
3. Administrative/supervisor page routes
4. API routes
```

Conceptually:

```text
/
├── public pages
├── auth pages
├── user pages
├── supervisor pages
├── admin pages
└── /api
    ├── auth
    ├── resources
    ├── bookings
    ├── approvals
    ├── notifications
    ├── dashboards
    ├── reports
    ├── exports
    └── administration
```

---

# 4. Base URL

The application is designed to run from the configured application base URL.

Example:

```text
http://localhost/campus-booking/public
```

The application must not hard-code this value.

URLs must be generated through a centralized URL/configuration helper.

Example conceptual usage:

```php
url('/dashboard');
url('/api/resources');
```

Frontend JavaScript should receive the application base URL through configuration or generated URLs rather than manually reconstructing it.

---

# 5. Public Routes

Public routes do not require authentication.

## 5.1 Landing Page

```text
GET /
```

Purpose:

* introduce the system
* explain the booking system briefly
* provide login entry point
* optionally provide public resource information

The landing page must not expose private user information.

---

## 5.2 Login

```text
GET /login
```

Purpose:

* display login form

Form fields:

```text
email
password
```

The form submits through AJAX to:

```text
POST /api/auth/login
```

On successful authentication:

```text
→ redirect to dashboard
```

On failure:

```text
→ display authentication error
```

---

# 6. Authentication Routes

## 6.1 Logout

Page behavior:

```text
POST /api/auth/logout
```

Logout is a state-changing operation and requires CSRF protection.

After successful logout:

```text
→ redirect to /login
```

---

## 6.2 Current User

```text
GET /api/auth/me
```

Returns:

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

The frontend may use this information to initialize:

* current user display
* role-aware navigation
* notification UI
* CSRF token
* page-level UI permissions

Server-side authorization remains mandatory even if the frontend hides UI elements.

---

# 7. Authenticated Page Routes

Authenticated pages require:

```text
AuthMiddleware
```

Additional role restrictions are applied where required.

---

# 8. User Dashboard

```text
GET /dashboard
```

Accessible by:

```text
user
supervisor
admin
```

The dashboard content is role-aware.

Normal user dashboard should show:

* welcome information
* upcoming bookings
* booking summary
* pending bookings
* recent notifications
* quick booking action
* quick access to resources
* booking history shortcut

Supervisor dashboard should additionally show:

* pending approvals
* approval summary
* resource usage information
* operational statistics

Admin dashboard should additionally show:

* system-wide statistics
* user statistics
* resource statistics
* booking statistics
* approval statistics
* administrative shortcuts

Dashboard data should be loaded through dedicated dashboard services/APIs rather than duplicated business logic inside controllers.

---

# 9. Resource Pages

## 9.1 Resource List

```text
GET /resources
```

Accessible to authenticated users.

Purpose:

* browse available resources
* search resources
* filter resources
* inspect availability
* start a booking

UI should support:

```text
Search
Resource type
Location
Capacity
Status
```

Only resources appropriate for the current user should be displayed.

---

## 9.2 Resource Detail

```text
GET /resources/{id}
```

Purpose:

* show resource information
* show location
* show resource type
* show capacity
* show availability
* show booking action

The page must verify authorization and resource existence.

---

## 9.3 Resource Availability

Availability data is retrieved through:

```text
GET /api/resources/{id}/availability?date=YYYY-MM-DD
```

The UI should display time slots as:

```text
Available
Unavailable
Selected
Pending
```

The exact visual representation may be finalized during Phase 24.

---

# 10. Booking Pages

## 10.1 Create Booking

```text
GET /bookings/create
```

Purpose:

* provide booking form

The form should contain:

```text
Resource
Date
Time slot
Purpose
Notes
```

The frontend must not allow the user to select arbitrary user IDs or booking statuses.

Booking submission:

```text
POST /api/bookings
```

---

## 10.2 My Bookings

```text
GET /bookings
```

Purpose:

* display bookings belonging to the authenticated user

Default information:

```text
Resource
Date
Time
Status
Purpose
Created at
Actions
```

Possible actions:

```text
View
Cancel
```

Actions must depend on the server-provided booking state.

---

## 10.3 Booking Detail

```text
GET /bookings/{id}
```

Purpose:

* display complete booking information
* display current status
* display approval information when applicable
* display cancellation information when applicable

The page must enforce ownership or administrative authorization.

This prevents IDOR vulnerabilities.

---

## 10.4 Cancel Booking

Cancellation is a workflow action.

The UI does not directly modify the booking status.

It calls:

```text
POST /api/bookings/{id}/cancel
```

The backend decides whether cancellation is allowed.

After success:

```text
→ update booking status
→ display success message
→ refresh booking information
```

---

# 11. Approval Pages

Approval functionality is available to authorized:

```text
supervisor
admin
```

---

## 11.1 Approval List

```text
GET /approvals
```

Purpose:

* display bookings requiring approval

Columns:

```text
Booking
Requester
Resource
Date
Time
Purpose
Status
Created at
Actions
```

Filtering may include:

```text
Status
Resource
Date
Requester
```

---

## 11.2 Approval Detail

```text
GET /approvals/{id}
```

Purpose:

* show booking details
* show requester
* show resource
* show date/time
* show purpose
* show approval status
* show rejection reason when applicable

---

## 11.3 Approve

No dedicated page is required.

The approval UI sends:

```text
POST /api/approvals/{id}/approve
```

The current authenticated user is the approver.

The frontend must never send:

```text
approver_id
```

---

## 11.4 Reject

The UI should open a rejection modal.

The modal contains:

```text
Rejection reason
Confirm rejection
Cancel
```

Request:

```text
POST /api/approvals/{id}/reject
```

The rejection reason is validated server-side.

---

# 12. Notification Pages

## 12.1 Notification List

```text
GET /notifications
```

Purpose:

* display current user's notifications

The page must only expose notifications belonging to the authenticated user.

UI states:

```text
Unread
Read
```

---

## 12.2 Notification Actions

Mark one notification:

```text
POST /api/notifications/{id}/read
```

Mark all:

```text
POST /api/notifications/read-all
```

Unread count:

```text
GET /api/notifications/unread-count
```

The notification bell/dropdown may use the unread-count API.

---

# 13. Profile Page

```text
GET /profile
```

Purpose:

* display current user information
* allow permitted profile updates

The exact editable fields are controlled by the user-management specification.

Sensitive fields must never be exposed unnecessarily.

---

# 14. Supervisor Pages

Supervisor functionality extends normal user functionality.

Supervisor pages:

```text
GET /supervisor/dashboard
GET /approvals
GET /approvals/{id}
```

Additional operational pages may include:

```text
GET /supervisor/reports
GET /supervisor/reports/bookings
GET /supervisor/reports/resources
GET /supervisor/reports/approvals
```

Authorization must be enforced server-side.

A user must not gain supervisor access by manually entering the URL.

---

# 15. Admin Pages

Admin pages require:

```text
AdminMiddleware / RBAC authorization
```

or equivalent centralized role authorization.

---

## 15.1 Admin Dashboard

```text
GET /admin
```

Purpose:

* system-wide overview

---

## 15.2 User Management

```text
GET /admin/users
GET /admin/users/create
GET /admin/users/{id}
```

User management may support:

```text
Create
View
Edit
Activate
Deactivate
Assign roles
```

Mutations should use API endpoints/AJAX rather than embedding unrestricted SQL-style operations in page controllers.

---

## 15.3 Role Management

Roles are normally controlled as system configuration.

If role management UI is exposed:

```text
GET /admin/roles
```

Role assignment:

```text
GET /admin/users/{id}/roles
```

Actual mutations must use protected API operations.

Role changes require strong authorization checks.

---

# 16. Resource Administration

## 16.1 Resource Types

```text
GET /admin/resource-types
```

Optional create page:

```text
GET /admin/resource-types/create
```

---

## 16.2 Locations

```text
GET /admin/locations
GET /admin/locations/create
```

---

## 16.3 Resources

```text
GET /admin/resources
GET /admin/resources/create
GET /admin/resources/{id}
```

Admin actions:

```text
Create
Edit
Activate
Deactivate
Maintenance
```

Historical resources should normally be deactivated rather than physically deleted when deletion could break historical booking records.

---

## 16.4 Time Slots

```text
GET /admin/time-slots
GET /admin/time-slots/create
```

The UI should clearly distinguish:

```text
Peak
Off-peak
Active
Inactive
```

---

## 16.5 Policies

```text
GET /admin/policies
GET /admin/policies/{id}
```

Policy configuration is administrative functionality.

The UI must not bypass the PolicyEngine.

---

# 17. Booking Administration

```text
GET /admin/bookings
GET /admin/bookings/{id}
```

Admin may inspect system-wide bookings.

Administrative booking actions remain workflow operations.

The UI must not provide arbitrary status editing such as:

```text
status = confirmed
```

without passing through the appropriate service/policy workflow.

---

# 18. Audit Log Pages

```text
GET /admin/audit-logs
GET /admin/audit-logs/{id}
```

Purpose:

* inspect important system activity

Filters:

```text
User
Action
Entity type
Date range
Entity ID
```

Audit data is read-only through the UI.

---

# 19. Reports Pages

Reports are read-only.

## 19.1 Booking Reports

```text
GET /reports/bookings
```

API:

```text
GET /api/reports/bookings
```

---

## 19.2 Resource Utilization

```text
GET /reports/resources
```

API:

```text
GET /api/reports/resources/utilization
```

---

## 19.3 User Activity

```text
GET /reports/users
```

API:

```text
GET /api/reports/users/activity
```

---

## 19.4 Approval Reports

```text
GET /reports/approvals
```

API:

```text
GET /api/reports/approvals
```

---

## 19.5 Peak-Hour Reports

```text
GET /reports/peak-hours
```

API:

```text
GET /api/reports/peak-hours
```

---

# 20. Export Routes

Exports reuse report definitions.

Conceptual routes:

```text
GET /api/reports/bookings/export?format=xlsx
GET /api/reports/bookings/export?format=pdf

GET /api/reports/resources/utilization/export?format=xlsx
GET /api/reports/resources/utilization/export?format=pdf

GET /api/reports/users/activity/export?format=xlsx
GET /api/reports/users/activity/export?format=pdf

GET /api/reports/approvals/export?format=xlsx
GET /api/reports/approvals/export?format=pdf

GET /api/reports/peak-hours/export?format=xlsx
GET /api/reports/peak-hours/export?format=pdf
```

The frontend should provide:

```text
Export Excel
Export PDF
```

buttons where the current role has permission.

Exports must use the same filters and report definitions as the displayed report.

---

# 21. API Route Structure

The API base path is:

```text
/api
```

---

## 21.1 Authentication

```text
POST   /api/auth/login
POST   /api/auth/logout
GET    /api/auth/me
```

---

## 21.2 Users

```text
GET    /api/users
GET    /api/users/{id}
POST   /api/users
PUT    /api/users/{id}
PATCH  /api/users/{id}
```

Administrative operations only.

---

## 21.3 Roles

```text
GET    /api/roles
GET    /api/users/{id}/roles
PUT    /api/users/{id}/roles
```

Administrative authorization required.

---

## 21.4 Resource Types

```text
GET    /api/resource-types
GET    /api/resource-types/{id}
POST   /api/resource-types
PUT    /api/resource-types/{id}
DELETE /api/resource-types/{id}
```

---

## 21.5 Locations

```text
GET    /api/locations
GET    /api/locations/{id}
POST   /api/locations
PUT    /api/locations/{id}
DELETE /api/locations/{id}
```

---

## 21.6 Resources

```text
GET    /api/resources
GET    /api/resources/{id}
POST   /api/resources
PUT    /api/resources/{id}
DELETE /api/resources/{id}

GET    /api/resources/{id}/availability
```

---

## 21.7 Time Slots

```text
GET    /api/time-slots
GET    /api/time-slots/{id}
POST   /api/time-slots
PUT    /api/time-slots/{id}
DELETE /api/time-slots/{id}
```

---

## 21.8 Policies

```text
GET    /api/policies
GET    /api/policies/{id}
POST   /api/policies
PUT    /api/policies/{id}
DELETE /api/policies/{id}
```

Policy access is restricted to authorized administrators.

---

## 21.9 Bookings

```text
GET    /api/bookings
GET    /api/bookings/{id}
POST   /api/bookings
POST   /api/bookings/{id}/cancel
```

No unrestricted:

```text
PUT /api/bookings/{id}
```

or arbitrary status update is required for normal booking workflows.

---

## 21.10 Approvals

```text
GET    /api/approvals
GET    /api/approvals/{id}
POST   /api/approvals/{id}/approve
POST   /api/approvals/{id}/reject
```

---

## 21.11 Notifications

```text
GET    /api/notifications
POST   /api/notifications/{id}/read
POST   /api/notifications/read-all
GET    /api/notifications/unread-count
```

---

## 21.12 Audit Logs

```text
GET    /api/audit-logs
GET    /api/audit-logs/{id}
```

Read-only.

---

## 21.13 Dashboards

```text
GET    /api/dashboard/user
GET    /api/dashboard/supervisor
GET    /api/dashboard/admin
```

The API must still verify the current user's role.

---

# 22. Navigation Structure

The navigation is role-aware.

## 22.1 Normal User

Primary navigation:

```text
Dashboard
Resources
My Bookings
Notifications
Profile
```

Optional:

```text
Help
Logout
```

---

## 22.2 Supervisor

```text
Dashboard
Resources
My Bookings
Approvals
Notifications
Reports
Profile
```

---

## 22.3 Admin

```text
Dashboard

Management
├── Users
├── Roles
├── Resource Types
├── Locations
├── Resources
├── Time Slots
└── Policies

Operations
├── Bookings
├── Approvals
└── Notifications

Reports
├── Bookings
├── Resource Utilization
├── User Activity
├── Approvals
└── Peak Hours

Audit Logs

Profile
```

The exact visual menu may change during Phase 24 without changing route contracts.

---

# 23. Shared Page Layout

All authenticated pages should use a shared layout.

Conceptual structure:

```text
<html>
 ├── <head>
 │    ├── Bootstrap CSS
 │    ├── Application CSS
 │    └── Page-specific CSS when necessary
 │
 └── <body>
      ├── Navbar / Topbar
      ├── Sidebar
      ├── Main Content
      │    ├── Breadcrumb
      │    ├── Page Header
      │    ├── Flash/Alert Area
      │    └── Page Content
      │
      └── Footer
```

Mobile layout:

```text
Topbar
   ↓
Offcanvas navigation
   ↓
Main content
```

Bootstrap components should provide the responsive foundation.

---

# 24. Shared UI Components

The application should establish reusable UI components instead of duplicating markup.

Required shared components include:

```text
Navbar
Sidebar
Breadcrumb
Page Header
Button
Form Group
Input
Select
Textarea
Checkbox
Radio
Table
Pagination
Card
Badge
Alert
Toast
Modal
Confirmation Modal
Offcanvas
Dropdown
Loading Indicator
Empty State
Error State
Status Badge
Date/Time Display
```

These components should be visually consistent.

---

# 25. Status Presentation

Backend statuses must have consistent UI representations.

Examples:

```text
pending
confirmed
approved
rejected
cancelled
active
inactive
maintenance
```

The frontend should not rely on arbitrary colors alone.

Status should include:

* text
* appropriate semantic styling
* accessible contrast

Example:

```text
Pending
Confirmed
Rejected
Cancelled
```

The final visual design will be finalized in Phase 24.

---

# 26. Forms

Forms must provide:

```text
Label
Input
Help text when needed
Validation message
Required indicator where appropriate
Submit action
Cancel action
Loading state
```

Example:

```text
Resource Name
[________________________]

Resource Type
[ Study Room           ▼ ]

Location
[ Building A           ▼ ]

Capacity
[ 20                    ]

                [Cancel] [Save]
```

Forms should be usable on desktop and mobile.

---

# 27. AJAX Form Behavior

AJAX forms should use the shared AJAX helper.

Conceptual flow:

```text
User submits form
       ↓
Disable submit button
       ↓
Show loading state
       ↓
AJAX request
       ↓
Success?
 ┌─────┴─────┐
Yes          No
 ↓            ↓
Update UI    Parse error
 ↓            ↓
Toast        Field errors
             or
             General error
```

The shared AJAX helper is responsible for transport concerns.

Page-specific JavaScript is responsible for:

* mapping response data into the page
* updating the relevant UI
* refreshing tables
* closing modals
* displaying page-specific messages

---

# 28. AJAX Error Handling

The frontend must support the API error contract.

## 28.1 Validation Error

HTTP:

```text
422
```

Example:

```json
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

UI behavior:

```text
Highlight field
Display field message
Keep form open
```

---

## 28.2 Authentication Error

HTTP:

```text
401
```

UI behavior:

```text
Display session-expired message
Redirect to login
```

---

## 28.3 Authorization Error

HTTP:

```text
403
```

UI behavior:

```text
Display permission error
Do not retry automatically
```

---

## 28.4 Not Found

HTTP:

```text
404
```

UI behavior:

```text
Display resource/page not found
```

---

## 28.5 Business Conflict

HTTP:

```text
409
```

Typical booking example:

```text
The selected time slot is no longer available.
```

UI behavior:

```text
Display conflict message
Refresh availability
Ask user to choose another slot
```

---

## 28.6 Server Error

HTTP:

```text
500
```

UI behavior:

```text
Display generic error message
Do not expose stack traces
```

---

# 29. Loading States

Every asynchronous operation must have a visible loading state.

Examples:

```text
Loading resources...
Loading bookings...
Saving...
Approving...
Rejecting...
Cancelling...
Exporting...
```

Submit buttons should be temporarily disabled during the request.

The frontend must avoid accidental duplicate submissions.

This is a UX mechanism only; the backend must still protect against duplicate operations.

---

# 30. Empty States

Pages must distinguish between:

```text
Loading
Empty
Error
```

Example:

```text
No bookings found.

You do not have any bookings matching the current filters.

[Browse Resources]
```

An empty report is not a server error.

---

# 31. Confirmation Dialogs

Confirmation should be required for destructive or consequential actions.

Examples:

```text
Cancel booking
Reject booking
Deactivate resource
Deactivate user
Delete permitted master-data record
```

Example:

```text
Cancel this booking?

This action cannot be undone.

[Keep Booking] [Cancel Booking]
```

The backend remains authoritative and must re-check the operation.

---

# 32. Booking UI

The booking interface should emphasize availability.

Conceptual flow:

```text
Select Resource
      ↓
Select Date
      ↓
Load Availability
      ↓
Select Time Slot
      ↓
Enter Purpose / Notes
      ↓
Review Booking
      ↓
Submit
```

The UI should clearly distinguish:

```text
Available
Unavailable
Selected
```

If approval is required, the UI should explain:

```text
This booking requires supervisor approval.
```

The frontend must not determine approval requirements independently.

It should display the server-provided result.

---

# 33. Approval UI

Pending approvals should provide clear action buttons:

```text
[Approve]
[Reject]
```

Rejected bookings should display:

```text
Rejected
Reason: ...
```

Approved bookings should display:

```text
Approved
Approved by: ...
```

A user must not see approval controls unless authorized.

However, hiding the buttons is not a security mechanism.

---

# 34. Notification UI

The top navigation should provide a notification entry.

Conceptually:

```text
🔔 3
```

Opening it displays recent notifications.

Example:

```text
Booking approved
Your booking for Study Room A has been approved.

2 minutes ago
```

Unread notifications should be visually distinguishable.

The full notification page provides:

```text
All
Unread
Read
```

Filtering may be client-side for a small result set or server-side for larger data.

---

# 35. Dashboard UI

Dashboards should use reusable components.

Typical structure:

```text
Page Header

[Metric] [Metric] [Metric] [Metric]

Upcoming Bookings
┌──────────────────────────────┐
│ ...                          │
└──────────────────────────────┘

Recent Activity
┌──────────────────────────────┐
│ ...                          │
└──────────────────────────────┘

Quick Actions
[Book Resource]
[My Bookings]
[Notifications]
```

Supervisor/admin dashboards may add:

```text
Pending Approvals
Resource Utilization
Booking Statistics
User Statistics
```

Charts are optional unless required by the final rubric.

---

# 36. Report UI

Report pages should share a common layout.

```text
Page Header

Filters
┌──────────────────────────────┐
│ Date From                    │
│ Date To                      │
│ Resource                     │
│ Location                     │
│ Status                       │
│                              │
│ [Apply] [Reset]              │
└──────────────────────────────┘

Summary Metrics

Report Table

Pagination

[Export Excel] [Export PDF]
```

Filters must use the same criteria as the corresponding API.

---

# 37. Table UI

Tables must support:

* responsive layout
* pagination
* sorting where supported
* empty state
* loading state
* action column
* status badges
* accessible headers

On narrow screens, tables may use:

```text
horizontal scrolling
```

or transform into card-like layouts where appropriate.

---

# 38. Modal UI

Modals should be used for short focused actions.

Good candidates:

```text
Confirm cancellation
Reject booking
Create/edit master data
Quick detail
```

Large forms should generally use dedicated pages rather than extremely large modals.

---

# 39. Responsive Requirements

The application must support:

```text
Mobile
Tablet
Desktop
```

Minimum requirements:

* no intentional horizontal page overflow
* forms adapt to narrow screens
* navigation collapses appropriately
* tables remain usable
* buttons remain tappable
* modal content remains accessible
* dashboard cards wrap correctly
* spacing adapts to viewport size

Bootstrap responsive utilities should be used rather than custom breakpoint logic wherever practical.

---

# 40. Accessibility Baseline

The UI should provide:

* semantic HTML
* associated labels
* keyboard-accessible controls
* visible focus states
* sufficient color contrast
* meaningful button text
* accessible modal behavior
* status information not conveyed by color alone
* error messages associated with inputs

Accessibility is a baseline requirement, not a Phase 24-only feature.

---

# 41. Frontend JavaScript Organization

JavaScript should be organized by responsibility.

Conceptual structure:

```text
public/assets/js/
├── core/
│   ├── ajax.js
│   ├── csrf.js
│   ├── notifications.js
│   └── ui.js
│
├── pages/
│   ├── login.js
│   ├── dashboard.js
│   ├── resources.js
│   ├── bookings.js
│   ├── approvals.js
│   ├── notifications.js
│   ├── reports.js
│   └── admin/
│
└── app.js
```

Exact filenames may be adjusted during implementation, but shared AJAX functionality must not be duplicated across pages.

---

# 42. Page JavaScript Responsibility

Page scripts should:

```text
Initialize page
Load data
Bind events
Submit forms
Render results
Handle page-specific errors
Refresh affected UI
```

They must not contain:

```text
SQL
database credentials
business policy definitions
authorization decisions
booking conflict logic
approval authorization logic
```

---

# 43. Route-to-Page Mapping

Baseline mapping:

| Route                   | Page                     | Access           |
| ----------------------- | ------------------------ | ---------------- |
| `/`                     | Landing                  | Public           |
| `/login`                | Login                    | Public           |
| `/dashboard`            | Role-aware Dashboard     | Authenticated    |
| `/resources`            | Resource List            | Authenticated    |
| `/resources/{id}`       | Resource Detail          | Authenticated    |
| `/bookings`             | My Bookings              | Authenticated    |
| `/bookings/create`      | Create Booking           | Authenticated    |
| `/bookings/{id}`        | Booking Detail           | Authenticated    |
| `/notifications`        | Notifications            | Authenticated    |
| `/profile`              | Profile                  | Authenticated    |
| `/approvals`            | Approval List            | Supervisor/Admin |
| `/approvals/{id}`       | Approval Detail          | Supervisor/Admin |
| `/reports/bookings`     | Booking Report           | Authorized       |
| `/reports/resources`    | Resource Report          | Authorized       |
| `/reports/users`        | User Activity Report     | Authorized       |
| `/reports/approvals`    | Approval Report          | Authorized       |
| `/reports/peak-hours`   | Peak Hour Report         | Authorized       |
| `/admin`                | Admin Dashboard          | Admin            |
| `/admin/users`          | User Management          | Admin            |
| `/admin/roles`          | Role Management          | Admin            |
| `/admin/resource-types` | Resource Type Management | Admin            |
| `/admin/locations`      | Location Management      | Admin            |
| `/admin/resources`      | Resource Management      | Admin            |
| `/admin/time-slots`     | Time Slot Management     | Admin            |
| `/admin/policies`       | Policy Management        | Admin            |
| `/admin/bookings`       | Booking Management       | Admin            |
| `/admin/audit-logs`     | Audit Logs               | Admin            |

---

# 44. Route-to-Controller Mapping

The exact controller classes are finalized during implementation, but the intended responsibility is:

```text
AuthController
DashboardController
ResourceController
BookingController
ApprovalController
NotificationController
ProfileController
ReportController
ExportController
UserController
RoleController
ResourceTypeController
LocationController
TimeSlotController
PolicyController
AuditLogController
```

Controllers must remain thin.

Example:

```text
BookingController
    ↓
BookingValidator
    ↓
BookingService
    ↓
PolicyEngine
    ↓
BookingRepository
```

The controller should not directly perform SQL queries.

---

# 45. Middleware by Route Group

## Public

```text
No authentication middleware
```

---

## Authenticated

```text
AuthMiddleware
CsrfMiddleware where applicable
```

---

## Supervisor

```text
AuthMiddleware
Role/Authorization middleware
CsrfMiddleware where applicable
```

---

## Admin

```text
AuthMiddleware
Admin authorization
CsrfMiddleware where applicable
```

API routes use the appropriate authentication and authorization middleware according to the operation.

---

# 46. CSRF Rules

All state-changing browser/API requests using session authentication must be CSRF-protected.

Examples:

```text
POST
PUT
PATCH
DELETE
```

GET requests must not perform state-changing operations.

The CSRF token should be initialized from:

```text
GET /api/auth/me
```

or another trusted server-generated mechanism.

The AJAX helper should automatically attach the CSRF token to protected requests.

---

# 47. URL Generation

URLs must not be manually concatenated throughout templates.

Use a centralized URL helper.

Conceptual:

```php
url('/resources');
url('/bookings/' . $bookingId);
url('/api/resources');
```

This allows the application to run under:

```text
localhost/campus-booking/public
```

or another deployment base path without rewriting every view.

---

# 48. Error Pages

The application should provide shared error pages.

Required:

```text
403 Forbidden
404 Not Found
419/CSRF failure where applicable
500 Internal Server Error
```

Error pages must:

* use the shared layout where practical
* avoid exposing stack traces
* provide a useful message
* provide navigation back to a valid page

---

# 49. Security Boundary

The following principle is mandatory:

```text
UI visibility != authorization
```

For example:

```text
if user is not admin:
    hide Admin menu
```

is useful UX, but insufficient security.

The backend must also enforce:

```text
Admin authorization
```

for every admin operation.

The same applies to:

```text
Supervisor approval
Booking ownership
Notification ownership
Audit log access
Report access
User management
```

---

# 50. Route Naming Conventions

Page routes use readable nouns:

```text
/resources
/bookings
/notifications
/approvals
/reports
```

API routes use REST-style resource names:

```text
/api/resources
/api/bookings
/api/notifications
```

Workflow actions use explicit action endpoints:

```text
/api/bookings/{id}/cancel
/api/approvals/{id}/approve
/api/approvals/{id}/reject
```

This avoids pretending workflow actions are ordinary CRUD operations.

---

# 51. UI/API Separation

Page rendering and data mutation are separate responsibilities.

Example:

```text
GET /bookings/create
```

renders the page.

Then:

```text
POST /api/bookings
```

creates the booking.

Likewise:

```text
GET /approvals
```

renders the approval page.

Then:

```text
POST /api/approvals/{id}/approve
```

performs the approval workflow.

This separation keeps controllers and frontend code predictable.

---

# 52. Page Loading Strategy

Baseline strategy:

```text
Server renders page shell
        ↓
JavaScript initializes
        ↓
AJAX loads dynamic data
        ↓
UI renders data
```

Simple static information may be server-rendered.

Business data that requires filtering, pagination, or frequent updates should generally use API/AJAX.

The application does not require a SPA framework.

---

# 53. SPA Boundary

This project is **not** a full single-page application.

Do not introduce React, Vue, Angular, or another frontend framework unless the specification is explicitly changed.

The intended frontend stack is:

```text
HTML
CSS
Bootstrap
JavaScript
jQuery
AJAX
```

This keeps the implementation aligned with the course requirements and Pure PHP architecture.

---

# 54. Final UI Design Direction

The final UI should be:

* clean
* modern
* minimal
* responsive
* professional
* easy to scan
* suitable for a university campus system

The visual language may take inspiration from a Claude-like interface:

```text
Soft neutral surfaces
Clear typography
Generous spacing
Rounded cards/components
Subtle borders
Soft accent color
Minimal visual noise
```

A warm/pastel accent may be used if it remains accessible and professional.

The exact:

* colors
* typography
* spacing scale
* shadows
* border radius
* component styling

are intentionally deferred to Phase 24.

---

# 55. UI Design Freeze vs Visual Freeze

This specification freezes:

```text
Routes
Page responsibilities
Navigation structure
Component responsibilities
API interaction
Role visibility
Responsive requirements
```

It does **not** freeze:

```text
Exact colors
Exact typography
Exact icon set
Exact card styling
Exact animation
Exact spacing values
```

Those are finalized during Phase 24.

This prevents visual redesign from affecting backend architecture.

---

# 56. Route Security Matrix

| Area                      |       User | Supervisor | Admin |
| ------------------------- | ---------: | ---------: | ----: |
| Dashboard                 |        Yes |        Yes |   Yes |
| Resources                 |        Yes |        Yes |   Yes |
| Own Bookings              |        Yes |        Yes |   Yes |
| Create Booking            |        Yes |        Yes |   Yes |
| Own Notifications         |        Yes |        Yes |   Yes |
| Profile                   |        Yes |        Yes |   Yes |
| Approvals                 |         No |        Yes |   Yes |
| Operational Reports       | No/limited |        Yes |   Yes |
| User Management           |         No |         No |   Yes |
| Role Management           |         No |         No |   Yes |
| Resource Type Management  |         No |         No |   Yes |
| Location Management       |         No |         No |   Yes |
| Resource Management       |         No |         No |   Yes |
| Time Slot Management      |         No |         No |   Yes |
| Policy Management         |         No |         No |   Yes |
| System Booking Management |         No |    Limited |   Yes |
| Audit Logs                |         No | No/limited |   Yes |
| System-wide Reports       |         No |    Limited |   Yes |

"Limited" access must be implemented through explicit authorization policies rather than informal frontend rules.

---

# 57. Route Registration Order

Dynamic routes must be registered carefully so that static routes are not accidentally interpreted as IDs.

Example:

```text
GET /resources
GET /resources/{id}
```

The router must correctly distinguish:

```text
/resources
```

from:

```text
/resources/123
```

Similarly:

```text
/bookings/create
/bookings/{id}
```

must ensure that:

```text
create
```

is not incorrectly interpreted as a booking ID.

The Router implementation must support explicit/static route precedence over dynamic parameters.

---

# 58. Dependency Requirements

Before implementing page controllers, the following must already exist:

```text
Router
Request
Response
Session
CSRF
AuthMiddleware
RBAC
View rendering
URL helper
Base Controller
```

Before implementing dynamic pages:

```text
API contracts
AJAX helper
Bootstrap layout
shared UI components
```

Before implementing booking pages:

```text
Resource API
Availability API
Booking API
Booking Validator
Booking Service
PolicyEngine
```

Before implementing approval pages:

```text
Approval API
Approval Service
Authorization policies
```

Before implementing reports:

```text
ReportService
Report API
Search Criteria
Pagination
```

This dependency order prevents premature frontend implementation against unstable backend contracts.

---

# 59. Testing Requirements

Routes and pages must be tested at multiple levels.

## Route tests

Verify:

```text
Correct route resolves
Correct controller executes
Static routes work
Dynamic routes work
Unknown routes return 404
HTTP methods are enforced
```

## Authentication tests

Verify:

```text
Guest cannot access protected page
Authenticated user can access user pages
Logout works
Expired session is handled
```

## Authorization tests

Verify:

```text
User cannot access supervisor pages
User cannot access admin pages
Supervisor cannot access admin-only pages
Unauthorized API calls return 403
IDOR attempts fail
```

## UI/API tests

Verify:

```text
Forms submit correctly
Validation errors display
409 conflicts refresh availability
401 redirects correctly
403 displays permission error
AJAX loading states work
```

## Responsive tests

Verify:

```text
Desktop
Tablet
Mobile
```

---

# 60. Acceptance Criteria

The route and UI architecture is considered complete when:

* all required page routes are defined
* all required API routes are defined
* route naming is consistent
* role access is documented
* page/API separation is documented
* shared layout is defined
* navigation is defined
* responsive behavior is defined
* AJAX responsibilities are defined
* loading/empty/error states are defined
* CSRF behavior is defined
* authorization boundaries are defined
* route/controller responsibilities are defined
* no business logic is delegated to the frontend
* booking and approval workflows use dedicated action endpoints
* reports and exports use consistent report definitions
* URL generation is centralized
* route dependencies are documented
* route security can be tested independently

---

# 61. Frozen Decisions

The following decisions are frozen for implementation:

1. Page routes and API routes are separate.
2. `/api` is the API base path.
3. API responses follow the contract in `10-api-ajax-contract.md`.
4. Page controllers remain thin.
5. Business workflows are implemented in Services.
6. API mutations are validated server-side.
7. RBAC is enforced server-side.
8. UI role hiding is only a UX mechanism.
9. Booking creation uses `POST /api/bookings`.
10. Booking cancellation uses `POST /api/bookings/{id}/cancel`.
11. Approval uses dedicated approve/reject endpoints.
12. Notifications belong only to their authenticated owner.
13. Reports are read-only.
14. Exports reuse report definitions.
15. jQuery/AJAX is the primary dynamic frontend mechanism.
16. Bootstrap provides the responsive foundation.
17. The project is not a SPA.
18. No React/Vue/Angular is required.
19. Shared AJAX functionality is centralized.
20. Shared UI components should be reused.
21. GET requests must not mutate state.
22. State-changing requests require CSRF protection where session authentication is used.
23. Authorization is enforced independently of frontend visibility.
24. Static routes take precedence over dynamic routes.
25. URL generation is centralized.
26. Final visual styling is deferred to Phase 24.
27. Accessibility and responsive behavior are baseline requirements.
28. Backend remains authoritative for all business rules.

---

# 62. Relationship to Other Specifications

This document depends on:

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
```

This document provides the route/page/UI foundation for later implementation phases.

The next specification should define:

```text
12-error-response-conventions.md
```

which will further formalize application errors, exceptions, API errors, HTTP status mapping, logging behavior, and frontend error handling.
