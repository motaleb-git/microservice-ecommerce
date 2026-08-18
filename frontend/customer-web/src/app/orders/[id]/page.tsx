"use client";

import Link from "next/link";
import { use } from "react";
import { useQuery } from "@tanstack/react-query";
import { EmptyState } from "@/components/ui/EmptyState";
import { Spinner } from "@/components/ui/Spinner";
import { api, ApiClientError } from "@/lib/api";
import { formatMoney } from "@/lib/format";
import { useAuthStore } from "@/stores/auth-store";
import type { Order, OrderStatusHistory, OrderTracking } from "@/types/order";

export default function OrderDetailPage({
  params,
}: {
  params: Promise<{ id: string }>;
}) {
  const { id } = use(params);
  const accessToken = useAuthStore((s) => s.accessToken);

  const orderQuery = useQuery({
    queryKey: ["order", id],
    enabled: Boolean(accessToken),
    queryFn: () => api.get<Order>(`/orders/${id}`),
  });

  const timelineQuery = useQuery({
    queryKey: ["order-timeline", id],
    enabled: Boolean(accessToken),
    queryFn: async () => {
      try {
        const data = await api.get<OrderStatusHistory[]>(`/orders/${id}/timeline`);
        return Array.isArray(data) ? data : [];
      } catch {
        return orderQuery.data?.status_history ?? [];
      }
    },
  });

  const trackingQuery = useQuery({
    queryKey: ["order-tracking", id],
    enabled: Boolean(accessToken),
    queryFn: async () => {
      try {
        return await api.get<OrderTracking>(`/orders/${id}/tracking`);
      } catch {
        return null;
      }
    },
  });

  if (!accessToken) {
    return (
      <EmptyState
        title="Sign in required"
        action={
          <Link
            href={`/login?next=/orders/${id}`}
            className="text-sm font-semibold text-[color:var(--color-accent)]"
          >
            Sign in
          </Link>
        }
      />
    );
  }

  if (orderQuery.isLoading) {
    return (
      <div className="flex justify-center py-24">
        <Spinner />
      </div>
    );
  }

  if (orderQuery.error || !orderQuery.data) {
    return (
      <EmptyState
        title="Order not found"
        description={
          orderQuery.error instanceof ApiClientError
            ? orderQuery.error.message
            : "This order could not be loaded."
        }
      />
    );
  }

  const order = orderQuery.data;
  const currency = order.currency || "USD";
  const timeline =
    timelineQuery.data?.length
      ? timelineQuery.data
      : order.status_history ?? [];

  return (
    <div className="page-pad">
      <p className="text-sm text-[color:var(--color-ink)]/55">
        <Link href="/orders" className="hover:text-[color:var(--color-accent)]">
          Orders
        </Link>{" "}
        / {order.order_number || id.slice(0, 8)}
      </p>
      <h1 className="page-title mt-2">
        Order {order.order_number || id.slice(0, 8)}
      </h1>
      <p className="page-lead capitalize">Status: {order.status}</p>

      <div className="mt-10 grid gap-10 lg:grid-cols-2">
        <section>
          <h2 className="font-display text-xl font-semibold">Items</h2>
          <ul className="mt-4 space-y-3 text-sm">
            {(order.items ?? []).map((item) => (
              <li key={item.id} className="flex justify-between gap-4">
                <span>
                  {item.name} × {item.quantity}
                </span>
                <span>{formatMoney(currency, item.line_total)}</span>
              </li>
            ))}
          </ul>
          <dl className="mt-6 space-y-1 border-t border-[color:var(--color-ink)]/10 pt-4 text-sm">
            <div className="flex justify-between">
              <dt>Subtotal</dt>
              <dd>{formatMoney(currency, order.subtotal)}</dd>
            </div>
            <div className="flex justify-between">
              <dt>Discount</dt>
              <dd>-{formatMoney(currency, order.discount)}</dd>
            </div>
            <div className="flex justify-between">
              <dt>Tax</dt>
              <dd>{formatMoney(currency, order.tax)}</dd>
            </div>
            <div className="flex justify-between">
              <dt>Shipping</dt>
              <dd>{formatMoney(currency, order.shipping_cost)}</dd>
            </div>
            <div className="flex justify-between font-semibold">
              <dt>Total</dt>
              <dd>{formatMoney(currency, order.total)}</dd>
            </div>
          </dl>
        </section>

        <section className="space-y-8">
          <div>
            <h2 className="font-display text-xl font-semibold">Timeline</h2>
            {timeline.length === 0 ? (
              <p className="mt-3 text-sm text-[color:var(--color-ink)]/55">
                No timeline events yet.
              </p>
            ) : (
              <ol className="mt-4 space-y-4 border-l-2 border-[color:var(--color-accent)]/30 pl-4">
                {timeline.map((event, idx) => (
                  <li key={event.id || `${event.status}-${idx}`} className="animate-fade-up">
                    <p className="text-sm font-semibold capitalize">
                      {event.status}
                    </p>
                    {event.note && (
                      <p className="text-xs text-[color:var(--color-ink)]/55">
                        {event.note}
                      </p>
                    )}
                    {event.created_at && (
                      <p className="text-xs text-[color:var(--color-ink)]/40">
                        {new Date(event.created_at).toLocaleString()}
                      </p>
                    )}
                  </li>
                ))}
              </ol>
            )}
          </div>

          <div>
            <h2 className="font-display text-xl font-semibold">Tracking</h2>
            {trackingQuery.isLoading && <Spinner className="mt-4" />}
            {!trackingQuery.isLoading && !trackingQuery.data && (
              <p className="mt-3 text-sm text-[color:var(--color-ink)]/55">
                Tracking details are not available yet.
              </p>
            )}
            {trackingQuery.data && (
              <div className="mt-3 space-y-2 text-sm">
                {trackingQuery.data.carrier && (
                  <p>Carrier: {trackingQuery.data.carrier}</p>
                )}
                {trackingQuery.data.tracking_number && (
                  <p>Number: {trackingQuery.data.tracking_number}</p>
                )}
                {trackingQuery.data.status && (
                  <p>Status: {trackingQuery.data.status}</p>
                )}
                <ul className="mt-3 space-y-2">
                  {(trackingQuery.data.events ?? []).map((ev, i) => (
                    <li key={i} className="text-[color:var(--color-ink)]/70">
                      {ev.description || ev.status}
                      {ev.occurred_at
                        ? ` · ${new Date(ev.occurred_at).toLocaleString()}`
                        : ""}
                    </li>
                  ))}
                </ul>
              </div>
            )}
          </div>
        </section>
      </div>
    </div>
  );
}
