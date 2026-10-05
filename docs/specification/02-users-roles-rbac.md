# Users, Roles & RBAC Specification

**Document:** `02-users-roles-rbac.md`
**Phase:** Phase 1 — Full Specification & Architecture Freeze
**Status:** Baseline Specification
**Related Documents:**

* `01-functional-requirements.md`
* `06-database-specification.md`
* `08-application-architecture.md`
* `09-component-contracts.md`
* `10-api-ajax-contract.md`
* `12-error-response-conventions.md`

---

## 1. Purpose

This document defines the requirements and rules for:

* Users
* Authentication
* Sessions
* Roles
* Role assignment
* Role-based access control (RBAC)
* Resource-level authorization
* Supervisor authorization
* Admin authorization
* Ownership checks
* IDOR protection
* Authentication and authorization failures

The goal is to provide a clear authorization model that can be implemented consistently across:

* Web pages
* AJAX requests
* REST-style APIs
* Controllers
* Services
* Policies
* Repositories
* Admin interfaces

This document is a specification only. It does not define implementation details beyond the contracts and architectural rules necessary to prevent ambiguity.

---

# 2. Scope

## 2.1 In Scope

This specification covers:

1. User accounts
2. User authentication
3. Password handling
4. Session management
5. Account status
6. Roles
7. User-role assignment
8. RBAC
9. Authentication middleware
10. Role middleware
11. Policy-based authorization
12. Ownership authorization
13. Supervisor authorization
14. Admin authorization
15. API authorization
16. AJAX authorization
17. Unauthorized access handling
18. IDOR protection
19. Session invalidation
20. Authorization logging requirements

---

## 2.2 Out of Scope

The following are not part of this specification:

* OAuth
* OpenID Connect
* Google/Microsoft SSO
* LDAP/Active Directory
* Multi-factor authentication
* Biometric authentication
* Passwordless authentication
* External identity providers
* Social login
* Fine-grained enterprise permission management
* Attribute-based access control as a primary authorization model

These may be considered future extensions but are not required for the current project.

---

# 3. User Model

A user represents a person who can access the Campus Service Booking System.

Each user must have a unique identity within the system.

## 3.1 Required User Information

The user entity should contain, at minimum:

| Field         | Requirement                |
| ------------- | -------------------------- |
| ID            | Unique primary key         |
| Username      | Unique login identifier    |
| Email         | Unique email address       |
| Password hash | Securely hashed password   |
| Full name     | User's display name        |
| Status        | Account state              |
| Created at    | Account creation timestamp |
| Updated at    | Last update timestamp      |

Additional fields may be added if required by the final database specification.

---

# 4. User Account Status

User accounts must support an explicit status.

Recommended statuses:

```text
active
inactive
```

## 4.1 Active

An active account:

* Can authenticate.
* Can access authorized pages.
* Can call authorized APIs.
* Can create bookings if otherwise permitted.
* Can perform actions allowed by its roles.

## 4.2 Inactive

An inactive account:

* Cannot log in.
* Existing sessions should become invalid when the inactive status is detected.
* Cannot access protected APIs.
* Cannot create or modify bookings.

An administrator may deactivate or reactivate an account.

---

# 5. Authentication

Authentication determines **who the current user is**.

Authorization determines **what that user is allowed to do**.

These responsibilities must remain separate.

```text
Authentication
    ↓
Who are you?
    ↓
Authenticated User

Authorization
    ↓
What can you do?
    ↓
Allowed / Denied
```

---

# 6. Login Requirements

The system must provide a login interface.

A user authenticates using:

* Username or email
* Password

The exact login identifier should be finalized in the implementation specification. The recommended approach is allowing either username or email.

## 6.1 Successful Login

After successful authentication:

1. Credentials are validated.
2. User account status is checked.
3. Password hash is verified.
4. A server-side authenticated session is established.
5. The authenticated user identity becomes available to the application.
6. Roles can be resolved when authorization requires them.
7. The user is redirected to the appropriate application page.

---

# 7. Failed Login

Invalid authentication must not reveal sensitive information.

The system should return a generic authentication failure such as:

```text
Invalid username/email or password.
```

It must not reveal:

* Whether the username exists.
* Whether the email exists.
* Whether the password was incorrect.
* Internal database information.

---

# 8. Password Requirements

Passwords must never be stored in plaintext.

The system must use PHP's password hashing facilities.

Conceptually:

```text
password
    ↓
secure password hashing
    ↓
password_hash
    ↓
database
```

