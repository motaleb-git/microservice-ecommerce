"use client";

import { Suspense, useState } from "react";
import { useRouter, useSearchParams } from "next/navigation";
import { useQuery } from "@tanstack/react-query";
import { ProductGrid } from "@/components/product/ProductGrid";
import { Button } from "@/components/ui/Button";
import { EmptyState } from "@/components/ui/EmptyState";
import { Input } from "@/components/ui/Input";
import { Spinner } from "@/components/ui/Spinner";
import { api, ApiClientError } from "@/lib/api";
import type { Product } from "@/types/catalog";

function SearchContent() {
  const searchParams = useSearchParams();
  const router = useRouter();
  const q = searchParams.get("q") || "";
  const [draft, setDraft] = useState(q);

  const { data, isLoading, error, isFetching } = useQuery({
    queryKey: ["search", q],
    enabled: q.trim().length > 0,
    queryFn: async () => {
      const result = await api.get<Product[] | { products?: Product[]; hits?: Product[] }>(
        "/search/products",
        { params: { q } },
      );
      if (Array.isArray(result)) return result;
      if (Array.isArray(result.products)) return result.products;
      if (Array.isArray(result.hits)) return result.hits;
      return [];
    },
  });

  const submit = (e: React.FormEvent) => {
    e.preventDefault();
    router.push(`/search?q=${encodeURIComponent(draft.trim())}`);
  };

  return (
    <div className="page-pad">
      <h1 className="page-title">Search</h1>
      <p className="page-lead">Find products across the Northline catalog.</p>

      <form onSubmit={submit} className="mt-8 flex max-w-xl gap-3">
        <Input
          name="q"
          value={draft}
          onChange={(e) => setDraft(e.target.value)}
          placeholder="Search products…"
          className="flex-1"
        />
        <Button type="submit">Search</Button>
      </form>

      <div className="mt-10">
        {!q && (
          <EmptyState
            title="Start searching"
            description="Enter a product name, SKU, or keyword."
          />
        )}
        {q && (isLoading || isFetching) && (
          <div className="flex justify-center py-16">
            <Spinner />
          </div>
        )}
        {q && error && (
          <EmptyState
            title="Search unavailable"
            description={
              error instanceof ApiClientError
                ? error.message
                : "Please try again shortly."
            }
          />
        )}
        {q && !isLoading && !error && (data?.length ?? 0) === 0 && (
          <EmptyState
            title="No results"
            description={`Nothing matched “${q}”.`}
          />
        )}
        {data && data.length > 0 && <ProductGrid products={data} />}
      </div>
    </div>
  );
}

export default function SearchPage() {
  return (
    <Suspense
      fallback={
        <div className="flex justify-center py-24">
          <Spinner />
        </div>
      }
    >
      <SearchContent />
    </Suspense>
  );
}
