"use client";

import { useMemo, useState } from "react";
import { useMutation, useQuery, useQueryClient } from "@tanstack/react-query";
import { Button } from "@/components/ui/Button";
import { Card } from "@/components/ui/Card";
import { EmptyState } from "@/components/ui/EmptyState";
import { Select } from "@/components/ui/Select";
import { Spinner } from "@/components/ui/Spinner";
import { Table } from "@/components/ui/Table";
import { Badge } from "@/components/ui/Badge";
import { useAuth } from "@/hooks/useAuth";
import { apiRequest, ApiClientError, unwrapList } from "@/lib/api";
import { formatDateTime } from "@/lib/format";
import type { Review } from "@/types";

function tone(status: string) {
  if (status === "approved") return "success" as const;
  if (status === "rejected") return "danger" as const;
  return "warning" as const;
}

export default function ReviewsPage() {
  const { accessToken } = useAuth();
  const qc = useQueryClient();
  const [status, setStatus] = useState("");

  const query = useQuery({
    queryKey: ["reviews", status],
    enabled: Boolean(accessToken),
    queryFn: () =>
      apiRequest<Review[]>("/reviews", {
        token: accessToken,
        params: { status: status || undefined, limit: 50 },
      }),
  });

  const moderate = useMutation({
    mutationFn: ({ id, next }: { id: string; next: string }) =>
      apiRequest(`/reviews/${id}/moderate`, {
        method: "PATCH",
        token: accessToken,
        body: { status: next },
      }),
    onSuccess: async () => {
      await qc.invalidateQueries({ queryKey: ["reviews"] });
    },
  });

  const rows = useMemo(() => unwrapList(query.data?.data), [query.data]);

  return (
    <Card
      title="Reviews"
      action={
        <div className="w-44">
          <Select
            value={status}
            onChange={(e) => setStatus(e.target.value)}
            options={[
              { value: "", label: "All statuses" },
              { value: "pending", label: "Pending" },
              { value: "approved", label: "Approved" },
              { value: "rejected", label: "Rejected" },
            ]}
          />
        </div>
      }
    >
      {query.isLoading ? (
        <div className="flex justify-center py-10">
          <Spinner />
        </div>
      ) : query.isError ? (
        <EmptyState
          title="Could not load reviews"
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
          empty={<EmptyState title="No reviews" />}
          columns={[
            {
              key: "rating",
              header: "Rating",
              render: (r) => `${r.rating}★`,
            },
            {
              key: "title",
              header: "Review",
              render: (r) => (
                <div>
                  <p className="font-medium">{r.title || "Untitled"}</p>
                  <p className="line-clamp-2 text-xs text-[var(--ink-muted)]">
                    {r.body}
                  </p>
                </div>
              ),
            },
            {
              key: "product",
              header: "Product",
              render: (r) => r.product_id.slice(0, 8),
            },
            {
              key: "status",
              header: "Status",
              render: (r) => <Badge tone={tone(r.status)}>{r.status}</Badge>,
            },
            {
              key: "created",
              header: "Created",
              render: (r) => formatDateTime(r.created_at),
            },
            {
              key: "actions",
              header: "",
              render: (r) => (
                <div className="flex gap-2">
                  <Button
                    size="sm"
                    variant="secondary"
                    disabled={moderate.isPending}
                    onClick={() => moderate.mutate({ id: r.id, next: "approved" })}
                  >
                    Approve
                  </Button>
                  <Button
                    size="sm"
                    variant="danger"
                    disabled={moderate.isPending}
                    onClick={() => moderate.mutate({ id: r.id, next: "rejected" })}
                  >
                    Reject
                  </Button>
                </div>
              ),
            },
          ]}
        />
      )}
    </Card>
  );
}
