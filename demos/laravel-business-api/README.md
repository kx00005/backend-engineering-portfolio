# Laravel Business API

A portfolio-grade, API-first business management backend built as an independent demonstration project.

> **Project status:** Architecture and implementation specification  
> **Project type:** Independent demo — not a client delivery  
> **Primary objective:** Demonstrate practical backend engineering, API design, authorization, tenant isolation, data integrity, and test discipline.

## Product scenario

A small business platform where multiple organizations manage their customers and projects through a REST API. A user may belong to more than one organization, and data must remain isolated between organizations.

The domain is intentionally familiar. The engineering quality is the demonstration: authorization boundaries, safe tenant scoping, relational integrity, validation, auditability, and predictable API behavior.

## Planned technology

| Area | Choice |
|---|---|
| Framework | Laravel 13 |
| Runtime | PHP 8.3+ |
| Authentication | Laravel Sanctum personal access tokens |
| Database | PostgreSQL |
| Local environment | Docker Compose |
| Automated tests | PHPUnit |
| API contract | OpenAPI 3.1 |
| Architecture | Modular monolith, organized around business capabilities |

Laravel 13 requires PHP 8.3 or newer. The official support policy lists security fixes through 17 March 2028. See the [Laravel 13 release notes](https://laravel.com/docs/13.x/releases).

## MVP capabilities

1. **Identity and authentication**
   - Register, log in, log out, and retrieve the current user.
   - Issue and revoke personal access tokens.
2. **Organizations and memberships**
   - Create an organization; its creator becomes the owner.
   - Support owner, admin, and member roles.
   - Allow a user to belong to multiple organizations.
3. **Customer management**
   - Create, list, view, update, and archive customers.
   - Search, filter, sort, and paginate results.
4. **Project management**
   - Create, list, view, update, and archive projects.
   - Optionally associate a project with a customer in the same organization.
   - Filter by status and customer.
5. **Audit trail**
   - Record important business mutations with actor, organization, action, subject, and timestamp.

## Engineering requirements

- Every tenant-owned query must be scoped to the organization in the route context.
- Policies must authorize actions; hiding a UI control is not an authorization strategy.
- Cross-organization resource access must fail safely and be covered by tests.
- Mutations involving multiple records must use database transactions.
- Database constraints must reinforce application-level validation.
- List endpoints must paginate and validate filter/sort parameters.
- API responses, validation errors, and HTTP status codes must be documented.
- Tests must cover both allowed and denied access paths.
- Secrets must remain in environment variables and must never be committed.

## Repository guide

- [Architecture](docs/architecture.md)
- [Database design](docs/database-design.md)
- [API contract](docs/api-contract.md)
- [Implementation plan and acceptance criteria](docs/implementation-plan.md)

## Local setup

The runnable application and Docker Compose configuration will be added during implementation. This README will be updated with verified setup commands after the first working build.

## Scope boundaries

The MVP does not include billing, subscriptions, file uploads, a frontend dashboard, a complex approval engine, or a full invitation/email workflow. Those features would add breadth without strengthening the first demonstration enough to justify the implementation cost.

## Quality bar

A feature is not complete merely because its happy path works. It must include authorization, validation, failure behavior, relevant database constraints, automated tests, and documentation.
