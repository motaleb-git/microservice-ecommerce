"use client";

import { useQuery } from "@tanstack/react-query";
import { RevenueChart } from "@/components/charts/RevenueChart";
import { OrdersChart } from "@/components/charts/OrdersChart";
import { CustomersChart } from "@/components/charts/CustomersChart";
import { Card } from "@/components/ui/Card";
import { EmptyState } from "@/components/ui/EmptyState";
import { Spinner } from "@/components/ui/Spinner";
import { useAuth } from "@/hooks/useAuth";
import { apiRequest, ApiClientError, unwrapList } from "@/lib/api";
import { formatCurrency, formatNumber, formatPercent } from "@/lib/format";
import type {
  CustomersPoint,
  DashboardAnalytics,
  OrdersPoint,
  RevenuePoint,
  Warehouse,
} from "@/types";

function Metric({
  label,
  value,
}: {
  label: string;
  value: string;
}) {
  return (
    <div className="rounded-lg border border-[var(--border)] bg-white px-4 py-3">
      <p className="text-xs font-medium uppercase tracking-wide text-[var(--ink-muted)]">
        {label}
      </p>
      <p className="mt-1 font-[family-name:var(--font-display)] text-2xl font-semibold text-[var(--ink)]">
        {value}
      </p>
    </div>
  );
}

export default function DashboardPage() {
  const { accessToken } = useAuth();

  const dashboard = useQuery({
    queryKey: ["analytics", "dashboard"],
    queryFn: () =>
      apiRequest<DashboardAnalytics>("/analytics/dashboard", { token: accessToken }),
    enabled: Boolean(accessToken),
  });

  const revenue = useQuery({
    queryKey: ["analytics", "revenue"],
    queryFn: () =>
      apiRequest<RevenuePoint[]>("/analytics/revenue", { token: accessToken }),
    enabled: Boolean(accessToken),
  });

  const orders = useQuery({
    queryKey: ["analytics", "orders"],
    queryFn: () =>
      apiRequest<OrdersPoint[]>("/analytics/orders", { token: accessToken }),
    enabled: Boolean(accessToken),
  });

  const customers = useQuery({
    queryKey: ["analytics", "customers"],
    queryFn: () =>
      apiRequest<CustomersPoint[]>("/analytics/customers", { token: accessToken }),
    enabled: Boolean(accessToken),
  });

  const inventoryHint = useQuery({
    queryKey: ["inventory", "warehouses"],
    queryFn: () =>
      apiRequest<Warehouse[]>("/inventory/warehouses", { token: accessToken }),
    enabled: Boolean(accessToken),
    retry: false,
  });

  if (dashboard.isLoading) {
    return (
      <div className="flex justify-center py-20">
        <Spinner className="h-8 w-8" />
      </div>
    );
  }

  if (dashboard.isError) {
    const message =
      dashboard.error instanceof ApiClientError
        ? dashboard.error.message
        : "Failed to load dashboard analytics.";
    return (
      <Card>
        <EmptyState
          title="Dashboard unavailable"
          description={message}
        />
      </Card>
    );
  }

  const d = dashboard.data?.data ?? {};
  const revenueData = unwrapList(revenue.data?.data);
  const ordersData = unwrapList(orders.data?.data);
  const customersData = unwrapList(customers.data?.data);
  const warehouses = unwrapList(inventoryHint.data?.data);

  return (
    <div className="space-y-5">
      <div className="grid gap-3 sm:grid-cols-2 xl:grid-cols-4">
        <Metric label="Revenue" value={formatCurrency(d.total_revenue)} />
        <Metric label="Orders" value={formatNumber(d.total_orders)} />
        <Metric label="Customers" value={formatNumber(d.total_customers)} />
        <Metric label="Products" value={formatNumber(d.total_products)} />
        <Metric label="Pending" value={formatNumber(d.pending_orders)} />
        <Metric
          label="Refunds"
          value={`${formatNumber(d.refunds?.count)} · ${formatCurrency(d.refunds?.amount)}`}
        />
        <Metric label="Conversion" value={formatPercent(d.conversion_rate)} />
        <Metric label="AOV" value={formatCurrency(d.average_order_value)} />
      </div>

      {inventoryHint.isSuccess ? (
        <div className="rounded-md border border-[var(--border)] bg-teal-50 px-4 py-3 text-sm text-[var(--accent)]">
          Inventory connected — {warehouses.length} active warehouse
          {warehouses.length === 1 ? "" : "s"}. Check Inventory for SKU stock levels.
        </div>
      ) : inventoryHint.isError ? null : null}

      <div className="grid gap-4 xl:grid-cols-2">
        <Card title="Revenue">
          {revenue.isLoading ? (
            <Spinner />
          ) : revenueData.length ? (
            <RevenueChart data={revenueData} />
          ) : (
            <EmptyState title="No revenue data yet" />
          )}
        </Card>
        <Card title="Orders">
          {orders.isLoading ? (
            <Spinner />
          ) : ordersData.length ? (
            <OrdersChart data={ordersData} />
          ) : (
            <EmptyState title="No order trend data yet" />
          )}
        </Card>
      </div>

      <Card title="Customers">
        {customers.isLoading ? (
          <Spinner />
        ) : customersData.length ? (
          <CustomersChart data={customersData} />
        ) : (
          <EmptyState title="No customer growth data yet" />
        )}
      </Card>
    </div>
  );
}
