"use client";

import { useMemo } from "react";
import { useQuery } from "@tanstack/react-query";
import { Card } from "@/components/ui/Card";
import { EmptyState } from "@/components/ui/EmptyState";
import { Spinner } from "@/components/ui/Spinner";
import { Table } from "@/components/ui/Table";
import { useAuth } from "@/hooks/useAuth";
import { apiRequest, ApiClientError, unwrapList } from "@/lib/api";
import { formatDateTime } from "@/lib/format";
import type { NotificationItem } from "@/types";

const CANDIDATES = ["/notifications", "/notifications/templates"];

export default function NotificationsPage() {
  const { accessToken } = useAuth();

  const query = useQuery({
    queryKey: ["notifications"],
    enabled: Boolean(accessToken),
    retry: false,
    queryFn: async () => {
      let lastError: unknown;
      for (const path of CANDIDATES) {
        try {
          return await apiRequest<NotificationItem[]>(path, { token: accessToken });
        } catch (err) {
          lastError = err;
        }
      }
      throw lastError instanceof Error
        ? lastError
        : new ApiClientError("Notifications API unavailable", 404);
    },
  });

  const rows = useMemo(() => unwrapList(query.data?.data), [query.data]);

  return (
    <Card title="Notifications">
      {query.isLoading ? (
        <div className="flex justify-center py-10">
          <Spinner />
        </div>
      ) : query.isError ? (
        <EmptyState
          title="Admin notification templates not exposed"
          description={
            query.error instanceof ApiClientError
              ? `${query.error.message} Public API lists the signed-in user's inbox only; template management is internal.`
              : "No admin notification endpoint on the gateway."
          }
        />
      ) : (
        <Table
          rows={rows}
          rowKey={(r) => r.id}
          empty={<EmptyState title="No notifications" />}
          columns={[
            { key: "title", header: "Title", render: (r) => r.title || "—" },
            { key: "channel", header: "Channel", render: (r) => r.channel || "—" },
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
