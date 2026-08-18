# End-to-end tests (Playwright)

Browser smoke tests for the Northline storefront and admin dashboard, plus an optional gateway health check.

## Prerequisites

- Node.js 20+
- `npm install` in `frontend/customer-web`, `admin/dashboard`, and this folder
- Playwright browsers: `npx playwright install chromium`

API assertions skip automatically if the gateway is not running.

## Run

```bash
cd e2e
npm install
npx playwright install chromium
npm test
```

From the repo root:

```powershell
.\scripts\run-tests.ps1 -E2E
```

```bash
./scripts/run-tests.sh --e2e
```

## Environment

| Variable | Default | Purpose |
|----------|---------|---------|
| `STOREFRONT_URL` | `http://127.0.0.1:3000` | Customer website |
| `ADMIN_URL` | `http://127.0.0.1:3001` | Admin dashboard |
| `GATEWAY_URL` | `http://127.0.0.1:8000` | API gateway |
| `E2E_NO_WEBSERVER` | unset | Set `1` when Next.js is already running |
