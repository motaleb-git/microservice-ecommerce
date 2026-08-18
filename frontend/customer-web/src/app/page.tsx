"use client";

import Link from "next/link";
import { Hero } from "@/components/home/Hero";
import { ProductGrid } from "@/components/product/ProductGrid";
import { EmptyState } from "@/components/ui/EmptyState";
import { Spinner } from "@/components/ui/Spinner";
import { useProducts } from "@/hooks/useCatalog";
import { ApiClientError } from "@/lib/api";

export default function HomePage() {
  const { data, isLoading, error } = useProducts({ featured: 1, limit: 8 });

  return (
    <>
      <Hero />
      <section className="page-pad">
        <div className="mb-8 flex items-end justify-between gap-4">
          <div>
            <h2 className="page-title">Featured</h2>
            <p className="page-lead">A curated selection from the current season.</p>
          </div>
          <Link
            href="/shop"
            className="hidden text-sm font-semibold text-[color:var(--color-accent)] hover:opacity-80 sm:inline"
          >
            View all
          </Link>
        </div>

        {isLoading && (
          <div className="flex justify-center py-16">
            <Spinner />
          </div>
        )}

        {error && (
          <EmptyState
            title="Unable to load products"
            description={
              error instanceof ApiClientError
                ? error.message
                : "The catalog is temporarily unavailable."
            }
            action={
              <Link
                href="/shop"
                className="text-sm font-semibold text-[color:var(--color-accent)]"
              >
                Browse shop
              </Link>
            }
          />
        )}

        {!isLoading && !error && (data?.products.length ?? 0) === 0 && (
          <EmptyState
            title="No featured products yet"
            description="Check back soon, or browse the full shop."
            action={
              <Link
                href="/shop"
                className="text-sm font-semibold text-[color:var(--color-accent)]"
              >
                Go to shop
              </Link>
            }
          />
        )}

        {data && data.products.length > 0 && (
          <ProductGrid products={data.products} />
        )}
      </section>
    </>
  );
}