During authentication:

```text
submitted password
    ↓
password_verify
    ↓
stored password hash
```

The application must not implement its own cryptographic password algorithm.

---

# 9. Session Management

The system uses server-side sessions for authenticated web access.

The session must contain enough information to identify the authenticated user without storing sensitive authentication information unnecessarily.

Recommended session information:

```text
authenticated user ID
authentication state
```

Roles should not be permanently trusted from client-controlled data.

If roles are stored in session for performance, the server must ensure that role changes cannot leave stale authorization state active indefinitely.

---

# 10. Session Security

The application must apply appropriate session security controls.

At minimum:

* Session ID regeneration after successful login.
* Session destruction on logout.
* No password storage in session.
* No authorization decisions based on client-provided user IDs.
* Protected routes must require authentication.
* Session state must be server-controlled.

---

# 11. Logout

The system must provide logout functionality.

Logout must:

1. Destroy the authenticated session.
2. Remove authentication state.
3. Prevent continued access to protected resources using the old session.
4. Redirect or return an appropriate success response.

Logout must be available through both the normal web application flow and the API/AJAX flow where applicable.

---

# 12. Current User Endpoint

The application must expose an authenticated-user endpoint:

```http
GET /api/auth/me
```

The endpoint should provide information required by the frontend to understand the current authentication state.

Conceptually:

```json
{
  "user": {},
  "roles": [],
  "csrf_token": "..."
}
```

The exact response schema is defined by:

```text
10-api-ajax-contract.md
```

The endpoint must not expose sensitive information such as:

* Password hashes
* Authentication secrets
* Internal security credentials

---

# 13. Roles

The system has three primary roles.

```text
user
supervisor
admin
```

Roles are stored as data rather than being hard-coded exclusively inside controllers.

---

# 14. User Role

The `user` role represents a normal authenticated system user.

A user may:

* Log in.
* View permitted resources.
* View availability.
* Create bookings.
* View their own bookings.
* Cancel their own eligible bookings.
* View their own notifications.
* Mark their own notifications as read.
* Access permitted reports or information intended for normal users.

A user must not:

* Manage other users.
* Assign roles.
* Manage system-wide resources unless explicitly authorized.
* Approve bookings unless separately authorized.
* Access another user's private booking information.
* Access admin-only APIs.
* Bypass booking policies.

---

# 15. Supervisor Role

The `supervisor` role represents a user who has additional approval responsibilities.

A supervisor retains normal user capabilities and may additionally:

* View bookings requiring their authorization.
* Approve eligible bookings.
* Reject eligible bookings.
* Provide rejection reasons where required.
* View relevant approval information.
* Perform supervisor-level actions allowed by policy.

A supervisor must not automatically receive all admin privileges.

Supervisor access should be explicitly limited to the resources and workflows they are authorized to supervise.

---

# 16. Admin Role

The `admin` role represents a system administrator.

An admin may perform system-wide administrative operations, subject to application policies.

Examples include:

* Manage users.
* Activate/deactivate users.
* Assign roles.
* Manage resource types.
* Manage locations.
* Manage resources.
* Manage time slots.
* Manage configurable policies.
* View system-wide bookings.
* Manage or perform authorized booking approvals.
* View audit logs.
* View reports.
* Export authorized data.
* Manage system settings where implemented.

Admin authorization must still be enforced server-side.

The frontend must never be considered sufficient protection for admin functionality.

---

# 17. Role Hierarchy

Roles are not necessarily a strict inheritance hierarchy.

The conceptual model is:

```text
user
supervisor
admin
```

However:

```text
admin ≠ automatically every possible permission
supervisor ≠ admin
```

The system should use explicit authorization rules rather than assuming:

```text
admin > supervisor > user
```

for every action.

Role-based access determines the broad authorization boundary, while Policies determine business-specific authorization.

---

# 18. Role Assignment

A user may have one or more roles.

The database should support a many-to-many relationship:

```text
users
  │
  │
  ▼
user_roles
  ▲
  │
roles
```

This allows future expansion without redesigning the authorization model.

For the current project, typical assignments are:

```text
Normal user:
user

Supervisor:
user + supervisor

Administrator:
admin
```

Whether `admin` explicitly receives the `user` role is an implementation/database decision, but application authorization must not depend on accidental role combinations.

---

# 19. Role Assignment Rules

Only authorized administrators may change another user's roles.

A normal user must never be able to:

* Add a role to themselves.
* Remove a role from themselves.
* Add a role to another user.
* Remove a role from another user.

