# Catalog Service

Product catalog, categories, brands, and merchandising data.

**Status:** Phase 6 complete — 10 PHPUnit tests passing.

## Domain Ownership

- Products (simple, variable, digital, bundle)
- Categories and subcategories
- Brands and tags
- Product attributes and variants
- SKU, barcode
- Product images (URLs referencing media-service)
- Product specifications and SEO metadata
- Related products and frequently bought together
- Product status and featured products

**Does NOT own:** Stock levels (inventory-service), prices at checkout (recalculated server-side), search index (search-service).

## Database

**Database:** `catalog_db`

### Tables

| Table | Purpose |
|-------|---------|
| `categories` | Category hierarchy |
| `brands` | Brand definitions |
| `products` | Product master records |
| `product_variants` | SKU-level variants |
| `attributes` | Attribute definitions |
| `attribute_values` | Attribute value options |
| `product_attributes` | Product-attribute pivot |
| `tags` | Product tags |
| `product_tag` | Product-tag pivot |
| `product_images` | Image references (media-service URLs) |
| `product_specifications` | Key-value specs |
| `related_products` | Related product links |
| `frequently_bought_together` | Bundle suggestions |

## Product Types

| Type | Description |
|------|-------------|
| `simple` | Single SKU product |
| `variable` | Product with variants (size, color) |
| `digital` | Downloadable product |
| `bundle` | Product bundle |

## Public API (via Gateway)

| Method | Endpoint | Auth |
|--------|----------|------|
| GET | `/api/v1/products` | Public |
| GET | `/api/v1/products/{id}` | Public |
| GET | `/api/v1/products/{slug}` | Public (same show route; UUID or slug) |
| POST | `/api/v1/products` | Admin |
| PUT | `/api/v1/products/{id}` | Admin |
| DELETE | `/api/v1/products/{id}` | Admin |
| GET | `/api/v1/categories` | Public |
| GET | `/api/v1/categories/{id}` | Public |
| POST | `/api/v1/categories` | Admin |
| PUT | `/api/v1/categories/{id}` | Admin |
| DELETE | `/api/v1/categories/{id}` | Admin |
| GET | `/api/v1/brands` | Public |
| GET | `/api/v1/brands/{id}` | Admin |
| POST | `/api/v1/brands` | Admin |
| PUT | `/api/v1/brands/{id}` | Admin |
| DELETE | `/api/v1/brands/{id}` | Admin |

## Internal API

| Method | Endpoint | Description |
|--------|----------|-------------|
| GET | `/internal/v1/products/{id}` | Product by ID (order/cart use) |
| GET | `/internal/v1/products/bulk?ids[]=` | Bulk fetch by IDs |
| GET | `/internal/v1/products/{id}/price` | Current price for order calculation |

## Events Published

| Event | Trigger |
|-------|---------|
| `ProductCreated` | New product created |
| `ProductUpdated` | Product updated |
| `ProductDeleted` | Product soft deleted |

**Current integration:** events are published to RabbitMQ (`ecommerce.events`) via `DomainEventPublisher`. When the broker is down, the envelope is logged.

## Events Consumed

| Event | Action |
|-------|--------|
| `ReviewCreated` | Update product rating aggregate (Phase 12+) |

## Dependencies

| Service | Purpose |
|---------|---------|
| auth-service | JWT validation for admin routes |
| media-service | Product image upload and URLs (port 8013) |
| search-service | Index sync via events (Phase 14) |
| inventory-service | Stock availability (REST call, not DB) |

## Local Development

```bash
cd services/catalog-service
composer install
cp .env.example .env
php artisan key:generate
php artisan migrate --seed
php artisan test
```

**Docker port:** `8003` (via root `docker compose up -d`)

## Environment Variables

| Variable | Default | Description |
|----------|---------|-------------|
| `AUTH_SERVICE_VALIDATE_URL` | `http://auth-service:8000/internal/v1/tokens/validate` | JWT validation endpoint |

## Implementation Phase

Phase 6 — **Complete**
