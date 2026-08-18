# Media Service

File upload, storage, and optional image variants. Files live in MinIO (local) / S3 (production), not in the app container.

**Status:** Integrated — PHPUnit tests + Docker on port **8013**.

## Public API (via Gateway, JWT required)

| Method | Endpoint | Description |
|--------|----------|-------------|
| POST | `/api/v1/media/upload` | Upload a single file (`file`, optional `type`, `product_id`) |
| POST | `/api/v1/media/upload/multiple` | Upload multiple files (`files[]`) |
| GET | `/api/v1/media/{id}` | File metadata |
| DELETE | `/api/v1/media/{id}` | Delete file |
| GET | `/api/v1/media/{id}/url` | Public object URL (+ variants) |

`type`: `product`, `gallery`, `avatar`, `review`, `other`

## Internal API

| Method | Endpoint |
|--------|----------|
| POST | `/internal/v1/media/upload` |
| GET | `/internal/v1/media/{id}` |
| POST | `/internal/v1/events/consume` |

## Events Consumed

| Event | Action |
|-------|--------|
| `ProductDeleted` | Delete stored files for `product_id` |

RabbitMQ queue: `media.events` (`php artisan messaging:consume`).

## Configuration

```env
MEDIA_DISK=s3
MEDIA_PUBLIC_URL=http://localhost:9000/media
AWS_ENDPOINT=http://minio:9000
AWS_BUCKET=media
AWS_USE_PATH_STYLE_ENDPOINT=true
```

Tests use the `public` disk (`Storage::fake`).

## Implementation Phase

Phase 6+ — **Complete**
