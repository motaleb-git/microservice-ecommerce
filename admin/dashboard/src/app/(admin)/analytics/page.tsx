"use client";

import { useMemo } from "react";
import { useQuery } from "@tanstack/react-query";
import { RevenueChart } from "@/components/charts/RevenueChart";
import { OrdersChart } from "@/components/charts/OrdersChart";
import { CustomersChart } from "@/components/charts/CustomersChart";
import { Card } from "@/components/ui/Card";
import { EmptyState } from "@/components/ui/EmptyState";
import { Spinner } from "@/components/ui/Spinner";
import { Table } from "@/components/ui/Table";
import { useAuth } from "@/hooks/useAuth";
import { apiRequest, ApiClientError, unwrapList } from "@/lib/api";
import { formatCurrency, formatNumber } from "@/lib/format";
import type {
  CustomersPoint,
  OrdersPoint,
  RevenuePoint,
  SalesPoint,
  TopCategory,
  TopProduct,
} from "@/types";

export default function AnalyticsPage() {
  const { accessToken } = useAuth();
  const enabled = Boolean(accessToken);

  const revenue = useQuery({
    queryKey: ["analytics-page", "revenue"],
    enabled,
    queryFn: () =>
      apiRequest<RevenuePoint[]>("/analytics/revenue", { token: accessToken }),
  });
  const orders = useQuery({
    queryKey: ["analytics-page", "orders"],
    enabled,
    queryFn: () =>
      apiRequest<OrdersPoint[]>("/analytics/orders", { token: accessToken }),
  });
  const customers = useQuery({
    queryKey: ["analytics-page", "customers"],
    enabled,
    queryFn: () =>
      apiRequest<CustomersPoint[]>("/analytics/customers", { token: accessToken }),
  });
  const topProducts = useQuery({
    queryKey: ["analytics-page", "top-products"],
    enabled,
    queryFn: () =>
      apiRequest<TopProduct[]>("/analytics/products/top", {
        token: accessToken,
        params: { limit: 10 },
      }),
  });
  const topCategories = useQuery({
    queryKey: ["analytics-page", "top-categories"],
    enabled,
    queryFn: () =>
      apiRequest<TopCategory[]>("/analytics/categories/top", {
        token: accessToken,
        params: { limit: 10 },
      }),
  });
  const daily = useQuery({
    queryKey: ["analytics-page", "daily"],
    enabled,
    queryFn: () =>
      apiRequest<SalesPoint[]>("/analytics/sales/daily", { token: accessToken }),
  });
  const monthly = useQuery({
    queryKey: ["analytics-page", "monthly"],
    enabled,
    queryFn: () =>
      apiRequest<SalesPoint[]>("/analytics/sales/monthly", { token: accessToken }),
  });

  const revenueData = useMemo(() => unwrapList(revenue.data?.data), [revenue.data]);
  const ordersData = useMemo(() => unwrapList(orders.data?.data), [orders.data]);
  const customersData = useMemo(
    () => unwrapList(customers.data?.data),
    [customers.data],
  );
  const productRows = useMemo(
    () => unwrapList(topProducts.data?.data),
    [topProducts.data],
  );
  const categoryRows = useMemo(
    () => unwrapList(topCategories.data?.data),
    [topCategories.data],
  );
  const dailyRows = useMemo(() => unwrapList(daily.data?.data), [daily.data]);
  const monthlyRows = useMemo(() => unwrapList(monthly.data?.data), [monthly.data]);

  return (
    <div className="space-y-4">
      <div className="grid gap-4 xl:grid-cols-2">
        <Card title="Revenue">
          {revenue.isLoading ? (
            <Spinner />
          ) : revenue.isError ? (
            <EmptyState
              title="Revenue unavailable"
              description={
                revenue.error instanceof ApiClientError
                  ? revenue.error.message
                  : undefined
              }
            />
          ) : revenueData.length ? (
            <RevenueChart data={revenueData} />
          ) : (
            <EmptyState title="No revenue series" />
          )}
        </Card>
        <Card title="Orders">
          {orders.isLoading ? (
            <Spinner />
          ) : orders.isError ? (
            <EmptyState title="Orders unavailable" />
          ) : ordersData.length ? (
            <OrdersChart data={ordersData} />
          ) : (
            <EmptyState title="No order series" />
          )}
        </Card>
      </div>

      <Card title="Customers">
        {customers.isLoading ? (
          <Spinner />
        ) : customers.isError ? (
          <EmptyState title="Customers unavailable" />
        ) : customersData.length ? (
          <CustomersChart data={customersData} />
        ) : (
          <EmptyState title="No customer series" />
        )}
      </Card>

      <div className="grid gap-4 xl:grid-cols-2">
        <Card title="Top products">
          {topProducts.isLoading ? (
            <Spinner />
          ) : (
            <Table
              rows={productRows}
              rowKey={(r) => r.product_id || r.sku || "p"}
              empty={<EmptyState title="No top products" />}
              columns={[
                { key: "name", header: "Product", render: (r) => r.name || "—" },
                {
                  key: "units",
                  header: "Units",
                  render: (r) => formatNumber(r.units_sold),
                },
                {
                  key: "rev",
                  header: "Revenue",
                  render: (r) => formatCurrency(r.revenue),
                },
              ]}
            />
          )}
        </Card>
        <Card title="Top categories">
          {topCategories.isLoading ? (
            <Spinner />
          ) : (
            <Table
              rows={categoryRows}
              rowKey={(r) => r.category_id || "c"}
              empty={<EmptyState title="No top categories" />}
              columns={[
                {
                  key: "id",
                  header: "Category",
                  render: (r) => r.name || r.category_id || "—",
                },
                {
                  key: "units",
                  header: "Units",
                  render: (r) => formatNumber(r.units_sold),
                },
                {
                  key: "rev",
                  header: "Revenue",
                  render: (r) => formatCurrency(r.revenue),
                },
              ]}
            />
          )}
        </Card>
      </div>

      <div className="grid gap-4 xl:grid-cols-2">
        <Card title="Daily sales">
          {daily.isLoading ? (
            <Spinner />
          ) : (
            <Table
              rows={dailyRows.slice(-14)}
              rowKey={(r) => r.date || "d"}
              empty={<EmptyState title="No daily sales" />}
              columns={[
                { key: "date", header: "Date", render: (r) => r.date || "—" },
                {
                  key: "gross",
                  header: "Gross",
                  render: (r) => formatCurrency(r.gross_revenue),
                },
                {
                  key: "orders",
                  header: "Orders",
                  render: (r) => formatNumber(r.order_count),
                },
              ]}
            />
          )}
        </Card>
        <Card title="Monthly sales">
          {monthly.isLoading ? (
            <Spinner />
          ) : (
            <Table
              rows={monthlyRows}
              rowKey={(r) => r.month || r.date || "m"}
              empty={<EmptyState title="No monthly sales" />}
              columns={[
                {
                  key: "month",
                  header: "Month",
                  render: (r) => r.month || r.date || "—",
                },
                {
                  key: "gross",
                  header: "Gross",
                  render: (r) => formatCurrency(r.gross_revenue),
                },
                {
                  key: "orders",
                  header: "Orders",
                  render: (r) => formatNumber(r.order_count),
                },
              ]}
            />
          )}
        </Card>
      </div>
    </div>
  );
}