A supervisor must not manage roles unless explicitly granted an administrative permission.

---

# 20. Last Administrator Protection

The system should prevent an administrator from accidentally removing administrative access from the entire system.

At minimum, the implementation should prevent:

```text
Remove admin role from the final active administrator
```

unless an explicit safe administrative mechanism exists.

This protects against accidentally creating a system with no administrator.

---

# 21. RBAC Model

The application uses RBAC as the primary coarse-grained authorization mechanism.

Conceptually:

```text
User
  ↓
Roles
  ↓
Allowed capabilities
  ↓
Policy checks
  ↓
Resource/action authorization
```

RBAC answers:

> Is this type of user allowed to attempt this category of operation?

Policies answer:

> Is this specific operation allowed under the current business conditions?

---

# 22. RBAC vs Policy

RBAC and Policy must not be mixed into one component.

Example:

```text
User role = user
```

may establish that the user is allowed to create bookings.

However:

```text
BookingPolicy
```

must determine whether the specific booking is valid.

For example:

* Is the resource available?
* Is the requested time valid?
* Is the user within the weekly booking limit?
* Does the booking require approval?
* Is the resource restricted?
* Is the user allowed to cancel this booking?

Therefore:

```text
RBAC
  ↓
Can this role attempt the action?

Policy
  ↓
Is this specific action valid?
```

---

# 23. Authorization Layers

Authorization should be implemented in multiple layers where appropriate.

Recommended structure:

```text
Request
  ↓
Authentication
  ↓
RBAC
  ↓
Ownership / Scope
  ↓
Policy
  ↓
Service
```

Not every operation requires every layer, but sensitive operations must not rely on only one authorization check.

---

# 24. Authentication Middleware

Protected routes must pass through authentication middleware.

Conceptual responsibility:

```text
AuthMiddleware
    ↓
Check authenticated session
    ↓
Load/resolve current user
    ↓
Verify account is active
    ↓
Continue or reject
```

If the user is not authenticated:

### Web request

Redirect to the login page where appropriate.

### API/AJAX request

Return an authentication error such as:

```http
401 Unauthorized
```

The exact JSON response is defined in:

```text
12-error-response-conventions.md
```

---

# 25. Role Middleware

Role middleware may be used when an entire route group requires a specific role.

Example:

```text
/admin/*
    ↓
AuthMiddleware
    ↓
RoleMiddleware(admin)
```

Supervisor routes may similarly require:

```text
supervisor
```

Role middleware should provide coarse access control.

Business-specific authorization should remain in Policies/Services.

---

# 26. Permission Checks

The application should avoid scattering raw role checks throughout controllers.

Avoid patterns such as:

```php
if ($user['role'] === 'admin') {
    ...
}
```

throughout the entire application.

Instead, authorization should be centralized through appropriate components such as:

* RBAC service
* Authorization service
* Middleware
* Policies

This makes authorization easier to audit and change.

---

# 27. Ownership Authorization

Some operations depend on ownership rather than role.

Example:

A normal user may view:

```text
their own booking
```

but not:

```text
another user's booking
```

The system must therefore verify ownership server-side.

Conceptually:

```text
Current User ID
        ↓
Booking.user_id
        ↓
Match?
   ┌────┴────┐
  Yes        No
   ↓          ↓
Allowed    Denied
```

A client must never be trusted merely because it submits a valid-looking booking ID.

---

# 28. IDOR Protection

The application must protect against Insecure Direct Object Reference (IDOR).

Example attack:

```http
GET /api/bookings/100
```

followed by:

```http
GET /api/bookings/101
GET /api/bookings/102
GET /api/bookings/103
```

The existence of a valid booking ID must not imply authorization to view it.

The server must verify:

1. Authentication.
2. Role.
3. Ownership or authorized scope.
4. Policy/business authorization.

---

# 29. Booking Authorization

Booking authorization must distinguish between:

### Normal user

Can create and manage their own eligible bookings.

### Supervisor

Can perform normal user actions plus authorized approval actions.

### Admin

Can perform authorized system-wide administrative actions.

A user must not be able to:

* Create bookings for another user by changing `user_id`.
* Approve their own pending booking through an API manipulation.
* Modify another user's booking.
* Bypass approval requirements.
* Bypass booking limits.
* Bypass resource restrictions.

The authenticated server-side user identity must be used when creating a booking.

---

# 30. User ID Trust Rule

For normal booking creation, the client must not be trusted to define the booking owner.

