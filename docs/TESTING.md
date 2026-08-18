# Testing

This repository uses a testing pyramid: service PHPUnit suites, frontend Vitest helpers, and Playwright browser smoke tests.

## Quick start

```powershell
# PHPUnit for every Laravel service + shared messaging package
.\scripts\run-tests.ps1

# Include frontend Vitest
.\scripts\run-tests.ps1 -Frontend

# Include Playwright (starts Next.js unless already running)
.\scripts\run-tests.ps1 -E2E
```

```bash
./scripts/run-tests.sh
./scripts/run-tests.sh --frontend
./scripts/run-tests.sh --e2e
```

Single service:

```bash
cd services/catalog-service
php artisan test
```

## Layers

| Layer | Tool | Location | Isolated from Docker? |
|-------|------|----------|------------------------|
| Service unit/feature | PHPUnit | `services/*/tests` | Yes (SQLite `:memory:`) |
| Messaging library | PHPUnit | `shared/php/messaging/tests` | Yes |
| Frontend helpers | Vitest | `src/**/*.test.ts` in storefront + admin | Yes |
| Browser smoke | Playwright | `e2e/tests` | Next.js only; API cases skip if gateway is down |
| Live gateway | Playwright `api.spec.ts` | Optional | Needs Compose |

PHPUnit uses `APP_ENV=testing`, in-memory SQLite, and mocked auth-service HTTP validation. RabbitMQ is disabled with `MESSAGING_ENABLED=false`.

## Conventions

- Feature tests cover public and internal HTTP APIs, returning the shared success/error envelope.
- Role-gated routes use `actingAsAdmin()` / `actingAsCustomer()` helpers that fake JWT validation.
- Do not call a sister service's database. Mock HTTP clients or consume in-process.
- Frontend never invents money — helper tests check formatting only.
- Playwright UI tests must not require seeded credentials. Login against a live stack is manual / Phase 21 CI.

## Playwright

See [e2e/README.md](../e2e/README.md). Chromium is enough for local smoke:

```bash
cd e2e
npm install
npx playwright install chromium
npm test
```

## Code quality (optional)

| Tool | Command |
|------|---------|
| Laravel Pint | `cd services/<name> && ./vendor/bin/pint --test` |
| ESLint | `npm run lint` in each Next.js app |

PHPStan is listed for CI in Phase 21. It is not required to run tests locally.

## Implementation Phase

Phase 19 — **Complete**
