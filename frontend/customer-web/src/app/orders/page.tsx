"use client";

import Link from "next/link";
import { useQuery } from "@tanstack/react-query";
import { EmptyState } from "@/components/ui/EmptyState";
import { Spinner } from "@/components/ui/Spinner";
import { api, ApiClientError } from "@/lib/api";
import { formatMoney } from "@/lib/format";
import { useAuthStore } from "@/stores/auth-store";
import type { Order } from "@/types/order";

export default function OrdersPage() {
  const accessToken = useAuthStore((s) => s.accessToken);

  const { data, isLoading, error } = useQuery({
    queryKey: ["orders"],
    enabled: Boolean(accessToken),
    queryFn: async () => {
      const result = await api.get<Order[]>("/orders");
      return Array.isArray(result) ? result : [];
    },
  });

  if (!accessToken) {
    return (
      <EmptyState
        title="Sign in required"
        description="View your order history after signing in."
        action={
          <Link
            href="/login?next=/orders"
            className="text-sm font-semibold text-[color:var(--color-accent)]"
          >
            Sign in
          </Link>
        }
      />
    );
  }

  if (isLoading) {
    return (
      <div className="flex justify-center py-24">
        <Spinner />
      </div>
    );
  }

  if (error) {
    return (
      <EmptyState
        title="Could not load orders"
        description={
          error instanceof ApiClientError
            ? error.message
            : "Please try again later."
        }
      />
    );
  }

  if (!data?.length) {
    return (
      <EmptyState
        title="No orders yet"
        description="When you place an order, it will show up here."
        action={
          <Link href="/shop" className="text-sm font-semibold text-[color:var(--color-accent)]">
            Start shopping
          </Link>
        }
      />
    );
  }

  return (
    <div className="page-pad">
      <h1 className="page-title">Orders</h1>
      <p className="page-lead">Your recent purchases and their status.</p>
      <ul className="mt-10 divide-y divide-[color:var(--color-ink)]/10">
        {data.map((order) => (
          <li key={order.id} className="flex flex-wrap items-center justify-between gap-4 py-5">
            <div>
              <Link
                href={`/orders/${order.id}`}
                className="font-display text-lg font-semibold hover:text-[color:var(--color-accent)]"
              >
                {order.order_number || order.id.slice(0, 8)}
              </Link>
              <p className="mt-1 text-sm text-[color:var(--color-ink)]/55">
                {order.status}
                {order.created_at
                  ? ` · ${new Date(order.created_at).toLocaleDateString()}`
                  : ""}
              </p>
            </div>
            <p className="text-sm font-medium">
              {formatMoney(order.currency || "USD", order.total)}
            </p>
          </li>
        ))}
      </ul>
    </div>
  );
}