For example, this request:

```json
{
  "user_id": 999,
  "resource_id": 10,
  "time_slot_id": 3
}
```

must not cause the server to create a booking for user `999` simply because the field exists.

The server should derive the booking owner from the authenticated session:

```text
authenticated user
        ↓
currentUserId
        ↓
BookingService
        ↓
booking.user_id
```

Administrative operations that intentionally create or manage records for another user must have explicit authorization.

---

# 31. Supervisor Scope

Supervisor authorization must be based on the approval model defined for the resource/booking.

The system must not assume:

```text
Every supervisor can approve every booking
```

unless that is explicitly established as the final business rule.

The authorization model should support future scoping such as:

* Specific resources
* Resource types
* Locations
* Booking categories
* Assigned supervisory responsibilities

The initial implementation may use a simpler supervisor model if required by the project scope.

---

# 32. Approval Authorization

A user must not approve their own booking unless the final business rules explicitly allow it.

Recommended rule:

```text
Booking owner ≠ approving actor
```

where approval is required.

The system must verify:

* Current user is authenticated.
* Current user has appropriate approval authority.
* Booking is in an approvable state.
* Booking belongs to the scope the supervisor/admin can approve.
* Approval has not already been completed.
* Business rules permit the action.

---

# 33. Admin Authorization

Admin operations must be protected at the server level.

The following must not be considered sufficient protection:

* Hiding an admin button.
* Hiding an admin page.
* Checking a role only in JavaScript.
* Disabling an AJAX button.
* Removing an API URL from the UI.

An unauthorized user who directly calls the endpoint must still receive an authorization failure.

---

# 34. API Authorization

Every protected API endpoint must perform appropriate authentication and authorization.

Example:

```text
GET /api/bookings
```

must determine what bookings the current user is allowed to see.

A normal user should receive only their authorized scope.

An admin may receive a wider scope.

The API must never return unrestricted database records simply because the caller knows the endpoint.

---

# 35. AJAX Authorization

AJAX requests are not trusted merely because they originate from the application frontend.

Every AJAX request must be treated as an ordinary HTTP request.

Server-side checks must include, where applicable:

* Authentication
* CSRF
* RBAC
* Ownership
* Policy
* Input validation

---

# 36. Authorization in Controllers

Controllers should remain thin.

A controller may:

1. Receive the request.
2. Resolve the authenticated user.
3. Invoke the appropriate service.
4. Return the response.

Controllers should not contain large amounts of business authorization logic.

Avoid:

```text
Controller
 ├── booking rules
 ├── approval rules
 ├── resource rules
 ├── role rules
 └── database queries
```

Prefer:

```text
Controller
    ↓
Service
    ↓
Policy / Authorization
    ↓
Repository
```

---

# 37. Authorization in Services

Services are responsible for orchestrating application workflows.

A service may invoke:

* RBAC/authorization checks
* Policies
* Repositories
* Transactions
* Events

Sensitive workflows should not rely exclusively on controller-level checks.

This provides defense in depth when the same service is reused by:

* Web controllers
* API controllers
* AJAX endpoints
* CLI/test code

---

# 38. Policy Requirements

Policies should encapsulate business-specific authorization and rules.

Examples:

```text
BookingPolicy
ResourcePolicy
UserPolicy
ApprovalPolicy
```

A Policy may answer questions such as:

```text
Can this user create this booking?
Can this user cancel this booking?
Can this user approve this booking?
Can this user modify this resource?
```

Policies should receive explicit context rather than reading arbitrary global state.

---

# 39. Authorization Context

Where necessary, authorization checks should receive a clear context.

Conceptually:

```text
AuthorizationContext
    ├── current user
    ├── roles
    ├── action
    ├── target resource
    └── additional business context
```

The exact implementation is defined later in:

```text
09-component-contracts.md
```

---

# 40. Authentication vs Authorization Errors

The system must distinguish:

### Unauthenticated

The user has not established a valid authenticated session.

Response:

```http
401 Unauthorized
```

### Authenticated but unauthorized

The user is authenticated but does not have permission.

Response:

```http
403 Forbidden
```

Example:

```text
User tries to access admin endpoint
```

The user is authenticated, but lacks authorization.

Therefore:

```text
401 = Who are you?
403 = You are known, but not allowed.
```

---

# 41. Not Found vs Forbidden

For sensitive resources, the application may intentionally return a generic not-found response rather than revealing the existence of an object the user cannot access.

Example:

```text
User requests another user's private booking.
```

