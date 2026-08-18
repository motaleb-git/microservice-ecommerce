# Infrastructure

Docker and infrastructure configuration for local development and deployment.

## Phase 2: Complete

Infrastructure containers for local development:

| Component | Image | Port(s) | Purpose |
|-----------|-------|---------|---------|
| MySQL 8 | `mysql:8.0` | 3306 | Database-per-service (12 databases) |
| Redis 7 | `redis:7-alpine` | 6379 | Cache, sessions, rate limiting |
| RabbitMQ 3 | `rabbitmq:3-management-alpine` | 5672, 15672 | Event-driven messaging |
| MinIO | `minio/minio` | 9000, 9001 | S3-compatible object storage |
| Nginx | `nginx:alpine` | 80 | Reverse proxy (API Gateway in Phase 3) |
| Prometheus | `prom/prometheus` | 9090 | Metrics (Phase 20) |
| Grafana | `grafana/grafana` | 3002 | Dashboards (Phase 20) |

OpenSearch will be added in Phase 14 (Search Service).

## Quick Start

```bash
# From project root
cp .env.example .env
docker compose up -d

# Verify all containers
docker compose ps

# Run verification script (PowerShell)
.\scripts\verify-infrastructure.ps1
```

## Structure

```text
infrastructure/
├── docker/
│   ├── mysql/
│   │   └── init/
│   │       └── 01-create-databases.sql
│   ├── redis/
│   │   └── redis.conf
│   ├── rabbitmq/
│   │   ├── rabbitmq.conf
│   │   ├── definitions.json
│   │   └── enabled_plugins
│   ├── prometheus/
│   │   ├── prometheus.yml
│   │   ├── alerts.yml
│   │   └── blackbox.yml
│   └── grafana/
│       ├── provisioning/
│       └── dashboards/
└── nginx/
    └── conf.d/
        └── default.conf

docker-compose.yml          # Project root
.env.example                # Environment template
```

## Databases (MySQL)

One MySQL container hosts all service databases:

| Database | Service |
|----------|---------|
| `auth_db` | auth-service |
| `user_db` | user-service |
| `catalog_db` | catalog-service |
| `inventory_db` | inventory-service |
| `cart_db` | cart-service |
| `order_db` | order-service |
| `payment_db` | payment-service |
| `shipping_db` | shipping-service |
| `coupon_db` | coupon-service |
| `review_db` | review-service |
| `notification_db` | notification-service |
| `analytics_db` | analytics-service |

**Credentials:**

| User | Password | Usage |
|------|----------|-------|
| `root` | `secret` (default) | Admin / migrations |
| `ecommerce` | `ecommerce_secret` | Application services |

## Service Connection Strings

Use these hostnames from within Docker network (`micro-ecommerce-network`):

```env
# MySQL
DB_HOST=mysql
DB_PORT=3306

# Redis
REDIS_HOST=redis
REDIS_PORT=6379

# RabbitMQ
RABBITMQ_HOST=rabbitmq
RABBITMQ_PORT=5672
RABBITMQ_USER=guest
RABBITMQ_PASSWORD=guest

# MinIO
AWS_ENDPOINT=http://minio:9000
AWS_ACCESS_KEY_ID=minioadmin
AWS_SECRET_ACCESS_KEY=minioadmin
AWS_BUCKET=media
```

## RabbitMQ

- Management UI: http://localhost:15672 (guest/guest)
- Topic exchange: `ecommerce.events` (pre-created)
- Queues, bindings, and per-service DLQs are declared in `infrastructure/docker/rabbitmq/definitions.json` (Phase 18)

## MinIO

- API: http://localhost:9000
- Console: http://localhost:9001 (minioadmin/minioadmin)
- Default bucket: `media` (created by minio-init)

## Nginx

- http://localhost/ — status endpoint
- http://localhost/health — health check
- http://localhost/metrics — Prometheus metrics (gateway)
- API Gateway proxy configured in Phase 3

## Monitoring (Phase 20)

- Prometheus: http://localhost:9090
- Grafana: http://localhost:3002 (`admin` / `admin`)
- RabbitMQ Prometheus: http://localhost:15692/metrics

See [docs/MONITORING.md](../docs/MONITORING.md).

## Commands

```bash
# Start infrastructure
docker compose up -d

# Stop infrastructure
docker compose down

# Stop and remove volumes (reset data)
docker compose down -v

# View logs
docker compose logs -f mysql
docker compose logs -f rabbitmq

# Connect to MySQL
docker compose exec mysql mysql -uroot -psecret

# Connect to Redis CLI
docker compose exec redis redis-cli
```

## Related Documentation

- [DEVELOPMENT.md](../docs/DEVELOPMENT.md) — Full development guide
- [DATABASE.md](../docs/DATABASE.md) — Database ownership
- [ARCHITECTURE.md](../ARCHITECTURE.md) — System architecture
