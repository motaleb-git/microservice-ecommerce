"use client";

import { use } from "react";
import { ProductGrid } from "@/components/product/ProductGrid";
import { EmptyState } from "@/components/ui/EmptyState";
import { Spinner } from "@/components/ui/Spinner";
import { useCategoryBySlug, useProducts } from "@/hooks/useCatalog";
import { ApiClientError } from "@/lib/api";

export default function CategoryPage({
  params,
}: {
  params: Promise<{ slug: string }>;
}) {
  const { slug } = use(params);
  const { category, isLoading: catsLoading, error: catsError } =
    useCategoryBySlug(slug);
  const {
    data,
    isLoading: productsLoading,
    error: productsError,
  } = useProducts({
    category_id: category?.id,
    limit: 24,
  });

  const isLoading = catsLoading || (category && productsLoading);
  const error = catsError || productsError;

  if (catsLoading) {
    return (
      <div className="flex justify-center py-24">
        <Spinner />
      </div>
    );
  }

  if (!category) {
    return (
      <EmptyState
        title="Category not found"
        description={`No category matches “${slug}”.`}
      />
    );
  }

  return (
    <div className="page-pad">
      <h1 className="page-title">{category.name}</h1>
      {category.description && (
        <p className="page-lead">{category.description}</p>
      )}

      <div className="mt-10">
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
                : "Please try again later."
            }
          />
        )}
        {!isLoading && !error && (data?.products.length ?? 0) === 0 && (
          <EmptyState
            title="Nothing here yet"
            description="This category has no products."
          />
        )}
        {data && data.products.length > 0 && (
          <ProductGrid products={data.products} />
        )}
      </div>
    </div>
  );
}
