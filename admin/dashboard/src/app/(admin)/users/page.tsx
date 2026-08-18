"use client";

import { useQuery } from "@tanstack/react-query";
import { Card } from "@/components/ui/Card";
import { EmptyState } from "@/components/ui/EmptyState";
import { Spinner } from "@/components/ui/Spinner";
import { Table } from "@/components/ui/Table";
import { useAuth } from "@/hooks/useAuth";
import { apiRequest, ApiClientError, unwrapList } from "@/lib/api";
import { formatDate } from "@/lib/format";
import type { AuthUser } from "@/types";

const CANDIDATE_PATHS = ["/auth/users", "/users", "/admin/users"];

export default function UsersPage() {
  const { accessToken } = useAuth();

  const query = useQuery({
    queryKey: ["users", "admin-list"],
    enabled: Boolean(accessToken),
    retry: false,
    queryFn: async () => {
      let lastError: unknown;
      for (const path of CANDIDATE_PATHS) {
        try {
          const res = await apiRequest<AuthUser[] | { users: AuthUser[] }>(path, {
            token: accessToken,
          });
          const data = res.data;
          if (Array.isArray(data)) return unwrapList(data);
          if (data && typeof data === "object" && "users" in data) {
            return unwrapList(data.users);
          }
          return [];
        } catch (err) {
          lastError = err;
        }
      }
      throw lastError instanceof Error
        ? lastError
        : new ApiClientError("No admin user list endpoint available.", 404);
    },
  });

  return (
    <Card title="Users">
      {query.isLoading ? (
        <div className="flex justify-center py-10">
          <Spinner />
        </div>
      ) : query.isError ? (
        <EmptyState
          title="User directory not available"
          description={
            query.error instanceof ApiClientError
              ? `${query.error.message} Auth currently exposes login/RBAC internals, not a public admin user list. Use Roles for static role reference.`
              : "Admin user listing is not exposed on the gateway yet."
          }
        />
      ) : (
        <Table
          rows={query.data ?? []}
          rowKey={(row) => row.id}
          empty={
            <EmptyState
              title="No users returned"
              description="The endpoint responded but returned an empty list."
            />
          }
          columns={[
            { key: "name", header: "Name", render: (r) => r.name },
            { key: "email", header: "Email", render: (r) => r.email },
            {
              key: "roles",
              header: "Roles",
              render: (r) => (r.roles ?? []).join(", ") || "—",
            },
            {
              key: "created",
              header: "Created",
              render: (r) => formatDate(r.created_at),
            },
          ]}
        />
      )}
    </Card>
  );
}
