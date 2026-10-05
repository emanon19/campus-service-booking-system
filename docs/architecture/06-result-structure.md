# Result Structure

## 1. Purpose

The `Result` object represents the outcome of an application-layer operation.

It provides a consistent internal structure for successful and unsuccessful
operations without introducing HTTP-specific concerns into the application
layer.

The Result structure exists to keep application logic independent from the
HTTP transport layer.

---

## 2. Class

The Result class is:

```text
App\Core\Result
````

File:

```text
app/Core/Result.php
```

---

## 3. Architectural Role

`Result` is a shared application-level data structure.

It sits between application services and the HTTP/controller layer:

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
Result
    ↓
Controller
    ↓
Response
    ↓
HTTP Response
```

The Service layer may return a `Result` to communicate the outcome of an
operation.

The Controller is responsible for translating that application outcome into
an HTTP `Response`.

---

## 4. Responsibilities

`Result` is responsible for carrying:

* success/failure state
* operation message
* operation data
* structured errors
* optional metadata
* optional application error code

`Result` does not perform business logic.

`Result` does not decide whether an operation is allowed.

`Result` does not access the database.

`Result` does not perform validation.

`Result` does not perform authorization.

---

## 5. What Result Must Not Know About

`Result` must not depend on:

* HTTP status codes
* HTTP headers
* HTTP requests
* HTTP responses
* JSON encoding
* sessions
* controllers
* routers
* middleware
* PDO
* repositories
* database transactions
* HTML
* JavaScript
* AJAX

This prevents the application layer from becoming coupled to the HTTP
transport layer.

---

## 6. Result States

Every `Result` instance represents exactly one of two states:

```text
SUCCESS
FAILURE
```

The state is represented by:

```php
isSuccess(): bool
isFailure(): bool
```

A successful result:

```php
$result->isSuccess() === true;
$result->isFailure() === false;
```

A failed result:

```php
$result->isSuccess() === false;
$result->isFailure() === true;
```

---

## 7. Creating a Successful Result

Successful results are created with:

```php
Result::success(
    mixed $data = null,
    string $message = 'Operation completed successfully.',
    array $meta = []
)
```

Example:

```php
return Result::success(
    data: $booking,
    message: 'Booking created successfully.'
);
```

Another example:

```php
return Result::success(
    data: $resources,
    message: 'Resources retrieved successfully.',
    meta: [
        'total' => count($resources),
    ]
);
```

A successful result has:

```text
success = true
errorCode = null
errors = []
```

---

## 8. Creating a Failure Result

Expected application-level failures may be represented with:

```php
Result::failure(
    string $message,
    string $errorCode,
    array $errors = [],
    mixed $data = null,
    array $meta = []
)
```

Example:

```php
return Result::failure(
    message: 'The requested resource is unavailable.',
    errorCode: 'RESOURCE_NOT_BOOKABLE'
);
```

Another example:

```php
return Result::failure(
    message: 'The booking cannot be created because the selected time slot is unavailable.',
    errorCode: 'BOOKING_CONFLICT'
);
```

A failed result has:

```text
success = false
errorCode != null
```

---

## 9. Result Accessors

The following accessors are provided:

```php
isSuccess(): bool
isFailure(): bool
data(): mixed
message(): string
errors(): array
meta(): array
errorCode(): ?string
```

### 9.1 `isSuccess()`

Returns whether the operation succeeded.

```php
if ($result->isSuccess()) {
    // Continue with successful result.
}
```

### 9.2 `isFailure()`

Returns whether the operation failed.

```php
if ($result->isFailure()) {
    // Handle expected application failure.
}
```

### 9.3 `data()`

Returns the primary operation data.

The type is intentionally `mixed` because different application operations
return different types of data.

Examples:

```text
Booking
Resource
User
array of Resources
array of Bookings
null
```

### 9.4 `message()`

Returns a human-readable application message.

Messages should be suitable for the layer that consumes the Result.

Messages must not expose:

* SQL statements
* database credentials
* stack traces
* internal file paths
* sensitive infrastructure information

### 9.5 `errors()`

Returns structured error details.

This is primarily useful for validation or multiple field-level errors.

Example:

```php
[
    'resource_id' => [
        'Resource is required.'
    ],
    'start_time' => [
        'Start time must be valid.'
    ]
]
```

