"use client";

import Image from "next/image";
import { use, useState } from "react";
import { useQuery } from "@tanstack/react-query";
import { Button } from "@/components/ui/Button";
import { EmptyState } from "@/components/ui/EmptyState";
import { Spinner } from "@/components/ui/Spinner";
import { useProduct } from "@/hooks/useCatalog";
import { useCartMutations } from "@/hooks/useCartQuery";
import { api, ApiClientError } from "@/lib/api";
import { formatMoney, primaryImageUrl } from "@/lib/format";
import { useWishlistStore } from "@/stores/wishlist-store";

type Review = {
  id: string;
  rating: number;
  title?: string | null;
  body?: string | null;
  verified_purchase?: boolean;
  created_at?: string;
};

export default function ProductPage({
  params,
}: {
  params: Promise<{ slug: string }>;
}) {
  const { slug } = use(params);
  const { data: product, isLoading, error } = useProduct(slug);
  const { addItem } = useCartMutations();
  const toggle = useWishlistStore((s) => s.toggle);
  const wished = useWishlistStore((s) =>
    product ? s.has(product.id) : false,
  );
  const [qty, setQty] = useState(1);
  const [message, setMessage] = useState<string | null>(null);

  const reviewsQuery = useQuery({
    queryKey: ["reviews", product?.id],
    enabled: Boolean(product?.id),
    queryFn: async () => {
      const data = await api.get<Review[] | { reviews?: Review[] }>(
        `/reviews/products/${product!.id}`,
      );
      return Array.isArray(data) ? data : data.reviews ?? [];
    },
  });

  if (isLoading) {
    return (
      <div className="flex justify-center py-24">
        <Spinner />
      </div>
    );
  }

  if (error || !product) {
    return (
      <EmptyState
        title="Product not found"
        description={
          error instanceof ApiClientError
            ? error.message
            : "This product may have been removed."
        }
      />
    );
  }

  const imageUrl = primaryImageUrl(product.images);
  const currency = product.currency || "USD";

  const onAdd = async () => {
    setMessage(null);
    try {
      await addItem.mutateAsync({
        product_id: product.id,
        quantity: qty,
      });
      setMessage("Added to cart");
    } catch (err) {
      setMessage(
        err instanceof ApiClientError ? err.message : "Could not add to cart",
      );
    }
  };

  return (
    <div className="page-pad">
      <div className="grid gap-10 md:grid-cols-2">
        <div className="relative aspect-[4/5] overflow-hidden bg-[color:var(--color-mist)] animate-fade-in">
          {imageUrl ? (
            <Image
              src={imageUrl}
              alt={product.name}
              fill
              className="object-cover"
              sizes="(max-width: 768px) 100vw, 50vw"
              unoptimized
              priority
            />
          ) : (
            <div className="flex h-full items-center justify-center text-[color:var(--color-ink)]/40">
              No image
            </div>
          )}
        </div>

        <div className="animate-slide-up">
          <p className="text-sm uppercase tracking-widest text-[color:var(--color-accent)]">
            {product.brand?.name || product.category?.name || "Northline"}
          </p>
          <h1 className="mt-2 font-display text-3xl font-bold md:text-4xl">
            {product.name}
          </h1>
          <p className="mt-4 text-xl text-[color:var(--color-ink)]">
            {formatMoney(currency, product.price)}
          </p>
          {product.short_description && (
            <p className="mt-4 text-[color:var(--color-ink)]/70">
              {product.short_description}
            </p>
          )}
          {product.description && (
            <p className="mt-4 whitespace-pre-line text-sm leading-relaxed text-[color:var(--color-ink)]/65">
              {product.description}
            </p>
          )}

          <div className="mt-8 flex flex-wrap items-center gap-3">
            <label className="flex items-center gap-2 text-sm">
              Qty
              <input
                type="number"
                min={1}
                value={qty}
                onChange={(e) =>
                  setQty(Math.max(1, Number(e.target.value) || 1))
                }
                className="w-20 rounded-md border border-[color:var(--color-ink)]/15 px-2 py-2"
              />
            </label>
            <Button onClick={onAdd} loading={addItem.isPending}>
              Add to cart
            </Button>
            <Button
              variant="ghost"
              onClick={() => toggle(product.id)}
              aria-label="Toggle wishlist"
            >
              {wished ? "♥ Saved" : "♡ Wishlist"}
            </Button>
          </div>
          {message && (
            <p className="mt-3 text-sm text-[color:var(--color-accent)]">
              {message}
            </p>
          )}
        </div>
      </div>

      <section className="mt-16 border-t border-[color:var(--color-ink)]/10 pt-10">
        <h2 className="font-display text-2xl font-semibold">Reviews</h2>
        {reviewsQuery.isLoading && (
          <div className="mt-6">
            <Spinner />
          </div>
        )}
        {reviewsQuery.error && (
          <p className="mt-4 text-sm text-[color:var(--color-ink)]/55">
            Reviews unavailable right now.
          </p>
        )}
        {!reviewsQuery.isLoading &&
          !reviewsQuery.error &&
          (reviewsQuery.data?.length ?? 0) === 0 && (
            <p className="mt-4 text-sm text-[color:var(--color-ink)]/55">
              No reviews yet.
            </p>
          )}
        <ul className="mt-6 space-y-6">
          {reviewsQuery.data?.map((review) => (
            <li key={review.id} className="border-b border-[color:var(--color-ink)]/8 pb-6">
              <p className="text-sm font-semibold">
                {"★".repeat(review.rating)}
                <span className="font-normal text-[color:var(--color-ink)]/40">
                  {"☆".repeat(Math.max(0, 5 - review.rating))}
                </span>
                {review.title ? ` · ${review.title}` : ""}
              </p>
              {review.body && (
                <p className="mt-2 text-sm text-[color:var(--color-ink)]/70">
                  {review.body}
                </p>
              )}
            </li>
          ))}
        </ul>
      </section>
    </div>
  );
}
