"use client";

import { useMemo } from "react";
import { useQuery } from "@tanstack/react-query";
import { Card } from "@/components/ui/Card";
import { EmptyState } from "@/components/ui/EmptyState";
import { Spinner } from "@/components/ui/Spinner";
import { Table } from "@/components/ui/Table";
import { useAuth } from "@/hooks/useAuth";
import { apiRequest, unwrapList } from "@/lib/api";
import { STATIC_ROLE_MATRIX } from "@/lib/rbac";

type RoleRow = {
  role: string;
  label: string;
  description: string;
  permissions: string[];
};

export default function RolesPage() {
  const { accessToken } = useAuth();

  const query = useQuery({
    queryKey: ["auth", "roles"],
    enabled: Boolean(accessToken),
    retry: false,
    queryFn: async () => {
      const paths = ["/auth/roles", "/roles"];
      for (const path of paths) {
        try {
          const res = await apiRequest<RoleRow[] | { roles: RoleRow[] }>(path, {
            token: accessToken,
          });
          const data = res.data;
          if (Array.isArray(data)) return unwrapList(data);
          if (data && typeof data === "object" && "roles" in data) {
            return unwrapList(data.roles);
          }
        } catch {
          // try next
        }
      }
      return STATIC_ROLE_MATRIX;
    },
  });

  const rows = useMemo(() => query.data ?? STATIC_ROLE_MATRIX, [query.data]);

  return (
    <Card title="Roles">
      {query.isLoading ? (
        <div className="flex justify-center py-10">
          <Spinner />
        </div>
      ) : (
        <>
          {!query.isFetching && rows === STATIC_ROLE_MATRIX ? (
            <p className="mb-3 text-sm text-[var(--ink-muted)]">
              No public `/auth/roles` endpoint — showing static RBAC matrix from the admin app.
            </p>
          ) : null}
          <Table
            rows={rows}
            rowKey={(r) => r.role}
            empty={<EmptyState title="No roles" />}
            columns={[
              { key: "role", header: "Role", render: (r) => r.role },
              { key: "label", header: "Label", render: (r) => r.label },
              {
                key: "desc",
                header: "Description",
                render: (r) => r.description,
              },
              {
                key: "perms",
                header: "Permissions",
                render: (r) => r.permissions.join(", ") || "—",
              },
            ]}
          />
        </>
      )}
    </Card>
  );
}
