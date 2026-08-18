# Architecture

Enterprise Microservices E-Commerce Platform — System Architecture Document.

## Overview

This platform is a production-quality learning project built as a real-world enterprise microservices application. It demonstrates distributed systems patterns including database-per-service, event-driven architecture, API gateway routing, and independent service deployment.

**Architecture style:** Microservices with event-driven communication.

**NOT a monolith.** Each business domain is an independent Laravel application with its own database, migrations, API, tests, and Dockerfile.

---

## High-Level System Diagram

```mermaid
flowchart TB
    subgraph clients [Clients]
        CustomerWeb[CustomerWeb_NextJS]
        AdminDash[AdminDashboard_React]
    end

    subgraph gateway [API Gateway]
        APIGW[api-gateway]
    end

    subgraph coreServices [Core Services]
        Auth[auth-service]
        User[user-service]
        Catalog[catalog-service]
        Inventory[inventory-service]
        Cart[cart-service]
        Order[order-service]
        Payment[payment-service]
        Shipping[shipping-service]
        Coupon[coupon-service]
        Review[review-service]
    end

    subgraph supportServices [Support Services]
        Notification[notification-service]
        Search[search-service]
        Media[media-service]
        Analytics[analytics-service]
    end

    subgraph infra [Infrastructure]
        MySQL[(MySQL8)]
        Redis[(Redis)]
        RabbitMQ[RabbitMQ]
        OpenSearch[OpenSearch]
        MinIO[MinIO]
    end

    CustomerWeb --> APIGW
    AdminDash --> APIGW
    APIGW --> Auth
    APIGW --> User
    APIGW --> Catalog
    APIGW --> Cart
    APIGW --> Order
    APIGW --> Payment
    APIGW --> Shipping
    APIGW --> Coupon
    APIGW --> Review
    APIGW --> Search
    APIGW --> Media
    APIGW --> Analytics

    Auth --> MySQL
    User --> MySQL
    Catalog --> MySQL
    Inventory --> MySQL
    Cart --> MySQL
    Order --> MySQL
    Payment --> MySQL
    Shipping --> MySQL
    Coupon --> MySQL
    Review --> MySQL
    Notification --> MySQL
    Analytics --> MySQL

    Cart --> Redis
    Auth --> Redis
    APIGW --> Redis

    Search --> OpenSearch
    Media --> MinIO

    Order --> RabbitMQ
    Payment --> RabbitMQ
    Inventory --> RabbitMQ
    Notification --> RabbitMQ
    Catalog --> RabbitMQ
    Analytics --> RabbitMQ
```

---

## Monorepo Structure

```text
micro-ecommerce/
├── services/                   # 15 independent Laravel microservices
│   ├── api-gateway/
│   ├── auth-service/
│   ├── user-service/
│   ├── catalog-service/
│   ├── inventory-service/
│   ├── cart-service/
│   ├── order-service/
│   ├── payment-service/
│   ├── shipping-service/
│   ├── coupon-service/
│   ├── review-service/
│   ├── notification-service/
│   ├── search-service/
│   ├── media-service/
│   └── analytics-service/
├── frontend/
│   └── customer-web/           # Next.js storefront
├── admin/
│   └── dashboard/              # React admin dashboard
├── infrastructure/             # Docker, compose, init scripts
├── shared/
│   └── contracts/              # Event schemas, API format
├── docs/                       # Documentation
├── e2e/                        # Playwright browser smoke tests
└── scripts/                    # Utility scripts
```

---

## Service Boundaries

### Core Principle

Each service owns its data exclusively. Services communicate via REST APIs (synchronous) and RabbitMQ events (asynchronous). No service directly queries another service's database.

### Service Map

| Service | Database | Domain |
|---------|----------|--------|
| api-gateway | None (stateless) | Routing, auth, rate limiting |
| auth-service | `auth_db` | Authentication, RBAC, tokens |
| user-service | `user_db` | Profiles, addresses, preferences |
| catalog-service | `catalog_db` | Products, categories, brands |
| inventory-service | `inventory_db` | Stock, warehouses, reservations |
| cart-service | `cart_db` + Redis | Shopping carts |
| order-service | `order_db` | Orders, invoices, returns |
| payment-service | `payment_db` | Payments, refunds, webhooks |
| shipping-service | `shipping_db` | Shipments, tracking, rates |
| coupon-service | `coupon_db` | Coupons, discounts |
| review-service | `review_db` | Ratings, reviews, moderation |
| notification-service | `notification_db` | Email, SMS, push, in-app |
| search-service | OpenSearch index | Full-text product search |
| media-service | MinIO/S3 | File upload and storage |
| analytics-service | `analytics_db` | Metrics, reports, dashboards |

