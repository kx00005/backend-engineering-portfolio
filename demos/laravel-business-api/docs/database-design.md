# Database Design

## 1. Design assumptions

- PostgreSQL is the primary relational database.
- A user may belong to multiple organizations.
- Customers and projects belong to exactly one organization.
- A project may optionally reference a customer, but both must belong to the same organization.
- Organization membership controls access to tenant data.
- Archiving is preferred to hard deletion for business records in the MVP.

## 2. Tables

### users

| Column | Type | Notes |
|---|---|---|
| id | bigint | Primary key |
| name | varchar | Required |
| email | varchar | Unique |
| password | varchar | Hashed |
| email_verified_at | timestamp, nullable | Laravel convention |
| created_at / updated_at | timestamps | |

Sanctum's `personal_access_tokens` table stores token hashes, not plaintext tokens.

### organizations

| Column | Type | Notes |
|---|---|---|
| id | bigint | Primary key |
| name | varchar | Required |
| slug | varchar | Unique |
| status | varchar | active / archived |
| created_at / updated_at | timestamps | |

### organization_memberships

| Column | Type | Notes |
|---|---|---|
| id | bigint | Primary key |
| organization_id | bigint | Foreign key |
| user_id | bigint | Foreign key |
| role | varchar | owner / admin / member |
| joined_at | timestamp | Required |
| created_at / updated_at | timestamps | |

Constraints:
- Unique pair `(organization_id, user_id)`.
- Index `(user_id, organization_id)` for membership lookup.
- Enforce at most one owner per organization in application logic and tests; ownership transfer is outside the first MVP.

### customers

| Column | Type | Notes |
|---|---|---|
| id | bigint | Primary key |
| organization_id | bigint | Foreign key |
| name | varchar | Required |
| email | varchar, nullable | Contact email |
| phone | varchar, nullable | Contact phone |
| status | varchar | active / inactive |
| notes | text, nullable | Non-sensitive business notes |
| created_at / updated_at | timestamps | |
| deleted_at | timestamp, nullable | Soft delete/archive strategy |

Constraints and indexes:
- Index `(organization_id, status)`.
- Index `(organization_id, created_at)`.
- If customer email must be unique per organization, use a tenant-scoped unique constraint that accounts for nullable email semantics.

### projects

| Column | Type | Notes |
|---|---|---|
| id | bigint | Primary key |
| organization_id | bigint | Foreign key |
| customer_id | bigint, nullable | Optional same-organization customer |
| name | varchar | Required |
| code | varchar | Tenant-scoped project code |
| description | text, nullable | |
| status | varchar | draft / active / on_hold / completed / cancelled |
| start_date | date, nullable | |
| due_date | date, nullable | |
| created_at / updated_at | timestamps | |
| deleted_at | timestamp, nullable | Soft delete/archive strategy |

Constraints and indexes:
- Unique pair `(organization_id, code)`.
- Index `(organization_id, status)`.
- Index `(organization_id, customer_id)`.
- Ensure a referenced customer belongs to the same organization. Enforce this through a composite foreign key where practical, or through application validation plus a database-safe schema strategy.

### audit_logs

| Column | Type | Notes |
|---|---|---|
| id | bigint | Primary key |
| organization_id | bigint | Foreign key |
| actor_id | bigint, nullable | User who performed the action |
| action | varchar | Stable action key |
| subject_type | varchar | Audited model type |
| subject_id | bigint | Audited record identifier |
| metadata | jsonb | Minimal, allow-listed metadata |
| created_at | timestamp | Append-only |

Indexes:
- `(organization_id, created_at)`.
- `(subject_type, subject_id)`.
- `(actor_id, created_at)`.

## 3. Relationship summary

```text
users
  └──< organization_memberships >── organizations
                                      ├──< customers
                                      ├──< projects >── customers (optional)
                                      └──< audit_logs

users ──< personal_access_tokens
```

## 4. Tenant integrity rules

- `customers.organization_id` is assigned from the route organization, never from client input.
- `projects.organization_id` is assigned from the route organization.
- If `projects.customer_id` is present, the customer must belong to the same organization.
- Every business query must begin from the current organization relationship.
- Unique project codes are scoped to an organization, not globally.
- Membership deletion or role changes must not leave an organization without an owner.

## 5. Migration and test order

1. users and Sanctum token table
2. organizations
3. organization_memberships
4. customers
5. projects
6. audit_logs

Factories and seeders should create at least two organizations with overlapping test users and distinct business records. This allows feature tests to prove tenant isolation rather than only test a single-tenant happy path.
