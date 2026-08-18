"use client";

import { useMemo } from "react";
import { useQuery } from "@tanstack/react-query";
import { Card } from "@/components/ui/Card";
import { EmptyState } from "@/components/ui/EmptyState";
import { Spinner } from "@/components/ui/Spinner";
import { Table } from "@/components/ui/Table";
import { useAuth } from "@/hooks/useAuth";
import { apiRequest, ApiClientError, unwrapList } from "@/lib/api";
import { formatCurrency, formatDate, formatNumber } from "@/lib/format";
import type { SalesPoint, TopProduct } from "@/types";

export default function ReportsPage() {
  const { accessToken } = useAuth();

  const daily = useQuery({
    queryKey: ["reports", "daily"],
    enabled: Boolean(accessToken),
    queryFn: () =>
      apiRequest<SalesPoint[]>("/analytics/sales/daily", { token: accessToken }),
  });

  const monthly = useQuery({
    queryKey: ["reports", "monthly"],
    enabled: Boolean(accessToken),
    queryFn: () =>
      apiRequest<SalesPoint[]>("/analytics/sales/monthly", { token: accessToken }),
  });

  const top = useQuery({
    queryKey: ["reports", "top-products"],
    enabled: Boolean(accessToken),
    queryFn: () =>
      apiRequest<TopProduct[]>("/analytics/products/top", {
        token: accessToken,
        params: { limit: 10 },
      }),
  });

  const dailyRows = useMemo(() => unwrapList(daily.data?.data), [daily.data]);
  const monthlyRows = useMemo(() => unwrapList(monthly.data?.data), [monthly.data]);
  const topRows = useMemo(() => unwrapList(top.data?.data), [top.data]);

  return (
    <div className="space-y-4">
      <Card title="Daily sales">
        {daily.isLoading ? (
          <Spinner />
        ) : daily.isError ? (
          <EmptyState
            title="Daily sales unavailable"
            description={
              daily.error instanceof ApiClientError
                ? daily.error.message
                : "Request failed"
            }
          />
        ) : (
          <Table
            rows={dailyRows}
            rowKey={(r) => r.date || String(r.gross_revenue)}
            empty={<EmptyState title="No daily sales data" />}
            columns={[
              { key: "date", header: "Date", render: (r) => formatDate(r.date) },
              {
                key: "orders",
                header: "Orders",
                render: (r) => formatNumber(r.order_count),
              },
              {
                key: "gross",
                header: "Gross",
                render: (r) => formatCurrency(r.gross_revenue),
              },
              {
                key: "net",
                header: "Net",
                render: (r) => formatCurrency(r.net_revenue),
              },
            ]}
          />
        )}
      </Card>

      <Card title="Monthly sales">
        {monthly.isLoading ? (
          <Spinner />
        ) : monthly.isError ? (
          <EmptyState
            title="Monthly sales unavailable"
            description={
              monthly.error instanceof ApiClientError
                ? monthly.error.message
                : "Request failed"
            }
          />
        ) : (
          <Table
            rows={monthlyRows}
            rowKey={(r) => r.month || r.date || String(r.gross_revenue)}
            empty={<EmptyState title="No monthly sales data" />}
            columns={[
              {
                key: "month",
                header: "Month",
                render: (r) => r.month || formatDate(r.date),
              },
              {
                key: "orders",
                header: "Orders",
                render: (r) => formatNumber(r.order_count),
              },
              {
                key: "gross",
                header: "Gross",
                render: (r) => formatCurrency(r.gross_revenue),
              },
            ]}
          />
        )}
      </Card>

      <Card title="Top products">
        {top.isLoading ? (
          <Spinner />
        ) : top.isError ? (
          <EmptyState
            title="Top products unavailable"
            description={
              top.error instanceof ApiClientError
                ? top.error.message
                : "Request failed"
            }
          />
        ) : (
          <Table
            rows={topRows}
            rowKey={(r) => r.product_id || r.sku || r.name || "row"}
            empty={<EmptyState title="No product metrics" />}
            columns={[
              { key: "name", header: "Product", render: (r) => r.name || r.sku || "—" },
              { key: "sku", header: "SKU", render: (r) => r.sku || "—" },
              {
                key: "units",
                header: "Units",
                render: (r) => formatNumber(r.units_sold),
              },
              {
                key: "revenue",
                header: "Revenue",
                render: (r) => formatCurrency(r.revenue),
              },
            ]}
          />
        )}
      </Card>
    </div>
  );
}
