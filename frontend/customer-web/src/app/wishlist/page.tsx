"use client";

import { useQueries } from "@tanstack/react-query";
import Link from "next/link";
import { ProductGrid } from "@/components/product/ProductGrid";
import { EmptyState } from "@/components/ui/EmptyState";
import { Spinner } from "@/components/ui/Spinner";
import { resolveProductBySlugOrId } from "@/hooks/useCatalog";
import { useWishlistStore } from "@/stores/wishlist-store";
import type { Product } from "@/types/catalog";

export default function WishlistPage() {
  const productIds = useWishlistStore((s) => s.productIds);

  const queries = useQueries({
    queries: productIds.map((id) => ({
      queryKey: ["wishlist-product", id],
      queryFn: () => resolveProductBySlugOrId(id),
      retry: false,
    })),
  });

  const isLoading = queries.some((q) => q.isLoading);
  const products = queries
    .map((q) => q.data)
    .filter((p): p is Product => Boolean(p));

  if (productIds.length === 0) {
    return (
      <EmptyState
        title="Your wishlist is empty"
        description="Save products you love while browsing."
        action={
          <Link
            href="/shop"
            className="text-sm font-semibold text-[color:var(--color-accent)]"
          >
            Browse shop
          </Link>
        }
      />
    );
  }

  return (
    <div className="page-pad">
      <h1 className="page-title">Wishlist</h1>
      <p className="page-lead">
        {productIds.length} saved item{productIds.length === 1 ? "" : "s"}.
      </p>
      <div className="mt-10">
        {isLoading && products.length === 0 && (
          <div className="flex justify-center py-16">
            <Spinner />
          </div>
        )}
        {!isLoading && products.length === 0 && (
          <EmptyState
            title="Could not load wishlist items"
            description="Products may be unavailable. Try again later."
          />
        )}
        {products.length > 0 && <ProductGrid products={products} />}
      </div>
    </div>
  );
}
