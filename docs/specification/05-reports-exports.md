# 05 — Reports & Exports Specification

## 1. Purpose

This document specifies the reporting and export capabilities of the Campus Service Booking System.

The reporting subsystem provides administrators and authorized supervisors with summarized and filtered information about:

* Bookings
* Resource utilization
* User activity
* Approval activity
* Peak-hour usage
* Booking status and trends

The export subsystem allows authorized users to export report results into downloadable files such as:

* Excel (`.xlsx`)
* PDF (`.pdf`)

Reports and exports must use the same business rules, authorization rules, filters, and data definitions as the main application.

The reporting subsystem must not directly access database tables from controllers or UI code.

---

# 2. Scope

## 2.1 In Scope

The system shall support:

1. Booking reports
2. Resource utilization reports
3. User activity reports
4. Approval reports
5. Peak-hour usage reports
6. Report filtering
7. Date-range filtering
8. Resource filtering
9. Resource-type filtering
10. Location filtering
11. Booking-status filtering
12. User filtering where authorized
13. Approval-status filtering
14. Pagination for large result sets
15. Summary statistics
16. Excel export
17. PDF export
18. Report-specific authorization
19. Server-side validation of report filters
20. Consistent report definitions
21. Export authorization
22. Secure download handling

## 2.2 Out of Scope

The following are not required for the baseline implementation:

* Real-time analytics
* WebSocket-based dashboards
* Business intelligence platforms
* Machine-learning prediction
* Advanced data warehouse architecture
* Scheduled report generation
* Automatic email distribution of reports
* Complex charting libraries
* Multi-tenant reporting
* External analytics integrations

These may be added later without changing the core report contracts.

---

# 3. Reporting Principles

The reporting subsystem follows these principles:

1. Reports are read-only.
2. Reports must respect RBAC.
3. Reports must respect policy-based authorization.
4. Report filters are validated server-side.
5. Controllers must not contain SQL queries.
6. Repositories handle database access.
7. Services coordinate report generation.
8. Search Criteria objects represent report filters.
9. Large reports must use pagination where appropriate.
10. Export files must be generated from the same report data definitions used by the UI.
11. Export authorization must be checked server-side.
12. Users must not be able to alter SQL conditions through filter parameters.
13. Exported data must not expose fields the requesting user is not authorized to see.
14. Report calculations must be deterministic and documented.
15. Report results should be consistent between screen display and export.

---

# 4. Reporting Architecture

The reporting architecture follows the main application architecture.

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
RBAC / Policy
    ↓
Report Service
    ↓
Search Criteria
    ↓
Report Repository / Query Layer
    ↓
PostgreSQL
    ↓
Report Result
    ↓
Controller
    ↓
JSON / HTML / Export
```

For exports:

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
RBAC / Policy
    ↓
Report Service
    ↓
Report Repository
    ↓
Report Result
    ↓
Exporter
    ├── Excel Exporter
    └── PDF Exporter
            ↓
      Download Response
```

The exporter must not independently reconstruct business queries.

---

# 5. Report Roles

## 5.1 User

A normal user may access only reports explicitly exposed to normal users.

The baseline user-facing reporting capability may include:

* Their own booking history
* Their own booking statistics
* Their own booking status summary

A user must not access system-wide administrative reports.

## 5.2 Supervisor

A supervisor may access reports required for their operational responsibilities.

Depending on configured scope, this may include:

* Booking reports
* Resource utilization
* Approval activity
* Peak-hour usage
* Resources under their supervision

Supervisor access must be limited to authorized data.

## 5.3 Admin

Administrators may access system-wide reports.

This includes:

* All booking reports
* All resource utilization reports
* All user activity reports
* All approval reports
* All peak-hour reports
* System-wide summary statistics
* Excel exports
* PDF exports

---

# 6. Report Categories

The baseline system defines the following report categories.

## 6.1 Booking Report

The booking report provides an overview of bookings.

It may include:

* Booking ID
* User
* Resource
* Resource type
* Location
* Booking date
* Time slot
* Start time
* End time
* Booking status
* Approval status
* Created timestamp
* Updated timestamp

Example use cases:

* Find all bookings during a date range
* Find cancelled bookings
* Find pending bookings
* Find bookings for a particular resource
* Find bookings made by a particular user

---

# 7. Resource Utilization Report

