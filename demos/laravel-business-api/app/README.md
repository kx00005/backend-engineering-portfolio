# Laravel Business API — Application

This directory contains the runnable Laravel application source.

## Requirements

- Docker Desktop (or Docker Engine + Compose)
- No local PHP or Composer installation is required when using the provided container

## Start

From this directory:

```bash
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
docker compose exec app php artisan test
```

The initial application foundation and database schema are being implemented incrementally. The health endpoint is the first smoke-test target; authentication and tenant-scoped endpoints are added in subsequent implementation steps.

## Local credentials

The Compose database credentials are disposable local-development values only. Do not reuse them outside a local environment. Never commit a real .env file or production credentials.
