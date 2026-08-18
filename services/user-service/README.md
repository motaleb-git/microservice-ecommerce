# User Service

User profiles, addresses, and account preferences.

**Status:** Phase 5 complete — 7 PHPUnit tests passing.

## Domain Ownership

- User profile (name, avatar URL, phone)
- Shipping and billing addresses
- Account preferences (language, currency, notifications)
- Account settings

**Does NOT own:** Authentication credentials (auth-service) or auth tokens.

## Database

**Database:** `user_db`

### Tables

| Table | Purpose |
|-------|---------|
| `profiles` | User profile data (references `auth_user_id` UUID) |
| `addresses` | Shipping/billing addresses |
| `preferences` | Language, currency, notification settings |
| `processed_events` | Idempotent event processing ledger |

## Identity Reference

Stores `auth_user_id` (UUID) as an opaque reference to auth-service. No foreign key to `auth_db`.

## Public API (via Gateway)

All endpoints require a valid JWT (validated via auth-service).

| Method | Endpoint | Description |
|--------|----------|-------------|
| GET | `/api/v1/users/me` | Get current user profile |
| PUT | `/api/v1/users/me` | Update profile |
| POST | `/api/v1/users/me/avatar` | Set avatar URL |
| GET | `/api/v1/users/me/addresses` | List addresses |
| POST | `/api/v1/users/me/addresses` | Create address |
| PUT | `/api/v1/users/me/addresses/{id}` | Update address |
| DELETE | `/api/v1/users/me/addresses/{id}` | Delete address |
| GET | `/api/v1/users/me/preferences` | Get preferences |
| PUT | `/api/v1/users/me/preferences` | Update preferences |

## Internal API

| Method | Endpoint | Description |
|--------|----------|-------------|
| POST | `/internal/v1/users/provision` | Create profile + preferences (idempotent) |
| GET | `/internal/v1/users/{auth_user_id}` | Get user profile by auth ID |
| GET | `/internal/v1/users/{auth_user_id}/addresses/default` | Default shipping address |

## Events Published

None directly. Profile creation triggered by consumed events.

## Events Consumed

| Event | Action |
|-------|--------|
| `UserRegistered` | Create default profile and preferences |

**Current integration:** auth-service still provisions profiles over HTTP on registration. A RabbitMQ consumer also handles `UserRegistered` idempotently (`php artisan messaging:consume`).

## Dependencies

| Service | Purpose |
|---------|---------|
| auth-service | JWT validation, user identity |
| media-service | Avatar upload and storage (port 8013) |

## Local Development

```bash
cd services/user-service
composer install
cp .env.example .env
php artisan key:generate
php artisan migrate
php artisan test
```

**Docker port:** `8002` (via root `docker compose up -d`)

## Environment Variables

| Variable | Default | Description |
|----------|---------|-------------|
| `AUTH_SERVICE_VALIDATE_URL` | `http://auth-service:8000/internal/v1/tokens/validate` | JWT validation endpoint |

## Implementation Phase

Phase 5 — **Complete**
