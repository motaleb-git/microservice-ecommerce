"use client";

import { useMemo } from "react";
import { useQuery } from "@tanstack/react-query";
import { Card } from "@/components/ui/Card";
import { EmptyState } from "@/components/ui/EmptyState";
import { Spinner } from "@/components/ui/Spinner";
import { Table } from "@/components/ui/Table";
import { useAuth } from "@/hooks/useAuth";
import { apiRequest, unwrapList } from "@/lib/api";
import { KNOWN_PERMISSIONS } from "@/lib/constants";

type PermissionRow = { name: string; label: string };

export default function PermissionsPage() {
  const { accessToken } = useAuth();

  const query = useQuery({
    queryKey: ["auth", "permissions"],
    enabled: Boolean(accessToken),
    retry: false,
    queryFn: async () => {
      const paths = ["/auth/permissions", "/permissions"];
      for (const path of paths) {
        try {
          const res = await apiRequest<PermissionRow[] | { permissions: PermissionRow[] }>(
            path,
            { token: accessToken },
          );
          const data = res.data;
          if (Array.isArray(data)) return unwrapList(data);
          if (data && typeof data === "object" && "permissions" in data) {
            return unwrapList(data.permissions);
          }
        } catch {
          // try next
        }
      }
      return [...KNOWN_PERMISSIONS];
    },
  });

  const rows = useMemo(
    () => query.data ?? [...KNOWN_PERMISSIONS],
    [query.data],
  );

  return (
    <Card title="Permissions">
      {query.isLoading ? (
        <div className="flex justify-center py-10">
          <Spinner />
        </div>
      ) : (
        <>
          <p className="mb-3 text-sm text-[var(--ink-muted)]">
            Admin-only reference. Falls back to seeded auth-service permissions when no public list exists.
          </p>
          <Table
            rows={rows}
            rowKey={(r) => r.name}
            empty={<EmptyState title="No permissions" />}
            columns={[
              { key: "name", header: "Name", render: (r) => r.name },
              { key: "label", header: "Label", render: (r) => r.label },
            ]}
          />
        </>
      )}
    </Card>
  );
}