### 9.6 `meta()`

Returns optional metadata associated with the operation.

Examples:

```php
[
    'page' => 1,
    'per_page' => 20,
    'total' => 125
]
```

or:

```php
[
    'warnings' => [
        'Some optional information was unavailable.'
    ]
]
```

### 9.7 `errorCode()`

Returns the machine-readable application error code.

Successful results return:

```php
null
```

Failed results return a stable error code such as:

```text
VALIDATION_ERROR
RESOURCE_NOT_FOUND
BOOKING_CONFLICT
POLICY_VIOLATION
```

Error codes must use:

```text
UPPER_SNAKE_CASE
```

---

## 10. Error Code Rules

Error codes are machine-readable identifiers.

They must:

* use uppercase letters
* use underscores between words
* remain stable once published
* describe the application condition
* not contain HTTP status numbers
* not contain implementation-specific information

Valid examples:

```text
VALIDATION_ERROR
RESOURCE_NOT_FOUND
RESOURCE_NOT_BOOKABLE
BOOKING_CONFLICT
BOOKING_POLICY_VIOLATION
POLICY_VIOLATION
AUTHENTICATION_REQUIRED
FORBIDDEN
```

Invalid examples:

```text
404
HTTP_404
pdo_error
DatabaseException
something_failed
```

The HTTP status code and application error code are separate concepts.

For example:

```text
HTTP Status:
409

Application Error Code:
BOOKING_CONFLICT
```

---

## 11. Result and HTTP Status Codes

`Result` must not contain an HTTP status code.

For example, this is prohibited:

```php
Result::failure(
    message: 'Booking conflict.',
    errorCode: 'BOOKING_CONFLICT',
    statusCode: 409
);
```

The Result does not know that `BOOKING_CONFLICT` is represented by HTTP 409.

That mapping belongs to the API response layer.

The intended architecture is:

```text
Service
    ↓
Result
    ↓
Controller / API response layer
    ↓
HTTP status code
    ↓
Response
```

---

## 12. Result and Exceptions

`Result` and exceptions have different responsibilities.

They must not be treated as interchangeable mechanisms.

### Result

Use a Result for an expected application outcome where normal application
control flow can continue.

Examples:

* operation succeeded
* search completed with no matching records
* optional operation was not performed
* an application-level decision returned a normal failure

### Exception

Use an exception when the operation cannot proceed normally or an exceptional
failure has occurred.

Examples:

* database failure
* transaction failure
* authentication failure
* authorization failure
* unexpected infrastructure failure
* required resource missing when the operation cannot continue

The exception hierarchy is defined separately in:

```text
docs/architecture/05-application-exceptions.md
```

---

## 13. Result Does Not Replace Exceptions

The application must not convert every exception into a Result.

For example, a database failure should not normally be represented as:

```php
return Result::failure(
    message: 'Database error.',
    errorCode: 'DATABASE_ERROR'
);
```

Instead, the appropriate application exception should be thrown:

```php
throw new DatabaseException(
    'A database error occurred.',
    previous: $exception
);
```

The central exception handling mechanism will then process the exception.

This preserves the distinction between:

```text
Expected application outcome
        ↓
Result
```

and:

```text
Exceptional failure
        ↓
Exception
```

---

## 14. Result and Validation

Validation can use `Result` when validation is designed as a non-exceptional
decision.

For example:

```php
Result::failure(
    message: 'The submitted data is invalid.',
    errorCode: 'VALIDATION_ERROR',
    errors: [
        'email' => [
            'Email is required.'
        ],
        'password' => [
            'Password must be at least 8 characters.'
        ]
    ]
);
```

However, the project's Validator architecture may also throw
`ValidationException` when validation failure should interrupt the normal
application flow.

The final Validator behavior is defined in:

```text
Phase 4.5 — Validator Architecture
Phase 4.6 — Validator Implementation
```

The Result structure does not force Validators to use one mechanism before
those contracts are finalized.

---

## 15. Result and Policies

Policies evaluate business rules.

A Policy may eventually provide a structured decision using Result when the
decision is intentionally treated as a normal application outcome.

Example:

```text
Policy
    ↓
Result::success(...)
```

or:

```text
Policy
    ↓
Result::failure(
    POLICY_VIOLATION
)
```

