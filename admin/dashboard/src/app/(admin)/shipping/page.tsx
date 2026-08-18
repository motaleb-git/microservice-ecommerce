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
import type { ShippingMethod } from "@/types";

export default function ShippingPage() {
  const { accessToken } = useAuth();

  const methods = useQuery({
    queryKey: ["shipping", "methods"],
    enabled: Boolean(accessToken),
    queryFn: () =>
      apiRequest<ShippingMethod[]>("/shipping/methods", { token: accessToken }),
  });

  const shipments = useQuery({
    queryKey: ["shipping", "shipments"],
    enabled: Boolean(accessToken),
    retry: false,
    queryFn: () =>
      apiRequest("/shipping/shipments", { token: accessToken }),
  });

  const rows = useMemo(() => unwrapList(methods.data?.data), [methods.data]);

  return (
    <div className="space-y-4">
      <Card title="Shipping methods">
        {methods.isLoading ? (
          <div className="flex justify-center py-10">
            <Spinner />
          </div>
        ) : methods.isError ? (
          <EmptyState
            title="Could not load shipping methods"
            description={
              methods.error instanceof ApiClientError
                ? methods.error.message
                : "Request failed"
            }
          />
        ) : (
          <Table
            rows={rows}
            rowKey={(r) => r.id}
            empty={<EmptyState title="No shipping methods" />}
            columns={[
              { key: "name", header: "Method", render: (r) => r.name },
              { key: "code", header: "Code", render: (r) => r.code || "—" },
              {
                key: "carrier",
                header: "Carrier",
                render: (r) => r.carrier || "—",
              },
              {
                key: "eta",
                header: "ETA (days)",
                render: (r) =>
                  r.estimated_days_min != null
                    ? `${r.estimated_days_min}–${r.estimated_days_max ?? r.estimated_days_min}`
                    : "—",
              },
              {
                key: "active",
                header: "Active",
                render: (r) => (
                  <Badge tone={r.is_active === false ? "neutral" : "success"}>
                    {r.is_active === false ? "inactive" : "active"}
                  </Badge>
                ),
              },
            ]}
          />
        )}
      </Card>

      <Card title="Shipments">
        {shipments.isLoading ? (
          <Spinner />
        ) : shipments.isError ? (
          <EmptyState
            title="Shipment list not available"
            description="Public API exposes shipment detail/tracking by ID. A list endpoint may not be published on the gateway yet."
          />
        ) : (
          <EmptyState
            title="Shipment listing"
            description="Endpoint responded. Use order tracking or shipment IDs for detail views."
          />
        )}
      </Card>
    </div>
  );
}
