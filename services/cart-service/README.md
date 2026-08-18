# Cart Service

Shopping cart for guest and authenticated users.

**Status:** Phase 8 complete — 5 PHPUnit tests passing.

## Domain Ownership

- Guest carts (session/token-based)
- Authenticated user carts
- Cart items (product, variant, quantity)
- Cart totals (subtotal, tax, shipping estimate, discount)
- Cart expiration
- Coupon application (validated via coupon-service)

**Does NOT own:** Product catalog data, final order prices, or payment processing.

## Database

**Database:** `cart_db`

**Cache:** Redis for guest cart session TTL tracking.

### Tables

| Table | Purpose |
|-------|---------|
| `carts` | Cart records (guest token or user_id) |
| `cart_items` | Line items in cart |

## Public API (via Gateway)

Optional JWT — guests use `X-Guest-Cart-Token` header.

| Method | Endpoint | Description |
|--------|----------|-------------|
| GET | `/api/v1/cart` | Get current cart |
| POST | `/api/v1/cart/items` | Add item to cart |
| PUT | `/api/v1/cart/items/{id}` | Update item quantity |
| DELETE | `/api/v1/cart/items/{id}` | Remove item |
| DELETE | `/api/v1/cart` | Clear cart |
| POST | `/api/v1/cart/coupon` | Apply coupon |
| DELETE | `/api/v1/cart/coupon` | Remove coupon |
| POST | `/api/v1/cart/merge` | Merge guest cart into user cart (auth required) |

## Internal API

| Method | Endpoint | Description |
|--------|----------|-------------|
| GET | `/internal/v1/carts/{id}` | Get cart for checkout |
| POST | `/internal/v1/carts/{id}/checkout` | Initiate checkout |

## Events Published

| Event | Trigger |
|-------|---------|
| `CartCheckedOut` | Cart submitted for order creation |

**Current integration:** events are published to RabbitMQ (`ecommerce.events`) via `DomainEventPublisher`. When the broker is down, the envelope is logged.

## Events Consumed

None in initial implementation.

## Dependencies

| Service | Purpose |
|---------|---------|
| auth-service | Optional JWT validation |
| catalog-service | Product/variant details and prices (REST) |
| inventory-service | Stock availability check (REST) |
| coupon-service | Coupon validation (REST) |
| Redis | Guest cart session TTL |

## Business Rules

- All prices fetched from catalog-service at cart time
- Cart totals recalculated server-side on every change
- Guest carts expire after configurable TTL (default 7 days)
- Merge guest cart into user cart on login via `/cart/merge`

## Local Development

```bash
cd services/cart-service
composer install
cp .env.example .env
php artisan key:generate
php artisan migrate
php artisan test
```

**Docker port:** `8005` (via root `docker compose up -d`)

## Environment Variables

| Variable | Default | Description |
|----------|---------|-------------|
| `AUTH_SERVICE_VALIDATE_URL` | `http://auth-service:8000/internal/v1/tokens/validate` | JWT validation endpoint |
| `CATALOG_SERVICE_PRODUCT_URL` | `http://catalog-service:8000/internal/v1/products` | Catalog internal API |
| `INVENTORY_SERVICE_CHECK_URL` | `http://inventory-service:8000/internal/v1/stock/check` | Stock check endpoint |
| `COUPON_SERVICE_VALIDATE_URL` | `http://coupon-service:8000/internal/v1/coupons/validate` | Coupon validation endpoint |
| `CART_GUEST_TTL` | `604800` | Guest cart TTL in seconds |

## Implementation Phase

Phase 8 — **Complete**
