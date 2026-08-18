# Review Service

Product ratings, reviews, and moderation.

**Status:** Phase 12 complete — 6 PHPUnit tests passing.

## Domain Ownership

- Product ratings (1–5 stars)
- Review text and review images
- Verified purchase flag
- Review moderation workflow
- Review reports
- Helpful review votes

## Database

**Database:** `review_db`

### Tables

| Table | Purpose |
|-------|---------|
| `reviews` | Review master records |
| `review_images` | Review image references |
| `review_reports` | Reported reviews |
| `review_helpful_votes` | Helpful vote tracking |
| `review_moderation_log` | Moderation audit trail |

## Public API (via Gateway)

| Method | Endpoint | Description |
|--------|----------|-------------|
| GET | `/api/v1/reviews/products/{product_id}` | List product reviews |
| POST | `/api/v1/reviews` | Submit review |
| PUT | `/api/v1/reviews/{id}` | Update own review |
| DELETE | `/api/v1/reviews/{id}` | Delete own review |
| POST | `/api/v1/reviews/{id}/helpful` | Mark review helpful |
| POST | `/api/v1/reviews/{id}/report` | Report review |
| GET | `/api/v1/reviews` | List all reviews (admin) |
| PATCH | `/api/v1/reviews/{id}/moderate` | Moderate review (admin) |

## Internal API

| Method | Endpoint | Description |
|--------|----------|-------------|
| GET | `/internal/v1/reviews/products/{product_id}/summary` | Rating summary |
| POST | `/internal/v1/reviews/verify-purchase` | Check verified purchase |

## Events Published

| Event | Trigger |
|-------|---------|
| `ReviewCreated` | New review submitted |

**Current integration:** events are published to RabbitMQ (`ecommerce.events`) via `DomainEventPublisher`. When the broker is down, the envelope is logged.

## Dependencies

| Service | Purpose |
|---------|---------|
| catalog-service | Product existence validation (REST) |
| order-service | Verified purchase check (REST, best-effort) |
| auth-service | User identity (JWT) |

## Local Development

```bash
cd services/review-service
composer install
cp .env.example .env
php artisan key:generate
php artisan migrate
php artisan test
```

**Docker port:** `8010`

## Implementation Phase

Phase 12 — **Complete**
