# Northline Admin Dashboard

Phase 17 admin console for the micro-ecommerce platform.

## Stack

- **Next.js 15** (App Router) — not Vite
- React 19
- Tailwind CSS 4
- TanStack Query, Zustand, Recharts, Lucide

## Run locally

```bash
cd admin/dashboard
cp .env.example .env.local
npm install
npm run dev
```

App: [http://localhost:3001](http://localhost:3001)  
API default: `NEXT_PUBLIC_API_URL=http://localhost:8000/api/v1`

| Script | Command |
|--------|---------|
| Dev | `next dev --turbopack -p 3001` |
| Build | `next build` (`output: "standalone"`) |
| Start | `next start -p 3001` |
| Test | `npm test` (Vitest) |

## Auth

- `POST /auth/login` via gateway
- Staff roles only: `admin`, `manager`, `support`, `warehouse_manager`
- Customer accounts are blocked
- Tokens + user persisted in `sessionStorage` (Zustand)
- `(admin)` layout redirects unauthenticated / non-staff users to `/login`

## Routes

| Path | Purpose |
|------|---------|
| `/login` | Staff sign-in (outside shell) |
| `/` | Dashboard overview + charts |
| `/users` | Best-effort user list |
| `/products` | Product CRUD table |
| `/categories` | Category list + write attempts |
| `/brands` | Brand list + write attempts |
| `/inventory` | Warehouses, SKU stock, adjustments |
| `/orders` | Order list |
| `/orders/[id]` | Order detail + timeline |
| `/payments` | Payment history |
| `/shipping` | Methods (+ shipments if available) |
| `/coupons` | Lookup / create / delete |
| `/reviews` | Moderate reviews |
| `/customers` | Analytics growth / empty directory |
| `/reports` | Daily/monthly sales + top products |
| `/analytics` | Full analytics charts |
| `/notifications` | Inbox/templates best-effort |
| `/roles` | Roles (API or static RBAC) |
| `/permissions` | Permissions (API or static) |
| `/settings` | API URL, brand, signed-in role |

Sidebar items are filtered by RBAC (`src/lib/rbac.ts`). Dashboard and Settings remain visible for all staff roles. Roles/Permissions are admin-only.

## Docker

Port **3001**. Compose service: `admin-dashboard`.

```bash
docker compose up -d --build admin-dashboard
```

## Staff login

After auth-service seed:

- Email: `admin@northline.test`
- Password: `password`

## Design

- Brand: **Northline Admin**
- Sidebar ink `#0B1F2A`, surface `#F4F6F8`, accent teal `#1F8A7A`, danger `#C2410C`
- Fonts: Syne (display) + Figtree (body)

## Phase status

**Phase 17 — Complete**
