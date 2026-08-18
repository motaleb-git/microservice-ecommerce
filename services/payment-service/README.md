# Payment Service

Payment processing, verification, and refunds.

**Status:** Phase 10 complete — 9 PHPUnit tests passing.

## Domain Ownership

- Payment records and transactions
- Payment gateway integrations (Stripe, PayPal, SSLCommerz, COD)
- Webhook handling
- Refund processing
- Transaction history
- Idempotency for payment operations

**Does NOT own:** Order status or inventory.

## Database

**Database:** `payment_db`

### Tables

| Table | Purpose |
|-------|---------|
| `payments` | Payment master records |
| `transactions` | Individual transaction attempts |
| `refunds` | Refund records |
| `webhook_logs` | Incoming webhook audit log |

## Supported Gateways

| Gateway | Type | Local behavior |
|---------|------|----------------|
| Stripe | Card payments | Simulated checkout + verify/webhook |
| PayPal | Digital wallet | Simulated checkout + verify/webhook |
| SSLCommerz | Regional gateway | Simulated checkout + verify/webhook |
| Cash on Delivery | Offline payment | Pending until server-side verify |

## Public API (via Gateway)

| Method | Endpoint | Description |
|--------|----------|-------------|
| POST | `/api/v1/payments` | Create payment for order |
| GET | `/api/v1/payments/{id}` | Payment status |
| POST | `/api/v1/payments/{id}/verify` | Verify payment (server-side) |
| GET | `/api/v1/payments/history` | User payment history |

## Internal API

| Method | Endpoint | Description |
|--------|----------|-------------|
| POST | `/internal/v1/payments/create` | Create payment (order-service) |
| POST | `/internal/v1/payments/refund` | Process refund |
| GET | `/internal/v1/payments/{id}` | Payment by ID |

## Webhooks

| Endpoint | Gateway |
|----------|---------|
| `POST /webhooks/stripe` | Stripe events |
| `POST /webhooks/paypal` | PayPal IPN |
| `POST /webhooks/sslcommerz` | SSLCommerz callback |

Send `X-Webhook-Signature` (or `Stripe-Signature`) matching `STRIPE_WEBHOOK_SECRET` / gateway secret.

## Events Published

| Event | Trigger |
|-------|---------|
| `PaymentCreated` | Payment initiated |
| `PaymentSucceeded` | Payment verified successful |
| `PaymentFailed` | Payment failed or declined |
| `RefundCreated` | Refund processed |

**Current integration:** events go through the `outbox_messages` table, then RabbitMQ. Flush unpublished rows with `php artisan messaging:outbox-flush`.

On success/failure/refund the service also best-effort updates order status via order-service internal API.

## Events Consumed

| Event | Action |
|-------|--------|
| `OrderCreated` | Create pending payment record (future consumer) |

## Dependencies

| Service | Purpose |
|---------|---------|
| auth-service | JWT validation |
| order-service | Order reference, amount verification, status sync |
| External gateways | Stripe, PayPal, SSLCommerz (simulated locally) |

## Business Rules

- Never trust payment success from frontend — use `/verify` or signed webhooks
- Always verify payment server-side with gateway adapter
- All payment create/refund operations support idempotency keys
- Webhook signatures must be validated

## Local Development

```bash
cd services/payment-service
composer install
cp .env.example .env
php artisan key:generate
php artisan migrate
php artisan test
```

**Docker port:** `8007` (via root `docker compose up -d`)

## Environment Variables

| Variable | Default | Description |
|----------|---------|-------------|
| `AUTH_SERVICE_VALIDATE_URL` | `http://auth-service:8000/internal/v1/tokens/validate` | JWT validation |
| `ORDER_SERVICE_SHOW_URL` | `http://order-service:8000/internal/v1/orders` | Order fetch |
| `ORDER_SERVICE_STATUS_URL` | `http://order-service:8000/internal/v1/orders` | Order status update |
| `PAYMENT_CHECKOUT_BASE_URL` | `https://checkout.local/pay` | Simulated checkout base |
| `STRIPE_WEBHOOK_SECRET` | `local-webhook-secret` | Stripe webhook secret |
| `PAYPAL_WEBHOOK_SECRET` | `local-webhook-secret` | PayPal webhook secret |
| `SSLCOMMERZ_WEBHOOK_SECRET` | `local-webhook-secret` | SSLCommerz webhook secret |

## Implementation Phase

Phase 10 — **Complete**