The resource utilization report measures how frequently resources are booked.

Possible metrics include:

* Resource name
* Resource type
* Location
* Available time slots
* Booked time slots
* Confirmed bookings
* Cancelled bookings
* Utilization percentage

A baseline utilization calculation is:

```text
Utilization %
=
Booked Eligible Time
/
Available Eligible Time
× 100
```

The exact definition of eligible time must be fixed by the report implementation.

Cancelled bookings should not be counted as active resource utilization unless explicitly required by a separate metric.

---

# 8. User Activity Report

The user activity report provides authorized staff with information about booking activity.

Possible fields:

* User ID
* User name
* User email
* Total bookings
* Confirmed bookings
* Pending bookings
* Rejected bookings
* Cancelled bookings
* Last booking date

The report must respect user privacy and RBAC.

Normal users must not access other users' activity.

---

# 9. Approval Report

The approval report provides information about approval workflows.

Possible fields:

* Approval ID
* Booking ID
* Booking user
* Resource
* Approver
* Approval status
* Rejection reason
* Created timestamp
* Decision timestamp

Possible summary metrics:

* Total pending approvals
* Total approved
* Total rejected
* Approval rate
* Rejection rate
* Average approval processing time

The system must distinguish approval status from booking status.

---

# 10. Peak-Hour Usage Report

The peak-hour report provides information about usage of configured peak periods.

Possible information:

* Date
* Time slot
* Resource
* Resource type
* Number of bookings
* Number of users
* Peak-hour booking count
* Peak-hour utilization

This report is intended to help administrators evaluate whether peak-hour policies are appropriate.

---

# 11. Dashboard Summary Metrics

Reports may expose summary values used by dashboards.

Examples:

```text
Total Bookings
Confirmed Bookings
Pending Bookings
Rejected Bookings
Cancelled Bookings
Active Resources
Total Users
Pending Approvals
```

Dashboard metrics should use the same definitions as detailed reports.

The dashboard must not implement a different interpretation of a metric than the reporting subsystem.

---

# 12. Report Filters

Reports must support server-side filters.

Common filters include:

| Filter             | Description            |
| ------------------ | ---------------------- |
| `date_from`        | Start date             |
| `date_to`          | End date               |
| `resource_id`      | Resource               |
| `resource_type_id` | Resource type          |
| `location_id`      | Location               |
| `user_id`          | User                   |
| `booking_status`   | Booking status         |
| `approval_status`  | Approval status        |
| `page`             | Page number            |
| `per_page`         | Number of rows         |
| `sort`             | Allowed sort field     |
| `direction`        | Allowed sort direction |

Not every report must support every filter.

Each report must explicitly define its supported filters.

---

# 13. Date Filtering

Date filtering must use well-defined semantics.

For example:

```text
date_from <= booking_date <= date_to
```

The service must validate:

* Date format
* Valid calendar dates
* `date_from <= date_to`
* Maximum allowed date range where necessary

The application must not blindly trust user-provided date values.

---

# 14. Search Criteria

Reports should use a Search Criteria object rather than passing many independent parameters through multiple layers.

Conceptual example:

```text
ReportCriteria
├── dateFrom
├── dateTo
├── resourceId
├── resourceTypeId
├── locationId
├── userId
├── bookingStatus
├── approvalStatus
├── page
├── perPage
├── sort
└── direction
```

The exact implementation will be defined in:

```text
09-component-contracts.md
```

and related architecture specifications.

---

# 15. Pagination

Reports displaying potentially large datasets must support pagination.

Baseline:

```text
page
per_page
total
total_pages
items
```

The server must enforce reasonable limits on `per_page`.

For example:

```text
minimum = 1
maximum = configured safe limit
```

Clients must not be able to request unlimited rows through an arbitrary parameter.

---

# 16. Sorting

Sorting must use an allow-list.

The client must not be able to inject arbitrary SQL through a sort field.

Unsafe:

```text
ORDER BY {client_input}
```

Instead, the repository maps approved logical fields to known database columns.

Example:

```text
booking_date → b.booking_date
resource_name → r.name
created_at → b.created_at
```

The same rule applies to export ordering.

---

# 17. Report Service

The report service is responsible for:

* Validating report-level business requirements
* Applying authorization scope
* Coordinating repositories
* Executing report queries
* Calculating report summaries where appropriate
* Returning normalized report results
* Preparing data for exporters

