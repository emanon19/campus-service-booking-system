# Validator Architecture

## Purpose

Validators validate request/application input before it reaches the Service
layer.

## Contract

```php
ValidatorInterface::validate(array $data): void
````

Valid input returns normally.

Invalid input throws `ValidationException`.

## Responsibility

Validators handle:

* required fields
* data types
* string length
* basic formats
* allowed input values
* field-level validation errors

Validators do not handle:

* business rules
* database queries
* repositories
* authorization
* RBAC
* booking policies
* transactions
* HTTP responses

## Flow

```text
Controller
    ↓
Validator
    ↓
Service
```

## Validation Failure

Validation failures use:

```text
HTTP 422
VALIDATION_ERROR
```

with field-level details supplied through `ValidationException`.

## Reuse

Common validation behavior belongs in:

```text
AbstractValidator
```

Feature-specific validation belongs in dedicated validators, for example:

```text
UserValidator
ResourceValidator
BookingValidator
ApprovalValidator
```

Feature validators are implemented in later feature phases.

## Principle

Validator answers:

> "Is this input structurally and syntactically valid?"

It does not answer:

> "Is this operation allowed?"
