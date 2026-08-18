import Link from "next/link";
import { BRAND_NAME } from "@/lib/constants";

export function SiteFooter() {
  return (
    <footer className="mt-auto border-t border-[color:var(--color-ink)]/10 bg-[color:var(--color-mist)]">
      <div className="mx-auto flex max-w-6xl flex-col gap-6 px-4 py-10 md:flex-row md:items-end md:justify-between md:px-6">
        <div>
          <p className="font-display text-xl font-bold text-[color:var(--color-ink)]">
            {BRAND_NAME}
          </p>
          <p className="mt-2 max-w-sm text-sm text-[color:var(--color-ink)]/65">
            Considered essentials for everyday life — crafted quietly, shipped
            carefully.
          </p>
        </div>
        <div className="flex flex-wrap gap-5 text-sm text-[color:var(--color-ink)]/70">
          <Link href="/shop" className="hover:text-[color:var(--color-accent)]">
            Shop
          </Link>
          <Link href="/search" className="hover:text-[color:var(--color-accent)]">
            Search
          </Link>
          <Link href="/orders" className="hover:text-[color:var(--color-accent)]">
            Orders
          </Link>
          <Link href="/profile" className="hover:text-[color:var(--color-accent)]">
            Profile
          </Link>
        </div>
      </div>
      <div className="border-t border-[color:var(--color-ink)]/8 px-4 py-4 text-center text-xs text-[color:var(--color-ink)]/45 md:px-6">
        © {new Date().getFullYear()} {BRAND_NAME}. All rights reserved.
      </div>
    </footer>
  );
}