Controllers must not perform these operations directly.

Conceptual interface:

```text
ReportService
├── getBookingReport(criteria)
├── getResourceUtilizationReport(criteria)
├── getUserActivityReport(criteria)
├── getApprovalReport(criteria)
└── getPeakHourReport(criteria)
```

The exact method signatures will be frozen in the component contract specification.

---

# 18. Report Repository / Query Layer

Reports may require queries involving multiple tables and aggregations.

Therefore, report data access may use dedicated report repositories or query objects rather than forcing complex reporting queries into ordinary CRUD repositories.

Example:

```text
BookingRepository
```

is responsible for normal booking persistence.

A reporting component may instead provide:

```text
BookingReportRepository
```

for complex read-only reporting queries.

This prevents ordinary repositories from becoming overloaded with reporting-specific SQL.

---

# 19. Report Result Contract

A report should return structured data rather than HTML.

Conceptually:

```text
ReportResult
├── report
├── filters
├── summary
├── columns
├── items
├── pagination
└── generated_at
```

Example conceptual structure:

```json
{
  "report": "booking",
  "filters": {},
  "summary": {},
  "columns": [],
  "items": [],
  "pagination": {
    "page": 1,
    "per_page": 25,
    "total": 100,
    "total_pages": 4
  }
}
```

The exact JSON response structure is defined in:

```text
10-api-ajax-contract.md
```

---

# 20. Report Columns

Report columns should be explicitly defined.

The server must determine which fields are exposed.

The client must not be able to request arbitrary database columns.

Example:

```text
Booking Report
├── Booking ID
├── User
├── Resource
├── Location
├── Booking Date
├── Start Time
├── End Time
├── Booking Status
└── Approval Status
```

Different roles may receive different column sets.

---

# 21. Authorization Rules

Report authorization must be enforced on the server.

Example conceptual rules:

```text
User
    → own booking report

Supervisor
    → authorized operational reports

Admin
    → system-wide reports
```

Authorization must consider both:

1. Role
2. Data scope

Having a supervisor role alone must not automatically grant access to every user or resource if the application later supports scoped supervision.

---

# 22. Export Requirements

The system shall support exporting report results.

Baseline formats:

* Excel
* PDF

Exports must use the same:

* Filters
* Authorization
* Data definitions
* Sorting
* Business rules

as the corresponding report.

---

# 23. Excel Export

Excel export shall generate:

```text
.xlsx
```

The implementation should use a dedicated spreadsheet library rather than manually constructing binary spreadsheet files.

The exporter should support:

* Column headers
* Rows
* Basic formatting
* Date formatting
* Time formatting
* Numeric values
* Summary values where appropriate
* Filename generation

Example filename:

```text
booking-report-2026-10-05.xlsx
```

The exact library and implementation are defined during the implementation phase.

---

# 24. PDF Export

PDF export shall generate:

```text
.pdf
```

The PDF should contain:

* Report title
* Generated date/time
* Applied filters
* Summary information where applicable
* Table headers
* Report rows

The PDF must remain readable when a report contains many columns.

Large reports may require:

* Landscape orientation
* Smaller table font
* Page breaks
* Repeated table headers

The exact PDF library is an implementation decision subject to the project's dependency constraints.

---

# 25. Export Data Consistency

The UI report and exported report must use the same report definition.

Preferred flow:

```text
Report Service
      ↓
Report Result
      ├── HTML/JSON response
      ├── Excel Exporter
      └── PDF Exporter
```

Avoid:

```text
UI Query
Export Query
```

where both independently implement the same business logic.

This prevents discrepancies such as:

* Different booking counts
* Different status definitions
* Different authorization
* Different filters
* Different date semantics

---

# 26. Export Pagination Policy

Interactive report pages should normally use pagination.

Exports require a deliberate policy.

Baseline behavior:

* Export may include all records matching the authorized filters.
* Export must enforce a configurable maximum row limit for safety.
* Very large exports must not cause uncontrolled memory consumption.

If the requested result exceeds the configured export limit, the API should return a clear error rather than silently truncating the report.

A future asynchronous export system may be introduced if larger datasets become necessary.

---

# 27. Export Request Flow

Conceptual flow:

