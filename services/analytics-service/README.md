# Analytics Service

Business metrics, reporting, and dashboard analytics.

**Status:** Phase 15 complete — 5 PHPUnit tests passing.

## Domain Ownership

- Aggregated sales metrics
- Customer analytics
- Product performance data
- Conversion rate tracking
- Event-sourced read models for reporting

**Does NOT own:** Raw transactional data. Aggregates from events.

## Database

**Database:** `analytics_db`

### Tables

| Table | Purpose |
|-------|---------|
| `daily_sales` | Daily revenue and order counts |
| `monthly_sales` | Monthly aggregates |
| `product_metrics` | Per-product sales data |
| `category_metrics` | Per-category sales data |
| `customer_metrics` | Customer growth data |
| `conversion_events` | Conversion funnel events |
| `metric_counters` | Global counters |
| `processed_events` | Idempotent event consumption |

## Public API (Admin Only)

| Method | Endpoint | Description |
|--------|----------|-------------|
| GET | `/api/v1/analytics/dashboard` | Dashboard summary cards |
| GET | `/api/v1/analytics/revenue` | Revenue chart data |
| GET | `/api/v1/analytics/orders` | Order chart data |
| GET | `/api/v1/analytics/customers` | Customer growth data |
| GET | `/api/v1/analytics/products/top` | Top products |
| GET | `/api/v1/analytics/categories/top` | Top categories |
| GET | `/api/v1/analytics/sales/daily` | Daily sales |
| GET | `/api/v1/analytics/sales/monthly` | Monthly sales |

## Internal API

| Method | Endpoint | Description |
|--------|----------|-------------|
| POST | `/internal/v1/events/consume` | Consume domain event (pre-RabbitMQ) |

## Events Consumed

| Event | Action |
|-------|--------|
| `UserRegistered` | Increment customer count |
| `OrderCreated` | Track order + product/category metrics |
| `PaymentSucceeded` | Update revenue metrics |
| `PaymentFailed` | Track failed payments |
| `OrderCancelled` | Adjust order metrics |
| `RefundCreated` | Track refund metrics |
| `ProductCreated` | Update product count |
| `CouponApplied` | Track coupon usage |
| `ReviewCreated` | Track review metrics |

## Local Development

```bash
cd services/analytics-service
composer install
cp .env.example .env
php artisan key:generate
php artisan migrate
php artisan test
```

**Docker port:** `8014`

## Implementation Phase

Phase 15 — **Complete**
