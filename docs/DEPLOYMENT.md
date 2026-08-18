# Deployment Guide

> **Status:** Stub — deployment configuration added in Phase 21+.

## Overview

Each microservice is independently deployable via Docker containers. The platform supports local development (Docker Compose), CI/CD pipelines, and Kubernetes orchestration.

## Deployment Targets

| Environment | Method | Phase |
|-------------|--------|-------|
| Local | Docker Compose | 2 |
| CI/CD | GitHub Actions | 21 |
| Production | Kubernetes | 22 |

## Container Architecture

Each service includes:

- `Dockerfile` — Multi-stage build (PHP-FPM + Nginx or standalone)
- `.env` — Environment-specific configuration
- Health check endpoint (`/health`)
- Prometheus scrape endpoint on the gateway (`/metrics`, Phase 20)

Local dashboards: Grafana http://localhost:3002 (see [MONITORING.md](MONITORING.md)).

## Docker Compose (Local)

> Available after Phase 2.

```bash
docker compose up -d
```

Services communicate on a private Docker network. Only the API Gateway and frontend apps expose public ports.

## Service Ports (Planned)

| Service | Internal Port | Public |
|---------|--------------|--------|
| api-gateway | 8000 | Yes |
| auth-service | 8001 | No |
| user-service | 8002 | No |
| catalog-service | 8003 | No |
| inventory-service | 8004 | No |
| cart-service | 8005 | No |
| order-service | 8006 | No |
| payment-service | 8007 | No |
| shipping-service | 8008 | No |
| coupon-service | 8009 | No |
| review-service | 8010 | No |
| notification-service | 8011 | No |
| search-service | 8012 | No |
| media-service | 8013 | No |
| analytics-service | 8014 | No |
| customer-web | 3000 | Yes |
| admin-dashboard | 3001 | Yes |

## Environment Variables

Secrets are managed through environment variables. Never commit:

- `.env` files
- API keys
- Database passwords
- JWT secrets
- Payment gateway secrets

## Database Migrations

Each service runs its own migrations independently:

```bash
docker compose exec auth-service php artisan migrate
```

## Related Documentation

- [ARCHITECTURE.md](../ARCHITECTURE.md) — System design
- [DEVELOPMENT.md](DEVELOPMENT.md) — Local setup
- [SECURITY.md](SECURITY.md) — Security policies
- [MONITORING.md](MONITORING.md) — Prometheus and Grafana