See each service's `README.md` in `services/<name>/` for detailed boundaries, APIs, and events.

---

## Database Architecture

### Database-per-Service

Each service has its own MySQL database. For local development, a single MySQL 8 container hosts all databases.

```text
MySQL Container
├── auth_db
├── user_db
├── catalog_db
├── inventory_db
├── cart_db
├── order_db
├── payment_db
├── shipping_db
├── coupon_db
├── review_db
├── notification_db
└── analytics_db
```

### Rules

1. **Never share tables between services**
2. **Never directly query another service's database**
3. **Never create foreign keys between different service databases**
4. **Use UUID references** for cross-service entity IDs (e.g., `auth_user_id`)
5. **Use transactions** within a single service database where required

### Identity Reference Pattern

The auth-service owns user identity. Other services store `auth_user_id` (UUID) as an opaque reference:

```text
auth-service (auth_db.users)     →  user_id: uuid
user-service (user_db.profiles)  →  auth_user_id: uuid (no FK)
order-service (order_db.orders)  →  user_id: uuid (no FK)
```

---

## API Gateway Architecture

### Technology

Laravel 11+ lightweight API-only application acting as reverse proxy and cross-cutting concern layer.

### Responsibilities

| Concern | Implementation |
|---------|---------------|
| Routing | Proxy `/api/v1/*` to downstream services |
| Authentication | JWT validation via auth-service |
| Rate limiting | Redis-backed per-IP/per-user limits |
| API versioning | `/api/v1/` prefix on all routes |
| Correlation ID | Inject `X-Request-ID`, `X-Correlation-ID` headers |
| Logging | Structured request/response logging |
| Error handling | Unified error response envelope |
| CORS | Cross-origin configuration |
| Security headers | HSTS, X-Frame-Options, etc. |

### Route Map

| Gateway Route | Target Service | Auth |
|---------------|----------------|------|
| `/api/v1/auth/*` | auth-service | Mixed |
| `/api/v1/users/*` | user-service | Required |
| `/api/v1/products/*` | catalog-service | Optional |
| `/api/v1/categories/*` | catalog-service | Optional |
| `/api/v1/brands/*` | catalog-service | Optional |
| `/api/v1/cart/*` | cart-service | Optional/Guest |
| `/api/v1/orders/*` | order-service | Required |
| `/api/v1/payments/*` | payment-service | Required |
| `/api/v1/shipping/*` | shipping-service | Required |
| `/api/v1/coupons/*` | coupon-service | Mixed |
| `/api/v1/reviews/*` | review-service | Mixed |
| `/api/v1/search/*` | search-service | No |
| `/api/v1/media/*` | media-service | Required |
| `/api/v1/analytics/*` | analytics-service | Admin only |

### Internal Communication

Service-to-service calls bypass the gateway on the private Docker network:

```text
http://order-service:8000/internal/v1/...
http://inventory-service:8000/internal/v1/...
```

Internal endpoints are not exposed through the gateway or to the public internet.

---

## Event-Driven Architecture

### RabbitMQ Configuration

| Component | Value |
|-----------|-------|
| Exchange | `ecommerce.events` (topic) |
| Routing keys | `{domain}.{action}` (e.g., `order.created`) |
| Queues | Per-service queues bound to relevant routing keys |
| DLQ | Dead letter queue per service queue |

### Event Envelope

All events follow a standard envelope defined in `shared/contracts/events/`:

```json
{
  "event": "OrderCreated",
  "event_id": "550e8400-e29b-41d4-a716-446655440000",
  "occurred_at": "2026-08-14T10:00:00Z",
  "version": 1,
  "correlation_id": "550e8400-e29b-41d4-a716-446655440001",
  "data": {}
}
```

### Event Catalog

| Event | Publisher | Consumers |
|-------|-----------|-----------|
| UserRegistered | auth-service | user-service, notification-service, analytics-service |
| PasswordReset | auth-service | notification-service |
| ProductCreated | catalog-service | search-service, analytics-service |
| ProductUpdated | catalog-service | search-service |
| ProductDeleted | catalog-service | search-service, media-service |
| StockReserved | inventory-service | order-service |
| StockReleased | inventory-service | order-service |
| StockDeducted | inventory-service | notification-service |
| LowStockAlert | inventory-service | notification-service |
| CartCheckedOut | cart-service | order-service |
| OrderCreated | order-service | inventory, payment, notification, analytics |
| OrderCancelled | order-service | inventory, coupon, notification, analytics |
| PaymentCreated | payment-service | order-service |
| PaymentSucceeded | payment-service | order, inventory, notification, analytics |
| PaymentFailed | payment-service | order, inventory, notification |
| RefundCreated | payment-service | order, notification, analytics |
| ShipmentCreated | shipping-service | order-service |
| OrderShipped | shipping-service | order, notification, analytics |
| OrderDelivered | shipping-service | order, notification, review-service |
| ReviewCreated | review-service | catalog, notification, analytics |
| CouponApplied | coupon-service | order-service, analytics |

