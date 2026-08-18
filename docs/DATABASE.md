# Database Documentation

## Overview

This platform uses a **database-per-service** architecture. Each microservice owns its database exclusively.

For local development, all databases run in a single MySQL 8 container initialized by `infrastructure/docker/mysql/init/01-create-databases.sql`.

## Connection (Local Development)

```env
DB_CONNECTION=mysql
DB_HOST=mysql          # use 127.0.0.1 from host machine
DB_PORT=3306
DB_USERNAME=ecommerce
DB_PASSWORD=ecommerce_secret
```

Root access (migrations/admin): `root` / `secret`

## Database List

| Database | Service | Phase |
|----------|---------|-------|
| `auth_db` | auth-service | 4 |
| `user_db` | user-service | 5 |
| `catalog_db` | catalog-service | 6 |
| `inventory_db` | inventory-service | 7 |
| `cart_db` | cart-service | 8 |
| `order_db` | order-service | 9 |
| `payment_db` | payment-service | 10 |
| `shipping_db` | shipping-service | 11 |
| `coupon_db` | coupon-service | 12 |
| `review_db` | review-service | 12 |
| `notification_db` | notification-service | 13 |
| `analytics_db` | analytics-service | 15 |
| `media_db` | media-service | 6+ |

## Rules

1. Never share tables between services
2. Never directly query another service's database
3. Never create foreign keys between different service databases
4. Use UUID references for cross-service entity IDs

## Schema Documentation

Detailed table schemas will be documented here as each service is implemented. Refer to each service's README for planned tables:

- [auth-service](../services/auth-service/README.md)
- [user-service](../services/user-service/README.md)
- [catalog-service](../services/catalog-service/README.md)
- [inventory-service](../services/inventory-service/README.md)
- [cart-service](../services/cart-service/README.md)
- [order-service](../services/order-service/README.md)
- [payment-service](../services/payment-service/README.md)
- [shipping-service](../services/shipping-service/README.md)
- [coupon-service](../services/coupon-service/README.md)
- [review-service](../services/review-service/README.md)
- [notification-service](../services/notification-service/README.md)
- [analytics-service](../services/analytics-service/README.md)
- [media-service](../services/media-service/README.md)

## Local Development

For local development, a single MySQL 8 container hosts all databases. Database creation scripts will be added in Phase 2.

See [ARCHITECTURE.md](../ARCHITECTURE.md) for the full database architecture.
