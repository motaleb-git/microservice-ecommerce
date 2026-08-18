"use client";

import { useMemo } from "react";
import { useQuery } from "@tanstack/react-query";
import { Card } from "@/components/ui/Card";
import { EmptyState } from "@/components/ui/EmptyState";
import { Spinner } from "@/components/ui/Spinner";
import { Table } from "@/components/ui/Table";
import { useAuth } from "@/hooks/useAuth";
import { apiRequest, ApiClientError, unwrapList } from "@/lib/api";
import { formatDate, formatNumber } from "@/lib/format";
import type { CustomersPoint } from "@/types";

export default function CustomersPage() {
  const { accessToken } = useAuth();

  const profiles = useQuery({
    queryKey: ["customers", "profiles"],
    enabled: Boolean(accessToken),
    retry: false,
    queryFn: () =>
      apiRequest("/users", { token: accessToken }),
  });

  const growth = useQuery({
    queryKey: ["customers", "analytics"],
    enabled: Boolean(accessToken),
    queryFn: () =>
      apiRequest<CustomersPoint[]>("/analytics/customers", { token: accessToken }),
  });

  const growthRows = useMemo(() => unwrapList(growth.data?.data), [growth.data]);

  return (
    <div className="space-y-4">
      <Card title="Customer directory">
        {profiles.isLoading ? (
          <Spinner />
        ) : profiles.isError ? (
          <EmptyState
            title="No public customer directory"
            description="User-service exposes /users/me profile APIs only. Showing analytics customer growth below when available."
          />
        ) : (
          <EmptyState title="Customer list endpoint responded" />
        )}
      </Card>

      <Card title="Customer growth (analytics)">
        {growth.isLoading ? (
          <div className="flex justify-center py-10">
            <Spinner />
          </div>
        ) : growth.isError ? (
          <EmptyState
            title="Could not load customer analytics"
            description={
              growth.error instanceof ApiClientError
                ? growth.error.message
                : "Request failed"
            }
          />
        ) : (
          <Table
            rows={growthRows}
            rowKey={(r) => r.date || String(r.total_customers)}
            empty={<EmptyState title="No customer metrics yet" />}
            columns={[
              { key: "date", header: "Date", render: (r) => formatDate(r.date) },
              {
                key: "new",
                header: "New",
                render: (r) => formatNumber(r.new_customers),
              },
              {
                key: "total",
                header: "Total",
                render: (r) => formatNumber(r.total_customers),
              },
            ]}
          />
        )}
      </Card>
    </div>
  );
}
