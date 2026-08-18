"use client";

import Link from "next/link";
import { usePathname } from "next/navigation";
import clsx from "clsx";
import { BRAND_NAME } from "@/lib/constants";
import { useCartQuery } from "@/hooks/useCartQuery";
import { useAuthStore } from "@/stores/auth-store";
import { useWishlistStore } from "@/stores/wishlist-store";

export function SiteHeader() {
  const pathname = usePathname();
  const user = useAuthStore((s) => s.user);
  const clearSession = useAuthStore((s) => s.clearSession);
  const wishlistCount = useWishlistStore((s) => s.productIds.length);
  const { data: cart } = useCartQuery();
  const cartCount = cart?.totals?.item_count ?? 0;

  const nav = [
    { href: "/shop", label: "Shop" },
    { href: "/search", label: "Search" },
  ];

  return (
    <header className="site-header sticky top-0 z-40 border-b border-[color:var(--color-ink)]/10 bg-[color:var(--color-paper)]/90 backdrop-blur-md">
      <div className="mx-auto flex max-w-6xl items-center justify-between gap-4 px-4 py-4 md:px-6">
        <Link
          href="/"
          className="font-display text-2xl font-bold tracking-tight text-[color:var(--color-ink)] transition-opacity hover:opacity-80"
        >
          {BRAND_NAME}
        </Link>

        <nav className="hidden items-center gap-6 md:flex">
          {nav.map((item) => (
            <Link
              key={item.href}
              href={item.href}
              className={clsx(
                "text-sm font-medium tracking-wide transition-colors",
                pathname === item.href || pathname.startsWith(`${item.href}/`)
                  ? "text-[color:var(--color-accent)]"
                  : "text-[color:var(--color-ink)]/70 hover:text-[color:var(--color-ink)]",
              )}
            >
              {item.label}
            </Link>
          ))}
        </nav>

        <div className="flex items-center gap-3 text-sm md:gap-4">
          <Link
            href="/wishlist"
            className="relative text-[color:var(--color-ink)]/80 transition-colors hover:text-[color:var(--color-accent)]"
            aria-label="Wishlist"
          >
            Wishlist
            {wishlistCount > 0 && (
              <span className="ml-1 text-[color:var(--color-warm)]">
                ({wishlistCount})
              </span>
            )}
          </Link>
          <Link
            href="/cart"
            className="relative text-[color:var(--color-ink)]/80 transition-colors hover:text-[color:var(--color-accent)]"
            aria-label="Cart"
          >
            Cart
            {cartCount > 0 && (
              <span className="ml-1 text-[color:var(--color-warm)]">
                ({cartCount})
              </span>
            )}
          </Link>
          {user ? (
            <>
              <Link
                href="/orders"
                className="hidden text-[color:var(--color-ink)]/80 hover:text-[color:var(--color-accent)] sm:inline"
              >
                Orders
              </Link>
              <Link
                href="/profile"
                className="text-[color:var(--color-ink)]/80 hover:text-[color:var(--color-accent)]"
              >
                {user.name?.split(" ")[0] || "Profile"}
              </Link>
              <button
                type="button"
                onClick={() => clearSession()}
                className="text-[color:var(--color-ink)]/60 hover:text-[color:var(--color-ink)]"
              >
                Sign out
              </button>
            </>
          ) : (
            <Link
              href="/login"
              className="font-medium text-[color:var(--color-accent)] hover:opacity-80"
            >
              Sign in
            </Link>
          )}
        </div>
      </div>
    </header>
  );
}
