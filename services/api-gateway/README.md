# API Gateway

Single entry point for all client-facing API requests.

**Status:** Phase 3 complete — routing, middleware, and proxy infrastructure implemented.

## Domain Ownership

The API Gateway does **not** own business data. It is a routing and cross-cutting concern layer.

## Responsibilities

- Route `/api/v1/*` requests to downstream microservices
- JWT authentication validation (stub; full validation in Phase 4)
- Rate limiting (Redis-backed)
- API versioning (`/api/v1/`)
- Request ID / Correlation ID injection (`X-Request-ID`, `X-Correlation-ID`)
- Unified logging and error handling
- CORS and security headers
- Response envelope normalization for gateway-generated errors

## Endpoints

| Method | Endpoint | Description |
|--------|----------|-------------|
| GET | `/health` | Gateway health check |
| GET | `/metrics` | Prometheus metrics (Phase 20) |
| GET | `/api/v1` | Gateway info |
| ANY | `/api/v1/{path}` | Proxy to downstream service |

## Database

None. Stateless routing layer. Uses Redis for rate limiting.

## Local Development

```bash
cd services/api-gateway
cp .env.example .env
php artisan key:generate
composer install
php artisan serve --port=8000
```

Or via Docker Compose from project root:

```bash
docker compose up -d api-gateway
curl http://localhost:8000/health
curl http://localhost/api/v1
```

## Run Tests

```bash
cd services/api-gateway
php artisan test
```

## Configuration

See `config/gateway.php` and `.env.example` for:

- Downstream service URLs
- Route prefix mapping
- Public / admin / protected route policies
- Rate limit settings
- JWT validation toggle (`GATEWAY_JWT_VALIDATION`, Phase 4)

## Public API Routes

| Gateway Route | Target Service | Auth Required |
|---------------|----------------|---------------|
| `POST /api/v1/auth/register` | auth-service | No |
| `POST /api/v1/auth/login` | auth-service | No |
| `POST /api/v1/auth/logout` | auth-service | Yes |
| `POST /api/v1/auth/refresh` | auth-service | Yes |
| `GET /api/v1/users/*` | user-service | Yes |
| `GET /api/v1/products/*` | catalog-service | Optional |
| `GET /api/v1/categories/*` | catalog-service | Optional |
| `GET /api/v1/brands/*` | catalog-service | Optional |
| `GET/POST/PUT/DELETE /api/v1/cart/*` | cart-service | Optional/Guest |
| `GET/POST /api/v1/orders/*` | order-service | Yes |
| `POST /api/v1/payments/*` | payment-service | Yes |
| `GET /api/v1/shipping/*` | shipping-service | Yes |
| `POST /api/v1/coupons/validate` | coupon-service | Optional |
| `GET/POST /api/v1/reviews/*` | review-service | Optional/Yes |
| `GET /api/v1/search/*` | search-service | No |
| `POST /api/v1/media/*` | media-service | Yes |
| `GET /api/v1/analytics/*` | analytics-service | Admin only |

## Architecture

```text
Request
  → AssignCorrelationId (+ log context)
  → SecurityHeaders
  → LogHttpRequest
  → RecordHttpMetrics
  → GatewayRateLimit
  → AuthenticateGateway
  → GatewayProxyService
  → Downstream microservice
```

## Dependencies

| Service | Purpose |
|---------|---------|
| Redis | Rate limiting |
| auth-service | Token validation (Phase 4) |
| All downstream services | Request proxying |

## Technology

- Laravel 12 (PHP 8.3 in Docker)
- Guzzle HTTP client (via Laravel Http facade)
- Redis for rate limiting

## Implementation Phase

Phase 3 — Complete
