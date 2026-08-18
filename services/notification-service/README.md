# Notification Service

Multi-channel notification delivery and logging.

**Status:** Phase 13 complete — 6 PHPUnit tests passing.

## Domain Ownership

- Notification templates
- Notification delivery logs
- In-app notification records
- Email, SMS, and push notification dispatch

**Does NOT own:** Business events that trigger notifications.

## Database

**Database:** `notification_db`

### Tables

| Table | Purpose |
|-------|---------|
| `notification_templates` | Email/SMS/push templates |
| `notifications` | Notification records |
| `notification_logs` | Delivery status audit |
| `in_app_notifications` | In-app notification inbox |
| `processed_events` | Idempotent event consumption |

## Channels

| Channel | Description |
|---------|-------------|
| Email | Laravel Mail (log/array locally) |
| SMS | Simulated provider stub |
| Push | Simulated provider stub |
| In-app | User notification inbox |

## Public API (via Gateway)

| Method | Endpoint | Description |
|--------|----------|-------------|
| GET | `/api/v1/notifications` | List user notifications |
| PATCH | `/api/v1/notifications/{id}/read` | Mark as read |
| DELETE | `/api/v1/notifications/{id}` | Delete notification |

## Internal API

| Method | Endpoint | Description |
|--------|----------|-------------|
| POST | `/internal/v1/notifications/send` | Queue notification for delivery |
| POST | `/internal/v1/events/consume` | Consume domain event (pre-RabbitMQ) |

## Events Consumed

| Event | Notification |
|-------|-------------|
| `UserRegistered` | Welcome email + in-app |
| `OrderCreated` | Order confirmation |
| `PaymentSucceeded` | Payment receipt |
| `PaymentFailed` | Payment failure notice |
| `OrderShipped` | Shipping notification |
| `OrderDelivered` | Delivery confirmation |
| `RefundCreated` | Refund confirmation |
| `PasswordReset` | Password reset email |
| `LowStockAlert` | Admin low stock alert |

RabbitMQ consumer: `php artisan messaging:consume` (Compose sidecar `notification-consumer`). HTTP `/internal/v1/events/consume` remains for tests.

## Events Published

None. Notification service is a consumer-only service.

## Business Rules

- Delivery happens via queued jobs (`SendNotificationJob`)
- Idempotent event consumption via `processed_events.event_id`
- User channel preferences are respected when a `user_id` is provided

## Local Development

```bash
cd services/notification-service
composer install
cp .env.example .env
php artisan key:generate
php artisan migrate --seed
php artisan test
```

**Docker port:** `8011`

## Implementation Phase

Phase 13 — **Complete**
