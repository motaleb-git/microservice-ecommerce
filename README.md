# Enterprise Microservices E-Commerce Platform

A production-quality learning project demonstrating enterprise microservices architecture, event-driven design, and modern full-stack development.

## Purpose

This project is designed to learn and practice:

- Laravel and PHP
- MySQL and database design
- REST APIs and microservices architecture
- Event-driven architecture with RabbitMQ
- Redis for caching and sessions
- Docker and containerization
- React and Next.js with TypeScript
- Admin dashboard development
- Distributed systems patterns
- Testing and CI/CD
- Observability

## Architecture

This is **not a monolith**. Each business domain is an independent Laravel microservice with its own database, API, tests, and Dockerfile.

```text
15 Microservices  +  API Gateway  +  Customer Website  +  Admin Dashboard
         ↓                    ↓                ↓                  ↓
    MySQL (per service)   Redis          Next.js            Next.js
    RabbitMQ (events)     OpenSearch
                          MinIO (media)
```

See [ARCHITECTURE.md](ARCHITECTURE.md) for the complete system design.

## Tech Stack

### Backend

| Technology | Version | Purpose |
|------------|---------|---------|
| PHP | 8.3+ | Language |
| Laravel | 11+ | Framework |
| MySQL | 8+ | Database (per service) |
| Redis | 7 | Cache, sessions, rate limiting |
| RabbitMQ | 3 | Event messaging |
| OpenSearch | 2.x | Product search |
| MinIO | Latest | Object storage |

### Frontend

| Technology | Purpose |
|------------|---------|
| Next.js 15 | Customer storefront + Admin dashboard |
| React 19 | UI library |
| TypeScript | Type safety |
| Tailwind CSS | Styling |
| TanStack Query | Server state |
| Zustand | Client state |
| Recharts | Admin charts |

### DevOps

| Technology | Purpose |
|------------|---------|
| Docker | Containerization |
| Docker Compose | Local development |
| PHPUnit | Backend testing |
| Playwright | E2E testing |
| Laravel Pint | PHP formatting |
| PHPStan | Static analysis |
| ESLint + Prettier | Frontend linting |

## Services

| Service | Database | Phase |
|---------|----------|-------|
| api-gateway | — | 3 |
| auth-service | auth_db | 4 |
| user-service | user_db | 5 |
| catalog-service | catalog_db | 6 |
| inventory-service | inventory_db | 7 |
| cart-service | cart_db | 8 |
| order-service | order_db | 9 |
| payment-service | payment_db | 10 |
| shipping-service | shipping_db | 11 |
| coupon-service | coupon_db | 12 |
| review-service | review_db | 12 |
| notification-service | notification_db | 13 |
| search-service | OpenSearch | 14 |
| media-service | MinIO/S3 | 6+ |
| analytics-service | analytics_db | 15 |

Each service has its own README in `services/<name>/README.md`.

## Project Structure

```text
micro-ecommerce/
├── services/                   # 15 Laravel microservices
├── frontend/customer-web/      # Next.js storefront
├── admin/dashboard/            # React admin dashboard
├── infrastructure/             # Docker configuration
├── shared/contracts/           # Event schemas, API format
├── docs/                       # Documentation
├── e2e/                        # Playwright smoke tests
├── scripts/                    # Utility scripts
├── ARCHITECTURE.md             # System architecture
└── README.md                   # This file
```

## Development Phases

| Phase | Description | Status |
|-------|-------------|--------|
| 1 | Architecture and monorepo foundation | **Complete** |
| 2 | Infrastructure (Docker, MySQL, Redis, RabbitMQ) | **Complete** |
| 3 | API Gateway | **Complete** |
| 4 | Auth Service | **Complete** |
| 5 | User Service | **Complete** |
| 6 | Catalog Service | **Complete** |
| 7 | Inventory Service | **Complete** |
| 8 | Cart Service | **Complete** |
| 9 | Order Service | **Complete** |
| 10 | Payment Service | **Complete** |
| 11 | Shipping Service | **Complete** |
| 12 | Coupon + Review Services | **Complete** |
| 13 | Notification Service | **Complete** |
| 14 | Search Service | **Complete** |
| 15 | Analytics Service | **Complete** |
| 16 | Customer Website | **Complete** |
| 17 | Admin Dashboard | **Complete** |
| 18 | RabbitMQ Event Integration | Complete |
| 19 | Testing | **Complete** |
| 20 | Monitoring | **Complete** |
| 21 | CI/CD | Pending |
| 22 | Kubernetes | Pending |

## Documentation

| Document | Description |
|----------|-------------|
| [ARCHITECTURE.md](ARCHITECTURE.md) | System architecture and design decisions |
| [docs/DATABASE.md](docs/DATABASE.md) | Database schemas and ownership |
| [docs/API.md](docs/API.md) | API reference |
| [docs/EVENTS.md](docs/EVENTS.md) | Event contracts and catalog |
| [docs/DEVELOPMENT.md](docs/DEVELOPMENT.md) | Local development setup |
| [docs/DEPLOYMENT.md](docs/DEPLOYMENT.md) | Deployment guide |
| [docs/SECURITY.md](docs/SECURITY.md) | Security policies |
| [docs/TESTING.md](docs/TESTING.md) | PHPUnit, Vitest, Playwright |
| [docs/MONITORING.md](docs/MONITORING.md) | Prometheus, Grafana, JSON logs |

## Getting Started

```bash
# Copy environment file
cp .env.example .env

# Start infrastructure
docker compose up -d

# Verify containers
docker compose ps

# Run service tests
.\scripts\run-tests.ps1
```

See [docs/DEVELOPMENT.md](docs/DEVELOPMENT.md) for detailed setup instructions.

## API Response Format

All services return a consistent response envelope:

```json
{
  "success": true,
  "message": "Products fetched successfully",
  "data": [],
  "meta": { "page": 1, "limit": 20, "total": 100 }
}
```

See [shared/contracts/api/response-format.md](shared/contracts/api/response-format.md).

## License

This is a learning project. Use freely for educational purposes.