Alternatively, a Policy may throw a `PolicyViolationException` when violation
must immediately stop the application flow.

The exact Policy behavior is defined in:

```text
Phase 4.9 — Policy Architecture
Phase 4.10 — Policy Engine Foundation
```

Result itself contains no policy logic.

---

## 16. Result and Services

Services are allowed to return `Result`.

Example:

```php
public function createBooking(array $input): Result
{
    // Validate input.
    // Apply business policies.
    // Perform repository operations.
    // Commit transaction.

    return Result::success(
        data: $booking,
        message: 'Booking created successfully.'
    );
}
```

A Service must not return an HTTP Response.

Prohibited:

```php
public function createBooking(array $input): Response
{
    return Response::success(...);
}
```

Correct:

```php
public function createBooking(array $input): Result
{
    return Result::success(...);
}
```

This keeps Services reusable outside HTTP requests.

---

## 17. Result and Controllers

Controllers consume Service results.

Conceptually:

```php
$result = $bookingService->createBooking(
    $request->input()
);
```

The Controller then passes the application outcome to the HTTP response
layer.

Conceptually:

```text
Service
    ↓
Result
    ↓
Controller
    ↓
HTTP Response
```

The Controller must not recreate business logic based on the Result.

It should perform transport-level responsibilities only.

---

## 18. Result and Response

`Result` and `Response` are separate structures.

### Result

```text
Application layer
```

### Response

```text
HTTP transport layer
```

The current `Response` implementation remains responsible for constructing
and sending HTTP responses.

The final relationship will be established during:

```text
Phase 4.4 — API Response Contract
```

At that stage, the application will define how:

```text
Result
```

is converted into:

```text
Response
```

without introducing HTTP dependencies into `Result`.

---

## 19. API Response Mapping

The API contract defined by the project is:

### Success

```json
{
    "success": true,
    "data": {}
}
```

### Error

```json
{
    "success": false,
    "error": {
        "code": "ERROR_CODE",
        "message": "Human-readable message.",
        "details": {}
    }
}
```

The Result structure provides the application-layer information required for
this mapping.

For example:

```text
Result
├── success
├── data
├── message
├── errors
├── meta
└── errorCode
```

will eventually be mapped by the HTTP/API layer.

`Result` itself must not generate this JSON.

---

## 20. Immutability

Result instances are immutable.

The constructor is private.

Instances are created through:

```php
Result::success(...)
Result::failure(...)
```

The internal properties are declared `readonly`.

Therefore, once created, the Result cannot be modified.

This prevents accidental mutation when a Result is passed between application
components.

---

## 21. Metadata Rules

Metadata is optional.

Metadata should contain contextual information that does not belong in the
primary operation data.

Good examples:

```php
[
    'page' => 1,
    'per_page' => 20,
    'total' => 100
]
```

```php
[
    'warnings' => [
        'Some optional information was unavailable.'
    ]
]
```

Metadata must not be used to bypass other architectural contracts.

For example, the following is prohibited:

```php
[
    'http_status' => 409
]
```

because HTTP status belongs to the HTTP response layer.

Likewise, this is prohibited:

```php
[
    'sql' => 'SELECT * FROM users'
]
```

because SQL belongs to the persistence layer and must not be exposed through
application results.

---

## 22. Data Rules

The `data` property contains the primary result of the operation.

Examples:

### Single entity

```php
data: $booking
```

### Collection

```php
data: $bookings
```

### Scalar value

```php
data: $count
```

### No data

```php
data: null
```

The Result class does not impose entity-specific structures.

Those structures are defined by the relevant application contract.

---

## 23. Error Details Rules

The `errors` property contains structured error information.

It should be used when additional details are required to understand or
correct the failure.

Example:

```php
errors: [
    'resource_id' => [
        'Resource is required.'
    ],
    'time_slot_id' => [
        'Time slot is invalid.'
    ]
]
```

Error details must not expose:

* stack traces
* SQL
* PDO errors
* filesystem paths
* environment variables
* passwords
* secrets
* internal debugging information

---

## 24. Security Rules

Result must never expose sensitive infrastructure information.

The following must never be placed into a client-facing Result:

