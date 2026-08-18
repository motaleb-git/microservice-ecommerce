# Order Service

Order lifecycle, invoices, and order history.

**Status:** Phase 9 complete — 7 PHPUnit tests passing.

## Domain Ownership

- Orders and order line items
- Order status lifecycle
- Order timeline/audit trail
- Invoices
- Return and refund requests
- Order tracking references

**Does NOT own:** Payment transactions, stock levels, or shipping shipments.

## Database

**Database:** `order_db`

### Tables

| Table | Purpose |
|-------|---------|
| `orders` | Order master records |
| `order_items` | Line items with snapshot prices |
| `order_status_history` | Status change timeline |
| `invoices` | Invoice records |
| `return_requests` | Return request records |

## Order Statuses

```text
PENDING → PAYMENT_PENDING → PAID → PROCESSING → SHIPPED → DELIVERED
                ↓
           CANCELLED

DELIVERED → RETURN_REQUESTED → RETURNED → REFUNDED
```

## Public API (via Gateway)

| Method | Endpoint | Description |
|--------|----------|-------------|
| POST | `/api/v1/orders` | Create order (idempotent) |
| GET | `/api/v1/orders` | List user orders |
| GET | `/api/v1/orders/{id}` | Order detail |
| POST | `/api/v1/orders/{id}/cancel` | Cancel order |
| POST | `/api/v1/orders/{id}/return` | Request return |
| GET | `/api/v1/orders/{id}/invoice` | Download invoice |
| GET | `/api/v1/orders/{id}/timeline` | Order status timeline |
| GET | `/api/v1/orders/{id}/tracking` | Order tracking info |

## Internal API

| Method | Endpoint | Description |
|--------|----------|-------------|
| GET | `/internal/v1/orders/{id}` | Order by ID |
| PATCH | `/internal/v1/orders/{id}/status` | Update status (from events) |

## Events Published

| Event | Trigger |
|-------|---------|
| `OrderCreated` | Order successfully created |
| `OrderCancelled` | Order cancelled |

**Current integration:** events go through the `outbox_messages` table, then RabbitMQ. Consume with `php artisan messaging:consume`. Flush unpublished rows with `php artisan messaging:outbox-flush`.

## Events Consumed

| Event | Action |
|-------|--------|
| `PaymentSucceeded` | Update status to PAID, trigger fulfillment |
| `PaymentFailed` | Cancel order, trigger stock release |
| `OrderShipped` | Update status to SHIPPED |
| `OrderDelivered` | Update status to DELIVERED |
| `RefundCreated` | Update status to REFUNDED |

## Dependencies

| Service | Purpose |
|---------|---------|
| cart-service | Cart data for order creation (REST) |
| catalog-service | Price verification (REST) |
| inventory-service | Stock reservation (REST) |
| payment-service | Payment initiation (REST/event) |
| shipping-service | Shipment creation (REST/event) |
| coupon-service | Coupon validation (REST) |
| user-service | Shipping address (REST) |

## Business Rules

- Order creation must be idempotent (`Idempotency-Key` header)
- Never trust prices from frontend; recalculate from catalog-service
- Store price snapshots on order_items at creation time

## Local Development

```bash
cd services/order-service
composer install
cp .env.example .env
php artisan key:generate
php artisan migrate
php artisan test
```

**Docker port:** `8006` (via root `docker compose up -d`)

## Environment Variables

| Variable | Default | Description |
|----------|---------|-------------|
| `AUTH_SERVICE_VALIDATE_URL` | `http://auth-service:8000/internal/v1/tokens/validate` | JWT validation endpoint |
| `CART_SERVICE_SHOW_URL` | `http://cart-service:8000/internal/v1/carts` | Cart fetch endpoint |
| `CART_SERVICE_CHECKOUT_URL` | `http://cart-service:8000/internal/v1/carts` | Cart checkout endpoint |
| `CATALOG_SERVICE_PRICE_URL` | `http://catalog-service:8000/internal/v1/products` | Catalog price endpoint |
| `INVENTORY_SERVICE_RESERVE_URL` | `http://inventory-service:8000/internal/v1/stock/reserve` | Stock reserve endpoint |
| `INVENTORY_SERVICE_RELEASE_URL` | `http://inventory-service:8000/internal/v1/stock/release` | Stock release endpoint |
| `USER_SERVICE_DEFAULT_ADDRESS_URL` | `http://user-service:8000/internal/v1/users` | Default address endpoint |

## Implementation Phase

Phase 9 — **Complete**