The final behavior must be standardized in:

```text
12-error-response-conventions.md
```

The important requirement is that authorization must not be bypassed to determine object visibility.

---

# 42. Role Retrieval

Roles should be retrieved through a dedicated authorization/RBAC component rather than repeated ad-hoc SQL queries throughout controllers.

Conceptually:

```text
User ID
  ↓
UserRoleRepository
  ↓
Roles
  ↓
Authorization/RBAC service
```

The application should provide a consistent way to ask:

```text
Does the current user have role X?
```

and:

```text
Does the current user have any/all of roles X, Y, Z?
```

---

# 43. Role Naming

Role identifiers should be stable machine-readable values.

Recommended:

```text
user
supervisor
admin
```

These identifiers should be treated as system constants/data values rather than arbitrary display labels.

Display names may be localized separately:

```text
user       → User
supervisor → Supervisor
admin      → Administrator
```

---

# 44. Role Storage

Roles must be stored in a dedicated `roles` table.

User-role assignments must be stored in a dedicated junction table:

```text
user_roles
```

Recommended conceptual structure:

```text
users
-----
id
...

roles
-----
id
name
...

user_roles
----------
user_id
role_id
...
```

A unique constraint should prevent duplicate assignments.

---

# 45. Referential Integrity

The database must enforce referential integrity between:

```text
user_roles.user_id → users.id
user_roles.role_id → roles.id
```

Deletion behavior must be explicitly defined in the database specification.

The implementation must prevent orphaned role assignments.

---

# 46. Deleting Users

User deletion must be treated carefully because users may own:

* Bookings
* Notifications
* Audit records
* Other historical records

The default approach should be to **deactivate** users rather than physically delete them when historical references must be preserved.

If hard deletion is supported for administrative purposes, its referential and audit implications must be explicitly specified.

---

# 47. Administrative User Management

Administrators may manage user accounts through an administrative interface.

At minimum, the admin interface should support:

* List users
* Search users
* Filter users
* View user
* Create user if applicable
* Update user
* Activate/deactivate user
* Assign roles
* Remove roles where permitted

Sensitive operations must require appropriate authorization.

---

# 48. Self-Management Restrictions

A user may manage permitted personal information.

However, users must not be able to modify security-sensitive fields through ordinary self-service endpoints unless explicitly supported.

Examples:

* Roles
* Account status
* Administrative privileges
* Audit records

These require elevated authorization.

---

# 49. Account Status and Authorization

Authorization must consider account status.

A user whose account becomes inactive must not remain functionally authorized merely because an old session contains a previously valid user ID.

Protected requests should verify that the account remains active.

Conceptually:

```text
Session
   ↓
User lookup
   ↓
Account status
   ↓
Active?
 ┌─┴─┐
Yes  No
 ↓    ↓
Next  Reject
```

---

# 50. CSRF Relationship

Authentication and RBAC do not replace CSRF protection.

State-changing browser requests must use the application's CSRF protection mechanism.

Examples:

```text
POST
PUT
PATCH
DELETE
```

The final CSRF implementation is defined by the core/security specification.

Authorization must occur independently of CSRF validation.

---

# 51. Validation Relationship

Validation verifies that request data is structurally valid.

Authorization verifies that the user is allowed to perform the operation.

These concerns must remain separate.

Example:

```text
resource_id = "abc"
```

may fail validation.

Whereas:

```text
resource_id = 10
```

may pass validation but still fail authorization.

Therefore:

```text
Validation ≠ Authorization
```

---

# 52. Security Requirements

The user/role system must protect against at least:

* Credential theft through plaintext password storage
* Session fixation
* Session hijacking risks
* Privilege escalation
* Role tampering
* IDOR
* Unauthorized role assignment
* Unauthorized account modification
* Unauthorized approval
* Authentication bypass
* API authorization bypass
* AJAX authorization bypass
* Client-side-only authorization
* User ID spoofing

---

# 53. Privilege Escalation Prevention

The application must prevent users from modifying request data to gain additional privileges.

Examples of forbidden client-side manipulation:

```json
{
  "role": "admin"
}
```

```json
{
  "is_admin": true
}
```

```json
{
  "user_id": 1
}
```

The server must derive security-sensitive values from trusted server-side state.

---

# 54. Mass Assignment Protection

Administrative and user update endpoints must explicitly define which fields are writable.

The application must not blindly map every request field to a database record.

For example:

```text
PATCH /api/users/15
```

must not allow a normal user to submit:

