# API Contract

This document defines the initial endpoint surface. Exact request/response schemas will be captured in the OpenAPI document during implementation.

## Conventions

- Base path: `/api/v1`
- Content type: `application/json`
- Authentication: `Authorization: Bearer <token>` for protected endpoints.
- All timestamps: ISO 8601.
- Collections: paginated.
- Tenant routes are scoped under an organization.
- No request body may select or override the tenant's `organization_id`.

## Authentication

| Method | Endpoint | Auth | Purpose |
|---|---|---|---|
| POST | `/auth/register` | Public | Create user account |
| POST | `/auth/login` | Public | Validate credentials and issue token |
| GET | `/auth/me` | Required | Return current user |
| DELETE | `/auth/token` | Required | Revoke current token |

Registration creates a user only. Organization creation is a separate authenticated operation.

## Organizations and memberships

| Method | Endpoint | Auth | Ability |
|---|---|---|---|
| POST | `/organizations` | Required | Create organization; creator becomes owner |
| GET | `/organizations` | Required | List organizations the user belongs to |
| GET | `/organizations/{organization}` | Required | View organization if member |
| PATCH | `/organizations/{organization}` | Required | Owner/admin update organization |
| GET | `/organizations/{organization}/members` | Required | Owner/admin list members |
| PATCH | `/organizations/{organization}/members/{user}` | Required | Owner/admin change eligible member role |
| DELETE | `/organizations/{organization}/members/{user}` | Required | Owner/admin remove eligible member |

The first MVP does not expose public invitation acceptance. Member creation may be restricted to existing users or seeded demo accounts until a secure invitation workflow is designed.

## Customers

| Method | Endpoint | Auth | Ability |
|---|---|---|---|
| GET | `/organizations/{organization}/customers` | Required | Member+ list customers |
| POST | `/organizations/{organization}/customers` | Required | Owner/admin create |
| GET | `/organizations/{organization}/customers/{customer}` | Required | Member+ view |
| PATCH | `/organizations/{organization}/customers/{customer}` | Required | Owner/admin update |
| DELETE | `/organizations/{organization}/customers/{customer}` | Required | Owner/admin archive |

Supported list parameters:
- `page`, `per_page`
- `search` (name/email)
- `status` (active/inactive)
- `sort` (allow-list: name, created_at, updated_at)
- `direction` (asc/desc)

## Projects

| Method | Endpoint | Auth | Ability |
|---|---|---|---|
| GET | `/organizations/{organization}/projects` | Required | Member+ list |
| POST | `/organizations/{organization}/projects` | Required | Owner/admin/member create |
| GET | `/organizations/{organization}/projects/{project}` | Required | Member+ view |
| PATCH | `/organizations/{organization}/projects/{project}` | Required | Owner/admin/member update |
| DELETE | `/organizations/{organization}/projects/{project}` | Required | Owner/admin archive |

Supported list parameters:
- `page`, `per_page`
- `search` (name/code)
- `status`
- `customer_id`
- `sort` (allow-list: name, code, created_at, due_date)
- `direction` (asc/desc)

## Audit log

| Method | Endpoint | Auth | Ability |
|---|---|---|---|
| GET | `/organizations/{organization}/audit-logs` | Required | Owner/admin list |

Audit records are read-only through the API. Filters are limited to actor, action, subject, and date range.

## Response and error behavior

Use Laravel API Resources for successful responses and a consistent JSON error structure.

| Status | Meaning |
|---|---|
| 200 | Successful read/update |
| 201 | Resource created |
| 202 | Accepted for asynchronous work, if introduced later |
| 204 | Successful deletion/archive with no response body |
| 401 | Missing or invalid authentication |
| 403 | Authenticated but not authorized |
| 404 | Resource not found or not visible in the current tenant |
| 422 | Validation error |
| 429 | Rate limit exceeded |

Validation errors should return field-level details. Cross-tenant resources must not leak existence through different response bodies or error messages.

## Security requirements

- Rate-limit registration and login.
- Never return password hashes or token hashes.
- Never log bearer tokens or passwords.
- Enforce organization membership and resource policies on every protected tenant route.
- Validate all filter/sort inputs against explicit allow-lists.
- Use transactions for organization creation and other multi-record writes.
