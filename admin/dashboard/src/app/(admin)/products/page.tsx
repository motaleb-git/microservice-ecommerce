"use client";

import { FormEvent, useMemo, useState } from "react";
import { useMutation, useQuery, useQueryClient } from "@tanstack/react-query";
import { Button } from "@/components/ui/Button";
import { Card } from "@/components/ui/Card";
import { EmptyState } from "@/components/ui/EmptyState";
import { Input } from "@/components/ui/Input";
import { Select } from "@/components/ui/Select";
import { Spinner } from "@/components/ui/Spinner";
import { Table } from "@/components/ui/Table";
import { Badge } from "@/components/ui/Badge";
import { useAuth } from "@/hooks/useAuth";
import { apiRequest, ApiClientError, unwrapList } from "@/lib/api";
import { PRODUCT_STATUSES } from "@/lib/constants";
import { formatCurrency, formatDate } from "@/lib/format";
import type { Product } from "@/types";

type FormState = {
  id?: string;
  name: string;
  sku: string;
  price: string;
  status: string;
};

const emptyForm: FormState = {
  name: "",
  sku: "",
  price: "",
  status: "draft",
};

export default function ProductsPage() {
  const { accessToken } = useAuth();
  const qc = useQueryClient();
  const [search, setSearch] = useState("");
  const [form, setForm] = useState<FormState>(emptyForm);
  const [open, setOpen] = useState(false);
  const [error, setError] = useState<string | null>(null);

  const products = useQuery({
    queryKey: ["products", search],
    enabled: Boolean(accessToken),
    queryFn: () =>
      apiRequest<Product[]>("/products", {
        token: accessToken,
        params: { q: search || undefined, limit: 50 },
      }),
  });

  const save = useMutation({
    mutationFn: async () => {
      const body = {
        name: form.name.trim(),
        sku: form.sku.trim(),
        price: Number(form.price),
        status: form.status,
      };
      if (form.id) {
        return apiRequest<Product>(`/products/${form.id}`, {
          method: "PUT",
          token: accessToken,
          body,
        });
      }
      return apiRequest<Product>("/products", {
        method: "POST",
        token: accessToken,
        body,
      });
    },
    onSuccess: async () => {
      setOpen(false);
      setForm(emptyForm);
      setError(null);
      await qc.invalidateQueries({ queryKey: ["products"] });
    },
    onError: (err) => {
      setError(err instanceof ApiClientError ? err.message : "Save failed");
    },
  });

  const remove = useMutation({
    mutationFn: (id: string) =>
      apiRequest(`/products/${id}`, { method: "DELETE", token: accessToken }),
    onSuccess: async () => {
      await qc.invalidateQueries({ queryKey: ["products"] });
    },
  });

  const rows = useMemo(() => unwrapList(products.data?.data), [products.data]);

  function onSubmit(e: FormEvent) {
    e.preventDefault();
    save.mutate();
  }

  return (
    <div className="space-y-4">
      <Card
        title="Products"
        action={
          <Button
            size="sm"
            onClick={() => {
              setForm(emptyForm);
              setError(null);
              setOpen(true);
            }}
          >
            New product
          </Button>
        }
      >
        <div className="mb-4 max-w-sm">
          <Input
            placeholder="Search products…"
            value={search}
            onChange={(e) => setSearch(e.target.value)}
          />
        </div>

        {products.isLoading ? (
          <div className="flex justify-center py-10">
            <Spinner />
          </div>
        ) : products.isError ? (
          <EmptyState
            title="Could not load products"
            description={
              products.error instanceof ApiClientError
                ? products.error.message
                : "Request failed"
            }
          />
        ) : (
          <Table
            rows={rows}
            rowKey={(r) => r.id}
            empty={<EmptyState title="No products found" />}
            columns={[
              { key: "name", header: "Name", render: (r) => r.name },
              { key: "sku", header: "SKU", render: (r) => r.sku },
              {
                key: "price",
                header: "Price",
                render: (r) => formatCurrency(r.price),
              },
              {
                key: "status",
                header: "Status",
                render: (r) => (
                  <Badge
                    tone={
                      r.status === "active"
                        ? "success"
                        : r.status === "draft"
                          ? "warning"
                          : "neutral"
                    }
                  >
                    {r.status}
                  </Badge>
                ),
              },
              {
                key: "updated",
                header: "Updated",
                render: (r) => formatDate(r.updated_at),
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
                        setForm({
                          id: r.id,
                          name: r.name,
                          sku: r.sku,
                          price: String(r.price),
                          status: r.status,
                        });
                        setError(null);
                        setOpen(true);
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

      {open ? (
        <Card title={form.id ? "Edit product" : "Create product"}>
          <form onSubmit={onSubmit} className="grid gap-3 sm:grid-cols-2">
            <Input
              label="Name"
              required
              value={form.name}
              onChange={(e) => setForm((f) => ({ ...f, name: e.target.value }))}
            />
            <Input
              label="SKU"
              required
              value={form.sku}
              onChange={(e) => setForm((f) => ({ ...f, sku: e.target.value }))}
            />
            <Input
              label="Price"
              type="number"
              min="0"
              step="0.01"
              required
              value={form.price}
              onChange={(e) => setForm((f) => ({ ...f, price: e.target.value }))}
            />
            <Select
              label="Status"
              value={form.status}
              onChange={(e) => setForm((f) => ({ ...f, status: e.target.value }))}
              options={PRODUCT_STATUSES.map((s) => ({ value: s, label: s }))}
            />
            {error ? (
              <p className="sm:col-span-2 text-sm text-[var(--danger)]">{error}</p>
            ) : null}
            <div className="flex gap-2 sm:col-span-2">
              <Button type="submit" disabled={save.isPending}>
                {save.isPending ? <Spinner className="h-4 w-4" /> : null}
                Save
              </Button>
              <Button
                type="button"
                variant="secondary"
                onClick={() => setOpen(false)}
              >
                Cancel
              </Button>
            </div>
          </form>
        </Card>
      ) : null}
    </div>
  );
}
