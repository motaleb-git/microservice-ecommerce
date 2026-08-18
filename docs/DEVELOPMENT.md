# Development Guide

## Prerequisites

| Tool | Version | Purpose |
|------|---------|---------|
| Docker | 24+ | Container runtime |
| Docker Compose | 2+ | Multi-container orchestration |
| Git | 2+ | Version control |
| Node.js | 20+ | Frontend development (Phase 16+) |
| PHP | 8.3+ | Backend development (optional, Docker preferred) |
| Composer | 2+ | PHP dependency management (Phase 4+) |

## Quick Start

```bash
# Clone the repository
git clone <repository-url>
cd micro-ecommerce

# Copy environment file
cp .env.example .env

# Start all infrastructure
docker compose up -d

# Verify containers are running
docker compose ps

# Run verification script
# PowerShell:
.\scripts\verify-infrastructure.ps1
# Bash:
./scripts/verify-infrastructure.sh
```

## Infrastructure Services

After `docker compose up -d`, the following services are available:

| Service | URL / Port | Credentials |
|---------|------------|-------------|
| MySQL | `localhost:3306` | root / secret |
| Redis | `localhost:6379` | — |
| RabbitMQ AMQP | `localhost:5672` | guest / guest |
| RabbitMQ UI | http://localhost:15672 | guest / guest |
| MinIO API | http://localhost:9000 | minioadmin / minioadmin |
| MinIO Console | http://localhost:9001 | minioadmin / minioadmin |
| Nginx | http://localhost | — |
| Prometheus | http://localhost:9090 | — |
| Grafana | http://localhost:3002 | admin / admin |

## Project Structure

```text
micro-ecommerce/
├── docker-compose.yml      # Infrastructure containers
├── .env.example            # Environment template
├── services/               # Laravel microservices (Phase 3+)
├── frontend/               # Next.js customer website (Phase 16)
├── admin/                  # React admin dashboard (Phase 17)
├── infrastructure/         # Docker configuration
├── shared/contracts/       # Event schemas, API format
├── scripts/                # Utility scripts
└── docs/                   # Documentation
```

## Environment Variables

Copy `.env.example` to `.env` at the project root. This file configures Docker Compose infrastructure.

Each Laravel service will have its own `.env` file (Phase 4+). Example database configuration:

```env
DB_CONNECTION=mysql
DB_HOST=mysql
DB_PORT=3306
DB_DATABASE=auth_db
DB_USERNAME=ecommerce
DB_PASSWORD=ecommerce_secret
```

For services running **outside** Docker (on host machine), use `DB_HOST=127.0.0.1` instead of `mysql`.

## Working on the Customer Website

```bash
cd frontend/customer-web
cp .env.example .env.local
npm install
npm run dev
```

App: http://localhost:3000 — API via `NEXT_PUBLIC_API_URL` (default `http://localhost:8000/api/v1`).

## Working on the Admin Dashboard

```bash
cd admin/dashboard
cp .env.example .env.local
npm install
npm run dev
```

App: http://localhost:3001 — staff login after auth seed: `admin@northline.test` / `password`.

## Working on a Service

Each service is an independent Laravel application (Phase 4+):

```bash
cd services/auth-service
composer install
cp .env.example .env
php artisan migrate
php artisan test
```

## Docker Commands

```bash
# Start infrastructure
docker compose up -d

# Stop infrastructure
docker compose down

# Reset all data (volumes)
docker compose down -v

# View logs
docker compose logs -f

# Check MySQL databases
docker compose exec mysql mysql -uroot -psecret -e "SHOW DATABASES;"

# Redis ping
docker compose exec redis redis-cli ping
```

## Code Quality

| Tool | Command | Scope |
|------|---------|-------|
| Laravel Pint | `./vendor/bin/pint` | PHP formatting |
| PHPStan | `./vendor/bin/phpstan analyse` | PHP static analysis |
| ESLint | `npm run lint` | Frontend linting |
| Prettier | `npm run format` | Frontend formatting |
| PHPUnit | `php artisan test` or `.\scripts\run-tests.ps1` | Backend tests |
| Vitest | `npm test` in storefront / admin | Frontend helpers |
| Playwright | `.\scripts\run-tests.ps1 -E2E` | Browser smoke (see [TESTING.md](TESTING.md)) |

## Development Phases

| Phase | Description | Status |
|-------|-------------|--------|
| 1 | Architecture and monorepo | Complete |
| 2 | Infrastructure (Docker) | **Complete** |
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
| 21+ | CI/CD, Kubernetes | Pending |

## Related Documentation

- [ARCHITECTURE.md](../ARCHITECTURE.md) — System design
- [infrastructure/README.md](../infrastructure/README.md) — Docker details
- [DATABASE.md](DATABASE.md) — Database schemas
- [API.md](API.md) — API reference
- [EVENTS.md](EVENTS.md) — Event contracts
- [TESTING.md](TESTING.md) — Test pyramid and runners
- [MONITORING.md](MONITORING.md) — Prometheus, Grafana, logs
