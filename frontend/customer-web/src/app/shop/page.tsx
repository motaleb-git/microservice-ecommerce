"use client";

import { useMemo } from "react";
import { useRouter, useSearchParams } from "next/navigation";
import { Suspense } from "react";
import { ProductGrid } from "@/components/product/ProductGrid";
import { EmptyState } from "@/components/ui/EmptyState";
import { Spinner } from "@/components/ui/Spinner";
import { useCategories, useProducts } from "@/hooks/useCatalog";
import { ApiClientError } from "@/lib/api";

function ShopContent() {
  const searchParams = useSearchParams();
  const router = useRouter();
  const sort = searchParams.get("sort") || "created_at";
  const direction = searchParams.get("direction") || "desc";
  const categoryId = searchParams.get("category_id") || undefined;
  const q = searchParams.get("q") || undefined;

  const { data: categories } = useCategories();
  const { data, isLoading, error } = useProducts({
    sort,
    direction,
    category_id: categoryId,
    q,
    limit: 24,
  });

  const setParam = (key: string, value: string) => {
    const next = new URLSearchParams(searchParams.toString());
    if (!value) next.delete(key);
    else next.set(key, value);
    router.push(`/shop?${next.toString()}`);
  };

  const categoryOptions = useMemo(() => categories ?? [], [categories]);

  return (
    <div className="page-pad">
      <h1 className="page-title">Shop</h1>
      <p className="page-lead">Browse the full Northline collection.</p>

      <div className="mt-8 flex flex-wrap gap-3">
        <select
          className="rounded-md border border-[color:var(--color-ink)]/15 bg-white px-3 py-2 text-sm"
          value={categoryId || ""}
          onChange={(e) => setParam("category_id", e.target.value)}
        >
          <option value="">All categories</option>
          {categoryOptions.map((c) => (
            <option key={c.id} value={c.id}>
              {c.name}
            </option>
          ))}
        </select>
        <select
          className="rounded-md border border-[color:var(--color-ink)]/15 bg-white px-3 py-2 text-sm"
          value={`${sort}:${direction}`}
          onChange={(e) => {
            const [s, d] = e.target.value.split(":");
            setParam("sort", s);
            const next = new URLSearchParams(searchParams.toString());
            next.set("sort", s);
            next.set("direction", d);
            router.push(`/shop?${next.toString()}`);
          }}
        >
          <option value="created_at:desc">Newest</option>
          <option value="price:asc">Price: low to high</option>
          <option value="price:desc">Price: high to low</option>
          <option value="name:asc">Name A–Z</option>
          <option value="rating_avg:desc">Top rated</option>
        </select>
      </div>

      <div className="mt-10">
        {isLoading && (
          <div className="flex justify-center py-16">
            <Spinner />
          </div>
        )}
        {error && (
          <EmptyState
            title="Could not load products"
            description={
              error instanceof ApiClientError
                ? error.message
                : "Please try again later."
            }
          />
        )}
        {!isLoading && !error && (data?.products.length ?? 0) === 0 && (
          <EmptyState
            title="No products found"
            description="Try adjusting filters or check back soon."
          />
        )}
        {data && data.products.length > 0 && (
          <ProductGrid products={data.products} />
        )}
      </div>
    </div>
  );
}

export default function ShopPage() {
  return (
    <Suspense
      fallback={
        <div className="flex justify-center py-24">
          <Spinner />
        </div>
      }
    >
      <ShopContent />
    </Suspense>
  );
}