```json
{
  "role": "admin",
  "status": "active"
}
```

unless the authenticated actor has explicit authorization for those fields.

---

# 55. Authorization Decision Rule

For a protected operation, the system should conceptually evaluate:

```text
Authenticated?
    ↓
Account active?
    ↓
Required role?
    ↓
Ownership/scope valid?
    ↓
Policy allows action?
    ↓
Operation permitted
```

A failure at any required stage must stop the operation.

---

# 56. Authorization Must Be Server-Side

The browser is considered untrusted.

The following are never security boundaries:

* HTML visibility
* JavaScript checks
* Disabled buttons
* Hidden navigation links
* Frontend route guards
* AJAX URL obscurity
* Request payload values

All security decisions must be enforced by the PHP backend.

---

# 57. Frontend Role Awareness

The frontend may use roles to improve UX.

For example:

```text
admin → show Admin menu
supervisor → show Approval menu
user → show My Bookings
```

However, this is only presentation logic.

The backend must independently enforce the same authorization rules.

---

# 58. Navigation and Access

The UI should avoid displaying navigation options that the current user cannot use.

This improves usability but does not replace authorization.

Example:

```text
Admin
 ├── Users
 ├── Resources
 ├── Policies
 └── Reports
```

should not be displayed to a normal user.

Nevertheless:

```text
GET /admin/users
```

must still be rejected server-side if manually requested.

---

# 59. Authorization Matrix

The following is the baseline high-level authorization matrix.

| Capability                        | User |     Supervisor     | Admin |
| --------------------------------- | :--: | :----------------: | :---: |
| Login                             |  Yes |         Yes        |  Yes  |
| Logout                            |  Yes |         Yes        |  Yes  |
| View own profile                  |  Yes |         Yes        |  Yes  |
| Manage own permitted profile data |  Yes |         Yes        |  Yes  |
| View resources                    |  Yes |         Yes        |  Yes  |
| View availability                 |  Yes |         Yes        |  Yes  |
| Create booking                    |  Yes |         Yes        |  Yes  |
| View own bookings                 |  Yes |         Yes        |  Yes  |
| Cancel own eligible booking       |  Yes |         Yes        |  Yes  |
| View own notifications            |  Yes |         Yes        |  Yes  |
| Mark own notifications read       |  Yes |         Yes        |  Yes  |
| Approve authorized bookings       |  No  |         Yes        |  Yes  |
| Reject authorized bookings        |  No  |         Yes        |  Yes  |
| View system-wide bookings         |  No  |       Scoped       |  Yes  |
| Manage users                      |  No  |         No         |  Yes  |
| Assign roles                      |  No  |         No         |  Yes  |
| Activate/deactivate users         |  No  |         No         |  Yes  |
| Manage resource types             |  No  |         No         |  Yes  |
| Manage locations                  |  No  |         No         |  Yes  |
| Manage resources                  |  No  |         No         |  Yes  |
| Manage time slots                 |  No  |         No         |  Yes  |
| Manage policies                   |  No  |         No         |  Yes  |
| View audit logs                   |  No  | Scoped if required |  Yes  |
| View system reports               |  No  |       Scoped       |  Yes  |
| Export system-wide reports        |  No  |       Scoped       |  Yes  |
| Manage system settings            |  No  |         No         |  Yes  |

`Scoped` means access is determined by the applicable supervisor/report/resource policy rather than automatically granting unrestricted access.

---

# 60. Authorization Matrix vs Policy

The matrix above defines broad capabilities.

It does not replace detailed policies.

For example:

```text
User = Yes
Create Booking
```

does not mean every booking is allowed.

The Booking Policy may still reject the request because:

* Resource is unavailable.
* Time slot is invalid.
* Weekly limit is exceeded.
* Resource requires approval.
* User is inactive.
* Booking conflicts with another booking.
* Other business rules fail.

---

# 61. Recommended Authorization Components

The implementation should provide the following conceptual components:

```text
AuthService
AuthMiddleware
RoleMiddleware
AuthorizationService
UserRepository
RoleRepository
UserRoleRepository
UserPolicy
BookingPolicy
ApprovalPolicy
ResourcePolicy
```

The exact class names may be finalized in `09-component-contracts.md`.

---

# 62. AuthService Responsibilities

`AuthService` should handle authentication-related workflows such as:

* Authenticate credentials.
* Verify password.
* Verify account status.
* Create authenticated session.
* Resolve current user.
* Logout.

It should not contain unrelated business rules such as booking policy.

---

