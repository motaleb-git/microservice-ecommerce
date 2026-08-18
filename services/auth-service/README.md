# Auth Service

Authentication, authorization, and identity management.

**Status:** Phase 4 complete — registration, login, JWT tokens, RBAC, and internal validation API implemented.

## Domain Ownership

- User credentials (email, hashed password)
- JWT access and refresh tokens
- Email verification
- Password reset and OTP
- Roles and permissions (RBAC)
- Session/token lifecycle

## Database

**Database:** `auth_db`

| Table | Purpose |
|-------|---------|
| `users` | Auth identity (UUID, email, password hash) |
| `roles` | Role definitions |
| `permissions` | Permission definitions |
| `role_user` | User-role pivot |
| `permission_role` | Role-permission pivot |
| `refresh_tokens` | Refresh token storage |
| `password_reset_tokens` | Password reset tokens |
| `otp_codes` | OTP verification codes |
| `email_verifications` | Email verification tokens |

## Roles

| Role | Description |
|------|-------------|
| `customer` | Default registered shopper |
| `admin` | Full system administrator |
| `manager` | Store manager |
| `support` | Customer support agent |
| `warehouse_manager` | Inventory and fulfillment |

## Public API (via Gateway)

| Method | Endpoint | Description |
|--------|----------|-------------|
| POST | `/api/v1/auth/register` | Register new user |
| POST | `/api/v1/auth/login` | Login, receive tokens |
| POST | `/api/v1/auth/logout` | Invalidate tokens (auth required) |
| POST | `/api/v1/auth/refresh` | Refresh access token |
| POST | `/api/v1/auth/email/verify` | Verify email |
| POST | `/api/v1/auth/email/resend` | Resend verification email (auth required) |
| POST | `/api/v1/auth/password/forgot` | Request password reset |
| POST | `/api/v1/auth/password/reset` | Reset password with token |
| POST | `/api/v1/auth/otp/send` | Send OTP |
| POST | `/api/v1/auth/otp/verify` | Verify OTP |

## Internal API

| Method | Endpoint | Description |
|--------|----------|-------------|
| POST | `/internal/v1/tokens/validate` | Validate JWT (gateway use) |
| GET | `/internal/v1/users/{id}/roles` | Get user roles |
| GET | `/internal/v1/users/{id}/permissions` | Get user permissions |

## Events Published

| Event | Trigger |
|-------|---------|
| `UserRegistered` | Successful registration |
| `PasswordReset` | Password reset completed |

## Local Development

```bash
cd services/auth-service
cp .env.example .env
php artisan key:generate
php artisan migrate
php artisan db:seed
php artisan serve --port=8001
```

Default admin (from `AdminUserSeeder`):

- Email: `admin@northline.test`
- Password: `password`

Or via Docker Compose:

```bash
docker compose up -d auth-service
curl http://localhost:8001/health
```

## Run Tests

```bash
cd services/auth-service
php artisan test
```

## Configuration

See `.env.example` for:

- `JWT_SECRET`, `JWT_ACCESS_TTL`, `JWT_REFRESH_TTL`
- MySQL `auth_db` connection
- Redis for token blacklist cache
- Login rate limiting settings

## Security Rules

- Passwords hashed with bcrypt
- JWT access + refresh token pair
- Refresh tokens stored hashed in database
- Access token blacklist on logout (cache/redis)
- Login rate limiting
- Internal validation API for API Gateway

## Implementation Phase

Phase 4 — Complete