```text
AJAX / Browser
      ↓
Report Export Controller
      ↓
Authentication
      ↓
RBAC
      ↓
Export Validator
      ↓
Report Policy
      ↓
Report Service
      ↓
Report Repository
      ↓
Report Result
      ↓
Exporter
      ↓
File Response
```

The export endpoint must not bypass the normal report authorization layer.

---

# 28. Export Security

The export system must protect against:

### 28.1 Unauthorized Export

A user must not export reports they cannot view.

### 28.2 IDOR

An attacker must not change:

```text
resource_id
user_id
report_id
```

to access unauthorized data.

### 28.3 SQL Injection

Filter values must be parameterized.

Sort fields must use allow-lists.

### 28.4 Formula Injection

When exporting to spreadsheets, values beginning with spreadsheet formula characters must be handled safely when user-controlled data could otherwise be interpreted as formulas.

### 28.5 Sensitive Data Exposure

Exports must contain only authorized fields.

### 28.6 Path Traversal

User input must never directly determine a filesystem path.

### 28.7 Filename Injection

Generated filenames must be generated server-side from controlled values.

---

# 29. Export Response

For a successful export, the server should return a file download response with:

* Correct content type
* Safe filename
* Appropriate `Content-Disposition`
* Correct file contents

Examples:

```text
application/vnd.openxmlformats-officedocument.spreadsheetml.sheet
```

and:

```text
application/pdf
```

The exact HTTP implementation will be defined in the API/response specification.

---

# 30. Report API

Conceptual endpoints:

```text
GET /api/reports/bookings
GET /api/reports/resources/utilization
GET /api/reports/users/activity
GET /api/reports/approvals
GET /api/reports/peak-hours
```

Exports:

```text
GET /api/reports/bookings/export.xlsx
GET /api/reports/bookings/export.pdf
```

Equivalent endpoints may be used for other report types.

The final route naming convention must remain consistent with:

```text
10-api-ajax-contract.md
11-routes-pages-ui.md
```

---

# 31. AJAX Integration

The report UI should use the shared AJAX helper.

Example flow:

```text
User changes filters
        ↓
jQuery event handler
        ↓
AJAX helper
        ↓
Report API
        ↓
JSON response
        ↓
Render summary
        ↓
Render table
        ↓
Render pagination
```

The frontend must not contain business logic for determining report values.

---

# 32. Export Integration with AJAX

Export buttons may be triggered from the report interface.

Example:

```text
[Filter Report]

[Export Excel] [Export PDF]
```

The export request must use the currently selected filters.

However, the server remains authoritative.

The server must revalidate:

* Authentication
* Authorization
* Filters
* Data scope
* Export permissions

---

# 33. Report UI Requirements

A report page should generally contain:

```text
Page Header
    ↓
Filter Panel
    ↓
Summary Cards
    ↓
Export Actions
    ↓
Report Table
    ↓
Pagination
```

The UI should support:

* Responsive layout
* Loading state
* Empty state
* Error state
* Filter reset
* Pagination
* Accessible controls

The final visual design will be implemented during the final UI phase.

---

# 34. Empty Reports

If no records match the filters, the system should return a successful empty report rather than an error.

Example:

```text
No bookings found for the selected criteria.
```

For exports with no matching records, the implementation should follow a consistent policy.

Baseline:

* Generate a valid report file containing the report title, filters, and an indication that no records were found.

---

# 35. Error Handling

Possible errors include:

```text
401 Unauthorized
403 Forbidden
422 Validation Error
400 Invalid Filter
404 Report Not Found
413 Export Too Large
500 Internal Server Error
```

The system must not expose:

* SQL queries
* Stack traces
* Database credentials
* Internal filesystem paths
* Sensitive implementation details

Error response conventions are defined separately in:

```text
12-error-response-conventions.md
```

---

# 36. Performance Requirements

Reports may involve aggregation and joins across large tables.

The implementation should consider:

* Appropriate indexes
* Date filtering
* Selective joins
* Aggregation efficiency
* Pagination
* Query planning
* Avoiding N+1 queries

Examples of likely useful indexes include:

```text
bookings.booking_date
bookings.resource_id
bookings.user_id
bookings.status
booking_approvals.status
booking_approvals.booking_id
resources.resource_type_id
resources.location_id
```

Final indexes are defined in:

```text
06-database-specification.md
```

---

# 37. Transaction and Consistency Rules

Reports are read-only and normally do not require a business transaction.

