"use client";

import Link from "next/link";
import { useMemo } from "react";
import { useQuery } from "@tanstack/react-query";
import { Card } from "@/components/ui/Card";
import { EmptyState } from "@/components/ui/EmptyState";
import { Spinner } from "@/components/ui/Spinner";
import { Table } from "@/components/ui/Table";
import { Badge } from "@/components/ui/Badge";
import { useAuth } from "@/hooks/useAuth";
import { apiRequest, ApiClientError, unwrapList } from "@/lib/api";
import { formatCurrency, formatDateTime } from "@/lib/format";
import type { Order } from "@/types";

function statusTone(status?: string) {
  const s = (status || "").toUpperCase();
  if (s.includes("CANCEL") || s.includes("FAIL")) return "danger" as const;
  if (s.includes("DELIVER") || s.includes("PAID")) return "success" as const;
  if (s.includes("PENDING")) return "warning" as const;
  return "neutral" as const;
}

export default function OrdersPage() {
  const { accessToken } = useAuth();

  const query = useQuery({
    queryKey: ["orders"],
    enabled: Boolean(accessToken),
    queryFn: () =>
      apiRequest<Order[]>("/orders", {
        token: accessToken,
        params: { limit: 50 },
      }),
  });

  const rows = useMemo(() => unwrapList(query.data?.data), [query.data]);

  return (
    <Card title="Orders">
      {query.isLoading ? (
        <div className="flex justify-center py-10">
          <Spinner />
        </div>
      ) : query.isError ? (
        <EmptyState
          title="Could not load orders"
          description={
            query.error instanceof ApiClientError
              ? query.error.message
              : "Request failed"
          }
        />
      ) : (
        <Table
          rows={rows}
          rowKey={(r) => r.id}
          empty={
            <EmptyState
              title="No orders"
              description="Orders API is user-scoped; staff may only see orders tied to the authenticated account unless the gateway expands visibility."
            />
          }
          columns={[
            {
              key: "number",
              header: "Order",
              render: (r) => (
                <Link className="text-[var(--accent)] hover:underline" href={`/orders/${r.id}`}>
                  {r.order_number || r.id.slice(0, 8)}
                </Link>
              ),
            },
            {
              key: "status",
              header: "Status",
              render: (r) => <Badge tone={statusTone(r.status)}>{r.status || "—"}</Badge>,
            },
            {
              key: "total",
              header: "Total",
              render: (r) => formatCurrency(r.total),
            },
            {
              key: "created",
              header: "Created",
              render: (r) => formatDateTime(r.created_at),
            },
          ]}
        />
      )}
    </Card>
  );
}
