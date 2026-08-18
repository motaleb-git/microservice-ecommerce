"use client";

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
import type { Payment } from "@/types";

export default function PaymentsPage() {
  const { accessToken } = useAuth();

  const query = useQuery({
    queryKey: ["payments", "history"],
    enabled: Boolean(accessToken),
    retry: false,
    queryFn: async () => {
      try {
        return await apiRequest<Payment[]>("/payments/history", {
          token: accessToken,
          params: { limit: 50 },
        });
      } catch (err) {
        if (err instanceof ApiClientError && err.status === 404) {
          return apiRequest<Payment[]>("/payments", {
            token: accessToken,
            params: { limit: 50 },
          });
        }
        throw err;
      }
    },
  });

  const rows = useMemo(() => unwrapList(query.data?.data), [query.data]);

  return (
    <Card title="Payments">
      {query.isLoading ? (
        <div className="flex justify-center py-10">
          <Spinner />
        </div>
      ) : query.isError ? (
        <EmptyState
          title="Could not load payments"
          description={
            query.error instanceof ApiClientError
              ? query.error.message
              : "Payment history may be user-scoped."
          }
        />
      ) : (
        <Table
          rows={rows}
          rowKey={(r) => r.id}
          empty={<EmptyState title="No payments found" />}
          columns={[
            { key: "id", header: "Payment", render: (r) => r.id.slice(0, 8) },
            { key: "order", header: "Order", render: (r) => r.order_id || "—" },
            {
              key: "amount",
              header: "Amount",
              render: (r) => formatCurrency(r.amount),
            },
            {
              key: "gateway",
              header: "Gateway",
              render: (r) => r.gateway || "—",
            },
            {
              key: "status",
              header: "Status",
              render: (r) => <Badge>{r.status || "—"}</Badge>,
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