However, report queries must provide internally consistent results.

For example, a report must not combine unrelated snapshots of data in a way that produces misleading totals.

Export generation should obtain its data through the same service/query process as normal report viewing.

Reports must never modify:

* Bookings
* Approvals
* Resources
* Users
* Notifications

---

# 38. Audit Requirements

Viewing a normal report does not necessarily require an audit record.

However, sensitive administrative operations may optionally be audited, especially:

* Large exports
* User activity exports
* System-wide data exports

If export auditing is enabled, the audit event should contain:

* Actor
* Report type
* Export format
* Filter summary
* Timestamp
* Result size

Sensitive data should not be duplicated unnecessarily in audit logs.

---

# 39. Report Definitions

Every report must have a documented definition.

Each definition should specify:

```text
Report name
Purpose
Authorized roles
Data scope
Supported filters
Columns
Summary metrics
Calculation rules
Sorting
Pagination
Export formats
Maximum export size
```

This prevents different developers from implementing inconsistent interpretations of the same report.

---

# 40. Report Calculation Rules

Calculated metrics must have explicit definitions.

For example:

### Total bookings

Count of bookings matching the report filters.

### Confirmed bookings

Count of bookings whose effective booking state is confirmed.

### Cancelled bookings

Count of bookings whose effective booking state is cancelled.

### Pending approvals

Count of approval records with:

```text
status = pending
```

### Utilization

Utilization must use the documented eligible-time denominator.

The exact calculation must not be silently changed between dashboard, report, and export implementations.

---

# 41. Data Visibility

Report data must follow the same ownership and authorization rules as the main application.

For example:

```text
User A
    ↓
Own booking report only

Supervisor
    ↓
Authorized operational scope

Admin
    ↓
System-wide data
```

A report must never become a privilege-escalation mechanism.

---

# 42. Export Filename Convention

Export filenames should be predictable and safe.

Recommended pattern:

```text
{report-name}-{YYYY-MM-DD}.{extension}
```

Examples:

```text
booking-report-2026-10-05.xlsx
booking-report-2026-10-05.pdf
resource-utilization-2026-10-05.xlsx
```

The filename must be generated by the server.

---

# 43. Testing Requirements

The reporting subsystem must be tested at multiple levels.

## 43.1 Authorization Tests

Test:

* User accessing own report
* User attempting system-wide report
* Supervisor accessing authorized report
* Supervisor attempting unauthorized scope
* Admin accessing system-wide report
* Unauthorized export

## 43.2 Filter Tests

Test:

* Valid date range
* Invalid date
* Reversed date range
* Invalid resource ID
* Invalid status
* Invalid pagination
* Invalid sort field
* Invalid sort direction

## 43.3 Data Tests

Test:

* Correct booking counts
* Correct status counts
* Correct approval counts
* Correct utilization
* Correct filtering
* Correct pagination
* Correct sorting

## 43.4 Export Tests

Test:

* Excel generation
* PDF generation
* Correct headers
* Correct row values
* Correct filters
* Correct authorization
* Empty result export
* Export size limit
* Safe filenames
* Formula-injection handling

## 43.5 Consistency Tests

Verify:

```text
UI Report Count
=
Export Report Count
```

for the same filters and authorization context.

---

# 44. Dependency Requirements

The reporting subsystem depends on:

```text
Authentication
RBAC
Policies
Users
Resources
Resource Types
Locations
Time Slots
Bookings
Booking Approvals
Search Criteria
Repositories
Validator
Response conventions
```

Exports additionally depend on:

```text
Report Service
Report Result
Excel library
PDF library
File response handling
```

Therefore, reporting should be implemented after the underlying booking and approval domain is stable.

---

# 45. Implementation Order

Recommended implementation order:

```text
1. Report requirements
2. Report definitions
3. Report authorization rules
4. Search Criteria
5. Report validators
6. Report repository/query layer
7. Report result contract
8. Report Service
9. Report API
10. Report UI
11. AJAX integration
12. Excel exporter
13. PDF exporter
14. Export API
15. Export UI
16. Security tests
17. Performance tests
18. Consistency tests
```

---

# 46. Dependency Graph

