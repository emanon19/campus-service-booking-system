# 05 — Application Exceptions

## 1. Purpose

This document defines the application's exception architecture.

The exception system provides a typed mechanism for communicating expected application failures between layers without coupling business logic to HTTP responses.

The exception architecture follows the dependency rules defined in:

`04-application-dependency-rules.md`

---

## 2. Core Principle

Application exceptions communicate application meaning.

They do not generate HTTP responses.

The standard flow is:

```text
Application operation
        ↓
Application Exception
        ↓
Exception Handler
        ↓
HTTP Response