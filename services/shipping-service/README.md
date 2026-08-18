# Shipping Service

Shipping methods, rates, shipments, and tracking.

**Status:** Phase 11 complete — 8 PHPUnit tests passing.

## Domain Ownership

- Shipping methods and carriers
- Shipping zones and rate rules
- Shipment records
- Tracking numbers and delivery status
- Courier integration architecture (simulated locally)

## Database

**Database:** `shipping_db`

### Tables

| Table | Purpose |
|-------|---------|
| `shipping_methods` | Available shipping methods |
| `shipping_zones` | Geographic zones |
| `shipping_rates` | Rate rules per zone/method |
| `shipments` | Shipment records |
| `tracking_events` | Tracking status history |

## Shipment Statuses

```text
PENDING → PROCESSING → SHIPPED → IN_TRANSIT → OUT_FOR_DELIVERY → DELIVERED
                                                              ↓
                                                           FAILED
```

## Public API (via Gateway)

| Method | Endpoint | Description |
|--------|----------|-------------|
| GET | `/api/v1/shipping/methods` | Available shipping methods |
| POST | `/api/v1/shipping/rates` | Calculate shipping rate |
| GET | `/api/v1/shipping/shipments/{id}` | Shipment detail (auth) |
| GET | `/api/v1/shipping/shipments/{id}/tracking` | Tracking info (auth) |

## Internal API

| Method | Endpoint | Description |
|--------|----------|-------------|
| POST | `/internal/v1/shipments/create` | Create shipment for order |
| PATCH | `/internal/v1/shipments/{id}/status` | Update shipment status |
| GET | `/internal/v1/shipments/{id}` | Shipment by ID |
| GET/POST | `/internal/v1/rates/calculate` | Calculate rate (cart use) |

## Events Published

| Event | Trigger |
|-------|---------|
| `ShipmentCreated` | Shipment created for order |
| `OrderShipped` | Shipment dispatched |
| `OrderDelivered` | Delivery confirmed |

**Current integration:** events are published to RabbitMQ (`ecommerce.events`) via `DomainEventPublisher`. When the broker is down, the envelope is logged.

On create/ship/deliver the service also best-effort updates order status via order-service internal API.

## Events Consumed

| Event | Action |
|-------|--------|
| `OrderCreated` | Prepare shipment (after payment) — future consumer |
| `PaymentSucceeded` | Trigger shipment creation — future consumer |

## Dependencies

| Service | Purpose |
|---------|---------|
| auth-service | JWT validation for shipment views |
| order-service | Order and address data (REST) |
| External couriers | Tracking API integration (architecture) |

## Seeded Methods

| Code | Carrier | Est. days |
|------|---------|-----------|
| `standard` | Acme Logistics | 5–8 |
| `express` | Acme Express | 2–3 |
| `overnight` | Acme Air | 1 |

Zones: `US_DOMESTIC` (US) and `INTERNATIONAL` (wildcard `*`).

## Local Development

```bash
cd services/shipping-service
composer install
cp .env.example .env
php artisan key:generate
php artisan migrate --seed
php artisan test
```

**Docker port:** `8008` (via root `docker compose up -d`)

## Environment Variables

| Variable | Default | Description |
|----------|---------|-------------|
| `AUTH_SERVICE_VALIDATE_URL` | `http://auth-service:8000/internal/v1/tokens/validate` | JWT validation |
| `ORDER_SERVICE_SHOW_URL` | `http://order-service:8000/internal/v1/orders` | Order fetch |
| `ORDER_SERVICE_STATUS_URL` | `http://order-service:8000/internal/v1/orders` | Order status update |

## Implementation Phase

Phase 11 — **Complete**
