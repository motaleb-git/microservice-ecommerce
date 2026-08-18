"use client";

import Link from "next/link";
import { useParams } from "next/navigation";
import { useQuery } from "@tanstack/react-query";
import { Card } from "@/components/ui/Card";
import { EmptyState } from "@/components/ui/EmptyState";
import { Spinner } from "@/components/ui/Spinner";
import { Table } from "@/components/ui/Table";
import { Badge } from "@/components/ui/Badge";
import { useAuth } from "@/hooks/useAuth";
import { apiRequest, ApiClientError, unwrapList } from "@/lib/api";
import { formatCurrency, formatDateTime } from "@/lib/format";
import type { Order, TimelineEvent } from "@/types";

export default function OrderDetailPage() {
  const params = useParams<{ id: string }>();
  const id = params.id;
  const { accessToken } = useAuth();

  const order = useQuery({
    queryKey: ["orders", id],
    enabled: Boolean(accessToken && id),
    queryFn: () => apiRequest<Order>(`/orders/${id}`, { token: accessToken }),
  });

  const timeline = useQuery({
    queryKey: ["orders", id, "timeline"],
    enabled: Boolean(accessToken && id),
    queryFn: () =>
      apiRequest<TimelineEvent[]>(`/orders/${id}/timeline`, { token: accessToken }),
  });

  if (order.isLoading) {
    return (
      <div className="flex justify-center py-16">
        <Spinner className="h-8 w-8" />
      </div>
    );
  }

  if (order.isError || !order.data?.data) {
    return (
      <Card>
        <EmptyState
          title="Order not found"
          description={
            order.error instanceof ApiClientError
              ? order.error.message
              : "Unable to load order."
          }
          action={
            <Link href="/orders" className="text-sm text-[var(--accent)] hover:underline">
              Back to orders
            </Link>
          }
        />
      </Card>
    );
  }

  const data = order.data.data;
  const items = unwrapList(data.items);
  const events = unwrapList(timeline.data?.data);

  return (
    <div className="space-y-4">
      <Card
        title={`Order ${data.order_number || data.id}`}
        action={
          <Link href="/orders" className="text-sm text-[var(--accent)] hover:underline">
            All orders
          </Link>
        }
      >
        <div className="grid gap-3 sm:grid-cols-4">
          <div>
            <p className="text-xs text-[var(--ink-muted)]">Status</p>
            <Badge className="mt-1">{data.status || "—"}</Badge>
          </div>
          <div>
            <p className="text-xs text-[var(--ink-muted)]">Total</p>
            <p className="mt-1 font-medium">{formatCurrency(data.total)}</p>
          </div>
          <div>
            <p className="text-xs text-[var(--ink-muted)]">Created</p>
            <p className="mt-1 font-medium">{formatDateTime(data.created_at)}</p>
          </div>
          <div>
            <p className="text-xs text-[var(--ink-muted)]">Customer</p>
            <p className="mt-1 font-medium">{data.user_id || "—"}</p>
          </div>
        </div>
      </Card>

      <Card title="Line items">
        <Table
          rows={items}
          rowKey={(r) => r.id || `${r.sku}-${r.name}`}
          empty={<EmptyState title="No line items" />}
          columns={[
            { key: "name", header: "Item", render: (r) => r.name || r.sku || "—" },
            { key: "sku", header: "SKU", render: (r) => r.sku || "—" },
            { key: "qty", header: "Qty", render: (r) => r.quantity ?? "—" },
            {
              key: "price",
              header: "Unit",
              render: (r) => formatCurrency(r.unit_price),
            },
            {
              key: "total",
              header: "Total",
              render: (r) => formatCurrency(r.total),
            },
          ]}
        />
      </Card>

      <Card title="Timeline">
        {timeline.isLoading ? (
          <Spinner />
        ) : timeline.isError ? (
          <EmptyState
            title="Timeline unavailable"
            description={
              timeline.error instanceof ApiClientError
                ? timeline.error.message
                : "Request failed"
            }
          />
        ) : (
          <ul className="space-y-3">
            {events.length === 0 ? (
              <EmptyState title="No timeline events" />
            ) : (
              events.map((event, idx) => (
                <li
                  key={event.id || `${event.status}-${idx}`}
                  className="flex gap-3 border-l-2 border-[var(--accent)] pl-3"
                >
                  <div>
                    <p className="text-sm font-medium text-[var(--ink)]">
                      {event.status || "Update"}
                    </p>
                    {event.note ? (
                      <p className="text-sm text-[var(--ink-muted)]">{event.note}</p>
                    ) : null}
                    <p className="text-xs text-[var(--ink-faint)]">
                      {formatDateTime(event.created_at)}
                    </p>
                  </div>
                </li>
              ))
            )}
          </ul>
        )}
      </Card>
    </div>
  );
}
