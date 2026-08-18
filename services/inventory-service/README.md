# Inventory Service

Stock management, warehouses, and reservation lifecycle.

**Status:** Phase 7 complete — 6 PHPUnit tests passing.

## Domain Ownership

- Warehouses
- Stock levels per product/variant per warehouse
- Stock reservations (order checkout)
- Stock release (payment failure, order cancel)
- Stock deduction (payment success)
- Stock adjustments and transfers
- Inventory history and audit trail
- Low stock alerts
- Damaged stock tracking

## Database

**Database:** `inventory_db`

### Tables

| Table | Purpose |
|-------|---------|
| `warehouses` | Warehouse definitions |
| `stock_levels` | Current stock per SKU per warehouse |
| `stock_reservations` | Active reservations linked to orders |
| `stock_reservation_items` | Line items for each reservation |
| `stock_movements` | Inventory history/audit log |
| `stock_transfers` | Inter-warehouse transfers |
| `damaged_stock` | Damaged inventory records |

## Stock Lifecycle

```text
Order Created → Reserve Stock
Payment Success → Deduct Stock (release reservation)
Payment Failed / Order Cancelled → Release Stock
```

## Public API (via Gateway)

All endpoints require admin/manager/warehouse_manager JWT.

| Method | Endpoint | Description |
|--------|----------|-------------|
| GET | `/api/v1/inventory/products/{sku}` | Stock availability by warehouse |
| GET | `/api/v1/inventory/warehouses` | List warehouses |
| POST | `/api/v1/inventory/adjustments` | Manual stock adjustment |

## Internal API

| Method | Endpoint | Description |
|--------|----------|-------------|
| GET | `/internal/v1/stock/check` | Check availability for SKU/qty |
| POST | `/internal/v1/stock/reserve` | Reserve stock for order |
| POST | `/internal/v1/stock/release` | Release reservation |
| POST | `/internal/v1/stock/deduct` | Deduct stock after payment |
| POST | `/internal/v1/stock/transfer` | Transfer between warehouses |

## Events Published

| Event | Trigger |
|-------|---------|
| `StockReserved` | Stock reserved for order |
| `StockReleased` | Reservation released |
| `StockDeducted` | Stock deducted after payment |
| `LowStockAlert` | Stock below threshold |

**Current integration:** events are published to RabbitMQ (`ecommerce.events`) via `DomainEventPublisher`. When the broker is down, the envelope is logged.

## Events Consumed

| Event | Action |
|-------|--------|
| `OrderCreated` | Reserve stock (async flow, Phase 9+) |
| `OrderCancelled` | Release reservation |
| `PaymentSucceeded` | Deduct stock |
| `PaymentFailed` | Release reservation |

## Dependencies

| Service | Purpose |
|---------|---------|
| auth-service | JWT validation for admin routes |
| catalog-service | Product/variant SKU validation (REST, Phase 9+) |
| order-service | Order ID reference for reservations |
| notification-service | Low stock alerts (via event, Phase 13) |

## Local Development

```bash
cd services/inventory-service
composer install
cp .env.example .env
php artisan key:generate
php artisan migrate --seed
php artisan test
```

**Docker port:** `8004` (via root `docker compose up -d`)

## Environment Variables

| Variable | Default | Description |
|----------|---------|-------------|
| `AUTH_SERVICE_VALIDATE_URL` | `http://auth-service:8000/internal/v1/tokens/validate` | JWT validation endpoint |

## Implementation Phase

Phase 7 — **Complete**