# 63. AuthorizationService Responsibilities

An authorization component should provide a consistent abstraction for questions such as:

```text
hasRole(user, role)
hasAnyRole(user, roles)
hasAllRoles(user, roles)
authorize(user, action, subject)
```

The exact API is defined later.

Its responsibility is authorization, not database CRUD.

---

# 64. UserRepository Responsibilities

`UserRepository` is responsible for persistence operations involving users.

Examples:

* Find user by ID.
* Find user by username.
* Find user by email.
* Create user.
* Update user.
* Change account status.
* Search users.

It should not contain:

* Password authentication workflows.
* Booking policies.
* Role authorization decisions.

---

# 65. RoleRepository Responsibilities

`RoleRepository` handles role persistence.

Examples:

* Find role.
* Find role by name.
* List roles.
* Create/update roles if role management is supported.

The initial system should seed the required roles.

---

# 66. UserRoleRepository Responsibilities

`UserRoleRepository` handles assignments between users and roles.

Examples:

* Get roles for user.
* Assign role.
* Remove role.
* Check role assignment.
* Replace user roles where authorized.

It should enforce uniqueness and rely on database constraints where appropriate.

---

# 67. Authorization Flow Example — User Booking

```text
POST /api/bookings
        ↓
Authentication
        ↓
Current user resolved
        ↓
BookingValidator
        ↓
BookingService
        ↓
RBAC / authorization
        ↓
BookingPolicy
        ↓
Availability
        ↓
Transaction
        ↓
Create booking
```

The request cannot select another user as the owner through a manipulated `user_id`.

---

# 68. Authorization Flow Example — Admin User Management

```text
POST /api/admin/users
        ↓
Authentication
        ↓
Admin role check
        ↓
UserValidator
        ↓
UserService
        ↓
Create/update user
        ↓
Audit event
        ↓
Response
```

A normal user must fail before the administrative operation executes.

---

# 69. Authorization Flow Example — Supervisor Approval

```text
POST /api/approvals/{id}/approve
        ↓
Authentication
        ↓
Supervisor/Admin authorization
        ↓
ApprovalPolicy
        ↓
Load approval
        ↓
Verify scope
        ↓
Verify state
        ↓
Transaction
        ↓
Approve booking
        ↓
Commit
        ↓
Dispatch event
```

The approval operation must be atomic and protected against repeated or unauthorized approval.

---

# 70. Audit Requirements

Security-sensitive authorization operations should be auditable.

At minimum, the system should be capable of recording important events such as:

* Login success/failure where appropriate.
* Logout where appropriate.
* User activation/deactivation.
* Role assignment.
* Role removal.
* Administrative user modification.
* Booking approval/rejection.
* Other privileged operations.

The detailed audit specification is defined separately.

---

# 71. Error Handling

Authorization failures must use a consistent application response structure.

Examples:

### Authentication failure

```http
401 Unauthorized
```

### Authorization failure

```http
403 Forbidden
```

### Invalid request

```http
422 Unprocessable Entity
```

### Missing protected resource

```http
404 Not Found
```

Exact response bodies and error codes are defined by:

```text
12-error-response-conventions.md
```

---

# 72. Security Logging

Security logs must not expose:

* Plaintext passwords
* Password hashes
* Session IDs
* CSRF tokens
* Authentication secrets
* Sensitive request credentials

Logs should contain enough information for auditing without becoming a source of credential leakage.

---

# 73. Testing Requirements

The authorization system must be tested independently from UI behavior.

## 73.1 Authentication Tests

Test:

* Valid login.
* Invalid password.
* Unknown username/email.
* Inactive account.
* Successful logout.
* Session invalidation.
* Current-user endpoint.

---

## 73.2 Role Tests

Test:

* User has expected role.
* Supervisor has expected role.
* Admin has expected role.
* Multiple roles work correctly.
* Duplicate role assignment is prevented.
* Unauthorized role assignment fails.

---

## 73.3 Authorization Tests

Test:

* User cannot access admin endpoints.
* User cannot access supervisor approval endpoints.
* Supervisor cannot perform admin-only operations.
* Admin can access authorized administrative operations.
* Unauthenticated requests are rejected.
* Inactive users are rejected.

---

## 73.4 Ownership Tests

Test:

* User can view own booking.
* User cannot view another user's booking.
* User can cancel own eligible booking.
* User cannot cancel another user's booking.
* User cannot modify another user's booking.

---

## 73.5 IDOR Tests

Test direct manipulation of:

