# Laravel Business API — Application

This directory contains the runnable Laravel application source.

## Requirements

- Docker Desktop (or Docker Engine + Compose)
- No local PHP or Composer installation is required when using the provided container

## Start

From this directory, create the local environment file first:

```bash
cp .env.example .env
docker compose up --build -d
docker compose exec app php artisan key:generate
docker compose exec app php artisan migrate
```

Health check:

```bash
curl http://localhost:8080/api/v1/health
```

Run tests:

```bash
docker compose exec app ./vendor/bin/phpunit
```

The current branch includes the Laravel application foundation, PostgreSQL schema, Sanctum token authentication, organization creation, organization membership middleware, tenant-scoped customer and project endpoints, audit events for customer/project mutations, and initial feature tests. Runtime verification is still pending; do not treat these features as release-ready until the Docker setup and CI test suite pass.

## Local credentials

The Compose database credentials are disposable local-development values only. Do not reuse them outside a local environment. Never commit a real .env file or production credentials.