See [EVENTS.md](docs/EVENTS.md) for full event documentation.

### Reliability Patterns

| Pattern | Description |
|---------|-------------|
| Idempotent consumers | Store processed `event_id` in `processed_events` table |
| Retry | Exponential backoff on consumer failure |
| Dead Letter Queue | Failed messages after max retries go to DLQ |
| Outbox pattern | Publish events after DB commit (order/payment services) |
| Correlation ID | Propagate through all events for tracing |

---

## Critical Business Flows

### Checkout Flow

```mermaid
sequenceDiagram
    participant Client
    participant Gateway
    participant Cart
    participant Catalog
    participant Coupon
    participant Order
    participant Inventory
    participant Payment
    participant Notification

    Client->>Gateway: POST /checkout
    Gateway->>Cart: GET cart items
    Cart->>Catalog: Fetch current prices
    Cart->>Coupon: Validate coupon
    Cart-->>Gateway: Cart with server-calculated totals
    Gateway->>Order: POST /orders (Idempotency-Key)
    Order->>Catalog: Verify prices
    Order->>Inventory: POST /stock/reserve
    Inventory-->>Order: StockReserved
    Order-->>Gateway: Order PAYMENT_PENDING
    Gateway->>Payment: POST /payments
    Payment-->>Gateway: Payment URL
    Client->>Payment: Complete payment
    Payment->>Payment: Verify with gateway API
    Payment-->>Order: PaymentSucceeded event
    Order->>Inventory: Deduct stock
    Order->>Notification: OrderCreated event
    Notification-->>Client: Order confirmation email
```

### Payment Failure Flow

```mermaid
sequenceDiagram
    participant Payment
    participant Order
    participant Inventory
    participant Notification

    Payment->>Payment: Payment declined
    Payment-->>Order: PaymentFailed event
    Order->>Order: Status → CANCELLED
    Order-->>Inventory: Release stock reservation
    Inventory-->>Inventory: StockReleased
    Payment-->>Notification: PaymentFailed event
    Notification-->>Notification: Send failure email
```

### Stock Lifecycle

```text
Order Created     →  Reserve Stock   (StockReserved)
Payment Success   →  Deduct Stock    (StockDeducted)
Payment Failed    →  Release Stock   (StockReleased)
Order Cancelled   →  Release Stock   (StockReleased)
```

---

## Backend Architecture

### Technology Stack

| Component | Technology |
|-----------|-----------|
| Language | PHP 8.3+ |
| Framework | Laravel 11+ |
| ORM | Eloquent |
| Database | MySQL 8+ |
| Cache | Redis 7 |
| Queue | RabbitMQ 3 |
| Search | OpenSearch 2.x |
| Storage | MinIO (local) / S3 (production) |

### Request Flow

```text
Request
   ↓
Controller          (thin, delegates only)
   ↓
Form Request        (validation)
   ↓
Service Layer       (application/business logic)
   ↓
Repository          (data access, where useful)
   ↓
Eloquent Model
   ↓
MySQL
```

### Laravel Structure (Per Service)

```text
app/
├── Http/
│   ├── Controllers/
│   ├── Requests/         # Form Request validation
│   ├── Resources/        # API Resources (response transformation)
│   └── Middleware/
├── Services/             # Application/business logic layer
├── Repositories/         # Data access abstraction
├── Models/               # Eloquent models
├── Events/               # Domain events
├── Listeners/            # Event listeners
├── Jobs/                 # Queue jobs
├── Policies/             # Authorization policies
└── Providers/
```

### Design Principles

- **SOLID**, **DRY**, **KISS**, Clean Code
- Repository Pattern where it adds value (not for simple CRUD)
- Service Layer for business logic
- Dependency Injection throughout
- Domain-oriented structure
- No business logic in controllers
- No over-engineering for simple functionality

### API Response Format

All services use a consistent response envelope. See [shared/contracts/api/response-format.md](shared/contracts/api/response-format.md).

---

## Frontend Architecture

### Customer Website

| Component | Technology |
|-----------|-----------|
| Framework | Next.js 14+ (App Router) |
| Language | TypeScript |
| Styling | Tailwind CSS |
| Server state | TanStack Query |
| Client state | Zustand (cart, wishlist) |

