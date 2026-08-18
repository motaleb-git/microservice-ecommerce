"use client";

import Image from "next/image";
import Link from "next/link";
import clsx from "clsx";
import type { Product } from "@/types/catalog";
import { formatMoney, primaryImageUrl } from "@/lib/format";
import { useWishlistStore } from "@/stores/wishlist-store";

export function ProductCard({ product }: { product: Product }) {
  const toggle = useWishlistStore((s) => s.toggle);
  const has = useWishlistStore((s) => s.has(product.id));
  const imageUrl = primaryImageUrl(product.images);
  const currency = product.currency || "USD";

  return (
    <article className="group animate-fade-up relative">
      <Link href={`/product/${product.slug}`} className="block">
        <div className="relative aspect-[4/5] overflow-hidden bg-[color:var(--color-mist)]">
          {imageUrl ? (
            <Image
              src={imageUrl}
              alt={product.name}
              fill
              sizes="(max-width: 768px) 50vw, 25vw"
              className="object-cover transition-transform duration-500 group-hover:scale-[1.03]"
              unoptimized
            />
          ) : (
            <div className="flex h-full items-center justify-center text-sm text-[color:var(--color-ink)]/40">
              No image
            </div>
          )}
        </div>
        <div className="mt-3 space-y-1">
          <h3 className="font-display text-base font-semibold text-[color:var(--color-ink)] transition-colors group-hover:text-[color:var(--color-accent)]">
            {product.name}
          </h3>
          <p className="text-sm text-[color:var(--color-ink)]/75">
            {formatMoney(currency, product.price)}
            {product.compare_at_price != null &&
              product.compare_at_price > product.price && (
                <span className="ml-2 text-[color:var(--color-ink)]/40 line-through">
                  {formatMoney(currency, product.compare_at_price)}
                </span>
              )}
          </p>
        </div>
      </Link>
      <button
        type="button"
        aria-label={has ? "Remove from wishlist" : "Add to wishlist"}
        onClick={() => toggle(product.id)}
        className={clsx(
          "absolute right-3 top-3 flex h-9 w-9 items-center justify-center rounded-full bg-white/90 text-lg shadow-sm transition",
          has
            ? "text-[color:var(--color-warm)]"
            : "text-[color:var(--color-ink)]/50 hover:text-[color:var(--color-warm)]",
        )}
      >
        {has ? "♥" : "♡"}
      </button>
    </article>
  );
}