```text
Users / Roles
      ↓
RBAC
      ↓
Policies
      ↓
Resources / Locations / Time Slots
      ↓
Bookings
      ↓
Approvals
      ↓
Search Criteria
      ↓
Report Repositories
      ↓
Report Service
      ↓
Report API
      ↓
Report UI
      ↓
Exporters
      ├── Excel
      └── PDF
```

The export layer must not become a separate source of business rules.

---

# 47. Design Constraints

The reporting system must follow these constraints:

### Constraint 1 — No SQL in Controllers

Controllers only coordinate HTTP-level concerns.

### Constraint 2 — No Business Logic in JavaScript

JavaScript renders server-provided report data.

### Constraint 3 — No Client-Side Authorization

The server decides whether a report/export is allowed.

### Constraint 4 — No Arbitrary SQL Sorting

Sort fields must use an allow-list.

### Constraint 5 — No Arbitrary Columns

The server determines exported columns.

### Constraint 6 — Same Definition for UI and Export

Both must use the same report service/query definition.

### Constraint 7 — Export Must Respect RBAC

Being able to view one report does not automatically imply permission to export all data.

### Constraint 8 — Large Exports Must Be Controlled

Export limits must prevent uncontrolled memory/resource consumption.

---

# 48. Acceptance Criteria

The reporting and export subsystem is considered complete when:

* [ ] Required report types are implemented.
* [ ] Each report has a documented definition.
* [ ] Report authorization is enforced server-side.
* [ ] Report filters are validated.
* [ ] Search Criteria is used consistently.
* [ ] Report queries are separated from controllers.
* [ ] Report results have a defined contract.
* [ ] Pagination works correctly.
* [ ] Sorting uses an allow-list.
* [ ] Dashboard metrics use consistent definitions.
* [ ] Booking reports work correctly.
* [ ] Resource utilization reports work correctly.
* [ ] User activity reports respect authorization.
* [ ] Approval reports work correctly.
* [ ] Peak-hour reports work correctly.
* [ ] Excel export works.
* [ ] PDF export works.
* [ ] Export authorization works.
* [ ] Export filters match report filters.
* [ ] Exported data matches report data.
* [ ] Sensitive fields are not exposed.
* [ ] Formula injection is handled.
* [ ] Export size limits are enforced.
* [ ] Empty reports are handled correctly.
* [ ] Export filenames are generated safely.
* [ ] Unauthorized access returns the correct error.
* [ ] SQL injection protections are verified.
* [ ] IDOR protections are verified.
* [ ] Report performance is acceptable for the expected dataset.
* [ ] UI, AJAX, API, and export behavior are consistent.

---

# 49. Relationship to Other Specifications

This document depends on:

```text
01-functional-requirements.md
02-users-roles-rbac.md
03-resources-time-slots-booking.md
04-approval-notification-email.md
```

It must remain consistent with:

```text
06-database-specification.md
07-erd.md
08-application-architecture.md
09-component-contracts.md
10-api-ajax-contract.md
11-routes-pages-ui.md
12-error-response-conventions.md
13-dependency-graph.md
14-implementation-roadmap.md
```

If a later specification conflicts with this document, the conflict must be resolved explicitly rather than silently changing report behavior.

---

# 50. Specification Freeze

The following decisions are frozen for implementation unless explicitly changed:

1. Reports are read-only.
2. Report access is controlled by RBAC and policy.
3. Normal users can access only their own permitted statistics/history.
4. Supervisors receive authorized operational reports.
5. Admins receive system-wide reports.
6. Booking reports are required.
7. Resource utilization reports are required.
8. User activity reports are required.
9. Approval reports are required.
10. Peak-hour reports are required.
11. Reports support validated filters.
12. Reports support pagination where appropriate.
13. Sorting uses allow-lists.
14. Complex reporting queries may use dedicated report repositories/query components.
15. Report results are independent of presentation format.
16. Excel export is required.
17. PDF export is required.
18. Export authorization is enforced independently on the server.
19. UI and exports use the same report definitions.
20. Exported data must respect the same authorization and filtering rules as displayed data.
21. Export size must be bounded.
22. Sensitive data must not be exposed through reports.
23. Formula injection must be considered for spreadsheet exports.
24. Report calculation definitions must be documented.
25. Dashboard metrics must use the same definitions as reports.
26. Reports must not modify business data.
27. Exporters must not contain independent business logic.
28. Reporting must be implemented after the required booking/approval domain is stable.

These rules form the baseline contract for the reporting and export subsystem.