```text
user IDs
booking IDs
resource IDs
approval IDs
notification IDs
```

The server must enforce authorization regardless of whether the attacker knows a valid identifier.

---

## 73.6 Privilege Escalation Tests

Test attempts to submit:

```json
{
  "role": "admin"
}
```

or equivalent privilege-changing fields.

The request must be rejected unless the actor has explicit administrative authority.

---

# 74. Acceptance Criteria

This specification is considered implemented when:

* Users can authenticate securely.
* Passwords are never stored in plaintext.
* Sessions are securely established and destroyed.
* Inactive accounts cannot authenticate or use protected functionality.
* The three required roles exist.
* User-role assignments are persisted correctly.
* RBAC is enforced server-side.
* Admin endpoints reject non-admin users.
* Supervisor endpoints reject unauthorized users.
* Ownership checks prevent cross-user access.
* IDOR attacks are blocked.
* Client-provided user IDs cannot override the authenticated user.
* Privilege escalation through request parameters is prevented.
* API and AJAX requests receive consistent authorization enforcement.
* Authentication and authorization failures use consistent response conventions.
* Security-sensitive role/account operations are auditable.
* Authorization rules are not duplicated throughout controllers.
* Business-specific rules remain in Policies/Services.

---

# 75. Dependencies

This document depends on:

```text
01-functional-requirements.md
```

It will be used by:

```text
03-resources-time-slots-booking.md
04-approval-notification-email.md
06-database-specification.md
08-application-architecture.md
09-component-contracts.md
10-api-ajax-contract.md
12-error-response-conventions.md
13-dependency-graph.md
```

---

# 76. Implementation Order

The implementation should follow this dependency order:

```text
Database
  ↓
User / Role tables
  ↓
UserRepository
RoleRepository
UserRoleRepository
  ↓
Session infrastructure
  ↓
AuthService
  ↓
Authentication middleware
  ↓
Authorization / RBAC
  ↓
Role middleware
  ↓
Policies
  ↓
Protected application features
```

Authentication and RBAC must be available before implementing protected business workflows.

---

# 77. Design Principles

The implementation must follow these principles:

### Principle 1 — Never trust the client

Client-provided role, user ID, permission, or ownership information must not be trusted.

### Principle 2 — Authentication and authorization are separate

Knowing who the user is does not mean the user is authorized.

### Principle 3 — RBAC is coarse-grained

Roles determine broad capabilities.

### Principle 4 — Policies handle business rules

Specific business authorization belongs in Policies.

### Principle 5 — Server-side enforcement is mandatory

Frontend restrictions are UX only.

### Principle 6 — Protect object ownership

Users may access only objects within their authorized scope.

### Principle 7 — Avoid authorization duplication

Centralize authorization logic through middleware, RBAC, Policies, and Services.

### Principle 8 — Prefer deactivation over destructive deletion

Historical records should remain meaningful.

### Principle 9 — Security-sensitive operations are auditable

Privileged changes should leave an audit trail.

### Principle 10 — Authorization must survive direct API access

A user bypassing the frontend must still encounter the same security rules.

---

# 78. Final Baseline

The Campus Service Booking System uses the following authorization architecture:

```text
                    ┌──────────────┐
                    │    Request   │
                    └──────┬───────┘
                           │
                           ▼
                  ┌─────────────────┐
                  │ Authentication  │
                  └────────┬────────┘
                           │
                           ▼
                    ┌────────────┐
                    │    User    │
                    └─────┬──────┘
                          │
                          ▼
                    ┌────────────┐
                    │   Roles    │
                    └─────┬──────┘
                          │
                          ▼
                  ┌─────────────────┐
                  │      RBAC       │
                  └────────┬────────┘
                           │
                           ▼
                  ┌─────────────────┐
                  │ Ownership/Scope │
                  └────────┬────────┘
                           │
                           ▼
                  ┌─────────────────┐
                  │     Policy      │
                  └────────┬────────┘
                           │
                           ▼
                  ┌─────────────────┐
                  │     Service     │
                  └────────┬────────┘
                           │
                           ▼
                  ┌─────────────────┐
                  │   Repository    │
                  └────────┬────────┘
                           │
                           ▼
                      PostgreSQL
```

The fundamental rule is:

```text
Authentication identifies the actor.
RBAC determines broad capability.
Ownership/scope determines accessible objects.
Policy determines business authorization.
Service executes the workflow.
Repository persists the result.
```

This model is the baseline authorization architecture for the remainder of the project.
