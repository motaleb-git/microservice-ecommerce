"use client";

import { FormEvent, useMemo, useState } from "react";
import { useMutation, useQuery, useQueryClient } from "@tanstack/react-query";
import { Button } from "@/components/ui/Button";
import { Card } from "@/components/ui/Card";
import { EmptyState } from "@/components/ui/EmptyState";
import { Input } from "@/components/ui/Input";
import { Spinner } from "@/components/ui/Spinner";
import { Table } from "@/components/ui/Table";
import { Badge } from "@/components/ui/Badge";
import { useAuth } from "@/hooks/useAuth";
import { apiRequest, ApiClientError, unwrapList } from "@/lib/api";
import type { Category } from "@/types";

function flattenCategories(items: Category[], depth = 0): Array<Category & { depth: number }> {
  const out: Array<Category & { depth: number }> = [];
  for (const item of items) {
    out.push({ ...item, depth });
    if (item.children?.length) {
      out.push(...flattenCategories(item.children, depth + 1));
    }
  }
  return out;
}

export default function CategoriesPage() {
  const { accessToken } = useAuth();
  const qc = useQueryClient();
  const [name, setName] = useState("");
  const [editing, setEditing] = useState<Category | null>(null);
  const [error, setError] = useState<string | null>(null);

  const query = useQuery({
    queryKey: ["categories"],
    enabled: Boolean(accessToken),
    queryFn: () =>
      apiRequest<Category[]>("/categories", { token: accessToken }),
  });

  const save = useMutation({
    mutationFn: async () => {
      const body = { name: name.trim() };
      if (editing) {
        return apiRequest(`/categories/${editing.id}`, {
          method: "PUT",
          token: accessToken,
          body,
        });
      }
      return apiRequest("/categories", {
        method: "POST",
        token: accessToken,
        body,
      });
    },
    onSuccess: async () => {
      setName("");
      setEditing(null);
      setError(null);
      await qc.invalidateQueries({ queryKey: ["categories"] });
    },
    onError: (err) => {
      setError(
        err instanceof ApiClientError
          ? err.message
          : "Write endpoint may be unavailable on catalog-service.",
      );
    },
  });

  const remove = useMutation({
    mutationFn: (id: string) =>
      apiRequest(`/categories/${id}`, { method: "DELETE", token: accessToken }),
    onSuccess: async () => qc.invalidateQueries({ queryKey: ["categories"] }),
    onError: (err) => {
      setError(err instanceof ApiClientError ? err.message : "Delete failed");
    },
  });

  const rows = useMemo(
    () => flattenCategories(unwrapList(query.data?.data)),
    [query.data],
  );

  function onSubmit(e: FormEvent) {
    e.preventDefault();
    save.mutate();
  }

  return (
    <div className="space-y-4">
      <Card title="Categories">
        {query.isLoading ? (
          <div className="flex justify-center py-10">
            <Spinner />
          </div>
        ) : query.isError ? (
          <EmptyState
            title="Could not load categories"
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
            empty={<EmptyState title="No categories" />}
            columns={[
              {
                key: "name",
                header: "Name",
                render: (r) => (
                  <span style={{ paddingLeft: r.depth * 16 }}>{r.name}</span>
                ),
              },
              { key: "slug", header: "Slug", render: (r) => r.slug || "—" },
              {
                key: "active",
                header: "Active",
                render: (r) => (
                  <Badge tone={r.is_active === false ? "neutral" : "success"}>
                    {r.is_active === false ? "inactive" : "active"}
                  </Badge>
                ),
              },
              {
                key: "actions",
                header: "",
                render: (r) => (
                  <div className="flex gap-2">
                    <Button
                      size="sm"
                      variant="secondary"
                      onClick={() => {
                        setEditing(r);
                        setName(r.name);
                        setError(null);
                      }}
                    >
                      Edit
                    </Button>
                    <Button
                      size="sm"
                      variant="danger"
                      onClick={() => {
                        if (confirm(`Delete ${r.name}?`)) remove.mutate(r.id);
                      }}
                    >
                      Delete
                    </Button>
                  </div>
                ),
              },
            ]}
          />
        )}
      </Card>

      <Card title={editing ? "Edit category" : "Create category"}>
        <form onSubmit={onSubmit} className="flex max-w-xl flex-col gap-3 sm:flex-row sm:items-end">
          <Input
            label="Name"
            required
            value={name}
            onChange={(e) => setName(e.target.value)}
          />
          <Button type="submit" disabled={save.isPending}>
            {editing ? "Update" : "Create"}
          </Button>
          {editing ? (
            <Button
              type="button"
              variant="ghost"
              onClick={() => {
                setEditing(null);
                setName("");
              }}
            >
              Cancel
            </Button>
          ) : null}
        </form>
        {error ? <p className="mt-3 text-sm text-[var(--danger)]">{error}</p> : null}
      </Card>
    </div>
  );
}
