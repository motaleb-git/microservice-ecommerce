# Coupon Service

Discount coupons and promotional codes.

**Status:** Phase 12 complete — 9 PHPUnit tests passing.

## Domain Ownership

- Coupon definitions and rules
- Usage tracking and limits
- Coupon validation logic
- Product/category-specific coupon rules

## Database

**Database:** `coupon_db`

### Tables

| Table | Purpose |
|-------|---------|
| `coupons` | Coupon master records |
| `coupon_rules` | Product/category restrictions |
| `coupon_usages` | Per-user and global usage tracking |

## Coupon Types

| Type | Description |
|------|-------------|
| `percentage` | Percentage discount |
| `fixed` | Fixed amount discount |
| `free_shipping` | Waive shipping cost |

## Public API (via Gateway)

| Method | Endpoint | Description |
|--------|----------|-------------|
| POST | `/api/v1/coupons/validate` | Validate coupon code |
| GET | `/api/v1/coupons` | List coupons (admin) |
| GET | `/api/v1/coupons/{code}` | Get coupon details (admin) |
| POST | `/api/v1/coupons` | Create coupon (admin) |
| PUT | `/api/v1/coupons/{id}` | Update coupon (admin) |
| DELETE | `/api/v1/coupons/{id}` | Delete coupon (admin) |

## Internal API

| Method | Endpoint | Description |
|--------|----------|-------------|
| POST | `/internal/v1/coupons/validate` | Validate for cart/order |
| POST | `/internal/v1/coupons/{id}/apply` | Record coupon usage |
| POST | `/internal/v1/coupons/{id}/release` | Release usage on cancel |

Cart-service compatible response: `{ valid, discount_amount, code }`.

## Events Published

| Event | Trigger |
|-------|---------|
| `CouponApplied` | Coupon successfully applied to order |

**Current integration:** events are published to RabbitMQ (`ecommerce.events`) via `DomainEventPublisher`. When the broker is down, the envelope is logged.

## Seeded Coupons

| Code | Type | Value |
|------|------|-------|
| `SAVE50` | fixed | $50 (min $100) |
| `PERCENT10` | percentage | 10% (cap $100) |
| `FREESHIP` | free_shipping | shipping cost |

## Local Development

```bash
cd services/coupon-service
composer install
cp .env.example .env
php artisan key:generate
php artisan migrate --seed
php artisan test
```

**Docker port:** `8009`

## Implementation Phase

Phase 12 — **Complete**
