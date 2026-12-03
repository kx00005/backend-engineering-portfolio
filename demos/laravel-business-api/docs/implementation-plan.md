# Implementation Plan

## Phase 0 — Foundation

- [ ] Bootstrap Laravel 13 application on PHP 8.3+.
- [ ] Configure PostgreSQL and Docker Compose.
- [ ] Add health endpoint and environment example.
- [ ] Add formatting/static checks and PHPUnit test command.
- [ ] Add OpenAPI 3.1 baseline.

**Acceptance:** a clean checkout can start through documented Docker commands; migrations run; the test suite runs in the container.

## Phase 1 — Identity and organizations

- [ ] Install/configure Laravel Sanctum.
- [ ] Implement registration, login, current-user, and current-token revocation.
- [ ] Create organization and owner membership in one database transaction.
- [ ] List organizations for the authenticated user.
- [ ] Implement organization membership middleware and Policies.
- [ ] Implement role changes/removal with owner-protection rules.

**Acceptance:** authentication tests pass; users can belong to multiple organizations; non-members cannot access organization routes; an organization cannot be left without an owner through supported operations.

## Phase 2 — Customers and projects

- [ ] Add customer and project migrations, models, factories, and seeders.
- [ ] Implement tenant-scoped CRUD and archive behavior.
- [ ] Add allow-listed search, filters, sorting, and pagination.
- [ ] Validate that a project's customer belongs to the same organization.
- [ ] Add Policies and feature tests for all roles.

**Acceptance:** CRUD, validation, pagination, and tenant-isolation tests pass for both resources.

## Phase 3 — Audit trail

- [ ] Add append-only audit log storage.
- [ ] Record selected create/update/archive and membership events.
- [ ] Add owner/admin read endpoint with filters.
- [ ] Ensure logs omit passwords, tokens, secrets, and unnecessary personal data.

**Acceptance:** important mutations create auditable events; regular members cannot read audit logs; the API exposes no mutation endpoint for audit records.

## Phase 4 — Quality and delivery

- [ ] Complete OpenAPI documentation and sample requests.
- [ ] Add CI workflow for dependencies, tests, and formatting.
- [ ] Add architecture and database diagrams.
- [ ] Add seeded demo data with no real personal information.
- [ ] Verify README commands from a clean environment.
- [ ] Record a short API walkthrough only after the application is runnable.

**Acceptance:** CI passes; a reviewer can clone, configure, run, test, and understand the API without private instructions.

## Test matrix

| Area | Required cases |
|---|---|
| Authentication | valid login, invalid credentials, revoked token, unauthenticated request |
| Organization | create owner membership transactionally, list memberships, prevent non-member access |
| Roles | owner/admin/member allowed and denied actions |
| Tenant isolation | organization A cannot read/update/archive organization B's customer/project |
| Customers | validation, search, filters, pagination, archive |
| Projects | validation, status transitions, customer belongs to same organization |
| Audit | mutation creates event, secrets excluded, member denied access |
| Reliability | transaction rollback on multi-step failure |

## Delivery discipline

Do not mark a phase complete based only on code generation. Run the tests and inspect the resulting files. Record commands and actual results in the project README. Any unverified behavior must be marked as such.
