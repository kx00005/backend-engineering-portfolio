# Architecture

## 1. Architectural style

Use a **modular monolith** with Laravel conventions and clear business-capability boundaries.

This is intentionally not a collection of microservices and not a heavyweight Clean Architecture implementation. One deployable application and one relational database keep the demo easy to run, inspect, and maintain. Business code is grouped by capability, while HTTP concerns remain in Laravel's conventional locations.

## 2. Runtime components

- **HTTP API:** versioned JSON REST API under `/api/v1`.
- **Application:** controllers coordinate requests; Form Requests validate input; Actions contain use-case orchestration; Policies enforce access; API Resources shape responses.
- **Domain/data:** Eloquent models and relationships represent users, organizations, memberships, customers, projects, and audit events.
- **Persistence:** PostgreSQL with foreign keys, unique constraints, and indexes.
- **Authentication:** Laravel Sanctum personal access tokens.
- **Local development:** Docker Compose with an application runtime, web server, and PostgreSQL.

## 3. Proposed code organization

Keep Laravel's framework entry points recognizable:

```text
app/
  Actions/
    Organizations/
    Customers/
    Projects/
  Http/
    Controllers/Api/V1/
    Middleware/
    Requests/Api/V1/
    Resources/Api/V1/
  Models/
  Policies/
  Enums/
  Support/
database/
  factories/
  migrations/
  seeders/
routes/
  api.php
tests/
  Feature/Api/V1/
  Unit/
docs/
```

Avoid creating interfaces, repositories, or service classes where they add no meaningful boundary. Extract a class when it represents a real use case, reusable policy, or non-trivial operation.

## 4. Multi-tenant model

Use a shared database and shared schema. Each tenant-owned record carries an `organization_id`.

A user can belong to multiple organizations through `organization_memberships`. Organization-specific routes establish the tenant context:

```text
/api/v1/organizations/{organization}/customers
/api/v1/organizations/{organization}/projects
```

The request must verify that the authenticated user is a member of the route organization. Resource binding and queries must then remain inside that organization.

**Required safeguards:**

1. Never trust an `organization_id` supplied in a customer/project request body.
2. Resolve tenant-owned resources through the current organization's relationship, not a global model lookup.
3. Apply Policies to every read or mutation that requires authorization.
4. Use composite unique constraints where uniqueness is tenant-specific.
5. Test attempts to read, update, and delete another organization's resources.
6. Keep organization membership changes behind explicit role checks.

Tenant isolation is a security boundary, not just a query convenience.

## 5. Roles and authorization

Initial roles:

- **Owner:** full control of the organization, its members, customers, and projects.
- **Admin:** manage members, customers, and projects; cannot remove or demote the owner.
- **Member:** read customers; read, create, and update projects; cannot manage membership or delete business records.

Policies are the source of truth. Middleware may establish organization membership/context, but individual resource abilities remain in Policies.

## 6. Request lifecycle

For an authenticated tenant request:

1. Authenticate the Sanctum token.
2. Resolve the organization from the route.
3. Verify the user is an active member of that organization.
4. Resolve the resource within the organization's relationship.
5. Validate input with a Form Request.
6. Authorize the requested ability with a Policy.
7. Execute the relevant Action.
8. Persist related mutations and audit records transactionally where appropriate.
9. Return an API Resource with the documented status code.

The exact ordering may vary where Laravel's route binding requires it; the invariant is that no tenant resource is exposed before membership and ownership are enforced.

## 7. Transaction and audit behavior

Use database transactions when an operation changes multiple related records, such as creating an organization and its owner membership.

Audit records should capture:
- organization
- actor (nullable for system actions)
- action key
- subject type and identifier
- minimal structured metadata
- creation timestamp

Do not copy secrets, credentials, full request bodies, or unnecessary personal data into audit metadata. Audit records are append-only through the application API.

## 8. API conventions

- Prefix all endpoints with `/api/v1`.
- Use JSON request and response bodies.
- Use plural resource names.
- Use ISO 8601 timestamps.
- Paginate collection endpoints.
- Validate allowed filter and sort fields; never pass user input directly into SQL identifiers.
- Return consistent validation and authorization errors.
- Use standard HTTP status codes and avoid leaking whether an inaccessible cross-tenant identifier exists.

## 9. Operational safeguards

- Keep credentials in `.env`; commit only `.env.example`.
- Enable Laravel's production-safe configuration and error handling.
- Apply rate limits to authentication endpoints.
- Log request correlation identifiers, but do not log passwords, tokens, or secrets.
- Use database health checks in Docker Compose.
- Run migrations and tests in CI before accepting changes.