All API calls route through the API Gateway. The frontend never determines final payable amounts.

### Admin Dashboard

| Component | Technology |
|-----------|-----------|
| Build tool | Next.js 15 (App Router) |
| Framework | React 19 |
| Language | TypeScript |
| UI | Tailwind CSS + custom admin components |
| Styling | Tailwind CSS |
| Server state | TanStack Query |
| Charts | Recharts |

RBAC-gated routes based on JWT role claims from auth-service.

---

## Security Architecture

| Concern | Implementation |
|---------|---------------|
| Authentication | JWT (access + refresh tokens) |
| Authorization | RBAC with roles and permissions |
| Password storage | bcrypt/argon2 hashing |
| Rate limiting | Redis-backed, per endpoint |
| Input validation | Form Requests on all endpoints |
| CORS | Configured per environment |
| Security headers | HSTS, CSP, X-Frame-Options |
| SQL injection | Eloquent parameterized queries |
| XSS | Output encoding, CSP headers |
| Secrets | Environment variables only (`.env`) |
| Payment verification | Server-side gateway API verification |
| Idempotency | Idempotency-Key header for critical operations |

### Roles

| Role | Access Level |
|------|-------------|
| customer | Storefront, own orders/profile |
| admin | Full system access |
| manager | Products, orders, inventory, reports |
| support | Orders, customers, reviews |
| warehouse_manager | Inventory, shipping |

---

## Infrastructure

### Docker Services (Phase 2+)

| Container | Purpose |
|-----------|---------|
| MySQL 8 | All service databases |
| Redis 7 | Cache, sessions, rate limiting |
| RabbitMQ 3 | Event messaging |
| OpenSearch 2.x | Product search index |
| MinIO | Object storage for media |
| Nginx | Optional reverse proxy |

Each Laravel service will have its own Dockerfile and be independently deployable.

### Redis Usage

| Use Case | Service |
|----------|---------|
| Rate limiting | api-gateway |
| Token blacklist | auth-service |
| Guest cart sessions | cart-service |
| OTP cache | auth-service |
| Distributed locks | inventory-service, order-service |
| Cache | All services |

Redis is never the primary source of truth for business data.

---

## Observability (Phase 20)

| Concern | Tool |
|---------|------|
| Logging | Structured JSON on stderr with `correlation_id` |
| Metrics | Prometheus (`/metrics` on api-gateway) + MySQL/Redis/RabbitMQ exporters |
| Tracing | `X-Correlation-ID` / `X-Request-ID` propagated by the gateway |
| Health checks | `/health` per service; blackbox exporter probes |
| Dashboards | Grafana on port 3002 |
| CI/CD | GitHub Actions (Phase 21) |
| Kubernetes | Container orchestration (Phase 22) |

---

## Development Phases

| Phase | Scope | Status |
|-------|-------|--------|
| 1 | Architecture and monorepo foundation | **Complete** |
| 2 | Infrastructure (Docker, MySQL, Redis, RabbitMQ) | **Complete** |
| 3 | API Gateway | **Complete** |
| 4 | Auth Service | **Complete** |
| 5 | User Service | **Complete** |
| 6 | Catalog Service | **Complete** |
| 7 | Inventory Service | **Complete** |
| 8 | Cart Service | **Complete** |
| 9 | Order Service | Pending |
| 10 | Payment Service | Pending |
| 11 | Shipping Service | Pending |
| 12 | Coupon + Review Services | Pending |
| 13 | Notification Service | Pending |
| 14 | Search Service | Pending |
| 15 | Analytics Service | Pending |
| 16 | Customer Website | Complete |
| 17 | Admin Dashboard | Complete |
| 18 | RabbitMQ Event Integration | Complete |
| 19 | Testing | **Complete** |
| 20 | Monitoring | **Complete** |
| 21 | CI/CD | Pending |
| 22 | Kubernetes | Pending |

---

## Related Documentation

- [README.md](README.md) — Project overview
- [DATABASE.md](docs/DATABASE.md) — Database schemas
- [API.md](docs/API.md) — API reference
- [EVENTS.md](docs/EVENTS.md) — Event contracts
- [DEVELOPMENT.md](docs/DEVELOPMENT.md) — Local setup guide
- [DEPLOYMENT.md](docs/DEPLOYMENT.md) — Deployment guide
- [SECURITY.md](docs/SECURITY.md) — Security policies
- [TESTING.md](docs/TESTING.md) — PHPUnit, Vitest, Playwright
- [MONITORING.md](docs/MONITORING.md) — Prometheus, Grafana, JSON logs
