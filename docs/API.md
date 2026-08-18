# API Documentation

> **Status:** Stub — will be populated as services are implemented (Phase 3+).

## Overview

All public API endpoints are accessed through the API Gateway at `/api/v1/`.

## Base URL

```text
Direct gateway:  http://localhost:8000/api/v1
Via Nginx:       http://localhost/api/v1
Health check:    http://localhost:8000/health
Metrics:         http://localhost:8000/metrics
```

## Gateway (Phase 3 — Complete)

The API Gateway proxies all `/api/v1/*` requests to downstream microservices.

| Endpoint | Description |
|----------|-------------|
| `GET /health` | Gateway health status |
| `GET /metrics` | Prometheus metrics (Phase 20) |
| `GET /api/v1` | Gateway info |
| `ANY /api/v1/{path}` | Proxied to target microservice |

When a downstream service is unavailable, the gateway returns:

```json
{
  "success": false,
  "message": "Service temporarily unavailable.",
  "errors": { "service": ["user-service"] }
}
```

## Authentication

Most endpoints require a JWT Bearer token:

```text
Authorization: Bearer <access_token>
```

Obtain tokens via `POST /api/v1/auth/login`.

## Response Format

All endpoints return a consistent envelope. See [shared/contracts/api/response-format.md](../shared/contracts/api/response-format.md).

## API Sections

Detailed endpoint documentation will be added as each service is implemented:

| Section | Service | Phase | Gateway Route |
|---------|---------|-------|---------------|
| Authentication | auth-service | 4 | `/api/v1/auth/*` |
| Users | user-service | 5 | `/api/v1/users/*` |
| Products | catalog-service | 6 | `/api/v1/products/*` |
| Categories | catalog-service | 6 | `/api/v1/categories/*` |
| Brands | catalog-service | 6 | `/api/v1/brands/*` |
| Cart | cart-service | 8 | `/api/v1/cart/*` |
| Orders | order-service | 9 | `/api/v1/orders/*` |
| Payments | payment-service | 10 | `/api/v1/payments/*` |
| Shipping | shipping-service | 11 | `/api/v1/shipping/*` |
| Coupons | coupon-service | 12 | `/api/v1/coupons/*` |
| Reviews | review-service | 12 | `/api/v1/reviews/*` |
| Search | search-service | 14 | `/api/v1/search/*` |
| Media | media-service | 6+ | `/api/v1/media/*` |
| Analytics | analytics-service | 15 | `/api/v1/analytics/*` |

## Internal APIs

Services also expose internal endpoints at `/internal/v1/` for service-to-service communication. These are not accessible through the gateway or from the public internet.

Refer to each service's README for endpoint details.
