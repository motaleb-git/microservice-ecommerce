# Event Documentation

> **Status:** Phase 18 complete — RabbitMQ publishers, consumers, and outbox wired across Laravel services.

## Overview

Services communicate asynchronously via RabbitMQ using a topic exchange and standard event envelopes. HTTP `/internal/v1/events/consume` endpoints remain available for local/testing dual-write paths. Sync checkout REST calls (inventory reserve, etc.) are unchanged.

## Topology

| Component | Value |
|-----------|-------|
| Exchange | `ecommerce.events` (topic, durable) |
| Routing key format | `{domain}.{action}` (see `MicroEcommerce\Messaging\RoutingKeys`) |
| Envelope version | 1 |
| Definitions | `infrastructure/docker/rabbitmq/definitions.json` |

### Queues and bindings

| Queue | Bindings (routing keys) | Consumer |
|-------|-------------------------|----------|
| `notification.events` | auth.*, order.*, payment.*, shipping.*, inventory.low_stock_alert | notification-service |
| `analytics.events` | auth.user_registered, catalog.*, order.*, payment.*, shipping.*, review.*, coupon.* | analytics-service |
| `search.events` | catalog.product_* | search-service |
| `user.events` | auth.user_registered | user-service |
| `media.events` | catalog.product_deleted | media-service |
| `order.events` | payment.*, shipping.* | order-service |
| `*.events.dlq` | per-service dead-letter | ops |

Each queue has a matching `*.events.dlq`. Full binding list lives in `definitions.json`.

## Configuration

```env
MESSAGING_ENABLED=true
RABBITMQ_HOST=rabbitmq
RABBITMQ_PORT=5672
RABBITMQ_USER=guest
RABBITMQ_PASSWORD=guest
RABBITMQ_VHOST=/
RABBITMQ_EXCHANGE=ecommerce.events
RABBITMQ_QUEUE=<service>.events   # consumers only
RABBITMQ_PREFETCH=10
```

Shared package: `shared/php/messaging` (`micro-ecommerce/messaging`), required by each Laravel service via Composer path repository.

Laravel config: `config/messaging.php` → `App\Messaging\DomainEventPublisher`.

When `MESSAGING_ENABLED=false` or the broker is unreachable, publishers log the envelope (`domain.event`) and do not break the business flow.

## Event Envelope

```json
{
  "event": "OrderCreated",
  "event_id": "550e8400-e29b-41d4-a716-446655440000",
  "occurred_at": "2026-08-14T10:00:00Z",
  "version": 1,
  "correlation_id": "550e8400-e29b-41d4-a716-446655440001",
  "data": {}
}
```

`correlation_id` is taken from request header `X-Correlation-ID` when present.

## Artisan commands

| Command | Services | Purpose |
|---------|----------|---------|
| `php artisan messaging:consume` | notification, analytics, search, user, order, media | Long-running AMQP consumer |
| `php artisan messaging:consume --once` | same | Process one message then exit |
| `php artisan messaging:outbox-flush {--limit=100}` | order, payment | Publish unpublished outbox rows |

Docker Compose sidecars: `notification-consumer`, `analytics-consumer`, `search-consumer`, `user-consumer`, `order-consumer`, `media-consumer`, `order-outbox`, `payment-outbox`.

## Outbox (order-service & payment-service)

1. Domain listener writes a row to `outbox_messages` and attempts an immediate publish.
2. On success, sets `published_at`.
3. `messaging:outbox-flush` (or `order-outbox` / `payment-outbox` sidecars) retries unpublished rows every ~2s.

Other services publish directly via `DomainEventPublisher` (with log fallback).

## Consumers

| Service | Handler | Idempotency |
|---------|---------|-------------|
| notification | `NotificationService::consumeEvent` | `processed_events` |
| analytics | `AnalyticsService::consumeEvent` | `processed_events` |
| search | `SearchService::consumeEvent` | cache key |
| user | `UserProvisioningService::provisionFromRegistration` on `UserRegistered` | `processed_events` |
| media | `MediaService::consumeEvent` on `ProductDeleted` | `processed_events` |
| order | `OrderEventConsumer` → `OrderService::updateStatus` | `processed_events` |

Auth still sync-provisions user profiles over HTTP **and** publishes `UserRegistered` for other consumers. User-service consumer is idempotent.

## HTTP consume (still available)

| Service | Endpoint |
|---------|----------|
| notification | `POST /internal/v1/events/consume` |
| analytics | `POST /internal/v1/events/consume` |
| search | `POST /internal/v1/events/consume` |
| user | `POST /internal/v1/users/provision` |

Use these for tests or when RabbitMQ is down.

## Event Catalog

JSON Schema definitions: [shared/contracts/events/](../shared/contracts/events/).

### Auth

| Event | Publisher | Consumers |
|-------|-----------|-----------|
| UserRegistered | auth-service | user, notification, analytics |
| PasswordReset | auth-service | notification |

### Catalog

| Event | Publisher | Consumers |
|-------|-----------|-----------|
| ProductCreated / Updated / Deleted | catalog-service | search, analytics (+ media for delete) |

### Inventory

| Event | Publisher | Consumers |
|-------|-----------|-----------|
| StockReserved / Released / Deducted | inventory-service | order / notification |
| LowStockAlert | inventory-service | notification |

### Cart / Order / Payment / Shipping / Review / Coupon

Same catalog as architecture docs — publishers emit via `DomainEventPublisher`; RabbitMQ delivers to bound queues.

## Reliability

| Pattern | Description |
|---------|-------------|
| Idempotent consumers | Store `event_id` in `processed_events` (or cache for search) |
| Retry / nack | Handler errors are logged and rethrown so AMQP nack/requeue works |
| Dead Letter Queue | Per-service DLQ for failed messages |
| Outbox | order-service & payment-service durable publish path |
| Correlation ID | Propagated from `X-Correlation-ID` |

See [ARCHITECTURE.md](../ARCHITECTURE.md) for event flow diagrams.
