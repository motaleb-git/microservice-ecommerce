"use client";

import Link from "next/link";
import { Suspense } from "react";
import { useSearchParams } from "next/navigation";
import { useQuery } from "@tanstack/react-query";
import { EmptyState } from "@/components/ui/EmptyState";
import { Spinner } from "@/components/ui/Spinner";
import { api, ApiClientError } from "@/lib/api";
import { formatMoney } from "@/lib/format";
import type { Order } from "@/types/order";

function SuccessContent() {
  const searchParams = useSearchParams();
  const orderId = searchParams.get("order_id");

  const { data, isLoading, error } = useQuery({
    queryKey: ["order", orderId],
    enabled: Boolean(orderId),
    queryFn: () => api.get<Order>(`/orders/${orderId}`),
  });

  if (!orderId) {
    return (
      <EmptyState
        title="Order confirmed"
        description="Your order was placed, but no order id was provided in the URL."
        action={
          <Link href="/orders" className="text-sm font-semibold text-[color:var(--color-accent)]">
            View orders
          </Link>
        }
      />
    );
  }

  return (
    <div className="page-pad max-w-xl text-center">
      <p className="animate-fade-in text-sm font-semibold uppercase tracking-widest text-[color:var(--color-accent)]">
        Thank you
      </p>
      <h1 className="animate-slide-up mt-3 font-display text-4xl font-bold">
        Order placed
      </h1>
      <p className="mt-4 text-[color:var(--color-ink)]/65">
        We&apos;ve received your order
        {data?.order_number ? ` #${data.order_number}` : ""}.
      </p>

      {isLoading && (
        <div className="mt-8 flex justify-center">
          <Spinner />
        </div>
      )}

      {error && (
        <p className="mt-6 text-sm text-[color:var(--color-ink)]/55">
          {error instanceof ApiClientError
            ? error.message
            : "Order details will appear in your account shortly."}
        </p>
      )}

      {data && (
        <div className="mt-8 bg-[color:var(--color-mist)] p-6 text-left text-sm">
          <p>
            <span className="text-[color:var(--color-ink)]/55">Status:</span>{" "}
            {data.status}
          </p>
          <p className="mt-2">
            <span className="text-[color:var(--color-ink)]/55">Total:</span>{" "}
            {formatMoney(data.currency || "USD", data.total)}
          </p>
        </div>
      )}

      <div className="mt-8 flex flex-wrap justify-center gap-4">
        <Link
          href={`/orders/${orderId}`}
          className="text-sm font-semibold text-[color:var(--color-accent)]"
        >
          View order details
        </Link>
        <Link href="/shop" className="text-sm text-[color:var(--color-ink)]/60">
          Continue shopping
        </Link>
      </div>
    </div>
  );
}

export default function OrderSuccessPage() {
  return (
    <Suspense
      fallback={
        <div className="flex justify-center py-24">
          <Spinner />
        </div>
      }
    >
      <SuccessContent />
    </Suspense>
  );
}