```text
Database credentials
Environment variables
Passwords
Session identifiers
Authentication secrets
CSRF secrets
SQL statements
Stack traces
Filesystem paths
Internal server configuration
```

The API layer must also ensure that only appropriate Result information is
exposed to clients.

---

## 25. Dependency Rules

`App\Core\Result` is a low-level shared application structure.

It must have no dependencies on higher application layers.

### Allowed

```text
Application code → Result
Service → Result
Controller → Result
Policy → Result
Validator → Result
```

### Forbidden

```text
Result → Service
Result → Repository
Result → Controller
Result → Request
Result → Response
Result → Router
Result → Database
Result → PDO
```

The dependency direction must always point toward lower-level stable
structures.

---

## 26. Relationship With Application Exceptions

The application exception hierarchy remains authoritative for exceptional
failures.

The current exception architecture includes:

```text
AppException
├── AuthenticationException
├── AuthorizationException
├── BadRequestException
├── ConflictException
├── DatabaseException
├── InternalServerException
├── MethodNotAllowedException
├── NotFoundException
├── PolicyViolationException
├── ServiceUnavailableException
├── TransactionException
└── ValidationException
```

The exact implementation and error-code mapping are defined in:

```text
docs/architecture/05-application-exceptions.md
```

Result does not replace this hierarchy.

---

## 27. Example: Successful Booking

Conceptual flow:

```text
POST /api/bookings
        ↓
BookingController
        ↓
BookingValidator
        ↓
BookingService
        ↓
BookingPolicy
        ↓
BookingRepository
        ↓
Database
        ↓
Result::success()
        ↓
BookingController
        ↓
Response
```

Example Result:

```php
return Result::success(
    data: $booking,
    message: 'Booking created successfully.'
);
```

---

## 28. Example: Booking Conflict

Conceptual flow:

```text
POST /api/bookings
        ↓
BookingController
        ↓
BookingService
        ↓
BookingPolicy
        ↓
Conflict detected
        ↓
Result::failure()
        ↓
Controller / API layer
        ↓
HTTP 409
```

Example:

```php
return Result::failure(
    message: 'The selected resource is already booked.',
    errorCode: 'BOOKING_CONFLICT'
);
```

The Result itself does not contain:

```text
409
```

The API response layer determines the HTTP status.

---

## 29. Example: Database Failure

Conceptual flow:

```text
Service
    ↓
Repository
    ↓
Database failure
    ↓
DatabaseException
    ↓
ExceptionHandler
    ↓
HTTP 500
```

This should not normally become:

```text
Result::failure()
```

because the database failure is exceptional rather than a normal business
outcome.

---

## 30. Example: Validation Failure

Conceptual flow:

```text
Controller
    ↓
Validator
    ↓
Invalid input
    ↓
ValidationException
    ↓
ExceptionHandler
    ↓
HTTP 422
```

The final Validator contract will determine whether validation failures are
represented through exceptions or Result objects in each relevant context.

---

## 31. Current Scope

Phase 4.3 establishes:

* the Result class
* Result success state
* Result failure state
* Result data
* Result message
* Result errors
* Result metadata
* Result error codes
* Result immutability
* Result/application-layer separation
* Result/Exception separation
* Result/Response separation

---

## 32. Out of Scope

Phase 4.3 does not implement:

* API JSON formatting
* HTTP status mapping
* Controller integration
* Validator implementation
* Policy implementation
* Repository implementation
* Service implementation
* AJAX response handling
* frontend error handling

These belong to later phases.

---

## 33. Next Phase

The next task is:

```text
Phase 4.4 — API Response Contract
```

Phase 4.4 will define and implement the mapping between the application-level
Result structure and the HTTP/API response structure.

The target API envelopes are:

### Success

```json
{
    "success": true,
    "data": {}
}
```

### Error

```json
{
    "success": false,
    "error": {
        "code": "ERROR_CODE",
        "message": "Human-readable message.",
        "details": {}
    }
}
```

HTTP status codes will be handled at the HTTP response layer and will not be
added to the Result object.

---

## 34. Architectural Principle

The central rule of this component is:

```text
Result describes WHAT happened.

Response describes HOW that result is transported over HTTP.
```

Therefore:

```text
Service → Result
Controller → Response
```

and never:

```text
Service → HTTP Response
```

This separation must remain throughout the project.

```
```
