# Search Service

Full-text product search powered by OpenSearch.

**Status:** Phase 14 complete — 5 PHPUnit tests passing.

## Domain Ownership

- Product search index (OpenSearch)
- Search queries, filters, and faceted results
- Autocomplete and suggestions

**Does NOT own:** Product catalog data. Index is synced from catalog-service via events.

## Storage

**Primary:** OpenSearch index `products`

**No MySQL database.** Search index is the source of truth for search queries only.
Laravel uses SQLite only for framework bootstrap; product documents live in OpenSearch (or the in-memory array driver for tests).

### Index Fields

| Field | Type | Purpose |
|-------|------|---------|
| `id` | keyword | Product ID |
| `name` | text | Full-text search |
| `description` | text | Full-text search |
| `sku` | keyword | Exact match |
| `category_id` | keyword | Category filter |
| `brand_id` | keyword | Brand filter |
| `price` | float | Price filter/range |
| `rating` | float | Rating filter |
| `status` | keyword | Active/inactive filter |
| `tags` | keyword | Tag filter |
| `featured` | boolean | Featured filter |

## Public API (via Gateway)

| Method | Endpoint | Description |
|--------|----------|-------------|
| GET | `/api/v1/search/products` | Full-text product search |
| GET | `/api/v1/search/autocomplete` | Search autocomplete |
| GET | `/api/v1/search/suggestions` | Search suggestions |

### Query Parameters

- `q` — Search query
- `category_id` — Category filter
- `brand_id` — Brand filter
- `min_price`, `max_price` — Price range
- `min_rating` — Minimum rating
- `featured` — Featured filter
- `sort` — `relevance`, `price_asc`, `price_desc`, `rating`
- `page`, `limit` — Pagination

## Internal API

| Method | Endpoint | Description |
|--------|----------|-------------|
| POST | `/internal/v1/index/products` | Bulk index products |
| DELETE | `/internal/v1/index/products/{id}` | Remove from index |
| POST | `/internal/v1/events/consume` | Consume ProductCreated/Updated/Deleted |

## Drivers

| Driver | When |
|--------|------|
| `opensearch` | Docker / production (`SEARCH_DRIVER=opensearch`) |
| `array` | PHPUnit / local without OpenSearch |

## Events Consumed

| Event | Action |
|-------|--------|
| `ProductCreated` | Index new product |
| `ProductUpdated` | Update index document |
| `ProductDeleted` | Remove from index |

## Local Development

```bash
cd services/search-service
composer install
cp .env.example .env
# For local tests without OpenSearch:
# SEARCH_DRIVER=array
php artisan key:generate
php artisan test
```

**Docker ports:** search-service `8012`, OpenSearch `9200`

```bash
docker compose up -d opensearch search-service
```

## Implementation Phase

Phase 14 — **Complete**
