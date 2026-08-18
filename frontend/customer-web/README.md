# Customer Website (Phase 16)

**Northline** storefront for micro-ecommerce — complete and functional against the API gateway.

## Stack

| Technology | Purpose |
|------------|---------|
| Next.js 15 (App Router) | React framework |
| React 19 | UI library |
| TypeScript | Type safety |
| Tailwind CSS 4 | Styling |
| TanStack Query | Server state |
| Zustand | Auth, guest cart, wishlist |

## Architecture

```text
frontend/customer-web/
├── src/
│   ├── app/                  # App Router pages
│   ├── components/           # Layout, UI, product, home
│   ├── lib/                  # API client, format, constants
│   ├── hooks/                # Cart & catalog hooks
│   ├── stores/               # Zustand (persist)
│   └── types/                # Shared TypeScript types
├── .env.example
├── next.config.ts            # standalone + image remotePatterns
└── package.json
```

## Pages

| Page | Route | Description |
|------|-------|-------------|
| Home | `/` | Full-bleed hero + featured products |
| Shop | `/shop` | Listing with category & sort filters |
| Category | `/category/[slug]` | Category products via `category_id` |
| Product Details | `/product/[slug]` | PDP, add to cart, reviews |
| Search | `/search` | `GET /search/products?q=` |
| Wishlist | `/wishlist` | Local IDs + product fetch |
| Cart | `/cart` | Guest/auth cart from server |
| Checkout | `/checkout` | Address → shipping → coupon → summary → payment |
| Order Success | `/order/success` | Confirmation |
| Order History | `/orders` | Auth required |
| Order Details | `/orders/[id]` | Detail, timeline, tracking |
| Profile | `/profile` | `GET/PUT /users/me` |
| Addresses | `/profile/addresses` | Manage addresses |
| Login | `/login` | Login + optional cart merge |
| Register | `/register` | Register with `password_confirmation` |
| Forgot Password | `/forgot-password` | Password reset request |

## Environment

Copy `.env.example`:

```bash
NEXT_PUBLIC_API_URL=http://localhost:8000/api/v1
```

All browser calls go through the gateway. Prices, discounts, tax, and shipping come from server responses.

## Local development

```bash
cd frontend/customer-web
npm install
npm run dev
npm test   # Vitest helpers
```

App: [http://localhost:3000](http://localhost:3000)

## Docker

Port **3000**. Compose service: `customer-web`.

```bash
docker compose up -d --build customer-web
```

Build arg / env: `NEXT_PUBLIC_API_URL` (browser calls the host-mapped API gateway).

## Design

- Brand: **Northline**
- Palette: ink `#0B1F2A`, mist `#E8EEF2`, paper `#F5F7F8`, accent teal `#1F8A7A`, warm `#E07A3D`
- Fonts: Syne (display) + Figtree (body) via `next/font`
- Full-bleed home hero, brand-first composition, intentional fade/slide motion

## Business rules

- Frontend never invents final payable amounts
- Guest cart token via `X-Guest-Cart-Token`; auth via `Authorization: Bearer`
- Checkout creates orders with `Idempotency-Key`, then initiates payment (`stripe`, `paypal`, `sslcommerz`, `cod`)

## Phase status

**Phase 16 — complete**
